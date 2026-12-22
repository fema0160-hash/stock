<?php
$article = $editArticle ?? [
    'id' => '', 'reference' => 'Attribuée automatiquement', 'designation' => '',
    'description' => '', 'family_id' => '', 'category_id' => '', 'unit_id' => '',
    'purchase_price' => '0.00', 'sale_price' => '0.00', 'minimum_stock' => '0.000',
];
$reference = $editReference ?? ['id' => '', 'name' => '', 'description' => '', 'family_id' => '', 'code' => '', 'symbol' => ''];
$typeLabels = ['family' => 'Familles', 'category' => 'Catégories', 'unit' => 'Unités'];



$pageTitle = 'ARTICLES - ' . ($view === 'catalog' ? 'Catalogue des articles' : (($view === 'references' || $view === 'manage') ? 'Référentiels' : (!empty($editArticle) ? 'Modifier un article' : 'Nouvel article')));
$pageEyebrow = 'GESTION DU STOCK / ARTICLES';
$pageDescription = $view === 'catalog' ? 'Gestion et suivi du catalogue des articles.' : (($view === 'references' || $view === 'manage') ? 'Gestion des familles, categories et unites.' : (!empty($editArticle) ? 'Modification des informations de l article.' : 'Creation et enregistrement d un nouvel article.'));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require dirname(__DIR__) . '/layout/favicon.php'; ?>
    <title>Gestion des articles — ERP STOCK</title>
    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/sidebar.css?v=20261221">
