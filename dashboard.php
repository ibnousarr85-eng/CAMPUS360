<?php

require_once 'includes/auth.php';

requireAuth();

require_once 'includes/academique.php';

$pageTitle = "Tableau de bord";

$adminNom = $_SESSION['admin_nom'] ?? 'Administrateur';

$adminRoleLabel = getRoleLabel(currentUserRole());

$adminInitial = strtoupper(mb_substr($adminNom, 0, 1, 'UTF-8'));

$stats = getDashboardStats($pdo);

$anneeActive = $stats['annee_active'];

// Préparation des jeux de données JSON pour Chart.js (données 100% réelles MySQL)

$filiereLabels = array_map(fn($r) => $r['nom'], $stats['repartition_filieres']);

$filiereCounts = array_map(fn($r) => (int)$r['total'], $stats['repartition_filieres']);

$sexeLabels = array_map(fn($r) => $r['sexe'] === 'Feminin' ? 'Féminin' : 'Masculin', $stats['repartition_sexe']);

$sexeCounts = array_map(fn($r) => (int)$r['total'], $stats['repartition_sexe']);

$evoLabels = array_map(fn($r) => $r['mois'], $stats['evolution_etudiants']);

$evoCounts = array_map(fn($r) => (int)$r['total'], $stats['evolution_etudiants']);

$moyFilLabels = array_map(fn($r) => $r['filiere_nom'], $stats['moyennes_par_filiere']);

$moyFilValues = array_map(fn($r) => (float)$r['moyenne'], $stats['moyennes_par_filiere']);

$semLabels = array_map(fn($r) => $r['semestre'], $stats['performance_semestres']);

$semMoyValues = array_map(fn($r) => (float)$r['moyenne'], $stats['performance_semestres']);

$anneeLabels = array_map(fn($r) => $r['libelle'], $stats['evolution_annees']);

$anneeEtudiants = array_map(fn($r) => (int)$r['nb_etudiants'], $stats['evolution_annees']);

$anneeNotes = array_map(fn($r) => (int)$r['nb_notes'], $stats['evolution_annees']);

include 'includes/header.php';

include 'includes/sidebar.php';

?>

