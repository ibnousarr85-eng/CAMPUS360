<?php

require_once __DIR__ . '/includes/auth.php';

// Redirection selon l'état de connexion
$espaceAdministration = isset($_SESSION['admin_id'])
    ? 'dashboard.php'
    : 'connexion.php';

// Initialisation des données
$filieres = [];
$matieresParFiliere = [];

$stats = [
    'etudiants' => 0,
    'filieres' => 0,
    'matieres' => 0
];

$anneeActive = null;

try {

    // Statistiques générales
    $stats['etudiants'] = (int) $pdo
        ->query("SELECT COUNT(*) FROM etudiants")
        ->fetchColumn();

    $stats['filieres'] = (int) $pdo
        ->query("SELECT COUNT(*) FROM filieres")
        ->fetchColumn();

    $stats['matieres'] = (int) $pdo
        ->query("SELECT COUNT(*) FROM matieres")
        ->fetchColumn();

    // Année académique active
    $stmtAnnee = $pdo->query(
        "SELECT libelle FROM annees_academiques
         WHERE est_active = 1 LIMIT 1"
    );

    $anneeActive = $stmtAnnee->fetchColumn() ?: null;

    // Récupération des filières avec leurs effectifs
    $sqlFilieres = "
        SELECT
            f.id,
            f.nom,
            f.description,
            COUNT(DISTINCT m.id) AS nombre_matieres,
            COUNT(DISTINCT e.id) AS nombre_etudiants
        FROM filieres f
        LEFT JOIN matieres m ON m.filiere_id = f.id
        LEFT JOIN etudiants e ON e.filiere_id = f.id
        GROUP BY f.id, f.nom, f.description
        ORDER BY f.nom ASC
    ";

    $filieres = $pdo->query($sqlFilieres)->fetchAll(PDO::FETCH_ASSOC);

    // Récupération de toutes les matières
    $sqlMatieres = "
        SELECT id, nom, coefficient, filiere_id
        FROM matieres
        ORDER BY nom ASC
    ";

    $matieres = $pdo->query($sqlMatieres)->fetchAll(PDO::FETCH_ASSOC);

    foreach ($matieres as $matiere) {
        $matieresParFiliere[$matiere['filiere_id']][] = $matiere;
    }

} catch (PDOException $e) {

    error_log(
        'Erreur page d’accueil CAMPUS360 : ' . $e->getMessage()
    );

}


// Icônes des filières
$iconesFilieres = [

    'Informatique et Sciences des Données' => '⌘',
    'Génie Logiciel' => '⌨',
    'Réseaux et Télécommunications' => '◈',
    'Cybersécurité' => '🛡',
    'Intelligence Artificielle' => '✦',
    'Gestion des Entreprises' => '▦',
    'Finance et Comptabilité' => '◉',
    'Marketing et Communication' => '✧',
    'Banque et Assurance' => '▤',
    'Management des Organisations' => '◎'

];


// Images des différentes filières
$imagesFilieres = [

    'Informatique et Sciences des Données' =>
        'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=900&q=85',

    'Génie Logiciel' =>
        'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=900&q=85',

    'Réseaux et Télécommunications' =>
        'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=900&q=85',

    'Cybersécurité' =>
        'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=900&q=85',

    'Intelligence Artificielle' =>
        'https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&w=900&q=85',

    'Gestion des Entreprises' =>
        'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=900&q=85',

    'Finance et Comptabilité' =>
        'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=900&q=85',

    'Marketing et Communication' =>
        'https://images.unsplash.com/photo-1533750349088-cd871a92f312?auto=format&fit=crop&w=900&q=85',

    'Banque et Assurance' =>
        'https://images.unsplash.com/photo-1563013544-824ae1b704d3?auto=format&fit=crop&w=900&q=85',

    'Management des Organisations' =>
        'https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=900&q=85'

];

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="CAMPUS360 : une plateforme moderne de gestion académique, des étudiants, des formations, des notes et des résultats.">

    <meta name="theme-color" content="#0B1020">

    <title>CAMPUS360 | L'excellence académique, autrement</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="assets/css/landing.css">

