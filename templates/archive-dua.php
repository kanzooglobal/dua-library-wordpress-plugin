<?php
/**
 * Default archive template for Dua CPT.
 *
 * Themes can override by placing `archive-dua.php` in their theme root
 * or inside `dua-library/archive-dua.php`.
 *
 * @package KanzooGlobal\DuaLibrary
 */

defined( 'ABSPATH' ) || exit;

use KanzooGlobal\DuaLibrary\Ajax;
use KanzooGlobal\DuaLibrary\Taxonomy;
use KanzooGlobal\DuaLibrary\Settings;

get_header();

$archive_title = Settings::get( 'archive_title', __( 'Dua Library', 'dua-library' ) );
$archive_desc  = Settings::get( 'archive_description', '' );
$per_page      = (int) Settings::get( 'per_page', 10 );

$current_cat = '';
if ( is_tax( Taxonomy::TAXONOMY ) ) {
	$term = get_queried_object();
	if ( $term && ! is_wp_error( $term ) ) {
		$current_cat   = $term->slug;
		$archive_title = $term->name;
	}
}

$initial_query = Ajax::build_query(
	array(
		'search'   => '',
		'category' => $current_cat,
		'paged'    => 1,
		'per_page' => $per_page,
	)
);

$terms = get_terms(
	array(
		'taxonomy'   => Taxonomy::TAXONOMY,
		'hide_empty' => false,
	)
);
?>

<main class="dua-archive-page">
	<div class="dua-container">

		<header class="dua-archive-page__header">
			<h1 class="dua-archive-page__title"><?php echo esc_html( $archive_title ); ?></h1>
			<?php if ( $archive_desc ) : ?>
				<p class="dua-archive-page__desc"><?php echo esc_html( $archive_desc ); ?></p>
			<?php endif; ?>
		</header>

		<div
			class="dua-archive"
			data-per-page="<?php echo esc_attr( $per_page ); ?>"
			data-orderby="date"
			data-order="DESC"
			data-show-meta="1"
		>
			<div class="dua-archive__controls">
				<div class="dua-archive__search">
					<input
						type="search"
						class="dua-search"
						placeholder="<?php esc_attr_e( 'Search duas…', 'dua-library' ); ?>"
						aria-label="<?php esc_attr_e( 'Search duas', 'dua-library' ); ?>"
					/>
				</div>

				<?php if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) : ?>
					<div class="dua-archive__filter">
						<select class="dua-filter" aria-label="<?php esc_attr_e( 'Filter by category', 'dua-library' ); ?>">
							<option value=""><?php esc_html_e( 'All Categories', 'dua-library' ); ?></option>
							<?php foreach ( $terms as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current_cat, $term->slug ); ?>>
									<?php echo esc_html( $term->name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>
			</div>

			<div class="dua-archive__results" aria-live="polite">
				<?php Ajax::render_list( $initial_query ); ?>
			</div>

			<div class="dua-archive__pagination">
				<?php Ajax::render_pagination( $initial_query, 1 ); ?>
			</div>
		</div>

	</div>
</main>

<?php
get_footer();
