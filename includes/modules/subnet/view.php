<?php
/**
 * Subnet view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Calculate IP subnet ranges, CIDR notation, subnet masks, usable hosts, broadcast addresses, and network details instantly with this free IP Subnet Calculator. Perfect for network engineers, students, and IT professionals, the tool helps simplify IPv4 subnetting and network planning for routers, VLANs, and enterprise infrastructure.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="subnet" data-action="oomt_subnet_calculate" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>
		<div class="oomt-grid two-col">
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-ip' ); ?>"><?php esc_html_e( 'IPv4 address (or IP/CIDR)', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-ip' ); ?>" type="text" name="ip" placeholder="192.168.1.0" inputmode="decimal" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-cidr' ); ?>"><?php esc_html_e( 'CIDR prefix (0–32)', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-cidr' ); ?>" type="number" name="cidr" min="0" max="32" value="24" placeholder="24" inputmode="numeric" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
		</div>

		<label class="oomt-checkbox">
			<input type="checkbox" name="explain" value="1" <?php checked( $default_explanation ); ?> />
			<span class="oomt-checkbox-text"><?php esc_html_e( 'Explain results with binary breakdown', 'oriole-one-master-tools' ); ?></span>
		</label>
		<input type="hidden" name="advanced" value="<?php echo esc_attr( $show_advanced ? '1' : '0' ); ?>" />

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Calculate', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-summary' ); ?>"><?php esc_html_e( 'Subnet summary', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-summary' ); ?>" rows="5" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy Summary', 'oriole-one-master-tools' ); ?></button>
		</div>

		<div class="oomt-subnet-field-grid">
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-network' ); ?>"><?php esc_html_e( 'Network Address', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-network' ); ?>" type="text" readonly data-output="network_address" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-network' ); ?>" aria-label="<?php esc_attr_e( 'Copy Network Address', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-broadcast' ); ?>"><?php esc_html_e( 'Broadcast Address', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-broadcast' ); ?>" type="text" readonly data-output="broadcast" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-broadcast' ); ?>" aria-label="<?php esc_attr_e( 'Copy Broadcast Address', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-mask' ); ?>"><?php esc_html_e( 'Subnet Mask', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-mask' ); ?>" type="text" readonly data-output="subnet_mask" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-mask' ); ?>" aria-label="<?php esc_attr_e( 'Copy Subnet Mask', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-first' ); ?>"><?php esc_html_e( 'First Usable IP', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-first' ); ?>" type="text" readonly data-output="first_usable" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-first' ); ?>" aria-label="<?php esc_attr_e( 'Copy First Usable IP', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-last' ); ?>"><?php esc_html_e( 'Last Usable IP', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-last' ); ?>" type="text" readonly data-output="last_usable" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-last' ); ?>" aria-label="<?php esc_attr_e( 'Copy Last Usable IP', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
			</div>
			<div class="oomt-result-field">
				<label for="<?php echo esc_attr( $instance_id . '-hosts' ); ?>"><?php esc_html_e( 'Total Hosts', 'oriole-one-master-tools' ); ?></label>
				<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-hosts' ); ?>" type="text" readonly data-output="total_hosts" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-hosts' ); ?>" aria-label="<?php esc_attr_e( 'Copy Total Hosts', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
			</div>
		</div>

		<div class="oomt-result-html" aria-live="polite" hidden></div>
	</form>

</div>
