<?php
/**
 * Filters that widen what wp_kses() keeps.
 *
 * @package ULTP\Compatibility\Kses
 * @since 5.1.9
 */

namespace ULTP\Includes\Compatibility\Kses;

defined( 'ABSPATH' ) || exit;

/**
 * The core kses filters PostX hooks to keep the markup and CSS its blocks print: SVG tags, a few CSS
 * properties and functions, and the protocol check on the Social Share link's `url` attribute.
 *
 * @since 5.1.9 Moved from ULTP_Initialization.
 */
class Kses_Filters {

	/**
	 * Register the filters.
	 *
	 * @since 5.1.9
	 */
	public function __construct() {
		add_filter( 'safe_style_css', array( $this, 'ultp_handle_safe_style_css' ) );  // support for css used in svg icon.
		add_filter( 'wp_kses_allowed_html', array( $this, 'ultp_handle_allowed_html' ), 99, 2 );   // support for svg icon used in list, row, icon block.
		add_filter( 'wp_kses_uri_attributes', array( $this, 'ultp_kses_uri_attributes' ) );   // protocol check for the Social Share link's url attribute.
		add_filter( 'safecss_filter_attr_allow_css', array( $this, 'ultp_safecss_allow_css' ), 10, 2 );   // colour, filter and timing functions in style="".
	}

	/**
	 * Add support for CSS to use SVG.
	 *
	 * @since 4.0.0
	 * @param ARRAY $styles The allowed CSS styles.
	 * @return ARRAY Modified allowed CSS styles.
	 */
	public function ultp_handle_safe_style_css( $styles ) {
		// Properties in block markup that core does not list: transitions, the News Ticker's and the
		// loading spinner's animation-delay, and the Tabs block's order. Allowed for everyone, so they are
		// kept when rendered content is filtered by wp_kses() for a visitor.
		$styles = array_merge(
			$styles,
			array(
				'transition',
				'transition-property',
				'transition-duration',
				'transition-timing-function',
				'transition-delay',
				'animation-delay',
				'order',
			)
		);
		if ( ! is_multisite() && ! current_user_can( 'edit_posts' ) ) {
			return $styles;
		}
		return array_merge(
			$styles,
			array(
				'opacity',
				// for SVG gradients.
				// 'stop-opacity',
				// 'stop-color',
			)
		);
	}

	/**
	 * Treat an attribute named `url` as a URL in wp_kses(), like `href`.
	 *
	 * The Social Share block's links carry the share URL in a `url` attribute, which ultp.js passes
	 * to window.open(). Listed here, wp_kses() removes a javascript: or other disallowed protocol
	 * from it, as it does for href.
	 *
	 * @since 5.1.4
	 * @param string[] $attributes Attribute names whose values are URLs.
	 * @return string[]
	 */
	public function ultp_kses_uri_attributes( $attributes ) {
		if ( is_array( $attributes ) && ! in_array( 'url', $attributes, true ) ) {
			$attributes[] = 'url';
		}
		return $attributes;
	}

	/**
	 * Allow colour, filter and timing functions in style="" values.
	 *
	 * Core's safecss_filter_attr() rejects any `(` outside var(), calc() and a few others, so it drops
	 * `background-color:rgba(0, 0, 0, 0)`, which core's text colour format writes on <mark>, as well as
	 * `filter:blur(4px)` and `transition:all .3s cubic-bezier(…)`. Each of these functions is removed
	 * from the test string when its arguments are only numbers, units, names, `#`, `,`, `/` and spaces,
	 * innermost first (drop-shadow(… rgba(…))); then core's own check runs on what is left.
	 *
	 * @since 5.1.4
	 * @param bool   $allow_css       Whether core considers the CSS safe.
	 * @param string $css_test_string The CSS declaration, with url(), var(), calc() etc. removed.
	 * @return bool
	 */
	public function ultp_safecss_allow_css( $allow_css, $css_test_string ) {
		if ( $allow_css || ! is_string( $css_test_string ) ) {
			return $allow_css;
		}

		$functions = 'rgba?|hsla?|hwb|lab|lch|oklab|oklch'
			. '|blur|brightness|contrast|drop-shadow|grayscale|hue-rotate|invert|opacity|saturate|sepia'
			. '|cubic-bezier|steps';
		for ( $i = 0; $i < 3; $i++ ) {
			$stripped = preg_replace( '/\b(?:' . $functions . ')\([\w\s.,%#\/+-]*\)/i', '', $css_test_string );
			if ( null === $stripped || $stripped === $css_test_string ) {
				break;
			}
			$css_test_string = $stripped;
		}

		// The same test as safecss_filter_attr().
		return 0 === preg_match( '%[\\\(&=}]|/\*%', $css_test_string );
	}

