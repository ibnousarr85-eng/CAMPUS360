<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin', 'consultation']);

require_once '../includes/academique.php';

$pageTitle = "Historique académique";

$annees = getAnneesAcademiques($pdo);
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();
$semestres = getSemestresList($pdo);

$selectedAnneeId = filter_input(INPUT_GET, 'annee_id', FILTER_VALIDATE_INT);
if (!$selectedAnneeId && !empty($annees)) {
    // Préférer une année archivée s'il en existe, sinon l'année active
    foreach ($annees as $an) {
        if ($an['statut'] === 'archivee') {
            $selectedAnneeId = (int)$an['id'];
            break;
        }
    }
    if (!$selectedAnneeId) {
        $selectedAnneeId = (int)$annees[0]['id'];
    }
}

$anneeCourante = $selectedAnneeId ? getAnneeAcademiqueById($pdo, (int)$selectedAnneeId) : null;

$filiereFilter = $_GET['filiere_id'] ?? '';
$filiereId = ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) ? (int)$filiereFilter : null;

$selectedSemestre = trim($_GET['semestre'] ?? '');
if ($selectedSemestre === '' || !in_array($selectedSemestre, $semestres, true)) {
    $selectedSemestre = getSemestreActifParDefaut($pdo, $selectedAnneeId ?: null);
}

$search = trim($_GET['search'] ?? '');
$detailEtudiantId = filter_input(INPUT_GET, 'detail_etudiant_id', FILTER_VALIDATE_INT);

$resultats = $selectedAnneeId
    ? getResultatsAcademiques($pdo, $filiereId, $selectedSemestre, $search, '', 'moyenne_desc', (int)$selectedAnneeId)
    : [];

