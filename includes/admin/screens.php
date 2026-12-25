<?php
/**
 * Admin screens: assets, top bar, menu and the upgrade page.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Screens and assets ---------- */

/** True on every Pixvote admin screen (overview, list, editor). */
function pickpoll_is_admin_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'pickpoll' === $screen->post_type;
}

/**
 * The Pixvote pages live under the polls menu. Opened through the bare admin.php address
 * they would load without their styles, so send such visits to the right address.
 */
add_action( 'admin_init', function () {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'admin.php' !== $pagenow || ! in_array( $page, array( 'pickpoll-overview', 'pickpoll-results', 'pickpoll-settings', 'pickpoll-pro' ), true ) ) {
		return;
	}
	$args = array(
		'post_type' => 'pickpoll',
		'page'      => $page,
	);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['poll'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args['poll'] = absint( $_GET['poll'] );
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
	exit;
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! pickpoll_is_admin_screen() ) {
		return;
	}
	$editor = in_array( $hook, array( 'post.php', 'post-new.php' ), true );
	$picker = $editor || 'pickpoll_page_pickpoll-settings' === $hook;

	wp_enqueue_style( 'pickpoll-admin', PICKPOLL_URL . 'assets/admin.css', array( 'wp-color-picker' ), pickpoll_asset_version( 'assets/admin.css' ) );

	if ( $editor ) {
		wp_enqueue_media();
	}
	wp_enqueue_script(
		'pickpoll-admin',
		PICKPOLL_URL . 'assets/admin.js',
		$editor ? array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ) : ( $picker ? array( 'jquery', 'wp-color-picker' ) : array( 'jquery' ) ),
		pickpoll_asset_version( 'assets/admin.js' ),
		true
	);
	wp_localize_script( 'pickpoll-admin', 'PickPollAdmin', array(
		'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
		'previewNonce' => wp_create_nonce( 'pickpoll_preview' ),
		'mediaTitle'   => __( 'Choose an image', 'pixvote' ),
		'mediaButton'  => __( 'Use this image', 'pixvote' ),
		'minOptions'   => __( 'A poll needs at least two options.', 'pixvote' ),
		'confirmRestore' => __( 'All settings on this page go back to the original values. Continue?', 'pixvote' ),
		'confirmReset' => __( 'All votes will be reset and everyone will be able to vote again. Earlier votes stay in the CSV export. Continue?', 'pixvote' ),
		'copied'       => __( 'Copied', 'pixvote' ),
		'previewError' => __( 'The preview could not be loaded.', 'pixvote' ),
	) );
} );

/* ---------- Branded top bar ---------- */

function pickpoll_logo() {
	return '<svg viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#fff" fill-opacity=".16"/><rect x="7" y="8" width="8" height="8" rx="2.5" fill="#fff"/><rect x="17" y="8" width="8" height="8" rx="2.5" fill="#fff" fill-opacity=".55"/><rect x="7" y="18" width="8" height="6" rx="2.5" fill="#fff" fill-opacity=".55"/><path d="m18.2 21 2.2 2.2 4-4.4" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/**
 * The poll editor always uses two columns: WordPress' own "Layout" choice in
 * Screen Options is removed, because it is easily confused with the poll's
 * column setting in the Design box.
 */
add_action( 'admin_head', function () {
	$screen = get_current_screen();
	if ( $screen && 'pickpoll' === $screen->id ) {
		$screen->remove_option( 'layout_columns' );
	}
} );

add_action( 'in_admin_header', function () {
	if ( ! pickpoll_is_admin_screen() ) {
		return;
	}
	$screen   = get_current_screen();
	$overview = 'pickpoll_page_pickpoll-overview' === $screen->id;
	$list     = 'edit-pickpoll' === $screen->id;
	$settings = 'pickpoll_page_pickpoll-settings' === $screen->id;
	$pro      = 'pickpoll_page_pickpoll-pro' === $screen->id;
	?>
	<div class="pp-top">
		<a class="pp-top-brand" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-overview' ) ); ?>">
			<?php echo pickpoll_logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<span class="pp-top-name">Pixvote <small><?php esc_html_e( 'Image polls', 'pixvote' ); ?></small></span>
		</a>
		<nav class="pp-top-nav" aria-label="Pixvote">
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-overview' ) ); ?>" <?php echo $overview ? 'class="is-current" aria-current="page"' : ''; ?>><?php esc_html_e( 'Overview', 'pixvote' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll' ) ); ?>" <?php echo $list ? 'class="is-current" aria-current="page"' : ''; ?>><?php esc_html_e( 'All polls', 'pixvote' ); ?></a>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-settings' ) ); ?>" <?php echo $settings ? 'class="is-current" aria-current="page"' : ''; ?>><?php esc_html_e( 'Settings', 'pixvote' ); ?></a>
			<?php endif; ?>
			<?php if ( current_user_can( 'manage_options' ) && pickpoll_offers_pro() ) : ?>
				<a class="pp-top-pro<?php echo $pro ? ' is-current' : ''; ?>" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-pro' ) ); ?>" <?php echo $pro ? 'aria-current="page"' : ''; ?>><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> <span class="pp-top-pro-text"><?php esc_html_e( 'Upgrade to Pro', 'pixvote' ); ?></span></a>
			<?php endif; ?>
		</nav>
		<?php if ( current_user_can( 'edit_posts' ) ) : ?>
			<a class="pp-top-cta" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pickpoll' ) ); ?>"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'New poll', 'pixvote' ); ?></a>
		<?php endif; ?>
	</div>
	<?php
} );

