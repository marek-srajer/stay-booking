<?php
/**
 * E-mails to guest and owner, built from the editable templates.
 */

defined( 'ABSPATH' ) || exit;

final class Stay_Booking_Mail {

	/** Replace {placeholders} in a template with the booking's values. */
	public static function fill( string $template, array $booking ): string {
		$unit = get_the_title( (int) $booking['unit_id'] );
		return strtr(
			$template,
			array(
				'{name}'      => $booking['name'],
				'{unit}'      => $unit,
				'{check_in}'  => mysql2date( get_option( 'date_format' ), $booking['check_in'] ),
				'{check_out}' => mysql2date( get_option( 'date_format' ), $booking['check_out'] ),
				'{guests}'    => (string) $booking['guests'],
				'{total}'     => stay_booking_money( (int) $booking['total'] ),
			)
		);
	}

	/** New request: "received" to the guest, notice to the owner. */
	public static function send_received( array $booking ): void {
		$unit = get_the_title( (int) $booking['unit_id'] );
		/* translators: %s: accommodation name */
		wp_mail( $booking['email'], sprintf( __( 'We received your request: %s', 'stay-booking' ), $unit ), self::fill( Stay_Booking_Settings::get( 'mail_received' ), $booking ) );

		$owner = Stay_Booking_Settings::get( 'owner_email' );
		if ( is_email( $owner ) ) {
			/* translators: 1: accommodation name, 2: guest name */
			wp_mail( $owner, sprintf( __( 'New booking request: %1$s, %2$s', 'stay-booking' ), $unit, wp_strip_all_tags( $booking['name'] ) ), self::fill( Stay_Booking_Settings::get( 'mail_owner' ), $booking ) );
		}
	}

	/** Status changed by the owner: tell the guest. */
	public static function send_status( array $booking, string $status ): void {
		$unit = get_the_title( (int) $booking['unit_id'] );
		if ( 'confirmed' === $status ) {
			/* translators: %s: accommodation name */
			$subject = sprintf( __( 'Booking confirmed: %s', 'stay-booking' ), $unit );
		} elseif ( 'cancelled' === $status ) {
			/* translators: %s: accommodation name */
			$subject = sprintf( __( 'Booking cancelled: %s', 'stay-booking' ), $unit );
		} else {
			return;
		}
		wp_mail( $booking['email'], $subject, self::fill( Stay_Booking_Settings::get( 'mail_' . $status ), $booking ) );
	}
}
