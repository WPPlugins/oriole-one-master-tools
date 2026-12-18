<?php
/**
 * Password generator view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Password Generator lets you create strong, secure, and random passwords instantly for better account protection. Generate passwords with customizable length, symbols, numbers, uppercase, lowercase, and special character options to meet your exact security requirements.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope oomt-password-form" data-tool="password" data-action="oomt_password_generate" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>

		<?php $oomt_pw_length = max( 8, min( 128, (int) $default_length ) ); ?>
		<div class="oomt-grid two-col">
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-length' ); ?>"><?php esc_html_e( 'Password length', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-length' ); ?>" type="number" name="length" min="8" max="128" value="<?php echo esc_attr( (string) $oomt_pw_length ); ?>" data-password-length-number="1" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
				<div class="oomt-password-slider-row">
					<input type="range" class="oomt-password-range" min="8" max="128" value="<?php echo esc_attr( (string) $oomt_pw_length ); ?>" data-password-length-range="1" aria-label="<?php esc_attr_e( 'Password length slider', 'oriole-one-master-tools' ); ?>" />
					<div class="oomt-password-presets" role="group" aria-label="<?php esc_attr_e( 'Quick length presets', 'oriole-one-master-tools' ); ?>">
						<button type="button" class="oomt-preset-btn" data-password-preset="12">12</button>
						<button type="button" class="oomt-preset-btn" data-password-preset="16">16</button>
						<button type="button" class="oomt-preset-btn" data-password-preset="24">24</button>
						<button type="button" class="oomt-preset-btn" data-password-preset="32">32</button>
					</div>
				</div>
			</div>
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-count' ); ?>"><?php esc_html_e( 'Generate count', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-count' ); ?>" type="number" name="count" min="1" max="20" value="<?php echo esc_attr( (string) max( 1, min( 20, (int) $default_count ) ) ); ?>" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
		</div>

		<div class="oomt-option-grid">
			<label class="oomt-checkbox"><input type="checkbox" name="include_uppercase" value="1" checked /><span class="oomt-checkbox-text"><?php esc_html_e( 'Uppercase (A-Z)', 'oriole-one-master-tools' ); ?></span></label>
			<label class="oomt-checkbox"><input type="checkbox" name="include_lowercase" value="1" checked /><span class="oomt-checkbox-text"><?php esc_html_e( 'Lowercase (a-z)', 'oriole-one-master-tools' ); ?></span></label>
			<label class="oomt-checkbox"><input type="checkbox" name="include_numbers" value="1" checked /><span class="oomt-checkbox-text"><?php esc_html_e( 'Numbers (0-9)', 'oriole-one-master-tools' ); ?></span></label>
			<label class="oomt-checkbox"><input type="checkbox" name="include_symbols" value="1" checked /><span class="oomt-checkbox-text"><?php esc_html_e( 'Symbols (!@#$...)', 'oriole-one-master-tools' ); ?></span></label>
			<label class="oomt-checkbox"><input type="checkbox" name="exclude_similar" value="1" <?php checked( $default_exclude_similar ); ?> /><span class="oomt-checkbox-text"><?php esc_html_e( 'Exclude similar characters', 'oriole-one-master-tools' ); ?></span></label>
		</div>

		<div class="oomt-password-strength" aria-live="polite">
			<strong><?php esc_html_e( 'Strength:', 'oriole-one-master-tools' ); ?></strong>
			<span class="oomt-password-strength-badge" data-output="strength_label"><?php esc_html_e( 'Weak', 'oriole-one-master-tools' ); ?></span>
			<span class="oomt-password-entropy" data-output="entropy_text"></span>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Generate Passwords', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Generated passwords', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="6" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy All Passwords', 'oriole-one-master-tools' ); ?></button>
		</div>

		<div class="oomt-result-html" aria-live="polite" hidden></div>
	</form>
</div>
