<?php
/**
 * Shortcodes.
 *
 * Registers [dua_library] which outputs the full archive UI via the Renderer.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Shortcodes
 */
class Shortcodes {

	const TAG = 'dua_library';

	/**
	 * Singleton.
	 *
	 * @var Shortcodes|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Shortcodes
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
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the shortcode.
	 */
	public function register() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Render the shortcode.
	 *
	 * Supported attributes:
	 *   per_page             int    Number of duas per page. Default: 10 (or settings).
	 *   show_search          yes|no Show the search input. Default: yes.
	 *   show_category_filter yes|no Show the category dropdown. Default: yes.
	 *   show_pagination      yes|no Show the pagination. Default: yes.
	 *   show_meta            yes|no Show category badge on rows. Default: yes.
	 *   category             string Limit list to a category slug. Default: ''.
	 *   orderby              string date|title|menu_order. Default: date.
	 *   order                string ASC|DESC. Default: DESC.
	 *   placeholder          string Search input placeholder. Default: 'Search duas…'.
	 *
	 * Example:
	 *   [dua_library per_page="15" show_category_filter="no" category="daily"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML.
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'per_page'             => (int) Settings::get( 'per_page', 10 ),
				'show_search'          => 'yes',
				'show_category_filter' => 'yes',
				'show_pagination'      => 'yes',
				'show_meta'            => 'yes',
				'category'             => '',
				'orderby'              => 'date',
				'order'                => 'DESC',
				'placeholder'          => __( 'Search duas…', 'dua-library' ),
			),
			$atts,
			self::TAG
		);

		// Cast yes/no strings to booleans for the renderer.
		$args = array(
			'per_page'             => (int) $atts['per_page'],
			'show_search'          => self::yn( $atts['show_search'] ),
			'show_category_filter' => self::yn( $atts['show_category_filter'] ),
			'show_pagination'      => self::yn( $atts['show_pagination'] ),
			'show_meta'            => self::yn( $atts['show_meta'] ),
			'category'             => sanitize_title( $atts['category'] ),
			'orderby'              => sanitize_key( $atts['orderby'] ),
			'order'                => sanitize_key( $atts['order'] ),
			'placeholder'          => sanitize_text_field( $atts['placeholder'] ),
		);

		return Renderer::archive( $args );
	}

	/**
	 * Yes/no string → bool.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private static function yn( $value ) {
		$value = strtolower( trim( (string) $value ) );
		return in_array( $value, array( 'yes', 'true', '1', 'on' ), true );
	}
}
