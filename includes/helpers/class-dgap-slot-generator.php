<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class DGAP_Slot_Generator {

	/**
	 * Merge available slots across multiple matching connections (e.g. morning + evening shifts).
	 */
	public static function generate_slots_from_connections( $connections, $service, $date, $include_booked = false ) {
		if ( empty( $connections ) || ! is_array( $connections ) ) {
			return [];
		}

		$merged = [];
		foreach ( $connections as $schedule ) {
			$slots = self::generate_slot_from_schedule( $schedule, $service, $date, $include_booked );
			foreach ( $slots as $slot ) {
				if ( ! isset( $merged[ $slot['start'] ] ) || ( ! empty( $merged[ $slot['start'] ]['disabled'] ) && empty( $slot['disabled'] ) ) ) {
					$merged[ $slot['start'] ] = $slot;
				}
			}
		}

		ksort( $merged );
		return array_values( $merged );
	}

	/**
	 * Generate slots based on schedule, service, and date
	 *
	 * @param array  $schedule       Connection data including availability
	 * @param array  $service        Service data including duration and buffers
	 * @param string $date           Date for which to generate slots (Y-m-d format)
	 * @param bool   $include_booked Whether to include booked/full slots marked as disabled
	 *
	 * @return array Generated slots with start, end, label, and disabled flag
	 */
	public static function generate_slot_from_schedule( $schedule, $service, $date, $include_booked = false ) {

		$slots = [];
		$availability = json_decode( $schedule['availability'], true );
		if ( empty( $availability ) ) {
			return $slots;
		}

		$today_str = current_time( 'Y-m-d' );
		if ( $date < $today_str ) {
			return $slots;
		}

		// Connection date range & weekly repeat interval check
		$date_start = trim( (string) ( $schedule['date_start'] ?? '' ) );
		$date_end   = trim( (string) ( $schedule['date_end'] ?? '' ) );
		if ( '' !== $date_start && $date < $date_start ) {
			return $slots;
		}
		if ( '' !== $date_end && $date > $date_end ) {
			return $slots;
		}

		$repeat_interval = max( 1, absint( $schedule['repeat_interval'] ?? 1 ) );
		if ( $repeat_interval > 1 && '' !== $date_start ) {
			$start_ts      = strtotime( $date_start . ' UTC' );
			$target_ts     = strtotime( $date . ' UTC' );
			if ( $start_ts && $target_ts ) {
				$start_dow     = (int) gmdate( 'N', $start_ts ) - 1;
				$target_dow    = (int) gmdate( 'N', $target_ts ) - 1;
				$start_monday  = $start_ts - ( $start_dow * DAY_IN_SECONDS );
				$target_monday = $target_ts - ( $target_dow * DAY_IN_SECONDS );
				$weeks_diff    = (int) round( ( $target_monday - $start_monday ) / WEEK_IN_SECONDS );
				if ( $weeks_diff < 0 || ( $weeks_diff % $repeat_interval ) !== 0 ) {
					return $slots;
				}
			}
		}

		$advanced_days = absint( $service['advanced_booking'] ?? 0 );
		if ( $advanced_days > 0 ) {
			$min_date = gmdate( 'Y-m-d', strtotime( $today_str . ' +' . $advanced_days . ' days UTC' ) );
			if ( $date < $min_date ) {
				return $slots;
			}
		}

		$service_id  = absint( $service['id'] ?? 0 );
		$daily_limit = absint( $service['daily_limit'] ?? 0 );
		if ( $service_id > 0 && $daily_limit > 0 ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-specific daily limit check.
			$daily_count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}dgap_bookings WHERE service_id = %d AND booking_date = %s AND status IN ('pending', 'confirmed', 'reserved')",
					$service_id,
					$date
				)
			);
			if ( $daily_count >= $daily_limit ) {
				return $slots;
			}
		}

		$day_key = strtolower( gmdate( 'l', strtotime( $date ) ) );

		if (
			empty( $availability[ $day_key ] ) ||
			$availability[ $day_key ]['status'] !== 'open'
		) {
			return $slots;
		}

		$day = $availability[ $day_key ];

		$day_start = strtotime( $date . ' ' . $day['open'] );
		$day_end   = strtotime( $date . ' ' . $day['close'] );

		if ( ! $day_start || ! $day_end || $day_start >= $day_end ) {
			return $slots;
		}

		$breaks = is_array( $day['breaks'] ?? null ) ? $day['breaks'] : [];

		// Respect active Worker & Service Vacations on this date
		$worker_id = absint( $schedule['worker_id'] ?? 0 );
		if ( $worker_id > 0 || $service_id > 0 ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-specific vacation check.
			$vacations = $wpdb->get_results(
				"SELECT type, entity_ids, dates FROM {$wpdb->prefix}dgap_vacations WHERE status = 1",
				ARRAY_A
			);
			foreach ( (array) $vacations as $vac ) {
				$eids = json_decode( $vac['entity_ids'] ?? '[]', true );
				if ( ! is_array( $eids ) ) {
					continue;
				}
				$eids = array_map( 'absint', $eids );
				$applies = ( 'worker' === ( $vac['type'] ?? '' ) && $worker_id > 0 && in_array( $worker_id, $eids, true ) )
					|| ( 'service' === ( $vac['type'] ?? '' ) && $service_id > 0 && in_array( $service_id, $eids, true ) );
				if ( ! $applies ) {
					continue;
				}
				$vdates = json_decode( $vac['dates'] ?? '[]', true );
				if ( ! is_array( $vdates ) ) {
					continue;
				}
				foreach ( $vdates as $vd ) {
					if ( ( $vd['date'] ?? '' ) !== $date ) {
						continue;
					}
					if ( 'full' === ( $vd['mode'] ?? 'full' ) ) {
						return $slots;
					}
					if ( 'time' === ( $vd['mode'] ?? '' ) && ! empty( $vd['time_start'] ) && ! empty( $vd['time_end'] ) ) {
						$breaks[] = [
							'start' => $vd['time_start'],
							'end'   => $vd['time_end'],
						];
					}
				}
			}
		}

		// Allow external calendars (e.g. Google Calendar 2-way sync) to block busy intervals
		$breaks = apply_filters( 'dgap_external_busy_slots', $breaks, $worker_id, $service_id, $date );

		// Service settings
		$duration       = absint( $service['duration'] );
		$slot_step      = ! empty( $service['slot_step'] ) && absint( $service['slot_step'] ) > 0
			? absint( $service['slot_step'] )
			: $duration;
		$buffer_before  = absint( $service['buffer_before'] );
		$buffer_after   = absint( $service['buffer_after'] );

		if ( $duration <= 0 || $slot_step <= 0 ) {
			return $slots;
		}

		$duration_sec = $duration * MINUTE_IN_SECONDS;
		$step_sec     = $slot_step * MINUTE_IN_SECONDS;
		$buffer_b_sec = $buffer_before * MINUTE_IN_SECONDS;
		$buffer_a_sec = $buffer_after * MINUTE_IN_SECONDS;

		$connection_id = absint( $schedule['id'] ?? 0 );
		$capacity    = max( 1, absint( $schedule['capacity'] ?? 1 ) );
		$now_ts      = current_time( 'timestamp' );
		$is_today    = ( $date === $today_str );

		$existing_bookings = [];
		if ( $connection_id > 0 ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-specific booked slot check.
			$existing_bookings = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT b.start_time, b.end_time, COALESCE(s.buffer_before, 0) AS buffer_before, COALESCE(s.buffer_after, 0) AS buffer_after
					FROM {$wpdb->prefix}dgap_bookings b
					LEFT JOIN {$wpdb->prefix}dgap_services s ON s.id = b.service_id
					WHERE b.connection_id = %d AND b.booking_date = %s AND b.status IN ('pending', 'confirmed', 'reserved')",
					$connection_id,
					$date
				),
				ARRAY_A
			);
		}

		$general_settings = get_option( 'dgap_general_settings', [] );
		$time_format      = ( '12' === (string) ( $general_settings['time_format'] ?? '24' ) ) ? 'g:i A' : 'H:i';
		$slot_label_style = $general_settings['slot_label_style'] ?? 'from_to';

		for ( $start = $day_start; ; $start += $step_sec ) {

			$booking_start = $start;
			$booking_end   = $booking_start + $duration_sec;

			$effective_start = $booking_start - $buffer_b_sec;
			$effective_end   = $booking_end + $buffer_a_sec;

			if ( $effective_end > $day_end ) {
				break;
			}

			// Skip past slots on today's date
			if ( $is_today && $booking_start <= $now_ts ) {
				continue;
			}

			// Skip breaks
			$skip = false;

			foreach ( $breaks as $break ) {
				$break_start = strtotime( $date . ' ' . $break['start'] );
				$break_end   = strtotime( $date . ' ' . $break['end'] );

				if (
					$effective_start < $break_end &&
					$effective_end > $break_start
				) {
					$skip = true;
					break;
				}
			}

			if ( $skip ) {
				continue;
			}

			// Check whether slot reached connection capacity (including buffer before/after)
			$is_booked_full = false;
			if ( ! empty( $existing_bookings ) ) {
				$overlap_count = 0;

				foreach ( $existing_bookings as $bk ) {
					$bk_start_ts = strtotime( $date . ' ' . substr( (string) $bk['start_time'], 0, 5 ) ) - ( absint( $bk['buffer_before'] ?? 0 ) * MINUTE_IN_SECONDS );
					$bk_end_ts   = strtotime( $date . ' ' . substr( (string) $bk['end_time'], 0, 5 ) ) + ( absint( $bk['buffer_after'] ?? 0 ) * MINUTE_IN_SECONDS );
					if ( $bk_start_ts < $effective_end && $bk_end_ts > $effective_start ) {
						$overlap_count++;
					}
				}

				if ( $overlap_count >= $capacity ) {
					if ( ! $include_booked ) {
						continue;
					}
					$is_booked_full = true;
				}
			}

			$label = ( 'from' === $slot_label_style )
				? date_i18n( $time_format, $booking_start )
				: sprintf(
					'%s - %s',
					date_i18n( $time_format, $booking_start ),
					date_i18n( $time_format, $booking_end )
				);

			$slots[] = [
				'start'    => date_i18n( 'H:i', $booking_start ),
				'end'      => date_i18n( 'H:i', $booking_end ),
				'label'    => $label,
				'disabled' => $is_booked_full,
			];
		}

		return $slots;
	}

	/**
	 * Check whether a worker or service has an active vacation blocking a given date/time.
	 *
	 * @param int    $worker_id  Worker ID.
	 * @param int    $service_id Service ID.
	 * @param string $date       Date (Y-m-d).
	 * @param string $start_time Optional slot start (H:i or H:i:s).
	 * @param string $end_time   Optional slot end (H:i or H:i:s).
	 * @return bool
	 */
	public static function is_on_vacation( $worker_id, $service_id, $date, $start_time = '', $end_time = '' ) {
		$worker_id  = absint( $worker_id );
		$service_id = absint( $service_id );
		if ( ( $worker_id <= 0 && $service_id <= 0 ) || empty( $date ) ) {
			return false;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-specific vacation check.
		$vacations = $wpdb->get_results(
			"SELECT type, entity_ids, dates FROM {$wpdb->prefix}dgap_vacations WHERE status = 1",
			ARRAY_A
		);

		$slot_start = $start_time !== '' ? substr( (string) $start_time, 0, 5 ) : '';
		$slot_end   = $end_time !== '' ? substr( (string) $end_time, 0, 5 ) : '';

		foreach ( (array) $vacations as $vac ) {
			$eids = json_decode( $vac['entity_ids'] ?? '[]', true );
			if ( ! is_array( $eids ) ) {
				continue;
			}
			$eids    = array_map( 'absint', $eids );
			$applies = ( 'worker' === ( $vac['type'] ?? '' ) && $worker_id > 0 && in_array( $worker_id, $eids, true ) )
				|| ( 'service' === ( $vac['type'] ?? '' ) && $service_id > 0 && in_array( $service_id, $eids, true ) );
			if ( ! $applies ) {
				continue;
			}

			$vdates = json_decode( $vac['dates'] ?? '[]', true );
			if ( ! is_array( $vdates ) ) {
				continue;
			}

			foreach ( $vdates as $vd ) {
				if ( ( $vd['date'] ?? '' ) !== $date ) {
					continue;
				}
				$mode = $vd['mode'] ?? 'full';
				if ( 'full' === $mode ) {
					return true;
				}
				if ( 'time' === $mode && $slot_start !== '' && $slot_end !== '' && ! empty( $vd['time_start'] ) && ! empty( $vd['time_end'] ) ) {
					$v_start = substr( (string) $vd['time_start'], 0, 5 );
					$v_end   = substr( (string) $vd['time_end'], 0, 5 );
					if ( $slot_start < $v_end && $slot_end > $v_start ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	public static function is_slot_available( $connection_id, $date, $start_time, $end_time, $lock = false ) {
		
		global $wpdb;
		if ( $lock ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$conn = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT c.capacity, c.worker_id, c.service_id, COALESCE(s.buffer_before, 0) AS buffer_before, COALESCE(s.buffer_after, 0) AS buffer_after, COALESCE(s.daily_limit, 0) AS daily_limit, COALESCE(s.advanced_booking, 0) AS advanced_booking
					FROM {$wpdb->prefix}dgap_connections c
					LEFT JOIN {$wpdb->prefix}dgap_services s ON s.id = c.service_id
					WHERE c.id = %d FOR UPDATE",
					$connection_id
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$conn = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT c.capacity, c.worker_id, c.service_id, COALESCE(s.buffer_before, 0) AS buffer_before, COALESCE(s.buffer_after, 0) AS buffer_after, COALESCE(s.daily_limit, 0) AS daily_limit, COALESCE(s.advanced_booking, 0) AS advanced_booking
					FROM {$wpdb->prefix}dgap_connections c
					LEFT JOIN {$wpdb->prefix}dgap_services s ON s.id = c.service_id
					WHERE c.id = %d",
					$connection_id
				),
				ARRAY_A
			);
		}
		$capacity = max( 1, (int) ( $conn['capacity'] ?? 1 ) );

		if ( $conn && self::is_on_vacation( $conn['worker_id'] ?? 0, $conn['service_id'] ?? 0, $date, $start_time, $end_time ) ) {
			return false;
		}

		// Enforce service Advance Booking Lead Time (days)
		$advanced_days = absint( $conn['advanced_booking'] ?? 0 );
		if ( $advanced_days > 0 ) {
			$today_str = current_time( 'Y-m-d' );
			$min_date  = gmdate( 'Y-m-d', strtotime( $today_str . ' +' . $advanced_days . ' days UTC' ) );
			if ( $date < $min_date ) {
				return false;
			}
		}

		// Enforce service Daily Booking Limit
		$service_id  = absint( $conn['service_id'] ?? 0 );
		$daily_limit = absint( $conn['daily_limit'] ?? 0 );
		if ( $service_id > 0 && $daily_limit > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-specific daily limit check.
			$daily_count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}dgap_bookings WHERE service_id = %d AND booking_date = %s AND status IN ('pending', 'confirmed', 'reserved')",
					$service_id,
					$date
				)
			);
			if ( $daily_count >= $daily_limit ) {
				return false;
			}
		}

		$cand_start_ts = strtotime( $date . ' ' . substr( (string) $start_time, 0, 5 ) ) - ( absint( $conn['buffer_before'] ?? 0 ) * MINUTE_IN_SECONDS );
		$cand_end_ts   = strtotime( $date . ' ' . substr( (string) $end_time, 0, 5 ) ) + ( absint( $conn['buffer_after'] ?? 0 ) * MINUTE_IN_SECONDS );

		// Check external calendar busy intervals (e.g. Google Calendar 2-way sync)
		$external_busy = apply_filters( 'dgap_external_busy_slots', [], absint( $conn['worker_id'] ?? 0 ), $service_id, $date );
		foreach ( (array) $external_busy as $ext ) {
			if ( empty( $ext['start'] ) || empty( $ext['end'] ) ) {
				continue;
			}
			$ext_start_ts = strtotime( $date . ' ' . $ext['start'] );
			$ext_end_ts   = strtotime( $date . ' ' . $ext['end'] );
			if ( $ext_start_ts && $ext_end_ts && $cand_start_ts < $ext_end_ts && $cand_end_ts > $ext_start_ts ) {
				return false;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching --Reason Dynamic data is getting fetched here.
		$bookings = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.start_time, b.end_time, COALESCE(s.buffer_before, 0) AS buffer_before, COALESCE(s.buffer_after, 0) AS buffer_after
				FROM {$wpdb->prefix}dgap_bookings b
				LEFT JOIN {$wpdb->prefix}dgap_services s ON s.id = b.service_id
				WHERE b.connection_id = %d
				AND b.booking_date = %s
				AND b.status IN ('pending', 'confirmed', 'reserved')",
				$connection_id,
				$date
			),
			ARRAY_A
		);

		$count = 0;
		foreach ( (array) $bookings as $bk ) {
			$bk_start_ts = strtotime( $date . ' ' . substr( (string) $bk['start_time'], 0, 5 ) ) - ( absint( $bk['buffer_before'] ?? 0 ) * MINUTE_IN_SECONDS );
			$bk_end_ts   = strtotime( $date . ' ' . substr( (string) $bk['end_time'], 0, 5 ) ) + ( absint( $bk['buffer_after'] ?? 0 ) * MINUTE_IN_SECONDS );
			if ( $bk_start_ts < $cand_end_ts && $bk_end_ts > $cand_start_ts ) {
				$count++;
			}
		}

		return $count < $capacity;
	}

}