<?php
/**
 * The poll editor: boxes, saving and the live preview.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Meta boxes ---------- */

add_action( 'add_meta_boxes_pickpoll', function ( $post ) {
	add_meta_box( 'pickpoll-choices', __( 'Options', 'pixvote' ), 'pickpoll_box_choices', 'pickpoll', 'normal', 'high' );
	add_meta_box( 'pickpoll-preview', __( 'Live preview', 'pixvote' ), 'pickpoll_box_preview', 'pickpoll', 'normal', 'high' );
	add_meta_box( 'pickpoll-texts', __( 'Texts', 'pixvote' ), 'pickpoll_box_texts', 'pickpoll', 'normal', 'default' );
	add_meta_box( 'pickpoll-settings', __( 'Voting settings', 'pixvote' ), 'pickpoll_box_settings', 'pickpoll', 'side', 'default' );
	add_meta_box( 'pickpoll-design', __( 'Design', 'pixvote' ), 'pickpoll_box_design', 'pickpoll', 'side', 'default' );

	if ( 'auto-draft' !== $post->post_status ) {
		add_meta_box( 'pickpoll-embed', __( 'Add to a page', 'pixvote' ), 'pickpoll_box_embed', 'pickpoll', 'side', 'high' );
		add_meta_box( 'pickpoll-summary', __( 'Results', 'pixvote' ), 'pickpoll_box_summary', 'pickpoll', 'side', 'high' );
	}
} );

