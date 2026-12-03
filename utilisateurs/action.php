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

$stmt = $pdo->prepare("SELECT id, nom, email, role, actif FROM administrateurs WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$target = $stmt->fetch();

if (!$target) {
    header('Location: liste.php?error=introuvable');
    exit;
}

if ($operation === 'toggle_actif') {
    if ($id === (int)($_SESSION['admin_id'] ?? 0)) {
        header('Location: liste.php?error=auto_desactivation');
        exit;
    }

    $nouveauStatut = (int)$target['actif'] === 1 ? 0 : 1;

    // Empêcher la désactivation du dernier super administrateur actif
    if ($nouveauStatut === 0 && $target['role'] === 'super_admin') {
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM administrateurs WHERE role = 'super_admin' AND actif = 1 AND id <> ?");
        $cntStmt->execute([$id]);
        if ((int)$cntStmt->fetchColumn() === 0) {
            header('Location: liste.php?error=dernier_super_admin');
            exit;
        }
    }

    $pdo->prepare("UPDATE administrateurs SET actif = ? WHERE id = ?")->execute([$nouveauStatut, $id]);

    $actionLog = $nouveauStatut === 0 ? 'Désactivation utilisateur' : 'Réactivation utilisateur';
    logActivity($pdo, $actionLog, 'utilisateur', $id, "Compte : {$target['email']}");

    header('Location: liste.php?success=statut');
    exit;
}

header('Location: liste.php');
exit;
