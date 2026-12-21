<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config/bootstrap.php';

$db = Database::getConnection();
$count = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) {
    http_response_code(404);
    exit('La configuration initiale est déjà terminée.');
}
$roleId = $db->query("SELECT id FROM roles WHERE code = 'ADMIN' LIMIT 1")->fetchColumn();
if (!$roleId) {
    http_response_code(500);
    exit('Rôle ADMIN absent. Vérifiez la migration d’authentification.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(419); exit('Session expirée. Rechargez la page.');
    }
    $username = trim((string) ($_POST['username'] ?? ''));
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) $error = 'Identifiant invalide (3 à 80 caractères : lettres, chiffres, point, tiret ou underscore).';
    elseif ($fullName === '' || mb_strlen($fullName) > 160) $error = 'Nom complet obligatoire (160 caractères maximum).';
    elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) $error = 'Adresse e-mail invalide.';
    elseif (strlen($password) < 12) $error = 'Le mot de passe doit contenir au moins 12 caractères.';
    elseif ($password !== $confirm) $error = 'Les mots de passe ne correspondent pas.';
    else {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare('INSERT INTO users (username, email, full_name, password_hash, is_active, password_changed_at) VALUES (:username, :email, :full_name, :password_hash, 1, NOW())');
            $stmt->execute(['username'=>$username, 'email'=>$email !== '' ? $email : null, 'full_name'=>$fullName, 'password_hash'=>password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $db->lastInsertId();
            $assign = $db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
            $assign->execute(['user_id'=>$userId, 'role_id'=>(int)$roleId]);
            $db->commit();
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            header('Location: articles.php'); exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = 'Création impossible. Vérifiez que l’identifiant et l’e-mail ne sont pas déjà utilisés.';
        }
    }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php require dirname(__DIR__) . '/app/views/layout/favicon.php'; ?><title>Créer le premier administrateur — ERP STOCK</title><link rel="stylesheet" href="assets/css/auth.css"></head><body><main class="auth-card"><div class="brand">ERP <b>STOCK</b></div><p class="eyebrow">CONFIGURATION INITIALE</p><h1>Créer le compte administrateur</h1><p class="muted">Cette page n’est accessible que tant qu’aucun utilisateur n’existe.</p><?php if ($error !== ''): ?><div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><label>Nom complet<input name="full_name" maxlength="160" required value="<?= htmlspecialchars((string)($_POST['full_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label><label>Identifiant<input name="username" maxlength="80" autocomplete="username" required value="<?= htmlspecialchars((string)($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label><label>E-mail (facultatif)<input type="email" name="email" maxlength="190" value="<?= htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label><label>Mot de passe (12 caractères minimum)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label><label>Confirmer le mot de passe<input type="password" name="password_confirm" minlength="12" autocomplete="new-password" required></label><button type="submit">Créer l’administrateur</button></form></main></body></html>
