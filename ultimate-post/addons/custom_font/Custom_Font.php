<?php
namespace ULTP;

defined( 'ABSPATH' ) || exit;

class Custom_Font {
	public function __construct() {
		$this->custom_font_post_type_callback();
		add_action( 'add_meta_boxes', array( $this, 'init_metabox_callback' ) );
		add_action( 'save_post', array( $this, 'metabox_save_data' ) );
		add_filter( 'manage_ultp_custom_font_posts_columns', array( $this, 'templates_table_head' ) );
		add_action( 'manage_ultp_custom_font_posts_custom_column', array( $this, 'templates_table_content' ), 10, 2 );
		add_filter( 'upload_mimes', array( $this, 'add_file_types_to_uploads' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'font_correct_filetypes' ), 10, 5 );
		add_filter( 'wp_handle_upload_prefilter', array( $this, 'sanitize_svg_upload' ) );
		add_filter( 'wp_handle_sideload_prefilter', array( $this, 'sanitize_svg_upload' ) );
		add_filter( 'enter_title_here', array( $this, 'update_custom_font_title' ), 10, 2 );
		add_action( 'load-post-new.php', array( $this, 'redirect_add_new' ) );
	}

	public function update_custom_font_title( $title, $post ) {
		if ( isset( $post->post_type ) && 'ultp_custom_font' === $post->post_type ) {
			return __( 'Add Font Family Name', 'ultimate-post' );
		}
		return $title;
	}

	public function font_correct_filetypes( $data, $file, $filename, $mimes, $real_mime ) {
		if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
			return $data;
		}

		$wp_file_type = wp_check_filetype( $filename, $mimes );

