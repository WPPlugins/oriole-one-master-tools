<?php
/**
 * Admin cleaner settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Text Cleaner Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Define the default cleanup behavior used when visitors paste content into the tool.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="cleaner" />
		<?php do_settings_sections( 'oomt-dashboard-cleaner' ); ?>
		<?php submit_button( __( 'Save Cleaner Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
