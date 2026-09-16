<?php
/**
 * MPC-ClearVibe-WP
 * Copyright (C) 2024-2026 Tomasz Urban (https://wonders4you.com/)
 *
 * Audit logging for ability executions.
 *
 * Logs every ability call (name, user ID, success/failure, timestamp)
 * to a custom database table for security and debugging purposes.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Audit logging class.
 */
class MPC_ClearVibe_WP_Audit {

	/**
	 * Option name for the audit log table version.
	 *
	 * @var string
	 */
	const TABLE_VERSION_OPTION = 'simple_press_mpc_audit_table_version';

	/**
	 * Option name for enabling/disabling audit logging.
	 *
	 * @var string
	 */
	const ENABLED_OPTION = 'simple_press_mpc_audit_enabled';

	/**
	 * Option name for retention in days.
	 *
	 * @var string
	 */
	const RETENTION_OPTION = 'simple_press_mpc_audit_retention_days';

	/**
	 * Default retention in days.
	 *
	 * @var int
	 */
	const RETENTION_DEFAULT = 30;

	/**
	 * Option name for ability timings.
	 *
	 * @var string
	 */
	const TIMINGS_OPTION = 'simple_press_mpc_ability_timings';

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_create_table' ), 30 );
		add_filter( 'wp_register_ability_args', array( __CLASS__, 'wrap_ability_args' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'schedule_prune' ) );
		add_action( 'simple_press_mpc_prune_audit', array( __CLASS__, 'prune' ) );
	}

	/**
	 * Wrap plugin execute callbacks so success, failure, and timings are recorded.
	 *
	 * @param array  $args         Ability args.
	 * @param string $ability_name Ability name.
	 * @return array
	 */
	public static function wrap_ability_args( array $args, string $ability_name ): array {
		if ( empty( $args['execute_callback'] ) || ! is_callable( $args['execute_callback'] ) ) {
			return $args;
		}

		$callback = $args['execute_callback'];
		if ( ! self::should_wrap_ability( $ability_name, $callback ) ) {
			return $args;
		}

		$permission = $args['permission_callback'] ?? null;
		$args['permission_callback'] = static function ( $input = null ) use ( $permission, $ability_name ) {
			$allowed = true;
			if ( is_callable( $permission ) ) {
				$allowed = call_user_func( $permission, $input );
			}

			if ( is_wp_error( $allowed ) ) {
				self::log_execution( $allowed, $ability_name, $input, get_current_user_id() );
				return $allowed;
			}

			if ( ! $allowed ) {
				self::log_execution(
					new \WP_Error( 'simple_press_mpc_forbidden', __( 'Permission denied.', 'mpc-clearvibe-wp' ) ),
					$ability_name,
					$input,
					get_current_user_id()
				);
				return false;
			}

			$scope = MPC_ClearVibe_WP_Security::current_app_password_allows( $ability_name );
			if ( is_wp_error( $scope ) ) {
				self::log_execution( $scope, $ability_name, $input, get_current_user_id() );
				return $scope;
			}

			return true;
		};

		$args['execute_callback'] = static function ( $input = null ) use ( $callback, $ability_name ) {
			$start  = microtime( true );
			$result = call_user_func( $callback, $input );
			if ( self::is_enabled() ) {
				self::record_timing( $ability_name, microtime( true ) - $start );
			}
			return self::log_execution( $result, $ability_name, $input, get_current_user_id() );
		};

		return $args;
	}

	/**
	 * Whether an ability should get audit logging and application-password scopes.
	 *
	 * Add-ons should register names under mpc-clearvibe-wp/ so they are included.
	 *
	 * @param string   $ability_name Ability name.
	 * @param callable $callback     Execute callback.
	 * @return bool
	 */
	private static function should_wrap_ability( string $ability_name, $callback ): bool {
		$namespace = class_exists( 'MPC_ClearVibe_WP_Security' ) ? MPC_ClearVibe_WP_Security::ability_namespace() . '/' : 'mpc-clearvibe-wp/';
		$wrap      = str_starts_with( $ability_name, $namespace ) || self::is_plugin_callback( $callback );

		if ( function_exists( 'apply_filters' ) ) {
			$wrap = (bool) apply_filters( 'mpc_clearvibe_wp_wrap_ability', $wrap, $ability_name, $callback );
		}

		return $wrap;
	}

	/**
	 * Whether a callback belongs to this plugin.
	 *
	 * @param callable $callback Execute callback.
	 * @return bool
	 */
	private static function is_plugin_callback( $callback ): bool {
		if ( is_array( $callback ) && isset( $callback[0] ) && is_string( $callback[0] ) ) {
			return str_starts_with( $callback[0], 'MPC_ClearVibe_WP_' )
				|| str_starts_with( $callback[0], 'Simple_Press_MPC_' );
		}

		return false;
	}

	/**
	 * Get the audit log table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'simple_press_mpc_audit';
	}

	/**
	 * Create the audit log table if it doesn't exist.
	 *
	 * @return void
	 */
	public static function maybe_create_table(): void {
		$current_version = get_option( self::TABLE_VERSION_OPTION, '0' );
		if ( version_compare( $current_version, '1.1.0', '>=' ) ) {
			return;
		}

		global $wpdb;
		$table = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ability_name VARCHAR(100) NOT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			success TINYINT(1) NOT NULL DEFAULT 1,
			error_code VARCHAR(100) DEFAULT NULL,
			context LONGTEXT DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY ability_name (ability_name),
			KEY user_id (user_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::TABLE_VERSION_OPTION, '1.1.0' );
	}

	/**
	 * Check if audit logging is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		return (bool) get_option( self::ENABLED_OPTION, true );
	}

	/**
	 * Retention period in days. Zero keeps logs indefinitely.
	 *
	 * @return int
	 */
	public static function retention_days(): int {
		$days = (int) get_option( self::RETENTION_OPTION, self::RETENTION_DEFAULT );
		return max( 0, $days );
	}

	/**
	 * Schedule daily pruning.
	 *
	 * @return void
	 */
	public static function schedule_prune(): void {
		if ( ! wp_next_scheduled( 'simple_press_mpc_prune_audit' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'simple_press_mpc_prune_audit' );
		}
	}

	/**
	 * Delete audit rows older than the retention window.
	 *
	 * @return void
	 */
	public static function prune(): void {
		$days = self::retention_days();
		if ( $days <= 0 ) {
			return;
		}

		global $wpdb;
		$table  = self::table_name();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$cutoff
			)
		);
	}

	/**
	 * Record execution timing statistics.
	 *
	 * @param string $ability_name Ability name.
	 * @param float  $seconds      Duration in seconds.
	 * @return void
	 */
	public static function record_timing( string $ability_name, float $seconds ): void {
		$timings = get_option( self::TIMINGS_OPTION, array() );
		if ( ! is_array( $timings ) ) {
			$timings = array();
		}

		if ( ! isset( $timings[ $ability_name ] ) || ! is_array( $timings[ $ability_name ] ) ) {
			$timings[ $ability_name ] = array(
				'count' => 0,
				'total' => 0.0,
				'last'  => 0.0,
				'max'   => 0.0,
				'avg'   => 0.0,
			);
		}

		$entry            = $timings[ $ability_name ];
		$entry['count']   = (int) $entry['count'] + 1;
		$entry['total']   = (float) $entry['total'] + $seconds;
		$entry['last']    = $seconds;
		$entry['max']     = max( (float) $entry['max'], $seconds );
		$entry['avg']     = $entry['total'] / $entry['count'];
		$timings[ $ability_name ] = $entry;

		if ( false === get_option( self::TIMINGS_OPTION, false ) ) {
			add_option( self::TIMINGS_OPTION, $timings, '', 'no' );
			return;
		}

		update_option( self::TIMINGS_OPTION, $timings, false );
	}

	/**
	 * Log an ability execution.
	 *
	 * @param mixed  $result      Execution result.
	 * @param string $ability_name Ability name.
	 * @param mixed  $input       Input data.
	 * @param int    $user_id     User ID.
	 * @return mixed The original result (unchanged).
	 */
	public static function log_execution( $result, string $ability_name, $input = null, int $user_id = 0 ) {
		if ( ! self::is_enabled() ) {
			return $result;
		}

		$success = true;
		$error_code = null;

		if ( is_wp_error( $result ) ) {
			$success = false;
			$error_code = $result->get_error_code();
		} elseif ( is_array( $result ) && isset( $result['success'] ) && ! $result['success'] ) {
			$success = false;
		}

		if ( 0 === $user_id ) {
			$user_id = get_current_user_id();
		}

		global $wpdb;
		$table = self::table_name();

		$context = self::build_context( $input );

		$wpdb->insert(
			$table,
			array(
				'ability_name' => $ability_name,
				'user_id'      => $user_id,
				'success'      => $success ? 1 : 0,
				'error_code'   => $error_code,
				'context'      => $context,
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%d', '%s', '%s', '%s' )
		);

		return $result;
	}

	/**
	 * Build the audit context payload: redacted input plus op linkage.
	 *
	 * @param mixed $input Ability input.
	 * @return string|null JSON-encoded context or null when empty.
	 */
	private static function build_context( $input ): ?string {
		$context = array();

		$uuid = class_exists( 'MPC_ClearVibe_WP_Security' )
			? MPC_ClearVibe_WP_Security::current_application_password_uuid()
			: '';
		if ( '' !== $uuid ) {
			$context['app_password'] = $uuid;
		}

		if ( is_array( $input ) && ! empty( $input ) ) {
			// Never persist the confirmation token itself; an approved op id is
			// tracked separately for forensics.
			if ( ! empty( $input['confirm_dangerous_action'] )
				&& is_string( $input['confirm_dangerous_action'] )
				&& 0 === strpos( $input['confirm_dangerous_action'], 'op_' )
			) {
				$context['op_id'] = $input['confirm_dangerous_action'];
			}
			unset( $input['confirm_dangerous_action'] );

			$context['input'] = class_exists( 'MPC_ClearVibe_WP_Security' )
				? MPC_ClearVibe_WP_Security::redact_input( $input )
				: $input;
		}

		if ( empty( $context ) ) {
			return null;
		}

		$json = wp_json_encode( $context );
		return false === $json ? null : $json;
	}

	/**
	 * Record a non-ability audit event (e.g. approval granted/denied).
	 *
	 * @param string $event   Event name, e.g. "mpc-clearvibe-wp/op-approve".
	 * @param string $subject Related ability or object identifier.
	 * @param array  $context Extra context (already redacted where needed).
	 * @return void
	 */
	public static function log_event( string $event, string $subject, array $context = array() ): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		global $wpdb;
		$wpdb->insert(
			self::table_name(),
			array(
				'ability_name' => $event,
				'user_id'      => get_current_user_id(),
				'success'      => 1,
				'error_code'   => $subject,
				'context'      => wp_json_encode( $context ),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%d', '%s', '%s', '%s' )
		);
	}

	/**
	 * Sanitize audit log filters from a request or ability input array.
	 *
	 * @param array<string, mixed> $source Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_filters( array $source ): array {
		$filters = array();

		if ( ! empty( $source['ability'] ) && is_string( $source['ability'] ) ) {
			$ability = sanitize_text_field( $source['ability'] );
			if ( '' !== $ability ) {
				$filters['ability'] = $ability;
			}
		}

		if ( ! empty( $source['result'] ) && in_array( $source['result'], array( 'success', 'failed' ), true ) ) {
			$filters['result'] = $source['result'];
		}

		if ( isset( $source['user_id'] ) && '' !== $source['user_id'] && is_numeric( $source['user_id'] ) ) {
			$user_id = (int) $source['user_id'];
			if ( $user_id > 0 ) {
				$filters['user_id'] = $user_id;
			}
		}

		foreach ( array( 'from', 'to' ) as $key ) {
			if ( ! empty( $source[ $key ] ) && is_string( $source[ $key ] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $source[ $key ] ) ) {
				$filters[ $key ] = $source[ $key ];
			}
		}

		return $filters;
	}

	/**
	 * Get recent audit log entries.
	 *
	 * @param int                  $limit   Number of entries to retrieve.
	 * @param int                  $offset  Offset for pagination.
	 * @param array<string, mixed> $filters Optional ability/result/user/date filters.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent( int $limit = 50, int $offset = 0, array $filters = array() ): array {
		global $wpdb;
		$table  = self::table_name();
		$limit  = max( 1, $limit );
		$offset = max( 0, $offset );
		$clause = self::filter_sql( $filters );
		$values = $clause['values'];
		$values[] = $limit;
		$values[] = $offset;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table}{$clause['sql']} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$values
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count audit rows, optionally filtered.
	 *
	 * @param array<string, mixed> $filters Optional ability/result/user/date filters.
	 * @return int
	 */
	public static function count_filtered( array $filters = array() ): int {
		global $wpdb;
		$table  = self::table_name();
		$clause = self::filter_sql( $filters );
		$sql    = "SELECT COUNT(*) FROM {$table}{$clause['sql']}";

		if ( empty( $clause['values'] ) ) {
			return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $clause['values'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Distinct ability names present in the audit log.
	 *
	 * @param int $limit Max names to return.
	 * @return array<int, string>
	 */
	public static function distinct_abilities( int $limit = 200 ): array {
		global $wpdb;
		$table = self::table_name();
		$limit = max( 1, min( 500, $limit ) );
		$rows  = $wpdb->get_col(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT DISTINCT ability_name FROM {$table} ORDER BY ability_name ASC LIMIT %d",
				$limit
			)
		);

		return is_array( $rows ) ? array_values( array_filter( array_map( 'strval', $rows ) ) ) : array();
	}

	/**
	 * Distinct user IDs present in the audit log (excluding 0).
	 *
	 * @param int $limit Max IDs to return.
	 * @return array<int, int>
	 */
	public static function distinct_user_ids( int $limit = 100 ): array {
		global $wpdb;
		$table = self::table_name();
		$limit = max( 1, min( 500, $limit ) );
		$rows  = $wpdb->get_col(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT DISTINCT user_id FROM {$table} WHERE user_id > 0 ORDER BY user_id ASC LIMIT %d",
				$limit
			)
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_values( array_map( 'intval', $rows ) );
	}

	/**
	 * Build a WHERE clause and placeholder values for log filters.
	 *
	 * @param array<string, mixed> $filters Filters.
	 * @return array{sql: string, values: array<int, mixed>}
	 */
	private static function filter_sql( array $filters ): array {
		global $wpdb;
		$where  = array();
		$values = array();

		if ( ! empty( $filters['ability'] ) && is_string( $filters['ability'] ) ) {
			$where[]  = 'ability_name LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $filters['ability'] ) . '%';
		}

		if ( isset( $filters['result'] ) && in_array( $filters['result'], array( 'success', 'failed' ), true ) ) {
			$where[]  = 'success = %d';
			$values[] = 'success' === $filters['result'] ? 1 : 0;
		}

		if ( ! empty( $filters['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$values[] = (int) $filters['user_id'];
		}

		if ( ! empty( $filters['from'] ) && is_string( $filters['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filters['from'] ) ) {
			$where[]  = 'created_at >= %s';
			$values[] = $filters['from'] . ' 00:00:00';
		}

		if ( ! empty( $filters['to'] ) && is_string( $filters['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filters['to'] ) ) {
			$where[]  = 'created_at <= %s';
			$values[] = $filters['to'] . ' 23:59:59';
		}

		return array(
			'sql'    => $where ? ( ' WHERE ' . implode( ' AND ', $where ) ) : '',
			'values' => $values,
		);
	}

	/**
	 * Get audit log statistics.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_stats(): array {
		global $wpdb;
		$table = self::table_name();

		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB
		$failed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE success = 0" ); // phpcs:ignore WordPress.DB

		// Most called abilities.
		$top_abilities = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT ability_name, COUNT(*) as count FROM {$table} GROUP BY ability_name ORDER BY count DESC LIMIT 10",
			ARRAY_A
		);

		return array(
			'total'         => $total,
			'failed'        => $failed,
			'success_rate'  => $total > 0 ? round( ( ( $total - $failed ) / $total ) * 100, 1 ) : 100,
			'top_abilities' => is_array( $top_abilities ) ? $top_abilities : array(),
		);
	}

	/**
	 * Clear all audit log entries.
	 *
	 * @return void
	 */
	public static function clear(): void {
		global $wpdb;
		$table = self::table_name();
		$wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB
	}
}
