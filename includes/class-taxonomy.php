<?php
/**
 * Taxonomy: Dua Category.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Taxonomy
 *
 * Registers the hierarchical `dua_category` taxonomy.
 */
class Taxonomy {

	const TAXONOMY = 'dua_category';

	/**
	 * Singleton.
	 *
	 * @var Taxonomy|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Taxonomy
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	private function hooks() {
		add_action( 'init', array( $this, 'register' ), 5 );
	}

	/**
	 * Register the taxonomy.
	 */
	public function register() {
		$labels = array(
			'name'              => _x( 'Dua Categories', 'taxonomy general name', 'dua-library' ),
			'singular_name'     => _x( 'Dua Category', 'taxonomy singular name', 'dua-library' ),
			'search_items'      => __( 'Search Dua Categories', 'dua-library' ),
			'all_items'         => __( 'All Dua Categories', 'dua-library' ),
			'parent_item'       => __( 'Parent Dua Category', 'dua-library' ),
			'parent_item_colon' => __( 'Parent Dua Category:', 'dua-library' ),
			'edit_item'         => __( 'Edit Dua Category', 'dua-library' ),
			'update_item'       => __( 'Update Dua Category', 'dua-library' ),
			'add_new_item'      => __( 'Add New Dua Category', 'dua-library' ),
			'new_item_name'     => __( 'New Dua Category Name', 'dua-library' ),
			'menu_name'         => __( 'Categories', 'dua-library' ),
			'not_found'         => __( 'No dua categories found.', 'dua-library' ),
			'back_to_items'     => __( '&larr; Back to Dua Categories', 'dua-library' ),
		);

		$args = array(
			'hierarchical'       => true,
			'labels'             => $labels,
			'show_ui'            => true,
			'show_admin_column'  => true,
			'show_in_rest'       => true,
			'query_var'          => true,
			'rewrite'            => array(
				'slug'         => 'dua-category',
				'with_front'   => false,
				'hierarchical' => true,
			),
			'public'             => true,
			'publicly_queryable' => true,
		);

		/**
		 * Filter the arguments used to register the `dua_category` taxonomy.
		 *
		 * @param array $args Taxonomy arguments.
		 */
		$args = apply_filters( 'dua_library_taxonomy_args', $args );

		register_taxonomy( self::TAXONOMY, array( CPT::POST_TYPE ), $args );
	}
}
