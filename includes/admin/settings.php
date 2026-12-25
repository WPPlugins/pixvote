<?php
/**
 * The settings page: starting values, privacy text, languages and the CSV columns.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Settings page: starting values for new polls ---------- */

function pickpoll_page_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$d       = pickpoll_site_defaults();
	$factory = pickpoll_defaults();
	$custom  = 0;
	foreach ( pickpoll_site_default_keys() as $key ) {
		if ( (string) $d[ $key ] !== (string) $factory[ $key ] ) {
			$custom++;
		}
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$msg = isset( $_GET['pickpoll_msg'] ) ? sanitize_key( wp_unslash( $_GET['pickpoll_msg'] ) ) : '';
	?>
	<div class="wrap pp-wrap pp-settings-page">
		<?php if ( 'saved' === $msg ) : ?>
			<div class="pp-flash" role="status"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Settings saved. New polls will start with these choices.', 'pixvote' ); ?></div>
		<?php elseif ( 'restored' === $msg ) : ?>
			<div class="pp-flash" role="status"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'The original settings are back.', 'pixvote' ); ?></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pp-settings-form">
			<input type="hidden" name="action" value="pickpoll_save_defaults">
			<?php wp_nonce_field( 'pickpoll_save_defaults' ); ?>

			<?php
			// Panels of add-ons (they save their fields on the pickpoll_save_settings action) get a tab of their own.
			ob_start();
			/**
			 * A place for add-ons to add their own panels to the settings page, inside its form.
			 * They save their fields on the pickpoll_save_settings action.
			 */
			do_action( 'pickpoll_settings_sections' );
			$more = trim( (string) ob_get_clean() );
			$tabs = array( 'look' => array( 'admin-appearance', __( 'New polls', 'pixvote' ) ) );
			if ( '' !== $more ) {
				/**
				 * The title of the tab that holds the panels of add-ons.
				 *
				 * @param string $title The tab title.
				 */
				$tabs['more'] = array( 'admin-generic', (string) apply_filters( 'pickpoll_settings_more_title', __( 'More settings', 'pixvote' ) ) );
			}
			$tabs['info'] = array( 'info-outline', __( 'Good to know', 'pixvote' ) );
			?>
			<nav class="pp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings', 'pixvote' ); ?>">
				<?php foreach ( $tabs as $tab => $item ) : ?>
					<button type="button" class="pp-tab<?php echo 'look' === $tab ? ' is-current' : ''; ?>" role="tab" data-tab="<?php echo esc_attr( $tab ); ?>" aria-selected="<?php echo 'look' === $tab ? 'true' : 'false'; ?>"><span class="dashicons dashicons-<?php echo esc_attr( $item[0] ); ?>" aria-hidden="true"></span> <?php echo esc_html( $item[1] ); ?></button>
				<?php endforeach; ?>
			</nav>

			<div class="pp-tabpane" data-tab="look" role="tabpanel">
			<header class="pp-rhero">
				<div class="pp-rhero-main">
					<p class="pp-rhero-kicker"><span><?php esc_html_e( 'Settings', 'pixvote' ); ?></span></p>
					<h1><?php esc_html_e( 'How should a new poll start?', 'pixvote' ); ?></h1>
					<p class="pp-rhero-meta pp-rhero-text"><?php esc_html_e( 'Choose your look once. Every new poll opens with these choices already made, and you can still change them poll by poll. Polls you already created stay as they are.', 'pixvote' ); ?></p>
					<p class="pp-rhero-meta">
						<?php
						if ( $custom ) {
							/* translators: %s: number of settings */
							echo esc_html( sprintf( _n( '%s setting differs from the original', '%s settings differ from the original', $custom, 'pixvote' ), number_format_i18n( $custom ) ) );
						} else {
							esc_html_e( 'You are using the original settings.', 'pixvote' );
						}
						?>
					</p>
					<div class="pp-rhero-actions">
						<button type="submit" class="pp-btn pp-btn-light"><span class="dashicons dashicons-saved" aria-hidden="true"></span> <?php esc_html_e( 'Save settings', 'pixvote' ); ?></button>
						<a class="pp-btn pp-btn-glass" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pickpoll' ) ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'New poll', 'pixvote' ); ?></a>
					</div>
				</div>

				<div class="pp-rhero-lead pp-mock-wrap" aria-hidden="true">
					<span class="pp-rhero-crown"><span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Preview', 'pixvote' ); ?></span>
					<div class="pp-mock" data-style="<?php echo esc_attr( $d['style'] ); ?>" data-cols="<?php echo (int) $d['columns']; ?>" data-shape="<?php echo esc_attr( $d['image_shape'] ); ?>" style="--mock-accent: <?php echo esc_attr( $d['accent'] ); ?>">
						<span class="pp-mock-title"></span>
						<span class="pp-mock-grid">
							<?php for ( $i = 0; $i < 4; $i++ ) : ?>
								<span class="pp-mock-card"><i></i><b></b></span>
							<?php endfor; ?>
						</span>
						<span class="pp-mock-btn"></span>
					</div>
				</div>
			</header>

			<div class="pp-set-grid">
				<section class="pp-panel pp-set">
					<?php pickpoll_group_title( 'art', __( 'Style', 'pixvote' ) ); ?>
					<p class="pp-set-lead"><?php esc_html_e( 'The overall look of the poll on your pages.', 'pixvote' ); ?></p>
					<?php pickpoll_style_picker( $d['style'] ); ?>
					<div class="pp-field pp-field-row">
						<label class="pp-label" for="pickpoll-accent"><?php esc_html_e( 'Accent color', 'pixvote' ); ?></label>
						<input type="text" id="pickpoll-accent" name="pickpoll[accent]" value="<?php echo esc_attr( $d['accent'] ); ?>" class="pickpoll-color" data-default-color="#1673c9">
						<p class="pp-help"><?php esc_html_e( 'Used for buttons, the selected option and the result bars. Your brand color works well here.', 'pixvote' ); ?></p>
					</div>
				</section>

				<section class="pp-panel pp-set">
					<?php pickpoll_group_title( 'grid-view', __( 'Layout', 'pixvote' ) ); ?>
					<p class="pp-set-lead"><?php esc_html_e( 'How the options are arranged.', 'pixvote' ); ?></p>
					<div class="pp-field">
						<span class="pp-label"><?php esc_html_e( 'Columns', 'pixvote' ); ?></span>
						<?php pickpoll_choice_group( 'columns', (int) $d['columns'], array( 2 => '2', 3 => '3', 4 => '4' ) ); ?>
					</div>
					<div class="pp-field">
						<span class="pp-label"><?php esc_html_e( 'Card shape', 'pixvote' ); ?></span>
						<?php
						pickpoll_choice_group( 'image_shape', $d['image_shape'], array(
							'landscape' => __( 'Wide', 'pixvote' ),
							'square'    => __( 'Square', 'pixvote' ),
							'portrait'  => __( 'Tall', 'pixvote' ),
						) );
						?>
					</div>
					<div class="pp-field">
						<span class="pp-label"><?php esc_html_e( 'Image display', 'pixvote' ); ?></span>
						<?php
						pickpoll_choice_group( 'image_fit', $d['image_fit'], array(
							'cover'   => array( __( 'Fill', 'pixvote' ), __( 'Covers the whole card; edges that do not fit are cut off', 'pixvote' ) ),
							'contain' => array( __( 'Fit', 'pixvote' ), __( 'Shows the whole image; empty space may remain around it', 'pixvote' ) ),
						), 'card' );
						?>
					</div>
					<div class="pp-field">
						<span class="pp-label"><?php esc_html_e( 'Thank-you box', 'pixvote' ); ?></span>
						<?php
						pickpoll_choice_group( 'thanks_style', $d['thanks_style'], array(
							'bold' => array( __( 'Bold', 'pixvote' ), __( 'A colourful green box with a lively tick', 'pixvote' ) ),
							'soft' => array( __( 'Soft', 'pixvote' ), __( 'A calm, pale box that blends into the page', 'pixvote' ) ),
						), 'card' );
						?>
						<p class="pp-help"><?php esc_html_e( 'The box visitors see right after voting.', 'pixvote' ); ?></p>
					</div>
				</section>

				<section class="pp-panel pp-set">
					<?php pickpoll_group_title( 'chart-bar', __( 'Results', 'pixvote' ) ); ?>
					<p class="pp-set-lead"><?php esc_html_e( 'What visitors see after they vote.', 'pixvote' ); ?></p>
					<?php
					pickpoll_choice_group( 'results_mode', $d['results_mode'], array(
						'after_vote' => array( __( 'Visible', 'pixvote' ), __( 'Show to visitors right after they vote', 'pixvote' ) ),
						'admin_only' => array( __( 'Hidden', 'pixvote' ), __( 'Keep hidden (admin only)', 'pixvote' ) ),
					), 'card' );
					?>
					<div class="pp-field">
						<span class="pp-label"><?php esc_html_e( 'Order of results', 'pixvote' ); ?></span>
						<?php
						pickpoll_choice_group( 'results_order', $d['results_order'], array(
							'keep' => array( __( 'My order', 'pixvote' ), __( 'In the order I added the options', 'pixvote' ) ),
							'rank' => array( __( 'Ranking', 'pixvote' ), __( 'Most votes first, with place numbers', 'pixvote' ) ),
						), 'card' );
						?>
					</div>
				</section>

				<section class="pp-panel pp-set">
					<?php pickpoll_group_title( 'star-filled', __( 'Extras', 'pixvote' ) ); ?>
					<p class="pp-set-lead"><?php esc_html_e( 'Small touches you can switch on or off.', 'pixvote' ); ?></p>
					<?php
					pickpoll_switch( 'show_title', $d['show_title'], __( 'Show the poll title', 'pixvote' ) );
					pickpoll_switch( 'countdown', $d['countdown'], __( 'Countdown to the end date', 'pixvote' ) );
					pickpoll_switch( 'confetti', $d['confetti'], __( 'Confetti after voting', 'pixvote' ) );
					pickpoll_switch( 'share', $d['share'], __( 'Share buttons', 'pixvote' ), __( 'After voting, visitors can invite others through WhatsApp, X, Facebook, Instagram or a copied link.', 'pixvote' ) );
					?>
				</section>

			</div>
			</div>

			<?php if ( '' !== $more ) : ?>
				<div class="pp-tabpane" data-tab="more" role="tabpanel">
					<div class="pp-set-grid pp-set-wide">
						<?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup printed by add-ons, escaped where they build it. ?>
					</div>
				</div>
			<?php endif; ?>

			<div class="pp-tabpane" data-tab="info" role="tabpanel">
				<div class="pp-set-grid pp-set-wide">
					<?php pickpoll_privacy_panel(); ?>
					<?php pickpoll_language_panel(); ?>
					<?php pickpoll_export_panel(); ?>
				</div>
			</div>

			<div class="pp-savebar">
				<button type="submit" class="pp-btn pp-btn-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span> <?php esc_html_e( 'Save settings', 'pixvote' ); ?></button>
				<button type="submit" name="pickpoll_restore" value="1" class="pp-btn pickpoll-restore"><?php esc_html_e( 'Restore the original settings', 'pixvote' ); ?></button>
			</div>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_pickpoll_save_defaults', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'pixvote' ) );
	}
	check_admin_referer( 'pickpoll_save_defaults' );

	if ( ! empty( $_POST['pickpoll_restore'] ) ) {
		delete_option( 'pickpoll_site_defaults' );
		$msg = 'restored';
	} else {
		update_option( 'pickpoll_site_defaults', array_intersect_key( pickpoll_sanitize_form(), array_flip( pickpoll_site_default_keys() ) ), false );
		$msg = 'saved';
	}

	/**
	 * Fires when the settings page is saved, after the permission and nonce checks.
	 *
	 * @param bool $restore True when "Restore the original settings" was pressed.
	 */
	do_action( 'pickpoll_save_settings', 'restored' === $msg );

	wp_safe_redirect( admin_url( 'edit.php?post_type=pickpoll&page=pickpoll-settings&pickpoll_msg=' . $msg ) );
	exit;
} );

