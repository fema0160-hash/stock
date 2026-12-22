<?php
declare(strict_types=1);

$editingUser = $editingUser ?? null;
$users = $users ?? [];
$roles = $roles ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$search = $search ?? '';
$status = $status ?? 'all';
$currentUserId = (int) ($currentUserId ?? 0);
$canManage = (bool) ($canManage ?? false);

$pageTitle = 'Gestion des utilisateurs';
$pageEyebrow = 'PARAMÈTRES / ADMINISTRATION';
$pageDescription = 'Créez les comptes, attribuez les rôles et gérez les accès à ERP STOCK.';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require dirname(__DIR__) . '/layout/favicon.php'; ?>
    <title><?= e($pageTitle) ?> - ERP STOCK</title>
    <link rel="stylesheet" href="assets/css/articles.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/settings.css">
    <link rel="stylesheet" href="assets/css/users.css">
</head>
<body>

<?php require dirname(__DIR__) . '/layout/header.php'; ?>
<?php require dirname(__DIR__) . '/layout/sidebar.php'; ?>

<main class="container erp-page-content users-page">
<section class="users-heading">
    <div>
        <span class="users-eyebrow">PARAMÈTRES / ADMINISTRATION</span>
        <h1>Gestion des utilisateurs</h1>
        <p>Créez les comptes, attribuez les rôles et gérez les accès à ERP STOCK.</p>
    </div>

    <div class="users-heading-count">
        <strong><?= count($users) ?></strong>
        <span>Utilisateur(s)</span>
    </div>
