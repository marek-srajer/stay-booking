<?php
/**
 * Plugin Name:       Stay Booking
 * Description:       Accommodation booking requests for campgrounds and small stays: units, availability check, booking form, admin list and e-mails.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Marek Šrajer
 * Author URI:        https://mareksrajer.cz/en/
 * License:           GPL-2.0-or-later
 * Text Domain:       stay-booking
 */

defined( 'ABSPATH' ) || exit;

define( 'STAY_BOOKING_VERSION', '1.0.0' );
define( 'STAY_BOOKING_DIR', plugin_dir_path( __FILE__ ) );
define( 'STAY_BOOKING_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'calc', 'db', 'settings', 'mail', 'units', 'form', 'admin' ) as $stay_booking_file ) {
	require_once STAY_BOOKING_DIR . "includes/class-stay-booking-{$stay_booking_file}.php";
}

register_activation_hook( __FILE__, array( 'Stay_Booking_DB', 'install' ) );

add_action(
	'plugins_loaded',
	static function () {
		// Create or upgrade the table when the plugin files were updated without re-activation.
		if ( get_option( 'stay_booking_db_version' ) !== STAY_BOOKING_VERSION ) {
			Stay_Booking_DB::install();
		}
		Stay_Booking_Units::init();
		Stay_Booking_Settings::init();
		Stay_Booking_Form::init();
		if ( is_admin() ) {
			Stay_Booking_Admin::init();
		}
	}
);

/**
 * Format a whole-number amount with the configured currency, e.g. "AUD 1,260".
 */
function stay_booking_money( int $amount ): string {
	return Stay_Booking_Settings::get( 'currency' ) . ' ' . number_format_i18n( $amount );
}
