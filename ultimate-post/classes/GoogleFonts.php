<?php
/**
 * Google Fonts loading for the front end.
 *
 * PostX CSS asks for each font with its own @import inside an inline <style>. The browser finds
 * those only after the CSS is parsed, fetches one stylesheet per font, and shows no text until the
 * font arrives. This class takes those @import rules out of the CSS, joins the fonts into one
 * stylesheet request with font-display: swap, and adds preconnect hints.
 *
 * @package ULTP
 * @since 5.2.7
 */

namespace ULTP;

defined( 'ABSPATH' ) || exit;

/**
 * Collects the Google Fonts of PostX CSS and loads them with one request.
 */
class GoogleFonts {

	/**
	 * Fonts still to load: family => list of weights.
	 *
	 * @var array
	 */
	private static $pending = array();

	/**
	 * Number of stylesheets enqueued so far, for unique handles.
	 *
	 * @var int
	 */
	private static $count = 0;

	/**
	 * Whether the hooks are added.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Take the Google Fonts @import rules out of front-end CSS and queue their fonts.
	 *
	 * Only on the front end: editor and page builder previews keep the @import, as their CSS can be
	 * printed where no stylesheet can be enqueued.
	 *
	 * @param string $css Sanitised CSS.
	 * @return string The CSS without the rules that were queued.
	 */
	public static function extract( $css ) {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || false === stripos( $css, 'fonts.googleapis.com' ) ) {
			return $css;
		}
		/**
		 * Whether PostX joins its Google Fonts into one stylesheet request.
		 *
		 * @since 5.2.7
		 * @param bool $optimize True to join them.
		 */
		if ( ! apply_filters( 'ultp_optimize_google_fonts', true ) ) {
			return $css;
		}

		$pattern = '/@import\s+url\(\s*([\'"]?)https:\/\/fonts\.googleapis\.com\/css\?family=([^\'")\s]+)\1\s*\)\s*;?/i';
		return preg_replace_callback(
			$pattern,
			function ( $match ) {
				foreach ( explode( '|', rawurldecode( str_replace( '+', ' ', $match[2] ) ) ) as $font ) {
					$parts  = explode( ':', $font, 2 );
					$family = trim( $parts[0] );
					// Values a typography control can save that are not fonts.
					if ( '' === $family || in_array( strtolower( $family ), array( 'none', 'inherit', 'initial', 'default' ), true ) || preg_match( '/[^\w \-]/', $family ) ) {
						continue;
					}
					$weights = isset( $parts[1] ) ? explode( ',', $parts[1] ) : array( '400' );
					foreach ( $weights as $weight ) {
						$weight = strtolower( trim( $weight ) );
						if ( preg_match( '/^\d{3}(italic)?$|^(regular|italic)$/', $weight ) ) {
							self::$pending[ $family ][ $weight ] = true;
						}
					}
				}
				self::hook();
				return '';
			},
			$css
		);
	}

	/**
	 * Add the hooks that enqueue the stylesheet.
	 *
	 * @return void
	 */
	private static function hook() {
		if ( self::$hooked ) {
			return;
		}
		self::$hooked = true;
		// Before wp_print_styles (wp_head, 8), and before print_late_styles (wp_footer, 20) for
		// fonts of blocks rendered after the head.
		add_action( 'wp_head', array( __CLASS__, 'enqueue' ), 7 );
		add_action( 'wp_footer', array( __CLASS__, 'enqueue' ), 19 );
		add_filter( 'wp_resource_hints', array( __CLASS__, 'resource_hints' ), 10, 2 );
	}

	/**
	 * Enqueue one stylesheet for the fonts queued since the last call.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( empty( self::$pending ) ) {
			return;
		}
		$families = array();
		foreach ( self::$pending as $family => $weights ) {
			$families[] = str_replace( ' ', '+', $family ) . ':' . implode( ',', array_keys( $weights ) );
		}
		self::$pending = array();

		$handle = 'ultp-google-fonts' . ( self::$count ? '-' . self::$count : '' );
		++self::$count;
		// The version argument is null: Google rejects unknown query arguments on this URL.
		wp_enqueue_style( $handle, 'https://fonts.googleapis.com/css?family=' . implode( '|', $families ) . '&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Remote font stylesheet.
	}

	/**
	 * Preconnect to the Google Fonts hosts.
	 *
	 * @param array  $urls          URLs to print for the relation type.
	 * @param string $relation_type The relation type.
	 * @return array
	 */
	public static function resource_hints( $urls, $relation_type ) {
		if ( 'preconnect' === $relation_type ) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = array(
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			);
		}
		return $urls;
	}
}
