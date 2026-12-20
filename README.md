
# ERP STOCK

**Gestion . Contrôle . Optimisation**

## 1. Présentation du projet

ERP STOCK est une application web indépendante de gestion des stocks, développée en PHP et MySQL.

Elle permet de gérer les articles, les fournisseurs, les achats, les entrées, les sorties, les inventaires et les mouvements de stock.

## 2. Règles générales

- Une seule société.
- Un seul magasin physique.
- Une seule base de données : `stock_test`.
- Des utilisateurs et permissions propres à ERP STOCK.
- Aucune gestion multi-sociétés.
- Aucune gestion multi-magasins.
- Aucune dépendance avec MarchéPro ou ERP_MARCHES_RH_V1.

## 3. Environnement technique

- Système : Windows
- Serveur local : XAMPP
- Langage : PHP
- Base de données : MySQL
- Accès aux données : PDO
- Interface : HTML, CSS et JavaScript
- Gestion du code : Git
- Hébergement du code : GitHub

## 4. Emplacements

**Dossier local :**

`C:\xampp\htdocs\www\stock`

**Dépôt GitHub :**

`https://github.com/fema0160-hash/stock`

**Branche principale :** `main`

**Base de données :** `stock_test`

**URL locale prévue :**

`http://localhost/stock/public/`

## 5. Structure du projet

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
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── index.php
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

## 6. Modules fonctionnels

1. Tableau de bord
2. Gestion des articles
3. Familles et catégories
4. Fournisseurs
5. Clients
6. Achats
7. Réceptions
8. Entrées de stock
9. Sorties de stock
10. Mouvements internes
11. Inventaires
12. Utilisateurs et permissions
13. Rapports et statistiques
14. Paramètres généraux
15. Valorisation du stock
16. Alertes de stock minimum

## 7. Principes de gestion

- Toute entrée et sortie doit être enregistrée.
- Chaque mouvement doit être traçable.
- Les quantités disponibles doivent être calculées à partir des mouvements validés.
- Les inventaires doivent comparer le stock théorique et physique.
- Les seuils minimums doivent déclencher des alertes.
- Les opérations importantes doivent conserver leur historique.

## 8. Sécurité

- Utiliser PDO et les requêtes préparées.
- Contrôler les accès selon les permissions.
- Vérifier les données des formulaires.
- Protéger les formulaires contre les attaques CSRF.
- Échapper les données affichées.
- Effectuer des sauvegardes régulières.

## 9. Interface utilisateur

- Interface professionnelle et homogène.
- Navigation simple.
- Menus organisés par module.
- Tableaux lisibles.
- Formulaires cohérents.
- Adaptation aux différentes tailles d'écran.

## 10. Ordre de développement

1. Architecture du projet.
2. Configuration de la base de données.
3. Authentification.
4. Utilisateurs et permissions.
5. Paramètres généraux.
6. Familles et articles.
7. Fournisseurs et clients.
8. Achats et réceptions.
9. Entrées et sorties.
10. Mouvements et inventaires.
11. Tableau de bord.
12. Rapports et valorisation.
13. Tests et sécurisation.

## 11. Règles Git

Avant une intervention :

```powershell
git status
git pull --ff-only origin main
```

Après validation d'une évolution :

```powershell
git add .
git commit -m "Description de la modification"
git push origin main
```

Ne jamais écraser les modifications locales sans vérification.

Ne jamais mélanger ce projet avec MarchéPro.

## 12. Consignes de développement

- Travailler exclusivement dans le dossier ERP STOCK.
- Respecter la structure définie.
- Préserver les données existantes.
- Vérifier la syntaxe PHP après chaque modification.
- Tester les fonctionnalités avant validation.
- Documenter les évolutions importantes.

---

**ERP STOCK — Gestion . Contrôle . Optimisation**

## Conventions d'utilisation de PowerShell

Pour toutes les interventions sur ERP STOCK, respecter les règles suivantes :

- Utiliser des commandes PowerShell compactes sur **une seule ligne**.
- Séparer les instructions par des points-virgules (;).
- Pour créer plusieurs dossiers, utiliser de préférence @(...) | ForEach-Object { ... }.
- Éviter les scripts multilignes avec $folders, les boucles foreach et plusieurs blocs séparés.
- Fournir des commandes faciles à copier et à exécuter directement dans PowerShell.
- Enchaîner les opérations dans le bon ordre au moyen de ;.
