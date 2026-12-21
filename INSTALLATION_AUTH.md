# ERP STOCK — Installation et authentification

Ce document décrit l'installation du module d'authentification, la création du premier administrateur et les contrôles d'accès.

## 1. Prérequis

- PHP avec PDO et PDO MySQL.
- MariaDB / MySQL.
- Base de données : `stock_test`.
- Projet : `C:\xampp\htdocs\www\stock`.

## 2. Ordre d'installation des migrations

Importer les migrations dans cet ordre :

1. `database/migrations/20261220_create_articles_module.sql`
2. `database/migrations/20261221_create_authentication_module.sql`
3. `database/migrations/20261220_create_stock_management.sql`

**Important :** la migration d'authentification doit être exécutée avant celle du Stock, car les mouvements de stock référencent les utilisateurs.

Les migrations sont additives. Elles ne doivent pas servir à supprimer ou réinitialiser les données existantes.

## 3. Fichiers du module

- `app/helpers/auth.php`
- `public/setup_admin.php`
- `public/login.php`
- `public/logout.php`
- `public/assets/css/auth.css`

Le module utilise également les fichiers communs du projet, notamment le bootstrap et le layout centralisé.

## 4. Création du premier administrateur

Ouvrir :

http://localhost:8081/stock/public/setup_admin.php

Renseigner :
- Nom complet.
- Identifiant de connexion.
- Adresse e-mail, si demandée.
- Mot de passe personnel d'au moins 12 caractères.
- Confirmation du mot de passe.

Le premier compte reçoit le rôle `ADMIN` et les permissions initiales associées.

Dès qu'un utilisateur existe, la page de configuration devient inaccessible et renvoie une erreur 404.

Aucun mot de passe administrateur par défaut n'est fourni.

## 5. Accès à l'application

- Connexion : http://localhost:8081/stock/public/login.php
- Catalogue des articles : http://localhost:8081/stock/public/articles.php
- Gestion du stock : http://localhost:8081/stock/public/stock.php
- Déconnexion : http://localhost:8081/stock/public/logout.php

Le serveur local utilise le port **8081**.

## 6. Permissions

Les permissions sont organisées par module.

### Articles
- `articles.view`
- `articles.create`
- `articles.update`
- `articles.toggle_status`
- `referentials.manage`

### Tableau de bord et paramètres
- `dashboard.view`
- `settings.manage`

### Stock
- `stock.view`
- `stock.entry`
- `stock.exit`
- `stock.adjust`
- `stock.history`

### Utilisateurs
- `users.view`
- `users.manage`
- `roles.manage`

Le rôle `ADMIN` reçoit les permissions initiales prévues par les migrations.

Les contrôles d'accès sont exécutés côté serveur, y compris pour les requêtes POST.

## 7. Vérification PHP

Depuis PowerShell, à la racine du projet :

```powershell
& "C:\xampp\php\php.exe" -l "app\helpers\auth.php"
& "C:\xampp\php\php.exe" -l "public\setup_admin.php"
& "C:\xampp\php\php.exe" -l "public\login.php"
& "C:\xampp\php\php.exe" -l "public\logout.php"
& "C:\xampp\php\php.exe" -l "public\articles.php"
```

## 8. Sécurité

- Les mots de passe sont enregistrés avec `password_hash()` et vérifiés avec `password_verify()`.
- Les formulaires sensibles utilisent un jeton CSRF.
- Les sessions sont régénérées après connexion.
- Les tentatives de connexion sont enregistrées.
- Les autorisations sont vérifiées côté serveur.
- La création du premier administrateur est limitée à une seule utilisation.
- En production, utiliser HTTPS et restreindre l'accès aux fonctions d'administration.

## 9. Préservation des données

Ne pas supprimer les tables suivantes lors d'une mise à jour :

- `users`
- `roles`
- `permissions`
- `user_roles`
- `role_permissions`
- `auth_login_attempts`

Ne jamais réinitialiser la base de production pour installer une nouvelle version du projet.
