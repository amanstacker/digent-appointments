<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DGAP_Worker_Repo {

	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'dgap_workers';
	}

	private static function cache_group() {
		return 'dgap_workers';
	}

	/* ================= Get ================= */

	public static function get_all() {
		$cache_key = 'dgap_all_workers';
		$cached    = wp_cache_get( $cache_key, self::cache_group() );

		if ( false !== $cached ) {
			return $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$results = $wpdb->get_results( "SELECT * FROM " . self::table() . " ORDER BY id DESC", ARRAY_A );

		// Add image_url for each worker
		foreach ( $results as &$worker ) {
			$worker['image_url'] = ! empty( $worker['image_id'] ) ? wp_get_attachment_url( $worker['image_id'] ) : '';
		}

		wp_cache_set( $cache_key, $results, self::cache_group() );

		return $results;
	}

	public static function count_all() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
	}

	public static function get_filtered( $filters = [] ) {
		global $wpdb;

		$where  = [ '1=1' ];
		$params = [];

		if ( isset( $filters['status'] ) && $filters['status'] !== '' ) {
			$where[]  = 'status = %d';
			$params[] = absint( $filters['status'] );
		}

		if ( ! empty( $filters['s'] ) ) {
			$search   = '%' . $wpdb->esc_like( sanitize_text_field( $filters['s'] ) ) . '%';
			$where[]  = "(full_name LIKE %s OR email LIKE %s OR phone LIKE %s)";
			$params[] = $search;
			$params[] = $search;
			$params[] = $search;
		}

		$where_sql = implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic WHERE clauses built from sanitized/prepared conditions.
		$sql       = 'SELECT * FROM ' . self::table() . " WHERE {$where_sql} ORDER BY id DESC";

		if ( ! empty( $params ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
			return $rows;
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $rows;
	}

	public static function get( $id ) {
		$cache_key = 'dgap_worker_' . $id;
		$cached    = wp_cache_get( $cache_key, self::cache_group() );

		if ( false !== $cached ) {
			return $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$worker = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE id = %d", $id ), ARRAY_A );

		if ( $worker ) {
			$worker['image_url'] = ! empty( $worker['image_id'] ) ? wp_get_attachment_url( $worker['image_id'] ) : '';
		}

		wp_cache_set( $cache_key, $worker, self::cache_group() );

		return $worker;
	}

	/* ================= Insert ================= */

	public static function insert( $data ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert(
			self::table(),
			[
				'full_name'      => $data['full_name'],
				'email'          => $data['email'],
				'phone_dial_code'=> $data['phone_dial_code'],
				'phone'          => $data['phone'],
				'description'    => $data['description'],
				'image_id'       => $data['image_id'] ?? null, // added image_id
				'color'          => $data['color'] ?? '#2563eb',
				'status'         => $data['status'],
			],
			[
				'%s', // full_name
				'%s', // email
				'%s', // phone_dial_code
				'%s', // phone
				'%s', // description
				'%d', // image_id
				'%s', // color
				'%d', // status
			]
		);

		if ( false === $result ) {
			return new WP_Error(
				'db_insert_failed',
				$wpdb->last_error ?: __( 'Failed to insert worker.', 'digent-appointments' )
			);
		}

		wp_cache_delete( 'dgap_all_workers', self::cache_group() );

		return (int) $wpdb->insert_id;
	}

	/* ================= Update ================= */

	public static function update( $id, $data ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->update(
			self::table(),
			[
				'full_name'      => $data['full_name'],
				'email'          => $data['email'],
				'phone_dial_code'=> $data['phone_dial_code'],
				'phone'          => $data['phone'],
				'description'    => $data['description'],
				'image_id'       => $data['image_id'] ?? null, // added image_id
				'color'          => $data['color'] ?? '#2563eb',
				'status'         => $data['status'],
			],
			[ 'id' => $id ],
			[
				'%s', // full_name
				'%s', // email
				'%s', // phone_dial_code
				'%s', // phone
				'%s', // description
				'%d', // image_id
				'%s', // color
				'%d', // status
			],
			[ '%d' ]
		);

		if ( false === $result ) {
			return new WP_Error(
				'db_update_failed',
				$wpdb->last_error ?: __( 'Failed to update worker.', 'digent-appointments' )
			);
		}

		wp_cache_delete( 'dgap_all_workers', self::cache_group() );
		wp_cache_delete( 'dgap_worker_' . $id, self::cache_group() );

		return (int) $result;
	}

	/* ================= Delete ================= */

	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->delete(
			self::table(),
			[ 'id' => $id ],
			[ '%d' ]
		);

		if ( false === $result ) {
			return new WP_Error(
				'db_delete_failed',
				$wpdb->last_error ?: __( 'Failed to delete worker.', 'digent-appointments' )
			);
		}

		wp_cache_delete( 'dgap_all_workers', self::cache_group() );
		wp_cache_delete( 'dgap_worker_' . $id, self::cache_group() );

		return (int) $result;
	}

	public static function bulk_update_status( $ids, $status ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
		if ( empty( $ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$table        = self::table();
		$params       = array_merge( [ $table, absint( $status ) ], $ids );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Placeholders generated strictly for absint IDs.
		$updated = $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = %d WHERE id IN ({$placeholders})", ...$params ) );

		wp_cache_delete( 'dgap_all_workers', self::cache_group() );
		foreach ( $ids as $id ) {
			wp_cache_delete( 'dgap_worker_' . $id, self::cache_group() );
		}

		return (int) $updated;
	}

	public static function bulk_delete( $ids ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
		if ( empty( $ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$table        = self::table();
		$params       = array_merge( [ $table ], $ids );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Placeholders generated strictly for absint IDs.
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE id IN ({$placeholders})", ...$params ) );

		wp_cache_delete( 'dgap_all_workers', self::cache_group() );
		foreach ( $ids as $id ) {
			wp_cache_delete( 'dgap_worker_' . $id, self::cache_group() );
		}

		return (int) $deleted;
	}
	/* ================= Vacation Select2 ================= */

	public static function search_for_vacation( $search = '', $page = 1, $limit = 10 ) {

		global $wpdb;

		$offset = ( $page - 1 ) * $limit;

		$where = '1=1';

		if ( $search ) {
			$like  = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= $wpdb->prepare(
				" AND full_name LIKE %s",
				$like
			);
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::table() . " WHERE {$where}" );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$results = $wpdb->get_results( $wpdb->prepare( "SELECT id, full_name FROM " . self::table() . " WHERE {$where} ORDER BY full_name ASC LIMIT %d OFFSET %d", $limit, $offset ), ARRAY_A );

		return [
			'items' => array_map( function ( $row ) {
				return [
					'id'   => (int) $row['id'],
					'text' => trim( $row['full_name'] ),
				];
			}, $results ),
			'more'  => ( $offset + $limit ) < $total,
		];
	}

}