</head>

<body>


<!-- ================= NAVIGATION ================= -->

<header class="navbar" id="navbar">

    <a href="index.php" class="brand">

        <span class="brand-icon">C</span>

        <span class="brand-text">
            CAMPUS<span>360</span>
            <small>ACADEMIC MANAGEMENT SYSTEM</small>
        </span>

    </a>


    <button class="menu-toggle" id="menuToggle" aria-label="Ouvrir le menu">

        <span></span>
        <span></span>
        <span></span>

    </button>


    <nav class="nav-links" id="navLinks">

        <a href="#accueil" class="active">Accueil</a>

        <a href="#presentation">Présentation</a>

        <a href="#filieres">Nos filières</a>

        <a href="#matieres">Nos matières</a>

        <a href="#contact">Contact</a>

        <a href="<?= e($espaceAdministration) ?>" class="nav-admin">
            Espace Administration
            <span>↗</span>
        </a>

    </nav>

</header>


<!-- ================= HERO ================= -->

<main>

<section class="hero" id="accueil">

    <div class="hero-background"></div>

    <div class="hero-container">

        <div class="hero-content">

            <div class="hero-badge">

                <span class="pulse-dot"></span>

                PLATEFORME ACADÉMIQUE INTELLIGENTE

            </div>


            <h1>
                L'avenir académique
                <span>commence ici.</span>
            </h1>


            <p class="hero-description">

                Bienvenue sur CAMPUS360, une plateforme moderne qui
                simplifie la gestion académique, valorise les parcours
                étudiants et accompagne l'excellence éducative.

            </p>


            <div class="hero-actions">

                <a href="#filieres" class="btn-primary">

                    Découvrir nos formations

                    <span>→</span>

                </a>


                <a href="<?= e($espaceAdministration) ?>" class="btn-secondary">

                    Accéder à la plateforme

                    <span>↗</span>

                </a>

            </div>


            <div class="hero-trust">

                <div class="trust-item">

                    <strong>360°</strong>

                    <span>Vision académique</span>

                </div>


                <div class="trust-separator"></div>


                <div class="trust-item">

                    <strong>
                        <?= number_format($stats['etudiants'], 0, ',', ' ') ?>+
                    </strong>

                    <span>Étudiants suivis</span>

                </div>


                <div class="trust-separator"></div>


                <div class="trust-item">

                    <strong><?= $stats['filieres'] ?></strong>

                    <span>Filières</span>

                </div>

            </div>

        </div>


        <!-- Aperçu du tableau de bord -->

        <div class="hero-visual">

            <div class="visual-glow"></div>

            <div class="dashboard-preview">

                <div class="preview-topbar">

                    <div class="preview-brand">

                        <span class="preview-logo">C</span>

                        CAMPUS360

                    </div>


                    <span class="preview-status">

                        <i></i> Système actif

                    </span>

                </div>


                <div class="preview-heading">

                    <div>

                        <small>VUE D'ENSEMBLE</small>

                        <h3>Tableau de bord</h3>

                    </div>


                    <span class="preview-date">
                        <?= date('d/m/Y') ?>
                    </span>

                </div>


                <div class="preview-stats">

                    <div class="preview-stat">

                        <span class="stat-symbol blue">♙</span>

                        <small>Étudiants</small>

                        <strong>
                            <?= number_format($stats['etudiants'], 0, ',', ' ') ?>
                        </strong>

                        <span class="stat-caption">Inscrits</span>

                    </div>


                    <div class="preview-stat">

                        <span class="stat-symbol purple">▦</span>

                        <small>Filières</small>

                        <strong><?= $stats['filieres'] ?></strong>

                        <span class="stat-caption">Formations</span>

                    </div>


                    <div class="preview-stat">

                        <span class="stat-symbol green">▤</span>

                        <small>Matières</small>

                        <strong><?= $stats['matieres'] ?></strong>

                        <span class="stat-caption">Enseignements</span>

                    </div>

                </div>


                <div class="preview-chart">

                    <div class="chart-heading">

                        <div>

                            <strong>Suivi académique</strong>

                            <small>Illustration de l'interface</small>

                        </div>

                        <span>360°</span>

                    </div>


                    <div class="chart-bars">

                        <div style="height:45%"></div>
                        <div style="height:65%"></div>
                        <div style="height:53%"></div>
                        <div style="height:78%"></div>
                        <div style="height:62%"></div>
                        <div style="height:90%"></div>
                        <div style="height:73%"></div>

                    </div>


                    <div class="chart-labels">

                        <span>S1</span>
                        <span>S2</span>
                        <span>S3</span>
                        <span>S4</span>
                        <span>S5</span>
                        <span>S6</span>
                        <span>S7</span>

                    </div>

                </div>

            </div>


            <div class="floating-card floating-card-top">

                <span class="floating-icon">✓</span>

                <div>

                    <strong>Gestion simplifiée</strong>

                    <small>Une vision centralisée</small>

                </div>

            </div>


            <div class="floating-card floating-card-bottom">

                <span class="floating-icon purple-icon">✦</span>

                <div>

                    <strong>Excellence académique</strong>

                    <small>Chaque résultat compte</small>

                </div>

            </div>

        </div>

    </div>


    <div class="hero-bottom">

        <span>SCROLL TO EXPLORE</span>

        <div></div>

    </div>

