<?php
/**
 * Subnet divider view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Use the Subnet Split Calculator to divide an IPv4 network into equal subnets and instantly review each network range, usable host range, and broadcast address. It is ideal for VLAN planning, lab exercises, and production network design.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-divide-form" data-action="oomt_subnet_divide" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>
		<div class="oomt-grid two-col">
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-network-cidr' ); ?>"><?php esc_html_e( 'Network (CIDR notation)', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-network-cidr' ); ?>" type="text" name="network_cidr" placeholder="192.168.1.0/24" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-num-subnets' ); ?>"><?php esc_html_e( 'Number of equal subnets', 'oriole-one-master-tools' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id . '-num-subnets' ); ?>" name="num_subnets" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>">
					<option value="2"><?php esc_html_e( '2 subnets (+1 bit)', 'oriole-one-master-tools' ); ?></option>
					<option value="4" selected="selected"><?php esc_html_e( '4 subnets (+2 bits)', 'oriole-one-master-tools' ); ?></option>
					<option value="8"><?php esc_html_e( '8 subnets (+3 bits)', 'oriole-one-master-tools' ); ?></option>
					<option value="16"><?php esc_html_e( '16 subnets (+4 bits)', 'oriole-one-master-tools' ); ?></option>
					<option value="32"><?php esc_html_e( '32 subnets (+5 bits)', 'oriole-one-master-tools' ); ?></option>
					<option value="64"><?php esc_html_e( '64 subnets (+6 bits)', 'oriole-one-master-tools' ); ?></option>
					<option value="128"><?php esc_html_e( '128 subnets (+7 bits)', 'oriole-one-master-tools' ); ?></option>
					<option value="256"><?php esc_html_e( '256 subnets (+8 bits)', 'oriole-one-master-tools' ); ?></option>
				</select>
			</div>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Split Network', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-subnet-divider-results">
			<div class="oomt-subnet-divider-meta">
				<div class="oomt-result-field">
					<label for="<?php echo esc_attr( $instance_id . '-new-mask' ); ?>"><?php esc_html_e( 'New Subnet Mask', 'oriole-one-master-tools' ); ?></label>
					<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-new-mask' ); ?>" type="text" readonly data-output="new_subnet_mask" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-new-mask' ); ?>" aria-label="<?php esc_attr_e( 'Copy New Subnet Mask', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
				</div>
				<div class="oomt-result-field">
					<label for="<?php echo esc_attr( $instance_id . '-hosts-per-subnet' ); ?>"><?php esc_html_e( 'Hosts per Subnet', 'oriole-one-master-tools' ); ?></label>
					<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-hosts-per-subnet' ); ?>" type="text" readonly data-output="hosts_per_subnet" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-hosts-per-subnet' ); ?>" aria-label="<?php esc_attr_e( 'Copy Hosts per Subnet', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
				</div>
				<div class="oomt-result-field">
					<label for="<?php echo esc_attr( $instance_id . '-block-size' ); ?>"><?php esc_html_e( 'Total Addresses per Subnet', 'oriole-one-master-tools' ); ?></label>
					<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-block-size' ); ?>" type="text" readonly data-output="address_block_size" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-block-size' ); ?>" aria-label="<?php esc_attr_e( 'Copy Total Addresses per Subnet', 'oriole-one-master-tools' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
				</div>
			</div>

			<div class="oomt-result-html oomt-divide-output" aria-live="polite" hidden></div>
		</div>
	</form>
</div>
