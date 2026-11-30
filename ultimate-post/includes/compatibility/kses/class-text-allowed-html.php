<?php
/**
 * Allowlist for the text a block lets the user type.
 *
 * @package ULTP\Compatibility\Kses
 * @since 5.1.9
 */

namespace ULTP\Includes\Compatibility\Kses;

defined( 'ABSPATH' ) || exit;

/**
 * The wp_kses() allowlist for block labels, headings and placeholders, and the wrapper tags a block
 * may be set to print. Reached through Functions::ultp_allowed_html_tags() and
 * Functions::ultp_allowed_block_tags().
 *
 * @since 5.1.9
 */
class Text_Allowed_Html {

	/**
	 * Tags and attributes allowed in the text a block lets the user type.
	 *
	 * @since 5.1.9 Moved from Functions::ultp_allowed_html_tags().
	 * @param array $extras Extra tags merged into the list (tag name => allowed attributes).
	 * @return array wp_kses() allowlist.
	 */
	public static function get( $extras = array() ) {
		$allowed = array(
			'a'          => array(
				'href'  => true,
				'title' => true,
			),
			'abbr'       => array(
				'title' => true,
			),
			'b'          => array(),
			'br'         => array(),
			'blockquote' => array(
				'cite' => true,
			),
			'em'         => array(),
			'i'          => array(),
			'q'          => array(
				'cite' => true,
			),
			'strong'     => array(
				'class' => true,
				'style' => true,
			),
			'mark'       => array(
				'class' => true,
				'style' => true,
			),
		);

		$allowed = array_merge( $allowed, $extras );

		/**
		 * Filters the wp_kses() allowlist for the text a PostX block lets the user type (labels, headings, placeholders).
		 *
		 * Also feeds rendered_content_allowed_html(), which is cached for the request, so add the callback early.
		 *
		 * Usage, from another plugin:
		 *
		 *     add_filter( 'ultp_allowed_html_tags', function ( $allowed, $extras ) {
		 *         // One tag, and an extra attribute on a tag that is already allowed.
		 *         $allowed['u']        = array();
		 *         $allowed['a']['rel'] = true;
		 *
		 *         // Several tags at once, merged into the list. Names are lowercase.
		 *         return array_merge(
		 *             $allowed,
		 *             array(
		 *                 'sup'  => array( 'class' => true ),
		 *                 'sub'  => array( 'class' => true ),
		 *                 'span' => array(
		 *                     'class' => true,
		 *                     'style' => true,
		 *                 ),
		 *             )
		 *         );
		 *     }, 10, 2 );
		 *
		 * @since 5.1.9
		 * @param array $allowed Tag name => allowed attributes (wp_kses() format).
		 * @param array $extras  Extra tags the caller passed in.
		 */
		$filtered = apply_filters( 'ultp_allowed_html_tags', $allowed, $extras );
		return is_array( $filtered ) ? $filtered : $allowed;
	}

	/**
	 * Wrapper tags a block may be set to print, such as the tag of its heading.
	 *
	 * @since 5.1.9 Moved from Functions::ultp_allowed_block_tags().
	 * @param string $search Optional. Tag name to check.
	 * @return array|bool The list, or whether $search is in it when $search is given.
	 */
	public static function block_tags( $search = '' ) {
		$array_lists = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'p', 'div', 'section', 'article' );
		return $search ? in_array( $search, $array_lists ) : $array_lists; // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- Loose match kept from the original method.
	}
}
