<?php
/**
 * Plugin Name: Stock Manager
 * Description: Inventory and stock management for supermarkets: products, categories, stock in/out, movements and low-stock alerts.
 * Version: 1.0.0
 * Author: MO7
 * License: GPL-2.0-or-later
 * Text Domain: stock-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SM_VERSION', '1.0.0' );
define( 'SM_PLUGIN_FILE', __FILE__ );
define( 'SM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once SM_PLUGIN_DIR . 'includes/class-sm-db.php';
require_once SM_PLUGIN_DIR . 'includes/class-sm-helpers.php';
require_once SM_PLUGIN_DIR . 'includes/class-sm-install.php';
require_once SM_PLUGIN_DIR . 'includes/class-sm-admin.php';
require_once SM_PLUGIN_DIR . 'includes/class-sm-shortcodes.php';

register_activation_hook( __FILE__, array( 'SM_Install', 'activate' ) );

add_action( 'plugins_loaded', function () {
    SM_Admin::init();
    SM_Shortcodes::init();
} );
