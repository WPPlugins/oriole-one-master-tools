<?php
/**
 * Password generator module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Password generator module class.
 */
class OOMT_Password_Generator_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'password_generator';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_password_generator';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The password generator is currently disabled.', 'oriole-one-master-tools' );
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
		$instance_id             = wp_unique_id( 'oomt-password-' );
		$embedded                = (bool) $embedded;
		$default_length          = class_exists( 'OOMT_Options' ) ? (int) OOMT_Options::get_setting( 'password_default_length', 16 ) : 16;
		$default_count           = class_exists( 'OOMT_Options' ) ? (int) OOMT_Options::get_setting( 'password_default_count', 1 ) : 1;
		$default_exclude_similar = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'password_exclude_similar_default', 0 ) : false;
		$theme_class             = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/password-generator/view.php';
		return ob_get_clean();
	}

	/**
	 * Generate secure passwords.
	 *
	 * @param int   $length  Password length.
	 * @param int   $count   Number of passwords.
	 * @param array $options Generation options.
	 * @return array|WP_Error
	 */
	public function generate_passwords( $length, $count, $options ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_password_disabled', __( 'The password generator is currently disabled.', 'oriole-one-master-tools' ) );
		}

		$length  = max( 8, min( 128, (int) $length ) );
		$count   = max( 1, min( 20, (int) $count ) );
		$options = wp_parse_args(
			$options,
			array(
				'include_uppercase' => true,
				'include_lowercase' => true,
				'include_numbers'   => true,
				'include_symbols'   => true,
				'exclude_similar'   => false,
			)
		);

		$sets = array();

		if ( ! empty( $options['include_uppercase'] ) ) {
			$sets['uppercase'] = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		}

		if ( ! empty( $options['include_lowercase'] ) ) {
			$sets['lowercase'] = 'abcdefghijklmnopqrstuvwxyz';
		}

		if ( ! empty( $options['include_numbers'] ) ) {
			$sets['numbers'] = '0123456789';
		}

		if ( ! empty( $options['include_symbols'] ) ) {
			$sets['symbols'] = '!@#$%^&*()-_=+[]{};:,.?/|~';
		}

		if ( empty( $sets ) ) {
			return new WP_Error( 'oomt_password_no_charset', __( 'Select at least one character set.', 'oriole-one-master-tools' ) );
		}

		if ( ! empty( $options['exclude_similar'] ) ) {
			$sets = $this->filter_similar_characters( $sets );
		}

		$filtered_sets = array_filter(
			$sets,
			static function ( $characters ) {
				return '' !== $characters;
			}
		);

		if ( empty( $filtered_sets ) ) {
			return new WP_Error( 'oomt_password_charset_empty', __( 'No characters remain after filtering similar characters. Please enable more character sets.', 'oriole-one-master-tools' ) );
		}

		if ( $length < count( $filtered_sets ) ) {
			return new WP_Error( 'oomt_password_too_short', __( 'Password length is too short for the selected character sets.', 'oriole-one-master-tools' ) );
		}

		$pool      = implode( '', $filtered_sets );
		$passwords = array();

		try {
			for ( $i = 0; $i < $count; $i++ ) {
				$passwords[] = $this->build_secure_password( $length, $filtered_sets, $pool );
			}
		} catch ( Exception $exception ) {
			return new WP_Error( 'oomt_password_generation_failed', __( 'Unable to generate passwords securely. Please try again.', 'oriole-one-master-tools' ) );
		}

		$strength = $this->calculate_strength( $length, $pool );
		/* translators: %d: estimated password entropy in bits. */
		$entropy_text = sprintf( __( '%d bits', 'oriole-one-master-tools' ), $strength['bits'] );
		$html         = '';

		if ( $count > 1 ) {
			$html .= '<div class="oomt-copy-list">';
			foreach ( $passwords as $index => $password ) {
				$number = $index + 1;
				/* translators: %d: password row number in the generated list. */
				$copy_aria = sprintf( __( 'Copy password #%d', 'oriole-one-master-tools' ), $number );
				$html     .= '<div class="oomt-copy-list-item">';
				$html     .= '<span class="oomt-copy-list-label">#' . esc_html( (string) $number ) . '</span>';
				$html     .= '<code class="oomt-copy-list-value">' . esc_html( $password ) . '</code>';
				$html     .= '<button type="button" class="oomt-copy-btn oomt-copy-list-btn" data-copy-sibling="1" aria-label="' . esc_attr( $copy_aria ) . '">' . esc_html__( 'Copy', 'oriole-one-master-tools' ) . '</button>';
				$html     .= '</div>';
			}
			$html .= '</div>';

			$allowed_html           = wp_kses_allowed_html( 'post' );
			$allowed_html['button'] = array(
				'type'              => true,
				'class'             => true,
				'data-copy-sibling' => true,
				'aria-label'        => true,
			);
			$html                   = wp_kses( $html, $allowed_html );
		}

		return array(
			'result' => implode( "\n", $passwords ),
			'data'   => array(
				'strength_label' => $strength['label'],
				'strength_score' => (string) $strength['score'],
				'entropy_bits'   => (string) $strength['bits'],
				'entropy_text'   => $entropy_text,
				'password_count' => (string) $count,
			),
			'html'   => $html,
		);
	}

	/**
	 * Remove ambiguous characters.
	 *
	 * @param array $sets Character sets.
	 * @return array
	 */
	private function filter_similar_characters( $sets ) {
		$similar = array( '0', 'O', 'o', '1', 'l', 'I', '|' );

		foreach ( $sets as $key => $value ) {
			$sets[ $key ] = str_replace( $similar, '', $value );
		}

		return $sets;
	}

	/**
	 * Build one secure password with required character variety.
	 *
	 * @param int    $length Password length.
	 * @param array  $sets   Selected character sets.
	 * @param string $pool   Complete character pool.
	 * @return string
	 */
	private function build_secure_password( $length, $sets, $pool ) {
		$chars = array();

		foreach ( $sets as $set ) {
			$chars[] = $this->random_character( $set );
		}

		$chars_count = count( $chars );
		while ( $chars_count < $length ) {
			$chars[] = $this->random_character( $pool );
			++$chars_count;
		}

		for ( $i = count( $chars ) - 1; $i > 0; $i-- ) {
			$j           = $this->secure_random_int( 0, $i );
			$temp        = $chars[ $i ];
			$chars[ $i ] = $chars[ $j ];
			$chars[ $j ] = $temp;
		}

		return implode( '', $chars );
	}

	/**
	 * Get one cryptographically secure random character.
	 *
	 * @param string $set Character pool.
	 * @return string
	 */
	private function random_character( $set ) {
		$index = $this->secure_random_int( 0, strlen( $set ) - 1 );
		return substr( $set, $index, 1 );
	}

	/**
	 * Obtain a cryptographically secure integer.
	 *
	 * Kept as a protected seam so tests can simulate runtime RNG failure without
	 * replacing or weakening the production random source.
	 *
	 * @param int $minimum Minimum value.
	 * @param int $maximum Maximum value.
	 * @return int
	 * @throws Exception When the system random source fails.
	 */
	protected function secure_random_int( $minimum, $maximum ) {
		return random_int( $minimum, $maximum );
	}

	/**
	 * Estimate strength from length and pool size.
	 *
	 * @param int    $length Password length.
	 * @param string $pool   Character pool.
	 * @return array
	 */
	private function calculate_strength( $length, $pool ) {
		$pool_size = max( 1, strlen( $pool ) );
		$entropy   = $length * ( log( (float) $pool_size, 2 ) );
		$score     = 1;
		$label     = __( 'Weak', 'oriole-one-master-tools' );

		if ( $entropy >= 80 ) {
			$score = 4;
			$label = __( 'Very Strong', 'oriole-one-master-tools' );
		} elseif ( $entropy >= 60 ) {
			$score = 3;
			$label = __( 'Strong', 'oriole-one-master-tools' );
		} elseif ( $entropy >= 40 ) {
			$score = 2;
			$label = __( 'Fair', 'oriole-one-master-tools' );
		}

		return array(
			'score' => $score,
			'label' => $label,
			'bits'  => (int) round( $entropy ),
		);
	}
}
