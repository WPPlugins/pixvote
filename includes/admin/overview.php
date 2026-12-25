<?php
/**
 * The overview page.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pickpoll_page_overview() {
	$posts = get_posts( array(
		'post_type'      => 'pickpoll',
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => 1000,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	) );

	$counts = pickpoll_all_vote_counts();
	$polls  = array();
	$rounds = array();
	$open   = 0;
	$voters = 0;

	foreach ( $posts as $post ) {
		$poll = pickpoll_get_poll( $post->ID );
		if ( ! $poll || ! pickpoll_can_see_results( $poll['id'] ) ) {
			continue;
		}
		$poll['voters']        = isset( $counts[ $poll['id'] ][ $poll['round'] ] ) ? $counts[ $poll['id'] ][ $poll['round'] ] : 0;
		$rounds[ $poll['id'] ] = $poll['round'];
		$voters               += $poll['voters'];
		list( $is_open )       = pickpoll_open_state( $poll );
		$open                 += $is_open ? 1 : 0;
		$polls[]               = $poll;
	}

	$series = pickpoll_daily_votes( null, 14, $rounds );
	$values = array_values( $series );
	$today  = end( $values );
	$last7  = array_sum( array_slice( $values, 7 ) );
	$prev7  = array_sum( array_slice( $values, 0, 7 ) );
	$new    = admin_url( 'post-new.php?post_type=pickpoll' );

	$peak     = $values ? max( $values ) : 0;
	$peak_day = $peak ? array_search( $peak, $series, true ) : '';

	// Polls with the most voters first, for the spotlight and the comparison list.
	$ranked = $polls;
	usort( $ranked, function ( $a, $b ) {
		return $b['voters'] - $a['voters'];
	} );
	$top       = $ranked ? $ranked[0] : null;
	$top_image = '';
	$top_title = '';
	if ( $top ) {
		foreach ( $top['choices'] as $choice ) {
			list( $top_image ) = pickpoll_choice_images( $choice );
			if ( $top_image ) {
				break;
			}
		}
		/* translators: %d: poll ID */
		$top_title = '' !== $top['title'] ? $top['title'] : sprintf( __( 'Poll #%d', 'pixvote' ), $top['id'] );
	}
	$meta = array(
		/* translators: %s: number of polls */
		sprintf( _n( '%s poll', '%s polls', count( $polls ), 'pixvote' ), number_format_i18n( count( $polls ) ) ),
		/* translators: %s: number of polls open for voting */
		sprintf( _n( '%s open for voting', '%s open for voting', $open, 'pixvote' ), number_format_i18n( $open ) ),
		wp_date( get_option( 'date_format' ) ),
	);
	?>
	<div class="wrap pp-wrap pp-overview-page">

		<?php if ( ! $polls ) : ?>
			<div class="pp-empty">
				<div class="pp-empty-art" aria-hidden="true"><i></i><i></i><i></i></div>
				<h2><?php esc_html_e( 'Create your first image poll', 'pixvote' ); ?></h2>
				<p><?php esc_html_e( 'Upload a few images, publish, and drop the poll into any page. Visitors pick their favourite with one tap.', 'pixvote' ); ?></p>
				<a class="button button-primary button-hero" href="<?php echo esc_url( $new ); ?>"><?php esc_html_e( 'Create a poll', 'pixvote' ); ?></a>
			</div>
			<?php
			echo '</div>';
			return;
		endif;
		?>

		<header class="pp-rhero">
			<div class="pp-rhero-main">
				<p class="pp-rhero-kicker"><span><?php esc_html_e( 'Overview', 'pixvote' ); ?></span></p>
				<h1><?php esc_html_e( 'All your polls at a glance', 'pixvote' ); ?></h1>
				<p class="pp-rhero-meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
				<p class="pp-rhero-total">
					<strong data-count="<?php echo esc_attr( $voters ); ?>"><?php echo esc_html( number_format_i18n( $voters ) ); ?></strong>
					<span><?php echo esc_html( _n( 'voter', 'voters', $voters, 'pixvote' ) ); ?></span>
				</p>
				<div class="pp-rhero-actions">
					<a class="pp-btn pp-btn-light" href="<?php echo esc_url( $new ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'New poll', 'pixvote' ); ?></a>
					<a class="pp-btn pp-btn-glass" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll' ) ); ?>"><span class="dashicons dashicons-grid-view" aria-hidden="true"></span> <?php esc_html_e( 'All polls', 'pixvote' ); ?></a>
				</div>
			</div>
			<?php if ( $top && $top['voters'] > 0 ) : ?>
				<a class="pp-rhero-lead" href="<?php echo esc_url( pickpoll_results_url( $top['id'] ) ); ?>">
					<span class="pp-rhero-crown"><span class="dashicons dashicons-awards" aria-hidden="true"></span> <?php esc_html_e( 'Most voted poll', 'pixvote' ); ?></span>
					<?php if ( $top_image ) : ?>
						<img src="<?php echo esc_url( $top_image ); ?>" alt="">
					<?php endif; ?>
					<div class="pp-rhero-lead-body">
						<strong><?php echo esc_html( $top_title ); ?></strong>
						<span>
							<b><?php echo esc_html( number_format_i18n( $top['voters'] ) ); ?></b>
							<?php echo esc_html( _n( 'voter', 'voters', $top['voters'], 'pixvote' ) ); ?>
						</span>
					</div>
				</a>
			<?php endif; ?>
		</header>

		<div class="pp-kpis pp-kpis-icons">
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-chart-bar" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Polls', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( count( $polls ) ); ?>"><?php echo esc_html( number_format_i18n( count( $polls ) ) ); ?></strong>
				<span class="pp-kpi-s">
					<?php
					/* translators: %s: number of polls open for voting */
					echo esc_html( sprintf( _n( '%s open for voting', '%s open for voting', $open, 'pixvote' ), number_format_i18n( $open ) ) );
					?>
				</span>
			</div>
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-calendar-alt" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Today', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( $today ); ?>"><?php echo esc_html( number_format_i18n( $today ) ); ?></strong>
				<span class="pp-kpi-s"><?php echo esc_html( wp_date( get_option( 'date_format' ) ) ); ?></span>
			</div>
			<div class="pp-kpi">
				<span class="pp-kpi-ico dashicons dashicons-star-filled" aria-hidden="true"></span>
				<span class="pp-kpi-k"><?php esc_html_e( 'Busiest day', 'pixvote' ); ?></span>
				<strong class="pp-kpi-v" data-count="<?php echo esc_attr( $peak ); ?>"><?php echo esc_html( number_format_i18n( $peak ) ); ?></strong>
				<span class="pp-kpi-s"><?php echo $peak ? esc_html( mysql2date( get_option( 'date_format' ), $peak_day ) ) : esc_html__( 'No votes yet.', 'pixvote' ); ?></span>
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
		</div>

		<?php pickpoll_pro_box(); ?>

		<div class="pp-duo">
			<?php
			/**
			 * A place for add-ons to show more about the votes, beside the ranking on the overview page.
			 *
			 * @param array  $rounds  poll_id => round of every poll counted.
			 * @param string $context 'overview'.
			 */
			do_action( 'pickpoll_votes_insights', $rounds, 'overview' );
			?>

			<section class="pp-panel pp-league">
				<header class="pp-panel-head">
					<h2><?php esc_html_e( 'Polls by voters', 'pixvote' ); ?></h2>
				</header>
				<ol class="pp-league-list">
					<?php
					foreach ( array_slice( $ranked, 0, 6 ) as $index => $poll ) :
						/* translators: %d: poll ID */
						$name = '' !== $poll['title'] ? $poll['title'] : sprintf( __( 'Poll #%d', 'pixvote' ), $poll['id'] );
						?>
						<li>
							<a href="<?php echo esc_url( pickpoll_results_url( $poll['id'] ) ); ?>">
								<span class="pp-league-n"><?php echo (int) ( $index + 1 ); ?></span>
								<span class="pp-league-main">
									<span class="pp-league-top"><strong><?php echo esc_html( $name ); ?></strong><b><?php echo esc_html( number_format_i18n( $poll['voters'] ) ); ?></b></span>
									<span class="pickpoll-meter"><span style="width: <?php echo esc_attr( $top && $top['voters'] ? round( $poll['voters'] / $top['voters'] * 100, 1 ) : 0 ); ?>%"></span></span>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		</div>

		<header class="pp-section-head">
			<h2><?php esc_html_e( 'Latest polls', 'pixvote' ); ?></h2>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll' ) ); ?>">
				<?php
				/* translators: %s: number of polls */
				echo esc_html( sprintf( _n( 'See all %s poll', 'See all %s polls', count( $polls ), 'pixvote' ), number_format_i18n( count( $polls ) ) ) );
				?>
				→
			</a>
		</header>

		<div class="pp-cards">
			<?php
			// Only the three newest polls; the full list is one click away.
			$latest = $polls;
			usort( $latest, function ( $a, $b ) {
				return $b['id'] - $a['id'];
			} );
			$latest = array_slice( $latest, 0, 3 );
			pickpoll_prime_counts( $latest );
			pickpoll_prime_images( $latest );
			foreach ( $latest as $poll ) :
				pickpoll_poll_card( $poll );
			endforeach;
			?>

			<a class="pp-card pp-card-new" href="<?php echo esc_url( $new ); ?>">
				<span class="dashicons dashicons-plus-alt2"></span>
				<strong><?php esc_html_e( 'New poll', 'pixvote' ); ?></strong>
			</a>
		</div>
	</div>
	<?php
}
