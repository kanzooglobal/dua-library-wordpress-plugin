<?php
/**
 * Elementor Widget: Print Button.
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Print.
 */
class Widget_Print extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_print';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Print Button', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-print';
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
				'label' => __( 'Print', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Print', 'dua-library' ),
			)
		);

		$this->add_control(
			'show_icon',
			array(
				'label'        => __( 'Show Icon', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_btn',
			__( 'Button', 'dua-library' ),
			'.dua-print-btn',
			array(
				'color'       => true,
				'hover_color' => true,
				'typography'  => true,
				'background'  => true,
				'border'      => true,
				'shadow'      => true,
				'padding'     => true,
			)
		);
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$icon = 'yes' === $s['show_icon']
			? '<svg class="dua-print-btn__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>'
			: '';

		printf(
			'<button type="button" class="dua-print-btn">%1$s<span class="dua-print-btn__label">%2$s</span></button>',
			$icon, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $s['label'] )
		);
	}
}
