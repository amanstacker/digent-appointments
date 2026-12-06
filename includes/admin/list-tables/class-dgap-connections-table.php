<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class DGAP_Connections_Table extends WP_List_Table {

	public function get_columns() {
		return [
			'cb'           => '<input type="checkbox" />',
			'location'     => esc_html__( 'Location', 'digent-appointments' ),
			'worker'       => esc_html__( 'Worker', 'digent-appointments' ),
			'service'      => esc_html__( 'Service', 'digent-appointments' ),
			'availability' => esc_html__( 'Availability', 'digent-appointments' ),
			'break_time'   => esc_html__( 'Break Time', 'digent-appointments' ),
			'status'       => esc_html__( 'Status', 'digent-appointments' ),
			'actions'      => esc_html__( 'Actions', 'digent-appointments' ),
		];
	}

	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="ids[]" value="%d" />',
			esc_attr( $item['id'] )
		);
	}

	public function column_location( $item ) {
		return sprintf(
			'<a href="#" class="dgap-edit dgap-row-edit-link" data-entity="connection" data-title="%2$s" data-id="%1$d"><strong class="dgap-location-title">%3$s</strong></a>',
			(int) $item['id'],
			esc_attr__( 'Edit Connection', 'digent-appointments' ),
			esc_html( $item['location_name'] ?? '—' )
		);
	}

	public function column_worker( $item ) {
		$name = trim( (string) ( $item['worker_name'] ?? '' ) );
		return '<strong>' . esc_html( $name ?: '—' ) . '</strong>';
	}

	public function column_service( $item ) {
		return '<span class="dgap-muted">' . esc_html( $item['service_name'] ?? '—' ) . '</span>';
	}

	private function format_time_display( $time_24 ) {
		$time_24 = trim( (string) $time_24 );
		if ( '' === $time_24 ) {
			return '';
		}
		$ts = strtotime( $time_24 );
		if ( false === $ts ) {
			return $time_24;
		}
		$settings    = get_option( 'dgap_general_settings', [] );
		$time_format = $settings['time_format'] ?? '24';

		return ( '12' === (string) $time_format )
			? gmdate( 'g:i A', $ts )
			: gmdate( 'H:i', $ts );
	}

	private function format_day_ranges( $indices, $short_labels ) {
		$ranges = [];
		$start  = null;
		$prev   = null;

		foreach ( $indices as $idx ) {
			if ( null === $start ) {
				$start = $idx;
				$prev  = $idx;
			} elseif ( $idx === $prev + 1 ) {
				$prev = $idx;
			} else {
				$ranges[] = ( $start === $prev )
					? $short_labels[ $start ]
					: ( ( $prev - $start >= 2 )
						? $short_labels[ $start ] . '–' . $short_labels[ $prev ]
						: $short_labels[ $start ] . ', ' . $short_labels[ $prev ] );
				$start = $idx;
				$prev  = $idx;
			}
		}

		if ( null !== $start ) {
			$ranges[] = ( $start === $prev )
				? $short_labels[ $start ]
				: ( ( $prev - $start >= 2 )
					? $short_labels[ $start ] . '–' . $short_labels[ $prev ]
					: $short_labels[ $start ] . ', ' . $short_labels[ $prev ] );
		}

		return implode( ', ', $ranges );
	}

	public function column_availability( $item ) {
		if ( empty( $item['availability'] ) ) {
			return '<span class="dgap-muted">—</span>';
		}

		$data = json_decode( $item['availability'], true );
		if ( empty( $data ) || ! is_array( $data ) ) {
			return '<span class="dgap-muted">—</span>';
		}

		$day_order = [ 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ];
		$short_labels = [
			esc_html__( 'Mon', 'digent-appointments' ),
			esc_html__( 'Tue', 'digent-appointments' ),
			esc_html__( 'Wed', 'digent-appointments' ),
			esc_html__( 'Thu', 'digent-appointments' ),
			esc_html__( 'Fri', 'digent-appointments' ),
			esc_html__( 'Sat', 'digent-appointments' ),
			esc_html__( 'Sun', 'digent-appointments' ),
		];

		$grouped = [];
		foreach ( $day_order as $idx => $day ) {
			$info = $data[ $day ] ?? [];
			if ( empty( $info['status'] ) || 'open' !== $info['status'] ) {
				continue;
			}
			$open  = ! empty( $info['open'] ) ? $this->format_time_display( $info['open'] ) : '';
			$close = ! empty( $info['close'] ) ? $this->format_time_display( $info['close'] ) : '';
			$time_key = ( $open && $close ) ? ( $open . ' – ' . $close ) : '—';

			if ( ! isset( $grouped[ $time_key ] ) ) {
				$grouped[ $time_key ] = [];
			}
			$grouped[ $time_key ][] = $idx;
		}

		if ( empty( $grouped ) ) {
			return '<span class="dgap-muted">—</span>';
		}

		$lines = [];
		foreach ( $grouped as $time_str => $indices ) {
			$day_text = $this->format_day_ranges( $indices, $short_labels );
			$lines[]  = sprintf(
				'<div class="dgap-avail-compact"><strong>%s</strong> <span class="dgap-muted">(%s)</span></div>',
				esc_html( $day_text ),
				esc_html( $time_str )
			);
		}

		return implode( '', $lines );
	}

	public function column_break_time( $item ) {
		if ( empty( $item['availability'] ) ) {
			return '<span class="dgap-muted">—</span>';
		}

		$data = json_decode( $item['availability'], true );
		if ( empty( $data ) || ! is_array( $data ) ) {
			return '<span class="dgap-muted">—</span>';
		}

		$breaks = [];
		foreach ( $data as $day_info ) {
			if ( isset( $day_info['status'] ) && 'open' === $day_info['status'] && ! empty( $day_info['breaks'] ) && is_array( $day_info['breaks'] ) ) {
				$breaks = $day_info['breaks'];
				break;
			}
		}

		if ( empty( $breaks ) ) {
			return '<span class="dgap-muted">—</span>';
		}

		$parts = [];
		foreach ( $breaks as $br ) {
			if ( empty( $br['start'] ) || empty( $br['end'] ) ) {
				continue;
			}
			$parts[] = esc_html(
				$this->format_time_display( $br['start'] ) . ' – ' . $this->format_time_display( $br['end'] )
			);
		}

		return ! empty( $parts ) ? implode( '<br>', $parts ) : '<span class="dgap-muted">—</span>';
	}

	public function column_status( $item ) {
		return ( (int) $item['status'] === 1 )
			? '<span class="dgap-badge dgap-badge-active">' . esc_html__( 'Active', 'digent-appointments' ) . '</span>'
			: '<span class="dgap-badge dgap-badge-inactive">' . esc_html__( 'Inactive', 'digent-appointments' ) . '</span>';
	}

	public function column_actions( $item ) {
		return sprintf(
			'<div class="dgap-table-actions">
				<button type="button" data-title="%2$s" data-entity="connection" class="button button-small dgap-edit dgap-action-btn" data-id="%1$d" title="%3$s" aria-label="%3$s">
					<span class="dashicons dashicons-edit"></span>
				</button>
				<button type="button" data-entity="connection" class="button button-small button-secondary dgap-delete dgap-action-btn is-delete" data-id="%1$d" title="%4$s" aria-label="%4$s">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>',
			esc_attr( $item['id'] ),
			esc_attr__( 'Edit Connection', 'digent-appointments' ),
			esc_attr__( 'Edit', 'digent-appointments' ),
			esc_attr__( 'Delete', 'digent-appointments' )
		);
	}

	public function no_items() {
		esc_html_e( 'No connections match your current filter criteria.', 'digent-appointments' );
	}

	public function get_active_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only WP_List_Table GET filter parameters.
		return [
			'status'      => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
			'location_id' => isset( $_GET['location_id'] ) ? absint( $_GET['location_id'] ) : 0,
			'service_id'  => isset( $_GET['service_id'] ) ? absint( $_GET['service_id'] ) : 0,
			'worker_id'    => isset( $_GET['worker_id'] ) ? absint( $_GET['worker_id'] ) : 0,
			's'           => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		];
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	public function prepare_items() {
		$filters   = $this->get_active_filters();
		$all_items = DGAP_Connections_Repo::get_filtered( $filters );

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$total_items  = count( $all_items );

		$this->set_pagination_args( [
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page ),
		] );

		$this->items           = array_slice( $all_items, ( $current_page - 1 ) * $per_page, $per_page );
		$this->_column_headers = [ $this->get_columns(), [], [] ];
	}
}
