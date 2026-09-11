<?php
/**
 * Media meta abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Media abilities.
 */
class MPC_ClearVibe_WP_Media {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/media-get-attachment'         => self::get_attachment_ability(),
			'mpc-clearvibe-wp/media-update-attachment'      => self::update_attachment_ability(),
			'mpc-clearvibe-wp/media-delete-attachment'      => self::delete_attachment_ability(),
		'mpc-clearvibe-wp/media-upload-base64'          => self::upload_base64_ability(),
			'mpc-clearvibe-wp/media-regenerate-thumbnails'  => self::regenerate_thumbnails_ability(),
			'mpc-clearvibe-wp/media-image-sizes'            => self::image_sizes_ability(),
			'mpc-clearvibe-wp/media-edit-image'             => self::edit_image_ability(),
			'mpc-clearvibe-wp/media-get-meta'               => self::get_media_meta_ability(),
			'mpc-clearvibe-wp/media-update-meta'            => self::update_media_meta_ability(),
			'mpc-clearvibe-wp/media-delete-meta'            => self::delete_media_meta_ability(),
		);
	}

	/**
	 * Common meta.
	 *
	 * @param boolean $readonly    Whether the ability is read-only.
	 * @param boolean $destructive Whether the ability is destructive.
	 * @return array
	 */
	private static function meta( bool $readonly = false, bool $destructive = false, bool $idempotent = false ): array {
		return array(
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array(
				'type'        => 'tool',
				'annotations' => array(
					'readonly'    => $readonly,
					'destructive' => $destructive,
					'idempotent'  => $idempotent,
				),
			),
		);
	}

	/**
	 * Get media meta.
	 *
	 * @return array
	 */
	private static function get_media_meta_ability(): array {
		return array(
			'label'               => __( 'Get Media Meta', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves media attachment meta by key.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'key'      => array(
						'type'        => 'string',
						'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'single'   => array(
						'type'        => 'boolean',
						'description' => __( 'Return a single value.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
				),
				'required'             => array( 'media_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'value'   => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Meta value.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_media_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update media meta.
	 *
	 * @return array
	 */
	private static function update_media_meta_ability(): array {
		return array(
			'label'               => __( 'Update Media Meta', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Adds or updates media attachment meta.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'key'      => array(
						'type'        => 'string',
						'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'    => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Meta value.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'media_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'key'      => array( 'type' => 'string' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_media_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Delete media meta.
	 *
	 * @return array
	 */
	private static function delete_media_meta_ability(): array {
		return array(
			'label'               => __( 'Delete Media Meta', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes media attachment meta by key.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'key'      => array(
						'type'        => 'string',
						'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'    => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Optional specific value to delete.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'media_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'key'      => array( 'type' => 'string' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete_media_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Execute get media meta.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_media_meta( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;
		$key      = $input['key'] ?? '';
		$single   = ! ( $input['single'] ?? true ) ? false : true;

		if ( $media_id <= 0 || ! get_post( $media_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Attachment not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( '' === $key ) {
			return new \WP_Error( 'simple_press_mpc_missing_key', __( 'Meta key is required.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, 'post' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$value = get_post_meta( $media_id, $key, $single );

		return array(
			'success' => true,
			'value'   => $value,
		);
	}

	/**
	 * Execute update media meta.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_media_meta( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;
		$key      = $input['key'] ?? '';
		$value    = $input['value'] ?? '';

		if ( $media_id <= 0 || ! get_post( $media_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Attachment not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, 'post' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$result = update_post_meta( $media_id, $key, $value );
		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_meta_failed', __( 'Failed to update media meta.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'  => true,
			'media_id' => $media_id,
			'key'      => $key,
			'message'  => __( 'Media meta updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete media meta.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_media_meta( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;
		$key      = $input['key'] ?? '';
		$value    = $input['value'] ?? '';

		if ( $media_id <= 0 || ! get_post( $media_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Attachment not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, 'post' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( '' !== $value ) {
			$result = delete_post_meta( $media_id, $key, $value );
		} else {
			$result = delete_post_meta( $media_id, $key );
		}

		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_meta_failed', __( 'Failed to delete media meta.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'  => true,
			'media_id' => $media_id,
			'key'      => $key,
			'message'  => __( 'Media meta deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Attachment details ability.
	 *
	 * @return array
	 */
	private static function get_attachment_ability(): array {
		return array(
			'label'               => __( 'Get Attachment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns full attachment details including URL, alt text, metadata and generated image sizes.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'media_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'    => array( 'type' => 'boolean' ),
					'attachment' => array( 'type' => 'object' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_attachment' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update attachment ability.
	 *
	 * @return array
	 */
	private static function update_attachment_ability(): array {
		return array(
			'label'               => __( 'Update Attachment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates attachment fields (title, caption, description, alt text, parent).', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id'    => array(
						'type'        => 'integer',
						'description' => __( 'ID of the attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'title'       => array(
						'type'        => 'string',
						'description' => __( 'Attachment title.', 'mpc-clearvibe-wp' ),
					),
					'caption'     => array(
						'type'        => 'string',
						'description' => __( 'Attachment caption (post excerpt).', 'mpc-clearvibe-wp' ),
					),
					'description' => array(
						'type'        => 'string',
						'description' => __( 'Attachment description (post content).', 'mpc-clearvibe-wp' ),
					),
					'alt_text'    => array(
						'type'        => 'string',
						'description' => __( 'Image alt text.', 'mpc-clearvibe-wp' ),
					),
					'parent'      => array(
						'type'        => 'integer',
						'description' => __( 'Parent post ID. Set to 0 to remove the parent.', 'mpc-clearvibe-wp' ),
						'minimum'     => 0,
					),
				),
				'required'             => array( 'media_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_attachment' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete attachment ability.
	 *
	 * @return array
	 */
	private static function delete_attachment_ability(): array {
		return array(
			'label'               => __( 'Delete Attachment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes an attachment and optionally its media file. Use force=true for permanent deletion.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'force'    => array(
						'type'        => 'boolean',
						'description' => __( 'Bypass trash and delete permanently.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'media_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete_attachment' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_post', 'media_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Upload media from base64-encoded data.
	 *
	 * @return array
	 */
	private static function upload_base64_ability(): array {
		return array(
			'label'               => __( 'Upload Media (Base64)', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Uploads a media file from base64-encoded bytes into the WordPress media library. Verifies the declared type against the uploaded bytes, rejects SVG uploads, and optionally attaches to a parent post.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'filename'   => array(
						'type'        => 'string',
						'description' => __( 'Filename including extension, e.g. "photo.jpg".', 'mpc-clearvibe-wp' ),
					),
					'data'       => array(
						'type'        => 'string',
						'description' => __( 'Base64-encoded file contents (raw base64, no data URI prefix).', 'mpc-clearvibe-wp' ),
						'format'      => 'raw',
					),
					'type'       => array(
						'type'        => 'string',
						'description' => __( 'Declared MIME type, e.g. "image/jpeg".', 'mpc-clearvibe-wp' ),
					),
					'parent_id'  => array(
						'type'        => 'integer',
						'description' => __( 'Optional parent post ID to attach the media to.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'title'      => array(
						'type'        => 'string',
						'description' => __( 'Optional title for the attachment.', 'mpc-clearvibe-wp' ),
					),
					'caption'    => array(
						'type'        => 'string',
						'description' => __( 'Optional caption for the attachment.', 'mpc-clearvibe-wp' ),
						'format'      => 'html',
					),
					'alt_text'   => array(
						'type'        => 'string',
						'description' => __( 'Optional alt text for the attachment.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'filename', 'data', 'type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'url'      => array( 'type' => 'string' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'media_id', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'upload_base64' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'upload_files' ),
			'meta'                => self::meta( false, false ),
		);
	}

	/**
	 * Regenerate thumbnails ability.
	 *
	 * @return array
	 */
	private static function regenerate_thumbnails_ability(): array {
		return array(
			'label'               => __( 'Regenerate Thumbnails', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Regenerates image metadata and thumbnail sub-sizes for an attachment.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the image attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'media_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'sizes'    => array( 'type' => 'array' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'regenerate_thumbnails' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Image sizes ability.
	 *
	 * @return array
	 */
	private static function image_sizes_ability(): array {
		return array(
			'label'               => __( 'Image Sizes', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all registered image sizes and their dimensions.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'sizes'   => array( 'type' => 'array' ),
				),
				'required'   => array( 'success', 'sizes' ),
			),
			'execute_callback'    => array( __CLASS__, 'image_sizes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'upload_files' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Edit image ability.
	 *
	 * @return array
	 */
	private static function edit_image_ability(): array {
		return array(
			'label'               => __( 'Edit Image', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Rotates, flips, resizes or crops an attachment image. Regenerates metadata and thumbnail sizes afterwards.', 'mpc-clearvibe-wp' ),
			'category'            => 'media',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'media_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the image attachment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'operation' => array(
						'type'        => 'string',
						'description' => __( 'Operation to perform: rotate, flip, resize or crop.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'rotate', 'flip', 'resize', 'crop' ),
					),
					'degrees'   => array(
						'type'        => 'integer',
						'description' => __( 'Rotation degrees. Required for rotate. Use 90, 180 or 270.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 90, 180, 270 ),
					),
					'direction' => array(
						'type'        => 'string',
						'description' => __( 'Flip direction. Required for flip.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'horizontal', 'vertical' ),
					),
					'width'     => array(
						'type'        => 'integer',
						'description' => __( 'Target width. Required for resize and crop.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'height'    => array(
						'type'        => 'integer',
						'description' => __( 'Target height. Required for resize and crop.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'x'         => array(
						'type'        => 'integer',
						'description' => __( 'Crop origin X. Required for crop.', 'mpc-clearvibe-wp' ),
						'minimum'     => 0,
					),
					'y'         => array(
						'type'        => 'integer',
						'description' => __( 'Crop origin Y. Required for crop.', 'mpc-clearvibe-wp' ),
						'minimum'     => 0,
					),
					'w'         => array(
						'type'        => 'integer',
						'description' => __( 'Crop width. Required for crop.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'h'         => array(
						'type'        => 'integer',
						'description' => __( 'Crop height. Required for crop.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'media_id', 'operation' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'media_id' => array( 'type' => 'integer' ),
					'file'     => array( 'type' => 'string' ),
					'sizes'    => array( 'type' => 'array' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'edit_image' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'media_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Resolve and validate an attachment.
	 *
	 * @param int    $media_id Attachment ID.
	 * @param string $expected_mime_type Optional expected MIME prefix, e.g. 'image'.
	 * @return \WP_Post|\WP_Error
	 */
	private static function get_attachment_post( int $media_id, string $expected_mime_type = '' ) {
		if ( $media_id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_media_id', __( 'Media ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$post = get_post( $media_id );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Attachment not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( $expected_mime_type && ! str_starts_with( (string) $post->post_mime_type, $expected_mime_type ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_mime', __( 'The attachment does not have the expected MIME type.', 'mpc-clearvibe-wp' ) );
		}

		return $post;
	}

	/**
	 * Execute get attachment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_attachment( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;

		$post = self::get_attachment_post( $media_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$meta   = wp_get_attachment_metadata( $media_id );
		$alt    = get_post_meta( $media_id, '_wp_attachment_image_alt', true );
		$author = get_userdata( (int) $post->post_author );

		$attachment = array(
			'id'           => $media_id,
			'title'        => $post->post_title,
			'caption'      => $post->post_excerpt,
			'description'  => $post->post_content,
			'alt_text'     => $alt,
			'mime_type'    => $post->post_mime_type,
			'url'          => wp_get_attachment_url( $media_id ),
			'guid'         => $post->guid,
			'parent'       => (int) $post->post_parent,
			'author'       => $author ? array( 'id' => $author->ID, 'name' => $author->display_name ) : null,
			'date'         => $post->post_date_gmt,
			'modified'     => $post->post_modified_gmt,
			'status'       => $post->post_status,
			'meta'         => $meta,
			'sizes'        => $meta['sizes'] ?? array(),
			'file'         => $meta['file'] ?? '',
			'width'        => $meta['width'] ?? null,
			'height'       => $meta['height'] ?? null,
		);

		return array(
			'success'    => true,
			'attachment' => $attachment,
		);
	}

	/**
	 * Execute update attachment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_attachment( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;

		$post = self::get_attachment_post( $media_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$data = array( 'ID' => $media_id );
		if ( isset( $input['title'] ) ) {
			$data['post_title'] = sanitize_text_field( $input['title'] );
		}
		if ( isset( $input['caption'] ) ) {
			$data['post_excerpt'] = sanitize_textarea_field( $input['caption'] );
		}
		if ( isset( $input['description'] ) ) {
			$data['post_content'] = sanitize_textarea_field( $input['description'] );
		}
		if ( isset( $input['parent'] ) ) {
			$data['post_parent'] = (int) $input['parent'];
		}

		$result = wp_update_post( $data, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( isset( $input['alt_text'] ) ) {
			update_post_meta( $media_id, '_wp_attachment_image_alt', sanitize_text_field( $input['alt_text'] ) );
		}

		return array(
			'success'  => true,
			'media_id' => $media_id,
			'message'  => __( 'Attachment updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete attachment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_attachment( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;
		$force    = ! empty( $input['force'] );

		if ( $media_id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_media_id', __( 'Media ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$deleted = wp_delete_attachment( $media_id, $force );
		if ( false === $deleted || is_wp_error( $deleted ) ) {
			if ( is_wp_error( $deleted ) ) {
				return $deleted;
			}
			return new \WP_Error( 'simple_press_mpc_delete_failed', __( 'Failed to delete attachment.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'  => true,
			'media_id' => $media_id,
			'message'  => __( 'Attachment deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute regenerate thumbnails.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function regenerate_thumbnails( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$media_id = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;

		$post = self::get_attachment_post( $media_id, 'image/' );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$file = get_attached_file( $media_id );
		if ( ! $file ) {
			return new \WP_Error( 'simple_press_mpc_file_not_found', __( 'Attachment file not found.', 'mpc-clearvibe-wp' ) );
		}

		$metadata = wp_generate_attachment_metadata( $media_id, $file );
		if ( is_wp_error( $metadata ) ) {
			return $metadata;
		}

		wp_update_attachment_metadata( $media_id, $metadata );

		return array(
			'success'  => true,
			'media_id' => $media_id,
			'sizes'    => array_keys( $metadata['sizes'] ?? array() ),
			'message'  => __( 'Thumbnails regenerated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute image sizes.
	 *
	 * @return array
	 */
	public static function image_sizes(): array {
		$sizes = array();

		$sizes['full'] = array(
			'name'   => 'full',
			'width'  => 0,
			'height' => 0,
			'crop'   => false,
		);

		$registered = wp_get_registered_image_subsizes();
		if ( is_array( $registered ) ) {
			foreach ( $registered as $name => $args ) {
				$sizes[ $name ] = array(
					'name'   => $name,
					'width'  => (int) ( $args['width'] ?? 0 ),
					'height' => (int) ( $args['height'] ?? 0 ),
					'crop'   => (bool) ( $args['crop'] ?? false ),
				);
			}
		}

		return array(
			'success' => true,
			'sizes'   => array_values( $sizes ),
		);
	}

	/**
	 * Execute edit image.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function edit_image( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$media_id  = isset( $input['media_id'] ) ? (int) $input['media_id'] : 0;
		$operation = isset( $input['operation'] ) ? (string) $input['operation'] : '';

		$post = self::get_attachment_post( $media_id, 'image/' );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$file = get_attached_file( $media_id );
		if ( ! $file || ! file_exists( $file ) ) {
			return new \WP_Error( 'simple_press_mpc_file_not_found', __( 'Attachment file not found.', 'mpc-clearvibe-wp' ) );
		}

		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return $editor;
		}

		switch ( $operation ) {
			case 'rotate':
				$degrees = isset( $input['degrees'] ) ? (int) $input['degrees'] : 0;
				if ( ! in_array( $degrees, array( 90, 180, 270 ), true ) ) {
					return new \WP_Error( 'simple_press_mpc_invalid_degrees', __( 'Degrees must be 90, 180 or 270.', 'mpc-clearvibe-wp' ) );
				}
				$editor->rotate( $degrees );
				break;
			case 'flip':
				$direction = isset( $input['direction'] ) ? (string) $input['direction'] : '';
				if ( ! in_array( $direction, array( 'horizontal', 'vertical' ), true ) ) {
					return new \WP_Error( 'simple_press_mpc_invalid_direction', __( 'Direction must be horizontal or vertical.', 'mpc-clearvibe-wp' ) );
				}
				$editor->flip( $direction === 'horizontal', $direction === 'vertical' );
				break;
			case 'resize':
				$width  = isset( $input['width'] ) ? (int) $input['width'] : 0;
				$height = isset( $input['height'] ) ? (int) $input['height'] : 0;
				if ( $width <= 0 || $height <= 0 ) {
					return new \WP_Error( 'simple_press_mpc_invalid_dimensions', __( 'Width and height are required for resize.', 'mpc-clearvibe-wp' ) );
				}
				$editor->resize( $width, $height );
				break;
			case 'crop':
				$width  = isset( $input['width'] ) ? (int) $input['width'] : 0;
				$height = isset( $input['height'] ) ? (int) $input['height'] : 0;
				$x      = isset( $input['x'] ) ? (int) $input['x'] : 0;
				$y      = isset( $input['y'] ) ? (int) $input['y'] : 0;
				$w      = isset( $input['w'] ) ? (int) $input['w'] : 0;
				$h      = isset( $input['h'] ) ? (int) $input['h'] : 0;
				if ( $w <= 0 || $h <= 0 ) {
					return new \WP_Error( 'simple_press_mpc_invalid_dimensions', __( 'Crop width and height are required.', 'mpc-clearvibe-wp' ) );
				}
				$editor->crop( $x, $y, $w, $h, $width, $height );
				break;
		}

		$save = $editor->save( $file );
		if ( is_wp_error( $save ) ) {
			return $save;
		}

		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$metadata = wp_generate_attachment_metadata( $media_id, $file );
		if ( is_wp_error( $metadata ) ) {
			return $metadata;
		}

		wp_update_attachment_metadata( $media_id, $metadata );

		return array(
			'success'  => true,
			'media_id' => $media_id,
			'file'     => isset( $save['path'] ) ? $save['path'] : $file,
			'sizes'    => array_keys( $metadata['sizes'] ?? array() ),
			'message'  => __( 'Image edited and metadata regenerated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Upload a media file from base64-encoded data.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function upload_base64( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();

		$filename = isset( $input['filename'] ) ? sanitize_file_name( (string) $input['filename'] ) : '';
		$data     = isset( $input['data'] ) ? (string) $input['data'] : '';
		$declared = isset( $input['type'] ) ? sanitize_text_field( (string) $input['type'] ) : '';
		$parent   = isset( $input['parent_id'] ) ? (int) $input['parent_id'] : 0;
		$title    = isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : '';
		$caption  = isset( $input['caption'] ) ? (string) $input['caption'] : '';
		$alt      = isset( $input['alt_text'] ) ? sanitize_text_field( (string) $input['alt_text'] ) : '';

		if ( '' === $filename || '' === $data || '' === $declared ) {
			return new \WP_Error( 'mpc_missing_field', __( 'filename, data, and type are required.', 'mpc-clearvibe-wp' ) );
		}

		// Reject SVG uploads — they can carry XSS payloads.
		$declared_lower = strtolower( $declared );
		if ( 'image/svg+xml' === $declared_lower || str_ends_with( strtolower( $filename ), '.svg' ) ) {
			return new \WP_Error( 'mpc_svg_not_allowed', __( 'SVG uploads are not permitted through MCP.', 'mpc-clearvibe-wp' ) );
		}

		// Decode base64 (strip any data URI prefix if present).
		$data = preg_replace( '/^data:[^;]+;base64,/', '', $data );
		$decoded = base64_decode( $data, true );
		if ( false === $decoded || '' === $decoded ) {
			return new \WP_Error( 'mpc_invalid_base64', __( 'Invalid base64 data.', 'mpc-clearvibe-wp' ) );
		}

		// Verify declared type against actual bytes.
		$actual_type = self::detect_mime_type( $decoded, $filename );
		if ( '' === $actual_type ) {
			return new \WP_Error( 'mpc_unknown_type', __( 'Could not determine the file type from the uploaded bytes.', 'mpc-clearvibe-wp' ) );
		}

		if ( $declared_lower !== strtolower( $actual_type ) ) {
			return new \WP_Error(
				'mpc_type_mismatch',
				/* translators: 1: declared type, 2: detected type */
				sprintf( __( 'Declared type "%1$s" does not match the detected type "%2$s".', 'mpc-clearvibe-wp' ), $declared, $actual_type )
			);
		}

		// Check parent post access if a parent is specified.
		if ( $parent > 0 ) {
			$parent_post = get_post( $parent );
			if ( ! $parent_post ) {
				return new \WP_Error( 'mpc_parent_not_found', __( 'Parent post not found.', 'mpc-clearvibe-wp' ) );
			}
			if ( ! current_user_can( 'edit_post', $parent ) ) {
				return new \WP_Error( 'mpc_parent_forbidden', __( 'You cannot attach media to this parent post.', 'mpc-clearvibe-wp' ) );
			}
		}

		// Write to a temp file and sideload.
		$temp = tempnam( sys_get_temp_dir(), 'mpc_' );
		if ( false === $temp ) {
			return new \WP_Error( 'mpc_temp_failed', __( 'Could not create a temporary file.', 'mpc-clearvibe-wp' ) );
		}

		$bytes_written = file_put_contents( $temp, $decoded );
		if ( false === $bytes_written ) {
			return new \WP_Error( 'mpc_write_failed', __( 'Could not write the temporary file.', 'mpc-clearvibe-wp' ) );
		}

		$file = array(
			'name'     => $filename,
			'type'     => $actual_type,
			'tmp_name' => $temp,
			'size'     => strlen( $decoded ),
		);

		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$media_id = media_handle_sideload( $file, $parent, $title );

		if ( is_wp_error( $media_id ) ) {
			if ( file_exists( $temp ) ) {
				unlink( $temp );
			}
			return new \WP_Error(
				'mpc_upload_failed',
				$media_id->get_error_message()
			);
		}

		// Set optional fields.
		$attachment = array(
			'ID' => $media_id,
		);
		if ( '' !== $title ) {
			$attachment['post_title'] = $title;
		}
		if ( '' !== $caption ) {
			$attachment['post_excerpt'] = $caption;
		}
		if ( count( $attachment ) > 1 ) {
			wp_update_post( $attachment );
		}
		if ( '' !== $alt ) {
			update_post_meta( $media_id, '_wp_attachment_image_alt', $alt );
		}

		$url = wp_get_attachment_url( $media_id );

		return array(
			'success'  => true,
			'media_id' => (int) $media_id,
			'url'      => $url ? (string) $url : '',
			'message'  => __( 'Media uploaded.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Detect the MIME type from raw bytes.
	 *
	 * @param string $data     Raw file bytes.
	 * @param string $filename  Filename for extension hint.
	 * @return string MIME type or empty string if unknown.
	 */
	private static function detect_mime_type( string $data, string $filename ): string {
		$finfo = @finfo_open( FILEINFO_MIME_TYPE );
		if ( false === $finfo ) {
			return '';
		}
		$mime = finfo_buffer( $finfo, $data );
		finfo_close( $finfo );
		return is_string( $mime ) ? $mime : '';
	}
}