</section>


<!-- ================= STATISTIQUES ================= -->

<section class="statistics-section">

    <div class="statistics-container">

        <div class="statistics-intro">

            <span class="eyebrow">CAMPUS360 EN CHIFFRES</span>

            <h2>
                Une vision complète<br>
                de l'établissement.
            </h2>

        </div>


        <div class="statistic-item">

            <strong>
                <?= number_format($stats['etudiants'], 0, ',', ' ') ?>+
            </strong>

            <span>Étudiants</span>

        </div>


        <div class="statistic-item">

            <strong><?= $stats['filieres'] ?></strong>

            <span>Filières académiques</span>

        </div>


        <div class="statistic-item">

            <strong><?= $stats['matieres'] ?></strong>

            <span>Matières enseignées</span>

        </div>


        <div class="statistic-item">

            <strong>360°</strong>

            <span>Gestion centralisée</span>

        </div>

    </div>

</section>


<!-- ================= PRESENTATION ================= -->

<section class="section presentation-section" id="presentation">

    <div class="section-container presentation-grid">

        <div class="presentation-visual">

            <div class="presentation-card">

                <div class="presentation-icon">C</div>

                <span class="presentation-label">
                    ACADEMIC MANAGEMENT SYSTEM
                </span>

                <h3>
                    L'intelligence au service
                    de l'éducation.
                </h3>

                <div class="presentation-decoration">

                    <span></span>
                    <span></span>
                    <span></span>

                </div>

                <div class="presentation-footer">

                    <span>INNOVATION</span>
                    <span>EXCELLENCE</span>
                    <span>PERFORMANCE</span>

                </div>

            </div>

        </div>


        <div class="presentation-content">

            <span class="eyebrow">À PROPOS DE CAMPUS360</span>

            <h2>
                Une nouvelle dimension
                pour la <span>gestion académique.</span>
            </h2>

            <p>

                CAMPUS360 est une solution numérique conçue pour
                moderniser le suivi académique et faciliter
                l'administration d'un établissement d'enseignement.

            </p>

            <p>

                De l'inscription des étudiants à la consultation des
                résultats, en passant par la gestion des notes et
                la génération des bulletins, la plateforme centralise
                les opérations essentielles dans un environnement unique.

            </p>


            <div class="presentation-features">

                <div>
                    <span>✓</span>
                    Gestion centralisée des étudiants
                </div>

                <div>
                    <span>✓</span>
                    Suivi des notes et des résultats
                </div>

                <div>
                    <span>✓</span>
                    Calcul automatique des moyennes
                </div>

                <div>
                    <span>✓</span>
                    Classements et bulletins académiques
                </div>

            </div>


            <a href="<?= e($espaceAdministration) ?>" class="text-link">
                Découvrir l'espace de gestion →
            </a>

        </div>

    </div>

</section>


<!-- ================= FILIERES ================= -->

