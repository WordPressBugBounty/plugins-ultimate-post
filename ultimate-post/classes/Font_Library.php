<?php
/**
 * Fonts installed in the WordPress Font Library (Appearance > Fonts).
 *
 * The typography controls list these fonts next to the Custom Fonts and save the font's family
 * name, as for any other font. PostX writes the @font-face rules of a library font wherever it is
 * used, so the font loads with any theme, whether or not it is activated for the current theme.
 * The fonts are served from the site, so they are never requested from Google Fonts.
 *
 * @package ULTP
 */

namespace ULTP;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the font families and font faces of the WordPress Font Library.
 */
class Font_Library {

	/**
	 * Most font families read from the library.
	 */
	const MAX_FAMILIES = 200;

	/**
	 * Most font faces read for all families together.
	 */
	const MAX_FACES = 2000;

	/**
	 * Most font faces written for one family.
	 */
	const MAX_FAMILY_FACES = 100;

	/**
	 * Transient that keeps the library between requests. Cleared when a font family or face changes.
	 */
	const CACHE_KEY = 'ultp_font_library_v1';

	/**
	 * Generic families a font family stack may end with, used as the fallback type.
	 */
	const GENERIC_FAMILIES = array( 'serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-serif', 'ui-sans-serif', 'ui-monospace', 'ui-rounded', 'math', 'emoji', 'fangsong' );

	/**
	 * File formats of a font source, by file extension.
	 */
	const FORMATS = array(
		'woff2' => 'woff2',
		'woff'  => 'woff',
		'ttf'   => 'truetype',
		'otf'   => 'opentype',
	);

	/**
	 * Library fonts of this request: name => array( 'fallback' => '', 'weights' => array(), 'css' => '' ).
	 *
	 * @var array|null
	 */
	private static $fonts = null;

	/**
	 * Fonts of the active theme for this request: name => array( 'fallback' => '', 'weights' => array() ).
	 *
	 * @var array|null
	 */
	private static $theme_fonts = null;

