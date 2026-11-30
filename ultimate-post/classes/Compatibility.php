<?php
/**
 * Compatibility Action.
 *
 * @package ULTP\Compatibility
 * @since v.1.1.0
 */

namespace ULTP;

defined( 'ABSPATH' ) || exit;

/**
 * Compatibility class.
 *
 * Handles compatibility with other plugins and themes for Ultimate Post.
 *
 * @package ULTP\Compatibility
 * @since 4.0.0
 */
class Compatibility {

	/**
	 * Setup class.
	 *
	 * @since v.1.1.0
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'handle_front_page_builder' ) );

		// PublishPress Revisions Plugin Compatibility Add
		add_action( 'revisionary_copy_postmeta', array( $this, 'ultp_revisionary_copy_postmeta_callback' ), 10, 3 );
	}

	/**
	 * Compatibility for Front Page Builder
	 *
	 * @since 4.1.12
	 */
	public function handle_front_page_builder() {

		if ( get_option( 'ultp_frontpage_builder_comp' ) != 'yes' ) {
			$builder_condition = ultimate_post()->normalize_builder_conditions( get_option( 'ultp_builder_conditions', array() ) );
			if ( ! empty( $builder_condition ) &&
				! empty( $builder_condition['singular'] )
			) {
				$f_pages = array();
				foreach ( $builder_condition['singular'] as $id => $paths ) {
					if ( in_array( 'include/singular/front_page', $paths ) ) {
						$f_pages[ $id ] = array( 'include/front_page' ); // Add the ID to the list
						update_post_meta( $id, '_ultp_builder_type', 'front_page' );
						unset( $builder_condition['singular'][ $id ] );
					}
				}
				if ( empty( $builder_condition['front_page'] ) ) {
					$builder_condition['front_page'] = $f_pages;
				} else {
					$builder_condition['front_page'] = $builder_condition['front_page'] + $f_pages;
				}
				update_option( 'ultp_builder_conditions', $builder_condition );
				if ( get_option( 'ultp_builder_conditions', array() ) === $builder_condition ) {
					update_option( 'ultp_frontpage_builder_comp', 'yes' );
				}
			}
		}
	}

	/**
	 * Compatibility for PublishPress Revisions Plugin
	 *
	 * @url https://wordpress.org/plugins/revisionary/
	 *
	 * @since v.2.9.8
	 *
	 * @param MIXED $from_post The source post object or ID.
	 * @param INT   $to_post_id The destination post ID.
	 * @param ARRAY $args Additional arguments.
	 */
	public function ultp_revisionary_copy_postmeta_callback( $from_post, $to_post_id, $args ) {
		return Styles::regenerate_block_css( $to_post_id );
	}

	/**
	 * Post types that are not publicly viewable but whose published posts are rendered into public pages.
	 *
	 * PostX blocks stored in one of these draw their CSS and answer their AJAX requests (paging, filters)
	 * for visitors. A post type that is publicly viewable needs no entry. When a theme or plugin keeps PostX
	 * blocks in a non-public post type and visitors see no styles, add its name to the list below.
	 *
	 * @since v.5.1.9
	 *
	 * @return string[] Post type names.
	 */
	public static function rendered_post_types() {
		$types = array(
			// PostX and WordPress core.
			'ultp_builder',
			'ultp_templates',
			'wp_template',
			'wp_template_part',
			'wp_block',
			// Themes and plugins.
			'blog_parts',
		);

		/**
		 * Filter `ultp_ajax_source_post_types`: post types that are not publicly viewable
		 * but whose published posts are rendered into public pages, such as a theme
		 * builder's layout type. Visitors get the block styles of these posts and may page
		 * and filter PostX blocks stored in them.
		 *
		 * @param array $types Post type names.
		 */
		$types = (array) apply_filters( 'ultp_ajax_source_post_types', $types );

		return array_values( array_unique( array_filter( $types, 'is_string' ) ) );
	}
}
