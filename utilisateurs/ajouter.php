<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

$pageTitle = "Créer un utilisateur";
$erreurs = [];

$nom = '';
$email = '';
$role = 'admin';
$actif = '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide.";
    }

    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';
    $role = $_POST['role'] ?? 'admin';
    $actif = ($_POST['actif'] ?? '1') === '1' ? '1' : '0';

    if ($nom === '') {
        $erreurs[] = "Le nom complet est obligatoire.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email est invalide.";
    }

    if (strlen($mot_de_passe) < 8) {
        $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }

    if ($mot_de_passe !== $confirmation) {
        $erreurs[] = "La confirmation du mot de passe ne correspond pas.";
    }

    if (!in_array($role, ['super_admin', 'admin', 'consultation'], true)) {
        $erreurs[] = "Rôle invalide.";
    }

    if (empty($erreurs)) {
        try {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO administrateurs (nom, email, mot_de_passe, role, actif)
                VALUES (:nom, :email, :mot_de_passe, :role, :actif)
            ");
            $stmt->execute([
                'nom' => $nom,
                'email' => $email,
                'mot_de_passe' => $hash,
                'role' => $role,
                'actif' => (int)$actif,
            ]);

            $newId = (int)$pdo->lastInsertId();
            logActivity($pdo, 'Création utilisateur', 'utilisateur', $newId, "Compte : $email ($role)");

            header('Location: liste.php?success=ajout');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Cette adresse email est déjà utilisée.";
            } else {
                $erreurs[] = "Une erreur est survenue lors de la création du compte.";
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
            <h1>Créer un utilisateur</h1>
            <p>Ajoutez un compte avec un rôle adapté à ses responsabilités.</p>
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
                    <label>Statut du compte</label>
                    <select name="actif">
                        <option value="1" <?= $actif === '1' ? 'selected' : '' ?>>Actif</option>
                        <option value="0" <?= $actif === '0' ? 'selected' : '' ?>>Désactivé</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Mot de passe (min. 8 caractères) *</label>
                    <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label>Confirmer le mot de passe *</label>
                    <input type="password" name="confirmation" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <div class="form-actions">
                <a href="liste.php" class="btn-reset">Annuler</a>
                <button type="submit" class="btn-primary">Créer le compte</button>
            </div>
        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