		if ( 'ttf' === $wp_file_type['ext'] ) {
			$data['ext']  = 'ttf';
			$data['type'] = 'font/ttf';
		}
		return $data;
	}


	public function add_file_types_to_uploads( $file_types ) {
		if ( 'ultp_custom_font' == get_post_type() || current_user_can( 'manage_options' ) ) {
			$new_filetypes          = array();
			$new_filetypes['woff']  = 'font/woff';
			$new_filetypes['woff2'] = 'font/woff2';
			$new_filetypes['ttf']   = 'font/ttf';
			$new_filetypes['eot']   = 'font/ttf';
			// SVG only for a custom font, where every upload is sanitized by sanitize_svg_upload().
			if ( $this->is_custom_font_upload() ) {
				$new_filetypes['svg'] = 'image/svg+xml';
			}
			$file_types = array_merge( $file_types, $new_filetypes );
			return $file_types;
		} else {
			return $file_types;
		}
	}

	/**
	 * Whether the current request uploads to, or edits, a custom font the user may edit.
	 *
	 * Uploads from the font screen's media modal send the font as `post_id`, with the media
	 * uploader's nonce in `_wpnonce` (action 'media-form', see wp_plupload_default_settings()).
	 * That nonce is checked here too; without a valid one the request is not a custom font
	 * upload. The screen itself is recognised by the global post.
	 *
	 * @return bool
	 */
	private function is_custom_font_upload() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( ! current_user_can( 'upload_files' ) ) {
			return false;
		}
		$post_id = 0;
		if ( isset( $_REQUEST['post_id'] ) ) {
			$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'media-form' ) ) {
				return false;
			}
			$post_id = absint( wp_unslash( $_REQUEST['post_id'] ) );
		}
		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}
		if ( $post_id <= 0 || 'ultp_custom_font' !== get_post_type( $post_id ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}


	/**
	 * Clean an SVG uploaded to a custom font.
	 *
	 * Only runs for custom font uploads, the one place this add-on allows SVG. The file keeps
	 * only its font markup; an SVG that is not a font is refused. SVG uploads anywhere else
	 * are not touched here: WordPress refuses them unless another plugin allows SVG.
	 *
	 * @param array $file Upload data from `$_FILES`.
	 * @return array
	 */
	public function sanitize_svg_upload( $file ) {
		if ( empty( $file['name'] ) || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return $file;
		}
		if ( 'svg' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) ) {
			return $file;
		}
		if ( ! $this->is_custom_font_upload() ) {
			return $file;
		}
		$sanitized = Svg_Font_Sanitizer::sanitize_file( $file['tmp_name'] );
		if ( is_wp_error( $sanitized ) ) {
			$file['error'] = $sanitized->get_error_message();
		}
		return $file;
	}

	/**
	 * Font weight as stored and printed: 100-900 in steps of 100, normal or bold.
	 *
	 * @param string $weight Raw weight.
	 * @return string
	 */
	public static function sanitize_font_weight( $weight ) {
		$weight = strtolower( trim( (string) $weight ) );
		if ( in_array( $weight, array( 'normal', 'bold', '100', '200', '300', '400', '500', '600', '700', '800', '900' ), true ) ) {
			return $weight;
		}
		return 'normal';
	}

	/**
	 * Font family name safe to print inside a CSS string or a style attribute.
	 *
	 * @param string $font_name Post title of the font.
	 * @return string
	 */
	public static function sanitize_font_family( $font_name ) {
		return str_replace( array( '"', '\\', ';', '{', '}', '<', '>' ), '', (string) $font_name );
	}

	/**
	 * Font family name as one quoted CSS string, for a @font-face rule or a style attribute.
	 *
	 * The name is the post title, which is also the name the block's font lookup matches. Control
	 * characters are removed, and an ampersand becomes a CSS hex escape. An HTML attribute decodes
	 * entities such as &#59; before the browser reads the CSS, and esc_attr() keeps an existing entity
	 * as it is, so the value must not contain an ampersand.
	 *
	 * @param string $font_name Post title of the font.
	 * @return string The name in double quotes, for example "Open Sans".
	 */
	private static function font_family_value( $font_name ) {
		$name = preg_replace( '/[\x00-\x1F\x7F]/', '', self::sanitize_font_family( $font_name ) );
		return '"' . str_replace( '&', '\26 ', $name ) . '"';
	}

	// Template Heading Add
	public function templates_table_head( $defaults ) {
		$type_array        = array(
			'preview' => '<span class="ultp-custom-font-preview-th">' . esc_html__( 'Preview', 'ultimate-post' ) . '</span>',
			'woff'    => esc_html__( 'WOFF', 'ultimate-post' ),
			'woff2'   => esc_html__( 'WOFF2', 'ultimate-post' ),
			'ttf'     => esc_html__( 'TTF', 'ultimate-post' ),
			'svg'     => esc_html__( 'SVG', 'ultimate-post' ),
			'eot'     => esc_html__( 'EOT', 'ultimate-post' ),
		);
		$defaults['title'] = esc_html__( 'Font Family', 'ultimate-post' );
		array_splice( $defaults, 2, 0, $type_array );

		return $defaults;
	}


	// Get Font Face
	public function get_font_face( $settings, $font_name ) {
		$font_src = array();
		if ( $settings['woff'] ) {
			array_push( $font_src, 'url("' . esc_url_raw( $settings['woff'] ) . '") format("woff")' );
		}
		if ( $settings['woff2'] ) {
			array_push( $font_src, 'url("' . esc_url_raw( $settings['woff2'] ) . '") format("woff2")' );
		}
		if ( $settings['ttf'] ) {
			array_push( $font_src, 'url("' . esc_url_raw( $settings['ttf'] ) . '") format("TrueType")' );
		}
		if ( $settings['svg'] ) {
			array_push( $font_src, 'url("' . esc_url_raw( $settings['svg'] ) . '") format("svg")' );
		}
		if ( $settings['eot'] ) {
			array_push( $font_src, 'url("' . esc_url_raw( $settings['eot'] ) . '") format("eot")' );
		}
		$font_face = '@font-face {
            font-family: ' . self::font_family_value( $font_name ) . ';
            font-weight: ' . self::sanitize_font_weight( isset( $settings['weight'] ) ? $settings['weight'] : '' ) . ';
            src: ' . implode( ', ', $font_src ) . ';
        }';

		return $font_face;
	}


	/**
	 * Queue the @font-face of a font preview on the Custom Fonts screens.
	 *
	 * The list table and the meta box render in the admin body, after the <head> has printed its
	 * styles, so WordPress prints this one in the admin footer (print_late_styles()). One handle per
	 * distinct @font-face: each font variation gets its own, and a row rendered once per column adds
	 * its CSS only once.
	 *
	 * @param string $font_face The @font-face rule from get_font_face().
	 * @return void
	 */
	private function enqueue_font_face( $font_face ) {
		$handle = 'ultp-custom-font-' . md5( $font_face );
		if ( wp_style_is( $handle, 'registered' ) ) {
			return;
		}
		wp_register_style( $handle, false, array(), ULTP_VER );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, CSS_Sanitizer::ultp_esc_css( $font_face ) );
	}

	// Column Content
	public function templates_table_content( $column_id, $post_id ) {
		$woff     = $woff2 = $ttf = $svg = $eot = false;
		$settings = get_post_meta( $post_id, '_ultp_font_settings', true );

		if ( $settings ) {
			foreach ( $settings as $key => $value ) {
				if ( $value['woff'] ) {
					$woff = true; }
				if ( $value['woff2'] ) {
					$woff2 = true; }
				if ( $value['ttf'] ) {
					$ttf = true; }
				if ( $value['svg'] ) {
					$svg = true; }
				if ( $value['eot'] ) {
					$eot = true; }
			}
			// The raw title, as the meta box and the block's font lookup use it. get_the_title() would
			// texturize quotes into entities, which are not part of the name.
			$font_name = (string) get_post_field( 'post_title', $post_id, 'raw' );
			$this->enqueue_font_face( $this->get_font_face( $settings[0], $font_name ) );

			// Strict: a column ID added by another plugin (e.g. 'seo') must not match case 0. PHP 7.4's loose
			// switch would match it, because 'seo' == 0 there. Only integers and digit strings map to a column.
			$column_index = ( is_int( $column_id ) || ( is_string( $column_id ) && preg_match( '/^[0-9]+$/', $column_id ) ) ) ? (int) $column_id : -1;
			switch ( $column_index ) {
				case 0:
					echo '<span class="ultp-custom-font-preview" style="' . esc_attr( 'font-family: ' . self::font_family_value( $font_name ) ) . '">' . esc_html__( 'The quick brown fox jumps over the lazy dog.', 'ultimate-post' ) . '</span>';
					break;
				case 1:
					echo '<span class="dashicons ' . ( $woff ? 'dashicons-yes' : 'dashicons-no-alt' ) . '"></span>';
					break;
				case 2:
					echo '<span class="dashicons ' . ( $woff2 ? 'dashicons-yes' : 'dashicons-no-alt' ) . '"></span>';
					break;
				case 3:
					echo '<span class="dashicons ' . ( $ttf ? 'dashicons-yes' : 'dashicons-no-alt' ) . '"></span>';
					break;
				case 4:
					echo '<span class="dashicons ' . ( $svg ? 'dashicons-yes' : 'dashicons-no-alt' ) . '"></span>';
					break;
				case 5:
					echo '<span class="dashicons ' . ( $eot ? 'dashicons-yes' : 'dashicons-no-alt' ) . '"></span>';
					break;
				default:
					break;
			}
		}
	}


	function init_metabox_callback() {
		add_meta_box(
			'ultp-custom-font-id',
			__( 'Font Variations', 'ultimate-post' ),
			array( $this, 'custom_font_callback' ),
			'ultp_custom_font',
			'advanced'
		);
	}


	function set_data( $arr = array(), $font_name = '' ) {
		?>
		<fieldset class="ultp-custom-font-container ultp-custom-font<?php echo empty( $arr ) ? '-copy' : ''; ?>">
			<legend><?php esc_html_e( 'Font variation', 'ultimate-post' ); ?></legend>
			<div class="ultp-custom-font-heading">
				<div>
					<strong><?php echo esc_html__( 'Weight', 'ultimate-post' ); ?></strong>
					<span class="ultp-custom-font-weight"><?php echo esc_html( $arr['weight'] ?? '' ); ?></span>
					<select name="weight[]" aria-label="<?php esc_attr_e( 'Weight', 'ultimate-post' ); ?>">
						<?php $weight = isset( $arr['weight'] ) ? $arr['weight'] : ''; ?>
						<option <?php selected( $weight, 'normal' ); ?> value="normal"><?php echo esc_html__( 'Normal', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '100' ); ?> value="100"><?php echo esc_html__( '100', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '200' ); ?> value="200"><?php echo esc_html__( '200', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '300' ); ?> value="300"><?php echo esc_html__( '300', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '400' ); ?> value="400"><?php echo esc_html__( '400', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '500' ); ?> value="500"><?php echo esc_html__( '500', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '600' ); ?> value="600"><?php echo esc_html__( '600', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '700' ); ?> value="700"><?php echo esc_html__( '700', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '800' ); ?> value="800"><?php echo esc_html__( '800', 'ultimate-post' ); ?></option>
						<option <?php selected( $weight, '900' ); ?> value="900"><?php echo esc_html__( '900', 'ultimate-post' ); ?></option>
					</select>
				</div>
				<?php
					$preview_style = '';
				if ( ! empty( $arr ) ) {
					$this->enqueue_font_face( $this->get_font_face( $arr, $font_name ) );
					$preview_style = 'font-family: ' . self::font_family_value( $font_name ) . '; font-weight: ' . self::sanitize_font_weight( isset( $arr['weight'] ) ? $arr['weight'] : '' );
				}
				?>
				<span <?php echo '' !== $preview_style ? 'style="' . esc_attr( $preview_style ) . '"' : ''; ?> class="ultp-custom-font-preview"><?php echo esc_html__( 'The quick brown fox jumps over the lazy dog', 'ultimate-post' ); ?></span>
				<div class="ultp-custom-font-actions">
					<button type="button" class="button ultp-custom-font-edit"><?php echo esc_html__( 'Edit', 'ultimate-post' ); ?></button>
					<button type="button" class="button ultp-custom-font-close"><?php echo esc_html__( 'Close', 'ultimate-post' ); ?></button>
					<button
						type="button"
						class="button ultp-custom-font-delete"
					><?php esc_html_e( 'Delete', 'ultimate-post' ); ?></button>
				</div>
			</div>
			<div class="ultp-custom-font-content">
				<?php
				$fields = array(
					'woff'  => array( __( 'WOFF File', 'ultimate-post' ), __( 'The web open Font Format, Used by Modern Browsers', 'ultimate-post' ) ),
					'woff2' => array( __( 'WOFF2 File', 'ultimate-post' ), __( 'The web open Font Format 2, Used by Super Modern Browsers', 'ultimate-post' ) ),
					'ttf'   => array( __( 'TTF File', 'ultimate-post' ), __( 'TrueType Fonts, Used for better supporting Safari, Android, iOS', 'ultimate-post' ) ),
					'svg'   => array( __( 'SVG File', 'ultimate-post' ), __( 'SVG font allow SVG to be used as glyphs when displaying text, Used by Legacy iOS', 'ultimate-post' ) ),
					'eot'   => array( __( 'EOT File', 'ultimate-post' ), __( 'Embedded OpenType, Used by IE6-IE9 Browsers', 'ultimate-post' ) ),
				);
				?>
				<table class="form-table">
					<tbody>
						<?php foreach ( $fields as $format => list( $label, $placeholder ) ) : ?>
							<tr class="ultp-font-file-list">
								<th scope="row"><?php echo esc_html( $label ); ?></th>
								<td>
									<input
										type="text"
										class="regular-text"
										name="<?php echo esc_attr( $format ); ?>[]"
										aria-label="<?php echo esc_attr( $label ); ?>"
										value="<?php echo esc_attr( $arr[ $format ] ?? '' ); ?>"
										placeholder="<?php echo esc_attr( $placeholder ); ?>"
									/>
									<button type="button" class="button ultp-font-upload"><?php esc_html_e( 'Upload', 'ultimate-post' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</fieldset>
		<?php
	}


	function custom_font_callback( $post ) {
		wp_nonce_field( 'font_meta_box', 'custom_font_nonce' );
		$settings = get_post_meta( $post->ID, '_ultp_font_settings', true );

		$this->set_data(); // Set Empty Data

		if ( is_array( $settings ) && ! empty( $settings ) ) {
			foreach ( $settings as $key => $val ) {
				$this->set_data( $val, $post->post_title );
			}
		}
		echo '<button type="button" class="button button-primary ultp-font-variation-action">' . esc_html__( 'Add Variation', 'ultimate-post' ) . '</button>';
	}


	function metabox_save_data( $post_id ) {
		if ( ! isset( $_POST['custom_font_nonce'] ) ) {
			return; }
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['custom_font_nonce'] ) ), 'font_meta_box' ) ) {
			return; }
		// A nonce proves the form, not the right to edit this post: check the post type, autosave and capability too.
		if ( 'ultp_custom_font' !== get_post_type( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$arr = array();
		if ( isset( $_POST['weight'] ) && is_array( $_POST['weight'] ) ) {
			// One list per field, unslashed and sanitized once. A non-array field counts as empty.
			$posted = array();
			foreach ( array( 'weight', 'woff', 'woff2', 'ttf', 'svg', 'eot' ) as $field ) {
				$posted[ $field ] = isset( $_POST[ $field ] ) && is_array( $_POST[ $field ] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST[ $field ] ) ) : array();
			}
			foreach ( $posted['weight'] as $i => $weight ) {
				if ( ! empty( $posted['woff'][ $i ] ) ||
					! empty( $posted['woff2'][ $i ] ) ||
					! empty( $posted['ttf'][ $i ] ) ||
					! empty( $posted['svg'][ $i ] ) ||
					! empty( $posted['eot'][ $i ] ) ) {
							$temp           = array();
							$temp['weight'] = self::sanitize_font_weight( $weight );
							$temp['woff']   = isset( $posted['woff'][ $i ] ) ? $posted['woff'][ $i ] : '';
							$temp['woff2']  = isset( $posted['woff2'][ $i ] ) ? $posted['woff2'][ $i ] : '';
							$temp['ttf']    = isset( $posted['ttf'][ $i ] ) ? $posted['ttf'][ $i ] : '';
							$temp['svg']    = isset( $posted['svg'][ $i ] ) ? $posted['svg'][ $i ] : '';
							$temp['eot']    = isset( $posted['eot'][ $i ] ) ? $posted['eot'][ $i ] : '';
							$arr[]          = $temp;
				}
			}
			// update_post_meta() unslashes again, so the value goes back slashed.
			update_post_meta( $post_id, '_ultp_font_settings', wp_slash( $arr ) );
		}
	}

	// Templates Post Type Register
	public function custom_font_post_type_callback() {
		$labels = array(
			'name'               => _x( 'Custom Fonts', 'Custom Font', 'ultimate-post' ),
			'singular_name'      => _x( 'Saved Custom Font', 'Custom Font', 'ultimate-post' ),
			'menu_name'          => __( 'Saved Custom Font', 'ultimate-post' ),
			'parent_item_colon'  => __( 'Parent Custom Font', 'ultimate-post' ),
			'all_items'          => __( 'Saved Custom Font', 'ultimate-post' ),
			'view_item'          => __( 'View Custom Font', 'ultimate-post' ),
			'add_new_item'       => __( 'Add New', 'ultimate-post' ),
			'add_new'            => __( 'Add New', 'ultimate-post' ),
			'edit_item'          => __( 'Edit Custom Font', 'ultimate-post' ),
			'update_item'        => __( 'Update Custom Font', 'ultimate-post' ),
			'search_items'       => __( 'Search Custom Font', 'ultimate-post' ),
			'not_found'          => __( 'No Custom Font Found', 'ultimate-post' ),
			'not_found_in_trash' => __( 'Not Custom Font found in Trash', 'ultimate-post' ),
		);
		$args   = array(
			'labels'              => $labels,
			'show_in_rest'        => true,
			'supports'            => array( 'title' ),
			'hierarchical'        => false,
			'public'              => false,
			'rewrite'             => false,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'exclude_from_search' => true,
			'capability_type'     => 'page',
		);
		if ( ! self::can_create() ) {
			// Existing fonts can still be edited, published and deleted; no screen or API creates one.
			// WordPress maps the other capabilities only with map_meta_cap, which it turns on by
			// itself only while no capability is given.
			$args['capabilities'] = array( 'create_posts' => 'do_not_allow' );
			$args['map_meta_cap'] = true;
		}
		register_post_type( 'ultp_custom_font', $args );
	}

	/**
	 * Whether new Custom Fonts can be created. Once WordPress has Appearance > Fonts, new fonts are
	 * added there; existing Custom Fonts keep working and stay editable.
	 *
	 * @return bool
	 */
	public static function can_create() {
		return ! Font_Library::has_admin_screen();
	}

	/**
	 * Send the Add New screen of Custom Fonts to Appearance > Fonts when fonts are added there.
	 * Without this, WordPress refuses the screen with a bare permission error.
	 */
	public function redirect_add_new() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads which screen is opened; changes nothing.
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		if ( 'ultp_custom_font' === $post_type && ! self::can_create() && current_user_can( 'edit_theme_options' ) ) {
			wp_safe_redirect( Font_Library::admin_screen_url() );
			exit;
		}
	}
}
