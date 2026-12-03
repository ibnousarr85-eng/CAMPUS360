<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: liste.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: liste.php?error=csrf');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$operation = $_POST['operation'] ?? '';

if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM annees_academiques WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$annee = $stmt->fetch();

if (!$annee) {
    header('Location: liste.php?error=introuvable');
    exit;
}

if ($operation === 'activer') {
    $pdo->beginTransaction();
    try {
        // Désactiver toute année active précédente (garantie unicité active)
        $pdo->exec("
            UPDATE annees_academiques
            SET est_active = 0,
                statut = CASE WHEN statut = 'active' THEN 'inactive' ELSE statut END
        ");

        $actStmt = $pdo->prepare("
            UPDATE annees_academiques
            SET est_active = 1, statut = 'active'
            WHERE id = ?
        ");
        $actStmt->execute([$id]);
        $pdo->commit();

        logActivity($pdo, 'Activation année académique', 'annee_academique', $id, "Année activée : {$annee['libelle']}");
        header('Location: liste.php?success=activation');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        header('Location: liste.php?error=introuvable');
        exit;
    }
}

if ($operation === 'archiver') {
    if ((int)$annee['est_active'] === 1) {
        header('Location: liste.php?error=active_archive');
        exit;
    }

    $pdo->prepare("UPDATE annees_academiques SET statut = 'archivee', est_active = 0 WHERE id = ?")
        ->execute([$id]);

    logActivity($pdo, 'Archivage année académique', 'annee_academique', $id, "Année archivée : {$annee['libelle']}");
    header('Location: liste.php?success=archivage');
    exit;
}

if ($operation === 'supprimer') {
    if ((int)$annee['est_active'] === 1) {
        header('Location: liste.php?error=active_delete');
        exit;
    }

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE annee_academique_id = ?");
    $cntStmt->execute([$id]);
    if ((int)$cntStmt->fetchColumn() > 0) {
        header('Location: liste.php?error=dependances');
        exit;
    }

    $pdo->prepare("DELETE FROM annees_academiques WHERE id = ?")->execute([$id]);
    logActivity($pdo, 'Suppression année académique', 'annee_academique', $id, "Année supprimée : {$annee['libelle']}");
    header('Location: liste.php?success=suppression');
    exit;
}

header('Location: liste.php');
exit;
