<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM matieres WHERE id = ?");
$stmt->execute([$id]);
$matiere = $stmt->fetch();

if (!$matiere) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$pageTitle = "Modifier une matière";
$erreurs = [];

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();

$nom = $matiere['nom'];
$coefficient = (string)$matiere['coefficient'];
$filiere_id = (string)$matiere['filiere_id'];

$notesStmt = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE matiere_id = ?");
$notesStmt->execute([$id]);
$nbNotesLiees = (int)$notesStmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
    }

    $nom = trim($_POST['nom'] ?? '');
    $coefficient = trim($_POST['coefficient'] ?? '');
    $filiere_id = $_POST['filiere_id'] ?? '';

    if ($nom === '') {
        $erreurs[] = "Le nom de la matière est obligatoire.";
    }

    if ($coefficient === '' || !is_numeric($coefficient) || (float)$coefficient <= 0) {
        $erreurs[] = "Le coefficient doit être strictement positif.";
    }

    if ($filiere_id === '' || !ctype_digit((string)$filiere_id)) {
        $erreurs[] = "Veuillez sélectionner une filière.";
    }

    if (empty($erreurs)) {
        $checkFiliere = $pdo->prepare("SELECT id FROM filieres WHERE id = ?");
        $checkFiliere->execute([(int)$filiere_id]);

        if (!$checkFiliere->fetch()) {
            $erreurs[] = "La filière sélectionnée n'existe pas.";
        }
    }

    if (empty($erreurs) && $nbNotesLiees > 0 && (int)$filiere_id !== (int)$matiere['filiere_id']) {
        $erreurs[] = "Impossible de changer la filière d'une matière qui possède déjà des notes enregistrées.";
    }

    if (empty($erreurs)) {
        $dupStmt = $pdo->prepare("SELECT id FROM matieres WHERE LOWER(nom) = LOWER(?) AND filiere_id = ? AND id <> ?");
        $dupStmt->execute([$nom, (int)$filiere_id, $id]);
        if ($dupStmt->fetch()) {
            $erreurs[] = "Une autre matière porte déjà ce nom dans cette filière.";
        }
    }

    if (empty($erreurs)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE matieres
                SET nom = :nom, coefficient = :coefficient, filiere_id = :filiere_id
                WHERE id = :id
            ");
            $updateStmt->execute([
                'nom' => $nom,
                'coefficient' => round((float)$coefficient, 2),
                'filiere_id' => (int)$filiere_id,
                'id' => $id,
            ]);

            logActivity($pdo, 'Modification matière', 'matiere', $id, "$nom (coef. $coefficient)");

            header('Location: liste.php?success=modification');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erreurs[] = "Une erreur est survenue lors de la mise à jour.";
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">UNITÉS D'ENSEIGNEMENT</span>
            <h1>Modifier une matière</h1>
            <p>Mettez à jour « <?= e($matiere['nom']) ?> ».</p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Informations de la matière</h2>
                <p><?= $nbNotesLiees ?> note(s) enregistrée(s) pour cette matière.</p>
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
                <div class="form-group">
                    <label>Nom de la matière *</label>
                    <input type="text" name="nom" required value="<?= e($nom) ?>">
                </div>

                <div class="form-group">
                    <label>Coefficient *</label>
                    <input type="number" name="coefficient" step="0.5" min="0.1" max="20" required
                           value="<?= e($coefficient) ?>">
                </div>

                <div class="form-group full-width">
                    <label>Filière *</label>
                    <select name="filiere_id" required>
                        <option value="">Sélectionner une filière</option>
                        <?php foreach ($filieres as $f): ?>
                            <option value="<?= (int)$f['id'] ?>"
                                <?= (string)$filiere_id === (string)$f['id'] ? 'selected' : '' ?>>
                                <?= e($f['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
