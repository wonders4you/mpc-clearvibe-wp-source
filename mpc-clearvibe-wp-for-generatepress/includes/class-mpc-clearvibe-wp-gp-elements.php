<?php
/**
 * GeneratePress element abilities.
 *
 * @package MPC_ClearVibe_WP_For_GeneratePress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GeneratePress Elements (Hook, Layout, Header, Block), Page Header, and Disable Elements abilities.
 */
class MPC_ClearVibe_WP_Gp_Elements extends MPC_ClearVibe_WP_For_GeneratePress {

	/**
	 * Register abilities in this domain.
	 */
	public static function register(): void {
		$p = self::prefix();

		// ─── Elements (15) ─────────────────────────────────────
		self::reg( $p . 'list-elements', 'List GP elements', 'Lists GP Elements. Optional type filter.', self::CATEGORY_ELEMENTS, array( 'type' => array( 'type' => 'string' ), 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_elements' ) );
		self::reg( $p . 'get-element', 'Get GP element', 'Gets a single GP Element by ID.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_element' ) );
		self::reg( $p . 'create-hook-element', 'Create GP Hook element', 'Creates a Hook Element. When execute_php is true, the content is executed as PHP by GeneratePress — this is a dangerous operation requiring confirmation.', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ), 'execute_php' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'create_hook_element' ), 'manage_options' );
		self::reg( $p . 'update-hook-element', 'Update GP Hook element', 'Updates a Hook Element. When execute_php is true, the content is executed as PHP by GeneratePress — this is a dangerous operation requiring confirmation.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ), 'execute_php' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'update_hook_element' ), 'manage_options' );
		self::reg( $p . 'create-layout-element', 'Create GP Layout element', 'Creates a Layout Element.', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content_layout' => array( 'type' => 'string' ), 'sidebar_layout' => array( 'type' => 'string' ), 'footer_layout' => array( 'type' => 'string' ), 'header_layout' => array( 'type' => 'string' ), 'disable_title' => array( 'type' => 'boolean' ), 'disable_elements' => array( 'type' => 'array' ) ), array( __CLASS__, 'create_layout_element' ) );
		self::reg( $p . 'update-layout-element', 'Update GP Layout element', 'Updates a Layout Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content_layout' => array( 'type' => 'string' ), 'sidebar_layout' => array( 'type' => 'string' ), 'footer_layout' => array( 'type' => 'string' ), 'header_layout' => array( 'type' => 'string' ), 'disable_title' => array( 'type' => 'boolean' ), 'disable_elements' => array( 'type' => 'array' ) ), array( __CLASS__, 'update_layout_element' ) );
		self::reg( $p . 'create-header-element', 'Create GP Header element', 'Creates a Header Element (page hero).', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'image_id' => array( 'type' => 'integer' ), 'background_color' => array( 'type' => 'string' ), 'text_color' => array( 'type' => 'string' ), 'link_color' => array( 'type' => 'string' ), 'padding' => array( 'type' => 'string' ), 'parallax' => array( 'type' => 'boolean' ), 'full_screen' => array( 'type' => 'boolean' ), 'vertical_center' => array( 'type' => 'boolean' ), 'min_height' => array( 'type' => 'integer' ) ), array( __CLASS__, 'create_header_element' ) );
		self::reg( $p . 'update-header-element', 'Update GP Header element', 'Updates a Header Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'html' ), 'image_id' => array( 'type' => 'integer' ), 'background_color' => array( 'type' => 'string' ), 'text_color' => array( 'type' => 'string' ), 'link_color' => array( 'type' => 'string' ), 'padding' => array( 'type' => 'string' ), 'parallax' => array( 'type' => 'boolean' ), 'full_screen' => array( 'type' => 'boolean' ), 'vertical_center' => array( 'type' => 'boolean' ), 'min_height' => array( 'type' => 'integer' ) ), array( __CLASS__, 'update_header_element' ) );
		self::reg( $p . 'create-block-element', 'Create GP Block element', 'Creates a Block Element (Gutenberg at hook).', self::CATEGORY_ELEMENTS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'raw' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ) ), array( __CLASS__, 'create_block_element' ) );
		self::reg( $p . 'update-block-element', 'Update GP Block element', 'Updates a Block Element.', self::CATEGORY_ELEMENTS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'raw' ), 'hook' => array( 'type' => 'string' ), 'priority' => array( 'type' => 'integer' ) ), array( __CLASS__, 'update_block_element' ) );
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
		// ─── Upsert Block Element (idempotent) (1) ─────────────
		self::reg( $p . 'upsert-block-element', 'Upsert GP Block Element', 'Idempotently creates or updates a native GP Block Element at a stable slug with exact display conditions.', self::CATEGORY_ELEMENTS, array(
			'title' => array( 'type' => 'string', 'required' => true ),
			'slug' => array( 'type' => 'string', 'required' => true ),
			'content' => array( 'type' => 'string', 'format' => 'raw' ),
			'block_type' => array( 'type' => 'string', 'required' => true ),
			'hook' => array( 'type' => 'string' ),
			'priority' => array( 'type' => 'integer' ),
			'status' => array( 'type' => 'string' ),
			'display_conditions' => array( 'type' => 'array', 'required' => true ),
			'exclude_conditions' => array( 'type' => 'array' ),
			'user_conditions' => array( 'type' => 'array' ),
		), array( __CLASS__, 'upsert_block_element' ) );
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
			'post_content' => wp_slash( (string) ( $input['content'] ?? '' ) ),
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
		if ( isset( $input['content'] ) ) { $ud['post_content'] = wp_slash( (string) $input['content'] ); }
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
			'post_content' => wp_slash( (string) ( $input['content'] ?? '' ) ),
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
}
