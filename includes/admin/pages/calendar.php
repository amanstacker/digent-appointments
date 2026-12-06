<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( static function () {
require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-booking-repo.php';
require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-location-repo.php';
require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-service-repo.php';
require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-worker-repo.php';
$total_bookings = DGAP_Booking_Repo::count_all();
$export_url     = wp_nonce_url( admin_url( 'admin-post.php?action=dgap_export_bookings' ), 'dgap_export_bookings', '_dgap_nonce' );
$fc_locations   = DGAP_Location_Repo::get_all();
$fc_services    = DGAP_Service_Repo::get_all();
$fc_workers     = DGAP_Worker_Repo::get_all();
?>

<div class="dgap-top-strip">
	<div class="dgap-strip-inner">
		<div class="dgap-strip-left">
			<h1><?php dgap_render_brand_logo(); ?><?php esc_html_e( 'Bookings Calendar', 'digent-appointments' ); ?></h1>
			<span><?php esc_html_e( 'View and manage all customer appointments in calendar view', 'digent-appointments' ); ?></span>
		</div>

		<div class="dgap-strip-right">
			<?php if ( $total_bookings > 0 ) : ?>
				<a
					href="<?php echo esc_url( $export_url ); ?>"
					class="dgap-btn button button-secondary dgap-export-btn"
					title="<?php esc_attr_e( 'Export all bookings as CSV', 'digent-appointments' ); ?>"
				>
					<span class="dashicons dashicons-download"></span>
					<span><?php esc_html_e( 'Export CSV', 'digent-appointments' ); ?></span>
				</a>
			<?php endif; ?>
			<button class="dgap-btn button button-primary dgap-add" data-entity="booking" data-title="<?php esc_attr_e( 'Add Booking', 'digent-appointments' ); ?>">
				<?php esc_html_e( 'Add Booking', 'digent-appointments' ); ?>
			</button>
			<?php dgap_render_upgrade_button(); ?>
		</div>
	</div>
</div>

<div class="wrap dgap-admin-wrap">	
	<div class="dgap-cal-toolbar-right">
		<label for="dgap-admin-cal-color-by" class="dgap-cal-color-label"><?php esc_html_e( 'Color Events By:', 'digent-appointments' ); ?></label>
		<select id="dgap-admin-cal-color-by" class="dgap-cal-color-select">
			<option value="status"><?php esc_html_e( 'Status', 'digent-appointments' ); ?></option>
			<option value="service"><?php esc_html_e( 'Service Color', 'digent-appointments' ); ?></option>
			<option value="worker"><?php esc_html_e( 'Worker Color', 'digent-appointments' ); ?></option>
		</select>
	</div>
	<div class="dgap-calendar-wrap">
		<div id="dgap-calendar-loader" class="dgap-calendar-loader" aria-live="polite">
			<div class="dgap-calendar-spinner"></div>
			<span><?php esc_html_e( 'Loading bookings...', 'digent-appointments' ); ?></span>
		</div>
		<div id="dgap-calendar"></div>
	</div>

	<div class="dgap-fc-shortcode-box">
		<div class="dgap-fc-shortcode-bar">
			<div class="dgap-fc-shortcode-left">
				<span class="dashicons dashicons-shortcode dgap-fc-shortcode-icon"></span>
				<strong><?php esc_html_e( 'Frontend Calendar Shortcode:', 'digent-appointments' ); ?></strong>
				<code id="dgap-fc-shortcode-text" class="dgap-fc-shortcode-code">[dgap_full_calendar]</code>
			</div>
			<div class="dgap-fc-shortcode-actions">
				<button type="button" id="dgap-fc-toggle-builder" class="button button-secondary dgap-btn">
					<?php esc_html_e( 'Customize Options ▾', 'digent-appointments' ); ?>
				</button>
				<button type="button" id="dgap-fc-copy-shortcode" class="button button-primary dgap-btn">
					<?php esc_html_e( 'Copy Shortcode', 'digent-appointments' ); ?>
				</button>
			</div>
		</div>

		<div id="dgap-fc-builder-panel" class="dgap-fc-builder-panel">
			<div class="dgap-fc-builder-grid">
				<div>
					<label for="dgap-sc-view" class="dgap-fc-builder-label"><?php esc_html_e( 'Default View', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-view" class="dgap-fc-sc-opt">
						<option value="dayGridMonth"><?php esc_html_e( 'Month (dayGridMonth)', 'digent-appointments' ); ?></option>
						<option value="timeGridWeek"><?php esc_html_e( 'Week (timeGridWeek)', 'digent-appointments' ); ?></option>
						<option value="timeGridDay"><?php esc_html_e( 'Day (timeGridDay)', 'digent-appointments' ); ?></option>
						<option value="listWeek"><?php esc_html_e( 'List (listWeek)', 'digent-appointments' ); ?></option>
					</select>
				</div>
				<div>
					<label for="dgap-sc-scope" class="dgap-fc-builder-label"><?php esc_html_e( 'Visibility (Scope)', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-scope" class="dgap-fc-sc-opt">
						<option value="all"><?php esc_html_e( 'All Bookings (Public Safe)', 'digent-appointments' ); ?></option>
						<option value="my_bookings"><?php esc_html_e( 'My Bookings (Customer)', 'digent-appointments' ); ?></option>
						<option value="worker"><?php esc_html_e( 'Worker Bookings (Staff)', 'digent-appointments' ); ?></option>
					</select>
				</div>
				<div>
					<label for="dgap-sc-location" class="dgap-fc-builder-label"><?php esc_html_e( 'Location Filter', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-location" class="dgap-fc-sc-opt">
						<option value="0"><?php esc_html_e( 'All Locations', 'digent-appointments' ); ?></option>
						<?php foreach ( $fc_locations as $loc ) : ?>
							<option value="<?php echo esc_attr( $loc['id'] ); ?>"><?php echo esc_html( $loc['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="dgap-sc-service" class="dgap-fc-builder-label"><?php esc_html_e( 'Service Filter', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-service" class="dgap-fc-sc-opt">
						<option value="0"><?php esc_html_e( 'All Services', 'digent-appointments' ); ?></option>
						<?php foreach ( $fc_services as $srv ) : ?>
							<option value="<?php echo esc_attr( $srv['id'] ); ?>"><?php echo esc_html( $srv['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="dgap-sc-worker" class="dgap-fc-builder-label"><?php esc_html_e( 'Worker Filter', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-worker" class="dgap-fc-sc-opt">
						<option value="0"><?php esc_html_e( 'All Workers', 'digent-appointments' ); ?></option>
						<?php foreach ( $fc_workers as $wrk ) : ?>
							<option value="<?php echo esc_attr( $wrk['id'] ); ?>"><?php echo esc_html( $wrk['full_name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="dgap-sc-color" class="dgap-fc-builder-label"><?php esc_html_e( 'Color Events By', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-color" class="dgap-fc-sc-opt">
						<option value="status"><?php esc_html_e( 'Status', 'digent-appointments' ); ?></option>
						<option value="service"><?php esc_html_e( 'Service Color', 'digent-appointments' ); ?></option>
						<option value="worker"><?php esc_html_e( 'Worker Color', 'digent-appointments' ); ?></option>
					</select>
				</div>
			</div>
			<div class="dgap-fc-builder-checks">
				<label class="dgap-fc-builder-check">
					<input type="checkbox" id="dgap-sc-filters" class="dgap-fc-sc-opt" checked>
					<span><?php esc_html_e( 'Show Filter Bar', 'digent-appointments' ); ?></span>
				</label>
				<label class="dgap-fc-builder-check">
					<input type="checkbox" id="dgap-sc-legend" class="dgap-fc-sc-opt" checked>
					<span><?php esc_html_e( 'Show Status Legend', 'digent-appointments' ); ?></span>
				</label>
				<label class="dgap-fc-builder-check">
					<input type="checkbox" id="dgap-sc-hide-cancelled" class="dgap-fc-sc-opt" checked>
					<span><?php esc_html_e( 'Hide Cancelled', 'digent-appointments' ); ?></span>
				</label>
			</div>
		</div>
	</div>
</div>

<?php
include DGAP_PLUGIN_DIR_PATH . 'includes/templates/admin/booking-slide-panel.php';

} );
