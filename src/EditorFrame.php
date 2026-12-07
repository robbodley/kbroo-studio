<?php
/**
 * The site header and footer around the page in the editor.
 *
 * The editor draws the page itself, without the theme's styles (they would
 * restyle the editor). The header and footer come from the theme, or from
 * Kbroo Studio's Theme builder, and need the theme's styles and the page's
 * own display conditions to look as they will. So the editor shows them in
 * two frames of the page's own front-end URL, with this module's query var:
 * that request swaps the page's template for one with only the header, a
 * marker and the footer, and the frame tells the editor how tall the header
 * (everything above the marker) or the footer (everything below) is, and
 * which Theme builder template fills it, if any.
 *
 * The page's saved layout doesn't matter there: a Canvas page still shows
 * its header and footer in the frame, since the editor hides the frames
 * itself while the layout (saved or not) is Canvas.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use WP_Post;

defined( 'ABSPATH' ) || exit;

final class EditorFrame {

	/** Query var: the post id. */
	const VAR = 'kbroo-editor-frame';

	/** Query var: "header" or "footer". */
	const AREA_VAR = 'kbroo-frame-area';

	/** Id of the marker between the header and the footer. */
	const SPLIT_ID = 'kbroo-editor-frame-split';

	/** @var WP_Post|null Post the frame is for, on a frame request. */
	private static $post = null;

	/** @var string "header" or "footer". */
	private static $area = 'header';

	/** @var bool Whether the frame's script has been printed. */
	private static $printed = false;

	public function hooks(): void {
		add_action( 'wp', array( $this, 'detect' ), 0 );
		add_filter( 'template_include', array( $this, 'template' ), 10000 );
		add_action( 'wp_footer', array( __CLASS__, 'print_script' ), 999 );
	}

	/** Whether this request is an editor frame. */
	public static function active(): bool {
		return null !== self::$post;
	}

	/**
	 * The frame URL for a post's header or footer.
	 */
	public static function url( WP_Post $post, string $area ): string {
		$base = 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post );
		return add_query_arg(
			array(
				self::VAR      => $post->ID,
				self::AREA_VAR => 'footer' === $area ? 'footer' : 'header',
				'_wpnonce'     => wp_create_nonce( self::VAR . $post->ID ),
			),
			(string) $base
		);
	}

	/**
	 * Notice a frame request, before ThemeBuilder looks for templates and
	 * before the admin bar is set up.
	 */
	public function detect(): void {
		if ( is_admin() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked below.
		$id = absint( $_GET[ self::VAR ] ?? 0 );
		if ( ! $id ) {
			return;
		}
		$post  = get_post( $id );
		$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
		if ( ! $post || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $nonce, self::VAR . $id ) ) {
			return; // The page as usual; the editor gets no answer and shows nothing.
		}
		self::$post = $post;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked above.
		self::$area = 'footer' === sanitize_key( wp_unslash( $_GET[ self::AREA_VAR ] ?? '' ) ) ? 'footer' : 'header';
		show_admin_bar( false );
		nocache_headers();
	}

	/**
	 * Only the header and the footer.
	 *
	 * @param string $template Template file chosen so far.
	 */
	public function template( $template ) {
		if ( ! self::active() ) {
			return $template;
		}
		if ( ! wp_is_block_theme() ) {
			return KBROO_STUDIO_DIR . 'templates/editor-frame.php';
		}
		global $_wp_current_template_content;
		$_wp_current_template_content = self::block_template( (string) $_wp_current_template_content );
		return ABSPATH . WPINC . '/template-canvas.php';
	}

	/**
	 * Block themes: the header and footer template parts of the template
	 * this page would use (else the theme's "header" and "footer" parts),
	 * with the marker between them.
	 *
	 * @param string $content The page's block template.
	 */
	private static function block_template( string $content ): string {
		$parts = array(
			'header' => '',
			'footer' => '',
		);
		$find  = function ( array $blocks ) use ( &$find, &$parts ) {
			foreach ( $blocks as $block ) {
				if ( 'core/template-part' === ( $block['blockName'] ?? '' ) ) {
					$attrs = (array) ( $block['attrs'] ?? array() );
					foreach ( array_keys( $parts ) as $area ) {
						$slug = (string) ( $attrs['slug'] ?? '' );
						$hit  = $area === ( $attrs['area'] ?? '' ) || $area === ( $attrs['tagName'] ?? '' ) || $area === $slug || 0 === strpos( $slug, $area . '-' );
						if ( $hit && '' === $parts[ $area ] ) {
							$parts[ $area ] = serialize_block( $block );
						}
					}
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$find( $block['innerBlocks'] );
				}
			}
		};
		$find( parse_blocks( $content ) );

		$theme = wp_json_encode( get_stylesheet() );
		foreach ( $parts as $area => $markup ) {
			if ( '' === $markup ) {
				$parts[ $area ] = '<!-- wp:template-part {"slug":"' . $area . '","theme":' . $theme . ',"tagName":"' . $area . '","area":"' . $area . '"} /-->';
			}
		}
		return $parts['header'] . '<!-- wp:html --><div id="' . self::SPLIT_ID . '"></div><!-- /wp:html -->' . $parts['footer'];
	}

	/**
	 * The Theme builder template showing in an area of this request, for
	 * the editor's label and Edit link.
	 */
	private static function template_info( string $area ): ?array {
		$post = Plugin::instance()->theme_builder()->find( $area );
		if ( ! $post ) {
			return null;
		}
		return array(
			'id'      => $post->ID,
			'title'   => get_the_title( $post ),
			'editUrl' => current_user_can( 'edit_post', $post->ID ) ? Document::editor_url( $post ) : '',
		);
	}

	/**
	 * The script that measures the frame and tells the editor. In the footer
	 * frame it also scrolls the footer into view.
	 */
	public static function print_script(): void {
		if ( ! self::active() || self::$printed ) {
			return;
		}
		self::$printed = true;

		$admin  = wp_parse_url( admin_url() );
		$origin = ( $admin['scheme'] ?? 'https' ) . '://' . ( $admin['host'] ?? '' ) . ( isset( $admin['port'] ) ? ':' . $admin['port'] : '' );
		$data   = array(
			'post'     => self::$post->ID,
			'area'     => self::$area,
			'template' => self::template_info( self::$area ),
		);
		?>
<style id="kbroo-editor-frame">html,body{overflow:hidden!important;scrollbar-width:none}#<?php echo esc_attr( self::SPLIT_ID ); ?>{display:block;height:0;margin:0;padding:0}</style>
<script id="kbroo-editor-frame-js">
( function () {
	var data = <?php echo wp_json_encode( $data ); ?>;
	var origin = <?php echo wp_json_encode( $origin ); ?>;
	var last = -1;
	function measure() {
		var split = document.getElementById( <?php echo wp_json_encode( self::SPLIT_ID ); ?> );
		if ( ! split || window.parent === window ) {
			return;
		}
		var top = Math.round( split.getBoundingClientRect().top + window.pageYOffset );
		var total = Math.max( document.documentElement.scrollHeight, document.body ? document.body.scrollHeight : 0 );
		var height = data.area === 'footer' ? Math.max( 0, total - top ) : top;
		if ( data.area === 'footer' ) {
			window.scrollTo( 0, top );
		}
		if ( Math.abs( height - last ) < 2 ) {
			return;
		}
		last = height;
		data.height = height;
		try {
			window.parent.postMessage( { kbrooEditorFrame: data }, origin );
		} catch ( e ) {}
	}
	measure();
	window.addEventListener( 'load', measure );
	window.addEventListener( 'resize', measure );
	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( measure );
	}
	if ( window.ResizeObserver && document.body ) {
		new ResizeObserver( measure ).observe( document.body );
	}
	// Late scripts (sliders, sticky headers) settle after load.
	setTimeout( measure, 500 );
	setTimeout( measure, 1500 );
} )();
</script>
		<?php
	}
}
