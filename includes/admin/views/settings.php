<?php
/**
 * Admin global settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-grid two-col">
	<div class="oomt-admin-card">
		<h2><?php esc_html_e( 'Global Settings', 'oriole-one-master-tools' ); ?></h2>
		<p><?php esc_html_e( 'Manage shared behavior such as dark mode, AJAX usage, and conditional asset loading.', 'oriole-one-master-tools' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'oomt_settings_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="settings" />
			<?php do_settings_sections( 'oomt-dashboard-settings' ); ?>
			<?php submit_button( __( 'Save Global Settings', 'oriole-one-master-tools' ) ); ?>
		</form>
	</div>

	<div class="oomt-admin-card">
		<h2><?php esc_html_e( 'Reset Settings', 'oriole-one-master-tools' ); ?></h2>
		<p><?php esc_html_e( 'Use this to restore the plugin configuration to the default values.', 'oriole-one-master-tools' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="oomt_reset_settings" />
			<?php wp_nonce_field( 'oomt_reset_settings' ); ?>
			<?php submit_button( __( 'Reset Settings', 'oriole-one-master-tools' ), 'delete oomt-reset-button', 'submit', false ); ?>
		</form>
	</div>
</div>
