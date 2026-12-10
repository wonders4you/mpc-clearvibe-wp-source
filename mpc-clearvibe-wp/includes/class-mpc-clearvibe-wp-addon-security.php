<?php
/**
 * Shared security helpers for add-on ability providers.
 *
 * Provides input sanitization, MCP annotations, null-input normalization,
 * and read-back verification for add-on plugins (For-Woo, For-GeneratePress,
 * For-ACF, For-Elementor).
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Security helper class for add-on providers.
 */
class MPC_ClearVibe_WP_Addon_Security {

	/**
	 * Wrap wp_register_ability with null-input normalization and annotations.
	 *
	 * MCP Adapter 0.4.x may pass null instead of an empty array for abilities
	 * that have no required input properties. This wrapper normalizes that
	 * and also auto-adds annotations (readonly, destructive, idempotent)
	 * based on the ability name.
	 *
	 * @param string $name Ability name.
	 * @param array  $args Ability definition.
	 * @return void
	 */
	public static function register_ability( string $name, array $args ): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		// Apply the same registration-time gates the loader applies to
		// provider-supplied definitions. A disabled ability (or one in a
		// disabled category) keeps its permission_callback but execute
		// returns a "enable in ClearVibe AI panel" error instead of running.
		if ( class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
			$category          = (string) ( $args['category'] ?? '' );
			$ability_disabled  = in_array( $name, MPC_ClearVibe_WP_Loader::get_disabled_abilities(), true );
			$category_disabled = in_array( $category, MPC_ClearVibe_WP_Loader::get_disabled_categories(), true );

			if ( $ability_disabled || $category_disabled ) {
				$args['execute_callback'] = MPC_ClearVibe_WP_Loader::make_disabled_execute_callback( $name, $category, $ability_disabled, $category_disabled );
				$args['input_schema']     = MPC_ClearVibe_WP_Loader::disabled_ability_input_schema();
			} else {
				if ( class_exists( 'MPC_ClearVibe_WP_Security' ) && MPC_ClearVibe_WP_Security::is_code_write_ability( $name ) ) {
					$args = MPC_ClearVibe_WP_Loader::add_code_write_gate_to_ability( $name, $args );
				}
				if ( class_exists( 'MPC_ClearVibe_WP_Jobs' ) && MPC_ClearVibe_WP_Jobs::supports_async( $name ) ) {
					$args = MPC_ClearVibe_WP_Loader::add_async_to_ability( $name, $args );
				}
				if ( class_exists( 'MPC_ClearVibe_WP_Security' ) && MPC_ClearVibe_WP_Security::is_dangerous_ability( $name ) ) {
					$args = MPC_ClearVibe_WP_Loader::add_confirmation_to_ability( $name, $args );
				}
			}
		}

		// Normalize null input for abilities with no required properties.
		if (
			isset( $args['input_schema'] ) &&
			is_array( $args['input_schema'] ) &&
			isset( $args['input_schema']['type'] ) &&
			'object' === $args['input_schema']['type'] &&
			empty( $args['input_schema']['required'] )
		) {
			$args['input_schema']['type'] = array( 'object', 'array', 'null' );
		}

		// Wrap the execute callback to normalize input and auto-sanitize based on schema.
		if ( isset( $args['execute_callback'] ) && is_callable( $args['execute_callback'] ) ) {
			$callback                 = $args['execute_callback'];
			$schema                   = $args['input_schema'] ?? array();
			$args['execute_callback'] = static function ( $input = array() ) use ( $callback, $schema ) {
				$input = is_array( $input ) ? $input : array();
				$input = self::sanitize_by_schema( $input, $schema );
				return call_user_func( $callback, $input );
			};
		}

		// Wrap the permission callback to normalize null input.
		if ( isset( $args['permission_callback'] ) && is_callable( $args['permission_callback'] ) ) {
			$perm_callback                 = $args['permission_callback'];
			$args['permission_callback'] = static function ( $input = null ) use ( $perm_callback ) {
				return call_user_func( $perm_callback, is_array( $input ) ? $input : array() );
			};
		}

		// Expose via MCP like core abilities do, then auto-add annotations.
		$args = self::ensure_mcp_meta( $args );
		if ( empty( $args['meta']['mcp']['annotations'] ) ) {
			$args['meta']['mcp']['annotations'] = self::annotations_for( $name );
		}

		// Wrap execute callback with ability-level timing capture.
		if ( class_exists( 'MPC_ClearVibe_WP_Observability' ) && isset( $args['execute_callback'] ) && is_callable( $args['execute_callback'] ) ) {
			$args['execute_callback'] = MPC_ClearVibe_WP_Observability::wrap_ability_timing_callback( $name, $args['execute_callback'] );
		}

