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
		// Its body is read up to the first `-->` (or the end) without backtracking, so a long comment cannot
		// reach the PCRE backtrack limit, which would make the filter return nothing.
		$pattern = '@'
			. '(?P<comment><!--)(?P<comment_body>[^-]*+(?:-(?!->)[^-]*+)*+)(?:-->|\z)'
			. '|(?P<style><style\b[^>]*>)(?P<css>.*?)</style\b[^>]*>'
			. '|<style\b[^>]*>'
			. '|(?P<embed><script\b[^>]*>)\s*</script\b[^>]*>'
			. '|<script\b[^>]*>.*?</script\b[^>]*>'
			. '|<script\b[^>]*>'
			. '|</script\b[^>]*>'
			. '|(?P<noscript><noscript\b[^>]*>)(?P<body>.*?)</noscript\b[^>]*>'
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
