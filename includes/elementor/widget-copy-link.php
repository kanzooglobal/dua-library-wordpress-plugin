<?php
/**
 * Elementor Widget: Copy Link Button.
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Copy_Link.
 */
class Widget_Copy_Link extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_copy_link';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Copy Link', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-link';
	}

	/**
	 * Scripts / styles.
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
				'label' => __( 'Copy Link', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Copy Link', 'dua-library' ),
			)
		);

		$this->add_control(
			'copied_label',
			array(
				'label'   => __( 'Copied Label', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Copied!', 'dua-library' ),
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
			'.dua-copy-link',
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
		$s   = $this->get_settings_for_display();
		$url = is_singular() ? get_permalink() : home_url( add_query_arg( null, null ) );

		$icon = 'yes' === $s['show_icon']
			? '<svg class="dua-copy-link__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 0 0 7.1 0l3-3a5 5 0 0 0-7.1-7.1l-1.7 1.7M14 11a5 5 0 0 0-7.1 0l-3 3a5 5 0 0 0 7.1 7.1L12.7 19"/></svg>'
			: '';

		printf(
			'<button type="button" class="dua-copy-link" data-url="%1$s" data-copied="%2$s">%3$s<span class="dua-copy-link__label">%4$s</span></button>',
			esc_url( $url ),
			esc_attr( $s['copied_label'] ),
			$icon, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $s['label'] )
		);
	}
}
