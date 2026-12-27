# 📦 Stock Management — WordPress Plugin

A supermarket stock (inventory) management system built with **WordPress**. The **Stock Manager** plugin adds a complete inventory workflow to the CMS: products, categories, stock in/out movements, low-stock and out-of-stock alerts, and a dashboard with stock value in **DA (Algerian Dinar)**.

The plugin was developed as a CMS course project and is published in English.

## 📸 Screenshots

| Dashboard | Products |
|---|---|
| ![Dashboard](screenshots/dashboard.png) | ![Products](screenshots/products.png) |

| Alerts | Movements |
|---|---|
| ![Alerts](screenshots/alerts.png) | ![Movements](screenshots/movements.png) |

## ✨ Features

- **Dashboard**: total products, Stock value (DA), low stock count, out of stock count, recent movements and low stock alerts
- **Products**: list, search by reference or name, filter by category, add, edit, delete
- **Categories**: add, delete, product count per category
- **Stock movements**: stock in and stock out with transactional updates and dated history (type, quantity, reason, user)
- **Alerts**: low stock (`quantity <= min_stock` and `quantity > 0`) and out of stock (`quantity = 0`)
- **WordPress admin menu** "Stock Manager" with 8 screens
- **WordPress pages** using shortcodes, plus an automatic navigation menu
- **Responsive interface** with custom CSS and JavaScript validation
- **Security**: prepared SQL statements, output escaping, nonces, capability checks and transactions

## 🛠️ Technologies

- WordPress 7.2 (CMS)
- PHP 8.5 (plugin development: WordPress APIs, `$wpdb`, shortcodes, hooks)
- MySQL / MariaDB (tables `wp_sm_categories`, `wp_sm_products`, `wp_sm_movements`)
- Apache 2
- HTML5 / CSS3 / JavaScript

## 📁 Project structure

```
stock-manager/
├── stock-manager.php               # Plugin header, constants, hooks
├── includes/
│   ├── class-sm-db.php             # Data layer ($wpdb): categories, products, movements, stats
│   ├── class-sm-helpers.php        # Formatting, input helpers, transactional stock in/out
│   ├── class-sm-install.php        # Activation: tables (dbDelta), sample data, pages, menu
│   ├── class-sm-admin.php          # WordPress admin menu and screens
│   └── class-sm-shortcodes.php     # Front-end shortcodes and form handling
├── assets/
│   ├── css/admin.css               # Admin styles
│   ├── css/sm.css                  # Front-end application styles
│   └── js/sm.js                    # Stock-out quantity validation
└── screenshots/                    # Application screenshots
```

## 🗄️ Database tables

Created automatically when the plugin is activated (charset/collation from WordPress):

| Table | Columns |
|---|---|
| `wp_sm_categories` | `id`, `name`, `description`, `created_at` |
| `wp_sm_products` | `id`, `category_id`, `reference`, `name`, `description`, `quantity`, `min_stock`, `unit_price`, `created_at`, `updated_at` |
| `wp_sm_movements` | `id`, `product_id`, `type` (`in`/`out`), `quantity`, `movement_date`, `reason`, `user` |

Sample data is inserted once: 5 categories and 8 supermarket products (Mama Rice 5kg, Cevital Sugar 1kg, Elio Oil 1L, Candia Milk 1L, Ifri Mineral Water 1.5L, Hamoud Selecto Soda, Dorex Toilet Soap, Vavo Laundry Detergent).

## 📄 WordPress pages and shortcodes

The plugin creates these pages automatically on activation and adds them to a WordPress menu named **Stock Management**:

| Page | Slug | Shortcode |
|---|---|---|
| Stock Dashboard | `stock-dashboard` | `[stock_manager_dashboard]` |
| Stock Products | `stock-products` | `[stock_manager_products]` |
| Add Product | `stock-add-product` | `[stock_manager_add_product]` |
| Stock Categories | `stock-categories` | `[stock_manager_categories]` |
| Stock Movements | `stock-movements` | `[stock_manager_movements]` |
| Stock Alerts | `stock-alerts` | `[stock_manager_alerts]` |
| Stock In | `stock-in` | `[stock_manager_stock_in]` |
| Stock Out | `stock-out` | `[stock_manager_stock_out]` |

## 🚀 Installation

1. Copy the plugin folder into WordPress:

   ```bash
   sudo cp -r wp-stock-manager /var/www/html/wordpress/wp-content/plugins/stock-manager
   sudo chown -R www-data:www-data /var/www/html/wordpress/wp-content/plugins/stock-manager
   ```

2. Activate the plugin **Stock Manager** from *Plugins* in the WordPress admin, or with WP-CLI:

   ```bash
   wp --path=/var/www/html/wordpress plugin activate stock-manager
   ```

   Activation creates the database tables, sample data, the 8 WordPress pages and the menu.

3. If WooCommerce "Coming soon" mode hides the site, disable it:

   ```bash
   wp --path=/var/www/html/wordpress option update woocommerce_coming_soon no
   ```

4. Open the site, e.g. `http://localhost/wordpress/index.php/stock-dashboard/`.

## 🔐 Security

- **SQL injection**: `$wpdb->prepare()` with `%s`, `%d`, `%f` placeholders and `$wpdb->insert()` / `$wpdb->update()` with format arrays
- **XSS**: `esc_html()`, `esc_attr()`, `esc_textarea()` and `esc_url()` on all output
- **CSRF**: WordPress nonces (`wp_nonce_field()`, `check_admin_referer()`, `wp_nonce_url()`, `wp_verify_nonce()`)
- **Authorization**: `current_user_can( 'manage_options' )` for admin actions
- **Direct access**: `if ( ! defined( 'ABSPATH' ) ) { exit; }` in every PHP file
- **Stock consistency**: server-side quantity check and transactional `START TRANSACTION` / `COMMIT` / `ROLLBACK` for each movement

## 👤 Author

- **MO7** — Little-Monarch
- GitHub: https://github.com/Little-Monarch/Stock-Management

## 📜 License

GPL-2.0-or-later
