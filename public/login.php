<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

$db = Database::getConnection();
$error = '';

/*
 * Validation sécurisée de la destination après connexion.
 * Seules les pages locales Articles et Stock sont autorisées.
 */
$nextRaw = (string) ($_GET['next'] ?? $_POST['next'] ?? 'articles.php');

$nextPath = (string) (parse_url($nextRaw, PHP_URL_PATH) ?? '');
$nextQuery = (string) (parse_url($nextRaw, PHP_URL_QUERY) ?? '');
$nextScheme = parse_url($nextRaw, PHP_URL_SCHEME);
$nextHost = parse_url($nextRaw, PHP_URL_HOST);

$nextPage = basename($nextPath);
$scriptDir = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/login.php')),
    '/'
);

$allowedPages = ['articles.php', 'stock.php', 'dashboard.php', 'settings.php', 'users.php', 'roles.php'];

$validPath = in_array($nextPage, $allowedPages, true)
    && in_array($nextPath, [$nextPage, $scriptDir . '/' . $nextPage], true);

$validQuery = (bool) preg_match('/^[A-Za-z0-9_=&%.-]*$/', $nextQuery);

if (
    $nextScheme !== null
    || $nextHost !== null
    || !$validPath
    || !$validQuery
) {
    $next = 'articles.php';
} else {
    $next = $nextPage . ($nextQuery !== '' ? '?' . $nextQuery : '');
}

/* Redirection des utilisateurs déjà connectés. */
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . $next);
    exit;
}

/* Traitement du formulaire de connexion. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        (string) $_SESSION['csrf_token'],
        (string) ($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(419);
        exit('Session expirée. Rechargez la page.');
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $ip = substr(
        (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
        0,
        45
    );

    /* Limitation à 5 tentatives échouées en 15 minutes. */
    $rate = $db->prepare(
        'SELECT COUNT(*)
         FROM auth_login_attempts
         WHERE username = :username
           AND ip_address = :ip
           AND was_successful = 0
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
    );

    $rate->execute([
        'username' => $username,
        'ip' => $ip
    ]);

    if ((int) $rate->fetchColumn() >= 5) {

        $error = 'Trop de tentatives. Réessayez dans 15 minutes.';

    } else {

        $stmt = $db->prepare(
            'SELECT id, password_hash, is_active
             FROM users
             WHERE username = :username
             LIMIT 1'
        );

        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $valid = $user
            && (int) $user['is_active'] === 1
            && password_verify($password, $user['password_hash']);

        /* Journalisation de la tentative. */
        $log = $db->prepare(
            'INSERT INTO auth_login_attempts
             (username, ip_address, attempted_at, was_successful)
             VALUES (:username, :ip, NOW(), :success)'
        );

        $log->execute([
            'username' => $username,
            'ip' => $ip,
            'success' => $valid ? 1 : 0
        ]);

        if ($valid) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];

            $db->prepare(
                'UPDATE users
                 SET last_login_at = NOW()
                 WHERE id = :id'
            )->execute([
                'id' => (int) $user['id']
            ]);

            header('Location: ' . $next);
            exit;

        }

        $error = 'Identifiant ou mot de passe incorrect.';
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17365f">

    <title>Connexion — ERP STOCK</title>

    <?php require dirname(__DIR__) . '/app/views/layout/favicon.php'; ?>

    <link rel="stylesheet" href="assets/css/auth.css?v=20261220">
</head>

<body>

    <main class="auth-shell">

        <section class="auth-visual" aria-label="Présentation ERP STOCK">

            <div class="brand">
                <img src="assets/images/erp-stock-logo.svg" alt="ERP STOCK">
            </div>

            <div class="visual-copy">
                <p class="visual-kicker">Gestion intelligente des stocks</p>

                <h2>Maîtrisez vos stocks. Pilotez votre activité.</h2>

                <p>
                    Une solution centralisée pour suivre vos articles,
                    vos mouvements et vos opérations en toute simplicité.
                </p>
            </div>

            <div class="visual-footer">
                GESTION · CONTRÔLE · OPTIMISATION
            </div>

        </section>

        <section class="auth-panel" aria-label="Connexion">

            <p class="eyebrow">ESPACE SÉCURISÉ</p>

            <h1>Bienvenue</h1>

            <p class="muted">
                Connectez-vous pour accéder à votre espace de gestion.
            </p>

            <?php if ($error !== ''): ?>
                <div class="error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <input
                    type="hidden"
                    name="next"
                    value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label>
                    Identifiant

                    <input
                        name="username"
                        autocomplete="username"
                        required
                        autofocus
                        value="<?= htmlspecialchars((string) ($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </label>

                <label>
                    Mot de passe

                    <span class="password-wrap">

                        <input
                            id="password"
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            class="password-toggle"
                            id="togglePassword"
                            type="button"
                            aria-label="Afficher le mot de passe"
                            aria-pressed="false"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>

                    </span>
                </label>

                <button class="submit-btn" type="submit">
                    Se connecter
                </button>

            </form>

        </section>

    </main>

    <script>
    (() => {
        const field = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');

        if (!field || !toggle) return;

        const eye = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';

        const eyeOff = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>';

        toggle.addEventListener('click', () => {
            const show = field.type === 'password';

            field.type = show ? 'text' : 'password';
            toggle.innerHTML = show ? eyeOff : eye;

            toggle.setAttribute(
                'aria-label',
                show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'
            );

            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
    })();
    </script>

</body>
</html>