/** Hero at the top of the editor for a poll that already exists. */
function pickpoll_edit_hero( $post ) {
	$poll = pickpoll_get_poll( $post->ID );
	if ( ! $poll ) {
		return;
	}
	$results = pickpoll_results( $poll, true );
	$leader  = pickpoll_leader( $results );
	list( $pill_class, $pill_label ) = pickpoll_status_pill( $poll );
	list( $is_open )                 = pickpoll_open_state( $poll );
	$view = pickpoll_view_url( $post->ID );
	$code = '[pixvote id="' . (int) $post->ID . '"]';

	/* translators: %s: number of options */
	$meta = array( sprintf( _n( '%s option', '%s options', count( $poll['choices'] ), 'pixvote' ), number_format_i18n( count( $poll['choices'] ) ) ) );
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
	if ( ! $view ) {
		$meta[] = __( 'Not on a page yet', 'pixvote' );
	}
	?>
	<a class="pp-back pp-edit-back" href="<?php echo esc_url( admin_url( 'edit.php?post_type=pickpoll' ) ); ?>">← <?php esc_html_e( 'All polls', 'pixvote' ); ?></a>
	<div class="pp-rhero pp-edithero">
		<div class="pp-rhero-main">
			<p class="pp-rhero-kicker">
				<span><?php esc_html_e( 'Editing', 'pixvote' ); ?></span>
				<span class="pickpoll-pill <?php echo esc_attr( $pill_class ); ?>"><?php echo esc_html( $pill_label ); ?></span>
			</p>
			<?php /* translators: %d: poll ID */ ?>
			<p class="pp-newhero-title pp-edit-title" data-empty="<?php echo esc_attr( sprintf( __( 'Poll #%d', 'pixvote' ), $post->ID ) ); ?>"><?php echo esc_html( '' !== $poll['title'] ? $poll['title'] : sprintf( __( 'Poll #%d', 'pixvote' ), $post->ID ) ); ?></p>
			<p class="pp-rhero-meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
			<p class="pp-rhero-total">
				<strong data-count="<?php echo esc_attr( $results['total'] ); ?>"><?php echo esc_html( number_format_i18n( $results['total'] ) ); ?></strong>
				<span><?php echo esc_html( _n( 'voter', 'voters', $results['total'], 'pixvote' ) ); ?></span>
			</p>
			<div class="pp-rhero-actions">
				<a class="pp-btn pp-btn-light" href="<?php echo esc_url( pickpoll_results_url( $post->ID ) ); ?>"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span> <?php esc_html_e( 'See the results', 'pixvote' ); ?></a>
				<?php if ( $view ) : ?>
					<a class="pp-btn pp-btn-glass" href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span> <?php esc_html_e( 'View', 'pixvote' ); ?></a>
				<?php endif; ?>
				<button type="button" class="pp-btn pp-btn-glass pp-copy" data-copy="<?php echo esc_attr( $code ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span> <span><?php esc_html_e( 'Copy shortcode', 'pixvote' ); ?></span></button>
			</div>
		</div>
		<?php if ( $leader ) : ?>
			<a class="pp-rhero-lead" href="<?php echo esc_url( pickpoll_results_url( $post->ID ) ); ?>">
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
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * A short three-step guide above the title of a poll that has not been saved yet.
 * The script ticks each step off as it is completed.
 */
add_action( 'edit_form_top', function ( $post ) {
	if ( 'pickpoll' !== $post->post_type ) {
		return;
	}
	if ( 'auto-draft' !== $post->post_status ) {
		pickpoll_edit_hero( $post );
		return;
	}
	$steps = array(
		'title'   => array( __( 'Name your poll', 'pixvote' ), __( 'The title visitors see at the top.', 'pixvote' ) ),
		'options' => array( __( 'Add the options', 'pixvote' ), __( 'At least two options to choose from.', 'pixvote' ) ),
		'publish' => array( __( 'Publish and place it', 'pixvote' ), __( 'Then add the Pixvote block to a page.', 'pixvote' ) ),
	);
	?>
	<div class="pp-rhero pp-newhero">
		<div class="pp-rhero-main">
			<p class="pp-rhero-kicker"><span><?php esc_html_e( 'New poll', 'pixvote' ); ?></span></p>
			<p class="pp-newhero-title"><?php esc_html_e( 'Let your visitors choose', 'pixvote' ); ?></p>
			<p class="pp-rhero-meta pp-rhero-text"><?php esc_html_e( 'Three short steps and your poll is ready. The preview below shows it exactly as visitors will see it.', 'pixvote' ); ?></p>
		</div>
		<div class="pp-ring" role="img" aria-label="<?php esc_attr_e( 'Steps completed', 'pixvote' ); ?>" style="--pp-ring: 0">
			<span class="pp-ring-in"><strong>0</strong><small>/ 3</small></span>
		</div>
		<ol class="pp-steps">
			<?php
			$number = 0;
			foreach ( $steps as $key => $step ) {
				++$number;
				printf(
					'<li class="pp-step" data-step="%s"><button type="button"><span class="pp-step-n" aria-hidden="true"><b>%d</b></span><span class="pp-step-t"><strong>%s</strong><small>%s</small></span></button></li>',
					esc_attr( $key ),
					(int) $number,
					esc_html( $step[0] ),
					esc_html( $step[1] )
				);
			}
			?>
		</ol>
	</div>
	<?php
} );

function pickpoll_admin_poll( $post ) {
	$poll = pickpoll_get_poll( $post->ID );
	// A poll that has never been saved starts from the site's own defaults (Polls → Settings).
	if ( $poll && ! is_array( get_post_meta( $post->ID, '_pickpoll', true ) ) ) {
		$poll = array_merge( $poll, array_intersect_key( pickpoll_site_defaults(), array_flip( pickpoll_site_default_keys() ) ) );
	}
	return $poll ? $poll : array_merge( pickpoll_defaults(), array( 'id' => 0, 'round' => 1, 'post_status' => 'draft' ) );
}

function pickpoll_choice_row( $choice ) {
	list( $image ) = pickpoll_choice_images( $choice );
	?>
	<div class="pickpoll-choice">
		<span class="pickpoll-handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'pixvote' ); ?>"></span>
		<div class="pickpoll-thumb">
			<?php if ( $image ) : ?><img src="<?php echo esc_url( $image ); ?>" alt=""><?php endif; ?>
		</div>
		<div class="pickpoll-choice-fields">
			<input type="hidden" name="pickpoll_choice_id[]" value="<?php echo esc_attr( $choice['id'] ); ?>">
			<input type="hidden" name="pickpoll_choice_image_id[]" value="<?php echo esc_attr( $choice['image_id'] ); ?>" class="pickpoll-image-id">
			<input type="hidden" name="pickpoll_choice_image[]" value="<?php echo esc_attr( $choice['image'] ); ?>" class="pickpoll-image-url">
			<input type="text" name="pickpoll_choice_label[]" value="<?php echo esc_attr( $choice['label'] ); ?>" placeholder="<?php esc_attr_e( 'Option name (e.g. Logo 1)', 'pixvote' ); ?>" class="regular-text">
			<span>
				<button type="button" class="button pickpoll-pick"><?php esc_html_e( 'Choose image', 'pixvote' ); ?></button>
				<button type="button" class="button-link pickpoll-unpick" <?php echo $image ? '' : 'hidden'; ?>><?php esc_html_e( 'No image', 'pixvote' ); ?></button>
				<button type="button" class="button-link pickpoll-remove"><?php esc_html_e( 'Remove', 'pixvote' ); ?></button>
			</span>
		</div>
	</div>
	<?php
}

function pickpoll_box_choices( $post ) {
	$poll    = pickpoll_admin_poll( $post );
	$choices = $poll['choices'];
	$blank   = array( 'id' => '', 'label' => '', 'image_id' => 0, 'image' => '' );
	if ( ! $choices ) {
		$choices = array( $blank, $blank );
	}
	wp_nonce_field( 'pickpoll_save', 'pickpoll_nonce' );
	?>
	<p class="description"><?php esc_html_e( 'Add the options visitors can choose from. Images are optional: leave them all out and the poll becomes a written list. Drag the rows to change their order.', 'pixvote' ); ?></p>
	<div class="pickpoll-choices">
		<?php foreach ( $choices as $choice ) {
			pickpoll_choice_row( array_merge( $blank, $choice ) );
		} ?>
	</div>
	<template id="pickpoll-choice-tpl"><?php pickpoll_choice_row( $blank ); ?></template>
	<p><button type="button" class="button pickpoll-add"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add option', 'pixvote' ); ?></button></p>
	<?php
}

function pickpoll_box_preview() {
	?>
	<div class="pp-preview-bar">
		<p class="description"><?php esc_html_e( 'This is what visitors will see. It updates as you type; you can try voting here without saving anything.', 'pixvote' ); ?></p>
		<div class="pp-seg" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'pixvote' ); ?>">
			<button type="button" class="is-current" data-preview-width="100%" aria-pressed="true"><span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Desktop', 'pixvote' ); ?></button>
			<button type="button" data-preview-width="390px" aria-pressed="false"><span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'Phone', 'pixvote' ); ?></button>
		</div>
	</div>
	<div class="pp-preview-none" hidden>
		<div class="pp-preview-none-art" aria-hidden="true"><i></i><i></i><i></i></div>
		<strong><?php esc_html_e( 'Your poll will appear here', 'pixvote' ); ?></strong>
		<span><?php esc_html_e( 'Add at least two options and the preview shows up by itself.', 'pixvote' ); ?></span>
	</div>
	<div class="pp-preview-stage">
		<iframe class="pp-preview-frame" title="<?php esc_attr_e( 'Live preview', 'pixvote' ); ?>" loading="lazy"></iframe>
	</div>
	<?php
}

