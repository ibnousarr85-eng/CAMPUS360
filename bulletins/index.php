<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin', 'consultation']);

require_once '../includes/academique.php';

$pageTitle = "Bulletins de notes";

$etab = getParametresEtablissement($pdo);
$annees = getAnneesAcademiques($pdo);
$anneeIdParam = filter_input(INPUT_GET, 'annee_id', FILTER_VALIDATE_INT);
$resolvedYear = resolveAnneeId($pdo, $anneeIdParam ?: null);
$anneeCourante = $resolvedYear ? getAnneeAcademiqueById($pdo, $resolvedYear) : null;

$etudiants = $pdo->query("
    SELECT e.id, e.matricule, e.nom, e.prenom, f.nom AS filiere_nom
    FROM etudiants e
    INNER JOIN filieres f ON f.id = e.filiere_id
    ORDER BY e.nom ASC, e.prenom ASC
")->fetchAll();

$semestres = getSemestresList($pdo);

$selectedEtudiantId = filter_input(INPUT_GET, 'etudiant_id', FILTER_VALIDATE_INT);
$selectedSemestre = trim($_GET['semestre'] ?? '');

if ($selectedSemestre === '' || !in_array($selectedSemestre, $semestres, true)) {
    if ($selectedEtudiantId && $selectedEtudiantId > 0 && $resolvedYear) {
        $semEtuStmt = $pdo->prepare("SELECT semestre FROM notes WHERE etudiant_id = ? AND annee_academique_id = ? ORDER BY semestre ASC LIMIT 1");
        $semEtuStmt->execute([$selectedEtudiantId, $resolvedYear]);
        $firstSem = $semEtuStmt->fetchColumn();
        $selectedSemestre = $firstSem !== false ? (string)$firstSem : getSemestreActifParDefaut($pdo, $resolvedYear);
    } else {
        $selectedSemestre = getSemestreActifParDefaut($pdo, $resolvedYear);
    }
}

$etudiantInfo = null;
$calcul = null;
$rangInfo = null;
$totalEvaluesFiliere = 0;

if ($selectedEtudiantId && $selectedEtudiantId > 0) {
    $etuStmt = $pdo->prepare("
        SELECT e.*, f.nom AS filiere_nom
        FROM etudiants e
        INNER JOIN filieres f ON f.id = e.filiere_id
        WHERE e.id = ?
    ");
    $etuStmt->execute([$selectedEtudiantId]);
    $etudiantInfo = $etuStmt->fetch();

    if ($etudiantInfo) {
        $calcul = calculerMoyenneEtudiant($pdo, (int)$selectedEtudiantId, $selectedSemestre, $resolvedYear);
        $classementFiliere = getClassementFiliereSemestre($pdo, (int)$etudiantInfo['filiere_id'], $selectedSemestre, $resolvedYear);

        foreach ($classementFiliere as $row) {
            if ($row['rang'] !== null) {
                $totalEvaluesFiliere++;
            }
            if ((int)$row['id'] === (int)$selectedEtudiantId) {
                $rangInfo = $row;
            }
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading no-print">
        <div>
            <span class="eyebrow">ESPACE ACADÉMIQUE</span>
            <h1>Bulletins de notes</h1>
            <p>Générez et imprimez les bulletins officiels au format A4 / PDF.</p>
        </div>

        <?php if ($etudiantInfo): ?>
            <button type="button" onclick="window.print()" class="btn-primary">
                Imprimer / Enregistrer en PDF
            </button>
        <?php endif; ?>
    </div>

    <section class="content-card no-print" style="margin-bottom: 24px;">
        <form method="GET" class="student-filters filters-5">
            <select name="etudiant_id" required>
                <option value="">Sélectionner un étudiant</option>
                <?php foreach ($etudiants as $e): ?>
                    <option value="<?= (int)$e['id'] ?>"
                        <?= (int)$selectedEtudiantId === (int)$e['id'] ? 'selected' : '' ?>>
                        <?= e($e['matricule'] . ' — ' . $e['prenom'] . ' ' . $e['nom'] . ' (' . $e['filiere_nom'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="annee_id" required>
                <?php foreach ($annees as $an): ?>
                    <option value="<?= (int)$an['id'] ?>"
                        <?= (int)$resolvedYear === (int)$an['id'] ? 'selected' : '' ?>>
                        <?= e($an['libelle']) ?><?= (int)$an['est_active'] === 1 ? ' (Active)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="semestre" required>
                <?php foreach ($semestres as $sem): ?>
                    <option value="<?= e($sem) ?>" <?= $selectedSemestre === $sem ? 'selected' : '' ?>>
                        <?= e($sem) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-filter">Générer le bulletin</button>
            <a href="index.php" class="btn-reset">Réinitialiser</a>
        </form>
    </section>

    <?php if ($etudiantInfo && $calcul !== null): ?>
        <section class="bulletin-sheet">

            <header class="bulletin-header">
                <div class="bulletin-brand">
                    <?php if (!empty($etab['logo'])): ?>
                        <img src="<?= e($etab['logo']) ?>" alt="Logo" class="bulletin-logo-img">
                    <?php else: ?>
                        <div class="bulletin-logo">C</div>
                    <?php endif; ?>

                    <div>
                        <h2><?= e($etab['nom_etablissement']) ?></h2>
                        <p>
                            CAMPUS360<?= !empty($etab['devise']) ? ' — ' . e($etab['devise']) : '' ?>
                        </p>
                        <?php
                        $contactParts = array_filter([
                            $etab['adresse'] ?? '',
                            $etab['telephone'] ?? '',
                            $etab['email'] ?? '',
                            $etab['site_web'] ?? '',
                        ]);
                        if (!empty($contactParts)):
                        ?>
                            <p style="font-size: 11px; color: #64748B;">
                                <?= e(implode(' • ', $contactParts)) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bulletin-doc-title">
                    <span>RELEVÉ DE NOTES OFFICIEL</span>
                    <h3>Bulletin Semestriel</h3>
                    <small>
                        <?= e($anneeCourante ? $anneeCourante['libelle'] : '') ?> • <?= e($selectedSemestre) ?><br>
                        Édité le <?= date('d/m/Y') ?>
                    </small>
                </div>
            </header>

            <div class="bulletin-meta-grid">
                <div class="bulletin-meta-item">
                    <span>Nom &amp; Prénom</span>
                    <strong><?= e($etudiantInfo['prenom'] . ' ' . $etudiantInfo['nom']) ?></strong>
                </div>

                <div class="bulletin-meta-item">
                    <span>Matricule</span>
                    <strong><?= e($etudiantInfo['matricule']) ?></strong>
                </div>

                <div class="bulletin-meta-item">
                    <span>Filière</span>
                    <strong><?= e($etudiantInfo['filiere_nom']) ?></strong>
                </div>

                <div class="bulletin-meta-item">
                    <span>Année / Semestre</span>
                    <strong><?= e(($anneeCourante ? $anneeCourante['libelle'] . ' — ' : '') . $selectedSemestre) ?></strong>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Matière</th>
                            <th>Coefficient</th>
                            <th>Note / 20</th>
                            <th>Note pondérée</th>
                            <th>Appréciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($calcul['lignes'])): ?>
                            <?php foreach ($calcul['lignes'] as $ligne): ?>
                                <tr>
                                    <td><strong><?= e($ligne['matiere_nom']) ?></strong></td>
                                    <td><?= number_format($ligne['coefficient'], 2, ',', ' ') ?></td>
                                    <td><strong><?= number_format($ligne['note'], 2, ',', ' ') ?></strong></td>
                                    <td><?= number_format($ligne['points_ponderes'], 2, ',', ' ') ?></td>
                                    <td><?= e($ligne['appreciation']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <td><strong>TOTAL</strong></td>
                                <td><strong><?= number_format($calcul['somme_coeffs'], 2, ',', ' ') ?></strong></td>
                                <td>—</td>
                                <td><strong><?= number_format($calcul['somme_ponderee'], 2, ',', ' ') ?></strong></td>
                                <td><?= (int)$calcul['nb_matieres'] ?> matière(s) évaluée(s)</td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    Aucune note enregistrée pour cet étudiant en <?= e($selectedSemestre) ?>.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="bulletin-summary-grid">
                <div class="bulletin-summary-box">
                    <span>Moyenne générale</span>
                    <strong>
                        <?= $calcul['moyenne'] !== null ? number_format($calcul['moyenne'], 2, ',', ' ') . ' / 20' : '—' ?>
                    </strong>
                </div>

                <div class="bulletin-summary-box">
                    <span>Rang (Filière)</span>
                    <strong>
                        <?php if ($rangInfo && $rangInfo['rang'] !== null): ?>
                            <?= e(formatRang($rangInfo['rang'], $rangInfo['is_ex_aequo'])) ?> / <?= $totalEvaluesFiliere ?>
                        <?php else: ?>
                            Non classé
                        <?php endif; ?>
                    </strong>
                </div>

                <div class="bulletin-summary-box">
                    <span>Statut académique</span>
                    <strong>
                        <span class="<?= e($calcul['statut']['class']) ?>">
                            <?= e($calcul['statut']['label']) ?>
                        </span>
                    </strong>
                </div>

                <div class="bulletin-summary-box">
                    <span>Appréciation</span>
                    <strong style="font-size: 14px;">
                        <?= e($calcul['statut']['appreciation']) ?>
                    </strong>
                </div>
            </div>

            <footer class="bulletin-footer-sign">
                <div>
                    <p><strong><?= e($etab['nom_etablissement']) ?></strong></p>
                    <p>Document académique généré automatiquement par CAMPUS360.</p>
                </div>

                <div style="text-align: right;">
                    <p><strong>Direction des Études</strong></p>
                    <p>Visa &amp; Cachet de l'établissement</p>
                </div>
            </footer>

        </section>
    <?php else: ?>
        <section class="content-card">
            <div class="empty-state">
                <h4>Sélectionnez un étudiant, une année et un semestre</h4>
                <p>Choisissez un étudiant ci-dessus pour générer son bulletin officiel prêt à imprimer ou exporter en PDF.</p>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php include '../includes/footer.php'; ?>
