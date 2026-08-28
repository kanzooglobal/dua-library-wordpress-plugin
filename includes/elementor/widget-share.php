<?php
/**
 * Elementor Widget: Share Buttons (Facebook + WhatsApp).
 *
 * @package KanzooGlobal\DuaLibrary\Elementor
 */

namespace KanzooGlobal\DuaLibrary\Elementor;

use Elementor\Controls_Manager;
use KanzooGlobal\DuaLibrary\CPT;

defined( 'ABSPATH' ) || exit;

/**
 * Widget_Share.
 */
class Widget_Share extends Widget_Base_DL {

	/**
	 * Name.
	 */
	public function get_name() {
		return 'dua_share';
	}

	/**
	 * Title.
	 */
	public function get_title() {
		return __( 'Dua Share Buttons', 'dua-library' );
	}

	/**
	 * Icon.
	 */
	public function get_icon() {
		return 'eicon-share';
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
				'label' => __( 'Share', 'dua-library' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_facebook',
			array(
				'label'        => __( 'Facebook', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_whatsapp',
			array(
				'label'        => __( 'WhatsApp', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show Text Labels', 'dua-library' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->add_style_section(
			'style_btn',
			__( 'Buttons', 'dua-library' ),
			'.dua-share__btn',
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
				// Use a placeholder URL so editor preview is usable.
				$url   = home_url( '/' );
				$title = __( 'Sample Dua', 'dua-library' );
			} else {
				return;
			}
		} else {
			$url   = get_permalink( $post_id );
			$title = get_the_title( $post_id );
		}

		$share_text = sprintf( '%s — %s', $title, $url );

		$fb_url = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url );
		$wa_url = 'https://api.whatsapp.com/send?text=' . rawurlencode( $share_text );

		echo '<div class="dua-share">';

		if ( 'yes' === $s['show_facebook'] ) {
			printf(
				'<a href="%1$s" class="dua-share__btn dua-share__btn--facebook" target="_blank" rel="noopener noreferrer nofollow" aria-label="%2$s">%3$s%4$s</a>',
				esc_url( $fb_url ),
				esc_attr__( 'Share on Facebook', 'dua-library' ),
				'<svg class="dua-share__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-8h2.7l.4-3.2h-3.1V7.8c0-.9.3-1.6 1.6-1.6h1.7V3.3c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2v2.4H7.5V13h2.7v8h3.3z"/></svg>',
				'yes' === $s['show_labels'] ? '<span>' . esc_html__( 'Facebook', 'dua-library' ) . '</span>' : ''
			);
		}

		if ( 'yes' === $s['show_whatsapp'] ) {
			printf(
				'<a href="%1$s" class="dua-share__btn dua-share__btn--whatsapp" target="_blank" rel="noopener noreferrer nofollow" aria-label="%2$s">%3$s%4$s</a>',
				esc_url( $wa_url ),
				esc_attr__( 'Share on WhatsApp', 'dua-library' ),
				'<svg class="dua-share__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M20.5 3.5A10 10 0 0 0 3.8 16.1L2.5 21l5.1-1.3a10 10 0 0 0 4.8 1.2h.1a10 10 0 0 0 8-16.4zm-8 15.1a8.3 8.3 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3a8.3 8.3 0 1 1 6.9 3.8zm4.6-6.2c-.3-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.2l-.8 1c-.2.2-.3.2-.6.1-.9-.4-1.8-1-2.5-2-.2-.3 0-.4.1-.6l.3-.4c.1-.2.1-.3 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4H9c-.2 0-.5.1-.7.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3 4.8 4.1.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.2-.3-.2-.5-.3z"/></svg>',
				'yes' === $s['show_labels'] ? '<span>' . esc_html__( 'WhatsApp', 'dua-library' ) . '</span>' : ''
			);
		}

		echo '</div>';
	}
}
