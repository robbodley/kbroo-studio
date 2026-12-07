<?php
/**
 * Kbroo Studio > Templates: the saved sections and pages to insert into
 * any page, as cards with a live preview, laid out like the Theme builder.
 * WordPress's own list of them stays one click away ("List view") for
 * searching, bulk actions and the trash.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use WP_Post;

defined( 'ABSPATH' ) || exit;

final class TemplatesAdmin {

	const PAGE = 'kbroo-templates';

	/** Library types, in side panel order. */
	const TYPES = array( 'section', 'page' );

	const ICONS = array(
		'section' => 'dashicons-align-wide',
		'page'    => 'dashicons-media-document',
	);

	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public static function url( string $type = '' ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( '' !== $type ? '&type=' . $type : '' ) );
	}

	/** WordPress's own list of templates, for search, bulk actions and trash. */
	public static function list_url(): string {
		return admin_url( 'edit.php?post_type=' . Templates::POST_TYPE );
	}

	public function menu(): void {
		add_submenu_page(
			Admin::MENU,
			__( 'Templates', 'kbroo-studio' ),
			__( 'Templates', 'kbroo-studio' ),
			'edit_pages',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Saved sections and pages (not theme templates), newest change first.
	 *
	 * @return WP_Post[]
	 */
	public static function library(): array {
		return get_posts(
			array(
				'post_type'      => Templates::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array(
						'key'     => Templates::META_TYPE,
						'value'   => ThemeBuilderAdmin::TYPES,
						'compare' => 'NOT IN',
					),
					array(
						'key'     => Templates::META_TYPE,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
	}

	private static function new_url( string $type ): string {
		return admin_url( 'post-new.php?post_type=' . Templates::POST_TYPE . '&template_type=' . $type );
	}

	public function render(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A list filter.
		$current = sanitize_key( wp_unslash( $_GET['type'] ?? '' ) );
		$is_bin  = 'bin' === $current;
		$current = in_array( $current, self::TYPES, true ) ? $current : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Shows a form.
		$import  = ! empty( $_GET['import'] );
		$labels  = array(
			'section' => __( 'Sections', 'kbroo-studio' ),
			'page'    => __( 'Pages', 'kbroo-studio' ),
		);
		$all     = self::library();
		$counts  = array_fill_keys( self::TYPES, 0 );
		foreach ( $all as $post ) {
			$type = Templates::type_of( $post );
			if ( isset( $counts[ $type ] ) ) {
				++$counts[ $type ];
			}
		}
		$shown = '' === $current ? $all : array_values(
			array_filter(
				$all,
				function ( $post ) use ( $current ) {
					return Templates::type_of( $post ) === $current;
				}
			)
		);

		$actions = array();
		if ( current_user_can( 'publish_pages' ) ) {
			$actions[] = array( __( 'New section', 'kbroo-studio' ), self::new_url( 'section' ) );
			$actions[] = array( __( 'New page template', 'kbroo-studio' ), self::new_url( 'page' ) );
			$actions[] = array( __( 'Import .json', 'kbroo-studio' ), add_query_arg( 'import', 1, self::url( $current ) ) );
		}
		if ( $all ) {
			$actions[] = array( __( 'Export all', 'kbroo-studio' ), TemplateFiles::url( 'export-all', 0, 'templates' ) );
		}
		AdminUi::open(
			__( 'Templates', 'kbroo-studio' ),
			__( 'Sections and pages you saved to insert into any page, from the Templates panel in the editor. To save one, right-click a section in the editor and choose Save as template. Headers, footers and other site parts are in the Theme builder.', 'kbroo-studio' ),
			$actions,
			'templates'
		);
		TemplateFiles::notice( 'templates' );

		$nav = array(
			array(
				'label'   => __( 'All templates', 'kbroo-studio' ),
				'url'     => self::url(),
				'icon'    => 'dashicons-filter',
				'count'   => count( $all ),
				'current' => '' === $current && ! $is_bin,
			),
			array( 'heading' => __( 'Types', 'kbroo-studio' ) ),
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
			'count'   => count( TemplateFiles::binned( 'templates' ) ),
			'current' => $is_bin,
		);
		$nav[] = array(
			'label' => __( 'List view', 'kbroo-studio' ),
			'url'   => self::list_url(),
			'icon'  => 'dashicons-list-view',
		);
		AdminUi::nav( $nav, __( 'Templates', 'kbroo-studio' ) );
		if ( $import ) {
			TemplateFiles::import_form( 'templates', $current );
		}
		if ( $is_bin ) {
			TemplateFiles::render_bin( 'templates' );
			AdminUi::close();
			return;
		}
		AdminUi::title( '' === $current ? __( 'Your templates', 'kbroo-studio' ) : $labels[ $current ] );

		if ( ! $shown ) {
			$type = '' === $current ? 'section' : $current;
			AdminUi::empty_state(
				__( 'No templates yet. Right-click a section in the editor and choose Save as template, or start one here.', 'kbroo-studio' ),
				current_user_can( 'publish_pages' ) ? ( 'page' === $type ? __( 'New page template', 'kbroo-studio' ) : __( 'New section', 'kbroo-studio' ) ) : '',
				self::new_url( $type )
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

	private function card( WP_Post $post, bool $show_type ): void {
		$type = Templates::type_of( $post );
		$can  = current_user_can( 'edit_post', $post->ID );
		$text = 'publish' === $post->post_status
			/* translators: %s: time ago, e.g. "3 mins". */
			? sprintf( __( 'Changed %s ago', 'kbroo-studio' ), human_time_diff( get_post_modified_time( 'U', true, $post ), time() ) )
			: __( 'Draft: not offered in the editor yet', 'kbroo-studio' );
		if ( get_post_meta( $post->ID, Templates::META_SOURCE, true ) ) {
			$text .= ' · ' . __( 'From Elementor', 'kbroo-studio' );
		}
		$foot = '<span class="kbroo-ui__foot-text">' . esc_html( $text ) . '</span>';
		AdminUi::card(
			array(
				'title'         => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'kbroo-studio' ),
				'badge'         => $show_type ? ( Templates::types()[ $type ] ?? $type ) : '',
				'edit_url'      => $can ? Document::editor_url( $post ) : '',
				'preview'       => ThemeBuilderAdmin::preview_url( $post ),
				'foot'          => $foot,
				'foot_icon'     => 'dashicons-clock',
				'tools'         => ThemeBuilderAdmin::card_tools( $post, 'templates', $show_type ? '' : $type ),
				'attrs'         => ' data-kbroo-template="' . (int) $post->ID . '"',
			)
		);
	}
}
