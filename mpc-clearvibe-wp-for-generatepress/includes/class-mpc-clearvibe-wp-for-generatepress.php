<?php
/**
 * GeneratePress provider for MPC-ClearVibe-WP.
 *
 * Exposes GeneratePress free theme and GP Premium functionality as
 * WordPress Abilities API abilities.
 *
 * @package MPC_ClearVibe_WP_For_GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GeneratePress abilities provider.
 */
class MPC_ClearVibe_WP_For_GeneratePress {

	const CATEGORY             = 'generatepress';
	const CATEGORY_COLORS      = 'generatepress-colors';
	const CATEGORY_TYPOGRAPHY  = 'generatepress-typography';
	const CATEGORY_SPACING     = 'generatepress-spacing';
	const CATEGORY_BLOG        = 'generatepress-blog';
	const CATEGORY_MENU        = 'generatepress-menu';
	const CATEGORY_ELEMENTS    = 'generatepress-elements';
	const CATEGORY_PAGE_HEADER = 'generatepress-page-header';
	const CATEGORY_DISABLE     = 'generatepress-disable';
	const CATEGORY_HOOKS       = 'generatepress-hooks';
	const CATEGORY_SITES       = 'generatepress-sites';
	const CATEGORY_WOO         = 'generatepress-woo';
	const CATEGORY_UTILITY     = 'generatepress-utility';
	const CATEGORY_GENERATEBLOCKS = 'generatepress-generateblocks';
	const CATEGORY_CUSTOM_CSS   = 'generatepress-custom-css';
	const CATEGORY_AUDIT        = 'generatepress-audit';
	const CATEGORY_THEME_MODS   = 'generatepress-theme-mods';

	/**
	 * Backup option for GP settings (rotating 10).
	 */
	const BACKUP_OPTION = '_mpc_gp_settings_backups';
	const MAX_BACKUPS   = 10;

	const OPTION_KEYS = array(
		'generate_settings',
		'generate_blog_settings',
		'generate_colors_settings',
		'generate_typography_settings',
		'generate_spacing_settings',
		'generate_menu_plus_settings',
		'generate_secondary_nav_settings',
		'generate_woocommerce_settings',
		'generate_copyright',
	);

	const GP_HOOKS = array(
		'generate_before_header','generate_header','generate_after_header',
		'generate_before_header_content','generate_after_header_content',
		'generate_inside_header','generate_header_items',
		'generate_before_navigation','generate_after_navigation',
		'generate_inside_navigation','generate_inside_secondary_navigation',
		'generate_before_primary_menu','generate_after_primary_menu',
		'generate_before_content','generate_after_content',
		'generate_before_main_content','generate_after_main_content',
		'generate_before_entry_title','generate_after_entry_title',
		'generate_before_entry_content','generate_after_entry_content',
		'generate_before_footer','generate_footer','generate_after_footer',
		'generate_inside_footer','generate_before_footer_widgets','generate_after_footer_widgets',
		'generate_credits','generate_before_sidebar','generate_after_sidebar',
		'generate_before_sidebar_widgets','generate_after_sidebar_widgets',
		'generate_inside_mobile_header','generate_before_mobile_menu_toggle',
		'generate_after_mobile_menu_toggle','generate_inside_slideout_navigation',
		'generate_before_comments','generate_after_comments',
	);

	const GP_FILTERS = array(
		'option_generate_settings','option_generate_blog_settings',
		'option_generate_colors_settings','option_generate_typography_settings',
		'option_generate_spacing_settings','option_generate_menu_plus_settings',
		'option_generate_secondary_nav_settings','option_generate_woocommerce_settings',
		'generate_option_defaults','generate_color_option_defaults',
		'generate_typography_option_defaults','generate_spacing_option_defaults',
		'generate_blog_option_defaults','generate_menu_plus_option_defaults',
		'generate_secondary_nav_option_defaults','generate_woocommerce_option_defaults',
		'generate_container_width','generate_header_layout','generate_footer_layout',
		'generate_sidebar_layout','generate_content_layout',
		'generate_404_text','generate_404_title','generate_search_title','generate_search_text',
		'generate_show_title','generate_show_categories','generate_show_tags',
		'generate_post_navigation','generate_hook_element_display','generate_hooks_execute_php',
	);

