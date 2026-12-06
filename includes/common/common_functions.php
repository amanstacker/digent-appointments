<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize business hour breaks.
 *
 * @param array $breaks Raw breaks array.
 * @return array
 */
function dgap_sanitize_breaks( $breaks ) {
	
	$sanitized_breaks = [];

	if ( ! is_array( $breaks ) ) {
		return $sanitized_breaks;
	}

	foreach ( $breaks as $break ) {
		if ( ! is_array( $break ) ) {
			continue;
		}

		$start = trim( sanitize_text_field( $break['start'] ?? '' ) );
		$end   = trim( sanitize_text_field( $break['end'] ?? '' ) );

		// Skip empty values.
		if ( empty( $start ) || empty( $end ) ) {
			continue;
		}

		$start_ts = strtotime( $start . ' UTC' );
		$end_ts   = strtotime( $end . ' UTC' );
		if ( false !== $start_ts ) {
			$start = gmdate( 'H:i', $start_ts );
		}
		if ( false !== $end_ts ) {
			$end = gmdate( 'H:i', $end_ts );
		}

		$sanitized_breaks[] = [
			'start' => $start,
			'end'   => $end,
		];
	}

	return array_values( $sanitized_breaks );
}

function dgap_get_form_default_settings() {
		
	$default_fields 	=	[
		"_dgap_form_name" 		=> [
			"name" 			=>	"_dgap_form_name",
			"label" 		=>	esc_html__( "Name", 'digent-appointments' ),
			"type" 			=>	"text",
			"required" 		=>	true,
			"is_default"	=>	true,
		],
		"_dgap_form_phone" 	=> [
			"name" 			=>	"_dgap_form_phone",
			"label" 		=>	esc_html__( "Phone", 'digent-appointments' ),
			"type" 			=>	"phone",
			"required" 		=>	false,
			"is_default"	=>	true,
		],
		"_dgap_form_email" 	=> [
			"name" 			=>	"_dgap_form_email",
			"label" 		=>	esc_html__( "Email", 'digent-appointments' ),
			"type" 			=>	"email",
			"required" 		=>	true,
			"is_default"	=>	true,
		],
		"_dgap_form_description" 	=> [
			"name" 			=>	"_dgap_form_description",
			"label" 		=>	esc_html__( "Description", 'digent-appointments' ),
			"type" 			=>	"textarea",
			"required" 		=>	true,
			"is_default"	=>	true,
		],
	];	

	$default_settings 					=	[];
	$default_settings['layout'] 		=	'layout-1';
	$default_settings['custom_fields'] 	=	$default_fields;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: We are only reading values here, no saving is happening, so nonce verification is not necessary.
	if ( ! empty( $_GET['page'] ) && ! empty( $_GET['id'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: We are only reading values here, no saving is happening, so nonce verification is not necessary.		
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: We are only reading values here, no saving is happening, so nonce verification is not necessary.
		$id   = absint( wp_unslash( $_GET['id'] ?? 0 ) );

		if ( $page === 'digent-appointments-forms' && $id > 0 ) {
			
			$saved_settings = DGAP_Form_Repo::get( $id );	
			
			if ( ! empty( $saved_settings['settings'] ) ) {
				$default_settings['settings'] 	=	maybe_unserialize( $saved_settings['settings'] );
			}
			if ( ! empty( $saved_settings['custom_fields'] ) ) {
				$default_settings['custom_fields'] 	=	maybe_unserialize( $saved_settings['custom_fields'] );
			}

		}
	}
	
	return $default_settings;

}

function dgap_get_form_settings() {
	
	$default_settings 	=	dgap_get_form_default_settings();	

	return $default_settings;

}

/**
 * Render a modern empty state card for list tables when no items exist.
 *
 * @param array $args Configuration array for empty state display.
 */
function dgap_render_empty_state( $args = [] ) {
	$defaults = [
		'icon'         => 'dashicons-info-outline',
		'title'        => __( 'No items found', 'digent-appointments' ),
		'desc'         => __( 'Get started by creating your first record.', 'digent-appointments' ),
		'button_text'  => __( 'Add New', 'digent-appointments' ),
		'button_title' => '',
		'entity'       => '',
		'action_url'   => '',
	];

	$args = wp_parse_args( $args, $defaults );

	if ( empty( $args['button_title'] ) ) {
		$args['button_title'] = $args['button_text'];
	}
	?>
	<div class="dgap-empty-state">
		<div class="dgap-empty-state-icon">
			<span class="dashicons <?php echo esc_attr( $args['icon'] ); ?>"></span>
		</div>
		<h3 class="dgap-empty-state-title"><?php echo esc_html( $args['title'] ); ?></h3>
		<p class="dgap-empty-state-desc"><?php echo esc_html( $args['desc'] ); ?></p>
		<div class="dgap-empty-state-action">
			<?php if ( ! empty( $args['action_url'] ) ) : ?>
				<a href="<?php echo esc_url( $args['action_url'] ); ?>" class="dgap-btn button button-primary">
					<span class="dashicons dashicons-plus-alt2"></span>
					<span class="dgap-btn-text"><?php echo esc_html( $args['button_text'] ); ?></span>
				</a>
			<?php else : ?>
				<button type="button" class="dgap-btn button button-primary dgap-add" data-entity="<?php echo esc_attr( $args['entity'] ); ?>" data-title="<?php echo esc_attr( $args['button_title'] ); ?>">
					<span class="dashicons dashicons-plus-alt2"></span>
					<span class="dgap-btn-text"><?php echo esc_html( $args['button_text'] ); ?></span>
				</button>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Get the current onboarding & setup guide status.
 * Evaluates the required dependency chain:
 * Location -> Service -> Worker -> Connection -> Booking Form.
 *
 * @return array Onboarding progress metrics and step data.
 */
function dgap_get_onboarding_status() {
	global $wpdb;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live onboarding step counts.
	$loc_count      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}dgap_locations" );
	$service_count  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}dgap_services" );
	$worker_count    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}dgap_workers" );
	$schedule_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}dgap_connections" );
	$form_count     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}dgap_forms" );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	$steps = [
		'locations' => [
			'step'        => 1,
			'title'       => __( 'Add Location', 'digent-appointments' ),
			'desc'        => __( 'Set up your clinic, salon, branch, or virtual office.', 'digent-appointments' ),
			'entity'      => 'location',
			'btn_title'   => __( 'Add Location', 'digent-appointments' ),
			'url'         => admin_url( 'admin.php?page=digent-appointments-locations' ),
			'count'       => $loc_count,
			'completed'   => $loc_count > 0,
			'unlocked'    => true,
			'icon'        => 'dashicons-location-alt',
		],
		'services'  => [
			'step'        => 2,
			'title'       => __( 'Create Services', 'digent-appointments' ),
			'desc'        => __( 'Define services with duration, buffer time & pricing.', 'digent-appointments' ),
			'entity'      => 'service',
			'btn_title'   => __( 'Add Service', 'digent-appointments' ),
			'url'         => admin_url( 'admin.php?page=digent-appointments-services' ),
			'count'       => $service_count,
			'completed'   => $service_count > 0,
			'unlocked'    => true,
			'icon'        => 'dashicons-admin-tools',
		],
		'worker'     => [
			'step'        => 3,
			'title'       => __( 'Add Workers', 'digent-appointments' ),
			'desc'        => __( 'Add team members or specialists who provide services.', 'digent-appointments' ),
			'entity'      => 'worker',
			'btn_title'   => __( 'Add Worker', 'digent-appointments' ),
			'url'         => admin_url( 'admin.php?page=digent-appointments-workers' ),
			'count'       => $worker_count,
			'completed'   => $worker_count > 0,
			'unlocked'    => true,
			'icon'        => 'dashicons-groups',
		],
		'connections' => [
			'step'        => 4,
			'title'       => __( 'Configure Connections', 'digent-appointments' ),
			'desc'        => __( 'Link worker & services to locations with shift hours & time slots.', 'digent-appointments' ),
			'entity'      => 'schedule',
			'btn_title'   => __( 'Add Connection', 'digent-appointments' ),
			'url'         => admin_url( 'admin.php?page=digent-appointments-connections' ),
			'count'       => $schedule_count,
			'completed'   => $schedule_count > 0,
			'unlocked'    => ( $loc_count > 0 && $service_count > 0 && $worker_count > 0 ),
			'icon'        => 'dashicons-clock',
		],
		'forms'     => [
			'step'        => 5,
			'title'       => __( 'Publish Booking Form', 'digent-appointments' ),
			'desc'        => __( 'Build your customer form & embed it on your website with shortcode.', 'digent-appointments' ),
			'entity'      => 'form',
			'btn_title'   => __( 'Create Form', 'digent-appointments' ),
			'url'         => admin_url( 'admin.php?page=digent-appointments-forms&action=new' ),
			'count'       => $form_count,
			'completed'   => $form_count > 0,
			'unlocked'    => true,
			'icon'        => 'dashicons-feedback',
		],
	];

	$completed_count = 0;
	foreach ( $steps as $s ) {
		if ( ! empty( $s['completed'] ) ) {
			$completed_count++;
		}
	}

	$total_steps = count( $steps );
	$percent     = $total_steps > 0 ? (int) round( ( $completed_count / $total_steps ) * 100 ) : 0;
	$is_ready    = ( $completed_count === $total_steps );
	$dismissed = (bool) get_user_meta( get_current_user_id(), 'dgap_dismiss_onboarding', true );

	$first_form_id = 0;
	if ( $form_count > 0 ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$first_form_id = (int) $wpdb->get_var( "SELECT id FROM {$wpdb->prefix}dgap_forms ORDER BY id ASC LIMIT 1" );
	}

	return [
		'steps'           => $steps,
		'completed_count' => $completed_count,
		'total_steps'     => 5,
		'percent'         => $percent,
		'is_ready'        => $is_ready,
		'dismissed'       => $dismissed,
		'first_form_id'   => $first_form_id,
		'counts'          => [
			'locations' => $loc_count,
			'services'  => $service_count,
			'worker'     => $worker_count,
			'connections' => $schedule_count,
			'forms'     => $form_count,
		],
	];
}

