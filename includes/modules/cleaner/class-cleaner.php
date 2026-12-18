<?php
/**
 * Cleaner module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text cleaner module class.
 */
class OOMT_Cleaner_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'cleaner';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_clean';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The text cleaner is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Render the module panel.
	 *
	 * @param bool $embedded Whether shown in combined UI.
	 * @return string
	 */
	public function render_panel( $embedded = false ) {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$instance_id                  = wp_unique_id( 'oomt-cleaner-' );
		$embedded                     = (bool) $embedded;
		$default_strip_html           = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_remove_html', 1 ) : true;
		$default_strip_css            = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_remove_inline_css', 1 ) : true;
		$default_normalize_whitespace = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_normalize_whitespace', 1 ) : true;
		$default_strip_special        = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_special_chars', 1 ) : true;
		$default_line_breaks          = class_exists( 'OOMT_Options' ) ? (string) OOMT_Options::get_setting( 'cleaner_line_breaks', 'keep_paragraphs' ) : 'keep_paragraphs';
		if ( ! in_array( $default_line_breaks, array( 'keep_paragraphs', 'keep_all', 'remove' ), true ) ) {
			$default_line_breaks = 'keep_paragraphs';
		}
		$theme_class                  = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/cleaner/view.php';
		return ob_get_clean();
	}

	/**
	 * Clean incoming text.
	 *
	 * @param string $text    Raw text.
	 * @param array  $options Strip options.
	 * @return array|WP_Error
	 */
	public function clean_text( $text, $options ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_cleaner_disabled', __( 'The text cleaner is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $text ) ) {
			return new WP_Error( 'oomt_invalid_cleaner', __( 'Please enter valid text to clean.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $text ) > 200000 ) {
			return new WP_Error( 'oomt_input_too_large', __( 'Input is too large. Please submit no more than 200,000 bytes.', 'oriole-one-master-tools' ) );
		}

		// Preserve literal tags/CSS until the selected cleaner flags run; strip null bytes and invalid UTF-8 only.
		$text    = str_replace( "\x00", '', $text );
		$text    = wp_check_invalid_utf8( $text, true );
		$text    = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$options = wp_parse_args(
			$options,
			array(
				'strip_html'           => class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_remove_html', 1 ) : true,
				'strip_css'            => class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_remove_inline_css', 1 ) : true,
				'special_chars'        => class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_special_chars', 1 ) : true,
				'normalize_whitespace' => class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'cleaner_normalize_whitespace', 1 ) : true,
				'line_breaks'          => class_exists( 'OOMT_Options' ) ? (string) OOMT_Options::get_setting( 'cleaner_line_breaks', 'keep_paragraphs' ) : 'keep_paragraphs',
			)
		);

		$line_breaks = is_string( $options['line_breaks'] ) ? strtolower( trim( $options['line_breaks'] ) ) : 'keep_paragraphs';
		if ( ! in_array( $line_breaks, array( 'keep_paragraphs', 'keep_all', 'remove' ), true ) ) {
			$line_breaks = 'keep_paragraphs';
		}

		if ( '' === trim( $text ) ) {
			return new WP_Error( 'oomt_empty_cleaner', __( 'Please enter text to clean.', 'oriole-one-master-tools' ) );
		}

		$cleaned = $text;

		if ( ! empty( $options['strip_css'] ) ) {
			$replaced = preg_replace( '/<style\b[^>]*>[^<]*(?:<(?!\/style\b)[^<]*)*<\/style>/is', ' ', $cleaned );
			if ( is_string( $replaced ) ) {
				$cleaned = $replaced;
			}

			$replaced = preg_replace( '/[^\r\n{}]+\{[^}]*\}/', ' ', $cleaned );
			if ( is_string( $replaced ) ) {
				$cleaned = $replaced;
			}
		}

		if ( ! empty( $options['strip_html'] ) ) {
			if ( 'remove' !== $line_breaks ) {
				$replaced = preg_replace( '/<br\s*\/?>/i', "\n", $cleaned );
				if ( is_string( $replaced ) ) {
					$cleaned = $replaced;
				}

				$replaced = preg_replace( '/<\/(?:p|div|h[1-6]|blockquote|section|article|pre)\b[^>]*>/i', "\n\n", $cleaned );
				if ( is_string( $replaced ) ) {
					$cleaned = $replaced;
				}

				$replaced = preg_replace( '/<\/(?:li|tr)\b[^>]*>/i', "\n", $cleaned );
				if ( is_string( $replaced ) ) {
					$cleaned = $replaced;
				}
			}

			$cleaned = wp_strip_all_tags( $cleaned );
		}

		if ( ! empty( $options['special_chars'] ) ) {
			$replaced = preg_replace( '/[^\p{L}\p{N}\s.,!?@_:\/-]/u', ' ', $cleaned );
			if ( is_string( $replaced ) ) {
				$cleaned = $replaced;
			}
		}

		$cleaned = $this->apply_line_break_mode( $cleaned, $line_breaks, ! empty( $options['normalize_whitespace'] ) );

		return array(
			'result' => $cleaned,
		);
	}

	/**
	 * Normalize horizontal whitespace and handle line/paragraph breaks.
	 *
	 * @param string $text                 Intermediate cleaned text with LF newlines.
	 * @param string $line_breaks          Mode: 'keep_paragraphs', 'keep_all', or 'remove'.
	 * @param bool   $normalize_whitespace Whether to collapse repeated spaces and tabs.
	 * @return string
	 */
	private function apply_line_break_mode( $text, $line_breaks, $normalize_whitespace ) {
		if ( 'remove' === $line_breaks ) {
			$pattern  = $normalize_whitespace ? '/\s+/' : '/\n+/';
			$replaced = preg_replace( $pattern, ' ', $text );
			if ( is_string( $replaced ) ) {
				$text = $replaced;
			}

			return trim( $text );
		}

		if ( 'keep_all' === $line_breaks ) {
			if ( $normalize_whitespace ) {
				$replaced = preg_replace( '/[ \t]+/', ' ', $text );
				if ( is_string( $replaced ) ) {
					$text = $replaced;
				}

				$replaced = preg_replace( '/[ \t]*\n[ \t]*/', "\n", $text );
				if ( is_string( $replaced ) ) {
					$text = $replaced;
				}

				$replaced = preg_replace( '/\n{3,}/', "\n\n", $text );
				if ( is_string( $replaced ) ) {
					$text = $replaced;
				}
			}

			return trim( $text );
		}

		// Default mode: 'keep_paragraphs' — unwrap single Enter line breaks while preserving blank-line paragraphs.
		$replaced = preg_replace( '/[ \t]*\n[ \t]*/', "\n", $text );
		if ( is_string( $replaced ) ) {
			$text = $replaced;
		}

		$paragraphs = preg_split( '/\n{2,}/', trim( $text ) );
		if ( ! is_array( $paragraphs ) ) {
			$paragraphs = array( $text );
		}

		$output = array();
		foreach ( $paragraphs as $paragraph ) {
			$paragraph = str_replace( "\n", ' ', $paragraph );
			if ( $normalize_whitespace ) {
				$collapsed = preg_replace( '/[ \t]+/', ' ', $paragraph );
				if ( is_string( $collapsed ) ) {
					$paragraph = $collapsed;
				}
			}

			$paragraph = trim( $paragraph );
			if ( '' !== $paragraph ) {
				$output[] = $paragraph;
			}
		}

		return implode( "\n\n", $output );
	}
}