/* ---------- Settings page: which language Pixvote speaks ---------- */

/**
 * The languages Pixvote has a translation for: locale => the language's own name.
 * English is built in; the others are found in the plugin's languages folder and among
 * the language packs WordPress installs.
 */
function pickpoll_languages() {
	$names = array(
		'ar'    => 'العربية',
		'de_DE' => 'Deutsch',
		'es_ES' => 'Español',
		'fr_FR' => 'Français',
		'tr_TR' => 'Türkçe',
	);
	$found = array( 'en_US' => 'English' );
	$files = array_merge(
		(array) glob( PICKPOLL_DIR . 'languages/pixvote-*.mo' ),
		(array) glob( WP_LANG_DIR . '/plugins/pixvote-*.mo' )
	);
	foreach ( $files as $file ) {
		if ( preg_match( '/pixvote-([A-Za-z_]+)\.mo$/', (string) $file, $m ) && 0 !== strpos( $m[1], 'pro' ) ) {
			$found[ $m[1] ] = isset( $names[ $m[1] ] ) ? $names[ $m[1] ] : $m[1];
		}
	}
	asort( $found );
	return $found;
}

function pickpoll_language_panel() {
	$languages = pickpoll_languages();
	$site      = get_locale();
	$mine      = determine_locale();
	$name      = function ( $locale ) use ( $languages ) {
		return isset( $languages[ $locale ] ) ? $languages[ $locale ] : $languages['en_US'];
	};
	?>
	<section class="pp-panel pp-set pp-lang">
		<?php pickpoll_group_title( 'translation', __( 'Language', 'pixvote' ) ); ?>
		<p class="pp-set-lead"><?php esc_html_e( 'Pixvote has no language setting of its own: it follows WordPress.', 'pixvote' ); ?></p>
		<ul class="pp-lang-now">
			<li>
				<span><?php esc_html_e( 'Visitors see the polls in', 'pixvote' ); ?></span>
				<b><?php echo esc_html( $name( $site ) ); ?></b>
				<a href="<?php echo esc_url( admin_url( 'options-general.php#WPLANG' ) ); ?>"><?php esc_html_e( 'Change the site language', 'pixvote' ); ?></a>
			</li>
			<li>
				<span><?php esc_html_e( 'You see these screens in', 'pixvote' ); ?></span>
				<b><?php echo esc_html( $name( $mine ) ); ?></b>
				<a href="<?php echo esc_url( admin_url( 'profile.php#locale' ) ); ?>"><?php esc_html_e( 'Change your own language', 'pixvote' ); ?></a>
			</li>
		</ul>
		<p class="pp-lang-list">
			<span><?php esc_html_e( 'Available languages:', 'pixvote' ); ?></span>
			<?php foreach ( $languages as $locale => $label ) : ?>
				<i class="<?php echo $locale === $site || ( 'en_US' === $locale && ! isset( $languages[ $site ] ) ) ? 'is-current' : ''; ?>"><?php echo esc_html( $label ); ?></i>
			<?php endforeach; ?>
		</p>
		<p class="pp-help"><?php esc_html_e( 'In any other language Pixvote shows English. The texts you write yourself (titles, options, button and thank-you texts) are not translated: they stay as you typed them.', 'pixvote' ); ?></p>
	</section>
	<?php
}

