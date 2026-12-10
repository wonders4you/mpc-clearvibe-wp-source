<?php
/**
 * MPC-ClearVibe-WP
 * Copyright (C) 2024-2026 Tomasz Urban (https://wonders4you.com/)
 *
 * MCP Resources: passive data sources with URIs.
 *
 * Resources are read-only data that AI clients can read for context
 * without "calling" them as tools. Each resource has a URI that the
 * client uses to identify and retrieve the data.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MCP resource abilities.
 */
class MPC_ClearVibe_WP_Resources {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		$abilities = array(
			'mpc-clearvibe-wp/resources-site-info'   => self::site_info_resource(),
			'mpc-clearvibe-wp/resources-post'         => self::post_resource(),
			'mpc-clearvibe-wp/resources-posts'        => self::posts_resource(),
			'mpc-clearvibe-wp/resources-page'         => self::page_resource(),
			'mpc-clearvibe-wp/resources-media'        => self::media_resource(),
			'mpc-clearvibe-wp/resources-user'         => self::user_resource(),
			'mpc-clearvibe-wp/resources-option'       => self::option_resource(),
			'mpc-clearvibe-wp/resources-categories'   => self::categories_resource(),
			'mpc-clearvibe-wp/resources-comments'     => self::comments_resource(),
			'mpc-clearvibe-wp/resources-plugins'      => self::plugins_resource(),
			'mpc-clearvibe-wp/resources-themes'       => self::themes_resource(),
			'mpc-clearvibe-wp/resources-active-theme' => self::active_theme_resource(),
		);

		// MCP Adapter 0.6.x may pass null input when reading resources
		// (especially static ones with no URI parameters). The Abilities
		// API validates input_schema before the callback runs, so a strict
		// `type: object` rejects null with ability_invalid_input. Accept
		// null and array in addition to object — callbacks normalize to
		// array() and handle missing parameters gracefully.
		foreach ( $abilities as $name => &$ability ) {
			if ( isset( $ability['input_schema'] ) && is_array( $ability['input_schema'] ) ) {
				$ability['input_schema']['type'] = array( 'object', 'array', 'null' );
			}
			// Mark resources with {param} in URI as resource templates
			// so the MCP adapter can register them as resourceTemplates
			// (MCP spec) rather than static resources with literal {id}.
			if ( isset( $ability['meta']['mcp']['uri'] ) ) {
				$uri = $ability['meta']['mcp']['uri'];
				if ( false !== strpos( $uri, '{' ) && false !== strpos( $uri, '}' ) ) {
					$ability['meta']['mcp']['uriTemplate'] = true;
				}
			}
		}

