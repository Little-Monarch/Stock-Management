<?php
/**
 * Front-end shortcodes and form handling for the Stock Manager plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SM_Shortcodes {

    public static function init() {
        add_shortcode( 'stock_manager_dashboard', array( __CLASS__, 'dashboard' ) );
        add_shortcode( 'stock_manager_products', array( __CLASS__, 'products' ) );
        add_shortcode( 'stock_manager_add_product', array( __CLASS__, 'add_product' ) );
        add_shortcode( 'stock_manager_categories', array( __CLASS__, 'categories' ) );
        add_shortcode( 'stock_manager_movements', array( __CLASS__, 'movements' ) );
        add_shortcode( 'stock_manager_alerts', array( __CLASS__, 'alerts' ) );
        add_shortcode( 'stock_manager_stock_in', array( __CLASS__, 'stock_in' ) );
        add_shortcode( 'stock_manager_stock_out', array( __CLASS__, 'stock_out' ) );

        add_action( 'admin_post_nopriv_sm_front_action', array( __CLASS__, 'handle_form' ) );
        add_action( 'admin_post_sm_front_action', array( __CLASS__, 'handle_form' ) );
    }

    /* ------------------------------------------------------------
     * Shared UI helpers
     * ------------------------------------------------------------ */

    private static function enqueue() {
        wp_enqueue_style( 'sm-front', SM_PLUGIN_URL . 'assets/css/sm.css', array(), SM_VERSION );
        wp_enqueue_script( 'sm-front', SM_PLUGIN_URL . 'assets/js/sm.js', array(), SM_VERSION, true );
    }

    private static function current_url() {
        $url = get_permalink();
        return $url ? $url : home_url( '/' );
    }

    private static function action_url( $task, $args = array(), $redirect_to = '' ) {
        $url = admin_url( 'admin-post.php' );
        $url = add_query_arg(
            array_merge(
                array(
                    'action'  => 'sm_front_action',
                    'sm_task' => $task,
                ),
                $args
            ),
            $url
        );

        if ( $redirect_to ) {
            $url = add_query_arg( 'redirect_to', $redirect_to, $url );
        }

        return wp_nonce_url( $url, 'sm_front_action' );
    }

    private static function nav( $current ) {
        $items = array(
            'dashboard'  => array( 'stock-dashboard', 'Dashboard' ),
            'products'   => array( 'stock-products', 'Products' ),
            'add'        => array( 'stock-add-product', 'Add a product' ),
            'movements'  => array( 'stock-movements', 'Movements' ),
            'alerts'     => array( 'stock-alerts', 'Alerts' ),
            'categories' => array( 'stock-categories', 'Categories' ),
            'stock_in'   => array( 'stock-in', 'Stock In' ),
            'stock_out'  => array( 'stock-out', 'Stock Out' ),
        );

        $html = '<nav class="sm-nav">';
        foreach ( $items as $key => $item ) {
            $active = ( $key === $current ) ? ' active' : '';
            $html  .= '<a class="sm-nav-item' . $active . '" href="' . esc_url( SM_Helpers::page_url( $item[0] ) ) . '">' . esc_html( $item[1] ) . '</a>';
        }
        $html .= '</nav>';

        return $html;
    }

    private static function flash() {
        if ( empty( $_GET['sm_msg'] ) ) {
            return '';
        }
        $code     = sanitize_key( wp_unslash( $_GET['sm_msg'] ) );
        $messages = SM_Helpers::messages();
        if ( ! isset( $messages[ $code ] ) ) {
            return '';
        }
        list( $type, $text ) = $messages[ $code ];
        $class               = ( 'success' === $type ) ? 'success' : 'danger';

        return '<div class="sm-alert sm-alert-' . esc_attr( $class ) . '">' . esc_html( $text ) . '</div>';
    }

    private static function stock_badge( $quantity, $min_stock ) {
        $quantity = (int) $quantity;
        $min_stock = (int) $min_stock;
        if ( 0 === $quantity ) {
            $class = 'red';
        } elseif ( $quantity <= $min_stock ) {
            $class = 'orange';
        } else {
            $class = 'green';
        }
        return '<span class="sm-badge sm-badge-' . $class . '">' . $quantity . '</span>';
    }

    /* ------------------------------------------------------------
     * Form handler (admin-post.php)
     * ------------------------------------------------------------ */

    public static function handle_form() {
        if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'sm_front_action' ) ) {
            wp_die( 'Security check failed.', 'Error', array( 'response' => 403 ) );
        }

        $task     = isset( $_REQUEST['sm_task'] ) ? sanitize_key( wp_unslash( $_REQUEST['sm_task'] ) ) : '';
        $redirect = '';

        if ( ! empty( $_REQUEST['redirect_to'] ) ) {
            $redirect = wp_validate_redirect( esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ), home_url( '/' ) );
        }
        if ( ! $redirect ) {
            $referer  = wp_get_referer();
            $redirect = $referer ? $referer : home_url( '/' );
        }

        global $wpdb;
        $products_table = SM_DB::products_table();
        $msg            = 'error';

        switch ( $task ) {
            case 'save_product':
                $id   = (int) ( $_POST['product_id'] ?? 0 );
                $data = SM_Helpers::product_from_post();

                if ( '' === $data['reference'] || '' === $data['name'] ) {
                    $msg = 'invalid';
                    break;
                }

                $duplicate = $wpdb->get_var(
                    $wpdb->prepare( "SELECT id FROM {$products_table} WHERE reference = %s AND id <> %d", $data['reference'], $id )
                );
                if ( $duplicate ) {
                    $msg = 'duplicate';
                    break;
                }

                if ( $id > 0 ) {
                    SM_DB::update_product( $id, $data );
                    $msg = 'product_updated';
                } else {
                    SM_DB::add_product( $data );
                    $new_id = (int) $wpdb->insert_id;
                    if ( $new_id && $data['quantity'] > 0 ) {
                        SM_DB::add_movement( $new_id, 'in', $data['quantity'], 'Initial stock', SM_Helpers::current_user_name() );
                    }
                    $msg = 'product_added';
                }

                $redirect = SM_Helpers::page_url( 'stock-products' );
                break;

            case 'delete_product':
                $id = (int) ( $_REQUEST['id'] ?? 0 );
                if ( $id > 0 ) {
                    SM_DB::delete_product( $id );
                    $msg = 'product_deleted';
                }
                break;

            case 'add_category':
                $name        = SM_Helpers::post( 'name' );
                $description = SM_Helpers::post( 'description' );
                if ( '' === $name ) {
                    $msg = 'invalid';
                    break;
                }
                SM_DB::add_category( $name, $description );
                $msg = 'category_added';
                break;

            case 'delete_category':
                $id = (int) ( $_REQUEST['id'] ?? 0 );
                if ( $id > 0 ) {
                    SM_DB::delete_category( $id );
                    $msg = 'category_deleted';
                }
                break;

            case 'stock_in':
                $product_id = (int) SM_Helpers::post( 'product_id', '0' );
                $quantity   = (int) SM_Helpers::post( 'quantity', '0' );
                $reason     = SM_Helpers::post( 'reason', 'Stock in' );
                if ( $product_id <= 0 || $quantity <= 0 ) {
                    $msg = 'invalid';
                    break;
                }
                $msg = SM_Helpers::stock_in( $product_id, $quantity, $reason ) ? 'stock_in' : 'error';
                break;

            case 'stock_out':
                $product_id = (int) SM_Helpers::post( 'product_id', '0' );
                $quantity   = (int) SM_Helpers::post( 'quantity', '0' );
                $reason     = SM_Helpers::post( 'reason', 'Stock out' );
                $product    = SM_DB::get_product( $product_id );
                if ( ! $product || $quantity <= 0 ) {
                    $msg = 'invalid';
                    break;
                }
                if ( $quantity > (int) $product->quantity ) {
                    $msg = 'insufficient';
                    break;
                }
                $msg = SM_Helpers::stock_out( $product_id, $quantity, $reason ) ? 'stock_out' : 'error';
                break;
        }

        $redirect = remove_query_arg( 'sm_msg', $redirect );
        $redirect = add_query_arg( 'sm_msg', $msg, $redirect );
        wp_safe_redirect( $redirect );
        exit;
    }

    /* ------------------------------------------------------------
     * [stock_manager_dashboard]
     * ------------------------------------------------------------ */

    public static function dashboard() {
        self::enqueue();

        $stats     = SM_DB::get_stats();
        $movements = SM_DB::get_movements( 5 );
        $alerts    = SM_DB::get_low_stock();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'dashboard' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-stats">
                <div class="sm-stat sm-stat-blue"><span>Total products</span><strong><?php echo (int) $stats['total_products']; ?></strong></div>
                <div class="sm-stat sm-stat-cyan"><span>Stock value</span><strong><?php echo esc_html( SM_Helpers::format_price( $stats['total_value'] ) ); ?></strong></div>
                <div class="sm-stat sm-stat-orange"><span>Low stock</span><strong><?php echo (int) $stats['low_stock']; ?></strong></div>
                <div class="sm-stat sm-stat-red"><span>Out of stock</span><strong><?php echo (int) $stats['out_of_stock']; ?></strong></div>
            </div>

            <div class="sm-grid-2">
                <div class="sm-card">
                    <div class="sm-card-header">
                        <h3>Recent movements</h3>
                        <a class="sm-btn sm-btn-outline sm-btn-sm" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-movements' ) ); ?>">View all</a>
                    </div>
                    <div class="sm-table-wrap">
                        <table class="sm-table">
                            <thead>
                                <tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Reason</th></tr>
                            </thead>
                            <tbody>
                            <?php if ( empty( $movements ) ) : ?>
                                <tr><td colspan="5" class="sm-empty">No movements recorded.</td></tr>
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
                </div>

                <div class="sm-card">
                    <div class="sm-card-header">
                        <h3>Low stock alerts</h3>
                    </div>
                    <?php if ( empty( $alerts ) ) : ?>
                        <p class="sm-empty">No alerts. All good!</p>
                    <?php else : ?>
                        <ul class="sm-alert-list">
                            <?php foreach ( $alerts as $a ) : ?>
                                <li>
                                    <span>
                                        <strong><?php echo esc_html( $a->name ); ?></strong><br>
                                        <small><?php echo esc_html( $a->reference ); ?> &middot; Stock: <?php echo (int) $a->quantity; ?> / min: <?php echo (int) $a->min_stock; ?></small>
                                    </span>
                                    <a class="sm-btn sm-btn-outline sm-btn-sm" href="<?php echo esc_url( add_query_arg( 'edit', (int) $a->id, SM_Helpers::page_url( 'stock-add-product' ) ) ); ?>">Restock</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_products]
     * ------------------------------------------------------------ */

    public static function products() {
        self::enqueue();

        $search     = SM_Helpers::get( 'sm_search' );
        $category   = (int) SM_Helpers::get( 'sm_category', '0' );
        $products   = SM_DB::get_products( $search, $category );
        $categories = SM_DB::get_categories();
        $page_url   = self::current_url();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'products' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-title-row">
                <h2>Product list</h2>
                <a class="sm-btn sm-btn-primary" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-add-product' ) ); ?>">+ New product</a>
            </div>

            <form method="get" action="<?php echo esc_url( $page_url ); ?>" class="sm-filters">
                <input type="search" name="sm_search" value="<?php echo esc_attr( $search ); ?>" placeholder="Reference or name...">
                <select name="sm_category">
                    <option value="">All categories</option>
                    <?php foreach ( $categories as $c ) : ?>
                        <option value="<?php echo (int) $c->id; ?>" <?php selected( $category, (int) $c->id ); ?>><?php echo esc_html( $c->name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="sm-btn sm-btn-outline" type="submit">Filter</button>
                <a class="sm-btn sm-btn-outline" href="<?php echo esc_url( $page_url ); ?>">Reset</a>
            </form>

            <div class="sm-card">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr>
                                <th>Reference</th><th>Product</th><th>Category</th><th>Stock</th>
                                <th>Unit price</th><th>Total value</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ( empty( $products ) ) : ?>
                            <tr><td colspan="7" class="sm-empty">No products found.</td></tr>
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
                                    <td><?php echo self::stock_badge( $p->quantity, $p->min_stock ); ?></td>
                                    <td><?php echo esc_html( SM_Helpers::format_price( $p->unit_price ) ); ?></td>
                                    <td><?php echo esc_html( SM_Helpers::format_price( (float) $p->quantity * (float) $p->unit_price ) ); ?></td>
                                    <td class="sm-actions">
                                        <a class="sm-btn sm-btn-outline sm-btn-sm" href="<?php echo esc_url( add_query_arg( 'edit', (int) $p->id, SM_Helpers::page_url( 'stock-add-product' ) ) ); ?>">Edit</a>
                                        <a class="sm-btn sm-btn-danger sm-btn-sm" href="<?php echo esc_url( self::action_url( 'delete_product', array( 'id' => (int) $p->id ), $page_url ) ); ?>" onclick="return confirm('Delete this product?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_add_product]  (add or edit with ?edit=ID)
     * ------------------------------------------------------------ */

    public static function add_product() {
        self::enqueue();

        $edit_id   = (int) SM_Helpers::get( 'edit', '0' );
        $product   = $edit_id > 0 ? SM_DB::get_product( $edit_id ) : null;
        $is_edit   = (bool) $product;
        $categories = SM_DB::get_categories();
        $redirect  = SM_Helpers::page_url( 'stock-products' );

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'add' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-card sm-form-card">
                <h2><?php echo $is_edit ? 'Edit product' : 'Add a product'; ?></h2>

                <?php if ( $edit_id > 0 && ! $product ) : ?>
                    <div class="sm-alert sm-alert-danger">Product not found.</div>
                <?php else : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sm-form">
                        <?php wp_nonce_field( 'sm_front_action' ); ?>
                        <input type="hidden" name="action" value="sm_front_action">
                        <input type="hidden" name="sm_task" value="save_product">
                        <input type="hidden" name="product_id" value="<?php echo (int) $edit_id; ?>">
                        <input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>">

                        <div class="sm-form-grid">
                            <label>
                                Reference *
                                <input type="text" name="reference" required value="<?php echo esc_attr( $product->reference ?? '' ); ?>">
                            </label>
                            <label>
                                Product name *
                                <input type="text" name="name" required value="<?php echo esc_attr( $product->name ?? '' ); ?>">
                            </label>
                            <label>
                                Category
                                <select name="category_id">
                                    <option value="">None</option>
                                    <?php foreach ( $categories as $c ) : ?>
                                        <option value="<?php echo (int) $c->id; ?>" <?php selected( (int) ( $product->category_id ?? 0 ), (int) $c->id ); ?>><?php echo esc_html( $c->name ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="sm-span-2">
                                Description
                                <textarea name="description" rows="2"><?php echo esc_textarea( $product->description ?? '' ); ?></textarea>
                            </label>
                            <label>
                                Quantity
                                <input type="number" name="quantity" min="0" value="<?php echo (int) ( $product->quantity ?? 0 ); ?>">
                            </label>
                            <label>
                                Min. stock
                                <input type="number" name="min_stock" min="0" value="<?php echo (int) ( $product->min_stock ?? 5 ); ?>">
                            </label>
                            <label>
                                Unit price (DA)
                                <input type="text" name="unit_price" value="<?php echo esc_attr( number_format( (float) ( $product->unit_price ?? 0 ), 2, '.', '' ) ); ?>">
                            </label>
                        </div>

                        <div class="sm-form-actions">
                            <button type="submit" class="sm-btn sm-btn-primary"><?php echo $is_edit ? 'Save changes' : 'Add product'; ?></button>
                            <a class="sm-btn sm-btn-outline" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-products' ) ); ?>">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_categories]
     * ------------------------------------------------------------ */

    public static function categories() {
        self::enqueue();

        $categories = SM_DB::get_categories();
        $page_url   = self::current_url();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'categories' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-card">
                <h2>Categories</h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sm-inline-form">
                    <?php wp_nonce_field( 'sm_front_action' ); ?>
                    <input type="hidden" name="action" value="sm_front_action">
                    <input type="hidden" name="sm_task" value="add_category">
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url( $page_url ); ?>">
                    <input type="text" name="name" placeholder="Category name" required>
                    <input type="text" name="description" placeholder="Description">
                    <button type="submit" class="sm-btn sm-btn-primary">Add category</button>
                </form>

                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr><th>Name</th><th>Description</th><th># Products</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                        <?php if ( empty( $categories ) ) : ?>
                            <tr><td colspan="4" class="sm-empty">No categories.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $categories as $c ) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $c->name ); ?></strong></td>
                                    <td><?php echo esc_html( $c->description ?: '-' ); ?></td>
                                    <td><?php echo (int) $c->product_count; ?></td>
                                    <td>
                                        <a class="sm-btn sm-btn-danger sm-btn-sm" href="<?php echo esc_url( self::action_url( 'delete_category', array( 'id' => (int) $c->id ), $page_url ) ); ?>" onclick="return confirm('Delete this category? Products will be kept without category.');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_movements]
     * ------------------------------------------------------------ */

    public static function movements() {
        self::enqueue();
        $movements = SM_DB::get_movements();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'movements' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-title-row">
                <h2>Movement history</h2>
                <a class="sm-btn sm-btn-outline" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-products' ) ); ?>">&larr; Back to products</a>
            </div>

            <div class="sm-card">
                <div class="sm-table-wrap">
                    <table class="sm-table">
                        <thead>
                            <tr><th>Date</th><th>Reference</th><th>Product</th><th>Type</th><th>Quantity</th><th>Reason</th><th>User</th></tr>
                        </thead>
                        <tbody>
                        <?php if ( empty( $movements ) ) : ?>
                            <tr><td colspan="7" class="sm-empty">No movements recorded.</td></tr>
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
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_alerts]
     * ------------------------------------------------------------ */

    public static function alerts() {
        self::enqueue();
        $low = SM_DB::get_low_stock();
        $out = SM_DB::get_out_of_stock();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'alerts' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-grid-2">
                <div class="sm-card sm-card-warning">
                    <h2>Low stock (<?php echo count( $low ); ?>)</h2>
                    <?php if ( empty( $low ) ) : ?>
                        <p class="sm-empty">No products with low stock.</p>
                    <?php else : ?>
                        <div class="sm-table-wrap">
                            <table class="sm-table">
                                <thead><tr><th>Product</th><th>Stock</th><th>Minimum</th><th>Action</th></tr></thead>
                                <tbody>
                                <?php foreach ( $low as $p ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $p->reference . ' - ' . $p->name ); ?></td>
                                        <td><strong><?php echo (int) $p->quantity; ?></strong></td>
                                        <td><?php echo (int) $p->min_stock; ?></td>
                                        <td><a class="sm-btn sm-btn-primary sm-btn-sm" href="<?php echo esc_url( add_query_arg( 'edit', (int) $p->id, SM_Helpers::page_url( 'stock-add-product' ) ) ); ?>">Restock</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sm-card sm-card-danger">
                    <h2>Out of stock (<?php echo count( $out ); ?>)</h2>
                    <?php if ( empty( $out ) ) : ?>
                        <p class="sm-empty">No products out of stock.</p>
                    <?php else : ?>
                        <div class="sm-table-wrap">
                            <table class="sm-table">
                                <thead><tr><th>Product</th><th>Stock</th><th>Action</th></tr></thead>
                                <tbody>
                                <?php foreach ( $out as $p ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $p->reference . ' - ' . $p->name ); ?></td>
                                        <td><strong class="sm-text-red">0</strong></td>
                                        <td><a class="sm-btn sm-btn-success sm-btn-sm" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-in' ) ); ?>">Stock In</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_stock_in]
     * ------------------------------------------------------------ */

    public static function stock_in() {
        self::enqueue();

        $products = SM_DB::get_products();
        $page_url = self::current_url();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'stock_in' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-card sm-form-card">
                <h2>Stock In</h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sm-form">
                    <?php wp_nonce_field( 'sm_front_action' ); ?>
                    <input type="hidden" name="action" value="sm_front_action">
                    <input type="hidden" name="sm_task" value="stock_in">
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url( $page_url ); ?>">

                    <div class="sm-form-grid">
                        <label class="sm-span-2">
                            Product *
                            <select name="product_id" required>
                                <option value="">Select...</option>
                                <?php foreach ( $products as $p ) : ?>
                                    <option value="<?php echo (int) $p->id; ?>"><?php echo esc_html( $p->reference . ' - ' . $p->name . ' (stock: ' . $p->quantity . ')' ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            Quantity *
                            <input type="number" name="quantity" min="1" required>
                        </label>
                        <label>
                            Reason
                            <input type="text" name="reason" value="Stock in">
                        </label>
                    </div>

                    <div class="sm-form-actions">
                        <button type="submit" class="sm-btn sm-btn-success">Save stock in</button>
                        <a class="sm-btn sm-btn-outline" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-movements' ) ); ?>">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------
     * [stock_manager_stock_out]
     * ------------------------------------------------------------ */

    public static function stock_out() {
        self::enqueue();

        $products = array_filter(
            SM_DB::get_products(),
            function ( $p ) {
                return (int) $p->quantity > 0;
            }
        );
        $page_url = self::current_url();

        ob_start();
        ?>
        <div class="sm-app">
            <?php echo self::nav( 'stock_out' ); ?>
            <?php echo self::flash(); ?>

            <div class="sm-card sm-form-card">
                <h2>Stock Out</h2>
                <?php if ( empty( $products ) ) : ?>
                    <div class="sm-alert sm-alert-danger">No products available in stock.</div>
                <?php else : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sm-form">
                        <?php wp_nonce_field( 'sm_front_action' ); ?>
                        <input type="hidden" name="action" value="sm_front_action">
                        <input type="hidden" name="sm_task" value="stock_out">
                        <input type="hidden" name="redirect_to" value="<?php echo esc_url( $page_url ); ?>">

                        <div class="sm-form-grid">
                            <label class="sm-span-2">
                                Product *
                                <select name="product_id" required data-sm-stock-select>
                                    <option value="">Select...</option>
                                    <?php foreach ( $products as $p ) : ?>
                                        <option value="<?php echo (int) $p->id; ?>" data-stock="<?php echo (int) $p->quantity; ?>"><?php echo esc_html( $p->reference . ' - ' . $p->name . ' (stock: ' . $p->quantity . ')' ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="sm-help" data-sm-stock-info></small>
                            </label>
                            <label>
                                Quantity *
                                <input type="number" name="quantity" min="1" required data-sm-qty>
                            </label>
                            <label>
                                Reason
                                <input type="text" name="reason" value="Stock out">
                            </label>
                        </div>

                        <div class="sm-form-actions">
                            <button type="submit" class="sm-btn sm-btn-danger">Save stock out</button>
                            <a class="sm-btn sm-btn-outline" href="<?php echo esc_url( SM_Helpers::page_url( 'stock-movements' ) ); ?>">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
