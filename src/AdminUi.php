<?php
/**
 * The one layout every Kbroo Studio admin page uses, taken from the Theme
 * builder: a title with its buttons and a line saying what the page is for,
 * a side panel to move around the page (with counts), and a main area of
 * white cards.
 *
 * Pages call open(), nav(), main_open(), then print their cards with
 * card() and close with close(). The look lives in assets/css/admin.css,
 * loaded on Kbroo Studio's own admin pages.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

defined( 'ABSPATH' ) || exit;

final class AdminUi {

	/** Front-end query var that hides the admin bar, for page previews. */
	const PAGE_PREVIEW_VAR = 'kbroo-page-preview';

	public function hooks(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'show_admin_bar', array( $this, 'hide_admin_bar_in_previews' ) );
	}

	/** Whether the current admin screen is one of Kbroo Studio's pages. */
	public static function is_kbroo_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return 'toplevel_page_' . Admin::MENU === $screen->id || 0 === strpos( $screen->id, 'kbroo-studio_page_' );
	}

	public function enqueue(): void {
		if ( self::is_kbroo_screen() ) {
			wp_enqueue_style( 'kbroo-studio-admin', KBROO_STUDIO_URL . 'assets/css/admin.css', array( 'dashicons' ), KBROO_STUDIO_VERSION );
		}
	}

	/**
	 * Page previews on the admin pages load the page itself: without the
	 * admin bar, so the thumbnail shows the page as visitors see it.
	 *
	 * @param bool $show Whether to show the admin bar.
	 */
	public function hide_admin_bar_in_previews( $show ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only hides the admin bar.
		return isset( $_GET[ self::PAGE_PREVIEW_VAR ] ) ? false : $show;
	}

	/** A post's URL for a preview thumbnail. */
	public static function page_preview_url( \WP_Post $post ): string {
		$url = 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post );
		return add_query_arg( self::PAGE_PREVIEW_VAR, 1, (string) $url );
	}

	/**
	 * Start a page: the title, its buttons and what the page is for.
	 *
	 * @param string $title       Page title.
	 * @param string $description One line saying what the page is for.
	 * @param array  $actions     Buttons beside the title: [ label, url, primary? ].
	 * @param string $slug        Short page name for CSS (kbroo-ui--{slug}).
	 */
	public static function open( string $title, string $description, array $actions = array(), string $slug = '' ): void {
		?>
		<div class="wrap kbroo-ui<?php echo '' !== $slug ? ' kbroo-ui--' . esc_attr( $slug ) : ''; ?>">
			<p class="kbroo-ui__eyebrow"><span class="kbroo-ui__logo" aria-hidden="true"></span><?php esc_html_e( 'Kbroo Studio', 'kbroo-studio' ); ?></p>
			<h1 class="wp-heading-inline"><?php echo esc_html( $title ); ?></h1>
			<?php foreach ( $actions as $action ) : ?>
				<a class="page-title-action" href="<?php echo esc_url( $action[1] ); ?>"><?php echo esc_html( $action[0] ); ?></a>
			<?php endforeach; ?>
			<hr class="wp-header-end" />
			<?php if ( '' !== $description ) : ?>
				<p class="kbroo-ui__description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		<?php
	}

	/**
	 * The side panel. Each item is an array with:
	 *  - heading: a small heading (no other keys needed), or
	 *  - label, url, icon (a dashicon name), count (optional),
	 *    current (bool), muted (bool, for an item that has nothing yet).
	 *
	 * @param array  $items Items in order.
	 * @param string $label What the panel is, for screen readers.
	 */
	public static function nav( array $items, string $label ): void {
		?>
		<div class="kbroo-ui__layout">
			<nav class="kbroo-ui__nav" aria-label="<?php echo esc_attr( $label ); ?>">
				<?php foreach ( $items as $item ) : ?>
					<?php if ( isset( $item['heading'] ) ) : ?>
						<p class="kbroo-ui__nav-heading"><?php echo esc_html( $item['heading'] ); ?></p>
						<?php continue; ?>
					<?php endif; ?>
					<?php $current = ! empty( $item['current'] ); ?>
					<a class="kbroo-ui__nav-item<?php echo $current ? ' is-current' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $current ? ' aria-current="page"' : ''; ?>>
						<span class="dashicons <?php echo esc_attr( $item['icon'] ?? 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
						<span class="kbroo-ui__nav-label"><?php echo esc_html( $item['label'] ); ?></span>
						<?php if ( ! empty( $item['count'] ) ) : ?>
							<span class="kbroo-ui__count"><?php echo (int) $item['count']; ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<div class="kbroo-ui__main">
		<?php
	}

	/** A heading for the main area, with optional buttons on the right. */
	public static function title( string $title, array $actions = array() ): void {
		?>
		<div class="kbroo-ui__title-row">
			<h2 class="kbroo-ui__title"><?php echo esc_html( $title ); ?></h2>
			<?php foreach ( $actions as $action ) : ?>
				<a class="button<?php echo ! empty( $action[2] ) ? ' button-primary' : ''; ?>" href="<?php echo esc_url( $action[1] ); ?>"><?php echo esc_html( $action[0] ); ?></a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * A card in the grid, as on the Theme builder:
	 *  - title, edit_url (optional), badge (optional type label),
	 *  - status: 'live' (green dot), 'off' (grey dot) or '' (no dot),
	 *    status_text for screen readers,
	 *  - preview: URL loaded small in the card, preview_class: modifier,
	 *  - body: HTML instead of a preview,
	 *  - foot: HTML for the bottom row, foot_icon: a dashicon name,
	 *  - tools: small icon links after Edit, each [ label, url, icon
	 *    (a dashicon name), danger (bool) ],
	 *  - attrs: extra HTML attributes for the card.
	 *
	 * @param array $card Card settings.
	 */
	public static function card( array $card ): void {
		$status   = $card['status'] ?? '';
		$edit_url = $card['edit_url'] ?? '';
		$title    = (string) ( $card['title'] ?? '' );
		?>
		<div class="kbroo-ui__card<?php echo 'live' === $status ? ' is-live' : ''; ?>"<?php echo $card['attrs'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput -- Built by callers with esc_attr. ?>>
			<div class="kbroo-ui__card-head">
				<?php if ( '' !== $status ) : ?>
					<span class="kbroo-ui__dot" title="<?php echo esc_attr( $card['status_text'] ?? '' ); ?>"></span>
					<span class="screen-reader-text"><?php echo esc_html( $card['status_text'] ?? '' ); ?></span>
				<?php endif; ?>
				<strong class="kbroo-ui__name"><?php echo esc_html( $title ); ?></strong>
				<?php if ( ! empty( $card['badge'] ) ) : ?>
					<span class="kbroo-ui__badge"><?php echo esc_html( $card['badge'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $edit_url ) : ?>
					<a class="kbroo-ui__edit" href="<?php echo esc_url( $edit_url ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span><?php esc_html_e( 'Edit', 'kbroo-studio' ); ?></a>
				<?php endif; ?>
				<?php foreach ( $card['tools'] ?? array() as $tool ) : ?>
					<a class="kbroo-ui__tool<?php echo ! empty( $tool['danger'] ) ? ' is-danger' : ''; ?>" href="<?php echo esc_url( $tool['url'] ); ?>" title="<?php echo esc_attr( $tool['label'] ); ?>"><span class="dashicons <?php echo esc_attr( $tool['icon'] ); ?>" aria-hidden="true"></span><span class="screen-reader-text"><?php echo esc_html( $tool['label'] ); ?></span></a>
				<?php endforeach; ?>
			</div>
			<?php if ( ! empty( $card['preview'] ) ) : ?>
				<a class="kbroo-ui__preview<?php echo ! empty( $card['preview_class'] ) ? ' ' . esc_attr( $card['preview_class'] ) : ''; ?>" href="<?php echo esc_url( '' !== $edit_url ? $edit_url : $card['preview'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: name. */ __( 'Edit %s', 'kbroo-studio' ), $title ) ); ?>">
					<iframe src="<?php echo esc_url( $card['preview'] ); ?>" loading="lazy" tabindex="-1" aria-hidden="true" title="<?php echo esc_attr( $title ); ?>"></iframe>
				</a>
			<?php elseif ( isset( $card['body'] ) ) : ?>
				<div class="kbroo-ui__card-body"><?php echo $card['body']; // phpcs:ignore WordPress.Security.EscapeOutput -- Built and escaped by callers. ?></div>
			<?php endif; ?>
			<?php if ( ! empty( $card['foot'] ) ) : ?>
				<div class="kbroo-ui__card-foot">
					<?php if ( ! empty( $card['foot_icon'] ) ) : ?>
						<span class="dashicons <?php echo esc_attr( $card['foot_icon'] ); ?>" aria-hidden="true"></span>
					<?php endif; ?>
					<?php echo $card['foot']; // phpcs:ignore WordPress.Security.EscapeOutput -- Built and escaped by callers. ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** A dashed box for "nothing here yet", with an optional button. */
	public static function empty_state( string $text, string $button = '', string $url = '' ): void {
		?>
		<div class="kbroo-ui__empty">
			<p><?php echo esc_html( $text ); ?></p>
			<?php if ( '' !== $button ) : ?>
				<p><a class="button button-primary" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $button ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/** End the main area, the layout and the page. */
	public static function close(): void {
		echo '</div></div></div>';
	}
}
