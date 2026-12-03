<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$stmt = $pdo->prepare("SELECT id, nom, email, role, actif FROM administrateurs WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$pageTitle = "Modifier un utilisateur";
$erreurs = [];

$nom = $user['nom'];
$email = $user['email'];
$role = $user['role'];
$actif = (string)$user['actif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide.";
    }

    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'admin';
    $actif = ($_POST['actif'] ?? '1') === '1' ? '1' : '0';
    $nouveau_mdp = $_POST['nouveau_mdp'] ?? '';
    $confirmation_mdp = $_POST['confirmation_mdp'] ?? '';

    if ($nom === '') {
        $erreurs[] = "Le nom complet est obligatoire.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email est invalide.";
    }

    if (!in_array($role, ['super_admin', 'admin', 'consultation'], true)) {
        $erreurs[] = "Rôle invalide.";
    }

    if ($nouveau_mdp !== '') {
        if (strlen($nouveau_mdp) < 8) {
            $erreurs[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
        } elseif ($nouveau_mdp !== $confirmation_mdp) {
            $erreurs[] = "La confirmation du nouveau mot de passe ne correspond pas.";
        }
    }

    // Protéger le dernier super administrateur actif
    if (empty($erreurs) && $user['role'] === 'super_admin' && ($role !== 'super_admin' || $actif !== '1')) {
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM administrateurs WHERE role = 'super_admin' AND actif = 1 AND id <> ?");
        $cntStmt->execute([$id]);
        if ((int)$cntStmt->fetchColumn() === 0) {
            $erreurs[] = "Impossible de modifier le rôle ou de désactiver le dernier super administrateur actif.";
        }
    }

    if (empty($erreurs)) {
        try {
            if ($nouveau_mdp !== '') {
                $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("
                    UPDATE administrateurs
                    SET nom = :nom, email = :email, role = :role, actif = :actif, mot_de_passe = :mdp
                    WHERE id = :id
                ");
                $upd->execute([
                    'nom' => $nom,
                    'email' => $email,
                    'role' => $role,
                    'actif' => (int)$actif,
                    'mdp' => $hash,
                    'id' => $id,
                ]);
                logActivity($pdo, 'Modification utilisateur et réinitialisation mot de passe', 'utilisateur', $id, "Compte : $email ($role)");
            } else {
                $upd = $pdo->prepare("
                    UPDATE administrateurs
                    SET nom = :nom, email = :email, role = :role, actif = :actif
                    WHERE id = :id
                ");
                $upd->execute([
                    'nom' => $nom,
                    'email' => $email,
                    'role' => $role,
                    'actif' => (int)$actif,
                    'id' => $id,
                ]);
                logActivity($pdo, 'Modification utilisateur', 'utilisateur', $id, "Compte : $email ($role)");
            }

            header('Location: liste.php?success=modification');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Cette adresse email est déjà utilisée par un autre utilisateur.";
            } else {
                $erreurs[] = "Une erreur est survenue lors de la mise à jour.";
            }
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Modifier l'utilisateur</h1>
            <p>Mettez à jour le profil, le rôle ou réinitialisez le mot de passe de <?= e($user['nom']) ?>.</p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <?php if (!empty($erreurs)): ?>
            <div class="alert-error">
                <?php foreach ($erreurs as $err): ?>
                    <p><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="student-form">
            <?= csrfInput() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Nom complet *</label>
                    <input type="text" name="nom" required value="<?= e($nom) ?>">
                </div>

                <div class="form-group">
                    <label>Adresse email *</label>
                    <input type="email" name="email" required value="<?= e($email) ?>">
                </div>

                <div class="form-group">
                    <label>Rôle *</label>
                    <select name="role" required>
                        <option value="super_admin" <?= $role === 'super_admin' ? 'selected' : '' ?>>Super Administrateur</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="consultation" <?= $role === 'consultation' ? 'selected' : '' ?>>Consultation</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Statut</label>
                    <select name="actif">
                        <option value="1" <?= $actif === '1' ? 'selected' : '' ?>>Actif</option>
                        <option value="0" <?= $actif === '0' ? 'selected' : '' ?>>Désactivé</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nouveau mot de passe (optionnel, réinitialisation)</label>
                    <input type="password" name="nouveau_mdp" minlength="8" autocomplete="new-password" placeholder="Laisser vide pour conserver l'actuel">
                </div>

                <div class="form-group">
                    <label>Confirmer le nouveau mot de passe</label>
                    <input type="password" name="confirmation_mdp" minlength="8" autocomplete="new-password">
                </div>
            </div>

            <div class="form-actions">
                <a href="liste.php" class="btn-reset">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer les modifications</button>
            </div>
        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
