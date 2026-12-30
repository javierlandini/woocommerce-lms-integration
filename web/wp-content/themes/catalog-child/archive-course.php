<?php
/**
 * Course catalog: /courses/
 *
 * Template hierarchy picks archive-{post_type}.php for a post type archive.
 *
 * @package catalog-child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="primary" class="content-area">
	<main id="main" class="site-main">

		<header class="page-header">
			<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
		</header>

		<?php if ( have_posts() ) : ?>
			<ul class="catalog-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/course/card' );
				endwhile;
				?>
			</ul>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'No courses are available right now.', 'catalog-child' ); ?></p>
		<?php endif; ?>

	</main>
</div>
<?php
get_footer();
