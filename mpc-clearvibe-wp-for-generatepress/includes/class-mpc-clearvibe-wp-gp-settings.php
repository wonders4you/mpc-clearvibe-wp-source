<?php
/**
 * GeneratePress settings abilities.
 *
 * @package MPC_ClearVibe_WP_For_GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GeneratePress theme settings, module options, and Custom CSS abilities.
 */
class MPC_ClearVibe_WP_Gp_Settings extends MPC_ClearVibe_WP_For_GeneratePress {

	/**
	 * Register abilities in this domain.
	 */
	public static function register(): void {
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
		// ─── Custom CSS (4) ────────────────────────────────────
		self::reg( $p . 'get-custom-css', 'Get GP custom CSS', 'Returns GeneratePress custom CSS.', self::CATEGORY_CUSTOM_CSS, array(), array( __CLASS__, 'get_custom_css' ) );
		self::reg( $p . 'update-custom-css', 'Update GP custom CSS', 'Replaces GeneratePress custom CSS entirely.', self::CATEGORY_CUSTOM_CSS, array( 'css' => array( 'type' => 'string', 'format' => 'textarea', 'required' => true ) ), array( __CLASS__, 'update_custom_css' ) );
		self::reg( $p . 'patch-custom-css', 'Patch GP custom CSS', 'Appends CSS to GeneratePress custom CSS.', self::CATEGORY_CUSTOM_CSS, array( 'css' => array( 'type' => 'string', 'format' => 'textarea', 'required' => true ) ), array( __CLASS__, 'patch_custom_css' ) );
		self::reg( $p . 'clear-custom-css', 'Clear GP custom CSS', 'Removes all GeneratePress custom CSS.', self::CATEGORY_CUSTOM_CSS, array(), array( __CLASS__, 'clear_custom_css' ) );
		// ─── Theme Mods + Setting Discovery (5) ────────────────
		self::reg( $p . 'get-theme-mods', 'Get GP theme mods', 'Returns all GeneratePress theme modifications.', self::CATEGORY_THEME_MODS, array(), array( __CLASS__, 'get_theme_mods' ) );
		self::reg( $p . 'update-theme-mods', 'Update GP theme mods', 'Updates GeneratePress theme modifications (partial merge).', self::CATEGORY_THEME_MODS, array( 'mods' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_theme_mods' ) );
		self::reg( $p . 'list-setting-keys', 'List GP setting keys', 'Lists all known GeneratePress setting keys from all modules.', self::CATEGORY_THEME_MODS, array(), array( __CLASS__, 'list_setting_keys' ) );
		self::reg( $p . 'list-control-surface', 'List GP control surface', 'Lists available GeneratePress control surfaces (modules and their settings pages).', self::CATEGORY_THEME_MODS, array(), array( __CLASS__, 'list_control_surface' ) );
		self::reg( $p . 'list-module-settings', 'List GP module settings', 'Lists all settings for a specific GP Premium module.', self::CATEGORY_THEME_MODS, array( 'module' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'list_module_settings' ) );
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
