<?php
/**
 * Public booking form: [stay_booking] shortcode, POST handling with redirect, thank-you summary.
 */

defined( 'ABSPATH' ) || exit;

final class Stay_Booking_Form {

	private static array $errors = array();
	private static array $old    = array();

	public static function init(): void {
		add_shortcode( 'stay_booking', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets(): void {
		$post = get_post();
		if ( ! $post || ! is_singular() || ( ! has_shortcode( $post->post_content, 'stay_booking' ) && Stay_Booking_Units::TYPE !== $post->post_type ) ) {
			return;
		}
		wp_enqueue_style( 'stay-booking', STAY_BOOKING_URL . 'assets/stay-booking.css', array(), STAY_BOOKING_VERSION );
		wp_enqueue_script( 'stay-booking', STAY_BOOKING_URL . 'assets/stay-booking.js', array(), STAY_BOOKING_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'stay-booking',
			'stayBooking',
			array(
				'currency'  => Stay_Booking_Settings::get( 'currency' ),
				'maxNights' => Stay_Booking_Calc::MAX_NIGHTS,
				'i18n'      => array(
					/* translators: 1: number of nights, 2: price per night, 3: total */
					'summary' => __( '%1$s night(s) × %2$s = %3$s', 'stay-booking' ),
					'order'   => self::message( 'order' ),
					'long'    => self::message( 'too_long' ),
					'guests'  => __( 'Too many guests for this accommodation.', 'stay-booking' ),
				),
			)
		);
	}

	private static function message( string $code, int $number = 0 ): string {
		switch ( $code ) {
			case 'dates_invalid':
				return __( 'Please choose valid arrival and departure dates.', 'stay-booking' );
			case 'past':
				return __( 'The arrival date cannot be in the past.', 'stay-booking' );
			case 'order':
				return __( 'The departure date must be after the arrival date.', 'stay-booking' );
			case 'too_long':
				/* translators: %d: number of nights */
				return sprintf( __( 'You can book at most %d nights at a time.', 'stay-booking' ), Stay_Booking_Calc::MAX_NIGHTS );
			case 'guests':
				/* translators: %d: maximum guests */
				return sprintf( __( 'This accommodation takes at most %d guests.', 'stay-booking' ), $number );
			case 'full':
				return __( 'Sorry, nothing is free on those dates. Please try other dates.', 'stay-booking' );
			case 'unit':
				return __( 'Please choose an accommodation.', 'stay-booking' );
			case 'name':
				return __( 'Please enter your name.', 'stay-booking' );
			case 'email':
				return __( 'Please enter a valid e-mail address.', 'stay-booking' );
			default:
				return __( 'Something went wrong. Please try again.', 'stay-booking' );
		}
	}

	private static function token( int $id ): string {
		return substr( hash_hmac( 'sha256', (string) $id, wp_salt( 'auth' ) ), 0, 20 );
	}

	/** Validate and store a POSTed request, then redirect to the thank-you page (post/redirect/get). */
	public static function handle_post(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['stay_booking_submit'] ) ) {
			return;
		}
		$back = get_permalink( get_queried_object_id() );
		if ( ! $back ) {
			return;
		}
		if ( ! isset( $_POST['stay_booking_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['stay_booking_nonce'] ) ), 'stay_booking_form' ) ) {
			self::$errors['form'] = __( 'The form expired. Please reload the page and try again.', 'stay-booking' );
			return;
		}
		// Honeypot: real visitors never see this field. Pretend success, store nothing.
		if ( ! empty( $_POST['sb_website'] ) ) {
			wp_safe_redirect( $back );
			exit;
		}

		$in = array(
			'unit_id'   => absint( wp_unslash( $_POST['unit_id'] ?? 0 ) ),
			'check_in'  => sanitize_text_field( wp_unslash( $_POST['check_in'] ?? '' ) ),
			'check_out' => sanitize_text_field( wp_unslash( $_POST['check_out'] ?? '' ) ),
			'guests'    => absint( wp_unslash( $_POST['guests'] ?? 0 ) ),
			'name'      => mb_substr( sanitize_text_field( wp_unslash( $_POST['sb_name'] ?? '' ) ), 0, 190 ),  // 'name' would clash with WordPress's public query var and give a 404.
			'email'     => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
			'phone'     => mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ), 0, 60 ),
			'note'      => mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 2000 ),
		);
		self::$old = $in;

