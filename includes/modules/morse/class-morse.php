<?php
/**
 * Morse module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Morse_Module extends OOMT_Module_Base {

	/**
	 * Morse code map.
	 *
	 * @var array
	 */
	private $morse_map = array(
		'A' => '.-',
		'B' => '-...',
		'C' => '-.-.',
		'D' => '-..',
		'E' => '.',
		'F' => '..-.',
		'G' => '--.',
		'H' => '....',
		'I' => '..',
		'J' => '.---',
		'K' => '-.-',
		'L' => '.-..',
		'M' => '--',
		'N' => '-.',
		'O' => '---',
		'P' => '.--.',
		'Q' => '--.-',
		'R' => '.-.',
		'S' => '...',
		'T' => '-',
		'U' => '..-',
		'V' => '...-',
		'W' => '.--',
		'X' => '-..-',
		'Y' => '-.--',
		'Z' => '--..',
		'0' => '-----',
		'1' => '.----',
		'2' => '..---',
		'3' => '...--',
		'4' => '....-',
		'5' => '.....',
		'6' => '-....',
		'7' => '--...',
		'8' => '---..',
		'9' => '----.',
		'.' => '.-.-.-',
		',' => '--..--',
		'?' => '..--..',
		'!' => '-.-.--',
		':' => '---...',
		';' => '-.-.-.',
		'-' => '-....-',
		'/' => '-..-.',
		'(' => '-.--.',
		')' => '-.--.-',
		'&' => '.-...',
		'=' => '-...-',
		'+' => '.-.-.',
		'@' => '.--.-.',
	);

	/**
	 * Constructor.
	 *
	 * @param OOMT_Assets   $assets   Assets instance.
	 * @param OOMT_Security $security Security instance.
	 */
	public function __construct( $assets, $security ) {
		$this->assets   = $assets;
		$this->security = $security;
	}

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'morse';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_morse';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The Morse tool is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'morse_enabled', 1 );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_morse', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render the standalone shortcode.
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
		$instance_id       = wp_unique_id( 'oomt-morse-' );
		$embedded          = (bool) $embedded;
		$default_mode      = class_exists( 'OOMT_Admin_Settings' ) ? OOMT_Admin_Settings::get_setting( 'morse_default_mode', 'text_to_morse' ) : 'text_to_morse';
		$theme_class       = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/morse/view.php';
		return ob_get_clean();
	}

	/**
	 * Convert text or Morse code.
	 *
	 * @param string $text      Input text.
	 * @param string $direction Conversion direction.
	 * @return array|WP_Error
	 */
	public function convert( $text, $direction ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_morse_disabled', __( 'The Morse tool is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $text ) ) {
			return new WP_Error( 'oomt_invalid_morse', __( 'Please enter valid text to convert.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $text ) > 200000 ) {
			return new WP_Error( 'oomt_input_too_large', __( 'Input is too large. Please submit no more than 200,000 bytes.', 'oriole-one-master-tools' ) );
		}

		$text = $this->security->sanitize_textarea( $text );

		if ( '' === trim( $text ) ) {
			return new WP_Error( 'oomt_empty_morse', __( 'Please enter some text or Morse code to convert.', 'oriole-one-master-tools' ) );
		}

		$direction = in_array( $direction, array( 'text_to_morse', 'morse_to_text' ), true ) ? $direction : 'text_to_morse';
		$result    = 'morse_to_text' === $direction ? $this->morse_to_text( $text ) : $this->text_to_morse( $text );

		return array(
			'result' => $result,
		);
	}

	/**
	 * Convert plain text to Morse code.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	private function text_to_morse( $text ) {
		$characters = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$output     = array();

		if ( false === $characters ) {
			$characters = $this->split_utf8_characters( $text );
		}

		foreach ( $characters as $character ) {
			$character = 1 === strlen( $character ) ? strtoupper( $character ) : $character;

			if ( ' ' === $character ) {
				$output[] = '/';
			} elseif ( isset( $this->morse_map[ $character ] ) ) {
				$output[] = $this->morse_map[ $character ];
			} else {
				$output[] = '?';
			}
		}

		return trim( implode( ' ', $output ) );
	}

	/**
	 * Split UTF-8 text without requiring mbstring.
	 *
	 * Invalid byte sequences are represented by the Unicode replacement
	 * character so the existing unsupported-character branch returns "?".
	 *
	 * @param string $text UTF-8 text.
	 * @return array
	 */
	private function split_utf8_characters( $text ) {
		$characters = array();
		$byte_count = strlen( $text );

		for ( $offset = 0; $offset < $byte_count; ) {
			$first  = ord( $text[ $offset ] );
			$length = 0;

			if ( $first <= 0x7f ) {
				$length = 1;
			} elseif ( $first >= 0xc2 && $first <= 0xdf ) {
				$length = 2;
			} elseif ( $first >= 0xe0 && $first <= 0xef ) {
				$length = 3;
			} elseif ( $first >= 0xf0 && $first <= 0xf4 ) {
				$length = 4;
			}

			$valid = $length > 0 && $offset + $length <= $byte_count;

			for ( $index = 1; $valid && $index < $length; $index++ ) {
				$continuation = ord( $text[ $offset + $index ] );
				$valid        = $continuation >= 0x80 && $continuation <= 0xbf;
			}

			if ( $valid && 3 === $length ) {
				$second = ord( $text[ $offset + 1 ] );
				$valid  = ! ( 0xe0 === $first && $second < 0xa0 ) && ! ( 0xed === $first && $second > 0x9f );
			} elseif ( $valid && 4 === $length ) {
				$second = ord( $text[ $offset + 1 ] );
				$valid  = ! ( 0xf0 === $first && $second < 0x90 ) && ! ( 0xf4 === $first && $second > 0x8f );
			}

			if ( ! $valid ) {
				$characters[] = "\xef\xbf\xbd";
				$offset++;
				continue;
			}

			$characters[] = substr( $text, $offset, $length );
			$offset      += $length;
		}

		return $characters;
	}

	/**
	 * Convert Morse code to plain text.
	 *
	 * @param string $text Morse code.
	 * @return string
	 */
	private function morse_to_text( $text ) {
		$reverse_map = array_flip( $this->morse_map );
		$words       = preg_split( '/\s*\/\s*/', trim( $text ) );
		$output      = array();

		foreach ( $words as $word ) {
			$letters = preg_split( '/\s+/', trim( $word ) );
			$current = '';

			foreach ( $letters as $letter ) {
				if ( '' === $letter ) {
					continue;
				}

				$current .= isset( $reverse_map[ $letter ] ) ? $reverse_map[ $letter ] : '?';
			}

			$output[] = $current;
		}

		return trim( implode( ' ', $output ) );
	}
}