/**
 * Handle AJAX request to toggle or dismiss the onboarding guide.
 */
add_action( 'wp_ajax_dgap_toggle_onboarding_guide', function () {
	check_ajax_referer( 'dgap_admin_action', '_dgap_nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized', 'digent-appointments' ) ] );
	}

	$dismiss = isset( $_POST['dismiss'] ) ? (int) $_POST['dismiss'] : 0;
	update_user_meta( get_current_user_id(), 'dgap_dismiss_onboarding', $dismiss );

	wp_send_json_success( [ 'dismissed' => (bool) $dismiss ] );
} );

/**
 * Retrieve aggregated real-time metrics and operational feeds for the Dashboard.
 *
 * @return array
 */
function dgap_get_dashboard_overview() {
	global $wpdb;

	$today       = current_time( 'Y-m-d' );
	$month_start = current_time( 'Y-m-01' );
	$weekday     = strtolower( current_time( 'l' ) );

	// 1. KPI Metrics
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$today_bookings = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->prefix}dgap_bookings WHERE booking_date = %s AND status NOT IN ('cancelled', 'abandoned', 'expired')",
			$today
		)
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$pending_bookings = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->prefix}dgap_bookings WHERE status = 'pending'"
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$monthly_revenue = (float) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COALESCE(SUM(price), 0) FROM {$wpdb->prefix}dgap_bookings WHERE status IN ('confirmed', 'completed') AND booking_date >= %s",
			$month_start
		)
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$total_customers = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->prefix}dgap_customers WHERE status = 1"
	);

	// 2. Upcoming Appointments (Next 6)
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$upcoming_bookings = $wpdb->get_results(
		$wpdb->prepare(
			"
			SELECT
				b.id,
				b.booking_date,
				b.start_time,
				b.end_time,
				b.price,
				b.status,
				c.full_name AS customer_name,
				s.name AS service_name,
				l.name AS location_name,
				st.full_name AS worker_name
			FROM {$wpdb->prefix}dgap_bookings b
			LEFT JOIN {$wpdb->prefix}dgap_customers c ON c.id = b.customer_id
			LEFT JOIN {$wpdb->prefix}dgap_services s ON s.id = b.service_id
			LEFT JOIN {$wpdb->prefix}dgap_locations l ON l.id = b.location_id
			LEFT JOIN {$wpdb->prefix}dgap_workers st ON st.id = b.worker_id
			WHERE b.booking_date >= %s
			ORDER BY b.booking_date ASC, b.start_time ASC
			LIMIT 5
			",
			$today
		),
		ARRAY_A
	);

	// 3. Worker On-Duty Today & Vacations
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$worker_list = $wpdb->get_results(
		"SELECT id, full_name, email FROM {$wpdb->prefix}dgap_workers WHERE status = 1 ORDER BY id ASC LIMIT 8",
		ARRAY_A
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$active_connections = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT worker_id, availability FROM {$wpdb->prefix}dgap_connections WHERE status = 1 AND date_start <= %s AND (is_infinite = 1 OR date_end IS NULL OR date_end >= %s)",
			$today,
			$today
		),
		ARRAY_A
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$active_vacations = $wpdb->get_results(
		"SELECT id, name, type, entity_ids, dates FROM {$wpdb->prefix}dgap_vacations WHERE status = 1",
		ARRAY_A
	);

	$worker_name_map = [];
	foreach ( $worker_list as $st ) {
		$worker_name_map[ (int) $st['id'] ] = trim( $st['full_name'] );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$all_services_rows = $wpdb->get_results(
		"SELECT id, name FROM {$wpdb->prefix}dgap_services WHERE status = 1",
		ARRAY_A
	);
	$service_name_map = [];
	foreach ( $all_services_rows as $sr ) {
		$service_name_map[ (int) $sr['id'] ] = $sr['name'];
	}

	$vacation_worker_ids = [];
	$upcoming_vacations = [];

	foreach ( $active_vacations as $to ) {
		$dates = json_decode( $to['dates'] ?? '[]', true );
		$ids   = maybe_unserialize( $to['entity_ids'] );
		if ( ! is_array( $ids ) ) {
			$ids = json_decode( $to['entity_ids'] ?? '[]', true );
		}

		if ( ! is_array( $dates ) ) {
			$dates = [];
		}
		if ( ! is_array( $ids ) ) {
			$ids = [];
		}

		$upcoming_dates = [];
		foreach ( $dates as $d ) {
			if ( empty( $d['date'] ) ) {
				continue;
			}
			if ( $to['type'] === 'worker' && $d['date'] === $today ) {
				foreach ( $ids as $sid ) {
					$vacation_worker_ids[ (int) $sid ] = true;
				}
			}
			if ( $d['date'] >= $today ) {
				$upcoming_dates[] = $d;
			}
		}

		if ( ! empty( $upcoming_dates ) ) {
			usort(
				$upcoming_dates,
				function ( $a, $b ) {
					return strcmp( $a['date'], $b['date'] );
				}
			);

			$entity_labels = [];
			$lookup_map    = ( $to['type'] === 'worker' ) ? $worker_name_map : $service_name_map;
			foreach ( $ids as $eid ) {
				$eid = (int) $eid;
				if ( isset( $lookup_map[ $eid ] ) ) {
					$entity_labels[] = $lookup_map[ $eid ];
				}
			}

			$first_day  = $upcoming_dates[0];
			$days_count = count( $upcoming_dates );
			$is_partial = ( ( $first_day['mode'] ?? 'all' ) === 'time' && ! empty( $first_day['time_start'] ) && ! empty( $first_day['time_end'] ) );

			$upcoming_vacations[] = [
				'id'            => (int) $to['id'],
				'name'          => $to['name'],
				'type'          => $to['type'],
				'entities_text' => ! empty( $entity_labels ) ? implode( ', ', array_slice( $entity_labels, 0, 2 ) ) . ( count( $entity_labels ) > 2 ? ' +' . ( count( $entity_labels ) - 2 ) : '' ) : ucfirst( $to['type'] ),
				'next_date'     => $first_day['date'],
				'days_count'    => $days_count,
				'time_label'    => $is_partial
					? date_i18n( 'g:i A', strtotime( $first_day['time_start'] ) ) . ' – ' . date_i18n( 'g:i A', strtotime( $first_day['time_end'] ) )
					: __( 'Full Day', 'digent-appointments' ),
			];
		}
	}

	usort(
		$upcoming_vacations,
		function ( $a, $b ) {
			return strcmp( $a['next_date'], $b['next_date'] );
		}
	);
	$upcoming_vacations = array_slice( $upcoming_vacations, 0, 5 );

	$worker_shifts = [];
	foreach ( $active_connections as $sched ) {
		$sid   = (int) $sched['worker_id'];
		$avail = json_decode( $sched['availability'] ?? '{}', true );
		if ( isset( $avail[ $weekday ] ) && ( $avail[ $weekday ]['status'] ?? '' ) === 'open' ) {
			$open  = $avail[ $weekday ]['open'] ?? '';
			$close = $avail[ $weekday ]['close'] ?? '';
			if ( $open && $close ) {
				$worker_shifts[ $sid ] = [
					'open'  => $open,
					'close' => $close,
				];
			}
		}
	}

	$worker_duty = [];
	foreach ( $worker_list as $st ) {
		$sid        = (int) $st['id'];
		$full_name  = trim( $st['full_name'] );
		$on_vac     = ! empty( $vacation_worker_ids[ $sid ] );
		$shift      = $worker_shifts[ $sid ] ?? null;

		$worker_duty[] = [
			'id'          => $sid,
			'name'        => $full_name,
			'on_vacation' => $on_vac,
			'is_working'  => ! $on_vac && ! empty( $shift ),
			'hours'       => $shift ? date_i18n( 'g:i A', strtotime( $shift['open'] ) ) . ' – ' . date_i18n( 'g:i A', strtotime( $shift['close'] ) ) : __( 'Off Today', 'digent-appointments' ),
		];
	}

	// 4. Top Performing Services (Top 4)
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$top_services = $wpdb->get_results(
		"
		SELECT
			s.id,
			s.name,
			s.price,
			s.duration,
			COUNT(b.id) AS bookings_count
		FROM {$wpdb->prefix}dgap_services s
		LEFT JOIN {$wpdb->prefix}dgap_bookings b ON b.service_id = s.id AND b.status NOT IN ('cancelled', 'abandoned', 'expired')
		WHERE s.status = 1
		GROUP BY s.id
		ORDER BY bookings_count DESC, s.id ASC
		LIMIT 4
		",
		ARRAY_A
	);

	// 5. Active Booking Forms
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$booking_forms = $wpdb->get_results(
		"SELECT id, name, layout FROM {$wpdb->prefix}dgap_forms WHERE status = 1 ORDER BY id ASC LIMIT 5",
		ARRAY_A
	);

	return [
		'kpis' => [
			'today_bookings'   => $today_bookings,
			'pending_bookings' => $pending_bookings,
			'monthly_revenue'  => $monthly_revenue,
			'total_customers'  => $total_customers,
		],
		'upcoming_bookings'  => $upcoming_bookings ?: [],
		'worker_duty'         => $worker_duty,
		'upcoming_vacations' => $upcoming_vacations,
		'top_services'       => $top_services ?: [],
		'booking_forms'      => $booking_forms ?: [],
	];
}



