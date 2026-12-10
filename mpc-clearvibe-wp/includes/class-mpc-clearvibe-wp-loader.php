<?php
/**
 * Abilities loader
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loader for all abilities.
 */
class MPC_ClearVibe_WP_Loader {

	/**
	 * Group definitions.
	 *
	 * @var array<string, array{label: string, description: string}>
	 */
	private static array $categories = array(
		'my'      => array(
			'label'       => 'My',
			'description' => 'Custom example abilities.',
		),
		'content' => array(
			'label'       => 'Content',
			'description' => 'Manage posts, pages, categories, tags, media, and revisions.',
		),
		'site'    => array(
			'label'       => 'Site',
			'description' => 'Site, user, and environment information.',
		),
		'meta'    => array(
			'label'       => 'Meta',
			'description' => 'Post meta management.',
		),
		'media'   => array(
			'label'       => 'Media',
			'description' => 'Media attachment meta management.',
		),
		'users'   => array(
			'label'       => 'Users',
			'description' => 'User management and application passwords.',
		),
		'comments' => array(
			'label'       => 'Comments',
			'description' => 'Comment management.',
		),
		'plugins' => array(
			'label'       => 'Plugins',
			'description' => 'Plugin management.',
		),
		'menus'   => array(
			'label'       => 'Menus',
			'description' => 'Navigation menu management.',
		),
		'widgets' => array(
			'label'       => 'Widgets',
			'description' => 'Sidebar and widget information.',
		),
		'options' => array(
			'label'       => 'Options',
			'description' => 'WordPress options management.',
		),
		'system'  => array(
			'label'       => 'System',
			'description' => 'System utilities, transients, debug log, and timings.',
		),
		'taxonomy'  => array(
			'label'       => 'Taxonomy',
			'description' => 'Taxonomy utilities.',
		),
		'themes'    => array(
			'label'       => 'Themes',
			'description' => 'Theme management and customizer.',
		),
		'multisite' => array(
			'label'       => 'Multisite',
			'description' => 'Multisite network management.',
		),
		'tools'     => array(
			'label'       => 'Tools',
			'description' => 'Export, site health, email, GDPR, and audit log tools.',
		),
		'resources' => array(
			'label'       => 'Resources',
			'description' => 'MCP read-only resources.',
		),
		'prompts'   => array(
			'label'       => 'Prompts',
			'description' => 'MCP prompt templates.',
		),
		'blocks'    => array(
			'label'       => 'Blocks',
			'description' => 'Gutenberg block editor: patterns, templates, template parts, reusable blocks, and global styles.',
		),
		'snippets'  => array(
			'label'       => 'Snippets',
			'description' => 'WPCode snippet management (create, update, activate, deactivate, delete). Requires the WPCode plugin.',
		),
	);

	/**
	 * Classes that provide abilities.
	 *
	 * @var array<class-string>
	 */
	public static array $groups = array(
		'MPC_ClearVibe_WP_Hello',
		'MPC_ClearVibe_WP_Content',
		'MPC_ClearVibe_WP_Site',
		'MPC_ClearVibe_WP_Meta',
		'MPC_ClearVibe_WP_Media',
		'MPC_ClearVibe_WP_Users',
		'MPC_ClearVibe_WP_Comments',
		'MPC_ClearVibe_WP_Plugins',
		'MPC_ClearVibe_WP_Menus',
		'MPC_ClearVibe_WP_Widgets',
		'MPC_ClearVibe_WP_Options',
		'MPC_ClearVibe_WP_System',
		'MPC_ClearVibe_WP_Taxonomy',
		'MPC_ClearVibe_WP_Themes',
		'MPC_ClearVibe_WP_Multisite',
		'MPC_ClearVibe_WP_Tools',
		'MPC_ClearVibe_WP_Resources',
		'MPC_ClearVibe_WP_Prompts',
		'MPC_ClearVibe_WP_Blocks',
		'MPC_ClearVibe_WP_Snippets',
		'MPC_ClearVibe_WP_Jobs',
	);

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		self::seed_disabled_categories();
		add_action( 'application_password_did_authenticate', array( 'MPC_ClearVibe_WP_Security', 'capture_application_password' ), 10, 2 );
		add_filter( 'rest_authentication_errors', array( 'MPC_ClearVibe_WP_Security', 'gate_scoped_app_password_rest' ) );
		add_filter( 'authenticate', array( 'MPC_ClearVibe_WP_Security', 'gate_scoped_app_password_xmlrpc' ), 100 );
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Persist the safety defaults once, when the option has never been saved.
	 *
	 * @return void
	 */
	public static function seed_disabled_categories(): void {
		if ( false !== get_option( 'simple_press_mpc_disabled_categories', false ) ) {
			return;
		}

		add_option(
			'simple_press_mpc_disabled_categories',
			MPC_ClearVibe_WP_Security::default_disabled_categories()
		);
	}

