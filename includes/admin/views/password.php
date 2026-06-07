<?php
/**
 * Admin password generator settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Password Generator Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control whether secure password generation is available and set default output values.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="password" />
		<?php do_settings_sections( 'oomt-dashboard-password' ); ?>
		<?php submit_button( __( 'Save Password Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
