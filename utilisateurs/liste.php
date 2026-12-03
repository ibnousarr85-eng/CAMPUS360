<?php

require_once '../includes/auth.php';
requireRole(['super_admin']);

$pageTitle = "Gestion des utilisateurs";

$users = $pdo->query("
    SELECT id, nom, email, role, actif, derniere_connexion, created_at
    FROM administrateurs
    ORDER BY FIELD(role, 'super_admin', 'admin', 'consultation'), nom ASC
")->fetchAll();

$nbSuperAdminsActifs = (int)$pdo->query("
    SELECT COUNT(*) FROM administrateurs WHERE role = 'super_admin' AND actif = 1
")->fetchColumn();

$successMessages = [
    'ajout' => "Le compte utilisateur a été créé avec succès.",
    'modification' => "Le compte utilisateur a été mis à jour.",
    'statut' => "Le statut du compte a été modifié.",
    'password' => "Le mot de passe a été réinitialisé avec succès.",
];

$errorMessages = [
    'introuvable' => "Utilisateur introuvable.",
    'dernier_super_admin' => "Action refusée : vous ne pouvez pas désactiver le dernier super administrateur actif.",
    'auto_desactivation' => "Action refusée : vous ne pouvez pas désactiver votre propre session active.",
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
            <h1>Gestion des utilisateurs</h1>
            <p>Gérez les comptes, les rôles et les accès à CAMPUS360.</p>
        </div>

        <a href="ajouter.php" class="btn-primary">+ Nouvel utilisateur</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert-success"><p><?= e($successMsg) ?></p></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert-error"><p><?= e($errorMsg) ?></p></div>
    <?php endif; ?>

    <section class="student-stats">
        <div class="student-stat-card">
            <span>Total comptes</span>
            <strong><?= count($users) ?></strong>
            <small>Utilisateurs enregistrés</small>
        </div>

        <div class="student-stat-card">
            <span>Super Administrateurs actifs</span>
            <strong><?= $nbSuperAdminsActifs ?></strong>
            <small>Protection minimale : 1 requis</small>
        </div>

        <div class="student-stat-card">
            <span>Comptes actifs</span>
            <strong><?= count(array_filter($users, fn($u) => (int)$u['actif'] === 1)) ?></strong>
            <small>Autorisés à se connecter</small>
        </div>
    </section>

    <section class="content-card">

        <div class="content-card-header">
            <div>
                <h2>Liste des comptes</h2>
                <p>Trois niveaux d'autorisation : Super Administrateur, Administrateur et Consultation.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Dernière connexion</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                        $roleBadgeClass = match ($u['role']) {
                            'super_admin' => 'rank-1',
                            'admin' => 'matricule',
                            default => 'badge-neutral',
                        };
                        $isSelf = (int)$u['id'] === (int)($_SESSION['admin_id'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($u['nom']) ?></strong>
                                <?php if ($isSelf): ?>
                                    <small style="color:#2563EB;">(Vous)</small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($u['email']) ?></td>
                            <td><span class="<?= $roleBadgeClass ?>"><?= e(getRoleLabel($u['role'])) ?></span></td>
                            <td>
                                <?php if ((int)$u['actif'] === 1): ?>
                                    <span class="badge-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge-danger">Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $u['derniere_connexion']
                                    ? e(date('d/m/Y H:i', strtotime($u['derniere_connexion'])))
                                    : 'Jamais connecté' ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="modifier.php?id=<?= (int)$u['id'] ?>" class="action-edit">Modifier / MDP</a>

                                    <?php if (!$isSelf): ?>
                                        <form method="POST" action="action.php">
                                            <?= csrfInput() ?>
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="operation" value="toggle_actif">
                                            <?php if ((int)$u['actif'] === 1): ?>
                                                <button type="submit" class="action-delete"
                                                        onclick="return confirm('Désactiver le compte de <?= e($u['nom']) ?> ?');">
                                                    Désactiver
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="action-edit" style="background:#ECFDF5;color:#15803D;">
                                                    Réactiver
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </section>

</main>

<?php include '../includes/footer.php'; ?>
