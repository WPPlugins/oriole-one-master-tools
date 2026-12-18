<?php
/**
 * DNS module view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Check public DNS records for any domain instantly. Retrieve A, AAAA, MX, TXT, CNAME, NS, SOA, and CAA records with TTL details to troubleshoot domain configuration and verify email or SSL setup.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="dns" data-action="oomt_dns_lookup" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>
		<div class="oomt-dns-form-row">
			<div class="oomt-field-inline oomt-field-inline--wide">
				<label for="<?php echo esc_attr( $instance_id . '-domain' ); ?>"><?php esc_html_e( 'Domain name', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-domain' ); ?>" type="text" name="domain" placeholder="example.com" inputmode="url" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
			<div class="oomt-field-inline oomt-field-inline--narrow">
				<label for="<?php echo esc_attr( $instance_id . '-record' ); ?>"><?php esc_html_e( 'Record type', 'oriole-one-master-tools' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id . '-record' ); ?>" name="record_type" class="oomt-record-select" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>">
					<option value="A" <?php selected( $default_record_type, 'A' ); ?>><?php esc_html_e( 'A — IPv4 Address', 'oriole-one-master-tools' ); ?></option>
					<option value="AAAA" <?php selected( $default_record_type, 'AAAA' ); ?>><?php esc_html_e( 'AAAA — IPv6 Address', 'oriole-one-master-tools' ); ?></option>
					<option value="MX" <?php selected( $default_record_type, 'MX' ); ?>><?php esc_html_e( 'MX — Mail Server', 'oriole-one-master-tools' ); ?></option>
					<option value="TXT" <?php selected( $default_record_type, 'TXT' ); ?>><?php esc_html_e( 'TXT — Verification Text', 'oriole-one-master-tools' ); ?></option>
					<option value="CNAME" <?php selected( $default_record_type, 'CNAME' ); ?>><?php esc_html_e( 'CNAME — Alias', 'oriole-one-master-tools' ); ?></option>
					<option value="NS" <?php selected( $default_record_type, 'NS' ); ?>><?php esc_html_e( 'NS — Nameserver', 'oriole-one-master-tools' ); ?></option>
					<option value="SOA" <?php selected( $default_record_type, 'SOA' ); ?>><?php esc_html_e( 'SOA — Start of Authority', 'oriole-one-master-tools' ); ?></option>
					<option value="CAA" <?php selected( $default_record_type, 'CAA' ); ?>><?php esc_html_e( 'CAA — Certificate Authority', 'oriole-one-master-tools' ); ?></option>
				</select>
			</div>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'DNS Lookup', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'DNS results', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="6" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button>
		</div>

		<div class="oomt-result-html" aria-live="polite" hidden></div>

	</form>
</div>