</head>
<body>
<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<?php require dirname(__DIR__) . '/layout/sidebar.php'; ?>
<main class="container erp-page-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow">GESTION DU STOCK / ARTICLES</p>
            <h1><?= $view === 'catalog' ? 'Catalogue des articles' : ($view === 'references' || $view === 'manage' ? 'Référentiels' : ($editArticle ? 'Modifier un article' : 'Nouvel article')) ?></h1>
            <p class="muted">Gestion et suivi du catalogue des articles.</p>
        </div>
    </div>

    <nav class="module-nav" aria-label="Navigation Articles">
        <a class="<?= $view === 'catalog' ? 'active' : '' ?>" href="articles.php?view=catalog">Catalogue des articles</a>
        <a class="<?= in_array($view, ['references', 'manage'], true) ? 'active' : '' ?>" href="articles.php?view=references">Référentiels</a>
        <a class="<?= $view === 'new' ? 'active' : '' ?>" href="articles.php?view=new">Nouvel article</a>
		<a href="stock.php">Gestion du stock</a>
    </nav>

    <?php if ($message !== ''): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <?php if ($view === 'catalog'): ?>
        <section class="panel">
            <div class="panel-title">
                <div><h2>Catalogue des articles</h2><p class="muted"><?= count($articles) ?> résultat(s)</p></div>
                <a class="button primary" href="articles.php?view=new">+ Nouvel article</a>
            </div>
            <form class="filters" method="get" action="articles.php" id="catalog-filters">
                <input type="hidden" name="view" value="catalog">
                <label class="search-field"><span class="sr-only">Recherche rapide</span><input type="search" name="q" id="quick-search" value="<?= e($search) ?>" placeholder="Recherche rapide : référence ou désignation..." autocomplete="off"></label>
                <label class="status-field"><span class="sr-only">État</span><select name="status" id="status-filter">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous les états</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Actifs</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactifs</option>
                </select></label>
            </form>
            <div class="table-wrap"><table>
                <thead><tr><th>Référence</th><th>Désignation</th><th>Famille / Catégorie</th><th>Unité</th><th class="number">Achat (DH)</th><th class="number">Vente (DH)</th><th class="number">Stock min.</th><th>État</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (!$articles): ?><tr><td colspan="9" class="empty">Aucun article trouvé.</td></tr><?php endif; ?>
                <?php foreach ($articles as $row): ?>
                    <tr>
                        <td class="reference"><?= e($row['reference']) ?></td>
                        <td><strong><?= e($row['designation']) ?></strong></td>
                        <td><?= e($row['family_name']) ?><small class="subline"><?= e($row['category_name'] ?? '—') ?></small></td>
                        <td><?= e($row['unit_symbol']) ?></td>
                        <td class="number"><?= number_format((float)$row['purchase_price'], 2, ',', ' ') ?></td>
                        <td class="number"><?= number_format((float)$row['sale_price'], 2, ',', ' ') ?></td>
                        <td class="number"><?= number_format((float)$row['minimum_stock'], 3, ',', ' ') ?></td>
                        <td><span class="status <?= (int)$row['is_active'] === 1 ? 'active' : 'inactive' ?>"><?= (int)$row['is_active'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                        <td class="actions">
                            <a href="articles.php?view=new&amp;edit=<?= (int)$row['id'] ?>">Modifier</a>
                            <form method="post" action="articles.php?view=catalog" onsubmit="return confirm('Confirmer le changement d’état de cet article ?')">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="text-button" type="submit"><?= (int)$row['is_active'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>

    <?php elseif ($view === 'references'): ?>
        <section class="reference-home">
            <a class="reference-card" href="articles.php?view=manage&amp;type=family">
                <span class="reference-icon">▤</span><strong>Famille</strong><small>Gérer les familles d’articles</small><span class="card-link">Ouvrir la gestion →</span>
            </a>
            <a class="reference-card" href="articles.php?view=manage&amp;type=category">
                <span class="reference-icon">▦</span><strong>Catégorie</strong><small>Gérer les catégories par famille</small><span class="card-link">Ouvrir la gestion →</span>
            </a>
            <a class="reference-card" href="articles.php?view=manage&amp;type=unit">
                <span class="reference-icon">⌁</span><strong>Unité</strong><small>Gérer les unités de mesure</small><span class="card-link">Ouvrir la gestion →</span>
            </a>
        </section>

    <?php elseif ($view === 'manage' && $type !== ''): ?>
        <section class="panel">
            <div class="panel-title">
                <div><h2>Gestion des <?= e(strtolower($typeLabels[$type])) ?></h2><p class="muted">Ajouter, modifier ou activer/désactiver les éléments du référentiel.</p></div>
                <a class="button secondary" href="articles.php?view=references">← Retour aux référentiels</a>
            </div>

            <form method="post" action="articles.php?view=manage&amp;type=<?= e($type) ?>" class="reference-form <?= $type === 'unit' ? 'unit-form' : '' ?>">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="reference_save">
                <input type="hidden" name="type" value="<?= e($type) ?>">
                <input type="hidden" name="id" value="<?= e($reference['id']) ?>">
                <?php if ($type === 'family'): ?>
                    <label><span>Nom</span><input name="name" maxlength="120" required value="<?= e($reference['name']) ?>" placeholder="Nom de la famille"></label>
                    <label><span>Description</span><input name="description" value="<?= e($reference['description']) ?>" placeholder="Description"></label>
                <?php elseif ($type === 'category'): ?>
                    <label><span>Famille</span><select name="family_id" required><option value="">Choisir une famille</option><?php foreach ($allFamilies as $family): ?><option value="<?= (int)$family['id'] ?>" <?= (string)$reference['family_id'] === (string)$family['id'] ? 'selected' : '' ?>><?= e($family['name']) ?></option><?php endforeach; ?></select></label>
                    <label><span>Nom</span><input name="name" maxlength="120" required value="<?= e($reference['name']) ?>" placeholder="Nom de la catégorie"></label>
                <?php else: ?>
                    <label><span>Code</span><input name="code" maxlength="20" required value="<?= e($reference['code']) ?>" placeholder="Ex. SAC"></label>
                    <label><span>Nom</span><input name="name" maxlength="80" required value="<?= e($reference['name']) ?>" placeholder="Ex. Sac"></label>
                    <label><span>Symbole</span><input name="symbol" maxlength="20" required value="<?= e($reference['symbol']) ?>" placeholder="Ex. sac"></label>
                <?php endif; ?>
                <button class="button primary" type="submit"><?= $reference['id'] !== '' ? 'Enregistrer' : ($type === 'family' ? 'Ajouter la famille' : ($type === 'category' ? 'Ajouter la catégorie' : 'Ajouter l’unité')) ?></button>
                <?php if ($reference['id'] !== ''): ?><a class="button secondary" href="articles.php?view=manage&amp;type=<?= e($type) ?>">Annuler</a><?php endif; ?>
            </form>

            <div class="table-wrap reference-table-wrap"><table>
                <thead>
                    <?php if ($type === 'family'): ?><tr><th>Nom</th><th>Description</th><th>État</th><th>Modifier / Activer-Désactiver</th></tr>
                    <?php elseif ($type === 'category'): ?><tr><th>Famille</th><th>Nom</th><th>État</th><th>Modifier / Activer-Désactiver</th></tr>
                    <?php else: ?><tr><th>Code</th><th>Nom</th><th>Symbole</th><th>État</th><th>Modifier / Activer-Désactiver</th></tr><?php endif; ?>
                </thead>
                <tbody>
                <?php if (!$references): ?><tr><td colspan="<?= $type === 'unit' ? 5 : 4 ?>" class="empty">Aucun élément enregistré.</td></tr><?php endif; ?>
                <?php foreach ($references as $item): ?>
                    <tr>
                        <?php if ($type === 'family'): ?>
                            <td><strong><?= e($item['name']) ?></strong></td><td><?= e($item['description'] ?? '—') ?></td>
                        <?php elseif ($type === 'category'): ?>
                            <td><?= e($familiesById[$item['family_id']] ?? 'Famille indisponible') ?></td><td><strong><?= e($item['name']) ?></strong></td>
                        <?php else: ?>
                            <td class="reference"><?= e($item['code']) ?></td><td><strong><?= e($item['name']) ?></strong></td><td><?= e($item['symbol']) ?></td>
                        <?php endif; ?>
                        <td><span class="status <?= (int)$item['is_active'] === 1 ? 'active' : 'inactive' ?>"><?= (int)$item['is_active'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                        <td class="actions">
                            <a href="articles.php?view=manage&amp;type=<?= e($type) ?>&amp;edit_ref=<?= (int)$item['id'] ?>">Modifier</a>
                            <form method="post" action="articles.php?view=manage&amp;type=<?= e($type) ?>" onsubmit="return confirm('Confirmer le changement d’état ?')">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="reference_toggle">
                                <input type="hidden" name="type" value="<?= e($type) ?>">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button class="text-button" type="submit"><?= (int)$item['is_active'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>

    <?php elseif ($view === 'new'): ?>
        <section class="panel">
            <div class="panel-title"><div><h2><?= $editArticle ? 'Modifier un article' : 'Nouvel article' ?></h2><p class="muted">La référence est générée automatiquement à l’enregistrement.</p></div></div>
            <form method="post" action="articles.php?view=new" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= e($article['id']) ?>">
                <label class="field"><span>Référence</span><input value="<?= e($article['reference']) ?>" readonly class="readonly"></label>
                <label class="field span-2"><span>Désignation *</span><input name="designation" maxlength="180" required value="<?= e($article['designation']) ?>" placeholder="Ex. Ciment CPJ 45"></label>
                <label class="field"><span>Famille *</span><select name="family_id" id="family_id" required><option value="">Choisir une famille</option><?php foreach ($families as $family): ?><option value="<?= (int)$family['id'] ?>" <?= (string)$article['family_id'] === (string)$family['id'] ? 'selected' : '' ?>><?= e($family['name']) ?></option><?php endforeach; ?></select></label>
                <label class="field"><span>Catégorie</span><select name="category_id" id="category_id"><option value="">Sans catégorie</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" data-family="<?= (int)$category['family_id'] ?>" <?= (string)$article['category_id'] === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
                <label class="field"><span>Unité de mesure *</span><select name="unit_id" required><option value="">Choisir une unité</option><?php foreach ($units as $unit): ?><option value="<?= (int)$unit['id'] ?>" <?= (string)$article['unit_id'] === (string)$unit['id'] ? 'selected' : '' ?>><?= e($unit['name'] . ' (' . $unit['symbol'] . ')') ?></option><?php endforeach; ?></select></label>
                <label class="field"><span>Prix d’achat (DH)</span><input type="number" name="purchase_price" min="0" step="0.01" required value="<?= e($article['purchase_price']) ?>"></label>
                <label class="field"><span>Prix de vente (DH)</span><input type="number" name="sale_price" min="0" step="0.01" required value="<?= e($article['sale_price']) ?>"></label>
                <label class="field"><span>Stock minimum</span><input type="number" name="minimum_stock" min="0" step="0.001" required value="<?= e($article['minimum_stock']) ?>"></label>
                <label class="field span-3"><span>Description</span><textarea name="description" rows="3" maxlength="20000" placeholder="Informations complémentaires..."><?= e($article['description']) ?></textarea></label>
                <div class="form-actions span-3">
                    <button class="button primary" type="submit"><?= $editArticle ? 'Enregistrer les modifications' : 'Créer l’article' ?></button>
                    <?php if ($editArticle): ?><a class="button secondary" href="articles.php?view=catalog">Annuler</a><?php endif; ?>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <footer>ERP STOCK · Gestion · Contrôle · Optimisation</footer>
</main>
<script>
(() => {
    const filters = document.getElementById('catalog-filters');
    const search = document.getElementById('quick-search');
    const status = document.getElementById('status-filter');
    if (filters && search && status) {
        let timer;
        search.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => filters.submit(), 300);
        });
        status.addEventListener('change', () => filters.submit());
    }

    const family = document.getElementById('family_id');
    const category = document.getElementById('category_id');
    if (family && category) {
        const filterCategories = () => {
            const selectedFamily = family.value;
            [...category.options].forEach(option => {
                if (!option.value) return;
                option.hidden = option.dataset.family !== selectedFamily;
                if (option.hidden && option.selected) category.value = '';
            });
        };
        family.addEventListener('change', filterCategories);
        filterCategories();
    }
})();
</script>
    <script src="assets/js/sidebar.js?v=20261221"></script>
</body>
</html>
