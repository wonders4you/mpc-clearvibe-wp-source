<?php
/**
 * Data-access layer for the Breakdance element tree.
 *
 * Owns everything that touches the builder meta directly: reading and
 * writing '_breakdance_data' / '_oxygen_data', the rotating backup
 * snapshots, and the recursive node operations. Ability callbacks in
 * MPC_ClearVibe_WP_For_Breakdance go through this class — they never
 * touch the tree meta themselves.
 *
 * @package MPC_ClearVibe_WP_For_Breakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repository for the Breakdance/Oxygen element tree stored in post meta.
 */
class MPC_ClearVibe_WP_Bd_Tree_Repository {

	/**
	 * Backup meta keys for the Breakdance tree (per-post, rotating 10).
	 */
	const BACKUP_INDEX_META  = '_mpc_bd_backups';
	const BACKUP_META_PREFIX = '_mpc_bd_backup_';
	const MAX_BACKUPS        = 10;

	/**
	 * Whether the active builder is Oxygen 6 (Breakdance codebase, oxygen mode).
	 */
	public static function is_oxygen(): bool {
		if ( defined( 'BREAKDANCE_MODE' ) ) {
			return 'oxygen' === BREAKDANCE_MODE;
		}
		return defined( 'OXYGEN_VERSION' ) && ! defined( 'BREAKDANCE_VERSION' );
	}

	/**
	 * Post meta key holding the builder tree for the active brand.
	 */
	public static function data_meta_key(): string {
		return self::is_oxygen() ? '_oxygen_data' : '_breakdance_data';
	}

	/**
	 * Post meta key holding the per-post CSS cache for the active brand.
	 */
	public static function css_cache_meta_key(): string {
		return self::is_oxygen() ? '_oxygen_css_cache' : '_breakdance_css_cache';
	}

