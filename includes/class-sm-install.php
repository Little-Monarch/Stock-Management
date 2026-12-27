<?php
/**
 * Plugin activation: database tables, sample data, WordPress pages and menu.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SM_Install {

    /**
     * Runs when the plugin is activated.
     */
    public static function activate() {
        self::create_tables();
        self::seed_data();
        self::create_pages();
        self::create_menu();
    }

    private static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $categories      = SM_DB::categories_table();
        $products        = SM_DB::products_table();
        $movements       = SM_DB::movements_table();

        dbDelta(
            "CREATE TABLE {$categories} (
                id INT NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                description VARCHAR(255) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY  (id)
            ) ENGINE=InnoDB {$charset_collate};"
        );

        dbDelta(
            "CREATE TABLE {$products} (
                id INT NOT NULL AUTO_INCREMENT,
                category_id INT NULL,
                reference VARCHAR(50) NOT NULL,
                name VARCHAR(150) NOT NULL,
                description TEXT NULL,
                quantity INT NOT NULL DEFAULT 0,
                min_stock INT NOT NULL DEFAULT 5,
                unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY  (id),
                UNIQUE KEY reference (reference),
                KEY category_id (category_id)
            ) ENGINE=InnoDB {$charset_collate};"
        );

        dbDelta(
            "CREATE TABLE {$movements} (
                id INT NOT NULL AUTO_INCREMENT,
                product_id INT NOT NULL,
                type ENUM('in','out') NOT NULL,
                quantity INT NOT NULL,
                movement_date TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                reason VARCHAR(255) NULL,
                user VARCHAR(100) NULL DEFAULT 'admin',
                PRIMARY KEY  (id),
                KEY product_id (product_id)
            ) ENGINE=InnoDB {$charset_collate};"
        );
    }

    /**
     * Insert sample supermarket data only once (when the categories table is empty).
     */
    private static function seed_data() {
        global $wpdb;

        if ( (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . SM_DB::categories_table() ) > 0 ) {
            return;
        }

        $categories = array(
            array( 'Grocery', 'Dry grocery products and canned goods' ),
            array( 'Fresh Products', 'Fruits, vegetables, meat and refrigerated products' ),
            array( 'Beverages', 'Water, sodas, juices and hot drinks' ),
            array( 'Hygiene', 'Personal care and household cleaning products' ),
            array( 'Bakery', 'Bread, pastries and viennoiserie' ),
        );

        $cat_ids = array();
        foreach ( $categories as $category ) {
            SM_DB::add_category( $category[0], $category[1] );
            $cat_ids[] = (int) $wpdb->insert_id;
        }

        $products = array(
            array( 0, 'RICE-001', 'Mama Rice 5kg', 'Long grain white rice, 5 kg bag', 24, 10, 150.00 ),
            array( 0, 'SUGAR-002', 'Cevital Sugar 1kg', 'Granulated sugar, 1 kg pack', 40, 15, 120.00 ),
            array( 0, 'OIL-003', 'Elio Oil 1L', 'Vegetable oil, 1 litre bottle', 40, 10, 220.00 ),
            array( 1, 'MILK-004', 'Candia Milk 1L', 'Pasteurized milk, 1 litre bottle', 10, 6, 150.00 ),
            array( 2, 'WATER-005', 'Ifri Mineral Water 1.5L', 'Pack of 6 bottles of water 1.5L', 10, 13, 220.00 ),
            array( 2, 'SODA-006', 'Hamoud Selecto Soda', 'Cola soda bottle 1.5 litre', 0, 10, 100.00 ),
            array( 3, 'SOAP-007', 'Dorex Toilet Soap', '100g soap bar', 30, 12, 60.00 ),
            array( 3, 'DETERGENT-008', 'Vavo Laundry Detergent', '2 kg laundry detergent bottles', 15, 5, 450.00 ),
        );

        foreach ( $products as $p ) {
            SM_DB::add_product(
                array(
                    'category_id' => $cat_ids[ $p[0] ],
                    'reference'   => $p[1],
                    'name'        => $p[2],
                    'description' => $p[3],
                    'quantity'    => $p[4],
                    'min_stock'   => $p[5],
                    'unit_price'  => $p[6],
                )
            );

            $product_id = (int) $wpdb->insert_id;
            if ( $p[4] > 0 ) {
                SM_DB::add_movement( $product_id, 'in', $p[4], 'Initial stock', 'admin' );
            }
        }
    }

    /**
     * Create the WordPress pages that embed the stock management shortcodes.
     */
    private static function create_pages() {
        $pages = array(
            'stock-dashboard'   => array( 'Stock Dashboard', '[stock_manager_dashboard]' ),
            'stock-products'    => array( 'Stock Products', '[stock_manager_products]' ),
            'stock-add-product' => array( 'Add Product', '[stock_manager_add_product]' ),
            'stock-categories'  => array( 'Stock Categories', '[stock_manager_categories]' ),
            'stock-movements'   => array( 'Stock Movements', '[stock_manager_movements]' ),
            'stock-alerts'      => array( 'Stock Alerts', '[stock_manager_alerts]' ),
            'stock-in'          => array( 'Stock In', '[stock_manager_stock_in]' ),
            'stock-out'         => array( 'Stock Out', '[stock_manager_stock_out]' ),
        );

        foreach ( $pages as $slug => $info ) {
            if ( get_page_by_path( $slug ) ) {
                continue;
            }

            wp_insert_post(
                array(
                    'post_title'   => $info[0],
                    'post_name'    => $slug,
                    'post_content' => $info[1],
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                )
            );
        }
    }

    /**
     * Create a WordPress navigation menu containing the stock pages.
     */
    private static function create_menu() {
        $menu_name = 'Stock Management';
        $menu      = wp_get_nav_menu_object( $menu_name );

        if ( $menu ) {
            return;
        }

        $menu_id = wp_create_nav_menu( $menu_name );
        if ( is_wp_error( $menu_id ) ) {
            return;
        }

        $slugs = array(
            'stock-dashboard'   => 'Stock Dashboard',
            'stock-products'    => 'Stock Products',
            'stock-add-product' => 'Add Product',
            'stock-categories'  => 'Stock Categories',
            'stock-movements'   => 'Stock Movements',
            'stock-alerts'      => 'Stock Alerts',
            'stock-in'          => 'Stock In',
            'stock-out'         => 'Stock Out',
        );

        foreach ( $slugs as $slug => $title ) {
            $page = get_page_by_path( $slug );
            if ( ! $page ) {
                continue;
            }

            wp_update_nav_menu_item(
                $menu_id,
                0,
                array(
                    'menu-item-title'     => $title,
                    'menu-item-object'    => 'page',
                    'menu-item-object-id' => $page->ID,
                    'menu-item-type'      => 'post_type',
                    'menu-item-status'    => 'publish',
                )
            );
        }
    }
}
