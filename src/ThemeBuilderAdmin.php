<?php
/**
 * Kbroo Studio > Theme builder: the parts of the site in use, like
 * Elementor Pro's Theme Builder. Headers, footers, single post and page,
 * archive, search results, 404 and loop item templates are listed by type,
 * each with a live preview, where it shows ("Instances") and whether it is
 * switched on, with links to edit it or its conditions.
 *
 * The Templates list stays the library of sections and pages to build
 * pages from.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use WP_Post;

defined( 'ABSPATH' ) || exit;

final class ThemeBuilderAdmin {

	const PAGE = 'kbroo-theme-builder';

	/** Front-end query var that shows one template alone, for the previews. */
	const PREVIEW_VAR = 'kbroo-template-preview';

	/** admin-post action that switches a template on or off. */
	const TOGGLE = 'kbroo_toggle_template';

	/** Types listed here, in the order of the side menu. */
	const TYPES = array( 'header', 'footer', 'single-post', 'single-page', 'archive', 'search-results', 'loop-item', 'error-404' );

	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 11 );
		add_action( 'admin_post_' . self::TOGGLE, array( $this, 'toggle' ) );
		add_action( 'template_redirect', array( $this, 'preview' ), 0 );
	}

	public static function url( string $type = '' ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( '' !== $type ? '&type=' . $type : '' ) );
	}

	/** Whether a template type is listed here rather than in the library. */
	public static function is_theme_type( string $type ): bool {
		return in_array( $type, self::TYPES, true );
	}

	public function menu(): void {
		add_submenu_page(
			Admin::MENU,
			__( 'Theme builder', 'kbroo-studio' ),
			__( 'Theme builder', 'kbroo-studio' ),
			'edit_pages',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/** Type names for the side menu and cards. */
	private static function labels(): array {
		return array(
			'header'         => __( 'Header', 'kbroo-studio' ),
			'footer'         => __( 'Footer', 'kbroo-studio' ),
			'single-post'    => __( 'Single post', 'kbroo-studio' ),
			'single-page'    => __( 'Single page', 'kbroo-studio' ),
			'archive'        => __( 'Archive', 'kbroo-studio' ),
			'search-results' => __( 'Search results', 'kbroo-studio' ),
			'loop-item'      => __( 'Loop item', 'kbroo-studio' ),
			'error-404'      => __( 'Error 404', 'kbroo-studio' ),
		);
	}

	/** Dashicons for the side menu. */
	const ICONS = array(
		'header'         => 'dashicons-table-row-before',
		'footer'         => 'dashicons-table-row-after',
		'single-post'    => 'dashicons-media-text',
		'single-page'    => 'dashicons-media-document',
		'archive'        => 'dashicons-grid-view',
		'search-results' => 'dashicons-search',
		'loop-item'      => 'dashicons-screenoptions',
		'error-404'      => 'dashicons-warning',
	);

	/**
	 * Theme templates of the given types, newest change first.
	 *
	 * @param string[] $types Template types.
	 * @return WP_Post[]
	 */
	private static function templates( array $types ): array {
		return get_posts(
			array(
				'post_type'      => Templates::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'meta_key'       => Templates::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $types, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare'   => 'IN',
			)
		);
	}

	/** Whether a template shows on the site. */
	private static function is_live( WP_Post $post ): bool {
		if ( 'publish' !== $post->post_status ) {
			return false;
		}
		$display = ThemeBuilder::get_display( $post );
		return $display['active'] && (bool) $display['include'];
	}

	public function render(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A list filter.
		$current = sanitize_key( wp_unslash( $_GET['type'] ?? '' ) );
		$is_bin  = 'bin' === $current;
		$current = self::is_theme_type( $current ) ? $current : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Shows a form.
		$import  = ! empty( $_GET['import'] );
		$labels  = self::labels();
		$all     = self::all_parts();
		$counts  = array_fill_keys( self::TYPES, 0 );
		foreach ( $all as $post ) {
			$counts[ Templates::type_of( $post ) ] = ( $counts[ Templates::type_of( $post ) ] ?? 0 ) + 1;
		}
		$shown = '' === $current ? $all : array_values(
			array_filter(
				$all,
				function ( $post ) use ( $current ) {
					return Templates::type_of( $post ) === $current;
				}
			)
		);
		if ( '' === $current ) {
			// Parts in use first, as Elementor's "Your Site's Global Parts".
			usort(
				$shown,
				function ( $a, $b ) {
					return (int) self::is_live( $b ) - (int) self::is_live( $a );
				}
			);
		}
		$can_add = current_user_can( 'publish_pages' );
		$add     = $can_add && '' !== $current
			/* translators: %s: template type, e.g. Header. */
			? array( sprintf( __( 'Add new %s', 'kbroo-studio' ), strtolower( $labels[ $current ] ) ), self::new_url( $current ) )
			: null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A notice after a redirect.
		$toggled = sanitize_key( wp_unslash( $_GET['kbroo-toggled'] ?? '' ) );

		$actions = $add ? array( $add ) : array();
		if ( $can_add ) {
			$actions[] = array( __( 'Import .json', 'kbroo-studio' ), add_query_arg( 'import', 1, self::url( $current ) ) );
		}
		if ( $all ) {
			$actions[] = array( __( 'Export all', 'kbroo-studio' ), TemplateFiles::url( 'export-all', 0, 'tb' ) );
		}
		AdminUi::open(
			__( 'Theme builder', 'kbroo-studio' ),
			__( 'The parts of your site built with Kbroo Studio: headers, footers and the templates for posts, pages, archives, search results and the 404 page. Sections and pages to build pages from stay under Templates.', 'kbroo-studio' ),
			$actions,
			'theme-builder'
		);
		TemplateFiles::notice( 'tb' );
		if ( 'on' === $toggled || 'off' === $toggled ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 'on' === $toggled ? __( 'Switched on: it now shows on the site where its conditions say.', 'kbroo-studio' ) : __( 'Switched off: the theme\'s own (or another template) shows instead.', 'kbroo-studio' ) ) . '</p></div>';
		}

		$nav = array(
			array(
				'label'   => __( 'All parts', 'kbroo-studio' ),
				'url'     => self::url(),
				'icon'    => 'dashicons-filter',
				'current' => '' === $current && ! $is_bin,
			),
			array( 'heading' => __( 'Site parts', 'kbroo-studio' ) ),
		);
		foreach ( self::TYPES as $type ) {
			$nav[] = array(
				'label'   => $labels[ $type ],
				'url'     => self::url( $type ),
				'icon'    => self::ICONS[ $type ],
				'count'   => $counts[ $type ],
				'current' => $type === $current,
			);
		}
		$nav[] = array( 'heading' => __( 'Manage', 'kbroo-studio' ) );
		$nav[] = array(
			'label'   => __( 'Bin', 'kbroo-studio' ),
			'url'     => self::url( 'bin' ),
			'icon'    => 'dashicons-trash',
			'count'   => count( TemplateFiles::binned( 'tb' ) ),
			'current' => $is_bin,
		);
		AdminUi::nav( $nav, __( 'Site parts', 'kbroo-studio' ) );
		if ( $import ) {
			TemplateFiles::import_form( 'tb', $current );
		}
		if ( $is_bin ) {
			TemplateFiles::render_bin( 'tb' );
			AdminUi::close();
			return;
		}
		AdminUi::title( '' === $current ? __( 'Your site\'s parts', 'kbroo-studio' ) : $labels[ $current ] );

		if ( ! $shown ) {
			AdminUi::empty_state(
				'' === $current
					? ( Elementor\Migration::elementor_active()
						? __( 'No theme templates yet. Pick a part on the left to add one, or convert Elementor\'s under Move from Elementor.', 'kbroo-studio' )
						: __( 'No theme templates yet. Pick a part on the left to add one.', 'kbroo-studio' ) )
					: __( 'None yet: the theme\'s own is used.', 'kbroo-studio' ),
				$add ? $add[0] : '',
				$add ? $add[1] : ''
			);
		} else {
			echo '<div class="kbroo-ui__grid">';
			foreach ( $shown as $post ) {
				$this->card( $post, '' === $current );
			}
			echo '</div>';
		}
		AdminUi::close();
	}

	/**
	 * Every site part, newest change first.
	 *
	 * @return WP_Post[]
	 */
	public static function all_parts(): array {
		return self::templates( self::TYPES );
	}

	private static function new_url( string $type ): string {
		return admin_url( 'post-new.php?post_type=' . Templates::POST_TYPE . '&template_type=' . $type );
	}

	/**
	 * Export and Trash for a template's card.
	 *
	 * @param string $back tb or templates.
	 * @param string $type Side panel filter to come back to.
	 */
	public static function card_tools( WP_Post $post, string $back, string $type ): array {
		$tools = array();
		if ( current_user_can( 'edit_post', $post->ID ) ) {
			$tools[] = array(
				'label' => __( 'Export .json', 'kbroo-studio' ),
				'url'   => TemplateFiles::url( 'export', $post->ID, $back ),
				'icon'  => 'dashicons-download',
			);
		}
		if ( current_user_can( 'delete_post', $post->ID ) ) {
			$tools[] = array(
				'label'  => __( 'Move to the bin', 'kbroo-studio' ),
				'url'    => TemplateFiles::url( 'trash', $post->ID, $back, $type ),
				'icon'   => 'dashicons-trash',
				'danger' => true,
			);
		}
		return $tools;
	}

	/**
	 * The front-end URL that draws one template alone, for previews.
	 */
	public static function preview_url( WP_Post $post ): string {
		return add_query_arg(
			array(
				self::PREVIEW_VAR => $post->ID,
				'_wpnonce'        => wp_create_nonce( self::PREVIEW_VAR . $post->ID ),
			),
			home_url( '/' )
		);
	}

	/**
	 * One template: status, name, live preview, where it shows and links.
	 */
	private function card( WP_Post $post, bool $show_type ): void {
		$type    = Templates::type_of( $post );
		$is_loop = 'loop-item' === $type;
		$live    = ! $is_loop && self::is_live( $post );
		$can     = current_user_can( 'edit_post', $post->ID );
		$editor  = Document::editor_url( $post );
		if ( $is_loop ) {
			$status = __( 'Used by Posts widgets set to this loop item', 'kbroo-studio' );
		} elseif ( 'publish' !== $post->post_status ) {
			$status = __( 'Draft: not shown on the site', 'kbroo-studio' );
		} else {
			$status = ThemeBuilder::summary( $post );
		}
		$foot = '<span class="kbroo-ui__foot-text"><strong>' . esc_html( $is_loop ? __( 'Use:', 'kbroo-studio' ) : __( 'Instances:', 'kbroo-studio' ) ) . '</strong> ' . esc_html( $status ) . '</span>';
		if ( $can && ! $is_loop ) {
			$foot .= '<a href="' . esc_url( add_query_arg( 'kb-panel', 'display', $editor ) ) . '">' . esc_html__( 'Edit conditions', 'kbroo-studio' ) . '</a>';
			if ( 'publish' === $post->post_status ) {
				$foot .= ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::TOGGLE . '&post=' . $post->ID ), self::TOGGLE . $post->ID ) ) . '">' . esc_html( ThemeBuilder::get_display( $post )['active'] ? __( 'Switch off', 'kbroo-studio' ) : __( 'Switch on', 'kbroo-studio' ) ) . '</a>';
			}
		}
		$preview_class = in_array( $type, array( 'header', 'footer' ), true ) ? 'kbroo-ui__preview--short' : ( $is_loop ? 'kbroo-ui__preview--half' : '' );
		AdminUi::card(
			array(
				'title'         => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'kbroo-studio' ),
				'status'        => $is_loop ? '' : ( $live ? 'live' : 'off' ),
				'status_text'   => $live ? __( 'Showing on the site:', 'kbroo-studio' ) : __( 'Not showing:', 'kbroo-studio' ),
				'badge'         => $show_type ? ( self::labels()[ $type ] ?? $type ) : '',
				'edit_url'      => $can ? $editor : '',
				'preview'       => self::preview_url( $post ),
				'preview_class' => $preview_class,
				'foot'          => $foot,
				'foot_icon'     => 'dashicons-networking',
				'tools'         => self::card_tools( $post, 'tb', $show_type ? '' : $type ),
				'attrs'         => ' data-kbroo-template="' . (int) $post->ID . '"',
			)
		);
	}

	/**
	 * Switch a template on or off, from its card.
	 */
	public function toggle(): void {
		$id = absint( $_GET['post'] ?? 0 );
		check_admin_referer( self::TOGGLE . $id );
		$post = get_post( $id );
		if ( ! $post || ! Templates::is_template( $post ) || ! in_array( Templates::type_of( $post ), ThemeBuilder::TYPES, true ) ) {
			wp_die( esc_html__( 'Template not found.', 'kbroo-studio' ), 404 );
		}
		if ( ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change this.', 'kbroo-studio' ), 403 );
		}
		$display           = ThemeBuilder::get_display( $post );
		$display['active'] = ! $display['active'];
		ThemeBuilder::save_display( $id, $display );
		wp_safe_redirect( add_query_arg( 'kbroo-toggled', $display['active'] ? 'on' : 'off', self::url( Templates::type_of( $post ) ) ) );
		exit;
	}

	/**
	 * A template drawn alone on the front end, for its card's preview:
	 * styles and fonts as on the site, a recent post standing in for the
	 * post a single template or loop item shows.
	 */
	public function preview(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked below.
		$id = absint( $_GET[ self::PREVIEW_VAR ] ?? 0 );
		if ( ! $id ) {
			return;
		}
		$post = get_post( $id );
		$ok   = $post && Templates::is_template( $post ) && current_user_can( 'edit_post', $id )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), self::PREVIEW_VAR . $id );
		if ( ! $ok ) {
			wp_die( esc_html__( 'This preview link has expired. Reload the Theme builder page.', 'kbroo-studio' ), 403 );
		}
		show_admin_bar( false );
		nocache_headers();
		// The post that Post title, Featured image... show.
		$type = Templates::type_of( $post );
		if ( 'single' === ThemeBuilder::area_of( $type ) || 'loop-item' === $type ) {
			$sample = Widgets\DynamicPost::sample( $post );
			if ( $sample ) {
				$GLOBALS['post'] = $sample; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				setup_postdata( $sample );
			}
		}
		$html = Plugin::instance()->render_template( $post );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex" />
	<?php wp_head(); ?>
	<style>html, body { margin: 0 !important; padding: 0 !important; overflow: hidden; pointer-events: none; } #wpadminbar { display: none !important; }</style>
</head>
<body <?php body_class( 'kbroo-template-preview' ); ?>>
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered layout. ?>
	<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	}
}
