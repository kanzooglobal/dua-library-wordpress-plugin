<?php
/**
 * Template loader for Dua CPT.
 *
 * Loads plugin templates unless the theme provides its own.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

/**
 * Class Templates
 */
class Templates {

	/**
	 * Singleton.
	 *
	 * @var Templates|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Templates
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
		add_filter( 'template_include', array( $this, 'template_include' ), 99 );
	}

	/**
	 * Include plugin templates when appropriate.
	 *
	 * Priority order:
	 *   1. Theme override in `theme/dua-library/archive-dua.php` or `single-dua.php`.
	 *   2. Theme root `archive-dua.php` / `single-dua.php`.
	 *   3. Plugin default template.
	 *
	 * @param string $template Current template path.
	 * @return string
	 */
	public function template_include( $template ) {
		// Never hijack when Elementor Theme Builder is rendering its own template.
		if ( $this->is_elementor_template_override() ) {
			return $template;
		}

		if ( is_singular( CPT::POST_TYPE ) ) {
			return $this->locate( 'single-dua.php', $template );
		}

		if ( is_post_type_archive( CPT::POST_TYPE ) || is_tax( Taxonomy::TAXONOMY ) ) {
			return $this->locate( 'archive-dua.php', $template );
		}

		return $template;
	}

	/**
	 * Detect if Elementor has taken over rendering.
	 *
	 * @return bool
	 */
	private function is_elementor_template_override() {
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		// Elementor Pro's Theme Builder conditions module takes care of overrides.
		// We only back off if a theme builder document is actively applied.
		if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
			try {
				$module     = \ElementorPro\Modules\ThemeBuilder\Module::instance();
				$conditions = $module->get_conditions_manager();
				$document   = $conditions->get_documents_for_location( 'single' );
				if ( ! empty( $document ) && is_singular( CPT::POST_TYPE ) ) {
					return true;
				}
				$document = $conditions->get_documents_for_location( 'archive' );
				if ( ! empty( $document ) && ( is_post_type_archive( CPT::POST_TYPE ) || is_tax( Taxonomy::TAXONOMY ) ) ) {
					return true;
				}
			} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				// Fall through to default template.
			}
		}

		return false;
	}

	/**
	 * Locate a template with theme/plugin fallback.
	 *
	 * @param string $filename Template file name.
	 * @param string $default  Default template path.
	 * @return string
	 */
	private function locate( $filename, $default ) {
		$located = locate_template(
			array(
				'dua-library/' . $filename,
				$filename,
			)
		);

		if ( $located ) {
			return $located;
		}

		$plugin_template = DUA_LIBRARY_PATH . 'templates/' . $filename;
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		return $default;
	}
}
