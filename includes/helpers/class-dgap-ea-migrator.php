<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Easy Appointments -> Digent Appointments Migration Engine.
 */
class DGAP_EA_Migrator {

	const MAP_OPTION = 'dgap_ea_migration_map';

	/**
	 * Check whether the Easy Appointments plugin is currently active.
	 *
	 * @return bool
	 */
	public static function is_ea_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( 'easy-appointments/main.php' ) || defined( 'EASY_APPOINTMENTS_VERSION' );
	}

	/**
	 * Detect Easy Appointments tables and row counts.
	 *
	 * @return array Detection summary.
	 */
	public static function detect() {
		global $wpdb;

		$tables = [
			'locations'   => $wpdb->prefix . 'ea_locations',
			'services'    => $wpdb->prefix . 'ea_services',
			'workers'     => $wpdb->prefix . 'ea_staff',
			'connections' => $wpdb->prefix . 'ea_connections',
			'bookings'    => $wpdb->prefix . 'ea_appointments',
			'options'     => $wpdb->prefix . 'ea_options',
			'customers'   => $wpdb->prefix . 'ea_customers',
			'meta_fields' => $wpdb->prefix . 'ea_meta_fields',
			'fields'      => $wpdb->prefix . 'ea_fields',
		];

		$exists = [];
		$counts = [
			'locations'   => 0,
			'services'    => 0,
			'workers'     => 0,
			'connections' => 0,
			'bookings'    => 0,
			'options'     => 0,
		];

		foreach ( $tables as $key => $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found          = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );
			$exists[ $key ] = $found;

			if ( $found && isset( $counts[ $key ] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$counts[ $key ] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
			}
		}

		$has_ea_tables = (
			$exists['locations'] ||
			$exists['services'] ||
			$exists['workers'] ||
			$exists['connections'] ||
			$exists['bookings'] ||
			$exists['options']
		);

		$total_records = $counts['locations'] + $counts['services'] + $counts['workers'] + $counts['connections'] + $counts['bookings'];

		return [
			'detected'      => $has_ea_tables,
			'exists'        => $exists,
			'counts'        => $counts,
			'total_records' => $total_records,
			'has_data'      => ( $total_records > 0 || $counts['options'] > 0 ),
		];
	}

	/**
	 * Run migration from Easy Appointments to Digent Appointments.
	 *
	 * @param array $args Selective migration flags.
	 * @return array Migration result counts.
	 */
	public static function migrate( array $args = [] ) {
		global $wpdb;

		$defaults = [
			'locations'   => true,
			'services'    => true,
			'workers'     => true,
			'connections' => true,
			'bookings'    => true,
			'settings'    => true,
		];
		$opts = wp_parse_args( $args, $defaults );

		if ( ! self::is_ea_active() ) {
			return [
				'success' => false,
				'message' => __( 'Easy Appointments plugin must be active to run migration. Please activate Easy Appointments first.', 'digent-appointments' ),
			];
		}

		$detect = self::detect();
		if ( ! $detect['detected'] ) {
			return [
				'success' => false,
				'message' => __( 'No Easy Appointments database tables were found on this site.', 'digent-appointments' ),
			];
		}

		$map = get_option( self::MAP_OPTION, [] );
		if ( ! is_array( $map ) ) {
			$map = [];
		}
		foreach ( [ 'locations', 'services', 'workers', 'connections', 'bookings' ] as $k ) {
			if ( ! isset( $map[ $k ] ) || ! is_array( $map[ $k ] ) ) {
				$map[ $k ] = [];
			}
		}

		$stats = [
			'locations'   => 0,
			'services'    => 0,
			'workers'     => 0,
			'connections' => 0,
			'customers'   => 0,
			'bookings'    => 0,
			'settings'    => 0,
			'skipped'     => 0,
		];

		if ( ! empty( $opts['locations'] ) && $detect['exists']['locations'] ) {
			self::migrate_locations( $map, $stats );
		}

		if ( ! empty( $opts['services'] ) && $detect['exists']['services'] ) {
			self::migrate_services( $map, $stats );
		}

		if ( ! empty( $opts['workers'] ) && $detect['exists']['workers'] ) {
			self::migrate_workers( $map, $stats );
		}

		if ( ! empty( $opts['connections'] ) && $detect['exists']['connections'] ) {
			self::migrate_connections( $map, $stats );
		}

		if ( ! empty( $opts['bookings'] ) && $detect['exists']['bookings'] ) {
			self::migrate_bookings( $detect['exists'], $map, $stats );
		}

		if ( ! empty( $opts['settings'] ) && $detect['exists']['options'] ) {
			self::migrate_settings( $stats );
		}

		update_option( self::MAP_OPTION, $map, false );
		wp_cache_flush();

		return [
			'success' => true,
			'stats'   => $stats,
		];
	}

	/**
	 * Check if a row ID still exists in a DGAP table.
	 *
	 * @param string $table DGAP table name.
	 * @param int    $id    Row ID.
	 * @return bool
	 */
	private static function dgap_row_exists( $table, $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( $id <= 0 ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE id = %d', $table, $id ) ) > 0;
	}

	/**
	 * Migrate ea_locations -> dgap_locations.
	 *
	 * @param array $map   ID map (by ref).
	 * @param array $stats Migration counters (by ref).
	 */
	private static function migrate_locations( array &$map, array &$stats ) {
		global $wpdb;
		$src = $wpdb->prefix . 'ea_locations';
		$dst = $wpdb->prefix . 'dgap_locations';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $src ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$ea_id = (int) ( $row['id'] ?? 0 );
			if ( $ea_id <= 0 ) {
				continue;
			}

			if ( isset( $map['locations'][ $ea_id ] ) && self::dgap_row_exists( $dst, $map['locations'][ $ea_id ] ) ) {
				++$stats['skipped'];
				continue;
			}

			$loc_name    = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			$loc_address = sanitize_textarea_field( (string) ( $row['address'] ?? '' ) );

			// Natural-key fallback: avoid duplicating an already-present location.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_loc = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE name = %s AND address = %s LIMIT 1',
					$dst,
					$loc_name,
					$loc_address
				)
			);
			if ( $existing_loc > 0 ) {
				$map['locations'][ $ea_id ] = $existing_loc;
				++$stats['skipped'];
				continue;
			}

			$lat = '';
			$lng = '';
			if ( ! empty( $row['cord'] ) && false !== strpos( (string) $row['cord'], ',' ) ) {
				$parts = array_map( 'trim', explode( ',', (string) $row['cord'], 2 ) );
				$lat   = sanitize_text_field( $parts[0] ?? '' );
				$lng   = sanitize_text_field( $parts[1] ?? '' );
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert(
				$dst,
				[
					'name'      => sanitize_text_field( (string) ( $row['name'] ?? '' ) ),
					'address'   => sanitize_textarea_field( (string) ( $row['address'] ?? '' ) ),
					'city'      => sanitize_text_field( (string) ( $row['location'] ?? '' ) ),
					'latitude'  => $lat,
					'longitude' => $lng,
					'status'    => 1,
				],
				[ '%s', '%s', '%s', '%s', '%s', '%d' ]
			);

			if ( $inserted ) {
				$map['locations'][ $ea_id ] = (int) $wpdb->insert_id;
				++$stats['locations'];
			}
		}
	}

	/**
	 * Migrate ea_services -> dgap_services.
	 *
	 * @param array $map   ID map (by ref).
	 * @param array $stats Migration counters (by ref).
	 */
	private static function migrate_services( array &$map, array &$stats ) {
		global $wpdb;
		$src = $wpdb->prefix . 'ea_services';
		$dst = $wpdb->prefix . 'dgap_services';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $src ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$ea_id = (int) ( $row['id'] ?? 0 );
			if ( $ea_id <= 0 ) {
				continue;
			}

			if ( isset( $map['services'][ $ea_id ] ) && self::dgap_row_exists( $dst, $map['services'][ $ea_id ] ) ) {
				++$stats['skipped'];
				continue;
			}

			$srv_name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			$duration = max( 1, absint( $row['duration'] ?? 30 ) );

			// Natural-key fallback: avoid duplicating an already-present service.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_srv = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE name = %s AND duration = %d LIMIT 1',
					$dst,
					$srv_name,
					$duration
				)
			);
			if ( $existing_srv > 0 ) {
				$map['services'][ $ea_id ] = $existing_srv;
				++$stats['skipped'];
				continue;
			}
			$slot_step = absint( $row['slot_step'] ?? 0 );
			if ( $slot_step <= 0 ) {
				$slot_step = $duration;
			}
			$color = sanitize_hex_color( (string) ( $row['service_color'] ?? '' ) );
			if ( empty( $color ) ) {
				$color = '#2563eb';
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert(
				$dst,
				[
					'name'             => sanitize_text_field( (string) ( $row['name'] ?? '' ) ),
					'description'      => sanitize_textarea_field( (string) ( $row['description'] ?? '' ) ),
					'duration'         => $duration,
					'slot_step'        => $slot_step,
					'buffer_before'    => absint( $row['block_before'] ?? 0 ),
					'buffer_after'     => absint( $row['block_after'] ?? 0 ),
					'daily_limit'      => absint( $row['daily_limit'] ?? 0 ),
					'advanced_booking' => absint( $row['advance_booking_days'] ?? 0 ),
					'price'            => (float) ( $row['price'] ?? 0 ),
					'color'            => $color,
					'status'           => 1,
				],
				[ '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%f', '%s', '%d' ]
			);

			if ( $inserted ) {
				$map['services'][ $ea_id ] = (int) $wpdb->insert_id;
				++$stats['services'];
			}
		}
	}

	/**
	 * Migrate ea_staff -> dgap_workers.
	 *
	 * @param array $map   ID map (by ref).
	 * @param array $stats Migration counters (by ref).
	 */
	private static function migrate_workers( array &$map, array &$stats ) {
		global $wpdb;
		$src = $wpdb->prefix . 'ea_staff';
		$dst = $wpdb->prefix . 'dgap_workers';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $src ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$ea_id = (int) ( $row['id'] ?? 0 );
			if ( $ea_id <= 0 ) {
				continue;
			}

			if ( isset( $map['workers'][ $ea_id ] ) && self::dgap_row_exists( $dst, $map['workers'][ $ea_id ] ) ) {
				++$stats['skipped'];
				continue;
			}

			$wrk_name  = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			$wrk_email = sanitize_email( (string) ( $row['email'] ?? '' ) );

			// Natural-key fallback: avoid duplicating an already-present worker by email or full name.
			if ( '' !== $wrk_email ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing_wrk = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE email = %s LIMIT 1', $dst, $wrk_email ) );
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing_wrk = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE full_name = %s LIMIT 1', $dst, $wrk_name ) );
			}
			if ( $existing_wrk > 0 ) {
				$map['workers'][ $ea_id ] = $existing_wrk;
				++$stats['skipped'];
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert(
				$dst,
				[
					'full_name'   => sanitize_text_field( (string) ( $row['name'] ?? '' ) ),
					'description' => sanitize_textarea_field( (string) ( $row['description'] ?? '' ) ),
					'email'       => sanitize_email( (string) ( $row['email'] ?? '' ) ),
					'phone'       => sanitize_text_field( (string) ( $row['phone'] ?? '' ) ),
					'status'      => 1,
				],
				[ '%s', '%s', '%s', '%s', '%d' ]
			);

			if ( $inserted ) {
				$map['workers'][ $ea_id ] = (int) $wpdb->insert_id;
				++$stats['workers'];
			}
		}
	}

	/**
	 * Parse EA day_of_week string into normalized weekday keys.
	 *
	 * @param string $raw EA day_of_week value.
	 * @return string[]
	 */
	private static function parse_days( $raw ) {
		$num_map = [
			'1' => 'monday',
			'2' => 'tuesday',
			'3' => 'wednesday',
			'4' => 'thursday',
			'5' => 'friday',
			'6' => 'saturday',
			'7' => 'sunday',
			'0' => 'sunday',
		];
		$valid = [ 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ];

		$days  = [];
		$parts = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $raw ) ) ) );
		foreach ( $parts as $part ) {
			if ( isset( $num_map[ $part ] ) ) {
				$days[] = $num_map[ $part ];
			} elseif ( in_array( $part, $valid, true ) ) {
				$days[] = $part;
			}
		}

		return array_values( array_unique( $days ) );
	}

	/**
	 * Migrate ea_connections -> dgap_connections (grouped by entity tuple & date range).
	 *
	 * @param array $map   ID map (by ref).
	 * @param array $stats Migration counters (by ref).
	 */
	private static function migrate_connections( array &$map, array &$stats ) {
		global $wpdb;
		$src = $wpdb->prefix . 'ea_connections';
		$dst = $wpdb->prefix . 'dgap_connections';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $src ), ARRAY_A );
		if ( empty( $rows ) ) {
			return;
		}

		$groups = [];
		foreach ( $rows as $row ) {
			$ea_id = (int) ( $row['id'] ?? 0 );
			if ( $ea_id <= 0 ) {
				continue;
			}

			if ( isset( $map['connections'][ $ea_id ] ) && self::dgap_row_exists( $dst, $map['connections'][ $ea_id ] ) ) {
				++$stats['skipped'];
				continue;
			}

			$loc_id = (int) ( $map['locations'][ (int) ( $row['location'] ?? 0 ) ] ?? 0 );
			$srv_id = (int) ( $map['services'][ (int) ( $row['service'] ?? 0 ) ] ?? 0 );
			$wrk_id = (int) ( $map['workers'][ (int) ( $row['worker'] ?? 0 ) ] ?? 0 );

			if ( $loc_id <= 0 || $srv_id <= 0 || $wrk_id <= 0 ) {
				++$stats['skipped'];
				continue;
			}

			$day_from = ! empty( $row['day_from'] ) && '0000-00-00' !== $row['day_from'] ? $row['day_from'] : current_time( 'Y-m-d' );
			$day_to   = ! empty( $row['day_to'] ) && '0000-00-00' !== $row['day_to'] ? $row['day_to'] : '';
			$working  = isset( $row['is_working'] ) ? (int) $row['is_working'] : 1;

			$group_key = implode( '|', [ $loc_id, $srv_id, $wrk_id, $day_from, $day_to, $working ] );
			if ( ! isset( $groups[ $group_key ] ) ) {
				$groups[ $group_key ] = [
					'location_id' => $loc_id,
					'service_id'  => $srv_id,
					'worker_id'   => $wrk_id,
					'date_start'  => $day_from,
					'date_end'    => $day_to,
					'status'      => ( 1 === $working ) ? 1 : 0,
					'capacity'    => max( 1, absint( $row['slot_count'] ?? 1 ) ),
					'repeat'      => max( 1, absint( $row['repeat_week'] ?? 1 ) ),
					'ea_ids'      => [],
					'day_windows' => [],
				];
			}

			$groups[ $group_key ]['ea_ids'][] = $ea_id;
			$open  = substr( (string) ( $row['time_from'] ?? '09:00:00' ), 0, 5 );
			$close = substr( (string) ( $row['time_to'] ?? '17:00:00' ), 0, 5 );
			foreach ( self::parse_days( $row['day_of_week'] ?? '' ) as $day ) {
				$groups[ $group_key ]['day_windows'][ $day ][] = [ $open, $close ];
			}
		}

		$all_days = [ 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ];
		foreach ( $groups as $g ) {
			$availability = [];
			foreach ( $all_days as $day ) {
				if ( empty( $g['day_windows'][ $day ] ) ) {
					$availability[ $day ] = [
						'status' => 'closed',
						'open'   => null,
						'close'  => null,
						'breaks' => [],
					];
					continue;
				}

				$windows = $g['day_windows'][ $day ];
				usort(
					$windows,
					static function ( $a, $b ) {
						return strcmp( $a[0], $b[0] );
					}
				);

				$day_open  = $windows[0][0];
				$day_close = $windows[ count( $windows ) - 1 ][1];
				$breaks    = [];
				$count_w   = count( $windows );
				for ( $i = 0; $i < $count_w - 1; $i++ ) {
					if ( $windows[ $i ][1] < $windows[ $i + 1 ][0] ) {
						$breaks[] = [
							'start' => $windows[ $i ][1],
							'end'   => $windows[ $i + 1 ][0],
						];
					}
				}

				$availability[ $day ] = [
					'status' => 'open',
					'open'   => $day_open,
					'close'  => $day_close,
					'breaks' => $breaks,
				];
			}

			$is_infinite = empty( $g['date_end'] ) ? 1 : 0;

			// Natural-key fallback: if a connection for this tuple + start date + status already exists, merge new days/shifts instead of duplicating.
			if ( $is_infinite ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing_conn = $wpdb->get_row(
					$wpdb->prepare(
						'SELECT id, availability FROM %i WHERE location_id = %d AND service_id = %d AND worker_id = %d AND date_start = %s AND is_infinite = 1 AND status = %d LIMIT 1',
						$dst,
						$g['location_id'],
						$g['service_id'],
						$g['worker_id'],
						$g['date_start'],
						$g['status']
					),
					ARRAY_A
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing_conn = $wpdb->get_row(
					$wpdb->prepare(
						'SELECT id, availability FROM %i WHERE location_id = %d AND service_id = %d AND worker_id = %d AND date_start = %s AND date_end = %s AND status = %d LIMIT 1',
						$dst,
						$g['location_id'],
						$g['service_id'],
						$g['worker_id'],
						$g['date_start'],
						$g['date_end'],
						$g['status']
					),
					ARRAY_A
				);
			}

			if ( ! empty( $existing_conn['id'] ) ) {
				$existing_id   = (int) $existing_conn['id'];
				$existing_json = json_decode( (string) ( $existing_conn['availability'] ?? '' ), true );
				if ( is_array( $existing_json ) ) {
					foreach ( $all_days as $day ) {
						if ( isset( $availability[ $day ]['status'] ) && 'open' === $availability[ $day ]['status'] ) {
							$existing_json[ $day ] = $availability[ $day ];
						}
					}
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->update(
						$dst,
						[ 'availability' => wp_json_encode( $existing_json ) ],
						[ 'id' => $existing_id ],
						[ '%s' ],
						[ '%d' ]
					);
				}
				foreach ( $g['ea_ids'] as $ea_cid ) {
					$map['connections'][ $ea_cid ] = $existing_id;
				}
				++$stats['skipped'];
				continue;
			}

			$insert_data = [
				'location_id'     => $g['location_id'],
				'service_id'      => $g['service_id'],
				'worker_id'       => $g['worker_id'],
				'capacity'        => $g['capacity'],
				'availability'    => wp_json_encode( $availability ),
				'recurrence_type' => 'weekly',
				'repeat_interval' => $g['repeat'],
				'date_start'      => $g['date_start'],
				'date_end'        => $is_infinite ? null : $g['date_end'],
				'status'          => $g['status'],
				'is_infinite'     => $is_infinite,
			];
			$formats = [ '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%s', $is_infinite ? null : '%s', '%d', '%d' ];
			if ( $is_infinite ) {
				unset( $insert_data['date_end'] );
				array_splice( $formats, 8, 1 );
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert( $dst, $insert_data, $formats );
			if ( $inserted ) {
				$new_id = (int) $wpdb->insert_id;
				foreach ( $g['ea_ids'] as $ea_cid ) {
					$map['connections'][ $ea_cid ] = $new_id;
				}
				++$stats['connections'];
			}
		}
	}

	/**
	 * Find or create a DGAP customer by email.
	 *
	 * @param string $email   Customer email.
	 * @param string $name    Customer name.
	 * @param string $phone   Customer phone.
	 * @param int    $user_id WordPress user ID.
	 * @param array  $stats   Migration counters (by ref).
	 * @return int DGAP customer ID.
	 */
	private static function resolve_customer( $email, $name, $phone, $user_id, array &$stats ) {
		global $wpdb;
		$table = $wpdb->prefix . 'dgap_customers';
		$email = sanitize_email( $email );

		if ( empty( $email ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE email = %s LIMIT 1', $table, $email ) );
		if ( $existing_id > 0 ) {
			return $existing_id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			[
				'user_id'   => $user_id > 0 ? $user_id : null,
				'email'     => $email,
				'full_name' => ! empty( $name ) ? sanitize_text_field( $name ) : $email,
				'phone'     => sanitize_text_field( $phone ),
				'status'    => 1,
			],
			[ '%d', '%s', '%s', '%s', '%d' ]
		);

		if ( $inserted ) {
			++$stats['customers'];
			return (int) $wpdb->insert_id;
		}

		return 0;
	}

	/**
	 * Migrate ea_appointments (+ ea_fields) -> dgap_bookings (+ dgap_customers).
	 *
	 * @param array $exists Table existence flags.
	 * @param array $map    ID map (by ref).
	 * @param array $stats  Migration counters (by ref).
	 */
	private static function migrate_bookings( array $exists, array &$map, array &$stats ) {
		global $wpdb;
		$src      = $wpdb->prefix . 'ea_appointments';
		$dst      = $wpdb->prefix . 'dgap_bookings';
		$conn_tbl = $wpdb->prefix . 'dgap_connections';

		$fields_by_app = [];
		if ( ! empty( $exists['fields'] ) && ! empty( $exists['meta_fields'] ) ) {
			$f_tbl = $wpdb->prefix . 'ea_fields';
			$m_tbl = $wpdb->prefix . 'ea_meta_fields';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$f_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT f.app_id, f.value, m.slug, m.label FROM %i f LEFT JOIN %i m ON m.id = f.field_id',
					$f_tbl,
					$m_tbl
				),
				ARRAY_A
			);
			foreach ( (array) $f_rows as $fr ) {
				$aid = (int) ( $fr['app_id'] ?? 0 );
				if ( $aid > 0 ) {
					$fields_by_app[ $aid ][] = $fr;
				}
			}
		}

		$status_map = [
			'pending'   => 'pending',
			'confirmed' => 'confirmed',
			'reserved'  => 'reserved',
			'abandoned' => 'abandoned',
			'cancelled' => 'cancelled',
			'canceled'  => 'cancelled',
			'expired'   => 'expired',
		];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $src ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$ea_id = (int) ( $row['id'] ?? 0 );
			if ( $ea_id <= 0 ) {
				continue;
			}

			if ( isset( $map['bookings'][ $ea_id ] ) && self::dgap_row_exists( $dst, $map['bookings'][ $ea_id ] ) ) {
				++$stats['skipped'];
				continue;
			}

			$loc_id = (int) ( $map['locations'][ (int) ( $row['location'] ?? 0 ) ] ?? 0 );
			$srv_id = (int) ( $map['services'][ (int) ( $row['service'] ?? 0 ) ] ?? 0 );
			$wrk_id = (int) ( $map['workers'][ (int) ( $row['worker'] ?? 0 ) ] ?? 0 );

			if ( $loc_id <= 0 || $srv_id <= 0 || $wrk_id <= 0 ) {
				++$stats['skipped'];
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$conn_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE location_id = %d AND service_id = %d AND worker_id = %d ORDER BY id ASC LIMIT 1',
					$conn_tbl,
					$loc_id,
					$srv_id,
					$wrk_id
				)
			);

			$name  = (string) ( $row['name'] ?? '' );
			$email = (string) ( $row['email'] ?? '' );
			$phone = (string) ( $row['phone'] ?? '' );
			$note  = (string) ( $row['description'] ?? '' );

			$custom_fields = [];
			if ( ! empty( $fields_by_app[ $ea_id ] ) ) {
				foreach ( $fields_by_app[ $ea_id ] as $cf ) {
					$slug = sanitize_key( (string) ( $cf['slug'] ?? '' ) );
					$val  = sanitize_text_field( (string) ( $cf['value'] ?? '' ) );
					if ( 'name' === $slug && '' === $name ) {
						$name = $val;
					} elseif ( 'email' === $slug && '' === $email ) {
						$email = $val;
					} elseif ( 'phone' === $slug && '' === $phone ) {
						$phone = $val;
					} elseif ( 'description' === $slug && '' === $note ) {
						$note = $val;
					} elseif ( '' !== $slug && '' !== $val ) {
						$custom_fields[ $slug ] = $val;
					}
				}
			}

			if ( '' === $email ) {
				$email = 'ea-customer-' . $ea_id . '@migrated.local';
			}

			$user_id      = absint( $row['user'] ?? 0 );
			$customer_id  = self::resolve_customer( $email, $name, $phone, $user_id, $stats );
			$booking_date = sanitize_text_field( (string) ( $row['date'] ?? current_time( 'Y-m-d' ) ) );
			$start_time   = sanitize_text_field( (string) ( $row['start'] ?? '09:00:00' ) );

			// Natural-key fallback: avoid duplicating an already-present booking.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_booking = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE location_id = %d AND service_id = %d AND worker_id = %d AND booking_date = %s AND start_time = %s AND customer_id = %d LIMIT 1',
					$dst,
					$loc_id,
					$srv_id,
					$wrk_id,
					$booking_date,
					$start_time,
					$customer_id
				)
			);
			if ( $existing_booking > 0 ) {
				$map['bookings'][ $ea_id ] = $existing_booking;
				++$stats['skipped'];
				continue;
			}

			$serialized_cf = array_merge(
				[
					'_dgap_form_name'        => sanitize_text_field( $name ),
					'_dgap_form_email'       => sanitize_email( $email ),
					'_dgap_form_phone'       => sanitize_text_field( $phone ),
					'_dgap_form_description' => sanitize_textarea_field( $note ),
				],
				$custom_fields
			);

			$raw_status = strtolower( trim( (string) ( $row['status'] ?? 'pending' ) ) );
			$status     = $status_map[ $raw_status ] ?? 'pending';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert(
				$dst,
				[
					'user_id'       => $user_id,
					'connection_id' => $conn_id,
					'location_id'   => $loc_id,
					'service_id'    => $srv_id,
					'worker_id'     => $wrk_id,
					'booking_date'  => sanitize_text_field( (string) ( $row['date'] ?? current_time( 'Y-m-d' ) ) ),
					'start_time'    => sanitize_text_field( (string) ( $row['start'] ?? '09:00:00' ) ),
					'end_time'      => sanitize_text_field( (string) ( $row['end'] ?? '09:30:00' ) ),
					'customer_id'   => $customer_id,
					'booking_note'  => sanitize_textarea_field( $note ),
					'price'         => (float) ( $row['price'] ?? 0 ),
					'ip_address'    => sanitize_text_field( (string) ( $row['ip'] ?? '' ) ),
					'custom_fields' => maybe_serialize( $serialized_cf ),
					'status'        => $status,
					'created_at'    => ! empty( $row['created'] ) ? sanitize_text_field( (string) $row['created'] ) : current_time( 'mysql' ),
				],
				[ '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%f', '%s', '%s', '%s', '%s' ]
			);

			if ( $inserted ) {
				$map['bookings'][ $ea_id ] = (int) $wpdb->insert_id;
				++$stats['bookings'];
			}
		}
	}

	/**
	 * Migrate matching ea_options -> dgap_*_settings.
	 *
	 * @param array $stats Migration counters (by ref).
	 */
	private static function migrate_settings( array &$stats ) {
		global $wpdb;
		$src = $wpdb->prefix . 'ea_options';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ea_key, ea_value FROM %i', $src ), ARRAY_A );
		if ( empty( $rows ) ) {
			return;
		}

		$ea = [];
		foreach ( $rows as $r ) {
			if ( ! empty( $r['ea_key'] ) ) {
				$ea[ $r['ea_key'] ] = (string) ( $r['ea_value'] ?? '' );
			}
		}

		$general = get_option( 'dgap_general_settings', [] );
		$email   = get_option( 'dgap_email_notifications_settings', [] );
		$adv     = get_option( 'dgap_advanced_settings', [] );
		$general = is_array( $general ) ? $general : [];
		$email   = is_array( $email ) ? $email : [];
		$adv     = is_array( $adv ) ? $adv : [];

		$updated_count = 0;

		if ( isset( $ea['default.status'] ) && in_array( $ea['default.status'], [ 'pending', 'confirmed', 'reserved' ], true ) ) {
			$general['default_booking_status'] = $ea['default.status'];
			++$updated_count;
		}
		if ( isset( $ea['time_format'] ) ) {
			$general['time_format'] = ( 'am-pm' === $ea['time_format'] ) ? '12h' : '24h';
			++$updated_count;
		}
		if ( isset( $ea['price.hide'] ) ) {
			$general['show_price'] = ( '1' === $ea['price.hide'] ) ? 0 : 1;
			++$updated_count;
		}
		if ( isset( $ea['hide.decimal_in_price'] ) ) {
			$general['show_decimals'] = ( '1' === $ea['hide.decimal_in_price'] ) ? 0 : 1;
			++$updated_count;
		}
		if ( isset( $ea['currency.before'] ) ) {
			$general['currency_position'] = ( '1' === $ea['currency.before'] ) ? 'before' : 'after';
			++$updated_count;
		}
		if ( ! empty( $ea['trans.currency'] ) ) {
			$currency_map = [
				'$'   => 'USD',
				'€'   => 'EUR',
				'£'   => 'GBP',
				'₹'   => 'INR',
				'¥'   => 'JPY',
				'A$'  => 'AUD',
				'C$'  => 'CAD',
				'CHF' => 'CHF',
			];
			$raw_cur                  = trim( $ea['trans.currency'] );
			$general['currency_code'] = $currency_map[ $raw_cur ] ?? sanitize_text_field( $raw_cur );
			++$updated_count;
		}
		if ( isset( $ea['block.time'] ) ) {
			$general['min_lead_time'] = absint( $ea['block.time'] );
			++$updated_count;
		}
		if ( isset( $ea['cancel_time'] ) ) {
			$general['cancel_cutoff_time'] = absint( $ea['cancel_time'] );
			++$updated_count;
		}

		if ( isset( $ea['mail.send_email_notification'] ) ) {
			$email['enable_notifications'] = ( '1' === $ea['mail.send_email_notification'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( ! empty( $ea['pending.email'] ) ) {
			$email['admin_notification_email'] = sanitize_text_field( $ea['pending.email'] );
			++$updated_count;
		}
		if ( ! empty( $ea['send.from.email'] ) ) {
			$email['from_email'] = sanitize_email( $ea['send.from.email'] );
			++$updated_count;
		}
		if ( ! empty( $ea['admin_reply_to_address'] ) ) {
			$email['reply_to_email'] = sanitize_email( $ea['admin_reply_to_address'] );
			++$updated_count;
		}
		if ( isset( $ea['send.user.pending_email'] ) ) {
			$email['customer_email_pending_enabled'] = ( '1' === $ea['send.user.pending_email'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( isset( $ea['send.user.confirmed_email'] ) ) {
			$email['customer_email_confirmed_enabled'] = ( '1' === $ea['send.user.confirmed_email'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( isset( $ea['send.user.cancelled_email'] ) ) {
			$email['customer_email_cancelled_enabled'] = ( '1' === $ea['send.user.cancelled_email'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( isset( $ea['send.worker.pending_email'] ) ) {
			$email['employee_email_pending_enabled'] = ( '1' === $ea['send.worker.pending_email'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( isset( $ea['send.worker.confirmed_email'] ) ) {
			$email['employee_email_confirmed_enabled'] = ( '1' === $ea['send.worker.confirmed_email'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( isset( $ea['send.worker.cancelled_email'] ) ) {
			$email['employee_email_cancelled_enabled'] = ( '1' === $ea['send.worker.cancelled_email'] ) ? 1 : 0;
			++$updated_count;
		}

		if ( isset( $ea['gdpr.on'] ) ) {
			$adv['gdpr_enabled'] = ( '1' === $ea['gdpr.on'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( ! empty( $ea['gdpr.label'] ) ) {
			$adv['gdpr_label'] = sanitize_text_field( $ea['gdpr.label'] );
			++$updated_count;
		}
		if ( ! empty( $ea['gdpr.link'] ) ) {
			$adv['gdpr_privacy_url'] = esc_url_raw( $ea['gdpr.link'] );
			++$updated_count;
		}
		if ( isset( $ea['max.appointments_by_user'] ) && absint( $ea['max.appointments_by_user'] ) > 0 ) {
			$adv['daily_booking_limit'] = absint( $ea['max.appointments_by_user'] );
			++$updated_count;
		}
		if ( isset( $ea['css.off'] ) ) {
			$adv['disable_frontend_css'] = ( '1' === $ea['css.off'] ) ? 1 : 0;
			++$updated_count;
		}
		if ( ! empty( $ea['custom.css'] ) ) {
			$adv['custom_frontend_css'] = wp_strip_all_tags( $ea['custom.css'] );
			++$updated_count;
		}
		if ( ! empty( $ea['captcha3.site-key'] ) || ! empty( $ea['captcha.site-key'] ) ) {
			$use_v3                    = ! empty( $ea['captcha3.site-key'] );
			$adv['recaptcha_enabled']  = 1;
			$adv['recaptcha_version']  = $use_v3 ? 'v3' : 'v2';
			$adv['recaptcha_site_key'] = sanitize_text_field( $use_v3 ? $ea['captcha3.site-key'] : $ea['captcha.site-key'] );
			if ( $use_v3 && ! empty( $ea['captcha3.secret-key'] ) ) {
				$adv['recaptcha_secret_key'] = sanitize_text_field( $ea['captcha3.secret-key'] );
			} elseif ( ! $use_v3 && ! empty( $ea['captcha.secret-key'] ) ) {
				$adv['recaptcha_secret_key'] = sanitize_text_field( $ea['captcha.secret-key'] );
			}
			++$updated_count;
		}

		update_option( 'dgap_general_settings', $general );
		update_option( 'dgap_email_notifications_settings', $email );
		update_option( 'dgap_advanced_settings', $adv );

		$stats['settings'] = $updated_count;
	}
}
