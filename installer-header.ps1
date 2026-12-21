$ErrorActionPreference = "Stop"
$root = (Get-Location).Path
$viewPath = Join-Path $root "app\views\articles\index.php"
if (-not (Test-Path $viewPath)) { throw "Fichier introuvable : $viewPath. Placez-vous à la racine de ERP STOCK." }

$utf8 = New-Object System.Text.UTF8Encoding($false)
$files = @{
    "app\views\layout\header.php" = @'
<?php
declare(strict_types=1);

/**
 * En-tête partagé ERP STOCK.
 * Les informations utilisateur sont lues depuis la session existante.
 */
$headerUser = $_SESSION['user'] ?? $_SESSION['utilisateur'] ?? [];
if (!is_array($headerUser)) {
    $headerUser = [];
}

$headerName = trim((string) (
    $headerUser['full_name']
    ?? $headerUser['name']
    ?? $headerUser['nom_complet']
    ?? $_SESSION['user_name']
    ?? $_SESSION['nom_utilisateur']
    ?? $_SESSION['username']
    ?? ''
));

$headerRole = trim((string) (
    $headerUser['role_label']
    ?? $headerUser['role_name']
    ?? $headerUser['role']
    ?? $_SESSION['user_role']
    ?? $_SESSION['role']
    ?? ''
));

$headerRoleLabels = [
    'gest' => 'Gestionnaire',
    'admin' => 'Administrateur',
    'administrator' => 'Administrateur',
    'manager' => 'Gestionnaire',
];
$headerRole = $headerRoleLabels[strtolower($headerRole)] ?? $headerRole;

$headerAuthenticated = $headerName !== ''
    || isset($_SESSION['user_id'])
    || isset($_SESSION['utilisateur_id'])
    || !empty($headerUser);

if ($headerName === '') {
    $headerName = $headerAuthenticated ? 'Utilisateur ERP STOCK' : 'Utilisateur non identifié';
}

$headerInitials = 'US';
$nameParts = preg_split('/\s+/u', $headerName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
if (count($nameParts) >= 2) {
    $headerInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1));
} elseif (count($nameParts) === 1) {
    $headerInitials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
}
?>
<header class="erp-header" role="banner">
    <a class="erp-header-brand" href="index.php" aria-label="ERP STOCK - Accueil">
        <img src="assets/images/erp-stock-logo.svg" alt="" width="52" height="52">
        <span class="erp-header-wordmark"><strong>ERP</strong> STOCK</span>
    </a>

    <div class="erp-header-date" aria-label="Date et heure actuelles">
        <span class="erp-header-date-label">DATE &amp; HEURE</span>
        <span class="erp-header-date-value" id="erp-header-date">--/--/----</span>
        <span class="erp-header-date-divider"></span>
        <span class="erp-header-time-value" id="erp-header-time">--:--:--</span>
    </div>

    <div class="erp-header-user">
        <span class="erp-header-avatar" aria-hidden="true"><?= e($headerInitials) ?></span>
        <span class="erp-header-user-text">
            <strong><?= e($headerName) ?></strong>
            <small><?= e($headerRole !== '' ? $headerRole : ($headerAuthenticated ? 'Compte utilisateur' : 'Session non authentifiée')) ?></small>
        </span>
    </div>

    <a class="erp-header-logout" href="logout.php" aria-label="Déconnexion">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-7h6a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-6"/></svg>
        <span>Déconnexion</span>
    </a>

    <span class="erp-header-connection <?= $headerAuthenticated ? 'is-connected' : 'is-session' ?>"
          aria-label="<?= $headerAuthenticated ? 'Utilisateur connecté' : 'Session active, utilisateur non identifié' ?>">
        <span class="erp-header-connection-dot"></span>
        <?= $headerAuthenticated ? 'Connecté' : 'Session active' ?>
    </span>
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

'@
    "public\assets\css\header.css" = @'
