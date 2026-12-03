<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin', 'consultation']);

require_once '../includes/academique.php';

$pageTitle = "Résultats académiques";

$annees = getAnneesAcademiques($pdo);
$anneeIdParam = filter_input(INPUT_GET, 'annee_id', FILTER_VALIDATE_INT);
$resolvedYear = resolveAnneeId($pdo, $anneeIdParam ?: null);
$anneeCourante = $resolvedYear ? getAnneeAcademiqueById($pdo, $resolvedYear) : null;

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();
$semestres = getSemestresList($pdo);

$filiereFilter = $_GET['filiere_id'] ?? '';
$semestreFilter = trim($_GET['semestre'] ?? '');
$search = trim($_GET['search'] ?? '');
$statutFilter = trim($_GET['statut'] ?? '');
$sort = $_GET['sort'] ?? 'moyenne_desc';

if ($semestreFilter === '' || !in_array($semestreFilter, $semestres, true)) {
    $semestreFilter = getSemestreActifParDefaut($pdo, $resolvedYear);
}

$filiereId = ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) ? (int)$filiereFilter : null;
if (!in_array($sort, ['moyenne_desc', 'moyenne_asc', 'nom_asc'], true)) {
    $sort = 'moyenne_desc';
}
if (!in_array($statutFilter, ['', 'Admis', 'Ajourné', 'Non évalué'], true)) {
    $statutFilter = '';
}

$resultats = getResultatsAcademiques($pdo, $filiereId, $semestreFilter, $search, $statutFilter, $sort, $resolvedYear);

$nbTotal = count($resultats);
$nbAdmis = 0;
$nbAjournes = 0;
$nbNonEvalues = 0;
$sommeMoyennes = 0.0;

foreach ($resultats as $r) {
    if ($r['moyenne'] === null) {
        $nbNonEvalues++;
    } else {
        $sommeMoyennes += $r['moyenne'];
        if ($r['statut']['label'] === 'Admis') {
            $nbAdmis++;
        } else {
            $nbAjournes++;
        }
    }
}

$nbEvalues = $nbAdmis + $nbAjournes;
$moyenneGlobale = $nbEvalues > 0 ? round($sommeMoyennes / $nbEvalues, 2) : null;

