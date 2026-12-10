<?php
/**
 * Block markup design lint and content-write preflight.
 *
 * Extracted from MPC_ClearVibe_WP_Security — public entry points keep
 * delegating wrappers there for backward compatibility.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Design lint for serialized block markup.
 */
class MPC_ClearVibe_WP_Design_Lint {

	/**
	 * Run site policy preflight before a post content write.
	 *
	 * @param array $postarr  Array passed to wp_insert_post / wp_update_post.
	 * @param int   $post_id  Post ID for updates, 0 for creates.
	 * @param array $input    Raw ability input.
	 * @return true|\WP_Error
	 */
	public static function content_preflight( array $postarr, int $post_id, array $input ) {
		$allowed = true;

		if ( function_exists( 'apply_filters' ) ) {
			$allowed = apply_filters( 'mpc_clearvibe_wp_content_preflight', $allowed, $postarr, $post_id, $input );
		}

		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( true !== $allowed ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_content_preflight_blocked',
				__( 'Content write blocked by site policy.', 'mpc-clearvibe-wp' )
			);
		}

		return true;
	}

	/**
	 * Flags two classes of dirty markup:
	 *  - hex colors in style.color.* that already exist as palette slugs
	 *  - a spacing signature (padding + border-radius) repeated >= 3 times
	 *
	 * @param string $content Block markup.
	 * @return array<int, array{code: string, message: string}> Warnings (empty when clean).
	 */
	public static function design_lint_blocks( string $content ): array {
		$warnings = array();

		if ( '' === trim( $content ) || false === strpos( $content, '<!-- wp:' ) ) {
			return $warnings;
		}

		$palette_hex = self::palette_hex_map();
		$hex_hits    = array();
		$spacing_sig = array();

		foreach ( parse_blocks( $content ) as $block ) {
			self::design_lint_walk( $block, $palette_hex, $hex_hits, $spacing_sig );
		}

		foreach ( $hex_hits as $hex => $info ) {
			$warnings[] = array(
				'code'    => 'hex_matches_palette',
				'message' => sprintf(
					/* translators: 1: hex color, 2: palette slug, 3: block names */
					__( 'Inline color %1$s duplicates palette slug "%2$s" (used in: %3$s). Use the preset instead.', 'mpc-clearvibe-wp' ),
					$hex,
					$info['slug'],
					implode( ', ', array_slice( $info['blocks'], 0, 5 ) )
				),
			);
		}

		foreach ( $spacing_sig as $sig => $count ) {
			if ( $count >= 3 ) {
				$warnings[] = array(
					'code'    => 'repeated_spacing_signature',
					'message' => sprintf(
						/* translators: 1: spacing signature, 2: count */
						__( 'Spacing signature "%1$s" repeats %2$d times — extract a shared class or block style.', 'mpc-clearvibe-wp' ),
						$sig,
						$count
					),
				);
			}
		}

		$serialization = self::serialization_lint( $content );
		if ( null !== $serialization ) {
			$warnings[] = $serialization;
		}

		foreach ( self::block_markup_lint( $content ) as $w ) {
			$warnings[] = $w;
		}

		return $warnings;
	}

	/**
	 * Editor-visible markup checks the PHP serializer cannot catch.
	 *
	 * serialize_block() re-emits stored innerHTML verbatim — a block's save()
	 * output only exists in JS — so attr/markup mismatches (the "Attempt
	 * recovery" class of bugs) need explicit rules. Covers the failure modes
	 * observed in production: wrong/missing has-* classes on buttons, missing
	 * has-alpha-channel-opacity on colored separators, missing flex-basis on
	 * sized columns, duplicated style properties and class names.
	 *
	 * @param string $content Block markup.
	 * @return array<int, array{code: string, message: string}>
	 */
	public static function block_markup_lint( string $content ): array {
		$warnings = array();
		foreach ( parse_blocks( $content ) as $block ) {
			self::block_markup_lint_walk( $block, $warnings );
		}
		return $warnings;
	}

	/**
	 * Recursively check one parsed block's innerHTML against its attrs.
	 *
	 * @param array<string, mixed>                          $block    Parsed block.
	 * @param array<int, array{code: string, message: string}> $warnings Accumulator.
	 * @return void
	 */
	private static function block_markup_lint_walk( array $block, array &$warnings ): void {
		$name  = (string) ( $block['blockName'] ?? '' );
		$html  = (string) ( $block['innerHTML'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

		if ( preg_match_all( '/\sstyle="([^"]*)"/i', $html, $sm ) ) {
			foreach ( $sm[1] as $style ) {
				$props = array();
				foreach ( explode( ';', (string) $style ) as $decl ) {
					$prop = strtolower( trim( (string) ( strstr( $decl, ':', true ) ?: '' ) ) );
					if ( '' !== $prop ) {
						$props[ $prop ] = ( $props[ $prop ] ?? 0 ) + 1;
					}
				}
				$dups = array_keys( array_filter( $props, fn( int $c ): bool => $c > 1 ) );
				if ( $dups ) {
					$warnings[] = array(
						'code'    => 'duplicate_style_property',
						'message' => sprintf(
							/* translators: 1: block name, 2: comma-separated CSS properties */
							__( 'Block "%1$s" repeats inline style properties: %2$s. The editor will flag this block for recovery.', 'mpc-clearvibe-wp' ),
							$name,
							implode( ', ', $dups )
						),
					);
				}
			}
		}

		if ( preg_match_all( '/\sclass="([^"]*)"/i', $html, $cm ) ) {
			foreach ( $cm[1] as $classes ) {
				$list  = preg_split( '/\s+/', trim( (string) $classes ) ) ?: array();
				$dups  = array_keys( array_filter( array_count_values( $list ), fn( int $c ): bool => $c > 1 ) );
				if ( $dups ) {
					$warnings[] = array(
						'code'    => 'duplicate_class_name',
						'message' => sprintf(
							/* translators: 1: block name, 2: comma-separated class names */
							__( 'Block "%1$s" repeats class names: %2$s.', 'mpc-clearvibe-wp' ),
							$name,
							implode( ', ', $dups )
						),
					);
				}
			}
		}

		if ( 'core/button' === $name && preg_match( '/<a[^>]*\sclass="([^"]*)"/i', $html, $am ) ) {
			$expected  = array( 'wp-block-button__link' );
			$style     = isset( $attrs['style'] ) && is_array( $attrs['style'] ) ? $attrs['style'] : array();
			$has_text  = isset( $attrs['textColor'] ) || isset( $style['color']['text'] );
			$has_bg    = isset( $attrs['backgroundColor'] ) || isset( $style['color']['background'] );
			if ( isset( $attrs['textColor'] ) ) {
				$expected[] = 'has-' . sanitize_key( (string) $attrs['textColor'] ) . '-color';
			}
			if ( isset( $attrs['backgroundColor'] ) ) {
				$expected[] = 'has-' . sanitize_key( (string) $attrs['backgroundColor'] ) . '-background-color';
			}
			if ( $has_text ) {
				$expected[] = 'has-text-color';
			}
			if ( $has_bg ) {
				$expected[] = 'has-background';
			}
			if ( isset( $attrs['fontSize'] ) || isset( $attrs['style']['typography']['fontSize'] ) ) {
				$expected[] = 'has-custom-font-size';
			}
			// Note: width attr puts has-custom-width on the wrapper div, not the link.
			$expected[] = 'wp-element-button';

			$actual = preg_split( '/\s+/', trim( (string) $am[1] ) ) ?: array();
			if ( $actual !== $expected ) {
				$warnings[] = array(
					'code'    => 'button_link_class_mismatch',
					'message' => sprintf(
						/* translators: 1: expected class list, 2: actual class list */
						__( 'core/button link classes are not what save() would emit. Expected "%1$s", saw "%2$s".', 'mpc-clearvibe-wp' ),
						implode( ' ', $expected ),
						implode( ' ', $actual )
					),
				);
			}
		}

		if ( 'core/separator' === $name
			&& ( isset( $attrs['backgroundColor'] ) || isset( $attrs['textColor'] ) || isset( $attrs['style']['color'] ) )
			&& false === strpos( $html, 'has-alpha-channel-opacity' )
		) {
			$warnings[] = array(
				'code'    => 'separator_missing_alpha_channel',
				'message' => __( 'core/separator with color attrs must carry has-alpha-channel-opacity — the editor adds it unconditionally.', 'mpc-clearvibe-wp' ),
			);
		}

		if ( 'core/column' === $name && isset( $attrs['width'] ) && false === strpos( $html, 'flex-basis' ) ) {
			$warnings[] = array(
				'code'    => 'column_missing_flex_basis',
				'message' => sprintf(
					/* translators: %s: column width value */
					__( 'core/column has width="%s" but its div lacks style="flex-basis:..." — save() would emit it.', 'mpc-clearvibe-wp' ),
					(string) $attrs['width']
				),
			);
		}

		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			self::block_markup_lint_walk( $inner, $warnings );
		}
	}

	/**
	 * Check whether block markup is in canonical serialized form — the same
	 * invariant the editor checks when it reports "This block contains
	 * unexpected or invalid content" / "Attempt recovery".
	 *
	 * Re-serializes the parsed block tree and compares after normalizing
	 * comment-attribute JSON and serializer-generated whitespace. Catches
	 * wrong has-* class sets/order, missing has-alpha-channel-opacity,
	 * missing flex-basis on sized columns, duplicated inline styles, etc.
	 *
	 * @param string $content Block markup.
	 * @return array{code: string, message: string}|null Warning or null when canonical.
	 */
	public static function serialization_lint( string $content ): ?array {
		$canonical = serialize_blocks( parse_blocks( $content ) );
		$norm_in   = self::normalize_block_markup( $content );
		$norm_out  = self::normalize_block_markup( $canonical );

		if ( $norm_in === $norm_out ) {
			return null;
		}

		return array(
			'code'    => 'non_canonical_markup',
			'message' => sprintf(
				/* translators: %s: block name nearest to the first divergence */
				__( 'Block markup is not in canonical serialized form — the editor would flag it for recovery. First divergence near block "%s". Rebuild content via parse_blocks/serialize_blocks instead of editing raw markup.', 'mpc-clearvibe-wp' ),
				self::first_diverging_block( $norm_in, $norm_out )
			),
		);
	}

	/**
	 * Normalize block markup so that only editor-visible differences remain.
	 *
	 * The editor validates the generated HTML, not the JSON formatting inside
	 * block comments — so comment attributes are re-encoded canonically and
	 * whitespace between block delimiters (which the serializer generates)
	 * is collapsed.
	 *
	 * @param string $markup Block markup.
	 * @return string
	 */
	private static function normalize_block_markup( string $markup ): string {
		$markup = str_replace( array( "\r\n", "\r" ), "\n", trim( $markup ) );

		$markup = preg_replace_callback(
			'/<!--\s+(\/)?wp:([a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+)(\s+(\{.*\}))?\s*(\/)?\s*-->/s',
			function ( array $m ): string {
				$close = $m[1] ?? '';
				$attrs = isset( $m[4] ) ? json_decode( $m[4], true ) : null;
				$json  = is_array( $attrs ) ? ' ' . wp_json_encode( $attrs ) : ( isset( $m[4] ) ? ' ' . $m[4] : '' );
				$void  = isset( $m[5] ) && '' !== $m[5] ? ' /' : '';
				return '<!-- ' . $close . 'wp:' . $m[2] . $json . $void . ' -->';
			},
			$markup
		);

		return (string) preg_replace( '/(?<=-->)\s+(?=<!--)/', '', (string) $markup );
	}

	/**
	 * Find the block name nearest to the first byte difference.
	 *
	 * @param string $a Normalized input markup.
	 * @param string $b Normalized canonical markup.
	 * @return string
	 */
	private static function first_diverging_block( string $a, string $b ): string {
		$len = min( strlen( $a ), strlen( $b ) );
		$i   = 0;
		while ( $i < $len && $a[ $i ] === $b[ $i ] ) {
			++$i;
		}
		if ( preg_match_all( '/wp:([a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+)/', substr( $a, 0, $i ), $m ) ) {
			return (string) end( $m[1] );
		}
		return 'unknown';
	}

	/**
	 * Recursively inspect a parsed block tree for design-lint findings.
	 *
	 * @param array $block       Parsed block.
	 * @param array $palette_hex Hex => slug map.
	 * @param array $hex_hits    Accumulator for palette-duplicate hexes.
	 * @param array $spacing_sig Accumulator for spacing signatures.
	 * @return void
	 */
	private static function design_lint_walk( array $block, array $palette_hex, array &$hex_hits, array &$spacing_sig ): void {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$style = isset( $attrs['style'] ) && is_array( $attrs['style'] ) ? $attrs['style'] : array();
		$name  = $block['blockName'] ?? 'unknown';

		if ( isset( $style['color'] ) && is_array( $style['color'] ) ) {
			foreach ( array( 'text', 'background' ) as $kind ) {
				$val = isset( $style['color'][ $kind ] ) ? strtolower( (string) $style['color'][ $kind ] ) : '';
				if ( '' !== $val && preg_match( '/^#[0-9a-f]{3,8}$/', $val ) && isset( $palette_hex[ $val ] ) ) {
					if ( ! isset( $hex_hits[ $val ] ) ) {
						$hex_hits[ $val ] = array( 'slug' => $palette_hex[ $val ], 'blocks' => array() );
					}
					$hex_hits[ $val ]['blocks'][] = $name;
				}
			}
		}

		if ( isset( $style['spacing']['padding'] ) && is_array( $style['spacing']['padding'] ) ) {
			$pad  = wp_json_encode( $style['spacing']['padding'] );
			$rad  = isset( $style['border']['radius'] ) && ! is_array( $style['border']['radius'] ) ? (string) $style['border']['radius'] : '';
			$sig  = 'padding:' . $pad . '|radius:' . $rad;
			$spacing_sig[ $sig ] = ( $spacing_sig[ $sig ] ?? 0 ) + 1;
		}

		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			self::design_lint_walk( $inner, $palette_hex, $hex_hits, $spacing_sig );
		}
	}

	/**
	 * Build a normalized hex => slug map from the merged palette (theme + user styles).
	 *
	 * @return array<string, string>
	 */
	public static function palette_hex_map(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		$cache = array();
		if ( ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			return $cache;
		}

		$merged = \WP_Theme_JSON_Resolver::get_merged_data();
		$raw    = $merged->get_raw_data();
		$sets   = array(
			$raw['settings']['color']['palette']['default'] ?? array(),
			$raw['settings']['color']['palette']['theme'] ?? array(),
			$raw['settings']['color']['palette']['custom'] ?? array(),
			$raw['settings']['color']['palette'] ?? array(),
		);
		foreach ( $sets as $set ) {
			if ( ! is_array( $set ) ) {
				continue;
			}
			foreach ( $set as $color ) {
				if ( is_array( $color ) && isset( $color['color'], $color['slug'] ) ) {
					$cache[ strtolower( (string) $color['color'] ) ] = (string) $color['slug'];
				}
			}
		}

		return $cache;
	}
}
