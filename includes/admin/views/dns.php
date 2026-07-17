<?php
/**
 * Admin DNS lookup settings view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'DNS Lookup Settings', 'oriole-one-master-tools' ); ?></h2>
	<p><?php esc_html_e( 'Control whether the DNS record lookup tool is available and set the default record type.', 'oriole-one-master-tools' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'oomt_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( OOMT_Admin_Settings::OPTION_KEY . '[_page]' ); ?>" value="dns" />
		<?php do_settings_sections( 'oomt-dashboard-dns' ); ?>
		<?php submit_button( __( 'Save DNS Settings', 'oriole-one-master-tools' ) ); ?>
	</form>
</div>
