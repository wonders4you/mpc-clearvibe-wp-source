<?php
/**
 * MCP HTTP observability.
 *
 * Watches MCP transport HTTP requests and records slow or fatal shutdowns
 * without logging request bodies, authentication headers or session data.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Observability for MCP HTTP transport.
 */
class MPC_ClearVibe_WP_Observability {

	/**
	 * Option name for the bounded MCP HTTP timing log.
	 *
	 * @var string
	 */
	const TIMING_LOG_OPTION = 'simple_press_mpc_mcp_http_timings';

	/**
	 * Option name for the bounded ability-level timing log.
	 *
	 * @var string
	 */
	const ABILITY_TIMING_LOG_OPTION = 'simple_press_mpc_ability_timings';

	/**
	 * Maximum number of log entries kept.
	 *
	 * @var int
	 */
	const MAX_LOG_ENTRIES = 50;

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'watch_mcp_http_request' ), 0 );
	}

	/**
	 * Register a shutdown watcher for MCP HTTP requests.
	 *
	 * @return void
	 */
	public static function watch_mcp_http_request(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}

		if ( ! self::is_mcp_request_uri() ) {
			return;
		}

		$method       = self::get_server_text_value( 'REQUEST_METHOD' );
		$method       = '' !== $method ? strtoupper( $method ) : 'UNKNOWN';
		$route        = self::normalize_mcp_route( self::get_server_text_value( 'REQUEST_URI' ) );
		$start        = microtime( true );
		$start_memory = memory_get_usage( true );

		register_shutdown_function(
			static function () use ( $start, $start_memory, $method, $route ): void {
				$duration_ms = ( microtime( true ) - $start ) * 1000;
				$error       = error_get_last();
				$fatal_types = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR );
				$is_fatal    = is_array( $error ) && isset( $error['type'] ) && in_array( (int) $error['type'], $fatal_types, true );

				$threshold = (float) apply_filters( 'mpc_clearvibe_wp_mcp_http_slow_threshold_ms', 10000.0 );
				if ( ! $is_fatal && $duration_ms < $threshold ) {
					return;
				}

				$status  = $is_fatal ? 'fatal' : 'slow_shutdown';
				$code    = $is_fatal ? 'php_fatal_shutdown' : 'slow_shutdown';
				$message = $is_fatal && isset( $error['message'] ) ? (string) $error['message'] : '';

				self::record(
					'mcp.http/' . $method . ' ' . $route,
					$duration_ms,
					array(
						'success' => ! $is_fatal,
						'code'    => $code,
						'message' => $message,
						'context' => array(
							'event'     => 'mcp.http.shutdown',
							'method'    => $method,
							'status'    => $status,
							'transport' => 'http',
							'server_id' => $route,
						),
					),
					memory_get_usage( true ) - $start_memory,
					memory_get_peak_usage( true )
				);
			}
		);
	}

	/**
	 * Whether the current request URI targets an MCP endpoint.
	 *
	 * @return bool
	 */
	public static function is_mcp_request_uri(): bool {
		$uri = self::get_server_text_value( 'REQUEST_URI' );
		return false !== strpos( $uri, 'mcp' ) && ( false !== strpos( $uri, '/wp-json/' ) || false !== strpos( $uri, '?rest_route=' ) );
	}

	/**
	 * Normalize an MCP route for logging.
	 *
	 * @param string $uri Request URI.
	 * @return string
	 */
	public static function normalize_mcp_route( string $uri ): string {
		$uri = remove_query_arg( array( '_', 'XDEBUG_SESSION' ), $uri );

		if ( preg_match( '#/wp-json/mcp/([^/?]+)#', $uri, $matches ) ) {
			return 'mcp/' . $matches[1];
		}

		if ( preg_match( '#[?&]rest_route=/mcp/([^/&]+)#', $uri, $matches ) ) {
			return 'mcp/' . $matches[1];
		}

		return 'mcp/unknown';
	}

	/**
	 * Sanitized scalar from $_SERVER.
	 *
	 * @param string $key Server key.
	 * @return string
	 */
	public static function get_server_text_value( string $key ): string {
		if ( ! isset( $_SERVER[ $key ] ) || ! is_scalar( $_SERVER[ $key ] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( (string) $_SERVER[ $key ] ) );
	}

	/**
	 * Record a bounded MCP HTTP timing entry.
	 *
	 * @param string $key      Entry key.
	 * @param float  $duration_ms Duration in milliseconds.
	 * @param array  $details  Extra details.
	 * @param int    $memory_delta Memory delta in bytes.
	 * @param int    $memory_peak  Peak memory in bytes.
	 * @return void
	 */
	public static function record( string $key, float $duration_ms, array $details, int $memory_delta, int $memory_peak ): void {
		$log = get_option( self::TIMING_LOG_OPTION, array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}

		$log[] = array(
			'time'         => gmdate( 'c' ),
			'key'          => $key,
			'duration_ms'  => round( $duration_ms, 3 ),
			'memory_delta' => $memory_delta,
			'memory_peak'  => $memory_peak,
			'success'      => ! empty( $details['success'] ),
			'code'         => $details['code'] ?? '',
			'message'      => $details['message'] ?? '',
			'context'      => $details['context'] ?? array(),
		);

		$log = array_slice( $log, -self::MAX_LOG_ENTRIES );

		if ( false === get_option( self::TIMING_LOG_OPTION, false ) ) {
			add_option( self::TIMING_LOG_OPTION, $log, '', 'no' );
			return;
		}

		update_option( self::TIMING_LOG_OPTION, $log, 'no' );
	}

	/**
	 * Read the MCP HTTP timing log.
	 *
	 * @return array
	 */
	public static function get_log(): array {
		$log = get_option( self::TIMING_LOG_OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Wrap an ability execute callback with lightweight timing capture.
	 *
	 * @param string   $ability_name Ability name.
	 * @param callable $callback    Original execute callback.
	 * @return callable Wrapped callback.
	 */
	public static function wrap_ability_timing_callback( string $ability_name, callable $callback ): callable {
		return function ( $input = array() ) use ( $ability_name, $callback ) {
			$start_time   = microtime( true );
			$start_memory = memory_get_usage( true );
			$result       = null;
			$thrown       = null;

			try {
				$result = call_user_func( $callback, $input );
				return $result;
			} catch ( \Throwable $exception ) {
				$thrown = $exception;
				throw $exception;
			} finally {
				$duration_ms = ( microtime( true ) - $start_time ) * 1000;
				self::maybe_record_ability_timing(
					$ability_name,
					$duration_ms,
					self::ability_timing_result_details( $result, $thrown ),
					memory_get_usage( true ) - $start_memory,
					memory_get_peak_usage( true )
				);
			}
		};
	}

	/**
	 * Derive timing status details from an ability result.
	 *
	 * @param mixed             $result Ability result.
	 * @param \Throwable|null   $thrown Thrown exception, if any.
	 * @return array{success:bool,code:string,message:string}
	 */
	public static function ability_timing_result_details( $result, ?\Throwable $thrown ): array {
		if ( $thrown instanceof \Throwable ) {
			return array(
				'success' => false,
				'code'    => 'exception',
				'message' => $thrown->getMessage(),
			);
		}

		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'code'    => $result->get_error_code(),
				'message' => $result->get_error_message(),
			);
		}

		if ( is_array( $result ) && array_key_exists( 'success', $result ) && true !== $result['success'] ) {
			$message = isset( $result['message'] ) && is_scalar( $result['message'] ) ? (string) $result['message'] : '';
			return array(
				'success' => false,
				'code'    => 'ability_failure',
				'message' => $message,
			);
		}

		return array(
			'success' => true,
			'code'    => '',
			'message' => '',
		);
	}

	/**
	 * Store slow or failed ability timings in a bounded option.
	 *
	 * @param string $ability_name Ability name.
	 * @param float  $duration_ms  Duration in milliseconds.
	 * @param array  $details      Result details.
	 * @param int    $memory_delta Memory delta in bytes.
	 * @param int    $memory_peak  Peak memory in bytes.
	 * @return void
	 */
	public static function maybe_record_ability_timing( string $ability_name, float $duration_ms, array $details, int $memory_delta, int $memory_peak ): void {
		// Don't record the timing-read ability itself (infinite recursion guard).
		if ( 'mpc-clearvibe-wp/system-ability-timings' === $ability_name ) {
			return;
		}

		$threshold_ms = (float) apply_filters( 'mpc_clearvibe_wp_ability_timing_threshold_ms', 1000.0 );
		$success      = isset( $details['success'] ) ? (bool) $details['success'] : true;

		// Only record slow or failed abilities.
		if ( $success && $duration_ms < $threshold_ms ) {
			return;
		}

		$entries = get_option( self::ABILITY_TIMING_LOG_OPTION, array() );
		if ( ! is_array( $entries ) ) {
			$entries = array();
		}

		$entries[] = array(
			'time'         => gmdate( 'c' ),
			'ability'      => $ability_name,
			'duration_ms'  => round( $duration_ms, 3 ),
			'memory_delta' => $memory_delta,
			'memory_peak'  => $memory_peak,
			'success'      => $success,
			'code'         => $details['code'] ?? '',
			'message'      => $details['message'] ?? '',
		);

		$entries = array_slice( $entries, -self::MAX_LOG_ENTRIES );

		if ( false === get_option( self::ABILITY_TIMING_LOG_OPTION, false ) ) {
			add_option( self::ABILITY_TIMING_LOG_OPTION, $entries, '', 'no' );
			return;
		}

		update_option( self::ABILITY_TIMING_LOG_OPTION, $entries, 'no' );
	}

	/**
	 * Read the ability-level timing log.
	 *
	 * @return array
	 */
	public static function get_ability_log(): array {
		$log = get_option( self::ABILITY_TIMING_LOG_OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Clear the ability-level timing log.
	 *
	 * @return void
	 */
	public static function clear_ability_log(): void {
		delete_option( self::ABILITY_TIMING_LOG_OPTION );
	}
}
