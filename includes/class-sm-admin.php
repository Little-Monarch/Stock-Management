<?php
/**
 * WordPress admin interface for the Stock Manager plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SM_Admin {

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
    }

    /* ------------------------------------------------------------
     * Menu
     * ------------------------------------------------------------ */

    public static function register_menu() {
        add_menu_page( 'Stock Manager', 'Stock Manager', 'manage_options', 'stock-manager', array( __CLASS__, 'page_dashboard' ), 'dashicons-archive', 26 );
        add_submenu_page( 'stock-manager', 'Dashboard', 'Dashboard', 'manage_options', 'stock-manager', array( __CLASS__, 'page_dashboard' ) );
        add_submenu_page( 'stock-manager', 'Products', 'Products', 'manage_options', 'stock-manager-products', array( __CLASS__, 'page_products' ) );
        add_submenu_page( 'stock-manager', 'Add Product', 'Add Product', 'manage_options', 'stock-manager-product-new', array( __CLASS__, 'page_product_form' ) );
        add_submenu_page( 'stock-manager', 'Categories', 'Categories', 'manage_options', 'stock-manager-categories', array( __CLASS__, 'page_categories' ) );
        add_submenu_page( 'stock-manager', 'Movements', 'Movements', 'manage_options', 'stock-manager-movements', array( __CLASS__, 'page_movements' ) );
        add_submenu_page( 'stock-manager', 'Alerts', 'Alerts', 'manage_options', 'stock-manager-alerts', array( __CLASS__, 'page_alerts' ) );
        add_submenu_page( 'stock-manager', 'Stock In', 'Stock In', 'manage_options', 'stock-manager-stock-in', array( __CLASS__, 'page_stock_in' ) );
        add_submenu_page( 'stock-manager', 'Stock Out', 'Stock Out', 'manage_options', 'stock-manager-stock-out', array( __CLASS__, 'page_stock_out' ) );
    }

    public static function enqueue_assets() {
        if ( ! isset( $_GET['page'] ) ) {
            return;
        }
        $page = sanitize_key( wp_unslash( $_GET['page'] ) );
        if ( 0 !== strpos( $page, 'stock-manager' ) ) {
            return;
        }
        wp_enqueue_style( 'sm-admin', SM_PLUGIN_URL . 'assets/css/admin.css', array(), SM_VERSION );
    }

    /* ------------------------------------------------------------
     * Action handling (before any output, so redirects work)
     * ------------------------------------------------------------ */

    public static function handle_actions() {
        if ( ! isset( $_GET['page'] ) ) {
            return;
        }
        $page = sanitize_key( wp_unslash( $_GET['page'] ) );
        if ( 0 !== strpos( $page, 'stock-manager' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        global $wpdb;
        $products_table = SM_DB::products_table();

        // ---- Save product (add or edit)
        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && 'save_product' === ( $_POST['sm_action'] ?? '' ) ) {
            check_admin_referer( 'sm_save_product' );

            $id   = (int) ( $_POST['product_id'] ?? 0 );
            $data = SM_Helpers::product_from_post();

            if ( '' === $data['reference'] || '' === $data['name'] ) {
                self::redirect( 'stock-manager-product-new', 'invalid', array( 'id' => $id ) );
            }

            $duplicate = $wpdb->get_var(
                $wpdb->prepare( "SELECT id FROM {$products_table} WHERE reference = %s AND id <> %d", $data['reference'], $id )
            );
            if ( $duplicate ) {
                self::redirect( 'stock-manager-product-new', 'duplicate', array( 'id' => $id ) );
            }

            if ( $id > 0 ) {
                SM_DB::update_product( $id, $data );
                self::redirect( 'stock-manager-products', 'product_updated' );
            } else {
                SM_DB::add_product( $data );
                $new_id = (int) $wpdb->insert_id;
                if ( $new_id && $data['quantity'] > 0 ) {
                    SM_DB::add_movement( $new_id, 'in', $data['quantity'], 'Initial stock', SM_Helpers::current_user_name() );
                }
                self::redirect( 'stock-manager-products', 'product_added' );
            }
        }

        // ---- Delete product
        if ( isset( $_GET['action'], $_GET['id'] ) && 'delete_product' === $_GET['action'] ) {
            $id = (int) $_GET['id'];
            check_admin_referer( 'sm_delete_product_' . $id );
            SM_DB::delete_product( $id );
            self::redirect( 'stock-manager-products', 'product_deleted' );
        }

        // ---- Add category
        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && 'add_category' === ( $_POST['sm_action'] ?? '' ) ) {
            check_admin_referer( 'sm_add_category' );
            $name        = SM_Helpers::post( 'name' );
            $description = SM_Helpers::post( 'description' );
            if ( '' === $name ) {
                self::redirect( 'stock-manager-categories', 'invalid' );
            }
            SM_DB::add_category( $name, $description );
            self::redirect( 'stock-manager-categories', 'category_added' );
        }

        // ---- Delete category
        if ( isset( $_GET['action'], $_GET['id'] ) && 'delete_category' === $_GET['action'] ) {
            $id = (int) $_GET['id'];
            check_admin_referer( 'sm_delete_category_' . $id );
            SM_DB::delete_category( $id );
            self::redirect( 'stock-manager-categories', 'category_deleted' );
        }

        // ---- Stock in
        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && 'stock_in' === ( $_POST['sm_action'] ?? '' ) ) {
            check_admin_referer( 'sm_stock_in' );
            $product_id = (int) SM_Helpers::post( 'product_id', '0' );
            $quantity   = (int) SM_Helpers::post( 'quantity', '0' );
            $reason     = SM_Helpers::post( 'reason', 'Stock in' );
            if ( $product_id <= 0 || $quantity <= 0 ) {
                self::redirect( 'stock-manager-stock-in', 'invalid' );
            }
            if ( SM_Helpers::stock_in( $product_id, $quantity, $reason ) ) {
                self::redirect( 'stock-manager-stock-in', 'stock_in' );
            }
            self::redirect( 'stock-manager-stock-in', 'error' );
        }

        // ---- Stock out
        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && 'stock_out' === ( $_POST['sm_action'] ?? '' ) ) {
            check_admin_referer( 'sm_stock_out' );
            $product_id = (int) SM_Helpers::post( 'product_id', '0' );
            $quantity   = (int) SM_Helpers::post( 'quantity', '0' );
            $reason     = SM_Helpers::post( 'reason', 'Stock out' );
            $product    = SM_DB::get_product( $product_id );

            if ( ! $product || $quantity <= 0 ) {
                self::redirect( 'stock-manager-stock-out', 'invalid' );
            }
            if ( $quantity > (int) $product->quantity ) {
                self::redirect( 'stock-manager-stock-out', 'insufficient' );
            }
            if ( SM_Helpers::stock_out( $product_id, $quantity, $reason ) ) {
                self::redirect( 'stock-manager-stock-out', 'stock_out' );
            }
            self::redirect( 'stock-manager-stock-out', 'error' );
        }
    }

    private static function redirect( $page, $msg = '', $args = array() ) {
        if ( $msg ) {
            $args['sm_msg'] = $msg;
        }
        wp_safe_redirect( SM_Helpers::admin_url_page( $page, $args ) );
        exit;
    }

    private static function notice() {
        if ( empty( $_GET['sm_msg'] ) ) {
            return;
        }
        $code     = sanitize_key( wp_unslash( $_GET['sm_msg'] ) );
        $messages = SM_Helpers::messages();
        if ( ! isset( $messages[ $code ] ) ) {
            return;
        }
        list( $type, $text ) = $messages[ $code ];
        $class               = ( 'success' === $type ) ? 'success' : 'error';
        echo '<div class="notice notice-' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
    }

    /* ------------------------------------------------------------
     * Dashboard
     * ------------------------------------------------------------ */

    public static function page_dashboard() {
        $stats     = SM_DB::get_stats();
        $movements = SM_DB::get_movements( 5 );
        $low       = SM_DB::get_low_stock();
        ?>
        <div class="wrap sm-admin">
            <h1>Stock Manager &mdash; Dashboard</h1>
            <?php self::notice(); ?>

            <div class="sm-stats">
                <div class="sm-stat sm-stat-blue"><span>Total products</span><strong><?php echo (int) $stats['total_products']; ?></strong></div>
                <div class="sm-stat sm-stat-cyan"><span>Stock value</span><strong><?php echo esc_html( SM_Helpers::format_price( $stats['total_value'] ) ); ?></strong></div>
                <div class="sm-stat sm-stat-orange"><span>Low stock</span><strong><?php echo (int) $stats['low_stock']; ?></strong></div>
                <div class="sm-stat sm-stat-red"><span>Out of stock</span><strong><?php echo (int) $stats['out_of_stock']; ?></strong></div>
            </div>

            <div class="sm-columns">
                <div class="sm-panel">
                    <h2>
                        Recent movements
                        <a class="page-title-action" href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-movements' ) ); ?>">View all</a>
                    </h2>
                    <table class="widefat striped">
                        <thead>
                            <tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Reason</th></tr>
                        </thead>
                        <tbody>
                        <?php if ( empty( $movements ) ) : ?>
                            <tr><td colspan="5">No movements recorded.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $movements as $m ) : ?>
                                <tr>
                                    <td><?php echo esc_html( SM_Helpers::format_date( $m->movement_date ) ); ?></td>
                                    <td><?php echo esc_html( $m->product_name ); ?></td>
                                    <td><span class="sm-badge <?php echo 'in' === $m->type ? 'sm-badge-green' : 'sm-badge-red'; ?>"><?php echo 'in' === $m->type ? 'In' : 'Out'; ?></span></td>
                                    <td><?php echo 'in' === $m->type ? '+' : '-'; ?><?php echo (int) $m->quantity; ?></td>
                                    <td><?php echo esc_html( $m->reason ?: '-' ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="sm-panel">
                    <h2>Low stock alerts</h2>
                    <?php if ( empty( $low ) ) : ?>
                        <p>No alerts. All good!</p>
                    <?php else : ?>
                        <ul class="sm-alert-list">
                            <?php foreach ( $low as $a ) : ?>
                                <li>
                                    <span><?php echo esc_html( $a->reference . ' - ' . $a->name ); ?><br><small>Stock: <?php echo (int) $a->quantity; ?> / min: <?php echo (int) $a->min_stock; ?></small></span>
                                    <a class="button button-small" href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-product-new', array( 'id' => (int) $a->id ) ) ); ?>">Restock</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Products list
     * ------------------------------------------------------------ */

    public static function page_products() {
        $search     = SM_Helpers::get( 's' );
        $category   = (int) SM_Helpers::get( 'category', '0' );
        $products   = SM_DB::get_products( $search, $category );
        $categories = SM_DB::get_categories();
        ?>
        <div class="wrap sm-admin">
            <h1 class="wp-heading-inline">Products</h1>
            <a href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-product-new' ) ); ?>" class="page-title-action">Add New</a>
            <hr class="wp-header-end">
            <?php self::notice(); ?>

            <form method="get" class="sm-filters">
                <input type="hidden" name="page" value="stock-manager-products">
                <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Reference or name...">
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach ( $categories as $c ) : ?>
                        <option value="<?php echo (int) $c->id; ?>" <?php selected( $category, (int) $c->id ); ?>><?php echo esc_html( $c->name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button">Filter</button>
                <a class="button" href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-products' ) ); ?>">Reset</a>
            </form>

            <table class="widefat striped sm-table">
                <thead>
                    <tr>
                        <th>Reference</th><th>Product</th><th>Category</th><th>Stock</th>
                        <th>Unit price</th><th>Total value</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( empty( $products ) ) : ?>
                    <tr><td colspan="7">No products found.</td></tr>
                <?php else : ?>
                    <?php foreach ( $products as $p ) : ?>
                        <?php
                        $out = 0 === (int) $p->quantity;
                        $low = (int) $p->quantity <= (int) $p->min_stock;
                        $row = $out ? 'sm-row-out' : ( $low ? 'sm-row-low' : '' );
                        ?>
                        <tr class="<?php echo esc_attr( $row ); ?>">
                            <td><?php echo esc_html( $p->reference ); ?></td>
                            <td>
                                <strong><?php echo esc_html( $p->name ); ?></strong>
                                <?php if ( $p->description ) : ?><br><small><?php echo esc_html( $p->description ); ?></small><?php endif; ?>
                            </td>
                            <td><?php echo esc_html( $p->category_name ?: '-' ); ?></td>
                            <td><span class="sm-badge <?php echo $out ? 'sm-badge-red' : ( $low ? 'sm-badge-orange' : 'sm-badge-green' ); ?>"><?php echo (int) $p->quantity; ?></span></td>
                            <td><?php echo esc_html( SM_Helpers::format_price( $p->unit_price ) ); ?></td>
                            <td><?php echo esc_html( SM_Helpers::format_price( (float) $p->quantity * (float) $p->unit_price ) ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-product-new', array( 'id' => (int) $p->id ) ) ); ?>">Edit</a> |
                                <a class="sm-link-danger" href="<?php echo esc_url( wp_nonce_url( SM_Helpers::admin_url_page( 'stock-manager-products', array( 'action' => 'delete_product', 'id' => (int) $p->id ) ), 'sm_delete_product_' . (int) $p->id ) ); ?>" onclick="return confirm('Delete this product?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Add / Edit product form
     * ------------------------------------------------------------ */

    public static function page_product_form() {
        $id        = (int) SM_Helpers::get( 'id', '0' );
        $product   = $id > 0 ? SM_DB::get_product( $id ) : null;
        $is_edit   = (bool) $product;
        $categories = SM_DB::get_categories();
        ?>
        <div class="wrap sm-admin">
            <h1><?php echo $is_edit ? 'Edit Product' : 'Add Product'; ?></h1>
            <?php self::notice(); ?>

            <?php if ( $id > 0 && ! $product ) : ?>
                <div class="notice notice-error"><p>Product not found.</p></div>
            <?php else : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=stock-manager-product-new' ) ); ?>" class="sm-form">
                    <?php wp_nonce_field( 'sm_save_product' ); ?>
                    <input type="hidden" name="sm_action" value="save_product">
                    <input type="hidden" name="product_id" value="<?php echo (int) $id; ?>">

                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="reference">Reference *</label></th>
                            <td><input name="reference" id="reference" type="text" class="regular-text" required value="<?php echo esc_attr( $product->reference ?? '' ); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="name">Product name *</label></th>
                            <td><input name="name" id="name" type="text" class="regular-text" required value="<?php echo esc_attr( $product->name ?? '' ); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="category_id">Category</label></th>
                            <td>
                                <select name="category_id" id="category_id">
                                    <option value="">None</option>
                                    <?php foreach ( $categories as $c ) : ?>
                                        <option value="<?php echo (int) $c->id; ?>" <?php selected( (int) ( $product->category_id ?? 0 ), (int) $c->id ); ?>><?php echo esc_html( $c->name ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="description">Description</label></th>
                            <td><textarea name="description" id="description" rows="3" class="large-text"><?php echo esc_textarea( $product->description ?? '' ); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><label for="quantity">Quantity</label></th>
                            <td><input name="quantity" id="quantity" type="number" min="0" value="<?php echo (int) ( $product->quantity ?? 0 ); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="min_stock">Min. stock</label></th>
                            <td><input name="min_stock" id="min_stock" type="number" min="0" value="<?php echo (int) ( $product->min_stock ?? 5 ); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="unit_price">Unit price (DA)</label></th>
                            <td><input name="unit_price" id="unit_price" type="text" value="<?php echo esc_attr( number_format( (float) ( $product->unit_price ?? 0 ), 2, '.', '' ) ); ?>"></td>
                        </tr>
                    </table>

                    <?php submit_button( $is_edit ? 'Save changes' : 'Add product' ); ?>
                    <a class="button" href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-products' ) ); ?>">Cancel</a>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Categories
     * ------------------------------------------------------------ */

    public static function page_categories() {
        $categories = SM_DB::get_categories();
        ?>
        <div class="wrap sm-admin">
            <h1 class="wp-heading-inline">Categories</h1>
            <hr class="wp-header-end">
            <?php self::notice(); ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=stock-manager-categories' ) ); ?>" class="sm-inline-form">
                <?php wp_nonce_field( 'sm_add_category' ); ?>
                <input type="hidden" name="sm_action" value="add_category">
                <input type="text" name="name" placeholder="Category name" required>
                <input type="text" name="description" placeholder="Description">
                <button class="button button-primary">Add category</button>
            </form>

            <table class="widefat striped sm-table">
                <thead>
                    <tr><th>Name</th><th>Description</th><th># Products</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ( empty( $categories ) ) : ?>
                    <tr><td colspan="4">No categories.</td></tr>
                <?php else : ?>
                    <?php foreach ( $categories as $c ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $c->name ); ?></strong></td>
                            <td><?php echo esc_html( $c->description ?: '-' ); ?></td>
                            <td><?php echo (int) $c->product_count; ?></td>
                            <td>
                                <a class="sm-link-danger" href="<?php echo esc_url( wp_nonce_url( SM_Helpers::admin_url_page( 'stock-manager-categories', array( 'action' => 'delete_category', 'id' => (int) $c->id ) ), 'sm_delete_category_' . (int) $c->id ) ); ?>" onclick="return confirm('Delete this category? Products will be kept without category.');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Movements
     * ------------------------------------------------------------ */

    public static function page_movements() {
        $movements = SM_DB::get_movements();
        ?>
        <div class="wrap sm-admin">
            <h1>Stock Movements</h1>
            <table class="widefat striped sm-table">
                <thead>
                    <tr><th>Date</th><th>Reference</th><th>Product</th><th>Type</th><th>Quantity</th><th>Reason</th><th>User</th></tr>
                </thead>
                <tbody>
                <?php if ( empty( $movements ) ) : ?>
                    <tr><td colspan="7">No movements recorded.</td></tr>
                <?php else : ?>
                    <?php foreach ( $movements as $m ) : ?>
                        <tr>
                            <td><?php echo esc_html( SM_Helpers::format_date( $m->movement_date ) ); ?></td>
                            <td><?php echo esc_html( $m->reference ); ?></td>
                            <td><?php echo esc_html( $m->product_name ); ?></td>
                            <td><span class="sm-badge <?php echo 'in' === $m->type ? 'sm-badge-green' : 'sm-badge-red'; ?>"><?php echo 'in' === $m->type ? 'In' : 'Out'; ?></span></td>
                            <td class="<?php echo 'in' === $m->type ? 'sm-text-green' : 'sm-text-red'; ?>"><strong><?php echo 'in' === $m->type ? '+' : '-'; ?><?php echo (int) $m->quantity; ?></strong></td>
                            <td><?php echo esc_html( $m->reason ?: '-' ); ?></td>
                            <td><?php echo esc_html( $m->user ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Alerts
     * ------------------------------------------------------------ */

    public static function page_alerts() {
        $low       = SM_DB::get_low_stock();
        $out       = SM_DB::get_out_of_stock();
        ?>
        <div class="wrap sm-admin">
            <h1>Stock Alerts</h1>
            <div class="sm-columns">
                <div class="sm-panel sm-panel-warning">
                    <h2>Low stock (<?php echo count( $low ); ?>)</h2>
                    <?php if ( empty( $low ) ) : ?>
                        <p>No products with low stock.</p>
                    <?php else : ?>
                        <table class="widefat striped">
                            <thead><tr><th>Product</th><th>Stock</th><th>Minimum</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php foreach ( $low as $p ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $p->reference . ' - ' . $p->name ); ?></td>
                                    <td><strong><?php echo (int) $p->quantity; ?></strong></td>
                                    <td><?php echo (int) $p->min_stock; ?></td>
                                    <td><a class="button button-small" href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-product-new', array( 'id' => (int) $p->id ) ) ); ?>">Restock</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <div class="sm-panel sm-panel-danger">
                    <h2>Out of stock (<?php echo count( $out ); ?>)</h2>
                    <?php if ( empty( $out ) ) : ?>
                        <p>No products out of stock.</p>
                    <?php else : ?>
                        <table class="widefat striped">
                            <thead><tr><th>Product</th><th>Stock</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php foreach ( $out as $p ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $p->reference . ' - ' . $p->name ); ?></td>
                                    <td><strong class="sm-text-red">0</strong></td>
                                    <td><a class="button button-small" href="<?php echo esc_url( SM_Helpers::admin_url_page( 'stock-manager-stock-in' ) ); ?>">Stock In</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Stock In
     * ------------------------------------------------------------ */

    public static function page_stock_in() {
        $products = SM_DB::get_products();
        ?>
        <div class="wrap sm-admin">
            <h1>Stock In</h1>
            <?php self::notice(); ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=stock-manager-stock-in' ) ); ?>" class="sm-form">
                <?php wp_nonce_field( 'sm_stock_in' ); ?>
                <input type="hidden" name="sm_action" value="stock_in">
                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="product_id">Product *</label></th>
                        <td>
                            <select name="product_id" id="product_id" required>
                                <option value="">Select...</option>
                                <?php foreach ( $products as $p ) : ?>
                                    <option value="<?php echo (int) $p->id; ?>"><?php echo esc_html( $p->reference . ' - ' . $p->name . ' (stock: ' . $p->quantity . ')' ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="quantity">Quantity *</label></th>
                        <td><input name="quantity" id="quantity" type="number" min="1" required></td>
                    </tr>
                    <tr>
                        <th><label for="reason">Reason</label></th>
                        <td><input name="reason" id="reason" type="text" class="regular-text" value="Stock in"></td>
                    </tr>
                </table>
                <?php submit_button( 'Record stock in' ); ?>
            </form>
        </div>
        <?php
    }

    /* ------------------------------------------------------------
     * Stock Out
     * ------------------------------------------------------------ */

    public static function page_stock_out() {
        $products = array_filter(
            SM_DB::get_products(),
            function ( $p ) {
                return (int) $p->quantity > 0;
            }
        );
        ?>
        <div class="wrap sm-admin">
            <h1>Stock Out</h1>
            <?php self::notice(); ?>
            <?php if ( empty( $products ) ) : ?>
                <div class="notice notice-warning"><p>No products available in stock.</p></div>
            <?php else : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=stock-manager-stock-out' ) ); ?>" class="sm-form">
                    <?php wp_nonce_field( 'sm_stock_out' ); ?>
                    <input type="hidden" name="sm_action" value="stock_out">
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="product_id">Product *</label></th>
                            <td>
                                <select name="product_id" id="product_id" required>
                                    <option value="">Select...</option>
                                    <?php foreach ( $products as $p ) : ?>
                                        <option value="<?php echo (int) $p->id; ?>"><?php echo esc_html( $p->reference . ' - ' . $p->name . ' (stock: ' . $p->quantity . ')' ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="quantity">Quantity *</label></th>
                            <td><input name="quantity" id="quantity" type="number" min="1" required></td>
                        </tr>
                        <tr>
                            <th><label for="reason">Reason</label></th>
                            <td><input name="reason" id="reason" type="text" class="regular-text" value="Stock out"></td>
                        </tr>
                    </table>
                    <?php submit_button( 'Record stock out' ); ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }
}