* { box-sizing: border-box; }
.erp-header {
    width: 100%;
    min-height: 104px;
    padding: 16px clamp(16px, 3vw, 42px);
    display: flex;
    align-items: center;
    gap: clamp(14px, 2vw, 30px);
    color: #fff;
    background: linear-gradient(110deg, #09264a 0%, #061d3d 58%, #0b315d 100%);
    border-top: 5px solid #f39a24;
    box-shadow: 0 5px 18px rgba(8, 29, 57, .18);
    font-family: Arial, Helvetica, sans-serif;
}
.erp-header-brand {
    min-width: 235px;
    display: flex;
    align-items: center;
    gap: 13px;
    color: #fff;
    text-decoration: none;
    padding-right: clamp(12px, 2vw, 28px);
    border-right: 1px solid rgba(255,255,255,.34);
}
.erp-header-brand img { width: 52px; height: 52px; object-fit: contain; }
.erp-header-wordmark { font-size: 25px; font-weight: 800; letter-spacing: .3px; white-space: nowrap; }
.erp-header-wordmark strong { color: #ff9b22; }
.erp-header-date {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 52px;
    padding: 0 16px;
    border: 1px solid rgba(84, 166, 231, .65);
    border-radius: 13px;
    background: rgba(3, 20, 43, .35);
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.erp-header-date-label { color: #9bb9d9; font-size: 9px; font-weight: 800; letter-spacing: 1px; }
.erp-header-date-value, .erp-header-time-value { color: #fff; font-size: 15px; font-weight: 700; }
.erp-header-date-divider { width: 1px; height: 25px; background: rgba(255,255,255,.3); }
.erp-header-user {
    min-width: 0;
    flex: 1;
    display: flex;
    align-items: center;
    gap: 13px;
    padding-left: 2px;
}
.erp-header-avatar {
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    color: #fff;
    background: linear-gradient(145deg, #ffad31, #ec7511);
    border: 2px solid rgba(255,255,255,.8);
    font-size: 15px;
    font-weight: 800;
}
.erp-header-user-text { min-width: 0; display: flex; flex-direction: column; gap: 5px; }
.erp-header-user-text strong { overflow: hidden; text-overflow: ellipsis; font-size: 13px; }
.erp-header-user-text small { color: #b7c9df; font-size: 11px; }
.erp-header-logout {
    min-height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 0 17px;
    color: #fff;
    border: 1px solid rgba(255,255,255,.65);
    border-radius: 12px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    transition: background .15s ease, border-color .15s ease;
}
.erp-header-logout:hover { background: rgba(255,255,255,.12); border-color: #fff; }
.erp-header-logout svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.erp-header-connection {
    min-height: 45px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 0 15px;
    border-radius: 24px;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}
.erp-header-connection-dot { width: 10px; height: 10px; border-radius: 50%; }
.erp-header-connection.is-connected { color: #d8ffeb; border: 1px solid #08c86b; background: rgba(0, 169, 88, .13); box-shadow: 0 0 13px rgba(0, 221, 111, .12); }
.erp-header-connection.is-connected .erp-header-connection-dot { background: #00e676; box-shadow: 0 0 9px #00e676; }
.erp-header-connection.is-session { color: #ffe6bd; border: 1px solid #d88b2d; background: rgba(216, 139, 45, .12); }
.erp-header-connection.is-session .erp-header-connection-dot { background: #ffb74d; }
@media (max-width: 1050px) {
    .erp-header { flex-wrap: wrap; gap: 13px 18px; }
    .erp-header-brand { min-width: 205px; }
    .erp-header-user { flex-basis: calc(100% - 350px); }
}
@media (max-width: 680px) {
    .erp-header { padding: 14px; gap: 12px; }
    .erp-header-brand { min-width: 0; flex: 1 1 100%; border-right: 0; padding-right: 0; }
    .erp-header-wordmark { font-size: 22px; }
    .erp-header-date { flex: 1 1 100%; justify-content: center; }
    .erp-header-user { flex: 1 1 100%; }
    .erp-header-logout { flex: 1; }
    .erp-header-connection { flex: 1; }
}

'@
    "public\assets\images\erp-stock-logo.svg" = @'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" role="img" aria-label="ERP STOCK">
  <path d="M10 42 50 14l40 28v45H10z" fill="#f39a24"/>
  <path d="M19 46 50 25l31 21v32H19z" fill="#0a2a50"/>
  <path d="M28 53 50 38l22 15v25H28z" fill="#fff"/>
  <path d="m28 53 22 15 22-15M50 68v20" fill="none" stroke="#0a2a50" stroke-width="3"/>
  <path d="m37 58 13-9 13 9-13 9z" fill="#f39a24"/>
  <path d="M10 88h80" stroke="#0a2a50" stroke-width="5" stroke-linecap="round"/>
</svg>

'@
    "public\logout.php" = @'
<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();
header('Location: index.php');
exit;

'@
}
foreach ($entry in $files.GetEnumerator()) {
    $target = Join-Path $root $entry.Key
    $parent = Split-Path $target -Parent
    if (-not (Test-Path $parent)) { New-Item -ItemType Directory -Path $parent -Force | Out-Null }
    [System.IO.File]::WriteAllText($target, $entry.Value, $utf8)
}

$view = [System.IO.File]::ReadAllText($viewPath)
$oldHeader = '<header class="topbar">' + "`r?`n" + '    <div><span class="brand">ERP <b>STOCK</b></span><small>Gestion · Contrôle · Optimisation</small></div>' + "`r?`n" + '    <span class="module-tag">GESTION DES ARTICLES</span>' + "`r?`n" + '</header>'
if ($view -match '(?s)<header class="topbar">.*?</header>') {
    $view = [regex]::Replace($view, '<header class="topbar">.*?</header>', "<?php require dirname(__DIR__) . '/layout/header.php'; ?>", [System.Text.RegularExpressions.RegexOptions]::Singleline)
} elseif ($view -notmatch "layout/header\.php") {
    throw "Le bloc header attendu n'a pas été trouvé. Aucun remplacement de la vue n'a été effectué."
}
if ($view -notmatch 'assets/css/header\.css') {
    $view = $view.Replace('<link rel="stylesheet" href="assets/css/articles.css">', '<link rel="stylesheet" href="assets/css/articles.css">' + "`r`n    <link rel=""stylesheet"" href=""assets/css/header.css"">")
}
[System.IO.File]::WriteAllText($viewPath, $view, $utf8)
Write-Host "HEADER centralisé installé dans ERP STOCK." -ForegroundColor Green
Write-Host "Fichiers créés : header.php, header.css, logo SVG et logout.php."
Write-Host "La date et l'heure sont actualisées chaque seconde."
Write-Host "Vérifiez ensuite les clés de session utilisateur dans votre futur module d'authentification."
