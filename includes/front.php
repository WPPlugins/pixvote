<?php
/**
 * Front end: assets, shortcode, block and AJAX endpoints.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Assets, shortcode, block ---------- */

/**
 * Every plural form of a counted phrase, keyed by the plural category the browser reports
 * (zero, one, two, few, many, other), so the script can pick the right one for any number
 * in any language. Each category is looked up with a number that belongs to it.
 *
 * @param callable $phrase Receives a number and returns the phrase for it (a call to _n()).
 */
function pickpoll_plural_forms( $phrase ) {
	$forms = array();
	foreach ( array( 'zero' => 0, 'one' => 1, 'two' => 2, 'few' => 3, 'many' => 11, 'other' => 100 ) as $category => $sample ) {
		$forms[ $category ] = $phrase( $sample );
	}
	return $forms;
}

/** Texts the front-end script needs, already translated. */
function pickpoll_script_config() {
	$config = array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'i18n'    => array(
			'closed'     => __( 'Voting is closed at the moment.', 'pixvote' ),
			'ended'      => __( 'Voting has ended. Thank you for taking part!', 'pixvote' ),
			'network'    => __( 'Could not connect. Please check your internet connection and try again.', 'pixvote' ),
			'votes'      => pickpoll_plural_forms(
				function ( $n ) {
					/* translators: %s: number of votes */
					return _n( '%s vote', '%s votes', $n, 'pixvote' );
				}
			),
			'points'     => pickpoll_plural_forms(
				function ( $n ) {
					/* translators: %s: number of points */
					return _n( '%s point', '%s points', $n, 'pixvote' );
				}
			),
			'total'      => pickpoll_plural_forms(
				function ( $n ) {
					/* translators: %s: number of people who voted */
					return _n( '%s person has voted so far.', '%s people have voted so far.', $n, 'pixvote' );
				}
			),
			'choose'     => __( 'Choose this one', 'pixvote' ),
			'chosen'     => __( 'Selected ✓', 'pixvote' ),
			'unchoose'   => __( 'Remove from selection', 'pixvote' ),
			/* translators: 1: number of options picked, 2: maximum allowed */
			'picked'     => __( '%1$s of %2$s selected', 'pixvote' ),
			'maxReached' => pickpoll_plural_forms(
				function ( $n ) {
					/* translators: %s: maximum number of options */
					return _n( 'You can pick up to %s option. Remove one to choose another.', 'You can pick up to %s options. Remove one to choose another.', $n, 'pixvote' );
				}
			),
			'videoTitle' => __( 'Video', 'pixvote' ),
			'copied'     => __( 'Link copied', 'pixvote' ),
			'pasteInsta' => __( 'Link copied. Paste it on Instagram', 'pixvote' ),
			'preview'    => __( 'This is a preview. Votes are not saved here.', 'pixvote' ),
			'leading'    => __( 'Leading', 'pixvote' ),
			'winner'     => __( 'Winner', 'pixvote' ),
			'voters'     => pickpoll_plural_forms(
				function ( $n ) {
					return _n( 'voter', 'voters', $n, 'pixvote' );
				}
			),
			'yourVote'   => __( 'Your vote', 'pixvote' ),
		),
	);
	// The plural rule to count with: the site language when the plugin is translated into it, English otherwise.
	$config['pluralLang'] = is_textdomain_loaded( 'pixvote' ) ? str_replace( '_', '-', determine_locale() ) : 'en';
	return $config;
}

