<?php
/**
 * Asset loader.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Assets
 */
class Assets {

	/**
	 * Singleton.
	 *
	 * @var Assets|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Assets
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
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 20 );
		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'enqueue_all' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_all' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_all' ) );
	}

	/**
	 * Register scripts & styles.
	 */
	public function register() {
		// Arabic Google Fonts — registered separately so themes can dequeue if
		// they prefer to load their own Arabic fonts.
		wp_register_style(
			'dua-library-arabic-fonts',
			'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Noto+Naskh+Arabic:wght@400;500;700&display=swap',
			array(),
			DUA_LIBRARY_VERSION
		);

		wp_register_style(
			'dua-library',
			DUA_LIBRARY_URL . 'assets/css/frontend.css',
			array( 'dua-library-arabic-fonts' ),
			DUA_LIBRARY_VERSION
		);

		wp_register_script(
			'dua-library',
			DUA_LIBRARY_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			DUA_LIBRARY_VERSION,
			true
		);

		wp_localize_script(
			'dua-library',
			'DuaLibrary',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'dua_library_nonce' ),
				'archiveUrl'  => Settings::get_archive_url(),
				'i18n'        => array(
					'copied'         => __( 'Copied!', 'dua-library' ),
					'copyLink'       => __( 'Copy Link', 'dua-library' ),
					'loading'        => __( 'Loading…', 'dua-library' ),
					'noResults'      => __( 'No duas found.', 'dua-library' ),
					'allCategories'  => __( 'All Categories', 'dua-library' ),
					'searchFallback' => __( 'Search duas…', 'dua-library' ),
				),
			)
		);
	}

	/**
	 * Auto-enqueue on Dua pages.
	 */
	public function maybe_enqueue() {
		if (
			is_singular( CPT::POST_TYPE ) ||
			is_post_type_archive( CPT::POST_TYPE ) ||
			is_tax( Taxonomy::TAXONOMY )
		) {
			$this->enqueue_all();
		}
	}

	/**
	 * Force-enqueue CSS & JS (used by Elementor widgets and templates).
	 */
	public function enqueue_all() {
		wp_enqueue_style( 'dua-library' );
		wp_enqueue_script( 'dua-library' );
	}
}
