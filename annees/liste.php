<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

require_once '../includes/academique.php';

$pageTitle = "Années académiques";
$annees = getAnneesAcademiques($pdo);
$anneeActive = getAnneeAcademiqueActive($pdo);

$successMessages = [
    'ajout' => "L'année académique a été ajoutée avec succès.",
    'modification' => "L'année académique a été mise à jour.",
    'activation' => "L'année académique active a été changée avec succès.",
    'archivage' => "L'année académique a été archivée.",
    'suppression' => "L'année académique a été supprimée.",
];

$errorMessages = [
    'introuvable' => "Année académique introuvable.",
    'dependances' => "Suppression impossible : cette année contient déjà des notes enregistrées.",
    'active_archive' => "Impossible d'archiver l'année actuellement active. Activez d'abord une autre année.",
    'active_delete' => "Impossible de supprimer l'année actuellement active.",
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
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Années académiques</h1>
            <p>
                Année actuellement active :
                <span class="year-pill"><?= e($anneeActive ? $anneeActive['libelle'] : 'Aucune') ?></span>
            </p>
        </div>

        <a href="ajouter.php" class="btn-primary">+ Nouvelle année académique</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success"><p><?= e($successMsg) ?></p></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert-error"><p><?= e($errorMsg) ?></p></div>
    <?php endif; ?>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Historique et configuration des années</h2>
                <p>Une seule année académique peut être active à la fois. Les notes sont rattachées à une année.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Année académique</th>
                        <th>Période</th>
                        <th>Statut</th>
                        <th>Notes associées</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($annees)): ?>
                        <?php foreach ($annees as $an): ?>
                            <tr>
                                <td><strong><?= e($an['libelle']) ?></strong></td>
                                <td>
                                    <?= $an['date_debut'] ? e(date('d/m/Y', strtotime($an['date_debut']))) : '—' ?>
                                    →
                                    <?= $an['date_fin'] ? e(date('d/m/Y', strtotime($an['date_fin']))) : '—' ?>
                                </td>
                                <td>
                                    <?php if ((int)$an['est_active'] === 1): ?>
                                        <span class="badge-success">Active</span>
                                    <?php elseif ($an['statut'] === 'archivee'): ?>
                                        <span class="badge-warning">Archivée</span>
                                    <?php else: ?>
                                        <span class="badge-neutral">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="matricule"><?= (int)$an['total_notes'] ?> note(s)</span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="modifier.php?id=<?= (int)$an['id'] ?>" class="action-edit">Modifier</a>

                                        <?php if ((int)$an['est_active'] !== 1): ?>
                                            <form method="POST" action="action.php">
                                                <?= csrfInput() ?>
                                                <input type="hidden" name="id" value="<?= (int)$an['id'] ?>">
                                                <input type="hidden" name="operation" value="activer">
                                                <button type="submit" class="action-edit" style="background:#ECFDF5;color:#15803D;">
                                                    Activer
                                                </button>
                                            </form>

                                            <?php if ($an['statut'] !== 'archivee'): ?>
                                                <form method="POST" action="action.php">
                                                    <?= csrfInput() ?>
                                                    <input type="hidden" name="id" value="<?= (int)$an['id'] ?>">
                                                    <input type="hidden" name="operation" value="archiver">
                                                    <button type="submit" class="action-edit" style="background:#FFFBEB;color:#B45309;">
                                                        Archiver
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form method="POST" action="action.php"
                                                  onsubmit="return confirm('Supprimer l\'année <?= e($an['libelle']) ?> ?');">
                                                <?= csrfInput() ?>
                                                <input type="hidden" name="id" value="<?= (int)$an['id'] ?>">
                                                <input type="hidden" name="operation" value="supprimer">
                                                <button type="submit" class="action-delete">Supprimer</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">Aucune année académique enregistrée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
