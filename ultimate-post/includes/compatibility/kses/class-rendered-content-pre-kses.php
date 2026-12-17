<?php
/**
 * Clean-up of rendered content before wp_kses() filters it.
 *
 * @package ULTP\Compatibility\Kses
 * @since 5.1.9
 */

namespace ULTP\Includes\Compatibility\Kses;

defined( 'ABSPATH' ) || exit;

use ULTP\CSS_Sanitizer;

/**
 * Handles the <style>, <script> and <noscript> elements in rendered content on `pre_kses`, for the
 * wp_kses() calls that use Rendered_Content_Allowed_Html::get().
 *
 * @since 5.1.9 Moved from ULTP_Initialization.
 */
class Rendered_Content_Pre_Kses {

	/**
	 * Register the filter.
	 *
	 * @since 5.1.9
	 */
	public function __construct() {
		// Priority 9: before core's wp_pre_kses_less_than() (10), which encodes the `<!--` of a comment that
		// has a `<` before its first `>`, and so prints the comment as text.
		add_filter( 'pre_kses', array( $this, 'ultp_pre_kses_rendered_content' ), 9, 2 );   // no <style>/<script> code shown as text in rendered content.
	}

	/**
	 * How many <noscript> bodies are being filtered at once (ultp_filter_rendered_element() filters them recursively).
	 *
	 * @var int
	 */
	private $noscript_depth = 0;

	/**
	 * Take the <style>, <script> and <noscript> elements out of rendered content before wp_kses() filters it.
	 *
	 * Runs only for wp_kses() calls with rendered_content_allowed_html(). That list has <script> and
	 * <noscript> only in the forms below, so wp_kses() would otherwise print their code as text or drop
	 * their tags:
	 * - A <script> is kept only when it is the embed code of a known provider: an empty body and an https
	 *   src that is one of the exact script files in ultp_embed_script_sources(). Any other <script> is
	 *   removed whole, so inline JavaScript in content is still never printed.
	 * - A <noscript> is kept with its markup. Any "</noscript" inside it is removed, so the browser cannot
	 *   leave the noscript's raw-text state early and read the rest as markup.
	 * - The CSS of a <style>, such as the one the Pagination block saves from the Site Editor's Patterns
	 *   screen, is added with wp_add_inline_style() instead, so it still applies.
	 * - An HTML comment is kept, with every `<` and `>` in it encoded. Nothing inside a comment is shown by
	 *   the browser, so this changes nothing on the page, and wp_kses() can no longer print it as text.
	 *
	 * If the filtering cannot finish, nothing is returned.
	 *
	 * @since 5.1.4
	 * @since 5.2.6 Element bodies are read without backtracking, so a large <style>, <script> or <noscript>
	 *              cannot reach the PCRE backtrack limit and blank the content.
	 * @param string       $content      Content passed to wp_kses().
	 * @param array|string $allowed_html Allowed tags, or a context name.
	 * @return string
	 */
	public function ultp_pre_kses_rendered_content( $content, $allowed_html ) {
		if ( ! is_string( $content ) || ! is_array( $allowed_html ) || ! preg_match( '/<\/?(?:script|noscript)\b|<style\b|<!--/i', $content ) ) {
			return $content;
		}
		if ( ultimate_post()->rendered_content_allowed_html() !== $allowed_html ) {
			return $content;
		}

		// Removing an element can join the text on either side into a new tag, such as
		// `<scr<script>x</script>ipt>`, so repeat the filter until a pass changes nothing.
		// An HTML comment is matched first and whole, so a comment that mentions an element, such as
		// `<!-- the <script> below -->`, is not cut at that text along with its `-->` and the markup after it.
		// Every body (a comment's, a <style>'s, a <script>'s, a <noscript>'s) is read up to its first end
		// without backtracking, so long content cannot reach the PCRE backtrack limit, which would make the
		// filter return nothing.
		$pattern = '@'
			. '(?P<comment><!--)(?P<comment_body>[^-]*+(?:-(?!->)[^-]*+)*+)(?:-->|\z)'
			. '|(?P<style><style\b[^>]*>)(?P<css>(?:[^<]++|<(?!/style\b))*+)</style\b[^>]*>'
			. '|<style\b[^>]*>'
			. '|(?P<embed><script\b[^>]*>)\s*</script\b[^>]*>'
			. '|<script\b[^>]*>(?:[^<]++|<(?!/script\b))*+</script\b[^>]*>'
			. '|<script\b[^>]*>'
			. '|</script\b[^>]*>'
			. '|(?P<noscript><noscript\b[^>]*>)(?P<body>(?:[^<]++|<(?!/noscript\b))*+)</noscript\b[^>]*>'
			. '|<noscript\b[^>]*>'
			. '|</noscript\b[^>]*>'
			. '@is';

		for ( $pass = 0; $pass < 50; $pass++ ) {
			$filtered = preg_replace_callback(
				$pattern,
				function ( $element ) {
					return $this->ultp_filter_rendered_element( $element );
				},
				$content
			);
			if ( null === $filtered ) {
				return '';
			}
			if ( $filtered === $content ) {
				return $content;
			}
			$content = $filtered;
		}
		return '';
	}

