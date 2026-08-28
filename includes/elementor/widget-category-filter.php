<?php
/**
 * Elementor Widget: Dua Category Filter (standalone).
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\Taxonomy;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Category_Filter.
 */
class Widget_Category_Filter extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_category_filter';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Category Filter', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-filter';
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
				'label' => __( 'Filter', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'display',
			array(
				'label'   => __( 'Display As', 'dua-library' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'dropdown' => __( 'Dropdown', 'dua-library' ),
					'pills'    => __( 'Pills / Tabs', 'dua-library' ),
				),
				'default' => 'dropdown',
			)
		);

		$this->add_control(
			'target',
			array(
				'label'       => __( 'Target Archive ID', 'dua-library' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Paste the wrapper ID of a Dua Archive List on the same page.', 'dua-library' ),
			)
		);

		$this->add_control(
			'show_all',
			array(
				'label'        => __( 'Show “All” Option', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_pill',
			__( 'Pills / Dropdown', 'dua-library' ),
			'.dua-filter, {{WRAPPER}} .dua-pill',
			array(
				'color'       => true,
				'hover_color' => true,
				'typography'  => true,
				'background'  => true,
				'border'      => true,
				'padding'     => true,
			)
		);
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$target = ! empty( $s['target'] ) ? sanitize_html_class( $s['target'] ) : '';
		$show_all = 'yes' === $s['show_all'];

		$terms = get_terms(
			array(
				'taxonomy'   => Taxonomy::TAXONOMY,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}

		if ( 'pills' === $s['display'] ) {
			echo '<div class="dua-pills" data-target="' . esc_attr( $target ) . '" role="tablist">';
			if ( $show_all ) {
				echo '<button type="button" class="dua-pill is-active" data-value="">' . esc_html__( 'All', 'dua-library' ) . '</button>';
			}
			foreach ( $terms as $term ) {
				printf(
					'<button type="button" class="dua-pill" data-value="%s">%s</button>',
					esc_attr( $term->slug ),
					esc_html( $term->name )
				);
			}
			echo '</div>';
			return;
		}

		// Dropdown.
		echo '<div class="dua-standalone-filter" data-target="' . esc_attr( $target ) . '">';
		echo '<select class="dua-filter" aria-label="' . esc_attr__( 'Filter by category', 'dua-library' ) . '">';
		if ( $show_all ) {
			echo '<option value="">' . esc_html__( 'All Categories', 'dua-library' ) . '</option>';
		}
		foreach ( $terms as $term ) {
			printf(
				'<option value="%s">%s</option>',
				esc_attr( $term->slug ),
				esc_html( $term->name )
			);
		}
		echo '</select>';
		echo '</div>';
	}
}