		$unit = get_post( $in['unit_id'] );
		if ( ! $unit || Stay_Booking_Units::TYPE !== $unit->post_type || 'publish' !== $unit->post_status ) {
			self::$errors['unit'] = self::message( 'unit' );
			return;
		}
		$data = Stay_Booking_Units::data( $unit->ID );

		if ( '' === $in['name'] ) {
			self::$errors['name'] = self::message( 'name' );
		}
		if ( ! is_email( $in['email'] ) ) {
			self::$errors['email'] = self::message( 'email' );
		}

		$booked = 0;
		if ( Stay_Booking_Calc::parse_date( $in['check_in'] ) && Stay_Booking_Calc::parse_date( $in['check_out'] ) ) {
			$booked = Stay_Booking_DB::count_overlapping( $unit->ID, $in['check_in'], $in['check_out'] );
		}
		$codes = Stay_Booking_Calc::validate( $in['check_in'], $in['check_out'], $in['guests'], $data['max_guests'], $data['stock'], $booked, wp_date( 'Y-m-d' ) );
		foreach ( $codes as $field => $code ) {
			self::$errors[ $field ] = self::message( $code, $data['max_guests'] );
		}
		if ( self::$errors ) {
			return;
		}

		$in['total'] = Stay_Booking_Calc::total( $data['price'], Stay_Booking_Calc::nights( $in['check_in'], $in['check_out'] ) );
		$id          = Stay_Booking_DB::insert( $in );
		if ( ! $id ) {
			self::$errors['form'] = self::message( 'other' );
			return;
		}
		Stay_Booking_Mail::send_received( Stay_Booking_DB::get( $id ) );

