<?php
/**
 * Kbroo Studio > Form messages: messages sent through Form widgets, laid
 * out like the Theme builder, with the pages the forms are on in the side
 * panel. Each message opens on WordPress's own screen for it, and the
 * WordPress list stays one click away ("List view") for bulk deleting.
 * Unread messages are marked New and have their own list; the reCAPTCHA
 * keys forms can use are set here too.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

use WP_Post;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class FormsAdmin {

	const PAGE = 'kbroo-form-messages';

	/** Messages per page. */
	const PER_PAGE = 20;

	/** admin-post action that marks every message read. */
	const MARK_READ = 'kbroo_forms_mark_read';

	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_' . self::MARK_READ, array( $this, 'mark_all_read' ) );
	}

	public static function url( int $from = 0 ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( $from ? '&from=' . $from : '' ) );
	}

	public static function view_url( string $view ): string {
		return add_query_arg( 'view', $view, self::url() );
	}

	public function mark_all_read(): void {
		check_admin_referer( self::MARK_READ );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'kbroo-studio' ), 403 );
		}
		delete_post_meta_by_key( Forms::UNREAD );
		wp_safe_redirect( self::url() );
		exit;
	}

	public static function list_url(): string {
		return admin_url( 'edit.php?post_type=' . Forms::POST_TYPE );
	}

	public function menu(): void {
		add_submenu_page(
			Admin::MENU,
			__( 'Form messages', 'kbroo-studio' ),
			__( 'Form messages', 'kbroo-studio' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Pages forms were sent from, with how many messages each.
	 *
	 * @return array<int,int> Page ID => messages.
	 */
	private static function sources(): array {
		$ids    = get_posts(
			array(
				'post_type'      => Forms::POST_TYPE,
				'post_status'    => 'private',
				'posts_per_page' => 1000,
				'fields'         => 'ids',
			)
		);
		$counts = array();
		foreach ( $ids as $id ) {
			$source = (array) get_post_meta( $id, '_kbroo_source', true );
			$page   = (int) ( $source['post'] ?? 0 );
			if ( $page ) {
				$counts[ $page ] = ( $counts[ $page ] ?? 0 ) + 1;
			}
		}
		arsort( $counts );
		return $counts;
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A list filter.
		$from    = absint( $_GET['from'] ?? 0 );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A list filter.
		$view    = sanitize_key( wp_unslash( $_GET['view'] ?? '' ) );
		$view    = in_array( $view, array( 'unread', 'recaptcha' ), true ) ? $view : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Paging.
		$paged   = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$sources = self::sources();
		$from    = isset( $sources[ $from ] ) ? $from : 0;
		$args    = array(
			'post_type'      => Forms::POST_TYPE,
			'post_status'    => 'private',
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( 'unread' === $view ) {
			$from             = 0;
			$args['meta_key'] = Forms::UNREAD; // phpcs:ignore WordPress.DB.SlowDBQuery
		} elseif ( $from ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => '_kbroo_source',
					'value'   => sprintf( 's:4:"post";i:%d;', $from ),
					'compare' => 'LIKE',
				),
			);
		}
		$query = new WP_Query( $args );
		$total  = (int) ( wp_count_posts( Forms::POST_TYPE )->private ?? 0 );
		$unread = Forms::unread_count();

		AdminUi::open(
			__( 'Form messages', 'kbroo-studio' ),
			__( 'Messages sent through the Form widget on your pages. Each one is also emailed, to the site admin address unless the form names another.', 'kbroo-studio' ),
			array(),
			'forms'
		);
		$nav = array(
			array(
				'label'   => __( 'All messages', 'kbroo-studio' ),
				'url'     => self::url(),
				'icon'    => 'dashicons-email-alt',
				'count'   => $total,
				'current' => ! $from && '' === $view,
			),
			array(
				'label'   => __( 'Unread', 'kbroo-studio' ),
				'url'     => self::view_url( 'unread' ),
				'icon'    => 'dashicons-marker',
				'count'   => $unread,
				'current' => 'unread' === $view,
			),
		);
		if ( $sources ) {
			$nav[] = array( 'heading' => __( 'Sent from', 'kbroo-studio' ) );
			foreach ( $sources as $page => $count ) {
				$title = get_the_title( $page );
				$nav[] = array(
					'label'   => '' !== $title ? $title : __( '(no title)', 'kbroo-studio' ),
					'url'     => self::url( $page ),
					'icon'    => 'dashicons-feedback',
					'count'   => $count,
					'current' => $page === $from,
				);
			}
		}
		$nav[] = array( 'heading' => __( 'Manage', 'kbroo-studio' ) );
		$nav[] = array(
			'label' => __( 'List view', 'kbroo-studio' ),
			'url'   => self::list_url(),
			'icon'  => 'dashicons-list-view',
		);
		$nav[] = array(
			'label'   => __( 'reCAPTCHA', 'kbroo-studio' ),
			'url'     => self::view_url( 'recaptcha' ),
			'icon'    => 'dashicons-shield',
			'current' => 'recaptcha' === $view,
		);
		AdminUi::nav( $nav, __( 'Form messages', 'kbroo-studio' ) );

		if ( 'recaptcha' === $view ) {
			$this->render_recaptcha();
			AdminUi::close();
			return;
		}

		$actions = $unread ? array( array( __( 'Mark all as read', 'kbroo-studio' ), wp_nonce_url( admin_url( 'admin-post.php?action=' . self::MARK_READ ), self::MARK_READ ) ) ) : array();
		if ( 'unread' === $view ) {
			AdminUi::title( __( 'Unread messages', 'kbroo-studio' ), $actions );
		} else {
			/* translators: %s: page title. */
			AdminUi::title( $from ? sprintf( __( 'From "%s"', 'kbroo-studio' ), get_the_title( $from ) ) : __( 'Latest messages', 'kbroo-studio' ), $actions );
		}

		if ( ! $query->posts ) {
			AdminUi::empty_state(
				'unread' === $view
					? __( 'All caught up: every message has been read.', 'kbroo-studio' )
					: __( 'No messages yet. Add a Form widget to a page and messages sent through it show here.', 'kbroo-studio' )
			);
			AdminUi::close();
			return;
		}
		?>
		<div class="kbroo-ui__panel">
			<table class="widefat striped kbroo-ui__messages">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'From', 'kbroo-studio' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Form', 'kbroo-studio' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Email sent', 'kbroo-studio' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Received', 'kbroo-studio' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $query->posts as $post ) : ?>
						<?php $this->row( $post ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $query->max_num_pages > 1 ) : ?>
				<div class="kbroo-ui__panel-foot kbroo-ui__pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'    => add_query_arg( 'paged', '%#%', 'unread' === $view ? self::view_url( 'unread' ) : self::url( $from ) ),
								'format'  => '',
								'current' => $paged,
								'total'   => $query->max_num_pages,
							)
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		AdminUi::close();
	}

	/**
	 * The reCAPTCHA card: version, keys and (for version 3) how strict.
	 */
	private function render_recaptcha(): void {
		$settings = Recaptcha::settings();
		$ready    = Recaptcha::ready();
		AdminUi::title( __( 'reCAPTCHA', 'kbroo-studio' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a message.
		$saved = sanitize_key( wp_unslash( $_GET['kbroo-saved'] ?? '' ) );
		if ( 'saved' === $saved ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'reCAPTCHA settings saved.', 'kbroo-studio' ) . '</p></div>';
		} elseif ( 'cleared' === $saved ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'The keys were removed. Forms no longer use reCAPTCHA.', 'kbroo-studio' ) . '</p></div>';
		}
		ob_start();
		?>
		<p><?php esc_html_e( 'Google reCAPTCHA stops spam robots sending your forms. Get a pair of keys for this site from Google, paste them here, then turn on reCAPTCHA in each Form widget under Spam protection.', 'kbroo-studio' ); ?>
			<a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get keys from Google', 'kbroo-studio' ); ?></a></p>
		<table class="form-table kbroo-ui__form" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Version', 'kbroo-studio' ); ?></th>
				<td>
					<fieldset>
						<label><input type="radio" name="version" value="v3" <?php checked( 'v3', $settings['version'] ); ?> /> <?php esc_html_e( 'Version 3: invisible, Google scores each message (recommended)', 'kbroo-studio' ); ?></label><br />
						<label><input type="radio" name="version" value="v2" <?php checked( 'v2', $settings['version'] ); ?> /> <?php esc_html_e( 'Version 2: an "I\'m not a robot" tick box above the button', 'kbroo-studio' ); ?></label>
					</fieldset>
					<p class="description"><?php esc_html_e( 'Keys only work with the version they were made for.', 'kbroo-studio' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kbroo-recaptcha-site"><?php esc_html_e( 'Site key', 'kbroo-studio' ); ?></label></th>
				<td><input type="text" class="regular-text code" id="kbroo-recaptcha-site" name="site_key" value="<?php echo esc_attr( $settings['site_key'] ); ?>" autocomplete="off" spellcheck="false" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="kbroo-recaptcha-secret"><?php esc_html_e( 'Secret key', 'kbroo-studio' ); ?></label></th>
				<td>
					<input type="password" class="regular-text code" id="kbroo-recaptcha-secret" name="secret_key" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php echo esc_attr( '' !== $settings['secret_key'] ? __( 'Saved. Leave empty to keep it.', 'kbroo-studio' ) : '' ); ?>" />
					<p class="description"><?php esc_html_e( 'Kept on the server and never shown to visitors.', 'kbroo-studio' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="kbroo-recaptcha-score"><?php esc_html_e( 'Lowest score let through', 'kbroo-studio' ); ?></label></th>
				<td>
					<select id="kbroo-recaptcha-score" name="score">
						<?php foreach ( array( '0.1', '0.2', '0.3', '0.4', '0.5', '0.6', '0.7', '0.8', '0.9' ) as $score ) : ?>
							<option value="<?php echo esc_attr( $score ); ?>" <?php selected( abs( (float) $score - $settings['score'] ) < 0.01 ); ?>><?php echo esc_html( $score . ( '0.5' === $score ? ' ' . __( '(Google\'s suggestion)', 'kbroo-studio' ) : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Version 3 only. Google scores each message from 0 (a robot) to 1 (a person). Raise it if spam still gets through, lower it if real messages are refused.', 'kbroo-studio' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
		$body = (string) ob_get_clean();
		$foot = '<span class="kbroo-ui__foot-text">' . ( $ready ? esc_html__( 'Forms with reCAPTCHA turned on are checked with Google before they are sent.', 'kbroo-studio' ) : esc_html__( 'Add both keys to use reCAPTCHA on your forms.', 'kbroo-studio' ) ) . '</span>';
		if ( $ready ) {
			$foot .= '<button type="submit" name="clear" value="1" class="button" onclick="return confirm(\'' . esc_js( __( 'Remove both keys? Forms will stop using reCAPTCHA.', 'kbroo-studio' ) ) . '\');">' . esc_html__( 'Remove keys', 'kbroo-studio' ) . '</button>';
		}
		$foot .= '<button type="submit" class="button button-primary">' . esc_html__( 'Save', 'kbroo-studio' ) . '</button>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( Recaptcha::SAVE ); ?>" />
			<?php wp_nonce_field( Recaptcha::SAVE ); ?>
			<div class="kbroo-ui__grid kbroo-ui__grid--wide kbroo-ui__grid--single">
				<?php
				AdminUi::card(
					array(
						'title'       => __( 'Google reCAPTCHA', 'kbroo-studio' ),
						'status'      => $ready ? 'live' : 'off',
						'status_text' => $ready ? __( 'Ready:', 'kbroo-studio' ) : __( 'Not set up:', 'kbroo-studio' ),
						'badge'       => 'v3' === $settings['version'] ? __( 'Version 3', 'kbroo-studio' ) : __( 'Version 2', 'kbroo-studio' ),
						'body'        => $body,
						'foot'        => $foot,
					)
				);
				?>
			</div>
		</form>
		<?php
	}

	private function row( WP_Post $post ): void {
		$values = (array) json_decode( (string) get_post_meta( $post->ID, '_kbroo_fields', true ), true );
		$shown  = array();
		foreach ( $values as $pair ) {
			if ( is_array( $pair ) && '' !== (string) ( $pair[1] ?? '' ) && count( $shown ) < 2 ) {
				$shown[] = mb_substr( (string) $pair[1], 0, 60 );
			}
		}
		$sent   = 'yes' === get_post_meta( $post->ID, '_kbroo_email_sent', true );
		$link   = get_edit_post_link( $post );
		$unread = Forms::is_unread( $post->ID );
		?>
		<tr<?php echo $unread ? ' class="is-unread"' : ''; ?>>
			<td>
				<?php if ( $unread ) : ?>
					<span class="kbroo-ui__new"><?php esc_html_e( 'New', 'kbroo-studio' ); ?></span>
				<?php endif; ?>
				<strong><a href="<?php echo esc_url( (string) $link ); ?>"><?php echo esc_html( $shown ? implode( ' · ', $shown ) : __( '(empty)', 'kbroo-studio' ) ); ?></a></strong>
				<div class="row-actions visible">
					<a href="<?php echo esc_url( (string) $link ); ?>"><?php esc_html_e( 'Read', 'kbroo-studio' ); ?></a> |
					<a class="submitdelete" href="<?php echo esc_url( (string) get_delete_post_link( $post, '', true ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this message for good?', 'kbroo-studio' ) ); ?>');"><?php esc_html_e( 'Delete', 'kbroo-studio' ); ?></a>
				</div>
			</td>
			<td><?php echo esc_html( get_the_title( $post ) ); ?></td>
			<td><span class="kbroo-ui__badge<?php echo $sent ? '' : ' kbroo-ui__badge--warn'; ?>"><?php echo esc_html( $sent ? __( 'Yes', 'kbroo-studio' ) : __( 'No', 'kbroo-studio' ) ); ?></span></td>
			<td><?php echo esc_html( sprintf( /* translators: %s: time ago. */ __( '%s ago', 'kbroo-studio' ), human_time_diff( get_post_time( 'U', true, $post ), time() ) ) ); ?></td>
		</tr>
		<?php
	}
}
