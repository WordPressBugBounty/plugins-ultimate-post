<?php
defined( 'ABSPATH' ) || exit;

add_action( 'et_builder_ready', 'ultp_postx_template_divi_modules' );

function ultp_postx_template_divi_modules() {

	// Divi 5 can fire et_builder_ready more than once in a request (registering third-party modules,
	// then loading its module framework): the module is declared and registered once.
	if ( ! class_exists( 'ET_Builder_Module' ) || class_exists( 'PostX_Template_Module', false ) ) {
		return; }

	// init() writes $name and $icon_path, which ET_Builder_Module may not declare. The attribute stops
	// PHP 8.2+ deprecation notices without redeclaring a parent property.
	#[\AllowDynamicProperties]
	class PostX_Template_Module extends ET_Builder_Module {

		public $slug       = 'ultp_postx_template';
		public $vb_support = 'partial';

		function init() {
			$this->name      = esc_html__( 'PostX Template', 'ultimate-post' );
			$this->icon_path = plugin_dir_path( __FILE__ ) . 'icon.svg';
		}

		function get_fields() {
			return array(
				'templates' => array(
					'label'       => esc_html__( 'Select Your Template', 'ultimate-post' ),
					'type'        => 'select',
					'options'     => ultimate_post()->get_all_lists( 'ultp_templates', 'none' ),
					'default'     => 'none',
					'description' => esc_html__( 'Pick a Template from your saved ones. Or create a template from: <strong><i>Dashboard > PostX > Saved Templates</i></strong>', 'ultimate-post' ),
				),
			);
		}

		function render( $attrs, $render_slug, $content = null ) {
			$templates = $this->props['templates'];

			$output     = '';
			$content    = '';
			$body_class = get_body_class();
			if ( $templates && $templates != 'none' ) {
				$args      = array(
					'p'         => $templates,
					'post_type' => 'ultp_templates',
				);
				$the_query = new \WP_Query( $args );
				if ( $the_query->have_posts() ) {
					while ( $the_query->have_posts() ) {
						$the_query->the_post();
						// Builder preview only. The <style> element is printed by WordPress (build_css_for_inline_print()).
						// Divi 5's builder renders this module in a preview of the page (et_vb_preview_id) and copies
						// only the module's HTML into its canvas, without the page's enqueued styles.
						$in_builder = in_array( 'et-fb', $body_class, true )
							|| ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() )
							|| ( is_preview() && isset( $_GET['et_vb_preview_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of Divi's builder preview.
						$css        = $in_builder ? ultimate_post()->build_css_for_inline_print( $templates, true, true ) : '';
						if ( ! $css ) {
							// Front end: enqueue the template's CSS, as the [postx_template] shortcode does.
							do_action(
								'ultp_enqueue_postx_block_css',
								array(
									'post_id' => $templates,
									'css'     => '',
								)
							);
						}
						// The same steps as the_content(), returned instead of echoed, so no output buffer is needed.
						$post_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
						// The template's CSS (Divi builder preview only), printed by WordPress and outside
						// wp_kses(), which would turn the `>` of a child selector into `&gt;`; then the
						// template's rendered content, filtered by wp_kses() with its <noscript> fallbacks kept.
						$content = $css . ultimate_post()->kses_rendered_content( $post_content );
					}
					wp_reset_postdata();
				}
			} elseif ( in_array( 'et-fb', $body_class ) ) {
					/* translators: %s: Navigation path to the Saved Templates page. */
					$content = '<p style="text-align:center;">' . sprintf( esc_html__( 'Pick a Template from your saved ones. Or create a template from: %s.', 'ultimate-post' ) . ' ', '<strong><i>' . esc_html__( 'Dashboard > PostX > Saved Templates', 'ultimate-post' ) . '</i></strong>' ) . '</p>';
			}

			// Render module content
			$output = sprintf(
				'<div class="ultp-shortcode" data-postid="%1$s">%2$s</div>',
				esc_attr( $templates ),
				et_sanitized_previously( $content )
			);

			return $this->_render_module_wrapper( $output, $render_slug );
		}
	}

	new PostX_Template_Module();
}
