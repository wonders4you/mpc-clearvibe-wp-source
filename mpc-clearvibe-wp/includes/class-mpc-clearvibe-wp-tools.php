<?php
/**
 * Tools abilities: export, site health, email, GDPR.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools abilities.
 */
class MPC_ClearVibe_WP_Tools {

	/**
	 * Uploads subdirectory for WXR files.
	 *
	 * @var string
	 */
	const EXPORT_DIR = 'mpc-clearvibe-wp-exports';

	/**
	 * How long export files are kept, in seconds.
	 *
	 * @var int
	 */
	const EXPORT_TTL = DAY_IN_SECONDS;

	/**
	 * Cron hook for deleting expired export files.
	 *
	 * @var string
	 */
	const PRUNE_HOOK = 'simple_press_mpc_prune_exports';

	/**
	 * Schedule export pruning.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'schedule_prune' ) );
		add_action( self::PRUNE_HOOK, array( __CLASS__, 'prune_exports' ) );
	}

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/tools-export'                => self::export_ability(),
			'mpc-clearvibe-wp/tools-health-report'         => self::health_report_ability(),
			'mpc-clearvibe-wp/tools-send-email'            => self::send_email_ability(),
			'mpc-clearvibe-wp/tools-export-personal-data'  => self::export_personal_data_ability(),
			'mpc-clearvibe-wp/tools-erase-personal-data'   => self::erase_personal_data_ability(),
			'mpc-clearvibe-wp/tools-list-audit-log'        => self::list_audit_log_ability(),
		);
	}

	/**
	 * Common meta.
	 *
	 * @param boolean $readonly    Whether the ability is read-only.
	 * @param boolean $destructive Whether the ability is destructive.
	 * @return array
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
	 * Export ability.
	 *
	 * @return array
	 */
	private static function export_ability(): array {
		return array(
			'label'               => __( 'Export Content', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Exports WordPress content to a WXR file in the uploads directory. The XML is not returned in the response. Files are deleted after 24 hours.', 'mpc-clearvibe-wp' ),
			'category'            => 'tools',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'content'    => array(
						'type'        => 'string',
						'description' => __( 'Content type to export. Unknown values fall back to "all".', 'mpc-clearvibe-wp' ),
						'default'     => 'all',
					),
					'author'     => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'Filter by author ID.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
					'category'   => array(
						'type'        => array( 'string', 'null' ),
						'description' => __( 'Filter by category slug or name.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
					'status'     => array(
						'type'        => 'string',
						'description' => __( 'Post status to export.', 'mpc-clearvibe-wp' ),
						'default'     => 'all',
					),
					'start_date' => array(
						'type'        => array( 'string', 'null' ),
						'description' => __( 'Start date (Y-m-d).', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
					'end_date'   => array(
						'type'        => array( 'string', 'null' ),
						'description' => __( 'End date (Y-m-d).', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'filename'  => array( 'type' => 'string' ),
					'path'      => array( 'type' => 'string' ),
					'url'       => array( 'type' => 'string' ),
					'byte_size' => array( 'type' => 'integer' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'export_content' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Health report ability.
	 *
	 * @return array
	 */
	private static function health_report_ability(): array {
		return array(
			'label'               => __( 'Site Health Report', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns a high-level site health summary without running slow async tests.', 'mpc-clearvibe-wp' ),
			'category'            => 'tools',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'          => array( 'type' => 'boolean' ),
					'wordpress_version' => array( 'type' => 'string' ),
					'php_version'      => array( 'type' => 'string' ),
					'database_version' => array( 'type' => 'string' ),
					'https'            => array( 'type' => 'boolean' ),
					'debug_mode'       => array( 'type' => 'boolean' ),
					'core_updates'     => array( 'type' => 'integer' ),
					'plugin_updates'   => array( 'type' => 'integer' ),
					'theme_updates'    => array( 'type' => 'integer' ),
					'tests'            => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'label'       => array( 'type' => 'string' ),
								'status'      => array( 'type' => 'string' ),
								'description' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'health_report' ),
			'permission_callback' => function () {
				return current_user_can( 'view_site_health_checks' ) || current_user_can( 'manage_options' );
			},
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Send email ability.
	 *
	 * @return array
	 */
	private static function send_email_ability(): array {
		return array(
			'label'               => __( 'Send Email', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Sends an email using the WordPress wp_mail function.', 'mpc-clearvibe-wp' ),
			'category'            => 'tools',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'to'          => array(
						'type'        => 'string',
						'description' => __( 'Recipient email address.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'subject'     => array(
						'type'        => 'string',
						'description' => __( 'Email subject.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'message'     => array(
						'type'        => 'string',
						'description' => __( 'Email body.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'headers'     => array(
						'type'        => array( 'string', 'array' ),
						'description' => __( 'Optional headers.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
					'attachments' => array(
						'type'        => array( 'string', 'array' ),
						'description' => __( 'Optional attachment file paths.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
				'required'             => array( 'to', 'subject', 'message' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'sent'    => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'send_email' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Export personal data ability.
	 *
	 * @return array
	 */
	private static function export_personal_data_ability(): array {
		return array(
			'label'               => __( 'Export Personal Data', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a personal data export request for an email address.', 'mpc-clearvibe-wp' ),
			'category'            => 'tools',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'email' => array(
						'type'    => 'string',
						'format'  => 'email',
						'minLength' => 1,
					),
				),
				'required'             => array( 'email' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'    => array( 'type' => 'boolean' ),
					'request_id' => array( 'type' => 'integer' ),
					'message'    => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'export_personal_data' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_privacy_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Erase personal data ability.
	 *
	 * @return array
	 */
	private static function erase_personal_data_ability(): array {
		return array(
			'label'               => __( 'Erase Personal Data', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a personal data erasure request for an email address.', 'mpc-clearvibe-wp' ),
			'category'            => 'tools',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'email' => array(
						'type'    => 'string',
						'format'  => 'email',
						'minLength' => 1,
					),
				),
				'required'             => array( 'email' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'    => array( 'type' => 'boolean' ),
					'request_id' => array( 'type' => 'integer' ),
					'message'    => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'erase_personal_data' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_privacy_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List audit log ability. MCP type is tool (not resource/prompt).
	 *
	 * @return array
	 */
	private static function list_audit_log_ability(): array {
		return array(
			'label'               => __( 'List Audit Log', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists recent MCP ability executions from the ClearVibe audit log. Read-only tool for reviewing what tools ran, who called them, and whether they succeeded.', 'mpc-clearvibe-wp' ),
			'category'            => 'tools',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'limit'    => array(
						'type'        => 'integer',
						'description' => __( 'Number of rows to return (1-50).', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
						'maximum'     => 50,
						'default'     => 20,
					),
					'offset'   => array(
						'type'        => 'integer',
						'description' => __( 'Pagination offset.', 'mpc-clearvibe-wp' ),
						'minimum'     => 0,
						'default'     => 0,
					),
					'ability'  => array(
						'type'        => 'string',
						'description' => __( 'Filter by ability name (partial match).', 'mpc-clearvibe-wp' ),
					),
					'result'   => array(
						'type'        => 'string',
						'description' => __( 'Filter by result.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'success', 'failed' ),
					),
					'user_id'  => array(
						'type'        => 'integer',
						'description' => __( 'Filter by WordPress user ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'from'     => array(
						'type'        => 'string',
						'description' => __( 'Start date (Y-m-d).', 'mpc-clearvibe-wp' ),
					),
					'to'       => array(
						'type'        => 'string',
						'description' => __( 'End date (Y-m-d).', 'mpc-clearvibe-wp' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'total'    => array( 'type' => 'integer' ),
					'loaded'   => array( 'type' => 'integer' ),
					'has_more' => array( 'type' => 'boolean' ),
					'items'    => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_audit_log' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true, false, true ),
		);
	}

	/**
	 * Execute export content.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function export_content( $input = null ): array|\WP_Error {
		if ( ! function_exists( 'export_wp' ) ) {
			require_once ABSPATH . 'wp-admin/includes/export.php';
		}

		// WordPress core defines wxr_cdata() as a nested function inside
		// export_wp(). Calling export_wp() a second time in the same PHP
		// process triggers a "Cannot redeclare wxr_cdata()" fatal error.
		// Detect this and return an error instead of crashing.
		if ( function_exists( 'wxr_cdata' ) ) {
			return new \WP_Error(
				'simple_press_mpc_export_already_run',
				__( 'WordPress export can only be run once per request due to a core limitation (wxr_cdata redeclaration).', 'mpc-clearvibe-wp' )
			);
		}

		$input = is_array( $input ) ? $input : array();

		// Sanitize input values.
		$allowed_content = array( 'all', 'post', 'page', 'attachment', 'nav_menu_item' );
		$content         = sanitize_text_field( $input['content'] ?? 'all' );
		if ( ! in_array( $content, $allowed_content, true ) ) {
			$content = 'all';
		}

		$allowed_status = array( 'all', 'publish', 'draft', 'private', 'pending', 'future' );
		$status         = sanitize_text_field( $input['status'] ?? 'all' );
		if ( ! in_array( $status, $allowed_status, true ) ) {
			$status = 'all';
		}

		$category = false;
		if ( ! empty( $input['category'] ) ) {
			$category = is_numeric( $input['category'] ) ? absint( $input['category'] ) : sanitize_text_field( (string) $input['category'] );
		}

		$args = array(
			'content'    => $content,
			'author'     => isset( $input['author'] ) ? absint( $input['author'] ) : false,
			'category'   => $category,
			'status'     => $status,
			'start_date' => isset( $input['start_date'] ) ? sanitize_text_field( $input['start_date'] ) : false,
			'end_date'   => isset( $input['end_date'] ) ? sanitize_text_field( $input['end_date'] ) : false,
		);

		foreach ( $args as $key => $value ) {
			if ( null === $value ) {
				$args[ $key ] = false;
			}
		}

		$dir = self::ensure_export_dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}

		self::prune_exports();

		$uploads      = wp_upload_dir();
		$relative_dir = self::EXPORT_DIR;

		$filename = sprintf(
			'export-%s-%s.xml',
			gmdate( 'Ymd-His' ),
			wp_generate_password( 12, false, false )
		);
		$path     = trailingslashit( $dir ) . $filename;
		$handle   = fopen( $path, 'wb' );
		if ( false === $handle ) {
			return new \WP_Error( 'simple_press_mpc_export_failed', __( 'Could not write the export file.', 'mpc-clearvibe-wp' ) );
		}

		$max      = MPC_ClearVibe_WP_Security::max_export_bytes();
		$written  = 0;
		$overflow = false;

		ob_start(
			static function ( string $chunk ) use ( $handle, &$written, &$overflow, $max ): string {
				if ( $overflow ) {
					return '';
				}
				$len = strlen( $chunk );
				if ( ( $written + $len ) > $max ) {
					$overflow = true;
					return '';
				}
				fwrite( $handle, $chunk );
				$written += $len;
				return '';
			},
			8192
		);

		// export_wp() sends download headers via header(); when output already
		// started (tests, REST context) that emits "Cannot modify header
		// information" warnings. Swallow just that warning for this call.
		set_error_handler(
			static function ( int $errno, string $errstr ): bool {
				return false !== strpos( $errstr, 'Cannot modify header information' );
			}
		);
		try {
			export_wp( $args );
		} finally {
			restore_error_handler();
		}
		ob_end_flush();
		fclose( $handle );

		// Only relevant when headers could actually be sent; when output
		// already started, export_wp()'s headers never took effect and
		// header_remove() would only warn.
		if ( function_exists( 'header_remove' ) && ! headers_sent() ) {
			header_remove( 'Content-Description' );
			header_remove( 'Content-Disposition' );
			header_remove( 'Content-Type' );
		}

		if ( $overflow || $written <= 0 ) {
			wp_delete_file( $path );
			if ( $overflow ) {
				return new \WP_Error(
					'simple_press_mpc_export_too_large',
					__( 'Export exceeded the 20 MB limit. Narrow the content type, author, or date range.', 'mpc-clearvibe-wp' )
				);
			}
			return new \WP_Error( 'simple_press_mpc_export_failed', __( 'Failed to capture export output.', 'mpc-clearvibe-wp' ) );
		}

		$relative = $relative_dir . '/' . $filename;

		return array(
			'success'   => true,
			'filename'  => $filename,
			'path'      => $relative,
			'url'       => trailingslashit( $uploads['baseurl'] ) . $relative,
			'byte_size' => $written,
			'message'   => __( 'Content exported to the uploads directory. The file is deleted after 24 hours.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Absolute path of the export directory.
	 *
	 * @return string|\WP_Error
	 */
	public static function export_dir() {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return new \WP_Error( 'simple_press_mpc_uploads_missing', __( 'Uploads directory is not available.', 'mpc-clearvibe-wp' ) );
		}

		return trailingslashit( $uploads['basedir'] ) . self::EXPORT_DIR;
	}

	/**
	 * Create the export directory and block listing.
	 *
	 * @return string|\WP_Error Directory path.
	 */
	public static function ensure_export_dir() {
		$dir = self::export_dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}

		if ( ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'simple_press_mpc_export_failed', __( 'Could not create the export directory.', 'mpc-clearvibe-wp' ) );
		}

		$index = trailingslashit( $dir ) . 'index.php';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}

		$htaccess = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			file_put_contents( $htaccess, "Options -Indexes\n" );
		}

		return $dir;
	}

	/**
	 * Schedule daily pruning of expired export files.
	 *
	 * @return void
	 */
	public static function schedule_prune(): void {
		if ( ! wp_next_scheduled( self::PRUNE_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PRUNE_HOOK );
		}
	}

	/**
	 * Delete export files older than the TTL.
	 *
	 * @return void
	 */
	public static function prune_exports(): void {
		$dir = self::export_dir();
		if ( is_wp_error( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		$cutoff = time() - self::EXPORT_TTL;
		$files  = glob( trailingslashit( $dir ) . 'export-*.xml' );
		if ( ! is_array( $files ) ) {
			return;
		}

		foreach ( $files as $file ) {
			if ( ! is_file( $file ) ) {
				continue;
			}
			$mtime = filemtime( $file );
			if ( false !== $mtime && $mtime < $cutoff ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Remove the export directory and its files.
	 *
	 * @return void
	 */
	public static function delete_export_dir(): void {
		$dir = self::export_dir();
		if ( is_wp_error( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		$items = scandir( $dir );
		if ( ! is_array( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = trailingslashit( $dir ) . $item;
			if ( is_file( $path ) ) {
				wp_delete_file( $path );
			}
		}

		rmdir( $dir );
	}

	/**
	 * Execute health report.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function health_report( $input = null ): array|\WP_Error {
		if ( ! function_exists( 'wp_get_update_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
		}

		$update_data = wp_get_update_data();

		$tests = array();
		if ( class_exists( 'WP_Site_Health' ) ) {
			$health = new \WP_Site_Health();
			$all    = $health->get_tests();
			foreach ( array( 'direct', 'async' ) as $group ) {
				if ( ! isset( $all[ $group ] ) ) {
					continue;
				}
				foreach ( $all[ $group ] as $test ) {
					if ( ! isset( $test['test'] ) || ! is_callable( $test['test'] ) ) {
						continue;
					}
					if ( 'async' === $group ) {
						// Skip async tests to avoid external requests during an ability call.
						$tests[] = array(
							'label'       => $test['label'] ?? '',
							'status'      => 'info',
							'description' => __( 'Async test skipped.', 'mpc-clearvibe-wp' ),
						);
						continue;
					}
					try {
						$result = call_user_func( $test['test'] );
						$tests[] = array(
							'label'       => $result['label'] ?? $test['label'] ?? '',
							'status'      => $result['status'] ?? 'info',
							'description' => wp_strip_all_tags( $result['description'] ?? '' ),
						);
					} catch ( \Throwable $e ) {
						$tests[] = array(
							'label'       => $test['label'] ?? '',
							'status'      => 'error',
							'description' => $e->getMessage(),
						);
					}
				}
			}
		}

		global $wp_db_version;

		return array(
			'success'           => true,
			'wordpress_version' => get_bloginfo( 'version' ),
			'php_version'       => PHP_VERSION,
			'database_version'  => (string) $wp_db_version,
			'https'             => is_ssl(),
			'debug_mode'        => defined( 'WP_DEBUG' ) && WP_DEBUG,
			'core_updates'      => (int) ( $update_data['counts']['wordpress'] ?? 0 ),
			'plugin_updates'    => (int) ( $update_data['counts']['plugins'] ?? 0 ),
			'theme_updates'     => (int) ( $update_data['counts']['themes'] ?? 0 ),
			'tests'             => $tests,
		);
	}

	/**
	 * Execute send email.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function send_email( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();

		$user_id    = get_current_user_id();
		$rate_key   = 'spmpc_email_rate_' . $user_id;
		$rate_state = get_transient( $rate_key );
		$rate_count = is_array( $rate_state ) ? (int) ( $rate_state['count'] ?? 0 ) : (int) $rate_state;
		$rate_start = is_array( $rate_state ) ? (int) ( $rate_state['start'] ?? time() ) : time();
		if ( $rate_count >= 10 ) {
			return new \WP_Error(
				'simple_press_mpc_rate_limited',
				__( 'Email rate limit reached (10 per hour). Try again later.', 'mpc-clearvibe-wp' )
			);
		}

		$to          = sanitize_email( $input['to'] ?? '' );
		$subject     = sanitize_text_field( $input['subject'] ?? '' );
		$message     = $input['message'] ?? '';
		$headers     = $input['headers'] ?? '';
		$attachments = $input['attachments'] ?? '';

		if ( ! is_email( $to ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_email', __( 'Invalid recipient email.', 'mpc-clearvibe-wp' ) );
		}

		if ( '' === $subject || '' === $message ) {
			return new \WP_Error( 'simple_press_mpc_invalid_input', __( 'Subject and message are required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! empty( $headers ) ) {
			if ( is_string( $headers ) ) {
				$headers = array_filter( array_map( 'trim', explode( "\n", $headers ) ) );
			}
			$clean = array();
			foreach ( (array) $headers as $header ) {
				$header = str_replace( array( "\r", "\n", '%0d', '%0a', '%0D', '%0A' ), '', (string) $header );
				if ( MPC_ClearVibe_WP_Security::is_allowed_mail_header( $header ) ) {
					$clean[] = $header;
				}
			}
			$headers = $clean;
		}

		if ( ! empty( $attachments ) ) {
			if ( is_string( $attachments ) ) {
				$attachments = array_filter( array_map( 'trim', explode( ',', $attachments ) ) );
			}
			$clean_attachments = array();
			foreach ( (array) $attachments as $path ) {
				$real = MPC_ClearVibe_WP_Security::resolve_path_in_uploads( (string) $path );
				if ( ! is_wp_error( $real ) ) {
					$clean_attachments[] = $real;
				}
			}
			$attachments = $clean_attachments;
		}

		$sent = wp_mail( $to, $subject, $message, $headers, $attachments );

		$next_count = $rate_count + 1;
		if ( false === $rate_state ) {
			set_transient(
				$rate_key,
				array(
					'count' => 1,
					'start' => time(),
				),
				HOUR_IN_SECONDS
			);
		} else {
			$remaining = HOUR_IN_SECONDS - ( time() - $rate_start );
			set_transient(
				$rate_key,
				array(
					'count' => $next_count,
					'start' => $rate_start,
				),
				max( 1, $remaining )
			);
		}

		return array(
			'success' => true,
			'sent'    => (bool) $sent,
			'message' => $sent ? __( 'Email sent.', 'mpc-clearvibe-wp' ) : __( 'Email failed to send.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute export personal data.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function export_personal_data( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$email = sanitize_email( $input['email'] ?? '' );

		if ( ! is_email( $email ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_email', __( 'Invalid email address.', 'mpc-clearvibe-wp' ) );
		}

		$request_id = wp_create_user_request( $email, 'export_personal_data' );
		if ( is_wp_error( $request_id ) ) {
			return $request_id;
		}

		wp_send_user_request( $request_id );

		return array(
			'success'    => true,
			'request_id' => (int) $request_id,
			'message'    => __( 'Personal data export request created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute erase personal data.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function erase_personal_data( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$email = sanitize_email( $input['email'] ?? '' );

		if ( ! is_email( $email ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_email', __( 'Invalid email address.', 'mpc-clearvibe-wp' ) );
		}

		$request_id = wp_create_user_request( $email, 'remove_personal_data' );
		if ( is_wp_error( $request_id ) ) {
			return $request_id;
		}

		wp_send_user_request( $request_id );

		return array(
			'success'    => true,
			'request_id' => (int) $request_id,
			'message'    => __( 'Personal data erasure request created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * List audit log rows as an MCP tool.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_audit_log( $input = null ): array {
		$input   = is_array( $input ) ? $input : array();
		$limit   = isset( $input['limit'] ) ? max( 1, min( 50, (int) $input['limit'] ) ) : 20;
		$offset  = isset( $input['offset'] ) ? max( 0, (int) $input['offset'] ) : 0;
		$filters = MPC_ClearVibe_WP_Audit::sanitize_filters( $input );
		$entries = MPC_ClearVibe_WP_Audit::get_recent( $limit, $offset, $filters );
		$total   = MPC_ClearVibe_WP_Audit::count_filtered( $filters );
		$items   = array();

		foreach ( $entries as $entry ) {
			$user_id = (int) ( $entry['user_id'] ?? 0 );
			$context = $entry['context'] ?? null;
			$decoded = is_string( $context ) && '' !== $context ? json_decode( $context, true ) : null;

			$items[] = array(
				'created_at'   => (string) ( $entry['created_at'] ?? '' ),
				'ability_name' => (string) ( $entry['ability_name'] ?? '' ),
				'user_id'      => $user_id,
				'success'      => ! empty( $entry['success'] ),
				'error_code'   => $entry['error_code'] ?? null,
				'context'      => is_array( $decoded ) ? $decoded : null,
			);
		}

		$loaded = $offset + count( $items );

		return array(
			'success'  => true,
			'total'    => $total,
			'loaded'   => $loaded,
			'has_more' => $loaded < $total,
			'items'    => $items,
			'message'  => sprintf(
				/* translators: %d: number of rows returned */
				__( 'Returned %d audit log entries.', 'mpc-clearvibe-wp' ),
				count( $items )
			),
		);
	}
}
