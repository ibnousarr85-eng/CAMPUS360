<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

$pageTitle = "Journal d'activité";

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type_ressource'] ?? '');
$userFilter = $_GET['utilisateur_id'] ?? '';
$dateDebut = trim($_GET['date_debut'] ?? '');
$dateFin = trim($_GET['date_fin'] ?? '');

$utilisateurs = $pdo->query("SELECT id, nom FROM administrateurs ORDER BY nom ASC")->fetchAll();
$typesRessources = $pdo->query("SELECT DISTINCT type_ressource FROM journal_activite ORDER BY type_ressource ASC")->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(j.action LIKE :search OR j.details LIKE :search OR j.utilisateur_nom LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($typeFilter !== '') {
    $where[] = "j.type_ressource = :type_ressource";
    $params['type_ressource'] = $typeFilter;
}

if ($userFilter !== '' && ctype_digit((string)$userFilter)) {
    $where[] = "j.utilisateur_id = :utilisateur_id";
    $params['utilisateur_id'] = (int)$userFilter;
} else {
    $userFilter = '';
}

if ($dateDebut !== '') {
    $where[] = "DATE(j.created_at) >= :date_debut";
    $params['date_debut'] = $dateDebut;
}

if ($dateFin !== '') {
    $where[] = "DATE(j.created_at) <= :date_fin";
    $params['date_fin'] = $dateFin;
}

$sql = "
    SELECT j.*
    FROM journal_activite j
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY j.created_at DESC, j.id DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">

    <div class="page-heading">
        <div>
            <span class="eyebrow">ADMINISTRATION &amp; AUDIT</span>
            <h1>Journal d'activité</h1>
            <p>Traçabilité des connexions, modifications académiques et opérations d'administration.</p>
        </div>
    </div>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Historique des opérations</h2>
                <p><?= count($logs) ?> entrée(s) récente(s) affichée(s).</p>
            </div>
        </div>

        <form method="GET" class="student-filters filters-6">
            <input type="text" name="search" placeholder="Rechercher action, utilisateur, détails..."
                   value="<?= e($search) ?>">

            <select name="utilisateur_id">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($utilisateurs as $u): ?>
                    <option value="<?= (int)$u['id'] ?>"
                        <?= (string)$userFilter === (string)$u['id'] ? 'selected' : '' ?>>
                        <?= e($u['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="type_ressource">
                <option value="">Toutes les ressources</option>
                <?php foreach ($typesRessources as $tr): ?>
                    <option value="<?= e($tr) ?>" <?= $typeFilter === $tr ? 'selected' : '' ?>>
                        <?= e($tr) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="date_debut" value="<?= e($dateDebut) ?>" title="Date début">
            <input type="date" name="date_fin" value="<?= e($dateFin) ?>" title="Date fin">

            <button type="submit" class="btn-filter">Filtrer</button>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Heure</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Ressource</th>
                        <th>ID</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></td>
                                <td>
                                    <strong><?= e($log['utilisateur_nom']) ?></strong><br>
                                    <small><?= $log['utilisateur_role'] ? e(getRoleLabel($log['utilisateur_role'])) : '—' ?></small>
                                </td>
                                <td><strong><?= e($log['action']) ?></strong></td>
                                <td><span class="gender-badge"><?= e($log['type_ressource']) ?></span></td>
                                <td><?= $log['ressource_id'] !== null ? '<span class="matricule">#' . (int)$log['ressource_id'] . '</span>' : '—' ?></td>
                                <td><?= e($log['details'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">Aucune entrée dans le journal pour ces critères.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