/* ---------- Settings page: a ready-made text for the site's privacy policy ---------- */

/**
 * What Pixvote stores about a voter, as paragraphs for the site's privacy policy.
 * The keys let add-ons replace a paragraph or add their own.
 */
function pickpoll_privacy_paragraphs() {
	$text = array(
		'vote'   => __( 'When you vote in a poll on this site, we store the option you chose and the date and time of your vote.', 'pixvote' ),
		'cookie' => __( 'To make sure everyone votes only once, a cookie is saved in your browser when you vote. It holds a random code, says nothing about who you are, and stays for up to two years. Your browser also remembers on its own that you have voted.', 'pixvote' ),
		'ip'     => __( 'Your IP address is not stored. Only a one-way code derived from it is kept with the vote, so that repeated voting from one connection can be noticed; the address cannot be read back from this code. The technical name of your browser is stored as well.', 'pixvote' ),
		'who'    => __( 'Votes are not linked to your name and are not passed on to third parties.', 'pixvote' ),
		'video'  => __( 'If a poll shows a video, its preview picture is loaded from YouTube when the page opens, and the video itself when you press play. YouTube then receives your IP address, and its privacy policy applies.', 'pixvote' ),
	);
	/**
	 * Lets add-ons describe what they store. Keep the keys; add new ones for new paragraphs.
	 *
	 * @param array $text key => paragraph.
	 */
	return array_filter( array_map( 'strval', (array) apply_filters( 'pickpoll_privacy_text', $text ) ), 'strlen' );
}

