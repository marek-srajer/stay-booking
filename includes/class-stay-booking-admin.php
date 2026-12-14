<?php
/**
 * Admin: Bookings menu with a pending bubble, list, detail view, status actions and settings page.
 */

defined( 'ABSPATH' ) || exit;

final class Stay_Booking_Admin {

	private const CAP = 'manage_options';
	private static string $list_hook = '';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function menu(): void {
		$pending = Stay_Booking_DB::pending_count();
		$bubble  = $pending ? ' <span class="awaiting-mod count-' . $pending . '"><span class="pending-count">' . number_format_i18n( $pending ) . '</span></span>' : '';

		self::$list_hook = (string) add_menu_page( __( 'Bookings', 'stay-booking' ), __( 'Bookings', 'stay-booking' ) . $bubble, self::CAP, 'stay-booking', array( __CLASS__, 'page' ), 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'stay-booking', __( 'Booking settings', 'stay-booking' ), __( 'Settings', 'stay-booking' ), self::CAP, 'stay-booking-settings', array( __CLASS__, 'settings_page' ) );
		add_action( 'load-' . self::$list_hook, array( __CLASS__, 'handle_actions' ) );
	}

	/** Confirm/Cancel from a row link or from the bulk action, then redirect back. */
	public static function handle_actions(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$status = '';
		$ids    = array();

		if ( isset( $_GET['sb_action'], $_GET['booking'] ) ) { // Single row link.
			$status = 'confirm' === $_GET['sb_action'] ? 'confirmed' : ( 'cancel' === $_GET['sb_action'] ? 'cancelled' : '' );
			$ids    = array( absint( $_GET['booking'] ) );
			check_admin_referer( 'stay_booking_status_' . $ids[0] );
		} elseif ( isset( $_GET['booking_ids'] ) ) { // Bulk form.
			check_admin_referer( 'bulk-bookings' );
			$action = isset( $_GET['action'] ) && '-1' !== $_GET['action'] ? sanitize_key( wp_unslash( $_GET['action'] ) ) : sanitize_key( wp_unslash( $_GET['action2'] ?? '' ) );
			$status = 'bulk_confirm' === $action ? 'confirmed' : ( 'bulk_cancel' === $action ? 'cancelled' : '' );
			$ids    = array_map( 'absint', (array) wp_unslash( $_GET['booking_ids'] ) );
		}
		if ( ! $status || ! $ids ) {
			return;
		}

		$done = 0;
		foreach ( array_filter( $ids ) as $id ) {
			$booking = Stay_Booking_DB::get( $id );
			if ( $booking && Stay_Booking_DB::set_status( $id, $status ) ) {
				Stay_Booking_Mail::send_status( $booking, $status );
				++$done;
			}
		}
		$back = isset( $_GET['sb_action'] ) && isset( $_GET['sb_view'] ) ? array( 'page' => 'stay-booking', 'booking' => $ids[0] ) : array( 'page' => 'stay-booking' );
		wp_safe_redirect( add_query_arg( array( 'sb_msg' => $status, 'sb_n' => $done ), add_query_arg( $back, admin_url( 'admin.php' ) ) ) );
		exit;
	}