$exportQuery = http_build_query([
    'annee_id' => $resolvedYear ?? '',
    'filiere_id' => $filiereId ?? '',
    'semestre' => $semestreFilter,
    'search' => $search,
    'statut' => $statutFilter,
    'sort' => $sort,
]);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">ESPACE ACADÉMIQUE</span>
            <h1>Résultats académiques</h1>
            <p>
                Année : <span class="year-pill"><?= e($anneeCourante ? $anneeCourante['libelle'] : 'Non définie') ?></span>
                • <?= e($semestreFilter) ?>
            </p>
        </div>

        <div class="heading-actions">
            <a href="/gestion-etudiants/exports/resultats.php?<?= e($exportQuery) ?>" class="btn-secondary">
                Exporter CSV
            </a>

            <a href="/gestion-etudiants/classement/index.php?annee_id=<?= (int)$resolvedYear ?>&semestre=<?= urlencode($semestreFilter) ?><?= $filiereId ? '&filiere_id=' . $filiereId : '' ?>"
               class="btn-primary">
                Voir le classement
            </a>
        </div>
    </div>

    <section class="stats-grid-compact">
        <div class="stat-card">
            <div class="stat-top">
                <span>Étudiants affichés</span>
                <div class="stat-icon blue">♙</div>
            </div>
            <h2><?= number_format($nbTotal, 0, ',', ' ') ?></h2>
            <span class="stat-description"><?= e($semestreFilter) ?></span>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>Admis (≥ 10)</span>
                <div class="stat-icon green">✓</div>
            </div>
            <h2><?= number_format($nbAdmis, 0, ',', ' ') ?></h2>
            <span class="stat-description"><?= $nbEvalues > 0 ? round(($nbAdmis / $nbEvalues) * 100, 1) . '% des évalués' : 'Aucune évaluation' ?></span>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>Ajournés (&lt; 10)</span>
                <div class="stat-icon orange">!</div>
            </div>
            <h2><?= number_format($nbAjournes, 0, ',', ' ') ?></h2>
            <span class="stat-description"><?= $nbNonEvalues ?> non évalué(s)</span>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>Moyenne générale</span>
                <div class="stat-icon purple">◫</div>
            </div>
            <h2><?= $moyenneGlobale !== null ? number_format($moyenneGlobale, 2, ',', ' ') : '—' ?></h2>
            <span class="stat-description"><?= $moyenneGlobale !== null ? 'Sur 20 (données réelles)' : 'Données insuffisantes' ?></span>
        </div>
    </section>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Tableau des résultats — <?= e($semestreFilter) ?></h2>
                <p>Moyenne = SOMME(note × coefficient) / SOMME(coefficients). Le rang est calculé au sein de chaque filière.</p>
            </div>
        </div>

        <form method="GET" class="student-filters filters-6">
            <input type="text" name="search" placeholder="Rechercher matricule, nom ou prénom..."
                   value="<?= e($search) ?>">

            <select name="annee_id">
                <?php foreach ($annees as $an): ?>
                    <option value="<?= (int)$an['id'] ?>"
                        <?= (int)$resolvedYear === (int)$an['id'] ? 'selected' : '' ?>>
                        <?= e($an['libelle']) ?><?= (int)$an['est_active'] === 1 ? ' (Active)' : '' ?>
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
                    <option value="<?= e($sem) ?>" <?= $semestreFilter === $sem ? 'selected' : '' ?>>
                        <?= e($sem) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="statut">
                <option value="">Tous les statuts</option>
                <option value="Admis" <?= $statutFilter === 'Admis' ? 'selected' : '' ?>>Admis</option>
                <option value="Ajourné" <?= $statutFilter === 'Ajourné' ? 'selected' : '' ?>>Ajourné</option>
                <option value="Non évalué" <?= $statutFilter === 'Non évalué' ? 'selected' : '' ?>>Non évalué</option>
            </select>

            <select name="sort">
                <option value="moyenne_desc" <?= $sort === 'moyenne_desc' ? 'selected' : '' ?>>Moyenne décroissante</option>
                <option value="moyenne_asc" <?= $sort === 'moyenne_asc' ? 'selected' : '' ?>>Moyenne croissante</option>
                <option value="nom_asc" <?= $sort === 'nom_asc' ? 'selected' : '' ?>>Nom (A → Z)</option>
            </select>

            <button type="submit" class="btn-filter">Appliquer</button>
            <a href="index.php" class="btn-reset">Réinitialiser</a>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rang (Filière)</th>
                        <th>Matricule</th>
                        <th>Étudiant</th>
                        <th>Filière</th>
                        <th>Matières évaluées</th>
                        <th>Moyenne / 20</th>
                        <th>Statut</th>
                        <th>Bulletin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($resultats)): ?>
                        <?php foreach ($resultats as $res): ?>
                            <?php
                            $rangClass = '';
                            if ($res['rang'] === 1) {
                                $rangClass = 'rank-1';
                            } elseif ($res['rang'] === 2) {
                                $rangClass = 'rank-2';
                            } elseif ($res['rang'] === 3) {
                                $rangClass = 'rank-3';
                            }
                            ?>
                            <tr>
                                <td>
                                    <?php if ($res['rang'] !== null): ?>
                                        <span class="rank-badge <?= $rangClass ?>">
                                            <?= e(formatRang($res['rang'], $res['is_ex_aequo'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-neutral">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="matricule"><?= e($res['matricule']) ?></span></td>
                                <td><strong><?= e($res['prenom'] . ' ' . $res['nom']) ?></strong></td>
                                <td><?= e($res['filiere_nom']) ?></td>
                                <td><?= (int)$res['nb_matieres'] ?></td>
                                <td>
                                    <strong>
                                        <?= $res['moyenne'] !== null ? number_format($res['moyenne'], 2, ',', ' ') . ' / 20' : '—' ?>
                                    </strong>
                                </td>
                                <td>
                                    <span class="<?= e($res['statut']['class']) ?>">
                                        <?= e($res['statut']['label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/gestion-etudiants/bulletins/index.php?etudiant_id=<?= (int)$res['id'] ?>&semestre=<?= urlencode($semestreFilter) ?>&annee_id=<?= (int)$resolvedYear ?>"
                                       class="action-edit">
                                        Bulletin
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-state">Aucun étudiant ou résultat trouvé pour ces critères.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
