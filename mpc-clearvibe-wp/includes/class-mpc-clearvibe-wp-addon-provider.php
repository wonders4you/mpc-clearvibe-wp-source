<?php
/**
 * Base class for add-on ability providers.
 *
 * New-style add-ons (For-ACF, For-Elementor, For-Breakdance,
 * For-GeneratePress) extend this class and only define their
 * categories, text domain, ability prefix, ability registrations,
 * and execute callbacks. The shared scaffolding — provider
 * registration, category registration, capability checks, the
 * reg() schema helper, and post-access verification — lives here.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared scaffolding for add-on providers.
 */
abstract class MPC_ClearVibe_WP_Addon_Provider {

	/**
	 * Categories exposed by the add-on.
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	abstract public static function get_categories(): array;

	/**
	 * Plugin text domain used for ability labels/descriptions.
	 *
	 * @return string
	 */
	abstract protected static function text_domain(): string;

	/**
	 * Default capability for abilities registered without an explicit one.
	 * Overridden per add-on (e.g. GeneratePress uses edit_theme_options).
	 *
	 * @return string
	 */
	protected static function default_cap(): string {
		return 'edit_posts';
	}

	/**
	 * Initialize hooks. Subclasses add extra filters via register_hooks().
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', array( static::class, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( static::class, 'register_abilities' ) );
		add_filter( 'mpc_clearvibe_wp_provider_groups', array( static::class, 'register_provider' ) );
		static::register_hooks();
	}

	/**
	 * Add-on specific hooks (warnings, disabled-by-default, dangerous list).
	 *
	 * @return void
	 */
	protected static function register_hooks(): void {}

	/**
	 * Add this class to the ClearVibe loader via filter (declarative, no
	 * side-effect mutation of MPC_ClearVibe_WP_Loader::$groups).
	 *
	 * @param array<int, class-string> $groups Provider classes.
	 * @return array<int, class-string>
	 */
	public static function register_provider( array $groups ): array {
		$groups[] = static::class;
		return $groups;
	}

	/**
	 * Register categories from get_categories().
	 *
	 * @return void
	 */
	public static function register_categories(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		foreach ( static::get_categories() as $slug => $args ) {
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
	 * Keep every category the add-on declares off until an administrator
	 * enables them. Wire via the mpc_clearvibe_wp_default_disabled_categories
	 * filter in register_hooks().
	 *
	 * @param array<int, string> $categories Disabled category slugs.
	 * @return array<int, string>
	 */
	public static function disable_by_default( array $categories ): array {
		foreach ( static::get_categories() as $slug => $_ ) {
			$categories[] = $slug;
		}
		return $categories;
	}

	/**
	 * Capability callback factory.
	 *
	 * @param string $capability Required capability.
	 * @return callable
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
	 * Register a single ability with an object input schema built from
	 * shorthand props ({key: {type, required}}).
	 *
	 * @param string   $name        Ability name (with prefix).
	 * @param string   $label       Label.
	 * @param string   $description Description.
	 * @param string   $category    Category slug.
	 * @param array    $input_props Shorthand input properties.
	 * @param callable $callback    Execute callback.
	 * @param string   $cap         Required capability (empty = default_cap()).
	 * @return void
	 */
	protected static function reg( string $name, string $label, string $description, string $category, array $input_props, callable $callback, string $cap = '' ): void {
		$schema   = array( 'type' => 'object', 'properties' => array() );
		$required = array();
		foreach ( $input_props as $key => $args ) {
			// "value"-style props may omit type — allow any scalar/array/object.
			$type = $args['type'] ?? array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' );
			$schema['properties'][ $key ] = array( 'type' => $type );
			if ( ! empty( $args['required'] ) ) {
				$required[] = $key;
			}
		}
		if ( empty( $schema['properties'] ) ) {
			$schema['properties']           = new stdClass();
			$schema['additionalProperties'] = false;
		}
		if ( ! empty( $required ) ) {
			$schema['required'] = $required;
		}

		MPC_ClearVibe_WP_Addon_Security::register_ability( $name, array(
			'label'               => __( $label, static::text_domain() ), // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.NonSingularStringLiteralDomain -- per-add-on domain resolved via late static binding.
			'description'         => __( $description, static::text_domain() ), // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.NonSingularStringLiteralDomain
			'category'            => $category,
			'permission_callback' => self::cap( '' !== $cap ? $cap : static::default_cap() ),
			'input_schema'        => $schema,
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => $callback,
		) );
	}

	/**
	 * Verify the post exists and the current user can edit it.
	 * Returns WP_Post on success, error array on failure.
	 *
	 * @param int $post_id Post ID.
	 * @return \WP_Post|array{error: string}
	 */
	protected static function check_post_access( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array( 'error' => 'Post not found.' );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return array( 'error' => 'You do not have permission to edit this post.' );
		}
		return $post;
	}
}
