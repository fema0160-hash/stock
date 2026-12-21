<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

function authCurrentUser(PDO $db): ?array
{
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId) return null;

    $stmt = $db->prepare('SELECT id, username, full_name, email FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function authRequireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        $next = (string) ($_SERVER['REQUEST_URI'] ?? 'articles.php');
        header('Location: login.php?next=' . rawurlencode($next));
        exit;
    }
}

function authHasPermission(PDO $db, int $userId, string $permission): bool
{
    $sql = 'SELECT 1 FROM user_roles ur
            INNER JOIN roles r ON r.id = ur.role_id AND r.is_system IN (0,1)
            INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
            INNER JOIN permissions p ON p.id = rp.permission_id
            WHERE ur.user_id = :user_id AND p.code = :permission LIMIT 1';
    $stmt = $db->prepare($sql);
    $stmt->execute(['user_id' => $userId, 'permission' => $permission]);
    return (bool) $stmt->fetchColumn();
}

function authRequirePermission(PDO $db, string $permission): void
{
    authRequireLogin();
    $userId = (int) $_SESSION['user_id'];
    if (!authHasPermission($db, $userId, $permission)) {
        http_response_code(403);
        exit('Accès refusé : permission insuffisante.');
    }
}

function authAuthorizeArticleRequest(PDO $db): void
{
    authRequireLogin();
    $userId = (int) $_SESSION['user_id'];
    $permission = 'articles.view';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save') {
            $permission = empty($_POST['id']) ? 'articles.create' : 'articles.update';
        } elseif ($action === 'toggle') {
            $permission = 'articles.toggle_status';
        } elseif (in_array($action, ['reference_save', 'reference_toggle'], true)) {
            $permission = 'referentials.manage';
        }
    } else {
        $view = (string) ($_GET['view'] ?? 'catalog');
        if (in_array($view, ['references', 'manage'], true)) {
            $permission = 'referentials.manage';
        } elseif ($view === 'new') {
            $permission = empty($_GET['edit']) ? 'articles.create' : 'articles.update';
        }
    }

    if (!authHasPermission($db, $userId, $permission)) {
        http_response_code(403);
        exit('Accès refusé : permission « ' . htmlspecialchars($permission, ENT_QUOTES, 'UTF-8') . ' » requise.');
    }
}

function authCsrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . '">';
}
