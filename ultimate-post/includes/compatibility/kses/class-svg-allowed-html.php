<?php
/**
 * SVG allowlists.
 *
 * @package ULTP\Compatibility\Kses
 * @since 5.1.9
 */

namespace ULTP\Includes\Compatibility\Kses;

defined( 'ABSPATH' ) || exit;

/**
 * The two SVG allowlists: the narrow one for the shipped icon files, and the wider one that
 * rendered content uses for inline SVG in saved blocks.
 *
 * @since 5.1.9
 */
class Svg_Allowed_Html {

	/**
	 * Exactly the elements and attributes the files in assets/img/iconpack/ use (262 files: svg, path
	 * and circle). Nothing else is allowed, so no script, style, href or event attribute can pass.
	 * The JSX spellings (strokewidth, fillrule, …) are in a few shipped files; browsers ignore them,
	 * and they are kept so the icons print as shipped. Used by Functions::get_svg_icon().
	 *
	 * @since 5.1.5
	 * @since 5.1.9 Moved from Functions::svg_icon_allowed_html().
	 * @return array Tag name => allowed attributes.
	 */
	public static function icon() {
		$allowed = array(
			'svg'    => array(
				'xmlns'   => true,
				'viewbox' => true,
				'fill'    => true,
			),
			'path'   => array(
				'd'               => true,
				'fill'            => true,
				'fill-rule'       => true,
				'fillrule'        => true,
				'clip-rule'       => true,
				'cliprule'        => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'strokewidth'     => true,
				'stroke-linecap'  => true,
				'strokelinecap'   => true,
				'stroke-linejoin' => true,
				'strokelinejoin'  => true,
			),
			'circle' => array(
				'cx'              => true,
				'cy'              => true,
				'r'               => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
		);

		/**
		 * Filters the wp_kses() allowlist for the SVG icon files read by get_svg_icon().
		 *
		 * The result is cached per icon name for the request, so add the callback before icons are printed.
		 *
		 * Usage, from another plugin:
		 *
		 *     add_filter( 'ultp_svg_icon_allowed_html', function ( $allowed ) {
		 *         // Extra attributes on a tag that is already allowed.
		 *         $allowed['svg']['width']  = true;
		 *         $allowed['svg']['height'] = true;
		 *
		 *         // Several tags at once, merged into the list. Names are lowercase.
		 *         return array_merge(
		 *             $allowed,
		 *             array(
		 *                 'rect' => array(
		 *                     'x'      => true,
		 *                     'y'      => true,
		 *                     'width'  => true,
		 *                     'height' => true,
		 *                     'rx'     => true,
		 *                     'fill'   => true,
		 *                 ),
		 *                 'g'    => array(
		 *                     'fill'      => true,
		 *                     'transform' => true,
		 *                 ),
		 *             )
		 *         );
		 *     } );
		 *
		 * @since 5.1.9
		 * @param array $allowed Tag name => allowed attributes.
		 */
		$filtered = apply_filters( 'ultp_svg_icon_allowed_html', $allowed );
		return is_array( $filtered ) ? $filtered : $allowed;
	}

	/**
	 * SVG elements and the presentation attributes inline SVG in saved block content uses. Used by
	 * Rendered_Content_Allowed_Html::get(). Holds no script, style, foreignObject or on* attribute.
	 *
	 * @since 5.1.9 Moved from Functions::svg_allowed_html().
	 * @return array Tag name => allowed attributes.
	 */
	public static function content() {
		static $svg = null;
		if ( null !== $svg ) {
			return $svg;
		}
		$svg_attributes = array_fill_keys(
			array(
				'xmlns', 'xmlns:xlink', 'version', 'viewbox', 'preserveaspectratio', 'width', 'height', 'x', 'y',
				'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'd', 'points', 'transform',
				'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
				'stroke-miterlimit', 'stroke-dasharray',
				// JSX spellings found in shipped iconpack files; browsers ignore them, kept so icons print as shipped.
				'strokemiterlimit', 'strokewidth', 'strokelinecap', 'strokelinejoin', 'cliprule', 'fillrule', 'stroke-dashoffset', 'stroke-opacity',
				'opacity', 'clip-path', 'clip-rule', 'clippathunits', 'mask', 'maskunits', 'filter', 'offset',
				'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod', 'patternunits',
				'patterntransform', 'href', 'xlink:href', 'focusable', 'enable-background', 'overflow', 'display',
				'visibility', 'color', 'vector-effect', 'font-family', 'font-size', 'font-weight', 'text-anchor',
				'dominant-baseline', 'dx', 'dy', 'xml:space', 'data-original', 'stddeviation', 'in', 'in2',
				'result', 'mode', 'values', 'type', 'flood-color', 'flood-opacity', 'operator',
			),
			true
		);

		$svg = array();
		foreach ( array(
			'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'clippath',
			'mask', 'lineargradient', 'radialgradient', 'stop', 'use', 'symbol', 'title', 'desc', 'text', 'tspan',
			'pattern', 'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'feflood',
			'fecomposite', 'femerge', 'femergenode',
		) as $svg_tag ) {
			$svg[ $svg_tag ] = $svg_attributes;
		}

		/**
		 * Filters the SVG elements and attributes that rendered_content_allowed_html() adds to its allowlist.
		 *
		 * The result is cached for the request, so add the callback before content is rendered.
		 *
		 * Usage, from another plugin:
		 *
		 *     add_filter( 'ultp_svg_allowed_html', function ( $svg ) {
		 *         // One tag: tag name => array( attribute => true ).
		 *         $svg['marker'] = array( 'id' => true, 'markerwidth' => true, 'markerheight' => true, 'refx' => true, 'refy' => true );
		 *
		 *         // Several tags at once, merged into the list. Names are lowercase.
		 *         return array_merge(
		 *             $svg,
		 *             array(
		 *                 'marker'       => array(
		 *                     'id'           => true,
		 *                     'markerwidth'  => true,
		 *                     'markerheight' => true,
		 *                     'refx'         => true,
		 *                     'refy'         => true,
		 *                 ),
		 *                 'fedropshadow' => array(
		 *                     'dx'           => true,
		 *                     'dy'           => true,
		 *                     'stddeviation' => true,
		 *                 ),
		 *             )
		 *         );
		 *     } );
		 *
		 * @since 5.1.9
		 * @param array $svg Tag name => allowed attributes.
		 */
		$filtered = apply_filters( 'ultp_svg_allowed_html', $svg );
		if ( is_array( $filtered ) ) {
			$svg = $filtered;
		}
		return $svg;
	}
}
