<?php
/**
 * Admin public IP settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'What Is My Public IP Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control whether public IP detection with geo and ISP information is available.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="public_ip" />
		<?php do_settings_sections( 'oomt-dashboard-public_ip' ); ?>
		<?php submit_button( __( 'Save Public IP Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
