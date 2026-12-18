<?php
/**
 * Hash generator module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hash generator module class.
 */
class OOMT_Hash_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'hash';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_hash';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The hash generator is currently disabled.', 'oriole-one-master-tools' );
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
		$instance_id       = wp_unique_id( 'oomt-hash-' );
		$embedded          = (bool) $embedded;
		$default_hash_type = class_exists( 'OOMT_Options' ) ? OOMT_Options::get_setting( 'hash_default_type', 'sha256' ) : 'sha256';
		$theme_class       = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/hash/view.php';
		return ob_get_clean();
	}

	/**
	 * Generate a text hash or all supported text hashes with optional verification.
	 *
	 * @param string $text      Raw input text.
	 * @param string $hash_type Requested hash type ('md5', 'sha1', 'sha256', 'sha512', or 'all').
	 * @param array  $options   Optional settings: 'uppercase' (bool), 'expected_hash' (string).
	 * @return array|WP_Error
	 */
	public function generate_hash( $text, $hash_type, $options = array() ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_hash_disabled', __( 'The hash generator is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $text ) ) {
			return new WP_Error( 'oomt_invalid_hash_text', __( 'Please enter valid text to hash.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $text ) > 200000 ) {
			return new WP_Error( 'oomt_input_too_large', __( 'Input is too large. Please submit no more than 200,000 bytes.', 'oriole-one-master-tools' ) );
		}

		// Remove null bytes without stripping HTML, so literal text is preserved.
		$text       = str_replace( "\x00", '', $text );
		$algorithms = array( 'md5', 'sha1', 'sha256', 'sha512' );
		$allowed    = array_merge( $algorithms, array( 'all' ) );

		if ( '' === trim( $text ) ) {
			return new WP_Error( 'oomt_empty_hash', __( 'Please enter text to hash.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_scalar( $hash_type ) ) {
			return new WP_Error( 'oomt_invalid_hash', __( 'Please choose a valid hash type.', 'oriole-one-master-tools' ) );
		}

		$hash_type = strtolower( trim( (string) $hash_type ) );

		if ( ! in_array( $hash_type, $allowed, true ) ) {
			return new WP_Error( 'oomt_invalid_hash', __( 'Please choose a valid hash type.', 'oriole-one-master-tools' ) );
		}

		$options       = is_array( $options ) ? $options : array();
		$uppercase     = ! empty( $options['uppercase'] );
		$expected_hash = isset( $options['expected_hash'] ) && is_string( $options['expected_hash'] )
			? strtolower( (string) preg_replace( '/\s+/', '', $options['expected_hash'] ) )
			: '';

		$digests = array();
		if ( 'all' === $hash_type ) {
			foreach ( $algorithms as $algo ) {
				$raw                = 'md5' === $algo ? md5( $text ) : hash( $algo, $text );
				$digests[ $algo ]   = $uppercase ? strtoupper( $raw ) : $raw;
			}
			$lines = array();
			foreach ( $digests as $algo => $digest ) {
				$lines[] = strtoupper( $algo ) . ': ' . $digest;
			}
			$result = implode( "\n", $lines );
		} else {
			$raw                   = 'md5' === $hash_type ? md5( $text ) : hash( $hash_type, $text );
			$result                = $uppercase ? strtoupper( $raw ) : $raw;
			$digests[ $hash_type ] = $result;
		}

		$html         = '';
		$match_status = '';
		$matched_algo = '';

		if ( '' !== $expected_hash && strlen( $expected_hash ) <= 256 ) {
			$is_match = false;
			foreach ( $digests as $algo => $digest ) {
				if ( hash_equals( $expected_hash, strtolower( $digest ) ) ) {
					$is_match     = true;
					$matched_algo = strtoupper( $algo );
					break;
				}
			}

			$match_status = $is_match ? 'match' : 'mismatch';
			if ( $is_match ) {
				/* translators: %s: matched hash algorithm name (e.g. SHA256). */
				$verify_msg = sprintf( __( 'Hash match verified (%s).', 'oriole-one-master-tools' ), $matched_algo );
			} else {
				$verify_msg = __( 'Hash mismatch — the generated hash does not match the expected value.', 'oriole-one-master-tools' );
			}

			$html .= '<div class="oomt-hash-verify is-' . esc_attr( $match_status ) . '" role="status">';
			$html .= '<strong>' . esc_html( $verify_msg ) . '</strong>';
			$html .= '</div>';
		}

		if ( 'all' === $hash_type ) {
			$html .= '<div class="oomt-copy-list">';
			foreach ( $digests as $algo => $digest ) {
				$algo_upper = strtoupper( $algo );
				/* translators: %s: hash algorithm name (e.g. SHA256). */
				$copy_aria = sprintf( __( 'Copy %s hash', 'oriole-one-master-tools' ), $algo_upper );
				$html     .= '<div class="oomt-copy-list-item">';
				$html     .= '<span class="oomt-copy-list-label">' . esc_html( $algo_upper ) . '</span>';
				$html     .= '<code class="oomt-copy-list-value">' . esc_html( $digest ) . '</code>';
				$html     .= '<button type="button" class="oomt-copy-btn oomt-copy-list-btn" data-copy-sibling="1" aria-label="' . esc_attr( $copy_aria ) . '">' . esc_html__( 'Copy', 'oriole-one-master-tools' ) . '</button>';
				$html     .= '</div>';
			}
			$html .= '</div>';
		}

		$response = array(
			'result' => $result,
			'label'  => strtoupper( $hash_type ),
			'data'   => array_merge(
				$digests,
				array(
					'match_status' => $match_status,
				)
			),
		);

		if ( '' !== $html ) {
			$allowed_html                            = wp_kses_allowed_html( 'post' );
			$allowed_html['div']['role']             = true;
			$allowed_html['button']                  = array(
				'type'              => true,
				'class'             => true,
				'data-copy-sibling' => true,
				'aria-label'        => true,
			);
			$response['html']                        = wp_kses( $html, $allowed_html );
		} else {
			$response['html'] = '';
		}

		return $response;
	}
}
