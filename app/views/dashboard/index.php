<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/../helpers/auth.php';

$pageTitle = 'Tableau de bord';
$pageEyebrow = 'PILOTAGE GÉNÉRAL / TABLEAU DE BORD';
$pageDescription = "Vue d'ensemble de votre activité et de la situation du stock.";

$indicators = $indicators ?? [];
$reorderItems = $reorderItems ?? [];
$recentMovements = $recentMovements ?? [];

$e = static fn($value): string =>
    htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$qty = static fn($value): string =>
    number_format((float) $value, 3, ',', ' ');

$money = static fn($value): string =>
    number_format((float) $value, 2, ',', ' ') . ' MAD';

$uid = (int) ($currentUser['id'] ?? 0);
$canStock = authHasPermission($db, $uid, 'stock.view');
$canHistory = authHasPermission($db, $uid, 'stock.history');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord - ERP STOCK</title>
    <?php require dirname(__DIR__) . '/layout/favicon.php'; ?>
    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<?php require dirname(__DIR__) . '/layout/sidebar.php'; ?>

<main class="container erp-page-content dashboard-page">

    <section class="dashboard-heading">
        <div>
            <span class="dashboard-eyebrow">PILOTAGE GÉNÉRAL · ERP STOCK</span>
            <h1>Tableau de bord</h1>
            <p>Vue d'ensemble de votre activité et de la situation du stock.</p>
        </div>
        <span class="dashboard-date"><?= $e(date('d/m/Y')) ?></span>
    </section>

    <section class="dashboard-kpis">

        <article class="dashboard-kpi">
            <span class="dashboard-kpi-icon">A</span>
            <div>
                <span>Articles actifs</span>
                <strong><?= (int) ($indicators['article_count'] ?? 0) ?></strong>
            </div>
        </article>

        <article class="dashboard-kpi dashboard-kpi-alert">
            <span class="dashboard-kpi-icon">!</span>
            <div>
                <span>Alertes de stock</span>
                <strong><?= (int) ($indicators['alert_count'] ?? 0) ?></strong>
            </div>
        </article>

        <article class="dashboard-kpi">
            <span class="dashboard-kpi-icon">Q</span>
            <div>
                <span>Quantité totale</span>
                <strong><?= $qty($indicators['total_quantity'] ?? 0) ?></strong>
            </div>
        </article>

        <article class="dashboard-kpi">
            <span class="dashboard-kpi-icon">MAD</span>
            <div>
                <span>Valeur du stock</span>
                <strong><?= $money($indicators['total_value'] ?? 0) ?></strong>
            </div>
        </article>

    </section>

    <section class="dashboard-panels">

        <article class="dashboard-panel">
            <div class="dashboard-panel-heading">
                <div>
                    <span class="dashboard-section-label">SURVEILLANCE</span>
                    <h2>Articles à réapprovisionner</h2>
                </div>
                <?php if ($canStock): ?>
                    <a href="stock.php">Voir le stock →</a>
                <?php endif; ?>
            </div>

            <?php if (!$reorderItems): ?>
                <div class="dashboard-empty">
                    <span>✓</span>
                    <p>Aucun article sous le seuil minimum.</p>
                </div>
            <?php else: ?>
                <div class="dashboard-table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Référence</th>
                                <th>Disponible</th>
                                <th>Seuil minimum</th>
                                <th>État</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reorderItems as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= $e($item['designation'] ?? '') ?></strong>
                                        <small><?= $e($item['family_name'] ?? '') ?></small>
                                    </td>
                                    <td><?= $e($item['reference'] ?? '') ?></td>
                                    <td>
                                        <?= $qty($item['quantity'] ?? 0) ?>
                                        <?= $e($item['unit_symbol'] ?? '') ?>
                                    </td>
                                    <td><?= $qty($item['minimum_stock'] ?? 0) ?></td>
                                    <td><span class="dashboard-status">À réapprovisionner</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>

        <article class="dashboard-panel">
            <div class="dashboard-panel-heading">
                <div>
                    <span class="dashboard-section-label">ACTIVITÉ RÉCENTE</span>
                    <h2>Derniers mouvements</h2>
                </div>
                <?php if ($canHistory): ?>
                    <a href="stock.php?view=history">Tout l'historique →</a>
                <?php endif; ?>
            </div>

            <?php if (!$recentMovements): ?>
                <div class="dashboard-empty">
                    <span>i</span>
                    <p>Aucun mouvement enregistré.</p>
                </div>
            <?php else: ?>
                <div class="dashboard-movements">
                    <?php foreach ($recentMovements as $movement): ?>
                        <?php
                        $type = (string) ($movement['movement_type'] ?? '');
                        $typeLabel = match ($type) {
                            'ENTRY' => 'Entrée',
                            'EXIT' => 'Sortie',
                            'ADJUSTMENT' => 'Ajustement',
                            default => $type,
                        };
                        ?>
                        <div class="dashboard-movement">
                            <span class="dashboard-movement-icon <?= $type === 'ENTRY' ? 'is-entry' : ($type === 'EXIT' ? 'is-exit' : 'is-adjustment') ?>">
                                <?= $type === 'ENTRY' ? '+' : ($type === 'EXIT' ? '-' : '↔') ?>
                            </span>
                            <div class="dashboard-movement-main">
                                <strong>
                                    <?= $e($movement['reference'] ?? '') ?>
                                    · <?= $e($typeLabel) ?>
                                </strong>
                                <small>
                                    <?= $e($movement['full_name'] ?: ($movement['username'] ?? 'Utilisateur')) ?>
                                    · <?= (int) ($movement['line_count'] ?? 0) ?> ligne(s)
                                </small>
                            </div>
                            <div class="dashboard-movement-meta">
                                <strong><?= $money($movement['total_value'] ?? 0) ?></strong>
                                <small>
                                    <?= $e(date('d/m/Y H:i', strtotime((string) ($movement['created_at'] ?? 'now')))) ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

    </section>

</main>
    <script src="assets/js/sidebar.js?v=20261221"></script>
</body>
</html>