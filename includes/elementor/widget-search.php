<?php
/**
 * Elementor Widget: Dua Search (standalone).
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Search.
 */
class Widget_Search extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_search';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Search', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * Scripts.
	 */
	public function get_script_depends() {
		return array( 'dua-library' );
	}

	/**
	 * Styles.
	 */
	public function get_style_depends() {
		return array( 'dua-library' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Search', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'target',
			array(
				'label'       => __( 'Target Archive ID', 'dua-library' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Paste the wrapper ID of a Dua Archive List on the same page (e.g. dua-archive-123). Leave empty to redirect to the main archive page on submit.', 'dua-library' ),
			)
		);

		$this->add_control(
			'placeholder',
			array(
				'label'   => __( 'Placeholder', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Search duas…', 'dua-library' ),
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_input',
			__( 'Input', 'dua-library' ),
			'.dua-search',
			array(
				'color'      => true,
				'typography' => true,
				'background' => true,
				'border'     => true,
				'padding'    => true,
			)
		);
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$target = ! empty( $s['target'] ) ? sanitize_html_class( $s['target'] ) : '';
		?>
		<div class="dua-standalone-search" data-target="<?php echo esc_attr( $target ); ?>">
			<input
				type="search"
				class="dua-search"
				placeholder="<?php echo esc_attr( $s['placeholder'] ); ?>"
				aria-label="<?php esc_attr_e( 'Search duas', 'dua-library' ); ?>"
			/>
		</div>
		<?php
	}
}
