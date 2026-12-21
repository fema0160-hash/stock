# ERP STOCK

**Gestion . Contrôle . Optimisation**

## 1. Présentation

ERP STOCK est une application web indépendante de gestion des stocks, développée en PHP et MariaDB/MySQL.

Le projet est conçu pour une seule société et un seul magasin physique. Il est indépendant de MarchéPro et de ERP_MARCHES_RH_V1.

## 2. Périmètre et règles générales

- Une seule société.
- Un seul magasin physique.
- Une base de données dédiée : `stock_test`.
- Des utilisateurs, rôles et permissions propres à ERP STOCK.
- Pas de gestion multi-sociétés ni multi-magasins.
- Préserver les données existantes lors des évolutions.
- Ne créer aucune dépendance avec les autres applications ERP.

## 3. Environnement technique

- Système : Windows
- Environnement local : XAMPP
- PHP CLI : 8.5.x
- Base de données : MariaDB 10.4.x / MySQL compatible
- Accès aux données : PDO
- Interface : HTML, CSS et JavaScript
- Versionnement : Git
- Dépôt : GitHub

## 4. Emplacements et accès

**Dossier local :**

`C:\xampp\htdocs\www\stock`

**Dépôt GitHub :**

https://github.com/fema0160-hash/stock

**Branche principale :** `main`

**Base de données :** `stock_test`

**Application locale :**

http://localhost:8081/stock/public/

**Connexion :**

http://localhost:8081/stock/public/login.php

> Le serveur local utilise le port 8081. Ne pas remplacer cette adresse par une URL sur le port 80.

## 5. Architecture du projet

```text
stock/
├── app/
│   ├── config/
│   ├── controllers/
│   ├── models/
│   ├── services/
│   ├── helpers/
│   ├── middleware/
│   └── views/
│       ├── articles/
│       └── layout/
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── articles.php
│   ├── stock.php
│   └── stock_index.php
├── database/
│   ├── migrations/
│   └── seeds/
├── storage/
│   ├── backups/
│   ├── logs/
│   └── documents/
├── tests/
├── .gitignore
└── README.md
```

## 6. Fonctionnalités disponibles

### 6.1 Authentification et accès

- Connexion et déconnexion des utilisateurs.
- Vérification de l'état actif du compte.
- Gestion des sessions.
- Contrôle des permissions côté serveur.
- Protection CSRF des formulaires.
- Limitation des tentatives de connexion.
- Redirection sécurisée vers la page demandée après connexion.

### 6.2 Gestion des articles

Le module Articles comprend :

- Catalogue des articles.
- Création d'un nouvel article.
- Référence automatique des articles.
- Désignation et description.
- Familles et catégories.
- Unités de mesure.
- Prix d'achat et prix de vente.
- Seuil minimum de stock.
- Activation et désactivation des articles.
- Recherche rapide et filtre par état.
- Gestion des référentiels : familles, catégories et unités.

Le catalogue constitue le référentiel central des articles utilisés par le module Stock.

### 6.3 Gestion du stock

Le module Stock est organisé en trois vues :

- **État du stock** : consultation des quantités disponibles par article.
- **Historique des mouvements** : consultation des mouvements enregistrés.
- **Nouveau mouvement** : saisie des entrées, sorties et ajustements.

Les mouvements sont enregistrés avec leurs lignes de détail et les articles concernés.

### 6.4 Liaison Articles–Stock

La relation entre les deux modules repose sur l'identifiant technique de l'article :

- `stock_balances.article_id` référence `articles.id`.
- `stock_movement_lines.article_id` référence `articles.id`.
- Les vues de stock récupèrent la référence et la désignation depuis la table `articles`.
- Le service de stock vérifie l'existence et l'état actif de l'article avant l'enregistrement d'un mouvement.
- Les mouvements mettent à jour les soldes de stock associés aux articles.

Il ne faut donc pas créer un second catalogue d'articles dans le module Stock. Le module Articles reste la source de référence.

### 6.5 Navigation entre modules

Les pages Articles et Stock doivent permettre de passer directement d'un module à l'autre :

- Catalogue des articles : `articles.php?view=catalog`
- Gestion du stock : `stock.php`

Les liens de navigation doivent conserver les contrôles d'authentification et de permissions des pages cibles.

## 7. Présentation commune

Le header est centralisé dans :

- Vue partagée : `app/views/layout/header.php`
- Feuille de style : `public/assets/css/header.css`

Il est réutilisé par les pages des modules afin de conserver une identité visuelle commune. Il comprend notamment le logo, la date et l'heure, l'utilisateur connecté, son statut de connexion et l'accès à la déconnexion.

Les styles propres aux modules restent séparés, par exemple :

- `public/assets/css/articles.css`
- `public/assets/css/stock.css`

Les modifications globales de présentation doivent être réalisées dans les fichiers partagés lorsqu'elles concernent tous les modules.

## 8. Principes de gestion du stock

- Toute entrée, sortie ou correction doit être enregistrée.
- Chaque mouvement doit être traçable.
- Chaque ligne de mouvement doit référencer un article existant.
- Les articles inactifs ne doivent pas être utilisés pour créer de nouveaux mouvements.
- Les soldes doivent rester cohérents avec les mouvements validés.
- Les opérations importantes doivent conserver leur historique.
- Les contrôles métier doivent être réalisés côté serveur, pas uniquement dans l'interface.

## 9. Sécurité et qualité

- Utiliser PDO et les requêtes préparées.
- Vérifier les permissions sur chaque point d'entrée.
- Valider les données reçues des formulaires.
- Protéger les formulaires contre les attaques CSRF.
- Échapper les données affichées dans le HTML.
- Sécuriser les redirections après connexion.
- Ne pas exposer les erreurs SQL ou les secrets de configuration.
- Effectuer des sauvegardes avant les modifications importantes.
- Tester les fonctionnalités après chaque évolution.

## 10. Feuille de route

Les éléments ci-dessous constituent les prochaines évolutions et ne doivent pas être considérés comme déjà livrés tant qu'ils ne sont pas développés et validés :

1. Tableau de bord et indicateurs consolidés.
2. Gestion des fournisseurs et des clients.
3. Gestion des achats et des réceptions.
4. Processus complémentaires d'entrées et de sorties.
5. Mouvements internes.
6. Inventaires et écarts de stock.
7. Alertes de seuil minimum.
8. Rapports, statistiques et valorisation du stock.
9. Paramètres généraux et fonctions complémentaires.
10. Tests fonctionnels et renforcement continu de la sécurité.

## 11. Conventions Git

Avant toute intervention :

```powershell
git status
git pull --ff-only origin main
```

Après validation locale des modifications :

```powershell
git add .
git commit -m "Description de la modification"
git push origin main
```

Ne jamais écraser des modifications locales sans les examiner. Ne jamais mélanger ce dépôt avec MarchéPro ou ERP_MARCHES_RH_V1.

## 12. Conventions PowerShell et PHP

- Travailler exclusivement dans `C:\xampp\htdocs\www\stock`.
- Fournir des commandes PowerShell compactes, faciles à copier.
- Privilégier les commandes sur une seule ligne, séparées par des points-virgules.
- Pour créer plusieurs dossiers, privilégier `@(...) | ForEach-Object { ... }`.
- Éviter les scripts PowerShell multilignes inutiles.
- Après chaque modification PHP, vérifier la syntaxe du fichier concerné avec :

```powershell
& "C:\xampp\php\php.exe" -l "chemin\du\fichier.php"
```

- Lancer les tests fonctionnels concernés avant de considérer une évolution comme validée.

---

**ERP STOCK — Gestion . Contrôle . Optimisation**