<section class="section programs-section" id="filieres">

    <div class="section-container">

        <div class="section-heading">

            <div>

                <span class="eyebrow">NOTRE OFFRE DE FORMATION</span>

                <h2>
                    Explorez nos <span>filières.</span>
                </h2>

                <p>
                    Découvrez les différents parcours académiques
                    disponibles au sein de notre établissement.
                </p>

            </div>


            <div class="section-counter">

                <strong><?= $stats['filieres'] ?></strong>

                <span>
                    Filières<br>
                    référencées
                </span>

            </div>

        </div>


        <!-- Grille des filières -->

        <div class="programs-grid">

            <?php foreach ($filieres as $index => $filiere): ?>

                <?php

                    $icone = $iconesFilieres[$filiere['nom']] ?? '◇';

                    $image = $imagesFilieres[$filiere['nom']]
                        ?? 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=900&q=85';

                ?>


                <article class="program-card">


                    <!-- Image de la filière -->

                    <div class="program-image">

                        <img
                            src="<?= e($image) ?>"
                            alt="<?= e($filiere['nom']) ?>"
                            loading="lazy"
                        >

                        <div class="program-image-overlay"></div>


                        <div class="program-image-label">

                            FORMATION ACADÉMIQUE

                        </div>


                        <span class="program-number">

                            <?= str_pad(
                                (string) ($index + 1),
                                2,
                                '0',
                                STR_PAD_LEFT
                            ) ?>

                        </span>

                    </div>


                    <!-- Contenu de la carte -->

                    <div class="program-card-content">


                        <div class="program-card-top">

                            <span class="program-icon">
                                <?= e($icone) ?>
                            </span>

                            <span class="program-category">
                                CAMPUS360
                            </span>

                        </div>


                        <h3>
                            <?= e($filiere['nom']) ?>
                        </h3>


                        <p>

                            <?= e(
                                $filiere['description']
                                ?: 'Un parcours académique conçu pour développer les compétences et accompagner la réussite professionnelle.'
                            ) ?>

                        </p>


                        <div class="program-meta">

                            <span>

                                <strong>
                                    <?= (int) $filiere['nombre_matieres'] ?>
                                </strong>

                                matières

                            </span>


                            <span>

                                <strong>
                                    <?= (int) $filiere['nombre_etudiants'] ?>
                                </strong>

                                étudiants

                            </span>

                        </div>


                        <a href="#matieres" class="program-link">

                            Explorer les matières

                            <span>→</span>

                        </a>

                    </div>

                </article>


            <?php endforeach; ?>


            <?php if (empty($filieres)): ?>

                <div class="empty-state">

                    Aucune filière n'est actuellement disponible.

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- ================= MATIERES ================= -->

<section class="section subjects-section" id="matieres">

    <div class="section-container">

        <div class="section-heading">

            <div>

                <span class="eyebrow">PROGRAMMES ACADÉMIQUES</span>

                <h2>
                    Des matières pour
                    <span>aller plus loin.</span>
                </h2>

                <p>
                    Consultez les enseignements associés à chaque filière.
                </p>

            </div>


            <div class="subject-total">

                <?= $stats['matieres'] ?> matières référencées

            </div>

        </div>


        <div class="subjects-list">

            <?php foreach ($filieres as $filiere): ?>

                <?php

                    $listeMatieres =
                        $matieresParFiliere[$filiere['id']] ?? [];

                ?>


                <details class="subject-group">

                    <summary>

                        <div class="subject-group-info">

                            <span class="subject-group-icon">◈</span>

                            <div>

                                <strong>
                                    <?= e($filiere['nom']) ?>
                                </strong>

                                <small>
                                    <?= count($listeMatieres) ?> matières
                                </small>

                            </div>

                        </div>


                        <span class="subject-chevron">+</span>

                    </summary>


                    <div class="subject-items">

                        <?php foreach ($listeMatieres as $matiere): ?>

                            <div class="subject-item">

                                <span class="subject-bullet"></span>

                                <span>
                                    <?= e($matiere['nom']) ?>
                                </span>

                                <span class="subject-coefficient">

                                    Coef.
                                    <?= e((string) $matiere['coefficient']) ?>

                                </span>

                            </div>

                        <?php endforeach; ?>


                        <?php if (empty($listeMatieres)): ?>

                            <p class="no-subject">

                                Aucune matière enregistrée pour cette filière.

                            </p>

                        <?php endif; ?>

                    </div>

                </details>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- ================= FONCTIONNALITES ================= -->

