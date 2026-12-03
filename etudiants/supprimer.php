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

try {
    $stmt = $pdo->prepare(
        "DELETE FROM etudiants WHERE id = ?"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        header('Location: liste.php?error=introuvable');
        exit;
    }

    logActivity($pdo, 'Suppression étudiant', 'etudiant', $id, "Étudiant ID #$id supprimé");

    header('Location: liste.php?success=suppression');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());

    header('Location: liste.php?error=suppression');
    exit;
}