function pickpoll_privacy_panel() {
	$text = __( 'Polls', 'pixvote' ) . "\n\n" . implode( "\n\n", pickpoll_privacy_paragraphs() );
	?>
	<section class="pp-panel pp-set pp-privacy">
		<?php pickpoll_group_title( 'privacy', __( 'Privacy text', 'pixvote' ) ); ?>
		<p class="pp-set-lead"><?php esc_html_e( 'A ready-made text for the privacy policy of your site. It is written from your current settings: it says exactly what Pixvote stores about a voter. Copy it and paste it into your privacy policy page.', 'pixvote' ); ?></p>
		<textarea class="pp-privacy-text" rows="12" readonly onfocus="this.select()"><?php echo esc_textarea( $text ); ?></textarea>
		<p class="pp-privacy-actions">
			<button type="button" class="pp-btn pp-btn-primary pp-copy" data-copy="<?php echo esc_attr( $text ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span> <span><?php esc_html_e( 'Copy the text', 'pixvote' ); ?></span></button>
			<?php if ( current_user_can( 'manage_privacy_options' ) ) : ?>
				<a class="pp-btn" href="<?php echo esc_url( admin_url( 'options-privacy.php' ) ); ?>"><?php esc_html_e( 'Open the privacy settings of WordPress', 'pixvote' ); ?></a>
			<?php endif; ?>
		</p>
		<p class="pp-help"><?php esc_html_e( 'When you change a setting that affects what is stored, this text changes with it: copy it again. It is a suggestion, not legal advice; have it checked by whoever is responsible for the legal texts of your site.', 'pixvote' ); ?></p>
	</section>
	<?php
}

