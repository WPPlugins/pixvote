<?php
/**
 * The list of polls: tabs, totals, cards and columns.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- List table ---------- */

/** Poll IDs grouped by what visitors can do: open, closed (published, no voting) and draft (not published). */
function pickpoll_state_ids() {
	static $groups = null;
	if ( null !== $groups ) {
		return $groups;
	}
	$groups = array( 'open' => array(), 'closed' => array(), 'draft' => array() );
	$posts  = get_posts( array(
		'post_type'      => 'pickpoll',
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => 1000,
		'fields'         => 'ids',
	) );
	_prime_post_caches( $posts, false, true );
	foreach ( $posts as $id ) {
		$poll = pickpoll_get_poll( $id );
		if ( ! $poll ) {
			continue;
		}
		if ( 'publish' !== $poll['post_status'] ) {
			$groups['draft'][] = $id;
			continue;
		}
		list( $is_open ) = pickpoll_open_state( $poll );
		$groups[ $is_open ? 'open' : 'closed' ][] = $id;
	}
	return $groups;
}

/** The state picked above the list of polls, or an empty string. */
function pickpoll_list_state() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter, checked against a fixed list.
	$state = isset( $_GET['pp_state'] ) ? sanitize_key( wp_unslash( $_GET['pp_state'] ) ) : '';
	return in_array( $state, array( 'open', 'closed', 'draft' ), true ) ? $state : '';
}

// The links above the list speak the plugin's language: All / Open / Closed / Draft (and Trash).
add_filter( 'views_edit-pickpoll', function ( $views ) {
	$groups = pickpoll_state_ids();
	$state  = pickpoll_list_state();
	$base   = admin_url( 'edit.php?post_type=pickpoll' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$trash  = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'];
	$items  = array(
		''       => array( __( 'All', 'pixvote' ), count( $groups['open'] ) + count( $groups['closed'] ) + count( $groups['draft'] ) ),
		'open'   => array( __( 'Open', 'pixvote' ), count( $groups['open'] ) ),
		'closed' => array( __( 'Closed', 'pixvote' ), count( $groups['closed'] ) ),
		'draft'  => array( __( 'Draft', 'pixvote' ), count( $groups['draft'] ) ),
	);
	$out = array();
	foreach ( $items as $key => $item ) {
		$current = ! $trash && $state === $key;
		$out[ '' === $key ? 'all' : 'pp-' . $key ] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
			esc_url( '' === $key ? $base : add_query_arg( 'pp_state', $key, $base ) ),
			$current ? ' class="current" aria-current="page"' : '',
			esc_html( $item[0] ),
			esc_html( number_format_i18n( $item[1] ) )
		);
	}
	if ( isset( $views['trash'] ) ) {
		$out['trash'] = $views['trash'];
	}
	return $out;
} );

add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'pickpoll' !== $query->get( 'post_type' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$state  = pickpoll_list_state();
	if ( ! $screen || 'edit-pickpoll' !== $screen->id || '' === $state ) {
		return;
	}
	if ( 'draft' === $state ) {
		$query->set( 'post_status', array( 'draft', 'pending', 'future', 'private' ) );
		return;
	}
	$groups = pickpoll_state_ids();
	$query->set( 'post_status', 'publish' );
	$query->set( 'post__in', $groups[ $state ] ? $groups[ $state ] : array( 0 ) );
} );

