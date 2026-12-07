<?php
/**
 * The editor's Preview button for templates: a theme template (header,
 * footer, single, archive, search results, 404) is shown in place on a real
 * page of the kind it is for, like Elementor's template preview. The page
 * comes from the template's own display conditions where one names a page,
 * post, category or tag, otherwise a recent one of the right kind.
 *
 * The preview link goes to the home page with the template's id; that
 * request picks the page from the conditions as saved then (the editor
 * saves first) and redirects there, where the template takes the place of
 * whatever template would show, even when it is switched off or its
 * conditions don't cover that page. Only the person previewing sees it.
 *
 * Library templates and loop items have no page to go on, so they show
 * alone, as on their Theme builder card.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use WP_Post;

defined( 'ABSPATH' ) || exit;

final class TemplatePreview {

	/** Query var on the link the editor opens: picks the page and redirects. */
	const START_VAR = 'kbroo-preview-template';

	/** Query var on the page itself: the template to show there. */
	const SHOW_VAR = 'kbroo-preview-in-place';

	/** @var WP_Post|null Template shown in place on this request. */
	private $template;

	public function hooks(): void {
		add_action( 'template_redirect', array( $this, 'start' ), 0 );
		add_action( 'wp', array( $this, 'detect' ), 0 );
		add_filter( 'kbroo_studio_theme_template', array( $this, 'swap' ), 20, 2 );
	}

	/**
	 * The link for the editor's Preview button.
	 */
	public static function url( WP_Post $post ): string {
		if ( '' === ThemeBuilder::area_of( Templates::type_of( $post ) ) ) {
			return ThemeBuilderAdmin::preview_url( $post ); // Alone.
		}
		return add_query_arg(
			array(
				self::START_VAR => $post->ID,
				'_wpnonce'      => wp_create_nonce( self::START_VAR . $post->ID ),
			),
			home_url( '/' )
		);
	}

	/** The template named on this request, if the user may preview it. */
	private static function requested( string $var ): ?WP_Post {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked below.
		$id = absint( $_GET[ $var ] ?? 0 );
		if ( ! $id ) {
			return null;
		}
		$post = get_post( $id );
		$ok   = $post && Templates::is_template( $post ) && current_user_can( 'edit_post', $id )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), $var . $id );
		if ( ! $ok ) {
			wp_die( esc_html__( 'This preview link has expired. Preview again from the editor.', 'kbroo-studio' ), 403 );
		}
		return $post;
	}

	/**
	 * The editor's link: go to a page this template is for.
	 */
	public function start(): void {
		$post = self::requested( self::START_VAR );
		if ( ! $post ) {
			return;
		}
		$url = add_query_arg(
			array(
				self::SHOW_VAR => $post->ID,
				'_wpnonce'     => wp_create_nonce( self::SHOW_VAR . $post->ID ),
			),
			self::page_for( $post )
		);
		nocache_headers();
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * On the page itself: remember the template, before ThemeBuilder looks
	 * for one (template_redirect and the head come later).
	 */
	public function detect(): void {
		if ( is_admin() ) {
			return;
		}
		$post = self::requested( self::SHOW_VAR );
		if ( ! $post ) {
			return;
		}
		$this->template = $post;
		nocache_headers();
	}

	/**
	 * Show the previewed template in its area instead of the one chosen.
	 *
	 * @param WP_Post|null $found Template chosen for this request.
	 * @param string       $area  Area being filled.
	 */
	public function swap( $found, $area ) {
		if ( ! $this->template || ThemeBuilder::area_of( Templates::type_of( $this->template ) ) !== $area ) {
			return $found;
		}
		// The area must be one this page has: a single template only on a
		// single post or page, and so on. The page picked always fits.
		if ( ! in_array( $area, ThemeBuilder::AREAS, true ) && ThemeBuilder::content_area() !== $area ) {
			return $found;
		}
		return $this->template;
	}

	/* ------------------------------------------------------------------ *
	 * Picking the page
	 * ------------------------------------------------------------------ */

	/**
	 * A front-end URL that shows the area this template fills: the first of
	 * its conditions that names somewhere to go, else its type's default.
	 */
	public static function page_for( WP_Post $post ): string {
		$type    = Templates::type_of( $post );
		$display = ThemeBuilder::get_display( $post );
		$targets = $display['include'];
		$targets[] = ThemeBuilder::DEFAULT_TARGET[ $type ] ?? 'entire_site';
		foreach ( $targets as $target ) {
			$url = self::url_for_target( $target, $type );
			if ( $url ) {
				return $url;
			}
		}
		return home_url( '/' );
	}

	/**
	 * A URL matching one display target, or '' when the site has nothing
	 * there (no posts in a category, say) or it doesn't suit the type.
	 */
	public static function url_for_target( string $target, string $type ): string {
		$area = ThemeBuilder::area_of( $type );
		list( $kind, $value ) = array_pad( explode( ':', $target, 2 ), 2, '' );

		switch ( $kind ) {
			case 'entire_site':
				// Headers and footers show anywhere: the home page will do.
				return in_array( $area, ThemeBuilder::AREAS, true ) ? home_url( '/' ) : '';
			case 'front_page':
				return 'single' === $area ? self::front_page_url() : home_url( '/' );
			case 'pages':
				return self::latest( array( 'post_type' => 'page' ) );
			case 'posts':
			case 'singular_all':
				return self::latest( array( 'post_type' => 'post' ) );
			case 'post_type':
				return post_type_exists( $value ) ? self::latest( array( 'post_type' => $value ) ) : '';
			case 'singular':
				$post = get_post( (int) $value );
				return $post && 'publish' === $post->post_status ? (string) get_permalink( $post ) : '';
			case 'in_category':
				return self::latest( array( 'cat' => (int) $value ) );
			case 'in_tag':
				return self::latest( array( 'tag_id' => (int) $value ) );
			case 'author':
				return self::latest( array( 'author' => (int) $value, 'post_type' => array( 'post', 'page' ) ) );
			case 'archives':
			case 'blog':
				return self::blog_url();
			case 'category':
			case 'tag':
				return self::busiest_term( 'category' === $kind ? 'category' : 'post_tag' );
			case 'search':
				return self::search_url();
			case 'not_found':
				// A post id no site has: a 404 with or without pretty permalinks.
				return add_query_arg( 'p', 2147483647, home_url( '/' ) );
		}
		return '';
	}

	/** The newest published post matching $args, or ''. */
	private static function latest( array $args ): string {
		$found = get_posts(
			$args + array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		return $found ? (string) get_permalink( $found[0] ) : '';
	}

	/** A static front page, for a single page template set to the front page. */
	private static function front_page_url(): string {
		return 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ? home_url( '/' ) : '';
	}

	/** The posts page: the blog page, or the home page when it lists posts. */
	private static function blog_url(): string {
		$page = (int) get_option( 'page_for_posts' );
		if ( $page ) {
			return (string) get_permalink( $page );
		}
		return 'page' === get_option( 'show_on_front' ) ? self::busiest_term( 'category' ) : home_url( '/' );
	}

	/** The archive of the term with the most posts, or ''. */
	private static function busiest_term( string $taxonomy ): string {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 1,
				'hide_empty' => true,
			)
		);
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$link = get_term_link( $terms[0] );
		return is_wp_error( $link ) ? '' : (string) $link;
	}

	/** Search results for a word from the newest post's title, so some show. */
	private static function search_url(): string {
		$found = get_posts( array( 'posts_per_page' => 1, 'post_status' => 'publish' ) );
		$words = $found ? preg_split( '/\s+/', wp_strip_all_tags( $found[0]->post_title ), -1, PREG_SPLIT_NO_EMPTY ) : array();
		$word  = '';
		foreach ( (array) $words as $candidate ) {
			if ( strlen( $candidate ) > strlen( $word ) ) {
				$word = $candidate;
			}
		}
		return add_query_arg( 's', rawurlencode( '' !== $word ? $word : 'a' ), home_url( '/' ) );
	}
}
