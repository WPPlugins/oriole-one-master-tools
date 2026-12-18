<?php
/**
 * Hash module view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Generate text hashes using MD5, SHA1, SHA256, or SHA512 for checksums, data integrity checks, and text-comparison workflows. Note: MD5 and SHA1 are legacy algorithms and are not suitable for password storage or modern cryptographic security.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="hash" data-action="oomt_hash_generate" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>
		<label class="oomt-hidden-label" for="<?php echo esc_attr( $instance_id . '-text' ); ?>"><?php esc_html_e( 'Text to hash', 'oriole-one-master-tools' ); ?></label>
		<textarea id="<?php echo esc_attr( $instance_id . '-text' ); ?>" name="text" rows="6" class="oomt-input-text" placeholder="<?php echo esc_attr__( 'Enter text to hash...', 'oriole-one-master-tools' ); ?>" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>"></textarea>

		<label for="<?php echo esc_attr( $instance_id . '-hash-type' ); ?>"><?php esc_html_e( 'Hash type', 'oriole-one-master-tools' ); ?></label>
		<select id="<?php echo esc_attr( $instance_id . '-hash-type' ); ?>" name="hash_type" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>">
			<option value="md5" <?php selected( $default_hash_type, 'md5' ); ?>><?php esc_html_e( 'MD5', 'oriole-one-master-tools' ); ?></option>
			<option value="sha1" <?php selected( $default_hash_type, 'sha1' ); ?>><?php esc_html_e( 'SHA1', 'oriole-one-master-tools' ); ?></option>
			<option value="sha256" <?php selected( $default_hash_type, 'sha256' ); ?>><?php esc_html_e( 'SHA256', 'oriole-one-master-tools' ); ?></option>
			<option value="sha512" <?php selected( $default_hash_type, 'sha512' ); ?>><?php esc_html_e( 'SHA512', 'oriole-one-master-tools' ); ?></option>
			<option value="all" <?php selected( $default_hash_type, 'all' ); ?>><?php esc_html_e( 'All algorithms (MD5, SHA1, SHA256, SHA512)', 'oriole-one-master-tools' ); ?></option>
		</select>

		<div class="oomt-grid two-col">
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-expected' ); ?>"><?php esc_html_e( 'Compare with expected hash (optional)', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-expected' ); ?>" type="text" name="expected_hash" maxlength="256" placeholder="<?php echo esc_attr__( 'Paste expected hash to verify match…', 'oriole-one-master-tools' ); ?>" autocomplete="off" spellcheck="false" />
			</div>
			<div class="oomt-field-align-end">
				<label class="oomt-checkbox">
					<input type="checkbox" name="uppercase" value="1" />
					<span class="oomt-checkbox-text"><?php esc_html_e( 'Uppercase output', 'oriole-one-master-tools' ); ?></span>
				</label>
			</div>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Generate Hash', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Generated hash', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="5" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button>
		</div>

		<div class="oomt-result-html" aria-live="polite" hidden></div>
	</form>
</div>
