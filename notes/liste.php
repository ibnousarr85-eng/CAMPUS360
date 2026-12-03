<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../includes/academique.php';

$pageTitle = "Gestion des notes";

$search = trim($_GET['search'] ?? '');
$filiereFilter = $_GET['filiere_id'] ?? '';
$matiereFilter = $_GET['matiere_id'] ?? '';
$semestreFilter = trim($_GET['semestre'] ?? '');
$anneeFilter = $_GET['annee_id'] ?? '';

$annees = getAnneesAcademiques($pdo);
$anneeActive = getAnneeAcademiqueActive($pdo);

if ($anneeFilter === '' && $anneeActive) {
    $anneeFilter = (string)$anneeActive['id'];
}

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();
$matieres = $pdo->query("
    SELECT m.id, m.nom, f.nom AS filiere_nom
    FROM matieres m
    INNER JOIN filieres f ON f.id = m.filiere_id
    ORDER BY f.nom ASC, m.nom ASC
")->fetchAll();
$semestres = getSemestresList($pdo);

$where = [];
$params = [];

if ($anneeFilter !== '' && $anneeFilter !== 'all' && ctype_digit((string)$anneeFilter)) {
    $where[] = "n.annee_academique_id = :annee_id";
    $params['annee_id'] = (int)$anneeFilter;
}

if ($search !== '') {
    $where[] = "(e.nom LIKE :search OR e.prenom LIKE :search OR e.matricule LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) {
    $where[] = "e.filiere_id = :filiere_id";
    $params['filiere_id'] = (int)$filiereFilter;
} else {
    $filiereFilter = '';
}

if ($matiereFilter !== '' && ctype_digit((string)$matiereFilter)) {
    $where[] = "n.matiere_id = :matiere_id";
    $params['matiere_id'] = (int)$matiereFilter;
} else {
    $matiereFilter = '';
}

if ($semestreFilter !== '') {
    $where[] = "n.semestre = :semestre";
    $params['semestre'] = $semestreFilter;
}

$sql = "
    SELECT
        n.id,
        n.note,
        n.semestre,
        n.date_saisie,
        a.libelle AS annee_libelle,
        a.statut AS annee_statut,
        e.id AS etudiant_id,
        e.matricule,
        e.nom AS etudiant_nom,
        e.prenom AS etudiant_prenom,
        f.nom AS filiere_nom,
        m.nom AS matiere_nom,
        m.coefficient
    FROM notes n
    INNER JOIN annees_academiques a ON a.id = n.annee_academique_id
    INNER JOIN etudiants e ON e.id = n.etudiant_id
    INNER JOIN filieres f ON f.id = e.filiere_id
    INNER JOIN matieres m ON m.id = n.matiere_id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY n.date_saisie DESC, n.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notes = $stmt->fetchAll();

$nbNotes = count($notes);
$nbValides = 0;
$sommeNotes = 0.0;
foreach ($notes as $n) {
    $val = (float)$n['note'];
    $sommeNotes += $val;
    if ($val >= 10.0) {
        $nbValides++;
    }
}
$moyenneNotes = $nbNotes > 0 ? round($sommeNotes / $nbNotes, 2) : null;

$successMessages = [
    'ajout' => "La note a été enregistrée avec succès.",
    'modification' => "La note a été modifiée avec succès.",
    'suppression' => "La note a été supprimée avec succès.",
];

$errorMessages = [
    'introuvable' => "La note demandée est introuvable.",
    'archivee' => "Action refusée : les notes d'une année archivée sont en lecture seule.",
    'suppression' => "Impossible de supprimer cette note.",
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
            <span class="eyebrow">ÉVALUATIONS ACADÉMIQUES</span>
            <h1>Gestion des notes</h1>
            <p>
                Année active :
                <span class="year-pill"><?= e($anneeActive ? $anneeActive['libelle'] : 'Non définie') ?></span>
            </p>
        </div>

        <a href="ajouter.php" class="btn-primary">+ Saisir une note</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success"><p><?= e($successMsg) ?></p></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert-error"><p><?= e($errorMsg) ?></p></div>
    <?php endif; ?>

    <section class="student-stats">
        <div class="student-stat-card">
            <span>Notes affichées</span>
            <strong><?= number_format($nbNotes, 0, ',', ' ') ?></strong>
            <small>Selon les filtres actifs</small>
        </div>

        <div class="student-stat-card">
            <span>Moyenne des notes</span>
            <strong><?= $moyenneNotes !== null ? number_format($moyenneNotes, 2, ',', ' ') . '/20' : '—' ?></strong>
            <small>Moyenne arithmétique affichée</small>
        </div>

        <div class="student-stat-card">
            <span>Notes ≥ 10/20</span>
            <strong><?= number_format($nbValides, 0, ',', ' ') ?></strong>
            <small><?= $nbNotes > 0 ? round(($nbValides / $nbNotes) * 100, 1) . '% de validation' : 'Aucune note' ?></small>
        </div>
    </section>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Relevé des notes saisies</h2>
                <p><?= $nbNotes ?> note(s) trouvée(s).</p>
            </div>
        </div>

        <form method="GET" class="student-filters filters-6">
            <input type="text" name="search" placeholder="Rechercher étudiant ou matricule..."
                   value="<?= e($search) ?>">

            <select name="annee_id">
                <option value="all" <?= $anneeFilter === 'all' ? 'selected' : '' ?>>Toutes les années</option>
                <?php foreach ($annees as $an): ?>
                    <option value="<?= (int)$an['id'] ?>"
                        <?= (string)$anneeFilter === (string)$an['id'] ? 'selected' : '' ?>>
                        <?= e($an['libelle']) ?><?= (int)$an['est_active'] === 1 ? ' (Active)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="filiere_id">
                <option value="">Toutes les filières</option>
                <?php foreach ($filieres as $fil): ?>
                    <option value="<?= (int)$fil['id'] ?>"
                        <?= (string)$filiereFilter === (string)$fil['id'] ? 'selected' : '' ?>>
                        <?= e($fil['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="matiere_id">
                <option value="">Toutes les matières</option>
                <?php foreach ($matieres as $mat): ?>
                    <option value="<?= (int)$mat['id'] ?>"
                        <?= (string)$matiereFilter === (string)$mat['id'] ? 'selected' : '' ?>>
                        <?= e($mat['nom'] . ' (' . $mat['filiere_nom'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="semestre">
                <option value="">Tous les semestres</option>
                <?php foreach ($semestres as $sem): ?>
                    <option value="<?= e($sem) ?>"
                        <?= $semestreFilter === $sem ? 'selected' : '' ?>>
                        <?= e($sem) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-filter">Filtrer</button>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Filière</th>
                        <th>Matière</th>
                        <th>Année / Semestre</th>
                        <th>Note / 20</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($notes)): ?>
                        <?php foreach ($notes as $n): ?>
                            <?php
                            $val = (float)$n['note'];
                            $estArchivee = $n['annee_statut'] === 'archivee';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($n['etudiant_prenom'] . ' ' . $n['etudiant_nom']) ?></strong><br>
                                    <small><?= e($n['matricule']) ?></small>
                                </td>
                                <td><?= e($n['filiere_nom']) ?></td>
                                <td><?= e($n['matiere_nom']) ?> <small>(coef. <?= number_format((float)$n['coefficient'], 2) ?>)</small></td>
                                <td>
                                    <span class="matricule"><?= e($n['annee_libelle']) ?></span>
                                    <span class="gender-badge"><?= e($n['semestre']) ?></span>
                                </td>
                                <td><strong><?= number_format($val, 2, ',', ' ') ?></strong></td>
                                <td>
                                    <?php if ($val >= 10): ?>
                                        <span class="badge-success">Validé</span>
                                    <?php else: ?>
                                        <span class="badge-danger">À rattraper</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($estArchivee): ?>
                                        <span class="badge-warning">Archivée</span>
                                    <?php else: ?>
                                        <div class="action-buttons">
                                            <a href="modifier.php?id=<?= (int)$n['id'] ?>" class="action-edit">Modifier</a>

                                            <form method="POST" action="supprimer.php"
                                                  onsubmit="return confirm('Confirmez-vous la suppression de cette note ?');">
                                                <?= csrfInput() ?>
                                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                                <button type="submit" class="action-delete">Supprimer</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-state">Aucune note trouvée pour cette sélection.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
