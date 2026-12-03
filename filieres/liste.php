<?php

require_once '../includes/auth.php';
requireRole(['super_admin', 'admin']);

require_once '../config/database.php';

$pageTitle = "Gestion des filières";

$search = trim($_GET['search'] ?? '');
$params = [];

$sql = "
    SELECT
        f.id,
        f.nom,
        f.description,
        f.created_at,
        COUNT(DISTINCT e.id) AS total_etudiants,
        COUNT(DISTINCT m.id) AS total_matieres
    FROM filieres f
    LEFT JOIN etudiants e ON e.filiere_id = f.id
    LEFT JOIN matieres m ON m.filiere_id = f.id
";

if ($search !== '') {
    $sql .= " WHERE f.nom LIKE :search OR f.description LIKE :search ";
    $params['search'] = '%' . $search . '%';
}

$sql .= " GROUP BY f.id, f.nom, f.description, f.created_at ORDER BY f.nom ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$filieres = $stmt->fetchAll();

$totalFilieres = (int)$pdo->query("SELECT COUNT(*) FROM filieres")->fetchColumn();
$totalEtudiants = (int)$pdo->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
$totalMatieres = (int)$pdo->query("SELECT COUNT(*) FROM matieres")->fetchColumn();

$successMessages = [
    'ajout' => "La filière a été ajoutée avec succès.",
    'modification' => "La filière a été modifiée avec succès.",
    'suppression' => "La filière a été supprimée avec succès.",
];

$errorMessages = [
    'introuvable' => "La filière demandée est introuvable.",
    'dependances' => "Suppression refusée : cette filière possède encore des étudiants ou des matières associés.",
    'suppression' => "Une erreur est survenue lors de la suppression de la filière.",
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
            <span class="eyebrow">PROGRAMMES ACADÉMIQUES</span>
            <h1>Gestion des filières</h1>
            <p>Administrez les filières et suivez les effectifs et matières associés.</p>
        </div>

        <a href="ajouter.php" class="btn-primary">+ Ajouter une filière</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success"><p><?= e($successMsg) ?></p></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert-error"><p><?= e($errorMsg) ?></p></div>
    <?php endif; ?>

    <section class="student-stats">
        <div class="student-stat-card">
            <span>Total filières</span>
            <strong><?= number_format($totalFilieres, 0, ',', ' ') ?></strong>
            <small>Programmes actifs</small>
        </div>

        <div class="student-stat-card">
            <span>Étudiants rattachés</span>
            <strong><?= number_format($totalEtudiants, 0, ',', ' ') ?></strong>
            <small>Inscrits toutes filières</small>
        </div>

        <div class="student-stat-card">
            <span>Matières associées</span>
            <strong><?= number_format($totalMatieres, 0, ',', ' ') ?></strong>
            <small>Unités d'enseignement</small>
        </div>
    </section>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Liste des filières</h2>
                <p><?= count($filieres) ?> filière(s) affichée(s).</p>
            </div>
        </div>

        <form method="GET" class="student-filters filters-4">
            <input type="text" name="search" placeholder="Rechercher par nom ou description..."
                   value="<?= e($search) ?>" style="grid-column: span 2;">
            <button type="submit" class="btn-filter">Filtrer</button>
            <a href="liste.php" class="btn-reset">Réinitialiser</a>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Filière</th>
                        <th>Description</th>
                        <th>Étudiants</th>
                        <th>Matières</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($filieres)): ?>
                        <?php foreach ($filieres as $fil): ?>
                            <tr>
                                <td><strong><?= e($fil['nom']) ?></strong></td>
                                <td><?= e($fil['description'] ?: 'Aucune description') ?></td>
                                <td><span class="matricule"><?= (int)$fil['total_etudiants'] ?></span></td>
                                <td><span class="gender-badge"><?= (int)$fil['total_matieres'] ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="modifier.php?id=<?= (int)$fil['id'] ?>" class="action-edit">Modifier</a>

                                        <form method="POST" action="supprimer.php"
                                              onsubmit="return confirm('Confirmez-vous la suppression de la filière « <?= e($fil['nom']) ?> » ?');">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="id" value="<?= (int)$fil['id'] ?>">
                                            <button type="submit" class="action-delete">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">Aucune filière trouvée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
