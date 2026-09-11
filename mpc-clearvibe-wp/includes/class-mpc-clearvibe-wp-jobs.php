<?php
/**
 * Detached (background) execution for long-running abilities.
 *
 * Jobs are enqueued through the ability's normal call path (all permission
 * and confirmation checks run at enqueue time), then executed by WP-Cron
 * under the original user's account. Results are stored for polling via
 * the system-job-status ability.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asynchronous ability job queue.
 */
class MPC_ClearVibe_WP_Jobs {

	/**
	 * Option name storing job records.
	 */
	const JOBS_OPTION = 'simple_press_mpc_jobs';

	/**
	 * Cron hook used to run a queued job.
	 */
	const RUN_HOOK = 'mpc_clearvibe_wp_run_job';

	/**
	 * Maximum number of job records kept.
	 */
	const MAX_JOBS = 100;

	/**
	 * Job record time-to-live (24 hours).
	 */
	const JOB_TTL = DAY_IN_SECONDS;

	/**
	 * True while a job is executing its stored ability call.
	 *
	 * The confirmation gate consults this so a job enqueued after a valid
	 * confirmation does not have to confirm again inside cron.
	 *
	 * @var bool
	 */
	private static $executing_job = false;

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( self::RUN_HOOK, array( __CLASS__, 'run' ) );
	}

	/**
	 * Abilities that accept run_async and can be detached.
	 *
	 * @return array<int, string>
	 */
	public static function async_abilities(): array {
		$abilities = array(
			'mpc-clearvibe-wp/tools-export',
			'mpc-clearvibe-wp/system-search-replace',
			'mpc-clearvibe-wp/system-update-core',
			'mpc-clearvibe-wp/system-update-db',
			'mpc-clearvibe-wp/system-verify-checksums',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_async_abilities', $abilities );
			if ( is_array( $filtered ) ) {
				$abilities = array_values( array_unique( array_map( 'strval', $filtered ) ) );
			}
		}

		return $abilities;
	}

	/**
	 * Whether the ability supports detached execution.
	 *
	 * @param string $ability_name Ability name.
	 * @return bool
	 */
	public static function supports_async( string $ability_name ): bool {
		return in_array( $ability_name, self::async_abilities(), true );
	}

	/**
	 * Whether the jobs runner is currently executing a job.
	 *
	 * @return bool
	 */
	public static function is_executing_job(): bool {
		return self::$executing_job;
	}

	/**
	 * Load all job records.
	 *
	 * @return array<string, array>
	 */
	public static function get_jobs(): array {
		$jobs = get_option( self::JOBS_OPTION, array() );
		return is_array( $jobs ) ? $jobs : array();
	}

	/**
	 * Fetch a single job record.
	 *
	 * @param string $job_id Job id.
	 * @return array|null
	 */
	public static function get_job( string $job_id ): ?array {
		$jobs = self::get_jobs();
		$job  = $jobs[ $job_id ] ?? null;
		return is_array( $job ) ? $job : null;
	}

	/**
	 * Persist the job map, pruning expired and oldest entries.
	 *
	 * @param array<string, array> $jobs Job records keyed by id.
	 * @return void
	 */
	private static function save_jobs( array $jobs ): void {
		$now = time();
		foreach ( $jobs as $id => $job ) {
			if ( in_array( $job['status'] ?? '', array( 'done', 'failed' ), true )
				&& (int) ( $job['finished'] ?? 0 ) + self::JOB_TTL < $now
			) {
				unset( $jobs[ $id ] );
			}
		}

		if ( count( $jobs ) > self::MAX_JOBS ) {
			uasort(
				$jobs,
				static function ( $a, $b ) {
					return ( $a['created'] ?? 0 ) <=> ( $b['created'] ?? 0 );
				}
			);
			$jobs = array_slice( $jobs, -self::MAX_JOBS, null, true );
		}

		if ( false === get_option( self::JOBS_OPTION, false ) ) {
			add_option( self::JOBS_OPTION, $jobs, '', false );
		} else {
			update_option( self::JOBS_OPTION, $jobs, false );
		}
	}

	/**
	 * Enqueue an ability call as a background job.
	 *
	 * Called from the async execute wrapper after all permission and
	 * confirmation checks have already passed. The stored input keeps the
	 * confirmation token but drops run_async so the cron-time call runs
	 * for real.
	 *
	 * @param string $ability_name Ability name.
	 * @param mixed  $input        Ability input.
	 * @return array Job receipt.
	 */
	public static function enqueue( string $ability_name, $input ): array {
		$input = is_array( $input ) ? $input : array();
		// The call was already authorized at enqueue time; the op token is
		// single-use and already consumed, so strip it before storing.
		unset( $input['run_async'], $input['request_approval'], $input['confirm_dangerous_action'] );

		$job_id = 'job_' . wp_generate_password( 20, false, false );
		$jobs   = self::get_jobs();

		$jobs[ $job_id ] = array(
			'id'         => $job_id,
			'ability'    => $ability_name,
			'input'      => $input,
			'user_id'    => function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0,
			'status'     => 'queued',
			'result'     => null,
			'error_code' => null,
			'created'    => time(),
			'started'    => 0,
			'finished'   => 0,
		);
		self::save_jobs( $jobs );

		wp_schedule_single_event( time(), self::RUN_HOOK, array( $job_id ) );

		// Trigger cron promptly when possible; harmless if loopbacks are blocked.
		if ( function_exists( 'spawn_cron' ) && ! defined( 'DOING_CRON' ) ) {
			spawn_cron();
		}

		return array(
			'success' => true,
			'async'   => true,
			'job_id'  => $job_id,
			'status'  => 'queued',
			'message' => __( 'Job queued. Poll mpc-clearvibe-wp/system-job-status with this job_id for the result.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute a queued job (cron callback).
	 *
	 * Runs the ability through its normal execute path under the enqueuing
	 * user's account so capability checks and audit attribution stay intact.
	 *
	 * @param string $job_id Job id.
	 * @return void
	 */
	public static function run( string $job_id ): void {
		$jobs = self::get_jobs();
		$job  = $jobs[ $job_id ] ?? null;
		if ( ! is_array( $job ) || 'queued' !== ( $job['status'] ?? '' ) ) {
			return;
		}

		$job['status']           = 'running';
		$job['started']          = time();
		$jobs[ $job_id ]         = $job;
		self::save_jobs( $jobs );

		$previous_user = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;
		if ( ! empty( $job['user_id'] ) && function_exists( 'wp_set_current_user' ) ) {
			wp_set_current_user( (int) $job['user_id'] );
		}

		self::$executing_job = true;
		try {
			$ability = function_exists( 'wp_get_ability' ) ? wp_get_ability( (string) $job['ability'] ) : null;
			if ( null === $ability ) {
				$result = new \WP_Error( 'simple_press_mpc_job_ability_missing', __( 'Job ability is no longer registered.', 'mpc-clearvibe-wp' ) );
			} else {
				$result = $ability->execute( $job['input'] );
			}
		} finally {
			self::$executing_job = false;
			if ( function_exists( 'wp_set_current_user' ) ) {
				wp_set_current_user( $previous_user );
			}
		}

		$jobs = self::get_jobs();
		$job  = $jobs[ $job_id ] ?? $job;
		if ( is_wp_error( $result ) ) {
			$job['status']     = 'failed';
			$job['error_code'] = $result->get_error_code();
			$job['result']     = array(
				'error'   => $result->get_error_code(),
				'message' => $result->get_error_message(),
			);
		} else {
			$job['status'] = 'done';
			$job['result'] = self::truncate_result( $result );
		}
		$job['finished'] = time();
		$jobs[ $job_id ] = $job;
		self::save_jobs( $jobs );
	}

	/**
	 * Bound stored job results so huge payloads do not bloat the option.
	 *
	 * @param mixed $result Ability result.
	 * @return mixed
	 */
	private static function truncate_result( $result ) {
		$json = wp_json_encode( $result );
		if ( false !== $json && strlen( $json ) > 65536 ) {
			return array(
				'success'   => true,
				'truncated' => true,
				'message'   => __( 'Result exceeded the 64 KB job-result limit and was discarded. Re-run without run_async for the full payload.', 'mpc-clearvibe-wp' ),
			);
		}
		return $result;
	}

	/**
	 * Public job records for the job-status ability.
	 *
	 * @param string|null $job_id Optional single job id.
	 * @return array
	 */
	public static function describe( ?string $job_id = null ): array {
		if ( null !== $job_id ) {
			$job = self::get_job( $job_id );
			if ( null === $job ) {
				return array();
			}
			return self::public_job( $job );
		}

		$out = array();
		foreach ( array_reverse( self::get_jobs(), true ) as $job ) {
			$out[] = self::public_job( $job, false );
		}
		return array( 'jobs' => $out );
	}

	/**
	 * Shape a job record for API output.
	 *
	 * @param array $job            Job record.
	 * @param bool  $include_result Include result payload.
	 * @return array
	 */
	private static function public_job( array $job, bool $include_result = true ): array {
		$out = array(
			'job_id'   => (string) ( $job['id'] ?? '' ),
			'ability'  => (string) ( $job['ability'] ?? '' ),
			'status'   => (string) ( $job['status'] ?? 'unknown' ),
			'created'  => (int) ( $job['created'] ?? 0 ),
			'started'  => (int) ( $job['started'] ?? 0 ),
			'finished' => (int) ( $job['finished'] ?? 0 ),
		);
		if ( $include_result ) {
			$out['result']     = $job['result'] ?? null;
			$out['error_code'] = $job['error_code'] ?? null;
		}
		return $out;
	}

	/**
	 * Ability definitions provided by this provider.
	 *
	 * @return array<string, array>
	 */
	public static function get_abilities(): array {
		$cap = function () {
			return current_user_can( 'manage_options' );
		};

		return array(
			'mpc-clearvibe-wp/system-job-status' => array(
				'label'               => __( 'Get job status', 'mpc-clearvibe-wp' ),
				'description'         => __( 'Returns the status and result of a detached (run_async) ability job.', 'mpc-clearvibe-wp' ),
				'category'            => 'system',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'job_id' => array(
							'type'        => 'string',
							'description' => __( 'Job id returned when the call was queued.', 'mpc-clearvibe-wp' ),
							'minLength'   => 1,
						),
					),
					'required'             => array( 'job_id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'job_id'     => array( 'type' => 'string' ),
						'ability'    => array( 'type' => 'string' ),
						'status'     => array( 'type' => 'string' ),
						'created'    => array( 'type' => 'integer' ),
						'started'    => array( 'type' => 'integer' ),
						'finished'   => array( 'type' => 'integer' ),
						'result'     => array(
							'type' => array( 'array', 'object', 'string', 'integer', 'number', 'boolean', 'null' ),
						),
						'error_code' => array( 'type' => array( 'string', 'null' ) ),
					),
				),
				'execute_callback'    => array( __CLASS__, 'job_status' ),
				'permission_callback' => $cap,
				'meta'                => array( 'show_in_rest' => true ),
			),
			'mpc-clearvibe-wp/system-job-list'   => array(
				'label'               => __( 'List jobs', 'mpc-clearvibe-wp' ),
				'description'         => __( 'Lists recent detached (run_async) ability jobs with their status.', 'mpc-clearvibe-wp' ),
				'category'            => 'system',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'jobs' => array( 'type' => 'array' ),
					),
				),
				'execute_callback'    => array( __CLASS__, 'job_list' ),
				'permission_callback' => $cap,
				'meta'                => array( 'show_in_rest' => true ),
			),
		);
	}

	/**
	 * Job status ability callback.
	 *
	 * @param mixed $input Ability input.
	 * @return array|\WP_Error
	 */
	public static function job_status( $input = null ) {
		$input  = is_array( $input ) ? $input : array();
		$job_id = isset( $input['job_id'] ) ? (string) $input['job_id'] : '';
		$job    = self::describe( $job_id );

		if ( empty( $job ) ) {
			return new \WP_Error( 'simple_press_mpc_job_not_found', __( 'Job not found.', 'mpc-clearvibe-wp' ) );
		}

		return $job;
	}

	/**
	 * Job list ability callback.
	 *
	 * @param mixed $input Ability input.
	 * @return array
	 */
	public static function job_list( $input = null ): array {
		return self::describe( null );
	}
}
