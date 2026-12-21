<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/helpers/auth.php';

$pageTitle = match ($view) {
    'history' => 'Historique des mouvements',
    'new' => 'Nouveau mouvement',
    default => 'Ã‰tat du stock',
};

$pageEyebrow = match ($view) {
    'history' => 'GESTION DU STOCK / HISTORIQUE',
    'new' => 'GESTION DU STOCK / NOUVEAU MOUVEMENT',
    default => 'GESTION DU STOCK / Ã‰TAT DU STOCK',
};

$pageDescription = match ($view) {
    'history' => 'Consultation et suivi des mouvements de stock.',
    'new' => 'Enregistrement des entrÃ©es, sorties et ajustements de stock.',
    default => 'Consultation et suivi des quantitÃ©s disponibles en stock.',
};

$uid = (int)($currentUser['id'] ?? 0);
$canEntry = authHasPermission($db, $uid, 'stock.entry');
$canExit = authHasPermission($db, $uid, 'stock.exit');
$canAdjust = authHasPermission($db, $uid, 'stock.adjust');
$canHistory = authHasPermission($db, $uid, 'stock.history');

$money = static fn($v): string =>
    number_format((float)$v, 2, ',', ' ') . ' MAD';

$qty = static fn($v): string =>
    number_format((float)$v, 3, ',', ' ');

$e = static fn($v): string =>
    htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$view = $view ?? 'overview';
$indicators = $indicators ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require dirname(__DIR__) . '/app/views/layout/favicon.php'; ?>
    <title><?= $e($pageTitle) ?> â€” ERP STOCK</title>

    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/stock.css">
</head>
<body>

<?php require dirname(__DIR__) . '/app/views/layout/header.php'; ?>