/** Hero above the list of polls: totals at a glance. */
add_action( 'all_admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-pickpoll' !== $screen->id ) {
		return;
	}
	$groups = pickpoll_state_ids();
	$ids    = array_merge( $groups['open'], $groups['closed'], $groups['draft'] );
	$total  = count( $ids );
	$counts = pickpoll_all_vote_counts();
	$voters = 0;
	foreach ( $ids as $id ) {
		$poll = isset( $counts[ $id ] ) && pickpoll_can_see_results( $id ) ? pickpoll_get_poll( $id ) : null;
		if ( $poll && isset( $counts[ $id ][ $poll['round'] ] ) ) {
			$voters += $counts[ $id ][ $poll['round'] ];
		}
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$trash = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'];
	$tiles = array(
		array( 'is-open', 'yes-alt', count( $groups['open'] ), __( 'Open', 'pixvote' ) ),
		array( 'is-ended', 'flag', count( $groups['closed'] ), __( 'Closed', 'pixvote' ) ),
		array( 'is-draft', 'edit', count( $groups['draft'] ), __( 'Draft', 'pixvote' ) ),
	);
	?>
	<div class="pp-rhero pp-listhero">
		<div class="pp-rhero-main">
			<p class="pp-rhero-kicker"><span><?php echo esc_html( $trash ? __( 'Trash', 'pixvote' ) : __( 'All polls', 'pixvote' ) ); ?></span></p>
			<p class="pp-newhero-title"><?php esc_html_e( 'Your polls', 'pixvote' ); ?></p>
			<p class="pp-rhero-total">
				<strong data-count="<?php echo esc_attr( $total ); ?>"><?php echo esc_html( number_format_i18n( $total ) ); ?></strong>
				<span>
					<?php
					echo esc_html( _n( 'poll', 'polls', $total, 'pixvote' ) . ' · ' );
					/* translators: %s: number of voters */
					echo esc_html( sprintf( _n( '%s voter in total', '%s voters in total', $voters, 'pixvote' ), number_format_i18n( $voters ) ) );
					?>
				</span>
			</p>
			<div class="pp-rhero-actions">
				<?php if ( current_user_can( 'edit_posts' ) ) : ?>
					<a class="pp-btn pp-btn-light" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pickpoll' ) ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'New poll', 'pixvote' ); ?></a>
				<?php endif; ?>
				<a class="pp-btn pp-btn-glass" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-overview' ) ); ?>"><span class="dashicons dashicons-chart-area" aria-hidden="true"></span> <?php esc_html_e( 'Overview', 'pixvote' ); ?></a>
			</div>
		</div>
		<ul class="pp-herotiles">
			<?php foreach ( $tiles as $tile ) : ?>
				<li class="<?php echo esc_attr( $tile[0] ); ?>">
					<span class="dashicons dashicons-<?php echo esc_attr( $tile[1] ); ?>" aria-hidden="true"></span>
					<strong data-count="<?php echo esc_attr( $tile[2] ); ?>"><?php echo esc_html( number_format_i18n( $tile[2] ) ); ?></strong>
					<small><?php echo esc_html( $tile[3] ); ?></small>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
} );

/**
 * How the current user sees the poll list: 'cards' (default) or 'list'.
 * The trash always uses the list, where restore and delete live.
 */
function pickpoll_list_view() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ) {
		return 'list';
	}
	return 'list' === get_user_meta( get_current_user_id(), 'pickpoll_list_view', true ) ? 'list' : 'cards';
}

add_action( 'load-edit.php', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-pickpoll' !== $screen->id || ! isset( $_GET['pickpoll_view'] ) ) {
		return;
	}
	check_admin_referer( 'pickpoll_view' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'pixvote' ) );
	}
	$view = 'list' === sanitize_key( wp_unslash( $_GET['pickpoll_view'] ) ) ? 'list' : 'cards';
	update_user_meta( get_current_user_id(), 'pickpoll_list_view', $view );
	wp_safe_redirect( remove_query_arg( array( 'pickpoll_view', '_wpnonce' ) ) );
	exit;
} );

add_filter( 'admin_body_class', function ( $classes ) {
	$screen = get_current_screen();
	if ( $screen && 'edit-pickpoll' === $screen->id ) {
		$classes .= ' pp-view-' . pickpoll_list_view();
	}
	return $classes;
} );