add_action( 'init', function () {
	wp_register_style( 'pickpoll', PICKPOLL_URL . 'assets/pickpoll.css', array(), pickpoll_asset_version( 'assets/pickpoll.css' ) );
	wp_register_script( 'pickpoll', PICKPOLL_URL . 'assets/pickpoll.js', array(), pickpoll_asset_version( 'assets/pickpoll.js' ), true );
	wp_localize_script( 'pickpoll', 'PickPollConfig', pickpoll_script_config() );

	add_shortcode( 'pixvote', 'pickpoll_shortcode' );

	wp_register_script( 'pickpoll-block', PICKPOLL_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ), pickpoll_asset_version( 'assets/block.js' ), true );

	// Add-on designs bring style sheets of their own; as styles of the block they also reach the block editor's canvas.
	$block_styles = array( 'pickpoll' );
	foreach ( pickpoll_extra_stylesheets() as $handle => $src ) {
		$handle = sanitize_key( $handle );
		wp_register_style( $handle, $src, array( 'pickpoll' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the add-on puts its own version in the address.
		$block_styles[] = $handle;
	}

	register_block_type( 'pickpoll/poll', array(
		'api_version'     => 2,
		'title'           => __( 'Pixvote', 'pixvote' ),
		'description'     => __( 'Show an image poll and let visitors vote.', 'pixvote' ),
		'category'        => 'widgets',
		'icon'            => 'chart-bar',
		'keywords'        => array( 'poll', 'vote', 'survey', 'contest' ),
		'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		'attributes'      => array(
			'pollId'   => array( 'type' => 'number', 'default' => 0 ),
			'showText' => array( 'type' => 'boolean', 'default' => true ),
			'align'    => array( 'type' => 'string' ),
		),
		'editor_script'   => 'pickpoll-block',
		'style'           => $block_styles,
		'render_callback' => function ( $attributes ) {
			$align = isset( $attributes['align'] ) && in_array( $attributes['align'], array( 'wide', 'full' ), true ) ? 'align' . $attributes['align'] : '';
			return pickpoll_render( isset( $attributes['pollId'] ) ? (int) $attributes['pollId'] : 0, ! isset( $attributes['showText'] ) || $attributes['showText'], $align );
		},
	) );
} );

// The block editor needs the list of polls to choose from.
add_action( 'enqueue_block_editor_assets', function () {
	$polls = get_posts( array(
		'post_type'      => 'pickpoll',
		'post_status'    => array( 'publish', 'draft', 'future', 'private' ),
		'posts_per_page' => 200,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );
	$options = array();
	foreach ( $polls as $p ) {
		// Polls that are not public are offered only to people who may edit them.
		if ( 'publish' !== $p->post_status && ! current_user_can( 'edit_post', $p->ID ) ) {
			continue;
		}
		/* translators: %d: poll ID */
		$title     = '' !== $p->post_title ? $p->post_title : sprintf( __( 'Poll #%d', 'pixvote' ), $p->ID );
		$options[] = array( 'value' => $p->ID, 'label' => $title );
	}
	wp_localize_script( 'pickpoll-block', 'PickPollBlock', array(
		'polls'  => $options,
		'newUrl' => admin_url( 'post-new.php?post_type=pickpoll' ),
		'i18n'   => array(
			'title'    => __( 'Pixvote', 'pixvote' ),
			'select'   => __( 'Select a poll', 'pixvote' ),
			'poll'     => __( 'Poll', 'pixvote' ),
			'showText' => __( 'Show title, introduction and video', 'pixvote' ),
			'none'     => __( 'You have no polls yet.', 'pixvote' ),
			'create'   => __( 'Create a poll', 'pixvote' ),
		),
	) );
} );

function pickpoll_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0, 'text' => 'yes' ), $atts, 'pixvote' );
	$show = ! in_array( strtolower( (string) $atts['text'] ), array( 'no', '0', 'false', 'off' ), true );
	return pickpoll_render( (int) $atts['id'], $show );
}

function pickpoll_youtube_id( $url ) {
	if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', (string) $url, $m ) ) {
		return $m[1];
	}
	return '';
}

