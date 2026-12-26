# 📦 Site de gestion de stock

Application web complète de gestion de stock (inventaire) développée en **PHP + MySQL**, avec interface Bootstrap 5.

## 🎯 Fonctionnalités

- **Tableau de bord** : nombre de produits, valeur totale du stock, alertes stock bas, ruptures
- **Produits** : liste, recherche, filtre par catégorie, ajout, modification, suppression
- **Mouvements de stock** : entrées et sorties avec historique daté
- **Alertes** : produits en stock bas et en rupture de stock
- **Catégories** : gestion des catégories de produits
- **Design responsive** : utilisable sur ordinateur, tablette et mobile

## 🛠️ Technologies

- PHP 8+
- MySQL / MariaDB
- Apache
- Bootstrap 5 (via CDN)
- PDO pour l'accès base de données (sécurisé contre les injections SQL)

## 📁 Structure du projet

```
gestion_stock/
├── database.sql              # Schéma et données d'exemple
├── config.php                # Connexion à la base de données
├── index.php                 # Tableau de bord
├── produits.php              # Liste des produits
├── ajouter_produit.php       # Ajouter un produit
├── modifier_produit.php      # Modifier un produit
├── supprimer_produit.php     # Supprimer un produit
├── entree_stock.php          # Entrée de stock
├── sortie_stock.php          # Sortie de stock
├── mouvements.php            # Historique des mouvements
├── categories.php            # Gestion des catégories
├── alertes.php               # Alertes stock bas / rupture
├── includes/
│   ├── header.php
│   ├── navbar.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/script.js
└── README.md
```

## 🚀 Installation rapide

### 1. Créer la base de données

Importez le fichier `database.sql` dans phpMyAdmin ou en ligne de commande :

```bash
mysql -u root -p < database.sql
```

Cela crée la base `gestion_stock`, les tables et insère des données d'exemple.

### 2. Configurer l'accès MySQL

Le fichier `config.php` n'est pas versionné (il contient votre mot de passe). Copiez le modèle puis adaptez-le :

```bash
cp config.example.php config.php
```

Puis éditez `config.php` si votre utilisateur MySQL a un mot de passe :

```php
define('DB_USER', 'root');
define('DB_PASS', 'VOTRE_MOT_DE_PASSE');
```

### 3. Déployer sur Apache

Copiez le dossier `gestion_stock` dans le répertoire racine de votre serveur web :

```bash
sudo cp -r gestion_stock /var/www/html/
```

Puis assurez-vous que Apache peut lire les fichiers :

```bash
sudo chown -R www-data:www-data /var/www/html/gestion_stock
```

### 4. Accéder au site

Ouvrez votre navigateur sur :

```
http://localhost/gestion_stock/
```

## 🔐 Sécurité

- Requêtes préparées (PDO) → protection contre les injections SQL
- Échappement des affichages (`htmlspecialchars`) → protection XSS
- Transactions pour les mouvements de stock (cohérence des données)

## 📄 Licence

Projet réalisé à des fins pédagogiques dans le cadre d'un projet CMS / gestion de stock.