<section class="section features-section">

    <div class="section-container">

        <div class="section-heading centered-heading">

            <span class="eyebrow">UN ÉCOSYSTÈME COMPLET</span>

            <h2>
                Tout votre établissement,
                <span>en un seul endroit.</span>
            </h2>

            <p>

                Les outils essentiels pour une administration
                académique organisée, efficace et moderne.

            </p>

        </div>


        <div class="features-grid">


            <article class="feature-card">

                <span class="feature-icon blue-feature">♙</span>

                <h3>Gestion des étudiants</h3>

                <p>

                    Centralisez les inscriptions, les informations
                    personnelles et les parcours académiques.

                </p>

            </article>


            <article class="feature-card">

                <span class="feature-icon purple-feature">▤</span>

                <h3>Gestion des notes</h3>

                <p>

                    Enregistrez les évaluations et gérez les notes
                    par matière et par semestre.

                </p>

            </article>


            <article class="feature-card">

                <span class="feature-icon green-feature">◉</span>

                <h3>Résultats académiques</h3>

                <p>

                    Automatisez le calcul des moyennes et consultez
                    les performances des étudiants.

                </p>

            </article>


            <article class="feature-card">

                <span class="feature-icon orange-feature">▥</span>

                <h3>Bulletins et classements</h3>

                <p>

                    Générez les bulletins et visualisez les classements
                    selon les résultats académiques.

                </p>

            </article>

        </div>

    </div>

</section>


<!-- ================= CTA ================= -->

<section class="cta-section" id="contact">

    <div class="cta-container">

        <div class="cta-decoration"></div>

        <span class="eyebrow">
            PASSEZ À LA GESTION ACADÉMIQUE MODERNE
        </span>

        <h2>

            L'excellence académique
            commence par une meilleure gestion.

        </h2>

        <p>

            Accédez à votre espace de gestion et découvrez
            toutes les fonctionnalités de CAMPUS360.

        </p>


        <a href="<?= e($espaceAdministration) ?>" class="cta-button">

            Accéder à CAMPUS360

            <span>→</span>

        </a>

    </div>

</section>

</main>


<!-- ================= FOOTER ================= -->

<footer class="footer">

    <div class="footer-container">


        <div class="footer-brand">

            <a href="index.php" class="brand footer-logo">

                <span class="brand-icon">C</span>

                <span class="brand-text">

                    CAMPUS<span>360</span>

                    <small>ACADEMIC MANAGEMENT SYSTEM</small>

                </span>

            </a>


            <p>
                Every Student. Every Result. Every Opportunity.
            </p>

        </div>


        <div class="footer-column">

            <h4>Navigation</h4>

            <a href="#accueil">Accueil</a>

            <a href="#presentation">Présentation</a>

            <a href="#filieres">Nos filières</a>

            <a href="#matieres">Nos matières</a>

        </div>


        <div class="footer-column">

            <h4>Plateforme</h4>

            <a href="<?= e($espaceAdministration) ?>">
                Administration
            </a>

            <a href="#contact">Contact</a>

            <a href="#presentation">Nos fonctionnalités</a>

        </div>


        <div class="footer-column footer-year">

            <h4>Année académique</h4>

            <strong>
                <?= e($anneeActive ?? 'Non renseignée') ?>
            </strong>

            <span class="footer-status">

                <i></i> Plateforme opérationnelle

            </span>

        </div>

    </div>


    <div class="footer-bottom">

        <p>
            © <?= date('Y') ?> CAMPUS360. Tous droits réservés.
        </p>

        <p>
            Designed for Academic Excellence.
        </p>

    </div>

</footer>


<script src="assets/js/landing.js"></script>

</body>
</html>