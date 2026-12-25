<?php
/**
 * The results page of a poll, and starting a new round.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Options ranked by votes, most first; ties share a place. */
function pickpoll_results_rows( $results ) {
	$items = $results['items'];
	$max   = 0;
	foreach ( $items as $item ) {
		$max = max( $max, $item['votes'] );
	}
	// Most votes first; ties keep the order of the poll.
	usort( $items, function ( $a, $b ) {
		return $b['votes'] - $a['votes'];
	} );
	?>
	<div class="pickpoll-results">
		<?php
		$place = 0;
		$last  = null;
		foreach ( $items as $item ) :
			if ( $item['votes'] !== $last ) {
				$place++;
				$last = $item['votes'];
			}
			?>
			<div class="pickpoll-row<?php echo ( $max > 0 && $item['votes'] === $max ) ? ' is-leader' : ''; ?>">
				<span class="pickpoll-place"><?php echo $max > 0 ? esc_html( number_format_i18n( $place ) ) : '–'; ?></span>
				<div class="pickpoll-thumb">
					<?php if ( $item['image'] ) : ?><img src="<?php echo esc_url( $item['image'] ); ?>" alt=""><?php else : echo pickpoll_letter( $item['label'] ); endif; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="pickpoll-row-main">
					<div class="pickpoll-row-top">
						<strong><?php echo esc_html( $item['label'] ); ?></strong>
						<span>
							<?php
							echo esc_html( pickpoll_count_text( $item['votes'], $results ) );
							?>
							· <b><bdi><?php echo esc_html( number_format_i18n( $item['percent'], 1 ) ); ?>%</bdi></b>
						</span>
					</div>
					<?php if ( $max > 0 && $item['votes'] < $max ) : ?>
						<small class="pickpoll-gap">
							<?php
							echo esc_html( pickpoll_count_text( $max - $item['votes'], $results, 'behind' ) );
							?>
						</small>
					<?php endif; ?>
					<div class="pickpoll-meter"><span style="width: <?php echo esc_attr( min( 100, $item['percent'] ) ); ?>%"></span></div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Results page of one poll: key numbers, ranking, daily chart, export and reset.
 */
function pickpoll_page_results() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
	$poll_id = isset( $_GET['poll'] ) ? absint( $_GET['poll'] ) : 0;
	$poll    = $poll_id ? pickpoll_get_poll( $poll_id ) : null;
	if ( ! $poll || ! current_user_can( 'edit_post', $poll_id ) ) {
		echo '<div class="wrap pp-wrap"><div class="pp-empty"><h2>' . esc_html__( 'This poll could not be found.', 'pixvote' ) . '</h2><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=pickpoll' ) ) . '">' . esc_html__( 'All polls', 'pixvote' ) . '</a></div></div>';
		return;
	}

	$results = pickpoll_results( $poll, true );
	$series  = pickpoll_daily_votes( $poll, 14 );
	$values  = array_values( $series );
	$today   = end( $values );
	$last7   = array_sum( array_slice( $values, 7 ) );
	$prev7   = array_sum( array_slice( $values, 0, 7 ) );
	$leader  = pickpoll_leader( $results );
	list( $pill_class, $pill_label ) = pickpoll_status_pill( $poll );
	list( $is_open )                 = pickpoll_open_state( $poll );
	/* translators: %d: poll ID */
	$title  = '' !== $poll['title'] ? $poll['title'] : sprintf( __( 'Poll #%d', 'pixvote' ), $poll_id );
	$view   = pickpoll_view_url( $poll_id );

	// Options by votes, for the podium and the gap between first and second.
	$ranked = $results['items'];
	usort( $ranked, function ( $a, $b ) {
		return $b['votes'] - $a['votes'];
	} );
	$margin = count( $ranked ) > 1 ? $ranked[0]['votes'] - $ranked[1]['votes'] : 0;
	$podium = $results['total'] > 0 ? array_slice( $ranked, 0, 3 ) : array();

	$peak     = $values ? max( $values ) : 0;
	$peak_day = $peak ? array_search( $peak, $series, true ) : '';

	/* translators: %s: number of options */
	$meta = array( sprintf( _n( '%s option', '%s options', count( $results['items'] ), 'pixvote' ), number_format_i18n( count( $results['items'] ) ) ) );
	if ( $poll['round'] > 1 ) {
		/* translators: %d: round number */
		$meta[] = sprintf( __( 'Round %d', 'pixvote' ), $poll['round'] );
	}
	$end = pickpoll_end_timestamp( $poll );
	if ( $end ) {
		$when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end );
		/* translators: %s: date and time */
		$meta[] = $end > time() ? sprintf( __( 'Open until %s', 'pixvote' ), $when ) : sprintf( __( 'Ended on %s', 'pixvote' ), $when );
	}
	$export = wp_nonce_url( admin_url( 'admin-post.php?action=pickpoll_export&poll=' . $poll_id ), 'pickpoll_export_' . $poll_id );
	$reset  = wp_nonce_url( admin_url( 'admin-post.php?action=pickpoll_reset&poll=' . $poll_id ), 'pickpoll_reset_' . $poll_id );
	?>
	<div class="wrap pp-wrap pp-results-page">
		<a class="pp-back" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll' ) ); ?>">← <?php esc_html_e( 'All polls', 'pixvote' ); ?></a>

		<header class="pp-rhero">
			<div class="pp-rhero-main">
				<p class="pp-rhero-kicker">
					<span><?php esc_html_e( 'Results', 'pixvote' ); ?></span>
					<span class="pickpoll-pill <?php echo esc_attr( $pill_class ); ?>"><?php echo esc_html( $pill_label ); ?></span>
				</p>
				<h1><?php echo esc_html( $title ); ?></h1>
				<p class="pp-rhero-meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
				<p class="pp-rhero-total">
					<strong data-count="<?php echo esc_attr( $results['total'] ); ?>"><?php echo esc_html( number_format_i18n( $results['total'] ) ); ?></strong>
					<span><?php echo esc_html( _n( 'voter', 'voters', $results['total'], 'pixvote' ) ); ?></span>
				</p>
				<div class="pp-rhero-actions">
					<a class="pp-btn pp-btn-light" href="<?php echo esc_url( $export ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download CSV', 'pixvote' ); ?></a>
					<a class="pp-btn pp-btn-glass" href="<?php echo esc_url( get_edit_post_link( $poll_id ) ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span> <?php esc_html_e( 'Edit', 'pixvote' ); ?></a>
					<?php if ( $view ) : ?>
						<a class="pp-btn pp-btn-glass" href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span> <?php esc_html_e( 'View', 'pixvote' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( $leader ) : ?>
				<div class="pp-rhero-lead">
					<span class="pp-rhero-crown"><span class="dashicons dashicons-awards" aria-hidden="true"></span> <?php echo esc_html( $is_open ? __( 'Leading', 'pixvote' ) : __( 'Winner', 'pixvote' ) ); ?></span>
					<?php if ( $leader['image'] ) : ?>
						<img src="<?php echo esc_url( $leader['image'] ); ?>" alt="">
					<?php else : ?>
						<?php echo pickpoll_letter( $leader['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
					<?php endif; ?>
					<div class="pp-rhero-lead-body">
						<strong><?php echo esc_html( $leader['label'] ); ?></strong>
						<span>
							<b><bdi><?php echo esc_html( number_format_i18n( $leader['percent'], 1 ) ); ?>%</bdi></b>
							<?php
							echo esc_html( pickpoll_count_text( $leader['votes'], $results ) );
							?>
						</span>
					</div>
				</div>
			<?php endif; ?>
		</header>

		<div class="pp-kpis pp-kpis-icons">
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-calendar-alt" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Today', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( $today ); ?>"><?php echo esc_html( number_format_i18n( $today ) ); ?></strong>
				<span class="pp-kpi-s"><?php echo esc_html( wp_date( get_option( 'date_format' ) ) ); ?></span>
			</div>
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-chart-line" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Last 7 days', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( $last7 ); ?>"><?php echo esc_html( number_format_i18n( $last7 ) ); ?></strong>
				<span class="pp-kpi-s">
					<?php
					if ( $last7 > $prev7 ) {
						echo '<span class="pp-trend" aria-hidden="true">▲</span> ';
					} elseif ( $last7 < $prev7 ) {
						echo '<span class="pp-trend" aria-hidden="true">▼</span> ';
					}
					/* translators: %s: number of voters in the seven days before */
					echo esc_html( sprintf( __( '%s in the 7 days before', 'pixvote' ), number_format_i18n( $prev7 ) ) );
					?>
				</span>
			</div>
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-star-filled" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Busiest day', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( $peak ); ?>"><?php echo esc_html( number_format_i18n( $peak ) ); ?></strong>
				<span class="pp-kpi-s"><?php echo $peak ? esc_html( mysql2date( get_option( 'date_format' ), $peak_day ) ) : esc_html__( 'No votes yet.', 'pixvote' ); ?></span>
			</div>
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-leftright" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Lead', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( $margin ); ?>"><?php echo esc_html( number_format_i18n( $margin ) ); ?></strong>
				<span class="pp-kpi-s"><?php echo isset( $results['unit'] ) && 'points' === $results['unit'] ? esc_html__( 'points between first and second', 'pixvote' ) : esc_html__( 'votes between first and second', 'pixvote' ); ?></span>
			</div>
		</div>

		<?php if ( count( $podium ) >= 3 ) : ?>
			<section class="pp-panel pp-podium-panel">
				<header class="pp-panel-head">
					<h2><?php esc_html_e( 'Top three', 'pixvote' ); ?></h2>
				</header>
				<div class="pp-podium">
					<?php
					foreach ( array( 1, 0, 2 ) as $index ) :
						$item = $podium[ $index ];
						?>
						<div class="pp-podium-col pp-place-<?php echo (int) ( $index + 1 ); ?>">
							<div class="pp-podium-pic">
								<?php if ( $item['image'] ) : ?><img src="<?php echo esc_url( $item['image'] ); ?>" alt=""><?php else : echo pickpoll_letter( $item['label'] ); endif; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<strong class="pp-podium-name"><?php echo esc_html( $item['label'] ); ?></strong>
							<span class="pp-podium-pct"><bdi><?php echo esc_html( number_format_i18n( $item['percent'], 1 ) ); ?>%</bdi></span>
							<div class="pp-podium-step"><b><?php echo (int) ( $index + 1 ); ?></b></div>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		/**
		 * Other ways to look at the same results, shown as tabs beside the ranking.
		 *
		 * @param array $views   key => array( 'label' => tab title, 'html' => markup, escaped by whoever builds it ).
		 * @param array $poll    The poll.
		 * @param array $results Its pickpoll_results() answer, removed options included.
		 */
		$views = array();
		foreach ( (array) apply_filters( 'pickpoll_results_views', array(), $poll, $results ) as $key => $view ) {
			if ( is_array( $view ) && ! empty( $view['label'] ) && ! empty( $view['html'] ) ) {
				$views[ sanitize_key( $key ) ] = $view;
			}
		}
		?>
		<section class="pp-panel<?php echo $views ? ' pp-has-views' : ''; ?>" id="pp-ranking">
			<header class="pp-panel-head">
				<h2><?php esc_html_e( 'Ranking', 'pixvote' ); ?></h2>
				<span class="pp-panel-note">
					<?php
					/* translators: %s: number of options */
					echo esc_html( sprintf( _n( '%s option', '%s options', count( $results['items'] ), 'pixvote' ), number_format_i18n( count( $results['items'] ) ) ) );
					?>
				</span>
				<?php if ( $views ) : ?>
					<nav class="pp-views" role="tablist" aria-label="<?php esc_attr_e( 'Ranking', 'pixvote' ); ?>">
						<button type="button" role="tab" class="is-current" aria-selected="true" data-view="ranking"><?php esc_html_e( 'Ranking', 'pixvote' ); ?></button>
						<?php foreach ( $views as $key => $view ) : ?>
							<button type="button" role="tab" aria-selected="false" data-view="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $view['label'] ); ?></button>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			</header>
			<div class="pp-view" data-view="ranking">
				<?php if ( ! $results['items'] ) : ?>
					<p class="description"><?php esc_html_e( 'Add some options to start collecting votes.', 'pixvote' ); ?></p>
				<?php endif; ?>
				<?php pickpoll_results_rows( $results ); ?>
				<?php if ( isset( $results['unit'] ) && 'points' === $results['unit'] ) : ?>
					<p class="description pp-panel-foot"><?php esc_html_e( 'This poll is counted in points, so the percentages show each option\'s share of all points.', 'pixvote' ); ?></p>
				<?php elseif ( pickpoll_max_choices( $poll ) > 1 ) : ?>
					<p class="description pp-panel-foot"><?php esc_html_e( 'Visitors can pick several options, so the percentages show the share of voters who picked each one and can add up to more than 100.', 'pixvote' ); ?></p>
				<?php endif; ?>
			</div>
			<?php foreach ( $views as $key => $view ) : ?>
				<div class="pp-view" data-view="<?php echo esc_attr( $key ); ?>" hidden>
					<?php echo $view['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup printed by add-ons, escaped where they build it. ?>
				</div>
			<?php endforeach; ?>
		</section>

		<?php
		/** This hook is documented above: here for one poll, under its results. */
		do_action( 'pickpoll_votes_insights', array( $poll['id'] => $poll['round'] ), 'poll' );
		?>

		<section class="pp-panel pp-danger">
			<div>
				<h2><?php esc_html_e( 'Start a new round', 'pixvote' ); ?></h2>
				<p><?php esc_html_e( 'Sets every count back to zero and lets everyone vote again. Earlier votes are not deleted: they stay in the CSV export.', 'pixvote' ); ?></p>
			</div>
			<a class="pp-btn pp-btn-danger pickpoll-reset" href="<?php echo esc_url( $reset ); ?>"><?php esc_html_e( 'Reset votes', 'pixvote' ); ?></a>
		</section>
	</div>
	<?php
}

/* ---------- Reset (starts a new round) ---------- */

add_action( 'admin_post_pickpoll_reset', function () {
	// The nonce is tied to the poll id, so the id is read first and verified on the next line.
	$poll_id = isset( $_GET['poll'] ) ? absint( $_GET['poll'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	check_admin_referer( 'pickpoll_reset_' . $poll_id );
	$poll = pickpoll_get_poll( $poll_id );
	if ( ! $poll || ! current_user_can( 'edit_post', $poll_id ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'pixvote' ) );
	}
	update_post_meta( $poll_id, '_pickpoll_round', $poll['round'] + 1 );
	wp_safe_redirect( add_query_arg( 'pickpoll_msg', 'reset', pickpoll_results_url( $poll_id ) ) );
	exit;
} );

add_action( 'admin_notices', function () {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	if ( isset( $_GET['pickpoll_msg'] ) && 'reset' === $_GET['pickpoll_msg'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Votes were reset. A new round has started and everyone can vote again.', 'pixvote' ) . '</p></div>';
	}
} );
