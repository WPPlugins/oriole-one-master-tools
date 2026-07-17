<?php
/**
 * Admin hash generator settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Hash Generator Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control whether the hash generator module is active and choose its default algorithm.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="hash" />
		<?php do_settings_sections( 'oomt-dashboard-hash' ); ?>
		<?php submit_button( __( 'Save Hash Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
