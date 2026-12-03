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

$existsStmt = $pdo->prepare("SELECT id FROM matieres WHERE id = ?");
$existsStmt->execute([$id]);
if (!$existsStmt->fetch()) {
    header('Location: liste.php?error=introuvable');
    exit;
}

// Vérifier les notes dépendantes avant suppression
$notesStmt = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE matiere_id = ?");
$notesStmt->execute([$id]);
if ((int)$notesStmt->fetchColumn() > 0) {
    header('Location: liste.php?error=dependances');
    exit;
}

try {
    $delStmt = $pdo->prepare("DELETE FROM matieres WHERE id = ?");
    $delStmt->execute([$id]);

    logActivity($pdo, 'Suppression matière', 'matiere', $id, "Matière ID #$id supprimée");

    header('Location: liste.php?success=suppression');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: liste.php?error=suppression');
    exit;
}
