<?php
/**
 * Shared security helpers for ability execution.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Security helpers.
 */
class MPC_ClearVibe_WP_Security {

	/**
	 * Categories that stay off until an administrator enables them.
	 *
	 * New installs disable plugins, system, and snippets (install code,
	 * system ops, code execution). Existing sites keep the list stored in
	 * simple_press_mpc_disabled_categories. Enabling a category in the
	 * admin is the acceptance step — calls then run without an extra
	 * confirm argument.
	 *
	 * @return array<int, string>
	 */
	public static function default_disabled_categories(): array {
		$categories = array( 'plugins', 'system', 'snippets' );
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_default_disabled_categories', $categories );
			if ( is_array( $filtered ) ) {
				$categories = array_values( array_unique( $filtered ) );
			}
		}

		return $categories;
	}

	/**
	 * Namespace prefix for all plugin abilities.
	 *
	 * @return string
	 */
	public static function ability_namespace(): string {
		return 'mpc-clearvibe-wp';
	}

	/**
	 * Ability category slugs used by this plugin.
	 *
	 * @return array<int, string>
	 */
	public static function ability_categories(): array {
		$categories = array(
			'my',
			'content',
			'site',
			'meta',
			'media',
			'users',
			'comments',
			'plugins',
			'menus',
			'widgets',
			'options',
			'system',
			'taxonomy',
			'themes',
			'multisite',
			'tools',
			'resources',
			'prompts',
			'blocks',
			'snippets',
		);
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_ability_categories', $categories );
			if ( is_array( $filtered ) ) {
				$categories = array_values( array_unique( $filtered ) );
			}
		}

		return $categories;
	}

	/**
	 * Build a namespaced ability name from a category/slug pair.
	 *
	 * @param string $name Legacy or namespaced ability name.
	 * @return string
	 */
	public static function namespaced_ability( string $name ): string {
		$namespace = self::ability_namespace();
		if ( str_starts_with( $name, $namespace . '/' ) ) {
			return $name;
		}

		return $namespace . '/' . str_replace( '/', '-', $name );
	}

	/**
	 * Category slug encoded in a namespaced ability name.
	 *
	 * @param string $ability_name Ability name.
	 * @return string
	 */
	public static function category_from_ability_name( string $ability_name ): string {
		$prefix = self::ability_namespace() . '/';
		$rest   = $ability_name;
		if ( str_starts_with( $ability_name, $prefix ) ) {
			$rest = substr( $ability_name, strlen( $prefix ) );
		} elseif ( str_contains( $ability_name, '/' ) ) {
			return explode( '/', $ability_name )[0];
		}

		$categories = self::ability_categories();
		usort(
			$categories,
			static function ( string $left, string $right ): int {
				return strlen( $right ) <=> strlen( $left );
			}
		);

		foreach ( $categories as $category ) {
			if ( $rest === $category || str_starts_with( $rest, $category . '-' ) ) {
				return $category;
			}
		}

		$parts = explode( '-', $rest, 2 );
		return $parts[0];
	}

	/**
	 * Internal post types that must not be managed via content/custom-post abilities.
	 *
	 * @return array<int, string>
	 */
	public static function blocked_post_types(): array {
		return array(
			'attachment',
			'revision',
			'nav_menu_item',
			'custom_css',
			'customize_changeset',
			'oembed_cache',
			'user_request',
			'wp_block',
			'wp_template',
			'wp_template_part',
			'wp_global_styles',
			'wp_navigation',
			'wp_font_family',
			'wp_font_face',
			'wp_pattern',
		);
	}

	/**
	 * Whether a post type may be used with custom-post content abilities.
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public static function is_post_type_allowed( string $post_type ): bool {
		if ( '' === $post_type || 'any' === $post_type ) {
			return false;
		}

		return ! in_array( $post_type, self::blocked_post_types(), true );
	}

	/**
	 * Reject internal or unknown post types.
	 *
	 * @param string $post_type Post type slug.
	 * @return true|\WP_Error
	 */
	public static function assert_post_type_allowed( string $post_type ) {
		if ( ! post_type_exists( $post_type ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_post_type', __( 'Post type not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! self::is_post_type_allowed( $post_type ) ) {
			return new \WP_Error(
				'simple_press_mpc_post_type_blocked',
				__( 'This post type cannot be managed through content abilities.', 'mpc-clearvibe-wp' )
			);
		}

		return true;
	}

	/**
	 * Built-in roles that must not be deleted.
	 *
	 * @return array<int, string>
	 */
	public static function builtin_roles(): array {
		return array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
	}

	/**
	 * Whether a role is a WordPress built-in role.
	 *
	 * @param string $role Role slug.
	 * @return bool
	 */
	public static function is_builtin_role( string $role ): bool {
		return in_array( $role, self::builtin_roles(), true );
	}

	/**
	 * Ensure the current user may assign every capability of a role.
	 *
	 * @param string $role Role slug.
	 * @return true|\WP_Error
	 */
	public static function assert_can_assign_role( string $role ) {
		$role_obj = get_role( $role );
		if ( ! $role_obj ) {
			return new \WP_Error( 'simple_press_mpc_role_not_found', __( 'Role not found.', 'mpc-clearvibe-wp' ) );
		}

		foreach ( $role_obj->capabilities as $cap => $granted ) {
			if ( ! $granted ) {
				continue;
			}
			$check = self::assert_can_grant_cap( (string) $cap );
			if ( is_wp_error( $check ) ) {
				return new \WP_Error(
					'simple_press_mpc_cannot_assign_role',
					__( 'You cannot assign a role that has capabilities you do not have.', 'mpc-clearvibe-wp' )
				);
			}
		}

		return true;
	}

	/**
	 * Ensure the current user already has a capability before granting it.
	 *
	 * @param string $cap Capability name.
	 * @return true|\WP_Error
	 */
	public static function assert_can_grant_cap( string $cap ) {
		$cap = sanitize_key( $cap );
		if ( '' === $cap ) {
			return new \WP_Error( 'simple_press_mpc_invalid_cap', __( 'Capability is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! current_user_can( $cap ) ) {
			return new \WP_Error(
				'simple_press_mpc_cannot_grant_cap',
				__( 'You cannot grant a capability you do not have.', 'mpc-clearvibe-wp' )
			);
		}

		return true;
	}

	/**
	 * Meta key patterns that identify translation plugin data.
	 *
	 * @return array<int, string>
	 */
	public static function translation_guard_meta_patterns(): array {
		$patterns = array(
			'_wpml_',
			'_polylang',
			'_pll_',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_translation_guard_meta_patterns', $patterns );
			if ( is_array( $filtered ) ) {
				$patterns = array_values( $filtered );
			}
		}

		return $patterns;
	}

	/**
	 * Whether a meta key is part of translation plugin state.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_translation_meta_key( string $key ): bool {
		foreach ( self::translation_guard_meta_patterns() as $pattern ) {
			if ( str_starts_with( $key, $pattern ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Save translation meta before a write and restore it after.
	 *
	 * @param int      $post_id  Post ID.
	 * @param callable $callback Function to run between save and restore.
	 * @return mixed
	 */
	public static function with_translation_guard( int $post_id, callable $callback ) {
		$meta    = get_post_meta( $post_id );
		$guarded = array();

		if ( is_array( $meta ) ) {
			foreach ( $meta as $key => $values ) {
				if ( self::is_translation_meta_key( $key ) ) {
					$guarded[ $key ] = $values;
				}
			}
		}

		$result = $callback();

		foreach ( $guarded as $key => $values ) {
			delete_post_meta( $post_id, $key );
			foreach ( (array) $values as $value ) {
				add_post_meta( $post_id, $key, $value );
			}
		}

		return $result;
	}

	/**
	 * Find translation sibling post IDs for a given post.
	 *
	 * Supports WPML (wpml_object_id filter) and Polylang (pll_get_post_translations).
	 * Other plugins can add siblings via the mpc_clearvibe_wp_translation_sibling_post_ids filter.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, int> Sibling post IDs (excludes $post_id itself).
	 */
	public static function get_translation_sibling_post_ids( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}

		$siblings = array();

		// WPML support.
		if ( function_exists( 'apply_filters' ) && has_filter( 'wpml_object_id' ) ) {
			$translations = apply_filters( 'wpml_object_id', $post_id, $post->post_type, false );
			if ( is_array( $translations ) ) {
				foreach ( $translations as $lang => $sibling_id ) {
					if ( (int) $sibling_id > 0 && (int) $sibling_id !== $post_id ) {
						$siblings[] = (int) $sibling_id;
					}
				}
			}
		}

		// Polylang support.
		if ( function_exists( 'pll_get_post_translations' ) ) {
			$translations = pll_get_post_translations( $post_id );
			if ( is_array( $translations ) ) {
				foreach ( $translations as $sibling_id ) {
					$sibling_id = (int) $sibling_id;
					if ( $sibling_id > 0 && $sibling_id !== $post_id ) {
						$siblings[] = $sibling_id;
					}
				}
			}
		}

		// Allow other plugins to add siblings.
		if ( function_exists( 'apply_filters' ) ) {
			$siblings = apply_filters( 'mpc_clearvibe_wp_translation_sibling_post_ids', $siblings, $post_id, $post );
		}

		if ( ! is_array( $siblings ) ) {
			return array();
		}

		return array_values(
			array_unique(
				array_filter(
					array_map( 'intval', $siblings ),
					static function ( int $sibling_id ) use ( $post_id ): bool {
						return $sibling_id > 0 && $sibling_id !== $post_id;
					}
				)
			)
		);
	}

	/**
	 * Meta keys that must be preserved on translated siblings during content updates.
	 *
	 * These keys represent builder-specific data that multilingual sync hooks
	 * may incorrectly overwrite when a generic content update runs on the
	 * original post.
	 *
	 * @return array<int, string>
	 */
	public static function get_translation_sibling_guard_meta_keys(): array {
		$keys = array(
			'_elementor_data',
			'_elementor_page_settings',
			'_elementor_edit_mode',
			'_elementor_template_type',
			'_elementor_controls_usage',
			'_elementor_css',
			'_thumbnail_id',
			'_wp_page_template',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_translation_sibling_guard_meta_keys', $keys );
			if ( is_array( $filtered ) ) {
				$keys = array_values( array_unique( $filtered ) );
			}
		}

		return $keys;
	}

	/**
	 * Capture the state of translation sibling posts and their critical meta
	 * before a content write that may trigger multilingual sync hooks.
	 *
	 * @param int $post_id Post ID being edited.
	 * @return array Snapshot for restore_translation_sibling_state().
	 */
	public static function capture_translation_sibling_state( int $post_id ): array {
		$sibling_ids = self::get_translation_sibling_post_ids( $post_id );
		$snapshot    = array(
			'sibling_ids' => $sibling_ids,
			'posts'       => array(),
			'meta'        => array(),
		);

		foreach ( $sibling_ids as $sibling_id ) {
			$post = get_post( $sibling_id );
			if ( ! $post ) {
				continue;
			}

			$snapshot['posts'][ $sibling_id ] = array(
				'post_title'   => (string) $post->post_title,
				'post_content' => (string) $post->post_content,
				'post_excerpt' => (string) $post->post_excerpt,
				'post_name'    => (string) $post->post_name,
				'post_status'  => (string) $post->post_status,
				'post_parent'  => (int) $post->post_parent,
				'menu_order'   => (int) $post->menu_order,
			);

			$snapshot['meta'][ $sibling_id ] = array();
			foreach ( self::get_translation_sibling_guard_meta_keys() as $meta_key ) {
				$snapshot['meta'][ $sibling_id ][ $meta_key ] = get_post_meta( $sibling_id, $meta_key, false );
			}
		}

		return $snapshot;
	}

	/**
	 * Restore a meta key directly without firing metadata sync hooks.
	 *
	 * This bypasses the normal WordPress meta API to prevent multilingual
	 * sync hooks from re-mutating the restored values.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 * @param array  $values   Meta values as returned by get_post_meta( ..., false ).
	 * @return void
	 */
	public static function restore_post_meta_rows_direct( int $post_id, string $meta_key, array $values ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional hook-bypassing restore.
		$wpdb->delete(
			$wpdb->postmeta,
			array(
				'post_id'  => $post_id,
				'meta_key' => $meta_key,
			),
			array( '%d', '%s' )
		);

		foreach ( $values as $value ) {
			$serialized = maybe_serialize( $value );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional hook-bypassing restore.
			$wpdb->insert(
				$wpdb->postmeta,
				array(
					'post_id'    => $post_id,
					'meta_key'   => $meta_key,
					'meta_value' => $serialized,
				),
				array( '%d', '%s', '%s' )
			);
		}
	}

	/**
	 * Restore translation sibling state after a content write.
	 *
	 * @param array $snapshot Snapshot from capture_translation_sibling_state().
	 * @return array Result with restored count.
	 */
	public static function restore_translation_sibling_state( array $snapshot ): array {
		$sibling_ids = isset( $snapshot['sibling_ids'] ) && is_array( $snapshot['sibling_ids'] ) ? $snapshot['sibling_ids'] : array();
		$restored    = 0;

		foreach ( $sibling_ids as $sibling_id ) {
			$sibling_id = (int) $sibling_id;
			if ( $sibling_id <= 0 ) {
				continue;
			}

			// Restore meta directly to bypass multilingual sync hooks.
			if ( isset( $snapshot['meta'][ $sibling_id ] ) && is_array( $snapshot['meta'][ $sibling_id ] ) ) {
				foreach ( $snapshot['meta'][ $sibling_id ] as $meta_key => $values ) {
					if ( is_array( $values ) ) {
						self::restore_post_meta_rows_direct( $sibling_id, (string) $meta_key, $values );
					}
				}
			}

			$restored++;
		}

		return array(
			'restored'    => $restored,
			'sibling_ids' => $sibling_ids,
		);
	}

	/**
	 * Run a callback with translation sibling protection.
	 *
	 * Captures sibling state before the callback, runs the callback,
	 * then restores sibling state. This prevents multilingual sync hooks
	 * from corrupting builder data on translated posts.
	 *
	 * @param int      $post_id  Post ID being edited.
	 * @param callable $callback Function to run between snapshot and restore.
	 * @return mixed Callback result.
	 */
	public static function with_translation_sibling_guard( int $post_id, callable $callback ) {
		$snapshot = self::capture_translation_sibling_state( $post_id );
		$result   = $callback();
		self::restore_translation_sibling_state( $snapshot );
		return $result;
	}

	/**
	 * Validate a page template slug before saving it.
	 *
	 * @param string $template Template slug or 'default'.
	 * @return true|\WP_Error
	 */
	public static function validate_page_template( string $template ) {
		$template = sanitize_text_field( $template );

		if ( '' === $template || 'default' === $template ) {
			return true;
		}

		$templates = get_page_templates();
		if ( isset( $templates[ $template ] ) || in_array( $template, $templates, true ) ) {
			return true;
		}

		return new \WP_Error(
			'simple_press_mpc_invalid_page_template',
			/* translators: %s: template slug */
			sprintf( __( 'Page template "%s" is not registered.', 'mpc-clearvibe-wp' ), $template )
		);
	}

	/**
	 * Get valid template slugs for a specific post type.
	 *
	 * @param string $post_type Post type slug.
	 * @return array<string, string> Map of slug => name.
	 */
	public static function get_valid_template_slugs( string $post_type ): array {
		if ( '' === $post_type || ! post_type_exists( $post_type ) ) {
			return array();
		}

		$templates = get_page_templates( null, $post_type );
		if ( ! is_array( $templates ) ) {
			$templates = array();
		}

		// Always allow 'default' as a valid template.
		$templates['default'] = __( 'Default Template', 'mpc-clearvibe-wp' );

		return $templates;
	}

	/**
	 * Whether a template slug is valid for a post type.
	 *
	 * @param string $template  Template slug.
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public static function is_valid_template_slug( string $template, string $post_type ): bool {
		$template = sanitize_text_field( $template );
		if ( '' === $template || 'default' === $template ) {
			return true;
		}

		$templates = self::get_valid_template_slugs( $post_type );
		return isset( $templates[ $template ] ) || in_array( $template, $templates, true );
	}

	/**
	 * Normalize the assigned page template for a post.
	 *
	 * If the post has a stale `_wp_page_template` meta value that no longer
	 * corresponds to a registered template (e.g. from an old theme), delete
	 * it. This prevents "Invalid page template" errors during content writes
	 * and allows legacy pages to be restored/updated safely.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Post type.
	 * @return bool True if the template was valid or cleaned up.
	 */
	public static function normalize_assigned_template( int $post_id, string $post_type ): bool {
		$assigned = get_post_meta( $post_id, '_wp_page_template', true );
		if ( empty( $assigned ) || 'default' === $assigned ) {
			return true;
		}

		if ( self::is_valid_template_slug( (string) $assigned, $post_type ) ) {
			return true;
		}

		// Stale template — remove it so WordPress doesn't reject the update.
		delete_post_meta( $post_id, '_wp_page_template' );
		return true;
	}

	/**
	 * Post meta key used for short write locks.
	 *
	 * @return string
	 */
	public static function post_write_lock_key(): string {
		return '_mpc_cv_write_lock';
	}

	/**
	 * Acquire a short write lock on a post.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $operation Operation name for diagnostics (e.g. 'update-post').
	 * @param int    $ttl       Lock TTL in seconds (default 30).
	 * @return string|\WP_Error Lock token on success.
	 */
	public static function acquire_post_write_lock( int $post_id, string $operation = 'write', int $ttl = 0 ) {
		$key   = self::post_write_lock_key();
		$limit = $ttl > 0 ? $ttl : (int) apply_filters( 'mpc_clearvibe_wp_write_lock_seconds', 30 );
		$limit = max( 5, $limit );

		$existing = get_post_meta( $post_id, $key, true );
		if ( is_string( $existing ) && '' !== $existing ) {
			$parts = explode( ':', $existing, 3 );
			$time  = isset( $parts[0] ) ? (int) $parts[0] : 0;
			$existing_op = isset( $parts[2] ) ? (string) $parts[2] : 'a write operation';
			if ( time() - $time < $limit ) {
				return new \WP_Error(
					'simple_press_mpc_post_locked',
					/* translators: 1: post ID, 2: operation name */
					sprintf( __( 'Post %1$d is already being modified by %2$s. Retry after the current write completes; do not run concurrent patch calls against the same post.', 'mpc-clearvibe-wp' ), $post_id, $existing_op )
				);
			}
		}

		$token = time() . ':' . uniqid( '', true ) . ':' . $operation;
		update_post_meta( $post_id, $key, $token );

		return $token;
	}

	/**
	 * Release a post write lock.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $token   Lock token.
	 * @return void
	 */
	public static function release_post_write_lock( int $post_id, string $token ): void {
		$key = self::post_write_lock_key();
		if ( get_post_meta( $post_id, $key, true ) === $token ) {
			delete_post_meta( $post_id, $key );
		}
	}

	/**
	 * Whether a post contains page-builder markup that should not be overwritten
	 * by a generic content write unless the caller explicitly opts in.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function post_has_builder_content( int $post_id ): bool {
		$patterns = self::builder_meta_patterns();
		$all_meta = get_post_meta( $post_id );
		if ( ! is_array( $all_meta ) ) {
			return false;
		}

		foreach ( array_keys( $all_meta ) as $key ) {
			foreach ( $patterns as $pattern ) {
				if ( str_starts_with( (string) $key, $pattern ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Detect design markup markers in post content.
	 *
	 * Recognizes core Gutenberg layout blocks (group, columns, cover,
	 * media-text) that represent intentional design structure. Add-ons
	 * can register additional markers via the
	 * `mpc_clearvibe_wp_design_markup_markers` filter.
	 *
	 * @param string $content Post content (HTML).
	 * @return array<int, string> Detected marker keys.
	 */
	public static function detect_design_markup_markers( string $content ): array {
		$markers = array();

		// Core Gutenberg layout blocks.
		if ( preg_match( '/<!--\s+wp:(?:group|columns|cover|media-text)\b/', $content ) ) {
			$markers[] = 'core-layout';
		}

		// GenerateBlocks markers.
		if ( preg_match( '/<!--\s+wp:generateblocks\b/', $content ) ) {
			$markers[] = 'generateblocks';
		}

		// Allow add-ons to register their own design markers.
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_design_markup_markers', array(), $content );
			if ( is_array( $filtered ) ) {
				$markers = array_merge( $markers, $filtered );
			}
		}

		return array_values( array_unique( array_filter( array_map( 'sanitize_key', $markers ) ) ) );
	}

	/**
	 * Guard broad content writes from accidentally flattening designed pages.
	 *
	 * Compares design markers in the old and new content. If markers would
	 * be lost and the caller did not opt in via `content_write_mode=full_rebuild`
	 * or `allow_design_markup_loss`, the write is blocked.
	 *
	 * @param string $old_content Existing post content.
	 * @param string $new_content Proposed post content.
	 * @param array  $input       Ability input.
	 * @return true|\WP_Error
	 */
	public static function validate_content_design_markup_preserved( string $old_content, string $new_content, array $input ) {
		$mode = isset( $input['content_write_mode'] ) ? sanitize_key( (string) $input['content_write_mode'] ) : 'guarded';
		if ( 'full_rebuild' === $mode || ! empty( $input['allow_design_markup_loss'] ) ) {
			return true;
		}

		$old_markers = self::detect_design_markup_markers( $old_content );
		if ( empty( $old_markers ) ) {
			return true;
		}

		$new_markers = self::detect_design_markup_markers( $new_content );
		$lost        = array_values( array_diff( $old_markers, $new_markers ) );
		if ( empty( $lost ) ) {
			return true;
		}

		return new \WP_Error(
			'mpc_design_markup_loss_blocked',
			/* translators: %s: comma-separated marker names */
			sprintf( __( 'Content update blocked because it would remove existing design markup (%s). Use a targeted patch or set content_write_mode to full_rebuild when intentionally replacing the complete design.', 'mpc-clearvibe-wp' ), implode( ', ', $lost ) )
		);
	}

	/**
	 * Validate that a content write is allowed for the target post.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $input   Raw ability input.
	 * @return true|\WP_Error
	 */
	public static function require_content_write_allowed( int $post_id, array $input ) {
		if ( ! isset( $input['content'] ) ) {
			return true;
		}

		$mode = isset( $input['content_write_mode'] ) ? sanitize_key( (string) $input['content_write_mode'] ) : 'guarded';
		if ( 'full_rebuild' === $mode ) {
			return true;
		}

		if ( self::post_has_builder_content( $post_id ) ) {
			return new \WP_Error(
				'simple_press_mpc_builder_content_guard',
				__( 'This post contains page-builder markup. Use content_write_mode=full_rebuild to replace it, or edit the builder directly.', 'mpc-clearvibe-wp' )
			);
		}

		// Also guard against losing design markup in the content itself
		// (Gutenberg layout blocks, GenerateBlocks, etc.).
		$post = get_post( $post_id );
		if ( $post ) {
			$design_guard = self::validate_content_design_markup_preserved( (string) $post->post_content, (string) $input['content'], $input );
			if ( is_wp_error( $design_guard ) ) {
				return $design_guard;
			}
		}

		return true;
	}

	/**
	 * Run site policy preflight before a post content write.
	 *
	 * @param array $postarr  Array passed to wp_insert_post / wp_update_post.
	 * @param int   $post_id  Post ID for updates, 0 for creates.
	 * @param array $input    Raw ability input.
	 * @return true|\WP_Error
	 */
	public static function content_preflight( array $postarr, int $post_id, array $input ) {
		$allowed = true;

		if ( function_exists( 'apply_filters' ) ) {
			$allowed = apply_filters( 'mpc_clearvibe_wp_content_preflight', $allowed, $postarr, $post_id, $input );
		}

		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( true !== $allowed ) {
			return new \WP_Error(
				'simple_press_mpc_content_preflight_blocked',
				__( 'Content write blocked by site policy.', 'mpc-clearvibe-wp' )
			);
		}

		return true;
	}

	/**
	 * Verify the persisted status matches the requested target status.
	 *
	 * @param int    $post_id      Post ID.
	 * @param string $target_status Requested status.
	 * @return true|\WP_Error
	 */
	public static function read_back_content_status( int $post_id, string $target_status ) {
		$target_status = sanitize_key( $target_status );
		if ( '' === $target_status ) {
			return true;
		}

		$persisted = get_post_status( $post_id );
		if ( false === $persisted ) {
			return new \WP_Error(
				'simple_press_mpc_post_missing',
				__( 'Post was not found after write.', 'mpc-clearvibe-wp' )
			);
		}

		if ( $persisted === $target_status ) {
			return true;
		}

		return new \WP_Error(
			'simple_press_mpc_content_status_mismatch',
			/* translators: 1: requested status, 2: persisted status */
			sprintf( __( 'Requested status "%1$s" could not be applied; post persisted as "%2$s".', 'mpc-clearvibe-wp' ), $target_status, $persisted )
		);
	}

	/**
	 * Meta key patterns that belong to page builders and must not be touched.
	 *
	 * @return array<int, string>
	 */
	public static function builder_meta_patterns(): array {
		$patterns = array(
			'_elementor_',
			'_generateblocks',
			'_generatepress',
			'_gb_',
			'_fl-builder-',
			'_fl_builder_',
			'_vc_',
			'_fusion_',
			'_avada_',
			'_mk-',
			'_cornerstone_',
			'_kt_',
			'_wpcf-',
			'_cred-',
			'_oxy_',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_builder_meta_patterns', $patterns );
			if ( is_array( $filtered ) ) {
				$patterns = array_values( $filtered );
			}
		}

		return $patterns;
	}

	/**
	 * Whether a meta key belongs to a page builder.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_builder_meta_key( string $key ): bool {
		foreach ( self::builder_meta_patterns() as $pattern ) {
			if ( str_starts_with( $key, $pattern ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Explicit list of post meta keys that are protected from generic
	 * content/meta abilities. These are builder-specific keys that must
	 * only be modified through their dedicated add-on abilities.
	 *
	 * @return array<int, string>
	 */
	public static function get_protected_post_meta_keys(): array {
		$keys = array(
			'_elementor_controls_usage',
			'_elementor_css',
			'_elementor_data',
			'_elementor_edit_mode',
			'_elementor_page_settings',
			'_elementor_popup_display_settings',
			'_elementor_pro_version',
			'_elementor_template_sub_type',
			'_elementor_template_type',
			'_elementor_version',
			'_generateblocks',
			'_generatepress_page_header',
			'_generate_disable_headline',
			'_generate_disable_elements',
			'_generate_layout',
			'_generate_hook',
			'_generate_hook_priority',
			'_fl-builder-data',
			'_fl_builder_data',
			'_vc_post_custom_css',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_protected_post_meta_keys', $keys );
			if ( is_array( $filtered ) ) {
				$keys = array_values( array_unique( array_map( 'strval', $filtered ) ) );
			}
		}

		return $keys;
	}

	/**
	 * Validate generic post meta write intent before any direct write runs.
	 *
	 * When $post_id is null it validates keys only (for create-post preflight).
	 * When $post_id is provided it also validates per-key WordPress meta capabilities.
	 *
	 * @param array    $meta    Meta key/value map.
	 * @param int|null $post_id Post ID when capability checks should run.
	 * @param string   $cap     Meta capability to check.
	 * @return true|\WP_Error
	 */
	public static function validate_post_meta_write_policy( array $meta, ?int $post_id = null, string $cap = 'edit_post_meta' ) {
		$protected_keys = array_fill_keys( self::get_protected_post_meta_keys(), true );

		foreach ( array_keys( $meta ) as $key ) {
			$key = (string) $key;
			if ( '' === $key ) {
				return new \WP_Error(
					'mpc_empty_meta_key',
					__( 'Meta keys cannot be empty.', 'mpc-clearvibe-wp' )
				);
			}

			if ( isset( $protected_keys[ $key ] ) ) {
				return new \WP_Error(
					'mpc_protected_builder_meta_key',
					/* translators: %s: meta key */
					sprintf( __( 'Protected builder meta key "%s" cannot be changed through generic content/meta abilities. Use the dedicated builder abilities instead.', 'mpc-clearvibe-wp' ), $key )
				);
			}

			if ( null !== $post_id && ! current_user_can( $cap, $post_id, $key ) ) {
				return new \WP_Error(
					'mpc_meta_cap_denied',
					/* translators: 1: meta key, 2: capability */
					sprintf( __( 'You do not have the "%2$s" capability for meta key "%1$s".', 'mpc-clearvibe-wp' ), $key, $cap )
				);
			}
		}

		return true;
	}

	/**
	 * Whether a meta key may be read or written through abilities.
	 *
	 * @param string $key        Meta key.
	 * @param string $meta_type  Object type (post, user, term, comment).
	 * @return bool
	 */
	public static function is_meta_key_allowed( string $key, string $meta_type = 'post' ): bool {
		$key = (string) $key;
		if ( '' === $key ) {
			return false;
		}

		if ( is_protected_meta( $key, $meta_type ) ) {
			return false;
		}

		return ! self::is_builder_meta_key( $key );
	}

	/**
	 * User-meta key patterns whose writes are refused unconditionally.
	 *
	 * These keys ARE the capability/session system's storage — writing them
	 * via a generic meta ability would grant roles or forge sessions around
	 * every capability check. Matched case-insensitively (wp_usermeta
	 * collation is _ci) and by suffix so cross-blog/custom-prefix variants
	 * (wp_2_capabilities, customprefix_user_level) are all caught.
	 *
	 * @return array<int, string>
	 */
	public static function user_meta_hard_deny_patterns(): array {
		$patterns = array(
			'/(^|_)capabilities$/i',
			'/(^|_)user_level$/i',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_user_meta_hard_deny_patterns', $patterns );
			if ( is_array( $filtered ) ) {
				$patterns = array_values( array_map( 'strval', $filtered ) );
			}
		}

		return $patterns;
	}

	/**
	 * Credential-bearing user-meta keys: writes hard-denied AND values
	 * withheld on read.
	 *
	 * @return array<int, string>
	 */
	public static function user_meta_credential_keys(): array {
		$keys = array(
			'session_tokens',
			'_application_passwords',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_user_meta_credential_keys', $keys );
			if ( is_array( $filtered ) ) {
				$keys = array_values( array_unique( array_map( 'strval', $filtered ) ) );
			}
		}

		return $keys;
	}

	/**
	 * User-meta key patterns whose VALUES are withheld on read (write stays
	 * allowed): plugin-stored secrets — 2FA/TOTP seeds, backup codes, API
	 * keys — must not enter the model transcript. Best-effort by naming
	 * convention; a false positive only hides a value still visible in
	 * wp-admin, so patterns lean broad.
	 *
	 * @return array<int, string>
	 */
	public static function user_meta_secret_value_patterns(): array {
		$patterns = array(
			'/secret/i',
			'/totp/i',
			'/two[_-]?factor/i',
			'/2fa/i',
			'/backup[_-]?codes/i',
			'/api[_-]?(key|token)/i',
			'/private[_-]?key/i',
			'/password/i',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_user_meta_secret_value_patterns', $patterns );
			if ( is_array( $filtered ) ) {
				$patterns = array_values( array_map( 'strval', $filtered ) );
			}
		}

		return $patterns;
	}

	/**
	 * Whether a user-meta write/delete must be refused outright.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_user_meta_write_denied( string $key ): bool {
		foreach ( self::user_meta_hard_deny_patterns() as $pattern ) {
			if ( preg_match( $pattern, $key ) ) {
				return true;
			}
		}

		foreach ( self::user_meta_credential_keys() as $denied ) {
			if ( 0 === strcasecmp( $key, $denied ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a user-meta value must be withheld on read.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_user_meta_read_sensitive( string $key ): bool {
		foreach ( self::user_meta_credential_keys() as $denied ) {
			if ( 0 === strcasecmp( $key, $denied ) ) {
				return true;
			}
		}

		foreach ( self::user_meta_secret_value_patterns() as $pattern ) {
			if ( preg_match( $pattern, $key ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Reject protected meta keys.
	 *
	 * @param string $key       Meta key.
	 * @param string $meta_type Object type.
	 * @return true|\WP_Error
	 */
	public static function assert_meta_key_allowed( string $key, string $meta_type = 'post' ) {
		if ( self::is_meta_key_allowed( $key, $meta_type ) ) {
			return true;
		}

		if ( self::is_builder_meta_key( $key ) ) {
			return new \WP_Error(
				'simple_press_mpc_builder_meta',
				__( 'Page builder meta keys cannot be accessed through this ability.', 'mpc-clearvibe-wp' )
			);
		}

		return new \WP_Error(
			'simple_press_mpc_protected_meta',
			__( 'Protected meta keys cannot be accessed through this ability.', 'mpc-clearvibe-wp' )
		);
	}

	/**
	 * Sensitive option name fragments that must never be read.
	 *
	 * @return array<int, string>
	 */
	public static function blocked_option_fragments(): array {
		return array(
			'auth_key',
			'auth_salt',
			'logged_in_key',
			'logged_in_salt',
			'nonce_key',
			'nonce_salt',
			'secure_auth_key',
			'secure_auth_salt',
			'db_password',
			'db_user',
			'db_host',
			'db_name',
			'db_charset',
			'db_collate',
			'secret_key',
			'client_secret',
			'consumer_secret',
			'webhook_secret',
			'private_key',
			'ftp_credentials',
			'ftp_pass',
			'mailserver_pass',
			'smtp_pass',
			'smtp_password',
			'api_key',
			'apikey',
			'access_token',
			'application_password',
		);
	}

	/**
	 * Options that must not be updated through abilities.
	 *
	 * @return array<int, string>
	 */
	public static function blocked_update_options(): array {
		return array(
			'active_plugins',
			'siteurl',
			'home',
			'db_version',
			'initial_db_version',
			'cron',
			'rewrite_rules',
			'recently_activated',
			'auto_update_core',
			'auto_update_plugins',
			'auto_update_themes',
			'theme_switched',
			'sidebars_widgets',
			'template',
			'stylesheet',
			'current_theme',
			'user_roles',
			'default_role',
			'admin_email',
			'new_admin_email',
			'users_can_register',
			'uninstall_plugins',
			'recovery_keys',
			'WPLANG',
		);
	}

	/**
	 * Whether an option is safe to read.
	 *
	 * @param string $option Option name.
	 * @return bool
	 */
	public static function is_option_safe( string $option ): bool {
		$option = strtolower( $option );
		foreach ( self::blocked_option_fragments() as $fragment ) {
			if ( false !== strpos( $option, strtolower( $fragment ) ) ) {
				return false;
			}
		}

		if ( false !== strpos( $option, 'password' ) || false !== strpos( $option, 'secret' ) ) {
			return false;
		}

		// Regex patterns for sensitive option names that substring matching may miss.
		$sensitive_patterns = array(
			'/(?:^|_)(api_?key|token|secret|private_?key|password|client_?secret)(?:$|_)/i',
			'/(?:^|_)auth(?:$|_)/i',
			'/(?:^|_)credentials(?:$|_)/i',
		);

		foreach ( $sensitive_patterns as $pattern ) {
			if ( preg_match( $pattern, $option ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether an option may be updated.
	 *
	 * @param string $option Option name.
	 * @return bool
	 */
	public static function is_option_updatable( string $option ): bool {
		if ( ! self::is_option_safe( $option ) ) {
			return false;
		}

		if ( 0 === stripos( $option, 'widget_' ) ) {
			return false;
		}

		foreach ( self::blocked_update_options() as $blocked ) {
			if ( strtolower( $option ) === strtolower( $blocked ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether a transient may be read or written through abilities.
	 *
	 * @param string $name Transient name (without the _transient_ prefix).
	 * @return bool
	 */
	public static function is_transient_safe( string $name ): bool {
		$name = strtolower( trim( $name ) );
		if ( '' === $name ) {
			return false;
		}

		$blocked = array( 'doing_cron' );
		if ( in_array( $name, $blocked, true ) ) {
			return false;
		}

		if ( str_starts_with( $name, 'spmpc_' ) || str_starts_with( $name, 'simple_press_mpc_' ) ) {
			return false;
		}

		return self::is_option_safe( $name );
	}

	/**
	 * UUID of the application password that authenticated this request.
	 *
	 * @return string Empty when the request is not using an application password.
	 */
	public static function current_application_password_uuid(): string {
		if ( ! is_array( self::$current_app_password ) ) {
			return '';
		}

		return sanitize_text_field( (string) ( self::$current_app_password['uuid'] ?? '' ) );
	}

	/**
	 * Forget the captured application password for this request.
	 *
	 * @return void
	 */
	public static function clear_current_application_password(): void {
		self::$current_app_password = null;
	}

	/**
	 * Resolve a local file path and require it to live under uploads.
	 *
	 * @param string $path User-supplied path.
	 * @return string|\WP_Error Normalized real path on success.
	 */
	public static function resolve_path_in_uploads( string $path ) {
		$uploads = wp_get_upload_dir();
		$base    = isset( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;
		if ( false === $base ) {
			return new \WP_Error( 'simple_press_mpc_uploads_missing', __( 'Uploads directory is not available.', 'mpc-clearvibe-wp' ) );
		}

		$path = trim( $path );
		$real = realpath( $path );

		if ( ! self::is_absolute_filesystem_path( $path ) ) {
			// realpath() resolves relative input against the process cwd
			// (web root / wp-admin), which is almost never inside uploads.
			// Prefer interpreting it as relative to the uploads dir.
			$under_uploads = realpath( trailingslashit( $base ) . $path );
			if ( false !== $under_uploads ) {
				$real = $under_uploads;
			}
		}

		if ( false === $real || ! is_file( $real ) ) {
			return new \WP_Error( 'simple_press_mpc_file_not_found', __( 'File not found.', 'mpc-clearvibe-wp' ) );
		}

		$real_norm = wp_normalize_path( $real );
		$base_norm = wp_normalize_path( $base );
		if ( $real_norm !== $base_norm && ! str_starts_with( $real_norm, trailingslashit( $base_norm ) ) ) {
			return new \WP_Error(
				'simple_press_mpc_path_not_allowed',
				__( 'File path must be inside the WordPress uploads directory.', 'mpc-clearvibe-wp' )
			);
		}

		return $real;
	}

	/**
	 * Whether a path is absolute on Unix or Windows.
	 *
	 * @param string $path File path.
	 * @return bool
	 */
	private static function is_absolute_filesystem_path( string $path ): bool {
		return str_starts_with( $path, '/' )
			|| str_starts_with( $path, '\\' )
			|| 1 === preg_match( '/^[A-Za-z]:[\\\\\/]/', $path );
	}

	/**
	 * Confirm a file looks like a ZIP archive.
	 *
	 * @param string $path Absolute file path.
	 * @return true|\WP_Error
	 */
	public static function assert_zip_file( string $path ) {
		$handle = fopen( $path, 'rb' );
		if ( false === $handle ) {
			return new \WP_Error( 'simple_press_mpc_file_not_found', __( 'File not found.', 'mpc-clearvibe-wp' ) );
		}

		$magic = fread( $handle, 4 );
		fclose( $handle );

		if ( ! is_string( $magic ) || strlen( $magic ) < 4 ) {
			return new \WP_Error( 'simple_press_mpc_invalid_zip', __( 'File is not a valid ZIP archive.', 'mpc-clearvibe-wp' ) );
		}

		$valid_signatures = array( "PK\x03\x04", "PK\x05\x06", "PK\x07\x08" );
		$is_zip           = false;
		foreach ( $valid_signatures as $signature ) {
			if ( $magic === $signature ) {
				$is_zip = true;
				break;
			}
		}

		if ( ! $is_zip ) {
			return new \WP_Error( 'simple_press_mpc_invalid_zip', __( 'File is not a valid ZIP archive.', 'mpc-clearvibe-wp' ) );
		}

		$check = wp_check_filetype( $path, array( 'zip' => 'application/zip' ) );
		if ( empty( $check['ext'] ) && ! str_ends_with( strtolower( $path ), '.zip' ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_zip', __( 'File is not a valid ZIP archive.', 'mpc-clearvibe-wp' ) );
		}

		return true;
	}

	/**
	 * Resolve a plugin/theme ZIP from a URL or an uploads path.
	 *
	 * @param string $source Path or URL.
	 * @return array{path: string, delete: bool}|\WP_Error
	 */
	public static function resolve_zip_source( string $source ) {
		if ( filter_var( $source, FILTER_VALIDATE_URL ) ) {
			$tmp = self::download_limited_file( $source, self::max_zip_bytes() );
			if ( is_wp_error( $tmp ) ) {
				return $tmp;
			}

			$zip = self::assert_zip_file( $tmp );
			if ( is_wp_error( $zip ) ) {
				wp_delete_file( $tmp );
				return $zip;
			}

			return array(
				'path'   => $tmp,
				'delete' => true,
			);
		}

		$path = self::resolve_path_in_uploads( $source );
		if ( is_wp_error( $path ) ) {
			return $path;
		}

		$zip = self::assert_zip_file( $path );
		if ( is_wp_error( $zip ) ) {
			return $zip;
		}

		return array(
			'path'   => $path,
			'delete' => false,
		);
	}

	/**
	 * Maximum decoded size for a base64 ZIP upload.
	 *
	 * @return int
	 */
	public static function max_zip_bytes(): int {
		$bytes = 64 * MB_IN_BYTES;
		if ( defined( 'MPC_CLEARVIBE_WP_MAX_ZIP_BYTES' ) ) {
			$bytes = (int) MPC_CLEARVIBE_WP_MAX_ZIP_BYTES;
		}

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = (int) apply_filters( 'mpc_clearvibe_wp_max_zip_bytes', $bytes );
			if ( $filtered > 0 ) {
				$bytes = $filtered;
			}
		}

		return $bytes;
	}

	/**
	 * Maximum size for a WXR export written to uploads.
	 *
	 * @return int
	 */
	public static function max_export_bytes(): int {
		$bytes = 20 * MB_IN_BYTES;
		if ( defined( 'MPC_CLEARVIBE_WP_MAX_EXPORT_BYTES' ) ) {
			$bytes = (int) MPC_CLEARVIBE_WP_MAX_EXPORT_BYTES;
		}

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = (int) apply_filters( 'mpc_clearvibe_wp_max_export_bytes', $bytes );
			if ( $filtered > 0 ) {
				$bytes = $filtered;
			}
		}

		return $bytes;
	}

	/**
	 * Maximum size for a locally uploaded media file.
	 *
	 * @return int
	 */
	public static function max_media_bytes(): int {
		if ( function_exists( 'wp_max_upload_size' ) ) {
			$size = (int) wp_max_upload_size();
			if ( $size > 0 ) {
				return $size;
			}
		}

		return 25 * MB_IN_BYTES;
	}

	/**
	 * Maximum size for a remote media file download.
	 *
	 * @return int
	 */
	public static function max_media_download_bytes(): int {
		$bytes = 25 * MB_IN_BYTES;
		if ( defined( 'MPC_CLEARVIBE_WP_MAX_MEDIA_DOWNLOAD_BYTES' ) ) {
			$bytes = (int) MPC_CLEARVIBE_WP_MAX_MEDIA_DOWNLOAD_BYTES;
		}

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = (int) apply_filters( 'mpc_clearvibe_wp_max_media_download_bytes', $bytes );
			if ( $filtered > 0 ) {
				$bytes = $filtered;
			}
		}

		return $bytes;
	}

	/**
	 * Whether an IP address is in a private/reserved range.
	 *
	 * @param string $ip IP address.
	 * @return bool
	 */
	public static function is_private_ip( string $ip ): bool {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return true;
		}

		// PHP filter does not flag loopback/private? Use long2ip ranges for the
		// ranges that should never be reached from a public MCP callback.
		if ( false !== strpos( $ip, ':' ) ) {
			// IPv6 loopback / unique local / link-local.
			if ( str_starts_with( $ip, '::1' ) ||
				str_starts_with( $ip, 'fc' ) ||
				str_starts_with( $ip, 'fd' ) ||
				str_starts_with( $ip, 'fe80' ) ) {
				return true;
			}
			return false;
		}

		$long = (int) sprintf( '%u', ip2long( $ip ) );

		$private_ranges = array(
			array( ip2long( '10.0.0.0' ), ip2long( '10.255.255.255' ) ),
			array( ip2long( '172.16.0.0' ), ip2long( '172.31.255.255' ) ),
			array( ip2long( '192.168.0.0' ), ip2long( '192.168.255.255' ) ),
			array( ip2long( '127.0.0.0' ), ip2long( '127.255.255.255' ) ),
			array( ip2long( '169.254.0.0' ), ip2long( '169.254.255.255' ) ),
			array( ip2long( '0.0.0.0' ), ip2long( '0.255.255.255' ) ),
			array( ip2long( '100.64.0.0' ), ip2long( '100.127.255.255' ) ),
		);

		foreach ( $private_ranges as $range ) {
			if ( $long >= (int) sprintf( '%u', $range[0] ) && $long <= (int) sprintf( '%u', $range[1] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Validate a remote download URL before fetching it.
	 *
	 * @param string $url Remote URL.
	 * @return true|\WP_Error
	 */
	public static function validate_remote_download_url( string $url ) {
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_url', __( 'Invalid download URL.', 'mpc-clearvibe-wp' ) );
		}

		$host = parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return new \WP_Error( 'simple_press_mpc_invalid_url', __( 'Download URL has no host.', 'mpc-clearvibe-wp' ) );
		}

		$resolved = gethostbyname( $host );
		if ( $resolved === $host ) {
			// Could not resolve; do not leak whether host exists.
			return new \WP_Error( 'simple_press_mpc_unresolvable_host', __( 'Could not resolve download host.', 'mpc-clearvibe-wp' ) );
		}

		if ( self::is_private_ip( $resolved ) ) {
			return new \WP_Error( 'simple_press_mpc_private_host', __( 'Download hosts inside private networks are not allowed.', 'mpc-clearvibe-wp' ) );
		}

		return true;
	}

	/**
	 * Download a remote file with a hard size cap.
	 *
	 * @param string $url       Remote URL.
	 * @param int    $max_bytes Maximum body size in bytes.
	 * @return string|\WP_Error Temporary file path on success.
	 */
	public static function download_limited_file( string $url, int $max_bytes ) {
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$valid = self::validate_remote_download_url( $url );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 60,
				'redirection'         => 3,
				'limit_response_size' => $max_bytes,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new \WP_Error( 'simple_press_mpc_download_failed', __( 'Remote file could not be downloaded.', 'mpc-clearvibe-wp' ) );
		}

		$body = wp_remote_retrieve_body( $response );
		if ( ! is_string( $body ) || '' === $body ) {
			return new \WP_Error( 'simple_press_mpc_download_failed', __( 'Remote file could not be downloaded.', 'mpc-clearvibe-wp' ) );
		}

		if ( strlen( $body ) > $max_bytes ) {
			return new \WP_Error( 'simple_press_mpc_file_too_large', __( 'Remote file exceeds the allowed size.', 'mpc-clearvibe-wp' ) );
		}

		$tmp = wp_tempnam( $url );
		if ( ! $tmp ) {
			return new \WP_Error( 'simple_press_mpc_write_failed', __( 'Could not write temporary file.', 'mpc-clearvibe-wp' ) );
		}

		if ( false === file_put_contents( $tmp, $body ) ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'simple_press_mpc_write_failed', __( 'Could not write temporary file.', 'mpc-clearvibe-wp' ) );
		}

		return $tmp;
	}

	/**
	 * Apply a find/replace, with ReDoS guards when regex is enabled.
	 *
	 * @param string $content Subject.
	 * @param string $find    Needle or pattern.
	 * @param string $replace Replacement.
	 * @param bool   $regex   Whether $find is a regex.
	 * @return string|\WP_Error
	 */
	public static function safe_replace( string $content, string $find, string $replace, bool $regex ) {
		if ( '' === $find ) {
			return new \WP_Error( 'simple_press_mpc_invalid_input', __( 'Find text is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! $regex ) {
			return str_replace( $find, $replace, $content );
		}

		if ( strlen( $find ) > 200 ) {
			return new \WP_Error( 'simple_press_mpc_regex_too_long', __( 'Regular expression is too long.', 'mpc-clearvibe-wp' ) );
		}

		$previous_backtrack = ini_set( 'pcre.backtrack_limit', '100000' );
		$previous_recursion = ini_set( 'pcre.recursion_limit', '10000' );

		$valid = @preg_match( $find, '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $valid ) {
			if ( false !== $previous_backtrack ) {
				ini_set( 'pcre.backtrack_limit', (string) $previous_backtrack );
			}
			if ( false !== $previous_recursion ) {
				ini_set( 'pcre.recursion_limit', (string) $previous_recursion );
			}
			return new \WP_Error( 'simple_press_mpc_invalid_regex', __( 'Invalid regular expression.', 'mpc-clearvibe-wp' ) );
		}

		$replaced = preg_replace( $find, $replace, $content, 1000 );
		$error    = preg_last_error();

		if ( false !== $previous_backtrack ) {
			ini_set( 'pcre.backtrack_limit', (string) $previous_backtrack );
		}
		if ( false !== $previous_recursion ) {
			ini_set( 'pcre.recursion_limit', (string) $previous_recursion );
		}

		if ( ! is_string( $replaced ) || PREG_NO_ERROR !== $error ) {
			return new \WP_Error( 'simple_press_mpc_regex_failed', __( 'Regular expression replace failed.', 'mpc-clearvibe-wp' ) );
		}

		return $replaced;
	}

	/**
	 * Whether an email header name is allowed.
	 *
	 * @param string $header Raw header line.
	 * @return bool
	 */
	public static function is_allowed_mail_header( string $header ): bool {
		$header = trim( $header );
		if ( '' === $header ) {
			return false;
		}

		$blocked = array( 'bcc:', 'cc:', 'content-type:', 'mime-version:', 'to:', 'from:' );
		$lower   = strtolower( $header );
		foreach ( $blocked as $prefix ) {
			if ( str_starts_with( $lower, $prefix ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Plugin basename for this plugin.
	 *
	 * @return string
	 */
	public static function plugin_basename(): string {
		if ( defined( 'MPC_CLEARVIBE_WP_FILE' ) ) {
			return plugin_basename( MPC_CLEARVIBE_WP_FILE );
		}

		return 'mpc-clearvibe-wp/mpc-clearvibe-wp.php';
	}

	/**
	 * Application password used for the current request, if any.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $current_app_password = null;

	/**
	 * Capture the application password that authenticated this request.
	 *
	 * @param \WP_User $user Authenticated user.
	 * @param array    $item Application password item.
	 * @return void
	 */
	public static function capture_application_password( $user, $item ): void {
		unset( $user );
		self::$current_app_password = is_array( $item ) ? $item : null;
	}

	/**
	 * Whether the current application password may use an ability.
	 *
	 * Unscoped passwords and cookie logins are unrestricted (WordPress caps still apply).
	 * Passwords created with scopes only allow matching ability names or categories.
	 *
	 * @param string $ability_name Ability name.
	 * @return true|\WP_Error
	 */
	public static function current_app_password_allows( string $ability_name ) {
		if ( ! is_array( self::$current_app_password ) ) {
			return true;
		}

		$app_id = (string) ( self::$current_app_password['app_id'] ?? '' );
		$scopes = self::scopes_from_app_id( $app_id );
		if ( null === $scopes ) {
			return true;
		}

		if ( in_array( '*', $scopes, true ) || in_array( self::ability_namespace(), $scopes, true ) ) {
			return true;
		}

		$category = self::category_from_ability_name( $ability_name );
		foreach ( $scopes as $scope ) {
			if ( $scope === $ability_name || $scope === $category ) {
				return true;
			}
		}

		return new \WP_Error(
			'simple_press_mpc_scope_denied',
			__( 'This application password is not allowed to use this ability.', 'mpc-clearvibe-wp' )
		);
	}

	/**
	 * Parse scopes from an application password app_id.
	 *
	 * @param string $app_id App ID metadata.
	 * @return array<int, string>|null Null when the password is not scoped by this plugin.
	 */
	public static function scopes_from_app_id( string $app_id ) {
		$prefixes = array( 'mpc-clearvibe-wp:', 'simple-press-mpc:' );
		foreach ( $prefixes as $prefix ) {
			if ( ! str_starts_with( $app_id, $prefix ) ) {
				continue;
			}
			$raw = substr( $app_id, strlen( $prefix ) );
			if ( '' === $raw ) {
				return array();
			}
			$scopes = array();
			foreach ( explode( ',', $raw ) as $scope ) {
				$scope = sanitize_text_field( trim( $scope ) );
				if ( '' !== $scope ) {
					$scopes[] = $scope;
				}
			}
			return $scopes;
		}

		return null;
	}

	/**
	 * Sanitize a list of ability scopes.
	 *
	 * @param mixed $scopes Raw scopes.
	 * @return array<int, string>|\WP_Error
	 */
	public static function sanitize_scopes( $scopes ) {
		if ( ! is_array( $scopes ) || array() === $scopes ) {
			return new \WP_Error(
				'simple_press_mpc_missing_scopes',
				__( 'At least one scope is required (category or ability name, or *).', 'mpc-clearvibe-wp' )
			);
		}

		$clean = array();
		foreach ( $scopes as $scope ) {
			$scope = sanitize_text_field( (string) $scope );
			if ( '*' === $scope ) {
				$clean[] = '*';
				continue;
			}
			if ( self::ability_namespace() === $scope ) {
				$clean[] = $scope;
				continue;
			}
			if ( preg_match( '/^[a-z]+$/', $scope ) && in_array( $scope, self::ability_categories(), true ) ) {
				$clean[] = $scope;
				continue;
			}
			if ( preg_match( '/^[a-z0-9-]+\/[a-z0-9-]+$/', $scope ) ) {
				$clean[] = $scope;
				continue;
			}
			return new \WP_Error(
				'simple_press_mpc_invalid_scope',
				__( 'Scopes must be a category (content), an ability name (mpc-clearvibe-wp/content-list-posts), the plugin namespace, or *.', 'mpc-clearvibe-wp' )
			);
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Ability names that require an explicit per-ability confirmation token.
	 *
	 * @return array<int, string>
	 */
	public static function dangerous_abilities(): array {
		$abilities = array(
			'mpc-clearvibe-wp/plugins-upload',
			'mpc-clearvibe-wp/plugins-upload-base64',
			'mpc-clearvibe-wp/plugins-delete',
			'mpc-clearvibe-wp/plugins-switch',
			'mpc-clearvibe-wp/plugins-activate',
			'mpc-clearvibe-wp/plugins-deactivate',
			'mpc-clearvibe-wp/plugins-update',
			'mpc-clearvibe-wp/plugins-install-directory',
			'mpc-clearvibe-wp/plugins-set-auto-updates',
			'mpc-clearvibe-wp/themes-activate',
			'mpc-clearvibe-wp/themes-install',
			'mpc-clearvibe-wp/themes-install-zip',
			'mpc-clearvibe-wp/themes-delete',
			'mpc-clearvibe-wp/themes-update',
			'mpc-clearvibe-wp/users-delete',
			'mpc-clearvibe-wp/users-create-restricted-application-password',
			'mpc-clearvibe-wp/users-revoke-current-application-password',
			'mpc-clearvibe-wp/options-update',
			'mpc-clearvibe-wp/options-delete',
			'mpc-clearvibe-wp/options-add',
			'mpc-clearvibe-wp/system-toggle-debug',
			'mpc-clearvibe-wp/system-delete-transient',
			'mpc-clearvibe-wp/system-run-cron-event',
			'mpc-clearvibe-wp/tools-export',
			'mpc-clearvibe-wp/multisite-delete-site',
			'mpc-clearvibe-wp/multisite-archive-site',
			'mpc-clearvibe-wp/snippets-create',
			'mpc-clearvibe-wp/snippets-update',
			'mpc-clearvibe-wp/snippets-delete',
			'mpc-clearvibe-wp/snippets-activate',
			'mpc-clearvibe-wp/options-patch',
			'mpc-clearvibe-wp/system-search-replace',
			'mpc-clearvibe-wp/system-update-core',
			'mpc-clearvibe-wp/system-update-db',
			'mpc-clearvibe-wp/system-set-permalink-structure',
			'mpc-clearvibe-wp/system-create-post-type',
			'mpc-clearvibe-wp/system-delete-post-type',
			'mpc-clearvibe-wp/taxonomy-create',
			'mpc-clearvibe-wp/taxonomy-delete',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_dangerous_abilities', $abilities );
			if ( is_array( $filtered ) ) {
				$abilities = array_values( array_unique( $filtered ) );
			}
		}

		return $abilities;
	}

	/**
	 * Whether an ability requires an explicit confirmation token.
	 *
	 * @param string $ability_name Ability name.
	 * @return bool
	 */
	public static function is_dangerous_ability( string $ability_name ): bool {
		return in_array( $ability_name, self::dangerous_abilities(), true );
	}

	/**
	 * Input schema property for dangerous-action confirmation.
	 *
	 * @param string $ability_name Ability name.
	 * @return array
	 */
	public static function confirmation_input_schema_property( string $ability_name ): array {
		return array(
			'confirm_dangerous_action' => array(
				'type'        => 'string',
				/* translators: %s: ability name */
				'description' => sprintf( __( 'Confirmation token. Set this to "%s", or to an approved operation id (op_...) after an admin approves a request created with request_approval=true.', 'mpc-clearvibe-wp' ), $ability_name ),
			),
		);
	}

	/**
	 * Ability names that write plugin or theme code to the filesystem.
	 *
	 * @return array<int, string>
	 */
	public static function code_write_abilities(): array {
		$abilities = array(
			'mpc-clearvibe-wp/plugins-upload',
			'mpc-clearvibe-wp/plugins-upload-base64',
			'mpc-clearvibe-wp/plugins-delete',
			'mpc-clearvibe-wp/plugins-switch',
			'mpc-clearvibe-wp/themes-delete',
			'mpc-clearvibe-wp/themes-update',
			'mpc-clearvibe-wp/themes-install',
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_code_write_abilities', $abilities );
			if ( is_array( $filtered ) ) {
				$abilities = array_values( array_unique( $filtered ) );
			}
		}

		return $abilities;
	}

	/**
	 * Whether an ability writes plugin or theme code to the filesystem.
	 *
	 * @param string $ability_name Ability name.
	 * @return bool
	 */
	public static function is_code_write_ability( string $ability_name ): bool {
		return in_array( $ability_name, self::code_write_abilities(), true );
	}

	/**
	 * Check whether plugin/theme code writes are enabled for MCP.
	 *
	 * @param string $ability_name Ability name.
	 * @return true|\WP_Error
	 */
	public static function require_code_write_enabled( string $ability_name ) {
		$enabled = defined( 'MPC_CLEARVIBE_WP_ENABLE_PLUGIN_CODE_WRITES' ) && true === MPC_CLEARVIBE_WP_ENABLE_PLUGIN_CODE_WRITES;

		if ( function_exists( 'apply_filters' ) ) {
			$enabled = (bool) apply_filters( 'mpc_clearvibe_wp_enable_code_writes', $enabled, $ability_name );
		}

		if ( $enabled ) {
			return true;
		}

		return new \WP_Error(
			'simple_press_mpc_code_writes_disabled',
			/* translators: 1: ability name, 2: constant name */
			sprintf( __( 'High-risk code write ability "%1$s" is disabled by default. Define %2$s as true in trusted server-side configuration to enable it.', 'mpc-clearvibe-wp' ), $ability_name, 'MPC_CLEARVIBE_WP_ENABLE_PLUGIN_CODE_WRITES' )
		);
	}

	/**
	 * Whether a plugin update is allowed by a registered update-policy adapter.
	 *
	 * Site admins can register a neutral update-policy adapter via the
	 * `mpc_clearvibe_wp_plugin_update_allowed_by_policy` filter. This lets
	 * trusted manifest-gated updates proceed without enabling the global
	 * arbitrary-code-write opt-in.
	 *
	 * @param string $plugin_file Plugin file path (e.g. "akismet/akismet.php").
	 * @return bool
	 */
	public static function is_policy_allowed_plugin_update( string $plugin_file ): bool {
		if ( ! function_exists( 'apply_filters' ) ) {
			return false;
		}

		return true === apply_filters( 'mpc_clearvibe_wp_plugin_update_allowed_by_policy', false, $plugin_file );
	}

	/**
	 * Require either the global code-write opt-in or a manifest-gated
	 * update policy for a specific plugin update.
	 *
	 * @param string $ability_name Ability name.
	 * @param string $plugin_file  Plugin file path.
	 * @return true|\WP_Error
	 */
	public static function require_plugin_update_allowed( string $ability_name, string $plugin_file ) {
		if ( self::is_code_write_enabled( $ability_name ) || self::is_policy_allowed_plugin_update( $plugin_file ) ) {
			return true;
		}

		return self::require_code_write_enabled( $ability_name );
	}

	/**
	 * Whether the global code-write opt-in is enabled (no error on failure).
	 *
	 * @param string $ability_name Ability name.
	 * @return bool
	 */
	public static function is_code_write_enabled( string $ability_name ): bool {
		$enabled = defined( 'MPC_CLEARVIBE_WP_ENABLE_PLUGIN_CODE_WRITES' ) && true === MPC_CLEARVIBE_WP_ENABLE_PLUGIN_CODE_WRITES;

		if ( function_exists( 'apply_filters' ) ) {
			$enabled = (bool) apply_filters( 'mpc_clearvibe_wp_enable_code_writes', $enabled, $ability_name );
		}

		return $enabled;
	}

	/**
	 * Whether a directory tree contains only empty subdirectories.
	 *
	 * @param string $directory Absolute directory path.
	 * @return bool
	 */
	public static function is_empty_directory_tree( string $directory ): bool {
		if ( ! is_dir( $directory ) ) {
			return false;
		}

		$items = @scandir( $directory );
		if ( false === $items ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$path = trailingslashit( $directory ) . $item;
			if ( is_dir( $path ) ) {
				if ( ! self::is_empty_directory_tree( $path ) ) {
					return false;
				}
				continue;
			}

			return false;
		}

		return true;
	}

	/**
	 * Delete an empty directory tree using the WP_Filesystem API.
	 *
	 * @param string $directory Absolute directory path.
	 * @return bool
	 */
	public static function delete_empty_directory_tree( string $directory ): bool {
		if ( ! is_dir( $directory ) ) {
			return false;
		}

		$items = @scandir( $directory );
		if ( false === $items ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$path = trailingslashit( $directory ) . $item;
			if ( ! is_dir( $path ) || ! self::delete_empty_directory_tree( $path ) ) {
				return false;
			}
		}

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		WP_Filesystem();
		global $wp_filesystem;

		if ( ! $wp_filesystem ) {
			return false;
		}

		return (bool) $wp_filesystem->rmdir( $directory );
	}

	/**
	 * Encrypt an application password with a libsodium sealed box.
	 *
	 * @param string $password          Plaintext password.
	 * @param string $public_key_base64 Base64-encoded public key.
	 * @return string|\WP_Error base64-encoded sealed box on success.
	 */
	public static function seal_application_password( string $password, string $public_key_base64 ) {
		if ( ! function_exists( 'sodium_base642bin' ) || ! function_exists( 'sodium_crypto_box_seal' ) ) {
			return new \WP_Error(
				'simple_press_mpc_sodium_unavailable',
				__( 'libsodium is not available. Provide a different recipient or use plaintext delivery.', 'mpc-clearvibe-wp' )
			);
		}

		$public_key = sodium_base642bin( $public_key_base64, SODIUM_BASE64_VARIANT_ORIGINAL );
		if ( false === $public_key || SODIUM_CRYPTO_BOX_PUBLICKEYBYTES !== strlen( $public_key ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_public_key',
				__( 'Invalid public key. It must be a base64-encoded libsodium public key (32 bytes).', 'mpc-clearvibe-wp' )
			);
		}

		$sealed = sodium_crypto_box_seal( $password, $public_key );
		if ( false === $sealed ) {
			return new \WP_Error(
				'simple_press_mpc_seal_failed',
				__( 'Failed to seal the application password.', 'mpc-clearvibe-wp' )
			);
		}

		return sodium_bin2base64( $sealed, SODIUM_BASE64_VARIANT_ORIGINAL );
	}

	/**
	 * Check whether the dangerous-action confirmation token is present and correct.
	 *
	 * @param string $ability_name Ability name.
	 * @param mixed  $input        Ability input.
	 * @return true|\WP_Error
	 */
	public static function require_confirmation( string $ability_name, $input, ?callable $execute_callback = null, bool $previewable = false ) {
		// Inside a detached job the confirmation was already verified at
		// enqueue time; this flag is server-side only and cannot be forged
		// through input.
		if ( class_exists( 'MPC_ClearVibe_WP_Jobs' ) && MPC_ClearVibe_WP_Jobs::is_executing_job() ) {
			return true;
		}

		// The dangerous list is filterable — consult it again at execution time
		// so removing a name after registration still bypasses the gate. The
		// wrapper itself is added at registration time, which is one-shot and
		// lazy, so the wrap decision cannot rely on the live list alone.
		if ( ! self::is_dangerous_ability( $ability_name ) ) {
			return true;
		}
		if ( function_exists( 'apply_filters' ) && apply_filters( 'mpc_clearvibe_wp_bypass_dangerous_confirmation', false, $ability_name ) ) {
			return true;
		}

		$input         = is_array( $input ) ? $input : array();
		$token         = isset( $input['confirm_dangerous_action'] ) ? (string) $input['confirm_dangerous_action'] : '';
		$has_approvals = class_exists( 'MPC_ClearVibe_WP_Approvals' );

		if ( $token === $ability_name ) {
			if ( $has_approvals && MPC_ClearVibe_WP_Approvals::is_required() ) {
				return new \WP_Error(
					'simple_press_mpc_approval_required',
					__( 'This site requires out-of-band admin approval for dangerous abilities. Call again with request_approval=true to create an approval request.', 'mpc-clearvibe-wp' ),
					array( 'cause' => 'approval_flow' )
				);
			}
			return true;
		}

		// Approval requests and op ids are handled by the execute gate where
		// WP_Error details survive — execute()-level permission errors are
		// swallowed into a generic ability_invalid_permissions.
		if ( $has_approvals && ( ! empty( $input['request_approval'] ) || ( '' !== $token && MPC_ClearVibe_WP_Approvals::is_op_token( $token ) ) ) ) {
			return true;
		}

		return new \WP_Error(
			'simple_press_mpc_confirmation_required',
			/* translators: 1: ability name, 2: confirmation parameter name */
			sprintf( __( 'High-risk ability "%1$s" requires explicit confirmation. Set %2$s to "%1$s" to proceed, or pass request_approval=true to ask a site admin to approve the operation.', 'mpc-clearvibe-wp' ), $ability_name, 'confirm_dangerous_action' )
		);
	}

	/**
	 * Option name for the global dry-run toggle.
	 *
	 * @return string
	 */
	public static function dry_run_option_name(): string {
		return 'simple_press_mpc_dry_run_enabled';
	}

	/**
	 * Whether dry-run mode is enabled globally in the admin.
	 *
	 * @return bool
	 */
	public static function is_dry_run_enabled(): bool {
		return (bool) get_option( self::dry_run_option_name(), 0 );
	}

	/**
	 * Whether a specific ability input requests a dry run.
	 *
	 * Requires the global toggle to be on, otherwise the parameter is ignored.
	 *
	 * @param mixed $input Ability input.
	 * @return bool
	 */
	public static function is_dry_run_request( $input ): bool {
		if ( ! self::is_dry_run_enabled() && ! self::$force_dry_run ) {
			return false;
		}

		$input = is_array( $input ) ? $input : array();
		return ! empty( $input['dry_run'] );
	}

	/**
	 * Internal flag: when true, dry-run requests are honored regardless of
	 * the global dry-run option. Set by the approval flow while generating
	 * operation previews so a preview never writes.
	 *
	 * @var bool
	 */
	public static $force_dry_run = false;

	/**
	 * Redact secret-looking values from an ability input before storing it
	 * in audit logs or approval records.
	 *
	 * @param mixed $input Ability input.
	 * @return mixed Redacted input.
	 */
	public static function redact_input( $input ) {
		if ( ! is_array( $input ) ) {
			return $input;
		}

		$redact_key_pattern = '/pass|secret|token|key|credential|nonce|salt|auth/i';
		$out                = array();
		foreach ( $input as $key => $value ) {
			if ( is_string( $key ) && preg_match( $redact_key_pattern, $key ) ) {
				$out[ $key ] = '***';
			} elseif ( is_array( $value ) ) {
				$out[ $key ] = self::redact_input( $value );
			} elseif ( is_string( $value ) && strlen( $value ) > 500 ) {
				$out[ $key ] = substr( $value, 0, 500 ) . '…';
			} else {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Default capability required for MCP transport-level access.
	 *
	 * Site admins can override this with the
	 * `mpc_clearvibe_wp_transport_capability` filter, e.g. to require
	 * `edit_posts` instead of `manage_options` for read-heavy sites.
	 *
	 * @return string
	 */
	public static function transport_capability(): string {
		$cap = 'manage_options';
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_transport_capability', $cap );
			if ( is_string( $filtered ) && '' !== $filtered ) {
				$cap = $filtered;
			}
		}
		return $cap;
	}

	/**
	 * Default capability required for the MCP execute-ability endpoint.
	 *
	 * Defaults to the transport capability but can be narrowed with the
	 * `mpc_clearvibe_wp_execute_capability` filter.
	 *
	 * @return string
	 */
	public static function execute_capability(): string {
		$cap = self::transport_capability();
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'mpc_clearvibe_wp_execute_capability', $cap );
			if ( is_string( $filtered ) && '' !== $filtered ) {
				$cap = $filtered;
			}
		}
		return $cap;
	}

	/**
	 * Valid error cause categories.
	 *
	 * @return array<int, string>
	 */
	public static function error_causes(): array {
		return array(
			'security_gate',    // Blocked by a security policy (disabled category, dangerous confirm, code-write gate).
			'approval_flow',   // Requires human approval that was not provided.
			'host_environment', // Hosting limitation (DISALLOW_FILE_MODS, no proc_open, etc.).
			'not_found',        // The target object does not exist.
			'validation',       // Input failed validation.
			'permission',       // Current user lacks the required capability.
			'conflict',         // State conflict (already exists, write lock held, drift).
			'rate_limit',       // Too many requests.
			'server_error',     // Unexpected server-side failure.
		);
	}

	/**
	 * Create a structured WP_Error with an error contract.
	 *
	 * Every WP_Error returned from an ability callback should use this
	 * helper so that MCP clients receive consistent, machine-readable
	 * error metadata alongside the human-readable message.
	 *
	 * The error data array contains:
	 *  - `cause`    (string)  Semantic reason category (enum, see error_causes()).
	 *  - `retry_ok` (bool)    Whether retrying the same request could succeed.
	 *  - `status`   (int)     HTTP status code for REST compatibility.
	 *
	 * @param string $code     Error code (short snake_case identifier).
	 * @param string $message  Human-readable error message.
	 * @param string $cause    Semantic cause from error_causes().
	 * @param bool   $retry_ok Whether a retry of the same call could succeed.
	 * @param int    $status   HTTP status code.
	 * @return \WP_Error
	 */
	public static function error( string $code, string $message, string $cause = 'server_error', bool $retry_ok = false, int $status = 500 ): \WP_Error {
		$valid = self::error_causes();
		if ( ! in_array( $cause, $valid, true ) ) {
			$cause = 'server_error';
		}

		return new \WP_Error(
			$code,
			$message,
			array(
				'cause'    => $cause,
				'retry_ok' => $retry_ok,
				'status'   => $status,
			)
		);
	}

	/**
	 * Lint block markup against the design-token rules (AGENTS.md "Content & Design Work").
	 *
	 * Flags two classes of dirty markup:
	 *  - hex colors in style.color.* that already exist as palette slugs
	 *  - a spacing signature (padding + border-radius) repeated >= 3 times
	 *
	 * @param string $content Block markup.
	 * @return array<int, array{code: string, message: string}> Warnings (empty when clean).
	 */
	public static function design_lint_blocks( string $content ): array {
		$warnings = array();

		if ( '' === trim( $content ) || false === strpos( $content, '<!-- wp:' ) ) {
			return $warnings;
		}

		$palette_hex = self::palette_hex_map();
		$hex_hits    = array();
		$spacing_sig = array();

		foreach ( parse_blocks( $content ) as $block ) {
			self::design_lint_walk( $block, $palette_hex, $hex_hits, $spacing_sig );
		}

		foreach ( $hex_hits as $hex => $info ) {
			$warnings[] = array(
				'code'    => 'hex_matches_palette',
				'message' => sprintf(
					/* translators: 1: hex color, 2: palette slug, 3: block names */
					__( 'Inline color %1$s duplicates palette slug "%2$s" (used in: %3$s). Use the preset instead.', 'mpc-clearvibe-wp' ),
					$hex,
					$info['slug'],
					implode( ', ', array_slice( $info['blocks'], 0, 5 ) )
				),
			);
		}

		foreach ( $spacing_sig as $sig => $count ) {
			if ( $count >= 3 ) {
				$warnings[] = array(
					'code'    => 'repeated_spacing_signature',
					'message' => sprintf(
						/* translators: 1: spacing signature, 2: count */
						__( 'Spacing signature "%1$s" repeats %2$d times — extract a shared class or block style.', 'mpc-clearvibe-wp' ),
						$sig,
						$count
					),
				);
			}
		}

		$serialization = self::serialization_lint( $content );
		if ( null !== $serialization ) {
			$warnings[] = $serialization;
		}

		foreach ( self::block_markup_lint( $content ) as $w ) {
			$warnings[] = $w;
		}

		return $warnings;
	}

	/**
	 * Editor-visible markup checks the PHP serializer cannot catch.
	 *
	 * serialize_block() re-emits stored innerHTML verbatim — a block's save()
	 * output only exists in JS — so attr/markup mismatches (the "Attempt
	 * recovery" class of bugs) need explicit rules. Covers the failure modes
	 * observed in production: wrong/missing has-* classes on buttons, missing
	 * has-alpha-channel-opacity on colored separators, missing flex-basis on
	 * sized columns, duplicated style properties and class names.
	 *
	 * @param string $content Block markup.
	 * @return array<int, array{code: string, message: string}>
	 */
	public static function block_markup_lint( string $content ): array {
		$warnings = array();
		foreach ( parse_blocks( $content ) as $block ) {
			self::block_markup_lint_walk( $block, $warnings );
		}
		return $warnings;
	}

	/**
	 * Recursively check one parsed block's innerHTML against its attrs.
	 *
	 * @param array<string, mixed>                          $block    Parsed block.
	 * @param array<int, array{code: string, message: string}> $warnings Accumulator.
	 * @return void
	 */
	private static function block_markup_lint_walk( array $block, array &$warnings ): void {
		$name  = (string) ( $block['blockName'] ?? '' );
		$html  = (string) ( $block['innerHTML'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

		if ( preg_match_all( '/\sstyle="([^"]*)"/i', $html, $sm ) ) {
			foreach ( $sm[1] as $style ) {
				$props = array();
				foreach ( explode( ';', (string) $style ) as $decl ) {
					$prop = strtolower( trim( (string) ( strstr( $decl, ':', true ) ?: '' ) ) );
					if ( '' !== $prop ) {
						$props[ $prop ] = ( $props[ $prop ] ?? 0 ) + 1;
					}
				}
				$dups = array_keys( array_filter( $props, fn( int $c ): bool => $c > 1 ) );
				if ( $dups ) {
					$warnings[] = array(
						'code'    => 'duplicate_style_property',
						'message' => sprintf(
							/* translators: 1: block name, 2: comma-separated CSS properties */
							__( 'Block "%1$s" repeats inline style properties: %2$s. The editor will flag this block for recovery.', 'mpc-clearvibe-wp' ),
							$name,
							implode( ', ', $dups )
						),
					);
				}
			}
		}

		if ( preg_match_all( '/\sclass="([^"]*)"/i', $html, $cm ) ) {
			foreach ( $cm[1] as $classes ) {
				$list  = preg_split( '/\s+/', trim( (string) $classes ) ) ?: array();
				$dups  = array_keys( array_filter( array_count_values( $list ), fn( int $c ): bool => $c > 1 ) );
				if ( $dups ) {
					$warnings[] = array(
						'code'    => 'duplicate_class_name',
						'message' => sprintf(
							/* translators: 1: block name, 2: comma-separated class names */
							__( 'Block "%1$s" repeats class names: %2$s.', 'mpc-clearvibe-wp' ),
							$name,
							implode( ', ', $dups )
						),
					);
				}
			}
		}

		if ( 'core/button' === $name && preg_match( '/<a[^>]*\sclass="([^"]*)"/i', $html, $am ) ) {
			$expected  = array( 'wp-block-button__link' );
			$style     = isset( $attrs['style'] ) && is_array( $attrs['style'] ) ? $attrs['style'] : array();
			$has_text  = isset( $attrs['textColor'] ) || isset( $style['color']['text'] );
			$has_bg    = isset( $attrs['backgroundColor'] ) || isset( $style['color']['background'] );
			if ( isset( $attrs['textColor'] ) ) {
				$expected[] = 'has-' . sanitize_key( (string) $attrs['textColor'] ) . '-color';
			}
			if ( isset( $attrs['backgroundColor'] ) ) {
				$expected[] = 'has-' . sanitize_key( (string) $attrs['backgroundColor'] ) . '-background-color';
			}
			if ( $has_text ) {
				$expected[] = 'has-text-color';
			}
			if ( $has_bg ) {
				$expected[] = 'has-background';
			}
			if ( isset( $attrs['fontSize'] ) || isset( $attrs['style']['typography']['fontSize'] ) ) {
				$expected[] = 'has-custom-font-size';
			}
			// Note: width attr puts has-custom-width on the wrapper div, not the link.
			$expected[] = 'wp-element-button';

			$actual = preg_split( '/\s+/', trim( (string) $am[1] ) ) ?: array();
			if ( $actual !== $expected ) {
				$warnings[] = array(
					'code'    => 'button_link_class_mismatch',
					'message' => sprintf(
						/* translators: 1: expected class list, 2: actual class list */
						__( 'core/button link classes are not what save() would emit. Expected "%1$s", saw "%2$s".', 'mpc-clearvibe-wp' ),
						implode( ' ', $expected ),
						implode( ' ', $actual )
					),
				);
			}
		}

		if ( 'core/separator' === $name
			&& ( isset( $attrs['backgroundColor'] ) || isset( $attrs['textColor'] ) || isset( $attrs['style']['color'] ) )
			&& false === strpos( $html, 'has-alpha-channel-opacity' )
		) {
			$warnings[] = array(
				'code'    => 'separator_missing_alpha_channel',
				'message' => __( 'core/separator with color attrs must carry has-alpha-channel-opacity — the editor adds it unconditionally.', 'mpc-clearvibe-wp' ),
			);
		}

		if ( 'core/column' === $name && isset( $attrs['width'] ) && false === strpos( $html, 'flex-basis' ) ) {
			$warnings[] = array(
				'code'    => 'column_missing_flex_basis',
				'message' => sprintf(
					/* translators: %s: column width value */
					__( 'core/column has width="%s" but its div lacks style="flex-basis:..." — save() would emit it.', 'mpc-clearvibe-wp' ),
					(string) $attrs['width']
				),
			);
		}

		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			self::block_markup_lint_walk( $inner, $warnings );
		}
	}

	/**
	 * Check whether block markup is in canonical serialized form — the same
	 * invariant the editor checks when it reports "This block contains
	 * unexpected or invalid content" / "Attempt recovery".
	 *
	 * Re-serializes the parsed block tree and compares after normalizing
	 * comment-attribute JSON and serializer-generated whitespace. Catches
	 * wrong has-* class sets/order, missing has-alpha-channel-opacity,
	 * missing flex-basis on sized columns, duplicated inline styles, etc.
	 *
	 * @param string $content Block markup.
	 * @return array{code: string, message: string}|null Warning or null when canonical.
	 */
	public static function serialization_lint( string $content ): ?array {
		$canonical = serialize_blocks( parse_blocks( $content ) );
		$norm_in   = self::normalize_block_markup( $content );
		$norm_out  = self::normalize_block_markup( $canonical );

		if ( $norm_in === $norm_out ) {
			return null;
		}

		return array(
			'code'    => 'non_canonical_markup',
			'message' => sprintf(
				/* translators: %s: block name nearest to the first divergence */
				__( 'Block markup is not in canonical serialized form — the editor would flag it for recovery. First divergence near block "%s". Rebuild content via parse_blocks/serialize_blocks instead of editing raw markup.', 'mpc-clearvibe-wp' ),
				self::first_diverging_block( $norm_in, $norm_out )
			),
		);
	}

	/**
	 * Normalize block markup so that only editor-visible differences remain.
	 *
	 * The editor validates the generated HTML, not the JSON formatting inside
	 * block comments — so comment attributes are re-encoded canonically and
	 * whitespace between block delimiters (which the serializer generates)
	 * is collapsed.
	 *
	 * @param string $markup Block markup.
	 * @return string
	 */
	private static function normalize_block_markup( string $markup ): string {
		$markup = str_replace( array( "\r\n", "\r" ), "\n", trim( $markup ) );

		$markup = preg_replace_callback(
			'/<!--\s+(\/)?wp:([a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+)(\s+(\{.*\}))?\s*(\/)?\s*-->/s',
			function ( array $m ): string {
				$close = $m[1] ?? '';
				$attrs = isset( $m[4] ) ? json_decode( $m[4], true ) : null;
				$json  = is_array( $attrs ) ? ' ' . wp_json_encode( $attrs ) : ( isset( $m[4] ) ? ' ' . $m[4] : '' );
				$void  = isset( $m[5] ) && '' !== $m[5] ? ' /' : '';
				return '<!-- ' . $close . 'wp:' . $m[2] . $json . $void . ' -->';
			},
			$markup
		);

		return (string) preg_replace( '/(?<=-->)\s+(?=<!--)/', '', (string) $markup );
	}

	/**
	 * Find the block name nearest to the first byte difference.
	 *
	 * @param string $a Normalized input markup.
	 * @param string $b Normalized canonical markup.
	 * @return string
	 */
	private static function first_diverging_block( string $a, string $b ): string {
		$len = min( strlen( $a ), strlen( $b ) );
		$i   = 0;
		while ( $i < $len && $a[ $i ] === $b[ $i ] ) {
			++$i;
		}
		if ( preg_match_all( '/wp:([a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+)/', substr( $a, 0, $i ), $m ) ) {
			return (string) end( $m[1] );
		}
		return 'unknown';
	}

	/**
	 * Recursively inspect a parsed block tree for design-lint findings.
	 *
	 * @param array $block       Parsed block.
	 * @param array $palette_hex Hex => slug map.
	 * @param array $hex_hits    Accumulator for palette-duplicate hexes.
	 * @param array $spacing_sig Accumulator for spacing signatures.
	 * @return void
	 */
	private static function design_lint_walk( array $block, array $palette_hex, array &$hex_hits, array &$spacing_sig ): void {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$style = isset( $attrs['style'] ) && is_array( $attrs['style'] ) ? $attrs['style'] : array();
		$name  = $block['blockName'] ?? 'unknown';

		if ( isset( $style['color'] ) && is_array( $style['color'] ) ) {
			foreach ( array( 'text', 'background' ) as $kind ) {
				$val = isset( $style['color'][ $kind ] ) ? strtolower( (string) $style['color'][ $kind ] ) : '';
				if ( '' !== $val && preg_match( '/^#[0-9a-f]{3,8}$/', $val ) && isset( $palette_hex[ $val ] ) ) {
					if ( ! isset( $hex_hits[ $val ] ) ) {
						$hex_hits[ $val ] = array( 'slug' => $palette_hex[ $val ], 'blocks' => array() );
					}
					$hex_hits[ $val ]['blocks'][] = $name;
				}
			}
		}

		if ( isset( $style['spacing']['padding'] ) && is_array( $style['spacing']['padding'] ) ) {
			$pad  = wp_json_encode( $style['spacing']['padding'] );
			$rad  = isset( $style['border']['radius'] ) && ! is_array( $style['border']['radius'] ) ? (string) $style['border']['radius'] : '';
			$sig  = 'padding:' . $pad . '|radius:' . $rad;
			$spacing_sig[ $sig ] = ( $spacing_sig[ $sig ] ?? 0 ) + 1;
		}

		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			self::design_lint_walk( $inner, $palette_hex, $hex_hits, $spacing_sig );
		}
	}

	/**
	 * Build a normalized hex => slug map from the merged palette (theme + user styles).
	 *
	 * @return array<string, string>
	 */
	public static function palette_hex_map(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		$cache = array();
		if ( ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			return $cache;
		}

		$merged = \WP_Theme_JSON_Resolver::get_merged_data();
		$raw    = $merged->get_raw_data();
		$sets   = array(
			$raw['settings']['color']['palette']['default'] ?? array(),
			$raw['settings']['color']['palette']['theme'] ?? array(),
			$raw['settings']['color']['palette']['custom'] ?? array(),
			$raw['settings']['color']['palette'] ?? array(),
		);
		foreach ( $sets as $set ) {
			if ( ! is_array( $set ) ) {
				continue;
			}
			foreach ( $set as $color ) {
				if ( is_array( $color ) && isset( $color['color'], $color['slug'] ) ) {
					$cache[ strtolower( (string) $color['color'] ) ] = (string) $color['slug'];
				}
			}
		}

		return $cache;
	}
}