// The Cards / List switch, at the right of the toolbar above the polls.
add_action( 'manage_posts_extra_tablenav', function ( $which ) {
	$screen = get_current_screen();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'top' !== $which || ! $screen || 'edit-pickpoll' !== $screen->id || ( isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ) ) {
		return;
	}
	$current = pickpoll_list_view();
	$views   = array(
		'cards' => array( __( 'Cards', 'pixvote' ), 'dashicons-grid-view' ),
		'list'  => array( __( 'List', 'pixvote' ), 'dashicons-list-view' ),
	);
	echo '<div class="pp-viewsw" role="group" aria-label="' . esc_attr__( 'View mode', 'pixvote' ) . '">';
	foreach ( $views as $key => $view ) {
		$url = wp_nonce_url( add_query_arg( 'pickpoll_view', $key ), 'pickpoll_view' );
		printf(
			'<a href="%s" class="%s"%s><span class="dashicons %s" aria-hidden="true"></span> %s</a>',
			esc_url( $url ),
			$key === $current ? 'is-current' : '',
			$key === $current ? ' aria-current="true"' : '',
			esc_attr( $view[1] ),
			esc_html( $view[0] )
		);
	}
	echo '</div>';
} );

add_filter( 'manage_pickpoll_posts_columns', function ( $columns ) {
	if ( 'cards' === pickpoll_list_view() ) {
		// One cell per poll holding the whole card; an empty title keeps it out of Screen Options.
		return array(
			'cb'            => $columns['cb'],
			'pickpoll_card' => '',
		);
	}
	$date = isset( $columns['date'] ) ? $columns['date'] : null;
	unset( $columns['date'] );
	$columns = array_slice( $columns, 0, 1, true ) + array( 'pickpoll_thumb' => '' ) + array_slice( $columns, 1, null, true );
	$columns['pickpoll_status'] = __( 'Voting', 'pixvote' );
	$columns['pickpoll_votes']  = __( 'Voters', 'pixvote' );
	$columns['pickpoll_leader'] = __( 'Leading', 'pixvote' );
	$columns['pickpoll_code']   = __( 'Shortcode', 'pixvote' );
	if ( $date ) {
		$columns['date'] = $date;
	}
	return $columns;
} );

add_filter( 'list_table_primary_column', function ( $column, $screen_id ) {
	return 'edit-pickpoll' === $screen_id && 'cards' === pickpoll_list_view() ? 'pickpoll_card' : $column;
}, 10, 2 );

// The picture and card columns can never be hidden.
add_filter( 'hidden_columns', function ( $hidden, $screen ) {
	return 'edit-pickpoll' === $screen->id ? array_values( array_diff( $hidden, array( 'pickpoll_thumb', 'pickpoll_card' ) ) ) : $hidden;
}, 10, 2 );

/** Reads the pictures and counts of every poll on this page of the list at once, before the first cell is drawn. */
function pickpoll_prime_list() {
	global $wp_query;
	static $done = false;
	if ( $done || ! $wp_query ) {
		return;
	}
	$done  = true;
	$polls = array_filter( array_map( 'pickpoll_get_poll', wp_list_pluck( (array) $wp_query->posts, 'ID' ) ) );
	pickpoll_prime_images( $polls );
	pickpoll_prime_counts( $polls );
}

