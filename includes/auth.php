<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfInput(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrfToken(?string $token): bool
{
    if (!isset($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function currentUserRole(): string
{
    return $_SESSION['admin_role'] ?? 'consultation';
}

function getRoleLabel(string $role): string
{
    return match ($role) {
        'super_admin' => 'Super Administrateur',
        'admin' => 'Administrateur',
        'consultation' => 'Consultation',
        default => 'Utilisateur',
    };
}

function isSuperAdmin(): bool
{
    return currentUserRole() === 'super_admin';
}

function canWriteScolarite(): bool
{
    return in_array(currentUserRole(), ['super_admin', 'admin'], true);
}

function canExport(): bool
{
    return in_array(currentUserRole(), ['super_admin', 'admin', 'consultation'], true);
}

function requireAuth(): void
{
    global $pdo;

    if (!isset($_SESSION['admin_id'])) {
        header('Location: /gestion-etudiants/connexion.php');
        exit;
    }

    // Synchroniser le statut actif et le rôle depuis la base de données
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->prepare("SELECT id, nom, email, role, actif FROM administrateurs WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_SESSION['admin_id']]);
        $user = $stmt->fetch();

        if (!$user || (int)$user['actif'] !== 1) {
            $_SESSION = [];
            session_destroy();
            header('Location: /gestion-etudiants/connexion.php?error=desactive');
            exit;
        }

        $_SESSION['admin_nom'] = $user['nom'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['admin_role'] = $user['role'];
    }
}

function requireRole(array $allowedRoles): void
{
    requireAuth();

    if (!in_array(currentUserRole(), $allowedRoles, true)) {
        http_response_code(403);
        $pageTitle = "Accès refusé";
        include __DIR__ . '/header.php';
        include __DIR__ . '/sidebar.php';
        echo '<main class="main-content">';
        echo '<div class="page-heading"><div><span class="eyebrow">SÉCURITÉ</span><h1>Accès non autorisé</h1><p>Vos permissions actuelles (' . e(getRoleLabel(currentUserRole())) . ') ne permettent pas d\'accéder à cette ressource.</p></div>';
        echo '<a href="/gestion-etudiants/dashboard.php" class="btn-primary">Retour au tableau de bord</a></div>';
        echo '<section class="content-card"><div class="alert-error"><p>Erreur 403 : accès restreint. Contactez un super administrateur si nécessaire.</p></div></section>';
        echo '</main>';
        include __DIR__ . '/footer.php';
        exit;
    }
}

function logActivity(
    PDO $pdo,
    string $action,
    string $typeRessource,
    ?int $ressourceId = null,
    ?string $details = null,
    ?int $overrideUserId = null,
    ?string $overrideUserName = null,
    ?string $overrideUserRole = null
): void {
    try {
        $userId = $overrideUserId ?? ($_SESSION['admin_id'] ?? null);
        $userName = $overrideUserName ?? ($_SESSION['admin_nom'] ?? 'Système');
        $userRole = $overrideUserRole ?? ($_SESSION['admin_role'] ?? null);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $pdo->prepare("
            INSERT INTO journal_activite
                (utilisateur_id, utilisateur_nom, utilisateur_role, action, type_ressource, ressource_id, details, adresse_ip)
            VALUES
                (:utilisateur_id, :utilisateur_nom, :utilisateur_role, :action, :type_ressource, :ressource_id, :details, :adresse_ip)
        ");
        $stmt->execute([
            'utilisateur_id' => $userId ? (int)$userId : null,
            'utilisateur_nom' => mb_substr((string)$userName, 0, 100, 'UTF-8'),
            'utilisateur_role' => $userRole,
            'action' => mb_substr($action, 0, 100, 'UTF-8'),
            'type_ressource' => mb_substr($typeRessource, 0, 60, 'UTF-8'),
            'ressource_id' => $ressourceId,
            'details' => $details !== null ? mb_substr($details, 0, 255, 'UTF-8') : null,
            'adresse_ip' => $ip,
        ]);
    } catch (Throwable $e) {
        error_log('Journalisation impossible : ' . $e->getMessage());
    }
}
