<?php
declare(strict_types=1);

if (!isset($contentView) || !is_string($contentView) || $contentView === '') {
    throw new RuntimeException('La vue de contenu du layout est obligatoire.');
}

$pageTitle = $pageTitle ?? 'ERP STOCK';
$pageEyebrow = $pageEyebrow ?? '';
$pageDescription = $pageDescription ?? '';
$activeModule = $activeModule ?? '';
$pageStyles = $pageStyles ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require __DIR__ . '/favicon.php'; ?>
    <title><?= e($pageTitle) ?> — ERP STOCK</title>
    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <?php foreach ($pageStyles as $style): ?>
        <link rel="stylesheet" href="<?= e((string) $style) ?>">
    <?php endforeach; ?>
</head>
<body class="erp-app">
    <?php require __DIR__ . '/header.php'; ?>
    <div class="erp-app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="erp-main-content">
            <?php require $contentView; ?>
        </main>
    </div>
    <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
