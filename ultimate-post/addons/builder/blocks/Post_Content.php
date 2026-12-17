<?php
namespace ULTP\blocks;

defined( 'ABSPATH' ) || exit;

class Post_Content {
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
	}
	public function get_attributes() {

		return array(
			'blockId'        => '',

			// --------------------------
			// Advanced Settings
			// --------------------------
			'advanceId'      => '',
			'advanceZindex'  => '',
			'hideExtraLarge' => false,
			'hideDesktop'    => false,
			'hideTablet'     => false,
			'hideMobile'     => false,
		);
	}

	public function register() {
		register_block_type(
			'ultimate-post/post-content',
			array(
				'editor_script'   => 'ultp-blocks-editor-script',
				'editor_style'    => 'ultp-blocks-editor-css',
				'render_callback' => array( $this, 'content' ),
			)
		);
	}
	public function content( $attr, $noAjax ) {
		$attr = wp_parse_args( $attr, $this->get_attributes() );

		$post_id        = get_the_ID();
		$block_name     = 'post-content';
		$wrapper_before = $wrapper_after = $content = '';
		$post_content   = get_the_content();
		$post_type      = get_post_type();
		if ( $post_type != 'ultp_builder' && $post_type != 'revision' && $post_type != 'premade' ) { // premade used for ultp.wpxpo.com
			$post_content = apply_filters( 'the_content', $post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
			$post_content = str_replace( ']]>', ']]&gt;', $post_content );
		}
		if ( $post_content ) {

			$attr['className'] = isset( $attr['className'] ) && $attr['className'] ? preg_replace( '/[^A-Za-z0-9_ -]/', '', $attr['className'] ) : '';
			$attr['align']     = isset( $attr['align'] ) && $attr['align'] ? preg_replace( '/[^A-Za-z0-9_ -]/', '', $attr['align'] ) : '';
			$attr['advanceId'] = isset( $attr['advanceId'] ) ? sanitize_html_class( $attr['advanceId'] ) : '';
			$attr['blockId']   = isset( $attr['blockId'] ) ? sanitize_html_class( $attr['blockId'] ) : '';

			// from v.2.9.7 for Loading Post Content Css
			do_action(
				'ultp_enqueue_postx_block_css',
				array(
					'post_id' => $post_id,
					'css'     => '',
				)
			);

			$wrapper_before      .= '<div ' . ( $attr['advanceId'] ? 'id="' . esc_attr( $attr['advanceId'] ) . '" ' : '' ) . ' class="wp-block-ultimate-post-' . esc_attr( $block_name ) . ' ultp-block-' . esc_attr( $attr['blockId'] ) . ( $attr['className'] ? ' ' . esc_attr( $attr['className'] ) : '' ) . '' . ( $attr['align'] ? ' align' . esc_attr( $attr['align'] ) : '' ) . '">';
				$wrapper_before  .= '<div class="ultp-block-wrapper">';
					$content     .= '<div class="ultp-builder-content" data-postid="' . esc_attr( $post_id ) . '">';
						// The post's rendered content (the_content), filtered by wp_kses() with its <noscript> fallbacks kept (WordPress 7.2+ parser).
						$content .= ultimate_post()->kses_rendered_content( $post_content );
					$content     .= '</div>';
				$wrapper_after   .= '</div>';
			$wrapper_after       .= '</div>';
		}
		return $wrapper_before . $content . $wrapper_after;
	}
}
