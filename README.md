# 📦 Stock Management Website

A complete web application for stock (inventory) management built with **PHP + MySQL**, featuring a Bootstrap 5 interface.

## 🎯 Features

- **Dashboard**: product count, total stock value, low stock alerts, out-of-stock items
- **Products**: list, search, category filter, add, edit, delete
- **Stock movements**: stock in and stock out with dated history
- **Alerts**: low stock and out-of-stock products
- **Categories**: manage product categories
- **Responsive design**: works on desktop, tablet and mobile

## 🛠️ Technologies

- PHP 8+
- MySQL / MariaDB
- Apache
- Bootstrap 5 (via CDN)
- PDO for database access (safe against SQL injections)

## 📁 Project structure

```
stock_management/
├── database.sql              # Schema and sample data
├── config.example.php        # Database connection template
├── index.php                 # Dashboard
├── products.php              # Product list
├── add_product.php           # Add a product
├── edit_product.php          # Edit a product
├── delete_product.php        # Delete a product
├── stock_in.php              # Stock in
├── stock_out.php             # Stock out
├── movements.php             # Movement history
├── categories.php            # Category management
├── alerts.php                # Low stock / out-of-stock alerts
├── includes/
│   ├── header.php
│   ├── navbar.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/script.js
└── README.md
```

## 🚀 Quick start

### 1. Create the database

Import the `database.sql` file into phpMyAdmin or via the command line:

```bash
mysql -u root -p < database.sql
```

This creates the `stock_management` database, its tables and inserts sample data.

### 2. Configure MySQL access

The `config.php` file is not versioned (it contains your password). Copy the template and adjust it:

```bash
cp config.example.php config.php
```

Then edit `config.php` if your MySQL user has a password:

```php
define('DB_USER', 'root');
define('DB_PASS', 'YOUR_MYSQL_PASSWORD');
```

### 3. Deploy on Apache

Copy the project folder into your web server's document root:

```bash
sudo cp -r stock_management /var/www/html/
```

Then make sure Apache can read the files:

```bash
sudo chown -R www-data:www-data /var/www/html/stock_management
```

### 4. Open the website

Open your browser at:

```
http://localhost/stock_management/
```

## 🔐 Security

- Prepared statements (PDO) → protection against SQL injections
- Output escaping (`htmlspecialchars`) → XSS protection
- Transactions for stock movements (data consistency)

## 📄 License

Educational project realized as part of a CMS / stock management assignment.
