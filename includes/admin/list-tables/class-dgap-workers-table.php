<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class DGAP_Workers_Table extends WP_List_Table {

	public function get_columns() {
		return [
			'cb'      => '<input type="checkbox" />',
			'name'    => esc_html__( 'Worker', 'digent-appointments' ),
			'email'   => esc_html__( 'Email', 'digent-appointments' ),
			'phone'   => esc_html__( 'Phone', 'digent-appointments' ),
			'color'   => esc_html__( 'Color Code', 'digent-appointments' ),
			'status'  => esc_html__( 'Status', 'digent-appointments' ),
			'actions' => esc_html__( 'Actions', 'digent-appointments' ),
		];
	}

	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="ids[]" value="%d" />',
			esc_attr( $item['id'] )
		);
	}

	public function column_name( $item ) {
		$name  = trim( (string) ( $item['full_name'] ?? '' ) );
		$color = sanitize_hex_color( $item['color'] ?? '' ) ?: '#2563eb';
		$dot   = '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' . esc_attr( $color ) . ';margin-right:7px;vertical-align:middle;flex-shrink:0;"></span>';

		return sprintf(
			'<a href="#" class="dgap-edit dgap-row-edit-link" data-entity="worker" data-title="%2$s" data-id="%1$d" style="display:inline-flex;align-items:center;">%4$s<strong class="dgap-location-title">%3$s</strong></a>',
			(int) $item['id'],
			esc_attr__( 'Edit Worker', 'digent-appointments' ),
			esc_html( $name ?: '—' ),
			$dot
		);
	}

	public function column_email( $item ) {
		if ( empty( $item['email'] ) ) {
			return '—';
		}
		return sprintf(
			'<a href="mailto:%1$s" class="dgap-muted">%1$s</a>',
			esc_html( $item['email'] )
		);
	}

	public function column_phone( $item ) {
		$dial  = ! empty( $item['phone_dial_code'] ) ? $item['phone_dial_code'] : '';
		$phone = ! empty( $item['phone'] ) ? $item['phone'] : '';

		if ( empty( $phone ) ) {
			return '—';
		}

		return sprintf(
			'<span class="dgap-muted">%1$s&nbsp;%2$s</span>',
			esc_html( $dial ),
			esc_html( $phone )
		);
	}

	public function column_color( $item ) {
		$color = sanitize_hex_color( $item['color'] ?? '' ) ?: '#2563eb';
		return sprintf(
			'<span title="%1$s" style="display:inline-block;width:20px;height:20px;border-radius:4px;background:%1$s;border:1px solid rgba(0,0,0,0.14);vertical-align:middle;"></span>',
			esc_attr( $color )
		);
	}

	public function column_status( $item ) {
		if ( (int) $item['status'] === 1 ) {
			return '<span class="dgap-badge dgap-badge-active">' . esc_html__( 'Active', 'digent-appointments' ) . '</span>';
		}

		return '<span class="dgap-badge dgap-badge-inactive">' . esc_html__( 'Inactive', 'digent-appointments' ) . '</span>';
	}

	public function column_actions( $item ) {
		$extra_actions = apply_filters( 'dgap_worker_row_actions', '', $item );

		return sprintf(
			'<div class="dgap-table-actions">%5$s
				<button type="button" data-title="%2$s" data-entity="worker" class="button button-small dgap-edit dgap-action-btn" data-id="%1$d" title="%3$s" aria-label="%3$s">
					<span class="dashicons dashicons-edit"></span>
				</button>
				<button type="button" data-entity="worker" class="button button-small button-secondary dgap-delete dgap-action-btn is-delete" data-id="%1$d" title="%4$s" aria-label="%4$s">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>',
			esc_attr( $item['id'] ),
			esc_attr__( 'Edit Worker', 'digent-appointments' ),
			esc_attr__( 'Edit', 'digent-appointments' ),
			esc_attr__( 'Delete', 'digent-appointments' ),
			$extra_actions
		);
	}

	public function no_items() {
		esc_html_e( 'No worker members match your current filter criteria.', 'digent-appointments' );
	}

	public function get_active_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only WP_List_Table GET filter parameters.
		return [
			'status' => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
			's'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		];
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	public function prepare_items() {
		$filters   = $this->get_active_filters();
		$all_items = DGAP_Worker_Repo::get_filtered( $filters );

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
