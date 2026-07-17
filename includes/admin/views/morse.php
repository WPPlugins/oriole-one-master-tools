<?php
/**
 * Admin morse settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Morse Tool Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control whether the Morse module is active and how it behaves for visitors.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="morse" />
		<?php do_settings_sections( 'oomt-dashboard-morse' ); ?>
		<?php submit_button( __( 'Save Morse Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
