<?php
/**
 * Morse view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Convert text to Morse code and decode Morse code back into text instantly with this free Morse Code Translator. Useful for learning Morse code, educational activities, radio communication practice, and fun encoding tasks, the tool provides fast and accurate translations directly in your browser.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="morse" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>
		<label class="oomt-hidden-label" for="<?php echo esc_attr( $instance_id . '-text' ); ?>"><?php esc_html_e( 'Enter text or Morse code', 'oriole-one-master-tools' ); ?></label>
		<textarea id="<?php echo esc_attr( $instance_id . '-text' ); ?>" name="text" rows="6" class="oomt-input-text oomt-morse-source" placeholder="<?php echo esc_attr__( 'Type here...', 'oriole-one-master-tools' ); ?>" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>"></textarea>

		<fieldset class="oomt-morse-mode-group" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>">
			<legend class="oomt-label"><?php esc_html_e( 'Conversion mode', 'oriole-one-master-tools' ); ?></legend>
			<div class="oomt-option-grid oomt-morse-mode-options">
				<label class="oomt-checkbox" for="<?php echo esc_attr( $instance_id . '-direction-text-to-morse' ); ?>">
					<input id="<?php echo esc_attr( $instance_id . '-direction-text-to-morse' ); ?>" type="radio" name="direction" value="text_to_morse" <?php checked( $default_mode, 'text_to_morse' ); ?> />
					<span class="oomt-checkbox-text"><?php esc_html_e( 'Text → Morse', 'oriole-one-master-tools' ); ?></span>
				</label>
				<label class="oomt-checkbox" for="<?php echo esc_attr( $instance_id . '-direction-morse-to-text' ); ?>">
					<input id="<?php echo esc_attr( $instance_id . '-direction-morse-to-text' ); ?>" type="radio" name="direction" value="morse_to_text" <?php checked( $default_mode, 'morse_to_text' ); ?> />
					<span class="oomt-checkbox-text"><?php esc_html_e( 'Morse → Text', 'oriole-one-master-tools' ); ?></span>
				</label>
			</div>
		</fieldset>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Convert', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-swap-btn" data-oomt-morse-swap="1"><?php esc_html_e( 'Swap & Flip', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Result', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="6" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button>
		</div>
	</form>
</div>