// The same text is offered in the privacy policy guide of WordPress (Settings → Privacy).
add_action( 'admin_init', function () {
	// Votes pass through admin-ajax.php as well; they have no use for this text.
	if ( ! wp_doing_ajax() && function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'Pixvote', wp_kses_post( wpautop( implode( "\n\n", pickpoll_privacy_paragraphs() ), false ) ) );
	}
} );

/* ---------- Settings page: what the CSV file holds ---------- */

/** The columns of the votes export, in order: title => what it means. */
function pickpoll_export_help() {
	$columns = array(
		__( 'Round', 'pixvote' )          => __( 'Which voting round the vote belongs to. Every time you press "Reset votes" a new round starts: the counts go back to zero, but the earlier votes stay in this file. Only the highest round number counts in the results you see.', 'pixvote' ),
		__( 'Date', 'pixvote' )           => __( 'The day and time of the vote, in your site\'s time zone.', 'pixvote' ),
		__( 'Option', 'pixvote' )         => __( 'The option that was chosen, by its current name.', 'pixvote' ),
		__( 'Option ID', 'pixvote' )      => __( 'The option\'s fixed internal name. It stays the same when you rename the option.', 'pixvote' ),
		__( 'Voter no.', 'pixvote' )      => __( 'A running number for each voter. Rows with the same number come from one person who picked several options. It is not a personal identity: Pixvote does not know who the voter is.', 'pixvote' ),
		__( 'Connection no.', 'pixvote' ) => __( 'A running number for each network connection. Voters with the same number voted from the same connection, such as one home, office or school network. Many voters on one number can be a sign of repeated voting.', 'pixvote' ),
		__( 'Browser', 'pixvote' )        => __( 'The technical signature of the browser the vote was cast with.', 'pixvote' ),
	);
	/**
	 * Lets add-ons describe the columns they add to the votes export (see pickpoll_export_header).
	 *
	 * @param array $columns title => description, in the order of the file.
	 */
	return (array) apply_filters( 'pickpoll_export_help', $columns );
}

function pickpoll_export_panel() {
	?>
	<section class="pp-panel pp-set pp-csv">
		<?php pickpoll_group_title( 'media-spreadsheet', __( 'The CSV file', 'pixvote' ) ); ?>
		<p class="pp-set-lead"><?php esc_html_e( 'On a poll\'s results page you can download every vote as a CSV file and open it in Excel or Google Sheets. One row is one chosen option. This is what its columns mean.', 'pixvote' ); ?></p>
		<dl class="pp-csv-cols">
			<?php foreach ( pickpoll_export_help() as $title => $text ) : ?>
				<div>
					<dt><?php echo esc_html( $title ); ?></dt>
					<dd><?php echo esc_html( $text ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</section>
	<?php
}
