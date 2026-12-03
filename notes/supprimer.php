<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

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

$checkStmt = $pdo->prepare("
    SELECT n.id, a.statut AS annee_statut
    FROM notes n
    INNER JOIN annees_academiques a ON a.id = n.annee_academique_id
    WHERE n.id = ?
");
$checkStmt->execute([$id]);
$row = $checkStmt->fetch();

if (!$row) {
    header('Location: liste.php?error=introuvable');
    exit;
}

if ($row['annee_statut'] === 'archivee') {
    header('Location: liste.php?error=archivee');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ?");
    $stmt->execute([$id]);

    logActivity($pdo, 'Suppression note', 'note', $id, "Note ID #$id supprimée");

    header('Location: liste.php?success=suppression');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: liste.php?error=suppression');
    exit;
}
