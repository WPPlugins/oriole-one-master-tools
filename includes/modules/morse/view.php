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
		<span class="oomt-tool-kicker"><?php esc_html_e( 'Encoding Utility', 'oriole-one-master-tools' ); ?></span>
		<h3><?php esc_html_e( 'Morse Converter', 'oriole-one-master-tools' ); ?></h3>
		<p><?php esc_html_e( 'Convert plain text to Morse code and back with one click.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="morse" novalidate>
		<?php wp_nonce_field( 'oomt_nonce', 'oomt_front_nonce' ); ?>
		<label class="oomt-hidden-label" for="<?php echo esc_attr( $instance_id . '-text' ); ?>"><?php esc_html_e( 'Enter text or Morse code', 'oriole-one-master-tools' ); ?></label>
		<textarea id="<?php echo esc_attr( $instance_id . '-text' ); ?>" name="text" rows="6" class="oomt-input-text oomt-morse-source" placeholder="<?php echo esc_attr__( 'Type here...', 'oriole-one-master-tools' ); ?>" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>"></textarea>

		<div class="oomt-grid two-col">
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-direction' ); ?>"><?php esc_html_e( 'Conversion mode', 'oriole-one-master-tools' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id . '-direction' ); ?>" name="direction">
					<option value="text_to_morse" <?php selected( $default_mode, 'text_to_morse' ); ?>><?php esc_html_e( 'Text → Morse', 'oriole-one-master-tools' ); ?></option>
					<option value="morse_to_text" <?php selected( $default_mode, 'morse_to_text' ); ?>><?php esc_html_e( 'Morse → Text', 'oriole-one-master-tools' ); ?></option>
				</select>
			</div>
			<?php if ( $show_live_preview ) : ?>
				<div class="oomt-live-preview-wrap">
					<span class="oomt-label"><?php esc_html_e( 'Live preview', 'oriole-one-master-tools' ); ?></span>
					<div class="oomt-live-preview" aria-live="polite"><?php esc_html_e( 'Preview updates as you type.', 'oriole-one-master-tools' ); ?></div>
				</div>
			<?php endif; ?>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Convert', 'oriole-one-master-tools' ); ?></button>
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
