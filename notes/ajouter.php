<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../includes/academique.php';

$pageTitle = "Saisir une note";
$erreurs = [];

$anneeActive = getAnneeAcademiqueActive($pdo);

$etudiants = $pdo->query("
    SELECT e.id, e.matricule, e.nom, e.prenom, e.filiere_id, f.nom AS filiere_nom
    FROM etudiants e
    INNER JOIN filieres f ON f.id = e.filiere_id
    ORDER BY e.nom ASC, e.prenom ASC
")->fetchAll();

$matieres = $pdo->query("
    SELECT m.id, m.nom, m.coefficient, m.filiere_id, f.nom AS filiere_nom
    FROM matieres m
    INNER JOIN filieres f ON f.id = m.filiere_id
    ORDER BY f.nom ASC, m.nom ASC
")->fetchAll();

$semestres = getSemestresList($pdo);

$etudiant_id = '';
$matiere_id = '';
$note = '';
$semestre = 'Semestre 1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
    }

    if (!$anneeActive) {
        $erreurs[] = "Aucune année académique active n'est configurée.";
    }

    $etudiant_id = $_POST['etudiant_id'] ?? '';
    $matiere_id = $_POST['matiere_id'] ?? '';
    $note = trim($_POST['note'] ?? '');
    $semestre = trim($_POST['semestre'] ?? '');

    if ($etudiant_id === '' || !ctype_digit((string)$etudiant_id)) {
        $erreurs[] = "Veuillez sélectionner un étudiant valide.";
    }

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
        $etuStmt = $pdo->prepare("SELECT id, nom, prenom, matricule, filiere_id FROM etudiants WHERE id = ?");
        $etuStmt->execute([(int)$etudiant_id]);
        $etuRow = $etuStmt->fetch();

        $matStmt = $pdo->prepare("SELECT id, nom, filiere_id FROM matieres WHERE id = ?");
        $matStmt->execute([(int)$matiere_id]);
        $matRow = $matStmt->fetch();

        if (!$etuRow) {
            $erreurs[] = "L'étudiant sélectionné n'existe pas.";
        }
        if (!$matRow) {
            $erreurs[] = "La matière sélectionnée n'existe pas.";
        }
        if ($etuRow && $matRow && (int)$etuRow['filiere_id'] !== (int)$matRow['filiere_id']) {
            $erreurs[] = "Incohérence académique : la matière sélectionnée n'appartient pas à la filière de l'étudiant.";
        }
    }

    if (empty($erreurs)) {
        $dupStmt = $pdo->prepare("
            SELECT id FROM notes
            WHERE etudiant_id = ? AND matiere_id = ? AND semestre = ? AND annee_academique_id = ?
        ");
        $dupStmt->execute([(int)$etudiant_id, (int)$matiere_id, $semestre, (int)$anneeActive['id']]);
        if ($dupStmt->fetch()) {
            $erreurs[] = "Une note existe déjà pour cet étudiant dans cette matière, ce semestre et cette année académique.";
        }
    }

    if (empty($erreurs)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO notes (etudiant_id, matiere_id, note, semestre, annee_academique_id)
                VALUES (:etudiant_id, :matiere_id, :note, :semestre, :annee_id)
            ");
            $stmt->execute([
                'etudiant_id' => (int)$etudiant_id,
                'matiere_id' => (int)$matiere_id,
                'note' => round((float)$note, 2),
                'semestre' => $semestre,
                'annee_id' => (int)$anneeActive['id'],
            ]);

            $newNoteId = (int)$pdo->lastInsertId();
            logActivity(
                $pdo,
                'Ajout note',
                'note',
                $newNoteId,
                "{$etuRow['matricule']} — {$matRow['nom']} : " . round((float)$note, 2) . "/20 ($semestre, {$anneeActive['libelle']})"
            );

            header('Location: liste.php?success=ajout');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $erreurs[] = "Une note existe déjà pour cet étudiant dans cette matière, ce semestre et cette année.";
            } else {
                $erreurs[] = "Une erreur est survenue lors de l'enregistrement.";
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
            <h1>Saisir une note</h1>
            <p>
                Année active :
                <span class="year-pill"><?= e($anneeActive ? $anneeActive['libelle'] : 'Non définie') ?></span>
            </p>
        </div>

        <a href="liste.php" class="btn-reset">Retour à la liste</a>
    </div>

    <section class="content-card form-card">

        <div class="content-card-header">
            <div>
                <h2>Détails de l'évaluation</h2>
                <p>La note doit être comprise entre 0 et 20. Les matières sont filtrées selon la filière de l'étudiant.</p>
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
                    <label>Étudiant *</label>
                    <select name="etudiant_id" id="etudiantSelect" required>
                        <option value="">Sélectionner un étudiant</option>
                        <?php foreach ($etudiants as $etu): ?>
                            <option value="<?= (int)$etu['id'] ?>"
                                    data-filiere-id="<?= (int)$etu['filiere_id'] ?>"
                                <?= (string)$etudiant_id === (string)$etu['id'] ? 'selected' : '' ?>>
                                <?= e($etu['matricule'] . ' — ' . $etu['prenom'] . ' ' . $etu['nom'] . ' (' . $etu['filiere_nom'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Matière *</label>
                    <select name="matiere_id" id="matiereSelect" required>
                        <option value="">Sélectionner une matière</option>
                        <?php foreach ($matieres as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"
                                    data-filiere-id="<?= (int)$m['filiere_id'] ?>"
                                <?= (string)$matiere_id === (string)$m['id'] ? 'selected' : '' ?>>
                                <?= e($m['nom'] . ' — ' . $m['filiere_nom'] . ' (coef. ' . $m['coefficient'] . ')') ?>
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
                <button type="submit" class="btn-primary">Enregistrer la note</button>
            </div>
        </form>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const etuSelect = document.getElementById('etudiantSelect');
    const matSelect = document.getElementById('matiereSelect');
    if (!etuSelect || !matSelect) return;

    const filterMatieres = () => {
        const selectedOption = etuSelect.options[etuSelect.selectedIndex];
        const filiereId = selectedOption ? selectedOption.getAttribute('data-filiere-id') : '';

        Array.from(matSelect.options).forEach((opt) => {
            if (!opt.value) {
                opt.hidden = false;
                return;
            }
            const optFiliere = opt.getAttribute('data-filiere-id');
            const match = !filiereId || optFiliere === filiereId;
            opt.hidden = !match;
            opt.disabled = !match;
            if (!match && opt.selected) {
                matSelect.value = '';
            }
        });
    };

    etuSelect.addEventListener('change', filterMatieres);
    filterMatieres();
});
</script>

<?php include '../includes/footer.php'; ?>
