<?php
/**
 * GeneratePress provider for MPC-ClearVibe-WP.
 *
 * Exposes GeneratePress free theme and GP Premium functionality as
 * WordPress Abilities API abilities. Ability callbacks live in domain
 * classes: MPC_ClearVibe_WP_Gp_Settings, MPC_ClearVibe_WP_Gp_Elements,
 * MPC_ClearVibe_WP_Gp_Tools.
 *
 * @package MPC_ClearVibe_WP_For_GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GeneratePress abilities provider.
 */
class MPC_ClearVibe_WP_For_GeneratePress extends MPC_ClearVibe_WP_Addon_Provider {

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
	 * Add-on specific hooks: keep all categories off by default and mark
	 * PHP-executing and settings-overwriting abilities as dangerous.
	 */
	protected static function register_hooks(): void {
		add_filter( 'mpc_clearvibe_wp_default_disabled_categories', array( __CLASS__, 'disable_by_default' ) );
		add_filter( 'mpc_clearvibe_wp_dangerous_abilities', array( __CLASS__, 'register_dangerous_abilities' ) );
	}

	/**
	 * Plugin text domain.
	 */
	protected static function text_domain(): string {
		return 'mpc-clearvibe-wp-for-generatepress';
	}

	/**
	 * GP abilities default to theme-level capability.
	 */
	protected static function default_cap(): string {
		return 'edit_theme_options';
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
	protected static function backup_gp_settings(): int {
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
	 * Prefix for ability names.
	 */
	protected static function prefix(): string {
		return 'mpc-clearvibe-wp/gp-';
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
	 * Register all abilities (delegates to domain classes).
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; }
		MPC_ClearVibe_WP_Gp_Settings::register();
		MPC_ClearVibe_WP_Gp_Elements::register();
		MPC_ClearVibe_WP_Gp_Tools::register();
	}
}