/**
 * Render the Upgrade to Premium header CTA button when Premium is not active.
 *
 * @param string $variant 'primary' or 'secondary'.
 */
function dgap_render_upgrade_button( $variant = 'secondary' ) {
	if ( ! apply_filters( 'dgap_show_upgrade_banner', ! defined( 'DGAPP_VERSION' ) ) ) {
		return;
	}

	$btn_class = ( 'primary' === $variant )
		? 'dgap-btn button button-primary dgap-header-upgrade-btn'
		: 'dgap-btn button button-secondary dgap-header-upgrade-btn is-outline';
	?>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=digent-appointments-extensions' ) ); ?>" class="<?php echo esc_attr( $btn_class ); ?>">
		<span class="dashicons dashicons-star-filled" style="font-size:14px;width:14px;height:14px;line-height:14px;"></span>
		<span><?php esc_html_e( 'Upgrade to Premium', 'digent-appointments' ); ?></span>
	</a>
	<?php
}

/**
 * Render the Digent Appointments brand logo mark for admin page headers.
 *
 * @param int $size Icon box size in pixels.
 */
function dgap_render_brand_logo( $size = 60 ) {
	$size = absint( $size ) ?: 60;
	?>
	<span class="dgap-header-brand-logo" aria-hidden="true" style="width:<?php echo esc_attr( $size ); ?>px;height:<?php echo esc_attr( $size ); ?>px;">
		<svg width="<?php echo esc_attr( $size ); ?>" height="<?php echo esc_attr( $size ); ?>" viewBox="0 0 256 256" fill="none">
			<rect x="14" y="32" width="228" height="214" rx="24" fill="#ffffff" stroke="#2563eb" stroke-width="14"/>
			<path d="M14 56C14 42.7452 24.7452 32 38 32H218C231.255 32 242 42.7452 242 56V88H14V56Z" fill="#2563eb"/>
			<rect x="64" y="8" width="24" height="44" rx="8" fill="#2563eb"/>
			<rect x="168" y="8" width="24" height="44" rx="8" fill="#2563eb"/>
			<g transform="translate(51.8, 86.7) scale(0.60)">
				<path d="M52 50C52 46.7 54.7 44 58 44H126C174.6 44 210 78.5 210 128C210 177.5 174.6 212 126 212H48C44.5 212 42.8 207.8 45.2 205.3L82 167V190H125C157.5 190 181 164.5 181 128C181 91.5 157.5 66 125 66H82V132L52 162V50Z" fill="#2563eb"/>
				<path d="M98 134L118 154L164 106" stroke="#2563eb" stroke-width="24" stroke-linecap="round" stroke-linejoin="round"/>
			</g>
		</svg>
	</span>
	<?php
}

/**
 * Resolve currency symbol automatically from the configured currency code.
 *
 * @param string|null $currency_code Optional currency code; defaults to saved setting.
 * @return string
 */
function dgap_get_currency_symbol( $currency_code = null ) {
	if ( null === $currency_code ) {
		$gen_opts      = get_option( 'dgap_general_settings', [] );
		$currency_code = $gen_opts['currency_code'] ?? 'USD';
	}

	$code = strtoupper( trim( (string) $currency_code ) );

	$symbols = apply_filters(
		'dgap_currency_symbols',
		[
			'USD' => '$',
			'EUR' => '€',
			'GBP' => '£',
			'INR' => '₹',
			'CAD' => '$',
			'AUD' => '$',
			'AED' => 'AED',
			'SGD' => '$',
		]
	);

	return $symbols[ $code ] ?? '$';
}