	/**
	 * Register all categories.
	 *
	 * @return void
	 */
	public static function register_categories(): void {
		if ( ! class_exists( 'WP_Ability_Categories_Registry' ) ) {
			return;
		}

		// Register directly on the registry rather than through
		// wp_register_ability_category(): that wrapper refuses to run outside
		// the wp_abilities_api_categories_init action, and the action may have
		// fired before this plugin's hooks were attached.
		$registry = \WP_Ability_Categories_Registry::get_instance();
		if ( null === $registry ) {
			return;
		}

		// Register ALL categories, including disabled ones. Disabled
		// categories still need to exist in the API so that their abilities
		// can be registered with a blocking execute callback that tells
		// the AI client how to enable them.
		foreach ( self::get_categories() as $slug => $args ) {
			if ( $registry->is_registered( $slug ) ) {
				continue;
			}

			$registry->register(
				$slug,
				array(
					'label'       => $args['label'],
					'description' => $args['description'],
				)
			);
		}
	}

	/**
	 * Register all abilities.
	 *
	 * @return void
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		// Ensure categories exist even when wp_abilities_api_categories_init
		// has not fired yet (e.g. tests or early wp_get_ability calls).
		// register_categories() is idempotent — it skips registered slugs.
		self::register_categories();

		$disabled_abilities  = self::get_disabled_abilities();
		$disabled_categories = self::get_disabled_categories();

		foreach ( self::get_groups() as $class ) {
			if ( ! class_exists( $class ) ) {
				continue;
			}

			$method = array( $class, 'get_abilities' );
			if ( ! is_callable( $method ) ) {
				continue;
			}

			$abilities = call_user_func( $method );
			foreach ( $abilities as $name => $ability ) {
				if ( function_exists( 'wp_has_ability' ) && wp_has_ability( $name ) ) {
					continue;
				}

				$category = $ability['category'] ?? '';

				// Check if the ability or its category is disabled.
				$ability_disabled  = in_array( $name, $disabled_abilities, true );
				$category_disabled = in_array( $category, $disabled_categories, true );

				if ( $ability_disabled || $category_disabled ) {
					// Keep the original permission_callback so capability
					// checks still run. Only execute is replaced: authorized
					// callers get a structured "enable in ClearVibe AI panel"
					// error instead of the action. Input schema is flattened
					// so required fields do not hide that message behind
					// ability_invalid_input.
					$ability['execute_callback'] = self::make_disabled_execute_callback( $name, $category, $ability_disabled, $category_disabled );
					$ability['input_schema']     = self::disabled_ability_input_schema();
					wp_register_ability( $name, $ability );
					continue;
				}

				// Enforce plugin/theme code-write gate.
				if ( class_exists( 'MPC_ClearVibe_WP_Security' ) && MPC_ClearVibe_WP_Security::is_code_write_ability( $name ) ) {
					$ability = self::add_code_write_gate_to_ability( $name, $ability );
				}

				// Allow detached (background) execution for long-running abilities.
				if ( class_exists( 'MPC_ClearVibe_WP_Jobs' ) && MPC_ClearVibe_WP_Jobs::supports_async( $name ) ) {
					$ability = self::add_async_to_ability( $name, $ability );
				}

				// Enforce explicit confirmation for dangerous abilities. Applied
				// last so its execute-level approval gate wraps the async and
				// code-write wrappers: an op id must be verified before a job is
				// enqueued.
				if ( class_exists( 'MPC_ClearVibe_WP_Security' ) && MPC_ClearVibe_WP_Security::is_dangerous_ability( $name ) ) {
					$ability = self::add_confirmation_to_ability( $name, $ability );
				}

				// Auto-sanitize input and add annotations for add-on providers.
				// Only applies to add-on ability prefixes (gp-, acf-, elem-, for-woo-),
				// not core providers which handle their own sanitization.
				if ( class_exists( 'MPC_ClearVibe_WP_Addon_Security' ) && self::is_addon_ability( $name ) ) {
					$ability = self::add_addon_security( $name, $ability );
				}

				// Wrap execute callback with ability-level timing capture.
				if ( class_exists( 'MPC_ClearVibe_WP_Observability' ) && isset( $ability['execute_callback'] ) && is_callable( $ability['execute_callback'] ) ) {
					$ability['execute_callback'] = MPC_ClearVibe_WP_Observability::wrap_ability_timing_callback( $name, $ability['execute_callback'] );
				}

				$ability = self::normalize_ability_args( $ability );
				wp_register_ability( $name, $ability );
			}
		}
	}

	/**
	 * Copy MCP annotations/URI to the top-level meta WP 6.9 reads, and
	 * fill missing schema `type` keys so output validation does not notice.
	 *
	 * @param array<string, mixed> $ability Ability args.
	 * @return array<string, mixed>
	 */
	public static function normalize_ability_args( array $ability ): array {
		if ( ! isset( $ability['meta'] ) || ! is_array( $ability['meta'] ) ) {
			$ability['meta'] = array();
		}

		// The MCP adapter gates exposure on meta.mcp.public — without it an
		// ability registers but every call fails with "not exposed via MCP".
		if ( ! isset( $ability['meta']['mcp'] ) || ! is_array( $ability['meta']['mcp'] ) ) {
			$ability['meta']['mcp'] = array();
		}
		if ( ! isset( $ability['meta']['mcp']['public'] ) ) {
			$ability['meta']['mcp']['public'] = true;
		}
		if ( empty( $ability['meta']['mcp']['type'] ) ) {
			$ability['meta']['mcp']['type'] = 'tool';
		}

		$mcp = $ability['meta']['mcp'] ?? array();
		if ( is_array( $mcp ) ) {
			if ( ! empty( $mcp['uri'] ) && empty( $ability['meta']['uri'] ) ) {
				$ability['meta']['uri'] = $mcp['uri'];
			}
			$mcp_ann = $mcp['annotations'] ?? array();
			$top     = isset( $ability['meta']['annotations'] ) && is_array( $ability['meta']['annotations'] )
				? $ability['meta']['annotations']
				: array();
			foreach ( array( 'readonly', 'destructive', 'idempotent' ) as $key ) {
				if ( array_key_exists( $key, $mcp_ann ) && ! isset( $top[ $key ] ) ) {
					$top[ $key ] = (bool) $mcp_ann[ $key ];
				}
			}
			if ( $top ) {
				$ability['meta']['annotations'] = $top;
			}
		}

		if ( isset( $ability['input_schema'] ) && is_array( $ability['input_schema'] ) ) {
			$ability['input_schema'] = self::ensure_schema_types( $ability['input_schema'] );
		}
		if ( isset( $ability['output_schema'] ) && is_array( $ability['output_schema'] ) ) {
			$ability['output_schema'] = self::ensure_schema_types( $ability['output_schema'] );
		}

		return $ability;
	}

