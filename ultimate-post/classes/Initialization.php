<?php

/**
 * Initialization Action.
 *
 * @package ULTP\ULTP_Initialization
 * @since v.1.1.0
 */

namespace ULTP;

defined( 'ABSPATH' ) || exit;

use ULTP\Includes\Compatibility\Kses\Kses_Filters;
use ULTP\Includes\Compatibility\Kses\Rendered_Content_Pre_Kses;
use ULTP\Includes\Helper\Xpo;
use ULTP\Includes\Notice\Notice;

/**
 * Initialization class.
 *
 * Handles plugin initialization for Ultimate Post.
 *
 * @package ULTP\Initialization
 * @since 4.0.0
 */
class ULTP_Initialization {

	/**
	 * The post whose view the browser counts on this page; 0 when there is none.
	 *
	 * @var int
	 */
	private $view_count_post_id = 0;

	/**
	 * Setup class.
	 *
	 * @since 4.0.0
	 * @return void No return value.
	 */
	public function __construct() {

		$this->compatibility_check();
		$this->requires();
		$this->include_addons();

		add_filter( 'admin_body_class', array( $this, 'add_admin_body_class' ) );  // add body class in editor.
		add_filter( 'body_class', array( $this, 'add_body_class' ) );  // add body class in front end.

		add_action( 'wp', array( $this, 'popular_posts_tracker_callback' ) );
		add_action( 'wp_ajax_ultp_post_view', array( $this, 'post_view_ajax_callback' ) );
		add_action( 'wp_ajax_nopriv_ultp_post_view', array( $this, 'post_view_ajax_callback' ) );
		add_filter( 'render_block_ultimate-post/table-of-content', array( $this, 'toc_heading_tags' ), 10, 2 );
		add_filter( 'render_block_core/block', array( $this, 'pattern_shortcodes' ), 10, 2 );
		add_action( 'after_setup_theme', array( $this, 'add_image_size' ) );
		add_filter( 'block_categories_all', array( $this, 'register_category_callback' ), 999999999, 2 );  // Block Category Register.

		new Kses_Filters();               // SVG tags, CSS properties and functions, and the `url` attribute kept by wp_kses().
		new Rendered_Content_Pre_Kses();  // no <style>/<script> code shown as text in rendered content.

		add_action( 'init', array( $this, 'register_jsx_runtime_fallback' ), 1 );    // `react-jsx-runtime` before WP 6.6.
		add_action( 'enqueue_block_editor_assets', array( $this, 'register_block_scripts_editor_area' ) );    // Only editor.
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_block_editor_canvas_styles' ) );    // Editor iframe canvas.
		add_action( 'admin_enqueue_scripts', array( $this, 'register_option_panel_scripts_callback' ) );    // Option Panel.
		register_activation_hook( ULTP_PATH . 'ultimate-post.php', array( $this, 'plugin_activation_hook' ) );
		add_action( 'activated_plugin', array( $this, 'ultp_plugin_activation' ) ); // Plugin Activation Call.
		// new Notice();
	}

	/**
	 * Register the `react-jsx-runtime` script where WordPress doesn't (before 6.6).
	 *
	 * The bundles load the JSX runtime from WordPress (`window.ReactJSXRuntime`) instead of
	 * shipping their own copy. WordPress 6.6+ registers that script; on older versions a small
	 * fallback built on `window.React` is registered under the same handle and added to the
	 * `wp-element` dependencies, so every script that loads the bundles, the Pro add-on's
	 * included, gets it.
	 *
	 * @since 5.2.4
	 * @return void
	 */
	public function register_jsx_runtime_fallback() {
		$scripts = wp_scripts();
		if ( isset( $scripts->registered['react-jsx-runtime'] ) ) {
			return;
		}
		wp_register_script( 'react-jsx-runtime', ULTP_URL . 'assets/js/react-jsx-runtime-fallback.js', array( 'react' ), ULTP_VER, false );
		if ( isset( $scripts->registered['wp-element'] ) && ! in_array( 'react-jsx-runtime', $scripts->registered['wp-element']->deps, true ) ) {
			$scripts->registered['wp-element']->deps[] = 'react-jsx-runtime';
		}
	}

	/**
	 * Check plugin compatibility.
	 *
	 * @since v.1.0.0
	 * @return void
	 */
	public function compatibility_check() {
		new \ULTP\Compatibility();
	}

