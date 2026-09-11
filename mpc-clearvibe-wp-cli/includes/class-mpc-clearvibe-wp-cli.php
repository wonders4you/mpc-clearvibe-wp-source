<?php
/**
 * CLI execution provider for MPC-ClearVibe-WP.
 *
 * @package MPC_ClearVibe_WP_CLI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CLI ability provider.
 */
class MPC_ClearVibe_WP_CLI implements MPC_ClearVibe_WP_Provider {

	/**
	 * Category slug.
	 *
	 * @var string
	 */
	const CATEGORY = 'system-cli';

	/**
	 * Register this provider with the loader.
	 *
	 * @param array<int, class-string> $groups Provider classes.
	 * @return array<int, class-string>
	 */
	public static function register_provider( array $groups ): array {
		$groups[] = __CLASS__;
		return $groups;
	}

	/**
	 * Register the category.
	 *
	 * @param array<string, array<string, string>> $categories Category definitions.
	 * @return array<string, array<string, string>>
	 */
	public static function register_category( array $categories ): array {
		$categories[ self::CATEGORY ] = array(
			'label'       => __( 'System CLI', 'mpc-clearvibe-wp-cli' ),
			'description' => __( 'Whitelisted command-line execution. Disabled by default for safety.', 'mpc-clearvibe-wp-cli' ),
		);
		return $categories;
	}

	/**
	 * Register the ability category slug.
	 *
	 * @param array<int, string> $categories Category slugs.
	 * @return array<int, string>
	 */
	public static function register_ability_category( array $categories ): array {
		$categories[] = self::CATEGORY;
		return $categories;
	}

	/**
	 * Disable the category by default.
	 *
	 * @param array<int, string> $categories Disabled category slugs.
	 * @return array<int, string>
	 */
	public static function disable_by_default( array $categories ): array {
		$categories[] = self::CATEGORY;
		return $categories;
	}

	/**
	 * Add a warning for the category.
	 *
	 * @param array<string, string> $warnings Category warnings.
	 * @return array<string, string>
	 */
	public static function register_category_warning( array $warnings ): array {
		$warnings[ self::CATEGORY ] = __( 'Allows the MCP client to run whitelisted shell commands. This is equivalent to giving the client limited server shell access. Enable only if you accept the security risk.', 'mpc-clearvibe-wp-cli' );
		return $warnings;
	}

	/**
	 * Mark command execution as a dangerous ability requiring confirmation.
	 *
	 * @param array<int, string> $abilities Dangerous ability names.
	 * @return array<int, string>
	 */
	public static function register_dangerous_abilities( array $abilities ): array {
		$abilities[] = 'mpc-clearvibe-wp/system-cli-run';
		return $abilities;
	}

	/**
	 * Get ability definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/system-cli-list-commands' => self::list_commands_ability(),
			'mpc-clearvibe-wp/system-cli-run'           => self::run_ability(),
		);
	}

	/**
	 * Common MCP meta.
	 *
	 * @param bool $readonly    Whether the ability is read-only.
	 * @param bool $destructive Whether the ability is destructive.
	 * @param bool $idempotent  Whether the ability is idempotent.
	 * @return array<string, mixed>
	 */
	private static function meta( bool $readonly = false, bool $destructive = false, bool $idempotent = false ): array {
		return array(
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array(
				'type'        => 'tool',
				'annotations' => array(
					'readonly'    => $readonly,
					'destructive' => $destructive,
					'idempotent'  => $idempotent,
				),
			),
		);
	}

