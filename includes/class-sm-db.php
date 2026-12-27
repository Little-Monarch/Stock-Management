<?php
/**
 * Database layer for the Stock Manager plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SM_DB {

    public static function categories_table() {
        global $wpdb;
        return $wpdb->prefix . 'sm_categories';
    }

    public static function products_table() {
        global $wpdb;
        return $wpdb->prefix . 'sm_products';
    }

    public static function movements_table() {
        global $wpdb;
        return $wpdb->prefix . 'sm_movements';
    }

    /* ------------------------------------------------------------
     * Categories
     * ------------------------------------------------------------ */

    public static function get_categories() {
        global $wpdb;
        $c = self::categories_table();
        $p = self::products_table();
        return $wpdb->get_results(
            "SELECT c.*, (SELECT COUNT(*) FROM {$p} p WHERE p.category_id = c.id) AS product_count
             FROM {$c} c
             ORDER BY c.name ASC"
        );
    }

    public static function get_category( $id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . self::categories_table() . ' WHERE id = %d', (int) $id )
        );
    }

    public static function add_category( $name, $description ) {
        global $wpdb;
        return $wpdb->insert(
            self::categories_table(),
            array(
                'name'        => $name,
                'description' => $description,
            ),
            array( '%s', '%s' )
        );
    }

    public static function delete_category( $id ) {
        global $wpdb;
        $id = (int) $id;
        $wpdb->query( $wpdb->prepare( 'UPDATE ' . self::products_table() . ' SET category_id = NULL WHERE category_id = %d', $id ) );
        return $wpdb->delete( self::categories_table(), array( 'id' => $id ), array( '%d' ) );
    }

    /* ------------------------------------------------------------
     * Products
     * ------------------------------------------------------------ */

    public static function get_products( $search = '', $category_id = 0 ) {
        global $wpdb;
        $p = self::products_table();
        $c = self::categories_table();

        $sql    = "SELECT p.*, c.name AS category_name
                   FROM {$p} p
                   LEFT JOIN {$c} c ON p.category_id = c.id
                   WHERE 1=1";
        $params = array();

        if ( $search !== '' ) {
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $sql     .= ' AND (p.reference LIKE %s OR p.name LIKE %s)';
            $params[] = $like;
            $params[] = $like;
        }

        if ( $category_id > 0 ) {
            $sql     .= ' AND p.category_id = %d';
            $params[] = (int) $category_id;
        }

        $sql .= ' ORDER BY p.name ASC';

        if ( ! empty( $params ) ) {
            $sql = $wpdb->prepare( $sql, $params );
        }

        return $wpdb->get_results( $sql );
    }

    public static function get_product( $id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . self::products_table() . ' WHERE id = %d', (int) $id )
        );
    }

    public static function add_product( $data ) {
        global $wpdb;
        return $wpdb->insert(
            self::products_table(),
            $data,
            array( '%d', '%s', '%s', '%s', '%d', '%d', '%f' )
        );
    }

    public static function update_product( $id, $data ) {
        global $wpdb;
        return $wpdb->update(
            self::products_table(),
            $data,
            array( 'id' => (int) $id ),
            array( '%d', '%s', '%s', '%s', '%d', '%d', '%f' ),
            array( '%d' )
        );
    }

    public static function delete_product( $id ) {
        global $wpdb;
        $id = (int) $id;
        $wpdb->delete( self::movements_table(), array( 'product_id' => $id ), array( '%d' ) );
        return $wpdb->delete( self::products_table(), array( 'id' => $id ), array( '%d' ) );
    }

    /* ------------------------------------------------------------
     * Movements
     * ------------------------------------------------------------ */

    public static function add_movement( $product_id, $type, $quantity, $reason, $user ) {
        global $wpdb;
        return $wpdb->insert(
            self::movements_table(),
            array(
                'product_id' => (int) $product_id,
                'type'       => in_array( $type, array( 'in', 'out' ), true ) ? $type : 'in',
                'quantity'   => (int) $quantity,
                'reason'     => $reason,
                'user'       => $user,
            ),
            array( '%d', '%s', '%d', '%s', '%s' )
        );
    }

    public static function get_movements( $limit = 0 ) {
        global $wpdb;
        $m = self::movements_table();
        $p = self::products_table();

        $sql = "SELECT m.*, p.reference, p.name AS product_name
                FROM {$m} m
                JOIN {$p} p ON m.product_id = p.id
                ORDER BY m.movement_date DESC, m.id DESC";

        if ( $limit > 0 ) {
            $sql .= $wpdb->prepare( ' LIMIT %d', (int) $limit );
        }

        return $wpdb->get_results( $sql );
    }

    /* ------------------------------------------------------------
     * Statistics / alerts
     * ------------------------------------------------------------ */

    public static function get_stats() {
        global $wpdb;
        $p = self::products_table();

        return array(
            'total_products' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}" ),
            'total_value'    => (float) $wpdb->get_var( "SELECT SUM(quantity * unit_price) FROM {$p}" ),
            'low_stock'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p} WHERE quantity <= min_stock AND quantity > 0" ),
            'out_of_stock'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p} WHERE quantity = 0" ),
        );
    }

    public static function get_low_stock() {
        global $wpdb;
        $p = self::products_table();
        $c = self::categories_table();

        return $wpdb->get_results(
            "SELECT p.*, c.name AS category_name
             FROM {$p} p
             LEFT JOIN {$c} c ON p.category_id = c.id
             WHERE p.quantity <= p.min_stock AND p.quantity > 0
             ORDER BY p.quantity ASC"
        );
    }

    public static function get_out_of_stock() {
        global $wpdb;
        $p = self::products_table();
        $c = self::categories_table();

        return $wpdb->get_results(
            "SELECT p.*, c.name AS category_name
             FROM {$p} p
             LEFT JOIN {$c} c ON p.category_id = c.id
             WHERE p.quantity = 0
             ORDER BY p.name ASC"
        );
    }
}
