<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM filieres WHERE id = ?");
$stmt->execute([$id]);
$filiere = $stmt->fetch();

if (!$filiere) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$pageTitle = "Modifier une filière";
$erreurs = [];
$nom = $filiere['nom'];
$description = $filiere['description'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
    }

    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($nom === '') {
        $erreurs[] = "Le nom de la filière est obligatoire.";
    }

    if (empty($erreurs)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE filieres
                SET nom = :nom, description = :description
                WHERE id = :id
            ");
            $updateStmt->execute([
                'nom' => $nom,
                'description' => $description ?: null,
                'id' => $id,
            ]);

            logActivity($pdo, 'Modification filière', 'filiere', $id, $nom);

            header('Location: liste.php?success=modification');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Une autre filière porte déjà ce nom.";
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
            <span class="eyebrow">PROGRAMMES ACADÉMIQUES</span>
            <h1>Modifier une filière</h1>
            <p>Mettez à jour la filière « <?= e($filiere['nom']) ?> ».</p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Informations de la filière</h2>
                <p>Les champs marqués d'un astérisque sont obligatoires.</p>
            </div>
        </div>

        <?php if (!empty($erreurs)): ?>
            <div class="alert-error">
                <?php foreach ($erreurs as $erreur): ?>
                    <p><?= e($erreur) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="student-form">
            <?= csrfInput() ?>

            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Nom de la filière *</label>
                    <input type="text" name="nom" required value="<?= e($nom) ?>">
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?= e($description) ?></textarea>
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
