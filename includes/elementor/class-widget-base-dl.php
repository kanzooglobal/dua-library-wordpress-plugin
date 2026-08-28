<?php
/**
 * Base class for Dua Library Elementor widgets.
 *
 * Provides shared helpers and common style controls so each
 * widget stays lean and consistent.
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Box_Shadow;

defined( 'ABSPATH' ) || exit;

/**
 * Abstract Widget base.
 */
abstract class Widget_Base_DL extends Widget_Base {

	/**
	 * Elementor category for all Dua widgets.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'dua-library' );
	}

	/**
	 * Keywords helper.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'dua', 'duas', 'islamic', 'prayer', 'library', 'kanzoo' );
	}

	/**
	 * Get available Dua categories for select controls.
	 *
	 * @return array
	 */
	protected function get_dua_category_options() {
		$options = array( '' => __( 'All Categories', 'dua-library' ) );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'dua_category',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}
		return $options;
	}

	/**
	 * Add a generic typography + color + padding section.
	 *
	 * @param string $section_id Section ID.
	 * @param string $label      Section label.
	 * @param string $selector   CSS selector (relative to {{WRAPPER}}).
	 * @param array  $args       Extra args: supports 'hover_color', 'background', 'border'.
	 */
	protected function add_style_section( $section_id, $label, $selector, $args = array() ) {
		$defaults = array(
			'color'       => true,
			'hover_color' => false,
			'typography'  => true,
			'background'  => false,
			'border'      => false,
			'shadow'      => false,
			'padding'     => true,
			'margin'      => false,
			'align'       => false,
		);
		$args = wp_parse_args( $args, $defaults );

		$this->start_controls_section(
			$section_id,
			array(
				'label' => $label,
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		if ( $args['align'] ) {
			$this->add_responsive_control(
				$section_id . '_align',
				array(
					'label'     => __( 'Alignment', 'dua-library' ),
					'type'      => Controls_Manager::CHOOSE,
					'options'   => array(
						'left'   => array(
							'title' => __( 'Left', 'dua-library' ),
							'icon'  => 'eicon-text-align-left',
						),
						'center' => array(
							'title' => __( 'Center', 'dua-library' ),
							'icon'  => 'eicon-text-align-center',
						),
						'right'  => array(
							'title' => __( 'Right', 'dua-library' ),
							'icon'  => 'eicon-text-align-right',
						),
					),
					'selectors' => array(
						'{{WRAPPER}} ' . $selector => 'text-align: {{VALUE}};',
					),
				)
			);
		}

		if ( $args['color'] || $args['hover_color'] ) {
			$this->start_controls_tabs( $section_id . '_tabs' );

			if ( $args['color'] ) {
				$this->start_controls_tab(
					$section_id . '_tab_normal',
					array( 'label' => __( 'Normal', 'dua-library' ) )
				);
				$this->add_control(
					$section_id . '_color',
					array(
						'label'     => __( 'Text Color', 'dua-library' ),
						'type'      => Controls_Manager::COLOR,
						'selectors' => array(
							'{{WRAPPER}} ' . $selector => 'color: {{VALUE}};',
						),
					)
				);
				if ( $args['background'] ) {
					$this->add_group_control(
						Group_Control_Background::get_type(),
						array(
							'name'     => $section_id . '_bg',
							'types'    => array( 'classic', 'gradient' ),
							'selector' => '{{WRAPPER}} ' . $selector,
						)
					);
				}
				$this->end_controls_tab();
			}

			if ( $args['hover_color'] ) {
				$this->start_controls_tab(
					$section_id . '_tab_hover',
					array( 'label' => __( 'Hover', 'dua-library' ) )
				);
				$this->add_control(
					$section_id . '_color_hover',
					array(
						'label'     => __( 'Text Color', 'dua-library' ),
						'type'      => Controls_Manager::COLOR,
						'selectors' => array(
							'{{WRAPPER}} ' . $selector . ':hover, {{WRAPPER}} ' . $selector . ':focus' => 'color: {{VALUE}};',
						),
					)
				);
				if ( $args['background'] ) {
					$this->add_group_control(
						Group_Control_Background::get_type(),
						array(
							'name'     => $section_id . '_bg_hover',
							'types'    => array( 'classic', 'gradient' ),
							'selector' => '{{WRAPPER}} ' . $selector . ':hover, {{WRAPPER}} ' . $selector . ':focus',
						)
					);
				}
				$this->end_controls_tab();
			}

			$this->end_controls_tabs();
		}

		if ( $args['typography'] ) {
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'     => $section_id . '_typography',
					'selector' => '{{WRAPPER}} ' . $selector,
				)
			);
		}

		if ( $args['border'] ) {
			$this->add_group_control(
				Group_Control_Border::get_type(),
				array(
					'name'     => $section_id . '_border',
					'selector' => '{{WRAPPER}} ' . $selector,
				)
			);
			$this->add_responsive_control(
				$section_id . '_border_radius',
				array(
					'label'      => __( 'Border Radius', 'dua-library' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', '%' ),
					'selectors'  => array(
						'{{WRAPPER}} ' . $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				)
			);
		}

		if ( $args['shadow'] ) {
			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => $section_id . '_shadow',
					'selector' => '{{WRAPPER}} ' . $selector,
				)
			);
		}

		if ( $args['padding'] ) {
			$this->add_responsive_control(
				$section_id . '_padding',
				array(
					'label'      => __( 'Padding', 'dua-library' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', 'em', '%' ),
					'selectors'  => array(
						'{{WRAPPER}} ' . $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				)
			);
		}

		if ( $args['margin'] ) {
			$this->add_responsive_control(
				$section_id . '_margin',
				array(
					'label'      => __( 'Margin', 'dua-library' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', 'em', '%' ),
					'selectors'  => array(
						'{{WRAPPER}} ' . $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				)
			);
		}

		$this->end_controls_section();
	}
}
