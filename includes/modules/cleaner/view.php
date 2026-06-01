<?php
/**
 * Cleaner view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Clean and format text instantly with this free Text Cleaner tool. Remove extra spaces, blank lines, duplicate lines, unwanted formatting, and messy pasted content in seconds. Ideal for writers, developers, students, and content creators who need quick and efficient text cleanup before publishing or processing data.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="cleaner" novalidate>
		<?php wp_nonce_field( 'oomt_nonce', 'oomt_front_nonce' ); ?>
		<label class="oomt-hidden-label" for="<?php echo esc_attr( $instance_id . '-text' ); ?>"><?php esc_html_e( 'Paste text to clean', 'oriole-one-master-tools' ); ?></label>
		<textarea id="<?php echo esc_attr( $instance_id . '-text' ); ?>" name="text" rows="7" class="oomt-input-text" placeholder="<?php echo esc_attr__( 'Paste messy text here...', 'oriole-one-master-tools' ); ?>" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>"></textarea>

		<div class="oomt-option-grid oomt-cleaner-options">
			<label class="oomt-checkbox"><input type="checkbox" name="strip_html" value="1" <?php checked( $default_strip_html ); ?> /><span class="oomt-checkbox-text"><?php esc_html_e( 'Strip HTML', 'oriole-one-master-tools' ); ?></span></label>
			<label class="oomt-checkbox"><input type="checkbox" name="strip_css" value="1" <?php checked( $default_strip_css ); ?> /><span class="oomt-checkbox-text"><?php esc_html_e( 'Strip CSS', 'oriole-one-master-tools' ); ?></span></label>
			<label class="oomt-checkbox"><input type="checkbox" name="special_chars" value="1" <?php checked( $default_strip_special ); ?> /><span class="oomt-checkbox-text"><?php esc_html_e( 'Strip special characters', 'oriole-one-master-tools' ); ?></span></label>
		</div>
		<input type="hidden" name="normalize_whitespace" value="<?php echo esc_attr( $default_normalize_whitespace ? '1' : '0' ); ?>" />

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Clean Text', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Clean result', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="7" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button>
		</div>
	</form>
</div>
