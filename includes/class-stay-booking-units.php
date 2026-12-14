<?php
/**
 * Accommodation post type (sb_unit) with price, guest and stock fields.
 */

defined( 'ABSPATH' ) || exit;

final class Stay_Booking_Units {

	public const TYPE = 'sb_unit';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'add_metabox' ) );
		add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ) );
	}

	public static function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Accommodation', 'stay-booking' ),
					'singular_name' => __( 'Accommodation', 'stay-booking' ),
					'add_new_item'  => __( 'Add accommodation', 'stay-booking' ),
					'edit_item'     => __( 'Edit accommodation', 'stay-booking' ),
				),
				'public'       => true,
				'has_archive'  => 'accommodation',
				'rewrite'      => array( 'slug' => 'accommodation' ),
				'menu_icon'    => 'dashicons-admin-home',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'show_in_rest' => true,
			)
		);
	}

	/** @return array{price:int,max_guests:int,stock:int} */
	public static function data( int $post_id ): array {
		return array(
			'price'      => (int) get_post_meta( $post_id, '_sb_price', true ),
			'max_guests' => max( 1, (int) get_post_meta( $post_id, '_sb_max_guests', true ) ),
			'stock'      => max( 1, (int) get_post_meta( $post_id, '_sb_stock', true ) ),
		);
	}

	/** @return WP_Post[] */
	public static function all(): array {
		return get_posts( array( 'post_type' => self::TYPE, 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	}

	public static function add_metabox(): void {
		add_meta_box( 'sb_unit_details', __( 'Booking details', 'stay-booking' ), array( __CLASS__, 'render_metabox' ), self::TYPE, 'side' );
	}

	public static function render_metabox( WP_Post $post ): void {
		$d = self::data( $post->ID );
		wp_nonce_field( 'stay_booking_unit_' . $post->ID, 'stay_booking_unit_nonce' );
		?>
		<p>
			<label for="sb_price"><?php /* translators: %s: currency code */ echo esc_html( sprintf( __( 'Price per night (%s)', 'stay-booking' ), Stay_Booking_Settings::get( 'currency' ) ) ); ?></label>
			<input type="number" min="0" step="1" id="sb_price" name="sb_price" value="<?php echo esc_attr( $d['price'] ); ?>" class="widefat">
		</p>
		<p>
			<label for="sb_max_guests"><?php esc_html_e( 'Maximum guests', 'stay-booking' ); ?></label>
			<input type="number" min="1" step="1" id="sb_max_guests" name="sb_max_guests" value="<?php echo esc_attr( $d['max_guests'] ); ?>" class="widefat">
		</p>
		<p>
			<label for="sb_stock"><?php esc_html_e( 'Number of units (simultaneous bookings)', 'stay-booking' ); ?></label>
			<input type="number" min="1" step="1" id="sb_stock" name="sb_stock" value="<?php echo esc_attr( $d['stock'] ); ?>" class="widefat">
		</p>
		<?php
	}

	public static function save( int $post_id ): void {
		if ( ! isset( $_POST['stay_booking_unit_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['stay_booking_unit_nonce'] ) ), 'stay_booking_unit_' . $post_id )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_sb_price', absint( wp_unslash( $_POST['sb_price'] ?? 0 ) ) );
		update_post_meta( $post_id, '_sb_max_guests', max( 1, absint( wp_unslash( $_POST['sb_max_guests'] ?? 1 ) ) ) );
		update_post_meta( $post_id, '_sb_stock', max( 1, absint( wp_unslash( $_POST['sb_stock'] ?? 1 ) ) ) );
	}
}
