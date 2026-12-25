<?php
/**
 * Form controls shared by the poll editor and the settings page.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A labelled on/off switch for the side boxes. */
function pickpoll_switch( $name, $checked, $title, $help = '' ) {
	?>
	<label class="pp-switch">
		<input type="checkbox" name="pickpoll[<?php echo esc_attr( $name ); ?>]" value="1" <?php checked( $checked ); ?>>
		<span class="pp-switch-ui" aria-hidden="true"></span>
		<span class="pp-switch-text">
			<b><?php echo esc_html( $title ); ?></b>
			<?php if ( '' !== $help ) : ?><small><?php echo esc_html( $help ); ?></small><?php endif; ?>
		</span>
	</label>
	<?php
}

/**
 * Radio buttons drawn as a row of buttons ("segmented") or as a list of cards.
 *
 * @param array $options value => label, or value => array( label, description ).
 */
function pickpoll_choice_group( $name, $current, $options, $layout = 'seg' ) {
	echo '<div class="pp-' . esc_attr( $layout ) . 'r" role="radiogroup">';
	foreach ( $options as $value => $option ) {
		$label = is_array( $option ) ? $option[0] : $option;
		$help  = is_array( $option ) && isset( $option[1] ) ? $option[1] : '';
		?>
		<label class="pp-pick pp-pick-<?php echo esc_attr( $value ); ?>">
			<input type="radio" name="pickpoll[<?php echo esc_attr( $name ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php checked( (string) $current, (string) $value ); ?>>
			<span class="pp-pick-ui">
				<b><?php echo esc_html( $label ); ?></b>
				<?php if ( '' !== $help ) : ?><small><?php echo esc_html( $help ); ?></small><?php endif; ?>
			</span>
		</label>
		<?php
	}
	echo '</div>';
}

/** A number field with minus / plus buttons. */
function pickpoll_stepper( $id, $name, $value, $min, $max ) {
	?>
	<span class="pp-stepper">
		<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'Decrease', 'pixvote' ); ?>">−</button>
		<input type="number" id="<?php echo esc_attr( $id ); ?>" name="pickpoll[<?php echo esc_attr( $name ); ?>]" value="<?php echo (int) $value; ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" inputmode="numeric">
		<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'Increase', 'pixvote' ); ?>">+</button>
	</span>
	<?php
}

/** The looks as picture cards. */
function pickpoll_style_picker( $current ) {
	$looks = pickpoll_styles();
	echo '<div class="pp-styles">';
	foreach ( $looks as $key => $label ) :
		?>
		<label class="pp-style pp-style-<?php echo esc_attr( $key ); ?>">
			<input type="radio" name="pickpoll[style]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $current, $key ); ?>>
			<span class="pp-style-swatch" aria-hidden="true"><i></i><i></i></span>
			<span class="pp-style-name"><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	endforeach;
	echo '</div>';
}

/** A group heading with its icon, used in the side boxes and on the settings page. */
function pickpoll_group_title( $icon, $title ) {
	echo '<h3 class="pp-group-title"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $title ) . '</h3>';
}
