<?php
/**
 * Admin dashboard overview view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$oomt_shortcodes = array(
	array(
		'label'       => __( 'Morse Converter', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_morse]',
		'setting_key' => 'morse_enabled',
		'tab'         => 'morse',
	),
	array(
		'label'       => __( 'IP Subnet Calculator', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_subnet]',
		'setting_key' => 'subnet_enabled',
		'tab'         => 'subnet',
	),
	array(
		'label'       => __( 'Subnet Split Calculator', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_subnet_divider]',
		'setting_key' => 'subnet_enabled',
		'tab'         => 'subnet',
	),
	array(
		'label'       => __( 'Text Cleaner', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_clean]',
		'setting_key' => 'cleaner_enabled',
		'tab'         => 'cleaner',
	),
	array(
		'label'       => __( 'Hash Generator', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_hash]',
		'setting_key' => 'hash_enabled',
		'tab'         => 'hash',
	),
	array(
		'label'       => __( 'DNS Lookup', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_dns]',
		'setting_key' => 'dns_enabled',
		'tab'         => 'dns',
	),
	array(
		'label'       => __( 'Text Compare', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_text_compare]',
		'setting_key' => 'text_compare_enabled',
		'tab'         => 'text_compare',
	),
	array(
		'label'       => __( 'Password Generator', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_password_generator]',
		'setting_key' => 'password_generator_enabled',
		'tab'         => 'password',
	),
	array(
		'label'       => __( 'What Is My Public IP', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_public_ip]',
		'setting_key' => 'public_ip_enabled',
		'tab'         => 'public_ip',
	),
	array(
		'label'       => __( 'IP Lookup', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_ip_lookup]',
		'setting_key' => 'ip_lookup_enabled',
		'tab'         => 'ip_lookup',
	),
	array(
		'label'       => __( 'All-in-One Tools Suite', 'oriole-one-master-tools' ),
		'shortcode'   => '[oomt_tools]',
		'setting_key' => '',
		'tab'         => 'settings',
	),
);
?>
<div class="oomt-admin-grid two-col">
	<div class="oomt-admin-card">
		<h2><?php esc_html_e( 'Plugin Overview', 'oriole-one-master-tools' ); ?></h2>
		<p><?php esc_html_e( 'OrioleOne Master Tools provides modular utilities for Morse conversion, IPv4 subnet calculation and splitting, text cleaning, text comparison, hashing, safe public DNS lookups, password generation, public IP detection, and IP lookup.', 'oriole-one-master-tools' ); ?></p>
		<ul class="oomt-admin-list">
			<li><?php esc_html_e( 'Use the sidebar menu to enable or disable individual modules.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Adjust defaults without editing code.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Keep conditional asset loading enabled in Global Settings so assets load only on pages with shortcodes.', 'oriole-one-master-tools' ); ?></li>
		</ul>
	</div>

	<div class="oomt-admin-card">
		<h2><?php esc_html_e( 'Usage Instructions', 'oriole-one-master-tools' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Select the module you want to configure from the sidebar menu.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Adjust the defaults and click Save Changes.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Copy a shortcode below and paste it into any page, post, or block.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Preview the page on the front end to verify the module behavior.', 'oriole-one-master-tools' ); ?></li>
		</ol>
	</div>
</div>

<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Available Shortcodes & Module Status', 'oriole-one-master-tools' ); ?></h2>
	<?php
	$oomt_any_module_enabled = false;
	foreach ( $oomt_shortcodes as $oomt_check_item ) {
		if ( '' !== $oomt_check_item['setting_key'] && (bool) OOMT_Admin_Settings::get_setting( $oomt_check_item['setting_key'], 1 ) ) {
			$oomt_any_module_enabled = true;
			break;
		}
	}
	?>
	<ul class="oomt-admin-shortcodes">
		<?php foreach ( $oomt_shortcodes as $oomt_item ) : ?>
			<?php
			$oomt_is_enabled = '' === $oomt_item['setting_key']
				? $oomt_any_module_enabled
				: (bool) OOMT_Admin_Settings::get_setting( $oomt_item['setting_key'], 1 );
			$oomt_tab_url    = add_query_arg(
				array(
					'page' => 'oomt-dashboard',
					'tab'  => $oomt_item['tab'],
				),
				admin_url( 'admin.php' )
			);
			/* translators: %s: shortcode tag such as [oomt_morse]. */
			$oomt_copy_aria = sprintf( __( 'Copy %s shortcode', 'oriole-one-master-tools' ), $oomt_item['shortcode'] );
			/* translators: %s: module display name such as Morse Converter. */
			$oomt_config_aria = sprintf( __( 'Configure %s', 'oriole-one-master-tools' ), $oomt_item['label'] );
			?>
			<li class="oomt-shortcode-row">
				<span class="oomt-shortcode-name"><?php echo esc_html( $oomt_item['label'] ); ?></span>
				<code class="oomt-shortcode-code"><?php echo esc_html( $oomt_item['shortcode'] ); ?></code>
				<span class="oomt-status-badge <?php echo esc_attr( $oomt_is_enabled ? 'is-enabled' : 'is-disabled' ); ?>">
					<?php echo esc_html( $oomt_is_enabled ? __( 'Enabled', 'oriole-one-master-tools' ) : __( 'Disabled', 'oriole-one-master-tools' ) ); ?>
				</span>
				<span class="oomt-shortcode-actions">
					<button type="button" class="button button-small oomt-admin-copy" data-copy-text="<?php echo esc_attr( $oomt_item['shortcode'] ); ?>" aria-label="<?php echo esc_attr( $oomt_copy_aria ); ?>">
						<?php esc_html_e( 'Copy', 'oriole-one-master-tools' ); ?>
					</button>
					<a class="button button-small button-link" href="<?php echo esc_url( $oomt_tab_url ); ?>" aria-label="<?php echo esc_attr( $oomt_config_aria ); ?>">
						<?php esc_html_e( 'Configure', 'oriole-one-master-tools' ); ?>
					</a>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
