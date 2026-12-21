<?php
defined( 'ABSPATH' ) || exit;

/**
 * Divi 5 loads its module framework (ET_Builder_Module) only when a page uses a module whose
 * slug it has stored, so PostX's module is added to that list. Divi itself stores the list
 * only when a theme or plugin is activated.
 *
 * @since 5.2.7
 * @return void
 */
function ultp_divi_register_module_slug() {
	if ( ! function_exists( 'et_get_option' ) || ! function_exists( 'et_update_option' ) ) {
		return;
	}
	$slugs = et_get_option( 'all_third_party_shortcode_slugs', false );
	if ( is_array( $slugs ) && ! in_array( 'ultp_postx_template', $slugs, true ) ) {
		$slugs[] = 'ultp_postx_template';
		et_update_option( 'all_third_party_shortcode_slugs', $slugs );
	}
}

function ultp_divi_builder() {
	if ( ultimate_post()->get_setting( 'ultp_divi' ) == 'true' ) {
		// Divi 5: the module framework is not loaded yet; divi.php waits for et_builder_ready.
		$divi_5 = ! class_exists( 'ET_Builder_Module' ) && function_exists( 'et_load_shortcode_framework' );
		if ( class_exists( 'ET_Builder_Module' ) || $divi_5 ) {
			require_once ULTP_PATH . '/addons/divi/divi.php';
			if ( $divi_5 ) {
				ultp_divi_register_module_slug();
			}

			$action  = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended	
			$post_id = isset( $_GET['post'] ) ? sanitize_text_field( wp_unslash( $_GET['post'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended	
			if ( $action && $post_id ) {
				if ( get_post_type( $post_id ) == 'ultp_templates' ) {
					add_filter( 'et_builder_enable_classic_editor', '__return_false' );
				}
			}
		}
	}
}
add_action( 'init', 'ultp_divi_builder' );
