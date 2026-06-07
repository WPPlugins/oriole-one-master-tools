<?php
/**
 * Admin text compare settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Text Compare Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control whether the text compare module is active and set comparison defaults.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="text_compare" />
		<?php do_settings_sections( 'oomt-dashboard-text_compare' ); ?>
		<?php submit_button( __( 'Save Text Compare Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
