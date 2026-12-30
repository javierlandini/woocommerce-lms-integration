<?php
/**
 * Course facts box on the single course page.
 *
 * @package catalog-child
 */

defined( 'ABSPATH' ) || exit;

$catalog_child_course = function_exists( 'lmscc_get_course' ) ? lmscc_get_course() : null;
if ( ! $catalog_child_course ) {
	return;
}
?>
<section class="course-details" aria-label="<?php esc_attr_e( 'Course details', 'catalog-child' ); ?>">
	<dl>
		<dt><?php esc_html_e( 'Price', 'catalog-child' ); ?></dt>
		<dd><?php get_template_part( 'template-parts/course/price' ); ?></dd>

		<dt><?php esc_html_e( 'Who can enroll', 'catalog-child' ); ?></dt>
		<dd><?php echo esc_html( $catalog_child_course['eligibility_label'] ); ?></dd>

		<dt><?php esc_html_e( 'Format', 'catalog-child' ); ?></dt>
		<dd><?php esc_html_e( 'Online, self-paced', 'catalog-child' ); ?></dd>
	</dl>
</section>
