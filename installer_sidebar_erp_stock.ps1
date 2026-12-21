$ErrorActionPreference = 'Stop'
$root = 'C:\xampp\htdocs\www\stock'
Set-Location $root

$files = @(
    'app\views\layout\sidebar.php',
    'public\assets\css\sidebar.css',
    'public\assets\js\sidebar.js'
)
@('app\views\layout','public\assets\css','public\assets\js') | ForEach-Object {
    New-Item -ItemType Directory -Force -Path (Join-Path $root $_) | Out-Null
}

$sidebarPhp = @'
<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/auth.php';

$sidebarUserId = (int) ($_SESSION['user_id'] ?? 0);
$sidebarCan = static function (string $permission) use ($db, $sidebarUserId): bool {
    return $sidebarUserId > 0 && authHasPermission($db, $sidebarUserId, $permission);
};

$sidebarItems = [
    ['label' => 'Tableau de bord', 'icon' => '▦', 'href' => null, 'permission' => 'dashboard.view', 'key' => 'dashboard', 'coming' => true],
    ['label' => 'Articles', 'icon' => '▤', 'href' => 'articles.php?view=catalog', 'permission' => 'articles.view', 'key' => 'articles', 'coming' => false],
    ['label' => 'Gestion du stock', 'icon' => '▣', 'href' => 'stock.php', 'permission' => 'stock.view', 'key' => 'stock', 'coming' => false],
    ['label' => 'Historique des mouvements', 'icon' => '↻', 'href' => 'stock.php?view=history', 'permission' => 'stock.history', 'key' => 'history', 'coming' => false],
    ['label' => 'Utilisateurs', 'icon' => '♙', 'href' => null, 'permission' => 'users.view', 'key' => 'users', 'coming' => true],
    ['label' => 'Rôles et permissions', 'icon' => '♧', 'href' => null, 'permission' => 'roles.manage', 'key' => 'roles', 'coming' => true],
    ['label' => 'Paramètres', 'icon' => '⚙', 'href' => null, 'permission' => 'settings.manage', 'key' => 'settings', 'coming' => true],
];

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
?>
<aside class="erp-sidebar" id="erp-sidebar" aria-label="Navigation principale">
    <div class="erp-sidebar-heading">
        <span class="erp-sidebar-mark" aria-hidden="true">▣</span>
        <span><strong>ERP STOCK</strong><small>MENU PRINCIPAL</small></span>
    </div>
    <nav class="erp-sidebar-nav">
        <?php foreach ($sidebarItems as $item): ?>
            <?php if ($sidebarCan($item['permission'])): ?>
                <?php $active = $sidebarActive === $item['key']; ?>
                <?php if ($item['coming']): ?>
                    <span class="erp-sidebar-link is-disabled" aria-disabled="true" title="Module prévu dans une prochaine étape">
                        <span class="erp-sidebar-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                        <span class="erp-sidebar-label"><?= e($item['label']) ?></span>
                        <small class="erp-sidebar-soon">À venir</small>
                    </span>
                <?php else: ?>
                    <a class="erp-sidebar-link<?= $active ? ' is-active' : '' ?>"
                       href="<?= e($item['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <span class="erp-sidebar-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                        <span class="erp-sidebar-label"><?= e($item['label']) ?></span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="erp-sidebar-footer">
        <span class="erp-sidebar-status-dot"></span>
        <span>Session sécurisée</span>
    </div>
</aside>
<div class="erp-sidebar-backdrop" id="erp-sidebar-backdrop" aria-hidden="true"></div>
'@