function pickpoll_box_texts( $post ) {
	$poll = pickpoll_admin_poll( $post );
	?>
	<p class="description"><?php esc_html_e( 'Everything here is optional. Empty fields are simply not shown, or fall back to a sensible default.', 'pixvote' ); ?></p>
	<table class="form-table pickpoll-form" role="presentation">
		<tr>
			<th scope="row"><label for="pickpoll-eyebrow"><?php esc_html_e( 'Small label', 'pixvote' ); ?></label></th>
			<td>
				<input type="text" id="pickpoll-eyebrow" name="pickpoll[eyebrow]" value="<?php echo esc_attr( $poll['eyebrow'] ); ?>" class="regular-text">
				<p class="description"><?php esc_html_e( 'A short tag shown above the title, e.g. "Anniversary 2027".', 'pixvote' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Introduction', 'pixvote' ); ?></th>
			<td><?php wp_editor( $poll['intro'], 'pickpoll_intro', array( 'textarea_name' => 'pickpoll[intro]', 'textarea_rows' => 8, 'media_buttons' => false, 'teeny' => true ) ); ?></td>
		</tr>
		<tr>
			<th scope="row"><label for="pickpoll-video"><?php esc_html_e( 'YouTube video', 'pixvote' ); ?></label></th>
			<td>
				<input type="url" id="pickpoll-video" name="pickpoll[video_url]" value="<?php echo esc_attr( $poll['video_url'] ); ?>" class="regular-text" placeholder="https://youtu.be/...">
				<p class="description"><?php esc_html_e( 'Shown under the introduction. The video only loads when a visitor presses play.', 'pixvote' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="pickpoll-heading"><?php esc_html_e( 'Voting heading', 'pixvote' ); ?></label></th>
			<td><input type="text" id="pickpoll-heading" name="pickpoll[heading]" value="<?php echo esc_attr( $poll['heading'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Make your choice', 'pixvote' ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="pickpoll-hint"><?php esc_html_e( 'Voting hint', 'pixvote' ); ?></label></th>
			<td><textarea id="pickpoll-hint" name="pickpoll[hint]" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Tap the option you like, then submit your vote. Use the magnifier for a closer look.', 'pixvote' ); ?>"><?php echo esc_textarea( $poll['hint'] ); ?></textarea></td>
		</tr>
		<tr>
			<th scope="row"><label for="pickpoll-button"><?php esc_html_e( 'Button text', 'pixvote' ); ?></label></th>
			<td><input type="text" id="pickpoll-button" name="pickpoll[button]" value="<?php echo esc_attr( $poll['button'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Submit my vote', 'pixvote' ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="pickpoll-thanks"><?php esc_html_e( 'Thank-you message', 'pixvote' ); ?></label></th>
			<td><textarea id="pickpoll-thanks" name="pickpoll[thanks]" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Your vote has been counted. Thank you for taking part!', 'pixvote' ); ?>"><?php echo esc_textarea( $poll['thanks'] ); ?></textarea></td>
		</tr>
	</table>
	<?php
}

function pickpoll_box_settings( $post ) {
	$poll = pickpoll_admin_poll( $post );
	?>
	<div class="pp-side">
		<section class="pp-group">
			<?php pickpoll_group_title( 'yes-alt', __( 'Voting', 'pixvote' ) ); ?>
			<?php
			pickpoll_choice_group( 'status', $poll['status'], array(
				'open'   => __( 'Open', 'pixvote' ),
				'closed' => __( 'Closed', 'pixvote' ),
			) );
			?>

			<div class="pp-field">
				<label class="pp-label" for="pickpoll-end"><?php esc_html_e( 'End date', 'pixvote' ); ?></label>
				<input type="datetime-local" id="pickpoll-end" name="pickpoll[end_date]" value="<?php echo esc_attr( $poll['end_date'] ); ?>" class="pp-input">
				<p class="pp-help">
					<?php
					/* translators: %s: timezone name, e.g. Europe/Istanbul */
					echo esc_html( sprintf( __( 'Optional. Voting closes automatically at this time (%s).', 'pixvote' ), wp_timezone_string() ) );
					?>
				</p>
			</div>

			<div class="pp-field pp-field-row">
				<label class="pp-label" for="pickpoll-max"><?php esc_html_e( 'Options per voter', 'pixvote' ); ?></label>
				<?php pickpoll_stepper( 'pickpoll-max', 'max_choices', $poll['max_choices'], 1, 50 ); ?>
				<p class="pp-help"><?php esc_html_e( '1 = visitors pick a single option. A higher number lets them pick several, e.g. their top 3.', 'pixvote' ); ?></p>
			</div>
		</section>

		<section class="pp-group">
			<?php pickpoll_group_title( 'chart-bar', __( 'Results', 'pixvote' ) ); ?>
			<?php
			pickpoll_choice_group( 'results_mode', $poll['results_mode'], array(
				'after_vote' => array( __( 'Visible', 'pixvote' ), __( 'Show to visitors right after they vote', 'pixvote' ) ),
				'admin_only' => array( __( 'Hidden', 'pixvote' ), __( 'Keep hidden (admin only)', 'pixvote' ) ),
			), 'card' );
			?>

			<div class="pp-field">
				<span class="pp-label"><?php esc_html_e( 'Order of results', 'pixvote' ); ?></span>
				<?php
				pickpoll_choice_group( 'results_order', $poll['results_order'], array(
					'keep' => array( __( 'My order', 'pixvote' ), __( 'In the order I added the options', 'pixvote' ) ),
					'rank' => array( __( 'Ranking', 'pixvote' ), __( 'Most votes first, with place numbers', 'pixvote' ) ),
				), 'card' );
				?>
			</div>
		</section>

		<section class="pp-group">
			<?php pickpoll_group_title( 'share', __( 'Sharing and limits', 'pixvote' ) ); ?>
			<?php pickpoll_switch( 'share', $poll['share'], __( 'Share buttons', 'pixvote' ), __( 'After voting, visitors can invite others through WhatsApp, X, Facebook, Instagram or a copied link.', 'pixvote' ) ); ?>

			<div class="pp-field pp-field-row">
				<label class="pp-label" for="pickpoll-ip"><?php esc_html_e( 'Votes per network connection', 'pixvote' ); ?></label>
				<?php pickpoll_stepper( 'pickpoll-ip', 'ip_limit', $poll['ip_limit'], 0, 100000 ); ?>
				<p class="pp-help"><?php esc_html_e( '0 = no limit (recommended). Each browser can vote only once anyway. A limit also blocks people who share a connection, such as an office or campus Wi-Fi.', 'pixvote' ); ?></p>
			</div>
		</section>

		<?php
		/**
		 * A place for add-ons to add their own groups of settings to the poll's settings box.
		 *
		 * @param array $poll The poll being edited.
		 */
		do_action( 'pickpoll_settings_groups', $poll );
		?>
	</div>
	<?php
}

function pickpoll_box_design( $post ) {
	$poll = pickpoll_admin_poll( $post );
	?>
	<div class="pp-side">
		<section class="pp-group">
			<?php pickpoll_group_title( 'art', __( 'Style', 'pixvote' ) ); ?>
			<?php pickpoll_style_picker( $poll['style'] ); ?>

			<div class="pp-field pp-field-row">
				<label class="pp-label" for="pickpoll-accent"><?php esc_html_e( 'Accent color', 'pixvote' ); ?></label>
				<input type="text" id="pickpoll-accent" name="pickpoll[accent]" value="<?php echo esc_attr( $poll['accent'] ); ?>" class="pickpoll-color" data-default-color="#1673c9">
			</div>
		</section>

		<section class="pp-group">
			<?php pickpoll_group_title( 'grid-view', __( 'Layout', 'pixvote' ) ); ?>
			<p class="pp-help pp-textonly-note"><?php esc_html_e( 'This poll has no images, so it is shown as a written list. Column, shape and image settings apply once an option has an image.', 'pixvote' ); ?></p>
			<div class="pp-field pp-needs-images">
				<span class="pp-label"><?php esc_html_e( 'Columns', 'pixvote' ); ?></span>
				<?php pickpoll_choice_group( 'columns', (int) $poll['columns'], array( 2 => '2', 3 => '3', 4 => '4' ) ); ?>
				<p class="pp-help"><?php esc_html_e( 'Kept wherever there is room. In very narrow areas the number drops, and on phones the options are stacked.', 'pixvote' ); ?></p>
			</div>

			<div class="pp-field pp-needs-images">
				<span class="pp-label"><?php esc_html_e( 'Card shape', 'pixvote' ); ?></span>
				<?php
				pickpoll_choice_group( 'image_shape', $poll['image_shape'], array(
					'landscape' => __( 'Wide', 'pixvote' ),
					'square'    => __( 'Square', 'pixvote' ),
					'portrait'  => __( 'Tall', 'pixvote' ),
				) );
				?>
				<p class="pp-help"><?php esc_html_e( 'Pick the shape closest to your images: wide for photos, tall for posters and book covers.', 'pixvote' ); ?></p>
			</div>

			<div class="pp-field pp-needs-images">
				<span class="pp-label"><?php esc_html_e( 'Image display', 'pixvote' ); ?></span>
				<?php
				pickpoll_choice_group( 'image_fit', $poll['image_fit'], array(
					'cover'   => array( __( 'Fill', 'pixvote' ), __( 'Covers the whole card; edges that do not fit are cut off', 'pixvote' ) ),
					'contain' => array( __( 'Fit', 'pixvote' ), __( 'Shows the whole image; empty space may remain around it', 'pixvote' ) ),
				), 'card' );
				?>
			</div>

			<div class="pp-field">
				<span class="pp-label"><?php esc_html_e( 'Thank-you box', 'pixvote' ); ?></span>
				<?php
				pickpoll_choice_group( 'thanks_style', $poll['thanks_style'], array(
					'bold' => array( __( 'Bold', 'pixvote' ), __( 'A colourful green box with a lively tick', 'pixvote' ) ),
					'soft' => array( __( 'Soft', 'pixvote' ), __( 'A calm, pale box that blends into the page', 'pixvote' ) ),
				), 'card' );
				?>
				<p class="pp-help"><?php esc_html_e( 'The box visitors see right after voting.', 'pixvote' ); ?></p>
			</div>
		</section>

		<section class="pp-group">
			<?php pickpoll_group_title( 'star-filled', __( 'Extras', 'pixvote' ) ); ?>
			<?php
			pickpoll_switch( 'show_title', $poll['show_title'], __( 'Show the poll title', 'pixvote' ) );
			pickpoll_switch( 'countdown', $poll['countdown'], __( 'Countdown to the end date', 'pixvote' ) );
			pickpoll_switch( 'confetti', $poll['confetti'], __( 'Confetti after voting', 'pixvote' ) );
			?>
		</section>
	</div>
	<?php
}

function pickpoll_box_embed( $post ) {
	$code = '[pixvote id="' . (int) $post->ID . '"]';
	?>
	<p class="pp-help pp-help-top"><?php esc_html_e( 'Use the Pixvote block in the editor, or paste this shortcode:', 'pixvote' ); ?></p>
	<div class="pp-code">
		<input type="text" readonly class="code pickpoll-copy" value="<?php echo esc_attr( $code ); ?>" aria-label="<?php esc_attr_e( 'Shortcode', 'pixvote' ); ?>">
		<button type="button" class="pp-copy" data-copy="<?php echo esc_attr( $code ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span><?php esc_html_e( 'Copy', 'pixvote' ); ?></span></button>
	</div>
	<button type="button" class="pp-copy pp-copy-alt" data-copy="<?php echo esc_attr( '[pixvote id="' . (int) $post->ID . '" text="no"]' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span><?php esc_html_e( 'Copy shortcode without the title', 'pixvote' ); ?></span></button>
	<p class="pp-help pp-copy-alt-help"><?php esc_html_e( 'Hides the title, introduction and video; only the options are shown.', 'pixvote' ); ?></p>
	<?php if ( 'publish' !== $post->post_status ) : ?>
		<p class="description"><?php esc_html_e( 'Publish the poll to make it visible to visitors.', 'pixvote' ); ?></p>
	<?php endif; ?>

	<?php
	// Someone else's unpublished page is not named to people who may not open it.
	$used = array_filter( pickpoll_find_usage( $post->ID ), function ( $item ) {
		return 'publish' === $item->post_status || current_user_can( 'edit_post', $item->ID );
	} );
	?>
	<p class="pickpoll-used-title"><strong><?php esc_html_e( 'Used on', 'pixvote' ); ?></strong></p>
	<?php if ( ! $used ) : ?>
		<p class="description"><?php esc_html_e( 'This poll has not been added to any page yet.', 'pixvote' ); ?></p>
	<?php else : ?>
		<ul class="pickpoll-used">
			<?php foreach ( $used as $item ) : ?>
				<li>
					<?php if ( current_user_can( 'edit_post', $item->ID ) ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( $item->ID ) ); ?>"><?php echo esc_html( '' !== $item->post_title ? $item->post_title : __( '(no title)', 'pixvote' ) ); ?></a>
					<?php else : ?>
						<?php echo esc_html( '' !== $item->post_title ? $item->post_title : __( '(no title)', 'pixvote' ) ); ?>
					<?php endif; ?>
					<?php if ( 'publish' === $item->post_status ) : ?>
						· <a href="<?php echo esc_url( get_permalink( $item->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'pixvote' ); ?></a>
					<?php else : ?>
						· <span class="description"><?php esc_html_e( 'not published', 'pixvote' ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php
}

/** Small results summary in the editor's side column; the full numbers live on the results page. */
function pickpoll_box_summary( $post ) {
	$poll    = pickpoll_admin_poll( $post );
	$results = pickpoll_results( $poll, true );
	$leader  = pickpoll_leader( $results );
	?>
	<p class="pickpoll-total">
		<?php
		echo wp_kses(
			sprintf(
				/* translators: %s: number of voters */
				_n( '%s voter', '%s voters', $results['total'], 'pixvote' ),
				'<strong>' . esc_html( number_format_i18n( $results['total'] ) ) . '</strong>'
			),
			array( 'strong' => array() )
		);
		?>
	</p>
	<?php if ( $leader ) : ?>
		<div class="pp-card-leader">
			<div class="pp-card-leader-row">
				<span><?php esc_html_e( 'Leading', 'pixvote' ); ?>: <strong><?php echo esc_html( $leader['label'] ); ?></strong></span>
				<b><bdi><?php echo esc_html( number_format_i18n( $leader['percent'], 1 ) ); ?>%</bdi></b>
			</div>
			<div class="pickpoll-meter"><span style="width: <?php echo esc_attr( min( 100, $leader['percent'] ) ); ?>%"></span></div>
		</div>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'No votes yet.', 'pixvote' ); ?></p>
	<?php endif; ?>
	<a class="pp-btn pp-btn-block" href="<?php echo esc_url( pickpoll_results_url( $post->ID ) ); ?>"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span> <?php esc_html_e( 'See the results', 'pixvote' ); ?></a>
	<?php
}

/* ---------- Save and preview ---------- */

/**
 * A submitted value for a plain text or address field. wp_kses_post() writes a bare "&" as "&amp;", which
 * only belongs in HTML; this turns it back. Always clean the answer with the field's own sanitizer afterwards.
 */
function pickpoll_plain( $value ) {
	return is_scalar( $value ) ? wp_specialchars_decode( (string) $value, ENT_QUOTES ) : '';
}

/**
 * Builds the settings array from the submitted editor form.
 * The caller has verified the nonce and the user's permission.
 */
function pickpoll_sanitize_form() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce and permission checked by the caller.
	// Every submitted value goes through wp_kses_post() on reading (allowed HTML only), so add-ons never
	// receive raw input; each field is then narrowed further below to the exact value it may hold.
	$in = isset( $_POST['pickpoll'] ) && is_array( $_POST['pickpoll'] ) ? map_deep( wp_unslash( $_POST['pickpoll'] ), 'wp_kses_post' ) : array();
	$s  = pickpoll_defaults();

	$s['status']        = ( isset( $in['status'] ) && 'closed' === $in['status'] ) ? 'closed' : 'open';
	$s['results_mode']  = ( isset( $in['results_mode'] ) && 'admin_only' === $in['results_mode'] ) ? 'admin_only' : 'after_vote';
	$s['results_order'] = ( isset( $in['results_order'] ) && 'rank' === $in['results_order'] ) ? 'rank' : 'keep';
	$s['ip_limit']      = isset( $in['ip_limit'] ) ? min( 100000, absint( $in['ip_limit'] ) ) : 0;
	$s['max_choices']   = isset( $in['max_choices'] ) ? min( 50, max( 1, absint( $in['max_choices'] ) ) ) : 1;
	$s['share']         = empty( $in['share'] ) ? 0 : 1;
	$s['show_title']    = empty( $in['show_title'] ) ? 0 : 1;
	$s['columns']       = isset( $in['columns'] ) ? min( 4, max( 2, absint( $in['columns'] ) ) ) : 2;
	$s['image_fit']     = ( isset( $in['image_fit'] ) && 'contain' === $in['image_fit'] ) ? 'contain' : 'cover';
	$s['thanks_style']  = ( isset( $in['thanks_style'] ) && 'soft' === $in['thanks_style'] ) ? 'soft' : 'bold';
	$s['image_shape']   = ( isset( $in['image_shape'] ) && in_array( $in['image_shape'], array( 'square', 'portrait' ), true ) ) ? $in['image_shape'] : 'landscape';
	$s['style']         = ( isset( $in['style'] ) && isset( pickpoll_styles()[ sanitize_key( $in['style'] ) ] ) ) ? sanitize_key( $in['style'] ) : 'classic';
	$s['countdown']     = empty( $in['countdown'] ) ? 0 : 1;
	$s['confetti']      = empty( $in['confetti'] ) ? 0 : 1;

	$accent      = isset( $in['accent'] ) ? sanitize_hex_color( pickpoll_plain( $in['accent'] ) ) : '';
	$s['accent'] = $accent ? $accent : '#1673c9';

	$end           = isset( $in['end_date'] ) ? sanitize_text_field( pickpoll_plain( $in['end_date'] ) ) : '';
	$s['end_date'] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $end ) ? $end : '';

	$s['eyebrow']   = isset( $in['eyebrow'] ) ? sanitize_text_field( pickpoll_plain( $in['eyebrow'] ) ) : '';
	$s['intro']     = isset( $in['intro'] ) ? wp_kses_post( $in['intro'] ) : '';
	$s['video_url'] = isset( $in['video_url'] ) ? esc_url_raw( trim( pickpoll_plain( $in['video_url'] ) ) ) : '';
	$s['heading']   = isset( $in['heading'] ) ? sanitize_text_field( pickpoll_plain( $in['heading'] ) ) : '';
	$s['hint']      = isset( $in['hint'] ) ? sanitize_textarea_field( pickpoll_plain( $in['hint'] ) ) : '';
	$s['button']    = isset( $in['button'] ) ? sanitize_text_field( pickpoll_plain( $in['button'] ) ) : '';
	$s['thanks']    = isset( $in['thanks'] ) ? sanitize_textarea_field( pickpoll_plain( $in['thanks'] ) ) : '';

	$ids       = isset( $_POST['pickpoll_choice_id'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['pickpoll_choice_id'] ) ) : array();
	$labels    = isset( $_POST['pickpoll_choice_label'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['pickpoll_choice_label'] ) ) : array();
	$image_ids = isset( $_POST['pickpoll_choice_image_id'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['pickpoll_choice_image_id'] ) ) : array();
	$images    = isset( $_POST['pickpoll_choice_image'] ) ? array_map( 'esc_url_raw', (array) wp_unslash( $_POST['pickpoll_choice_image'] ) ) : array();
	$seen      = array();
	// phpcs:enable

	foreach ( $labels as $i => $label ) {
		$image_id = isset( $image_ids[ $i ] ) ? $image_ids[ $i ] : 0;
		$image    = isset( $images[ $i ] ) ? $images[ $i ] : '';
		if ( '' === $label && ! $image_id && '' === $image ) {
			continue;
		}
		$id = isset( $ids[ $i ] ) ? $ids[ $i ] : '';
		if ( '' === $id || isset( $seen[ $id ] ) ) {
			$id = 'c' . strtolower( wp_generate_password( 8, false ) );
		}
		$seen[ $id ]    = true;
		$s['choices'][] = array(
			'id'       => $id,
			/* translators: %d: option number */
			'label'    => '' === $label ? sprintf( __( 'Option %d', 'pixvote' ), count( $s['choices'] ) + 1 ) : $label,
			'image_id' => $image_id,
			'image'    => $image,
		);
	}

	/**
	 * Lets add-ons save their own poll settings (the keys they added through pickpoll_defaults).
	 *
	 * @param array $s  The cleaned settings so far.
	 * @param array $in The submitted form values, unslashed and cleaned with wp_kses_post().
	 */
	$s = (array) apply_filters( 'pickpoll_sanitize_poll', $s, $in );

	return $s;
}