	/**
	 * Clear the cached library when a font family or font face is saved or deleted.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'clean_post_cache', array( __CLASS__, 'flush' ), 10, 2 );
	}

	/**
	 * Clear the cached library after a change to one of its posts.
	 *
	 * @param int           $post_id Post ID.
	 * @param \WP_Post|null $post    Post object.
	 * @return void
	 */
	public static function flush( $post_id, $post = null ) {
		$type = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post_id );
		if ( 'wp_font_family' === $type || 'wp_font_face' === $type ) {
			delete_transient( self::CACHE_KEY );
			self::$fonts = null;
		}
	}

	/**
	 * Whether this WordPress has a Font Library (WordPress 6.5 and later).
	 *
	 * @return bool
	 */
	public static function is_available() {
		return post_type_exists( 'wp_font_family' ) && post_type_exists( 'wp_font_face' );
	}

	/**
	 * Whether WordPress has the Appearance > Fonts screen (WordPress 7.0 and later), where fonts
	 * are added for any theme. The screen needs the same function to work.
	 *
	 * @return bool
	 */
	public static function has_admin_screen() {
		return self::is_available() && function_exists( 'wp_font_library_wp_admin_render_page' );
	}

	/**
	 * The URL of the Appearance > Fonts screen, or '' when there is none.
	 *
	 * @return string
	 */
	public static function admin_screen_url() {
		return self::has_admin_screen() ? admin_url( 'font-library.php' ) : '';
	}

	/**
	 * Whether a family name is a font of the Font Library.
	 *
	 * @param mixed $family Font family as a typography control saves it.
	 * @return bool
	 */
	public static function has( $family ) {
		return is_string( $family ) && '' !== $family && isset( self::fonts()[ $family ] );
	}

	/**
	 * Whether a family name is a font the active theme ships (Appearance > Fonts > Theme).
	 *
	 * WordPress loads these fonts itself while the theme is active, so PostX only names them.
	 * A library font of the same name counts as a library font.
	 *
	 * @param mixed $family Font family as a typography control saves it.
	 * @return bool
	 */
	public static function is_theme_font( $family ) {
		return is_string( $family ) && '' !== $family && isset( self::theme_fonts()[ $family ] );
	}

	/**
	 * Whether a family name is a font served from the site: a library font or a theme font.
	 *
	 * @param mixed $family Font family as a typography control saves it.
	 * @return bool
	 */
	public static function is_site_font( $family ) {
		return self::has( $family ) || self::is_theme_font( $family );
	}

	/**
	 * Whether a font served from the site has a file for a weight.
	 *
	 * Up to 5.2.7 PostX loaded every font in use from Google Fonts. A theme or library font that has
	 * no file for the weight in use still needs it from there, or the browser fakes the weight: a
	 * theme with only Cardo 400 would show Cardo 700 as a synthesized bold.
	 *
	 * @param mixed $family Font family as a typography control saves it.
	 * @param mixed $weight Weight as a typography control saves it; empty means 400.
	 * @return bool True when the font is not a site font, or when it has the weight.
	 */
	public static function has_weight( $family, $weight ) {
		if ( ! is_string( $family ) || '' === $family ) {
			return true;
		}
		if ( self::has( $family ) ) {
			$weights = self::fonts()[ $family ]['weights'];
		} elseif ( self::is_theme_font( $family ) ) {
			$weights = self::theme_fonts()[ $family ]['weights'];
		} else {
			return true;
		}
		$weight = strtolower( trim( is_scalar( $weight ) ? (string) $weight : '' ) );
		if ( '' === $weight || 'normal' === $weight ) {
			$weight = '400';
		} elseif ( 'bold' === $weight ) {
			$weight = '700';
		}
		return in_array( $weight, array_map( 'strval', (array) $weights ), true );
	}

	/**
	 * The active theme's fonts for the typography controls, in the format of editor_fonts()
	 * without @font-face rules: WordPress prints those for theme fonts.
	 *
	 * @return array[]
	 */
	public static function editor_theme_fonts() {
		$fonts = array();
		foreach ( self::theme_fonts() as $name => $font ) {
			$fonts[] = array(
				'n' => (string) $name,
				'v' => $font['weights'],
				'f' => $font['fallback'],
			);
		}
		return $fonts;
	}

	/**
	 * Family names of the library fonts and the theme fonts.
	 *
	 * @return string[]
	 */
	public static function site_font_names() {
		return array_values( array_unique( array_merge( self::names(), array_map( 'strval', array_keys( self::theme_fonts() ) ) ) ) );
	}

	/**
	 * Family names of the library fonts.
	 *
	 * @return string[]
	 */
	public static function names() {
		return array_map( 'strval', array_keys( self::fonts() ) );
	}

	/**
	 * A family name as a CSS string, for font-family and @font-face.
	 *
	 * Library names hold no double quote or backslash (see is_usable_name()), so the name needs no
	 * escape, which the CSS sanitizer would refuse.
	 *
	 * @param string $family Family name.
	 * @return string
	 */
	public static function css_name( $family ) {
		return '"' . $family . '"';
	}

	/**
	 * The @font-face rules of a library font, or '' when it has none.
	 *
	 * @param string $family Family name.
	 * @return string
	 */
	public static function font_face_css( $family ) {
		return self::has( $family ) ? self::fonts()[ $family ]['css'] : '';
	}

	/**
	 * The library fonts for the typography controls.
	 *
	 * Each font has its family name (n), its weights (v) and the generic family that follows it (f),
	 * the format of the other font lists of the editor, and its @font-face rules (css) for previews.
	 *
	 * @return array[]
	 */
	public static function editor_fonts() {
		$fonts = array();
		foreach ( self::fonts() as $name => $font ) {
			$fonts[] = array(
				'n'   => (string) $name,
				'v'   => $font['weights'],
				'f'   => $font['fallback'],
				'css' => $font['css'],
			);
		}
		return $fonts;
	}

	/**
	 * The library fonts, read once per request and kept in a transient between requests.
	 *
	 * @return array
	 */
	private static function fonts() {
		if ( null !== self::$fonts ) {
			return self::$fonts;
		}
		self::$fonts = array();
		if ( ! self::is_available() ) {
			return self::$fonts;
		}
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			self::$fonts = $cached;
			return self::$fonts;
		}
		self::$fonts = self::read();
		set_transient( self::CACHE_KEY, self::$fonts, DAY_IN_SECONDS );
		return self::$fonts;
	}

	/**
	 * The font families of the active theme that have font faces, read once per request.
	 *
	 * Only the theme's own fonts (theme.json settings.typography.fontFamilies.theme). A family with no
	 * font face is a stack of system fonts, not a font to load, and is left out.
	 *
	 * @return array
	 */
	private static function theme_fonts() {
		if ( null !== self::$theme_fonts ) {
			return self::$theme_fonts;
		}
		self::$theme_fonts = array();
		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return self::$theme_fonts;
		}
		// The whole settings: for a path that is not set, wp_get_global_settings() returns all settings.
		$settings = wp_get_global_settings();
		$families = $settings['typography']['fontFamilies']['theme'] ?? array();
		foreach ( is_array( $families ) ? array_slice( $families, 0, self::MAX_FAMILIES ) : array() as $family ) {
			if ( ! is_array( $family ) || empty( $family['fontFace'] ) || ! is_array( $family['fontFace'] ) || empty( $family['fontFamily'] ) || ! is_string( $family['fontFamily'] ) ) {
				continue;
			}
			$parts = array_map(
				function ( $part ) {
					return trim( $part, " \t\n\r\"'" );
				},
				explode( ',', $family['fontFamily'] )
			);
			$name  = $parts[0];
			if ( ! self::is_usable_name( $name ) || isset( self::$theme_fonts[ $name ] ) || self::has( $name ) ) {
				continue;
			}
			$weights = array();
			foreach ( array_slice( $family['fontFace'], 0, self::MAX_FAMILY_FACES ) as $face ) {
				foreach ( is_array( $face ) ? self::weights( $face['fontWeight'] ?? '400' ) : array() as $weight ) {
					$weights[ $weight ] = true;
				}
			}
			$weights = $weights ? array_keys( $weights ) : array( '400' );
			sort( $weights, SORT_NUMERIC );
			$last                       = strtolower( (string) end( $parts ) );
			self::$theme_fonts[ $name ] = array(
				'fallback' => count( $parts ) > 1 && in_array( $last, self::GENERIC_FAMILIES, true ) ? $last : '',
				'weights'  => array_map( 'strval', $weights ),
			);
		}
		return self::$theme_fonts;
	}

	/**
	 * Read the font families and faces from the library posts.
	 *
	 * @return array
	 */
	private static function read() {
		$families = array();
		$posts    = get_posts(
			array(
				'post_type'              => 'wp_font_family',
				'post_status'            => 'publish',
				'numberposts'            => self::MAX_FAMILIES,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		foreach ( $posts as $post ) {
			// Only real library posts: a query filter can hand back other objects.
			if ( ! $post instanceof \WP_Post || 'wp_font_family' !== $post->post_type ) {
				continue;
			}
			$settings = json_decode( $post->post_content, true );
			$stack    = is_array( $settings ) && isset( $settings['fontFamily'] ) && is_string( $settings['fontFamily'] ) ? $settings['fontFamily'] : $post->post_title;
			$parts    = array_map(
				function ( $part ) {
					return trim( $part, " \t\n\r\"'" );
				},
				explode( ',', $stack )
			);
			$name     = $parts[0];
			if ( ! self::is_usable_name( $name ) || isset( $families[ $name ] ) ) {
				continue;
			}
			$last              = strtolower( (string) end( $parts ) );
			$families[ $name ] = array(
				'id'       => (int) $post->ID,
				'fallback' => count( $parts ) > 1 && in_array( $last, self::GENERIC_FAMILIES, true ) ? $last : '',
				'weights'  => array(),
				'css'      => '',
				'faces'    => 0,
			);
		}
		if ( ! $families ) {
			return array();
		}

		$by_id = array();
		foreach ( $families as $name => $family ) {
			$by_id[ $family['id'] ] = $name;
		}
		$faces = get_posts(
			array(
				'post_type'              => 'wp_font_face',
				'post_status'            => 'publish',
				'post_parent__in'        => array_keys( $by_id ),
				'numberposts'            => self::MAX_FACES,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		foreach ( $faces as $face ) {
			if ( ! $face instanceof \WP_Post || 'wp_font_face' !== $face->post_type || ! isset( $by_id[ $face->post_parent ] ) ) {
				continue;
			}
			$name     = $by_id[ $face->post_parent ];
			$settings = json_decode( $face->post_content, true );
			if ( ! is_array( $settings ) || $families[ $name ]['faces'] >= self::MAX_FAMILY_FACES ) {
				continue;
			}
			$css = self::face_css( $name, $settings );
			if ( '' === $css ) {
				continue;
			}
			++$families[ $name ]['faces'];
			$families[ $name ]['css'] .= $css;
			foreach ( self::weights( $settings['fontWeight'] ?? '400' ) as $weight ) {
				$families[ $name ]['weights'][ $weight ] = true;
			}
		}

		$fonts = array();
		foreach ( $families as $name => $family ) {
			$weights = $family['weights'] ? array_keys( $family['weights'] ) : array( '400' );
			sort( $weights, SORT_NUMERIC );
			$fonts[ $name ] = array(
				'fallback' => $family['fallback'],
				'weights'  => array_map( 'strval', $weights ),
				'css'      => $family['css'],
			);
		}
		return $fonts;
	}

	/**
	 * One @font-face rule for a library font face, or '' when it has no valid source.
	 *
	 * Every value is checked against a strict pattern; a source must be an http(s) or site-relative
	 * URL, as for Custom Fonts.
	 *
	 * @param string $name     Family name.
	 * @param array  $settings The font face settings saved by the Font Library.
	 * @return string
	 */
	private static function face_css( $name, array $settings ) {
		$sources = array();
		$srcs    = isset( $settings['src'] ) ? (array) $settings['src'] : array();
		foreach ( array_slice( $srcs, 0, 10 ) as $src ) {
			$url = is_string( $src ) ? BlockStyleValues::serialize( trim( $src ), array( 'kind' => 'url' ) ) : '';
			if ( ! is_string( $url ) || '' === $url ) {
				continue;
			}
			$extension = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
			$sources[] = 'url("' . $url . '")' . ( isset( self::FORMATS[ $extension ] ) ? " format('" . self::FORMATS[ $extension ] . "')" : '' );
		}
		if ( ! $sources ) {
			return '';
		}

		$weight  = self::pick( $settings['fontWeight'] ?? '', '/^(?:normal|bold|[1-9][0-9]{0,3}(?: [1-9][0-9]{0,3})?)$/D', '400' );
		$style   = self::pick( $settings['fontStyle'] ?? '', '/^(?:normal|italic|oblique(?: -?[0-9]{1,2}deg){0,2})$/D', 'normal' );
		$display = self::pick( $settings['fontDisplay'] ?? '', '/^(?:auto|block|swap|fallback|optional)$/D', 'fallback' );
		$range   = self::pick( $settings['unicodeRange'] ?? '', '/^U\+[0-9A-F?]{1,6}(?:-[0-9A-F]{1,6})?(?:, ?U\+[0-9A-F?]{1,6}(?:-[0-9A-F]{1,6})?){0,200}$/iD', '' );

		return '@font-face{font-family:' . self::css_name( $name ) . ';font-style:' . $style . ';font-weight:' . $weight . ';font-display:' . $display . ';src:' . implode( ',', $sources ) . ';' . ( '' !== $range ? 'unicode-range:' . $range . ';' : '' ) . '}';
	}

	/**
	 * A font face setting when it matches its pattern, otherwise the default.
	 *
	 * @param mixed  $value    Saved value.
	 * @param string $pattern  Pattern the whole value must match.
	 * @param string $fallback Default value.
	 * @return string
	 */
	private static function pick( $value, $pattern, $fallback ) {
		$value = is_scalar( $value ) ? strtolower( trim( preg_replace( '/\s+/', ' ', (string) $value ) ) ) : '';
		return '' !== $value && preg_match( $pattern, $value ) ? $value : $fallback;
	}

	/**
	 * Whether a family name can be used by the typography controls.
	 *
	 * Letters, digits, marks, spaces, dots, apostrophes, plus signs, hyphens and underscores, up to
	 * 100 characters. With no double quote, backslash or other CSS syntax, the name is written as a
	 * double-quoted CSS string without escapes (see css_name()).
	 *
	 * @param string $name Family name.
	 * @return bool
	 */
	public static function is_usable_name( $name ) {
		return '' !== $name && strlen( $name ) <= 100 && 1 === preg_match( '/^[\p{L}\p{N}\p{M}_][\p{L}\p{N}\p{M} ._\'+-]*$/uD', $name );
	}

	/**
	 * The weights of a font face: 100 to 900 in steps of 100.
	 *
	 * A variable font gives a range, such as "100 900", which lists every weight in it.
	 *
	 * @param mixed $weight The fontWeight of a font face.
	 * @return string[]
	 */
	private static function weights( $weight ) {
		$weight = strtolower( trim( (string) $weight ) );
		if ( 'normal' === $weight ) {
			return array( '400' );
		}
		if ( 'bold' === $weight ) {
			return array( '700' );
		}
		if ( ! preg_match( '/^(\d{1,4})(?:\s+(\d{1,4}))?$/', $weight, $match ) ) {
			return array();
		}
		$from = max( 1, (int) $match[1] );
		$to   = isset( $match[2] ) ? min( 1000, (int) $match[2] ) : $from;
		$list = array();
		for ( $step = 100; $step <= 900; $step += 100 ) {
			if ( $step >= $from && $step <= $to ) {
				$list[] = (string) $step;
			}
		}
		// A single weight between the steps, such as 450, is listed as it is.
		if ( ! $list && $from === $to && $from <= 1000 ) {
			$list[] = (string) $from;
		}
		return $list;
	}
}