	/**
	 * WP 6.9 output validation requires every schema property to have `type`.
	 *
	 * @param array<string, mixed> $schema JSON schema fragment.
	 * @return array<string, mixed>
	 */
	private static function ensure_schema_types( array $schema ): array {
		if ( isset( $schema['properties'] ) && is_array( $schema['properties'] ) ) {
			foreach ( $schema['properties'] as $key => $prop ) {
				if ( ! is_array( $prop ) ) {
					continue;
				}
				if ( ! isset( $prop['type'] ) ) {
					$schema['properties'][ $key ]['type'] = array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' );
				}
				$schema['properties'][ $key ] = self::ensure_schema_types( $schema['properties'][ $key ] );
			}
		}

		if ( isset( $schema['items'] ) && is_array( $schema['items'] ) ) {
			$schema['items'] = self::ensure_schema_types( $schema['items'] );
		}

		return $schema;
	}

	/**
	 * Permissive input schema for disabled abilities.
	 *
	 * The Abilities API validates input before execute. Keeping the original
	 * required fields would return ability_invalid_input instead of the
	 * "enable in ClearVibe AI panel" message. Null/array are accepted
	 * because MCP Adapter 0.4.x may send those instead of {}.
	 *
	 * @return array<string, mixed>
	 */
	public static function disabled_ability_input_schema(): array {
		return array(
			'type'                 => array( 'object', 'array', 'null' ),
			'additionalProperties' => true,
		);
	}

