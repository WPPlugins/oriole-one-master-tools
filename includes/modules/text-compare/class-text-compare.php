<?php
/**
 * Text compare module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text compare module class.
 */
class OOMT_Text_Compare_Module extends OOMT_Module_Base {

	/**
	 * Maximum DP matrix size for line-level LCS alignment before linear fallback.
	 */
	const MAX_LINE_LCS_CELLS = 160000;

	/**
	 * Maximum DP matrix size for word-level inline highlighting per changed line.
	 */
	const MAX_WORD_LCS_CELLS = 40000;

	/**
	 * Maximum cumulative DP cells across all changed lines in a single request.
	 */
	const MAX_TOTAL_WORD_LCS_CELLS = 200000;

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
		$instance_id               = wp_unique_id( 'oomt-text-compare-' );
		$embedded                  = (bool) $embedded;
		$default_ignore_whitespace = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'text_compare_ignore_whitespace_default', 0 ) : false;
		$default_ignore_case       = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'text_compare_ignore_case_default', 0 ) : false;
		$theme_class               = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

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

		$left_text  = wp_check_invalid_utf8( str_replace( "\x00", '', $left_text ), true );
		$right_text = wp_check_invalid_utf8( str_replace( "\x00", '', $right_text ), true );

		$left_lines  = '' === $left_text ? array() : preg_split( '/\R/u', (string) $left_text );
		$right_lines = '' === $right_text ? array() : preg_split( '/\R/u', (string) $right_text );

		if ( false === $left_lines ) {
			$left_lines = array( $left_text );
		}

		if ( false === $right_lines ) {
			$right_lines = array( $right_text );
		}

		$rows   = $this->align_lines( $left_lines, $right_lines, (bool) $ignore_whitespace, (bool) $ignore_case );
		$counts = array(
			'added'   => 0,
			'removed' => 0,
			'changed' => 0,
			'same'    => 0,
		);

		$diff_text       = array();
		$left_html       = '';
		$right_html      = '';
		$word_lcs_budget = self::MAX_TOTAL_WORD_LCS_CELLS;

		foreach ( $rows as $row ) {
			$status     = $row['status'];
			$left_line  = $row['left'];
			$right_line = $row['right'];
			$left_no    = null !== $row['left_no'] ? (string) $row['left_no'] : '';
			$right_no   = null !== $row['right_no'] ? (string) $row['right_no'] : '';

			++$counts[ $status ];

			if ( 'added' === $status ) {
				$diff_text[] = '+ ' . (string) $right_line;
			} elseif ( 'removed' === $status ) {
				$diff_text[] = '- ' . (string) $left_line;
			} elseif ( 'changed' === $status ) {
				$diff_text[] = '- ' . (string) $left_line;
				$diff_text[] = '+ ' . (string) $right_line;
			} else {
				$diff_text[] = '  ' . (string) $left_line;
			}

			if ( 'changed' === $status ) {
				$highlighted   = $this->highlight_line_pair( (string) $left_line, (string) $right_line, (bool) $ignore_whitespace, (bool) $ignore_case, $word_lcs_budget );
				$left_content  = $highlighted['left'];
				$right_content = $highlighted['right'];
			} else {
				$left_content  = null !== $left_line ? esc_html( $left_line ) : '';
				$right_content = null !== $right_line ? esc_html( $right_line ) : '';
			}

			$left_classes  = 'oomt-diff-line is-' . $status . ( null === $left_line ? ' is-empty' : '' );
			$right_classes = 'oomt-diff-line is-' . $status . ( null === $right_line ? ' is-empty' : '' );

			$left_html .= '<div class="' . esc_attr( $left_classes ) . '">';
			$left_html .= '<span class="oomt-diff-line-no" data-line="' . esc_attr( $left_no ) . '" aria-hidden="true"></span>';
			$left_html .= '<span class="oomt-diff-line-text">' . $left_content . '</span>';
			$left_html .= '</div>';

			$right_html .= '<div class="' . esc_attr( $right_classes ) . '">';
			$right_html .= '<span class="oomt-diff-line-no" data-line="' . esc_attr( $right_no ) . '" aria-hidden="true"></span>';
			$right_html .= '<span class="oomt-diff-line-text">' . $right_content . '</span>';
			$right_html .= '</div>';
		}

		$html  = '<div class="oomt-diff-results">';
		$html .= '<div class="oomt-diff-toolbar">';
		$html .= '<div class="oomt-diff-stats">';
		/* translators: %d is the number of added lines in the diff. */
		$html .= '<span class="oomt-diff-pill is-added">' . sprintf( esc_html__( 'Added: %d', 'oriole-one-master-tools' ), $counts['added'] ) . '</span>';
		/* translators: %d is the number of removed lines in the diff. */
		$html .= '<span class="oomt-diff-pill is-removed">' . sprintf( esc_html__( 'Removed: %d', 'oriole-one-master-tools' ), $counts['removed'] ) . '</span>';
		/* translators: %d is the number of changed lines in the diff. */
		$html .= '<span class="oomt-diff-pill is-changed">' . sprintf( esc_html__( 'Changed: %d', 'oriole-one-master-tools' ), $counts['changed'] ) . '</span>';
		/* translators: %d is the number of unchanged lines in the diff. */
		$html .= '<span class="oomt-diff-pill is-same">' . sprintf( esc_html__( 'Unchanged: %d', 'oriole-one-master-tools' ), $counts['same'] ) . '</span>';
		$html .= '</div>';
		$html .= '<label class="oomt-diff-filter-toggle"><input type="checkbox" class="oomt-diff-only-toggle" /><span>' . esc_html__( 'Show differences only', 'oriole-one-master-tools' ) . '</span></label>';
		$html .= '</div>';

		$html .= '<div class="oomt-diff-grid">';
		$html .= '<div class="oomt-diff-col" data-diff-col="left">';
		$html .= '<div class="oomt-diff-col-header"><h4>' . esc_html__( 'Source', 'oriole-one-master-tools' ) . '</h4>';
		$html .= '<button type="button" class="oomt-copy-btn oomt-diff-copy-btn" data-copy-diff-col="left">' . esc_html__( 'Copy Source', 'oriole-one-master-tools' ) . '</button></div>';
		$html .= '<div class="oomt-diff-lines">' . $left_html . '</div></div>';

		$html .= '<div class="oomt-diff-col" data-diff-col="right">';
		$html .= '<div class="oomt-diff-col-header"><h4>' . esc_html__( 'Compared', 'oriole-one-master-tools' ) . '</h4>';
		$html .= '<button type="button" class="oomt-copy-btn oomt-diff-copy-btn" data-copy-diff-col="right">' . esc_html__( 'Copy Compared', 'oriole-one-master-tools' ) . '</button></div>';
		$html .= '<div class="oomt-diff-lines">' . $right_html . '</div></div>';
		$html .= '</div>';
		$html .= '</div>';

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
			'html'   => wp_kses( $html, $this->get_allowed_diff_html() ),
		);
	}

	/**
	 * Align two line arrays using trimmed bounded LCS with linear fallback.
	 *
	 * @param array $left_lines        Source lines.
	 * @param array $right_lines       Compared lines.
	 * @param bool  $ignore_whitespace Whether to ignore whitespace differences.
	 * @param bool  $ignore_case       Whether to ignore case differences.
	 * @return array
	 */
	private function align_lines( $left_lines, $right_lines, $ignore_whitespace, $ignore_case ) {
		$left_count  = count( $left_lines );
		$right_count = count( $right_lines );
		$norm_left   = array();
		$norm_right  = array();

		for ( $i = 0; $i < $left_count; $i++ ) {
			$norm_left[ $i ] = $this->normalize_line( $left_lines[ $i ], $ignore_whitespace, $ignore_case );
		}

		for ( $j = 0; $j < $right_count; $j++ ) {
			$norm_right[ $j ] = $this->normalize_line( $right_lines[ $j ], $ignore_whitespace, $ignore_case );
		}

		// Trim identical leading lines.
		$prefix = 0;
		while ( $prefix < $left_count && $prefix < $right_count && $norm_left[ $prefix ] === $norm_right[ $prefix ] ) {
			++$prefix;
		}

		// Trim identical trailing lines.
		$suffix = 0;
		while (
			$suffix < ( $left_count - $prefix )
			&& $suffix < ( $right_count - $prefix )
			&& $norm_left[ $left_count - 1 - $suffix ] === $norm_right[ $right_count - 1 - $suffix ]
		) {
			++$suffix;
		}

		$rows = array();

		for ( $i = 0; $i < $prefix; $i++ ) {
			$rows[] = array(
				'status'   => 'same',
				'left'     => (string) $left_lines[ $i ],
				'right'    => (string) $right_lines[ $i ],
				'left_no'  => $i + 1,
				'right_no' => $i + 1,
			);
		}

		$mid_left_len  = $left_count - $prefix - $suffix;
		$mid_right_len = $right_count - $prefix - $suffix;

		if ( $mid_left_len > 0 || $mid_right_len > 0 ) {
			if ( ( $mid_left_len * $mid_right_len ) <= self::MAX_LINE_LCS_CELLS ) {
				$mid_ops = $this->compute_lcs_ops(
					array_slice( $norm_left, $prefix, $mid_left_len ),
					array_slice( $norm_right, $prefix, $mid_right_len )
				);
				$rows    = array_merge(
					$rows,
					$this->pair_diff_ops( $mid_ops, $left_lines, $right_lines, $prefix )
				);
			} else {
				$mid_max = max( $mid_left_len, $mid_right_len );
				for ( $k = 0; $k < $mid_max; $k++ ) {
					$li       = $prefix + $k;
					$ri       = $prefix + $k;
					$has_l    = $k < $mid_left_len;
					$has_r    = $k < $mid_right_len;
					$left_val = $has_l ? (string) $left_lines[ $li ] : null;
					$r_val    = $has_r ? (string) $right_lines[ $ri ] : null;

					if ( ! $has_l && $has_r ) {
						$status = 'added';
					} elseif ( $has_l && ! $has_r ) {
						$status = 'removed';
					} elseif ( $norm_left[ $li ] === $norm_right[ $ri ] ) {
						$status = 'same';
					} else {
						$status = 'changed';
					}

					$rows[] = array(
						'status'   => $status,
						'left'     => $left_val,
						'right'    => $r_val,
						'left_no'  => $has_l ? ( $li + 1 ) : null,
						'right_no' => $has_r ? ( $ri + 1 ) : null,
					);
				}
			}
		}

		for ( $s = 0; $s < $suffix; $s++ ) {
			$li     = $left_count - $suffix + $s;
			$ri     = $right_count - $suffix + $s;
			$rows[] = array(
				'status'   => 'same',
				'left'     => (string) $left_lines[ $li ],
				'right'    => (string) $right_lines[ $ri ],
				'left_no'  => $li + 1,
				'right_no' => $ri + 1,
			);
		}

		return $rows;
	}

	/**
	 * Compute LCS edit operations ('same', 'removed', 'added') for two normalized lists.
	 *
	 * @param array $a First sequence.
	 * @param array $b Second sequence.
	 * @return array
	 */
	private function compute_lcs_ops( $a, $b ) {
		$m  = count( $a );
		$n  = count( $b );
		$dp = array_fill( 0, $m + 1, array_fill( 0, $n + 1, 0 ) );

		for ( $i = $m - 1; $i >= 0; $i-- ) {
			for ( $j = $n - 1; $j >= 0; $j-- ) {
				if ( $a[ $i ] === $b[ $j ] ) {
					$dp[ $i ][ $j ] = $dp[ $i + 1 ][ $j + 1 ] + 1;
				} else {
					$dp[ $i ][ $j ] = $dp[ $i + 1 ][ $j ] >= $dp[ $i ][ $j + 1 ]
						? $dp[ $i + 1 ][ $j ]
						: $dp[ $i ][ $j + 1 ];
				}
			}
		}

		$ops = array();
		$i   = 0;
		$j   = 0;

		while ( $i < $m && $j < $n ) {
			if ( $a[ $i ] === $b[ $j ] ) {
				$ops[] = array( 'same', $i, $j );
				++$i;
				++$j;
			} elseif ( $dp[ $i + 1 ][ $j ] >= $dp[ $i ][ $j + 1 ] ) {
				$ops[] = array( 'removed', $i, null );
				++$i;
			} else {
				$ops[] = array( 'added', null, $j );
				++$j;
			}
		}

		while ( $i < $m ) {
			$ops[] = array( 'removed', $i, null );
			++$i;
		}

		while ( $j < $n ) {
			$ops[] = array( 'added', null, $j );
			++$j;
		}

		return $ops;
	}

	/**
	 * Pair consecutive removed/added operations into side-by-side 'changed' rows.
	 *
	 * @param array $ops         LCS edit operations.
	 * @param array $left_lines  Full left line list.
	 * @param array $right_lines Full right line list.
	 * @param int   $offset      Prefix offset into full line arrays.
	 * @return array
	 */
	private function pair_diff_ops( $ops, $left_lines, $right_lines, $offset ) {
		$rows    = array();
		$count   = count( $ops );
		$index   = 0;

		while ( $index < $count ) {
			if ( 'same' === $ops[ $index ][0] ) {
				$li     = $offset + $ops[ $index ][1];
				$ri     = $offset + $ops[ $index ][2];
				$rows[] = array(
					'status'   => 'same',
					'left'     => (string) $left_lines[ $li ],
					'right'    => (string) $right_lines[ $ri ],
					'left_no'  => $li + 1,
					'right_no' => $ri + 1,
				);
				++$index;
				continue;
			}

			$removed = array();
			$added   = array();

			while ( $index < $count && 'same' !== $ops[ $index ][0] ) {
				if ( 'removed' === $ops[ $index ][0] ) {
					$removed[] = $offset + $ops[ $index ][1];
				} else {
					$added[] = $offset + $ops[ $index ][2];
				}
				++$index;
			}

			$paired = min( count( $removed ), count( $added ) );

			for ( $p = 0; $p < $paired; $p++ ) {
				$li     = $removed[ $p ];
				$ri     = $added[ $p ];
				$rows[] = array(
					'status'   => 'changed',
					'left'     => (string) $left_lines[ $li ],
					'right'    => (string) $right_lines[ $ri ],
					'left_no'  => $li + 1,
					'right_no' => $ri + 1,
				);
			}

			$rem_total = count( $removed );
			for ( $r = $paired; $r < $rem_total; $r++ ) {
				$li     = $removed[ $r ];
				$rows[] = array(
					'status'   => 'removed',
					'left'     => (string) $left_lines[ $li ],
					'right'    => null,
					'left_no'  => $li + 1,
					'right_no' => null,
				);
			}

			$add_total = count( $added );
			for ( $a = $paired; $a < $add_total; $a++ ) {
				$ri     = $added[ $a ];
				$rows[] = array(
					'status'   => 'added',
					'left'     => null,
					'right'    => (string) $right_lines[ $ri ],
					'left_no'  => null,
					'right_no' => $ri + 1,
				);
			}
		}

		return $rows;
	}

	/**
	 * Produce inline word-highlighted HTML for one changed line pair.
	 *
	 * @param string $left_line         Source line.
	 * @param string $right_line        Compared line.
	 * @param bool   $ignore_whitespace Whether whitespace differences are ignored.
	 * @param bool   $ignore_case       Whether case differences are ignored.
	 * @param int    $budget            Remaining cumulative word-diff DP cell budget.
	 * @return array{left: string, right: string}
	 */
	private function highlight_line_pair( $left_line, $right_line, $ignore_whitespace, $ignore_case, &$budget ) {
		if ( $budget <= 0 ) {
			return array(
				'left'  => esc_html( $left_line ),
				'right' => esc_html( $right_line ),
			);
		}

		$left_tokens  = preg_split( '/(\s+|[^\p{L}\p{N}\s]+)/u', $left_line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		$right_tokens = preg_split( '/(\s+|[^\p{L}\p{N}\s]+)/u', $right_line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
		$cells        = ( false !== $left_tokens && false !== $right_tokens ) ? ( count( $left_tokens ) * count( $right_tokens ) ) : 0;

		if (
			false === $left_tokens
			|| false === $right_tokens
			|| $cells > self::MAX_WORD_LCS_CELLS
			|| $cells > $budget
		) {
			return array(
				'left'  => esc_html( $left_line ),
				'right' => esc_html( $right_line ),
			);
		}

		$budget -= $cells;

		$norm_left  = array();
		$norm_right = array();

		foreach ( $left_tokens as $token ) {
			$norm_left[] = $this->normalize_token( $token, $ignore_whitespace, $ignore_case );
		}

		foreach ( $right_tokens as $token ) {
			$norm_right[] = $this->normalize_token( $token, $ignore_whitespace, $ignore_case );
		}

		$ops        = $this->compute_lcs_ops( $norm_left, $norm_right );
		$left_out   = '';
		$right_out  = '';

		foreach ( $ops as $op ) {
			if ( 'same' === $op[0] ) {
				$left_out  .= esc_html( $left_tokens[ $op[1] ] );
				$right_out .= esc_html( $right_tokens[ $op[2] ] );
			} elseif ( 'removed' === $op[0] ) {
				$left_out .= '<mark class="oomt-diff-mark is-removed">' . esc_html( $left_tokens[ $op[1] ] ) . '</mark>';
			} else {
				$right_out .= '<mark class="oomt-diff-mark is-added">' . esc_html( $right_tokens[ $op[2] ] ) . '</mark>';
			}
		}

		return array(
			'left'  => $left_out,
			'right' => $right_out,
		);
	}

	/**
	 * Normalize a single token for inline word comparison.
	 *
	 * @param string $token             Raw token.
	 * @param bool   $ignore_whitespace Whether to collapse whitespace tokens.
	 * @param bool   $ignore_case       Whether to lowercase the token.
	 * @return string
	 */
	private function normalize_token( $token, $ignore_whitespace, $ignore_case ) {
		if ( $ignore_whitespace && '' === trim( $token ) ) {
			return ' ';
		}

		if ( $ignore_case ) {
			return function_exists( 'mb_strtolower' ) ? mb_strtolower( $token, 'UTF-8' ) : strtolower( $token );
		}

		return $token;
	}

	/**
	 * Build the strict wp_kses allowlist for rendered diff HTML.
	 *
	 * @return array
	 */
	private function get_allowed_diff_html() {
		$allowed                          = wp_kses_allowed_html( 'post' );
		$allowed['div']['data-diff-col']  = true;
		$allowed['span']['data-line']     = true;
		$allowed['span']['aria-hidden']   = true;
		$allowed['mark']                  = array( 'class' => true );
		$allowed['label']                 = array( 'class' => true );
		$allowed['input']                 = array(
			'type'  => true,
			'class' => true,
		);
		$allowed['button']                = array(
			'type'               => true,
			'class'              => true,
			'data-copy-diff-col' => true,
		);

		return $allowed;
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
