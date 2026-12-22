<?php
$roles = $roles ?? [];
$permissionsByModule = $permissionsByModule ?? [];
$editingRole = $editingRole ?? null;
$errors = $errors ?? [];
$success = $success ?? null;

$isEditing = is_array($editingRole);
$selectedPermissions = $isEditing
    ? ($editingRole['permission_ids'] ?? [])
    : [];

$pageTitle = 'Gestion des rôles';
$pageEyebrow = 'PARAMÈTRES / ADMINISTRATION';
$pageDescription = 'Créez les rôles et définissez précisément leurs permissions.';

require_once dirname(__DIR__, 2) . '/helpers/auth.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require dirname(__DIR__) . "/layout/favicon.php"; ?>
    <title><?= e($pageTitle) ?> - ERP STOCK</title>
    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/settings.css">
    <style>
        .roles-page { max-width: 1440px; margin: 0 auto; padding: 24px; }
        .roles-heading { margin-bottom: 22px; }
        .roles-heading h1 { margin: 0 0 8px; color: #172b4d; font-size: 25px; }
        .roles-heading p { margin: 0; color: #64748b; }
        .roles-layout { display: grid; grid-template-columns: minmax(0, 1fr) minmax(340px, .85fr); gap: 20px; align-items: start; }
        .roles-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; box-shadow: 0 2px 8px rgba(15,23,42,.04); }
        .roles-panel h2 { margin: 0 0 18px; color: #1e293b; font-size: 18px; }
        .roles-table-wrap { overflow-x: auto; }
        .roles-table { width: 100%; border-collapse: collapse; }
        .roles-table th, .roles-table td { padding: 12px 10px; border-bottom: 1px solid #edf0f4; text-align: left; font-size: 13px; }
        .roles-table th { color: #64748b; background: #f8fafc; font-weight: 700; }
        .roles-table td { color: #334155; }
        .role-code { color: #64748b; font-family: monospace; font-size: 12px; }
        .role-system { display: inline-block; padding: 4px 8px; border-radius: 20px; background: #e8eefc; color: #3157a4; font-size: 11px; font-weight: 700; }
        .role-edit-link { color: #2563eb; font-weight: 600; text-decoration: none; }
        .role-edit-link:hover { text-decoration: underline; }
        .roles-form { display: grid; gap: 14px; }
        .roles-form label { display: block; margin-bottom: 6px; color: #334155; font-size: 13px; font-weight: 600; }
        .roles-form input, .roles-form textarea { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 13px; }
        .roles-form textarea { min-height: 72px; resize: vertical; }
        .roles-permissions { display: grid; gap: 12px; max-height: 390px; overflow-y: auto; padding-right: 4px; }
        .permission-module { border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
        .permission-module h3 { margin: 0; padding: 10px 12px; background: #f8fafc; color: #334155; font-size: 13px; }
        .permission-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; padding: 12px; }
        .permission-item { display: flex !important; align-items: flex-start; gap: 8px; margin: 0 !important; font-weight: 400 !important; }
        .permission-item input { width: auto; margin: 2px 0 0; }
        .permission-item span { color: #475569; font-size: 12px; }
        .roles-actions { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 4px; }
        .roles-actions button, .roles-actions a { display: inline-block; padding: 10px 15px; border: 0; border-radius: 7px; background: #2563eb; color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; }
        .roles-actions a { background: #e2e8f0; color: #334155; }
        .roles-alert { padding: 12px 15px; margin-bottom: 16px; border-radius: 8px; font-size: 13px; }
        .roles-alert.success { background: #ecfdf5; color: #047857; }
        .roles-alert.error { background: #fef2f2; color: #b91c1c; }
        .roles-empty { padding: 20px; color: #64748b; text-align: center; }
        @media (max-width: 950px) { .roles-layout { grid-template-columns: 1fr; } }
        @media (max-width: 560px) { .roles-page { padding: 14px; } .permission-list { grid-template-columns: 1fr; } .roles-panel { padding: 15px; } }
    </style>
</head>
<body>
<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<?php require dirname(__DIR__) . '/layout/sidebar.php'; ?>

<main class="container erp-page-content roles-page">
    <div class="roles-heading">
        <h1>Gestion des rôles</h1>
        <p>Configurez les accès des utilisateurs aux différents modules de l'ERP STOCK.</p>
    </div>

    <?php if ($success): ?>
        <div class="roles-alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="roles-alert error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <div class="roles-layout">
        <section class="roles-panel">
            <h2>Rôles existants</h2>

            <div class="roles-table-wrap">
                <table class="roles-table">
                    <thead>
                        <tr>
                            <th>Rôle</th>
                            <th>Utilisateurs</th>
                            <th>Permissions</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$roles): ?>
                        <tr><td colspan="4" class="roles-empty">Aucun rôle enregistré.</td></tr>
                    <?php else: ?>
                        <?php foreach ($roles as $role): ?>
                            <tr>
                                <td>
                                    <strong><?= e($role['name']) ?></strong><br>
                                    <span class="role-code"><?= e($role['code']) ?></span>
                                    <?php if ((int) $role['is_system'] === 1): ?>
                                        <br><span class="role-system">Rôle système</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $role['users_count'] ?></td>
                                <td><?= (int) $role['permissions_count'] ?></td>
                                <td>
                                    <?php if ((int) $role['is_system'] === 1): ?>
                                        <span class="role-code">Protégé</span>
                                    <?php else: ?>
                                        <a class="role-edit-link" href="roles.php?edit=<?= (int) $role['id'] ?>">Modifier</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="roles-panel">
            <h2><?= $isEditing ? 'Modifier le rôle' : 'Créer un rôle' ?></h2>

            <form method="post" action="roles.php" class="roles-form">
                <?= authCsrfField() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= $isEditing ? (int) $editingRole['id'] : 0 ?>">

                <div>
                    <label for="role-code">Code du rôle</label>
                    <input id="role-code" type="text" name="code" maxlength="60"
                           pattern="[A-Za-z0-9_-]{2,60}" required
                           value="<?= e($editingRole['code'] ?? '') ?>"
                           placeholder="Ex. MAGASINIER">
                </div>

                <div>
                    <label for="role-name">Nom du rôle</label>
                    <input id="role-name" type="text" name="name" maxlength="100" required
                           value="<?= e($editingRole['name'] ?? '') ?>"
                           placeholder="Ex. Magasinier">
                </div>

                <div>
                    <label for="role-description">Description</label>
                    <textarea id="role-description" name="description" maxlength="255"
                              placeholder="Description du rôle"><?= e($editingRole['description'] ?? '') ?></textarea>
                </div>

                <div>
                    <label>Permissions par module</label>

                    <div class="roles-permissions">
                        <?php foreach ($permissionsByModule as $module => $permissions): ?>
                            <div class="permission-module">
                                <h3><?= e(ucfirst((string) $module)) ?></h3>
                                <div class="permission-list">
                                    <?php foreach ($permissions as $permission): ?>
                                        <label class="permission-item">
                                            <input type="checkbox" name="permission_ids[]"
                                                   value="<?= (int) $permission['id'] ?>"
                                                <?= in_array((int) $permission['id'], $selectedPermissions, true) ? 'checked' : '' ?>>
                                            <span><?= e($permission['name']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="roles-actions">
                    <button type="submit"><?= $isEditing ? 'Enregistrer les modifications' : 'Créer le rôle' ?></button>
                    <?php if ($isEditing): ?>
                        <a href="roles.php">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </div>
</main>
<script src="assets/js/sidebar.js"></script>
</body>
</html>
