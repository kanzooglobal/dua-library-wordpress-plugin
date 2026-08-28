<?php
/**
 * Reusable archive renderer.
 *
 * Produces the full `.dua-archive` HTML (search, category filter, results,
 * pagination) used by:
 *   - the [dua_library] shortcode,
 *   - the Elementor "Dua Archive List" widget,
 *   - any custom theme/template that calls Renderer::archive() directly.
 *
 * This keeps a single source of truth for the archive UI markup.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Renderer
 */
class Renderer {

	/**
	 * Counter used to make per-instance wrapper IDs unique on a single page.
	 *
	 * @var int
	 */
	private static $instance_counter = 0;

	/**
	 * Singleton hook for consistency with other modules — Renderer is stateless,
	 * but the bootstrap calls ::instance() to enforce uniform module loading.
	 *
	 * @return Renderer
	 */
	public static function instance() {
		static $self = null;
		if ( null === $self ) {
			$self = new self();
		}
		return $self;
	}

	/**
	 * Render the archive UI and return the HTML.
	 *
	 * Accepted args (all optional):
	 *   per_page             int    Posts per page. Default: settings or 10.
	 *   show_search          bool   Show the search input. Default: true.
	 *   show_category_filter bool   Show the category dropdown. Default: true.
	 *   show_pagination      bool   Show the pagination. Default: true.
	 *   show_meta            bool   Show category badges on each row. Default: true.
	 *   category             string Default-selected category slug. Default: ''.
	 *   orderby              string date|title|menu_order. Default: 'date'.
	 *   order                string ASC|DESC. Default: 'DESC'.
	 *   placeholder          string Search input placeholder. Default: 'Search duas…'.
	 *   instance_id          string Wrapper element ID. Default: auto-generated.
	 *
	 * @param array $args See above.
	 * @return string HTML.
	 */
	public static function archive( $args = array() ) {
		$defaults = array(
			'per_page'             => (int) Settings::get( 'per_page', 10 ),
			'show_search'          => true,
			'show_category_filter' => true,
			'show_pagination'      => true,
			'show_meta'            => true,
			'category'             => '',
			'orderby'              => 'date',
			'order'                => 'DESC',
			'placeholder'          => __( 'Search duas…', 'dua-library' ),
			'instance_id'          => '',
		);
		$args = wp_parse_args( $args, $defaults );

		// Sanitize.
		$args['per_page']             = max( 1, min( 50, (int) $args['per_page'] ) );
		$args['show_search']          = (bool) $args['show_search'];
		$args['show_category_filter'] = (bool) $args['show_category_filter'];
		$args['show_pagination']      = (bool) $args['show_pagination'];
		$args['show_meta']            = (bool) $args['show_meta'];
		$args['category']             = sanitize_title( $args['category'] );
		$args['orderby']              = in_array( $args['orderby'], array( 'date', 'title', 'menu_order' ), true ) ? $args['orderby'] : 'date';
		$args['order']                = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
		$args['placeholder']          = (string) $args['placeholder'];

		// Override category with current taxonomy archive context, when applicable.
		if ( is_tax( Taxonomy::TAXONOMY ) ) {
			$term = get_queried_object();
			if ( $term && ! is_wp_error( $term ) ) {
				$args['category'] = $term->slug;
			}
		}

		// Unique instance ID.
		if ( '' === $args['instance_id'] ) {
			self::$instance_counter++;
			$args['instance_id'] = 'dua-archive-' . wp_unique_id() . '-' . self::$instance_counter;
		}

		// Ensure frontend assets are enqueued wherever this is called from.
		if ( class_exists( '\KanzooGlobal\DuaLibrary\Assets' ) ) {
			Assets::instance()->enqueue_all();
		}

		// Initial query for first paint (server-rendered for SEO/no-JS fallback).
		$query = Ajax::build_query(
			array(
				'search'   => '',
				'category' => $args['category'],
				'paged'    => 1,
				'per_page' => $args['per_page'],
				'orderby'  => $args['orderby'],
				'order'    => $args['order'],
			)
		);

		$terms = get_terms(
			array(
				'taxonomy'   => Taxonomy::TAXONOMY,
				'hide_empty' => false,
			)
		);

		ob_start();
		?>
		<div
			id="<?php echo esc_attr( $args['instance_id'] ); ?>"
			class="dua-archive dua-library-wrapper"
			data-instance="<?php echo esc_attr( $args['instance_id'] ); ?>"
			data-per-page="<?php echo esc_attr( $args['per_page'] ); ?>"
			data-orderby="<?php echo esc_attr( $args['orderby'] ); ?>"
			data-order="<?php echo esc_attr( $args['order'] ); ?>"
			data-default-category="<?php echo esc_attr( $args['category'] ); ?>"
			data-show-meta="<?php echo $args['show_meta'] ? '1' : '0'; ?>"
		>
			<?php if ( $args['show_search'] || ( $args['show_category_filter'] && ! empty( $terms ) && ! is_wp_error( $terms ) ) ) : ?>
				<div class="dua-archive__controls">
					<?php if ( $args['show_search'] ) : ?>
						<div class="dua-archive__search">
							<input
								type="search"
								class="dua-search"
								placeholder="<?php echo esc_attr( $args['placeholder'] ); ?>"
								aria-label="<?php echo esc_attr__( 'Search duas', 'dua-library' ); ?>"
							/>
						</div>
					<?php endif; ?>

					<?php if ( $args['show_category_filter'] && ! empty( $terms ) && ! is_wp_error( $terms ) ) : ?>
						<div class="dua-archive__filter">
							<select class="dua-filter" aria-label="<?php echo esc_attr__( 'Filter by category', 'dua-library' ); ?>">
								<option value=""><?php echo esc_html__( 'All Categories', 'dua-library' ); ?></option>
								<?php foreach ( $terms as $term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $args['category'], $term->slug ); ?>>
										<?php echo esc_html( $term->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="dua-archive__results" aria-live="polite">
				<?php Ajax::render_list( $query ); ?>
			</div>

			<?php if ( $args['show_pagination'] ) : ?>
				<div class="dua-archive__pagination">
					<?php Ajax::render_pagination( $query, 1 ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
