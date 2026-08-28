<?php
/**
 * Elementor Widget: Dua Navigation (Prev/Next).
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\CPT;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Navigation.
 */
class Widget_Navigation extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_navigation';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Navigation', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-post-navigation';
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
				'label' => __( 'Navigation', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'in_same_term',
			array(
				'label'        => __( 'Stay Within Same Category', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'prev_label',
			array(
				'label'   => __( 'Previous Label', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '&larr; Previous', 'dua-library' ),
			)
		);

		$this->add_control(
			'next_label',
			array(
				'label'   => __( 'Next Label', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Next &rarr;', 'dua-library' ),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show Post Titles', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_link',
			__( 'Links', 'dua-library' ),
			'.dua-nav__link',
			array(
				'color'       => true,
				'hover_color' => true,
				'typography'  => true,
				'background'  => true,
				'border'      => true,
				'padding'     => true,
			)
		);

		$this->add_style_section(
			'style_label',
			__( 'Labels', 'dua-library' ),
			'.dua-nav__label',
			array(
				'color'      => true,
				'typography' => true,
			)
		);

		$this->add_style_section(
			'style_title_text',
			__( 'Post Titles', 'dua-library' ),
			'.dua-nav__title',
			array(
				'color'      => true,
				'typography' => true,
			)
		);
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		$post_id = get_the_ID();
		if ( ! $post_id || CPT::POST_TYPE !== get_post_type( $post_id ) ) {
			// Try preview post if in editor.
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$recent = get_posts(
					array(
						'post_type'      => CPT::POST_TYPE,
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				if ( ! empty( $recent ) ) {
					$post_id = $recent[0];
				} else {
					echo '<div class="dua-placeholder">' . esc_html__( 'Navigation will appear here on a single Dua page.', 'dua-library' ) . '</div>';
					return;
				}
			} else {
				return;
			}
		}

		$in_same_term = 'yes' === $s['in_same_term'];
		$show_title   = 'yes' === $s['show_title'];

		$prev = get_previous_post( $in_same_term, '', 'dua_category' );
		$next = get_next_post( $in_same_term, '', 'dua_category' );

		if ( ! $prev && ! $next ) {
			return;
		}

		echo '<nav class="dua-nav" aria-label="' . esc_attr__( 'Dua navigation', 'dua-library' ) . '">';

		echo '<div class="dua-nav__slot dua-nav__slot--prev">';
		if ( $prev instanceof \WP_Post ) {
			printf(
				'<a class="dua-nav__link dua-nav__link--prev" href="%s"><span class="dua-nav__label">%s</span>%s</a>',
				esc_url( get_permalink( $prev ) ),
				wp_kses_post( $s['prev_label'] ),
				$show_title ? '<span class="dua-nav__title">' . esc_html( get_the_title( $prev ) ) . '</span>' : ''
			);
		}
		echo '</div>';

		echo '<div class="dua-nav__slot dua-nav__slot--next">';
		if ( $next instanceof \WP_Post ) {
			printf(
				'<a class="dua-nav__link dua-nav__link--next" href="%s"><span class="dua-nav__label">%s</span>%s</a>',
				esc_url( get_permalink( $next ) ),
				wp_kses_post( $s['next_label'] ),
				$show_title ? '<span class="dua-nav__title">' . esc_html( get_the_title( $next ) ) . '</span>' : ''
			);
		}
		echo '</div>';

		echo '</nav>';
	}
}
