<?php
/**
 * Admin meta box for course fields.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Admin;

use LmsCourseCommerce\PostType\Course;

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves the "Course details" box on the course edit screen.
 */
final class CourseMetaBox {

	private const NONCE_ACTION = 'lmscc_save_course_meta';
	private const NONCE_FIELD  = 'lmscc_course_meta_nonce';

	/**
	 * Hook into WordPress.
	 */
	public function register_hooks(): void {
		add_action( 'add_meta_boxes_' . Course::POST_TYPE, array( $this, 'add' ) );
		add_action( 'save_post_' . Course::POST_TYPE, array( $this, 'save' ) );
	}

	/**
	 * Register the box.
	 */
	public function add(): void {
		add_meta_box(
			'lmscc-course-details',
			__( 'Course details', 'lms-course-commerce' ),
			array( $this, 'render' ),
			Course::POST_TYPE,
			'side'
		);
	}

	/**
	 * Print the box. Every value is escaped on output.
	 *
	 * @param \WP_Post $post Course being edited.
	 */
	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$litmos_id    = get_post_meta( $post->ID, Course::META_LITMOS_ID, true );
		$price        = get_post_meta( $post->ID, Course::META_PRICE, true );
		$member_price = get_post_meta( $post->ID, Course::META_MEMBER_PRICE, true );
		$eligibility  = get_post_meta( $post->ID, Course::META_ELIGIBILITY, true );
		?>
		<p>
			<label for="lmscc-litmos-id"><?php esc_html_e( 'Litmos course ID', 'lms-course-commerce' ); ?></label>
			<input type="text" class="widefat" id="lmscc-litmos-id" name="lmscc[litmos_course_id]" value="<?php echo esc_attr( $litmos_id ); ?>">
		</p>
		<p>
			<label for="lmscc-price"><?php esc_html_e( 'Price (USD)', 'lms-course-commerce' ); ?></label>
			<input type="number" step="0.01" min="0" class="widefat" id="lmscc-price" name="lmscc[price]" value="<?php echo esc_attr( $price ); ?>">
		</p>
		<p>
			<label for="lmscc-member-price"><?php esc_html_e( 'Member price (USD)', 'lms-course-commerce' ); ?></label>
			<input type="number" step="0.01" min="0" class="widefat" id="lmscc-member-price" name="lmscc[member_price]" value="<?php echo esc_attr( $member_price ); ?>">
		</p>
		<p>
			<label for="lmscc-eligibility"><?php esc_html_e( 'Eligibility', 'lms-course-commerce' ); ?></label>
			<select class="widefat" id="lmscc-eligibility" name="lmscc[eligibility]">
				<?php foreach ( Course::eligibility_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $eligibility, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Save the box.
	 *
	 * Sanitizing happens in the sanitize_callback given to register_post_meta(),
	 * which update_post_meta() runs automatically.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save( int $post_id ): void {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per key by the registered meta sanitize_callback.
		$input = isset( $_POST['lmscc'] ) && is_array( $_POST['lmscc'] ) ? wp_unslash( $_POST['lmscc'] ) : array();

		$map = array(
			'litmos_course_id' => Course::META_LITMOS_ID,
			'price'            => Course::META_PRICE,
			'member_price'     => Course::META_MEMBER_PRICE,
			'eligibility'      => Course::META_ELIGIBILITY,
		);
		foreach ( $map as $field => $meta_key ) {
			if ( array_key_exists( $field, $input ) ) {
				update_post_meta( $post_id, $meta_key, $input[ $field ] );
			}
		}
	}
}
