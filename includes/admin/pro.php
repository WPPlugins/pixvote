<?php
/**
 * Pointing to Pixvote Pro, the separate paid add-on: a menu entry with its page, a link in the plugin list
 * and a box on the overview page that can be dismissed for good. Only links, and nothing at all once Pro is active.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Address of the page where Pixvote Pro can be bought: PICKPOLL_PRO_URL in pixvote.php,
 * or the pickpoll_pro_url filter. While it is empty, nothing about Pro is shown.
 */
function pickpoll_pro_url() {
	$url = defined( 'PICKPOLL_PRO_URL' ) ? (string) PICKPOLL_PRO_URL : '';
	return esc_url_raw( (string) apply_filters( 'pickpoll_pro_url', $url ) );
}

/** Whether to offer the upgrade: Pro is on sale and not active on this site yet. */
function pickpoll_offers_pro() {
	return '' !== pickpoll_pro_url() && ! pickpoll_has_pro();
}

/** True once the separate Pixvote Pro add-on is active; it answers through this filter. */
function pickpoll_has_pro() {
	return (bool) apply_filters( 'pickpoll_has_pro', false );
}

function pickpoll_pro_page_url() {
	return admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-pro' );
}

/* ---------- Menu entry and page ---------- */

// After the other entries, so it comes last.
add_action( 'admin_menu', function () {
	if ( ! pickpoll_offers_pro() ) {
		return;
	}
	add_submenu_page(
		'edit.php?post_type=pickpoll',
		__( 'Pixvote Pro', 'pixvote' ),
		'<span class="pp-menu-pro">' . esc_html__( 'Upgrade to Pro', 'pixvote' ) . '</span>',
		'manage_options',
		'pickpoll-pro',
		'pickpoll_page_pro'
	);
}, 11 );

/** What Pro adds: icon, title, text. */
function pickpoll_pro_features() {
	return array(
		array( 'art', __( 'Four more designs', 'pixvote' ), __( 'Vivid, Minimal, Poster and List, next to Classic and Dark.', 'pixvote' ) ),
		array( 'shield', __( 'Vote protection', 'pixvote' ), __( 'Confirm votes by e-mail, open a poll to members only, or keep bots out with Cloudflare Turnstile.', 'pixvote' ) ),
		array( 'sort', __( 'Ranked voting', 'pixvote' ), __( 'Voters put their picks in order, and every place earns points.', 'pixvote' ) ),
		array( 'translation', __( 'Polls in several languages', 'pixvote' ), __( 'Write the texts of a poll in each language; all of them share the same votes.', 'pixvote' ) ),
		array( 'visibility', __( 'Warnings about suspicious voting', 'pixvote' ), __( 'Get an e-mail when many votes come from one connection or one option suddenly takes off.', 'pixvote' ) ),
		array( 'chart-bar', __( 'Voters over time', 'pixvote' ), __( 'A chart by day, week or month, for each poll and for all of them.', 'pixvote' ) ),
	);
}

function pickpoll_page_pro() {
	?>
	<div class="wrap pp-wrap">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Pixvote Pro', 'pixvote' ); ?></h1>
		<section class="pp-pro">
			<span class="pp-pro-badge"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> Pro</span>
			<h2><?php esc_html_e( 'Take your polls further with Pixvote Pro', 'pixvote' ); ?></h2>
			<p><?php esc_html_e( 'Advanced tools for bigger polls, in a single upgrade. Everything you use today stays free.', 'pixvote' ); ?></p>
			<ul class="pp-pro-list">
				<?php foreach ( pickpoll_pro_features() as $feature ) : ?>
					<li>
						<span class="dashicons dashicons-<?php echo esc_attr( $feature[0] ); ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $feature[1] ); ?></strong>
						<span><?php echo esc_html( $feature[2] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<a class="pp-pro-btn" href="<?php echo esc_url( pickpoll_pro_url() ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> <?php esc_html_e( 'Upgrade to Pro', 'pixvote' ); ?></a>
			<p class="pp-pro-foot"><?php esc_html_e( 'Yearly license. The button opens the checkout of our reseller Freemius in a new tab, where you see the price. Pro is a separate plugin that you install next to this one.', 'pixvote' ); ?></p>
		</section>
	</div>
	<?php
}

/* ---------- Plugins screen: a link in Pixvote's own row ---------- */

add_filter( 'plugin_action_links_' . plugin_basename( PICKPOLL_FILE ), function ( $links ) {
	if ( pickpoll_offers_pro() && current_user_can( 'manage_options' ) ) {
		$links['pickpoll_pro'] = '<a href="' . esc_url( pickpoll_pro_page_url() ) . '"><strong>' . esc_html__( 'Upgrade to Pro', 'pixvote' ) . '</strong></a>';
	}
	return $links;
} );

/* ---------- The box on the overview page ---------- */

/** Shown until this user dismisses it; it does not come back. */
function pickpoll_shows_pro_box() {
	return pickpoll_offers_pro() && current_user_can( 'manage_options' ) && ! get_user_meta( get_current_user_id(), 'pickpoll_pro_box_hidden', true );
}

function pickpoll_pro_box() {
	if ( ! pickpoll_shows_pro_box() ) {
		return;
	}
	?>
	<aside class="pp-pro-box" aria-label="<?php esc_attr_e( 'Pixvote Pro', 'pixvote' ); ?>">
		<span class="pp-pro-badge"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> Pro</span>
		<p><?php esc_html_e( 'More designs, vote protection, ranked voting and polls in several languages.', 'pixvote' ); ?></p>
		<a class="pp-pro-box-more" href="<?php echo esc_url( pickpoll_pro_page_url() ); ?>"><?php esc_html_e( 'See what Pro adds', 'pixvote' ); ?></a>
		<a class="pp-pro-box-hide" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pickpoll_hide_pro_box' ), 'pickpoll_hide_pro_box' ) ); ?>"><?php esc_html_e( 'Do not show again', 'pixvote' ); ?></a>
	</aside>
	<?php
}

add_action( 'admin_post_pickpoll_hide_pro_box', function () {
	check_admin_referer( 'pickpoll_hide_pro_box' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'pixvote' ), '', array( 'response' => 403 ) );
	}
	update_user_meta( get_current_user_id(), 'pickpoll_pro_box_hidden', 1 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-overview' ) );
	exit;
} );