function pickpoll_icon( $name ) {
	$paths = array(
		'zoom'  => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5M10.5 7.5v6M7.5 10.5h6"/>',
		'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'play'  => '<path d="M8 5.5v13l11-6.5z"/>',
		'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'prev'  => '<path d="m15 5-7 7 7 7"/>',
		'next'  => '<path d="m9 5 7 7-7 7"/>',
		'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
		'share' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.9 7.6-3.8M8.2 13.1l7.6 3.8"/>',
		'link'  => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		'crown' => '<path d="M4 18h16M4.5 15 3 7l5 3.5L12 5l4 5.5L21 7l-1.5 8z"/>',
		'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
	);
	echo wp_kses(
		'<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths[ $name ] . '</svg>',
		array(
			'svg'    => array( 'viewbox' => true, 'aria-hidden' => true ),
			'path'   => array( 'd' => true ),
			'circle' => array( 'cx' => true, 'cy' => true, 'r' => true ),
		)
	);
}

/** Filled brand marks for the share buttons. */
function pickpoll_brand_icon( $name ) {
	$paths = array(
		'whatsapp'  => '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>',
		'x'         => '<path d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"/>',
		'facebook'  => '<path d="M24 12a12 12 0 1 0-13.875 11.854v-8.385H7.078V12h3.047V9.356c0-3.007 1.792-4.668 4.533-4.668 1.312 0 2.686.234 2.686.234v2.953H15.83c-1.491 0-1.956.925-1.956 1.874V12h3.328l-.532 3.469h-2.796v8.385A12.002 12.002 0 0 0 24 12Z"/>',
		'instagram' => '<path d="M7.2 1.5h9.6a5.7 5.7 0 0 1 5.7 5.7v9.6a5.7 5.7 0 0 1-5.7 5.7H7.2a5.7 5.7 0 0 1-5.7-5.7V7.2a5.7 5.7 0 0 1 5.7-5.7Zm0 2.2a3.5 3.5 0 0 0-3.5 3.5v9.6a3.5 3.5 0 0 0 3.5 3.5h9.6a3.5 3.5 0 0 0 3.5-3.5V7.2a3.5 3.5 0 0 0-3.5-3.5ZM12 6.6a5.4 5.4 0 1 1 0 10.8 5.4 5.4 0 0 1 0-10.8Zm0 2.2a3.2 3.2 0 1 0 0 6.4 3.2 3.2 0 0 0 0-6.4Zm5.7-3.9a1.4 1.4 0 1 1 0 2.8 1.4 1.4 0 0 1 0-2.8Z"/>',
	);
	echo wp_kses(
		'<svg class="pkp-brand" viewBox="0 0 24 24" aria-hidden="true">' . $paths[ $name ] . '</svg>',
		array(
			'svg'  => array( 'class' => true, 'viewbox' => true, 'aria-hidden' => true ),
			'path' => array( 'd' => true ),
		)
	);
}

/** A notice only people who can edit the poll get to see. */
function pickpoll_editor_notice( $message ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return '';
	}
	return '<div class="pickpoll-editor-notice">' . esc_html( $message ) . '</div>';
}

