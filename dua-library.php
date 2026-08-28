<?php
/**
 * Plugin Name:       Dua Library
 * Plugin URI:        https://kanzoo.com/
 * Description:       A custom plugin to manage and display Islamic Duas with full Elementor compatibility, AJAX-powered archive, and a clean frontend UI.
 * Version:           1.1.2
 * Author:            Kanzoo Global
 * Author URI:        https://kanzoo.com/
 * Text Domain:       dua-library
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package KanzooGlobal\DuaLibrary
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin constants.
 */
define( 'DUA_LIBRARY_VERSION', '1.1.2' );
define( 'DUA_LIBRARY_FILE', __FILE__ );
define( 'DUA_LIBRARY_PATH', plugin_dir_path( __FILE__ ) );
define( 'DUA_LIBRARY_URL', plugin_dir_url( __FILE__ ) );
define( 'DUA_LIBRARY_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Simple PSR-4-like autoloader for plugin classes.
 *
 * Maps: KanzooGlobal\DuaLibrary\Foo_Bar -> includes/class-foo-bar.php
 *       KanzooGlobal\DuaLibrary\Elementor\Widget_Foo -> includes/elementor/widget-foo.php (or class-widget-foo.php)
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'KanzooGlobal\\DuaLibrary\\';
		if ( strpos( $class, $prefix ) !== 0 ) {
			return;
		}

		$relative  = substr( $class, strlen( $prefix ) );
		$parts     = explode( '\\', $relative );
		$class_raw = array_pop( $parts );
		$class_low = strtolower( str_replace( '_', '-', $class_raw ) );

		$sub_path = '';
		if ( ! empty( $parts ) ) {
			$sub_path = strtolower( implode( DIRECTORY_SEPARATOR, $parts ) ) . DIRECTORY_SEPARATOR;
		}

		$candidates = array(
			DUA_LIBRARY_PATH . 'includes/' . $sub_path . 'class-' . $class_low . '.php',
			DUA_LIBRARY_PATH . 'includes/' . $sub_path . $class_low . '.php',
		);

		foreach ( $candidates as $file ) {
			if ( file_exists( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);

/**
 * Main plugin class.
 */
final class Dua_Library_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Dua_Library_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Dua_Library_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Hooks initial bootstrap.
	 */
	private function __construct() {
		register_activation_hook( DUA_LIBRARY_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( DUA_LIBRARY_FILE, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'dua-library',
			false,
			dirname( DUA_LIBRARY_BASENAME ) . '/languages/'
		);
	}

	/**
	 * Initialize all modules. Guards each module load so a missing class
	 * surfaces as an admin notice instead of a fatal "critical error" page.
	 */
	public function init() {
		$modules = array(
			'CPT',
			'Taxonomy',
			'Templates',
			'Assets',
			'Ajax',
			'Settings',
			'Renderer',
			'Shortcodes',
		);

		foreach ( $modules as $module ) {
			$class = '\\KanzooGlobal\\DuaLibrary\\' . $module;
			if ( class_exists( $class ) ) {
				call_user_func( array( $class, 'instance' ) );
			} else {
				$this->note_missing_class( $class );
			}
		}

		// Elementor integration (only when Elementor is active).
		$elementor_class = '\\KanzooGlobal\\DuaLibrary\\Elementor_Integration';
		if ( did_action( 'elementor/loaded' ) ) {
			if ( class_exists( $elementor_class ) ) {
				call_user_func( array( $elementor_class, 'instance' ) );
			} else {
				$this->note_missing_class( $elementor_class );
			}
		} else {
			add_action(
				'elementor/loaded',
				function () use ( $elementor_class ) {
					if ( class_exists( $elementor_class ) ) {
						call_user_func( array( $elementor_class, 'instance' ) );
					} else {
						$this->note_missing_class( $elementor_class );
					}
				}
			);
		}

		// One-time rewrite flush after an upgrade. CPT registration changes
		// (has_archive flip in 1.1.0) require this; without it the old
		// /dua-library/ archive route would stick around until the user
		// manually re-saves permalinks.
		$installed = get_option( 'dua_library_installed_version' );
		if ( $installed !== DUA_LIBRARY_VERSION ) {
			add_action( 'init', 'flush_rewrite_rules', 99 );
			update_option( 'dua_library_installed_version', DUA_LIBRARY_VERSION, false );
		}
	}

	/**
	 * Record a missing class for an admin notice, without fatalling the request.
	 *
	 * @param string $class Fully qualified class name.
	 */
	private function note_missing_class( $class ) {
		if ( function_exists( 'error_log' ) ) {
			error_log( '[Dua Library] Missing class: ' . $class ); // phpcs:ignore
		}
		add_action(
			'admin_notices',
			function () use ( $class ) {
				if ( ! current_user_can( 'manage_options' ) ) {
					return;
				}
				echo '<div class="notice notice-error"><p><strong>Dua Library:</strong> Could not load <code>' . esc_html( $class ) . '</code>. Please reinstall the plugin or contact Kanzoo Global support.</p></div>';
			}
		);
	}

	/**
	 * Activation hook — register CPT/taxonomy, flush rewrite rules.
	 */
	public function activate() {
		// Ensure classes are loaded for CPT registration before flush.
		if ( class_exists( '\KanzooGlobal\DuaLibrary\CPT' ) ) {
			\KanzooGlobal\DuaLibrary\CPT::instance()->register();
		}
		if ( class_exists( '\KanzooGlobal\DuaLibrary\Taxonomy' ) ) {
			\KanzooGlobal\DuaLibrary\Taxonomy::instance()->register();
		}
		flush_rewrite_rules();
	}

	/**
	 * Deactivation hook — flush rewrite rules.
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}
}

// Boot.
Dua_Library_Plugin::instance();
