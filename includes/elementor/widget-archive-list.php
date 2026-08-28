<?php
/**
 * Elementor Widget: Dua Archive List.
 *
 * Renders a complete archive UI (search, category filter, list, pagination)
 * that works via AJAX.
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\Renderer;
use KanzooGlobal\DuaLibrary\Settings;
use KanzooGlobal\DuaLibrary\Taxonomy;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Archive_List.
 */
class Widget_Archive_List extends Widget_Base_DL {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'dua_archive_list';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Dua Archive List', 'dua-library' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-list';
	}

	/**
	 * Scripts.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'dua-library' );
	}

	/**
	 * Styles.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'dua-library' );
	}

	/**
	 * Register controls.
	 */
	protected function register_controls() {
		// ============ CONTENT ============.
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Query', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'default_category',
			array(
				'label'   => __( 'Default Category', 'dua-library' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->get_dua_category_options(),
				'default' => '',
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'   => __( 'Items Per Page', 'dua-library' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => (int) Settings::get( 'per_page', 10 ),
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order By', 'dua-library' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'date'  => __( 'Date', 'dua-library' ),
					'title' => __( 'Title', 'dua-library' ),
					'menu_order' => __( 'Menu Order', 'dua-library' ),
				),
				'default' => 'date',
			)
		);

		$this->add_control(
			'order',
			array(
				'label'     => __( 'Order', 'dua-library' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'ASC'  => __( 'Ascending', 'dua-library' ),
					'DESC' => __( 'Descending', 'dua-library' ),
				),
				'default'   => 'DESC',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_controls',
			array(
				'label' => __( 'UI Controls', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_search',
			array(
				'label'        => __( 'Show Search', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'search_placeholder',
			array(
				'label'     => __( 'Search Placeholder', 'dua-library' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search duas…', 'dua-library' ),
				'condition' => array( 'show_search' => 'yes' ),
			)
		);

		$this->add_control(
			'show_filter',
			array(
				'label'        => __( 'Show Category Filter', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_pagination',
			array(
				'label'        => __( 'Show Pagination', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_meta',
			array(
				'label'        => __( 'Show Category Under Title', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		// ============ STYLE ============.
		$this->add_style_section(
			'style_wrapper',
			__( 'Wrapper', 'dua-library' ),
			'.dua-archive',
			array(
				'color'      => false,
				'typography' => false,
				'background' => true,
				'border'     => true,
				'shadow'     => true,
				'padding'    => true,
				'margin'     => true,
			)
		);

		$this->add_style_section(
			'style_controls',
			__( 'Controls Bar', 'dua-library' ),
			'.dua-archive__controls input.dua-search, {{WRAPPER}} .dua-archive__controls select.dua-filter',
			array(
				'color'      => true,
				'typography' => true,
				'background' => true,
				'border'     => true,
				'padding'    => true,
			)
		);

		$this->add_style_section(
			'style_item',
			__( 'List Items', 'dua-library' ),
			'.dua-list__link',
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

		$this->add_style_section(
			'style_pagination',
			__( 'Pagination', 'dua-library' ),
			'.dua-pagination__link',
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
	 * Render widget — delegates to the shared Renderer so widget output
	 * stays in lockstep with the [dua_library] shortcode.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$args = array(
			'per_page'             => isset( $settings['per_page'] ) ? (int) $settings['per_page'] : 10,
			'show_search'          => 'yes' === ( $settings['show_search'] ?? 'yes' ),
			'show_category_filter' => 'yes' === ( $settings['show_filter'] ?? 'yes' ),
			'show_pagination'      => 'yes' === ( $settings['show_pagination'] ?? 'yes' ),
			'show_meta'            => 'yes' === ( $settings['show_meta'] ?? 'yes' ),
			'category'             => isset( $settings['default_category'] ) ? (string) $settings['default_category'] : '',
			'orderby'              => isset( $settings['orderby'] ) ? (string) $settings['orderby'] : 'date',
			'order'                => isset( $settings['order'] ) ? (string) $settings['order'] : 'DESC',
			'placeholder'          => ! empty( $settings['search_placeholder'] ) ? (string) $settings['search_placeholder'] : __( 'Search duas…', 'dua-library' ),
			'instance_id'          => 'dua-archive-' . $this->get_id(),
		);

		// Renderer handles escaping and current-tax-archive override.
		echo Renderer::archive( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
