<?php
/**
 * MPC-ClearVibe-WP
 * Copyright (C) 2024-2026 Tomasz Urban (https://wonders4you.com/)
 *
 * Admin settings page for MPC-ClearVibe-WP.
 *
 * Provides a UI to toggle individual abilities and categories
 * on or off. Disabled abilities stay registered in MCP and return
 * a helpful error instead of executing.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings page class.
 */
class MPC_ClearVibe_WP_Admin {

	/**
	 * Option name for disabled abilities.
	 *
	 * @var string
	 */
	const DISABLED_OPTION = 'simple_press_mpc_disabled_abilities';

	/**
	 * Option name for disabled categories.
	 *
	 * @var string
	 */
	const DISABLED_CATEGORIES_OPTION = 'simple_press_mpc_disabled_categories';

	/**
	 * Transient key prefix for one-time bot password display.
	 *
	 * @var string
	 */
	const BOT_PASSWORD_TRANSIENT = 'spmc_bot_password_';

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'application_password_notice' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'render_application_password_profile_notice' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_application_password_profile_notice' ) );
		add_action( 'wp_ajax_spmc_load_logs', array( __CLASS__, 'ajax_load_logs' ) );
		add_action( 'wp_ajax_spmc_preview_role', array( __CLASS__, 'ajax_preview_role' ) );
	}

	/**
	 * Add the settings menu page.
	 *
	 * @return void
	 */
	public static function add_menu(): void {
		add_menu_page(
			__( 'MPC-ClearVibe-WP', 'mpc-clearvibe-wp' ),
			__( 'ClearVibe AI', 'mpc-clearvibe-wp' ),
			'manage_options',
			'mpc-clearvibe-wp',
			array( __CLASS__, 'render_page' ),
			'dashicons-networking',
			80
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'simple_press_mpc_settings',
			self::DISABLED_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_abilities' ),
				'default'           => array(),
			)
		);

		register_setting(
			'simple_press_mpc_settings',
			self::DISABLED_CATEGORIES_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_categories' ),
				'default'           => MPC_ClearVibe_WP_Security::default_disabled_categories(),
			)
		);

		register_setting(
			'simple_press_mpc_audit_settings',
			MPC_ClearVibe_WP_Audit::ENABLED_OPTION,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return ! empty( $value ) ? 1 : 0;
				},
				'default'           => 1,
			)
		);

		register_setting(
			'simple_press_mpc_audit_settings',
			MPC_ClearVibe_WP_Audit::RETENTION_OPTION,
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ( $value ) {
					return max( 0, absint( $value ) );
				},
				'default'           => MPC_ClearVibe_WP_Audit::RETENTION_DEFAULT,
			)
		);

		// Isolated groups: options.php updates every option in a group.
		// Sharing simple_press_mpc_settings with these forms would wipe
		// disabled categories (re-enabling plugins/system/snippets) on save.
		register_setting(
			'simple_press_mpc_dry_run_settings',
			MPC_ClearVibe_WP_Security::dry_run_option_name(),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return ! empty( $value ) ? 1 : 0;
				},
				'default'           => 0,
			)
		);

		register_setting(
			'simple_press_mpc_approval_settings',
			MPC_ClearVibe_WP_Approvals::REQUIRE_OPTION,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return ! empty( $value ) ? 1 : 0;
				},
				'default'           => 0,
			)
		);
	}

	/**
	 * Enqueue admin styles and scripts.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook ): void {
		if ( 'toplevel_page_mpc-clearvibe-wp' !== $hook ) {
			return;
		}

		$base = plugin_dir_url( MPC_CLEARVIBE_WP_FILE );

		wp_enqueue_style(
			'mpc-clearvibe-wp-admin',
			$base . 'assets/css/admin.css',
			array(),
			MPC_CLEARVIBE_WP_VERSION
		);

		wp_enqueue_script(
			'mpc-clearvibe-wp-admin',
			$base . 'assets/js/admin.js',
			array( 'jquery' ),
			MPC_CLEARVIBE_WP_VERSION,
			true
		);

		wp_localize_script(
			'mpc-clearvibe-wp-admin',
			'spmcAdmin',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'loadLogsNonce'     => wp_create_nonce( 'spmc-load-logs' ),
				'previewNonce'      => wp_create_nonce( 'spmc-preview-role' ),
				'previewBanner'     => __( 'Preview only: showing abilities this role can call. Checkboxes still change the site for everyone.', 'mpc-clearvibe-wp' ),
				'disabledCount'     => /* translators: 1: number of disabled abilities, 2: total abilities */ __( '%1$d / %2$d disabled', 'mpc-clearvibe-wp' ),
				'enableAllCats'     => __( 'Enable all categories', 'mpc-clearvibe-wp' ),
				'disableAllCats'    => __( 'Disable all categories', 'mpc-clearvibe-wp' ),
				'enableCategory'    => __( 'Enable this category', 'mpc-clearvibe-wp' ),
				'disableCategory'   => __( 'Disable this category', 'mpc-clearvibe-wp' ),
				'loadMore'          => __( 'Load more', 'mpc-clearvibe-wp' ),
				'loading'           => __( 'Loading...', 'mpc-clearvibe-wp' ),
				'totalLoaded'       => __( 'total entries loaded.', 'mpc-clearvibe-wp' ),
				'confirmDisableAll' => __( 'Disable all categories? AI clients will not be able to run tools from those categories until you enable them again.', 'mpc-clearvibe-wp' ),
			)
		);
	}

	/**
	 * Warn on the profile screen that core application passwords are unscoped.
	 *
	 * @return void
	 */
	public static function application_password_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'profile', 'user-edit' ), true ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Application passwords created on this screen are unrestricted. For MCP bots, use ClearVibe AI → MCP bots.', 'mpc-clearvibe-wp' );
		echo '</p></div>';
	}

	/**
	 * Repeat the scoped-password warning next to the application passwords form.
	 *
	 * @param \WP_User $user Profile user.
	 * @return void
	 */
	public static function render_application_password_profile_notice( $user ): void {
		if ( ! $user instanceof \WP_User ) {
			return;
		}
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		if ( function_exists( 'wp_is_application_passwords_available_for_user' ) && ! wp_is_application_passwords_available_for_user( $user ) ) {
			return;
		}

		echo '<div class="notice notice-warning inline"><p>';
		echo esc_html__( 'Passwords added here can use every enabled MCP ability the user is allowed to call. Prefer ClearVibe AI → MCP bots for scoped access.', 'mpc-clearvibe-wp' );
		echo '</p></div>';
	}

	/**
	 * Sanitize the disabled abilities list.
	 *
	 * @param mixed $input Raw input.
	 * @return array<int, string>
	 */
	public static function sanitize_abilities( $input ): array {
		// Form checkboxes mean "enabled". Invert to the stored disabled list.
		if ( isset( $_POST['mpc_clearvibe_wp_enabled_abilities_posted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings nonce first.
			$raw     = isset( $_POST['mpc_clearvibe_wp_enabled_abilities'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['mpc_clearvibe_wp_enabled_abilities'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$enabled = self::sanitize_ability_names( is_array( $raw ) ? $raw : array() );
			return array_values( array_diff( self::all_ability_names(), $enabled ) );
		}

		return self::sanitize_ability_names( is_array( $input ) ? $input : array() );
	}

	/**
	 * Sanitize a list of ability names.
	 *
	 * @param array<int, mixed> $input Raw names.
	 * @return array<int, string>
	 */
	private static function sanitize_ability_names( array $input ): array {
		$clean = array();
		foreach ( $input as $name ) {
			$name = sanitize_text_field( (string) $name );
			if ( preg_match( '/^[a-z0-9-]+\/[a-z0-9-]+$/', $name ) ) {
				$clean[] = $name;
			}
		}

		return $clean;
	}

	/**
	 * All registered plugin ability names.
	 *
	 * @return array<int, string>
	 */
	private static function all_ability_names(): array {
		$names = array();
		foreach ( self::get_all_abilities_grouped() as $abilities ) {
			$names = array_merge( $names, array_keys( $abilities ) );
		}

		return $names;
	}

	/**
	 * Sanitize the disabled categories list.
	 *
	 * @param mixed $input Raw input.
	 * @return array<int, string>
	 */
	public static function sanitize_categories( $input ): array {
		if ( isset( $_POST['mpc_clearvibe_wp_enabled_categories_posted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings nonce first.
			$raw     = isset( $_POST['mpc_clearvibe_wp_enabled_categories'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['mpc_clearvibe_wp_enabled_categories'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$enabled = self::sanitize_category_slugs( is_array( $raw ) ? $raw : array() );
			return array_values( array_diff( self::all_category_slugs(), $enabled ) );
		}

		return self::sanitize_category_slugs( is_array( $input ) ? $input : array() );
	}

	/**
	 * Sanitize category slugs.
	 *
	 * @param array<int, mixed> $input Raw slugs.
	 * @return array<int, string>
	 */
	private static function sanitize_category_slugs( array $input ): array {
		$clean = array();
		foreach ( $input as $slug ) {
			$slug = sanitize_text_field( (string) $slug );
			if ( preg_match( '/^[a-z][a-z0-9-]*$/', $slug ) ) {
				$clean[] = $slug;
			}
		}

		return $clean;
	}

	/**
	 * All registered category slugs.
	 *
	 * @return array<int, string>
	 */
	private static function all_category_slugs(): array {
		return array_keys( MPC_ClearVibe_WP_Loader::get_categories() );
	}

	/**
	 * Get the list of disabled abilities.
	 *
	 * @return array<int, string>
	 */
	public static function get_disabled_abilities(): array {
		return get_option( self::DISABLED_OPTION, array() );
	}

	/**
	 * Get the list of disabled categories.
	 *
	 * @return array<int, string>
	 */
	public static function get_disabled_categories(): array {
		return MPC_ClearVibe_WP_Loader::get_disabled_categories();
	}

	/**
	 * Check if an ability is disabled.
	 *
	 * @param string $name Ability name (e.g. 'mpc-clearvibe-wp/content-create-post').
	 * @return bool
	 */
	public static function is_ability_disabled( string $name ): bool {
		$disabled = self::get_disabled_abilities();
		if ( in_array( $name, $disabled, true ) ) {
			return true;
		}

		// Check if the ability's category is disabled.
		$category = MPC_ClearVibe_WP_Security::category_from_ability_name( $name );
		$disabled_categories = self::get_disabled_categories();
		if ( in_array( $category, $disabled_categories, true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Core admin page tabs.
	 *
	 * @return array<int, string>
	 */
	private static function core_tabs(): array {
		return array( 'abilities', 'audit', 'bots', 'logs' );
	}

	/**
	 * Allowed admin page tabs: core tabs plus tabs contributed by add-ons.
	 *
	 * @return array<int, string>
	 */
	public static function allowed_tabs(): array {
		return array_merge( self::core_tabs(), array_keys( self::extra_tabs() ) );
	}

	/**
	 * Extra admin page tabs contributed by add-ons.
	 *
	 * Shape: slug => array{label: string, render: callable}. The render
	 * callback echoes the tab content and must escape its own output.
	 * The page is already gated by manage_options. Core slugs cannot be
	 * overridden — colliding entries are skipped.
	 *
	 * @return array<string, array{label:string, render:callable}>
	 */
	public static function extra_tabs(): array {
		$tabs = array();
		/**
		 * Filter the extra tabs on the ClearVibe AI settings page.
		 *
		 * @param array<string, array{label:string, render:callable}> $extra
		 */
		$extra = apply_filters( 'mpc_clearvibe_wp_admin_tabs', array() );
		foreach ( (array) $extra as $slug => $tab ) {
			$slug = sanitize_key( (string) $slug );
			if ( '' === $slug || in_array( $slug, self::core_tabs(), true ) ) {
				continue;
			}
			if ( ! is_array( $tab ) || ! isset( $tab['label'] ) || ! is_callable( $tab['render'] ?? null ) ) {
				continue;
			}
			$tabs[ $slug ] = array(
				'label'  => (string) $tab['label'],
				'render' => $tab['render'],
			);
		}
		return $tabs;
	}

	/**
	 * Current admin tab from the request. Unknown values fall back to abilities.
	 *
	 * Query param (not hash) so options.php can redirect back after save.
	 *
	 * @return string
	 */
	public static function get_active_tab(): string {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $tab, self::allowed_tabs(), true ) ) {
			return $tab;
		}

		return 'abilities';
	}

	/**
	 * Admin page URL for a tab.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	public static function tab_url( string $tab ): string {
		if ( ! in_array( $tab, self::allowed_tabs(), true ) ) {
			$tab = 'abilities';
		}

		return add_query_arg(
			array(
				'page' => 'mpc-clearvibe-wp',
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Sanitize audit log filters from a request array.
	 *
	 * @param array<string, mixed>|null $source Request data. Defaults to GET.
	 * @return array<string, mixed>
	 */
	public static function log_filters_from_request( ?array $source = null ): array {
		if ( null === $source ) {
			$source = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		return MPC_ClearVibe_WP_Audit::sanitize_filters( is_array( $source ) ? $source : array() );
	}

	/**
	 * Handle Generate on the Settings tab.
	 *
	 * @return void
	 */
	public static function maybe_create_bot_password(): void {
		if ( ! isset( $_POST['spmc_create_bot_password'] ) ) {
			return;
		}

		check_admin_referer( 'spmc_create_bot_password' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mpc-clearvibe-wp' ) );
		}

		$result = self::create_bot_password_from_post();
		if ( is_wp_error( $result ) ) {
			add_settings_error( 'simple_press_mpc_messages', 'spmc_bot_password_error', $result->get_error_message(), 'error' );
			return;
		}

		set_transient(
			self::BOT_PASSWORD_TRANSIENT . get_current_user_id(),
			$result,
			5 * MINUTE_IN_SECONDS
		);

		wp_safe_redirect( self::tab_url( 'bots' ) );
		exit;
	}

	/**
	 * Create a scoped password from the Settings form POST.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function create_bot_password_from_post() {
		$user_id = isset( $_POST['spmc_bot_user'] ) ? absint( wp_unslash( $_POST['spmc_bot_user'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$name    = isset( $_POST['spmc_bot_name'] ) ? sanitize_text_field( wp_unslash( $_POST['spmc_bot_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( ! $user ) {
			return new \WP_Error( 'mpc_clearvibe_wp_user_not_found', __( 'Select a WordPress user for this bot.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_forbidden', __( 'You cannot create a password for that user.', 'mpc-clearvibe-wp' ) );
		}

		if ( function_exists( 'wp_is_application_passwords_available_for_user' ) && ! wp_is_application_passwords_available_for_user( $user ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_app_passwords_unavailable', __( 'Application passwords are not available for that user.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! empty( $_POST['spmc_bot_full_access'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$scopes = array( '*' );
		} else {
			$categories = isset( $_POST['spmc_bot_categories'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['spmc_bot_categories'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$abilities  = isset( $_POST['spmc_bot_abilities'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['spmc_bot_abilities'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$scopes     = array_merge( (array) $categories, (array) $abilities );
		}

		return MPC_ClearVibe_WP_Users::create_app_password_for_user( $user_id, $name, $scopes );
	}

	/**
	 * Revoke a scoped MCP bot password.
	 *
	 * @return void
	 */
	public static function maybe_revoke_bot_password(): void {
		if ( ! isset( $_POST['spmc_revoke_bot_password'] ) ) {
			return;
		}

		check_admin_referer( 'spmc_revoke_bot_password' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mpc-clearvibe-wp' ) );
		}

		$user_id = isset( $_POST['spmc_bot_user_id'] ) ? absint( wp_unslash( $_POST['spmc_bot_user_id'] ) ) : 0;
		$uuid    = isset( $_POST['spmc_bot_uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['spmc_bot_uuid'] ) ) : '';

		if ( $user_id < 1 || '' === $uuid || ! current_user_can( 'edit_user', $user_id ) ) {
			add_settings_error( 'simple_press_mpc_messages', 'spmc_bot_revoke_error', __( 'Could not revoke that password.', 'mpc-clearvibe-wp' ), 'error' );
			return;
		}

		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return;
		}

		$item = \WP_Application_Passwords::get_user_application_password( $user_id, $uuid );
		if ( ! is_array( $item ) || ! self::is_mcp_bot_app_id( (string) ( $item['app_id'] ?? '' ) ) ) {
			add_settings_error( 'simple_press_mpc_messages', 'spmc_bot_revoke_error', __( 'That is not an MCP bot password.', 'mpc-clearvibe-wp' ), 'error' );
			return;
		}

		$deleted = \WP_Application_Passwords::delete_application_password( $user_id, $uuid );
		if ( is_wp_error( $deleted ) ) {
			add_settings_error( 'simple_press_mpc_messages', 'spmc_bot_revoke_error', $deleted->get_error_message(), 'error' );
			return;
		}

		add_settings_error( 'simple_press_mpc_messages', 'spmc_bot_revoked', __( 'Bot password revoked.', 'mpc-clearvibe-wp' ), 'success' );
		wp_safe_redirect( self::tab_url( 'bots' ) );
		exit;
	}

	/**
	 * Whether an application-password app_id belongs to a scoped MCP bot.
	 *
	 * @param string $app_id App ID.
	 * @return bool
	 */
	public static function is_mcp_bot_app_id( string $app_id ): bool {
		return str_starts_with( $app_id, MPC_ClearVibe_WP_Security::ability_namespace() . ':' );
	}

	/**
	 * Scoped MCP bot passwords across users the current admin can edit.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function list_bot_passwords(): array {
		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return array();
		}

		$prefix = MPC_ClearVibe_WP_Security::ability_namespace() . ':';
		$out    = array();
		$users  = get_users(
			array(
				'orderby' => 'display_name',
				'number'  => 200,
			)
		);

		foreach ( $users as $user ) {
			if ( ! current_user_can( 'edit_user', $user->ID ) ) {
				continue;
			}
			$passwords = \WP_Application_Passwords::get_user_application_passwords( $user->ID );
			if ( ! is_array( $passwords ) ) {
				continue;
			}
			foreach ( $passwords as $item ) {
				$app_id = (string) ( $item['app_id'] ?? '' );
				if ( ! str_starts_with( $app_id, $prefix ) ) {
					continue;
				}
				$scope_raw = substr( $app_id, strlen( $prefix ) );
				$scopes    = '*' === $scope_raw ? array( '*' ) : array_values( array_filter( explode( ',', $scope_raw ) ) );
				$out[]     = array(
					'user_id'   => (int) $user->ID,
					'user'      => $user,
					'uuid'      => (string) ( $item['uuid'] ?? '' ),
					'name'      => (string) ( $item['name'] ?? '' ),
					'scopes'    => $scopes,
					'created'   => (int) ( $item['created'] ?? 0 ),
					'last_used' => ! empty( $item['last_used'] ) ? (int) $item['last_used'] : 0,
				);
			}
		}

		return $out;
	}

	/**
	 * Human-readable access list for a bot password.
	 *
	 * @param array<int, string> $scopes Scope tokens.
	 * @return string Escaped HTML.
	 */
	public static function format_bot_access_html( array $scopes ): string {
		$cats  = MPC_ClearVibe_WP_Loader::get_categories();
		$items = array();

		foreach ( $scopes as $scope ) {
			$scope = (string) $scope;
			if ( '*' === $scope ) {
				$items[] = esc_html__( 'Full access (*)', 'mpc-clearvibe-wp' );
				continue;
			}
			if ( isset( $cats[ $scope ]['label'] ) ) {
				$items[] = esc_html(
					sprintf(
						/* translators: %s: category label */
						__( 'Category: %s', 'mpc-clearvibe-wp' ),
						$cats[ $scope ]['label']
					)
				);
				continue;
			}
			$items[] = '<code>' . esc_html( self::ability_display_name( $scope ) ) . '</code>';
		}

		if ( array() === $items ) {
			return '—';
		}

		return '<ul class="spmc-bot-access"><li>' . implode( '</li><li>', $items ) . '</li></ul>';
	}

	/**
	 * One-time generated password, if any.
	 *
	 * @return array<string, mixed>|null
	 */
	/**
	 * Display an application password in the same 4-character groups as Users → Profile.
	 *
	 * @param string $password Raw password from WP_Application_Passwords.
	 * @return string
	 */
	public static function format_application_password( string $password ): string {
		$password = str_replace( ' ', '', $password );
		if ( class_exists( 'WP_Application_Passwords' ) && method_exists( 'WP_Application_Passwords', 'chunk_password' ) ) {
			return (string) \WP_Application_Passwords::chunk_password( $password );
		}

		return trim( implode( ' ', str_split( $password, 4 ) ) );
	}

	/**
	 * One-time generated password, if any.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function consume_bot_password_notice(): ?array {
		$key  = self::BOT_PASSWORD_TRANSIENT . get_current_user_id();
		$data = get_transient( $key );
		if ( ! is_array( $data ) ) {
			return null;
		}
		delete_transient( $key );
		return $data;
	}

	/**
	 * Users who can receive an application password.
	 *
	 * @return array<int, \WP_User>
	 */
	public static function bot_password_users(): array {
		$users = get_users(
			array(
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'number'  => 200,
			)
		);

		$out = array();
		foreach ( $users as $user ) {
			if ( function_exists( 'wp_is_application_passwords_available_for_user' ) && ! wp_is_application_passwords_available_for_user( $user ) ) {
				continue;
			}
			$out[] = $user;
		}

		return $out;
	}

	/**
	 * Settings form: scoped MCP bot password.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $all_abilities Grouped abilities.
	 * @return void
	 */
	public static function render_bot_password_form( array $all_abilities ): void {
		$generated = self::consume_bot_password_notice();
		$users     = self::bot_password_users();
		$cats      = MPC_ClearVibe_WP_Loader::get_categories();
		?>
		<h2><?php esc_html_e( 'MCP bots', 'mpc-clearvibe-wp' ); ?></h2>
		<p><?php esc_html_e( 'Each row is one bot: WordPress user + what it may call. The password is shown only when you generate it.', 'mpc-clearvibe-wp' ); ?></p>
		<details class="spmc-bot-help">
			<summary><?php esc_html_e( 'How to connect three different bots', 'mpc-clearvibe-wp' ); ?></summary>
			<ol>
				<li><?php esc_html_e( 'Create a WordPress user for each bot (Users → Add User). The role is the ceiling: Shop Manager for WooCommerce, Author for posts, Administrator for a full-access bot.', 'mpc-clearvibe-wp' ); ?></li>
				<li><?php esc_html_e( 'On the Abilities tab, enable the categories those bots need (for-woo, content, …). Leave plugins, system, snippets, and WooCommerce customers off unless you really want them.', 'mpc-clearvibe-wp' ); ?></li>
				<li><?php esc_html_e( 'Fill this form: pick that user, give the bot a name, then either Full access (*) or tick categories / individual abilities.', 'mpc-clearvibe-wp' ); ?></li>
				<li><?php esc_html_e( 'Click Generate password and copy it immediately. In the MCP client use Basic auth: base64(user-login:application-password) against /wp-json/mcp/mcp-adapter-default-server.', 'mpc-clearvibe-wp' ); ?></li>
			</ol>
			<p><strong><?php esc_html_e( 'Examples', 'mpc-clearvibe-wp' ); ?></strong></p>
			<ul>
				<li><?php esc_html_e( 'Woo product status: Shop Manager user; tick for-woo-list-products, for-woo-get-product, for-woo-update-product.', 'mpc-clearvibe-wp' ); ?></li>
				<li><?php esc_html_e( 'Everything: Administrator user; tick Full access (*). Still blocked by categories you left disabled above.', 'mpc-clearvibe-wp' ); ?></li>
				<li><?php esc_html_e( 'Posts only: Author user; tick content-list-posts, content-get-post, content-create-post, content-update-post.', 'mpc-clearvibe-wp' ); ?></li>
			</ul>
		</details>

		<?php
		$bots = self::list_bot_passwords();
		?>
		<h3><?php esc_html_e( 'Existing bots and their access', 'mpc-clearvibe-wp' ); ?></h3>
		<?php if ( empty( $bots ) ) : ?>
			<p class="description"><?php esc_html_e( 'No scoped MCP bots yet. Generate one below. The secret is stored hashed — you cannot view it again.', 'mpc-clearvibe-wp' ); ?></p>
		<?php else : ?>
			<table class="widefat striped spmc-bot-list">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Bot', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Signs in as', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'May call', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'ID', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Last used', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Revoke', 'mpc-clearvibe-wp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $bots as $bot ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $bot['name'] ); ?></strong>
								<?php if ( ! empty( $bot['created'] ) ) : ?>
									<br /><span class="description"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $bot['created'] ) ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php
								$bot_user = $bot['user'];
								if ( $bot_user instanceof \WP_User ) {
									echo esc_html( $bot_user->display_name );
									echo '<br /><span class="description">' . esc_html( $bot_user->user_login );
									if ( ! empty( $bot_user->roles ) ) {
										echo ' — ' . esc_html( implode( ', ', $bot_user->roles ) );
									}
									echo '</span>';
								} else {
									echo esc_html( (string) $bot['user_id'] );
								}
								?>
							</td>
							<td><?php echo self::format_bot_access_html( $bot['scopes'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></td>
							<td><code><?php echo esc_html( self::format_app_password_uuid( (string) $bot['uuid'] ) ); ?></code></td>
							<td>
								<?php
								if ( ! empty( $bot['last_used'] ) ) {
									echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $bot['last_used'] ) );
								} else {
									echo '—';
								}
								?>
							</td>
							<td>
								<form method="post" action="<?php echo esc_url( self::tab_url( 'bots' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Revoke this bot password? The client will stop working.', 'mpc-clearvibe-wp' ) ); ?>');">
									<?php wp_nonce_field( 'spmc_revoke_bot_password' ); ?>
									<input type="hidden" name="spmc_bot_user_id" value="<?php echo esc_attr( (string) $bot['user_id'] ); ?>" />
									<input type="hidden" name="spmc_bot_uuid" value="<?php echo esc_attr( (string) $bot['uuid'] ); ?>" />
									<?php submit_button( __( 'Revoke', 'mpc-clearvibe-wp' ), 'delete small', 'spmc_revoke_bot_password', false ); ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'May call is the scope on the password. Role capabilities and disabled categories still apply. Profile passwords are unrestricted and are not listed here.', 'mpc-clearvibe-wp' ); ?></p>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Generate a bot password', 'mpc-clearvibe-wp' ); ?></h3>

		<?php if ( is_array( $generated ) && ! empty( $generated['password'] ) ) : ?>
			<div class="notice notice-success spmc-bot-password-notice">
				<p>
					<strong><?php esc_html_e( 'Save this password now. You will not see it again.', 'mpc-clearvibe-wp' ); ?></strong>
				</p>
				<p>
					<?php
					$user = get_userdata( (int) ( $generated['user_id'] ?? 0 ) );
					printf(
						/* translators: 1: bot name, 2: user login */
						esc_html__( 'Bot “%1$s” for user %2$s.', 'mpc-clearvibe-wp' ),
						esc_html( (string) ( $generated['name'] ?? '' ) ),
						esc_html( $user ? $user->user_login : (string) ( $generated['user_id'] ?? '' ) )
					);
					?>
				</p>
				<p>
					<label class="screen-reader-text" for="spmc-bot-password-value"><?php esc_html_e( 'Application password', 'mpc-clearvibe-wp' ); ?></label>
					<input type="text" class="large-text code" id="spmc-bot-password-value" value="<?php echo esc_attr( self::format_application_password( (string) $generated['password'] ) ); ?>" readonly />
				</p>
				<p class="description"><?php esc_html_e( 'Spaces are only for reading. WordPress ignores them when the bot logs in.', 'mpc-clearvibe-wp' ); ?></p>
				<p>
					<button type="button" class="button" id="spmc-copy-bot-password"><?php esc_html_e( 'Copy password', 'mpc-clearvibe-wp' ); ?></button>
				</p>
				<?php if ( ! empty( $generated['scopes'] ) && is_array( $generated['scopes'] ) ) : ?>
					<p class="description">
						<?php echo esc_html( implode( ', ', $generated['scopes'] ) ); ?>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( self::tab_url( 'bots' ) ); ?>" class="spmc-bot-form">
			<?php wp_nonce_field( 'spmc_create_bot_password' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="spmc_bot_user"><?php esc_html_e( 'User', 'mpc-clearvibe-wp' ); ?></label></th>
					<td>
						<select name="spmc_bot_user" id="spmc_bot_user" required>
							<option value=""><?php esc_html_e( 'Select a user…', 'mpc-clearvibe-wp' ); ?></option>
							<?php foreach ( $users as $user ) : ?>
								<option value="<?php echo esc_attr( (string) $user->ID ); ?>">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: display name, 2: login, 3: roles */
											__( '%1$s (%2$s) — %3$s', 'mpc-clearvibe-wp' ),
											$user->display_name,
											$user->user_login,
											implode( ', ', $user->roles )
										)
									);
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'The bot authenticates as this WordPress user. Role capabilities still apply.', 'mpc-clearvibe-wp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spmc_bot_name"><?php esc_html_e( 'Bot name', 'mpc-clearvibe-wp' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" name="spmc_bot_name" id="spmc_bot_name" required maxlength="200" placeholder="<?php esc_attr_e( 'woo-status-bot', 'mpc-clearvibe-wp' ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Access', 'mpc-clearvibe-wp' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="spmc_bot_full_access" id="spmc_bot_full_access" value="1" />
							<?php esc_html_e( 'Full access (*): every enabled ability this user is allowed to call', 'mpc-clearvibe-wp' ); ?>
						</label>
						<div class="spmc-bot-scopes" id="spmc-bot-scopes">
							<p><strong><?php esc_html_e( 'Categories', 'mpc-clearvibe-wp' ); ?></strong></p>
							<div class="spmc-bot-scope-grid">
								<?php foreach ( $cats as $slug => $info ) : ?>
									<label>
										<input type="checkbox" name="spmc_bot_categories[]" value="<?php echo esc_attr( $slug ); ?>" />
										<?php echo esc_html( (string) ( $info['label'] ?? $slug ) ); ?>
										<code><?php echo esc_html( $slug ); ?></code>
									</label>
								<?php endforeach; ?>
							</div>
							<details class="spmc-bot-abilities">
								<summary><?php esc_html_e( 'Individual abilities', 'mpc-clearvibe-wp' ); ?></summary>
								<label class="screen-reader-text" for="spmc-bot-ability-filter"><?php esc_html_e( 'Filter abilities', 'mpc-clearvibe-wp' ); ?></label>
								<input type="search" id="spmc-bot-ability-filter" class="regular-text" placeholder="<?php esc_attr_e( 'Filter abilities…', 'mpc-clearvibe-wp' ); ?>" autocomplete="off" />
								<div class="spmc-bot-scope-grid" id="spmc-bot-ability-grid">
									<?php foreach ( $all_abilities as $category => $abilities ) : ?>
										<?php foreach ( $abilities as $name => $info ) : ?>
											<label data-name="<?php echo esc_attr( $name ); ?>" data-label="<?php echo esc_attr( (string) ( $info['label'] ?? '' ) ); ?>">
												<input type="checkbox" name="spmc_bot_abilities[]" value="<?php echo esc_attr( $name ); ?>" />
												<?php echo esc_html( self::ability_display_name( $name ) ); ?>
											</label>
										<?php endforeach; ?>
									<?php endforeach; ?>
								</div>
							</details>
						</div>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Generate password', 'mpc-clearvibe-wp' ), 'primary', 'spmc_create_bot_password' ); ?>
		</form>
		<?php
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mpc-clearvibe-wp' ) );
		}

		$active_tab = self::get_active_tab();

		$disabled_abilities   = self::get_disabled_abilities();
		$disabled_categories  = self::get_disabled_categories();
		$all_abilities        = self::get_all_abilities_grouped();
		$total                = 0;
		$total_tools          = 0;
		$total_resources      = 0;
		$total_prompts        = 0;

		foreach ( $all_abilities as $category => $abilities ) {
			foreach ( $abilities as $name => $info ) {
				++$total;
				if ( 'tool' === $info['type'] ) {
					++$total_tools;
				} elseif ( 'resource' === $info['type'] ) {
					++$total_resources;
				} elseif ( 'prompt' === $info['type'] ) {
					++$total_prompts;
				}
			}
		}

		$enabled_count = 0;
		foreach ( $all_abilities as $category => $abilities ) {
			if ( in_array( $category, $disabled_categories, true ) ) {
				continue;
			}
			foreach ( $abilities as $name => $info ) {
				if ( ! in_array( $name, $disabled_abilities, true ) ) {
					++$enabled_count;
				}
			}
		}

		self::maybe_create_bot_password();
		self::maybe_revoke_bot_password();

		if ( isset( $_POST['mpc_clearvibe_wp_clear_audit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			check_admin_referer( 'mpc_clearvibe_wp_clear_audit' );
			if ( current_user_can( 'manage_options' ) ) {
				MPC_ClearVibe_WP_Audit::clear();
				add_settings_error(
					'simple_press_mpc_messages',
					'mpc_clearvibe_wp_audit_cleared',
					__( 'Audit log cleared.', 'mpc-clearvibe-wp' ),
					'success'
				);
			}
		}

		if ( isset( $_POST['simple_press_mpc_op_action'], $_POST['op_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			check_admin_referer( 'simple_press_mpc_op_action' );
			if ( current_user_can( 'manage_options' ) && class_exists( 'MPC_ClearVibe_WP_Approvals' ) ) {
				$op_id  = sanitize_text_field( wp_unslash( $_POST['op_id'] ) );
				$action = sanitize_text_field( wp_unslash( $_POST['simple_press_mpc_op_action'] ) );
				$result = 'approve' === $action
					? MPC_ClearVibe_WP_Approvals::approve( $op_id, get_current_user_id() )
					: MPC_ClearVibe_WP_Approvals::deny( $op_id, get_current_user_id() );
				if ( is_wp_error( $result ) ) {
					add_settings_error( 'simple_press_mpc_messages', 'mpc_clearvibe_wp_op_error', $result->get_error_message(), 'error' );
				} else {
					add_settings_error(
						'simple_press_mpc_messages',
						'mpc_clearvibe_wp_op_done',
						'approve' === $action ? __( 'Operation approved.', 'mpc-clearvibe-wp' ) : __( 'Operation denied.', 'mpc-clearvibe-wp' ),
						'success'
					);
				}
			}
		}

		settings_errors( 'simple_press_mpc_messages' );
		?>
		<div class="wrap spmc-abilities-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p><?php esc_html_e( 'Checked boxes are on. Unchecked abilities or categories are disabled. Disabled abilities still appear in the MCP tool list, but calls return an error telling the AI client to enable them in this panel.', 'mpc-clearvibe-wp' ); ?></p>
			<p><?php esc_html_e( 'On new installs, Plugins, System, and Snippets start off so an AI client cannot install software, run system operations, or execute code snippets until you check those categories. Existing sites keep the category list already saved here. After you enable a category, approved MCP tool calls run immediately — there is no extra confirm step.', 'mpc-clearvibe-wp' ); ?></p>
			<p><?php esc_html_e( 'Create scoped MCP passwords on the MCP bots tab. Passwords created under Users → Profile are unrestricted and can call every enabled ability the user is allowed to use.', 'mpc-clearvibe-wp' ); ?></p>

			<div class="spmc-stats">
				<div class="spmc-stat-box">
					<div class="spmc-stat-number"><?php echo esc_html( $total ); ?></div>
					<div class="spmc-stat-label"><?php esc_html_e( 'Total Abilities', 'mpc-clearvibe-wp' ); ?></div>
				</div>
				<div class="spmc-stat-box">
					<div class="spmc-stat-number"><?php echo esc_html( $enabled_count ); ?></div>
					<div class="spmc-stat-label"><?php esc_html_e( 'Enabled', 'mpc-clearvibe-wp' ); ?></div>
				</div>
				<div class="spmc-stat-box">
					<div class="spmc-stat-number"><?php echo esc_html( $total_tools ); ?></div>
					<div class="spmc-stat-label"><?php esc_html_e( 'Tools', 'mpc-clearvibe-wp' ); ?></div>
				</div>
				<div class="spmc-stat-box">
					<div class="spmc-stat-number"><?php echo esc_html( $total_resources ); ?></div>
					<div class="spmc-stat-label"><?php esc_html_e( 'Resources', 'mpc-clearvibe-wp' ); ?></div>
				</div>
				<div class="spmc-stat-box">
					<div class="spmc-stat-number"><?php echo esc_html( $total_prompts ); ?></div>
					<div class="spmc-stat-label"><?php esc_html_e( 'Prompts', 'mpc-clearvibe-wp' ); ?></div>
				</div>
			</div>

			<h2 class="nav-tab-wrapper spmc-tabs">
				<?php
				$tab_labels = array(
					'abilities' => __( 'Abilities', 'mpc-clearvibe-wp' ),
					'audit'     => __( 'Settings', 'mpc-clearvibe-wp' ),
					'bots'      => __( 'MCP bots', 'mpc-clearvibe-wp' ),
					'logs'      => __( 'Audit log', 'mpc-clearvibe-wp' ),
				);
				foreach ( self::extra_tabs() as $extra_slug => $extra_tab ) {
					$tab_labels[ $extra_slug ] = $extra_tab['label'];
				}
				foreach ( $tab_labels as $tab_slug => $tab_label ) :
					$tab_class = 'nav-tab spmc-tab-link';
					if ( $active_tab === $tab_slug ) {
						$tab_class .= ' nav-tab-active';
					}
					?>
					<a href="<?php echo esc_url( self::tab_url( $tab_slug ) ); ?>" class="<?php echo esc_attr( $tab_class ); ?>" data-tab="<?php echo esc_attr( $tab_slug ); ?>"<?php echo $active_tab === $tab_slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tab_label ); ?></a>
				<?php endforeach; ?>
			</h2>

			<div class="spmc-tab-content<?php echo 'abilities' === $active_tab ? ' active' : ''; ?>" id="spmc-tab-abilities">
			<form method="post" action="options.php" id="spmc-abilities-form">
				<?php
				settings_fields( 'simple_press_mpc_settings' );
				echo '<input type="hidden" name="mpc_clearvibe_wp_enabled_abilities_posted" value="1" />';
				echo '<input type="hidden" name="mpc_clearvibe_wp_enabled_categories_posted" value="1" />';

				$category_warnings = MPC_ClearVibe_WP_Loader::get_category_warnings();

				$visible_categories = array_keys( $all_abilities );
				$disabled_visible   = array_intersect( $visible_categories, $disabled_categories );
				$all_enabled        = count( $visible_categories ) > 0 && array() === $disabled_visible;
				$select_all_label   = $all_enabled
					? __( 'Disable all categories', 'mpc-clearvibe-wp' )
					: __( 'Enable all categories', 'mpc-clearvibe-wp' );
				?>
				<div class="spmc-sticky-save">
					<button type="button" class="button spmc-select-all-btn" id="spmc-select-all-categories">
						<?php echo esc_html( $select_all_label ); ?>
					</button>
					<label class="screen-reader-text" for="spmc-filter-abilities">
						<?php esc_html_e( 'Filter abilities', 'mpc-clearvibe-wp' ); ?>
					</label>
					<input
						type="search"
						id="spmc-filter-abilities"
						class="regular-text spmc-filter-abilities"
						placeholder="<?php esc_attr_e( 'Filter abilities…', 'mpc-clearvibe-wp' ); ?>"
						autocomplete="off"
					/>
					<span class="spmc-unsaved" id="spmc-unsaved" hidden><?php esc_html_e( 'Unsaved changes', 'mpc-clearvibe-wp' ); ?></span>
					<label class="spmc-preview-role-label" for="spmc-preview-role">
						<?php esc_html_e( 'View as', 'mpc-clearvibe-wp' ); ?>
						<select id="spmc-preview-role">
							<option value=""><?php esc_html_e( 'Me (no filter)', 'mpc-clearvibe-wp' ); ?></option>
							<?php foreach ( self::preview_roles() as $role_slug => $role_label ) : ?>
								<option value="<?php echo esc_attr( $role_slug ); ?>"><?php echo esc_html( $role_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php submit_button( __( 'Save Changes', 'mpc-clearvibe-wp' ), 'primary large', 'submit-top', false ); ?>
				</div>
				<p class="spmc-preview-banner" id="spmc-preview-banner" hidden></p>
				<?php
				foreach ( $all_abilities as $category => $abilities ) {
					$category_disabled = in_array( $category, $disabled_categories, true );
					$category_defs     = MPC_ClearVibe_WP_Loader::get_categories();
					$category_label    = $category_defs[ $category ]['label'] ?? ucwords( str_replace( '-', ' ', $category ) );
					$category_warning  = isset( $category_warnings[ $category ] ) ? (string) $category_warnings[ $category ] : '';
					$default_open      = ( ! $category_disabled || '' !== $category_warning );
					?>
					<details
						class="spmc-category-section <?php echo $category_disabled ? 'spmc-disabled' : ''; ?>"
						data-category="<?php echo esc_attr( $category ); ?>"
						data-label="<?php echo esc_attr( $category_label ); ?>"
						data-default-open="<?php echo $default_open ? '1' : '0'; ?>"
						<?php echo $default_open ? 'open' : ''; ?>
					>
						<summary class="spmc-category-header">
							<h3 class="spmc-category-title">
								<?php echo esc_html( $category_label ); ?>
								<span class="spmc-ability-name" style="margin-left: 8px;">
									(<?php echo esc_html( count( $abilities ) ); ?>)
								</span>
							</h3>
							<div class="spmc-category-toggle">
								<label>
									<input
										type="checkbox"
										name="mpc_clearvibe_wp_enabled_categories[]"
										value="<?php echo esc_attr( $category ); ?>"
										<?php checked( ! $category_disabled ); ?>
									/>
									<?php esc_html_e( 'Enabled', 'mpc-clearvibe-wp' ); ?>
								</label>
							</div>
						</summary>
						<?php if ( '' !== $category_warning ) : ?>
							<p class="spmc-category-warning"><?php echo esc_html( $category_warning ); ?></p>
						<?php endif; ?>
						<div class="spmc-abilities-toolbar">
							<button type="button" class="button button-small spmc-enable-all-abilities" <?php disabled( $category_disabled ); ?>>
								<?php esc_html_e( 'Enable all abilities', 'mpc-clearvibe-wp' ); ?>
							</button>
							<button type="button" class="button button-small spmc-disable-all-abilities" <?php disabled( $category_disabled ); ?>>
								<?php esc_html_e( 'Disable all abilities', 'mpc-clearvibe-wp' ); ?>
							</button>
							<span class="spmc-abilities-count">
								<?php
								$checked_count = 0;
								foreach ( $abilities as $an => $ai ) {
									if ( in_array( $an, $disabled_abilities, true ) ) {
										++$checked_count;
									}
								}
								echo esc_html( sprintf(
									/* translators: 1: checked count, 2: total count */
									__( '%1$d / %2$d disabled', 'mpc-clearvibe-wp' ),
									$checked_count,
									count( $abilities )
								) );
								?>
							</span>
						</div>
						<div class="spmc-abilities-grid">
							<?php foreach ( $abilities as $name => $info ) :
								$short_desc = self::short_ability_description( (string) ( $info['description'] ?? '' ) );
								$full_desc  = trim( wp_strip_all_tags( (string) ( $info['description'] ?? '' ) ) );
								?>
								<div
									class="spmc-ability-item"
									data-name="<?php echo esc_attr( $name ); ?>"
									data-type="<?php echo esc_attr( $info['type'] ); ?>"
									data-label="<?php echo esc_attr( (string) ( $info['label'] ?? '' ) ); ?>"
									data-description="<?php echo esc_attr( $full_desc ); ?>"
									<?php echo '' !== $full_desc ? ' title="' . esc_attr( $full_desc ) . '"' : ''; ?>
								>
									<label>
										<input
											type="checkbox"
											name="mpc_clearvibe_wp_enabled_abilities[]"
											value="<?php echo esc_attr( $name ); ?>"
											<?php checked( ! in_array( $name, $disabled_abilities, true ) ); ?>
										/>
										<span class="spmc-ability-copy">
											<span class="spmc-ability-name"><?php echo esc_html( self::ability_display_name( $name ) ); ?></span>
											<?php if ( '' !== $short_desc ) : ?>
												<span class="spmc-ability-desc"><?php echo esc_html( $short_desc ); ?></span>
											<?php endif; ?>
										</span>
										<span class="spmc-ability-type spmc-type-<?php echo esc_attr( $info['type'] ); ?>">
											<?php echo esc_html( $info['type'] ); ?>
										</span>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="spmc-category-footer">
							<button type="button" class="button spmc-toggle-category-btn <?php echo $category_disabled ? 'button-primary' : ''; ?>">
								<?php echo $category_disabled ? esc_html__( 'Enable this category', 'mpc-clearvibe-wp' ) : esc_html__( 'Disable this category', 'mpc-clearvibe-wp' ); ?>
							</button>
						</div>
					</details>
					<?php
				}
				?>
				<p class="spmc-filter-empty" id="spmc-filter-empty" hidden>
					<?php esc_html_e( 'No abilities match that filter.', 'mpc-clearvibe-wp' ); ?>
				</p>
				<?php
				submit_button( __( 'Save Changes', 'mpc-clearvibe-wp' ) );
				?>
			</form>
			</div><!-- #spmc-tab-abilities -->

			<div class="spmc-tab-content<?php echo 'audit' === $active_tab ? ' active' : ''; ?>" id="spmc-tab-audit">
				<h2><?php esc_html_e( 'Audit logging', 'mpc-clearvibe-wp' ); ?></h2>
			<p><?php esc_html_e( 'Record each ability execution for security review. Logs older than the retention period are deleted automatically.', 'mpc-clearvibe-wp' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'simple_press_mpc_audit_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable audit logging', 'mpc-clearvibe-wp' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( MPC_ClearVibe_WP_Audit::ENABLED_OPTION ); ?>" value="0" />
							<label>
								<input
									type="checkbox"
									name="<?php echo esc_attr( MPC_ClearVibe_WP_Audit::ENABLED_OPTION ); ?>"
									value="1"
									<?php checked( MPC_ClearVibe_WP_Audit::is_enabled() ); ?>
								/>
								<?php esc_html_e( 'Log ability executions to a custom database table.', 'mpc-clearvibe-wp' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Retention (days)', 'mpc-clearvibe-wp' ); ?></th>
						<td>
							<input
								type="number"
								min="0"
								name="<?php echo esc_attr( MPC_ClearVibe_WP_Audit::RETENTION_OPTION ); ?>"
								value="<?php echo esc_attr( (string) MPC_ClearVibe_WP_Audit::retention_days() ); ?>"
								class="small-text"
							/>
							<p class="description"><?php esc_html_e( 'Use 0 to keep logs indefinitely.', 'mpc-clearvibe-wp' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Audit Settings', 'mpc-clearvibe-wp' ) ); ?>
			</form>

			<hr />

			<h2><?php esc_html_e( 'Dry run', 'mpc-clearvibe-wp' ); ?></h2>
			<p><?php esc_html_e( 'When enabled, content create/update/patch abilities accept a dry_run parameter and return a preview instead of making changes.', 'mpc-clearvibe-wp' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'simple_press_mpc_dry_run_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable dry run', 'mpc-clearvibe-wp' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( MPC_ClearVibe_WP_Security::dry_run_option_name() ); ?>" value="0" />
							<label>
								<input
									type="checkbox"
									name="<?php echo esc_attr( MPC_ClearVibe_WP_Security::dry_run_option_name() ); ?>"
									value="1"
									<?php checked( MPC_ClearVibe_WP_Security::is_dry_run_enabled() ); ?>
								/>
								<?php esc_html_e( 'Allow content abilities to run in dry-run mode.', 'mpc-clearvibe-wp' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Dry Run Setting', 'mpc-clearvibe-wp' ) ); ?>
			</form>

			<hr />

			<h2><?php esc_html_e( 'Approvals', 'mpc-clearvibe-wp' ); ?></h2>
			<p><?php esc_html_e( 'Dangerous abilities can be gated behind out-of-band admin approval. An AI client creates a request (request_approval=true), you review the dry-run preview below, and the client retries with the approved op id.', 'mpc-clearvibe-wp' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'simple_press_mpc_approval_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Require admin approval', 'mpc-clearvibe-wp' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( MPC_ClearVibe_WP_Approvals::REQUIRE_OPTION ); ?>" value="0" />
							<label>
								<input
									type="checkbox"
									name="<?php echo esc_attr( MPC_ClearVibe_WP_Approvals::REQUIRE_OPTION ); ?>"
									value="1"
									<?php checked( MPC_ClearVibe_WP_Approvals::is_required() ); ?>
								/>
								<?php esc_html_e( 'Reject the plain ability-name confirmation token; dangerous abilities need an approved op.', 'mpc-clearvibe-wp' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Approval Setting', 'mpc-clearvibe-wp' ) ); ?>
			</form>

			<?php
			$pending_ops = array();
			foreach ( MPC_ClearVibe_WP_Approvals::get_ops() as $op_id => $op ) {
				if ( in_array( $op['status'] ?? '', array( 'pending', 'approved' ), true ) && (int) ( $op['expires'] ?? 0 ) > time() ) {
					$pending_ops[ $op_id ] = $op;
				}
			}
			?>
			<table class="widefat striped" style="margin-top: 16px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Op', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Ability', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Status', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Expires', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Preview', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'mpc-clearvibe-wp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $pending_ops ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'No pending operations.', 'mpc-clearvibe-wp' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $pending_ops as $op_id => $op ) : ?>
							<tr>
								<td><code><?php echo esc_html( $op_id ); ?></code></td>
								<td><code><?php echo esc_html( self::ability_display_name( (string) ( $op['ability'] ?? '' ) ) ); ?></code></td>
								<td><?php echo esc_html( (string) ( $op['status'] ?? '' ) ); ?></td>
								<td><?php echo esc_html( wp_date( 'Y-m-d H:i:s', (int) ( $op['expires'] ?? 0 ) ) ); ?></td>
								<td>
									<?php if ( null !== ( $op['preview'] ?? null ) ) : ?>
										<details>
											<summary><?php esc_html_e( 'Show', 'mpc-clearvibe-wp' ); ?></summary>
											<pre style="max-width: 480px; overflow: auto;"><?php echo esc_html( (string) wp_json_encode( $op['preview'], JSON_PRETTY_PRINT ) ); ?></pre>
										</details>
									<?php else : ?>
										<details>
											<summary><?php esc_html_e( 'Input', 'mpc-clearvibe-wp' ); ?></summary>
											<pre style="max-width: 480px; overflow: auto;"><?php echo esc_html( (string) wp_json_encode( $op['input'] ?? array(), JSON_PRETTY_PRINT ) ); ?></pre>
										</details>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( 'pending' === ( $op['status'] ?? '' ) ) : ?>
										<form method="post" style="display:inline">
											<?php wp_nonce_field( 'simple_press_mpc_op_action' ); ?>
											<input type="hidden" name="op_id" value="<?php echo esc_attr( $op_id ); ?>" />
											<button class="button button-primary" name="simple_press_mpc_op_action" value="approve"><?php esc_html_e( 'Approve', 'mpc-clearvibe-wp' ); ?></button>
											<button class="button" name="simple_press_mpc_op_action" value="deny"><?php esc_html_e( 'Deny', 'mpc-clearvibe-wp' ); ?></button>
										</form>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			</div><!-- #spmc-tab-audit -->

			<div class="spmc-tab-content<?php echo 'bots' === $active_tab ? ' active' : ''; ?>" id="spmc-tab-bots">
				<?php self::render_bot_password_form( $all_abilities ); ?>
			</div><!-- #spmc-tab-bots -->

			<div class="spmc-tab-content<?php echo 'logs' === $active_tab ? ' active' : ''; ?>" id="spmc-tab-logs">
			<h2><?php esc_html_e( 'Audit log', 'mpc-clearvibe-wp' ); ?></h2>
			<?php
			$log_filters   = self::log_filters_from_request();
			$filters_on    = ! empty( $log_filters );
			$stats         = MPC_ClearVibe_WP_Audit::get_stats();
			$log_total     = MPC_ClearVibe_WP_Audit::count_filtered( $log_filters );
			$entries       = MPC_ClearVibe_WP_Audit::get_recent( 20, 0, $log_filters );
			$log_abilities = MPC_ClearVibe_WP_Audit::distinct_abilities();
			$log_user_ids  = MPC_ClearVibe_WP_Audit::distinct_user_ids();
			?>
			<p>
				<?php
				printf(
					/* translators: 1: total log rows, 2: failed rows, 3: success rate */
					esc_html__( 'Total: %1$d. Failed: %2$d. Success rate: %3$s%%.', 'mpc-clearvibe-wp' ),
					(int) $stats['total'],
					(int) $stats['failed'],
					esc_html( (string) $stats['success_rate'] )
				);
				if ( $filters_on ) {
					echo ' ';
					printf(
						/* translators: %d: matching row count */
						esc_html__( 'Matching filters: %d.', 'mpc-clearvibe-wp' ),
						(int) $log_total
					);
				}
				?>
			</p>

			<form method="get" class="spmc-log-filters" id="spmc-log-filters" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="mpc-clearvibe-wp" />
				<input type="hidden" name="tab" value="logs" />
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Ability', 'mpc-clearvibe-wp' ); ?></span>
					<input
						type="search"
						name="ability"
						value="<?php echo esc_attr( self::ability_display_name( (string) ( $log_filters['ability'] ?? '' ) ) ); ?>"
						list="spmc-log-ability-list"
						placeholder="<?php esc_attr_e( 'Ability', 'mpc-clearvibe-wp' ); ?>"
						class="regular-text"
					/>
					<datalist id="spmc-log-ability-list">
						<?php foreach ( $log_abilities as $log_ability ) : ?>
							<option value="<?php echo esc_attr( self::ability_display_name( $log_ability ) ); ?>"></option>
						<?php endforeach; ?>
					</datalist>
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Result', 'mpc-clearvibe-wp' ); ?></span>
					<select name="result">
						<option value=""><?php esc_html_e( 'All results', 'mpc-clearvibe-wp' ); ?></option>
						<option value="success" <?php selected( ( $log_filters['result'] ?? '' ), 'success' ); ?>><?php esc_html_e( 'Success', 'mpc-clearvibe-wp' ); ?></option>
						<option value="failed" <?php selected( ( $log_filters['result'] ?? '' ), 'failed' ); ?>><?php esc_html_e( 'Failed', 'mpc-clearvibe-wp' ); ?></option>
					</select>
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'User', 'mpc-clearvibe-wp' ); ?></span>
					<select name="user_id">
						<option value=""><?php esc_html_e( 'All users', 'mpc-clearvibe-wp' ); ?></option>
						<?php foreach ( $log_user_ids as $log_user_id ) : ?>
							<option value="<?php echo esc_attr( (string) $log_user_id ); ?>" <?php selected( (int) ( $log_filters['user_id'] ?? 0 ), $log_user_id ); ?>>
								<?php echo esc_html( self::log_user_label( $log_user_id ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'From date', 'mpc-clearvibe-wp' ); ?></span>
					<input type="date" name="from" value="<?php echo esc_attr( (string) ( $log_filters['from'] ?? '' ) ); ?>" />
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'To date', 'mpc-clearvibe-wp' ); ?></span>
					<input type="date" name="to" value="<?php echo esc_attr( (string) ( $log_filters['to'] ?? '' ) ); ?>" />
				</label>
				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'mpc-clearvibe-wp' ); ?></button>
				<a class="button" href="<?php echo esc_url( self::tab_url( 'logs' ) ); ?>"><?php esc_html_e( 'Reset', 'mpc-clearvibe-wp' ); ?></a>
			</form>

			<form method="post">
				<?php wp_nonce_field( 'mpc_clearvibe_wp_clear_audit' ); ?>
				<?php submit_button( __( 'Clear Audit Log', 'mpc-clearvibe-wp' ), 'delete', 'mpc_clearvibe_wp_clear_audit', false ); ?>
			</form>

			<table class="widefat striped" style="margin-top: 16px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Time', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Ability', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'User', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Result', 'mpc-clearvibe-wp' ); ?></th>
						<th><?php esc_html_e( 'Context', 'mpc-clearvibe-wp' ); ?></th>
					</tr>
				</thead>
				<tbody id="spmc-log-rows">
					<?php self::render_log_rows( $entries, true, $filters_on ); ?>
				</tbody>
			</table>
			<?php if ( $log_total > 20 ) : ?>
				<div class="spmc-load-more-wrap" style="margin-top: 12px; text-align: center;">
					<button type="button" class="button" id="spmc-load-more-logs"
						data-offset="<?php echo esc_attr( (string) count( $entries ) ); ?>"
						data-total="<?php echo esc_attr( (string) $log_total ); ?>">
						<?php esc_html_e( 'Load more', 'mpc-clearvibe-wp' ); ?>
						(<span id="spmc-log-loaded"><?php echo esc_html( (string) count( $entries ) ); ?></span> / <?php echo esc_html( (string) $log_total ); ?>)
					</button>
				</div>
			<?php endif; ?>
			</div><!-- #spmc-tab-logs -->

			<?php foreach ( self::extra_tabs() as $extra_slug => $extra_tab ) : ?>
				<div class="spmc-tab-content<?php echo $active_tab === $extra_slug ? ' active' : ''; ?>" id="spmc-tab-<?php echo esc_attr( $extra_slug ); ?>">
					<?php call_user_func( $extra_tab['render'] ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render audit log rows as HTML table rows.
	 *
	 * @param array<int, array<string, mixed>> $entries    Log entries.
	 * @param bool                             $show_empty Whether to render an empty-state row.
	 *                                                     False for AJAX pagination so a past-the-end
	 *                                                     page does not append "No audit entries yet."
	 * @param bool                             $filtered   Whether the empty state is a filter miss.
	 * @return void
	 */
	public static function render_log_rows( array $entries, bool $show_empty = true, bool $filtered = false ): void {
		if ( empty( $entries ) ) {
			if ( $show_empty ) {
				$message = $filtered
					? __( 'No matching audit entries.', 'mpc-clearvibe-wp' )
					: __( 'No audit entries yet.', 'mpc-clearvibe-wp' );
				echo '<tr><td colspan="5">' . esc_html( $message ) . '</td></tr>';
			}
			return;
		}
		foreach ( $entries as $entry ) {
			echo '<tr>';
			echo '<td>' . esc_html( (string) ( $entry['created_at'] ?? '' ) ) . '</td>';
			echo '<td><code>' . esc_html( self::ability_display_name( (string) ( $entry['ability_name'] ?? '' ) ) ) . '</code></td>';
			echo '<td>' . esc_html( self::log_user_cell( $entry ) ) . '</td>';
			echo '<td>';
			if ( ! empty( $entry['success'] ) ) {
				esc_html_e( 'Success', 'mpc-clearvibe-wp' );
			} else {
				echo esc_html( (string) ( $entry['error_code'] ?? __( 'Failed', 'mpc-clearvibe-wp' ) ) );
			}
			echo '</td>';
			echo '<td>' . self::log_context_html( $entry['context'] ?? null ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
			echo '</tr>';
		}
	}

	/**
	 * Display label for an audit log user ID.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	/**
	 * First 8 hex characters of an application-password UUID.
	 *
	 * @param string $uuid Full UUID.
	 * @return string
	 */
	public static function format_app_password_uuid( string $uuid ): string {
		$hex = strtolower( preg_replace( '/[^a-f0-9]/i', '', $uuid ) ?? '' );
		if ( strlen( $hex ) < 8 ) {
			return $hex;
		}

		return substr( $hex, 0, 8 );
	}

	/**
	 * User cell: display name plus truncated app-password UUID when present.
	 *
	 * @param array<string, mixed> $entry Log row.
	 * @return string
	 */
	private static function log_user_cell( array $entry ): string {
		$label = self::log_user_label( (int) ( $entry['user_id'] ?? 0 ) );
		$raw   = $entry['context'] ?? null;
		if ( ! is_string( $raw ) || '' === $raw ) {
			return $label;
		}

		$decoded = json_decode( $raw, true );
		$uuid    = is_array( $decoded ) ? (string) ( $decoded['app_password'] ?? '' ) : '';
		$short   = self::format_app_password_uuid( $uuid );
		if ( '' === $short ) {
			return $label;
		}

		return $label . ' · ' . $short;
	}

	/**
	 * Display label for an audit log user ID.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	private static function log_user_label( int $user_id ): string {
		if ( $user_id <= 0 ) {
			return '—';
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return '#' . $user_id;
		}

		return sprintf(
			/* translators: 1: display name, 2: user ID */
			__( '%1$s (#%2$d)', 'mpc-clearvibe-wp' ),
			$user->display_name,
			$user_id
		);
	}

	/**
	 * Render the redacted audit context cell.
	 *
	 * @param mixed $context JSON string or null.
	 * @return string Escaped HTML.
	 */
	private static function log_context_html( $context ): string {
		if ( null === $context || '' === $context ) {
			return '—';
		}

		$raw     = (string) $context;
		$decoded = json_decode( $raw, true );
		if ( is_array( $decoded ) && ! empty( $decoded['app_password'] ) && is_string( $decoded['app_password'] ) ) {
			// The DB keeps the full UUID for forensics; the UI shows only the
			// same first-8-hex form used in the user cell.
			$decoded['app_password'] = self::format_app_password_uuid( $decoded['app_password'] );
		}
		$pretty  = is_array( $decoded )
			? (string) wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
			: $raw;

		return '<details><summary>' . esc_html__( 'Show', 'mpc-clearvibe-wp' ) . '</summary>'
			. '<pre style="max-width: 360px; max-height: 240px; overflow: auto;">'
			. esc_html( $pretty )
			. '</pre></details>';
	}

	/**
	 * AJAX handler: load more audit log entries.
	 *
	 * @return void
	 */
	public static function ajax_load_logs(): void {
		check_ajax_referer( 'spmc-load-logs', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to access this page.', 'mpc-clearvibe-wp' ),
				),
				403
			);
		}

		$offset  = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0;
		$limit   = 20;
		$filters = self::log_filters_from_request( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above.

		$entries = MPC_ClearVibe_WP_Audit::get_recent( $limit, $offset, $filters );

		ob_start();
		self::render_log_rows( $entries, false );
		$html = ob_get_clean();

		$total  = MPC_ClearVibe_WP_Audit::count_filtered( $filters );
		$loaded = $offset + count( $entries );

		wp_send_json_success(
			array(
				'html'     => $html,
				'loaded'   => $loaded,
				'total'    => $total,
				'has_more' => $loaded < $total,
			)
		);
	}

	/**
	 * Roles available in the View-as preview dropdown.
	 *
	 * @return array<string, string> Slug => label.
	 */
	public static function preview_roles(): array {
		$roles = array();
		if ( ! function_exists( 'get_editable_roles' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		foreach ( get_editable_roles() as $slug => $details ) {
			if ( 'administrator' === $slug || 'customer' === $slug ) {
				continue;
			}
			$caps = $details['capabilities'] ?? array();
			if ( ! self::role_can_use_mcp_preview( $caps ) ) {
				continue;
			}
			$roles[ $slug ] = translate_user_role( $details['name'] ?? $slug );
		}

		return $roles;
	}

	/**
	 * Whether a role has any cap that could use MCP (not a storefront customer).
	 *
	 * @param array<string, mixed> $caps Role capabilities.
	 * @return bool
	 */
	private static function role_can_use_mcp_preview( array $caps ): bool {
		$staff = array(
			'edit_posts',
			'publish_posts',
			'edit_pages',
			'upload_files',
			'moderate_comments',
			'manage_woocommerce',
			'edit_products',
			'manage_options',
		);
		foreach ( $staff as $cap ) {
			if ( ! empty( $caps[ $cap ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Ability names a role can call (globally enabled + capability check).
	 *
	 * Preview only: a throwaway user is created and deleted. The admin session
	 * is restored. Nothing is executed as that user.
	 *
	 * @param string $role Role slug.
	 * @return array<int, string>
	 */
	public static function preview_abilities_for_role( string $role ): array {
		$role = sanitize_key( $role );
		if ( '' === $role || ! wp_roles()->is_role( $role ) ) {
			return array();
		}

		$admin_id    = get_current_user_id();
		$preview_id  = self::create_preview_user( $role );
		if ( $preview_id < 1 ) {
			return array();
		}

		$allowed = array();
		try {
			wp_set_current_user( $preview_id );
			$disabled_abilities  = self::get_disabled_abilities();
			$disabled_categories = self::get_disabled_categories();

			foreach ( self::get_all_abilities_grouped() as $category => $abilities ) {
				if ( in_array( $category, $disabled_categories, true ) ) {
					continue;
				}
				foreach ( $abilities as $name => $_info ) {
					if ( in_array( $name, $disabled_abilities, true ) ) {
						continue;
					}
					$ability = wp_get_ability( $name );
					if ( ! $ability ) {
						continue;
					}
					$ok = $ability->check_permissions( array() );
					if ( true === $ok ) {
						$allowed[] = $name;
					}
				}
			}
		} finally {
			wp_set_current_user( $admin_id );
			if ( $preview_id > 0 && $preview_id !== $admin_id ) {
				wp_delete_user( $preview_id );
			}
		}

		return $allowed;
	}

	/**
	 * Throwaway user for a role preview. Never used to execute abilities.
	 *
	 * @param string $role Role slug.
	 * @return int User ID or 0.
	 */
	private static function create_preview_user( string $role ): int {
		$login = 'spmc_pv_' . wp_generate_password( 8, false, false );
		add_filter( 'wp_send_new_user_notification_to_admin', '__return_false' );
		add_filter( 'wp_send_new_user_notification_to_user', '__return_false' );
		$id    = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 24, true, true ),
				'user_email'   => $login . '@spmc.invalid',
				'role'         => $role,
				'display_name' => 'ClearVibe preview',
			)
		);
		remove_filter( 'wp_send_new_user_notification_to_admin', '__return_false' );
		remove_filter( 'wp_send_new_user_notification_to_user', '__return_false' );

		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/**
	 * AJAX: ability names the selected role can call.
	 *
	 * @return void
	 */
	public static function ajax_preview_role(): void {
		check_ajax_referer( 'spmc-preview-role', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to access this page.', 'mpc-clearvibe-wp' ),
				),
				403
			);
		}

		$role = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
		wp_send_json_success(
			array(
				'allowed' => self::preview_abilities_for_role( $role ),
			)
		);
	}

	/**
	 * Ability name without the mpc-clearvibe-wp/ prefix, for admin display.
	 *
	 * @param string $name Full ability name.
	 * @return string
	 */
	private static function ability_display_name( string $name ): string {
		$prefix = MPC_ClearVibe_WP_Security::ability_namespace() . '/';
		if ( str_starts_with( $name, $prefix ) ) {
			return substr( $name, strlen( $prefix ) );
		}

		return $name;
	}

	/**
	 * Short one-line blurb for the abilities grid.
	 *
	 * @param string $text Full description.
	 * @return string
	 */
	private static function short_ability_description( string $text ): string {
		$text = trim( wp_strip_all_tags( $text ) );
		if ( '' === $text ) {
			return '';
		}

		return wp_trim_words( $text, 14, '…' );
	}

	/**
	 * Get all abilities grouped by category, with type info.
	 *
	 * @return array<string, array<string, array{type: string, label: string, description: string}>>
	 */
	private static function get_all_abilities_grouped(): array {
		$groups = MPC_ClearVibe_WP_Loader::get_groups();
		$result = array();

		foreach ( $groups as $class ) {
			if ( ! class_exists( $class ) || ! method_exists( $class, 'get_abilities' ) ) {
				continue;
			}

			$abilities = call_user_func( array( $class, 'get_abilities' ) );
			foreach ( $abilities as $name => $ability ) {
				$category = $ability['category'] ?? 'other';
				$meta     = $ability['meta'] ?? array();
				$type     = $meta['mcp']['type'] ?? 'tool';
				$label    = isset( $ability['label'] ) ? (string) $ability['label'] : '';
				$desc     = isset( $ability['description'] ) ? (string) $ability['description'] : '';

				if ( ! isset( $result[ $category ] ) ) {
					$result[ $category ] = array();
				}

				$result[ $category ][ $name ] = array(
					'type'        => $type,
					'label'       => $label,
					'description' => $desc,
				);
			}
		}

		// Sort categories alphabetically.
		ksort( $result );

		return $result;
	}
}