	/**
	 * Read the builder data meta for a post and return the decoded tree.
	 *
	 * Prefers the Breakdance internal API (\Breakdance\Data\get_tree) when
	 * available — it returns a correctly decoded tree. Reading the meta
	 * directly gives an already-decoded array and writing it back corrupts
	 * the tree (verified on dev 2026-09-13, see Flow for Breakdance).
	 *
	 * @return array{data: mixed, tree: array|null, raw: string}
	 */
	public static function get_tree_data( int $post_id ): array {
		// Preferred path: Breakdance internal API.
		if ( function_exists( '\Breakdance\Data\get_tree' ) ) {
			$tree = \Breakdance\Data\get_tree( $post_id );
			if ( is_array( $tree ) && array() !== $tree ) {
				return array( 'data' => null, 'tree' => $tree, 'raw' => '' );
			}
		}

		// Fallback: read the meta directly (legacy / Oxygen 6 without API).
		$meta_key = self::data_meta_key();
		$raw      = get_post_meta( $post_id, $meta_key, true );
		if ( empty( $raw ) ) {
			return array( 'data' => null, 'tree' => null, 'raw' => '' );
		}
		$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $data ) ) {
			return array( 'data' => null, 'tree' => null, 'raw' => is_string( $raw ) ? $raw : '' );
		}
		// Support tree_json_string wrapper (double encoded).
		if ( isset( $data['tree_json_string'] ) && is_string( $data['tree_json_string'] ) ) {
			$tree = json_decode( $data['tree_json_string'], true );
			return array( 'data' => $data, 'tree' => is_array( $tree ) ? $tree : null, 'raw' => $raw );
		}
		// Direct tree format.
		if ( isset( $data['tree'] ) ) {
			return array( 'data' => $data, 'tree' => $data['tree'], 'raw' => $raw );
		}
		// The data itself might be the tree.
		return array( 'data' => $data, 'tree' => $data, 'raw' => $raw );
	}

	/**
	 * Encode tree data into the Breakdance meta envelope.
	 *
	 * Breakdance stores only `tree_json_string` (a double-encoded JSON
	 * string). The redundant `tree` key was removed — it is not read by
	 * Breakdance and writing it back can corrupt the tree on re-decode.
	 */
	private static function encode_tree( array $tree ): string {
		$envelope = array(
			'tree_json_string' => wp_json_encode( $tree ),
		);
		return wp_json_encode( $envelope );
	}

	/**
	 * Save builder data for a post, regenerating the render cache.
	 *
	 * Prefers \Breakdance\Data\set_meta() + \Breakdance\Render\generateCacheForPost()
	 * — the only safe mutation path verified on dev (2026-09-13). Going
	 * through update_post_meta directly leaves a stale HTML cache; the
	 * redundant `tree` key corrupts the tree on re-decode.
	 *
	 * A backup of the previous _breakdance_data is taken before every
	 * write (rotating 10), so a bad mutation can be rolled back via
	 * bd-restore-backup.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $tree    New element tree.
	 * @return bool Whether the meta was updated.
	 */
	public static function save_tree( int $post_id, array $tree ): bool {
		$meta_key = self::data_meta_key();

		// Backup the current tree before overwriting (rotating 10).
		self::backup( $post_id );

		// Preferred path: Breakdance internal API.
		if ( function_exists( '\Breakdance\Data\set_meta' ) ) {
			\Breakdance\Data\set_meta(
				$post_id,
				$meta_key,
				array( 'tree_json_string' => wp_json_encode( $tree ) )
			);
			if ( function_exists( '\Breakdance\Render\generateCacheForPost' ) ) {
				\Breakdance\Render\generateCacheForPost( $post_id );
			} elseif ( function_exists( 'do_action' ) ) {
				do_action( 'breakdance_clear_cache', $post_id );
			}
			return true;
		}

		// Fallback: direct meta write (legacy / Oxygen 6 without API).
		// wp_slash() keeps JSON escapes (backslashes in type names like
		// EssentialElements\Container) alive through update_post_meta's
		// automatic unslash.
		$json   = self::encode_tree( $tree );
		$result = update_post_meta( $post_id, $meta_key, wp_slash( $json ) );
		delete_post_meta( $post_id, self::css_cache_meta_key() );
		if ( function_exists( '\Breakdance\Render\generateCacheForPost' ) ) {
			\Breakdance\Render\generateCacheForPost( $post_id );
		}
		if ( function_exists( 'do_action' ) ) {
			do_action( 'breakdance_clear_cache', $post_id );
		}
		return (bool) $result;
	}

	/**
	 * Snapshot the current _breakdance_data meta before a write.
	 *
	 * The meta is stored byte-faithful: Breakdance keeps it as a JSON
	 * string ({ "tree_json_string": "{...}" }), and update_post_meta
	 * unslashes values — wp_slash() counteracts that, otherwise JSON
	 * escapes get eaten and the backup would restore corrupted data.
	 *
	 * Returns the backup timestamp, or 0 when there is nothing to back up.
	 */
	public static function backup( int $post_id ): int {
		$meta_key = self::data_meta_key();
		$raw      = get_post_meta( $post_id, $meta_key, true );
		if ( empty( $raw ) ) {
			return 0;
		}

		$ts = time();
		while ( get_post_meta( $post_id, self::BACKUP_META_PREFIX . $ts, true ) ) {
			$ts++; // Same-second collision guard.
		}

		update_post_meta( $post_id, self::BACKUP_META_PREFIX . $ts, wp_slash( (string) $raw ) );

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
	 * Restore a backup by timestamp. Writes the raw meta back directly —
	 * going through \Breakdance\Data\set_meta() would double-encode the
	 * JSON string.
	 */
	public static function restore( int $post_id, int $ts ): bool {
		$meta_key = self::data_meta_key();
		$data     = get_post_meta( $post_id, self::BACKUP_META_PREFIX . $ts, true );
		if ( ! is_string( $data ) || '' === $data ) {
			return false;
		}
		$decoded = json_decode( $data, true );
		if ( ! is_array( $decoded ) || ! isset( $decoded['tree_json_string'] ) ) {
			return false;
		}
		update_post_meta( $post_id, $meta_key, wp_slash( $data ) );
		if ( function_exists( '\Breakdance\Render\generateCacheForPost' ) ) {
			\Breakdance\Render\generateCacheForPost( $post_id );
		}
		if ( function_exists( 'do_action' ) ) {
			do_action( 'breakdance_clear_cache', $post_id );
		}
		return true;
	}

	/**
	 * Recursively find a node by ID in the tree.
	 */
	public static function find_node( array $tree, int $node_id ): ?array {
		$children = $tree['children'] ?? $tree['root']['children'] ?? array();
		foreach ( $children as $child ) {
			if ( isset( $child['id'] ) && (int) $child['id'] === $node_id ) {
				return $child;
			}
			if ( isset( $child['children'] ) && is_array( $child['children'] ) ) {
				$found = self::find_node( $child, $node_id );
				if ( $found !== null ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Recursively replace a node by ID in the tree. Returns modified tree or null.
	 */
	public static function replace_node( array $tree, int $node_id, array $new_node ): ?array {
		if ( isset( $tree['children'] ) && is_array( $tree['children'] ) ) {
			foreach ( $tree['children'] as $i => $child ) {
				if ( isset( $child['id'] ) && (int) $child['id'] === $node_id ) {
					$new_node['id']       = $node_id;
					$tree['children'][ $i ] = $new_node;
					return $tree;
				}
				if ( isset( $child['children'] ) ) {
					$result = self::replace_node( $child, $node_id, $new_node );
					if ( $result !== null ) {
						$tree['children'][ $i ] = $result;
						return $tree;
					}
				}
			}
		}
		if ( isset( $tree['root'] ) && is_array( $tree['root'] ) && isset( $tree['root']['children'] ) && is_array( $tree['root']['children'] ) ) {
			$result = self::replace_node( $tree['root'], $node_id, $new_node );
			if ( $result !== null ) {
				$tree['root'] = $result;
				return $tree;
			}
		}
		return null;
	}

	/**
	 * Recursively delete a node by ID from the tree. Returns modified tree or null.
	 */
	public static function delete_node( array $tree, int $node_id ): ?array {
		if ( isset( $tree['children'] ) && is_array( $tree['children'] ) ) {
			foreach ( $tree['children'] as $i => $child ) {
				if ( isset( $child['id'] ) && (int) $child['id'] === $node_id ) {
					array_splice( $tree['children'], $i, 1 );
					return $tree;
				}
				if ( isset( $child['children'] ) ) {
					$result = self::delete_node( $child, $node_id );
					if ( $result !== null ) {
						$tree['children'][ $i ] = $result;
						return $tree;
					}
				}
			}
		}
		if ( isset( $tree['root'] ) && is_array( $tree['root'] ) && isset( $tree['root']['children'] ) && is_array( $tree['root']['children'] ) ) {
			$result = self::delete_node( $tree['root'], $node_id );
			if ( $result !== null ) {
				$tree['root'] = $result;
				return $tree;
			}
		}
		return null;
	}

	/**
	 * Add a node as a child of the specified parent node (or root if parent_id is 0).
	 */
	public static function add_node( array $tree, int $parent_id, array $new_node ): ?array {
		// Assign next node ID.
		$next_id = $tree['_nextNodeId'] ?? $tree['root']['_nextNodeId'] ?? 0;
		$next_id = (int) $next_id;
		$new_node['id'] = $next_id;
		$next_id++;

		if ( $parent_id === 0 ) {
			// Add to root children.
			if ( isset( $tree['children'] ) ) {
				$tree['children'][] = $new_node;
			} elseif ( isset( $tree['root']['children'] ) ) {
				$tree['root']['children'][] = $new_node;
			} else {
				$tree['children'] = array( $new_node );
			}
			if ( isset( $tree['_nextNodeId'] ) ) {
				$tree['_nextNodeId'] = $next_id;
			} elseif ( isset( $tree['root']['_nextNodeId'] ) ) {
				$tree['root']['_nextNodeId'] = $next_id;
			}
			return $tree;
		}

		if ( isset( $tree['children'] ) && is_array( $tree['children'] ) ) {
			foreach ( $tree['children'] as $i => $child ) {
				if ( isset( $child['id'] ) && (int) $child['id'] === $parent_id ) {
					if ( ! isset( $tree['children'][ $i ]['children'] ) || ! is_array( $tree['children'][ $i ]['children'] ) ) {
						$tree['children'][ $i ]['children'] = array();
					}
					$tree['children'][ $i ]['children'][] = $new_node;
					if ( isset( $tree['_nextNodeId'] ) ) {
						$tree['_nextNodeId'] = $next_id;
					} elseif ( isset( $tree['root']['_nextNodeId'] ) ) {
						$tree['root']['_nextNodeId'] = $next_id;
					}
					return $tree;
				}
				if ( isset( $child['children'] ) ) {
					$result = self::add_node( $child, $parent_id, $new_node );
					if ( $result !== null ) {
						$tree['children'][ $i ] = $result;
						if ( isset( $tree['_nextNodeId'] ) ) {
							$tree['_nextNodeId'] = $next_id;
						}
						return $tree;
					}
				}
			}
		}
		if ( isset( $tree['root'] ) && is_array( $tree['root'] ) && isset( $tree['root']['children'] ) && is_array( $tree['root']['children'] ) ) {
			$result = self::add_node( $tree['root'], $parent_id, $new_node );
			if ( $result !== null ) {
				$tree['root'] = $result;
				return $tree;
			}
		}
		return null;
	}

	/**
	 * Count all element nodes in a tree (for dry-run reports).
	 */
	public static function count_nodes( array $tree ): int {
		$count = 0;
		if ( isset( $tree['id'] ) && isset( $tree['data'] ) ) {
			$count++;
		}
		$children = $tree['children'] ?? $tree['root']['children'] ?? array();
		if ( is_array( $children ) ) {
			foreach ( $children as $child ) {
				if ( is_array( $child ) ) {
					$count += self::count_nodes( $child );
				}
			}
		}
		return $count;
	}

	/**
	 * Whether a value is an element node (has id + data.type).
	 *
	 * @param mixed $value Value to check.
	 */
	public static function is_node( $value ): bool {
		return is_array( $value )
			&& isset( $value['id'] )
			&& isset( $value['data'] ) && is_array( $value['data'] )
			&& isset( $value['data']['type'] );
	}

	/**
	 * Last segment of a namespaced element type (EssentialElements\Text → Text).
	 */
	public static function short_type( string $type ): string {
		$pos = strrpos( $type, '\\' );
		return false === $pos ? $type : substr( $type, $pos + 1 );
	}

	/**
	 * Flatten the tree into a list of element nodes with breadcrumb paths.
	 *
	 * Easier for an MCP client to navigate than the raw nested tree JSON —
	 * each row carries the node id needed by bd-get-node / bd-update-node /
	 * bd-delete-node / bd-convert-element.
	 *
	 * @return array<int, array{id:mixed,type:string,path:string,label:string,classes:string[],children_count:int}>
	 */
	public static function list_nodes( array $tree ): array {
		$out  = array();
		$walk = function ( array $node, array $path ) use ( &$walk, &$out ) {
			if ( ! self::is_node( $node ) ) {
				foreach ( $node as $value ) {
					if ( is_array( $value ) ) {
						$walk( $value, $path );
					}
				}
				return;
			}

			$type  = (string) $node['data']['type'];
			$path  = array_merge( $path, array( self::short_type( $type ) . '#' . $node['id'] ) );
			$out[] = array(
				'id'             => $node['id'],
				'type'           => $type,
				'path'           => implode( ' › ', $path ),
				'label'          => self::node_label( $node ),
				'classes'        => array_values( (array) ( $node['data']['properties']['meta']['classes'] ?? array() ) ),
				'children_count' => isset( $node['children'] ) && is_array( $node['children'] ) ? count( $node['children'] ) : 0,
			);

			if ( isset( $node['children'] ) && is_array( $node['children'] ) ) {
				foreach ( $node['children'] as $child ) {
					if ( is_array( $child ) ) {
						$walk( $child, $path );
					}
				}
			}
		};
		$walk( $tree, array() );
		return $out;
	}

	/**
	 * Short identifying text for a node (e.g. a text-content snippet).
	 */
	private static function node_label( array $node ): string {
		$text = $node['data']['properties']['content']['content']['text'] ?? '';
		if ( ! is_string( $text ) ) {
			return '';
		}
		$text = trim( wp_strip_all_tags( $text ) );
		return function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $text, 0, 60, '…' ) : substr( $text, 0, 60 );
	}
}
