<?php
/**
 * Canonical MCP adapter loading.
 *
 * Loads the shared WP\MCP\Abilities classes from the official WordPress MCP
 * Adapter before any other plugin can claim the same namespace. This prevents
 * a private bundled copy from changing the public parameter contract.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical MCP adapter loader.
 */
class MPC_ClearVibe_WP_Adapter {

	/**
	 * Loaded / unavailable state.
	 *
	 * @var bool|null
	 */
	private static ?bool $ready = null;

	/**
	 * Initialize loading as early as possible.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'load_canonical' ), 1 );
	}

	/**
	 * Load the canonical execute adapter classes.
	 *
	 * @return bool
	 */
	public static function load_canonical(): bool {
		if ( null !== self::$ready ) {
			return self::$ready;
		}

		$symbols = array(
			'WP\\MCP\\Abilities\\McpAbilityHelperTrait' => WP_PLUGIN_DIR . '/mcp-adapter/includes/Abilities/McpAbilityHelperTrait.php',
			'WP\\MCP\\Abilities\\ExecuteAbilityAbility' => WP_PLUGIN_DIR . '/mcp-adapter/includes/Abilities/ExecuteAbilityAbility.php',
		);

		foreach ( $symbols as $symbol => $file ) {
			$loaded = class_exists( $symbol, false ) || trait_exists( $symbol, false );

			if ( ! $loaded ) {
				if ( ! is_readable( $file ) ) {
					self::$ready = false;
					return self::$ready;
				}

				require_once $file;
				$loaded = class_exists( $symbol, false ) || trait_exists( $symbol, false );
			}

			if ( ! $loaded ) {
				self::$ready = false;
				return self::$ready;
			}

			$reflection = new \ReflectionClass( $symbol );
			if ( wp_normalize_path( (string) $reflection->getFileName() ) !== wp_normalize_path( $file ) ) {
				self::$ready = false;
				return self::$ready;
			}
		}

		self::$ready = true;
		return self::$ready;
	}

	/**
	 * Whether the canonical adapter is available.
	 *
	 * @return bool
	 */
	public static function is_ready(): bool {
		if ( null === self::$ready ) {
			return self::load_canonical();
		}
		return self::$ready;
	}
}