<main class="main-content">

    <header class="topbar">

        <div>
            <span class="breadcrumb">CAMPUS360 / Pilotage académique</span>
            <h1>Tableau de bord</h1>
        </div>

        <div class="topbar-actions">

            <!-- NOUVEAU BOUTON : RETOUR À L'ACCUEIL -->
            <a href="/gestion-etudiants/"
               class="home-return-btn"
               title="Retourner à la page d'accueil">

                <span class="home-return-icon">⌂</span>

                <span>Retour à l'accueil</span>

            </a>

            <?php if ($anneeActive): ?>

                <span class="year-pill">
                    Année active : <?= e($anneeActive['libelle']) ?>
                </span>

            <?php endif; ?>

            <div class="admin-profile">

                <div class="avatar"><?= e($adminInitial) ?></div>

                <div>
                    <strong><?= e($adminNom) ?></strong>
                    <small><?= e($adminRoleLabel) ?></small>
                </div>

            </div>

        </div>

    </header>


    <section class="welcome-section">

        <div>

            <span class="welcome-tag">ACADEMIC MANAGEMENT SYSTEM</span>

            <h2>Bienvenue sur CAMPUS360 👋</h2>

            <p>
                Pilotage académique en temps réel —
                <?= e($anneeActive ? 'Année ' . $anneeActive['libelle'] : 'Vue globale') ?>.
            </p>

        </div>

        <div class="date-card">

            <span>AUJOURD'HUI</span>

            <strong><?= date('d/m/Y') ?></strong>

        </div>

    </section>


    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-top">

                <span>Total étudiants</span>

                <div class="stat-icon blue">♙</div>

            </div>

            <h2><?= number_format($stats['total_etudiants'], 0, ',', ' ') ?></h2>

            <span class="stat-description">Effectif académique</span>

        </div>


        <div class="stat-card">

            <div class="stat-top">

                <span>Filières</span>

                <div class="stat-icon purple">▤</div>

            </div>

            <h2><?= number_format($stats['total_filieres'], 0, ',', ' ') ?></h2>

            <span class="stat-description">Programmes disponibles</span>

        </div>


        <div class="stat-card">

            <div class="stat-top">

                <span>Matières</span>

                <div class="stat-icon orange">▧</div>

            </div>

            <h2><?= number_format($stats['total_matieres'], 0, ',', ' ') ?></h2>

            <span class="stat-description">Unités d'enseignement</span>

        </div>


        <div class="stat-card">

            <div class="stat-top">

                <span>Notes saisies</span>

                <div class="stat-icon green">✎</div>

            </div>

            <h2><?= number_format($stats['total_notes'], 0, ',', ' ') ?></h2>

            <span class="stat-description">Évaluations année active</span>

        </div>

    </section>


    <section class="student-stats">

        <div class="student-stat-card">

            <span>Étudiants admis</span>

            <strong style="color: #16A34A;">
                <?= number_format($stats['etudiants_admis'], 0, ',', ' ') ?>
            </strong>

            <small>

                <?= $stats['taux_reussite'] !== null
                    ? number_format($stats['taux_reussite'], 1, ',', ' ') . '% de réussite sur ' . $stats['etudiants_evalues'] . ' évalué(s)'
                    : 'En attente de notes saisies' ?>

            </small>

        </div>


        <div class="student-stat-card">

            <span>Étudiants ajournés</span>

            <strong style="color: #DC2626;">
                <?= number_format($stats['etudiants_ajournes'], 0, ',', ' ') ?>
            </strong>

            <small>Moyenne inférieure à 10/20</small>

        </div>


        <div class="student-stat-card">

            <span>Moyenne générale de l'établissement</span>

            <strong style="color: #2563EB;">

                <?= $stats['moyenne_etablissement'] !== null
                    ? number_format($stats['moyenne_etablissement'], 2, ',', ' ') . ' / 20'
                    : '—' ?>

            </strong>

            <small>

                <?= $stats['moyenne_etablissement'] !== null
                    ? 'Calculée sur les résultats disponibles'
                    : 'Données insuffisantes' ?>

            </small>

        </div>

    </section>


    <!-- GRAPHIQUES INTERACTIFS MODULE 5 -->

    <section class="charts-grid">


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h3>Répartition par filière</h3>
                    <p>Effectifs étudiants par programme</p>
                </div>

                <span class="badge">Effectifs</span>

            </div>

            <?php if (!empty($filiereLabels) && array_sum($filiereCounts) > 0): ?>

                <div class="chart-canvas-wrap">
                    <canvas id="chartFilieres"></canvas>
                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h4>Données insuffisantes</h4>
                    <p>Ajoutez des filières et des étudiants pour afficher ce graphique.</p>
                </div>

            <?php endif; ?>

        </div>


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h3>Répartition par sexe</h3>
                    <p>Proportion Masculin / Féminin</p>
                </div>

                <span class="badge">Démographie</span>

            </div>

            <?php if (!empty($sexeLabels) && array_sum($sexeCounts) > 0): ?>

                <div class="chart-canvas-wrap">
                    <canvas id="chartSexe"></canvas>
                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h4>Données insuffisantes</h4>
                    <p>Aucun étudiant enregistré pour le moment.</p>
                </div>

            <?php endif; ?>

        </div>


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h3>Admis vs Ajournés</h3>
                    <p>Résultats des étudiants évalués</p>
                </div>

                <span class="badge">Réussite</span>

            </div>

            <?php if ($stats['etudiants_evalues'] > 0): ?>

                <div class="chart-canvas-wrap">
                    <canvas id="chartAdmisAjourne"></canvas>
                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h4>Données insuffisantes</h4>
                    <p>Saisissez des notes pour afficher le taux de réussite.</p>
                </div>

            <?php endif; ?>

        </div>


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h3>Moyennes par filière</h3>
                    <p>Moyenne pondérée sur 20</p>
                </div>

                <span class="badge">Performance</span>

            </div>

            <?php if (!empty($moyFilLabels)): ?>

                <div class="chart-canvas-wrap">
                    <canvas id="chartMoyennesFilieres"></canvas>
                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h4>Données insuffisantes</h4>
                    <p>Aucune note saisie par filière.</p>
                </div>

            <?php endif; ?>

        </div>


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h3>Comparaison des semestres</h3>
                    <p>Moyenne générale par semestre</p>
                </div>

                <span class="badge">Semestres</span>

            </div>

            <?php if (!empty($semLabels)): ?>

                <div class="chart-canvas-wrap">
                    <canvas id="chartSemestres"></canvas>
                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h4>Données insuffisantes</h4>
                    <p>Aucune note semestrielle disponible.</p>
                </div>

            <?php endif; ?>

        </div>


        <div class="panel">

            <div class="panel-header">

                <div>
                    <h3>Évolution des effectifs & inscriptions</h3>
                    <p>Inscriptions mensuelles et historique par année académique</p>
                </div>

                <span class="badge">Évolution</span>

            </div>

            <?php if (!empty($evoLabels) || !empty($anneeLabels)): ?>

                <div class="chart-canvas-wrap">
                    <canvas id="chartEvolution"></canvas>
                </div>

            <?php else: ?>

                <div class="empty-state">
                    <h4>Données insuffisantes</h4>
                    <p>Aucune donnée d'évolution disponible.</p>
                </div>

            <?php endif; ?>

        </div>

    </section>


    <section class="panel activity-panel">

        <div class="panel-header">

            <div>
                <h3>Activité récente</h3>
                <p>Dernières notes enregistrées</p>
            </div>

            <span class="badge">Temps réel</span>

        </div>

        <?php if (!empty($stats['dernieres_notes'])): ?>

            <div class="table-responsive">

                <table class="data-table">

                    <thead>

                        <tr>
                            <th>Étudiant</th>
                            <th>Matricule</th>
                            <th>Matière</th>
                            <th>Semestre</th>
                            <th>Note / 20</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($stats['dernieres_notes'] as $noteItem): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= e($noteItem['prenom'] . ' ' . $noteItem['nom']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="matricule">
                                        <?= e($noteItem['matricule']) ?>
                                    </span>
                                </td>

                                <td><?= e($noteItem['matiere_nom']) ?></td>

                                <td>
                                    <span class="gender-badge">
                                        <?= e($noteItem['semestre']) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        <?= number_format((float)$noteItem['note'], 2, ',', ' ') ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <div class="empty-icon">◷</div>

                <h4>Votre activité apparaîtra ici</h4>

                <p>Les inscriptions, modifications et saisies de notes seront affichées automatiquement.</p>

            </div>

        <?php endif; ?>

    </section>


    <footer class="dashboard-footer">

        © <?= date('Y') ?> CAMPUS360 — Academic Management System.

        All rights reserved.

    </footer>

</main>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>

document.addEventListener('DOMContentLoaded', () => {

    if (typeof Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = "'DM Sans', sans-serif";

    Chart.defaults.color = '#475569';


    const elFil = document.getElementById('chartFilieres');

    if (elFil) {

        new Chart(elFil, {

            type: 'bar',

            data: {

                labels: <?= json_encode($filiereLabels, JSON_UNESCAPED_UNICODE) ?>,

                datasets: [{

                    label: 'Étudiants',

                    data: <?= json_encode($filiereCounts) ?>,

                    backgroundColor: '#2563EB',

                    borderRadius: 8

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: { legend: { display: false } },

                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }

            }

        });

    }


    const elSexe = document.getElementById('chartSexe');

    if (elSexe) {

        new Chart(elSexe, {

            type: 'doughnut',

            data: {

                labels: <?= json_encode($sexeLabels, JSON_UNESCAPED_UNICODE) ?>,

                datasets: [{

                    data: <?= json_encode($sexeCounts) ?>,

                    backgroundColor: ['#2563EB', '#7C3AED'],

                    borderWidth: 2,

                    borderColor: '#FFFFFF'

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: { legend: { position: 'bottom' } }

            }

        });

    }


    const elAdmis = document.getElementById('chartAdmisAjourne');

    if (elAdmis) {

        new Chart(elAdmis, {

            type: 'pie',

            data: {

                labels: ['Admis (≥ 10)', 'Ajournés (< 10)'],

                datasets: [{

                    data: [<?= (int)$stats['etudiants_admis'] ?>, <?= (int)$stats['etudiants_ajournes'] ?>],

                    backgroundColor: ['#16A34A', '#DC2626'],

                    borderWidth: 2,

                    borderColor: '#FFFFFF'

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: { legend: { position: 'bottom' } }

            }

        });

    }


    const elMoyFil = document.getElementById('chartMoyennesFilieres');

    if (elMoyFil) {

        new Chart(elMoyFil, {

            type: 'bar',

            data: {

                labels: <?= json_encode($moyFilLabels, JSON_UNESCAPED_UNICODE) ?>,

                datasets: [{

                    label: 'Moyenne / 20',

                    data: <?= json_encode($moyFilValues) ?>,

                    backgroundColor: '#7C3AED',

                    borderRadius: 8

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: { legend: { display: false } },

                scales: { y: { beginAtZero: true, max: 20 } }

            }

        });

    }


    const elSem = document.getElementById('chartSemestres');

    if (elSem) {

        new Chart(elSem, {

            type: 'line',

            data: {

                labels: <?= json_encode($semLabels, JSON_UNESCAPED_UNICODE) ?>,

                datasets: [{

                    label: 'Moyenne / 20',

                    data: <?= json_encode($semMoyValues) ?>,

                    borderColor: '#2563EB',

                    backgroundColor: 'rgba(37, 99, 235, 0.12)',

                    fill: true,

                    tension: 0.35

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                scales: { y: { beginAtZero: true, max: 20 } }

            }

        });

    }


    const elEvo = document.getElementById('chartEvolution');

    if (elEvo) {

        const hasYears = <?= count($anneeLabels) ?> > 0;

        new Chart(elEvo, {

            type: 'bar',

            data: hasYears ? {

                labels: <?= json_encode($anneeLabels, JSON_UNESCAPED_UNICODE) ?>,

                datasets: [

                    {

                        label: 'Étudiants évalués',

                        data: <?= json_encode($anneeEtudiants) ?>,

                        backgroundColor: '#2563EB',

                        borderRadius: 6

                    },

                    {

                        label: 'Notes saisies',

                        data: <?= json_encode($anneeNotes) ?>,

                        backgroundColor: '#F59E0B',

                        borderRadius: 6

                    }

                ]

            } : {

                labels: <?= json_encode($evoLabels, JSON_UNESCAPED_UNICODE) ?>,

                datasets: [{

                    label: 'Inscriptions',

                    data: <?= json_encode($evoCounts) ?>,

                    backgroundColor: '#2563EB',

                    borderRadius: 6

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }

            }

        });

    }

});

</script>

<?php include 'includes/footer.php'; ?>