	/**
	 * Build an execute callback that returns a helpful error explaining
	 * the ability is disabled and how to enable it.
	 *
	 * @param string $name             Ability name.
	 * @param string $category         Category slug.
	 * @param bool   $ability_disabled  Whether the individual ability is disabled.
	 * @param bool   $category_disabled Whether the category is disabled.
	 * @return callable
	 */
	public static function make_disabled_execute_callback( string $name, string $category, bool $ability_disabled, bool $category_disabled ): callable {
		return static function () use ( $name, $category, $ability_disabled, $category_disabled ) {
			$category_defs = MPC_ClearVibe_WP_Loader::get_categories();
			$category_label = $category_defs[ $category ]['label'] ?? ucwords( str_replace( '-', ' ', $category ) );

			if ( $category_disabled ) {
				$message = sprintf(
					/* translators: 1: ability name, 2: category label */
					__( 'The ability "%1$s" is disabled because its category "%2$s" is turned off. Enable the "%2$s" category in the ClearVibe AI admin panel (Settings → ClearVibe AI) to use this ability.', 'mpc-clearvibe-wp' ),
					$name,
					$category_label
				);
			} else {
				$message = sprintf(
					/* translators: 1: ability name */
					__( 'The ability "%1$s" is disabled. Enable it in the ClearVibe AI admin panel (Settings → ClearVibe AI) to use it.', 'mpc-clearvibe-wp' ),
					$name
				);
			}

			return MPC_ClearVibe_WP_Security::error(
				'mpc_clearvibe_wp_ability_disabled',
				$message,
				'security_gate',
				false,
				403
			);
		};
	}

	/**
	 * Get disabled abilities from admin settings.
	 *
	 * @return array<int, string>
	 */
	public static function get_disabled_abilities(): array {
		return get_option( 'simple_press_mpc_disabled_abilities', array() );
	}

	/**
	 * Get disabled categories from admin settings.
	 *
	 * @return array<int, string>
	 */
	public static function get_disabled_categories(): array {
		$default = MPC_ClearVibe_WP_Security::default_disabled_categories();
		$stored  = get_option( 'simple_press_mpc_disabled_categories', $default );

		return is_array( $stored ) ? array_values( $stored ) : $default;
	}

	/**
	 * Ability categories, including those added by add-on plugins.
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	public static function get_categories(): array {
		$categories = self::$categories;
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_categories', $categories );
			if ( is_array( $filtered ) ) {
				$categories = $filtered;
			}
		}

		return $categories;
	}

	/**
	 * Ability provider classes, including those added by add-on plugins.
	 *
	 * @return array<int, class-string>
	 */
	public static function get_groups(): array {
		$groups = self::$groups;
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_provider_groups', $groups );
			if ( is_array( $filtered ) ) {
				$groups = array_values( array_unique( $filtered ) );
			}
		}

