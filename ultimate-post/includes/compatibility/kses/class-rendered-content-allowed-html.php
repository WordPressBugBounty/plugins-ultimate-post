<?php
/**
 * Allowlist for rendered page content.
 *
 * @package ULTP\Compatibility\Kses
 * @since 5.1.9
 */

namespace ULTP\Includes\Compatibility\Kses;

defined( 'ABSPATH' ) || exit;

/**
 * The wp_kses() allowlist for rendered page content: blocks, template parts and builder output.
 * Reached through Functions::rendered_content_allowed_html().
 *
 * @since 5.1.9
 */
class Rendered_Content_Allowed_Html {

	/**
	 * Tags and attributes allowed in rendered page content: the core "post" list, plus the form
	 * controls, embeds, responsive-image attributes and SVG that blocks and template parts render.
	 *
	 * @since 5.1.2
	 * @since 5.1.9 Moved from Functions::rendered_content_allowed_html().
	 * @return array wp_kses() allowlist.
	 */
	public static function get() {
		static $allowed = null;
		if ( null !== $allowed ) {
			return $allowed;
		}

		// The core "post" list (PostX adds its SVG tags to it in Kses_Filters::ultp_handle_allowed_html()),
		// plus the rich-text tags PostX blocks allow in their own text attributes.
		$allowed = wp_kses_allowed_html( 'post' );
		foreach ( Text_Allowed_Html::get() as $tag => $attributes ) {
			$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) && is_array( $allowed[ $tag ] ) ? $allowed[ $tag ] : array(), $attributes );
		}
		foreach ( Text_Allowed_Html::block_tags() as $tag ) {
			if ( ! isset( $allowed[ $tag ] ) ) {
				$allowed[ $tag ] = array();
			}
		}

		$form_common = array(
			'name'         => true,
			'value'        => true,
			'disabled'     => true,
			'required'     => true,
			'readonly'     => true,
			'autocomplete' => true,
			'autofocus'    => true,
			'form'         => true,
		);
		$extra       = array(
			'form'     => array(
				'action'     => true,
				'method'     => true,
				'novalidate' => true,
				// multipart/form-data, which a form with a file field needs to send the file.
				'enctype'    => true,
			),
			// The result of a calculation in a form, such as a price or range slider value.
			'output'   => array(
				'for'  => true,
				'name' => true,
				'form' => true,
			),
			'input'    => array_merge(
				$form_common,
				array(
					'type'         => true,
					'placeholder'  => true,
					'checked'      => true,
					'min'          => true,
					'max'          => true,
					'step'         => true,
					'minlength'    => true,
					'maxlength'    => true,
					'pattern'      => true,
					'size'         => true,
					'list'         => true,
					'multiple'     => true,
					'accept'       => true,
					'inputmode'    => true,
					'enterkeyhint' => true,
				)
			),
			'select'   => array_merge(
				$form_common,
				array(
					'multiple' => true,
					'size'     => true,
				)
			),
			'option'   => array(
				'value'    => true,
				'selected' => true,
				'disabled' => true,
				'label'    => true,
			),
			'optgroup' => array(
				'label'    => true,
				'disabled' => true,
			),
			'textarea' => array_merge(
				$form_common,
				array(
					'placeholder' => true,
					'rows'        => true,
					'cols'        => true,
					'maxlength'   => true,
				)
			),
			'button'   => array_merge( $form_common, array( 'type' => true ) ),
			'label'    => array( 'for' => true ),
			'iframe'   => array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'name'            => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'sandbox'         => true,
				// The iframe of a WordPress post embed (wp_oembed_get(), [embed]).
				'marginwidth'     => true,
				'marginheight'    => true,
				'scrolling'       => true,
				'security'        => true,
			),
			// The Button block's "download" link option; the Social Share block's share link (`url`,
			// read by ultp.js and passed to window.open(); its protocol is checked like an href, see
			// Kses_Filters::ultp_kses_uri_attributes()); the video icon's popup options.
			'a'        => array(
				'download'       => true,
				'url'            => true,
				'enableautoplay' => true,
			),
			// The Social Share block's wrapper: post ID and share count, sent by ultp.js to ultp_share_count.
			// The video icon of post blocks: popup options read by ultp.js and PostX Pro.
			'div'      => array(
				'postid'           => true,
				'count'            => true,
				'enablevideopopup' => true,
				'enableautoplay'   => true,
			),
			'img'      => array(
				'srcset'        => true,
				'sizes'         => true,
				'loading'       => true,
				'decoding'      => true,
				'fetchpriority' => true,
				'crossorigin'   => true,
			),
			// Embed code only: pre_kses removes every other <script> before this list applies, and keeps one
			// only when its src is an exact script file of a known provider (Rendered_Content_Pre_Kses::ultp_embed_script_sources()).
			'script'   => array(
				'src'            => true,
				'async'          => true,
				'defer'          => true,
				'charset'        => true,
				'type'           => true,
				'crossorigin'    => true,
				'referrerpolicy' => true,
			),
			// Canvas, such as a chart in pasted HTML. Plain attributes only.
			'canvas'   => array(
				'width'  => true,
				'height' => true,
			),
			// The fallback an image plugin adds beside a lazy-loaded <img>. pre_kses (Rendered_Content_Pre_Kses::ultp_pre_kses_rendered_content())
			// filters its body and puts the tags back, so they must pass here: without them the
			// fallback image would be left in the page as a second, visible image.
			'noscript' => array(),
			// An inert <template>, such as the popup markup a gallery or portfolio plugin keeps beside each
			// item. wp_kses() reads markup as text, so the tags inside it are filtered by this same list.
			// Only the global attributes below apply: shadowrootmode and the other shadow DOM options stay out.
			'template' => array(),
			'picture'  => array(),
			'source'   => array(
				'src'    => true,
				'srcset' => true,
				'sizes'  => true,
				'media'  => true,
				'type'   => true,
			),
		);

		// SVG elements and the presentation attributes icons use (see Svg_Allowed_Html::content()).
		foreach ( Svg_Allowed_Html::content() as $svg_tag => $svg_attributes ) {
			$extra[ $svg_tag ] = $svg_attributes;
		}

		foreach ( $extra as $tag => $attributes ) {
			$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array(), $attributes );
		}

		/**
		 * Filters the wp_kses() allowlist for rendered page content (blocks, template parts, builder output).
		 *
		 * Runs before the global attributes (id, class, style, aria-*, data-*) are added to every tag, so a
		 * tag added here gets them too. The result is cached for the request, so add the callback before
		 * content is rendered. Return the array, with the tags you need added.
		 *
		 * Usage, from another plugin (wp_kses() format: lowercase tag => array of lowercase attribute => true):
		 *
		 *     add_filter( 'ultp_rendered_content_allowed_html', function ( $allowed ) {
		 *         // A tag that is not in the list yet.
		 *         $allowed['video'] = array(
		 *             'src'      => true,
		 *             'poster'   => true,
		 *             'controls' => true,
		 *             'loop'     => true,
		 *             'muted'    => true,
		 *         );
		 *         // An extra attribute on a tag that is already allowed.
		 *         $allowed['a']['data-lightbox'] = true;
		 *
		 *         // Several tags at once, merged into the list. Names are lowercase.
		 *         return array_merge(
		 *             $allowed,
		 *             array(
		 *                 'audio' => array(
		 *                     'src'      => true,
		 *                     'controls' => true,
		 *                     'loop'     => true,
		 *                     'preload'  => true,
		 *                 ),
		 *                 'track' => array(
		 *                     'src'     => true,
		 *                     'kind'    => true,
		 *                     'srclang' => true,
		 *                     'label'   => true,
		 *                 ),
		 *             )
		 *         );
		 *     } );
		 *
		 * Add the callback on `plugins_loaded` or `init`, and return the array you were given (never
		 * a non-array). Only add what the plugin really prints: every tag added here is allowed in all
		 * PostX blocks that print through this list.
		 *
		 * @since 5.1.9
		 * @param array $allowed Tag name => allowed attributes (wp_kses() format).
		 */
		$filtered = apply_filters( 'ultp_rendered_content_allowed_html', $allowed );
		if ( is_array( $filtered ) ) {
			$allowed = $filtered;
		}

		// Attributes any element may carry. wp_kses() matches only data-* by prefix, so the ARIA 1.2
		// attributes are listed one by one.
		$global = array_fill_keys(
			array(
				'id', 'class', 'style', 'title', 'role', 'lang', 'dir', 'hidden', 'tabindex', 'data-*', 'xml:lang',
				'itemprop', 'itemscope', 'itemtype', 'itemid', 'itemref',
				'aria-activedescendant', 'aria-atomic', 'aria-autocomplete', 'aria-braillelabel',
				'aria-brailleroledescription', 'aria-busy', 'aria-checked', 'aria-colcount', 'aria-colindex',
				'aria-colindextext', 'aria-colspan', 'aria-controls', 'aria-current', 'aria-describedby',
				'aria-description', 'aria-details', 'aria-disabled', 'aria-errormessage', 'aria-expanded',
				'aria-flowto', 'aria-haspopup', 'aria-hidden', 'aria-invalid', 'aria-keyshortcuts', 'aria-label',
				'aria-labelledby', 'aria-level', 'aria-live', 'aria-modal', 'aria-multiline', 'aria-multiselectable',
				'aria-orientation', 'aria-owns', 'aria-placeholder', 'aria-posinset', 'aria-pressed', 'aria-readonly',
				'aria-relevant', 'aria-required', 'aria-roledescription', 'aria-rowcount', 'aria-rowindex',
				'aria-rowindextext', 'aria-rowspan', 'aria-selected', 'aria-setsize', 'aria-sort', 'aria-valuemax',
				'aria-valuemin', 'aria-valuenow', 'aria-valuetext',
			),
			true
		);
		foreach ( $allowed as $tag => $attributes ) {
			$allowed[ $tag ] = array_merge( is_array( $attributes ) ? $attributes : array(), $global );
		}

		return $allowed;
	}
}