		if ( class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
			$args = MPC_ClearVibe_WP_Loader::normalize_ability_args( $args );
		}

		wp_register_ability( $name, $args );
	}

	/**
	 * Fill the meta keys the MCP Adapter requires to expose an ability.
	 *
	 * Core providers set public/show_in_rest/mcp.type on every ability;
	 * add-on reg() helpers did not, which made their abilities register
	 * but get rejected by the adapter with "not exposed via MCP".
	 * Existing keys are never overwritten.
	 *
	 * @param array $args Ability definition.
	 * @return array
	 */
	public static function ensure_mcp_meta( array $args ): array {
		if ( ! isset( $args['meta'] ) || ! is_array( $args['meta'] ) ) {
			$args['meta'] = array();
		}
		if ( ! isset( $args['meta']['public'] ) ) {
			$args['meta']['public'] = true;
		}
		if ( ! isset( $args['meta']['show_in_rest'] ) ) {
			$args['meta']['show_in_rest'] = true;
		}
		if ( ! isset( $args['meta']['mcp'] ) || ! is_array( $args['meta']['mcp'] ) ) {
			$args['meta']['mcp'] = array();
		}
		if ( empty( $args['meta']['mcp']['type'] ) ) {
			$args['meta']['mcp']['type'] = 'tool';
		}
		if ( ! isset( $args['meta']['mcp']['public'] ) ) {
			$args['meta']['mcp']['public'] = true;
		}
		return $args;
	}

	/**
	 * Determine annotations (readonly, destructive, idempotent) from ability name.
	 *
	 * @param string $name Ability name (e.g. 'mpc-clearvibe-wp/gp-get-settings').
	 * @return array{readonly: bool, destructive: bool, idempotent: bool}
	 */
	public static function annotations_for( string $name ): array {
		$readonly    = false;
		$destructive = false;
		$idempotent  = false;

		// Extract the action part after the last '/'.
		$parts = explode( '/', $name );
		$action = end( $parts );

		// Read-only abilities.
		if ( preg_match( '/^(get|list|is|has|count|search|audit|export)\b/i', $action ) ) {
			$readonly = true;
		}

		// Destructive abilities.
		if ( preg_match( '/^(delete|clear|reset|purge|remove|destroy|drop|truncate)\b/i', $action ) ) {
			$destructive = true;
		}

		// Idempotent abilities (upsert, update-settings, regenerate, activate).
		if ( preg_match( '/^(upsert|update|regenerate|activate|import|set)\b/i', $action ) ) {
			$idempotent = true;
		}

		return array(
			'readonly'    => $readonly,
			'destructive' => $destructive,
			'idempotent'  => $idempotent,
		);
	}

	/**
	 * Auto-sanitize input values based on the ability's input schema.
	 *
	 * For each property defined in the schema, the corresponding input value
	 * is sanitized according to its declared type. Properties not in the
	 * schema are removed (additionalProperties: false behavior).
	 *
	 * @param array $input  Raw input array.
	 * @param array $schema Input schema definition.
	 * @return array Sanitized input.
	 */
	public static function sanitize_by_schema( array $input, array $schema ): array {
		$properties = $schema['properties'] ?? array();
		if ( ! is_array( $properties ) || empty( $properties ) ) {
			return $input;
		}

		$sanitized = array();
		foreach ( $properties as $key => $prop_schema ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}

			$value = $input[ $key ];
			$type  = $prop_schema['type'] ?? '';
			$format = $prop_schema['format'] ?? '';

			// If no type is specified, skip sanitization — the callback
			// is responsible for handling the raw value (e.g. ACF values
			// that can be strings, arrays, integers, or objects).
			if ( '' === $type ) {
				$sanitized[ $key ] = $value;
				continue;
			}

			// Handle union types like ['object', 'array', 'null'].
			if ( is_array( $type ) ) {
				$type = $type[0] ?? 'string';
			}

			switch ( $type ) {
				case 'integer':
					$sanitized[ $key ] = (int) $value;
					break;
				case 'boolean':
					$sanitized[ $key ] = (bool) $value;
					break;
				case 'number':
				case 'float':
					$sanitized[ $key ] = (float) $value;
					break;
				case 'array':
					if ( is_array( $value ) ) {
						$sanitized[ $key ] = $value;
					} else {
						$sanitized[ $key ] = array();
					}
					break;
				case 'object':
					if ( is_array( $value ) ) {
						$sanitized[ $key ] = $value;
					} else {
						$sanitized[ $key ] = array();
					}
					break;
				default: // string
					if ( ! is_string( $value ) ) {
						$sanitized[ $key ] = $value;
						break;
					}
					// Respect format hint for HTML content.
					if ( 'html' === $format ) {
						$sanitized[ $key ] = wp_kses_post( wp_unslash( $value ) );
					} elseif ( 'textarea' === $format ) {
						$sanitized[ $key ] = sanitize_textarea_field( wp_unslash( $value ) );
					} elseif ( 'raw' === $format ) {
						// Caller takes responsibility for sanitization.
						$sanitized[ $key ] = wp_unslash( $value );
					} else {
						$sanitized[ $key ] = sanitize_text_field( wp_unslash( $value ) );
					}
					break;
			}
		}

		return $sanitized;
	}

	// ═══════════════════════════════════════════════════════════
	// Input sanitization helpers
	// ═══════════════════════════════════════════════════════════

	/**
	 * Sanitize a string input from ability input.
	 *
	 * @param array  $input Input array.
	 * @param string $key   Key to extract.
	 * @param string $default Default value.
	 * @return string
	 */
	public static function string( array $input, string $key, string $default = '' ): string {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		return sanitize_text_field( wp_unslash( (string) $input[ $key ] ) );
	}

	/**
	 * Sanitize a key/slug input (lowercase, dashes, underscores only).
	 *
	 * @param array  $input Input array.
	 * @param string $key   Key to extract.
	 * @param string $default Default value.
	 * @return string
	 */
	public static function key( array $input, string $key, string $default = '' ): string {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		return sanitize_key( (string) $input[ $key ] );
	}

	/**
	 * Sanitize an integer input.
	 *
	 * @param array $input Input array.
	 * @param string $key   Key to extract.
	 * @param int    $default Default value.
	 * @return int
	 */
	public static function int( array $input, string $key, int $default = 0 ): int {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		return (int) $input[ $key ];
	}

	/**
	 * Sanitize a positive integer (absint).
	 *
	 * @param array $input Input array.
	 * @param string $key   Key to extract.
	 * @param int    $default Default value.
	 * @return int
	 */
	public static function absint( array $input, string $key, int $default = 0 ): int {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		return absint( $input[ $key ] );
	}

	/**
	 * Sanitize a boolean input.
	 *
	 * @param array $input Input array.
	 * @param string $key   Key to extract.
	 * @param bool   $default Default value.
	 * @return bool
	 */
	public static function bool( array $input, string $key, bool $default = false ): bool {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		return (bool) $input[ $key ];
	}

	/**
	 * Extract and validate an array input.
	 *
	 * @param array $input Input array.
	 * @param string $key   Key to extract.
	 * @param array  $default Default value.
	 * @return array
	 */
	public static function array( array $input, string $key, array $default = array() ): array {
		if ( ! isset( $input[ $key ] ) || ! is_array( $input[ $key ] ) ) {
			return $default;
		}
		return $input[ $key ];
	}

	/**
	 * Extract and validate an object/array input (associative).
	 *
	 * @param array $input Input array.
	 * @param string $key   Key to extract.
	 * @param array  $default Default value.
	 * @return array
	 */
	public static function object( array $input, string $key, array $default = array() ): array {
		if ( ! isset( $input[ $key ] ) || ! is_array( $input[ $key ] ) ) {
			return $default;
		}
		return $input[ $key ];
	}

	/**
	 * Sanitize a textarea/multiline string (allows line breaks).
	 *
	 * @param array  $input Input array.
	 * @param string $key   Key to extract.
	 * @param string $default Default value.
	 * @return string
	 */
	public static function textarea( array $input, string $key, string $default = '' ): string {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		return sanitize_textarea_field( wp_unslash( (string) $input[ $key ] ) );
	}

	/**
	 * Sanitize HTML content (for content that may contain markup).
	 *
	 * @param array  $input Input array.
	 * @param string $key   Key to extract.
	 * @param string $default Default value.
	 * @param array  $allowed_tags Optional allowed tags (defaults to wp_kses_post).
	 * @return string
	 */
	public static function html( array $input, string $key, string $default = '', array $allowed_tags = array() ): string {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		$raw = wp_unslash( (string) $input[ $key ] );
		if ( empty( $allowed_tags ) ) {
			return wp_kses_post( $raw );
		}
		return wp_kses( $raw, $allowed_tags );
	}

	/**
	 * Sanitize a JSON string input.
	 *
	 * @param array  $input Input array.
	 * @param string $key   Key to extract.
	 * @param string $default Default value.
	 * @return string Sanitized JSON string.
	 */
	public static function json_string( array $input, string $key, string $default = '' ): string {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		$raw = (string) $input[ $key ];
		// Validate it's parseable JSON.
		$decoded = json_decode( $raw, true );
		if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
			return $default;
		}
		return wp_unslash( $raw );
	}

	/**
	 * Decode a JSON string input to an array.
	 *
	 * @param array  $input Input array.
	 * @param string $key   Key to extract.
	 * @param array  $default Default value.
	 * @return array
	 */
	public static function json_decode( array $input, string $key, array $default = array() ): array {
		if ( ! isset( $input[ $key ] ) ) {
			return $default;
		}
		$decoded = json_decode( wp_unslash( (string) $input[ $key ] ), true );
		if ( ! is_array( $decoded ) ) {
			return $default;
		}
		return $decoded;
	}

	/**
	 * Sanitize a mixed value (could be string, int, array, etc.).
	 *
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public static function sanitize_mixed( $value ) {
		if ( is_string( $value ) ) {
			return sanitize_text_field( wp_unslash( $value ) );
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return $value;
		}
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'sanitize_mixed' ), $value );
		}
		return $value;
	}

	// ═══════════════════════════════════════════════════════════
	// Permission callback factory
	// ═══════════════════════════════════════════════════════════

	/**
	 * Create a permission callback that checks a capability.
	 *
	 * @param string $capability WordPress capability.
	 * @return callable
	 */
	public static function require_cap( string $capability ): callable {
		return static function ( $input = null ) use ( $capability ): bool|WP_Error {
			if ( ! current_user_can( $capability ) ) {
				return new WP_Error(
					'insufficient_permissions',
					sprintf( 'Requires %s capability.', $capability ),
					array( 'status' => 403 )
				);
			}
			return true;
		};
	}

	// ═══════════════════════════════════════════════════════════
	// Read-back verification
	// ═══════════════════════════════════════════════════════════

	/**
	 * Verify that an option was updated to the expected value.
	 *
	 * @param string $option_name Option name.
	 * @param mixed  $expected Expected value (will be compared loosely).
	 * @param string $key Optional sub-key if the option is an array.
	 * @return array{verified: bool, actual: mixed}
	 */
	public static function verify_option( string $option_name, $expected, string $key = '' ): array {
		$actual = get_option( $option_name );

		if ( '' !== $key && is_array( $actual ) ) {
			$actual_val = $actual[ $key ] ?? null;
		} else {
			$actual_val = $actual;
		}

		return array(
			'verified' => (string) $actual_val === (string) $expected,
			'actual'  => $actual_val,
		);
	}

	/**
	 * Verify that a post meta was updated to the expected value.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 * @param mixed  $expected Expected value.
	 * @return array{verified: bool, actual: mixed}
	 */
	public static function verify_post_meta( int $post_id, string $meta_key, $expected ): array {
		$actual = get_post_meta( $post_id, $meta_key, true );

		return array(
			'verified' => (string) $actual === (string) $expected,
			'actual'  => $actual,
		);
	}

	// ═══════════════════════════════════════════════════════════
	// Option name validation
	// ═══════════════════════════════════════════════════════════

	/**
	 * Validate that an option name is safe to read or write.
	 *
	 * Uses the core security class if available, otherwise falls back
	 * to a basic check.
	 *
	 * @param string   $option_name Option name.
	 * @param string[] $allowed_prefixes Allowed prefixes.
	 * @return true|WP_Error
	 */
	public static function validate_option_name( string $option_name, array $allowed_prefixes = array() ) {
		$option_name = sanitize_key( $option_name );
		if ( '' === $option_name ) {
			return new WP_Error( 'invalid_option_name', 'Option name is required.' );
		}

		// Use core security class if available.
		if ( class_exists( 'MPC_ClearVibe_WP_Security' ) ) {
			if ( ! MPC_ClearVibe_WP_Security::is_option_safe( $option_name ) ) {
				return new WP_Error( 'blocked_option', 'This option is blocked for security.' );
			}
		}

		// If allowed prefixes are specified, enforce them.
		if ( ! empty( $allowed_prefixes ) ) {
			$matched = false;
			foreach ( $allowed_prefixes as $prefix ) {
				if ( str_starts_with( $option_name, $prefix ) ) {
					$matched = true;
					break;
				}
			}
			if ( ! $matched ) {
				return new WP_Error(
					'option_prefix_not_allowed',
					sprintf( 'Option name must start with one of: %s', implode( ', ', $allowed_prefixes ) )
				);
			}
		}

		return true;
	}

	/**
	 * Validate that a meta key is safe to read or write.
	 *
	 * @param string $meta_key Meta key.
	 * @return true|WP_Error
	 */
	public static function validate_meta_key( string $meta_key ) {
		$meta_key = sanitize_key( $meta_key );
		if ( '' === $meta_key ) {
			return new WP_Error( 'invalid_meta_key', 'Meta key is required.' );
		}

		// Use core security class if available.
		if ( class_exists( 'MPC_ClearVibe_WP_Security' ) ) {
			$check = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $meta_key );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}

		return true;
	}
}
