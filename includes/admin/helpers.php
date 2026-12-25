<?php
/**
 * Pieces shared by the admin screens: addresses, status, poll card and where a poll is used.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Address of a poll's results page. */
function pickpoll_results_url( $poll_id ) {
	return admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-results&poll=' . (int) $poll_id );
}

/** The published page a poll is used on, or an empty string. */
function pickpoll_view_url( $poll_id ) {
	foreach ( pickpoll_find_usage( $poll_id ) as $item ) {
		if ( 'publish' === $item->post_status ) {
			return get_permalink( $item->ID );
		}
	}
	return '';
}

/** Status of a poll for display: array( css class, label ). */
function pickpoll_status_pill( $poll ) {
	list( $open, $reason ) = pickpoll_open_state( $poll );
	if ( 'publish' !== $poll['post_status'] ) {
		return array( '', __( 'Not published', 'pixvote' ) );
	}
	if ( $open ) {
		return array( 'is-open', __( 'Open', 'pixvote' ) );
	}
	return array( 'is-closed', 'ended' === $reason ? __( 'Ended', 'pixvote' ) : __( 'Closed', 'pixvote' ) );
}

/** Whether the current user may see how a poll is doing: only people who can edit it. */
function pickpoll_can_see_results( $poll_id ) {
	return current_user_can( 'edit_post', (int) $poll_id );
}

/**
 * One poll as a card: cover collage, status, leader and quick actions.
 * Used on the overview page and in the card view of the poll list.
 *
 * @param array $poll       Poll data.
 * @param bool  $with_trash Add a "move to trash" action.
 */
function pickpoll_poll_card( $poll, $with_trash = false ) {
	$allowed = pickpoll_can_see_results( $poll['id'] );
	$voters  = $allowed ? pickpoll_vote_count( $poll ) : 0;
	$trash  = $with_trash && current_user_can( 'delete_post', $poll['id'] ) ? get_delete_post_link( $poll['id'] ) : '';
	list( $pill_class, $pill_label ) = pickpoll_status_pill( $poll );
	$leader = $allowed ? pickpoll_leader( pickpoll_results( $poll ) ) : null;
	pickpoll_prime_images( array( $poll ) );
	$images = array();
	foreach ( $poll['choices'] as $choice ) {
		list( $image ) = pickpoll_choice_images( $choice );
		if ( $image ) {
			$images[] = $image;
		}
	}
	$images = array_slice( $images, 0, 4 );
	$edit   = (string) get_edit_post_link( $poll['id'] );
	$view   = pickpoll_view_url( $poll['id'] );
	/* translators: %d: poll ID */
	$title = '' !== $poll['title'] ? $poll['title'] : sprintf( __( 'Poll #%d', 'pixvote' ), $poll['id'] );
	?>
	<article class="pp-card">
		<a class="pp-card-cover pp-cover-<?php echo count( $images ); ?>" href="<?php echo esc_url( $edit ); ?>" tabindex="-1" aria-hidden="true">
			<?php foreach ( $images as $image ) : ?>
				<img src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy">
			<?php endforeach; ?>
			<?php if ( ! $images ) : ?>
				<span class="pp-cover-lines"><i></i><i></i><i></i></span>
			<?php endif; ?>
			<span class="pp-card-shade"></span>
			<span class="pickpoll-pill <?php echo esc_attr( $pill_class ); ?>"><?php echo esc_html( $pill_label ); ?></span>
			<?php if ( $allowed ) : ?>
				<span class="pp-card-stat">
					<strong><?php echo esc_html( number_format_i18n( $voters ) ); ?></strong>
					<?php echo esc_html( _n( 'voter', 'voters', $voters, 'pixvote' ) ); ?>
				</span>
			<?php endif; ?>
			<span class="pp-card-chip">
				<?php
				/* translators: %s: number of options */
				echo esc_html( sprintf( _n( '%s option', '%s options', count( $poll['choices'] ), 'pixvote' ), number_format_i18n( count( $poll['choices'] ) ) ) );
				?>
			</span>
		</a>
		<div class="pp-card-body">
			<h3><a href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( $title ); ?></a></h3>
			<?php if ( $leader ) : ?>
				<div class="pp-card-leader">
					<?php if ( ! empty( $leader['image'] ) ) : ?>
						<img class="pp-card-leader-pic" src="<?php echo esc_url( $leader['image'] ); ?>" alt="" loading="lazy">
					<?php else : ?>
						<?php echo pickpoll_letter( $leader['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
					<?php endif; ?>
					<div class="pp-card-leader-main">
						<div class="pp-card-leader-row">
							<span><em><span class="dashicons dashicons-awards" aria-hidden="true"></span><?php esc_html_e( 'Leading', 'pixvote' ); ?></em> <strong><?php echo esc_html( $leader['label'] ); ?></strong></span>
							<b><bdi><?php echo esc_html( number_format_i18n( $leader['percent'], 1 ) ); ?>%</bdi></b>
						</div>
						<div class="pickpoll-meter"><span style="width: <?php echo esc_attr( min( 100, $leader['percent'] ) ); ?>%"></span></div>
					</div>
				</div>
			<?php elseif ( $allowed ) : ?>
				<p class="pp-card-none"><span class="dashicons dashicons-clock" aria-hidden="true"></span> <?php esc_html_e( 'No votes yet.', 'pixvote' ); ?></p>
			<?php endif; ?>
		</div>
		<footer class="pp-card-foot">
		<?php if ( $allowed ) : ?>
		<a class="pp-card-btn pp-card-btn-main" href="<?php echo esc_url( pickpoll_results_url( $poll['id'] ) ); ?>"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span> <?php esc_html_e( 'Results', 'pixvote' ); ?></a>
		<a class="pp-card-btn" href="<?php echo esc_url( $edit ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span> <?php esc_html_e( 'Edit', 'pixvote' ); ?></a>
		<?php endif; ?>
		<span class="pp-card-icons">
			<?php if ( $view ) : ?>
				<a class="pp-icon-btn" href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'View', 'pixvote' ); ?>" aria-label="<?php esc_attr_e( 'View', 'pixvote' ); ?>"><span class="dashicons dashicons-external"></span></a>
			<?php endif; ?>
			<button type="button" class="pp-icon-btn pp-copy" data-copy="<?php echo esc_attr( '[pixvote id="' . $poll['id'] . '"]' ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'pixvote' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Copy shortcode', 'pixvote' ); ?></span></button>
			<?php if ( $trash ) : ?>
				<a class="pp-icon-btn pp-card-trash" href="<?php echo esc_url( $trash ); ?>" aria-label="<?php esc_attr_e( 'Move to Trash', 'pixvote' ); ?>" title="<?php esc_attr_e( 'Move to Trash', 'pixvote' ); ?>"><span class="dashicons dashicons-trash"></span></a>
			<?php endif; ?>
		</span>
	</footer>
	</article>
	<?php
}

/** Stand-in for a missing picture: the option's first letter. */
function pickpoll_letter( $label ) {
	$label  = trim( (string) $label );
	$letter = '' !== $label ? ( function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $label, 0, 1 ) ) : strtoupper( substr( $label, 0, 1 ) ) ) : '?';
	return '<span class="pp-letter" aria-hidden="true">' . esc_html( $letter ) . '</span>';
}

