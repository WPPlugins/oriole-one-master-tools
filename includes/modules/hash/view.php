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
		<p><?php esc_html_e( 'Generate secure hashes online using popular algorithms including MD5, SHA1, SHA256, and SHA512. This free Hash Generator tool helps developers and cybersecurity professionals create encrypted hash values for password verification, data integrity checks, digital signatures, and security testing quickly and securely.', 'oriole-one-master-tools' ); ?></p>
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
		</select>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Generate Hash', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Generated hash', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="5" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button>
		</div>
	</form>
</div>
