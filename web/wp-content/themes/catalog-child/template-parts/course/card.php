<?php
/**
 * One course in the catalog grid. Used inside the loop.
 *
 * @package catalog-child
 */

defined( 'ABSPATH' ) || exit;

$catalog_child_course = function_exists( 'lmscc_get_course' ) ? lmscc_get_course() : null;
?>
<li <?php post_class( 'course-card' ); ?>>
	<?php if ( $catalog_child_course && $catalog_child_course['members_only'] ) : ?>
		<span class="course-badge"><?php echo esc_html( $catalog_child_course['eligibility_label'] ); ?></span>
	<?php endif; ?>

	<h2 class="course-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

	<div class="course-card__excerpt"><?php the_excerpt(); ?></div>

	<?php get_template_part( 'template-parts/course/price' ); ?>
</li>
