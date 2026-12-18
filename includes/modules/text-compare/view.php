<?php
/**
 * Text compare view.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="oomt-tool-card<?php echo esc_attr( ( $embedded ? ' oomt-tool-embedded' : '' ) . $theme_class ); ?>" id="<?php echo esc_attr( $instance_id ); ?>">
	<div class="oomt-tool-header">
		<p><?php esc_html_e( 'Text Compare is a fast and accurate online text comparison tool that helps you compare two text blocks side by side and instantly spot differences. Quickly identify added, removed, or modified lines with a clean visual comparison interface.', 'oriole-one-master-tools' ); ?></p>
	</div>

	<form class="oomt-form oomt-form-scope" data-tool="text_compare" data-action="oomt_text_compare_compare" novalidate>
		<?php $this->render_front_nonce_field( $instance_id ); ?>

		<div class="oomt-grid two-col">
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-left' ); ?>"><?php esc_html_e( 'Source text', 'oriole-one-master-tools' ); ?></label>
				<textarea id="<?php echo esc_attr( $instance_id . '-left' ); ?>" name="left_text" rows="8" class="oomt-input-text" placeholder="<?php echo esc_attr__( 'Paste source text...', 'oriole-one-master-tools' ); ?>" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>"></textarea>
			</div>
			<div>
				<label for="<?php echo esc_attr( $instance_id . '-right' ); ?>"><?php esc_html_e( 'Compared text', 'oriole-one-master-tools' ); ?></label>
				<textarea id="<?php echo esc_attr( $instance_id . '-right' ); ?>" name="right_text" rows="8" class="oomt-input-text" placeholder="<?php echo esc_attr__( 'Paste compared text...', 'oriole-one-master-tools' ); ?>" aria-describedby="<?php echo esc_attr( $instance_id . '-message' ); ?>"></textarea>
			</div>
		</div>

		<div class="oomt-option-grid">
			<label class="oomt-checkbox">
				<input type="checkbox" name="ignore_whitespace" value="1" <?php checked( $default_ignore_whitespace ); ?> />
				<span class="oomt-checkbox-text"><?php esc_html_e( 'Ignore whitespace', 'oriole-one-master-tools' ); ?></span>
			</label>
			<label class="oomt-checkbox">
				<input type="checkbox" name="ignore_case" value="1" <?php checked( $default_ignore_case ); ?> />
				<span class="oomt-checkbox-text"><?php esc_html_e( 'Ignore letter case', 'oriole-one-master-tools' ); ?></span>
			</label>
		</div>

		<div class="oomt-action-row">
			<button type="submit" class="oomt-btn"><?php esc_html_e( 'Compare Text', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-swap-btn" data-oomt-swap="1"><?php esc_html_e( 'Swap', 'oriole-one-master-tools' ); ?></button>
			<button type="button" class="oomt-theme-toggle oomt-reset-btn" data-oomt-reset="1"><?php esc_html_e( 'Clear / Reset', 'oriole-one-master-tools' ); ?></button>
			<span class="oomt-spinner" hidden aria-hidden="true"></span>
			<div id="<?php echo esc_attr( $instance_id . '-message' ); ?>" class="oomt-message" aria-live="polite" aria-atomic="true" role="status"></div>
		</div>

		<div class="oomt-result-wrap">
			<label for="<?php echo esc_attr( $instance_id . '-result' ); ?>"><?php esc_html_e( 'Compare output', 'oriole-one-master-tools' ); ?></label>
			<textarea id="<?php echo esc_attr( $instance_id . '-result' ); ?>" rows="8" class="oomt-result-output" readonly></textarea>
			<button type="button" class="oomt-copy-btn" data-target=".oomt-result-output"><?php esc_html_e( 'Copy Output', 'oriole-one-master-tools' ); ?></button>
		</div>

		<div class="oomt-result-html" aria-live="polite" hidden></div>
	</form>
</div>