	/**
	 * Filter rendered content with wp_kses() and rendered_content_allowed_html(), keeping its <noscript> elements.
	 *
	 * Since WordPress 7.2, wp_kses() parses with the HTML API, and that parser stops at the first <noscript>
	 * opening tag: everything from there to the end of the content is dropped. Image lazy-load plugins
	 * (SiteGround Optimizer, for example) add a <noscript> fallback after every <img> on `the_content`, so a
	 * saved template run through the_content and then wp_kses() lost everything after its first image.
	 *
	 * Each <noscript> is therefore taken out before wp_kses(), with its body filtered as content of its own
	 * (as ultp_pre_kses_rendered_content() does), and put back after it. The placeholder is an empty <span>
	 * with an attribute holding a random key made for this call, so content cannot forge one, and wp_kses()
	 * decides where it may stand: a placeholder that does not come out as that exact element is dropped,
	 * with its <noscript>. HTML comments and elements whose content is raw text (<textarea>, <title>,
	 * <script>, <style> and the like) are matched first and left as they are, so a <noscript> written inside
	 * one is not taken out of it. Nothing is read with backtracking, and if matching still fails, the
	 * content goes to wp_kses() as it is, so the template is never blanked.
	 *
	 * With the legacy parser, this is wp_kses() and nothing more.
	 *
	 * Lazy-load placeholders are kept too: wp_kses() removes the "data:" protocol from every URL, so
	 * a placeholder such as src="data:image/gif;base64,..." (WP Rocket) or src="data:image/svg+xml,..."
	 * (SiteGround Optimizer) came out as a relative URL, which the browser requested from the site (a 404).
	 * See protect_image_data_uris() for what is kept.
	 *
	 * @since 5.2.6
	 * @param string $content Rendered content, such as the_content output.
	 * @return string Filtered content.
	 */
	public static function kses_rendered_content( $content ) {
		$content = (string) $content;
		if ( false === stripos( $content, 'data:' ) && false === stripos( $content, 'data&#' ) ) {
			return self::kses_keeping_noscripts( $content );
		}

		$key       = strtolower( wp_generate_password( 16, false, false ) );
		$data_uris = array();
		$protected = self::protect_image_data_uris( $content, $key, $data_uris );
		$filtered  = self::kses_keeping_noscripts( $protected );
		if ( empty( $data_uris ) ) {
			return $filtered;
		}

		$restored = preg_replace_callback(
			'@#ultp-data-uri-' . preg_quote( $key, '@' ) . '-(\d+)@',
			function ( $match ) use ( $data_uris ) {
				$index = (int) $match[1];
				return isset( $data_uris[ $index ] ) ? esc_attr( $data_uris[ $index ] ) : '';
			},
			$filtered
		);
		return null === $restored ? $filtered : $restored;
	}

