<?php
defined( 'ABSPATH' ) || exit;

class PostXOxygenElement extends OxyEl {

	function init() {
		// Do some initial things here.
	}

	function afterInit() {
		$this->removeApplyParamsButton();
	}

	function name() {
		return __( 'PostX Templates', 'ultimate-post' );
	}

	function slug() {
		return 'postx-templates';
	}

	function icon() {
		return ULTP_URL . 'addons/oxygen/icon.svg';
	}

	function button_place() {
		// return "interactive";
	}

	function button_priority() {
		return 9;
	}


	function render( $options, $defaults, $content ) {
		$templates = $options['templates'];

		if ( $templates ) {
			if ( isset( $_GET['action'] ) && strpos( sanitize_key( $_GET['action'] ), 'oxy_render_oxy' ) !== false ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only Oxygen editor detection.
				ultimate_post()->print_inline_css( $templates, true );
			} else {
				// Front end: enqueue the template's CSS, as the [postx_template] shortcode does. Blocks
				// without a saved currentPostId (YouTube Gallery) would otherwise render unstyled.
				do_action(
					'ultp_enqueue_postx_block_css',
					array(
						'post_id' => absint( $templates ),
						'css'     => '',
					)
				);
			}

			$args     = array(
				'p'         => $templates,
				'post_type' => 'ultp_templates',
			);
			$the_query = new \WP_Query( $args );
			if ( $the_query->have_posts() ) {
				while ( $the_query->have_posts() ) {
					$the_query->the_post();
					the_content();
				}
				wp_reset_postdata();
			}
		} elseif ( isset( $_GET['action'] ) && strpos( sanitize_key( $_GET['action'] ), 'oxy_render_oxy' ) !== false ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only Oxygen editor detection.
			// @codingStandardsIgnoreLine
				echo '<p style="text-align:center;">' . sprintf( esc_html__( 'Pick a Template from your saved ones. Or create a template from: %s.', 'ultimate-post' ) . ' ', '<strong><i>' . esc_html__( 'Dashboard > PostX > Saved Templates', 'ultimate-post' ) . '</i></strong>' ) . '</p>';
		}
	}

	function controls() {
		$this->addOptionControl(
			array(
				'type'    => 'dropdown',
				'name'    => esc_html__( 'Select Your Template', 'ultimate-post' ),
				'slug'    => 'templates',
				'default' => '',
			)
		)->setValue( ultimate_post()->get_all_lists( 'ultp_templates' ) )->rebuildElementOnChange();
	}

	function defaultCSS() {
		ultimate_post()->register_scripts_common();
	}
}

new PostXOxygenElement();