function pickpoll_render( $poll_id, $show_text = true, $extra_class = '' ) {
	wp_enqueue_style( 'pickpoll' );
	foreach ( pickpoll_extra_stylesheets() as $handle => $src ) {
		wp_enqueue_style( sanitize_key( $handle ), $src, array( 'pickpoll' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the add-on puts its own version in the address.
	}

	if ( ! $poll_id ) {
		return pickpoll_editor_notice( __( 'Pixvote: no poll selected. Choose a poll in the block settings or add an id to the shortcode.', 'pixvote' ) );
	}
	$poll = pickpoll_get_poll( $poll_id );
	if ( ! $poll ) {
		return pickpoll_editor_notice( __( 'Pixvote: this poll no longer exists.', 'pixvote' ) );
	}
	if ( 'publish' !== $poll['post_status'] && ! current_user_can( 'edit_post', $poll_id ) ) {
		return '';
	}
	if ( count( $poll['choices'] ) < 2 ) {
		return pickpoll_editor_notice( __( 'Pixvote: add at least two options to this poll.', 'pixvote' ) );
	}

	wp_enqueue_script( 'pickpoll' );

	/**
	 * Lets add-ons change what visitors see of a poll, for example its texts in another language.
	 * The poll's id, its options' ids and its voting rules must stay as they are.
	 *
	 * @param array $poll The poll about to be shown.
	 */
	$shown = apply_filters( 'pickpoll_display_poll', $poll );
	if ( is_array( $shown ) && ! empty( $shown['choices'] ) ) {
		$poll = $shown;
	}

	return pickpoll_render_poll( $poll, $show_text, $extra_class );
}

/**
 * Builds the poll markup from a poll array. With $preview the poll is shown
 * exactly as visitors will see it, but the script never contacts the server.
 */
function pickpoll_render_poll( $poll, $show_text = true, $extra_class = '', $preview = false ) {
	static $instance = 0;

	$uid     = 'pickpoll-' . ( ++$instance );
	$video   = pickpoll_youtube_id( $poll['video_url'] );
	$end     = pickpoll_end_timestamp( $poll );
	$max     = pickpoll_max_choices( $poll );
	$multi   = $max > 1;
	$heading = '' !== $poll['heading'] ? $poll['heading'] : __( 'Make your choice', 'pixvote' );
	$button  = '' !== $poll['button'] ? $poll['button'] : __( 'Submit my vote', 'pixvote' );
	$thanks  = '' !== $poll['thanks'] ? $poll['thanks'] : __( 'Your vote has been counted. Thank you for taking part!', 'pixvote' );
	$title   = $poll['show_title'] ? $poll['title'] : '';
	$hero    = $show_text && ( '' !== $title || '' !== $poll['eyebrow'] || '' !== trim( $poll['intro'] ) || $video );
	$style   = sprintf( '--pkp-accent:%s;--pkp-cols:%d;', sanitize_hex_color( $poll['accent'] ) ? $poll['accent'] : '#1673c9', (int) $poll['columns'] );

	pickpoll_prime_images( array( $poll ) );
	$with_images = false;
	foreach ( $poll['choices'] as $choice ) {
		list( $any_image ) = pickpoll_choice_images( $choice );
		if ( $any_image ) {
			$with_images = true;
			break;
		}
	}

	if ( '' !== $poll['hint'] ) {
		$hint = $poll['hint'];
	} elseif ( $multi && $with_images ) {
		/* translators: %d: maximum number of options a visitor may pick */
		$hint = sprintf( __( 'Tap the options you like (up to %d), then submit your vote. Use the magnifier for a closer look.', 'pixvote' ), $max );
	} elseif ( $multi ) {
		/* translators: %d: maximum number of options a visitor may pick */
		$hint = sprintf( __( 'Tap the options you like (up to %d), then submit your vote.', 'pixvote' ), $max );
	} else {
		$hint = $with_images
			? __( 'Tap the option you like, then submit your vote. Use the magnifier for a closer look.', 'pixvote' )
			: __( 'Tap the option you like, then submit your vote.', 'pixvote' );
	}

	// A design that is not available (for example from an add-on that was switched off) falls back to Classic.
	$styles  = array_keys( pickpoll_styles() );
	$look    = in_array( $poll['style'], $styles, true ) ? $poll['style'] : 'classic';
	$shape   = in_array( $poll['image_shape'], array( 'landscape', 'square', 'portrait' ), true ) ? $poll['image_shape'] : 'landscape';
	$classes = array( 'pkp', 'pkp-cols-' . (int) $poll['columns'], 'pkp-fit-' . $poll['image_fit'], 'pkp-shape-' . $shape, 'pkp-style-' . $look );
	if ( $multi ) {
		$classes[] = 'pkp-multi';
	}
	if ( $extra_class ) {
		$classes[] = $extra_class;
	}

	if ( ! $with_images ) {
		// No option has a picture: the poll is shown as a written list.
		$classes[] = 'pkp-textonly';
	}
	$classes[] = ( isset( $poll['thanks_style'] ) && 'soft' === $poll['thanks_style'] ) ? 'pkp-tk-soft' : 'pkp-tk-bold';

	ob_start();
	?>
	<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" id="<?php echo esc_attr( $uid ); ?>"
		data-pickpoll="<?php echo (int) $poll['id']; ?>"
		data-max="<?php echo (int) $max; ?>"
		data-order="<?php echo esc_attr( $poll['results_order'] ); ?>"
		data-confetti="<?php echo $poll['confetti'] ? '1' : '0'; ?>"
		<?php echo $preview ? 'data-preview="' . ( 'after_vote' === $poll['results_mode'] ? 'results' : 'hidden' ) . '"' : ''; ?>
		style="<?php echo esc_attr( $style ); ?>">
		<?php if ( ! $preview && 'publish' !== $poll['post_status'] ) : ?>
			<?php echo pickpoll_editor_notice( __( 'This poll is not published yet. Only you can see it, and voting is disabled.', 'pixvote' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<?php endif; ?>

		<?php if ( $hero ) : ?>
			<header class="pkp-hero">
				<?php if ( '' !== $poll['eyebrow'] ) : ?>
					<span class="pkp-eyebrow"><?php echo esc_html( $poll['eyebrow'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $title ) : ?>
					<h2 class="pkp-title"><?php echo esc_html( $title ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== trim( $poll['intro'] ) ) : ?>
					<div class="pkp-intro"><?php echo wp_kses_post( wpautop( $poll['intro'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( $video ) : ?>
					<div class="pkp-video" data-video="<?php echo esc_attr( $video ); ?>">
						<button type="button" class="pkp-video-play" aria-label="<?php esc_attr_e( 'Play video', 'pixvote' ); ?>">
							<img src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $video . '/hqdefault.jpg' ); ?>" alt="" loading="lazy">
							<span class="pkp-video-icon"><?php pickpoll_icon( 'play' ); ?></span>
						</button>
					</div>
				<?php endif; ?>
			</header>
		<?php endif; ?>

		<section class="pkp-vote" aria-labelledby="<?php echo esc_attr( $uid ); ?>-h">
			<div class="pkp-vote-head">
				<h3 class="pkp-vote-title" id="<?php echo esc_attr( $uid ); ?>-h"><?php echo esc_html( $heading ); ?></h3>
				<p class="pkp-vote-hint">
					<?php echo esc_html( $hint ); ?>
					<?php if ( $end && $end > time() ) : ?>
						<span class="pkp-deadline">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: date and time voting closes */
									__( 'Voting is open until %s.', 'pixvote' ),
									'<strong>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end ) ) . '</strong>'
								),
								array( 'strong' => array() )
							);
							?>
						</span>
					<?php endif; ?>
 				</p>
				<?php if ( $poll['countdown'] && $end && $end > time() ) : ?>
					<div class="pkp-countdown" data-end="<?php echo esc_attr( $end * 1000 ); ?>" role="timer" aria-label="<?php esc_attr_e( 'Time left to vote', 'pixvote' ); ?>">
						<span class="pkp-countdown-k"><?php pickpoll_icon( 'clock' ); ?> <?php esc_html_e( 'Time left', 'pixvote' ); ?></span>
						<span class="pkp-countdown-units">
							<span class="pkp-unit"><b data-unit="d">0</b><i><?php esc_html_e( 'days', 'pixvote' ); ?></i></span>
							<span class="pkp-unit"><b data-unit="h">00</b><i><?php esc_html_e( 'hours', 'pixvote' ); ?></i></span>
							<span class="pkp-unit"><b data-unit="m">00</b><i><?php esc_html_e( 'min', 'pixvote' ); ?></i></span>
							<span class="pkp-unit"><b data-unit="s">00</b><i><?php esc_html_e( 'sec', 'pixvote' ); ?></i></span>
						</span>
					</div>
				<?php endif; ?>
			</div>

			<div class="pkp-notice" role="status" aria-live="polite" hidden></div>

			<div class="pkp-thanks" hidden tabindex="-1">
				<span class="pkp-thanks-icon"><?php pickpoll_icon( 'check' ); ?></span>
				<div class="pkp-thanks-body">
					<p class="pkp-thanks-title"><?php esc_html_e( 'Thank you!', 'pixvote' ); ?></p>
					<p class="pkp-thanks-text"><?php echo esc_html( $thanks ); ?></p>
					<p class="pkp-total" hidden></p>
					<?php if ( $poll['share'] ) : ?>
						<div class="pkp-share" data-title="<?php echo esc_attr( $poll['title'] ); ?>">
							<span class="pkp-share-label"><?php pickpoll_icon( 'share' ); ?> <?php esc_html_e( 'Invite others to vote', 'pixvote' ); ?></span>
							<span class="pkp-share-list">
								<a class="pkp-share-btn" data-share="whatsapp" href="#" target="_blank" rel="noopener nofollow" title="WhatsApp" aria-label="WhatsApp"><?php pickpoll_brand_icon( 'whatsapp' ); ?></a>
								<a class="pkp-share-btn" data-share="x" href="#" target="_blank" rel="noopener nofollow" title="X" aria-label="X"><?php pickpoll_brand_icon( 'x' ); ?></a>
								<a class="pkp-share-btn" data-share="facebook" href="#" target="_blank" rel="noopener nofollow" title="Facebook" aria-label="Facebook"><?php pickpoll_brand_icon( 'facebook' ); ?></a>
								<button type="button" class="pkp-share-btn" data-share="instagram" title="Instagram" aria-label="Instagram"><?php pickpoll_brand_icon( 'instagram' ); ?></button>
								<button type="button" class="pkp-share-btn" data-share="copy" title="<?php esc_attr_e( 'Copy link', 'pixvote' ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'pixvote' ); ?>"><?php pickpoll_icon( 'link' ); ?></button>
							</span>
							<span class="pkp-share-note" role="status" aria-live="polite"></span>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<section class="pkp-board" hidden aria-label="<?php esc_attr_e( 'Results', 'pixvote' ); ?>">
				<header class="pkp-board-head">
					<span class="pkp-board-icon" aria-hidden="true"><?php pickpoll_icon( 'crown' ); ?></span>
					<p class="pkp-board-title"><?php esc_html_e( 'Results', 'pixvote' ); ?></p>
					<p class="pkp-board-total"><strong></strong> <span></span></p>
				</header>
				<ol class="pkp-board-list"></ol>
			</section>

			<form class="pkp-form is-loading" novalidate>
				<div class="pkp-grid" role="<?php echo $multi ? 'group' : 'radiogroup'; ?>" aria-labelledby="<?php echo esc_attr( $uid ); ?>-h">
					<?php
					foreach ( $poll['choices'] as $i => $choice ) :
						list( $card_img, $full_img ) = pickpoll_choice_images( $choice );
						$cid                         = $uid . '-' . $choice['id'];
						?>
						<div class="pkp-card<?php echo $card_img ? '' : ' pkp-card-noimg'; ?>" data-id="<?php echo esc_attr( $choice['id'] ); ?>">
							<input class="pkp-radio" type="<?php echo $multi ? 'checkbox' : 'radio'; ?>" name="choice" id="<?php echo esc_attr( $cid ); ?>" value="<?php echo esc_attr( $choice['id'] ); ?>">
							<label class="pkp-card-hit" for="<?php echo esc_attr( $cid ); ?>">
								<span class="pkp-media">
									<?php if ( $card_img ) : ?>
										<img src="<?php echo esc_url( $card_img ); ?>" data-full="<?php echo esc_url( $full_img ); ?>" alt="<?php echo esc_attr( $choice['label'] ); ?>" loading="lazy" decoding="async">
									<?php else : ?>
										<span class="pkp-media-text" aria-hidden="true"><?php echo esc_html( $choice['label'] ); ?></span>
									<?php endif; ?>
								</span>
								<span class="pkp-card-foot">
									<span class="pkp-card-label"><?php echo esc_html( $choice['label'] ); ?></span>
									<span class="pkp-tick" aria-hidden="true"><?php pickpoll_icon( 'check' ); ?></span>
								</span>
								<span class="pkp-result" hidden>
									<span class="pkp-result-row">
										<span class="pkp-pct"></span>
										<span class="pkp-count"></span>
									</span>
									<span class="pkp-meter"><span class="pkp-meter-fill"></span></span>
								</span>
							</label>
							<span class="pkp-rank" hidden></span>
							<span class="pkp-lead" hidden><?php pickpoll_icon( 'crown' ); ?> <span></span></span>
							<span class="pkp-mine" hidden><?php esc_html_e( 'Your vote', 'pixvote' ); ?></span>
							<?php if ( $card_img ) : ?>
								<button type="button" class="pkp-zoom" data-zoom="<?php echo (int) $i; ?>"
									aria-label="<?php
									/* translators: %s: option name */
									echo esc_attr( sprintf( __( 'Enlarge %s', 'pixvote' ), $choice['label'] ) );
									?>">
									<?php pickpoll_icon( 'zoom' ); ?>
								</button>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php
				/**
				 * A place for add-ons to print something inside the voting form, just above the vote button.
				 *
				 * @param array $poll    The poll.
				 * @param bool  $preview True in the editor's live preview, where votes are not saved.
				 */
				do_action( 'pickpoll_vote_extras', $poll, $preview );
				?>
				<div class="pkp-submitbar">
					<div class="pkp-selection">
						<span class="pkp-selection-k"><?php esc_html_e( 'Your choice', 'pixvote' ); ?></span>
						<strong class="pkp-selection-v is-empty"><?php esc_html_e( 'Pick an option', 'pixvote' ); ?></strong>
					</div>
					<button type="submit" class="pkp-btn" disabled>
						<span class="pkp-btn-text"><?php echo esc_html( $button ); ?></span>
						<?php pickpoll_icon( 'arrow' ); ?>
					</button>
				</div>
			</form>
		</section>

		<div class="pkp-lb" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Image preview', 'pixvote' ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<div class="pkp-lb-backdrop" data-lb-close></div>
			<div class="pkp-lb-panel">
				<button type="button" class="pkp-lb-close" data-lb-close aria-label="<?php esc_attr_e( 'Close', 'pixvote' ); ?>"><?php pickpoll_icon( 'close' ); ?></button>
				<figure class="pkp-lb-figure">
					<img class="pkp-lb-img" src="" alt="">
				</figure>
				<div class="pkp-lb-bar">
					<button type="button" class="pkp-lb-nav" data-lb-prev aria-label="<?php esc_attr_e( 'Previous', 'pixvote' ); ?>"><?php pickpoll_icon( 'prev' ); ?></button>
					<div class="pkp-lb-meta">
						<strong class="pkp-lb-label"></strong>
						<span class="pkp-lb-pos"></span>
					</div>
					<button type="button" class="pkp-lb-nav" data-lb-next aria-label="<?php esc_attr_e( 'Next', 'pixvote' ); ?>"><?php pickpoll_icon( 'next' ); ?></button>
				</div>
				<button type="button" class="pkp-btn pkp-lb-select" data-lb-select></button>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/* ---------- AJAX ---------- */

/**
 * The results visitors get. They are kept for 15 seconds, because counting a poll with very many
 * votes for every visitor is slow; a new vote is always counted at once (see pickpoll_forget_counts).
 */
function pickpoll_public_results( $poll ) {
	$key  = pickpoll_results_key( $poll );
	$kept = get_transient( $key );
	if ( is_array( $kept ) ) {
		return $kept;
	}
	$results = pickpoll_results( $poll, false, false );
	$public  = array(
		'total' => $results['total'],
		'unit'  => isset( $results['unit'] ) && 'points' === $results['unit'] ? 'points' : 'votes',
		'items' => array_map( function ( $item ) {
			return array( 'id' => $item['id'], 'votes' => $item['votes'], 'percent' => $item['percent'] );
		}, $results['items'] ),
	);
	set_transient( $key, $public, 15 );
	return $public;
}

/**
 * These endpoints are public: voting is open to anonymous visitors, so there is no
 * capability to check. Every vote carries a nonce. Pages may be cached, so the nonce
 * is not printed into the page (it would expire inside the cache); the status answer,
 * which is never cached, hands out a fresh one. Abuse is further limited by the
 * one-vote cookie and the optional per-connection limit.
 */
function pickpoll_ajax_poll() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$poll = pickpoll_get_poll( isset( $_POST['poll'] ) ? absint( $_POST['poll'] ) : 0 );
	// A poll that is not published stays out of sight, its numbers included.
	if ( ! $poll || ( 'publish' !== $poll['post_status'] && ! current_user_can( 'edit_post', $poll['id'] ) ) ) {
		wp_send_json_error( array( 'code' => 'missing', 'message' => __( 'This poll no longer exists.', 'pixvote' ) ), 404 );
	}
	return $poll;
}

function pickpoll_ajax_status() {
	nocache_headers();
	$poll                  = pickpoll_ajax_poll();
	list( $open, $reason ) = pickpoll_open_state( $poll );
	$vote                  = pickpoll_current_vote( $poll );
	// The browser also remembers that it voted (the cookie may have been cleared).
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$seen  = ! empty( $_POST['seen'] );
	$after = 'after_vote' === $poll['results_mode'];

	wp_send_json_success( array(
		'round'   => $poll['round'],
		'open'    => $open,
		'reason'  => $reason,
		'voted'   => null !== $vote,
		'choices' => $vote ? $vote : array(),
		'nonce'   => wp_create_nonce( 'pickpoll_vote_' . $poll['id'] ),
		'results' => ( $after && ( null !== $vote || $seen || ! $open ) ) ? pickpoll_public_results( $poll ) : null,
	) );
}
add_action( 'wp_ajax_pickpoll_status', 'pickpoll_ajax_status' );
add_action( 'wp_ajax_nopriv_pickpoll_status', 'pickpoll_ajax_status' );

function pickpoll_ajax_vote() {
	nocache_headers();
	$poll = pickpoll_ajax_poll();
	if ( ! check_ajax_referer( 'pickpoll_vote_' . $poll['id'], 'nonce', false ) ) {
		// The script fetches a fresh nonce and tries once more; the message is for the rare case that fails too.
		wp_send_json_error( array( 'code' => 'nonce', 'message' => __( 'Your vote could not be saved. Please try again.', 'pixvote' ) ), 403 );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above with check_ajax_referer().
	$raw     = isset( $_POST['choices'] ) ? sanitize_text_field( wp_unslash( $_POST['choices'] ) ) : '';
	$choices = array_filter( array_map( 'sanitize_key', explode( ',', $raw ) ), 'strlen' );
	$result  = pickpoll_record_vote( $poll, $choices );

	if ( is_wp_error( $result ) ) {
		$status = array( 'already' => 409, 'closed' => 403, 'iplimit' => 429, 'invalid' => 400, 'toomany' => 400 );
		$code   = $result->get_error_code();
		// An add-on that refuses a vote may pass along details for its own script, and the HTTP status to answer with.
		$extra  = $result->get_error_data();
		$extra  = is_array( $extra ) ? $extra : array();
		$http   = isset( $status[ $code ] ) ? $status[ $code ] : ( isset( $extra['status'] ) ? (int) $extra['status'] : 500 );
		unset( $extra['status'] );
		wp_send_json_error(
			array( 'code' => $code, 'message' => $result->get_error_message(), 'data' => $extra ),
			$http
		);
	}

	wp_send_json_success( array(
		'round'   => $poll['round'],
		'choices' => array_values( $choices ),
		'results' => 'after_vote' === $poll['results_mode'] ? pickpoll_public_results( $poll ) : null,
	) );
}
add_action( 'wp_ajax_pickpoll_vote', 'pickpoll_ajax_vote' );
add_action( 'wp_ajax_nopriv_pickpoll_vote', 'pickpoll_ajax_vote' );
