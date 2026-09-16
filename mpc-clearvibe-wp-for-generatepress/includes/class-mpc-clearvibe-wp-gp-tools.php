<?php
/**
 * GeneratePress tools abilities.
 *
 * @package MPC_ClearVibe_WP_For_GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GeneratePress hooks reference, Site Library, GenerateBlocks, and audit abilities.
 */
class MPC_ClearVibe_WP_Gp_Tools extends MPC_ClearVibe_WP_For_GeneratePress {

	/**
	 * Register abilities in this domain.
	 */
	public static function register(): void {
		$p = self::prefix();

		// ─── Hooks reference (2) ───────────────────────────────
		self::reg( $p . 'list-hooks', 'List GP hooks', 'Lists all available GP action hooks.', self::CATEGORY_HOOKS, array(), array( __CLASS__, 'list_hooks' ) );
		self::reg( $p . 'list-filters', 'List GP filters', 'Lists all available GP filters.', self::CATEGORY_HOOKS, array(), array( __CLASS__, 'list_filters' ) );

		// ─── Sites (2) ─────────────────────────────────────────
		self::reg( $p . 'list-sites', 'List GP sites', 'Lists available Site Library sites.', self::CATEGORY_SITES, array(), array( __CLASS__, 'list_sites' ) );
		self::reg( $p . 'get-site-info', 'Get GP site info', 'Gets details about a Site Library site.', self::CATEGORY_SITES, array( 'site_id' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_site_info' ) );
		// ─── GenerateBlocks (8) ────────────────────────────────
		self::reg( $p . 'gb-get-global-styles', 'Get GB global styles', 'Returns GenerateBlocks global styles.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_get_global_styles' ) );
		self::reg( $p . 'gb-update-global-styles', 'Update GB global styles', 'Updates GenerateBlocks global styles (partial merge).', self::CATEGORY_GENERATEBLOCKS, array( 'styles' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'gb_update_global_styles' ) );
		self::reg( $p . 'gb-get-options', 'Get GB options', 'Returns GenerateBlocks options.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_get_options' ) );
		self::reg( $p . 'gb-update-options', 'Update GB options', 'Updates GenerateBlocks options (partial merge).', self::CATEGORY_GENERATEBLOCKS, array( 'options' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'gb_update_options' ) );
		self::reg( $p . 'gb-list-control-surface', 'List GB control surface', 'Lists available GenerateBlocks control surfaces.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_list_control_surface' ) );
		self::reg( $p . 'gb-list-pattern-libraries', 'List GB pattern libraries', 'Lists GenerateBlocks pattern libraries.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_list_pattern_libraries' ) );
		self::reg( $p . 'gb-search-pattern-library', 'Search GB pattern library', 'Searches GenerateBlocks pattern library.', self::CATEGORY_GENERATEBLOCKS, array( 'query' => array( 'type' => 'string', 'required' => true ), 'category' => array( 'type' => 'string' ) ), array( __CLASS__, 'gb_search_pattern_library' ) );
		self::reg( $p . 'gb-clear-cache', 'Clear GB cache', 'Clears GenerateBlocks CSS cache.', self::CATEGORY_GENERATEBLOCKS, array(), array( __CLASS__, 'gb_clear_cache' ) );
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
}
