<?php
/**
 * Plain-PHP checks for the booking logic. Run: php tests/run.php
 */

require_once dirname( __DIR__ ) . '/includes/class-stay-booking-calc.php';

ini_set( 'zend.assertions', '1' );
ini_set( 'assert.exception', '1' );

$c = 'Stay_Booking_Calc';

// Nights and price.
assert( $c::nights( '2030-05-01', '2030-05-04' ) === 3 );
assert( $c::nights( '2030-12-30', '2031-01-02' ) === 3 ); // across a year.
assert( $c::nights( '2032-02-28', '2032-03-01' ) === 2 ); // leap year.
assert( $c::nights( '2030-05-04', '2030-05-01' ) === -3 );
assert( $c::nights( 'nonsense', '2030-05-01' ) === 0 );
assert( $c::total( 35, 3 ) === 105 );
assert( $c::total( 35, -2 ) === 0 );

// Date parsing is strict.
assert( $c::parse_date( '2030-02-30' ) === null );
assert( $c::parse_date( '' ) === null );

// Overlaps: back-to-back stays do not collide.
assert( $c::overlaps( '2030-05-01', '2030-05-04', '2030-05-03', '2030-05-06' ) );
assert( $c::overlaps( '2030-05-01', '2030-05-10', '2030-05-03', '2030-05-04' ) ); // contained.
assert( ! $c::overlaps( '2030-05-01', '2030-05-04', '2030-05-04', '2030-05-06' ) );
assert( ! $c::overlaps( '2030-05-04', '2030-05-06', '2030-05-01', '2030-05-04' ) );

// Counting skips cancelled bookings.
$bookings = array(
	array( 'check_in' => '2030-05-01', 'check_out' => '2030-05-05', 'status' => 'confirmed' ),
	array( 'check_in' => '2030-05-02', 'check_out' => '2030-05-06', 'status' => 'pending' ),
	array( 'check_in' => '2030-05-02', 'check_out' => '2030-05-06', 'status' => 'cancelled' ),
	array( 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'status' => 'confirmed' ),
);
assert( $c::count_overlaps( $bookings, '2030-05-03', '2030-05-04' ) === 2 );
assert( $c::count_overlaps( $bookings, '2030-05-05', '2030-05-08' ) === 1 );
assert( $c::count_overlaps( $bookings, '2030-05-12', '2030-05-14' ) === 0 );

// Stock: 2 units, 2 booked -> full; 3 units -> free.
assert( ! $c::is_available( 2, 2 ) );
assert( $c::is_available( 2, 3 ) );

// Validation.
$today = '2030-01-10';
$v     = static fn( $in, $out, $g = 2, $booked = 0 ) => $c::validate( $in, $out, $g, 4, 3, $booked, $today );
assert( $v( '2030-02-01', '2030-02-04' ) === array() );
assert( $v( '2030-01-10', '2030-01-11' ) === array() ); // today is allowed.
assert( $v( '2030-01-09', '2030-01-11' ) === array( 'dates' => 'past' ) );
assert( $v( '2030-02-04', '2030-02-04' ) === array( 'dates' => 'order' ) );
assert( $v( '2030-02-04', '2030-02-01' ) === array( 'dates' => 'order' ) );
assert( $v( '2030-02-01', '2030-03-03' ) === array() ); // 30 nights is allowed.
assert( $v( '2030-02-01', '2030-03-04' ) === array( 'dates' => 'too_long' ) ); // 31 is not.
assert( $v( '2030-02-01', 'x' ) === array( 'dates' => 'dates_invalid' ) );
assert( $v( '2030-02-01', '2030-02-03', 5 ) === array( 'guests' => 'guests' ) );
assert( $v( '2030-02-01', '2030-02-03', 0 ) === array( 'guests' => 'guests' ) );
assert( $v( '2030-02-01', '2030-02-03', 2, 3 ) === array( 'dates' => 'full' ) );
assert( $v( '2030-02-01', '2030-02-03', 2, 2 ) === array() );

echo "OK\n";
