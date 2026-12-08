<?php
/**
 * The Kbroo Studio menu in the WordPress admin sidebar. Its first page is
 * an overview: pages built with Kbroo Studio as cards with a preview, a
 * button for a new page, the site styles and updates. Every page under the
 * menu (Theme builder, Templates, Form messages, Move from Elementor, Help) uses
 * the same layout, see AdminUi.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use WP_Query;

defined( 'ABSPATH' ) || exit;

final class Admin {

	/** Menu slug; other pages use it as their parent. */
	const MENU = 'kbroo-studio';

	/** admin-post action that creates a page and opens it in the editor. */
	const NEW_PAGE = 'kbroo_new_page';

	/** admin-post action that asks GitHub for Kbroo Studio and Kbroo Hello updates. */
	const CHECK_UPDATES = 'kbroo_check_updates';

	public function hooks(): void {
		// Before admin_menu's default priority, so post types and other
		// pages can add themselves under this menu.
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'order_menu' ), 999 );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ) );
		add_action( 'admin_post_' . self::NEW_PAGE, array( $this, 'new_page' ) );
		add_action( 'admin_post_' . self::CHECK_UPDATES, array( $this, 'check_updates' ) );
		add_action( 'admin_notices', array( $this, 'old_theme_notice' ) );
		add_action( 'admin_head', array( $this, 'menu_css' ) );
	}

	/**
	 * The Kbroo Hello version in use (as the theme or a child theme's
	 * parent), or '' when the site doesn't use Kbroo Hello.
	 */
	public static function hello_version(): string {
		$theme = wp_get_theme();
		if ( 'kbroo-hello' !== $theme->get_template() ) {
			return '';
		}
		$hello = $theme->parent() ? $theme->parent() : $theme;
		return (string) $hello->get( 'Version' );
	}

	/**
	 * When the site uses a Kbroo Hello older than this plugin needs, say so
	 * on the Dashboard, Themes, Plugins, Updates and Kbroo Studio screens.
	 */
	public function old_theme_notice(): void {
		$version = self::hello_version();
		if ( '' === $version || version_compare( $version, KBROO_STUDIO_MIN_HELLO, '>=' ) || ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes', 'plugins', 'update-core', 'toplevel_page_' . self::MENU ), true ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning kbroo-old-theme"><p>%s</p><p><a class="button button-primary" href="%s">%s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: 1: plugin version, 2: theme version it needs, 3: installed theme version. */
					__( 'Kbroo Studio %1$s needs the Kbroo Hello theme %2$s or newer, and this site has %3$s. Update the theme so the two work together.', 'kbroo-studio' ),
					KBROO_STUDIO_VERSION,
					KBROO_STUDIO_MIN_HELLO,
					$version
				)
			),
			esc_url( self::check_updates_url() ),
			esc_html__( 'Check for updates', 'kbroo-studio' )
		);
	}

	/**
	 * The "Check for updates" link: asks GitHub for Kbroo updates and comes
	 * back to the overview, without going through Dashboard > Updates.
	 */
	public static function check_updates_url(): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::CHECK_UPDATES ), self::CHECK_UPDATES );
	}

	public function check_updates(): void {
		check_admin_referer( self::CHECK_UPDATES );
		if ( ! current_user_can( 'update_plugins' ) && ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to update plugins or themes.', 'kbroo-studio' ), 403 );
		}
		Updater::check_now();
		wp_safe_redirect( add_query_arg( 'kbroo-checked', 1, self::url( 'updates' ) ) );
		exit;
	}

	public function menu(): void {
		add_menu_page(
			__( 'Kbroo Studio', 'kbroo-studio' ),
			__( 'Kbroo Studio', 'kbroo-studio' ),
			'edit_pages',
			self::MENU,
			array( $this, 'render_overview' ),
			self::icon(),
			58
		);
		add_submenu_page(
			self::MENU,
			__( 'Kbroo Studio', 'kbroo-studio' ),
			__( 'Overview', 'kbroo-studio' ),
			'edit_pages',
			self::MENU,
			array( $this, 'render_overview' )
		);
	}

	/**
	 * One order for the menu, whatever order the pages were added in:
	 * Overview, Theme builder, Templates, Form messages, Move from
	 * Elementor (only while Elementor is active), then Help. Form messages
	 * (and Kbroo Studio itself) show a blue count of unread messages. WordPress's own lists of
	 * templates and form messages are left out of the menu: their pages
	 * here link to them as "List view".
	 */
	public function order_menu(): void {
		global $submenu;
		if ( empty( $submenu[ self::MENU ] ) ) {
			return;
		}
		$order = array( self::MENU, ThemeBuilderAdmin::PAGE, TemplatesAdmin::PAGE, FormsAdmin::PAGE, Elementor\Migration::PAGE, HelpAdmin::PAGE );
		$items = array_filter(
			$submenu[ self::MENU ],
			function ( $item ) {
				return ! in_array( $item[2], array( 'edit.php?post_type=' . Templates::POST_TYPE, 'edit.php?post_type=' . Forms::POST_TYPE ), true );
			}
		);
		usort(
			$items,
			function ( $a, $b ) use ( $order ) {
				$x = array_search( $a[2], $order, true );
				$y = array_search( $b[2], $order, true );
				return ( false === $x ? 99 : $x ) <=> ( false === $y ? 99 : $y );
			}
		);
		$unread = current_user_can( 'manage_options' ) ? Forms::unread_count() : 0;
		if ( $unread ) {
			foreach ( $items as $i => $item ) {
				if ( FormsAdmin::PAGE === $item[2] ) {
					$items[ $i ][0] .= ' ' . self::unread_bubble( $unread );
				}
			}
			$this->badge_top_level( $unread );
		}
		$submenu[ self::MENU ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reordering our own menu.
	}

	/**
	 * The blue circle with the number of unread form messages, in
	 * WordPress's own menu bubble markup (so it sits like the Updates and
	 * Comments counts) with a class that makes it blue, see menu_css().
	 */
	public static function unread_bubble( int $count ): string {
		return sprintf(
			'<span class="awaiting-mod kbroo-unread count-%1$d"><span class="pending-count" aria-hidden="true">%1$d</span><span class="screen-reader-text">%2$s</span></span>',
			$count,
			/* translators: %d: number of messages. */
			esc_html( sprintf( _n( '%d unread form message', '%d unread form messages', $count, 'kbroo-studio' ), $count ) )
		);
	}

	/** The same count on Kbroo Studio itself, for when the menu is closed. */
	private function badge_top_level( int $unread ): void {
		global $menu;
		foreach ( (array) $menu as $i => $item ) {
			if ( self::MENU === ( $item[2] ?? '' ) ) {
				$menu[ $i ][0] .= ' ' . self::unread_bubble( $unread ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Our own menu item.
			}
		}
	}

	/**
	 * Blue instead of WordPress's red for the unread count. Printed on every
	 * admin screen, because the menu is on every admin screen.
	 */
	public function menu_css(): void {
		if ( ! current_user_can( 'manage_options' ) || ! Forms::unread_count() ) {
			return;
		}
		echo '<style id="kbroo-unread-css">#adminmenu .awaiting-mod.kbroo-unread{background-color:#2271b1;color:#fff}</style>' . "\n";
	}

	/**
	 * Keep Templates or Form messages highlighted in the menu on
	 * WordPress's own screens for them.
	 *
	 * @param string|null $file Current submenu item.
	 */
	public function submenu_file( $file ) {
		$screen = get_current_screen();
		if ( $screen && Templates::POST_TYPE === $screen->post_type ) {
			return TemplatesAdmin::PAGE;
		}
		if ( $screen && Forms::POST_TYPE === $screen->post_type ) {
			return FormsAdmin::PAGE;
		}
		return $file;
	}

	/**
	 * Menu icon: a data URI SVG, which WordPress tints to match the menu.
	 */
	private static function icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M3 2h14a1 1 0 0 1 1 1v4H2V3a1 1 0 0 1 1-1zm-1 7h7v9H3a1 1 0 0 1-1-1V9zm9 0h7v3h-7V9zm0 5h7v3a1 1 0 0 1-1 1h-6v-4z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress menu icons take a data URI.
	}

	/**
	 * Create an empty page and open it in the editor.
	 */
	public function new_page(): void {
		check_admin_referer( self::NEW_PAGE );
		$type = sanitize_key( wp_unslash( $_GET['post_type'] ?? 'page' ) );
		if ( ! in_array( $type, Document::post_types(), true ) ) {
			$type = 'page';
		}
		$object = get_post_type_object( $type );
		if ( ! $object || ! current_user_can( $object->cap->create_posts ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to create this.', 'kbroo-studio' ), 403 );
		}
		$id = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_status' => 'draft',
				/* translators: %s: post type name, e.g. "Page". */
				'post_title'  => sprintf( __( 'New %s', 'kbroo-studio' ), strtolower( $object->labels->singular_name ) ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		Document::save_layout( $id, Layout::empty_layout() );
		wp_safe_redirect( Document::editor_url( $id ) );
		exit;
	}

	/**
	 * Pages and posts built with Kbroo Studio, newest change first.
	 *
	 * @param string $view  all, page, post or drafts.
	 * @param int    $limit How many.
	 * @param int    $paged Which page of results.
	 */
	private function built_posts( string $view, int $limit, int $paged = 1 ): WP_Query {
		$types  = Document::post_types();
		$status = array( 'publish', 'draft', 'pending', 'private', 'future' );
		if ( in_array( $view, $types, true ) ) {
			$types = array( $view );
		} elseif ( 'drafts' === $view ) {
			$status = array( 'draft', 'pending' );
		}
		return new WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => $status,
				'posts_per_page' => $limit,
				'paged'          => max( 1, $paged ),
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'meta_key'       => Document::META_MODE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small admin list.
				'meta_value'     => 'builder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}

	/** How many posts a view of the overview lists. */
	private function count_built( string $view ): int {
		return (int) $this->built_posts( $view, 1 )->found_posts;
	}

	/** Theme templates showing on the site now. */
	private static function live_site_parts(): int {
		$live = 0;
		$ids  = get_posts(
			array(
				'post_type'      => Templates::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'meta_key'       => Templates::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => ThemeBuilder::TYPES, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare'   => 'IN',
			)
		);
		foreach ( $ids as $id ) {
			$display = ThemeBuilder::get_display( $id );
			$live   += $display['active'] && $display['include'] ? 1 : 0;
		}
		return $live;
	}

	/** Whether a newer Kbroo Studio or Kbroo Hello is waiting to install. */
	private static function update_waiting(): bool {
		$plugin = current_user_can( 'update_plugins' ) ? Updater::pending_plugin_version() : '';
		$theme  = current_user_can( 'update_themes' ) && '' !== self::hello_version() ? Updater::pending_theme_version() : '';
		return ( '' !== $plugin && version_compare( $plugin, KBROO_STUDIO_VERSION, '>' ) )
			|| ( '' !== $theme && version_compare( $theme, self::hello_version(), '>' ) );
	}

	public static function url( string $view = '' ): string {
		return admin_url( 'admin.php?page=' . self::MENU . ( '' !== $view ? '&view=' . $view : '' ) );
	}

	public function render_overview(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A list filter.
		$view  = sanitize_key( wp_unslash( $_GET['view'] ?? '' ) );
		$types = Document::post_types();
		$lists = array_merge( array( 'all', 'drafts' ), $types );
		$view  = in_array( $view, array_merge( $lists, array( 'styles', 'updates' ) ), true ) ? $view : 'all';

		$new_url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::NEW_PAGE . '&post_type=page' ), self::NEW_PAGE );
		$actions = current_user_can( 'edit_pages' ) ? array( array( __( 'New page', 'kbroo-studio' ), $new_url ) ) : array();

		AdminUi::open(
			__( 'Overview', 'kbroo-studio' ),
			__( 'Everything built with Kbroo Studio: your pages and posts, the site styles every page shares, and updates.', 'kbroo-studio' ),
			$actions,
			'overview'
		);

		$nav = array(
			array( 'heading' => __( 'Built with Kbroo Studio', 'kbroo-studio' ) ),
			array(
				'label'   => __( 'Everything', 'kbroo-studio' ),
				'url'     => self::url(),
				'icon'    => 'dashicons-screenoptions',
				'count'   => $this->count_built( 'all' ),
				'current' => 'all' === $view,
			),
		);
		foreach ( $types as $type ) {
			$object = get_post_type_object( $type );
			if ( ! $object ) {
				continue;
			}
			$nav[] = array(
				'label'   => $object->labels->name,
				'url'     => self::url( $type ),
				'icon'    => 'page' === $type ? 'dashicons-admin-page' : ( 'post' === $type ? 'dashicons-admin-post' : 'dashicons-media-document' ),
				'count'   => $this->count_built( $type ),
				'current' => $type === $view,
			);
		}
		$nav[] = array(
			'label'   => __( 'Drafts', 'kbroo-studio' ),
			'url'     => self::url( 'drafts' ),
			'icon'    => 'dashicons-edit-page',
			'count'   => $this->count_built( 'drafts' ),
			'current' => 'drafts' === $view,
		);
		$nav[] = array( 'heading' => __( 'Site', 'kbroo-studio' ) );
		$nav[] = array(
			'label'   => __( 'Site styles', 'kbroo-studio' ),
			'url'     => self::url( 'styles' ),
			'icon'    => 'dashicons-art',
			'current' => 'styles' === $view,
		);
		$nav[] = array(
			'label'   => __( 'Updates', 'kbroo-studio' ),
			'url'     => self::url( 'updates' ),
			'icon'    => 'dashicons-update',
			'count'   => self::update_waiting() ? 1 : 0,
			'current' => 'updates' === $view,
		);
		AdminUi::nav( $nav, __( 'Overview', 'kbroo-studio' ) );

		if ( 'styles' === $view ) {
			$this->render_styles();
		} elseif ( 'updates' === $view ) {
			$this->render_updates();
		} else {
			if ( 'all' === $view ) {
				$this->render_facts();
			}
			$this->render_built( $view, $new_url );
		}
		AdminUi::close();
	}

	/**
	 * Tiles linking to the other Kbroo Studio pages, with what is there.
	 */
	private function render_facts(): void {
		$library = count( TemplatesAdmin::library() );
		$facts   = array(
			array( self::live_site_parts(), __( 'site parts showing', 'kbroo-studio' ), ThemeBuilderAdmin::url() ),
			array( $library, _n( 'template to insert', 'templates to insert', $library, 'kbroo-studio' ), TemplatesAdmin::url() ),
		);
		if ( current_user_can( 'manage_options' ) ) {
			$forms   = (int) ( wp_count_posts( Forms::POST_TYPE )->private ?? 0 );
			$facts[] = array( $forms, _n( 'form message', 'form messages', $forms, 'kbroo-studio' ), FormsAdmin::url() );
		}
		if ( Elementor\Migration::elementor_active() ) {
			$left    = Elementor\Migration::pages_to_convert();
			$facts[] = array( $left, _n( 'Elementor page to move over', 'Elementor pages to move over', $left, 'kbroo-studio' ), Elementor\Migration::page_url( 'pages' ) );
		}
		echo '<div class="kbroo-ui__facts">';
		foreach ( $facts as $fact ) {
			printf( '<a class="kbroo-ui__fact" href="%s"><strong>%d</strong><span>%s</span></a>', esc_url( $fact[2] ), (int) $fact[0], esc_html( $fact[1] ) );
		}
		echo '</div>';
	}

	/**
	 * Pages and posts as cards with a small preview, as on the Theme builder.
	 */
	private function render_built( string $view, string $new_url ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Paging.
		$paged = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$query = $this->built_posts( $view, 12, $paged );
		$title = array(
			'all'    => __( 'Recently changed', 'kbroo-studio' ),
			'drafts' => __( 'Drafts', 'kbroo-studio' ),
		);
		$object = get_post_type_object( $view );
		AdminUi::title( $title[ $view ] ?? ( $object ? $object->labels->name : '' ) );
		if ( ! $query->posts ) {
			AdminUi::empty_state(
				__( 'Nothing yet. Start a new page, or open any page and choose Edit with Kbroo Studio.', 'kbroo-studio' ),
				current_user_can( 'edit_pages' ) ? __( 'New page', 'kbroo-studio' ) : '',
				$new_url
			);
			return;
		}
		echo '<div class="kbroo-ui__grid">';
		foreach ( $query->posts as $post ) {
			$this->post_card( $post, 'all' === $view || 'drafts' === $view );
		}
		echo '</div>';
		if ( $query->max_num_pages > 1 ) {
			echo '<p class="kbroo-ui__pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%', self::url( 'all' === $view ? '' : $view ) ),
						'format'  => '',
						'current' => $paged,
						'total'   => $query->max_num_pages,
					)
				)
			);
			echo '</p>';
		}
	}

	private function post_card( \WP_Post $post, bool $show_type ): void {
		$type   = get_post_type_object( $post->post_type );
		$status = get_post_status_object( $post->post_status );
		$can    = current_user_can( 'edit_post', $post->ID );
		$live   = 'publish' === $post->post_status;
		$foot   = '<span class="kbroo-ui__foot-text"><strong>' . esc_html( $status ? $status->label : $post->post_status ) . '</strong> · '
			/* translators: %s: time ago, e.g. "3 mins". */
			. esc_html( sprintf( __( 'changed %s ago', 'kbroo-studio' ), human_time_diff( get_post_modified_time( 'U', true, $post ), time() ) ) ) . '</span>'
			. '<a href="' . esc_url( $live ? get_permalink( $post ) : get_preview_post_link( $post ) ) . '">' . esc_html( $live ? __( 'View', 'kbroo-studio' ) : __( 'Preview', 'kbroo-studio' ) ) . '</a>';
		if ( $can ) {
			$foot .= ' <a href="' . esc_url( get_edit_post_link( $post ) ) . '">' . esc_html__( 'Settings', 'kbroo-studio' ) . '</a>';
		}
		AdminUi::card(
			array(
				'title'       => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'kbroo-studio' ),
				'status'      => $live ? 'live' : 'off',
				'status_text' => $live ? __( 'Published:', 'kbroo-studio' ) : __( 'Not published:', 'kbroo-studio' ),
				'badge'       => $show_type && $type ? $type->labels->singular_name : '',
				'edit_url'    => $can ? Document::editor_url( $post ) : '',
				'preview'     => AdminUi::page_preview_url( $post ),
				'foot'        => $foot,
			)
		);
	}

	/**
	 * Site styles: what they are and where they are edited.
	 */
	private function render_styles(): void {
		$latest = $this->built_posts( 'all', 1 )->posts;
		$styles = $latest ? add_query_arg( 'kb-panel', 'globals', Document::editor_url( $latest[0] ) ) : '';
		AdminUi::title( __( 'Site styles', 'kbroo-studio' ) );
		$globals = Globals::get();
		ob_start();
		echo '<p>' . esc_html__( 'Colours and fonts every page can link to, and CSS added to every page built with Kbroo Studio. Change a colour here and every element linked to it changes too.', 'kbroo-studio' ) . '</p>';
		$colors = (array) ( $globals['colors'] ?? array() );
		if ( $colors ) {
			echo '<p class="kbroo-ui__swatches">';
			foreach ( $colors as $color ) {
				printf(
					'<span class="kbroo-ui__swatch" title="%1$s"><span style="background:%2$s"></span>%1$s</span>',
					esc_attr( $color['title'] ?? '' ),
					esc_attr( sanitize_hex_color( $color['color'] ?? '' ) ?? '' )
				);
			}
			echo '</p>';
		}
		$fonts = (array) ( $globals['typography'] ?? array() );
		if ( $fonts ) {
			echo '<p>';
			foreach ( $fonts as $font ) {
				echo '<span class="kbroo-ui__badge">' . esc_html( ( $font['title'] ?? '' ) . ( ! empty( $font['typography_font_family'] ) ? ': ' . $font['typography_font_family'] : '' ) ) . '</span> ';
			}
			echo '</p>';
		}
		$body = ob_get_clean();
		if ( $styles && current_user_can( Globals::CAPABILITY ) ) {
			$foot = '<span class="kbroo-ui__foot-text">' . esc_html__( 'Edited in the editor, where you can see them on a page.', 'kbroo-studio' ) . '</span><a class="button button-primary" href="' . esc_url( $styles ) . '">' . esc_html__( 'Edit site styles', 'kbroo-studio' ) . '</a>';
		} elseif ( ! $styles ) {
			$foot = '<span class="kbroo-ui__foot-text">' . esc_html__( 'Create a page first: site styles are edited from the editor, where you can see them on a page.', 'kbroo-studio' ) . '</span>';
		} else {
			$foot = '<span class="kbroo-ui__foot-text">' . esc_html__( 'Only administrators can change them.', 'kbroo-studio' ) . '</span>';
		}
		echo '<div class="kbroo-ui__grid kbroo-ui__grid--wide">';
		AdminUi::card(
			array(
				'title' => __( 'Colours, fonts and CSS', 'kbroo-studio' ),
				'body'  => $body,
				'foot'  => $foot,
			)
		);
		echo '</div>';
	}

	/**
	 * Versions of Kbroo Studio and Kbroo Hello, and their updates.
	 */
	private function render_updates(): void {
		$can_plugins = current_user_can( 'update_plugins' );
		$can_themes  = current_user_can( 'update_themes' ) && '' !== self::hello_version();
		$release     = $can_plugins ? Updater::latest() : null;
		$plugin_next = $can_plugins ? Updater::pending_plugin_version() : '';
		$plugin_next = '' !== $plugin_next && version_compare( $plugin_next, KBROO_STUDIO_VERSION, '>' ) ? $plugin_next : '';
		$theme_next  = $can_themes ? Updater::pending_theme_version() : '';
		$theme_next  = '' !== $theme_next && version_compare( $theme_next, self::hello_version(), '>' ) ? $theme_next : '';

		AdminUi::title( __( 'Updates', 'kbroo-studio' ), $can_plugins || $can_themes ? array( array( __( 'Check for updates', 'kbroo-studio' ), self::check_updates_url() ) ) : array() );
		if ( ! empty( $_GET['kbroo-checked'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a message.
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Checked GitHub for updates just now.', 'kbroo-studio' ) . '</p></div>';
		}

		echo '<div class="kbroo-ui__grid kbroo-ui__grid--wide" id="kbroo-updates">';
		// The plugin.
		if ( '' !== $plugin_next ) {
			/* translators: %s: version number. */
			$text = '<p><strong>' . esc_html( sprintf( __( 'Version %s is out.', 'kbroo-studio' ), $plugin_next ) ) . '</strong></p>';
		} elseif ( $release && version_compare( $release['version'], KBROO_STUDIO_VERSION, '>' ) ) {
			/* translators: %s: version number. */
			$text = '<p><strong>' . esc_html( sprintf( __( 'Version %s is out. Check for updates to get it.', 'kbroo-studio' ), $release['version'] ) ) . '</strong></p>';
		} elseif ( $release ) {
			$text = '<p>' . esc_html__( 'This is the latest release.', 'kbroo-studio' ) . '</p>';
		} elseif ( $can_plugins && '' !== Updater::last_error() ) {
			/* translators: %s: why the check failed, e.g. "GitHub answered with HTTP 403". */
			$text = '<p><strong>' . esc_html( sprintf( __( 'Couldn\'t check GitHub for updates: %s. Try again in a few minutes.', 'kbroo-studio' ), Updater::last_error() ) ) . '</strong></p>';
		} else {
			$text = '';
		}
		$text .= '<p class="description">' . esc_html__( 'New versions come from GitHub releases and install like any plugin update. Turn on auto-updates for Kbroo Studio on the Plugins screen to have them installed for you.', 'kbroo-studio' ) . '</p>';
		AdminUi::card(
			array(
				'title'       => __( 'Kbroo Studio plugin', 'kbroo-studio' ),
				'status'      => '' !== $plugin_next ? 'off' : ( $release ? 'live' : '' ),
				'status_text' => '' === $plugin_next ? __( 'Up to date:', 'kbroo-studio' ) : __( 'Update waiting:', 'kbroo-studio' ),
				'badge'       => KBROO_STUDIO_VERSION,
				'body'        => $text,
				'foot'        => '' !== $plugin_next
					? '<span class="kbroo-ui__foot-text"></span><a class="button button-primary" href="' . esc_url( Updater::update_plugin_url() ) . '">' . esc_html__( 'Update Kbroo Studio', 'kbroo-studio' ) . '</a>'
					: '',
			)
		);
		// The theme.
		if ( '' !== self::hello_version() ) {
			AdminUi::card(
				array(
					'title'       => __( 'Kbroo Hello theme', 'kbroo-studio' ),
					'status'      => '' === $theme_next ? 'live' : 'off',
					'status_text' => '' === $theme_next ? __( 'Up to date:', 'kbroo-studio' ) : __( 'Update waiting:', 'kbroo-studio' ),
					'badge'       => self::hello_version(),
					/* translators: %s: version number. */
					'body'        => '<p>' . ( '' !== $theme_next ? '<strong>' . esc_html( sprintf( __( 'Version %s is out.', 'kbroo-studio' ), $theme_next ) ) . '</strong>' : esc_html__( 'The theme made to go with Kbroo Studio.', 'kbroo-studio' ) ) . '</p>',
					'foot'        => '' !== $theme_next
						? '<span class="kbroo-ui__foot-text"></span><a class="button button-primary" href="' . esc_url( Updater::update_theme_url() ) . '">' . esc_html__( 'Update Kbroo Hello', 'kbroo-studio' ) . '</a>'
						: '',
				)
			);
		}
		echo '</div>';
	}
}
