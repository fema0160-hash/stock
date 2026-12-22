<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . "/helpers/auth.php";

?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paramètres - ERP STOCK</title>
    <?php require dirname(__DIR__) . "/layout/favicon.php"; ?>
    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/settings.css">
</head>
<body>

<?php require dirname(__DIR__) . "/layout/header.php"; ?>
<?php require dirname(__DIR__) . "/layout/sidebar.php"; ?>

<main class="container erp-page-content settings-page">
    <section class="settings-heading">
        <div>
            <span class="settings-eyebrow">ADMINISTRATION / CONFIGURATION</span>
            <h1>Paramètres</h1>
            <p>Gérez les accès et l'organisation des utilisateurs de votre ERP STOCK.</p>
        </div>
        <span class="settings-heading-icon" aria-hidden="true">&#9881;</span>
    </section>

    <section class="settings-section">
        <div class="settings-section-heading">
            <span class="settings-section-kicker">GESTION DES ACCÈS</span>
            <h2>Utilisateurs et sécurité</h2>
            <p>Accédez aux espaces de gestion selon les autorisations de votre compte.</p>
        </div>

        <div class="settings-cards">
            <?php if ($canUsers): ?>
                <a class="settings-card" href="users.php">
                    <span class="settings-card-icon settings-icon-users" aria-hidden="true">&#128101;</span>
                    <span class="settings-card-content">
                        <strong>Utilisateurs</strong>
                        <span>Consulter les comptes, suivre leur statut et gérer les accès utilisateurs.</span>
                        <small>Accéder aux utilisateurs <span aria-hidden="true">&#8594;</span></small>
                    </span>
                </a>
            <?php endif; ?>

            <?php if ($canRoles): ?>
                <a class="settings-card" href="roles.php">
                    <span class="settings-card-icon settings-icon-roles" aria-hidden="true">&#128272;</span>
                    <span class="settings-card-content">
                        <strong>Rôles et permissions</strong>
                        <span>Consulter les rôles et définir les autorisations associées à chaque profil.</span>
                        <small>Accéder aux rôles <span aria-hidden="true">&#8594;</span></small>
                    </span>
                </a>
            <?php endif; ?>
        </div>

        <?php if (!$canUsers && !$canRoles): ?>
            <div class="settings-empty">
                <strong>Aucune rubrique disponible</strong>
                <p>Votre compte ne dispose pas actuellement des droits d'accès aux rubriques Utilisateurs ou Rôles.</p>
            </div>
        <?php endif; ?>
    </section>
</main>

<script src="assets/js/sidebar.js?v=20261221"></script>
</body>
</html>
