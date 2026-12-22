<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/auth.php';

$sidebarUserId = (int) ($_SESSION['user_id'] ?? 0);
$sidebarCan = static function (string $permission) use ($db, $sidebarUserId): bool {
    return $sidebarUserId > 0 && authHasPermission($db, $sidebarUserId, $permission);
};

$showSettings = $sidebarCan('settings.manage')
    || $sidebarCan('users.view')
    || $sidebarCan('roles.manage');

$sidebarScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$sidebarView = (string) ($_GET['view'] ?? '');

$sidebarActive = match ($sidebarScript) {
    'articles.php' => 'articles',
    'stock.php', 'stock_index.php' => $sidebarView === 'history' ? 'history' : 'stock',
    'dashboard.php' => 'dashboard',
    'users.php' => 'users',
    'roles.php' => 'roles',
    'settings.php' => 'settings',
    default => '',
};

$settingsHasActiveChild = in_array($sidebarActive, ['users', 'roles'], true);
?>
<aside class="erp-sidebar" id="erp-sidebar" aria-label="Navigation principale">
    <div class="erp-sidebar-heading">
        <span class="erp-sidebar-mark" aria-hidden="true">&#9635;</span>
        <span><strong>ERP STOCK</strong><small>MENU PRINCIPAL</small></span>
    </div>

    <nav class="erp-sidebar-nav">
        <?php
        $sidebarMainItems = [
            ['label' => 'Tableau de bord', 'icon' => '&#9638;', 'href' => 'dashboard.php', 'permission' => 'dashboard.view', 'key' => 'dashboard'],
            ['label' => 'Gestion du stock', 'icon' => '&#9635;', 'href' => 'stock.php', 'permission' => 'stock.view', 'key' => 'stock'],
        ];
        ?>

        <?php foreach ($sidebarMainItems as $item): ?>
            <?php if ($sidebarCan($item['permission'])): ?>
                <?php $active = $sidebarActive === $item['key']; ?>
                <a class="erp-sidebar-link<?= $active ? ' is-active' : '' ?>"
                   href="<?= e($item['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                    <span class="erp-sidebar-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                    <span class="erp-sidebar-label"><?= e($item['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($sidebarCan("settings.manage") || $sidebarCan("users.view") || $sidebarCan("roles.manage")): ?>
            <?php $active = $sidebarActive === "settings"; ?>
            <a class="erp-sidebar-link<?= $active ? " is-active" : "" ?>"
               href="settings.php"<?= $active ? " aria-current=page" : "" ?>>
                <span class="erp-sidebar-icon" aria-hidden="true">&#9881;</span>
                <span class="erp-sidebar-label">Paramètres</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="erp-sidebar-footer">
        <span class="erp-sidebar-status-dot"></span>
        <span>Session sécurisée</span>
    </div>
</aside>
<div class="erp-sidebar-backdrop" id="erp-sidebar-backdrop" aria-hidden="true"></div>
