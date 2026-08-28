<?php
/**
 * Plugin settings page.
 *
 * @package KanzooGlobal\DuaLibrary
 */

namespace KanzooGlobal\DuaLibrary;

defined( 'ABSPATH' ) || exit;

use KanzooGlobal\DuaLibrary\CPT;

/**
 * Class Settings
 *
 * Stores all plugin options under a single `dua_library_options` array, with
 * the selected archive page as the new central setting:
 *
 *   archive_page_id  int    The ID of the WP page that holds [dua_library].
 *   per_page         int    Default per-page count when the shortcode omits it.
 *
 * Legacy keys (archive_title, archive_description, show_share, show_related)
 * are still readable for back-compat but are no longer surfaced in the UI.
 */
class Settings {

	const OPTION_GROUP = 'dua_library_settings';
	const OPTION_KEY   = 'dua_library_options';
	const PAGE_SLUG    = 'dua-library-settings';

	/**
	 * Singleton.
	 *
	 * @var Settings|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Settings
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
		add_filter( 'plugin_action_links_' . DUA_LIBRARY_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Get a single option.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		$options = get_option( self::OPTION_KEY, array() );
		return isset( $options[ $key ] ) ? $options[ $key ] : $default;
	}

	/**
	 * Get the configured archive page ID (validated — returns 0 if the page
	 * is missing or not published).
	 *
	 * @return int
	 */
	public static function get_archive_page_id() {
		$id = (int) self::get( 'archive_page_id', 0 );
		if ( ! $id ) {
			return 0;
		}
		$post = get_post( $id );
		if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
			return 0;
		}
		return $id;
	}

	/**
	 * Get the archive URL — selected page if set, otherwise site home.
	 *
	 * @return string
	 */
	public static function get_archive_url() {
		$id = self::get_archive_page_id();
		return $id ? get_permalink( $id ) : home_url( '/' );
	}

	/**
	 * Add the settings page as a submenu under the Duas CPT menu.
	 * Final location in admin: Duas → Settings.
	 */
	public function menu() {
		add_submenu_page(
			'edit.php?post_type=' . CPT::POST_TYPE,
			__( 'Dua Library Settings', 'dua-library' ),
			__( 'Settings', 'dua-library' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Register settings / fields.
	 */
	public function register() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->defaults(),
			)
		);

		add_settings_section(
			'dua_library_general',
			__( 'Archive Page', 'dua-library' ),
			function () {
				echo '<p>' . wp_kses(
					sprintf(
						/* translators: %s: shortcode in <code> tags */
						__( 'Select the WordPress page that will host the Dua Library. Place the %s shortcode anywhere on that page (works inside Elementor, the block editor, or the classic editor).', 'dua-library' ),
						'<code>[dua_library]</code>'
					),
					array( 'code' => array() )
				) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'archive_page_id',
			__( 'Dua Library Archive Page', 'dua-library' ),
			array( $this, 'field_page_dropdown' ),
			self::PAGE_SLUG,
			'dua_library_general',
			array( 'key' => 'archive_page_id' )
		);

		add_settings_field(
			'per_page',
			__( 'Default Duas Per Page', 'dua-library' ),
			array( $this, 'field_number' ),
			self::PAGE_SLUG,
			'dua_library_general',
			array(
				'key' => 'per_page',
				'min' => 1,
				'max' => 100,
			)
		);
	}

	/**
	 * Default option values.
	 *
	 * @return array
	 */
	private function defaults() {
		return array(
			'archive_page_id' => 0,
			'per_page'        => 10,
		);
	}

	/**
	 * Sanitize inputs.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$defaults = $this->defaults();
		$existing = get_option( self::OPTION_KEY, array() );
		$clean    = is_array( $existing ) ? $existing : array();

		$clean['archive_page_id'] = isset( $input['archive_page_id'] ) ? absint( $input['archive_page_id'] ) : $defaults['archive_page_id'];
		$clean['per_page']        = isset( $input['per_page'] ) ? max( 1, min( 100, absint( $input['per_page'] ) ) ) : $defaults['per_page'];

		return $clean;
	}

	/**
	 * Page dropdown field.
	 *
	 * @param array $args Field args.
	 */
	public function field_page_dropdown( $args ) {
		$key      = $args['key'];
		$value    = (int) self::get( $key, 0 );
		$dropdown = wp_dropdown_pages(
			array(
				'name'              => esc_attr( self::OPTION_KEY ) . '[' . esc_attr( $key ) . ']',
				'echo'              => 0,
				'show_option_none'  => __( '— Select a page —', 'dua-library' ),
				'option_none_value' => '0',
				'selected'          => $value,
			)
		);

		if ( ! $dropdown ) {
			echo '<p class="description">' . esc_html__( 'No published pages found. Please create a page first.', 'dua-library' ) . '</p>';
			return;
		}

		echo $dropdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( $value ) {
			$url = get_permalink( $value );
			if ( $url ) {
				echo '<p class="description">';
				printf(
					/* translators: %s: Permalink to the archive page. */
					esc_html__( 'Public URL: %s', 'dua-library' ),
					'<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a>'
				);
				echo '</p>';
			}
		} else {
			echo '<p class="description">' . esc_html__( 'Once selected, the “Back to Library” link on single Duas will point to this page.', 'dua-library' ) . '</p>';
		}
	}

	/**
	 * Number field.
	 *
	 * @param array $args Field args.
	 */
	public function field_number( $args ) {
		$key   = $args['key'];
		$value = self::get( $key, 10 );
		$min   = isset( $args['min'] ) ? (int) $args['min'] : 1;
		$max   = isset( $args['max'] ) ? (int) $args['max'] : 100;
		printf(
			'<input type="number" name="%1$s[%2$s]" value="%3$s" min="%4$d" max="%5$d" class="small-text" />',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $key ),
			esc_attr( $value ),
			esc_attr( $min ),
			esc_attr( $max )
		);
		echo ' <span class="description">' . esc_html__( 'Used when the shortcode does not specify per_page.', 'dua-library' ) . '</span>';
	}

	/**
	 * Render the settings page.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$archive_id  = self::get_archive_page_id();
		$archive_url = self::get_archive_url();
		?>
		<div class="wrap dua-library-settings">
			<h1><?php esc_html_e( 'Dua Library', 'dua-library' ); ?></h1>
			<p class="description" style="max-width:820px;">
				<?php esc_html_e( 'Manage and display Islamic Duas. Pick a regular WordPress page as your library page, then drop the shortcode below into that page — design everything around it with Elementor, the block editor, or your theme.', 'dua-library' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>

			<hr />

			<div class="dua-library-shortcode-help" style="margin-top:24px;padding:18px 20px;background:#fff;border:1px solid #e2e4e7;border-left:4px solid #4a3c2f;max-width:820px;">
				<h2 style="margin:0 0 8px;font-size:15px;color:#3b2a1f;">
					<?php esc_html_e( 'Shortcode Usage', 'dua-library' ); ?>
				</h2>
				<p style="margin:0 0 10px;color:#555;">
					<?php esc_html_e( 'Place this shortcode on the selected page to display the full Dua Library archive (search, category filter, AJAX pagination):', 'dua-library' ); ?>
				</p>
				<p style="margin:0 0 12px;">
					<code style="display:inline-block;padding:6px 10px;background:#f4f5f7;border:1px solid #d8dce3;border-radius:4px;font-size:14px;">[dua_library]</code>
				</p>
				<p style="margin:0 0 6px;color:#555;">
					<?php esc_html_e( 'Optional attributes:', 'dua-library' ); ?>
				</p>
				<pre style="margin:0;padding:10px 12px;background:#f4f5f7;border:1px solid #d8dce3;border-radius:4px;font-size:13px;line-height:1.6;overflow-x:auto;">[dua_library per_page="10" show_search="yes" show_category_filter="yes" category=""]</pre>
				<ul style="margin:10px 0 0 18px;color:#555;font-size:13px;list-style:disc;">
					<li><code>per_page</code> — <?php esc_html_e( 'number of Duas per page (default: 10).', 'dua-library' ); ?></li>
					<li><code>show_search</code> — <?php esc_html_e( 'yes | no — toggle the search input (default: yes).', 'dua-library' ); ?></li>
					<li><code>show_category_filter</code> — <?php esc_html_e( 'yes | no — toggle the category dropdown (default: yes).', 'dua-library' ); ?></li>
					<li><code>category</code> — <?php esc_html_e( 'optional category slug to limit results.', 'dua-library' ); ?></li>
				</ul>
				<?php if ( $archive_id ) : ?>
					<p style="margin:14px 0 0;">
						<a class="button button-secondary" href="<?php echo esc_url( get_edit_post_link( $archive_id ) ); ?>"><?php esc_html_e( 'Edit Archive Page', 'dua-library' ); ?></a>
						<a class="button" href="<?php echo esc_url( $archive_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View Archive Page', 'dua-library' ); ?></a>
					</p>
				<?php endif; ?>
			</div>

			<div class="dua-library-branding" style="margin-top:18px;padding:14px 20px;background:#fff;border:1px solid #e2e4e7;max-width:820px;color:#666;font-size:13px;">
				<?php
				printf(
					/* translators: %s: Author */
					esc_html__( 'Developed by %s', 'dua-library' ),
					'<strong style="color:#4a3c2f;">Kanzoo Global</strong>'
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Show a one-line notice on the plugin settings page only if no archive
	 * page has been selected yet. Helpful for first-time setup.
	 *
	 * Scoped strictly to our own screen — never appears on Settings → General,
	 * the Dashboard, or anywhere else in wp-admin.
	 */
	public function maybe_show_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		// Submenu pages under a CPT get screen IDs like "{post_type}_page_{slug}".
		$expected = CPT::POST_TYPE . '_page_' . self::PAGE_SLUG;
		if ( $screen->id !== $expected ) {
			return;
		}
		if ( self::get_archive_page_id() ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: shortcode wrapped in <code> tags */
						__( 'Please select a Dua Library Archive Page below and place the %s shortcode on that page.', 'dua-library' ),
						'<code>[dua_library]</code>'
					),
					array( 'code' => array() )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Add a "Settings" link on the plugins list.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'edit.php?post_type=' . CPT::POST_TYPE . '&page=' . self::PAGE_SLUG );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'dua-library' ) . '</a>'
		);
		return $links;
	}
}
