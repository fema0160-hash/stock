<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/auth.php';

$sidebarUserId = (int) ($currentUser['id'] ?? $_SESSION['user_id'] ?? 0);
$sidebarActive = (string) ($activeModule ?? '');
$sidebarCanArticles = $sidebarUserId > 0 && authHasPermission($db, $sidebarUserId, 'articles.view');
$sidebarCanStock = $sidebarUserId > 0 && authHasPermission($db, $sidebarUserId, 'stock.view');
?>
<aside class="erp-sidebar" aria-label="Navigation principale">
    <div class="erp-sidebar-heading">ESPACE DE TRAVAIL</div>
    <nav class="erp-sidebar-nav">
        <?php if ($sidebarCanArticles): ?>
            <a class="<?= $sidebarActive === 'articles' ? 'active' : '' ?>" href="articles.php?view=catalog">
                <span class="erp-sidebar-icon" aria-hidden="true">▦</span>
                <span>Articles</span>
            </a>
        <?php endif; ?>
        <?php if ($sidebarCanStock): ?>
            <a class="<?= $sidebarActive === 'stock' ? 'active' : '' ?>" href="stock.php">
                <span class="erp-sidebar-icon" aria-hidden="true">▤</span>
                <span>Gestion du stock</span>
            </a>
        <?php endif; ?>
    </nav>
</aside>
