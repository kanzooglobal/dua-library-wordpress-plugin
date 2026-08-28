<?php
/**
 * Elementor integration.
 *
 * Registers a custom widget category and all Dua Library widgets.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Elementor_Integration
 */
class Elementor_Integration {

	const CATEGORY_SLUG = 'dua-library';

	/**
	 * Singleton.
	 *
	 * @var Elementor_Integration|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Elementor_Integration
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
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	/**
	 * Register custom Elementor widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			self::CATEGORY_SLUG,
			array(
				'title' => __( 'Dua Library', 'dua-library' ),
				'icon'  => 'eicon-book-open',
			)
		);
	}

	/**
	 * Register all widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_widgets( $widgets_manager ) {
		$files = array(
			'class-widget-base-dl.php',
			'widget-archive-list.php',
			'widget-search.php',
			'widget-category-filter.php',
			'widget-title.php',
			'widget-content.php',
			'widget-navigation.php',
			'widget-related.php',
			'widget-share.php',
			'widget-copy-link.php',
			'widget-print.php',
		);

		foreach ( $files as $file ) {
			$path = DUA_LIBRARY_PATH . 'includes/elementor/' . $file;
			if ( file_exists( $path ) ) {
				require_once $path;
			}
		}

		$widgets = array(
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Archive_List',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Search',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Category_Filter',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Title',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Content',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Navigation',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Related',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Share',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Copy_Link',
			'\KanzooGlobal\DuaLibrary\Elementor\Widget_Print',
		);

		foreach ( $widgets as $widget_class ) {
			if ( class_exists( $widget_class ) ) {
				$widgets_manager->register( new $widget_class() );
			}
		}
	}
}