	/**
	 * Initialize plugin services; their classes are loaded on demand.
	 *
	 * @since v.1.0.0
	 * @return void No return value.
	 */
	public function requires() {
		new \ULTP\Legacy_Keys();
		new \ULTP\REST_API();
		new \ULTP\Options();
		new \ULTP\Caches();
		Font_Library::init();
		new \ULTP\Styles();
		new \ULTP\Importer();
		new \ULTP\Dashboard();
		new \ULTP\Blocks();
		new \ULTP\Includes\Notice\Notice();
	}

	/**
	 * Include all addons from the addons directory.
	 *
	 * @since v.1.0.0
	 * @return void
	 */
	public function include_addons() {
		$addons_dir = array_filter( glob( ULTP_PATH . 'addons/*' ), 'is_dir' );
		if ( count( $addons_dir ) > 0 ) {
			foreach ( $addons_dir as $key => $value ) {
				$addon_dir_name = str_replace( dirname( $value ) . '/', '', $value );
				$file_name      = ULTP_PATH . 'addons/' . $addon_dir_name . '/init.php';
				if ( file_exists( $file_name ) ) {
					include_once $file_name;
				}
			}
		}
	}


	/**
	 * Add admin body class in editor.
	 *
	 * @since v.3.1.6
	 * @param STRING $classes The existing admin body classes.
	 * @return STRING Modified admin body classes.
	 */
	public function add_admin_body_class( $classes ) {
		$classes .= ' postx-admin-page ';
		return $classes;
	}

	/**
	 * Add body class in front end.
	 *
	 * @since v.3.1.6
	 * @param ARRAY $classes The existing body classes.
	 * @return ARRAY Modified body classes.
	 */
	public function add_body_class( $classes ) {
		$classes[] = 'postx-page';
		return $classes;
	}

