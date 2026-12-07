<?php
/**
 * Kbroo Studio > Form messages: messages sent through Form widgets, laid
 * out like the Theme builder, with the pages the forms are on in the side
 * panel. Each message opens on WordPress's own screen for it, and the
 * WordPress list stays one click away ("List view") for bulk deleting.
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

	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public static function url( int $from = 0 ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( $from ? '&from=' . $from : '' ) );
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
		if ( $from ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => '_kbroo_source',
					'value'   => sprintf( 's:4:"post";i:%d;', $from ),
					'compare' => 'LIKE',
				),
			);
		}
		$query = new WP_Query( $args );
		$total = (int) ( wp_count_posts( Forms::POST_TYPE )->private ?? 0 );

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
				'current' => ! $from,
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
		AdminUi::nav( $nav, __( 'Form messages', 'kbroo-studio' ) );
		/* translators: %s: page title. */
		AdminUi::title( $from ? sprintf( __( 'From "%s"', 'kbroo-studio' ), get_the_title( $from ) ) : __( 'Latest messages', 'kbroo-studio' ) );

		if ( ! $query->posts ) {
			AdminUi::empty_state( __( 'No messages yet. Add a Form widget to a page and messages sent through it show here.', 'kbroo-studio' ) );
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
								'base'    => add_query_arg( 'paged', '%#%', self::url( $from ) ),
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

	private function row( WP_Post $post ): void {
		$values = (array) json_decode( (string) get_post_meta( $post->ID, '_kbroo_fields', true ), true );
		$shown  = array();
		foreach ( $values as $pair ) {
			if ( is_array( $pair ) && '' !== (string) ( $pair[1] ?? '' ) && count( $shown ) < 2 ) {
				$shown[] = mb_substr( (string) $pair[1], 0, 60 );
			}
		}
		$sent = 'yes' === get_post_meta( $post->ID, '_kbroo_email_sent', true );
		$link = get_edit_post_link( $post );
		?>
		<tr>
			<td>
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
