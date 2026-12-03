<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin', 'consultation']);

require_once '../includes/academique.php';

$pageTitle = "Classement des étudiants";

$annees = getAnneesAcademiques($pdo);
$anneeIdParam = filter_input(INPUT_GET, 'annee_id', FILTER_VALIDATE_INT);
$resolvedYear = resolveAnneeId($pdo, $anneeIdParam ?: null);
$anneeCourante = $resolvedYear ? getAnneeAcademiqueById($pdo, $resolvedYear) : null;

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();
$semestres = getSemestresList($pdo);

$selectedFiliereId = filter_input(INPUT_GET, 'filiere_id', FILTER_VALIDATE_INT);
if (!$selectedFiliereId && !empty($filieres)) {
    $selectedFiliereId = (int)$filieres[0]['id'];
}

$selectedSemestre = trim($_GET['semestre'] ?? '');
if ($selectedSemestre === '' || !in_array($selectedSemestre, $semestres, true)) {
    $selectedSemestre = getSemestreActifParDefaut($pdo, $resolvedYear);
}

$selectedFiliereNom = '';
foreach ($filieres as $f) {
    if ((int)$f['id'] === (int)$selectedFiliereId) {
        $selectedFiliereNom = $f['nom'];
        break;
    }
}

$classement = ($selectedFiliereId && $selectedFiliereNom !== '')
    ? getClassementFiliereSemestre($pdo, (int)$selectedFiliereId, $selectedSemestre, $resolvedYear)
    : [];

$topTrois = array_values(array_filter(
    $classement,
    static fn(array $item): bool => $item['rang'] !== null && $item['rang'] <= 3
));

$exportQuery = http_build_query([
    'annee_id' => $resolvedYear ?? '',
    'filiere_id' => $selectedFiliereId ?? '',
    'semestre' => $selectedSemestre,
]);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">PALMARÈS ACADÉMIQUE</span>
            <h1>Classement des étudiants</h1>
            <p>
                Année : <span class="year-pill"><?= e($anneeCourante ? $anneeCourante['libelle'] : 'Non définie') ?></span>
                • Classement officiel par filière et semestre.
            </p>
        </div>

        <div class="heading-actions">
            <?php if ($selectedFiliereId): ?>
                <a href="/gestion-etudiants/exports/classement.php?<?= e($exportQuery) ?>" class="btn-secondary">
                    Exporter CSV
                </a>
            <?php endif; ?>

            <a href="/gestion-etudiants/resultats/index.php?annee_id=<?= (int)$resolvedYear ?>&semestre=<?= urlencode($selectedSemestre) ?><?= $selectedFiliereId ? '&filiere_id=' . (int)$selectedFiliereId : '' ?>"
               class="btn-reset">
                Retour aux résultats
            </a>
        </div>
    </div>

    <section class="content-card" style="margin-bottom: 24px;">
        <form method="GET" class="student-filters filters-5">
            <select name="annee_id" required>
                <?php foreach ($annees as $an): ?>
                    <option value="<?= (int)$an['id'] ?>"
                        <?= (int)$resolvedYear === (int)$an['id'] ? 'selected' : '' ?>>
                        <?= e($an['libelle']) ?><?= (int)$an['est_active'] === 1 ? ' (Active)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="filiere_id" required>
                <?php if (empty($filieres)): ?>
                    <option value="">Aucune filière disponible</option>
                <?php else: ?>
                    <?php foreach ($filieres as $fil): ?>
                        <option value="<?= (int)$fil['id'] ?>"
                            <?= (int)$selectedFiliereId === (int)$fil['id'] ? 'selected' : '' ?>>
                            <?= e($fil['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>

            <select name="semestre" required>
                <?php foreach ($semestres as $sem): ?>
                    <option value="<?= e($sem) ?>" <?= $selectedSemestre === $sem ? 'selected' : '' ?>>
                        <?= e($sem) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-filter">Afficher le classement</button>
            <a href="index.php" class="btn-reset">Réinitialiser</a>
        </form>
    </section>

    <?php if (!empty($topTrois)): ?>
        <section class="podium-grid">
            <?php foreach (array_slice($topTrois, 0, 3) as $top): ?>
                <?php $podiumClass = 'top-' . min(3, (int)$top['rang']); ?>
                <article class="podium-card <?= $podiumClass ?>">
                    <div class="podium-top">
                        <span class="rank-badge rank-<?= min(3, (int)$top['rang']) ?>">
                            <?= e(formatRang($top['rang'], $top['is_ex_aequo'])) ?>
                        </span>
                        <span class="<?= e($top['statut']['class']) ?>">
                            <?= e($top['statut']['label']) ?>
                        </span>
                    </div>

                    <h3><?= e($top['prenom'] . ' ' . $top['nom']) ?></h3>
                    <p class="podium-meta">
                        <?= e($top['matricule']) ?> • <?= e($top['filiere_nom']) ?> • <?= (int)$top['nb_matieres'] ?> matière(s)
                    </p>

                    <div class="podium-score">
                        <span>Moyenne générale</span>
                        <strong><?= number_format($top['moyenne'], 2, ',', ' ') ?>/20</strong>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>
                    <?= $selectedFiliereNom !== '' ? e($selectedFiliereNom) . ' — ' . e($selectedSemestre) : 'Classement' ?>
                </h2>
                <p>Les étudiants ayant exactement la même moyenne obtiennent le même rang.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Matricule</th>
                        <th>Nom complet</th>
                        <th>Matières évaluées</th>
                        <th>Moyenne / 20</th>
                        <th>Statut</th>
                        <th>Bulletin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($classement)): ?>
                        <?php foreach ($classement as $item): ?>
                            <?php
                            $rankClass = '';
                            if ($item['rang'] === 1) {
                                $rankClass = 'rank-1';
                            } elseif ($item['rang'] === 2) {
                                $rankClass = 'rank-2';
                            } elseif ($item['rang'] === 3) {
                                $rankClass = 'rank-3';
                            }
                            ?>
                            <tr>
                                <td>
                                    <?php if ($item['rang'] !== null): ?>
                                        <span class="rank-badge <?= $rankClass ?>">
                                            <?= e(formatRang($item['rang'], $item['is_ex_aequo'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-neutral">Non classé</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="matricule"><?= e($item['matricule']) ?></span></td>
                                <td><strong><?= e($item['prenom'] . ' ' . $item['nom']) ?></strong></td>
                                <td><?= (int)$item['nb_matieres'] ?></td>
                                <td>
                                    <strong>
                                        <?= $item['moyenne'] !== null ? number_format($item['moyenne'], 2, ',', ' ') . ' / 20' : '—' ?>
                                    </strong>
                                </td>
                                <td>
                                    <span class="<?= e($item['statut']['class']) ?>">
                                        <?= e($item['statut']['label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/gestion-etudiants/bulletins/index.php?etudiant_id=<?= (int)$item['id'] ?>&semestre=<?= urlencode($selectedSemestre) ?>&annee_id=<?= (int)$resolvedYear ?>"
                                       class="action-edit">
                                        Voir bulletin
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-state">
                                Aucun étudiant enregistré dans cette filière.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
