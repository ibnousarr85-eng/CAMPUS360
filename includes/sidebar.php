<?php
$scriptPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$currentPage = $currentPage ?? basename($scriptPath);
$role = function_exists('currentUserRole') ? currentUserRole() : 'consultation';
?>
<aside class="sidebar">

    <div class="brand">

        <div class="brand-icon">C</div>

        <div class="brand-text">
            <h2>CAMPUS<span>360</span></h2>
            <small>ACADEMIC MANAGEMENT</small>
        </div>

    </div>

    <div class="sidebar-scroll">

        <div class="sidebar-section">
            <span class="section-label">GÉNÉRAL</span>
            <nav class="navigation">
                <a href="/gestion-etudiants/dashboard.php"
                   class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <span class="nav-icon">▦</span>
                    <span>Tableau de bord</span>
                </a>
            </nav>
        </div>

        <div class="sidebar-section">
            <span class="section-label">SCOLARITÉ</span>
            <nav class="navigation">
                <a href="/gestion-etudiants/etudiants/liste.php"
                   class="nav-link <?= str_contains($scriptPath, '/etudiants/') ? 'active' : '' ?>">
                    <span class="nav-icon">♙</span>
                    <span>Étudiants</span>
                </a>

                <?php if (in_array($role, ['super_admin', 'admin'], true)): ?>
                    <a href="/gestion-etudiants/filieres/liste.php"
                       class="nav-link <?= str_contains($scriptPath, '/filieres/') ? 'active' : '' ?>">
                        <span class="nav-icon">▤</span>
                        <span>Filières</span>
                    </a>

                    <a href="/gestion-etudiants/matieres/liste.php"
                       class="nav-link <?= str_contains($scriptPath, '/matieres/') ? 'active' : '' ?>">
                        <span class="nav-icon">▧</span>
                        <span>Matières</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="sidebar-section">
            <span class="section-label">ACADÉMIQUE</span>
            <nav class="navigation">
                <?php if (in_array($role, ['super_admin', 'admin'], true)): ?>
                    <a href="/gestion-etudiants/notes/liste.php"
                       class="nav-link <?= str_contains($scriptPath, '/notes/') ? 'active' : '' ?>">
                        <span class="nav-icon">✎</span>
                        <span>Notes</span>
                    </a>
                <?php endif; ?>

                <a href="/gestion-etudiants/resultats/index.php"
                   class="nav-link <?= str_contains($scriptPath, '/resultats/') ? 'active' : '' ?>">
                    <span class="nav-icon">◫</span>
                    <span>Résultats</span>
                </a>

                <a href="/gestion-etudiants/classement/index.php"
                   class="nav-link <?= str_contains($scriptPath, '/classement/') ? 'active' : '' ?>">
                    <span class="nav-icon">★</span>
                    <span>Classement</span>
                </a>

                <a href="/gestion-etudiants/bulletins/index.php"
                   class="nav-link <?= str_contains($scriptPath, '/bulletins/') ? 'active' : '' ?>">
                    <span class="nav-icon">▣</span>
                    <span>Bulletins</span>
                </a>

                <a href="/gestion-etudiants/historique/index.php"
                   class="nav-link <?= str_contains($scriptPath, '/historique/') ? 'active' : '' ?>">
                    <span class="nav-icon">◷</span>
                    <span>Historique</span>
                </a>
            </nav>
        </div>

        <?php if ($role === 'super_admin'): ?>
            <div class="sidebar-section">
                <span class="section-label">ADMINISTRATION</span>
                <nav class="navigation">
                    <a href="/gestion-etudiants/annees/liste.php"
                       class="nav-link <?= str_contains($scriptPath, '/annees/') ? 'active' : '' ?>">
                        <span class="nav-icon">◰</span>
                        <span>Années académiques</span>
                    </a>

                    <a href="/gestion-etudiants/utilisateurs/liste.php"
                       class="nav-link <?= str_contains($scriptPath, '/utilisateurs/') ? 'active' : '' ?>">
                        <span class="nav-icon">⚙</span>
                        <span>Utilisateurs</span>
                    </a>

                    <a href="/gestion-etudiants/journal/index.php"
                       class="nav-link <?= str_contains($scriptPath, '/journal/') ? 'active' : '' ?>">
                        <span class="nav-icon">☰</span>
                        <span>Journal d'activité</span>
                    </a>

                    <a href="/gestion-etudiants/parametres/index.php"
                       class="nav-link <?= str_contains($scriptPath, '/parametres/') ? 'active' : '' ?>">
                        <span class="nav-icon">❖</span>
                        <span>Paramètres</span>
                    </a>
                </nav>
            </div>
        <?php endif; ?>

    </div>

    <div class="sidebar-bottom">

        <a href="/gestion-etudiants/logout.php"
           class="nav-link logout-link">
            <span class="nav-icon">⇥</span>
            <span>Déconnexion</span>
        </a>

        <div class="sidebar-version">
            CAMPUS360 v2.0.0
        </div>

    </div>

</aside>