$sidebarCss = @'
:root {
    --erp-sidebar-width: 270px;
    --erp-sidebar-top: 108px;
    --erp-sidebar-bg: #102b4b;
    --erp-sidebar-border: rgba(255,255,255,.09);
}
.erp-sidebar {
    position: fixed;
    z-index: 900;
    top: var(--erp-sidebar-top);
    bottom: 0;
    left: 0;
    width: var(--erp-sidebar-width);
    display: flex;
    flex-direction: column;
    color: #edf4fc;
    background: linear-gradient(180deg, #102b4b 0%, #0a203b 100%);
    border-right: 1px solid rgba(12,31,54,.15);
    box-shadow: 8px 12px 28px rgba(9,29,53,.13);
    transform: translateX(0);
    transition: transform .22s ease;
    overflow-y: auto;
}
body.erp-sidebar-hidden .erp-sidebar { transform: translateX(-105%); }
.erp-sidebar-heading {
    min-height: 86px;
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 18px 22px;
    border-bottom: 1px solid var(--erp-sidebar-border);
}
.erp-sidebar-mark {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    color: #fff;
    background: linear-gradient(145deg,#f5a12b,#e87812);
    font-size: 22px;
}
.erp-sidebar-heading strong { display:block; font-size:16px; letter-spacing:.5px; }
.erp-sidebar-heading small {
    display:block;
    margin-top:5px;
    color:#9db4cf;
    font-size:9px;
    font-weight:800;
    letter-spacing:1.2px;
}
.erp-sidebar-nav { display:flex; flex-direction:column; gap:5px; padding:18px 12px; }
.erp-sidebar-link {
    min-height:48px;
    display:flex;
    align-items:center;
    gap:13px;
    padding:0 13px;
    border:1px solid transparent;
    border-radius:10px;
    color:#dce8f5;
    text-decoration:none;
    font:600 13px/1.35 Arial,Helvetica,sans-serif;
    transition:background .16s ease,border-color .16s ease,color .16s ease;
}
.erp-sidebar-link:hover { color:#fff; background:rgba(255,255,255,.075); }
.erp-sidebar-link.is-active {
    color:#fff;
    background:linear-gradient(100deg,rgba(243,154,36,.22),rgba(243,154,36,.08));
    border-color:rgba(243,154,36,.38);
    box-shadow:inset 3px 0 #f39a24;
}
.erp-sidebar-icon {
    width:23px;
    flex:0 0 23px;
    text-align:center;
    color:#ffad43;
    font-size:20px;
    line-height:1;
}
.erp-sidebar-label { flex:1; }
.erp-sidebar-link.is-disabled { color:#8fa4bd; cursor:not-allowed; }
.erp-sidebar-link.is-disabled .erp-sidebar-icon { color:#7189a4; }
.erp-sidebar-soon {
    padding:3px 6px;
    border-radius:5px;
    color:#a9bbcf;
    background:rgba(255,255,255,.08);
    font-size:9px;
    font-weight:700;
}
.erp-sidebar-footer {
    margin-top:auto;
    min-height:54px;
    display:flex;
    align-items:center;
    gap:9px;
    padding:0 22px;
    border-top:1px solid var(--erp-sidebar-border);
    color:#9db4cf;
    font-size:11px;
}
.erp-sidebar-status-dot { width:8px;height:8px;border-radius:50%;background:#19cf78;box-shadow:0 0 0 4px rgba(25,207,120,.12); }
.erp-sidebar-backdrop { display:none; }
.erp-sidebar-toggle {
    position:absolute;
    z-index:5;
    left:0;
    top:50%;
    width:36px;
    height:36px;
    display:grid;
    place-items:center;
    padding:0;
    transform:translateY(-50%);
    border:1px solid rgba(255,255,255,.25);
    border-radius:9px;
    color:#fff;
    background:rgba(255,255,255,.08);
    cursor:pointer;
}
.erp-sidebar-toggle:hover { background:rgba(255,255,255,.17); }
.erp-sidebar-toggle svg { width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round; }
.erp-header-main-row { position:relative; }
.erp-header-brand { margin-left:43px; }
.erp-page-content { transition:margin-left .22s ease,width .22s ease; }
body.erp-sidebar-visible .erp-page-content {
    width:auto;
    max-width:none;
    margin-left:calc(var(--erp-sidebar-width) + 24px);
    margin-right:24px;
}
body.erp-sidebar-hidden .erp-page-content {
    width:min(100% - 48px, 1600px);
    max-width:1600px;
    margin-left:auto;
    margin-right:auto;
}
@media (max-width: 760px) {
    :root { --erp-sidebar-top: 0px; }
    .erp-sidebar { z-index:1200; top:0; width:min(var(--erp-sidebar-width),86vw); }
    body.erp-sidebar-visible .erp-sidebar { transform:translateX(0); }
    body.erp-sidebar-hidden .erp-sidebar { transform:translateX(-105%); }
    .erp-sidebar-backdrop {
        position:fixed;
        z-index:1190;
        inset:0;
        background:rgba(5,17,31,.48);
    }
    body.erp-sidebar-visible .erp-sidebar-backdrop { display:block; }
    body.erp-sidebar-visible .erp-page-content,
    body.erp-sidebar-hidden .erp-page-content {
        width:auto;
        max-width:100%;
        margin-left:14px;
        margin-right:14px;
    }
    .erp-header-brand { margin-left:43px; }
}
@media (prefers-reduced-motion: reduce) {
    .erp-sidebar,.erp-page-content { transition:none; }
}
'@

$sidebarJs = @'
(() => {
    const body = document.body;
    const toggle = document.getElementById('erp-sidebar-toggle');
    const sidebar = document.getElementById('erp-sidebar');
    const backdrop = document.getElementById('erp-sidebar-backdrop');
    if (!toggle || !sidebar) return;

    const storageKey = 'erpStockSidebarState';
    let saved = 'open';
    try { saved = localStorage.getItem(storageKey) || 'open'; } catch (_) {}
    body.classList.toggle('erp-sidebar-hidden', saved === 'closed');
    body.classList.toggle('erp-sidebar-visible', saved !== 'closed');

    const setOpen = (open) => {
        body.classList.toggle('erp-sidebar-visible', open);
        body.classList.toggle('erp-sidebar-hidden', !open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Masquer le menu' : 'Afficher le menu');
        try { localStorage.setItem(storageKey, open ? 'open' : 'closed'); } catch (_) {}
    };

    toggle.addEventListener('click', () => {
        setOpen(!body.classList.contains('erp-sidebar-visible'));
    });
    backdrop?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && body.classList.contains('erp-sidebar-visible')) {
            setOpen(false);
        }
    });
})();
'@

function Write-Utf8NoBom([string]$Path, [string]$Content) {
    $full = Join-Path $root $Path
    [System.IO.File]::WriteAllText($full, $Content, [System.Text.UTF8Encoding]::new($false))
}
Write-Utf8NoBom 'app\views\layout\sidebar.php' $sidebarPhp
Write-Utf8NoBom 'public\assets\css\sidebar.css' $sidebarCss
Write-Utf8NoBom 'public\assets\js\sidebar.js' $sidebarJs

$headerPath = Join-Path $root 'app\views\layout\header.php'
$header = [System.IO.File]::ReadAllText($headerPath)
if ($header -notmatch 'erp-sidebar-toggle') {
    $header = $header.Replace(
        '<div class="erp-header-main-row">',
        '<div class="erp-header-main-row">' + "`r`n" + '        <button class="erp-sidebar-toggle" id="erp-sidebar-toggle" type="button" aria-controls="erp-sidebar" aria-expanded="true" aria-label="Masquer le menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>'
    )
    [System.IO.File]::WriteAllText($headerPath, $header, [System.Text.UTF8Encoding]::new($false))
}

$pages = @(
    @{ Path='app\views\articles\index.php'; Header='<?php require dirname(__DIR__) . ''/layout/header.php''; ?>'; Main='<main class="container">'; Css='<link rel="stylesheet" href="assets/css/header.css">'; },
    @{ Path='public\stock_index.php'; Header='<?php require dirname(__DIR__) . ''/app/views/layout/header.php''; ?>'; Main='<main class="container">'; Css='<link rel="stylesheet" href="assets/css/header.css">'; }
)
foreach ($page in $pages) {
    $path = Join-Path $root $page.Path
    $content = [System.IO.File]::ReadAllText($path)
    $backup = "$path.sidebar-backup"
    if (-not (Test-Path $backup)) { [System.IO.File]::Copy($path, $backup) }

    if ($content -notmatch 'assets/css/sidebar.css') {
        $content = $content.Replace($page.Css, $page.Css + "`r`n    " + '<link rel="stylesheet" href="assets/css/sidebar.css?v=20261221">')
    }
    if ($content -notmatch 'layout/sidebar.php') {
        $content = $content.Replace($page.Header, $page.Header + "`r`n<?php require dirname(__DIR__) . '" + ($(if ($page.Path -like 'app\*') {'/layout/sidebar.php'} else {'/app/views/layout/sidebar.php'})) + "'; ?>")
    }
    if ($content -notmatch 'erp-page-content') {
        $content = $content.Replace($page.Main, '<main class="container erp-page-content">')
    }
    if ($content -notmatch 'assets/js/sidebar.js') {
        $content = $content.Replace('</body>', '    <script src="assets/js/sidebar.js?v=20261221"></script>' + "`r`n</body>")
    }
    [System.IO.File]::WriteAllText($path, $content, [System.Text.UTF8Encoding]::new($false))
}

Write-Host ''
Write-Host 'Sidebar ERP STOCK installée dans les pages Articles et Stock.' -ForegroundColor Green
Write-Host 'Vérifiez maintenant les fichiers PHP avec les commandes de lint indiquées dans le guide.' -ForegroundColor Cyan
