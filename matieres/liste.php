<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$pageTitle = "Gestion des matières";

$search = trim($_GET['search'] ?? '');
$filiereFilter = $_GET['filiere_id'] ?? '';

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(m.nom LIKE :search OR f.nom LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) {
    $where[] = "m.filiere_id = :filiere_id";
    $params['filiere_id'] = (int)$filiereFilter;
} else {
    $filiereFilter = '';
}

$sql = "
    SELECT
        m.id,
        m.nom,
        m.coefficient,
        f.nom AS filiere_nom,
        COUNT(n.id) AS total_notes
    FROM matieres m
    INNER JOIN filieres f ON f.id = m.filiere_id
    LEFT JOIN notes n ON n.matiere_id = m.id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' GROUP BY m.id, m.nom, m.coefficient, f.nom ORDER BY f.nom ASC, m.nom ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$matieres = $stmt->fetchAll();

$totalMatieres = (int)$pdo->query("SELECT COUNT(*) FROM matieres")->fetchColumn();
$totalNotes = (int)$pdo->query("SELECT COUNT(*) FROM notes")->fetchColumn();
$avgCoeff = $pdo->query("SELECT ROUND(AVG(coefficient), 2) FROM matieres")->fetchColumn();

$successMessages = [
    'ajout' => "La matière a été enregistrée avec succès.",
    'modification' => "La matière a été modifiée avec succès.",
    'suppression' => "La matière a été supprimée avec succès.",
];

$errorMessages = [
    'introuvable' => "La matière demandée est introuvable.",
    'dependances' => "Suppression refusée : cette matière possède déjà des notes enregistrées.",
    'suppression' => "Impossible de supprimer cette matière.",
    'csrf' => "Action refusée : jeton de sécurité invalide.",
];

$successMsg = $successMessages[$_GET['success'] ?? ''] ?? '';
$errorMsg = $errorMessages[$_GET['error'] ?? ''] ?? '';

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">UNITÉS D'ENSEIGNEMENT</span>
            <h1>Gestion des matières</h1>
            <p>Administrez les matières, leurs coefficients et les filières associées.</p>
        </div>

        <a href="ajouter.php" class="btn-primary">+ Ajouter une matière</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success"><p><?= e($successMsg) ?></p></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert-error"><p><?= e($errorMsg) ?></p></div>
    <?php endif; ?>

    <section class="student-stats">
        <div class="student-stat-card">
            <span>Total matières</span>
            <strong><?= number_format($totalMatieres, 0, ',', ' ') ?></strong>
            <small>Unités d'enseignement</small>
        </div>

        <div class="student-stat-card">
            <span>Notes enregistrées</span>
            <strong><?= number_format($totalNotes, 0, ',', ' ') ?></strong>
            <small>Évaluations saisies</small>
        </div>

        <div class="student-stat-card">
            <span>Coefficient moyen</span>
            <strong><?= $avgCoeff !== null ? number_format((float)$avgCoeff, 2, ',', ' ') : '—' ?></strong>
            <small>Pondération moyenne</small>
        </div>
    </section>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Liste des matières</h2>
                <p><?= count($matieres) ?> matière(s) affichée(s).</p>
            </div>
        </div>

        <form method="GET" class="student-filters filters-4">
            <input type="text" name="search" placeholder="Rechercher une matière ou une filière..."
                   value="<?= e($search) ?>">

            <select name="filiere_id">
                <option value="">Toutes les filières</option>
                <?php foreach ($filieres as $fil): ?>
                    <option value="<?= (int)$fil['id'] ?>"
                        <?= (string)$filiereFilter === (string)$fil['id'] ? 'selected' : '' ?>>
                        <?= e($fil['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-filter">Filtrer</button>
            <a href="liste.php" class="btn-reset">Réinitialiser</a>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Filière</th>
                        <th>Coefficient</th>
                        <th>Notes enregistrées</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($matieres)): ?>
                        <?php foreach ($matieres as $mat): ?>
                            <tr>
                                <td><strong><?= e($mat['nom']) ?></strong></td>
                                <td><?= e($mat['filiere_nom']) ?></td>
                                <td><span class="matricule"><?= number_format((float)$mat['coefficient'], 2) ?></span></td>
                                <td><span class="gender-badge"><?= (int)$mat['total_notes'] ?> note(s)</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="modifier.php?id=<?= (int)$mat['id'] ?>" class="action-edit">Modifier</a>

                                        <form method="POST" action="supprimer.php"
                                              onsubmit="return confirm('Confirmez-vous la suppression de la matière « <?= e($mat['nom']) ?> » ?');">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="id" value="<?= (int)$mat['id'] ?>">
                                            <button type="submit" class="action-delete">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">Aucune matière trouvée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
