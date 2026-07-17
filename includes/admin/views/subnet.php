<?php
/**
 * Admin subnet settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Subnet Calculator Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Choose which subnet explanations and advanced details are shown by default.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="subnet" />
		<?php do_settings_sections( 'oomt-dashboard-subnet' ); ?>
		<?php submit_button( __( 'Save Subnet Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