		wp_safe_redirect( add_query_arg( array( 'sb_done' => $id, 'sb_key' => self::token( $id ) ), $back ) );
		exit;
	}

	/** @param array|string $atts */
	public static function shortcode( $atts = array() ): string {
		$atts = shortcode_atts( array( 'unit' => 0 ), $atts, 'stay_booking' );

		if ( isset( $_GET['sb_done'], $_GET['sb_key'] ) ) {
			$id      = absint( $_GET['sb_done'] );
			$booking = $id ? Stay_Booking_DB::get( $id ) : null;
			if ( $booking && hash_equals( self::token( $id ), sanitize_text_field( wp_unslash( $_GET['sb_key'] ) ) ) ) {
				return self::render_thanks( $booking );
			}
		}
		return self::render_form( absint( $atts['unit'] ) ?: absint( wp_unslash( $_GET['unit'] ?? 0 ) ) );
	}

	private static function render_thanks( array $b ): string {
		$nights = Stay_Booking_Calc::nights( $b['check_in'], $b['check_out'] );
		ob_start();
		?>
		<div class="sb-thanks">
			<h2><?php esc_html_e( 'Thank you, your request was received', 'stay-booking' ); ?></h2>
			<p><?php esc_html_e( 'This is a request, not a confirmed booking yet. We will confirm it by e-mail. No payment is taken.', 'stay-booking' ); ?></p>
			<dl class="sb-summary">
				<dt><?php esc_html_e( 'Accommodation', 'stay-booking' ); ?></dt><dd><?php echo esc_html( get_the_title( (int) $b['unit_id'] ) ); ?></dd>
				<dt><?php esc_html_e( 'Arrival', 'stay-booking' ); ?></dt><dd><?php echo esc_html( mysql2date( get_option( 'date_format' ), $b['check_in'] ) ); ?></dd>
				<dt><?php esc_html_e( 'Departure', 'stay-booking' ); ?></dt><dd><?php echo esc_html( mysql2date( get_option( 'date_format' ), $b['check_out'] ) ); ?></dd>
				<dt><?php esc_html_e( 'Nights', 'stay-booking' ); ?></dt><dd><?php echo esc_html( $nights ); ?></dd>
				<dt><?php esc_html_e( 'Guests', 'stay-booking' ); ?></dt><dd><?php echo esc_html( $b['guests'] ); ?></dd>
				<dt><?php esc_html_e( 'Total', 'stay-booking' ); ?></dt><dd><?php echo esc_html( stay_booking_money( (int) $b['total'] ) ); ?></dd>
				<dt><?php esc_html_e( 'Name', 'stay-booking' ); ?></dt><dd><?php echo esc_html( $b['name'] ); ?></dd>
				<dt><?php esc_html_e( 'E-mail', 'stay-booking' ); ?></dt><dd><?php echo esc_html( $b['email'] ); ?></dd>
			</dl>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function render_form( int $preselect ): string {
		$units = Stay_Booking_Units::all();
		if ( ! $units ) {
			return '<p>' . esc_html__( 'No accommodation is available for booking yet.', 'stay-booking' ) . '</p>';
		}
		$v = self::$old + array( 'unit_id' => $preselect, 'check_in' => '', 'check_out' => '', 'guests' => 2, 'name' => '', 'email' => '', 'phone' => '', 'note' => '' );
		ob_start();
		?>
		<form class="sb-form" method="post" action="" novalidate>
			<?php if ( self::$errors ) : ?>
				<div class="sb-errors" role="alert">
					<ul>
						<?php foreach ( self::$errors as $message ) : ?>
							<li><?php echo esc_html( $message ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php wp_nonce_field( 'stay_booking_form', 'stay_booking_nonce' ); ?>
			<div class="sb-hp" aria-hidden="true"><label>Website <input type="text" name="sb_website" tabindex="-1" autocomplete="off"></label></div>

			<p class="sb-field sb-wide">
				<label for="sb-unit"><?php esc_html_e( 'Accommodation', 'stay-booking' ); ?></label>
				<select id="sb-unit" name="unit_id" required>
					<option value=""><?php esc_html_e( 'Choose…', 'stay-booking' ); ?></option>
					<?php foreach ( $units as $unit ) : ?>
						<?php $d = Stay_Booking_Units::data( $unit->ID ); ?>
						<option value="<?php echo esc_attr( $unit->ID ); ?>" data-price="<?php echo esc_attr( $d['price'] ); ?>" data-max="<?php echo esc_attr( $d['max_guests'] ); ?>" <?php selected( (int) $v['unit_id'], $unit->ID ); ?>>
							<?php /* translators: 1: accommodation name, 2: price per night */ echo esc_html( sprintf( __( '%1$s (%2$s per night)', 'stay-booking' ), $unit->post_title, stay_booking_money( $d['price'] ) ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="sb-field">
				<label for="sb-in"><?php esc_html_e( 'Arrival', 'stay-booking' ); ?></label>
				<input type="date" id="sb-in" name="check_in" value="<?php echo esc_attr( $v['check_in'] ); ?>" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required>
			</p>
			<p class="sb-field">
				<label for="sb-out"><?php esc_html_e( 'Departure', 'stay-booking' ); ?></label>
				<input type="date" id="sb-out" name="check_out" value="<?php echo esc_attr( $v['check_out'] ); ?>" required>
			</p>
			<p class="sb-field">
				<label for="sb-guests"><?php esc_html_e( 'Guests', 'stay-booking' ); ?></label>
				<input type="number" id="sb-guests" name="guests" value="<?php echo esc_attr( $v['guests'] ); ?>" min="1" required>
			</p>

			<p class="sb-total sb-wide" data-sb-total aria-live="polite"></p>

			<p class="sb-field">
				<label for="sb-name"><?php esc_html_e( 'Name', 'stay-booking' ); ?></label>
				<input type="text" id="sb-name" name="sb_name" value="<?php echo esc_attr( $v['name'] ); ?>" autocomplete="name" required>
			</p>
			<p class="sb-field">
				<label for="sb-email"><?php esc_html_e( 'E-mail', 'stay-booking' ); ?></label>
				<input type="email" id="sb-email" name="email" value="<?php echo esc_attr( $v['email'] ); ?>" autocomplete="email" required>
			</p>
			<p class="sb-field">
				<label for="sb-phone"><?php esc_html_e( 'Phone (optional)', 'stay-booking' ); ?></label>
				<input type="tel" id="sb-phone" name="phone" value="<?php echo esc_attr( $v['phone'] ); ?>" autocomplete="tel">
			</p>
			<p class="sb-field sb-wide">
				<label for="sb-note"><?php esc_html_e( 'Note (optional)', 'stay-booking' ); ?></label>
				<textarea id="sb-note" name="note" rows="4"><?php echo esc_textarea( $v['note'] ); ?></textarea>
			</p>
			<p class="sb-wide"><button type="submit" name="stay_booking_submit" value="1" class="sb-button"><?php esc_html_e( 'Send booking request', 'stay-booking' ); ?></button></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}
}
