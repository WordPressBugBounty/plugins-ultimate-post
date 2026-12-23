<?php
/**
 * Copy a Custom Font to the WordPress Font Library (Appearance > Fonts).
 *
 * The copy keeps the font's name, so blocks and presets that use the Custom Font find the library
 * font by the same name. The Custom Font is not changed and keeps priority while it exists; once it
 * is deleted, the library copy takes over. The copy points to the same files in the Media Library.
 *
 * @package ULTP
 */

namespace ULTP;

defined( 'ABSPATH' ) || exit;

/**
 * Copies Custom Fonts to the Font Library through the WordPress font REST endpoints.
 */
class Font_Library_Copy {

	/**
	 * File formats the Font Library accepts, in the order the browser should try them.
	 */
	const FORMATS = array( 'woff2', 'woff', 'ttf' );

	/**
	 * Whether a Custom Font can be copied.
	 *
	 * @param \WP_Post $font The Custom Font.
	 * @return string in_library, can_copy, no_files, bad_name or unavailable.
	 */
	public static function status( $font ) {
		if ( ! $font instanceof \WP_Post || 'ultp_custom_font' !== $font->post_type || ! Font_Library::is_available() || ! current_user_can( 'edit_theme_options' ) ) {
			return 'unavailable';
		}
		$name = self::name( $font );
		if ( ! Font_Library::is_usable_name( $name ) ) {
			return 'bad_name';
		}
		if ( Font_Library::has( $name ) ) {
			return 'in_library';
		}
		return self::faces( $font, $name ) ? 'can_copy' : 'no_files';
	}

	/**
	 * Copy a Custom Font to the Font Library.
	 *
	 * Nothing is left behind when a step fails: the new font family is deleted again, with its faces.
	 * No font file is written or deleted.
	 *
	 * @param \WP_Post $font The Custom Font.
	 * @return array|\WP_Error Counts of copied and skipped faces, or the reason it was not copied.
	 */
	public static function copy( $font ) {
		$status = self::status( $font );
		if ( 'can_copy' !== $status ) {
			return self::refusal( $status );
		}
		$name  = self::name( $font );
		$faces = self::faces( $font, $name );

		$request = new \WP_REST_Request( 'POST', '/wp/v2/font-families' );
		$request->set_param(
			'font_family_settings',
			wp_json_encode(
				array(
					'name'       => $name,
					'slug'       => sanitize_title( $name ),
					'fontFamily' => $name,
				)
			)
		);
		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			return $response->as_error();
		}
		$data      = $response->get_data();
		$family_id = isset( $data['id'] ) ? (int) $data['id'] : 0;
		if ( ! $family_id ) {
			return new \WP_Error( 'ultp_font_copy_failed', __( 'The Font Library did not save the font. Nothing was copied.', 'ultimate-post' ) );
		}

		foreach ( $faces as $face ) {
			$request = new \WP_REST_Request( 'POST', '/wp/v2/font-families/' . $family_id . '/font-faces' );
			$request->set_param( 'font_family_id', $family_id );
			$request->set_param( 'font_face_settings', wp_json_encode( $face ) );
			$response = rest_do_request( $request );
			if ( $response->is_error() ) {
				wp_delete_post( $family_id, true );
				return $response->as_error();
			}
		}

		// The library must now hold the font under the same name, or blocks would not find it.
		if ( ! Font_Library::has( $name ) ) {
			wp_delete_post( $family_id, true );
			return new \WP_Error( 'ultp_font_copy_failed', __( 'The Font Library saved the font under another name, so the copy was removed. Nothing was changed.', 'ultimate-post' ) );
		}

		return array(
			'faces'   => count( $faces ),
			'skipped' => self::variation_count( $font ) - count( $faces ),
		);
	}

	/**
	 * The font face settings to save for each weight of a Custom Font.
	 *
	 * One face per weight, with its WOFF2, WOFF and TTF files; a weight saved twice is copied once,
	 * and SVG and EOT files, which the Font Library does not accept, are left out.
	 *
	 * @param \WP_Post $font The Custom Font.
	 * @param string   $name Family name.
	 * @return array[]
	 */
	private static function faces( $font, $name ) {
		$settings = get_post_meta( $font->ID, '_ultp_font_settings', true );
		$faces    = array();
		foreach ( is_array( $settings ) ? array_slice( $settings, 0, 100 ) : array() as $variation ) {
			if ( ! is_array( $variation ) ) {
				continue;
			}
			$weight = str_replace( array( 'normal', 'bold' ), array( '400', '700' ), Custom_Font::sanitize_font_weight( $variation['weight'] ?? '' ) );
			if ( isset( $faces[ $weight ] ) ) {
				continue;
			}
			$sources = array();
			foreach ( self::FORMATS as $format ) {
				$url = self::absolute_url( $variation[ $format ] ?? '' );
				if ( '' !== $url ) {
					$sources[] = $url;
				}
			}
			if ( $sources ) {
				$faces[ $weight ] = array(
					'fontFamily' => $name,
					'fontWeight' => $weight,
					'fontStyle'  => 'normal',
					'src'        => 1 === count( $sources ) ? $sources[0] : $sources,
				);
			}
		}
		return array_values( $faces );
	}

	/**
	 * A font file URL as an absolute http(s) URL, or '' when it is not a valid font URL.
	 *
	 * A site-relative URL gets the site's scheme and host, which the Font Library requires.
	 *
	 * @param mixed $url Saved file URL.
	 * @return string
	 */
	private static function absolute_url( $url ) {
		$url = is_string( $url ) ? trim( $url ) : '';
		if ( '' === $url || is_wp_error( BlockStyleValues::serialize( $url, array( 'kind' => 'url' ) ) ) ) {
			return '';
		}
		if ( 0 === strpos( $url, '/' ) ) {
			$home = wp_parse_url( home_url() );
			if ( empty( $home['scheme'] ) || empty( $home['host'] ) ) {
				return '';
			}
			$url = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $url;
		}
		return esc_url_raw( $url, array( 'http', 'https' ) );
	}

	/**
	 * The family name of a Custom Font: its raw title, the name blocks save.
	 *
	 * @param \WP_Post $font The Custom Font.
	 * @return string
	 */
	private static function name( $font ) {
		return (string) get_post_field( 'post_title', $font->ID, 'raw' );
	}

	/**
	 * Number of saved variations of a Custom Font.
	 *
	 * @param \WP_Post $font The Custom Font.
	 * @return int
	 */
	private static function variation_count( $font ) {
		$settings = get_post_meta( $font->ID, '_ultp_font_settings', true );
		return is_array( $settings ) ? count( array_slice( $settings, 0, 100 ) ) : 0;
	}

	/**
	 * The error for a font that cannot be copied.
	 *
	 * @param string $status Result of status().
	 * @return \WP_Error
	 */
	private static function refusal( $status ) {
		$messages = array(
			'in_library'  => __( 'A font with this name is already in the Font Library.', 'ultimate-post' ),
			'no_files'    => __( 'This font has no WOFF2, WOFF or TTF file. The Font Library does not accept SVG or EOT files.', 'ultimate-post' ),
			'bad_name'    => __( 'This font name has characters the Font Library copy cannot use, so the font stays in Custom Fonts.', 'ultimate-post' ),
			'unavailable' => __( 'The Font Library is not available. It needs WordPress 6.5 or later and permission to manage fonts.', 'ultimate-post' ),
		);
		return new \WP_Error( 'ultp_font_copy_' . $status, $messages[ $status ] ?? $messages['unavailable'] );
	}
}