	/**
	 * Take image data: URLs out of the src attribute of each <img>, so wp_kses() does not strip their "data:".
	 *
	 * Only a src that is a data: URL of an image type is taken out, and only when it is made of plain URL
	 * characters (so no quote, "<", ">", "&", backslash, space or control character). An image loaded from
	 * <img src> never runs script, so an SVG is safe there. Every other data: URL, a src of another type
	 * (text/html, for example) and data: in href or any other attribute are left for wp_kses() to strip.
	 * Each one taken out becomes "#ultp-data-uri-KEY-N", with a random key made for this call, so content
	 * cannot forge one; kses_rendered_content() puts it back, escaped, after wp_kses().
	 *
	 * @since 5.2.6
	 * @param string $content   Content to filter.
	 * @param string $key       Random key for this call.
	 * @param array  $data_uris Filled with the URLs taken out, by index.
	 * @return string Content with those URLs replaced. On a matching failure, the content as it is.
	 */
	private static function protect_image_data_uris( $content, $key, &$data_uris ) {
		$result = preg_replace_callback(
			'@<img\b(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>@i',
			function ( $tag ) use ( $key, &$data_uris ) {
				$tag_result = preg_replace_callback(
					// Each attribute in turn (name, then an optional value), so a "src=" inside another value is passed over.
					'@(?<=[\s"\'])(?P<name>[^\s"\'>/=]++)(?P<eq>\s*+=\s*+)(?:"(?P<dq>[^"]*+)"|\'(?P<sq>[^\']*+)\'|(?P<uq>[^\s"\'>]++))|(?<=[\s"\'])[^\s"\'>/=]++@i',
					function ( $attr ) use ( $key, &$data_uris ) {
						if ( ! isset( $attr['eq'] ) || 'src' !== strtolower( $attr['name'] ) ) {
							return $attr[0];
						}
						if ( isset( $attr['uq'] ) && '' !== $attr['uq'] ) {
							$value = $attr['uq'];
						} elseif ( isset( $attr['sq'] ) && '' !== $attr['sq'] ) {
							$value = $attr['sq'];
						} else {
							$value = $attr['dq'];
						}
						$decoded = trim( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						if ( ! preg_match( '#^data:image/(?:png|gif|jpe?g|webp|avif|bmp|svg\+xml)(?:;[a-z0-9_.+=-]++)*+,[A-Za-z0-9+/=%._~!$\'()*,;:@?-]*+$#iD', $decoded ) ) {
							return $attr[0];
						}
						$index               = count( $data_uris );
						$data_uris[ $index ] = $decoded;
						return $attr['name'] . $attr['eq'] . '"#ultp-data-uri-' . $key . '-' . $index . '"';
					},
					$tag[0]
				);
				return null === $tag_result ? $tag[0] : $tag_result;
			},
			$content
		);
		if ( null === $result ) {
			$data_uris = array();
			return $content;
		}
		return $result;
	}

	/**
	 * wp_kses() with rendered_content_allowed_html(), keeping <noscript> elements (see kses_rendered_content()).
	 *
	 * @since 5.2.6
	 * @param string $content Rendered content.
	 * @return string Filtered content.
	 */
	private static function kses_keeping_noscripts( $content ) {
		$allowed_html = ultimate_post()->rendered_content_allowed_html();
		$content      = (string) $content;

		// Same check as wp_kses(): the HTML API parser is used only when this filter returns false.
		$uses_html_api = function_exists( 'wp_sanitize_html_kses' ) && ! apply_filters( 'wp_kses_force_legacy_parser', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		if ( ! $uses_html_api || false === stripos( $content, '<noscript' ) ) {
			return wp_kses( $content, $allowed_html );
		}

		$key       = strtolower( wp_generate_password( 16, false, false ) );
		$noscripts = array();
		// In order: a comment; an element whose content is raw text, whole; a <noscript> element; any other
		// tag whole (with its quoted attribute values). So "<noscript>" written inside a comment, a raw-text
		// element or an attribute value is passed over and left to wp_kses(). Every part is possessive.
		$pattern   = '@'
			. '<!--[^-]*+(?:-(?!->)[^-]*+)*+(?:-->|\z)'
			. '|<(?P<raw>script|style|textarea|title|xmp|iframe|noembed|noframes)\b(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>(?:[^<]++|<(?!/(?P=raw)\b))*+(?:</(?P=raw)\b[^>]*+>|\z)'
			. '|<noscript\b(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>(?P<body>(?:[^<]++|<(?!/noscript\b))*+)</noscript\b[^>]*+>'
			. '|</?[a-z][^\s/>]*+(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>'
			. '@is';

		$tokenized = preg_replace_callback(
			$pattern,
			function ( $match ) use ( $key, $allowed_html, &$noscripts ) {
				if ( ! isset( $match['body'] ) || 0 !== stripos( $match[0], '<noscript' ) ) {
					return $match[0]; // A comment, a raw-text element or another tag: left for wp_kses() and ultp_pre_kses_rendered_content().
				}
				// No "</noscript" may stay in the body, so the browser cannot leave the noscript's raw-text
				// state early. A lone <noscript> opener left in it is removed by ultp_pre_kses_rendered_content().
				$body = preg_replace( '@</noscript@i', '', $match['body'] );
				if ( null === $body ) {
					return '';
				}
				$clean = wp_kses( $body, $allowed_html );
				if ( false !== stripos( $clean, '<noscript' ) || false !== stripos( $clean, '</noscript' ) ) {
					return '';
				}
				$index               = count( $noscripts );
				$noscripts[ $index ] = '<noscript>' . $clean . '</noscript>';
				return '<span data-ultp-noscript="' . $key . '-' . $index . '"></span>';
			},
			$content
		);
		if ( null === $tokenized ) {
			// Never blank the template: fall back to plain wp_kses().
			return wp_kses( $content, $allowed_html );
		}

		$filtered = wp_kses( $tokenized, $allowed_html );

		$restored = preg_replace_callback(
			'@<span data-ultp-noscript="' . preg_quote( $key, '@' ) . '-(\d+)"></span>@',
			function ( $match ) use ( &$noscripts ) {
				$index = (int) $match[1];
				if ( ! isset( $noscripts[ $index ] ) ) {
					return '';
				}
				$noscript = $noscripts[ $index ];
				unset( $noscripts[ $index ] ); // Each placeholder is put back once.
				return $noscript;
			},
			$filtered
		);

		return null === $restored ? $filtered : $restored;
	}

	/**
	 * Replacement for one match of the pattern in ultp_pre_kses_rendered_content().
	 *
	 * @since 5.1.4
	 * @param array $element preg match, with the named groups comment, comment_body, style, css, embed,
	 *                       noscript and body.
	 * @return string Text to keep in place of the match.
	 */
	private function ultp_filter_rendered_element( $element ) {
		if ( ! empty( $element['comment'] ) ) {
			/*
			 * Kept as a comment, with every `<` and `>` in it encoded:
			 * - No element can start inside it, and `<!-->` or `--!>`, where the browser ends a comment early,
			 *   no longer end it.
			 * - wp_pre_kses_less_than() no longer encodes the comment's own `<!--` because of a `<` in it.
			 * - The legacy wp_kses() parser ends a comment that spans lines at its first `>`, and prints the
			 *   rest as text. The only `>` left is the one of `-->`.
			 * A comment that is never closed is closed at the end of the content, so it is not printed as text.
			 */
			return '<!--' . str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), $element['comment_body'] ) . '-->';
		}
		if ( ! empty( $element['style'] ) ) {
			$this->enqueue_content_css( $element['css'] );
			return '';
		}
		if ( ! empty( $element['embed'] ) ) {
			return $this->ultp_is_embed_script_tag( $element['embed'] ) ? $element[0] : '';
		}
		if ( ! empty( $element['noscript'] ) ) {
			// The body is filtered as content of its own, so its scripts and styles are handled as well. The
			// closing tag is added after that output, so it cannot end up inside an attribute of the body.
			$body = preg_replace( '@</noscript@i', '', $element['body'] );
			if ( null === $body || $this->noscript_depth >= 3 ) {
				return '';
			}
			++$this->noscript_depth;
			$clean = wp_kses( $body, ultimate_post()->rendered_content_allowed_html() );
			--$this->noscript_depth;
			return '<noscript>' . $clean . '</noscript>';
		}
		// A <script> or <noscript> with a body, or an opening or closing tag on its own.
		return '';
	}

