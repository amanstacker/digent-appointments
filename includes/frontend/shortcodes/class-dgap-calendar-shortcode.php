<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DGAP_Calendar_Shortcode {

	private static $instance_count = 0;

	/**
	 * Register [dgap_full_calendar] shortcode.
	 */
	public function register() {
		add_shortcode( 'dgap_full_calendar', [ $this, 'render' ] );
	}

	/**
	 * Render frontend FullCalendar view.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts = [] ) {
		if ( ! is_admin() ) {
			$in_post_content = in_the_loop() || doing_filter( 'the_content' );
			if ( $in_post_content && ( ! is_singular() || ( get_the_ID() && get_queried_object_id() && (int) get_the_ID() !== (int) get_queried_object_id() ) ) ) {
				return '';
			}
		}

		self::$instance_count++;
		$instance_id = 'dgap-fc-frontend-' . self::$instance_count;

		$atts = shortcode_atts(
			[
				'view'           => 'dayGridMonth',
				'location'       => '0',
				'service'        => '0',
				'worker'         => '0',
				'hide_cancelled' => '1',
				'show_filters'   => '1',
				'show_legend'    => '1',
				'scope'          => 'all',
				'color'          => 'status',
				'height'         => 'auto',
			],
			$atts,
			'dgap_full_calendar'
		);

		$allowed_views = [ 'dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listWeek' ];
		$view          = in_array( $atts['view'], $allowed_views, true ) ? $atts['view'] : 'dayGridMonth';

		$allowed_scopes = [ 'all', 'my_bookings', 'worker' ];
		$scope          = in_array( $atts['scope'], $allowed_scopes, true ) ? $atts['scope'] : 'all';

		$allowed_colors = [ 'status', 'service', 'worker' ];
		$color_by       = in_array( $atts['color'], $allowed_colors, true ) ? $atts['color'] : 'status';

		$location_id    = absint( $atts['location'] );
		$service_id     = absint( $atts['service'] );
		$worker_id      = absint( $atts['worker'] );
		$hide_cancelled = ( '0' === (string) $atts['hide_cancelled'] ) ? 0 : 1;
		$show_filters   = ( '0' !== (string) $atts['show_filters'] );
		$show_legend    = ( '0' !== (string) $atts['show_legend'] ) && ( 'status' === $color_by );
		$height         = sanitize_text_field( (string) $atts['height'] );

		$adv_settings = get_option( 'dgap_advanced_settings', [] );
		$disable_css  = ! empty( $adv_settings['disable_frontend_css'] );
		$custom_css   = ! empty( $adv_settings['custom_frontend_css'] ) ? wp_strip_all_tags( (string) $adv_settings['custom_frontend_css'] ) : '';

		if ( ! $disable_css ) {
			wp_enqueue_style( 'dgap-frontend-calendar' );
		}

		if ( '' !== trim( $custom_css ) ) {
			if ( ! $disable_css ) {
				wp_add_inline_style( 'dgap-frontend-calendar', $custom_css );
			} else {
				wp_register_style( 'dgap-frontend-calendar-custom', false, [], DGAP_VERSION );
				wp_enqueue_style( 'dgap-frontend-calendar-custom' );
				wp_add_inline_style( 'dgap-frontend-calendar-custom', $custom_css );
			}
		}

		wp_enqueue_script( 'dgap-fullcalendar' );
		wp_enqueue_script( 'dgap-frontend-calendar' );

		$locations = $show_filters ? DGAP_Location_Repo::get_all() : [];
		$services  = $show_filters ? DGAP_Service_Repo::get_all() : [];
		$workers   = $show_filters ? DGAP_Worker_Repo::get_all() : [];

		ob_start();
		?>
		<div
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="dgap-fc-wrap alignwide"
			data-view="<?php echo esc_attr( $view ); ?>"
			data-location="<?php echo esc_attr( $location_id ); ?>"
			data-service="<?php echo esc_attr( $service_id ); ?>"
			data-worker="<?php echo esc_attr( $worker_id ); ?>"
			data-hide-cancelled="<?php echo esc_attr( $hide_cancelled ); ?>"
			data-scope="<?php echo esc_attr( $scope ); ?>"
			data-color="<?php echo esc_attr( $color_by ); ?>"
			data-height="<?php echo esc_attr( $height ); ?>"
		>
			<?php if ( in_array( $scope, [ 'my_bookings', 'worker' ], true ) && ! is_user_logged_in() ) : ?>
				<div class="dgap-fc-notice">
					<?php esc_html_e( 'Please log in to view your appointments.', 'digent-appointments' ); ?>
				</div>
			<?php else : ?>
				<?php if ( $show_filters ) : ?>
					<div class="dgap-fc-filters">
						<div class="dgap-fc-filter-item">
							<label for="<?php echo esc_attr( $instance_id ); ?>-location"><?php esc_html_e( 'Location', 'digent-appointments' ); ?></label>
							<select id="<?php echo esc_attr( $instance_id ); ?>-location" class="dgap-fc-filter-select" data-filter="location">
								<option value="0"><?php esc_html_e( 'All Locations', 'digent-appointments' ); ?></option>
								<?php foreach ( $locations as $loc ) : ?>
									<option value="<?php echo esc_attr( $loc['id'] ); ?>" <?php selected( $location_id, (int) $loc['id'] ); ?>>
										<?php echo esc_html( $loc['name'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="dgap-fc-filter-item">
							<label for="<?php echo esc_attr( $instance_id ); ?>-service"><?php esc_html_e( 'Service', 'digent-appointments' ); ?></label>
							<select id="<?php echo esc_attr( $instance_id ); ?>-service" class="dgap-fc-filter-select" data-filter="service">
								<option value="0"><?php esc_html_e( 'All Services', 'digent-appointments' ); ?></option>
								<?php foreach ( $services as $srv ) : ?>
									<option value="<?php echo esc_attr( $srv['id'] ); ?>" <?php selected( $service_id, (int) $srv['id'] ); ?>>
										<?php echo esc_html( $srv['name'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="dgap-fc-filter-item">
							<label for="<?php echo esc_attr( $instance_id ); ?>-worker"><?php esc_html_e( 'Worker', 'digent-appointments' ); ?></label>
							<select id="<?php echo esc_attr( $instance_id ); ?>-worker" class="dgap-fc-filter-select" data-filter="worker">
								<option value="0"><?php esc_html_e( 'All Workers', 'digent-appointments' ); ?></option>
								<?php foreach ( $workers as $wrk ) : ?>
									<option value="<?php echo esc_attr( $wrk['id'] ); ?>" <?php selected( $worker_id, (int) $wrk['id'] ); ?>>
										<?php echo esc_html( $wrk['full_name'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
				<?php endif; ?>

				<div class="dgap-fc-stage">
					<div class="dgap-fc-loading" style="display:none;" aria-live="polite">
						<span class="dgap-fc-spinner"></span>
						<span><?php esc_html_e( 'Loading appointments...', 'digent-appointments' ); ?></span>
					</div>
					<div class="dgap-fc-calendar"></div>
				</div>

				<?php if ( $show_legend ) : ?>
					<div class="dgap-fc-legend">
						<span class="dgap-fc-legend-item"><i style="background:#10b981;"></i><?php esc_html_e( 'Confirmed', 'digent-appointments' ); ?></span>
						<span class="dgap-fc-legend-item"><i style="background:#f59e0b;"></i><?php esc_html_e( 'Pending', 'digent-appointments' ); ?></span>
						<span class="dgap-fc-legend-item"><i style="background:#3b82f6;"></i><?php esc_html_e( 'Reserved', 'digent-appointments' ); ?></span>
						<?php if ( ! $hide_cancelled ) : ?>
							<span class="dgap-fc-legend-item"><i style="background:#ef4444;"></i><?php esc_html_e( 'Cancelled', 'digent-appointments' ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="dgap-fc-modal" style="display:none;" role="dialog" aria-modal="true">
					<div class="dgap-fc-modal-card">
						<div class="dgap-fc-modal-head">
							<h4 class="dgap-fc-modal-title"></h4>
							<button type="button" class="dgap-fc-modal-close" aria-label="<?php esc_attr_e( 'Close', 'digent-appointments' ); ?>">&times;</button>
						</div>
						<div class="dgap-fc-modal-body"></div>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
