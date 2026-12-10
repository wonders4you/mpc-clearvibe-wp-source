<?php
/**
 * Out-of-band approval flow for dangerous abilities.
 *
 * Instead of trusting a confirmation token the model sends itself, a
 * dangerous call can create an "operation" record that a human approves in
 * wp-admin. Execution then requires the op id and performs integrity and
 * state-drift checks before running.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pending/approved operation records with preview and drift detection.
 */
class MPC_ClearVibe_WP_Approvals {

	/**
	 * Option name storing pending operation records.
	 */
	const OPS_OPTION = 'simple_press_mpc_pending_ops';

	/**
	 * Option name for the "require admin approval" toggle.
	 */
	const REQUIRE_OPTION = 'mpc_clearvibe_wp_require_admin_approval';

	/**
	 * Maximum number of op records kept at once.
	 */
	const MAX_OPS = 50;

	/**
	 * Default op time-to-live in seconds (15 minutes).
	 */
	const DEFAULT_TTL = 900;

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		// No persistent hooks needed; ops are handled on demand.
	}

	/**
	 * Whether admin approval is mandatory for dangerous abilities.
	 *
	 * When enabled, the plain ability-name confirmation token is rejected
	 * and an approved op id is required instead.
	 *
	 * @return bool
	 */
	public static function is_required(): bool {
		$required = (bool) get_option( self::REQUIRE_OPTION, false );

		if ( function_exists( 'apply_filters' ) ) {
			$required = (bool) apply_filters( 'mpc_clearvibe_wp_require_admin_approval', $required );
		}

		return $required;
	}

	/**
	 * Op time-to-live in seconds.
	 *
	 * @return int
	 */
	public static function ttl(): int {
		$ttl = self::DEFAULT_TTL;

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_op_ttl', $ttl );
			if ( is_numeric( $filtered ) && $filtered > 0 ) {
				$ttl = (int) $filtered;
			}
		}

		return $ttl;
	}

	/**
	 * Canonical hash of ability input for drift detection.
	 *
	 * Approval/confirmation fields are excluded so adding the token does
	 * not change the hash.
	 *
	 * @param mixed $input Ability input.
	 * @return string
	 */
	public static function input_hash( $input ): string {
		$input = is_array( $input ) ? $input : array();
		unset( $input['confirm_dangerous_action'], $input['request_approval'], $input['run_async'] );
		$normalized = self::normalize( $input );
		return hash( 'sha256', (string) wp_json_encode( $normalized ) );
	}

	/**
	 * Recursively sort keys so hashing is order-independent.
	 *
	 * @param mixed $value Value to normalize.
	 * @return mixed
	 */
	private static function normalize( $value ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$out[ $k ] = self::normalize( $v );
			}
			ksort( $out );
			return $out;
		}
		return $value;
	}

	/**
	 * HMAC proof binding an op record's integrity-critical fields.
	 *
	 * @param array $op Operation record.
	 * @return string
	 */
	public static function proof( array $op ): string {
		return hash_hmac(
			'sha256',
			$op['id'] . '|' . $op['ability'] . '|' . $op['input_hash'] . '|' . $op['expires'] . '|' . $op['status'],
			wp_salt( 'auth' )
		);
	}

	/**
	 * Whether a stored op record is structurally intact (not tampered).
	 *
	 * @param array $op Operation record.
	 * @return bool
	 */
	public static function proof_valid( array $op ): bool {
		return isset( $op['proof'] ) && hash_equals( self::proof( $op ), (string) $op['proof'] );
	}

	/**
	 * Load all stored op records.
	 *
	 * @return array<string, array>
	 */
	public static function get_ops(): array {
		$ops = get_option( self::OPS_OPTION, array() );
		return is_array( $ops ) ? $ops : array();
	}

	/**
	 * Persist the op map, pruning expired and oldest entries.
	 *
	 * @param array<string, array> $ops Operation records keyed by id.
	 * @return void
	 */
	private static function save_ops( array $ops ): void {
		$now = time();
		foreach ( $ops as $id => $op ) {
			if ( empty( $op['expires'] ) || $op['expires'] < $now ) {
				unset( $ops[ $id ] );
			}
		}

		if ( count( $ops ) > self::MAX_OPS ) {
			uasort(
				$ops,
				static function ( $a, $b ) {
					return ( $a['created'] ?? 0 ) <=> ( $b['created'] ?? 0 );
				}
			);
			$ops = array_slice( $ops, -self::MAX_OPS, null, true );
		}

		if ( false === get_option( self::OPS_OPTION, false ) ) {
			add_option( self::OPS_OPTION, $ops, '', false );
		} else {
			update_option( self::OPS_OPTION, $ops, false );
		}
	}

	/**
	 * Fetch a single op record.
	 *
	 * @param string $op_id Operation id.
	 * @return array|null
	 */
	public static function get_op( string $op_id ): ?array {
		$ops = self::get_ops();
		$op  = $ops[ $op_id ] ?? null;
		if ( ! is_array( $op ) ) {
			return null;
		}
		if ( (int) ( $op['expires'] ?? 0 ) < time() ) {
			return null;
		}
		return $op;
	}

	/**
	 * Abilities whose execute callback honors a dry_run flag and never
	 * writes when it is set.
	 *
	 * This must be an explicit allowlist: injecting a dry_run parameter into
	 * an ability that ignores it would turn a "preview" into a real write.
	 *
	 * @return array<int, string>
	 */
	public static function preview_capable_abilities(): array {
		$abilities = array(
			'mpc-clearvibe-wp/system-search-replace',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_preview_capable_abilities', $abilities );
			if ( is_array( $filtered ) ) {
				$abilities = array_values( array_unique( array_map( 'strval', $filtered ) ) );
			}
		}

		return $abilities;
	}

	/**
	 * Whether the ability honors dry-run and can produce a safe preview.
	 *
	 * @param string $ability_name Ability name.
	 * @return bool
	 */
	public static function supports_preview( string $ability_name ): bool {
		return in_array( $ability_name, self::preview_capable_abilities(), true );
	}

	/**
	 * Whether this input requests a non-destructive dry run for the ability.
	 *
	 * @param string $ability_name Ability name.
	 * @param mixed  $input        Ability input.
	 * @return bool
	 */
	public static function is_preview_request( string $ability_name, $input ): bool {
		if ( ! self::supports_preview( $ability_name ) ) {
			return false;
		}
		return is_array( $input ) && ! empty( $input['dry_run'] );
	}

	/**
	 * Generate a dry-run preview by invoking the ability's execute callback
	 * with dry_run forced on.
	 *
	 * @param callable $callback Ability execute callback.
	 * @param mixed    $input    Ability input.
	 * @return mixed Preview result or WP_Error.
	 */
	public static function generate_preview( callable $callback, $input ) {
		$input            = is_array( $input ) ? $input : array();
		$input['dry_run'] = true;

		$previous                                  = MPC_ClearVibe_WP_Security::$force_dry_run;
		MPC_ClearVibe_WP_Security::$force_dry_run = true;
		try {
			$result = call_user_func( $callback, $input );
		} finally {
			MPC_ClearVibe_WP_Security::$force_dry_run = $previous;
		}
		return $result;
	}

	/**
	 * Hash of a preview result for drift comparison.
	 *
	 * @param mixed $preview Preview result.
	 * @return string
	 */
	public static function preview_hash( $preview ): string {
		return hash( 'sha256', (string) wp_json_encode( self::normalize( $preview ) ) );
	}

	/**
	 * Create a pending op record for a dangerous ability call.
	 *
	 * If a pending op already exists for the same ability + input + user,
	 * it is returned instead of creating a duplicate.
	 *
	 * @param string        $ability_name Ability name.
	 * @param mixed         $input        Ability input.
	 * @param callable|null $execute      Ability execute callback (for preview).
	 * @param bool          $previewable  Whether the ability supports dry_run.
	 * @return array{op_id: string, op: array}
	 */
	public static function create_op( string $ability_name, $input, ?callable $execute = null, bool $previewable = false ): array {
		$input      = is_array( $input ) ? $input : array();
		$hash       = self::input_hash( $input );
		$user_id    = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;
		$preview    = null;
		$prev_hash  = null;

		if ( $previewable && is_callable( $execute ) ) {
			$preview = self::generate_preview( $execute, $input );
			if ( is_wp_error( $preview ) ) {
				$preview = array(
					'preview_error' => $preview->get_error_message(),
				);
			}
			$prev_hash = self::preview_hash( $preview );
		}

		$ops = self::get_ops();
		$now = time();

		foreach ( $ops as $existing_id => $existing ) {
			if (
				( $existing['ability'] ?? '' ) === $ability_name
				&& ( $existing['input_hash'] ?? '' ) === $hash
				&& (int) ( $existing['user_id'] ?? 0 ) === $user_id
				&& 'pending' === ( $existing['status'] ?? '' )
				&& (int) ( $existing['expires'] ?? 0 ) > $now
			) {
				return array(
					'op_id' => $existing_id,
					'op'    => $existing,
				);
			}
		}

		$op_id = 'op_' . wp_generate_password( 24, false, false );
		$op    = array(
			'id'           => $op_id,
			'ability'      => $ability_name,
			'input_hash'   => $hash,
			'input'        => MPC_ClearVibe_WP_Security::redact_input( $input ),
			'preview'      => $preview,
			'preview_hash' => $prev_hash,
			'status'       => 'pending',
			'user_id'      => $user_id,
			'created'      => $now,
			'expires'      => $now + self::ttl(),
			'approved_by'  => 0,
			'approved_at'  => 0,
		);
		$op['proof']   = self::proof( $op );
		$ops[ $op_id ] = $op;
		self::save_ops( $ops );

		return array(
			'op_id' => $op_id,
			'op'    => $op,
		);
	}

	/**
	 * Approve a pending op (admin action).
	 *
	 * @param string $op_id   Operation id.
	 * @param int    $admin_id Approving user id.
	 * @return true|\WP_Error
	 */
	public static function approve( string $op_id, int $admin_id ) {
		$ops = self::get_ops();
		if ( ! isset( $ops[ $op_id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_op_not_found', __( 'Operation not found or expired.', 'mpc-clearvibe-wp' ) );
		}

		$op = $ops[ $op_id ];
		if ( 'pending' !== ( $op['status'] ?? '' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_op_not_pending', __( 'Operation is not pending approval.', 'mpc-clearvibe-wp' ) );
		}
		if ( (int) $op['expires'] < time() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_op_expired', __( 'Operation has expired.', 'mpc-clearvibe-wp' ) );
		}

		$op['status']      = 'approved';
		$op['approved_by'] = $admin_id;
		$op['approved_at'] = time();
		$op['proof']       = self::proof( $op );
		$ops[ $op_id ]     = $op;
		self::save_ops( $ops );

		MPC_ClearVibe_WP_Audit::log_event( 'mpc-clearvibe-wp/op-approve', $op['ability'], array( 'op_id' => $op_id ) );

		return true;
	}

	/**
	 * Deny a pending op (admin action).
	 *
	 * @param string $op_id    Operation id.
	 * @param int    $admin_id Denying user id.
	 * @return true|\WP_Error
	 */
	public static function deny( string $op_id, int $admin_id ) {
		$ops = self::get_ops();
		if ( ! isset( $ops[ $op_id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_op_not_found', __( 'Operation not found or expired.', 'mpc-clearvibe-wp' ) );
		}

		$op           = $ops[ $op_id ];
		$op['status'] = 'denied';
		$op['proof']  = self::proof( $op );
		$ops[ $op_id ] = $op;
		self::save_ops( $ops );

		MPC_ClearVibe_WP_Audit::log_event( 'mpc-clearvibe-wp/op-deny', $op['ability'], array( 'op_id' => $op_id ) );

		return true;
	}

	/**
	 * Verify an op id presented as the confirmation token.
	 *
	 * Checks existence, integrity (HMAC proof), approval state, expiry,
	 * input drift, and — when a preview was captured — state drift.
	 *
	 * @param string        $op_id        Operation id from the token.
	 * @param string        $ability_name Ability being executed.
	 * @param mixed         $input        Current ability input.
	 * @param callable|null $execute      Execute callback for drift re-preview.
	 * @return true|\WP_Error
	 */
	public static function verify_op( string $op_id, string $ability_name, $input, ?callable $execute = null ) {
		$op = self::get_op( $op_id );
		if ( null === $op ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_op_not_found',
				__( 'Approval operation not found or expired.', 'mpc-clearvibe-wp' ),
				array( 'cause' => 'approval_flow' )
			);
		}

		if ( ! self::proof_valid( $op ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_op_tampered',
				__( 'Approval operation record failed integrity check.', 'mpc-clearvibe-wp' ),
				array( 'cause' => 'approval_flow' )
			);
		}

		if ( ( $op['ability'] ?? '' ) !== $ability_name ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_op_mismatch',
				__( 'Approval operation does not match this ability.', 'mpc-clearvibe-wp' ),
				array( 'cause' => 'approval_flow' )
			);
		}

		// The op is bound to the user who requested approval — an approved
		// op id must not be consumable by a different account, even one with
		// the same capability.
		if ( (int) ( $op['user_id'] ?? 0 ) !== (int) get_current_user_id() ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_op_user_mismatch',
				__( 'Approval operation belongs to a different user.', 'mpc-clearvibe-wp' ),
				array( 'cause' => 'approval_flow' )
			);
		}

		if ( 'approved' !== ( $op['status'] ?? '' ) ) {
			$status = (string) ( $op['status'] ?? 'unknown' );
			return new \WP_Error(
				'mpc_clearvibe_wp_op_not_approved',
				/* translators: %s: operation status */
				sprintf( __( 'Operation has not been approved yet (status: %s).', 'mpc-clearvibe-wp' ), $status ),
				array( 'cause' => 'approval_flow' )
			);
		}

		// Input drift: the retried call must match what was approved.
		if ( self::input_hash( $input ) !== ( $op['input_hash'] ?? '' ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_op_input_drift',
				__( 'Input differs from the approved operation. Re-request approval.', 'mpc-clearvibe-wp' ),
				array( 'cause' => 'approval_flow' )
			);
		}

		// State drift: re-run the preview and compare with what was approved.
		if ( null !== ( $op['preview_hash'] ?? null ) && is_callable( $execute ) ) {
			$fresh = self::generate_preview( $execute, $input );
			if ( is_wp_error( $fresh ) || self::preview_hash( $fresh ) !== $op['preview_hash'] ) {
				return new \WP_Error(
					'mpc_clearvibe_wp_op_state_drift',
					__( 'Site state changed since approval. Re-request approval.', 'mpc-clearvibe-wp' ),
					array( 'cause' => 'conflict' )
				);
			}
		}

		// Single use: consume the op before returning success.
		$ops           = self::get_ops();
		$op['status']  = 'consumed';
		$op['proof']   = self::proof( $op );
		$ops[ $op_id ] = $op;
		self::save_ops( $ops );

		return true;
	}

	/**
	 * Whether a token string references an op id.
	 *
	 * @param string $token Confirmation token.
	 * @return bool
	 */
	public static function is_op_token( string $token ): bool {
		return 0 === strpos( $token, 'op_' );
	}

	/**
	 * Execute-level approval gate wrapped around a dangerous ability's
	 * execute callback.
	 *
	 * Runs at execute time so WP_Error data (op id, preview, expiry) reaches
	 * the client — permission_callback errors are flattened by the Abilities
	 * API into a generic ability_invalid_permissions.
	 *
	 * @param string   $ability_name Ability name.
	 * @param mixed    $input        Ability input.
	 * @param callable $execute      The wrapped (possibly async) execute callback.
	 * @param bool     $previewable  Whether the ability supports dry-run preview.
	 * @return mixed Ability result or WP_Error.
	 */
	public static function execute_gate( string $ability_name, $input, callable $execute, bool $previewable = false ) {
		$input = is_array( $input ) ? $input : array();
		$token = isset( $input['confirm_dangerous_action'] ) ? (string) $input['confirm_dangerous_action'] : '';

		if ( ! empty( $input['request_approval'] ) ) {
			$created = self::create_op( $ability_name, $input, $execute, $previewable );
			$op      = $created['op'];

			return new \WP_Error(
				'mpc_clearvibe_wp_approval_required',
				/* translators: %s: operation id */
				sprintf( __( 'Approval request created. Ask a site administrator to approve operation "%s" in the ClearVibe AI settings page, then retry with confirm_dangerous_action set to that op id.', 'mpc-clearvibe-wp' ), $created['op_id'] ),
				array(
					'cause'      => 'approval_flow',
					'op_id'      => $created['op_id'],
					'preview'    => $op['preview'] ?? null,
					'expires'    => $op['expires'] ?? 0,
					'approve_in' => function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mpc-clearvibe-wp' ) : 'wp-admin',
				)
			);
		}

		if ( '' !== $token && self::is_op_token( $token ) ) {
			$verified = self::verify_op( $token, $ability_name, $input, $execute );
			if ( is_wp_error( $verified ) ) {
				return $verified;
			}
		}

		return call_user_func( $execute, $input );
	}
}
