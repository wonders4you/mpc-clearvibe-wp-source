<?php
/**
 * Data-access layer for '_elementor_data' post meta.
 *
 * Owns the rotating backup snapshots (10 per post), restore, and the
 * element-count helper used by dry-run reports. Ability callbacks in
 * MPC_ClearVibe_WP_For_Elementor go through this class for anything
 * that snapshots or restores the builder data.
 *
 * @package MPC_ClearVibe_WP_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repository for the _elementor_data backups and element counting.
 */
class MPC_ClearVibe_WP_Elem_Data_Repository {

	/**
	 * Backup meta keys for _elementor_data (per-post, rotating 10).
	 */
	const BACKUP_INDEX_META  = '_mpc_elem_backups';
	const BACKUP_META_PREFIX = '_mpc_elem_backup_';
	const MAX_BACKUPS        = 10;

	/**
	 * Snapshot the current _elementor_data meta before a write.
	 * Returns the backup timestamp (0 if no data to back up).
	 */
	public static function backup( int $post_id ): int {
		$raw = get_post_meta( $post_id, '_elementor_data', true );
		if ( empty( $raw ) ) {
			return 0;
		}
		$ts = time();
		while ( get_post_meta( $post_id, self::BACKUP_META_PREFIX . $ts, true ) ) {
			$ts++;
		}
		update_post_meta( $post_id, self::BACKUP_META_PREFIX . $ts, wp_slash( wp_json_encode( $raw ) ) );
		$index       = get_post_meta( $post_id, self::BACKUP_INDEX_META, true );
		$index       = is_array( $index ) ? $index : array();
		$index[]     = $ts;
		$index_count = count( $index );
		while ( $index_count > self::MAX_BACKUPS ) {
			$oldest = array_shift( $index );
			delete_post_meta( $post_id, self::BACKUP_META_PREFIX . $oldest );
			$index_count--;
		}
		update_post_meta( $post_id, self::BACKUP_INDEX_META, $index );
		return $ts;
	}

	/**
	 * List backups for a post (newest first).
	 *
	 * @return array<int, array{ts:int,date:string}>
	 */
	public static function backups( int $post_id ): array {
		$index = get_post_meta( $post_id, self::BACKUP_INDEX_META, true );
		$index = array_reverse( is_array( $index ) ? $index : array() );
		return array_map(
			function ( $ts ) {
				return array(
					'ts'   => (int) $ts,
					'date' => wp_date( 'Y-m-d H:i:s', (int) $ts ),
				);
			},
			array_filter( $index, 'is_numeric' )
		);
	}

	/**
	 * Restore a backup by timestamp.
	 *
	 * After writing _elementor_data, the Elementor CSS cache is deleted so
	 * the page re-renders with styles matching the restored tree. Without
	 * this, the page would display stale CSS that doesn't match the
	 * restored content.
	 */
	public static function restore( int $post_id, int $ts ): bool {
		$data = get_post_meta( $post_id, self::BACKUP_META_PREFIX . $ts, true );
		if ( ! is_string( $data ) || '' === $data ) {
			return false;
		}
		$decoded = json_decode( $data, true );
		if ( null === $decoded && '' !== trim( $data ) ) {
			return false;
		}
		update_post_meta( $post_id, '_elementor_data', $decoded );
		// Regenerate CSS cache so the page matches the restored data.
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$css = \Elementor\Plugin::instance()->css_file;
			if ( $css && method_exists( $css, 'delete' ) ) {
				$css->delete();
			}
		}
		return true;
	}

	/**
	 * Count elements in an Elementor data tree (for dry-run reports).
	 */
	public static function count_elements( array $data ): int {
		$count = 0;
		foreach ( $data as $element ) {
			$count++;
			if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$count += self::count_elements( $element['elements'] );
			}
		}
		return $count;
	}
}