	/**
	 * Initialize hooks.
	 */
	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		add_filter( 'mpc_clearvibe_wp_provider_groups', array( __CLASS__, 'register_provider' ) );
		add_filter( 'mpc_clearvibe_wp_dangerous_abilities', array( __CLASS__, 'register_dangerous_abilities' ) );
	}

	/**
	 * Add this class to the ClearVibe loader via filter (declarative, no
	 * side-effect mutation of MPC_ClearVibe_WP_Loader::$groups).
	 *
	 * @param array<int, class-string> $groups Provider classes.
	 * @return array<int, class-string>
	 */
	public static function register_provider( array $groups ): array {
		$groups[] = __CLASS__;
		return $groups;
	}

	/**
	 * Mark abilities that can execute PHP or overwrite all settings as
	 * dangerous — every call requires confirm_dangerous_action.
	 *
	 * @param array<int, string> $abilities Dangerous ability names.
	 * @return array<int, string>
	 */
	public static function register_dangerous_abilities( array $abilities ): array {
		$abilities[] = 'mpc-clearvibe-wp/gp-create-hook-element';
		$abilities[] = 'mpc-clearvibe-wp/gp-update-hook-element';
		$abilities[] = 'mpc-clearvibe-wp/gp-import-settings';
		$abilities[] = 'mpc-clearvibe-wp/gp-reset-settings';
		return $abilities;
	}

	/**
	 * Snapshot current GP option values before a destructive import/reset.
	 * Stored in a rotating option (max 10).
	 *
	 * @return int Backup timestamp.
	 */
	private static function backup_gp_settings(): int {
		$snapshot = array();
		foreach ( self::OPTION_KEYS as $key ) {
			$v = get_option( $key, null );
			if ( null !== $v ) { $snapshot[ $key ] = $v; }
		}
		$ts = time();
		$backups = get_option( self::BACKUP_OPTION, array() );
		$backups = is_array( $backups ) ? $backups : array();
		$backups[] = array(
			'ts'   => $ts,
			'data' => wp_slash( wp_json_encode( $snapshot ) ),
		);
		$count = count( $backups );
		while ( $count > self::MAX_BACKUPS ) {
			array_shift( $backups );
			$count--;
		}
		update_option( self::BACKUP_OPTION, $backups );
		return $ts;
	}

	/**
	 * Verify the post exists and the current user can edit it.
	 * Returns WP_Post on success, error array on failure.
	 *
	 * @param int $post_id Post ID.
	 * @return \WP_Post|array{error: string}
	 */
	private static function check_post_access( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array( 'error' => 'Post not found.' );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return array( 'error' => 'You do not have permission to edit this post.' );
		}
		return $post;
	}

	/**
	 * Check whether GP Premium is active.
	 */
	public static function is_gp_premium_active(): bool {
		return class_exists( 'GeneratePress_Theme' ) || defined( 'GP_PREMIUM_VERSION' );
	}

	/**
	 * Get the list of categories.
	 */
	public static function get_categories(): array {
		return array(
			self::CATEGORY => array(
				'label'       => __( 'GeneratePress', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'General GeneratePress theme settings, copyright, import/export, modules.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_COLORS => array(
				'label'       => __( 'GP Colors', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress color palette settings.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_TYPOGRAPHY => array(
				'label'       => __( 'GP Typography', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress typography settings.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_SPACING => array(
				'label'       => __( 'GP Spacing', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress spacing settings.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_BLOG => array(
				'label'       => __( 'GP Blog', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress Blog module settings.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_MENU => array(
				'label'       => __( 'GP Menu Plus', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress Menu Plus and Secondary Navigation settings.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_ELEMENTS => array(
				'label'       => __( 'GP Elements', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress Elements (Hook, Layout, Header, Block) CRUD.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_PAGE_HEADER => array(
				'label'       => __( 'GP Page Header', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress Page Header settings per post/page.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_DISABLE => array(
				'label'       => __( 'GP Disable Elements', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'Disable GeneratePress elements per post/page.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_HOOKS => array(
				'label'       => __( 'GP Hooks Reference', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'Reference lists of available GP action hooks and filters.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_SITES => array(
				'label'       => __( 'GP Sites', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress Site Library.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_WOO => array(
				'label'       => __( 'GP WooCommerce', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress WooCommerce integration settings and colors.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_UTILITY => array(
				'label'       => __( 'GP Utility', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'Utility: get/update any GP option, regenerate CSS, list option keys.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_GENERATEBLOCKS => array(
				'label'       => __( 'GP GenerateBlocks', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GenerateBlocks global styles, options, pattern libraries, and cache.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_CUSTOM_CSS => array(
				'label'       => __( 'GP Custom CSS', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress custom CSS: read, update, patch, clear.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_AUDIT => array(
				'label'       => __( 'GP Audit', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress diagnostic audits: duplicate headlines, layout meta, featured image sizes.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
			self::CATEGORY_THEME_MODS => array(
				'label'       => __( 'GP Theme Mods', 'mpc-clearvibe-wp-for-generatepress' ),
				'description' => __( 'GeneratePress theme mods, setting keys, control surface, module settings.', 'mpc-clearvibe-wp-for-generatepress' ),
			),
		);
	}

	/**
	 * Register categories.
	 */
	public static function register_categories(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		foreach ( self::get_categories() as $slug => $args ) {
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( $slug ) ) {
				continue;
			}
			wp_register_ability_category( $slug, array(
				'label'       => $args['label'],
				'description' => $args['description'],
			) );
		}
	}

	/**
	 * Prefix for ability names.
	 */
	private static function prefix(): string {
		return 'mpc-clearvibe-wp/gp-';
	}

	/**
	 * Helper: require capability callback.
	 */
	protected static function cap( string $capability ): callable {
		return function () use ( $capability ): bool|WP_Error {
			if ( ! current_user_can( $capability ) ) {
				return new WP_Error( 'insufficient_permissions', sprintf( 'Requires %s capability.', $capability ), array( 'status' => 403 ) );
			}
			return true;
		};
	}

	/**
	 * Helper: merge partial settings into an option.
	 */
	protected static function merge_option( string $key, array $partial ): array {
		$current = get_option( $key, array() );
		if ( ! is_array( $current ) ) { $current = array(); }
		$merged = array_merge( $current, $partial );
		update_option( $key, $merged );
		return $merged;
	}

	/**
	 * Helper: reset an option to empty (defaults will be used).
	 */
	protected static function reset_option( string $key ): array {
		delete_option( $key );
		$val = get_option( $key, array() );
		return is_array( $val ) ? $val : array();
	}

	/**
	 * Helper: check if a GP Premium module is active.
	 */
	protected static function is_module_active( string $module ): bool {
		$modules = get_option( 'generatepress_modules', array() );
		return is_array( $modules ) && ! empty( $modules[ $module ] );
	}

	/**
	 * Helper: check if gp_elements CPT exists.
	 */
	protected static function elements_cpt_exists(): bool {
		return post_type_exists( 'gp_elements' );
	}

	/**
	 * Helper: format an element post for output.
	 */
	protected static function format_element( WP_Post $post ): array {
		return array(
			'id'       => $post->ID,
			'title'    => $post->post_title,
			'type'     => get_post_meta( $post->ID, '_generate_element_type', true ),
			'hook'     => get_post_meta( $post->ID, '_generate_hook', true ),
			'priority' => (int) ( get_post_meta( $post->ID, '_generate_hook_priority', true ) ?: 10 ),
			'status'   => $post->post_status,
			'content'  => $post->post_content,
			'date'     => $post->post_date,
		);
	}

	/**
	 * Helper: create an element of a given type.
	 */
	protected static function create_element( string $type, array $input ): array {
		if ( ! self::elements_cpt_exists() ) {
			return array( 'error' => 'GeneratePress Elements CPT is not registered.' );
		}
		$post_id = wp_insert_post( array(
			'post_title'   => $input['title'] ?? 'Untitled Element',
			'post_content' => $input['content'] ?? '',
			'post_type'    => 'gp_elements',
			'post_status'  => 'publish',
		), true );
		if ( is_wp_error( $post_id ) ) {
			return array( 'error' => $post_id->get_error_message() );
		}
		update_post_meta( $post_id, '_generate_element_type', $type );

		if ( ( 'hook' === $type || 'block' === $type ) && ! empty( $input['hook'] ) ) {
			update_post_meta( $post_id, '_generate_hook', $input['hook'] );
		}
		if ( isset( $input['priority'] ) ) {
			update_post_meta( $post_id, '_generate_hook_priority', (int) $input['priority'] );
		}
		if ( 'hook' === $type && isset( $input['execute_php'] ) ) {
			update_post_meta( $post_id, '_generate_hook_execute_php', (bool) $input['execute_php'] );
		}
		if ( 'layout' === $type ) {
			foreach ( array( 'content_layout','sidebar_layout','footer_layout','header_layout' ) as $lk ) {
				if ( isset( $input[ $lk ] ) ) { update_post_meta( $post_id, '_generate_layout_' . $lk, $input[ $lk ] ); }
			}
			if ( isset( $input['disable_title'] ) ) { update_post_meta( $post_id, '_generate_layout_disable_title', (bool) $input['disable_title'] ); }
			if ( isset( $input['disable_elements'] ) ) { update_post_meta( $post_id, '_generate_layout_disable_elements', $input['disable_elements'] ); }
		}
		if ( 'header' === $type ) {
			foreach ( array( 'background_color','text_color','link_color','padding','parallax','full_screen','vertical_center','min_height' ) as $hk ) {
				if ( isset( $input[ $hk ] ) ) { update_post_meta( $post_id, '_generate_header_' . $hk, $input[ $hk ] ); }
			}
			if ( ! empty( $input['image_id'] ) ) { update_post_meta( $post_id, '_generate_header_image', (int) $input['image_id'] ); }
		}
		return array( 'id' => $post_id, 'type' => $type, 'created' => true );
	}

	/**
	 * Helper: update an element of a given type.
	 */
	protected static function update_element( string $type, array $input ): array {
		if ( empty( $input['id'] ) ) { return array( 'error' => 'id is required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'gp_elements' !== $post->post_type ) { return array( 'error' => 'Element not found' ); }

		$ud = array( 'ID' => $post->ID );
		if ( isset( $input['title'] ) ) { $ud['post_title'] = $input['title']; }
		if ( isset( $input['content'] ) ) { $ud['post_content'] = $input['content']; }
		if ( count( $ud ) > 1 ) { wp_update_post( $ud ); }

		if ( ( 'hook' === $type || 'block' === $type ) && isset( $input['hook'] ) ) {
			update_post_meta( $post->ID, '_generate_hook', $input['hook'] );
		}
		if ( isset( $input['priority'] ) ) { update_post_meta( $post->ID, '_generate_hook_priority', (int) $input['priority'] ); }
		if ( 'hook' === $type && isset( $input['execute_php'] ) ) {
			update_post_meta( $post->ID, '_generate_hook_execute_php', (bool) $input['execute_php'] );
		}
		if ( 'layout' === $type ) {
			foreach ( array( 'content_layout','sidebar_layout','footer_layout','header_layout' ) as $lk ) {
				if ( isset( $input[ $lk ] ) ) { update_post_meta( $post->ID, '_generate_layout_' . $lk, $input[ $lk ] ); }
			}
			if ( isset( $input['disable_title'] ) ) { update_post_meta( $post->ID, '_generate_layout_disable_title', (bool) $input['disable_title'] ); }
			if ( isset( $input['disable_elements'] ) ) { update_post_meta( $post->ID, '_generate_layout_disable_elements', $input['disable_elements'] ); }
		}
		if ( 'header' === $type ) {
			foreach ( array( 'background_color','text_color','link_color','padding','parallax','full_screen','vertical_center','min_height' ) as $hk ) {
				if ( isset( $input[ $hk ] ) ) { update_post_meta( $post->ID, '_generate_header_' . $hk, $input[ $hk ] ); }
			}
			if ( isset( $input['image_id'] ) ) { update_post_meta( $post->ID, '_generate_header_image', (int) $input['image_id'] ); }
		}
		return array( 'id' => $post->ID, 'type' => $type, 'updated' => true );
	}

	// ═══════════════════════════════════════════════════════════
	// REGISTRATION
	// ═══════════════════════════════════════════════════════════

	/**
	 * Register all abilities.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; }
		$p = self::prefix();

		// ─── General settings (12) ─────────────────────────────
		self::reg( $p . 'get-settings', 'Get GeneratePress settings', 'Returns the main GeneratePress theme settings.', self::CATEGORY, array(), array( __CLASS__, 'get_settings' ) );
		self::reg( $p . 'update-settings', 'Update GeneratePress settings', 'Updates the main GeneratePress theme settings (partial merge).', self::CATEGORY, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_settings' ) );
		self::reg( $p . 'get-copyright', 'Get copyright text', 'Returns the GeneratePress copyright text.', self::CATEGORY, array(), array( __CLASS__, 'get_copyright' ) );
		self::reg( $p . 'update-copyright', 'Update copyright text', 'Updates the GeneratePress copyright text.', self::CATEGORY, array( 'copyright' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'update_copyright' ) );
		self::reg( $p . 'export-settings', 'Export GeneratePress settings', 'Exports all GP settings as JSON.', self::CATEGORY, array(), array( __CLASS__, 'export_settings' ) );
		self::reg( $p . 'import-settings', 'Import GeneratePress settings', 'Imports GP settings from JSON. Overwrites all matching options — dangerous, requires confirmation.', self::CATEGORY, array( 'json' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'import_settings' ), 'manage_options' );
		self::reg( $p . 'reset-settings', 'Reset GeneratePress settings', 'Resets main settings to defaults. Dangerous — requires confirmation.', self::CATEGORY, array(), array( __CLASS__, 'reset_settings' ), 'manage_options' );
		self::reg( $p . 'get-defaults', 'Get GeneratePress defaults', 'Returns default settings.', self::CATEGORY, array(), array( __CLASS__, 'get_defaults' ) );
		self::reg( $p . 'get-theme-info', 'Get GeneratePress theme info', 'Returns GP version, GP Premium version, active modules.', self::CATEGORY, array(), array( __CLASS__, 'get_theme_info' ) );
		self::reg( $p . 'list-modules', 'List GP Premium modules', 'Lists all GP Premium modules and status.', self::CATEGORY, array(), array( __CLASS__, 'list_modules' ) );
		self::reg( $p . 'get-module-status', 'Get GP module status', 'Checks if a module is active.', self::CATEGORY, array( 'module' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_module_status' ) );
		self::reg( $p . 'update-module-status', 'Update GP module status', 'Enables or disables a module.', self::CATEGORY, array( 'module' => array( 'type' => 'string', 'required' => true ), 'enabled' => array( 'type' => 'boolean', 'required' => true ) ), array( __CLASS__, 'update_module_status' ) );

		// ─── Colors (3) ────────────────────────────────────────
		self::reg( $p . 'get-colors', 'Get GP colors', 'Returns all GP color settings.', self::CATEGORY_COLORS, array(), array( __CLASS__, 'get_colors' ) );
		self::reg( $p . 'update-colors', 'Update GP colors', 'Updates GP color settings (partial).', self::CATEGORY_COLORS, array( 'colors' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_colors' ) );
		self::reg( $p . 'reset-colors', 'Reset GP colors', 'Resets colors to defaults.', self::CATEGORY_COLORS, array(), array( __CLASS__, 'reset_colors' ) );

		// ─── Typography (3) ────────────────────────────────────
		self::reg( $p . 'get-typography', 'Get GP typography', 'Returns all GP typography settings.', self::CATEGORY_TYPOGRAPHY, array(), array( __CLASS__, 'get_typography' ) );
		self::reg( $p . 'update-typography', 'Update GP typography', 'Updates GP typography (partial).', self::CATEGORY_TYPOGRAPHY, array( 'typography' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_typography' ) );
		self::reg( $p . 'reset-typography', 'Reset GP typography', 'Resets typography to defaults.', self::CATEGORY_TYPOGRAPHY, array(), array( __CLASS__, 'reset_typography' ) );

		// ─── Spacing (3) ───────────────────────────────────────
		self::reg( $p . 'get-spacing', 'Get GP spacing', 'Returns all GP spacing settings.', self::CATEGORY_SPACING, array(), array( __CLASS__, 'get_spacing' ) );
		self::reg( $p . 'update-spacing', 'Update GP spacing', 'Updates GP spacing (partial).', self::CATEGORY_SPACING, array( 'spacing' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_spacing' ) );
		self::reg( $p . 'reset-spacing', 'Reset GP spacing', 'Resets spacing to defaults.', self::CATEGORY_SPACING, array(), array( __CLASS__, 'reset_spacing' ) );

		// ─── Blog (3) ──────────────────────────────────────────
		self::reg( $p . 'get-blog-settings', 'Get GP blog settings', 'Returns GP Blog module settings.', self::CATEGORY_BLOG, array(), array( __CLASS__, 'get_blog_settings' ) );
		self::reg( $p . 'update-blog-settings', 'Update GP blog settings', 'Updates GP Blog module (partial).', self::CATEGORY_BLOG, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_blog_settings' ) );
		self::reg( $p . 'reset-blog-settings', 'Reset GP blog settings', 'Resets blog settings to defaults.', self::CATEGORY_BLOG, array(), array( __CLASS__, 'reset_blog_settings' ) );

		// ─── Menu Plus (6) ─────────────────────────────────────
		self::reg( $p . 'get-menu-plus-settings', 'Get GP Menu Plus settings', 'Returns Menu Plus settings.', self::CATEGORY_MENU, array(), array( __CLASS__, 'get_menu_plus_settings' ) );
		self::reg( $p . 'update-menu-plus-settings', 'Update GP Menu Plus settings', 'Updates Menu Plus (partial).', self::CATEGORY_MENU, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_menu_plus_settings' ) );
		self::reg( $p . 'reset-menu-plus', 'Reset GP Menu Plus', 'Resets Menu Plus to defaults.', self::CATEGORY_MENU, array(), array( __CLASS__, 'reset_menu_plus' ) );
		self::reg( $p . 'get-secondary-nav-settings', 'Get GP Secondary Nav settings', 'Returns Secondary Nav settings.', self::CATEGORY_MENU, array(), array( __CLASS__, 'get_secondary_nav_settings' ) );
		self::reg( $p . 'update-secondary-nav-settings', 'Update GP Secondary Nav settings', 'Updates Secondary Nav (partial).', self::CATEGORY_MENU, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_secondary_nav_settings' ) );
		self::reg( $p . 'reset-secondary-nav', 'Reset GP Secondary Nav', 'Resets Secondary Nav to defaults.', self::CATEGORY_MENU, array(), array( __CLASS__, 'reset_secondary_nav' ) );

		// ─── Elements (15) ─────────────────────────────────────
		self::reg( $p . 'list-elements', 'List GP elements', 'Lists GP Elements. Optional type filter.', self::CATEGORY_ELEMENTS, array( 'type' => array( 'type' => 'string' ), 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_elements' ) );
		self::reg( $p . 'get-element', 'Get GP element', 'Gets a single GP Element by ID.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_element' ) );
		self::reg( $p . 'create-hook-element', 'Create GP Hook element', 'Creates a Hook Element. When execute_php is true, the content is executed as PHP by GeneratePress — this is a dangerous operation requiring confirmation.', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ), 'execute_php' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'create_hook_element' ), 'manage_options' );
		self::reg( $p . 'update-hook-element', 'Update GP Hook element', 'Updates a Hook Element. When execute_php is true, the content is executed as PHP by GeneratePress — this is a dangerous operation requiring confirmation.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ), 'execute_php' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'update_hook_element' ), 'manage_options' );
		self::reg( $p . 'create-layout-element', 'Create GP Layout element', 'Creates a Layout Element.', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content_layout' => array( 'type' => 'string' ), 'sidebar_layout' => array( 'type' => 'string' ), 'footer_layout' => array( 'type' => 'string' ), 'header_layout' => array( 'type' => 'string' ), 'disable_title' => array( 'type' => 'boolean' ), 'disable_elements' => array( 'type' => 'array' ) ), array( __CLASS__, 'create_layout_element' ) );
		self::reg( $p . 'update-layout-element', 'Update GP Layout element', 'Updates a Layout Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content_layout' => array( 'type' => 'string' ), 'sidebar_layout' => array( 'type' => 'string' ), 'footer_layout' => array( 'type' => 'string' ), 'header_layout' => array( 'type' => 'string' ), 'disable_title' => array( 'type' => 'boolean' ), 'disable_elements' => array( 'type' => 'array' ) ), array( __CLASS__, 'update_layout_element' ) );
		self::reg( $p . 'create-header-element', 'Create GP Header element', 'Creates a Header Element (page hero).', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'image_id' => array( 'type' => 'integer' ), 'background_color' => array( 'type' => 'string' ), 'text_color' => array( 'type' => 'string' ), 'link_color' => array( 'type' => 'string' ), 'padding' => array( 'type' => 'string' ), 'parallax' => array( 'type' => 'boolean' ), 'full_screen' => array( 'type' => 'boolean' ), 'vertical_center' => array( 'type' => 'boolean' ), 'min_height' => array( 'type' => 'integer' ) ), array( __CLASS__, 'create_header_element' ) );
		self::reg( $p . 'update-header-element', 'Update GP Header element', 'Updates a Header Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'image_id' => array( 'type' => 'integer' ), 'background_color' => array( 'type' => 'string' ), 'text_color' => array( 'type' => 'string' ), 'link_color' => array( 'type' => 'string' ), 'padding' => array( 'type' => 'string' ), 'parallax' => array( 'type' => 'boolean' ), 'full_screen' => array( 'type' => 'boolean' ), 'vertical_center' => array( 'type' => 'boolean' ), 'min_height' => array( 'type' => 'integer' ) ), array( __CLASS__, 'update_header_element' ) );
		self::reg( $p . 'create-block-element', 'Create GP Block element', 'Creates a Block Element (Gutenberg at hook).', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ) ), array( __CLASS__, 'create_block_element' ) );
		self::reg( $p . 'update-block-element', 'Update GP Block element', 'Updates a Block Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ) ), array( __CLASS__, 'update_block_element' ) );
		self::reg( $p . 'delete-element', 'Delete GP element', 'Deletes a GP Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'force' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'delete_element' ) );
		self::reg( $p . 'get-element-display-rules', 'Get GP element display rules', 'Gets display rules for an Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_element_display_rules' ) );
		self::reg( $p . 'update-element-display-rules', 'Update GP element display rules', 'Updates display rules for an Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'rules' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_element_display_rules' ) );
		self::reg( $p . 'get-element-meta', 'Get GP element meta', 'Gets all meta for an Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_element_meta' ) );
		self::reg( $p . 'update-element-meta', 'Update GP element meta', 'Updates a meta key for an Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'key' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'type' => 'string' ) ), array( __CLASS__, 'update_element_meta' ) );

		// ─── Page Header (4) ───────────────────────────────────
		self::reg( $p . 'get-page-header', 'Get GP page header', 'Gets Page Header for a post.', self::CATEGORY_PAGE_HEADER, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_page_header' ) );
		self::reg( $p . 'update-page-header', 'Update GP page header', 'Updates Page Header for a post.', self::CATEGORY_PAGE_HEADER, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'image_id' => array( 'type' => 'integer' ), 'background_color' => array( 'type' => 'string' ), 'text_color' => array( 'type' => 'string' ), 'link_color' => array( 'type' => 'string' ), 'padding' => array( 'type' => 'string' ), 'parallax' => array( 'type' => 'boolean' ), 'full_screen' => array( 'type' => 'boolean' ), 'vertical_center' => array( 'type' => 'boolean' ), 'min_height' => array( 'type' => 'integer' ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'enable' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'update_page_header' ) );
		self::reg( $p . 'delete-page-header', 'Delete GP page header', 'Removes Page Header from a post.', self::CATEGORY_PAGE_HEADER, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'delete_page_header' ) );
		self::reg( $p . 'list-page-headers', 'List GP page headers', 'Lists posts with Page Header enabled.', self::CATEGORY_PAGE_HEADER, array( 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_page_headers' ) );

		// ─── Disable Elements (2) ──────────────────────────────
		self::reg( $p . 'get-disabled-elements', 'Get GP disabled elements', 'Gets disabled elements for a post.', self::CATEGORY_DISABLE, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_disabled_elements' ) );
		self::reg( $p . 'update-disabled-elements', 'Update GP disabled elements', 'Updates disabled elements for a post.', self::CATEGORY_DISABLE, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'elements' => array( 'type' => 'array', 'required' => true ) ), array( __CLASS__, 'update_disabled_elements' ) );

		// ─── Hooks reference (2) ───────────────────────────────
		self::reg( $p . 'list-hooks', 'List GP hooks', 'Lists all available GP action hooks.', self::CATEGORY_HOOKS, array(), array( __CLASS__, 'list_hooks' ) );
		self::reg( $p . 'list-filters', 'List GP filters', 'Lists all available GP filters.', self::CATEGORY_HOOKS, array(), array( __CLASS__, 'list_filters' ) );

		// ─── Sites (2) ─────────────────────────────────────────
		self::reg( $p . 'list-sites', 'List GP sites', 'Lists available Site Library sites.', self::CATEGORY_SITES, array(), array( __CLASS__, 'list_sites' ) );
		self::reg( $p . 'get-site-info', 'Get GP site info', 'Gets details about a Site Library site.', self::CATEGORY_SITES, array( 'site_id' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_site_info' ) );

		// ─── WooCommerce integration (5) ───────────────────────
		self::reg( $p . 'get-woo-settings', 'Get GP WooCommerce settings', 'Returns GP WooCommerce integration settings.', self::CATEGORY_WOO, array(), array( __CLASS__, 'get_woo_settings' ) );
		self::reg( $p . 'update-woo-settings', 'Update GP WooCommerce settings', 'Updates GP WooCommerce integration.', self::CATEGORY_WOO, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_woo_settings' ) );
		self::reg( $p . 'get-woo-colors', 'Get GP WooCommerce colors', 'Returns GP WooCommerce color settings.', self::CATEGORY_WOO, array(), array( __CLASS__, 'get_woo_colors' ) );
		self::reg( $p . 'update-woo-colors', 'Update GP WooCommerce colors', 'Updates GP WooCommerce colors.', self::CATEGORY_WOO, array( 'colors' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_woo_colors' ) );
		self::reg( $p . 'reset-woo-settings', 'Reset GP WooCommerce settings', 'Resets GP WooCommerce settings.', self::CATEGORY_WOO, array(), array( __CLASS__, 'reset_woo_settings' ) );

		// ─── Utility (4) ───────────────────────────────────────
		self::reg( $p . 'get-option', 'Get GP option', 'Gets any GP option by key.', self::CATEGORY_UTILITY, array( 'key' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_option_ability' ) );
		self::reg( $p . 'update-option', 'Update GP option', 'Updates any GP option (partial merge).', self::CATEGORY_UTILITY, array( 'key' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_option_ability' ) );
		self::reg( $p . 'list-option-keys', 'List GP option keys', 'Lists all known GP option keys.', self::CATEGORY_UTILITY, array(), array( __CLASS__, 'list_option_keys' ) );
		self::reg( $p . 'regenerate-css', 'Regenerate GP dynamic CSS', 'Regenerates the GP dynamic CSS cache.', self::CATEGORY_UTILITY, array(), array( __CLASS__, 'regenerate_css' ) );

		// ─── Upsert Block Element (idempotent) (1) ─────────────
		self::reg( $p . 'upsert-block-element', 'Upsert GP Block Element', 'Idempotently creates or updates a native GP Block Element at a stable slug with exact display conditions.', self::CATEGORY_ELEMENTS, array(
			'title' => array( 'type' => 'string', 'required' => true ),
			'slug' => array( 'type' => 'string', 'required' => true ),
			'content' => array( 'type' => 'string', 'format' => 'html' ),
			'block_type' => array( 'type' => 'string', 'required' => true ),
			'hook' => array( 'type' => 'string' ),
			'priority' => array( 'type' => 'integer' ),
			'status' => array( 'type' => 'string' ),
			'display_conditions' => array( 'type' => 'array', 'required' => true ),
			'exclude_conditions' => array( 'type' => 'array' ),
			'user_conditions' => array( 'type' => 'array' ),
		), array( __CLASS__, 'upsert_block_element' ) );

		// ─── GenerateBlocks (8) ────────────────────────────────
		self::reg( $p . 'gb-get-global-styles', 'Get GB global styles', 'Returns GenerateBlocks global styles.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_get_global_styles' ) );
		self::reg( $p . 'gb-update-global-styles', 'Update GB global styles', 'Updates GenerateBlocks global styles (partial merge).', self::CATEGORY_GENERATEBLOCKS, array( 'styles' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'gb_update_global_styles' ) );
		self::reg( $p . 'gb-get-options', 'Get GB options', 'Returns GenerateBlocks options.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_get_options' ) );
		self::reg( $p . 'gb-update-options', 'Update GB options', 'Updates GenerateBlocks options (partial merge).', self::CATEGORY_GENERATEBLOCKS, array( 'options' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'gb_update_options' ) );
		self::reg( $p . 'gb-list-control-surface', 'List GB control surface', 'Lists available GenerateBlocks control surfaces.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_list_control_surface' ) );
		self::reg( $p . 'gb-list-pattern-libraries', 'List GB pattern libraries', 'Lists GenerateBlocks pattern libraries.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_list_pattern_libraries' ) );
		self::reg( $p . 'gb-search-pattern-library', 'Search GB pattern library', 'Searches GenerateBlocks pattern library.', self::CATEGORY_GENERATEBLOCKS, array( 'query' => array( 'type' => 'string', 'required' => true ), 'category' => array( 'type' => 'string' ) ), array( __CLASS__, 'gb_search_pattern_library' ) );
		self::reg( $p . 'gb-clear-cache', 'Clear GB cache', 'Clears GenerateBlocks CSS cache.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_clear_cache' ) );

		// ─── Custom CSS (4) ────────────────────────────────────
		self::reg( $p . 'get-custom-css', 'Get GP custom CSS', 'Returns GeneratePress custom CSS.', self::CATEGORY_CUSTOM_CSS, array(), array( __CLASS__, 'get_custom_css' ) );
		self::reg( $p . 'update-custom-css', 'Update GP custom CSS', 'Replaces GeneratePress custom CSS entirely.', self::CATEGORY_CUSTOM_CSS, array( 'css' => array( 'type' => 'string', 'format' => 'textarea', 'required' => true ) ), array( __CLASS__, 'update_custom_css' ) );
		self::reg( $p . 'patch-custom-css', 'Patch GP custom CSS', 'Appends CSS to GeneratePress custom CSS.', self::CATEGORY_CUSTOM_CSS, array( 'css' => array( 'type' => 'string', 'format' => 'textarea', 'required' => true ) ), array( __CLASS__, 'patch_custom_css' ) );
		self::reg( $p . 'clear-custom-css', 'Clear GP custom CSS', 'Removes all GeneratePress custom CSS.', self::CATEGORY_CUSTOM_CSS, array(), array( __CLASS__, 'clear_custom_css' ) );

		// ─── Audit (3) ────────────────────────────────────────
		self::reg( $p . 'audit-duplicate-headlines', 'Audit GP duplicate headlines', 'Finds pages where GP would render a headline while Gutenberg content already has an H1. Optionally fixes by disabling GP headline.', self::CATEGORY_AUDIT, array(
			'post_type' => array( 'type' => 'string' ),
			'status' => array( 'type' => 'string' ),
			'limit' => array( 'type' => 'integer' ),
			'fix' => array( 'type' => 'boolean' ),
		), array( __CLASS__, 'audit_duplicate_headlines' ) );
		self::reg( $p . 'audit-page-layout-meta', 'Audit GP page layout meta', 'Audits GeneratePress layout meta for all pages and reports inconsistencies.', self::CATEGORY_AUDIT, array(
			'post_type' => array( 'type' => 'string' ),
			'status' => array( 'type' => 'string' ),
			'limit' => array( 'type' => 'integer' ),
		), array( __CLASS__, 'audit_page_layout_meta' ) );
		self::reg( $p . 'audit-featured-image-sizes', 'Audit GP featured image sizes', 'Audits featured image sizes across posts and reports missing or undersized images.', self::CATEGORY_AUDIT, array(
			'post_type' => array( 'type' => 'string' ),
			'status' => array( 'type' => 'string' ),
			'limit' => array( 'type' => 'integer' ),
		), array( __CLASS__, 'audit_featured_image_sizes' ) );

		// ─── Theme Mods + Setting Discovery (5) ────────────────
		self::reg( $p . 'get-theme-mods', 'Get GP theme mods', 'Returns all GeneratePress theme modifications.', self::CATEGORY_THEME_MODS, array(), array( __CLASS__, 'get_theme_mods' ) );
		self::reg( $p . 'update-theme-mods', 'Update GP theme mods', 'Updates GeneratePress theme modifications (partial merge).', self::CATEGORY_THEME_MODS, array( 'mods' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_theme_mods' ) );
		self::reg( $p . 'list-setting-keys', 'List GP setting keys', 'Lists all known GeneratePress setting keys from all modules.', self::CATEGORY_THEME_MODS, array(), array( __CLASS__, 'list_setting_keys' ) );
		self::reg( $p . 'list-control-surface', 'List GP control surface', 'Lists available GeneratePress control surfaces (modules and their settings pages).', self::CATEGORY_THEME_MODS, array(), array( __CLASS__, 'list_control_surface' ) );
		self::reg( $p . 'list-module-settings', 'List GP module settings', 'Lists all settings for a specific GP Premium module.', self::CATEGORY_THEME_MODS, array( 'module' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'list_module_settings' ) );

		// Register with loader via filter (added in init()).
	}

	/**
	 * Helper: register a single ability.
	 */
	protected static function reg( string $name, string $label, string $description, string $category, array $input_props, callable $callback, string $cap = 'edit_theme_options' ): void {
		$schema = array( 'type' => 'object', 'properties' => array() );
		$required = array();
		foreach ( $input_props as $key => $args ) {
			$schema['properties'][ $key ] = array( 'type' => $args['type'] );
			if ( ! empty( $args['required'] ) ) { $required[] = $key; }
		}
		if ( empty( $schema['properties'] ) ) {
			$schema['properties'] = new stdClass();
			$schema['additionalProperties'] = false;
		}
		if ( ! empty( $required ) ) {
			$schema['required'] = $required;
		}

		MPC_ClearVibe_WP_Addon_Security::register_ability( $name, array(
			'label'               => __( $label, 'mpc-clearvibe-wp-for-generatepress' ),
			'description'         => __( $description, 'mpc-clearvibe-wp-for-generatepress' ),
			'category'            => $category,
			'permission_callback' => self::cap( $cap ),
			'input_schema'        => $schema,
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => $callback,
		) );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — General
	// ═══════════════════════════════════════════════════════════

	public static function get_settings( array $input ): array {
		return array( 'settings' => get_option( 'generate_settings', array() ) );
	}

	public static function update_settings( array $input ): array {
		if ( empty( $input['settings'] ) || ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		return array( 'settings' => self::merge_option( 'generate_settings', $input['settings'] ), 'updated' => true );
	}

	public static function get_copyright( array $input ): array {
		return array( 'copyright' => get_option( 'generate_copyright', '' ) );
	}

	public static function update_copyright( array $input ): array {
		if ( ! isset( $input['copyright'] ) ) { return array( 'error' => 'copyright is required' ); }
		$clean = wp_kses_post( (string) $input['copyright'] );
		update_option( 'generate_copyright', $clean );
		return array( 'copyright' => $clean, 'updated' => true );
	}

	public static function export_settings( array $input ): array {
		$export = array();
		foreach ( self::OPTION_KEYS as $key ) {
			$v = get_option( $key, null );
			if ( null !== $v ) { $export[ $key ] = $v; }
		}
		return array( 'json' => wp_json_encode( $export ), 'keys' => array_keys( $export ) );
	}

	public static function import_settings( array $input ): array {
		if ( empty( $input['json'] ) ) { return array( 'error' => 'json is required' ); }
		$data = json_decode( $input['json'], true );
		if ( ! is_array( $data ) ) { return array( 'error' => 'Invalid JSON' ); }
		// Back up current settings before overwriting.
		$backup_ts = self::backup_gp_settings();
		$imported = array();
		foreach ( $data as $key => $value ) {
			if ( in_array( $key, self::OPTION_KEYS, true ) ) { update_option( $key, $value ); $imported[] = $key; }
		}
		return array( 'imported' => $imported, 'count' => count( $imported ), 'backup_timestamp' => $backup_ts );
	}

	public static function reset_settings( array $input ): array {
		$backup_ts = self::backup_gp_settings();
		return array( 'settings' => self::reset_option( 'generate_settings' ), 'reset' => true, 'backup_timestamp' => $backup_ts );
	}

	public static function get_defaults( array $input ): array {
		if ( function_exists( 'generate_get_defaults' ) ) { return array( 'defaults' => generate_get_defaults() ); }
		return array( 'defaults' => array(), 'note' => 'generate_get_defaults() not available.' );
	}

	public static function get_theme_info( array $input ): array {
		$theme = wp_get_theme();
		return array(
			'theme_name'        => $theme->get( 'Name' ),
			'theme_version'     => $theme->get( 'Version' ),
			'template'          => $theme->get_template(),
			'gp_premium'        => self::is_gp_premium_active(),
			'gp_premium_version'=> defined( 'GP_PREMIUM_VERSION' ) ? GP_PREMIUM_VERSION : null,
		);
	}

	public static function list_modules( array $input ): array {
		$modules = array(
			'blog'=>'Blog','colors'=>'Colors','typography'=>'Typography','spacing'=>'Spacing',
			'menu-plus'=>'Menu Plus','secondary-nav'=>'Secondary Nav','elements'=>'Elements',
			'page-header'=>'Page Header','disable-elements'=>'Disable Elements','copyright'=>'Copyright',
			'sites'=>'Sites','woocommerce'=>'WooCommerce','import-export'=>'Import/Export',
		);
		$result = array();
		foreach ( $modules as $slug => $name ) {
			$result[] = array( 'slug' => $slug, 'name' => $name, 'active' => self::is_module_active( $slug ) );
		}
		return array( 'modules' => $result );
	}

	public static function get_module_status( array $input ): array {
		if ( empty( $input['module'] ) ) { return array( 'error' => 'module is required' ); }
		return array( 'module' => $input['module'], 'active' => self::is_module_active( $input['module'] ) );
	}

	public static function update_module_status( array $input ): array {
		if ( empty( $input['module'] ) || ! isset( $input['enabled'] ) ) { return array( 'error' => 'module and enabled are required' ); }
		$modules = get_option( 'generatepress_modules', array() );
		if ( ! is_array( $modules ) ) { $modules = array(); }
		$modules[ $input['module'] ] = (bool) $input['enabled'];
		update_option( 'generatepress_modules', $modules );
		return array( 'module' => $input['module'], 'enabled' => (bool) $input['enabled'], 'updated' => true );
	}

	// ─── Colors ────────────────────────────────────────────────

	public static function get_colors( array $input ): array {
		$colors = get_option( 'generate_colors_settings', array() );
		if ( empty( $colors ) ) {
			$settings = get_option( 'generate_settings', array() );
			$colors = array();
			foreach ( array( 'background_color','text_color','link_color','link_color_hover','link_color_visited' ) as $ck ) {
				if ( isset( $settings[ $ck ] ) ) { $colors[ $ck ] = $settings[ $ck ]; }
			}
		}
		return array( 'colors' => $colors );
	}

	public static function update_colors( array $input ): array {
		if ( empty( $input['colors'] ) || ! is_array( $input['colors'] ) ) { return array( 'error' => 'colors must be an object' ); }
		return array( 'colors' => self::merge_option( 'generate_colors_settings', $input['colors'] ), 'updated' => true );
	}

	public static function reset_colors( array $input ): array {
		return array( 'colors' => self::reset_option( 'generate_colors_settings' ), 'reset' => true );
	}

	// ─── Typography ────────────────────────────────────────────

	public static function get_typography( array $input ): array {
		return array( 'typography' => get_option( 'generate_typography_settings', array() ) );
	}

	public static function update_typography( array $input ): array {
		if ( empty( $input['typography'] ) || ! is_array( $input['typography'] ) ) { return array( 'error' => 'typography must be an object' ); }
		return array( 'typography' => self::merge_option( 'generate_typography_settings', $input['typography'] ), 'updated' => true );
	}

	public static function reset_typography( array $input ): array {
		return array( 'typography' => self::reset_option( 'generate_typography_settings' ), 'reset' => true );
	}

	// ─── Spacing ───────────────────────────────────────────────

	public static function get_spacing( array $input ): array {
		return array( 'spacing' => get_option( 'generate_spacing_settings', array() ) );
	}

	public static function update_spacing( array $input ): array {
		if ( empty( $input['spacing'] ) || ! is_array( $input['spacing'] ) ) { return array( 'error' => 'spacing must be an object' ); }
		return array( 'spacing' => self::merge_option( 'generate_spacing_settings', $input['spacing'] ), 'updated' => true );
	}

	public static function reset_spacing( array $input ): array {
		return array( 'spacing' => self::reset_option( 'generate_spacing_settings' ), 'reset' => true );
	}

	// ─── Blog ──────────────────────────────────────────────────

	public static function get_blog_settings( array $input ): array {
		return array( 'settings' => get_option( 'generate_blog_settings', array() ) );
	}

	public static function update_blog_settings( array $input ): array {
		if ( empty( $input['settings'] ) || ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		return array( 'settings' => self::merge_option( 'generate_blog_settings', $input['settings'] ), 'updated' => true );
	}

	public static function reset_blog_settings( array $input ): array {
		return array( 'settings' => self::reset_option( 'generate_blog_settings' ), 'reset' => true );
	}

	// ─── Menu Plus ─────────────────────────────────────────────

	public static function get_menu_plus_settings( array $input ): array {
		return array( 'settings' => get_option( 'generate_menu_plus_settings', array() ) );
	}

	public static function update_menu_plus_settings( array $input ): array {
		if ( empty( $input['settings'] ) || ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		return array( 'settings' => self::merge_option( 'generate_menu_plus_settings', $input['settings'] ), 'updated' => true );
	}

	public static function reset_menu_plus( array $input ): array {
		return array( 'settings' => self::reset_option( 'generate_menu_plus_settings' ), 'reset' => true );
	}

	// ─── Secondary Nav ─────────────────────────────────────────

	public static function get_secondary_nav_settings( array $input ): array {
		return array( 'settings' => get_option( 'generate_secondary_nav_settings', array() ) );
	}

	public static function update_secondary_nav_settings( array $input ): array {
		if ( empty( $input['settings'] ) || ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		return array( 'settings' => self::merge_option( 'generate_secondary_nav_settings', $input['settings'] ), 'updated' => true );
	}

	public static function reset_secondary_nav( array $input ): array {
		return array( 'settings' => self::reset_option( 'generate_secondary_nav_settings' ), 'reset' => true );
	}

	// ─── Elements ──────────────────────────────────────────────

	public static function list_elements( array $input ): array {
		if ( ! self::elements_cpt_exists() ) { return array( 'error' => 'gp_elements CPT not registered.', 'elements' => array() ); }
		$args = array(
			'post_type' => 'gp_elements', 'post_status' => 'any',
			'posts_per_page' => $input['per_page'] ?? 50, 'paged' => $input['page'] ?? 1,
			'orderby' => 'ID', 'order' => 'DESC',
		);
		if ( ! empty( $input['type'] ) ) {
			$args['meta_query'] = array( array( 'key' => '_generate_element_type', 'value' => $input['type'] ) );
		}
		$q = new WP_Query( $args );
		$elements = array();
		foreach ( $q->posts as $post ) { $elements[] = self::format_element( $post ); }
		return array( 'elements' => $elements, 'total' => $q->found_posts, 'total_pages' => $q->max_num_pages );
	}

	public static function get_element( array $input ): array {
		if ( empty( $input['id'] ) ) { return array( 'error' => 'id is required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'gp_elements' !== $post->post_type ) { return array( 'error' => 'Element not found' ); }
		return array( 'element' => self::format_element( $post ) );
	}

	public static function create_hook_element( array $input ): array { return self::create_element( 'hook', $input ); }
	public static function create_layout_element( array $input ): array { return self::create_element( 'layout', $input ); }
	public static function create_header_element( array $input ): array { return self::create_element( 'header', $input ); }
	public static function create_block_element( array $input ): array { return self::create_element( 'block', $input ); }
	public static function update_hook_element( array $input ): array { return self::update_element( 'hook', $input ); }
	public static function update_layout_element( array $input ): array { return self::update_element( 'layout', $input ); }
	public static function update_header_element( array $input ): array { return self::update_element( 'header', $input ); }
	public static function update_block_element( array $input ): array { return self::update_element( 'block', $input ); }

	public static function delete_element( array $input ): array {
		if ( empty( $input['id'] ) ) { return array( 'error' => 'id is required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'gp_elements' !== $post->post_type ) { return array( 'error' => 'Element not found' ); }
		wp_delete_post( $post->ID, $input['force'] ?? true );
		return array( 'id' => $post->ID, 'deleted' => true );
	}

	public static function get_element_display_rules( array $input ): array {
		if ( empty( $input['id'] ) ) { return array( 'error' => 'id is required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		return array( 'rules' => array(
			'location' => get_post_meta( $input['id'], '_generate_element_display_conditions', true ),
			'exclude'  => get_post_meta( $input['id'], '_generate_element_exclude_conditions', true ),
			'users'    => get_post_meta( $input['id'], '_generate_element_user_conditions', true ),
		) );
	}

	public static function update_element_display_rules( array $input ): array {
		if ( empty( $input['id'] ) ) { return array( 'error' => 'id is required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		if ( empty( $input['rules'] ) || ! is_array( $input['rules'] ) ) { return array( 'error' => 'rules must be an object' ); }
		$r = $input['rules'];
		if ( isset( $r['location'] ) ) { update_post_meta( $input['id'], '_generate_element_display_conditions', $r['location'] ); }
		if ( isset( $r['exclude'] ) ) { update_post_meta( $input['id'], '_generate_element_exclude_conditions', $r['exclude'] ); }
		if ( isset( $r['users'] ) ) { update_post_meta( $input['id'], '_generate_element_user_conditions', $r['users'] ); }
		return array( 'id' => $input['id'], 'updated' => true );
	}

	public static function get_element_meta( array $input ): array {
		if ( empty( $input['id'] ) ) { return array( 'error' => 'id is required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		return array( 'meta' => get_post_meta( $input['id'] ) );
	}

	public static function update_element_meta( array $input ): array {
		if ( empty( $input['id'] ) || empty( $input['key'] ) ) { return array( 'error' => 'id and key are required' ); }
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		update_post_meta( $input['id'], $input['key'], $input['value'] ?? '' );
		return array( 'id' => $input['id'], 'key' => $input['key'], 'updated' => true );
	}

	// ─── Page Header ───────────────────────────────────────────

	public static function get_page_header( array $input ): array {
		if ( empty( $input['post_id'] ) ) { return array( 'error' => 'post_id is required' ); }
		$check = self::check_post_access( (int) $input['post_id'] );
		if ( is_array( $check ) ) { return $check; }
		$meta_keys = array( 'image','background_color','text_color','link_color','padding','parallax','full_screen','vertical_center','min_height','content','enable' );
		$result = array();
		foreach ( $meta_keys as $mk ) {
			$result[ $mk ] = get_post_meta( $input['post_id'], '_generate-page-header-' . $mk, true );
		}
		return array( 'page_header' => $result );
	}

	public static function update_page_header( array $input ): array {
		if ( empty( $input['post_id'] ) ) { return array( 'error' => 'post_id is required' ); }
		$pid = (int) $input['post_id'];
		$check = self::check_post_access( $pid );
		if ( is_array( $check ) ) { return $check; }
		$keys = array( 'image_id'=>'image','background_color','text_color','link_color','padding','parallax','full_screen','vertical_center','min_height','content','enable' );
		foreach ( $keys as $input_key => $meta_suffix ) {
			if ( is_int( $input_key ) ) { $input_key = $meta_suffix; }
			if ( array_key_exists( $input_key, $input ) ) {
				$val = $input[ $input_key ];
				if ( 'image_id' === $input_key ) { $val = (int) $val; }
				update_post_meta( $pid, '_generate-page-header-' . $meta_suffix, $val );
			}
		}
		return array( 'post_id' => $pid, 'updated' => true );
	}

	public static function delete_page_header( array $input ): array {
		if ( empty( $input['post_id'] ) ) { return array( 'error' => 'post_id is required' ); }
		$pid = (int) $input['post_id'];
		$meta_keys = array( 'image','background_color','text_color','link_color','padding','parallax','full_screen','vertical_center','min_height','content','enable' );
		foreach ( $meta_keys as $mk ) { delete_post_meta( $pid, '_generate-page-header-' . $mk ); }
		return array( 'post_id' => $pid, 'deleted' => true );
	}

	public static function list_page_headers( array $input ): array {
		$q = new WP_Query( array(
			'post_type' => 'any', 'post_status' => 'any',
			'posts_per_page' => $input['per_page'] ?? 50, 'paged' => $input['page'] ?? 1,
			'meta_query' => array( array( 'key' => '_generate-page-header-enable', 'value' => '1' ) ),
		) );
		$posts = array();
		foreach ( $q->posts as $post ) {
			$posts[] = array( 'id' => $post->ID, 'title' => $post->post_title, 'type' => $post->post_type );
		}
		return array( 'posts' => $posts, 'total' => $q->found_posts );
	}

	// ─── Disable Elements ──────────────────────────────────────

	public static function get_disabled_elements( array $input ): array {
		if ( empty( $input['post_id'] ) ) { return array( 'error' => 'post_id is required' ); }
		$check = self::check_post_access( (int) $input['post_id'] );
		if ( is_array( $check ) ) { return $check; }
		$disabled = get_post_meta( $input['post_id'], '_generate-disable-elements', true );
		return array( 'disabled' => is_array( $disabled ) ? $disabled : array() );
	}

	public static function update_disabled_elements( array $input ): array {
		if ( empty( $input['post_id'] ) ) { return array( 'error' => 'post_id is required' ); }
		$check = self::check_post_access( (int) $input['post_id'] );
		if ( is_array( $check ) ) { return $check; }
		if ( ! isset( $input['elements'] ) ) { return array( 'error' => 'elements is required' ); }
		$elements = is_array( $input['elements'] ) ? $input['elements'] : array();
		update_post_meta( (int) $input['post_id'], '_generate-disable-elements', $elements );
		return array( 'post_id' => $input['post_id'], 'disabled' => $elements, 'updated' => true );
	}

	// ─── Hooks reference ───────────────────────────────────────

	public static function list_hooks( array $input ): array {
		return array( 'hooks' => array_values( self::GP_HOOKS ), 'count' => count( self::GP_HOOKS ) );
	}

	public static function list_filters( array $input ): array {
		return array( 'filters' => array_values( self::GP_FILTERS ), 'count' => count( self::GP_FILTERS ) );
	}

	// ─── Sites ─────────────────────────────────────────────────

	public static function list_sites( array $input ): array {
		$sites = get_option( 'generatepress_sites', array() );
		if ( ! is_array( $sites ) ) { $sites = array(); }
		return array( 'sites' => $sites, 'count' => count( $sites ) );
	}

	public static function get_site_info( array $input ): array {
		if ( empty( $input['site_id'] ) ) { return array( 'error' => 'site_id is required' ); }
		$sites = get_option( 'generatepress_sites', array() );
		if ( ! is_array( $sites ) || ! isset( $sites[ $input['site_id'] ] ) ) { return array( 'error' => 'Site not found' ); }
		return array( 'site' => $sites[ $input['site_id'] ] );
	}

	// ─── WooCommerce integration ───────────────────────────────

	public static function get_woo_settings( array $input ): array {
		return array( 'settings' => get_option( 'generate_woocommerce_settings', array() ) );
	}

	public static function update_woo_settings( array $input ): array {
		if ( empty( $input['settings'] ) || ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		return array( 'settings' => self::merge_option( 'generate_woocommerce_settings', $input['settings'] ), 'updated' => true );
	}

	public static function get_woo_colors( array $input ): array {
		$colors = get_option( 'generate_colors_settings', array() );
		$woo_colors = array();
		if ( is_array( $colors ) ) {
			foreach ( $colors as $key => $val ) {
				if ( false !== strpos( $key, 'woo' ) || false !== strpos( $key, 'product' ) || false !== strpos( $key, 'cart' ) || false !== strpos( $key, 'checkout' ) ) {
					$woo_colors[ $key ] = $val;
				}
			}
		}
		return array( 'colors' => $woo_colors );
	}

	public static function update_woo_colors( array $input ): array {
		if ( empty( $input['colors'] ) || ! is_array( $input['colors'] ) ) { return array( 'error' => 'colors must be an object' ); }
		return array( 'colors' => self::merge_option( 'generate_colors_settings', $input['colors'] ), 'updated' => true );
	}

	public static function reset_woo_settings( array $input ): array {
		return array( 'settings' => self::reset_option( 'generate_woocommerce_settings' ), 'reset' => true );
	}

	// ─── Utility ───────────────────────────────────────────────

	public static function get_option_ability( array $input ): array {
		if ( empty( $input['key'] ) ) { return array( 'error' => 'key is required' ); }
		if ( ! in_array( $input['key'], self::OPTION_KEYS, true ) ) { return array( 'error' => 'Unknown GP option key' ); }
		return array( 'key' => $input['key'], 'value' => get_option( $input['key'], array() ) );
	}

	public static function update_option_ability( array $input ): array {
		if ( empty( $input['key'] ) || empty( $input['value'] ) ) { return array( 'error' => 'key and value are required' ); }
		if ( ! in_array( $input['key'], self::OPTION_KEYS, true ) ) { return array( 'error' => 'Unknown GP option key' ); }
		if ( ! is_array( $input['value'] ) ) { return array( 'error' => 'value must be an object' ); }
		return array( 'key' => $input['key'], 'value' => self::merge_option( $input['key'], $input['value'] ), 'updated' => true );
	}

	public static function list_option_keys( array $input ): array {
		return array( 'keys' => self::OPTION_KEYS );
	}

	public static function regenerate_css( array $input ): array {
		delete_option( 'generate_dynamic_css_output' );
		delete_option( 'generate_dynamic_css_cached_version' );
		return array( 'regenerated' => true );
	}

	// ─── Upsert Block Element (idempotent) ────────────────────

	public static function upsert_block_element( array $input ): array {
		if ( ! self::elements_cpt_exists() ) {
			return array( 'error' => 'GeneratePress Elements CPT is not registered.' );
		}

		$slug   = sanitize_title( $input['slug'] ?? '' );
		$title  = $input['title'] ?? 'Untitled Element';
		$status = isset( $input['status'] ) ? sanitize_key( $input['status'] ) : 'publish';
		if ( ! in_array( $status, array( 'publish', 'draft' ), true ) ) { $status = 'publish'; }

		// Find existing element by slug.
		$existing = get_page_by_path( $slug, OBJECT, 'gp_elements' );

		$postarr = array(
			'post_title'   => $title,
			'post_content' => $input['content'] ?? '',
			'post_type'    => 'gp_elements',
			'post_status'  => $status,
		);

		if ( $existing ) {
			$postarr['ID'] = $existing->ID;
			$post_id = wp_update_post( $postarr, true );
			$action = 'updated';
		} else {
			$postarr['post_name'] = $slug;
			$post_id = wp_insert_post( $postarr, true );
			$action = 'created';
		}

		if ( is_wp_error( $post_id ) ) {
			return array( 'error' => $post_id->get_error_message() );
		}

		// Set element type meta.
		$block_type = sanitize_key( $input['block_type'] ?? 'hook' );
		update_post_meta( $post_id, '_generate_element_type', $block_type );

		// Set hook meta for hook/block types.
		if ( in_array( $block_type, array( 'hook', 'block' ), true ) && ! empty( $input['hook'] ) ) {
			update_post_meta( $post_id, '_generate_hook', $input['hook'] );
		}
		if ( isset( $input['priority'] ) ) {
			update_post_meta( $post_id, '_generate_hook_priority', (int) $input['priority'] );
		}

		// Set display conditions (idempotent replacement).
		if ( isset( $input['display_conditions'] ) && is_array( $input['display_conditions'] ) ) {
			update_post_meta( $post_id, '_generate_element_display_conditions', $input['display_conditions'] );
		}
		if ( isset( $input['exclude_conditions'] ) && is_array( $input['exclude_conditions'] ) ) {
			update_post_meta( $post_id, '_generate_element_exclude_conditions', $input['exclude_conditions'] );
		}
		if ( isset( $input['user_conditions'] ) && is_array( $input['user_conditions'] ) ) {
			update_post_meta( $post_id, '_generate_element_user_conditions', $input['user_conditions'] );
		}

		// Read-back verification.
		$verify_type = get_post_meta( $post_id, '_generate_element_type', true );
		$verify_slug = get_post_field( 'post_name', $post_id );

		return array(
			'id'                 => $post_id,
			'action'             => $action,
			'block_type'         => $block_type,
			'slug'               => $verify_slug,
			'display_conditions' => $input['display_conditions'] ?? array(),
			'verified'           => array(
				'type' => $verify_type === $block_type,
				'slug' => $verify_slug === $slug,
			),
			'message'            => "Block Element {$action} successfully.",
		);
	}

	// ─── GenerateBlocks ────────────────────────────────────────

	public static function gb_get_global_styles( array $input ): array {
		return array( 'styles' => get_option( 'generateblocks_global_styles', array() ) );
	}

	public static function gb_update_global_styles( array $input ): array {
		if ( empty( $input['styles'] ) || ! is_array( $input['styles'] ) ) { return array( 'error' => 'styles must be an object' ); }
		return array( 'styles' => self::merge_option( 'generateblocks_global_styles', $input['styles'] ), 'updated' => true );
	}

	public static function gb_get_options( array $input ): array {
		return array( 'options' => get_option( 'generateblocks_options', array() ) );
	}

	public static function gb_update_options( array $input ): array {
		if ( empty( $input['options'] ) || ! is_array( $input['options'] ) ) { return array( 'error' => 'options must be an object' ); }
		return array( 'options' => self::merge_option( 'generateblocks_options', $input['options'] ), 'updated' => true );
	}

	public static function gb_list_control_surface( array $input ): array {
		// GenerateBlocks control surfaces are its settings sections.
		$surfaces = array(
			'global-styles' => 'Global Styles',
			'global-defaults' => 'Global Defaults',
			'settings' => 'Settings',
			'pattern-library' => 'Pattern Library',
		);
		return array( 'surfaces' => $surfaces, 'count' => count( $surfaces ) );
	}

	public static function gb_list_pattern_libraries( array $input ): array {
		$libraries = get_option( 'generateblocks_pattern_libraries', array() );
		if ( ! is_array( $libraries ) ) { $libraries = array(); }
		return array( 'libraries' => $libraries, 'count' => count( $libraries ) );
	}

	public static function gb_search_pattern_library( array $input ): array {
		$query = $input['query'] ?? '';
		$category = $input['category'] ?? '';
		$libraries = get_option( 'generateblocks_pattern_libraries', array() );
		if ( ! is_array( $libraries ) ) { $libraries = array(); }

		$results = array();
		foreach ( $libraries as $lib ) {
			if ( ! is_array( $lib ) ) { continue; }
			$name = $lib['name'] ?? '';
			if ( '' !== $category && ( $lib['category'] ?? '' ) !== $category ) { continue; }
			if ( '' !== $query && stripos( $name, $query ) === false ) { continue; }
			$results[] = $lib;
		}
		return array( 'results' => $results, 'count' => count( $results ) );
	}

	public static function gb_clear_cache( array $input ): array {
		delete_option( 'generateblocks_dynamic_css_posts' );
		delete_option( 'generateblocks_dynamic_css_time' );
		return array( 'cleared' => true );
	}

	// ─── Custom CSS ───────────────────────────────────────────

	public static function get_custom_css( array $input ): array {
		return array( 'css' => get_option( 'generate_custom_css', '' ) );
	}

	public static function update_custom_css( array $input ): array {
		$css = $input['css'] ?? '';
		update_option( 'generate_custom_css', $css );
		$verify = get_option( 'generate_custom_css', '' );
		return array( 'updated' => true, 'verified' => $verify === $css, 'length' => strlen( $verify ) );
	}

	public static function patch_custom_css( array $input ): array {
		$css = $input['css'] ?? '';
		$existing = get_option( 'generate_custom_css', '' );
		$merged = $existing . "\n" . $css;
		update_option( 'generate_custom_css', $merged );
		$verify = get_option( 'generate_custom_css', '' );
		return array( 'updated' => true, 'verified' => $verify === $merged, 'length' => strlen( $verify ) );
	}

	public static function clear_custom_css( array $input ): array {
		delete_option( 'generate_custom_css' );
		$verify = get_option( 'generate_custom_css', '' );
		return array( 'cleared' => true, 'verified' => '' === $verify );
	}

	// ─── Audit ─────────────────────────────────────────────────

	public static function audit_duplicate_headlines( array $input ): array {
		$post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : 'page';
		if ( ! post_type_exists( $post_type ) ) { return array( 'error' => "Post type {$post_type} not found." ); }
		$status = isset( $input['status'] ) ? sanitize_key( $input['status'] ) : 'publish';
		$limit = isset( $input['limit'] ) ? max( 1, min( 500, (int) $input['limit'] ) ) : 100;
		$fix = ! empty( $input['fix'] );

		$q = new WP_Query( array(
			'post_type' => $post_type,
			'post_status' => $status,
			'posts_per_page' => $limit,
			'orderby' => 'modified',
			'order' => 'DESC',
			'no_found_rows' => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		) );

		$candidates = array();
		$fixed = 0;
		foreach ( $q->posts as $post ) {
			$has_h1 = preg_match( '/<h1[\s>]/i', $post->post_content );
			$gp_headline_disabled = get_post_meta( $post->ID, '_generate-disable-headline', true );
			if ( $has_h1 && empty( $gp_headline_disabled ) ) {
				$candidates[] = array( 'id' => $post->ID, 'title' => $post->post_title );
				if ( $fix ) {
					update_post_meta( $post->ID, '_generate-disable-headline', '1' );
					$fixed++;
				}
			}
		}
		return array(
			'checked' => count( $q->posts ),
			'found' => count( $candidates ),
			'fixed' => $fixed,
			'candidates' => $candidates,
		);
	}

	public static function audit_page_layout_meta( array $input ): array {
		$post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : 'page';
		if ( ! post_type_exists( $post_type ) ) { return array( 'error' => "Post type {$post_type} not found." ); }
		$status = isset( $input['status'] ) ? sanitize_key( $input['status'] ) : 'publish';
		$limit = isset( $input['limit'] ) ? max( 1, min( 500, (int) $input['limit'] ) ) : 100;

		$q = new WP_Query( array(
			'post_type' => $post_type,
			'post_status' => $status,
			'posts_per_page' => $limit,
			'no_found_rows' => true,
			'update_post_term_cache' => false,
		) );

		$layout_keys = array(
			'_generate_sidebar_layout', '_generate_content_area',
			'_generate_footer_layout', '_generate_header_layout',
			'_generate_disable_title', '_generate_disable_elements',
		);

		$report = array();
		foreach ( $q->posts as $post ) {
			$meta = array();
			foreach ( $layout_keys as $key ) {
				$val = get_post_meta( $post->ID, $key, true );
				if ( ! empty( $val ) ) { $meta[ $key ] = $val; }
			}
			if ( ! empty( $meta ) ) {
				$report[] = array( 'id' => $post->ID, 'title' => $post->post_title, 'meta' => $meta );
			}
		}
		return array( 'checked' => count( $q->posts ), 'found' => count( $report ), 'report' => $report );
	}

	public static function audit_featured_image_sizes( array $input ): array {
		$post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : 'post';
		if ( ! post_type_exists( $post_type ) ) { return array( 'error' => "Post type {$post_type} not found." ); }
		$status = isset( $input['status'] ) ? sanitize_key( $input['status'] ) : 'publish';
		$limit = isset( $input['limit'] ) ? max( 1, min( 500, (int) $input['limit'] ) ) : 100;

		$q = new WP_Query( array(
			'post_type' => $post_type,
			'post_status' => $status,
			'posts_per_page' => $limit,
			'no_found_rows' => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		) );

		$missing = array();
		$undersized = array();
		foreach ( $q->posts as $post ) {
			$thumb_id = get_post_thumbnail_id( $post->ID );
			if ( ! $thumb_id ) {
				$missing[] = array( 'id' => $post->ID, 'title' => $post->post_title );
				continue;
			}
			$attachment = get_post( $thumb_id );
			if ( ! $attachment ) { continue; }
			$meta = wp_get_attachment_metadata( $thumb_id );
			$width = $meta['width'] ?? 0;
			$height = $meta['height'] ?? 0;
			if ( $width < 1200 || $height < 630 ) {
				$undersized[] = array(
					'id' => $post->ID,
					'title' => $post->post_title,
					'thumb_id' => $thumb_id,
					'width' => $width,
					'height' => $height,
				);
			}
		}
		return array(
			'checked' => count( $q->posts ),
			'missing_count' => count( $missing ),
			'undersized_count' => count( $undersized ),
			'missing' => $missing,
			'undersized' => $undersized,
		);
	}

	// ─── Theme Mods + Setting Discovery ────────────────────────

	public static function get_theme_mods( array $input ): array {
		$mods = get_theme_mods();
		return array( 'mods' => is_array( $mods ) ? $mods : array(), 'count' => count( $mods ) );
	}

	public static function update_theme_mods( array $input ): array {
		if ( empty( $input['mods'] ) || ! is_array( $input['mods'] ) ) { return array( 'error' => 'mods must be an object' ); }
		$updated = array();
		foreach ( $input['mods'] as $key => $value ) {
			$key = sanitize_key( $key );
			if ( '' === $key ) { continue; }
			set_theme_mod( $key, $value );
			$updated[] = $key;
		}
		return array( 'updated' => $updated, 'count' => count( $updated ) );
	}

	public static function list_setting_keys( array $input ): array {
		$keys = array();
		foreach ( self::OPTION_KEYS as $option ) {
			$settings = get_option( $option, array() );
			if ( is_array( $settings ) ) {
				foreach ( array_keys( $settings ) as $key ) {
					$keys[ $option ][] = $key;
				}
			}
		}
		return array( 'keys' => $keys );
	}

	public static function list_control_surface( array $input ): array {
		$surfaces = array(
			'general' => array( 'label' => 'General Settings', 'option' => 'generate_settings' ),
			'colors' => array( 'label' => 'Colors', 'option' => 'generate_colors_settings' ),
			'typography' => array( 'label' => 'Typography', 'option' => 'generate_typography_settings' ),
			'spacing' => array( 'label' => 'Spacing', 'option' => 'generate_spacing_settings' ),
			'blog' => array( 'label' => 'Blog', 'option' => 'generate_blog_settings' ),
			'menu-plus' => array( 'label' => 'Menu Plus', 'option' => 'generate_menu_plus_settings' ),
			'secondary-nav' => array( 'label' => 'Secondary Navigation', 'option' => 'generate_secondary_nav_settings' ),
			'woocommerce' => array( 'label' => 'WooCommerce', 'option' => 'generate_woocommerce_settings' ),
			'elements' => array( 'label' => 'Elements', 'option' => null ),
			'sites' => array( 'label' => 'Site Library', 'option' => 'generatepress_sites' ),
		);
		return array( 'surfaces' => $surfaces, 'count' => count( $surfaces ) );
	}

	public static function list_module_settings( array $input ): array {
		$module = sanitize_key( $input['module'] ?? '' );
		if ( '' === $module ) { return array( 'error' => 'module is required' ); }

		$module_map = array(
			'colors' => 'generate_colors_settings',
			'typography' => 'generate_typography_settings',
			'spacing' => 'generate_spacing_settings',
			'blog' => 'generate_blog_settings',
			'menu-plus' => 'generate_menu_plus_settings',
			'secondary-nav' => 'generate_secondary_nav_settings',
			'woocommerce' => 'generate_woocommerce_settings',
		);

		if ( ! isset( $module_map[ $module ] ) ) {
			return array( 'error' => "Unknown module: {$module}" );
		}

		$option = $module_map[ $module ];
		$settings = get_option( $option, array() );
		return array(
			'module' => $module,
			'option' => $option,
			'settings' => is_array( $settings ) ? $settings : array(),
			'count' => is_array( $settings ) ? count( $settings ) : 0,
		);
	}
}
