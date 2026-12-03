<?php

require_once '../includes/auth.php';
requireAuth();

require_once '../config/database.php';

$pageTitle = "Gestion des étudiants";
$extraScripts = ['/gestion-etudiants/assets/js/etudiants.js'];

$search = trim($_GET['search'] ?? '');
$filiereFilter = $_GET['filiere_id'] ?? '';
$sexeFilter = $_GET['sexe'] ?? '';

$totalEtudiants = (int)$pdo->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom ASC")->fetchAll();

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(e.matricule LIKE :search OR e.nom LIKE :search OR e.prenom LIKE :search OR e.email LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($filiereFilter !== '' && ctype_digit((string)$filiereFilter)) {
    $where[] = "e.filiere_id = :filiere_id";
    $params['filiere_id'] = (int)$filiereFilter;
} else {
    $filiereFilter = '';
}

if (in_array($sexeFilter, ['Masculin', 'Feminin'], true)) {
    $where[] = "e.sexe = :sexe";
    $params['sexe'] = $sexeFilter;
} else {
    $sexeFilter = '';
}

$sql = "
    SELECT
        e.id,
        e.matricule,
        e.nom,
        e.prenom,
        e.sexe,
        e.date_naissance,
        e.email,
        e.telephone,
        e.created_at,
        f.nom AS filiere_nom
    FROM etudiants e
    INNER JOIN filieres f ON f.id = e.filiere_id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY e.created_at DESC, e.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etudiants = $stmt->fetchAll();

$successMessages = [
    'ajout' => "L'étudiant a été enregistré avec succès.",
    'modification' => "Les informations de l'étudiant ont été mises à jour.",
    'suppression' => "L'étudiant a été supprimé avec succès."
];

$errorMessages = [
    'introuvable' => "L'étudiant demandé est introuvable.",
    'suppression' => "Impossible de supprimer cet étudiant.",
    'csrf' => "Action refusée : jeton de sécurité invalide."
];

$successMsg = $successMessages[$_GET['success'] ?? ''] ?? '';
$errorMsg = $errorMessages[$_GET['error'] ?? ''] ?? '';

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">EFFECTIF ACADÉMIQUE</span>
            <h1>Gestion des étudiants</h1>
            <p>Consultez, recherchez<?= canWriteScolarite() ? ', modifiez ou ajoutez' : ' et exportez' ?> les étudiants de CAMPUS360.</p>
        </div>

        <div class="heading-actions">
            <a href="/gestion-etudiants/exports/etudiants.php?search=<?= urlencode($search) ?>&filiere_id=<?= urlencode((string)$filiereFilter) ?>&sexe=<?= urlencode($sexeFilter) ?>"
               class="btn-secondary">
                Exporter CSV
            </a>

            <?php if (canWriteScolarite()): ?>
                <a href="ajouter.php" class="btn-primary">+ Ajouter un étudiant</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success">
            <p><?= htmlspecialchars($successMsg) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert-error">
            <p><?= htmlspecialchars($errorMsg) ?></p>
        </div>
    <?php endif; ?>

    <section class="student-stats">
        <div class="student-stat-card">
            <span>Total inscrits</span>
            <strong><?= number_format($totalEtudiants, 0, ',', ' ') ?></strong>
            <small>Étudiants enregistrés</small>
        </div>

        <div class="student-stat-card">
            <span>Résultats affichés</span>
            <strong><?= number_format(count($etudiants), 0, ',', ' ') ?></strong>
            <small>Selon les filtres actifs</small>
        </div>

        <div class="student-stat-card">
            <span>Filières actives</span>
            <strong><?= number_format(count($filieres), 0, ',', ' ') ?></strong>
            <small>Programmes académiques</small>
        </div>
    </section>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Liste des étudiants</h2>
                <p>Filtrez par nom, matricule, email, filière ou sexe.</p>
            </div>
        </div>

        <form method="GET" class="student-filters">
            <input
                type="text"
                name="search"
                id="studentSearchInput"
                placeholder="Rechercher par matricule, nom, prénom ou email..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="filiere_id">
                <option value="">Toutes les filières</option>
                <?php foreach ($filieres as $fil): ?>
                    <option value="<?= (int)$fil['id'] ?>"
                        <?= (string)$filiereFilter === (string)$fil['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($fil['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="sexe">
                <option value="">Tous les sexes</option>
                <option value="Masculin" <?= $sexeFilter === 'Masculin' ? 'selected' : '' ?>>Masculin</option>
                <option value="Feminin" <?= $sexeFilter === 'Feminin' ? 'selected' : '' ?>>Féminin</option>
            </select>

            <button type="submit" class="btn-filter">Filtrer</button>
            <a href="liste.php" class="btn-reset">Réinitialiser</a>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Matricule</th>
                        <th>Sexe</th>
                        <th>Filière</th>
                        <th>Téléphone</th>
                        <?php if (canWriteScolarite()): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($etudiants)): ?>
                        <?php foreach ($etudiants as $etudiant): ?>
                            <?php
                            $initiales = strtoupper(
                                mb_substr($etudiant['prenom'], 0, 1, 'UTF-8') .
                                mb_substr($etudiant['nom'], 0, 1, 'UTF-8')
                            );
                            $nomComplet = $etudiant['prenom'] . ' ' . $etudiant['nom'];
                            ?>
                            <tr>
                                <td>
                                    <div class="student-identity">
                                        <div class="student-avatar"><?= htmlspecialchars($initiales) ?></div>
                                        <div>
                                            <strong><?= htmlspecialchars($nomComplet) ?></strong>
                                            <small><?= htmlspecialchars($etudiant['email'] ?: 'Email non renseigné') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="matricule"><?= htmlspecialchars($etudiant['matricule']) ?></span>
                                </td>
                                <td>
                                    <span class="gender-badge">
                                        <?= $etudiant['sexe'] === 'Feminin' ? 'Féminin' : 'Masculin' ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($etudiant['filiere_nom']) ?></td>
                                <td><?= htmlspecialchars($etudiant['telephone'] ?: '—') ?></td>
                                <?php if (canWriteScolarite()): ?>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="modifier.php?id=<?= (int)$etudiant['id'] ?>" class="action-edit">
                                                Modifier
                                            </a>

                                            <form method="POST"
                                                  action="supprimer.php"
                                                  class="delete-form"
                                                  data-student-name="<?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= csrfInput() ?>
                                                <input type="hidden" name="id" value="<?= (int)$etudiant['id'] ?>">
                                                <button type="submit" class="action-delete">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= canWriteScolarite() ? 6 : 5 ?>" class="empty-state">
                                Aucun étudiant trouvé.
                                <?php if ($search !== '' || $filiereFilter !== '' || $sexeFilter !== ''): ?>
                                    Essayez de réinitialiser vos filtres de recherche.
                                <?php else: ?>
                                    Commencez par ajouter votre premier étudiant.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
