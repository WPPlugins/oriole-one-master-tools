<?php
/**
 * Admin IP lookup settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'IP Lookup Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control IP lookup availability and caching behavior for geo and ISP details.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="ip_lookup" />
		<?php do_settings_sections( 'oomt-dashboard-ip_lookup' ); ?>
		<?php submit_button( __( 'Save IP Lookup Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
