<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

require_once '../includes/academique.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$annee = ($id && $id > 0) ? getAnneeAcademiqueById($pdo, $id) : null;

if (!$annee) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$pageTitle = "Modifier une année académique";
$erreurs = [];
$libelle = $annee['libelle'];
$date_debut = $annee['date_debut'] ?? '';
$date_fin = $annee['date_fin'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide.";
    }

    $libelle = trim($_POST['libelle'] ?? '');
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';

    if ($libelle === '' || !preg_match('/^\d{4}-\d{4}$/', $libelle)) {
        $erreurs[] = "Le libellé doit respecter le format AAAA-AAAA.";
    }

    if ($date_debut !== '' && $date_fin !== '' && $date_debut >= $date_fin) {
        $erreurs[] = "La date de début doit être antérieure à la date de fin.";
    }

    if (empty($erreurs)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE annees_academiques
                SET libelle = :libelle, date_debut = :date_debut, date_fin = :date_fin
                WHERE id = :id
            ");
            $stmt->execute([
                'libelle' => $libelle,
                'date_debut' => $date_debut ?: null,
                'date_fin' => $date_fin ?: null,
                'id' => $id,
            ]);

            logActivity($pdo, 'Modification année académique', 'annee_academique', $id, "Libellé : $libelle");

            header('Location: liste.php?success=modification');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Une autre année porte déjà ce libellé.";
            } else {
                $erreurs[] = "Erreur lors de la mise à jour.";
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
            <h1>Modifier l'année <?= e($annee['libelle']) ?></h1>
            <p>Mettez à jour les informations de l'année académique.</p>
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
                <div class="form-group full-width">
                    <label>Libellé *</label>
                    <input type="text" name="libelle" required value="<?= e($libelle) ?>">
                </div>

                <div class="form-group">
                    <label>Date de début</label>
                    <input type="date" name="date_debut" value="<?= e($date_debut) ?>">
                </div>

                <div class="form-group">
                    <label>Date de fin</label>
                    <input type="date" name="date_fin" value="<?= e($date_fin) ?>">
                </div>
            </div>

            <div class="form-actions">
                <a href="liste.php" class="btn-reset">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </div>
        </form>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
