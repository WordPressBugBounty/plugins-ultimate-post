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
		$post_id  = isset( $post->ID ) ? $post->ID : '';
		$isEnable = apply_filters( 'ultp_view_cookies', true );
		// add_filter( 'ultp_view_cookies', '__return_false' );
		$cookies_disable = ultimate_post()->get_setting( 'disable_view_cookies' );
		if ( $post_id && $isEnable && $cookies_disable != 'yes' ) {
			$has_cookie = isset( $_COOKIE[ 'ultp_view_' . $post_id ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ 'ultp_view_' . $post_id ] ) ) : false;
			if ( ! $has_cookie ) {
				$count = (int) get_post_meta( $post_id, '_ultp_post_views_count', true );
				update_post_meta( $post_id, '_ultp_post_views_count', $count ? (int) $count + 1 : 1 );
				setcookie( 'ultp_view_' . $post_id, 1, time() + 86400, COOKIEPATH ); // 1 days cookies
			}
		}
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
