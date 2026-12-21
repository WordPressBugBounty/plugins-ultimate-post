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
			'adEnable'       => false,
			'adCode'         => '',
			'adAfter'        => 3,
			'adRepeat'       => 0,
			'adMax'          => 1,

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
						// The post's rendered content (the_content), filtered by wp_kses() with its <noscript> fallbacks kept (WordPress 7.2+ parser), then the block's ads.
						$content .= $this->insert_ads( ultimate_post()->kses_rendered_content( $post_content ), $attr );
					$content     .= '</div>';
				$wrapper_after   .= '</div>';
			$wrapper_after       .= '</div>';
		}
		return $wrapper_before . $content . $wrapper_after;
	}

	/**
	 * Insert the block's ad code after the chosen paragraphs of the post content.
	 *
	 * The ad code is output as saved. WordPress runs block attributes through wp_kses() when a
	 * user without the unfiltered_html capability saves them, so only such users can save scripts.
	 *
	 * @since 5.2.7
	 * @param string $content Post content, already filtered.
	 * @param array  $attr    Block attributes.
	 * @return string
	 */
	private function insert_ads( $content, $attr ) {
		$code = is_string( $attr['adCode'] ) ? trim( $attr['adCode'] ) : '';
		if ( ! filter_var( $attr['adEnable'], FILTER_VALIDATE_BOOLEAN ) || '' === $code || is_admin() || is_feed() ) {
			return $content;
		}
		$after  = max( 1, absint( $attr['adAfter'] ) );
		$repeat = absint( $attr['adRepeat'] );
		$max    = $repeat ? max( 1, absint( $attr['adMax'] ) ) : 1;
		$ad     = '<div class="ultp-content-ad">' . do_shortcode( $code ) . '</div>';

		$parts  = explode( '</p>', $content );
		$last   = count( $parts ) - 1; // No ad after the final paragraph.
		$out    = '';
		$placed = 0;
		foreach ( $parts as $i => $part ) {
			$out .= $part;
			if ( $i === $last ) {
				break;
			}
			$out .= '</p>';
			$n    = $i + 1;
			if ( $placed < $max && ( $n === $after || ( $repeat && $n > $after && 0 === ( $n - $after ) % $repeat ) ) ) {
				$out .= $ad;
				++$placed;
			}
		}
		return $out;
	}
}
