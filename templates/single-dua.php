<?php
/**
 * Default single template for Dua CPT.
 *
 * Simplified layout per spec: back link, title, content, previous/next only.
 * (Share / copy / print / related are intentionally omitted from the default
 * template — they remain available as standalone Elementor widgets.)
 *
 * Themes can override by placing `single-dua.php` in their theme root
 * or inside `dua-library/single-dua.php`.
 *
 * @package KanzooGlobal\DuaLibrary
 */

defined( 'ABSPATH' ) || exit;

use KanzooGlobal\DuaLibrary\Taxonomy;
use KanzooGlobal\DuaLibrary\Settings;

get_header();
?>

<main class="dua-single-page">
	<div class="dua-container dua-container--narrow">

		<?php
		while ( have_posts() ) :
			the_post();

			$post_id = get_the_ID();
			?>

			<article id="dua-<?php the_ID(); ?>" <?php post_class( 'dua-single' ); ?>>

				<header class="dua-single__header">
					<a class="dua-single__back" href="<?php echo esc_url( Settings::get_archive_url() ); ?>">
						&larr; <?php esc_html_e( 'Back to Library', 'dua-library' ); ?>
					</a>
					<h1 class="dua-single-title"><?php the_title(); ?></h1>
				</header>

				<div class="dua-single-content dua-library-content">
					<?php the_content(); ?>
				</div>

				<?php
				$prev_post = get_previous_post( false, '', Taxonomy::TAXONOMY );
				$next_post = get_next_post( false, '', Taxonomy::TAXONOMY );
				if ( $prev_post instanceof WP_Post || $next_post instanceof WP_Post ) :
					?>
					<nav class="dua-library-nav" aria-label="<?php esc_attr_e( 'Dua navigation', 'dua-library' ); ?>">
						<?php if ( $prev_post instanceof WP_Post ) : ?>
							<a class="dua-nav-prev" href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>" rel="prev">
								&larr; <?php esc_html_e( 'Previous', 'dua-library' ); ?>
							</a>
						<?php else : ?>
							<span class="dua-nav-prev is-disabled" aria-hidden="true">&larr; <?php esc_html_e( 'Previous', 'dua-library' ); ?></span>
						<?php endif; ?>

						<?php if ( $next_post instanceof WP_Post ) : ?>
							<a class="dua-nav-next" href="<?php echo esc_url( get_permalink( $next_post ) ); ?>" rel="next">
								<?php esc_html_e( 'Next', 'dua-library' ); ?> &rarr;
							</a>
						<?php else : ?>
							<span class="dua-nav-next is-disabled" aria-hidden="true"><?php esc_html_e( 'Next', 'dua-library' ); ?> &rarr;</span>
						<?php endif; ?>
					</nav>
				<?php endif; ?>

			</article>

		<?php endwhile; ?>

	</div>
</main>

<?php
get_footer();
