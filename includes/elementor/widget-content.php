<?php
/**
 * Elementor Widget: Dua Content.
 *
 * Renders the current Dua's content (Arabic / English / instructions — all inside the editor).
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\CPT;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Content.
 */
class Widget_Content extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_content';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Content', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-editor-paragraph';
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
				'label' => __( 'Content', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'info',
			array(
				'type' => Controls_Manager::RAW_HTML,
				'raw'  => '<div style="font-size:12px;color:#555;">' . esc_html__( 'Content is rendered using the_content() — all styles inside the editor are preserved. Arabic, English, and instructions all live inside the main content area.', 'dua-library' ) . '</div>',
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_content',
			__( 'Content', 'dua-library' ),
			'.dua-single-content',
			array(
				'color'      => true,
				'typography' => true,
				'padding'    => true,
				'margin'     => true,
				'align'      => true,
			)
		);

		// Specialized Arabic font control (targets any element with dir="rtl" or .arabic class inside content).
		$this->start_controls_section(
			'style_arabic',
			array(
				'label' => __( 'Arabic Text Styling', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'arabic_info',
			array(
				'type' => Controls_Manager::RAW_HTML,
				'raw'  => '<div style="font-size:12px;color:#555;">' . esc_html__( 'Targets content with dir="rtl" or .arabic class. Wrap Arabic lines in a div with dir="rtl" or add class "arabic" for best results.', 'dua-library' ) . '</div>',
			)
		);

		$this->add_control(
			'arabic_color',
			array(
				'label'     => __( 'Arabic Color', 'dua-library' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dua-single-content [dir="rtl"], {{WRAPPER}} .dua-single-content .arabic' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'arabic_typography',
				'selector' => '{{WRAPPER}} .dua-single-content [dir="rtl"], {{WRAPPER}} .dua-single-content .arabic',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render.
	 */
	protected function render() {
		$post_id = $this->get_preview_post_id();
		if ( ! $post_id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="dua-placeholder">' . esc_html__( 'Dua Content will appear here on a single Dua page.', 'dua-library' ) . '</div>';
			}
			return;
		}

		echo '<div class="dua-single-content">';
		$post = get_post( $post_id );
		if ( $post ) {
			// Run the_content filters for shortcodes/blocks/embeds.
			$content = apply_filters( 'the_content', $post->post_content );
			$content = str_replace( ']]>', ']]&gt;', $content );
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- `the_content` filter sanitizes.
		}
		echo '</div>';
	}

	/**
	 * Post ID resolver for editor/preview.
	 *
	 * @return int|null
	 */
	private function get_preview_post_id() {
		$post_id = get_the_ID();
		if ( $post_id && CPT::POST_TYPE === get_post_type( $post_id ) ) {
			return $post_id;
		}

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
