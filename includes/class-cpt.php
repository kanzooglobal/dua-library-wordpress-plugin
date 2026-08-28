<?php
/**
 * Custom Post Type: Dua.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class CPT
 *
 * Registers the `dua` custom post type and its rewrite rules.
 */
class CPT {

	const POST_TYPE    = 'dua';
	const ARCHIVE_SLUG = 'dua-library';

	/**
	 * Singleton.
	 *
	 * @var CPT|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return CPT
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
	 * Register the custom post type.
	 */
	public function register() {
		$labels = array(
			'name'                  => _x( 'Duas', 'Post type general name', 'dua-library' ),
			'singular_name'         => _x( 'Dua', 'Post type singular name', 'dua-library' ),
			'menu_name'             => _x( 'Duas', 'Admin Menu text', 'dua-library' ),
			'name_admin_bar'        => _x( 'Dua', 'Add New on Toolbar', 'dua-library' ),
			'add_new'               => __( 'Add New', 'dua-library' ),
			'add_new_item'          => __( 'Add New Dua', 'dua-library' ),
			'new_item'              => __( 'New Dua', 'dua-library' ),
			'edit_item'             => __( 'Edit Dua', 'dua-library' ),
			'view_item'             => __( 'View Dua', 'dua-library' ),
			'all_items'             => __( 'All Duas', 'dua-library' ),
			'search_items'          => __( 'Search Duas', 'dua-library' ),
			'parent_item_colon'     => __( 'Parent Duas:', 'dua-library' ),
			'not_found'             => __( 'No duas found.', 'dua-library' ),
			'not_found_in_trash'    => __( 'No duas found in Trash.', 'dua-library' ),
			'featured_image'        => _x( 'Dua Image', 'Overrides the “Featured Image” label', 'dua-library' ),
			'set_featured_image'    => _x( 'Set dua image', 'Overrides the “Set featured image” label', 'dua-library' ),
			'remove_featured_image' => _x( 'Remove dua image', 'Overrides the “Remove featured image” label', 'dua-library' ),
			'use_featured_image'    => _x( 'Use as dua image', 'Overrides the “Use as featured image” label', 'dua-library' ),
			'archives'              => _x( 'Dua archives', 'The post type archive label', 'dua-library' ),
			'insert_into_item'      => _x( 'Insert into dua', 'Overrides the “Insert into post” label', 'dua-library' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this dua', 'Overrides the “Uploaded to this post” label', 'dua-library' ),
			'filter_items_list'     => _x( 'Filter duas list', 'Screen reader text for the filter links', 'dua-library' ),
			'items_list_navigation' => _x( 'Duas list navigation', 'Screen reader text for the pagination', 'dua-library' ),
			'items_list'            => _x( 'Duas list', 'Screen reader text for the items list', 'dua-library' ),
		);

		$args = array(
			'labels'             => $labels,
			'description'        => __( 'Collection of Islamic Duas.', 'dua-library' ),
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => true,
			'show_in_rest'       => true, // Enables Gutenberg & REST.
			'query_var'          => true,
			'rewrite'            => array(
				'slug'       => self::ARCHIVE_SLUG,
				'with_front' => false,
			),
			'capability_type'    => 'post',
			'has_archive'        => false,
			'hierarchical'       => false,
			'menu_position'      => 20,
			'menu_icon'          => 'dashicons-book-alt',
			'supports'           => array( 'title', 'editor', 'revisions', 'thumbnail', 'excerpt', 'author' ),
		);

		/**
		 * Filter the arguments used to register the `dua` post type.
		 *
		 * @param array $args Post type arguments.
		 */
		$args = apply_filters( 'dua_library_cpt_args', $args );

		register_post_type( self::POST_TYPE, $args );
	}
}