	/**
	 * Post view counter for every post.
	 *
	 * @since v.1.0.0
	 * @param INT $post_id The post ID.
	 * @return NULL No return value.
	 */
	public function popular_posts_tracker_callback( $post_id ) {
		if ( ! is_single() ) {
			return;
		}
		global $post;
		$post_id = isset( $post->ID ) ? $post->ID : '';
		if ( ! $post_id || ! $this->is_post_view_counting_enabled() ) {
			return;
		}

		/**
		 * Count post views in the browser instead of while PHP builds the page.
		 *
		 * A script on the page (an amp-pixel on AMP pages) sends the view to admin-ajax.php, so the
		 * page response carries no Set-Cookie header and page caches (SiteGround, Varnish, ...) can
		 * store it. Return false to go back to the server-side counter, which sets the cookie from
		 * PHP and makes those caches skip the page.
		 *
		 * @since 5.2.8
		 * @param bool $use_js  Whether to count views in the browser. Default true.
		 * @param int  $post_id The post being viewed.
		 */
		if ( apply_filters( 'ultp_view_count_js', true, $post_id ) ) {
			$this->view_count_post_id = (int) $post_id;
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_post_view_counter' ) );
			add_action( 'wp_footer', array( $this, 'print_post_view_counter' ), 5 );
			return;
		}

		$has_cookie = isset( $_COOKIE[ 'ultp_view_' . $post_id ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ 'ultp_view_' . $post_id ] ) ) : false;
		if ( ! $has_cookie ) {
			$this->increase_post_view_count( $post_id );
			setcookie( 'ultp_view_' . $post_id, 1, time() + 86400, COOKIEPATH ); // 1 days cookies
		}
	}

	/**
	 * Whether post views are counted: on unless the "Disable Post View Cookies" setting or the
	 * `ultp_view_cookies` filter turns them off.
	 *
	 * @since 5.2.8
	 * @return bool
	 */
	private function is_post_view_counting_enabled() {
		// add_filter( 'ultp_view_cookies', '__return_false' );
		$is_enable       = apply_filters( 'ultp_view_cookies', true );
		$cookies_disable = ultimate_post()->get_setting( 'disable_view_cookies' );
		return $is_enable && 'yes' !== $cookies_disable;
	}

	/**
	 * Add one view to a post.
	 *
	 * The database adds the 1 itself, so views that arrive at the same moment are all kept: reading
	 * the count in PHP and saving count + 1 lost some of them. Only the first view of a post adds the
	 * meta row; if another request added it a moment earlier, this view is added to that row.
	 *
	 * @since 5.2.8
	 * @param int $post_id The post ID.
	 * @return void
	 */
	private function increase_post_view_count( $post_id ) {
		global $wpdb;
		$post_id = (int) $post_id;
		$key     = '_ultp_post_views_count';
		$sql     = "UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- atomic counter; the post meta cache is cleared below.
		$updated = $wpdb->query( $wpdb->prepare( $sql, $post_id, $key ) );
		if ( ! $updated && ! add_post_meta( $post_id, $key, 1, true ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- as above.
			$wpdb->query( $wpdb->prepare( $sql, $post_id, $key ) );
		}
		wp_cache_delete( $post_id, 'post_meta' );
	}

	/**
	 * Whether the current request is an AMP page (official AMP plugin).
	 *
	 * @since 5.2.8
	 * @return bool
	 */
	private function is_amp_request() {
		if ( function_exists( 'amp_is_request' ) ) {
			return (bool) amp_is_request();
		}
		return function_exists( 'is_amp_endpoint' ) && is_amp_endpoint();
	}

	/**
	 * Load the view counter script on the post being viewed (not on AMP pages, which allow no
	 * custom scripts: they get the pixel from print_post_view_counter()).
	 *
	 * @since 5.2.8
	 * @return void
	 */
	public function enqueue_post_view_counter() {
		if ( ! $this->view_count_post_id || $this->is_amp_request() ) {
			return;
		}
		wp_enqueue_script( 'ultp-post-view', ULTP_URL . 'assets/js/ultp-post-view.js', array(), ULTP_VER, true );
		add_filter( 'script_loader_tag', array( $this, 'post_view_script_tag' ), 10, 2 );
		// WP Rocket "Delay JavaScript execution" and LiteSpeed "Load JS Deferred": the view is sent on load.
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'post_view_script_exclusion' ) );
		add_filter( 'litespeed_optm_js_defer_exc', array( $this, 'post_view_script_exclusion' ) );
	}

	/**
	 * Mark the counter script so script optimizers run it on page load instead of delaying it until
	 * the visitor scrolls or clicks: Cloudflare Rocket Loader (data-cfasync), LiteSpeed Cache
	 * (data-no-optimize, data-no-defer), WP Rocket (nowprocket), Google PageSpeed
	 * (data-pagespeed-no-defer).
	 *
	 * @since 5.2.8
	 * @param string $tag    The script tag.
	 * @param string $handle The script handle.
	 * @return string
	 */
	public function post_view_script_tag( $tag, $handle ) {
		if ( 'ultp-post-view' !== $handle ) {
			return $tag;
		}
		return str_replace( '<script ', '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" nowprocket data-pagespeed-no-defer ', $tag );
	}

	/**
	 * Add the counter script to an optimizer's list of scripts it must not delay.
	 *
	 * @since 5.2.8
	 * @param array $exclusions Patterns the optimizer leaves alone.
	 * @return array
	 */
	public function post_view_script_exclusion( $exclusions ) {
		$exclusions   = is_array( $exclusions ) ? $exclusions : array();
		$exclusions[] = 'ultp-post-view';
		return $exclusions;
	}

	/**
	 * Print what the counter needs in the footer: on normal pages a hidden element holding the post
	 * ID and URLs for ultp-post-view.js (no inline script, so a Content Security Policy that blocks
	 * inline scripts does not stop it); on AMP pages an amp-pixel that sends the view.
	 *
	 * @since 5.2.8
	 * @return void
	 */
	public function print_post_view_counter() {
		if ( ! $this->view_count_post_id ) {
			return;
		}
		$ajax_url = admin_url( 'admin-ajax.php' );
		if ( $this->is_amp_request() ) {
			$pixel = add_query_arg(
				array(
					'action'  => 'ultp_post_view',
					'post_id' => $this->view_count_post_id,
				),
				$ajax_url
			);
			echo '<amp-pixel src="' . esc_url( $pixel ) . '" layout="nodisplay"></amp-pixel>';
			return;
		}
		printf(
			'<span id="ultp-post-view" data-post="%1$d" data-url="%2$s" data-path="%3$s" hidden></span>',
			(int) $this->view_count_post_id,
			esc_url( $ajax_url ),
			esc_attr( COOKIEPATH ? COOKIEPATH : '/' )
		);
	}

	/**
	 * Count one view of a post, sent by the counter script (POST) or the AMP pixel (GET).
	 *
	 * Open to every visitor without a nonce on purpose: the page holding the counter is usually
	 * served from a page cache, where a nonce would be stale, and any visitor of a public post
	 * could always add a view by loading the page.
	 *
	 * Counted: published posts the public can see, and private posts the logged-in visitor may
	 * read. Not counted: pages, drafts, previews and anything the visitor cannot read.
	 *
	 * The script keeps its own 24-hour record in the browser. The AMP pixel cannot, so for it this
	 * response checks and sets the `ultp_view_<post ID>` cookie; this response is never cached.
	 *
	 * @since 5.2.8
	 * @return void
	 */
	public function post_view_ajax_callback() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public view counter, see the doc block.
		$post_id = isset( $_REQUEST['post_id'] ) ? absint( wp_unslash( $_REQUEST['post_id'] ) ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || 'page' === $post->post_type || ! is_post_type_viewable( $post->post_type ) ) {
			wp_send_json_error( null, 404 );
		}
		$readable = is_post_publicly_viewable( $post )
			|| ( 'private' === $post->post_status && current_user_can( 'read_post', $post->ID ) );
		if ( ! $readable ) {
			wp_send_json_error( null, 404 );
		}
		if ( ! $this->is_post_view_counting_enabled() ) {
			wp_send_json_error( null, 403 );
		}

		$is_pixel = isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'];
		if ( $is_pixel ) {
			$name = 'ultp_view_' . $post->ID;
			if ( isset( $_COOKIE[ $name ] ) ) {
				wp_send_json_success();
			}
			setcookie(
				$name,
				'1',
				array(
					'expires'  => time() + 86400,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'secure'   => is_ssl(),
					// AMP pages are often shown from an AMP cache on another domain.
					'samesite' => is_ssl() ? 'None' : 'Lax',
				)
			);
		}

		$this->increase_post_view_count( $post->ID );
		wp_send_json_success();
	}

	/**
	 * Set image sizes for the plugin.
	 *
	 * @since v.1.0.0
	 * @return void No return value.
	 */
	public function add_image_size() {
		$size_disable = ultimate_post()->get_setting( 'disable_image_size' );
		if ( $size_disable != 'yes' ) {
			add_image_size( 'ultp_layout_landscape_large', 1200, 800, true );
			add_image_size( 'ultp_layout_landscape', 870, 570, true );
			add_image_size( 'ultp_layout_portrait', 600, 900, true );
			add_image_size( 'ultp_layout_square', 600, 600, true );
		}
	}

	/**
	 * Block categories initialization.
	 *
	 * @since v.1.0.0
	 * @param ARRAY $categories The block categories.
	 * @param ARRAY $post The post object.
	 * @return ARRAY Modified block categories.
	 */
	public function register_category_callback( $categories, $post ) {
		$attr = array(
			array(
				'slug'  => 'ultimate-post',
				'title' => __( 'PostX - Gutenberg Post Blocks', 'ultimate-post' ),
			),
			array(
				'slug'  => 'postx-site-builder',
				'title' => __( 'PostX Site Builder', 'ultimate-post' ),
			),
		);
		return array_merge( $attr, $categories );
	}

	/**
	 * Plugin activation callback.
	 *
	 * @since v.1.1.0
	 * @param STRING $plugin The plugin file path.
	 * @return NULL No return value.
	 */
	public function ultp_plugin_activation( $plugin ) {
		if ( wp_doing_ajax() ) {
			return;
		}
		if ( $plugin == ULTP_BASE ) {
			if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || isset( $_POST['action'] ) && 'activate-selected' == $_POST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- Read-only check for bulk/multi activation.
				return;
			}
			$first_run = ultimate_post()->get_setting( 'init_setup' ) != 'yes';
			if ( $first_run ) {
				ultimate_post()->set_setting( 'init_setup', 'yes' );
			}
			// Only a single activation from plugins.php?action=activate redirects. CLI, cron and programmatic activations continue.
			if ( ! $this->is_single_admin_activation( $plugin ) ) {
				return;
			}
			if ( $first_run ) {
				wp_safe_redirect( admin_url( 'admin.php?page=ultp-setup-wizard' ) );
				exit;
			} else {
				wp_safe_redirect( admin_url( 'admin.php?page=ultp-settings#home' ) );
				exit;
			}
		}
	}

	/**
	 * Whether the current request is the admin single-plugin activation link for this plugin.
	 *
	 * @since v.1.1.0
	 * @param STRING $plugin The plugin file path.
	 * @return BOOLEAN
	 */
	private function is_single_admin_activation( $plugin ) {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || ! is_admin() ) {
			return false;
		}
		if ( ! isset( $_GET['action'], $_GET['plugin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the request type; core verifies the nonce before activate_plugin().
			return false;
		}
		$action = sanitize_key( wp_unslash( $_GET['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
		$target = sanitize_text_field( wp_unslash( $_GET['plugin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
		return 'activate' === $action && $plugin === $target;
	}

	/**
	 * Enqueue option panel CSS and JS scripts.
	 *
	 * @since v.1.0.0
	 * @return void No return value.
	 */
	public function register_option_panel_scripts_callback() {
		// Menu visibility and plugin links are shared by all site-admin screens.
		wp_enqueue_style( 'ultp-admin-shared-style', ULTP_URL . 'assets/css/ultp-admin-shared.css', array(), ULTP_VER );
		wp_enqueue_script( 'ultp-admin-shared-script', ULTP_URL . 'assets/js/ultp-admin-shared.js', array( 'jquery' ), ULTP_VER, true );
		wp_localize_script( 'ultp-admin-shared-script', 'ultp_admin_menu', array( 'addon_submenus' => Options::get_addon_submenu_visibility() ) );

		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$is_settings       = 'toplevel_page_ultp-settings' === $screen->id;
		$is_wizard         = 'postx_page_ultp-setup-wizard' === $screen->id;
		$post_type         = $screen->post_type;
		$is_postx_post     = in_array( $screen->base, array( 'post', 'edit' ), true ) && in_array( $post_type, array( 'ultp_builder', 'ultp_templates', 'ultp_custom_font' ), true );
		$has_video_metabox = 'post' === $screen->base && 'post' === $post_type && 'true' === ultimate_post()->get_setting( 'ultp_builder' );
		if ( ! $is_settings && ! $is_wizard && ! $is_postx_post && ! $has_video_metabox && ! $screen->is_block_editor() ) {
			return;
		}

		$show_upsell = Xpo::show_upsell();

		$is_woocommerce_active = class_exists( 'WooCommerce' ) ? true : false;

		$option_dependencies = array( 'jquery', 'ultp-admin-shared-script' );
		if ( $is_settings ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			$option_dependencies[] = 'wp-color-picker';
		}

		wp_enqueue_script( 'ultp-option-script', ULTP_URL . 'assets/js/ultp-option.js', $option_dependencies, ULTP_VER, true );
		wp_enqueue_style( 'ultp-option-style', ULTP_URL . 'assets/css/ultp-option.css', array( 'ultp-admin-shared-style' ), ULTP_VER );
		wp_localize_script(
			'ultp-option-script',
			'ultp_option_panel',
			array(
				'url'                => ULTP_URL,
				'version'            => ULTP_VER,
				'show_upsell'      => $show_upsell,
				'security'           => wp_create_nonce( 'ultp-admin-nonce' ),
				'ajax'               => admin_url( 'admin-ajax.php' ),
				'settings'           => ultimate_post()->get_client_settings(),
				'post_type'          => $post_type,
				'saved_template_url' => admin_url( 'admin.php?page=ultp-settings#saved-templates' ),
				'builder_url'        => admin_url( 'admin.php?page=ultp-settings#builder' ),
				'woocommerce'        => $is_woocommerce_active,
			)
		);

		if ( $post_type == 'ultp_custom_font' ) {
			$font_settings = ultimate_post()->get_setting( 'ultp_custom_font' );
			if ( $font_settings == 'true' ) {
				// Pass the font post so uploads send its ID; Custom_Font allows SVG only for that post.
				wp_enqueue_media( array( 'post' => get_the_ID() ) );
			}
		}

		/* === Installation Wizard === */
		if ( $is_wizard ) {
			wp_enqueue_style( 'wp-components' );
			wp_enqueue_script( 'ultp-initial-setup-script', ULTP_URL . 'assets/js/ultp_initial_setup_min.js', array( 'react-jsx-runtime', 'wp-i18n', 'wp-element', 'wp-api-fetch', 'wp-api-request', 'wp-components' ), ULTP_VER, true );
			wp_set_script_translations( 'ultp-initial-setup-script', 'ultimate-post', ULTP_PATH . 'languages/' );
		}

		/* === Builder And Setting Pannel === */
		if ( 'post' === $screen->base && 'ultp_builder' === $post_type ) {
			wp_enqueue_script( 'ultp-conditions-script', ULTP_URL . 'addons/builder/assets/js/conditions.js', array( 'react-jsx-runtime', 'wp-i18n', 'wp-element', 'wp-api-fetch', 'wp-components', 'wp-plugins', 'wp-data', 'wp-editor', 'wp-blocks', 'wp-hooks' ), ULTP_VER, true );
			wp_localize_script(
				'ultp-conditions-script',
				'ultp_condition',
				array(
					'url'         => ULTP_URL,
					'show_upsell'      => $show_upsell,
					'builder_url' => admin_url( 'admin.php?page=ultp-settings#builder' ),
				)
			);
			wp_set_script_translations( 'ultp-conditions-script', 'ultimate-post', ULTP_PATH . 'languages/' );
		}

		/* === Dashboard === */
		if ( $is_settings ) {
			wp_enqueue_style( 'wp-components' );
			wp_enqueue_script( 'ultp-dashboard-script', ULTP_URL . 'assets/js/ultp_dashboard_min.js', array( 'react-jsx-runtime', 'wp-i18n', 'wp-element', 'wp-api-fetch', 'wp-api-request', 'wp-components', 'wp-blocks', 'wp-data', 'wp-hooks' ), ULTP_VER, true );
			wp_localize_script(
				'ultp-dashboard-script',
				'ultp_dashboard_pannel',
				array_merge(
					array(
						'ajax'              => admin_url( 'admin-ajax.php' ),
						'security'          => wp_create_nonce( 'ultp-admin-nonce' ),
						'url'               => ULTP_URL,
						'show_upsell'      => $show_upsell,
						// The menu capability is filterable; restrict saved secrets to administrators.
						'settings'          => current_user_can( 'manage_options' ) ? ultimate_post()->get_setting() : ultimate_post()->get_client_settings(),
						'addons_settings'   => apply_filters( 'ultp_settings', array() ),
						'builder_url'       => admin_url( 'admin.php?page=ultp-settings#builder' ),
						'version'           => ULTP_VER,
						'setup_wizard_link' => admin_url( 'admin.php?page=ultp-setup-wizard' ),
						'pro_outdated'      => defined( 'ULTP_PRO_VER' ) && ( ! defined( 'ULTP_PRO_EDITOR_API' ) || ULTP_PRO_EDITOR_API < ULTP_PRO_MIN_EDITOR_API || Extended_Compat::addon_outdated() ),
						'plugins_url'       => admin_url( 'plugins.php' ),
						'home_url'          => home_url(),
						'generalDiscount'   => get_transient( 'ultp_generalDiscount' ),
						'helloBar'          => Notice::get_hellobar_config(),
						'library_fonts'     => Font_Library::editor_fonts(),
						'theme_fonts'       => Font_Library::editor_theme_fonts(),
					),
					Xpo::get_wow_products_details()
				)
			);
			wp_set_script_translations( 'ultp-dashboard-script', 'ultimate-post', ULTP_PATH . 'languages/' );
		}
	}

	/**
	 * Load the block styles inside the iframed editor canvas.
	 *
	 * Styles enqueued on enqueue_block_editor_assets stay outside the iframe; the canvas
	 * only gets styles enqueued on enqueue_block_assets. Same handles, so no duplicates.
	 *
	 * @return void
	 */
	public function enqueue_block_editor_canvas_styles() {
		if ( ! is_admin() ) {
			return;
		}
		wp_enqueue_style( 'ultp-style', ULTP_URL . 'assets/css/style.min.css', array(), ULTP_VER );
		wp_enqueue_style( 'ultp-blocks-editor-css', ULTP_URL . 'assets/css/blocks.editor.css', array(), ULTP_VER );
		if ( is_rtl() ) {
			wp_enqueue_style( 'ultp-blocks-editor-rtl-css', ULTP_URL . 'assets/css/rtl.css', array(), ULTP_VER );
		}
	}

	/**
	 * Enqueue backend CSS and JS scripts for the block editor.
	 *
	 * @since v.1.0.0
	 * @return void No return value.
	 */
	public function register_block_scripts_editor_area() {
		ultimate_post()->register_scripts_common();
		global $pagenow;
		$depends = 'wp-editor';
		if ( $pagenow === 'widgets.php' ) {
			$depends = 'wp-edit-widgets';
		}
		wp_enqueue_script( 'ultp-blocks-editor-script', ULTP_URL . 'assets/js/editor.blocks.js', array( 'react-jsx-runtime', 'wp-i18n', 'wp-element', 'wp-blocks', 'wp-components', 'wp-api-fetch', 'wp-core-data', 'wp-data', 'wp-dom-ready', 'wp-hooks', $depends ), ULTP_VER, true );
		wp_enqueue_style( 'ultp-blocks-editor-css', ULTP_URL . 'assets/css/blocks.editor.css', array(), ULTP_VER );
		if ( is_rtl() ) {
			wp_enqueue_style( 'ultp-blocks-editor-rtl-css', ULTP_URL . 'assets/css/rtl.css', array(), ULTP_VER );
		}
		$show_upsell = Xpo::show_upsell();
		$post_type   = get_post_type();

		// Custom Font Support Added
		$font_settings = ultimate_post()->get_setting( 'ultp_custom_font' );
		$custom_fonts  = array();
		if ( $font_settings == 'true' ) {
			$args  = array(
				'post_type'   => 'ultp_custom_font',
				'post_status' => 'publish',
				'numberposts' => -1,
				'order'       => 'ASC',
			);
			$posts = get_posts( $args );
			if ( $posts ) {
				foreach ( $posts as $post ) {
					setup_postdata( $post );
					$font = get_post_meta( $post->ID, '_ultp_font_settings', true );

					if ( $font ) {
						array_push(
							$custom_fonts,
							array(
								'title' => $post->post_title,
								'font'  => $font,
							)
						);
					}
				}
				wp_reset_postdata();
			}
		}

		wp_localize_script(
			'ultp-blocks-editor-script',
			'ultp_data',
			array(
				'url'                => ULTP_URL,
				'wp_version'         => get_bloginfo( 'version' ),
				'ajax'               => admin_url( 'admin-ajax.php' ),
				'security'           => wp_create_nonce( 'ultp-admin-nonce' ),
				'hide_import_btn'    => ultimate_post()->get_setting( 'hide_import_btn' ),
				'premium_link'       => Xpo::generate_utm_link(),
				'show_upsell'      => $show_upsell,
				'archive'            => ultimate_post()->is_archive_builder(),
				'settings'           => ultimate_post()->get_client_settings(),
				'post_type'          => $post_type == 'premade' ? 'ultp_builder' : $post_type, // premade used for ultp.wpxpo.com
				'date_format'        => get_option( 'date_format' ),
				'time_format'        => get_option( 'time_format' ),
				'blog'               => get_current_blog_id(),
				'affiliate_id'       => apply_filters( 'ultp_affiliate_id', false ),
				'category_url'       => admin_url( 'edit-tags.php?taxonomy=category' ),
				'disable_image_size' => ultimate_post()->get_setting( 'disable_image_size' ),
				'dark_logo'          => get_option( 'ultp_site_dark_logo' ) ? get_option( 'ultp_site_dark_logo' ) : false,
				'builder_url'        => admin_url( 'admin.php?page=ultp-settings#builder' ),
				'custom_fonts'       => $custom_fonts,
				'library_fonts'      => Font_Library::editor_fonts(),
				'theme_fonts'        => Font_Library::editor_theme_fonts(),
				'editor_api'         => ULTP_EDITOR_API,
				'block_style_api'    => ULTP_BLOCK_STYLE_API,
				'plugins_url'        => admin_url( 'plugins.php' ),
				/**
				 * Whether Specific Posts and Custom Selections show the posts in the order they were picked.
				 * The editor then hides Order By and Order for them, as they have no effect.
				 *
				 * @since 5.2.7
				 * @param bool $selection_order False.
				 */
				'specific_posts_order' => (bool) apply_filters( 'ultp_specific_posts_selection_order', false ),
			)
		);
		wp_set_script_translations( 'ultp-blocks-editor-script', 'ultimate-post', ULTP_PATH . 'languages/' );
	}


	/**
	 * Fire when plugin is first installed.
	 *
	 * @since v.1.0.0
	 * @return void No return value.
	 */
	public function plugin_activation_hook() {
		$data        = get_option( 'ultp_options', array() );
		$currentDate = new \DateTime();
		$currentDate->setTime( 0, 0, 0, 0 );
		$init_data = array(
			'preloader_style'             => 'style1',
			'preloader_color'             => '#037fff',
			'container_width'             => '1140',
			'hide_import_btn'             => '',
			'disable_image_size'          => '',
			'disable_view_cookies'        => '',
			'enable_google_fonts'         => '',
			'ultp_templates'              => 'true',
			'ultp_elementor'              => 'true',
			'ultp_table_of_content'       => 'true',
			'ultp_builder'                => 'true',
			'ultp_dynamic_content'        => 'true',
			'ultp_custom_font'            => 'true',
			'post_grid_1'                 => 'yes',
			'post_grid_2'                 => 'yes',
			'post_grid_3'                 => 'yes',
			'post_grid_4'                 => 'yes',
			'post_grid_5'                 => 'yes',
			'post_grid_6'                 => 'yes',
			'post_grid_7'                 => 'yes',
			'post_list_1'                 => 'yes',
			'post_list_2'                 => 'yes',
			'post_list_3'                 => 'yes',
			'post_list_4'                 => 'yes',
			'post_module_1'               => 'yes',
			'post_module_2'               => 'yes',
			'post_slider_1'               => 'yes',
			'post_slider_2'               => 'yes',
			'heading'                     => 'yes',
			'image'                       => 'yes',
			'taxonomy'                    => 'yes',
			'wrapper'                     => 'yes',
			'news_ticker'                 => 'yes',
			'accordion'                   => 'yes',
			'star_rating'                 => 'yes',
			'youtube_gallery'             => 'yes',
			'builder_advance_post_meta'   => 'yes',
			'builder_archive_title'       => 'yes',
			'builder_author_box'          => 'yes',
			'builder_post_next_previous'  => 'yes',
			'builder_post_author_meta'    => 'yes',
			'builder_post_breadcrumb'     => 'yes',
			'builder_post_category'       => 'yes',
			'builder_post_comment_count'  => 'yes',
			'builder_post_comments'       => 'yes',
			'builder_post_content'        => 'yes',
			'builder_post_date_meta'      => 'yes',
			'builder_post_excerpt'        => 'yes',
			'builder_post_featured_image' => 'yes',
			'builder_post_reading_time'   => 'yes',
			'builder_post_social_share'   => 'yes',
			'builder_post_tag'            => 'yes',
			'builder_post_title'          => 'yes',
			'builder_post_view_count'     => 'yes',
			'save_version'                => wp_rand( 1, 1000 ),
			'activated_date'              => $currentDate->getTimestamp(),
		);
		if ( empty( $data ) ) {
			update_option( 'ultp_options', $init_data );
			$GLOBALS['ultp_settings'] = $init_data;
		} else {
			foreach ( $init_data as $key => $single ) {
				if ( ! isset( $data[ $key ] ) ) {
					$data[ $key ] = $single;
				}
			}
			update_option( 'ultp_options', $data );
			$GLOBALS['ultp_settings'] = $data;
		}
		if ( ! get_transient( 'wpxpo_installation_date' ) ) {
			set_transient( 'wpxpo_installation_date', 'yes', 5 * DAY_IN_SECONDS ); // 5 Days Notice
		}
	}

	/**
	 * Run the shortcodes of a synced pattern rendered inside a PostX template (Site Builder template
	 * or [postx_template]).
	 *
	 * PostX runs shortcodes before blocks there, so visitor input in block output (search query,
	 * comments) is never parsed as a shortcode; the content of a synced pattern only appears when its
	 * block renders, after that pass. Only the shortcodes written in the pattern's own saved content
	 * are run, each where its text appears in the pattern's output.
	 *
	 * @since 5.2.7
	 * @param string $block_content Rendered synced pattern.
	 * @param array  $block         Parsed block.
	 * @return string
	 */
	public function pattern_shortcodes( $block_content, $block ) {
		if ( Functions::$rendering_template < 1 || empty( $block['attrs']['ref'] ) || false === strpos( $block_content, '[' ) ) {
			return $block_content;
		}
		$pattern = get_post( absint( $block['attrs']['ref'] ) );
		if ( ! $pattern || 'wp_block' !== $pattern->post_type || false === strpos( $pattern->post_content, '[' ) ) {
			return $block_content;
		}
		if ( ! preg_match_all( '/' . get_shortcode_regex() . '/', $pattern->post_content, $matches ) ) {
			return $block_content;
		}
		foreach ( array_unique( $matches[0] ) as $shortcode ) {
			if ( false !== strpos( $block_content, $shortcode ) ) {
				$block_content = str_replace( $shortcode, do_shortcode( $shortcode ), $block_content );
			}
		}
		return $block_content;
	}

	/**
	 * Add the Table of Contents' heading tags as a data attribute, so ultp.js can build the list
	 * from the post content: in a Site Builder template, or when the saved list is empty.
	 *
	 * @since 5.2.7
	 * @param string $block_content Rendered block.
	 * @param array  $block         Parsed block.
	 * @return string
	 */
	public function toc_heading_tags( $block_content, $block ) {
		$in_builder = class_exists( '\\ULTP\\Functions' ) && Functions::$rendering_builder > 0;
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) || ( ! $in_builder && false !== strpos( $block_content, 'ultp-toc-lists' ) ) ) {
			return $block_content;
		}
		$tags = isset( $block['attrs']['tag'] ) ? json_decode( $block['attrs']['tag'], true ) : null;
		$tags = is_array( $tags ) ? array_intersect( $tags, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) ) : array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
		$html = new \WP_HTML_Tag_Processor( $block_content );
		if ( $tags && $html->next_tag( array( 'class_name' => 'ultp-block-toc' ) ) ) {
			$html->set_attribute( 'data-tags', implode( ',', $tags ) );
			return $html->get_updated_html();
		}
		return $block_content;
	}
}