		return $abilities;
	}

	/**
	 * Common meta for resources.
	 *
	 * @param string $uri      Resource URI.
	 * @param float  $priority Priority (0.0–1.0).
	 * @return array
	 */
	private static function resource_meta( string $uri, float $priority = 0.5 ): array {
		return array(
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array(
				'type'        => 'resource',
				'uri'         => $uri,
				'annotations' => array(
					'audience' => array( 'user', 'assistant' ),
					'priority' => $priority,
				),
			),
		);
	}

	/**
	 * Site info resource.
	 *
	 * URI: wordpress://site/info
	 *
	 * @return array
	 */
	private static function site_info_resource(): array {
		return array(
			'label'               => __( 'Site Info Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides site configuration data: name, description, URL, language, timezone, and WordPress version. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'           => array( 'type' => 'boolean' ),
					'name'              => array( 'type' => 'string' ),
					'description'       => array( 'type' => 'string' ),
					'url'               => array( 'type' => 'string' ),
					'language'          => array( 'type' => 'string' ),
					'timezone'          => array( 'type' => 'string' ),
					'wordpress_version' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_site_info' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'read' ),
			'meta'                => self::resource_meta( 'wordpress://site/info', 0.9 ),
		);
	}

	/**
	 * Post resource.
	 *
	 * URI: wordpress://posts/{id}
	 *
	 * @return array
	 */
	private static function post_resource(): array {
		return array(
			'label'               => __( 'Post Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides the full content of a single post by ID. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Post ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'integer' ),
					'title'   => array( 'type' => 'string' ),
					'content' => array( 'type' => 'string' ),
					'excerpt' => array( 'type' => 'string' ),
					'status'  => array( 'type' => 'string' ),
					'url'     => array( 'type' => 'string' ),
					'author'  => array( 'type' => 'integer' ),
					'date'    => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'id' ),
			'meta'                => self::resource_meta( 'wordpress://posts/{id}', 0.8 ),
		);
	}

	/**
	 * Posts list resource.
	 *
	 * URI: wordpress://posts
	 *
	 * @return array
	 */
	private static function posts_resource(): array {
		return array(
			'label'               => __( 'Posts Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides a list of published posts with titles, URLs, and dates. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Number of posts to return (max 50).', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 50,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'total'   => array( 'type' => 'integer' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'    => array( 'type' => 'integer' ),
								'title' => array( 'type' => 'string' ),
								'url'   => array( 'type' => 'string' ),
								'date'  => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_posts' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'read' ),
			'meta'                => self::resource_meta( 'wordpress://posts', 0.7 ),
		);
	}

	/**
	 * Page resource.
	 *
	 * URI: wordpress://pages/{id}
	 *
	 * @return array
	 */
	private static function page_resource(): array {
		return array(
			'label'               => __( 'Page Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides the full content of a single page by ID. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Page ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'integer' ),
					'title'   => array( 'type' => 'string' ),
					'content' => array( 'type' => 'string' ),
					'status'  => array( 'type' => 'string' ),
					'url'     => array( 'type' => 'string' ),
					'date'    => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_page' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_page', 'id' ),
			'meta'                => self::resource_meta( 'wordpress://pages/{id}', 0.8 ),
		);
	}

	/**
	 * Media resource.
	 *
	 * URI: wordpress://media/{id}
	 *
	 * @return array
	 */
	private static function media_resource(): array {
		return array(
			'label'               => __( 'Media Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides metadata for a media attachment by ID: URL, MIME type, alt text, title, and dimensions. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Attachment ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'id'        => array( 'type' => 'integer' ),
					'title'     => array( 'type' => 'string' ),
					'url'       => array( 'type' => 'string' ),
					'mime_type' => array( 'type' => 'string' ),
					'alt'       => array( 'type' => 'string' ),
					'width'     => array( 'type' => 'integer' ),
					'height'    => array( 'type' => 'integer' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_media' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'upload_files' ),
			'meta'                => self::resource_meta( 'wordpress://media/{id}', 0.6 ),
		);
	}

	/**
	 * User resource.
	 *
	 * URI: wordpress://users/{id}
	 *
	 * @return array
	 */
	private static function user_resource(): array {
		return array(
			'label'               => __( 'User Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides public profile data for a user by ID: display name, login, roles, and registered date. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'User ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'      => array( 'type' => 'boolean' ),
					'id'           => array( 'type' => 'integer' ),
					'display_name' => array( 'type' => 'string' ),
					'login'        => array( 'type' => 'string' ),
					'roles'        => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'registered'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_user' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'list_users' ),
			'meta'                => self::resource_meta( 'wordpress://users/{id}', 0.5 ),
		);
	}

	/**
	 * Option resource.
	 *
	 * URI: wordpress://options/{key}
	 *
	 * @return array
	 */
	private static function option_resource(): array {
		return array(
			'label'               => __( 'Option Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides the value of a WordPress option by key. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'key' => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'key'     => array( 'type' => 'string' ),
					'value'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::resource_meta( 'wordpress://options/{key}', 0.4 ),
		);
	}

	/**
	 * Categories resource.
	 *
	 * URI: wordpress://categories
	 *
	 * @return array
	 */
	private static function categories_resource(): array {
		return array(
			'label'               => __( 'Categories Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides a list of all categories with IDs, names, slugs, and post counts. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'         => array( 'type' => 'integer' ),
								'name'       => array( 'type' => 'string' ),
								'slug'       => array( 'type' => 'string' ),
								'count'      => array( 'type' => 'integer' ),
								'parent'     => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_categories' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::resource_meta( 'wordpress://categories', 0.5 ),
		);
	}

	/**
	 * Comments resource.
	 *
	 * URI: wordpress://comments
	 *
	 * @return array
	 */
	private static function comments_resource(): array {
		return array(
			'label'               => __( 'Comments Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides a list of recent comments with author, content, post, and status. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'status' => array(
						'type'        => 'string',
						'description' => __( 'Comment status to filter by.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'approve', 'hold', 'spam', 'trash', '' ),
						'default'     => '',
					),
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Number of comments to return (max 50).', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 50,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'total'   => array( 'type' => 'integer' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'      => array( 'type' => 'integer' ),
								'author'  => array( 'type' => 'string' ),
								'content' => array( 'type' => 'string' ),
								'post_id' => array( 'type' => 'integer' ),
								'status'  => array( 'type' => 'string' ),
								'date'    => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_comments' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::resource_meta( 'wordpress://comments', 0.5 ),
		);
	}

	/**
	 * Plugins resource.
	 *
	 * URI: wordpress://plugins
	 *
	 * @return array
	 */
	private static function plugins_resource(): array {
		return array(
			'label'               => __( 'Plugins Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides a list of installed plugins with name, version, and active status. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'name'    => array( 'type' => 'string' ),
								'file'    => array( 'type' => 'string' ),
								'version' => array( 'type' => 'string' ),
								'active'  => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_plugins' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'activate_plugins' ),
			'meta'                => self::resource_meta( 'wordpress://plugins', 0.4 ),
		);
	}

	/**
	 * Themes resource.
	 *
	 * URI: wordpress://themes
	 *
	 * @return array
	 */
	private static function themes_resource(): array {
		return array(
			'label'               => __( 'Themes Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides a list of installed themes with name, version, and active status. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'name'    => array( 'type' => 'string' ),
								'version' => array( 'type' => 'string' ),
								'active'  => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_themes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'switch_themes' ),
			'meta'                => self::resource_meta( 'wordpress://themes', 0.4 ),
		);
	}

	/**
	 * Active theme resource.
	 *
	 * URI: wordpress://theme/active
	 *
	 * @return array
	 */
	private static function active_theme_resource(): array {
		return array(
			'label'               => __( 'Active Theme Resource', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Provides details about the currently active theme: name, version, template, and stylesheet. Read-only context for AI agents.', 'mpc-clearvibe-wp' ),
			'category'            => 'resources',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'name'      => array( 'type' => 'string' ),
					'version'   => array( 'type' => 'string' ),
					'template'  => array( 'type' => 'string' ),
					'stylesheet' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_active_theme' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'switch_themes' ),
			'meta'                => self::resource_meta( 'wordpress://theme/active', 0.6 ),
		);
	}

	/* ============================================================
	 * Execute callbacks
	 * ============================================================ */

	/**
	 * Get site info.
	 *
	 * @return array
	 */
	public static function get_site_info(): array {
		return array(
			'success'           => true,
			'name'              => get_bloginfo( 'name' ),
			'description'       => get_bloginfo( 'description' ),
			'url'               => home_url(),
			'language'          => get_bloginfo( 'language' ),
			'timezone'          => get_option( 'timezone_string' ) ?: 'UTC',
			'wordpress_version' => get_bloginfo( 'version' ),
		);
	}

	/**
	 * Get a single post.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_post( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $post->ID,
			'title'   => $post->post_title,
			'content' => $post->post_content,
			'excerpt' => $post->post_excerpt,
			'status'  => $post->post_status,
			'url'     => get_permalink( $post->ID ),
			'author'  => (int) $post->post_author,
			'date'    => $post->post_date,
		);
	}

	/**
	 * Get a list of posts.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function get_posts( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = min( isset( $input['per_page'] ) ? (int) $input['per_page'] : 20, 50 );
		$page     = max( isset( $input['page'] ) ? (int) $input['page'] : 1, 1 );

		$query = new \WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => $per_page,
				'paged'          => $page,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id'    => (int) $post->ID,
				'title' => $post->post_title,
				'url'   => get_permalink( $post->ID ),
				'date'  => $post->post_date,
			);
		}

		return array(
			'success' => true,
			'total'   => (int) $query->found_posts,
			'items'   => $items,
		);
	}

	/**
	 * Get a single page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_page( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$post = get_post( $id );
		if ( ! $post || 'page' !== $post->post_type ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Page not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $post->ID,
			'title'   => $post->post_title,
			'content' => $post->post_content,
			'status'  => $post->post_status,
			'url'     => get_permalink( $post->ID ),
			'date'    => $post->post_date,
		);
	}

	/**
	 * Get media metadata.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_media( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Media not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'   => true,
			'id'        => (int) $post->ID,
			'title'     => $post->post_title,
			'url'       => wp_get_attachment_url( $post->ID ),
			'mime_type' => $post->post_mime_type,
			'alt'       => get_post_meta( $post->ID, '_wp_attachment_image_alt', true ),
			'width'     => (int) get_post_meta( $post->ID, '_wp_attachment_metadata_width', true ),
			'height'    => (int) get_post_meta( $post->ID, '_wp_attachment_metadata_height', true ),
		);
	}

	/**
	 * Get user profile.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_user( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$user = get_userdata( $id );
		if ( ! $user ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'User not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'      => true,
			'id'           => (int) $user->ID,
			'display_name' => $user->display_name,
			'login'        => $user->user_login,
			'roles'        => (array) $user->roles,
			'registered'   => $user->user_registered,
		);
	}

	/**
	 * Get an option value.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_option( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$key   = isset( $input['key'] ) ? sanitize_text_field( $input['key'] ) : '';

		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_key', __( 'Option key is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_option_safe( $key ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be accessed.', 'mpc-clearvibe-wp' ) );
		}

		$value = get_option( $key );
		if ( false === $value ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_not_found', __( 'Option not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'key'     => $key,
			'value'   => is_scalar( $value ) ? (string) $value : wp_json_encode( $value ),
		);
	}

	/**
	 * Get all categories.
	 *
	 * @return array
	 */
	public static function get_categories(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 100,
			)
		);

		$items = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$items[] = array(
					'id'     => (int) $term->term_id,
					'name'   => $term->name,
					'slug'   => $term->slug,
					'count'  => (int) $term->count,
					'parent' => (int) $term->parent,
				);
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Get recent comments.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function get_comments( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = min( isset( $input['per_page'] ) ? (int) $input['per_page'] : 20, 50 );
		$status   = isset( $input['status'] ) && '' !== $input['status'] ? sanitize_text_field( $input['status'] ) : 'all';

		$args = array(
			'number' => $per_page,
			'orderby' => 'comment_date',
			'order'   => 'DESC',
		);

		if ( 'all' !== $status ) {
			$args['status'] = $status;
		}

		$comments = get_comments( $args );
		$items    = array();

		foreach ( $comments as $comment ) {
			$items[] = array(
				'id'      => (int) $comment->comment_ID,
				'author'  => $comment->comment_author,
				'content' => $comment->comment_content,
				'post_id' => (int) $comment->comment_post_ID,
				'status'  => wp_get_comment_status( $comment ),
				'date'    => $comment->comment_date,
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Get installed plugins.
	 *
	 * @return array
	 */
	public static function get_plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();
		$active  = get_option( 'active_plugins', array() );
		$items   = array();

		foreach ( $plugins as $file => $data ) {
			$items[] = array(
				'name'    => $data['Name'] ?? $file,
				'file'    => $file,
				'version' => $data['Version'] ?? '',
				'active'  => in_array( $file, (array) $active, true ),
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Get installed themes.
	 *
	 * @return array
	 */
	public static function get_themes(): array {
		$themes = wp_get_themes();
		$items  = array();

		foreach ( $themes as $slug => $theme ) {
			$items[] = array(
				'name'    => $theme->get( 'Name' ),
				'version' => $theme->get( 'Version' ),
				'active'  => $slug === get_stylesheet(),
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Get active theme details.
	 *
	 * @return array
	 */
	public static function get_active_theme(): array {
		$theme = wp_get_theme();

		return array(
			'success'    => true,
			'name'       => $theme->get( 'Name' ),
			'version'    => $theme->get( 'Version' ),
			'template'   => $theme->get_template(),
			'stylesheet' => $theme->get_stylesheet(),
		);
	}
}