$detailNotes = null;
$detailEtudiant = null;
if ($detailEtudiantId && $selectedAnneeId) {
    $etuStmt = $pdo->prepare("
        SELECT e.*, f.nom AS filiere_nom
        FROM etudiants e
        INNER JOIN filieres f ON f.id = e.filiere_id
        WHERE e.id = ?
    ");
    $etuStmt->execute([$detailEtudiantId]);
    $detailEtudiant = $etuStmt->fetch();
    if ($detailEtudiant) {
        $detailNotes = calculerMoyenneEtudiant($pdo, (int)$detailEtudiantId, $selectedSemestre, (int)$selectedAnneeId);
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">ARCHIVES &amp; CONSULTATION</span>
            <h1>Historique académique</h1>
            <p>Consultez les anciennes notes, moyennes, classements et réimprimez les bulletins en lecture seule.</p>
        </div>

        <?php if ($anneeCourante): ?>
            <span class="year-pill">
                Année : <?= e($anneeCourante['libelle']) ?>
                (<?= $anneeCourante['statut'] === 'archivee' ? 'Archivée' : ($anneeCourante['est_active'] ? 'Active' : 'Inactive') ?>)
            </span>
        <?php endif; ?>
    </div>

    <section class="content-card" style="margin-bottom: 24px;">
        <div class="content-card-header">
            <div>
                <h2>Critères d'archive</h2>
                <p>Les résultats historiques sont protégés en lecture seule pour préserver l'intégrité des archives.</p>
            </div>
        </div>

        <form method="GET" class="student-filters filters-5">
            <select name="annee_id" required>
                <?php foreach ($annees as $an): ?>
                    <option value="<?= (int)$an['id'] ?>"
                        <?= (int)$selectedAnneeId === (int)$an['id'] ? 'selected' : '' ?>>
                        <?= e($an['libelle']) ?>
                        <?= (int)$an['est_active'] === 1 ? ' (Active)' : ($an['statut'] === 'archivee' ? ' (Archivée)' : '') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="filiere_id">
                <option value="">Toutes les filières</option>
                <?php foreach ($filieres as $fil): ?>
                    <option value="<?= (int)$fil['id'] ?>"
                        <?= (string)$filiereId === (string)$fil['id'] ? 'selected' : '' ?>>
                        <?= e($fil['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="semestre">
                <?php foreach ($semestres as $sem): ?>
                    <option value="<?= e($sem) ?>" <?= $selectedSemestre === $sem ? 'selected' : '' ?>>
                        <?= e($sem) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="search" placeholder="Rechercher matricule, nom ou prénom..."
                   value="<?= e($search) ?>">

            <button type="submit" class="btn-filter">Consulter</button>
        </form>
    </section>

    <?php if ($detailEtudiant && $detailNotes !== null): ?>
        <section class="content-card" style="margin-bottom: 24px; border-left: 4px solid #2563EB;">
            <div class="content-card-header">
                <div>
                    <h2>Détail des notes — <?= e($detailEtudiant['prenom'] . ' ' . $detailEtudiant['nom']) ?></h2>
                    <p>
                        <?= e($detailEtudiant['matricule']) ?> • <?= e($detailEtudiant['filiere_nom']) ?> •
                        <?= e($anneeCourante['libelle'] ?? '') ?> — <?= e($selectedSemestre) ?>
                    </p>
                </div>

                <a href="/gestion-etudiants/bulletins/index.php?etudiant_id=<?= (int)$detailEtudiant['id'] ?>&semestre=<?= urlencode($selectedSemestre) ?>&annee_id=<?= (int)$selectedAnneeId ?>"
                   class="btn-primary">
                    Réimprimer le bulletin
                </a>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Matière</th>
                            <th>Coefficient</th>
                            <th>Note / 20</th>
                            <th>Points pondérés</th>
                            <th>Appréciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($detailNotes['lignes'])): ?>
                            <?php foreach ($detailNotes['lignes'] as $l): ?>
                                <tr>
                                    <td><strong><?= e($l['matiere_nom']) ?></strong></td>
                                    <td><?= number_format($l['coefficient'], 2, ',', ' ') ?></td>
                                    <td><strong><?= number_format($l['note'], 2, ',', ' ') ?></strong></td>
                                    <td><?= number_format($l['points_ponderes'], 2, ',', ' ') ?></td>
                                    <td><?= e($l['appreciation']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">Aucune note enregistrée pour cette période.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <section class="content-card">
        <div class="content-card-header">
            <div>
                <h2>Résultats et classements archivés — <?= e($selectedSemestre) ?></h2>
                <p><?= count($resultats) ?> dossier(s) trouvé(s).</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rang (Filière)</th>
                        <th>Matricule</th>
                        <th>Étudiant</th>
                        <th>Filière</th>
                        <th>Matières</th>
                        <th>Moyenne / 20</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($resultats)): ?>
                        <?php foreach ($resultats as $res): ?>
                            <tr>
                                <td>
                                    <?php if ($res['rang'] !== null): ?>
                                        <span class="rank-badge"><?= e(formatRang($res['rang'], $res['is_ex_aequo'])) ?></span>
                                    <?php else: ?>
                                        <span class="badge-neutral">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="matricule"><?= e($res['matricule']) ?></span></td>
                                <td><strong><?= e($res['prenom'] . ' ' . $res['nom']) ?></strong></td>
                                <td><?= e($res['filiere_nom']) ?></td>
                                <td><?= (int)$res['nb_matieres'] ?></td>
                                <td>
                                    <strong><?= $res['moyenne'] !== null ? number_format($res['moyenne'], 2, ',', ' ') . ' / 20' : '—' ?></strong>
                                </td>
                                <td><span class="<?= e($res['statut']['class']) ?>"><?= e($res['statut']['label']) ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="index.php?annee_id=<?= (int)$selectedAnneeId ?>&filiere_id=<?= urlencode((string)$filiereFilter) ?>&semestre=<?= urlencode($selectedSemestre) ?>&search=<?= urlencode($search) ?>&detail_etudiant_id=<?= (int)$res['id'] ?>"
                                           class="action-edit">
                                            Notes
                                        </a>
                                        <a href="/gestion-etudiants/bulletins/index.php?etudiant_id=<?= (int)$res['id'] ?>&semestre=<?= urlencode($selectedSemestre) ?>&annee_id=<?= (int)$selectedAnneeId ?>"
                                           class="action-edit" style="background:#ECFDF5;color:#15803D;">
                                            Bulletin
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-state">Aucune donnée historique disponible pour cette sélection.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php include '../includes/footer.php'; ?>