	/**
	 * Get the default allowlist.
	 *
	 * Keys are command slugs, values are arrays with:
	 * - command: full command path or executable name.
	 * - args:    array of allowed argument tokens (use * for any token at that position).
	 * - max_output: optional maximum output bytes.
	 * - allow_flags: optional bool; when false, wildcard (*) values starting
	 *   with "-" are rejected to block interpreter flags like --require.
	 *
	 * @return array<string, array{command: string, args: array<int, string>, max_output: int, allow_flags?: bool}>
	 */
	private static function default_allowed_commands(): array {
		return array(
			'wp-cache-flush'      => array(
				'command'    => 'wp',
				'args'       => array( 'cache', 'flush' ),
				'max_output' => 1024,
			),
			'wp-rewrite-flush'    => array(
				'command'    => 'wp',
				'args'       => array( 'rewrite', 'flush' ),
				'max_output' => 1024,
			),
			'wp-plugin-list'      => array(
				'command'    => 'wp',
				'args'       => array( 'plugin', 'list' ),
				'max_output' => 65536,
			),
			'wp-plugin-status'    => array(
				'command'    => 'wp',
				'args'       => array( 'plugin', 'status' ),
				'max_output' => 65536,
			),
			'wp-theme-list'       => array(
				'command'    => 'wp',
				'args'       => array( 'theme', 'list' ),
				'max_output' => 65536,
			),
			'wp-core-version'     => array(
				'command'    => 'wp',
				'args'       => array( 'core', 'version' ),
				'max_output' => 1024,
			),
			'wp-db-size'          => array(
				'command'    => 'wp',
				'args'       => array( 'db', 'size' ),
				'max_output' => 10240,
			),
			'wp-transient-list'   => array(
				'command'    => 'wp',
				'args'       => array( 'transient', 'list' ),
				'max_output' => 131072,
			),
			'php-version'         => array(
				'command'    => 'php',
				'args'       => array( '-v' ),
				'max_output' => 1024,
			),
		);
	}

	/**
	 * Allowed commands.
	 *
	 * The allowlist is code-only: it can be replaced through the
	 * mpc_clearvibe_wp_cli_allowed_commands filter, but is intentionally
	 * NOT stored in a WordPress option. A DB-stored allowlist would be
	 * writable through the core options-update/options-add abilities,
	 * which would let an MCP client escalate to arbitrary code execution
	 * (e.g. adding "wp eval *").
	 *
	 * @return array<string, array{command: string, args: array<int, string>, max_output: int, allow_flags?: bool}>
	 */
	public static function get_allowed_commands(): array {
		$allowed = self::default_allowed_commands();

		if ( function_exists( 'apply_filters' ) ) {
			$custom = apply_filters( 'mpc_clearvibe_wp_cli_allowed_commands', $allowed );
			if ( is_array( $custom ) ) {
				$allowed = $custom;
			}
		}

		return $allowed;
	}

