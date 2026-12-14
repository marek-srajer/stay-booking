<?php
/**
 * Pure booking logic: dates, overlaps, price, validation.
 * No WordPress functions on purpose, so tests/run.php can load it alone.
 */

final class Stay_Booking_Calc {

	public const MAX_NIGHTS = 30;

	/** Statuses that occupy a unit. */
	public const ACTIVE = array( 'pending', 'confirmed' );

	/** Parse a strict Y-m-d date, or return null. */
	public static function parse_date( string $date ): ?DateTimeImmutable {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$errors = DateTimeImmutable::getLastErrors();
		if ( ! $parsed || ( $errors && ( $errors['warning_count'] || $errors['error_count'] ) ) ) {
			return null;
		}
		return $parsed;
	}

	/** Number of nights between two valid dates (negative or zero when out is not after in). */
	public static function nights( string $check_in, string $check_out ): int {
		$in  = self::parse_date( $check_in );
		$out = self::parse_date( $check_out );
		if ( ! $in || ! $out ) {
			return 0;
		}
		return (int) $in->diff( $out )->format( '%r%a' );
	}

	public static function total( int $price_per_night, int $nights ): int {
		return max( 0, $price_per_night ) * max( 0, $nights );
	}

	/** Two stays overlap when each arrives before the other leaves; the departure day itself is free. */
	public static function overlaps( string $a_in, string $a_out, string $b_in, string $b_out ): bool {
		return $a_in < $b_out && $b_in < $a_out;
	}

	/**
	 * How many of the given bookings (each with check_in, check_out, status)
	 * occupy the unit during the requested stay.
	 */
	public static function count_overlaps( array $bookings, string $check_in, string $check_out ): int {
		$count = 0;
		foreach ( $bookings as $booking ) {
			if ( in_array( $booking['status'], self::ACTIVE, true )
				&& self::overlaps( $booking['check_in'], $booking['check_out'], $check_in, $check_out ) ) {
				++$count;
			}
		}
		return $count;
	}

	public static function is_available( int $booked, int $stock ): bool {
		return $booked < $stock;
	}

	/**
	 * Validate a request. Returns error codes keyed by field; an empty array means valid.
	 *
	 * @param string $today  Y-m-d in the site's time zone.
	 * @param int    $booked Active bookings overlapping the stay (see count_overlaps()).
	 */
	public static function validate( string $check_in, string $check_out, int $guests, int $max_guests, int $stock, int $booked, string $today ): array {
		$errors = array();
		$in     = self::parse_date( $check_in );
		$out    = self::parse_date( $check_out );

		if ( ! $in || ! $out ) {
			$errors['dates'] = 'dates_invalid';
		} elseif ( $check_in < $today ) {
			$errors['dates'] = 'past';
		} elseif ( $check_out <= $check_in ) {
			$errors['dates'] = 'order';
		} elseif ( self::nights( $check_in, $check_out ) > self::MAX_NIGHTS ) {
			$errors['dates'] = 'too_long';
		}

		if ( $guests < 1 || $guests > $max_guests ) {
			$errors['guests'] = 'guests';
		}

		if ( ! isset( $errors['dates'] ) && ! self::is_available( $booked, $stock ) ) {
			$errors['dates'] = 'full';
		}

		return $errors;
	}
}
