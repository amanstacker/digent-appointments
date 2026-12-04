<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DGAP_Frontend_Calendar_Ajax {

	public function register() {
		add_action( 'wp_ajax_dgap_get_frontend_calendar_bookings', [ $this, 'get_bookings' ] );
		add_action( 'wp_ajax_nopriv_dgap_get_frontend_calendar_bookings', [ $this, 'get_bookings' ] );
	}

	/**
	 * Return FullCalendar events for the frontend [dgap_full_calendar] shortcode.
	 */
	public function get_bookings() {
		check_ajax_referer( 'dgap_frontend_action', '_dgap_nonce' );

		$raw_start      = sanitize_text_field( wp_unslash( $_POST['start'] ?? '' ) );
		$raw_end        = sanitize_text_field( wp_unslash( $_POST['end'] ?? '' ) );
		$start_date     = substr( $raw_start, 0, 10 );
		$end_date       = substr( $raw_end, 0, 10 );
		$location_id    = absint( $_POST['location_id'] ?? 0 );
		$service_id     = absint( $_POST['service_id'] ?? 0 );
		$worker_id      = absint( $_POST['worker_id'] ?? 0 );
		$hide_cancelled = isset( $_POST['hide_cancelled'] ) ? absint( $_POST['hide_cancelled'] ) : 1;
		$scope          = sanitize_key( wp_unslash( $_POST['scope'] ?? 'all' ) );
		$color_by       = sanitize_key( wp_unslash( $_POST['color_by'] ?? 'status' ) );

		if ( ! in_array( $scope, [ 'all', 'my_bookings', 'worker' ], true ) ) {
			$scope = 'all';
		}
		if ( ! in_array( $color_by, [ 'status', 'service', 'worker' ], true ) ) {
			$color_by = 'status';
		}

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'Invalid date range.', 'digent-appointments' ) ] );
		}

		if ( in_array( $scope, [ 'my_bookings', 'worker' ], true ) && ! is_user_logged_in() ) {
			wp_send_json_success( [] );
		}

		global $wpdb;

		$where  = [ 'b.booking_date >= %s', 'b.booking_date <= %s' ];
		$params = [ $start_date, $end_date ];

		if ( $hide_cancelled ) {
			$where[] = "b.status NOT IN ('cancelled', 'canceled', 'abandoned')";
		}

		if ( $location_id > 0 ) {
			$where[]  = 'b.location_id = %d';
			$params[] = $location_id;
		}

		if ( $service_id > 0 ) {
			$where[]  = 'b.service_id = %d';
			$params[] = $service_id;
		}

		if ( $worker_id > 0 ) {
			$where[]  = 'b.worker_id = %d';
			$params[] = $worker_id;
		}

		$current_user = is_user_logged_in() ? wp_get_current_user() : null;

		if ( 'my_bookings' === $scope && $current_user ) {
			$where[]  = '(b.user_id = %d OR c.email = %s)';
			$params[] = (int) $current_user->ID;
			$params[] = (string) $current_user->user_email;
		} elseif ( 'worker' === $scope && $current_user && ! current_user_can( 'manage_options' ) ) {
			$can_view_all = (bool) apply_filters( 'dgap_worker_can_view_all_appointments', false, $current_user );
			if ( ! $can_view_all ) {
				$linked_worker_id = absint( apply_filters( 'dgap_current_worker_id', 0, $current_user ) );
				if ( $linked_worker_id > 0 ) {
					$where[]  = '(b.worker_id = %d OR w.email = %s)';
					$params[] = $linked_worker_id;
					$params[] = (string) $current_user->user_email;
				} else {
					$where[]  = 'w.email = %s';
					$params[] = (string) $current_user->user_email;
				}
			}
		}

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT
					b.id,
					b.booking_date,
					b.start_time,
					b.end_time,
					b.status,
					s.name AS service_name,
					s.color AS service_color,
					w.full_name AS worker_name,
					w.color AS worker_color,
					l.name AS location_name,
					c.full_name AS customer_name
				FROM {$wpdb->prefix}dgap_bookings b
				LEFT JOIN {$wpdb->prefix}dgap_services s ON s.id = b.service_id
				LEFT JOIN {$wpdb->prefix}dgap_workers w ON w.id = b.worker_id
				LEFT JOIN {$wpdb->prefix}dgap_locations l ON l.id = b.location_id
				LEFT JOIN {$wpdb->prefix}dgap_customers c ON c.id = b.customer_id
				WHERE {$where_sql}
				ORDER BY b.booking_date ASC, b.start_time ASC";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		$status_colors = [
			'confirmed' => '#10b981',
			'pending'   => '#f59e0b',
			'reserved'  => '#3b82f6',
			'cancelled' => '#ef4444',
			'canceled'  => '#ef4444',
			'completed' => '#6366f1',
			'expired'   => '#64748b',
			'abandoned' => '#64748b',
		];

		$events = [];

		foreach ( (array) $rows as $row ) {
			$status       = strtolower( (string) ( $row['status'] ?? 'pending' ) );
			$service_name = trim( (string) ( $row['service_name'] ?? '' ) );
			$worker_name  = trim( (string) ( $row['worker_name'] ?? '' ) );
			$location     = trim( (string) ( $row['location_name'] ?? '' ) );
			$customer     = trim( (string) ( $row['customer_name'] ?? '' ) );

			$start_hi = substr( (string) ( $row['start_time'] ?? '00:00:00' ), 0, 5 );
			$end_hi   = substr( (string) ( $row['end_time'] ?? '00:00:00' ), 0, 5 );

			// Never expose customer PII in public scope='all'
			if ( 'worker' === $scope && '' !== $customer ) {
				$title = $service_name ? "{$service_name} – {$customer}" : $customer;
			} elseif ( '' !== $service_name && '' !== $worker_name ) {
				$title = "{$service_name} – {$worker_name}";
			} else {
				$title = $service_name ?: esc_html__( 'Booked', 'digent-appointments' );
			}

			if ( 'service' === $color_by ) {
				$color = sanitize_hex_color( $row['service_color'] ?? '' ) ?: '#2563eb';
			} elseif ( 'worker' === $color_by ) {
				$color = sanitize_hex_color( $row['worker_color'] ?? '' ) ?: '#2563eb';
			} else {
				$color = $status_colors[ $status ] ?? '#2563eb';
			}

			$events[] = [
				'id'            => (int) $row['id'],
				'title'         => $title,
				'start'         => $row['booking_date'] . 'T' . $start_hi . ':00',
				'end'           => $row['booking_date'] . 'T' . $end_hi . ':00',
				'color'         => $color,
				'extendedProps' => [
					'status'   => $status,
					'service'  => $service_name,
					'worker'   => $worker_name,
					'location' => $location,
					'customer' => ( 'worker' === $scope ) ? $customer : '',
					'date'     => $row['booking_date'],
					'start'    => $start_hi,
					'end'      => $end_hi,
				],
			];
		}

		wp_send_json_success( $events );
	}
}
