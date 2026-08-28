<?php
/**
 * Elementor Widget: Dua Title.
 *
 * Renders the current Dua's title. Meant for single Dua templates in Elementor Theme Builder.
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\CPT;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Title.
 */
class Widget_Title extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_title';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Title', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-t-letter';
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
				'label' => __( 'Title', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML Tag', 'dua-library' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
				'default' => 'h1',
			)
		);

		$this->add_control(
			'link_to_single',
			array(
				'label'        => __( 'Link to Single', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_title',
			__( 'Title', 'dua-library' ),
			'.dua-single-title',
			array(
				'color'      => true,
				'hover_color' => true,
				'typography' => true,
				'padding'    => true,
				'margin'     => true,
				'align'      => true,
			)
		);
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		$post_id = $this->get_preview_post_id();
		if ( ! $post_id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="dua-placeholder">' . esc_html__( 'Dua Title will appear here on a single Dua page.', 'dua-library' ) . '</div>';
			}
			return;
		}

		$tag   = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $s['tag'] : 'h1';
		$title = get_the_title( $post_id );

		$output = sprintf( '<%1$s class="dua-single-title">%2$s</%1$s>', $tag, esc_html( $title ) );

		if ( 'yes' === $s['link_to_single'] ) {
			$output = sprintf(
				'<a href="%s" class="dua-single-title-link">%s</a>',
				esc_url( get_permalink( $post_id ) ),
				$output
			);
		}

		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Get the post ID for preview/frontend.
	 *
	 * @return int|null
	 */
	private function get_preview_post_id() {
		$post_id = get_the_ID();
		if ( $post_id && CPT::POST_TYPE === get_post_type( $post_id ) ) {
			return $post_id;
		}

		// In editor: grab the most recent Dua as a preview.
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			$recent = get_posts(
				array(
					'post_type'      => CPT::POST_TYPE,
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( ! empty( $recent ) ) {
				return (int) $recent[0];
			}
		}

		return null;
	}
}