</section>

        <?php if ($success): ?>
            <div class="users-alert users-alert-success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="users-alert users-alert-error">
                <?= e($error) ?>
            </div>
        <?php endforeach; ?>

        <section class="users-panel">
            <div class="users-panel-heading">
                <div>
                    <h2>Liste des utilisateurs</h2>
                    <p>Recherchez et consultez les comptes existants.</p>
                </div>
            </div>

            <form method="get" class="users-toolbar" id="usersFilters">
                <input
                    type="search"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="Rechercher un nom, identifiant ou e-mail..."
                    aria-label="Rechercher un utilisateur"
                >

                <select name="status" aria-label="Filtrer par statut">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Actifs</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactifs</option>
                </select>

                <noscript>
                    <button type="submit">Rechercher</button>
                </noscript>
            </form>

            <div class="users-table-wrap">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Identifiant</th>
                            <th>E-mail</th>
                            <th>Rôle(s)</th>
                            <th>Statut</th>
                            <th>Dernière connexion</th>
                            <?php if ($canManage): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($users === []): ?>
                            <tr>
                                <td colspan="<?= $canManage ? 7 : 6 ?>" class="users-empty">
                                    Aucun utilisateur trouvé.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($user['full_name']) ?></strong>
                                        <?php if ((int) $user['id'] === $currentUserId): ?>
                                            <small class="users-current-label">Votre compte</small>
                                        <?php endif; ?>
                                    </td>

                                    <td><?= e($user['username']) ?></td>
                                    <td><?= e($user['email'] ?: '—') ?></td>
                                    <td><?= e($user['roles'] ?: 'Aucun rôle') ?></td>

                                    <td>
                                        <span class="users-status <?= (int) $user['is_active'] === 1 ? 'is-active' : 'is-inactive' ?>">
                                            <?= (int) $user['is_active'] === 1 ? 'Actif' : 'Inactif' ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= $user['last_login_at']
                                            ? e(date('d/m/Y H:i', strtotime($user['last_login_at'])))
                                            : 'Jamais connecté' ?>
                                    </td>

                                    <?php if ($canManage): ?>
                                        <td class="users-actions">
                                            <a href="users.php?edit=<?= (int) $user['id'] ?>">Modifier</a>

                                            <?php if ((int) $user['id'] !== $currentUserId): ?>
                                                <form method="post" onsubmit="return confirm('Confirmer le changement de statut de cet utilisateur ?');">
                                                    <?= authCsrfField() ?>
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                    <input type="hidden" name="is_active" value="<?= (int) $user['is_active'] === 1 ? '0' : '1' ?>">

                                                    <button type="submit" class="<?= (int) $user['is_active'] === 1 ? 'users-deactivate' : 'users-activate' ?>">
                                                        <?= (int) $user['is_active'] === 1 ? 'Désactiver' : 'Activer' ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($canManage): ?>
            <section class="users-panel users-form-panel" id="userForm">
                <div class="users-panel-heading">
                    <div>
                        <h2><?= $editingUser ? 'Modifier un utilisateur' : 'Nouvel utilisateur' ?></h2>
                        <p>
                            <?= $editingUser
                                ? 'Modifiez les informations et les rôles du compte.'
                                : 'Créez un compte et attribuez-lui un ou plusieurs rôles.' ?>
                        </p>
                    </div>

                    <?php if ($editingUser): ?>
                        <a href="users.php" class="users-cancel-link">Annuler</a>
                    <?php endif; ?>
                </div>

                <form method="post" class="users-form">
                    <?= authCsrfField() ?>

                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) ($editingUser['id'] ?? 0) ?>">

                    <div class="users-form-grid">
                        <label>
                            <span>Nom complet *</span>
                            <input
                                type="text"
                                name="full_name"
                                maxlength="160"
                                required
                                value="<?= e($editingUser['full_name'] ?? '') ?>"
                                placeholder="Nom et prénom"
                            >
                        </label>

                        <label>
                            <span>Nom d’utilisateur *</span>
                            <input
                                type="text"
                                name="username"
                                maxlength="80"
                                required
                                value="<?= e($editingUser['username'] ?? '') ?>"
                                placeholder="Identifiant de connexion"
                            >
                        </label>

                        <label>
                            <span>Adresse e-mail</span>
                            <input
                                type="email"
                                name="email"
                                maxlength="190"
                                value="<?= e($editingUser['email'] ?? '') ?>"
                                placeholder="exemple@domaine.com"
                            >
                        </label>

                        <label>
                            <span>Mot de passe <?= $editingUser ? '(facultatif)' : '*' ?></span>
                            <input
                                type="password"
                                name="password"
                                minlength="8"
                                <?= $editingUser ? '' : 'required' ?>
                                autocomplete="new-password"
                                placeholder="<?= $editingUser ? 'Laisser vide pour conserver le mot de passe' : '8 caractères minimum' ?>"
                            >
                        </label>
                    </div>

                    <div class="users-roles-section">
                        <h3>Attribution des rôles *</h3>
                        <p>Sélectionnez au moins un rôle pour cet utilisateur.</p>

                        <div class="users-roles-grid">
                            <?php foreach ($roles as $role): ?>
                                <label class="users-role-option">
                                    <input
                                        type="checkbox"
                                        name="role_ids[]"
                                        value="<?= (int) $role['id'] ?>"
                                        <?= in_array(
                                            (int) $role['id'],
                                            array_map('intval', $editingUser['role_ids'] ?? []),
                                            true
                                        ) ? 'checked' : '' ?>
                                    >
                                    <span>
                                        <strong><?= e($role['name']) ?></strong>
                                        <small><?= e($role['code']) ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>

                            <?php if ($roles === []): ?>
                                <p>Aucun rôle disponible. Créez d’abord un rôle dans Paramètres / Rôles.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="users-form-actions">
                        <button type="submit" class="users-submit" <?= $roles === [] ? 'disabled' : '' ?>>
                            <?= $editingUser ? 'Enregistrer les modifications' : 'Créer l’utilisateur' ?>
                        </button>

                        <?php if ($editingUser): ?>
                            <a href="users.php" class="users-cancel-link">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const filters = document.getElementById('usersFilters');
    if (!filters) return;

    const search = filters.querySelector('input[name="q"]');
    const status = filters.querySelector('select[name="status"]');

    let timer;

    search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            filters.requestSubmit();
        }, 400);
    });

    status.addEventListener('change', function () {
        filters.requestSubmit();
    });
});
</script>

<script src="assets/js/sidebar.js"></script>
</body>
</html>