	/**
	 * List available CLI commands.
	 *
	 * @return array
	 */
	private static function list_commands_ability(): array {
		return array(
			'label'               => __( 'List CLI Commands', 'mpc-clearvibe-wp-cli' ),
			'description'         => __( 'Lists whitelisted commands that can be executed.', 'mpc-clearvibe-wp-cli' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'commands' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'slug'       => array( 'type' => 'string' ),
								'command'    => array( 'type' => 'string' ),
								'args'       => array( 'type' => 'array' ),
								'max_output' => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'commands' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_commands' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Execute a CLI command.
	 *
	 * @return array
	 */
	private static function run_ability(): array {
		return array(
			'label'               => __( 'Run CLI Command', 'mpc-clearvibe-wp-cli' ),
			'description'         => __( 'Executes a whitelisted command. Output is capped and shell metacharacters are rejected.', 'mpc-clearvibe-wp-cli' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug'    => array(
						'type'        => 'string',
						'description' => __( 'Command slug from list-commands.', 'mpc-clearvibe-wp-cli' ),
						'minLength'   => 1,
					),
					'args'    => array(
						'type'        => 'array',
						'description' => __( 'Arguments for the command. Only allowed tokens or simple values.', 'mpc-clearvibe-wp-cli' ),
						'items'       => array(
							'anyOf' => array(
								array( 'type' => 'string' ),
								array( 'type' => 'integer' ),
								array( 'type' => 'boolean' ),
							),
						),
						'default'     => array(),
					),
					'timeout' => array(
						'type'        => 'integer',
						'description' => __( 'Maximum seconds to wait for the command.', 'mpc-clearvibe-wp-cli' ),
						'default'     => 30,
						'minimum'     => 1,
						'maximum'     => 120,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'slug'      => array( 'type' => 'string' ),
					'exit_code' => array( 'type' => 'integer' ),
					'killed'    => array( 'type' => 'boolean' ),
					'stdout'    => array( 'type' => 'string' ),
					'stderr'    => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'run' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Execute list commands.
	 *
	 * @return array
	 */
	public static function list_commands(): array {
		$allowed = self::get_allowed_commands();
		$items   = array();

		foreach ( $allowed as $slug => $def ) {
			$items[] = array(
				'slug'       => $slug,
				'command'    => $def['command'] ?? '',
				'args'       => $def['args'] ?? array(),
				'max_output' => $def['max_output'] ?? 65536,
			);
		}

		return array(
			'success'  => true,
			'commands' => $items,
		);
	}

	/**
	 * Execute a whitelisted command.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function run( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) ? sanitize_key( (string) $input['slug'] ) : '';

		if ( '' === $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_missing_slug', __( 'Command slug is required.', 'mpc-clearvibe-wp-cli' ) );
		}

		$allowed = self::get_allowed_commands();
		if ( ! isset( $allowed[ $slug ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_not_allowed', __( 'This command is not in the allowlist.', 'mpc-clearvibe-wp-cli' ) );
		}

		$def          = $allowed[ $slug ];
		$command      = (string) ( $def['command'] ?? '' );
		$allowed_args = isset( $def['args'] ) && is_array( $def['args'] ) ? array_values( $def['args'] ) : array();
		$max_output   = isset( $def['max_output'] ) ? (int) $def['max_output'] : 65536;
		$allow_flags  = ! empty( $def['allow_flags'] );

		if ( '' === $command ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_invalid_def', __( 'Invalid command definition.', 'mpc-clearvibe-wp-cli' ) );
		}

		$provided_args = isset( $input['args'] ) && is_array( $input['args'] ) ? array_values( $input['args'] ) : array();
		$validated     = self::validate_args( $provided_args, $allowed_args, $allow_flags );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$timeout = isset( $input['timeout'] ) ? (int) $input['timeout'] : 30;
		if ( $timeout < 1 ) {
			$timeout = 1;
		}
		if ( $timeout > 120 ) {
			$timeout = 120;
		}

		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( $timeout + 10 );
		}

		$result = self::execute( $command, $validated, $timeout, $max_output );
		if ( is_array( $result ) ) {
			$result['slug'] = $slug;
		}

		return $result;
	}

	/**
	 * Validate provided arguments against the allowlist.
	 *
	 * @param array<int, mixed>  $provided    User-provided args.
	 * @param array<int, string> $allowed     Allowed arg tokens.
	 * @param bool               $allow_flags Whether wildcard args may start with "-".
	 * @return array<int, string>|\WP_Error
	 */
	private static function validate_args( array $provided, array $allowed, bool $allow_flags = false ) {
		$count_allowed  = count( $allowed );
		$count_provided = count( $provided );

		if ( $count_provided > $count_allowed ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_too_many_args', __( 'Too many arguments provided.', 'mpc-clearvibe-wp-cli' ) );
		}

		$validated = array();
		foreach ( $allowed as $index => $token ) {
			if ( ! isset( $provided[ $index ] ) ) {
				if ( '*' === $token ) {
					// Wildcard requires a value.
					return new \WP_Error( 'mpc_clearvibe_wp_cli_missing_arg', __( 'Missing command argument.', 'mpc-clearvibe-wp-cli' ) );
				}
				$validated[] = $token;
				continue;
			}

			$value = self::sanitize_arg_value( $provided[ $index ] );
			if ( is_wp_error( $value ) ) {
				return $value;
			}

			if ( '*' === $token && ! $allow_flags && str_starts_with( $value, '-' ) ) {
				return new \WP_Error(
					'mpc_clearvibe_wp_cli_flag_not_allowed',
					__( 'Wildcard arguments starting with "-" are not allowed for this command.', 'mpc-clearvibe-wp-cli' )
				);
			}

			if ( '*' !== $token && $token !== $value ) {
				return new \WP_Error( 'mpc_clearvibe_wp_cli_invalid_arg', sprintf(
					/* translators: 1: allowed token, 2: provided value. */
					__( 'Argument %1$s is not allowed. Provided: %2$s.', 'mpc-clearvibe-wp-cli' ),
					$token,
					$value
				) );
			}

			$validated[] = $value;
		}

		// Reject any remaining provided args beyond allowed length.
		if ( count( $validated ) < $count_provided ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_too_many_args', __( 'Too many arguments provided.', 'mpc-clearvibe-wp-cli' ) );
		}

		return $validated;
	}

	/**
	 * Sanitize a single argument value.
	 *
	 * @param mixed $value Raw value.
	 * @return string|\WP_Error
	 */
	private static function sanitize_arg_value( $value ) {
		if ( is_bool( $value ) ) {
			$value = $value ? '1' : '0';
		} elseif ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		} elseif ( ! is_string( $value ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_invalid_arg_type', __( 'Command arguments must be scalar strings or numbers.', 'mpc-clearvibe-wp-cli' ) );
		}

		$value = trim( $value );

		if ( '' === $value ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_empty_arg', __( 'Empty command argument is not allowed.', 'mpc-clearvibe-wp-cli' ) );
		}

		// Reject shell metacharacters and dangerous characters.
		if ( preg_match( '/[;|&$`\\<>\n\r\x00]/', $value ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_shell_meta', __( 'Command argument contains forbidden characters.', 'mpc-clearvibe-wp-cli' ) );
		}

		return $value;
	}

	/**
	 * Execute the command.
	 *
	 * @param string             $command    Executable name.
	 * @param array<int, string> $args       Arguments.
	 * @param int                $timeout    Timeout in seconds.
	 * @param int                $max_output Maximum output bytes.
	 * @return array|\WP_Error
	 */
	private static function execute( string $command, array $args, int $timeout, int $max_output ) {
		if ( ! function_exists( 'proc_open' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_no_proc_open', __( 'proc_open is not available on this server.', 'mpc-clearvibe-wp-cli' ) );
		}

		$command_path = self::resolve_executable( $command );
		if ( is_wp_error( $command_path ) ) {
			return $command_path;
		}

		// Array form bypasses the shell entirely: no metacharacter
		// interpretation, and proc_terminate() kills the real process
		// instead of orphaning a sh -c child.
		$argv = array_merge( array( $command_path ), $args );

		$descriptor = array(
			0 => array( 'pipe', 'r' ),
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		);

		$cwd = defined( 'ABSPATH' ) ? ABSPATH : getcwd();

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- intentionally controlled by allowlist.
		$process = proc_open( $argv, $descriptor, $pipes, $cwd, null );
		if ( ! is_resource( $process ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_exec_failed', __( 'Failed to start command.', 'mpc-clearvibe-wp-cli' ) );
		}

		// Close stdin immediately.
		fclose( $pipes[0] );

		// Set streams to non-blocking.
		stream_set_blocking( $pipes[1], false );
		stream_set_blocking( $pipes[2], false );

		$stdout     = '';
		$stderr     = '';
		$killed     = false;
		$exit       = -1;
		$start      = microtime( true );
		$max_output = min( 1048576, max( 1024, $max_output ) );

		while ( true ) {
			$status = proc_get_status( $process );
			if ( ! $status['running'] ) {
				// exitcode is only reliable on the first call after the
				// process exits — capture it here, a second call may
				// return -1.
				if ( isset( $status['exitcode'] ) && $status['exitcode'] >= 0 ) {
					$exit = (int) $status['exitcode'];
				}
				break;
			}

			$elapsed = microtime( true ) - $start;
			if ( $elapsed >= $timeout ) {
				$killed = true;
				proc_terminate( $process, 9 );
				break;
			}

			if ( strlen( $stdout ) < $max_output ) {
				$chunk = (string) stream_get_contents( $pipes[1], $max_output - strlen( $stdout ) + 1 );
				$stdout .= $chunk;
			}

			if ( strlen( $stderr ) < $max_output ) {
				$chunk = (string) stream_get_contents( $pipes[2], $max_output - strlen( $stderr ) + 1 );
				$stderr .= $chunk;
			}

			// Kill on either stream overflowing — otherwise the child
			// blocks writing to a full pipe and can only die on timeout.
			if ( strlen( $stdout ) > $max_output || strlen( $stderr ) > $max_output ) {
				$stdout  = substr( $stdout, 0, $max_output );
				$stderr  = substr( $stderr, 0, $max_output );
				$killed  = true;
				proc_terminate( $process, 9 );
				break;
			}

			usleep( 100000 );
		}

		// Final drain of whatever is still buffered in the pipes.
		$remaining = $max_output - strlen( $stdout );
		if ( $remaining > 0 ) {
			$stdout .= (string) stream_get_contents( $pipes[1], $remaining );
		}
		$remaining = $max_output - strlen( $stderr );
		if ( $remaining > 0 ) {
			$stderr .= (string) stream_get_contents( $pipes[2], $remaining );
		}

		fclose( $pipes[1] );
		fclose( $pipes[2] );

		// Fallback exit code when proc_get_status already reaped it.
		$close_exit = proc_close( $process );
		if ( -1 === $exit && -1 !== $close_exit ) {
			$exit = $close_exit;
		}

		$stdout = (string) preg_replace( '/\x1b\[[0-9;]*[a-zA-Z]/', '', $stdout );
		$stderr = (string) preg_replace( '/\x1b\[[0-9;]*[a-zA-Z]/', '', $stderr );

		// Redact obvious secrets from output.
		$stdout = self::redact_output( $stdout );
		$stderr = self::redact_output( $stderr );

		return array(
			'success'   => ! $killed && 0 === $exit,
			'exit_code' => $exit,
			'killed'    => $killed,
			'stdout'    => $stdout,
			'stderr'    => $stderr,
			'message'   => $killed
				? __( 'Command was killed due to timeout or output limit.', 'mpc-clearvibe-wp-cli' )
				: __( 'Command finished.', 'mpc-clearvibe-wp-cli' ),
		);
	}

	/**
	 * Resolve an executable to a full path.
	 *
	 * @param string $command Command name.
	 * @return string|\WP_Error
	 */
	private static function resolve_executable( string $command ) {
		$allowed = array( 'wp', 'php' );
		if ( ! in_array( $command, $allowed, true ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cli_exec_not_allowed', __( 'Executable not allowed.', 'mpc-clearvibe-wp-cli' ) );
		}

		$is_windows = ( '\\' === DIRECTORY_SEPARATOR );
		$which      = $is_windows ? 'where' : 'which';

		if ( function_exists( 'shell_exec' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- only allowed command names are passed.
			$path = shell_exec( $which . ' ' . escapeshellarg( $command ) );
			if ( is_string( $path ) ) {
				// Windows `where` may return several matches — take the first.
				$path = trim( (string) strtok( $path, "\r\n" ) );
				if ( '' !== $path && is_file( $path ) ) {
					return $path;
				}
			}
		}

		// Fallback to PATH lookup by proc_open (execvp semantics).
		return $command;
	}

	/**
	 * Redact secrets and credentials from command output.
	 *
	 * @param string $output Raw output.
	 * @return string
	 */
	private static function redact_output( string $output ): string {
		$patterns = array(
			'/\b(DB_PASSWORD|DB_USER|DB_HOST|DB_NAME|AUTH_KEY|SECURE_AUTH_KEY|LOGGED_IN_KEY|NONCE_KEY|AUTH_SALT|LOGGED_IN_SALT)\s*=\s*[^\s\n]+/i' => '$1=***',
			'/\b(password|pass|secret|token|key)\s*[:=]\s*[^\s\n]+/i' => '$1=***',
			'/\bBearer\s+[A-Za-z0-9\-\._~+\/]+=*/' => 'Bearer ***',
			'/\bBasic\s+[A-Za-z0-9]+=*/' => 'Basic ***',
		);

		foreach ( $patterns as $pattern => $replacement ) {
			$output = (string) preg_replace( $pattern, $replacement, $output );
		}

		return $output;
	}
}
