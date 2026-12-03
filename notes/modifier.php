<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../includes/academique.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: liste.php?error=introuvable');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        n.*,
        a.libelle AS annee_libelle,
        a.statut AS annee_statut,
        e.matricule,
        e.nom AS etudiant_nom,
        e.prenom AS etudiant_prenom,
        e.filiere_id,
        f.nom AS filiere_nom
    FROM notes n
    INNER JOIN annees_academiques a ON a.id = n.annee_academique_id
    INNER JOIN etudiants e ON e.id = n.etudiant_id
    INNER JOIN filieres f ON f.id = e.filiere_id
    WHERE n.id = ?
");
$stmt->execute([$id]);
$noteRow = $stmt->fetch();

if (!$noteRow) {
    header('Location: liste.php?error=introuvable');
    exit;
}

if ($noteRow['annee_statut'] === 'archivee') {
    header('Location: liste.php?error=archivee');
    exit;
}

$pageTitle = "Modifier une note";
$erreurs = [];

$matStmt = $pdo->prepare("
    SELECT id, nom, coefficient
    FROM matieres
    WHERE filiere_id = ?
    ORDER BY nom ASC
");
$matStmt->execute([(int)$noteRow['filiere_id']]);
$matieres = $matStmt->fetchAll();

$semestres = getSemestresList($pdo);

$matiere_id = (string)$noteRow['matiere_id'];
$note = (string)$noteRow['note'];
$semestre = $noteRow['semestre'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
    }

    $matiere_id = $_POST['matiere_id'] ?? '';
    $note = trim($_POST['note'] ?? '');
    $semestre = trim($_POST['semestre'] ?? '');

    if ($matiere_id === '' || !ctype_digit((string)$matiere_id)) {
        $erreurs[] = "Veuillez sélectionner une matière valide.";
    }

    if ($note === '' || !is_numeric($note) || (float)$note < 0 || (float)$note > 20) {
        $erreurs[] = "La note doit être comprise entre 0 et 20.";
    }

    if ($semestre === '') {
        $erreurs[] = "Le semestre est obligatoire.";
    }

    if (empty($erreurs)) {
        $checkMat = $pdo->prepare("SELECT id, nom, filiere_id FROM matieres WHERE id = ?");
        $checkMat->execute([(int)$matiere_id]);
        $matData = $checkMat->fetch();

        if (!$matData || (int)$matData['filiere_id'] !== (int)$noteRow['filiere_id']) {
            $erreurs[] = "La matière doit appartenir à la filière de l'étudiant.";
        }
    }

    if (empty($erreurs)) {
        $dupStmt = $pdo->prepare("
            SELECT id FROM notes
            WHERE etudiant_id = ? AND matiere_id = ? AND semestre = ? AND annee_academique_id = ? AND id <> ?
        ");
        $dupStmt->execute([
            (int)$noteRow['etudiant_id'],
            (int)$matiere_id,
            $semestre,
            (int)$noteRow['annee_academique_id'],
            $id,
        ]);
        if ($dupStmt->fetch()) {
            $erreurs[] = "Une autre note existe déjà pour cet étudiant dans cette matière, ce semestre et cette année.";
        }
    }

    if (empty($erreurs)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE notes
                SET matiere_id = :matiere_id, note = :note, semestre = :semestre
                WHERE id = :id
            ");
            $updateStmt->execute([
                'matiere_id' => (int)$matiere_id,
                'note' => round((float)$note, 2),
                'semestre' => $semestre,
                'id' => $id,
            ]);

            logActivity(
                $pdo,
                'Modification note',
                'note',
                $id,
                "{$noteRow['matricule']} — {$matData['nom']} : " . round((float)$note, 2) . "/20 ($semestre, {$noteRow['annee_libelle']})"
            );

            header('Location: liste.php?success=modification');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Une note existe déjà pour cet étudiant dans cette matière, ce semestre et cette année.";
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
            <span class="eyebrow">ÉVALUATIONS ACADÉMIQUES</span>
            <h1>Modifier une note</h1>
            <p>
                Étudiant : <strong><?= e($noteRow['etudiant_prenom'] . ' ' . $noteRow['etudiant_nom']) ?></strong>
                (<span class="matricule"><?= e($noteRow['matricule']) ?></span>) — <?= e($noteRow['annee_libelle']) ?>
            </p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Détails de l'évaluation</h2>
                <p>La note doit être comprise entre 0 et 20.</p>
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
                    <label>Matière *</label>
                    <select name="matiere_id" required>
                        <option value="">Sélectionner une matière</option>
                        <?php foreach ($matieres as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"
                                <?= (string)$matiere_id === (string)$m['id'] ? 'selected' : '' ?>>
                                <?= e($m['nom'] . ' (coef. ' . $m['coefficient'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Note / 20 *</label>
                    <input type="number" name="note" step="0.01" min="0" max="20" required
                           value="<?= e($note) ?>">
                </div>

                <div class="form-group">
                    <label>Semestre *</label>
                    <select name="semestre" required>
                        <?php foreach ($semestres as $semOpt): ?>
                            <option value="<?= e($semOpt) ?>" <?= $semestre === $semOpt ? 'selected' : '' ?>>
                                <?= e($semOpt) ?>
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
