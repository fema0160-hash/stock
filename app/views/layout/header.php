<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/auth.php';

$headerUser = null;
$headerRole = '';

if (isset($db) && $db instanceof PDO) {
    $headerUser = authCurrentUser($db);
    if ($headerUser !== null) {
        $roleStatement = $db->prepare(
            'SELECT GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR " · ")
             FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = :user_id'
        );
        $roleStatement->execute(['user_id' => (int) $headerUser['id']]);
        $headerRole = trim((string) $roleStatement->fetchColumn());
    }
}

$headerDisplayName = trim((string) (
    $headerUser['username']
    ?? $headerUser['full_name']
    ?? 'Utilisateur'
));
$headerAuthenticated = $headerUser !== null;
if ($headerRole === '' && $headerAuthenticated) {
    $headerRole = 'Compte utilisateur';
}

$headerInitials = 'US';
$nameParts = preg_split('/\s+/u', $headerDisplayName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
if (count($nameParts) >= 2) {
    $headerInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1));
} elseif (count($nameParts) === 1) {
    $headerInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
}

$pageTitle = $pageTitle ?? 'ERP STOCK';
$pageEyebrow = $pageEyebrow ?? '';
$pageDescription = $pageDescription ?? '';
?>
<header class="erp-header" role="banner">
    <div class="erp-header-main-row">
        <button class="erp-sidebar-toggle" id="erp-sidebar-toggle" type="button" aria-controls="erp-sidebar" aria-expanded="true" aria-label="Masquer le menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <a class="erp-header-brand" href="index.php" aria-label="ERP STOCK - Accueil">
            <img src="assets/images/erp-stock-logo.svg" alt="" width="52" height="52">
            <span class="erp-header-wordmark"><strong>ERP</strong> STOCK</span>
        </a>

        <span class="erp-header-separator" aria-hidden="true"></span>

        <div class="erp-header-title-group"><div class="erp-header-page-title"><?= e($pageTitle) ?></div><?php if ($pageDescription !== ''): ?><div class="erp-header-description"><?= e($pageDescription) ?></div><?php endif; ?></div>

        <span class="erp-header-separator erp-header-optional-separator" aria-hidden="true"></span>

        <div class="erp-header-date" aria-label="Date et heure actuelles">
            <span class="erp-header-date-value" id="erp-header-date">--/--/----</span>
            <span class="erp-header-time-value" id="erp-header-time">--:--:--</span>
        </div>

        <span class="erp-header-separator erp-header-optional-separator" aria-hidden="true"></span>

        <div class="erp-header-user">
            <span class="erp-header-avatar" aria-hidden="true"><?= e($headerInitials) ?></span>
            <span class="erp-header-user-text">
                <strong><?= e($headerDisplayName) ?></strong>
                <small><?= e($headerRole !== '' ? $headerRole : 'Session non authentifiée') ?></small>
            </span>
        </div>

        <a class="erp-header-logout" href="logout.php" aria-label="Déconnexion">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-7h6a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-6"/></svg>
            <span>Déconnexion</span>
        </a>

        <span class="erp-header-connection <?= $headerAuthenticated ? 'is-connected' : 'is-session' ?>"
              aria-label="<?= $headerAuthenticated ? 'Utilisateur connecté' : 'Session non authentifiée' ?>">
            <span class="erp-header-connection-dot"></span>
            <?= $headerAuthenticated ? 'Connecté' : 'Non connecté' ?>
        </span>
    </div>

    <div class="erp-header-module-info">
        <?php if ($pageEyebrow !== ''): ?>
            <div class="erp-header-eyebrow"><?= e($pageEyebrow) ?></div>
        <?php endif; ?>
        <?php if ($pageDescription !== ''): ?>
        <?php endif; ?>
    </div>
</header>
<script>
(() => {
    const dateNode = document.getElementById('erp-header-date');
    const timeNode = document.getElementById('erp-header-time');
    if (!dateNode || !timeNode) return;

    const formatterDate = new Intl.DateTimeFormat('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric'
    });
    const formatterTime = new Intl.DateTimeFormat('fr-FR', {
        hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
    });

    const refreshHeaderClock = () => {
        const now = new Date();
        dateNode.textContent = formatterDate.format(now);
        timeNode.textContent = formatterTime.format(now);
    };

    refreshHeaderClock();
    window.setInterval(refreshHeaderClock, 1000);
})();
</script>