	/**
	 * Add support for HTML tags to use SVG.
	 *
	 * SVG is added to the 'post' context (saved post content and rendered blocks, which
	 * rendered_content_allowed_html() builds on) for everyone, and to other contexts only for users who
	 * can edit posts. Multisite no longer widens other contexts, so e.g. pre_comment_content stays as core sets it.
	 *
	 * @since 4.0.0
	 * @param ARRAY  $tags The allowed HTML tags.
	 * @param STRING $context The context for allowed HTML.
	 * @return ARRAY Modified allowed HTML tags.
	 */
	public function ultp_handle_allowed_html( $tags, $context ) {
		if ( 'post' !== $context && ! current_user_can( 'edit_posts' ) ) {
			return $tags;
		}
		if ( ! isset( $tags['svg'] ) ) {
			$tags['svg'] = array_merge(
				array(
					'xmlns'               => true,
					// 'xmlns:xlink'   => true,
					// 'xlink:href'     => true,
					// 'xml:id'     => true,
					// 'xlink:title'    => true,
					// 'xml:space'  => true,
					'viewbox'             => true,
					'enable-background'   => true,
					'version'             => true,
					'preserveaspectratio' => true,
					'fill'                => true,
				)
			);
		}
		if ( ! isset( $tags['path'] ) || ! is_array( $tags['path'] ) ) {
			$tags['path'] = array();
		}

		$tags['path'] = array_merge(
			$tags['path'],
			array(
				'd'                 => true,
				'stroke'            => true,
				'stroke-miterlimit' => true,
				'data-original'     => true,
				'class'             => true,
				'transform'         => true,
				'style'             => true,
				'opacity'           => true,
				'fill'              => true,
				'stroke-width'      => true,
				'stroke-linecap'    => true,
				'stroke-linejoin'   => true,
			)
		);

		if ( ! isset( $tags['g'] ) ) {
			$tags['g'] = array(
				'transform' => true,
				'clip-path' => true,
			);
		}
		if ( ! isset( $tags['clippath'] ) ) {
			$tags['clippath'] = array();
		}
		if ( ! isset( $tags['defs'] ) ) {
			$tags['defs'] = array();
		}
		if ( ! isset( $tags['rect'] ) ) {
			$tags['rect'] = array(
				'rx'        => true,
				'height'    => true,
				'width'     => true,
				'transform' => true,
				'x'         => true,
				'fill'      => true,
			);
		}
		if ( ! isset( $tags['circle'] ) ) {
			$tags['circle'] = array(
				'cx'        => true,
				'cy'        => true,
				'transform' => true,
				'r'         => true,
			);
		}
		if ( ! isset( $tags['polygon'] ) ) {
			$tags['polygon'] = array(
				'points' => true,
			);
		}
		if ( ! isset( $tags['lineargradient'] ) ) {
			$tags['lineargradient'] = array(
				'gradienttransform' => true,
				'id'                => true,
			);
		}
		if ( ! isset( $tags['stop'] ) ) {
			$tags['stop'] = array(
				'offset'       => true,
				'stop-color'   => true,
				'style'        => true,
				'stop-opacity' => true,
			);
		}
		return $tags;
	}
}
