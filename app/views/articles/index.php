<?php
$article = $editArticle ?? [
    'id' => '', 'reference' => 'Attribuée automatiquement', 'designation' => '',
    'description' => '', 'family_id' => '', 'category_id' => '', 'unit_id' => '',
    'purchase_price' => '0.00', 'sale_price' => '0.00', 'minimum_stock' => '0.000',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des articles — ERP STOCK</title>
    <link rel="stylesheet" href="assets/css/articles.css">
</head>
<body>
<header class="topbar">
    <div><span class="brand">ERP <b>STOCK</b></span><small>Gestion · Contrôle · Optimisation</small></div>
    <span class="module-tag">GESTION DES ARTICLES</span>
</header>
<main class="container">
    <div class="page-heading">
        <div><p class="eyebrow">GESTION DU STOCK / RÉFÉRENTIEL</p><h1>Articles</h1><p class="muted">Créer, consulter et maintenir le catalogue des articles.</p></div>
        <a class="button primary" href="articles.php#article-form">+ Nouvel article</a>
    </div>

    <?php if ($message !== ''): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <section class="panel" id="article-form">
        <div class="panel-title"><div><h2><?= $editArticle ? 'Modifier un article' : 'Nouvel article' ?></h2><p class="muted">La référence est générée automatiquement à l’enregistrement.</p></div></div>
        <form method="post" action="articles.php" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($article['id']) ?>">
            <label class="field"><span>Référence</span><input value="<?= e($article['reference']) ?>" readonly class="readonly"></label>
            <label class="field span-2"><span>Désignation *</span><input name="designation" maxlength="180" required value="<?= e($article['designation']) ?>" placeholder="Ex. Ciment CPJ 45"></label>
            <label class="field"><span>Famille *</span><select name="family_id" id="family_id" required><option value="">Choisir une famille</option><?php foreach ($families as $family): ?><option value="<?= (int) $family['id'] ?>" <?= (string) $article['family_id'] === (string) $family['id'] ? 'selected' : '' ?>><?= e($family['name']) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Catégorie</span><select name="category_id" id="category_id"><option value="">Sans catégorie</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" data-family="<?= (int) $category['family_id'] ?>" <?= (string) $article['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Unité de mesure *</span><select name="unit_id" required><option value="">Choisir une unité</option><?php foreach ($units as $unit): ?><option value="<?= (int) $unit['id'] ?>" <?= (string) $article['unit_id'] === (string) $unit['id'] ? 'selected' : '' ?>><?= e($unit['name'] . ' (' . $unit['symbol'] . ')') ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Prix d’achat (DH)</span><input type="number" name="purchase_price" min="0" step="0.01" required value="<?= e($article['purchase_price']) ?>"></label>
            <label class="field"><span>Prix de vente (DH)</span><input type="number" name="sale_price" min="0" step="0.01" required value="<?= e($article['sale_price']) ?>"></label>
            <label class="field"><span>Stock minimum</span><input type="number" name="minimum_stock" min="0" step="0.001" required value="<?= e($article['minimum_stock']) ?>"></label>
            <label class="field span-3"><span>Description</span><textarea name="description" rows="3" maxlength="20000" placeholder="Informations complémentaires..."><?= e($article['description']) ?></textarea></label>
            <div class="form-actions span-3">
                <button class="button primary" type="submit"><?= $editArticle ? 'Enregistrer les modifications' : 'Créer l’article' ?></button>
                <?php if ($editArticle): ?><a class="button secondary" href="articles.php">Annuler</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-title"><div><h2>Catalogue des articles</h2><p class="muted"><?= count($articles) ?> résultat(s)</p></div></div>
        <form class="filters" method="get">
            <input name="q" value="<?= e($search) ?>" placeholder="Rechercher par référence ou désignation">
            <select name="status"><option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous les états</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Actifs</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactifs</option></select>
            <button class="button secondary" type="submit">Filtrer</button>
            <a class="button link-button" href="articles.php">Réinitialiser</a>
        </form>
        <div class="table-wrap"><table>
            <thead><tr><th>Référence</th><th>Désignation</th><th>Famille / Catégorie</th><th>Unité</th><th class="number">Achat (DH)</th><th class="number">Vente (DH)</th><th class="number">Stock min.</th><th>État</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$articles): ?><tr><td colspan="9" class="empty">Aucun article trouvé. Créez votre premier article à l’aide du formulaire.</td></tr><?php endif; ?>
            <?php foreach ($articles as $row): ?>
                <tr>
                    <td class="reference"><?= e($row['reference']) ?></td><td><strong><?= e($row['designation']) ?></strong></td>
                    <td><?= e($row['family_name']) ?><small class="subline"><?= e($row['category_name'] ?? '—') ?></small></td>
                    <td><?= e($row['unit_symbol']) ?></td><td class="number"><?= number_format((float)$row['purchase_price'], 2, ',', ' ') ?></td>
                    <td class="number"><?= number_format((float)$row['sale_price'], 2, ',', ' ') ?></td><td class="number"><?= number_format((float)$row['minimum_stock'], 3, ',', ' ') ?></td>
                    <td><span class="status <?= (int)$row['is_active'] === 1 ? 'active' : 'inactive' ?>"><?= (int)$row['is_active'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                    <td class="actions"><a href="articles.php?edit=<?= (int)$row['id'] ?>#article-form">Modifier</a><form method="post" action="articles.php" onsubmit="return confirm('Confirmer le changement d’état de cet article ?')"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="text-button" type="submit"><?= (int)$row['is_active'] === 1 ? 'Désactiver' : 'Activer' ?></button></form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="panel">
        <div class="panel-title"><div><h2>Référentiels</h2><p class="muted">Ajouter les familles, catégories et unités utilisées dans les fiches articles.</p></div></div>
        <div class="reference-grid">
            <form method="post" class="mini-form"><h3>Nouvelle famille</h3><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="family"><label>Nom<input name="name" maxlength="120" required placeholder="Ex. Matériaux"></label><label>Description<textarea name="description" rows="2"></textarea></label><button class="button secondary" type="submit">Ajouter la famille</button></form>
            <form method="post" class="mini-form"><h3>Nouvelle catégorie</h3><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="category"><label>Famille<select name="family_id" required><option value="">Choisir</option><?php foreach ($families as $family): ?><option value="<?= (int)$family['id'] ?>"><?= e($family['name']) ?></option><?php endforeach; ?></select></label><label>Nom<input name="name" maxlength="120" required placeholder="Ex. Ciment"></label><button class="button secondary" type="submit">Ajouter la catégorie</button></form>
            <form method="post" class="mini-form"><h3>Nouvelle unité</h3><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="unit"><label>Code<input name="code" maxlength="20" required placeholder="Ex. SAC"></label><label>Nom<input name="name" maxlength="80" required placeholder="Ex. Sac"></label><label>Symbole<input name="symbol" maxlength="20" required placeholder="Ex. sac"></label><button class="button secondary" type="submit">Ajouter l’unité</button></form>
        </div>
    </section>
    <footer>ERP STOCK · Gestion · Contrôle · Optimisation</footer>
</main>
<script>
(() => {
    const family = document.getElementById('family_id');
    const category = document.getElementById('category_id');
    if (!family || !category) return;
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
})();
</script>
</body>
</html>