	/**
	 * Script files an embed may load from rendered content, by host.
	 *
	 * Each value is a list of regular expressions for the path. Only these exact files are kept: no query
	 * string, so a provider's callback parameter (JSONP) cannot be used. Add a file only after checking
	 * the provider's embed code. Facebook's SDK is served in the visitor's locale, such as en_US or de_DE.
	 *
	 * @since 5.1.4
	 * @return array Host => array of path patterns.
	 */
	private function ultp_embed_script_sources() {
		return array(
			'platform.twitter.com' => array( '#^/widgets\.js$#' ),
			'www.instagram.com'    => array( '#^/embed\.js$#' ),
			'www.tiktok.com'       => array( '#^/embed\.js$#' ),
			'cdn.embedly.com'      => array( '#^/widgets/platform\.js$#' ),
			'connect.facebook.net' => array( '#^/(?:[a-z]{2}_[a-zA-Z]{2}/)?sdk\.js$#' ),
			'www.youtube.com'      => array( '#^/iframe_api$#' ),
			'player.vimeo.com'     => array( '#^/api/player\.js$#' ),
		);
	}

	/**
	 * Whether a <script> opening tag is an embed script of a known provider.
	 *
	 * Only the attributes wp_kses() keeps on a <script> may be present, once each, and src must be an https
	 * (or protocol-relative) URL on a host in ultp_embed_script_sources() with a path that matches one of its patterns.
	 *
	 * @since 5.1.4
	 * @param string $open_tag The opening tag, such as `<script async src="https://platform.twitter.com/widgets.js">`.
	 * @return bool
	 */
	private function ultp_is_embed_script_tag( $open_tag ) {
		if ( ! preg_match( '#^<script((?:\s+[a-z-]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*)\s*>$#i', $open_tag, $tag ) ) {
			return false;
		}
		preg_match_all(
			'#([a-z-]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?#i',
			$tag[1],
			$attributes,
			PREG_SET_ORDER
		);

		$allowed_names = array( 'src', 'async', 'defer', 'charset', 'type', 'crossorigin', 'referrerpolicy' );
		$seen          = array();
		$src           = null;
		foreach ( $attributes as $attribute ) {
			$name = strtolower( $attribute[1] );
			if ( ! in_array( $name, $allowed_names, true ) || isset( $seen[ $name ] ) ) {
				return false;
			}
			$seen[ $name ] = true;
			if ( 'src' === $name ) {
				$src = ( $attribute[2] ?? '' ) . ( $attribute[3] ?? '' ) . ( $attribute[4] ?? '' );
			}
		}
		if ( null === $src || ! preg_match( '#^(?:https:)?//([a-z0-9.-]+)(/[a-z0-9/._-]*)$#i', $src, $url ) ) {
			return false;
		}

		$sources = $this->ultp_embed_script_sources();
		$host    = strtolower( $url[1] );
		if ( ! isset( $sources[ $host ] ) ) {
			return false;
		}
		foreach ( $sources[ $host ] as $path_pattern ) {
			if ( preg_match( $path_pattern, $url[2] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Add the CSS of a <style> taken out of rendered content as an inline stylesheet.
	 *
	 * One handle per distinct CSS, so a style already printed in the <head> is not added to again, and
	 * the same CSS is added once. Styles added after the <head> are printed in the footer. Nothing is
	 * printed for an AJAX response.
	 *
	 * @since 5.1.4
	 * @param string $css CSS from the <style> element.
	 * @return void
	 */
	private function enqueue_content_css( $css ) {
		// wp_kses() has already turned each lone `&` into `&amp;` (wp_kses_normalize_entities()). In CSS
		// that is a literal `&`, such as a nesting selector.
		$css = trim( str_replace( '&amp;', '&', $css ) );
		if ( '' === $css || ! did_action( 'init' ) ) {
			return;
		}
		$handle = 'ultp-content-css-' . md5( $css );
		if ( wp_style_is( $handle, 'registered' ) ) {
			return;
		}
		wp_register_style( $handle, false, array(), ULTP_VER );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, CSS_Sanitizer::ultp_esc_css( $css ) );
	}
}
