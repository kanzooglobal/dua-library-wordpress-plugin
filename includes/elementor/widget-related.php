<?php
/**
 * Elementor Widget: Related Duas.
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\CPT;
use KanzooGlobal\DuaLibrary\Taxonomy;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Related.
 */
class Widget_Related extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_related';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Related Duas', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-posts-grid';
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
				'label' => __( 'Related Duas', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'heading_text',
			array(
				'label'   => __( 'Heading', 'dua-library' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Related Duas', 'dua-library' ),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'Heading Tag', 'dua-library' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'div'  => 'div',
				),
				'default' => 'h3',
			)
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Items Count', 'dua-library' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 20,
				'default' => 4,
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'dua-library' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'default' => '2',
				'selectors' => array(
					'{{WRAPPER}} .dua-related__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0,1fr));',
				),
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_heading',
			__( 'Heading', 'dua-library' ),
			'.dua-related__heading',
			array(
				'color'      => true,
				'typography' => true,
				'padding'    => true,
				'margin'     => true,
				'align'      => true,
			)
		);

		$this->add_style_section(
			'style_item',
			__( 'Item', 'dua-library' ),
			'.dua-related__item',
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
		$s = $this->get_settings_for_display();

		$post_id = get_the_ID();
		if ( ! $post_id || CPT::POST_TYPE !== get_post_type( $post_id ) ) {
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
					echo '<div class="dua-placeholder">' . esc_html__( 'Related Duas will appear here.', 'dua-library' ) . '</div>';
					return;
				}
			} else {
				return;
			}
		}

		$terms = wp_get_post_terms( $post_id, Taxonomy::TAXONOMY, array( 'fields' => 'ids' ) );

		$q_args = array(
			'post_type'           => CPT::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => (int) $s['count'],
			'post__not_in'        => array( $post_id ),
			'ignore_sticky_posts' => true,
			'orderby'             => 'rand',
			'no_found_rows'       => true,
		);

		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			$q_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Taxonomy::TAXONOMY,
					'field'    => 'term_id',
					'terms'    => $terms,
				),
			);
		}

		$query = new \WP_Query( $q_args );

		if ( ! $query->have_posts() ) {
			return;
		}

		$tag = in_array( $s['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div' ), true ) ? $s['heading_tag'] : 'h3';
		echo '<div class="dua-related">';
		if ( ! empty( $s['heading_text'] ) ) {
			printf(
				'<%1$s class="dua-related__heading">%2$s</%1$s>',
				$tag,
				esc_html( $s['heading_text'] )
			);
		}

		echo '<ul class="dua-related__grid" role="list">';
		while ( $query->have_posts() ) {
			$query->the_post();
			printf(
				'<li class="dua-related__item"><a href="%s">%s</a></li>',
				esc_url( get_permalink() ),
				esc_html( get_the_title() )
			);
		}
		echo '</ul>';
		echo '</div>';

		wp_reset_postdata();
	}
}