		return $groups;
	}

	/**
	 * Optional warning text shown on the settings page per category.
	 *
	 * @return array<string, string> Map of category slug => warning.
	 */
	public static function get_category_warnings(): array {
		$warnings = array();
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_category_warnings', $warnings );
			if ( is_array( $filtered ) ) {
				$warnings = $filtered;
			}
		}

		return $warnings;
	}

	/**
	 * Create a permission callback that checks a single capability.
	 *
	 * @param string $cap Capability name.
	 * @return callable
	 */
	public static function require_cap( string $cap ): callable {
		return function ( $input = null ) use ( $cap ) {
			return current_user_can( $cap );
		};
	}

	/**
	 * Create a permission callback that checks a capability for a specific object.
	 *
	 * @param string $cap   Base capability, e.g. 'edit_post'.
	 * @param string $id_key Input key that holds the object ID.
	 * @return callable
	 */
	public static function require_object_cap( string $cap, string $id_key ): callable {
		return function ( $input = null ) use ( $cap, $id_key ) {
			$input = is_array( $input ) ? $input : array();
			$id    = isset( $input[ $id_key ] ) ? (int) $input[ $id_key ] : 0;
			if ( $id <= 0 ) {
				return false;
			}
			return current_user_can( $cap, $id );
		};
	}

	/**
	 * Add explicit confirmation requirements to a dangerous ability.
	 *
	 * @param string $ability_name Ability name.
	 * @param array  $ability      Ability definition.
	 * @return array
	 */
	public static function add_confirmation_to_ability( string $ability_name, array $ability ): array {
		if ( ! isset( $ability['input_schema'] ) || ! is_array( $ability['input_schema'] ) ) {
			$ability['input_schema'] = array(
				'type'       => 'object',
				'properties' => array(),
				'required'   => array(),
			);
		}

		// Providers may legitimately set `properties` to an empty stdClass
		// (valid JSON Schema for "no props"); array_merge would TypeError on it.
		$ability['input_schema']['properties'] = array_merge(
			(array) ( $ability['input_schema']['properties'] ?? array() ),
			MPC_ClearVibe_WP_Security::confirmation_input_schema_property( $ability_name )
		);

		$has_approvals = class_exists( 'MPC_ClearVibe_WP_Approvals' );
		$previewable   = $has_approvals && MPC_ClearVibe_WP_Approvals::supports_preview( $ability_name );

		// Out-of-band approval: allow requesting an admin-approved op.
		$ability['input_schema']['properties']['request_approval'] = array(
			'type'        => 'boolean',
			'description' => __( 'Create a pending approval request instead of executing. An admin approves it in wp-admin; retry with confirm_dangerous_action set to the returned op id.', 'mpc-clearvibe-wp' ),
			'default'     => false,
		);

		// Only advertise dry_run for abilities that actually honor it —
		// otherwise a "preview" call would perform a real write.
		if ( $previewable && ! isset( $ability['input_schema']['properties']['dry_run'] ) ) {
			$ability['input_schema']['properties']['dry_run'] = array(
				'type'        => 'boolean',
				'description' => __( 'Preview what the operation would change without writing.', 'mpc-clearvibe-wp' ),
				'default'     => false,
			);
		}

		// Confirmation / approval fields are declared in `properties` above,
		// so a provider's `additionalProperties: false` still accepts them —
		// while continuing to reject genuinely unknown input fields.

		// Note: confirm_dangerous_action is NOT added to the required array.
		// The Abilities API validates the input schema before calling the
		// permission_callback. If this field were required, missing it would
		// cause schema validation to reject the input with ability_invalid_input
		// before the confirmation check in the permission_callback runs.
		// The permission_callback already verifies the token, so we leave
		// the field optional in the schema.

		$original_permission = $ability['permission_callback'] ?? null;
		$execute_callback    = $ability['execute_callback'] ?? null;
		$ability['permission_callback'] = static function ( $input = null ) use ( $ability_name, $original_permission, $execute_callback, $previewable ) {
			// Dry-run is non-destructive: no confirmation required.
			if ( $previewable && MPC_ClearVibe_WP_Approvals::is_preview_request( $ability_name, $input ) ) {
				if ( is_callable( $original_permission ) ) {
					return $original_permission( $input );
				}
				return true;
			}

			$confirmed = MPC_ClearVibe_WP_Security::require_confirmation( $ability_name, $input, $execute_callback, $previewable );
			if ( is_wp_error( $confirmed ) ) {
				return $confirmed;
			}

			if ( is_callable( $original_permission ) ) {
				return $original_permission( $input );
			}

			return true;
		};

		// Approval gate at execute level: request_approval creates an op and
		// op tokens are verified (with drift checks) here, where WP_Error
		// details reach the client — permission_callback errors are flattened
		// to a generic ability_invalid_permissions by the Abilities API.
		if ( $has_approvals && is_callable( $execute_callback ) ) {
			$ability['execute_callback'] = static function ( $input = null ) use ( $ability_name, $execute_callback, $previewable ) {
				return MPC_ClearVibe_WP_Approvals::execute_gate( $ability_name, $input, $execute_callback, $previewable );
			};
		}

		return $ability;
	}

	/**
	 * Allow detached execution for a long-running ability.
	 *
	 * Adds a run_async input flag. When set, the call is enqueued as a
	 * WP-Cron job instead of running in the request. Confirmation and
	 * capability checks still run first — the permission_callback is
	 * evaluated before the execute_callback.
	 *
	 * @param string $ability_name Ability name.
	 * @param array  $ability      Ability definition.
	 * @return array
	 */
	public static function add_async_to_ability( string $ability_name, array $ability ): array {
		if ( isset( $ability['input_schema'] ) && is_array( $ability['input_schema'] ) ) {
			$ability['input_schema']['properties']['run_async'] = array(
				'type'        => 'boolean',
				'description' => __( 'Run this operation in the background via WP-Cron and return a job_id to poll with system-job-status.', 'mpc-clearvibe-wp' ),
				'default'     => false,
			);
		}

		$original_execute = $ability['execute_callback'] ?? null;
		if ( is_callable( $original_execute ) ) {
			$ability['execute_callback'] = static function ( $input = null ) use ( $ability_name, $original_execute ) {
				if ( is_array( $input ) && ! empty( $input['run_async'] ) ) {
					return MPC_ClearVibe_WP_Jobs::enqueue( $ability_name, $input );
				}
				return call_user_func( $original_execute, $input );
			};
		}

		return $ability;
	}

	/**
	 * Add plugin/theme code-write gate to an ability.
	 *
	 * @param string $ability_name Ability name.
	 * @param array  $ability      Ability definition.
	 * @return array
	 */
	public static function add_code_write_gate_to_ability( string $ability_name, array $ability ): array {
		$original_execute = $ability['execute_callback'] ?? null;
		$ability['execute_callback'] = static function ( $input = null ) use ( $ability_name, $original_execute ) {
			$allowed = MPC_ClearVibe_WP_Security::require_code_write_enabled( $ability_name );
			if ( is_wp_error( $allowed ) ) {
				return $allowed;
			}

			if ( is_callable( $original_execute ) ) {
				return $original_execute( $input );
			}

			return array(
				'success' => false,
				'message' => __( 'No execute callback defined.', 'mpc-clearvibe-wp' ),
			);
		};

		return $ability;
	}

	/**
	 * Whether an ability name belongs to an add-on provider
	 * (as opposed to a core provider).
	 *
	 * Add-on prefixes: gp-, acf-, elem-, for-woo-, bd-.
	 *
	 * @param string $ability_name Ability name.
	 * @return bool
	 */
	public static function is_addon_ability( string $ability_name ): bool {
		$prefixes = array(
			'mpc-clearvibe-wp/gp-',
			'mpc-clearvibe-wp/acf-',
			'mpc-clearvibe-wp/elem-',
			'mpc-clearvibe-wp/for-woo-',
			'mpc-clearvibe-wp/bd-',
		);

		foreach ( $prefixes as $prefix ) {
			if ( str_starts_with( $ability_name, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Add auto-sanitization, null-input normalization, and annotations
	 * to an ability definition. This wraps the execute_callback to
	 * sanitize input based on the ability's input schema.
	 *
	 * @param string $ability_name Ability name.
	 * @param array  $ability      Ability definition.
	 * @return array
	 */
	public static function add_addon_security( string $ability_name, array $ability ): array {
		// Expose via MCP like core abilities do, then auto-add annotations.
		$ability = MPC_ClearVibe_WP_Addon_Security::ensure_mcp_meta( $ability );
		if ( empty( $ability['meta']['mcp']['annotations'] ) ) {
			$ability['meta']['mcp']['annotations'] = MPC_ClearVibe_WP_Addon_Security::annotations_for( $ability_name );
		}

		// Wrap the execute callback to normalize and sanitize input.
		$original_execute = $ability['execute_callback'] ?? null;
		$schema           = $ability['input_schema'] ?? array();

		if ( is_callable( $original_execute ) ) {
			$ability['execute_callback'] = static function ( $input = array() ) use ( $original_execute, $schema ) {
				$input = is_array( $input ) ? $input : array();
				$input = MPC_ClearVibe_WP_Addon_Security::sanitize_by_schema( $input, $schema );
				return call_user_func( $original_execute, $input );
			};
		}

		// Normalize null input for permission callback.
		$original_permission = $ability['permission_callback'] ?? null;
		if ( is_callable( $original_permission ) ) {
			$ability['permission_callback'] = static function ( $input = null ) use ( $original_permission ) {
				return call_user_func( $original_permission, is_array( $input ) ? $input : array() );
			};
		}

		return $ability;
	}
}