add_action( 'manage_pickpoll_posts_custom_column', function ( $column, $post_id ) {
	pickpoll_prime_list();
	$poll = pickpoll_get_poll( $post_id );
	if ( ! $poll ) {
		return;
	}
	if ( in_array( $column, array( 'pickpoll_votes', 'pickpoll_leader' ), true ) && ! pickpoll_can_see_results( $post_id ) ) {
		echo '—';
		return;
	}
	if ( 'pickpoll_card' === $column ) {
		pickpoll_poll_card( $poll, true );
	} elseif ( 'pickpoll_thumb' === $column ) {
		$images = array();
		foreach ( $poll['choices'] as $choice ) {
			list( $image ) = pickpoll_choice_images( $choice );
			if ( $image ) {
				$images[] = $image;
			}
		}
		$images = array_slice( $images, 0, 4 );
		echo '<a class="pp-thumb pp-thumb-' . count( $images ) . '" href="' . esc_url( (string) get_edit_post_link( $post_id ) ) . '" tabindex="-1" aria-hidden="true">';
		foreach ( $images as $image ) {
			echo '<img src="' . esc_url( $image ) . '" alt="" loading="lazy">';
		}
		if ( ! $images ) {
			echo '<span class="pp-cover-lines"><i></i><i></i><i></i></span>';
		}
		echo '</a>';
	} elseif ( 'pickpoll_status' === $column ) {
		list( $class, $label ) = pickpoll_status_pill( $poll );
		echo '<span class="pickpoll-pill ' . esc_attr( $class ) . '">' . esc_html( $label ) . '</span>';
	} elseif ( 'pickpoll_votes' === $column ) {
		echo '<a class="pp-num" href="' . esc_url( pickpoll_results_url( $post_id ) ) . '" title="' . esc_attr__( 'See the results', 'pixvote' ) . '">' . esc_html( number_format_i18n( pickpoll_vote_count( $poll ) ) ) . '</a>';
		/* translators: %s: number of options */
		echo '<span class="pp-num-sub">' . esc_html( sprintf( _n( '%s option', '%s options', count( $poll['choices'] ), 'pixvote' ), number_format_i18n( count( $poll['choices'] ) ) ) ) . '</span>';
	} elseif ( 'pickpoll_leader' === $column ) {
		$results = pickpoll_results( $poll );
		$leader  = pickpoll_leader( $results );
		if ( ! $leader ) {
			echo '<span class="pp-lead-none">' . esc_html__( 'No votes yet.', 'pixvote' ) . '</span>';
			return;
		}
		echo '<a class="pp-lead" href="' . esc_url( pickpoll_results_url( $post_id ) ) . '">';
		if ( ! empty( $leader['image'] ) ) {
			echo '<img src="' . esc_url( $leader['image'] ) . '" alt="" loading="lazy">';
		} else {
			echo pickpoll_letter( $leader['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
		}
		echo '<span class="pp-lead-main"><span class="pp-lead-row"><strong>' . esc_html( $leader['label'] ) . '</strong><b>' . esc_html( number_format_i18n( $leader['percent'], 1 ) ) . '%</b></span>';
		echo '<span class="pickpoll-meter"><span style="width: ' . esc_attr( min( 100, $leader['percent'] ) ) . '%"></span></span></span></a>';
	} elseif ( 'pickpoll_code' === $column ) {
		$code = '[pixvote id="' . (int) $post_id . '"]';
		echo '<button type="button" class="button-link pp-copy pp-codechip" data-copy="' . esc_attr( $code ) . '" title="' . esc_attr__( 'Copy shortcode', 'pixvote' ) . '"><code>' . esc_html( $code ) . '</code> <span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Copy shortcode', 'pixvote' ) . '</span></button>';
	}
}, 10, 2 );

// Polls are not public pages: drop the "View" link and "Post published. View post" messages.
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'pickpoll' === $post->post_type ) {
		unset( $actions['view'], $actions['inline hide-if-no-js'] );
		if ( 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			$results = array( 'pickpoll_results' => '<a href="' . esc_url( pickpoll_results_url( $post->ID ) ) . '">' . esc_html__( 'Results', 'pixvote' ) . '</a>' );
			$actions = array_slice( $actions, 0, 1, true ) + $results + array_slice( $actions, 1, null, true );
		}
	}
	return $actions;
}, 10, 2 );

add_filter( 'post_updated_messages', function ( $messages ) {
	$saved                = __( 'Poll saved.', 'pixvote' );
	$messages['pickpoll'] = array_fill( 0, 11, $saved );
	$messages['pickpoll'][6] = __( 'Poll published. Add it to a page with the Pixvote block or the shortcode.', 'pixvote' );
	return $messages;
} );
