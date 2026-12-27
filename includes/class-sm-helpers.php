<?php
/**
 * Shared helpers for the Stock Manager plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SM_Helpers {

    /**
     * Current WordPress user login (falls back to "admin").
     */
    public static function current_user_name() {
        $user = wp_get_current_user();
        return ( $user && $user->exists() ) ? $user->user_login : 'admin';
    }

    public static function format_price( $value ) {
        return number_format( (float) $value, 2, '.', ',' ) . ' DA';
    }

    public static function format_date( $value ) {
        if ( empty( $value ) ) {
            return '-';
        }
        return date( 'd/m/Y H:i', strtotime( $value ) );
    }

    /**
     * Sanitized POST value as text.
     */
    public static function post( $key, $default = '' ) {
        return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default;
    }

    /**
     * Sanitized GET value as text.
     */
    public static function get( $key, $default = '' ) {
        return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default;
    }

    /**
     * Transactional stock-in: increase quantity + log movement.
     */
    public static function stock_in( $product_id, $quantity, $reason ) {
        global $wpdb;
        $product_id = (int) $product_id;
        $quantity   = (int) $quantity;

        if ( $product_id <= 0 || $quantity <= 0 ) {
            return false;
        }
        if ( ! SM_DB::get_product( $product_id ) ) {
            return false;
        }

        $table = SM_DB::products_table();
        $wpdb->query( 'START TRANSACTION' );

        $updated = $wpdb->query(
            $wpdb->prepare( "UPDATE {$table} SET quantity = quantity + %d WHERE id = %d", $quantity, $product_id )
        );
        $moved = SM_DB::add_movement( $product_id, 'in', $quantity, $reason, self::current_user_name() );

        if ( false === $updated || ! $moved ) {
            $wpdb->query( 'ROLLBACK' );
            return false;
        }

        $wpdb->query( 'COMMIT' );
        return true;
    }

    /**
     * Transactional stock-out: checks available stock, decrease quantity + log movement.
     */
    public static function stock_out( $product_id, $quantity, $reason ) {
        global $wpdb;
        $product_id = (int) $product_id;
        $quantity   = (int) $quantity;

        if ( $product_id <= 0 || $quantity <= 0 ) {
            return false;
        }

        $product = SM_DB::get_product( $product_id );
        if ( ! $product || $quantity > (int) $product->quantity ) {
            return false;
        }

        $table = SM_DB::products_table();
        $wpdb->query( 'START TRANSACTION' );

        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET quantity = quantity - %d WHERE id = %d AND quantity >= %d",
                $quantity,
                $product_id,
                $quantity
            )
        );

        if ( ! $updated ) {
            $wpdb->query( 'ROLLBACK' );
            return false;
        }

        $moved = SM_DB::add_movement( $product_id, 'out', $quantity, $reason, self::current_user_name() );

        if ( ! $moved ) {
            $wpdb->query( 'ROLLBACK' );
            return false;
        }

        $wpdb->query( 'COMMIT' );
        return true;
    }

    /**
     * Read a product from POST data.
     */
    public static function product_from_post() {
        return array(
            'category_id' => ( '' !== self::post( 'category_id' ) ) ? (int) self::post( 'category_id' ) : null,
            'reference'   => self::post( 'reference' ),
            'name'        => self::post( 'name' ),
            'description' => self::post( 'description' ),
            'quantity'    => (int) self::post( 'quantity', '0' ),
            'min_stock'   => (int) self::post( 'min_stock', '5' ),
            'unit_price'  => (float) str_replace( ',', '.', self::post( 'unit_price', '0' ) ),
        );
    }

    /**
     * Human-readable flash messages shared by admin and front-end.
     */
    /**
     * URL of a WordPress page created at plugin activation (by slug).
     */
    public static function page_url( $slug ) {
        $page = get_page_by_path( $slug );
        if ( $page ) {
            return get_permalink( $page->ID );
        }
        return home_url( '/' . $slug . '/' );
    }

    /**
     * URL of a Stock Manager admin page.
     */
    public static function admin_url_page( $page, $args = array() ) {
        return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
    }

    public static function messages() {
        return array(
            'product_added'     => array( 'success', 'Product added successfully.' ),
            'product_updated'   => array( 'success', 'Product updated successfully.' ),
            'product_deleted'   => array( 'success', 'Product deleted successfully.' ),
            'category_added'    => array( 'success', 'Category added.' ),
            'category_deleted'  => array( 'success', 'Category deleted.' ),
            'stock_in'          => array( 'success', 'Stock in recorded.' ),
            'stock_out'         => array( 'success', 'Stock out recorded.' ),
            'invalid'           => array( 'danger', 'Please fill in all required fields.' ),
            'duplicate'         => array( 'danger', 'This reference already exists.' ),
            'insufficient'      => array( 'danger', 'Insufficient stock.' ),
            'error'             => array( 'danger', 'An error occurred. Please try again.' ),
        );
    }
}