<main class="container">

    <section class="page-heading">
        <div>
            <span class="eyebrow">PILOTAGE DES STOCKS</span>
            <h1>Gestion des stocks</h1>
            <p class="muted">Suivi des quantitÃ©s disponibles et des mouvements de stock.</p>
        </div>
    </section>

    <?php if (!empty($error)): ?>
        <div class="alert error"><?= $e($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($message)): ?>
        <div class="alert success"><?= $e($message) ?></div>
    <?php endif; ?>

    <section class="stock-kpis">
        <article class="stock-kpi">
            <span>Articles actifs</span>
            <strong><?= (int)($indicators['article_count'] ?? 0) ?></strong>
        </article>
        <article class="stock-kpi">
            <span>Alertes de stock</span>
            <strong><?= (int)($indicators['alert_count'] ?? 0) ?></strong>
        </article>
        <article class="stock-kpi">
            <span>QuantitÃ© totale</span>
            <strong><?= $qty($indicators['total_quantity'] ?? 0) ?></strong>
        </article>
        <article class="stock-kpi">
            <span>Valeur du stock</span>
            <strong><?= $money($indicators['total_value'] ?? 0) ?></strong>
        </article>
    </section>

    <nav class="module-nav">
        <a class="<?= $view === 'overview' ? 'active' : '' ?>"
           href="stock.php">
            Stock actuel
        </a>

        <?php if ($canHistory): ?>
            <a class="<?= $view === 'history' ? 'active' : '' ?>"
               href="stock.php?view=history">
                Historique des mouvements
            </a>
        <?php endif; ?>

        <a class="<?= $view === 'new' ? 'active' : '' ?>"
           href="stock.php?view=new">
            Nouveau mouvement
        </a>

		<a href="articles.php?view=catalog">
			Catalogue des articles
		</a>
    </nav>

    <?php if ($view === 'overview'): ?>

        <section class="panel">
            <div class="panel-title">
                <div>
                    <h2>Ã‰tat du stock</h2>
                    <p class="muted">QuantitÃ©s disponibles et seuils minimums par article.</p>
                </div>

                <input
                    id="stockSearch"
                    type="search"
                    placeholder="Rechercher un article..."
                    value="<?= $e($search ?? '') ?>"
                >
            </div>

            <div class="table-wrap">
                <table id="stockTable">
                    <thead>
                        <tr>
                            <th>RÃ©fÃ©rence</th>
                            <th>DÃ©signation</th>
                            <th>Famille</th>
                            <th>UnitÃ©</th>
                            <th>Disponible</th>
                            <th>Seuil minimum</th>
                            <th>CMP</th>
                            <th>Valeur</th>
                            <th>Ã‰tat</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (($overview ?? []) as $a):
                        $low = (float)($a['quantity'] ?? 0)
                            <= (float)($a['minimum_stock'] ?? 0);
                    ?>
                        <tr>
                            <td><span class="reference"><?= $e($a['reference'] ?? '') ?></span></td>
                            <td><strong><?= $e($a['designation'] ?? '') ?></strong></td>
                            <td><?= $e($a['family_name'] ?? 'â€”') ?></td>
                            <td><?= $e($a['unit_symbol'] ?? $a['unit_name'] ?? 'â€”') ?></td>
                            <td class="number"><?= $qty($a['quantity'] ?? 0) ?></td>
                            <td class="number"><?= $qty($a['minimum_stock'] ?? 0) ?></td>
                            <td class="number"><?= $money($a['average_cost'] ?? 0) ?></td>
                            <td class="number"><?= $money($a['stock_value'] ?? 0) ?></td>
                            <td>
                                <span class="status <?= $low ? 'low' : 'ok' ?>">
                                    <?= $low ? 'Ã€ rÃ©approvisionner' : 'Disponible' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($overview)): ?>
                        <tr><td colspan="9" class="muted">Aucun article actif trouvÃ©.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php elseif ($view === 'history'): ?>

        <?php if (!$canHistory): ?>
            <section class="panel">
                <p>Vous ne disposez pas de l'autorisation pour consulter l'historique.</p>
            </section>
        <?php else: ?>

            <section class="panel">
                <div class="panel-title">
                    <div>
                        <h2>Historique des mouvements</h2>
                        <p class="muted">DerniÃ¨res opÃ©rations enregistrÃ©es.</p>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>RÃ©fÃ©rence</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Document</th>
                                <th>Utilisateur</th>
                                <th>Lignes</th>
                                <th>Valeur</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach (($movements ?? []) as $m): ?>
                            <tr>
                                <td><strong class="reference"><?= $e($m['reference'] ?? '') ?></strong></td>
                                <td><?= $e($m['created_at'] ?? '') ?></td>
                                <td><span class="status"><?= $e($m['movement_type'] ?? '') ?></span></td>
                                <td><?= $e($m['document_reference'] ?? 'â€”') ?></td>
                                <td><?= $e($m['full_name'] ?? $m['username'] ?? 'â€”') ?></td>
                                <td class="number"><?= (int)($m['line_count'] ?? 0) ?></td>
                                <td class="number"><?= $money($m['total_value'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($movements)): ?>
                            <tr><td colspan="7" class="muted">Aucun mouvement enregistrÃ©.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php endif; ?>

    <?php elseif ($view === 'new'): ?>

        <section class="panel">
            <div class="panel-title">
                <div>
                    <h2>Nouveau mouvement</h2>
                    <p class="muted">Enregistrer une entrÃ©e, une sortie ou un ajustement de stock.</p>
                </div>
            </div>

            <form method="post" action="stock.php?view=new" class="stock-form">
                <?= authCsrfField() ?>

                <div class="form-grid">
                    <label class="field">
                        Type de mouvement
                        <select name="type" id="movementType" required>
                            <?php if ($canEntry): ?><option value="ENTRY">EntrÃ©e</option><?php endif; ?>
                            <?php if ($canExit): ?><option value="EXIT">Sortie</option><?php endif; ?>
                            <?php if ($canAdjust): ?><option value="ADJUSTMENT">Ajustement</option><?php endif; ?>
                        </select>
                    </label>

                    <label class="field">
                        Motif
                        <select name="reason" id="movementReason">
                            <option value="STANDARD">Mouvement standard</option>
                            <option value="INITIAL">Stock initial</option>
                            <option value="CORRECTION">Correction</option>
                            <option value="INVENTORY">Inventaire</option>
                        </select>
                    </label>

                    <label class="field">
                        RÃ©fÃ©rence du document
                        <input name="document_reference" maxlength="100"
                               placeholder="Bon de livraison, bon de sortie...">
                    </label>
                </div>

                <div class="stock-lines-head">
                    <h3>Articles du mouvement</h3>
                    <button type="button" class="button secondary" id="addStockLine">
                        + Ajouter une ligne
                    </button>
                </div>

                <div id="stockLines">
                    <div class="stock-line">
                        <label class="field">
                            Article
                            <select name="article_id[]" required>
                                <option value="">SÃ©lectionner un article</option>
                                <?php foreach (($articles ?? []) as $a): ?>
                                    <option value="<?= (int)$a['id'] ?>">
                                        <?= $e(($a['reference'] ?? '') . ' â€” ' . ($a['designation'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label class="field">
                            QuantitÃ©
                            <input name="quantity[]" type="number" step="0.001"
                                   min="0.001" required placeholder="0,000">
                        </label>

                        <label class="field cost-field">
                            CoÃ»t unitaire (MAD)
                            <input name="unit_cost[]" type="number" step="0.0001"
                                   min="0" placeholder="0,0000">
                        </label>

                        <button type="button" class="stock-remove-line"
                                aria-label="Supprimer la ligne">Ã—</button>
                    </div>
                </div>

                <label class="field stock-note">
                    Observation
                    <textarea name="note" rows="3"
                              placeholder="Commentaire facultatif..."></textarea>
                </label>

                <div class="stock-form-actions">
                    <span class="muted">
                        Les sorties sont refusÃ©es si le stock disponible est insuffisant.
                    </span>
                    <button class="button primary" type="submit">
                        Enregistrer le mouvement
                    </button>
                </div>
            </form>
        </section>

    <?php endif; ?>

</main>

<script>
(() => {
    const lines = document.getElementById('stockLines');
    const add = document.getElementById('addStockLine');
    const type = document.getElementById('movementType');
    const reason = document.getElementById('movementReason');

    if (lines && add && type && reason) {
        const template = () => {
            const row = lines.querySelector('.stock-line').cloneNode(true);
            row.querySelectorAll('input').forEach(input => input.value = '');
            row.querySelector('select').selectedIndex = 0;
            return row;
        };

        add.addEventListener('click', () => lines.appendChild(template()));

        lines.addEventListener('click', event => {
            if (
                event.target.classList.contains('stock-remove-line') &&
                lines.querySelectorAll('.stock-line').length > 1
            ) {
                event.target.closest('.stock-line').remove();
            }
        });

        const update = () => {
            const t = type.value;

            reason.querySelectorAll('option').forEach(option => {
                option.hidden =
                    (t === 'ENTRY' && ['CORRECTION', 'INVENTORY'].includes(option.value)) ||
                    (t === 'EXIT' && option.value !== 'STANDARD') ||
                    (t === 'ADJUSTMENT' && option.value === 'INITIAL');
            });

            if (
                (t === 'ENTRY' && ['CORRECTION', 'INVENTORY'].includes(reason.value)) ||
                (t === 'EXIT' && reason.value !== 'STANDARD') ||
                (t === 'ADJUSTMENT' && reason.value === 'INITIAL')
            ) {
                reason.value = t === 'ADJUSTMENT' ? 'CORRECTION' : 'STANDARD';
            }

            document.querySelectorAll('.cost-field').forEach(element => {
                element.style.display = t === 'ENTRY' ? '' : 'none';
            });

            document.querySelectorAll('input[name="quantity[]"]').forEach(input => {
                if (t === 'ADJUSTMENT') {
                    input.removeAttribute('min');
                } else {
                    input.min = '0.001';
                }
            });
        };

        type.addEventListener('change', update);
        reason.addEventListener('change', update);
        update();
    }

    const search = document.getElementById('stockSearch');

    search?.addEventListener('input', () => {
        const query = search.value.toLocaleLowerCase();

        document.querySelectorAll('#stockTable tbody tr').forEach(row => {
            row.style.display =
                row.innerText.toLocaleLowerCase().includes(query) ? '' : 'none';
        });
    });
})();
</script>

</body>
</html>
