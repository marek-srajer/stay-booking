<?php
/**
 * Bookings list: columns, status filter, search, sorting, row and bulk actions.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class Stay_Booking_List_Table extends WP_List_Table {

	private const PER_PAGE = 20;

	public function __construct() {
		parent::__construct( array( 'singular' => 'booking', 'plural' => 'bookings', 'ajax' => false ) );
	}

	public function get_columns(): array {
		return array(
			'cb'         => '<input type="checkbox">',
			'id'         => __( 'No.', 'stay-booking' ),
			'name'       => __( 'Guest', 'stay-booking' ),
			'unit'       => __( 'Accommodation', 'stay-booking' ),
			'check_in'   => __( 'Arrival', 'stay-booking' ),
			'check_out'  => __( 'Departure', 'stay-booking' ),
			'guests'     => __( 'Guests', 'stay-booking' ),
			'total'      => __( 'Total', 'stay-booking' ),
			'status'     => __( 'Status', 'stay-booking' ),
			'created_at' => __( 'Received', 'stay-booking' ),
		);
	}

	public function get_sortable_columns(): array {
		return array(
			'id'         => array( 'id', true ),
			'name'       => array( 'name', false ),
			'check_in'   => array( 'check_in', false ),
			'check_out'  => array( 'check_out', false ),
			'total'      => array( 'total', false ),
			'status'     => array( 'status', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	public function get_bulk_actions(): array {
		return array(
			'bulk_confirm' => __( 'Confirm', 'stay-booking' ),
			'bulk_cancel'  => __( 'Cancel', 'stay-booking' ),
		);
	}

	private function current_status(): string {
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		return in_array( $status, Stay_Booking_DB::STATUSES, true ) ? $status : '';
	}

	protected function get_views(): array {
		global $wpdb;
		$counts = array();
		foreach ( $wpdb->get_results( 'SELECT status, COUNT(*) AS n FROM ' . Stay_Booking_DB::table() . ' GROUP BY status', ARRAY_A ) as $row ) {
			$counts[ $row['status'] ] = (int) $row['n'];
		}
		$labels  = array( '' => __( 'All', 'stay-booking' ), 'pending' => __( 'Pending', 'stay-booking' ), 'confirmed' => __( 'Confirmed', 'stay-booking' ), 'cancelled' => __( 'Cancelled', 'stay-booking' ) );
		$current = $this->current_status();
		$views   = array();
		foreach ( $labels as $status => $label ) {
			$n            = '' === $status ? array_sum( $counts ) : ( $counts[ $status ] ?? 0 );
			$url          = add_query_arg( array( 'page' => 'stay-booking', 'status' => $status ?: false ), admin_url( 'admin.php' ) );
			$views[ $status ?: 'all' ] = sprintf( '<a href="%s"%s>%s <span class="count">(%d)</span></a>', esc_url( $url ), $current === $status ? ' class="current" aria-current="page"' : '', esc_html( $label ), $n );
		}
		return $views;
	}

	public function prepare_items(): void {
		global $wpdb;
		$table   = Stay_Booking_DB::table();
		$where   = array( '1=1' );
		$args    = array();
		$status  = $this->current_status();
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		if ( $status ) {
			$where[] = 'status = %s';
			$args[]  = $status;
		}
		if ( '' !== $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = '(name LIKE %s OR email LIKE %s)';
			array_push( $args, $like, $like );
		}
		$where_sql = implode( ' AND ', $where );

		$sortable = array_keys( $this->get_sortable_columns() );
		$orderby  = isset( $_GET['orderby'] ) && in_array( $_GET['orderby'], $sortable, true ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'created_at';
		$order    = isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) ? 'ASC' : 'DESC';
		$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) );

		$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}", $args ) : "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}" ); // phpcs:ignore WordPress.DB.PreparedSQL
		// $orderby and $order come from whitelists above.
		$sql         = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order}, id DESC LIMIT %d OFFSET %d";
		$this->items = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'name' );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => self::PER_PAGE ) );
	}

	protected function column_cb( $item ): string {
		return '<input type="checkbox" name="booking_ids[]" value="' . esc_attr( $item['id'] ) . '">';
	}

	protected function column_name( $item ): string {
		$id      = (int) $item['id'];
		$actions = array( 'view' => '<a href="' . esc_url( admin_url( 'admin.php?page=stay-booking&booking=' . $id ) ) . '">' . esc_html__( 'View', 'stay-booking' ) . '</a>' );
		if ( 'confirmed' !== $item['status'] ) {
			$actions['confirm'] = '<a href="' . esc_url( Stay_Booking_Admin::action_url( $id, 'confirm' ) ) . '">' . esc_html__( 'Confirm', 'stay-booking' ) . '</a>';
		}
		if ( 'cancelled' !== $item['status'] ) {
			$actions['cancel'] = '<a href="' . esc_url( Stay_Booking_Admin::action_url( $id, 'cancel' ) ) . '">' . esc_html__( 'Cancel', 'stay-booking' ) . '</a>';
		}
		return '<strong><a href="' . esc_url( admin_url( 'admin.php?page=stay-booking&booking=' . $id ) ) . '">' . esc_html( $item['name'] ) . '</a></strong><br>' . esc_html( $item['email'] ) . $this->row_actions( $actions );
	}

	protected function column_default( $item, $column_name ): string {
		switch ( $column_name ) {
			case 'id':
				return esc_html( '#' . $item['id'] );
			case 'unit':
				return esc_html( get_the_title( (int) $item['unit_id'] ) );
			case 'check_in':
			case 'check_out':
				return esc_html( mysql2date( get_option( 'date_format' ), $item[ $column_name ] ) );
			case 'total':
				return esc_html( stay_booking_money( (int) $item['total'] ) );
			case 'status':
				return esc_html( ucfirst( $item['status'] ) );
			case 'created_at':
				return esc_html( mysql2date( get_option( 'date_format' ), $item['created_at'] ) );
			default:
				return esc_html( (string) ( $item[ $column_name ] ?? '' ) );
		}
	}

	public function no_items(): void {
		esc_html_e( 'No bookings found.', 'stay-booking' );
	}
}
