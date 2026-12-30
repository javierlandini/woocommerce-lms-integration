<?php
/**
 * Course price, with the member price when there is one.
 *
 * @package catalog-child
 */

defined( 'ABSPATH' ) || exit;

$catalog_child_course = function_exists( 'lmscc_get_course' ) ? lmscc_get_course() : null;
if ( ! $catalog_child_course || '' === $catalog_child_course['price'] ) {
	return;
}
?>
<p class="course-price">
	<?php echo wp_kses_post( lmscc_format_price( $catalog_child_course['price'] ) ); ?>
	<?php if ( '' !== $catalog_child_course['member_price'] ) : ?>
		<span class="course-price__member">
			<?php
			/* translators: %s: member price. */
			printf( esc_html__( 'Members: %s', 'catalog-child' ), wp_kses_post( lmscc_format_price( $catalog_child_course['member_price'] ) ) );
			?>
		</span>
	<?php endif; ?>
</p>
