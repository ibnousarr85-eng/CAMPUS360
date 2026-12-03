<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: liste.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: liste.php?error=csrf');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

// Vérifier l'existence et les dépendances avant suppression
$existsStmt = $pdo->prepare("SELECT id FROM filieres WHERE id = ?");
$existsStmt->execute([$id]);
if (!$existsStmt->fetch()) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$etuStmt = $pdo->prepare("SELECT COUNT(*) FROM etudiants WHERE filiere_id = ?");
$etuStmt->execute([$id]);
$nbEtudiants = (int)$etuStmt->fetchColumn();

$matStmt = $pdo->prepare("SELECT COUNT(*) FROM matieres WHERE filiere_id = ?");
$matStmt->execute([$id]);
$nbMatieres = (int)$matStmt->fetchColumn();

if ($nbEtudiants > 0 || $nbMatieres > 0) {
    header('Location: liste.php?error=dependances');
    exit;
}

try {
    $delStmt = $pdo->prepare("DELETE FROM filieres WHERE id = ?");
    $delStmt->execute([$id]);

    logActivity($pdo, 'Suppression filière', 'filiere', $id, "Filière ID #$id supprimée");

    header('Location: liste.php?success=suppression');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: liste.php?error=suppression');
    exit;
}
