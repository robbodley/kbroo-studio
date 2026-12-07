<?php
/**
 * Bin, export and import for templates, from the Theme builder and
 * Templates pages.
 *
 * - Trash moves a template to the bin, with Undo in the notice. The bin
 *   (an item in each page's side panel) restores it as it was, or deletes
 *   it for good.
 * - Export downloads one template, or every template on the page, as a
 *   .json file: its name, type, layout and, for site parts, where it shows.
 * - Import takes such a file, or a template exported from Elementor
 *   (Templates > Saved Templates > Export). Imported site parts keep where
 *   they show but start switched off, so the site does not change until
 *   you switch them on.
 *
 * Each action is an admin-post request with a nonce, and goes back to the
 * page it came from with a notice.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use KbrooStudio\Widgets\Registry;
use WP_Error;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class TemplateFiles {

	const ACTION = 'kbroo_template_file';

	/** Format name and version written into exported files. */
	const FORMAT  = 'kbroo-studio-templates';
	const VERSION = 1;

	/** Largest file import takes. */
	const MAX_BYTES = 10485760;

	/** @var Registry */
	private $widgets;

	/** @var Renderer */
	private $renderer;

	public function __construct( Registry $widgets, Renderer $renderer ) {
		$this->widgets  = $widgets;
		$this->renderer = $renderer;
	}

	public function hooks(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Links
	 * ------------------------------------------------------------------ */

	/**
	 * A link that runs an action on one template (or, for export-all, on
	 * every template of a page) and comes back to that page.
	 *
	 * @param string $do      trash, restore, delete, export or export-all.
	 * @param int    $post_id Template, or 0.
	 * @param string $back    tb (Theme builder) or templates.
	 * @param string $type    Side panel filter to come back to.
	 */
	public static function url( string $do, int $post_id, string $back, string $type = '' ): string {
		$args = array(
			'action' => self::ACTION,
			'do'     => $do,
			'post'   => $post_id,
			'back'   => $back,
		);
		if ( '' !== $type ) {
			$args['type'] = $type;
		}
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), self::ACTION . '_' . $do . '_' . $post_id );
	}

	private static function back_url( string $back, string $type = '', array $args = array() ): string {
		$url = 'tb' === $back ? ThemeBuilderAdmin::url( $type ) : TemplatesAdmin::url( $type );
		return add_query_arg( $args, $url );
	}

	/* ------------------------------------------------------------------ *
	 * Queries
	 * ------------------------------------------------------------------ */

	/**
	 * Templates in the bin: site parts for the Theme builder, sections and
	 * pages for Templates.
	 *
	 * @return WP_Post[]
	 */
	public static function binned( string $back ): array {
		return array_values(
			array_filter(
				get_posts(
					array(
						'post_type'      => Templates::POST_TYPE,
						'post_status'    => 'trash',
						'posts_per_page' => 200,
						'orderby'        => 'modified',
						'order'          => 'DESC',
					)
				),
				function ( $post ) use ( $back ) {
					return ThemeBuilderAdmin::is_theme_type( Templates::type_of( $post ) ) === ( 'tb' === $back );
				}
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Handling
	 * ------------------------------------------------------------------ */

	public function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- Checked by check_admin_referer() below.
		$do      = sanitize_key( wp_unslash( $_REQUEST['do'] ?? '' ) );
		$post_id = absint( $_REQUEST['post'] ?? 0 );
		$back    = 'tb' === ( $_REQUEST['back'] ?? '' ) ? 'tb' : 'templates';
		$type    = sanitize_key( wp_unslash( $_REQUEST['type'] ?? '' ) );
		// phpcs:enable WordPress.Security.NonceVerification
		check_admin_referer( self::ACTION . '_' . $do . '_' . $post_id );

		if ( 'import' === $do ) {
			$this->import( $back, $type );
			return;
		}
		if ( 'export-all' === $do ) {
			if ( ! current_user_can( 'edit_pages' ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to export templates.', 'kbroo-studio' ), 403 );
			}
			$posts = 'tb' === $back ? ThemeBuilderAdmin::all_parts() : TemplatesAdmin::library();
			$posts = array_values(
				array_filter(
					$posts,
					function ( $post ) {
						return current_user_can( 'edit_post', $post->ID );
					}
				)
			);
			$this->download( $posts, 'tb' === $back ? 'kbroo-site-parts' : 'kbroo-templates' );
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post || ! Templates::is_template( $post ) ) {
			wp_die( esc_html__( 'Template not found.', 'kbroo-studio' ), 404 );
		}
		switch ( $do ) {
			case 'export':
				if ( ! current_user_can( 'edit_post', $post_id ) ) {
					wp_die( esc_html__( 'Sorry, you are not allowed to export this template.', 'kbroo-studio' ), 403 );
				}
				$this->download( array( $post ), sanitize_title( $post->post_title ) );
				return;
			case 'trash':
				$this->can_delete( $post_id );
				wp_trash_post( $post_id );
				$done = 'trashed';
				break;
			case 'restore':
				$this->can_delete( $post_id );
				// Back to how it was (published, draft...), not WordPress's
				// default of draft, so a site part shows again if it did.
				add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
				wp_untrash_post( $post_id );
				remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );
				$done = 'restored';
				break;
			case 'delete':
				$this->can_delete( $post_id );
				if ( 'trash' !== $post->post_status ) {
					wp_die( esc_html__( 'Move it to the bin first.', 'kbroo-studio' ), 400 );
				}
				wp_delete_post( $post_id, true );
				$done = 'deleted';
				break;
			default:
				wp_die( esc_html__( 'Unknown action.', 'kbroo-studio' ), 400 );
		}
		wp_safe_redirect(
			self::back_url(
				$back,
				'restored' === $done ? '' : $type,
				array(
					'kbroo-done'  => $done,
					'kbroo-post'  => $post_id,
					'kbroo-title' => rawurlencode( get_the_title( $post ) ),
				)
			)
		);
		exit;
	}

	private function can_delete( int $post_id ): void {
		if ( ! current_user_can( 'delete_post', $post_id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to delete this template.', 'kbroo-studio' ), 403 );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Export
	 * ------------------------------------------------------------------ */

	/** One template as it goes into an exported file. */
	public static function to_export( WP_Post $post ): array {
		$type = Templates::type_of( $post );
		$item = array(
			'title'  => $post->post_title,
			'type'   => $type,
			'layout' => Document::get_layout( $post ),
		);
		if ( in_array( $type, ThemeBuilder::TYPES, true ) ) {
			$display = ThemeBuilder::get_display( $post );
			unset( $display['active'] ); // Imports start switched off.
			$item['display'] = $display;
		}
		return $item;
	}

	/**
	 * @param WP_Post[] $posts Templates.
	 * @param string    $name  File name without .json.
	 */
	private function download( array $posts, string $name ): void {
		$file = array(
			'format'    => self::FORMAT,
			'version'   => self::VERSION,
			'plugin'    => KBROO_STUDIO_VERSION,
			'exported'  => gmdate( 'c' ),
			'templates' => array_map( array( self::class, 'to_export' ), $posts ),
		);
		$name = '' !== $name ? $name : 'kbroo-template';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $file, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput -- A JSON download.
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * Import
	 * ------------------------------------------------------------------ */

	private function import( string $back, string $type ): void {
		if ( ! current_user_can( 'edit_pages' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to import templates.', 'kbroo-studio' ), 403 );
		}
		$file = $_FILES['template'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification -- Read as JSON and sanitized below; nonce checked in handle().
		$json = '';
		if ( is_array( $file ) && UPLOAD_ERR_OK === ( $file['error'] ?? -1 ) && is_uploaded_file( $file['tmp_name'] ) && (int) $file['size'] <= self::MAX_BYTES ) {
			$json = (string) file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local upload.
		}
		$result = '' !== $json ? $this->import_json( $json ) : new WP_Error( 'kbroo_no_file', __( 'Choose a .json file to import.', 'kbroo-studio' ) );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( self::back_url( $back, $type, array( 'kbroo-done' => 'import-failed', 'kbroo-error' => rawurlencode( $result->get_error_message() ) ) ) );
			exit;
		}
		// Go to where the new templates are listed.
		$parts = count(
			array_filter(
				$result,
				function ( $id ) {
					return ThemeBuilderAdmin::is_theme_type( Templates::type_of( $id ) );
				}
			)
		);
		$to    = $parts === count( $result ) ? 'tb' : ( 0 === $parts ? 'templates' : $back );
		wp_safe_redirect(
			self::back_url(
				$to,
				'',
				array(
					'kbroo-done'  => 'imported',
					'kbroo-count' => count( $result ),
					'kbroo-parts' => $parts,
				)
			)
		);
		exit;
	}

	/**
	 * Add the templates in an exported file: Kbroo Studio's own, or one
	 * template exported from Elementor.
	 *
	 * @return int[]|WP_Error New template IDs.
	 */
	public function import_json( string $json ) {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'kbroo_bad_file', __( 'That file could not be read as JSON.', 'kbroo-studio' ) );
		}
		if ( self::FORMAT === ( $data['format'] ?? '' ) && isset( $data['templates'] ) && is_array( $data['templates'] ) ) {
			$ids = array();
			foreach ( array_slice( $data['templates'], 0, 200 ) as $item ) {
				$id = $this->import_item( is_array( $item ) ? $item : array() );
				if ( $id ) {
					$ids[] = $id;
				}
			}
			return $ids ? $ids : new WP_Error( 'kbroo_empty_file', __( 'That file has no templates in it.', 'kbroo-studio' ) );
		}
		if ( isset( $data['content'] ) && is_array( $data['content'] ) ) {
			$result = ( new Elementor\Migration( $this->widgets, $this->renderer ) )->import_template( $json );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$id   = (int) $result['post_id'];
			$type = Templates::type_of( $id );
			if ( in_array( $type, ThemeBuilder::TYPES, true ) ) {
				ThemeBuilder::save_display(
					$id,
					array(
						'active'  => false,
						'include' => array( ThemeBuilder::DEFAULT_TARGET[ $type ] ),
					)
				);
			}
			return array( $id );
		}
		return new WP_Error( 'kbroo_bad_file', __( 'That file is not a Kbroo Studio or Elementor template export.', 'kbroo-studio' ) );
	}

	/**
	 * One template from a Kbroo Studio file.
	 *
	 * @param array $item Template from the file.
	 */
	private function import_item( array $item ): int {
		$type = sanitize_key( (string) ( $item['type'] ?? '' ) );
		if ( ! array_key_exists( $type, Templates::types() ) ) {
			return 0;
		}
		$layout = Layout::sanitize( $item['layout'] ?? null, $this->widgets );
		$id     = Templates::create( sanitize_text_field( (string) ( $item['title'] ?? '' ) ), $type, $layout );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		if ( in_array( $type, ThemeBuilder::TYPES, true ) ) {
			$display = is_array( $item['display'] ?? null ) ? $item['display'] : array( 'include' => array( ThemeBuilder::DEFAULT_TARGET[ $type ] ) );
			// Where it shows comes across; it starts switched off.
			$display['active'] = false;
			ThemeBuilder::save_display( $id, $display );
		}
		return (int) $id;
	}

	/* ------------------------------------------------------------------ *
	 * On the pages
	 * ------------------------------------------------------------------ */

	/**
	 * The notice after an action, with Undo after Trash.
	 */
	public static function notice( string $back ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message.
		$done  = sanitize_key( wp_unslash( $_GET['kbroo-done'] ?? '' ) );
		$id    = absint( $_GET['kbroo-post'] ?? 0 );
		$title = sanitize_text_field( rawurldecode( wp_unslash( $_GET['kbroo-title'] ?? '' ) ) );
		$count = absint( $_GET['kbroo-count'] ?? 0 );
		$parts = absint( $_GET['kbroo-parts'] ?? 0 );
		$error = sanitize_text_field( rawurldecode( wp_unslash( $_GET['kbroo-error'] ?? '' ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$class = 'success';
		switch ( $done ) {
			case 'trashed':
				/* translators: %s: template name. */
				$text = esc_html( sprintf( __( '"%s" moved to the bin.', 'kbroo-studio' ), $title ) );
				if ( $id && get_post( $id ) && current_user_can( 'delete_post', $id ) ) {
					$text .= ' <a href="' . esc_url( self::url( 'restore', $id, $back ) ) . '">' . esc_html__( 'Undo', 'kbroo-studio' ) . '</a>';
				}
				break;
			case 'restored':
				/* translators: %s: template name. */
				$text = esc_html( sprintf( __( '"%s" restored.', 'kbroo-studio' ), $title ) );
				break;
			case 'deleted':
				/* translators: %s: template name. */
				$text = esc_html( sprintf( __( '"%s" deleted for good.', 'kbroo-studio' ), $title ) );
				break;
			case 'imported':
				/* translators: %d: number of templates. */
				$text = esc_html( sprintf( _n( '%d template imported.', '%d templates imported.', $count, 'kbroo-studio' ), $count ) );
				if ( $parts ) {
					$text .= ' ' . esc_html__( 'Site parts keep where they show but start switched off, so your site has not changed: check each one, then switch it on.', 'kbroo-studio' );
				}
				break;
			case 'import-failed':
				$class = 'error';
				/* translators: %s: why. */
				$text = esc_html( sprintf( __( 'Nothing was imported: %s', 'kbroo-studio' ), $error ) );
				break;
			default:
				return;
		}
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $class ), $text ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
	}

	/**
	 * The import form, shown at the top of a page after "Import .json".
	 */
	public static function import_form( string $back, string $type = '' ): void {
		if ( ! current_user_can( 'publish_pages' ) ) {
			return;
		}
		$body  = '<p>' . esc_html__( 'Choose a .json file exported from Kbroo Studio (on this site or another), or a template exported from Elementor (Templates > Saved Templates > Export). Site parts keep where they show but start switched off.', 'kbroo-studio' ) . '</p>';
		$body .= '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="kbroo-ui__import">';
		$body .= '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" />';
		$body .= '<input type="hidden" name="do" value="import" /><input type="hidden" name="post" value="0" />';
		$body .= '<input type="hidden" name="back" value="' . esc_attr( $back ) . '" /><input type="hidden" name="type" value="' . esc_attr( $type ) . '" />';
		$body .= wp_nonce_field( self::ACTION . '_import_0', '_wpnonce', true, false );
		$body .= '<input type="file" name="template" accept=".json,application/json" required /> ';
		$body .= '<button type="submit" class="button button-primary">' . esc_html__( 'Import', 'kbroo-studio' ) . '</button>';
		$body .= '</form>';
		echo '<div class="kbroo-ui__grid kbroo-ui__grid--wide kbroo-ui__import-card">';
		AdminUi::card(
			array(
				'title' => __( 'Import templates from a .json file', 'kbroo-studio' ),
				'body'  => $body,
			)
		);
		echo '</div>';
	}

	/**
	 * Cards for the bin: restore or delete for good.
	 */
	public static function render_bin( string $back ): void {
		$posts = self::binned( $back );
		AdminUi::title( __( 'Bin', 'kbroo-studio' ) );
		if ( ! $posts ) {
			AdminUi::empty_state( __( 'The bin is empty. Templates you move to the bin wait here until you restore them or delete them for good.', 'kbroo-studio' ) );
			return;
		}
		echo '<div class="kbroo-ui__grid">';
		foreach ( $posts as $post ) {
			$can  = current_user_can( 'delete_post', $post->ID );
			$foot = '<span class="kbroo-ui__foot-text">'
				/* translators: %s: time ago. */
				. esc_html( sprintf( __( 'Binned %s ago', 'kbroo-studio' ), human_time_diff( (int) get_post_meta( $post->ID, '_wp_trash_meta_time', true ), time() ) ) ) . '</span>';
			if ( $can ) {
				$foot .= '<a href="' . esc_url( self::url( 'restore', $post->ID, $back ) ) . '">' . esc_html__( 'Restore', 'kbroo-studio' ) . '</a>';
				$foot .= ' <a class="submitdelete" href="' . esc_url( self::url( 'delete', $post->ID, $back, 'bin' ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this template for good? This cannot be undone.', 'kbroo-studio' ) ) . '\');">' . esc_html__( 'Delete for good', 'kbroo-studio' ) . '</a>';
			}
			AdminUi::card(
				array(
					'title'         => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'kbroo-studio' ),
					'badge'         => Templates::types()[ Templates::type_of( $post ) ] ?? '',
					'preview'       => ThemeBuilderAdmin::preview_url( $post ),
					'preview_class' => in_array( Templates::type_of( $post ), array( 'header', 'footer' ), true ) ? 'kbroo-ui__preview--short' : '',
					'foot'          => $foot,
					'foot_icon'     => 'dashicons-trash',
				)
			);
		}
		echo '</div>';
	}
}