add_action( 'save_post_pickpoll', function ( $post_id ) {
	if ( ! isset( $_POST['pickpoll_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pickpoll_nonce'] ) ), 'pickpoll_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, '_pickpoll', wp_slash( pickpoll_sanitize_form() ) );
	if ( ! get_post_meta( $post_id, '_pickpoll_round', true ) ) {
		update_post_meta( $post_id, '_pickpoll_round', 1 );
	}
} );

/**
 * The style sheets and scripts of the preview frame, printed by WordPress from the same registered
 * handles the public pages use. The frame is a page of its own, so they cannot come from the admin page.
 *
 * @param array $poll The poll being previewed (unsaved form values).
 * @return array { styles, scripts } - ready-made tags.
 */
function pickpoll_preview_assets( $poll ) {
	$styles = array_merge( array( 'pickpoll' ), array_map( 'sanitize_key', array_keys( pickpoll_extra_stylesheets() ) ) );
	wp_add_inline_style( 'pickpoll', 'html{background:#fff}body{margin:0;padding:28px 24px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",sans-serif}.pkp{margin-bottom:0}@media (max-width:480px){body{padding:16px 12px}}.pp-preview-empty{margin:60px 0;text-align:center;color:#646970;font-size:15px}' );

	// The texts were registered in this user's language; the preview shows them in the site's.
	wp_script_add_data( 'pickpoll', 'data', '' );
	wp_localize_script( 'pickpoll', 'PickPollConfig', pickpoll_script_config() );
	$scripts = array( 'pickpoll' );
	/**
	 * Scripts of add-ons that the preview needs, as URLs; they load after Pixvote's own script.
	 *
	 * @param array $scripts URLs.
	 * @param array $poll    The poll being previewed (unsaved form values).
	 */
	foreach ( array_filter( array_map( 'esc_url_raw', (array) apply_filters( 'pickpoll_preview_scripts', array(), $poll ) ) ) as $i => $src ) {
		$handle = 'pickpoll-preview-' . sanitize_key( $i );
		wp_register_script( $handle, $src, array( 'pickpoll' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the add-on puts its own version in the address.
		$scripts[] = $handle;
	}

	array_map( 'wp_enqueue_style', $styles );
	array_map( 'wp_enqueue_script', $scripts );

	$out = array();
	ob_start();
	wp_print_styles( $styles );
	$out['styles'] = ob_get_clean();
	ob_start();
	wp_print_scripts( $scripts );
	$out['scripts'] = ob_get_clean();
	return $out;
}

/**
 * Live preview: renders the unsaved form as a complete page for the editor's
 * preview frame. Nothing is stored.
 */
add_action( 'wp_ajax_pickpoll_preview', function () {
	check_ajax_referer( 'pickpoll_preview', 'pickpoll_preview_nonce' );
	$post_id = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0;
	if ( ! $post_id || 'pickpoll' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array(), 403 );
	}

	// The form holds the texts of the site's main language, so the buttons around them are shown in that
	// language too, whatever language this user reads the admin screens in.
	$switched = switch_to_locale( get_locale() );

	$poll                = pickpoll_sanitize_form();
	$poll['id']          = $post_id;
	$poll['round']       = 1;
	$poll['post_status'] = 'publish';
	$poll['status']      = 'open';
	$poll['title']       = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : '';

	if ( count( $poll['choices'] ) < 2 ) {
		$body = '<p class="pp-preview-empty">' . esc_html__( 'Add at least two options to see the preview.', 'pixvote' ) . '</p>';
	} else {
		$body = pickpoll_render_poll( $poll, true, '', true );
	}

	$assets = pickpoll_preview_assets( $poll );
	$html   = '<!DOCTYPE html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"' . ( is_rtl() ? ' dir="rtl"' : '' ) . '><head><meta charset="utf-8">';
	$html  .= '<meta name="viewport" content="width=device-width, initial-scale=1">' . $assets['styles'];
	$html  .= '</head><body>' . $body . $assets['scripts'] . '</body></html>';
	if ( $switched ) {
		restore_previous_locale();
	}

	wp_send_json_success( array( 'html' => $html, 'empty' => count( $poll['choices'] ) < 2 ) );
} );