/* ---------- Overview page ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=pickpoll',
		__( 'Pixvote overview', 'pixvote' ),
		__( 'Overview', 'pixvote' ),
		'edit_posts',
		'pickpoll-overview',
		'pickpoll_page_overview',
		0
	);
	// One page per poll, reached from the cards, the list and the editor.
	add_submenu_page(
		'edit.php?post_type=pickpoll',
		__( 'Poll results', 'pixvote' ),
		__( 'Results', 'pixvote' ),
		'edit_posts',
		'pickpoll-results',
		'pickpoll_page_results'
	);
	add_submenu_page(
		'edit.php?post_type=pickpoll',
		__( 'Pixvote settings', 'pixvote' ),
		__( 'Settings', 'pixvote' ),
		'manage_options',
		'pickpoll-settings',
		'pickpoll_page_settings'
	);
	if ( pickpoll_offers_pro() ) {
		add_submenu_page(
			'edit.php?post_type=pickpoll',
			__( 'Pixvote Pro', 'pixvote' ),
			'<span class="pp-menu-pro">' . esc_html__( 'Upgrade to Pro', 'pixvote' ) . '</span>',
			'manage_options',
			'pickpoll-pro',
			'pickpoll_page_pro'
		);
	}
} );

/**
 * Address of the page where Pixvote Pro can be bought. Empty until Pro is on sale:
 * the "Upgrade to Pro" button and page stay hidden while it is. Set it by defining
 * PICKPOLL_PRO_URL in pixvote.php, or through the pickpoll_pro_url filter.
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

/**
 * The Pro page. Its content is still to be filled in. The button leads to the
 * address given by the pickpoll_pro_url filter (the upgrade page).
 */
function pickpoll_page_pro() {
	$url = pickpoll_pro_url();
	?>
	<div class="wrap pp-wrap">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Pixvote Pro', 'pixvote' ); ?></h1>
		<section class="pp-pro">
			<span class="pp-pro-badge"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> Pro</span>
			<h2><?php esc_html_e( 'Take your polls further with Pixvote Pro', 'pixvote' ); ?></h2>
			<p><?php esc_html_e( 'Advanced tools for bigger polls, in a single upgrade. Everything you use today stays free.', 'pixvote' ); ?></p>
			<a class="pp-pro-btn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> <?php esc_html_e( 'Upgrade to Pro', 'pixvote' ); ?></a>
		</section>
	</div>
	<?php
}

// The results page needs a poll, so it has no menu entry of its own; "All polls" stays highlighted.
add_action( 'admin_head', function () {
	remove_submenu_page( 'edit.php?post_type=pickpoll', 'pickpoll-results' );
} );

add_filter( 'submenu_file', function ( $submenu_file ) {
	$screen = get_current_screen();
	return $screen && 'pickpoll_page_pickpoll-results' === $screen->id ? 'edit.php?post_type=pickpoll' : $submenu_file;
} );
