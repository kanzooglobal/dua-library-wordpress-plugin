<?php
/**
 * AJAX endpoints for Dua Library.
 *
 * Handles search, category filtering, and pagination.
 * Returns rendered HTML for direct DOM insertion.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax
 */
class Ajax {

	const ACTION       = 'dua_library_query';
	const NONCE_ACTION = 'dua_library_nonce';

	/**
	 * Singleton.
	 *
	 * @var Ajax|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Ajax
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function hooks() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Handle AJAX request.
	 */
	public function handle() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$search      = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$category    = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
		$paged       = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
		$per_page    = isset( $_POST['per_page'] ) ? max( 1, absint( $_POST['per_page'] ) ) : 10;
		$orderby     = isset( $_POST['orderby'] ) ? sanitize_key( $_POST['orderby'] ) : 'date';
		$order       = isset( $_POST['order'] ) && 'ASC' === strtoupper( (string) $_POST['order'] ) ? 'ASC' : 'DESC';

		$query = self::build_query(
			array(
				'search'   => $search,
				'category' => $category,
				'paged'    => $paged,
				'per_page' => $per_page,
				'orderby'  => $orderby,
				'order'    => $order,
			)
		);

		ob_start();
		self::render_list( $query );
		$html = ob_get_clean();

		ob_start();
		self::render_pagination( $query, $paged );
		$pagination = ob_get_clean();

		wp_send_json_success(
			array(
				'html'        => $html,
				'pagination'  => $pagination,
				'found_posts' => (int) $query->found_posts,
				'max_pages'   => (int) $query->max_num_pages,
				'paged'       => $paged,
			)
		);
	}

	/**
	 * Build a WP_Query for the archive.
	 *
	 * Uses a custom SQL WHERE filter to also search post_content
	 * (covering Arabic / English / instructions inside the editor).
	 *
	 * @param array $args Parameters.
	 * @return \WP_Query
	 */
	public static function build_query( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'search'   => '',
				'category' => '',
				'paged'    => 1,
				'per_page' => 10,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		);

		$q_args = array(
			'post_type'           => CPT::POST_TYPE,
			'post_status'         => 'publish',
			'paged'               => max( 1, absint( $args['paged'] ) ),
			'posts_per_page'      => max( 1, absint( $args['per_page'] ) ),
			'orderby'             => $args['orderby'],
			'order'               => $args['order'],
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
		);

		// Search: feed into WP's `s` param + custom SQL widener.
		if ( '' !== $args['search'] ) {
			$q_args['s']                    = $args['search'];
			$q_args['dua_library_search']   = $args['search']; // Custom flag.
		}

		// Category filter — accept slug or term ID.
		if ( '' !== $args['category'] && 'all' !== $args['category'] ) {
			$field = is_numeric( $args['category'] ) ? 'term_id' : 'slug';
			$q_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Taxonomy::TAXONOMY,
					'field'    => $field,
					'terms'    => is_numeric( $args['category'] ) ? (int) $args['category'] : $args['category'],
				),
			);
		}

		// Hook in a wider SQL search so content matches count too.
		add_filter( 'posts_search', array( __CLASS__, 'widen_search' ), 10, 2 );
		$query = new \WP_Query( $q_args );
		remove_filter( 'posts_search', array( __CLASS__, 'widen_search' ), 10 );

		return $query;
	}

	/**
	 * Widen WP search to include a LIKE against post_content and post_title.
	 *
	 * Default WP search already does this, but some themes/plugins filter it down.
	 * We re-assert the full-content search behavior in a safe, escaped manner.
	 *
	 * @param string    $search   Existing search SQL.
	 * @param \WP_Query $wp_query Current query.
	 * @return string
	 */
	public static function widen_search( $search, $wp_query ) {
		global $wpdb;

		if ( empty( $wp_query->get( 'dua_library_search' ) ) ) {
			return $search;
		}

		$term = (string) $wp_query->get( 'dua_library_search' );
		if ( '' === trim( $term ) ) {
			return $search;
		}

		$like = '%' . $wpdb->esc_like( $term ) . '%';

		$new_search = $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s ) ",
			$like,
			$like,
			$like
		);

		return $new_search;
	}

	/**
	 * Render the list of items (titles only — by design).
	 *
	 * @param \WP_Query $query Query object.
	 */
	public static function render_list( $query ) {
		if ( ! $query->have_posts() ) {
			printf(
				'<div class="dua-empty">%s</div>',
				esc_html__( 'No duas found. Try a different keyword or category.', 'dua-library' )
			);
			return;
		}

		echo '<ul class="dua-list" role="list">';
		while ( $query->have_posts() ) {
			$query->the_post();
			$terms    = get_the_terms( get_the_ID(), Taxonomy::TAXONOMY );
			$term_txt = '';
			if ( $terms && ! is_wp_error( $terms ) ) {
				$names    = wp_list_pluck( $terms, 'name' );
				$term_txt = implode( ', ', array_map( 'esc_html', $names ) );
			}
			?>
			<li class="dua-list__item">
				<a class="dua-list__link" href="<?php the_permalink(); ?>">
					<span class="dua-list__title"><?php the_title(); ?></span>
					<?php if ( $term_txt ) : ?>
						<span class="dua-list__meta"><?php echo esc_html( $term_txt ); ?></span>
					<?php endif; ?>
					<span class="dua-list__arrow" aria-hidden="true">&rarr;</span>
				</a>
			</li>
			<?php
		}
		echo '</ul>';
		wp_reset_postdata();
	}

	/**
	 * Render AJAX-friendly pagination (data-paged links, not /page/N/).
	 *
	 * @param \WP_Query $query Query object.
	 * @param int       $paged Current page.
	 */
	public static function render_pagination( $query, $paged ) {
		$max = (int) $query->max_num_pages;
		if ( $max <= 1 ) {
			return;
		}

		$paged  = max( 1, (int) $paged );
		$window = 1;

		echo '<nav class="dua-pagination" aria-label="' . esc_attr__( 'Dua archive pagination', 'dua-library' ) . '">';

		// Prev.
		if ( $paged > 1 ) {
			printf(
				'<a href="#" class="dua-pagination__link dua-pagination__prev" data-paged="%d" rel="prev">%s</a>',
				esc_attr( $paged - 1 ),
				esc_html__( '&laquo; Prev', 'dua-library' )
			);
		}

		// Numbered pages with ellipses.
		for ( $i = 1; $i <= $max; $i++ ) {
			$show = ( 1 === $i || $max === $i || abs( $i - $paged ) <= $window );
			if ( ! $show ) {
				if ( ( $i === $paged - $window - 1 ) || ( $i === $paged + $window + 1 ) ) {
					echo '<span class="dua-pagination__ellipsis">…</span>';
				}
				continue;
			}

			if ( $i === $paged ) {
				printf(
					'<span class="dua-pagination__link is-current" aria-current="page">%d</span>',
					esc_html( $i )
				);
			} else {
				printf(
					'<a href="#" class="dua-pagination__link" data-paged="%1$d">%1$d</a>',
					esc_attr( $i )
				);
			}
		}

		// Next.
		if ( $paged < $max ) {
			printf(
				'<a href="#" class="dua-pagination__link dua-pagination__next" data-paged="%d" rel="next">%s</a>',
				esc_attr( $paged + 1 ),
				esc_html__( 'Next &raquo;', 'dua-library' )
			);
		}

		echo '</nav>';
	}
}
