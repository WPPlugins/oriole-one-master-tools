<?php
/**
 * Admin dashboard overview view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-admin-grid two-col">
	<div class="oomt-admin-card">
		<h2><?php esc_html_e( 'Plugin Overview', 'oriole-one-master-tools' ); ?></h2>
		<p><?php esc_html_e( 'Oriole One Master Tools provides modular utilities for Morse conversion, subnet calculation, text cleaning, hashing, and safe DNS lookups.', 'oriole-one-master-tools' ); ?></p>
		<ul class="oomt-admin-list">
			<li><?php esc_html_e( 'Use the tool-specific tabs to enable or disable modules.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Adjust defaults without editing code.', 'oriole-one-master-tools' ); ?></li>
			<li><?php esc_html_e( 'Save changes securely using the WordPress Settings API.', 'oriole-one-master-tools' ); ?></li>
		</ul>
	</div>

	<div class="oomt-admin-card">
		<h2><?php esc_html_e( 'Available Shortcodes', 'oriole-one-master-tools' ); ?></h2>
		<ul class="oomt-admin-shortcodes">
			<li><code>[oomt_morse]</code></li>
			<li><code>[oomt_subnet]</code></li>
			<li><code>[oomt_subnet_divider]</code></li>
			<li><code>[oomt_clean]</code></li>
			<li><code>[oomt_hash]</code></li>
			<li><code>[oomt_dns]</code></li>
			<li><code>[oomt_text_compare]</code></li>
			<li><code>[oomt_password_generator]</code></li>
			<li><code>[oomt_public_ip]</code></li>
			<li><code>[oomt_ip_lookup]</code></li>
			<li><code>[oomt_tools]</code></li>
		</ul>
	</div>
</div>

<div class="oomt-admin-card">
	<h2><?php esc_html_e( 'Usage Instructions', 'oriole-one-master-tools' ); ?></h2>
	<ol>
		<li><?php esc_html_e( 'Open the tab for the module you want to configure.', 'oriole-one-master-tools' ); ?></li>
		<li><?php esc_html_e( 'Adjust the defaults and click Save Changes.', 'oriole-one-master-tools' ); ?></li>
		<li><?php esc_html_e( 'Add the matching shortcode to a page, post, or widget area.', 'oriole-one-master-tools' ); ?></li>
		<li><?php esc_html_e( 'Test the front-end output to confirm the new behavior.', 'oriole-one-master-tools' ); ?></li>
	</ol>
</div>
