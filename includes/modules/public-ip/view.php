<?php
/**
 * Public IP view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'What Is My Public IP helps you instantly discover your current public IP address along with useful network details including IPv4 and IPv6 visibility, ISP information, and approximate location data.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="public_ip" data-action="oomt_public_ip_fetch" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Retrieve IP Details', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>
		<p class="oomt-privacy-note"><?php esc_html_e( 'Clicking Retrieve IP Details sends your public IP to ipwho.is (or ipapi.co as fallback) to look up network and approximate location details. Lookup results are not stored.', 'oriole-one-master-tools' ); ?></p>

		<div class="oomt-subnet-field-grid">
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-ipv4' ); ?>"><?php esc_html_e( 'Public IPv4', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-ipv4' ); ?>" type="text" readonly data-output="public_ipv4" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-ipv4' ); ?>" aria-label="<?php esc_attr_e( 'Copy Public IPv4', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy IP', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-ipv6' ); ?>"><?php esc_html_e( 'Public IPv6', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-ipv6' ); ?>" type="text" readonly data-output="public_ipv6" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-ipv6' ); ?>" aria-label="<?php esc_attr_e( 'Copy Public IPv6', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy IP', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-isp' ); ?>"><?php esc_html_e( 'ISP', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-isp' ); ?>" type="text" readonly data-output="isp" />
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-asn' ); ?>"><?php esc_html_e( 'ASN', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-asn' ); ?>" type="text" readonly data-output="asn" />
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-country' ); ?>"><?php esc_html_e( 'Country', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-country' ); ?>" type="text" readonly data-output="country" />
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-region-city' ); ?>"><?php esc_html_e( 'Region / City', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-region-city' ); ?>" type="text" readonly data-output="region_city" />
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-timezone' ); ?>"><?php esc_html_e( 'Timezone', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-timezone' ); ?>" type="text" readonly data-output="timezone" />
			</div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Summary', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="6" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy Summary', 'oriole-one-master-tools' ); ?></button>
		</div>
	</form>
</div>
