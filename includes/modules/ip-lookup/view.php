<?php
/**
 * IP lookup view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'IP Lookup is a fast and reliable online IP address lookup tool that helps you find detailed information for any valid IPv4 or IPv6 address. Instantly discover approximate location, ISP, ASN, timezone, country, region, and geographic coordinates.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="ip_lookup" data-action="oomt_ip_lookup" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>

		<label for="<?php echo esc_attr( $instance_id . '-ip' ); ?>"><?php esc_html_e( 'IPv4 or IPv6 address', 'oriole-one-master-tools' ); ?></label>
		<input id="<?php echo esc_attr( $instance_id . '-ip' ); ?>" type="text" name="ip" placeholder="8.8.8.8" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Lookup IP', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>
		<p class="oomt-privacy-note"><?php esc_html_e( 'Sends only the entered public IP address to ipwho.is (or ipapi.co as fallback) for lookup. Results are not stored.', 'oriole-one-master-tools' ); ?></p>

		<div class="oomt-subnet-field-grid">
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-country' ); ?>"><?php esc_html_e( 'Country', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-country' ); ?>" type="text" readonly data-output="country" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-country' ); ?>" aria-label="<?php esc_attr_e( 'Copy Country', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-region' ); ?>"><?php esc_html_e( 'Region', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-region' ); ?>" type="text" readonly data-output="region" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-region' ); ?>" aria-label="<?php esc_attr_e( 'Copy Region', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-city' ); ?>"><?php esc_html_e( 'City', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-city' ); ?>" type="text" readonly data-output="city" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-city' ); ?>" aria-label="<?php esc_attr_e( 'Copy City', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-isp' ); ?>"><?php esc_html_e( 'ISP', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-isp' ); ?>" type="text" readonly data-output="isp" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-isp' ); ?>" aria-label="<?php esc_attr_e( 'Copy ISP', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-asn' ); ?>"><?php esc_html_e( 'ASN', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-asn' ); ?>" type="text" readonly data-output="asn" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-asn' ); ?>" aria-label="<?php esc_attr_e( 'Copy ASN', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-timezone' ); ?>"><?php esc_html_e( 'Timezone', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-timezone' ); ?>" type="text" readonly data-output="timezone" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-timezone' ); ?>" aria-label="<?php esc_attr_e( 'Copy Timezone', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
			<div class="oomt-result-field"><label for="<?php echo esc_attr( $instance_id . '-coordinates' ); ?>"><?php esc_html_e( 'Coordinates', 'oriole-one-master-tools' ); ?></label><div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-coordinates' ); ?>" type="text" readonly data-output="coordinates" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-coordinates' ); ?>" aria-label="<?php esc_attr_e( 'Copy Coordinates', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div></div>
		</div>

		<div class="oomt-result-html" aria-live="polite" hidden></div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Lookup summary', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="7" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy Results', 'oriole-one-master-tools' ); ?></button>
		</div>
	</form>
</div>
