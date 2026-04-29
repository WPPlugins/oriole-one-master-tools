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
<div class="oomt-tool-card<?php echo esc_attr( $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<span class="oomt-tool-kicker"><?php esc_html_e( 'Network Utility', 'oriole-one-master-tools' ); ?></span>
		<h3><?php esc_html_e( 'Divide Network into Subnets', 'oriole-one-master-tools' ); ?></h3>
		<p><?php esc_html_e( 'Split a CIDR network into equal subnets and review the result in a clean, readable layout.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-divide-form" data-action="oomt_subnet_divide" novalidate>
		<?php wp_nonce_field( 'oomt_nonce', 'oomt_front_nonce' ); ?>
		<div class="oomt-grid two-col">
			<div>
				<label class="oomt-hidden-label" for="<?php echo esc_attr( $instance_id . '-network-cidr' ); ?>"><?php esc_html_e( 'Network (CIDR notation)', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-network-cidr' ); ?>" type="text" name="network_cidr" placeholder="192.168.1.0/24" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
			<div>
				<label class="oomt-hidden-label" for="<?php echo esc_attr( $instance_id . '-num-subnets' ); ?>"><?php esc_html_e( 'Number of subnets', 'oriole-one-master-tools' ); ?></label>
				<input id="<?php echo esc_attr( $instance_id . '-num-subnets' ); ?>" type="number" name="num_subnets" min="2" max="256" value="4" placeholder="Number of subnets" inputmode="numeric" required aria-required="true" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>" />
			</div>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Divide', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-subnet-divider-results">
			<div class="oomt-subnet-divider-meta">
				<div class="oomt-result-field">
					<label for="<?php echo esc_attr( $instance_id . '-new-mask' ); ?>"><?php esc_html_e( 'New Subnet Mask', 'oriole-one-master-tools' ); ?></label>
					<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-new-mask' ); ?>" type="text" readonly data-output="new_subnet_mask" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-new-mask' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
				</div>
				<div class="oomt-result-field">
					<label for="<?php echo esc_attr( $instance_id . '-hosts-per-subnet' ); ?>"><?php esc_html_e( 'Hosts per Subnet', 'oriole-one-master-tools' ); ?></label>
					<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-hosts-per-subnet' ); ?>" type="text" readonly data-output="hosts_per_subnet" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-hosts-per-subnet' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
				</div>
				<div class="oomt-result-field">
					<label for="<?php echo esc_attr( $instance_id . '-block-size' ); ?>"><?php esc_html_e( 'Addresses per Subnet', 'oriole-one-master-tools' ); ?></label>
					<div class="oomt-field-row"><input id="<?php echo esc_attr( $instance_id . '-block-size' ); ?>" type="text" readonly data-output="address_block_size" /><button type="button" class="oomt-copy-btn" data-target="#<?php echo esc_attr( $instance_id . '-block-size' ); ?>"><?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?></button></div>
				</div>
			</div>

			<div class="oomt-result-html oomt-divide-output" aria-live="polite" hidden></div>
		</div>
	</form>
</div>
