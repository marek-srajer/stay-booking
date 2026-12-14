<?php
/**
 * Plugin settings (Settings API): owner e-mail, currency, e-mail texts.
 */

defined( 'ABSPATH' ) || exit;

final class Stay_Booking_Settings {

	public const OPTION = 'stay_booking_settings';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/** Default values; the e-mail texts use {name} {unit} {check_in} {check_out} {guests} {total}. */
	public static function defaults(): array {
		return array(
			'owner_email'    => get_option( 'admin_email' ),
			'currency'       => 'AUD',
			'mail_received'  => __( "Hello {name},\n\nThank you, we received your request for {unit}.\n\nArrival: {check_in}\nDeparture: {check_out}\nGuests: {guests}\nTotal: {total}\n\nThe request is not confirmed yet. We will write to you shortly. No payment is taken online.", 'stay-booking' ),
			'mail_owner'     => __( "New booking request.\n\nGuest: {name}\nAccommodation: {unit}\nArrival: {check_in}\nDeparture: {check_out}\nGuests: {guests}\nTotal: {total}\n\nOpen Bookings in the admin to confirm or cancel it.", 'stay-booking' ),
			'mail_confirmed' => __( "Hello {name},\n\nYour booking is confirmed.\n\n{unit}\nArrival: {check_in}\nDeparture: {check_out}\nGuests: {guests}\nTotal: {total}\n\nWe look forward to seeing you.", 'stay-booking' ),
			'mail_cancelled' => __( "Hello {name},\n\nYour booking for {unit} ({check_in} to {check_out}) was cancelled.\n\nIf this is a surprise, please reply to this message.", 'stay-booking' ),
		);
	}

	public static function get( string $key ): string {
		$saved    = get_option( self::OPTION, array() );
		$settings = array_merge( self::defaults(), is_array( $saved ) ? array_filter( $saved, 'strlen' ) : array() );
		return (string) ( $settings[ $key ] ?? '' );
	}

	public static function fields(): array {
		return array(
			'owner_email'    => array( __( 'Owner e-mail', 'stay-booking' ), 'email', __( 'New requests are sent here.', 'stay-booking' ) ),
			'currency'       => array( __( 'Currency', 'stay-booking' ), 'text', __( 'Shown next to prices, for example AUD or EUR.', 'stay-booking' ) ),
			'mail_received'  => array( __( 'Guest: request received', 'stay-booking' ), 'textarea', '' ),
			'mail_owner'     => array( __( 'Owner: new request', 'stay-booking' ), 'textarea', '' ),
			'mail_confirmed' => array( __( 'Guest: booking confirmed', 'stay-booking' ), 'textarea', '' ),
			'mail_cancelled' => array( __( 'Guest: booking cancelled', 'stay-booking' ), 'textarea', '' ),
		);
	}

	public static function register(): void {
		register_setting( 'stay_booking', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
		add_settings_section(
			'stay_booking_main',
			'',
			static function () {
				echo '<p>' . esc_html__( 'In the e-mail texts you can use {name}, {unit}, {check_in}, {check_out}, {guests} and {total}.', 'stay-booking' ) . '</p>';
			},
			'stay-booking-settings'
		);
		foreach ( self::fields() as $key => $field ) {
			add_settings_field( $key, $field[0], array( __CLASS__, 'render_field' ), 'stay-booking-settings', 'stay_booking_main', array( 'key' => $key, 'type' => $field[1], 'help' => $field[2], 'label_for' => 'sb-' . $key ) );
		}
	}

	public static function render_field( array $args ): void {
		$key   = $args['key'];
		$name  = self::OPTION . '[' . $key . ']';
		$value = self::get( $key );
		if ( 'textarea' === $args['type'] ) {
			printf( '<textarea id="sb-%1$s" name="%2$s" rows="9" class="large-text">%3$s</textarea>', esc_attr( $key ), esc_attr( $name ), esc_textarea( $value ) );
		} else {
			printf( '<input id="sb-%1$s" name="%2$s" type="%3$s" value="%4$s" class="regular-text">', esc_attr( $key ), esc_attr( $name ), esc_attr( $args['type'] ), esc_attr( $value ) );
		}
		if ( $args['help'] ) {
			echo '<p class="description">' . esc_html( $args['help'] ) . '</p>';
		}
	}

	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = array();
		foreach ( self::fields() as $key => $field ) {
			$raw = isset( $input[ $key ] ) ? (string) $input[ $key ] : ''; // options.php already unslashed the input.
			if ( 'email' === $field[1] ) {
				$clean[ $key ] = sanitize_email( $raw );
			} elseif ( 'textarea' === $field[1] ) {
				$clean[ $key ] = sanitize_textarea_field( $raw );
			} else {
				$clean[ $key ] = strtoupper( substr( sanitize_text_field( $raw ), 0, 8 ) );
			}
		}
		return $clean;
	}
}
