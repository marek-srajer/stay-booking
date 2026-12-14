<?php
/**
 * Removes the bookings table and the plugin settings.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'sb_bookings' ); // phpcs:ignore WordPress.DB.PreparedSQL
delete_option( 'stay_booking_settings' );
delete_option( 'stay_booking_db_version' );
