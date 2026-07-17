<?php
/**
 * Text compare module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Text_Compare_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'text_compare';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_text_compare';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The text compare module is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_text_compare', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'text_compare_enabled', 1 );
	}

	/**
	 * Render shortcode output.
	 *
	 * @return string
	 */
	public function render_shortcode() {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		return $this->render_panel( false );
	}

	/**
	 * Render module panel.
	 *
	 * @param bool $embedded Whether shown in combined UI.
	 * @return string
	 */
	public function render_panel( $embedded = false ) {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$instance_id                = wp_unique_id( 'oomt-text-compare-' );
		$embedded                   = (bool) $embedded;
		$default_ignore_whitespace  = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'text_compare_ignore_whitespace_default', 0 ) : false;
		$default_ignore_case        = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'text_compare_ignore_case_default', 0 ) : false;
		$theme_class                = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/text-compare/view.php';
		return ob_get_clean();
	}

	/**
	 * Compare two text blocks and return a safe diff payload.
	 *
	 * @param string $left_text          Left input text.
	 * @param string $right_text         Right input text.
	 * @param bool   $ignore_whitespace  Whether to ignore whitespace differences.
	 * @param bool   $ignore_case        Whether to ignore letter case differences.
	 * @return array|WP_Error
	 */
	public function compare_text( $left_text, $right_text, $ignore_whitespace = false, $ignore_case = false ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_text_compare_disabled', __( 'The text compare module is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $left_text ) || ! is_string( $right_text ) ) {
			return new WP_Error( 'oomt_text_compare_empty', __( 'Please enter text in at least one column.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $left_text ) > 200000 || strlen( $right_text ) > 200000 ) {
			return new WP_Error( 'oomt_text_compare_too_large', __( 'Input is too large. Please submit no more than 200,000 bytes.', 'oriole-one-master-tools' ) );
		}

		if ( '' === trim( $left_text ) && '' === trim( $right_text ) ) {
			return new WP_Error( 'oomt_text_compare_empty', __( 'Please enter text in at least one column.', 'oriole-one-master-tools' ) );
		}

		$left_lines  = preg_split( '/\R/u', (string) $left_text );
		$right_lines = preg_split( '/\R/u', (string) $right_text );

		if ( false === $left_lines ) {
			$left_lines = array( $left_text );
		}

		if ( false === $right_lines ) {
			$right_lines = array( $right_text );
		}

		$max_lines = max( count( $left_lines ), count( $right_lines ) );
		$counts    = array(
			'added'   => 0,
			'removed' => 0,
			'changed' => 0,
			'same'    => 0,
		);
		$diff_text = array();
		$html      = '<div class="oomt-diff-results">';
		$html     .= '<div class="oomt-diff-grid">';
		$html     .= '<div class="oomt-diff-col"><h4>' . esc_html__( 'Source', 'oriole-one-master-tools' ) . '</h4>';
		$html     .= '<div class="oomt-diff-lines">';
		$right_col = '<div class="oomt-diff-col"><h4>' . esc_html__( 'Compared', 'oriole-one-master-tools' ) . '</h4>';
		$right_col .= '<div class="oomt-diff-lines">';

		for ( $i = 0; $i < $max_lines; $i++ ) {
			$left_line  = array_key_exists( $i, $left_lines ) ? (string) $left_lines[ $i ] : '';
			$right_line = array_key_exists( $i, $right_lines ) ? (string) $right_lines[ $i ] : '';

			$normalized_left  = $this->normalize_line( $left_line, $ignore_whitespace, $ignore_case );
			$normalized_right = $this->normalize_line( $right_line, $ignore_whitespace, $ignore_case );

			$status = 'same';
			if ( '' === $left_line && '' !== $right_line ) {
				$status = 'added';
			} elseif ( '' !== $left_line && '' === $right_line ) {
				$status = 'removed';
			} elseif ( $normalized_left !== $normalized_right ) {
				$status = 'changed';
			}

			$counts[ $status ]++;

			if ( 'added' === $status ) {
				$diff_text[] = '+ ' . $right_line;
			} elseif ( 'removed' === $status ) {
				$diff_text[] = '- ' . $left_line;
			} elseif ( 'changed' === $status ) {
				$diff_text[] = '- ' . $left_line;
				$diff_text[] = '+ ' . $right_line;
			} else {
				$diff_text[] = '  ' . $left_line;
			}

			$line_number = (string) ( $i + 1 );
			$html       .= '<div class="oomt-diff-line is-' . esc_attr( $status ) . '">';
			$html       .= '<span class="oomt-diff-line-no">' . esc_html( $line_number ) . '</span>';
			$html       .= '<span class="oomt-diff-line-text">' . esc_html( $left_line ) . '</span>';
			$html       .= '</div>';

			$right_col .= '<div class="oomt-diff-line is-' . esc_attr( $status ) . '">';
			$right_col .= '<span class="oomt-diff-line-no">' . esc_html( $line_number ) . '</span>';
			$right_col .= '<span class="oomt-diff-line-text">' . esc_html( $right_line ) . '</span>';
			$right_col .= '</div>';
		}

		$html      .= '</div></div>';
		$right_col .= '</div></div>';
		$html      .= $right_col;
		$html      .= '</div>';
		$html      .= '<div class="oomt-diff-stats">';
		/* translators: %d is the number of added lines in the diff. */
		$html      .= '<span class="oomt-diff-pill is-added">' . sprintf( esc_html__( 'Added: %d', 'oriole-one-master-tools' ), $counts['added'] ) . '</span>';
		/* translators: %d is the number of removed lines in the diff. */
		$html      .= '<span class="oomt-diff-pill is-removed">' . sprintf( esc_html__( 'Removed: %d', 'oriole-one-master-tools' ), $counts['removed'] ) . '</span>';
		/* translators: %d is the number of changed lines in the diff. */
		$html      .= '<span class="oomt-diff-pill is-changed">' . sprintf( esc_html__( 'Changed: %d', 'oriole-one-master-tools' ), $counts['changed'] ) . '</span>';
		/* translators: %d is the number of unchanged lines in the diff. */
		$html      .= '<span class="oomt-diff-pill is-same">' . sprintf( esc_html__( 'Unchanged: %d', 'oriole-one-master-tools' ), $counts['same'] ) . '</span>';
		$html      .= '</div>';
		$html      .= '</div>';

		$summary = array(
			/* translators: %d is the number of added lines in the diff summary. */
			sprintf( __( 'Added lines: %d', 'oriole-one-master-tools' ), $counts['added'] ),
			/* translators: %d is the number of removed lines in the diff summary. */
			sprintf( __( 'Removed lines: %d', 'oriole-one-master-tools' ), $counts['removed'] ),
			/* translators: %d is the number of changed lines in the diff summary. */
			sprintf( __( 'Changed lines: %d', 'oriole-one-master-tools' ), $counts['changed'] ),
			/* translators: %d is the number of unchanged lines in the diff summary. */
			sprintf( __( 'Unchanged lines: %d', 'oriole-one-master-tools' ), $counts['same'] ),
			'',
			implode( "\n", $diff_text ),
		);

		return array(
			'result' => implode( "\n", $summary ),
			'data'   => array(
				'added_count'   => (string) $counts['added'],
				'removed_count' => (string) $counts['removed'],
				'changed_count' => (string) $counts['changed'],
				'same_count'    => (string) $counts['same'],
			),
			'html'   => wp_kses_post( $html ),
		);
	}

	/**
	 * Normalize a line before comparison.
	 *
	 * @param string $line               Raw line.
	 * @param bool   $ignore_whitespace  Whether to normalize whitespace.
	 * @param bool   $ignore_case        Whether to lowercase the line.
	 * @return string
	 */
	private function normalize_line( $line, $ignore_whitespace, $ignore_case ) {
		$line = (string) $line;

		if ( $ignore_whitespace ) {
			$line = preg_replace( '/\s+/u', ' ', $line );
			$line = null === $line ? '' : trim( $line );
		}

		if ( $ignore_case ) {
			$line = function_exists( 'mb_strtolower' ) ? mb_strtolower( $line, 'UTF-8' ) : strtolower( $line );
		}

		return $line;
	}
}