	public static function notice(): void {
		if ( ! isset( $_GET['page'], $_GET['sb_msg'] ) || 'stay-booking' !== $_GET['page'] ) {
			return;
		}
		$n = absint( $_GET['sb_n'] ?? 0 );
		$s = sanitize_key( wp_unslash( $_GET['sb_msg'] ) );
		/* translators: %s: number of bookings */
		$text = 'confirmed' === $s ? _n( '%s booking confirmed.', '%s bookings confirmed.', $n, 'stay-booking' ) : _n( '%s booking cancelled.', '%s bookings cancelled.', $n, 'stay-booking' );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( $text, number_format_i18n( $n ) ) ) . '</p></div>';
	}

	public static function page(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to view bookings.', 'stay-booking' ) );
		}
		if ( isset( $_GET['booking'] ) ) {
			self::detail( absint( $_GET['booking'] ) );
			return;
		}
		require_once STAY_BOOKING_DIR . 'includes/class-stay-booking-list-table.php';
		$table = new Stay_Booking_List_Table();
		$table->prepare_items();
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Bookings', 'stay-booking' ); ?></h1>
			<hr class="wp-header-end">
			<?php $table->views(); ?>
			<form method="get">
				<input type="hidden" name="page" value="stay-booking">
				<?php
				if ( isset( $_GET['status'] ) ) {
					echo '<input type="hidden" name="status" value="' . esc_attr( sanitize_key( wp_unslash( $_GET['status'] ) ) ) . '">';
				}
				$table->search_box( __( 'Search name or e-mail', 'stay-booking' ), 'sb-search' );
				$table->display();
				?>
			</form>
		</div>
		<?php
	}

	private static function detail( int $id ): void {
		$b = Stay_Booking_DB::get( $id );
		if ( ! $b ) {
			wp_die( esc_html__( 'Booking not found.', 'stay-booking' ) );
		}
		$list = admin_url( 'admin.php?page=stay-booking' );
		$rows = array(
			__( 'Status', 'stay-booking' )        => ucfirst( $b['status'] ),
			__( 'Accommodation', 'stay-booking' ) => get_the_title( (int) $b['unit_id'] ),
			__( 'Arrival', 'stay-booking' )       => mysql2date( get_option( 'date_format' ), $b['check_in'] ),
			__( 'Departure', 'stay-booking' )     => mysql2date( get_option( 'date_format' ), $b['check_out'] ),
			__( 'Nights', 'stay-booking' )        => (string) Stay_Booking_Calc::nights( $b['check_in'], $b['check_out'] ),
			__( 'Guests', 'stay-booking' )        => (string) $b['guests'],
			__( 'Total', 'stay-booking' )         => stay_booking_money( (int) $b['total'] ),
			__( 'Name', 'stay-booking' )          => $b['name'],
			__( 'E-mail', 'stay-booking' )        => $b['email'],
			__( 'Phone', 'stay-booking' )         => $b['phone'],
			__( 'Note', 'stay-booking' )          => $b['note'],
			__( 'Received', 'stay-booking' )      => mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $b['created_at'] ),
		);
		?>
		<div class="wrap">
			<h1><?php /* translators: %d: booking number */ echo esc_html( sprintf( __( 'Booking #%d', 'stay-booking' ), $id ) ); ?></h1>
			<table class="form-table" role="presentation">
				<?php foreach ( $rows as $label => $value ) : ?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo nl2br( esc_html( $value ) ); ?></td></tr>
				<?php endforeach; ?>
			</table>
			<p>
				<?php if ( 'confirmed' !== $b['status'] ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( self::action_url( $id, 'confirm', true ) ); ?>"><?php esc_html_e( 'Confirm', 'stay-booking' ); ?></a>
				<?php endif; ?>
				<?php if ( 'cancelled' !== $b['status'] ) : ?>
					<a class="button" href="<?php echo esc_url( self::action_url( $id, 'cancel', true ) ); ?>"><?php esc_html_e( 'Cancel booking', 'stay-booking' ); ?></a>
				<?php endif; ?>
				<a class="button-link" href="<?php echo esc_url( $list ); ?>"><?php esc_html_e( 'Back to bookings', 'stay-booking' ); ?></a>
			</p>
		</div>
		<?php
	}

	/** Nonce-protected link for a status change. */
	public static function action_url( int $id, string $action, bool $from_detail = false ): string {
		$args = array( 'page' => 'stay-booking', 'sb_action' => $action, 'booking' => $id );
		if ( $from_detail ) {
			$args['sb_view'] = 1;
		}
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin.php' ) ), 'stay_booking_status_' . $id );
	}

	public static function settings_page(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to change settings.', 'stay-booking' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Booking settings', 'stay-booking' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'stay_booking' );
				do_settings_sections( 'stay-booking-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