/**
 * Finds the posts and pages that show a poll, through the block or the shortcode.
 *
 * @return object[] Rows with ID, post_title and post_status.
 */
function pickpoll_find_usage( $poll_id ) {
	$map = pickpoll_usage_map();
	return isset( $map[ (int) $poll_id ] ) ? $map[ (int) $poll_id ] : array();
}

/** Where every poll is used: poll_id => rows. The site's content is searched once per request, however many polls are listed. */
function pickpoll_usage_map() {
	global $wpdb;
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT ID, post_title, post_status, post_content FROM {$wpdb->posts}
		WHERE post_type NOT IN ('revision', 'pickpoll', 'nav_menu_item', 'attachment')
		AND post_status IN ('publish', 'draft', 'pending', 'future', 'private')
		AND ( post_content LIKE %s OR post_content LIKE %s )
		ORDER BY post_title ASC LIMIT 1000",
		'%' . $wpdb->esc_like( '<!-- wp:pickpoll/poll' ) . '%',
		'%' . $wpdb->esc_like( '[pixvote' ) . '%'
	) );

	foreach ( (array) $rows as $row ) {
		preg_match_all( '/<!--\s*wp:pickpoll\/poll\s+\{[^>]*"pollId"\s*:\s*(\d+)\s*[,}]/', $row->post_content, $blocks );
		preg_match_all( '/\[pixvote\b[^\]]*\bid\s*=\s*["\']?(\d+)/', $row->post_content, $shortcodes );
		unset( $row->post_content );
		foreach ( array_unique( array_map( 'intval', array_merge( $blocks[1], $shortcodes[1] ) ) ) as $id ) {
			$map[ $id ][] = $row;
		}
	}
	return $map;
}
