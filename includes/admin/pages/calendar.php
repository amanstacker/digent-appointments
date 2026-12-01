<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
			<h1><?php esc_html_e( 'Bookings Calendar', 'digent-appointments' ); ?></h1>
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
	<div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-bottom:10px;">
		<label for="dgap-admin-cal-color-by" style="font-size:12.5px;font-weight:600;color:#475569;"><?php esc_html_e( 'Color Events By:', 'digent-appointments' ); ?></label>
		<select id="dgap-admin-cal-color-by" style="min-width:130px;">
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

	<div class="dgap-fc-shortcode-box" style="background:#fff;border:1px solid #e2e8f0;border-radius:4px;margin-top:14px;overflow:hidden;">
		<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;flex-wrap:wrap;">
			<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
				<span class="dashicons dashicons-shortcode" style="color:#2563eb;"></span>
				<strong><?php esc_html_e( 'Frontend Calendar Shortcode:', 'digent-appointments' ); ?></strong>
				<code id="dgap-fc-shortcode-text" style="padding:4px 10px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:3px;font-size:12.5px;">[dgap_full_calendar]</code>
			</div>
			<div style="display:flex;align-items:center;gap:8px;">
				<button type="button" id="dgap-fc-toggle-builder" class="button button-secondary dgap-btn">
					<?php esc_html_e( 'Customize Options ▾', 'digent-appointments' ); ?>
				</button>
				<button type="button" id="dgap-fc-copy-shortcode" class="button button-primary dgap-btn">
					<?php esc_html_e( 'Copy Shortcode', 'digent-appointments' ); ?>
				</button>
			</div>
		</div>

		<div id="dgap-fc-builder-panel" style="display:none;padding:14px;border-top:1px solid #e2e8f0;background:#f8fafc;">
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:12px;">
				<div>
					<label for="dgap-sc-view" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;"><?php esc_html_e( 'Default View', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-view" class="dgap-fc-sc-opt" style="width:100%;">
						<option value="dayGridMonth"><?php esc_html_e( 'Month (dayGridMonth)', 'digent-appointments' ); ?></option>
						<option value="timeGridWeek"><?php esc_html_e( 'Week (timeGridWeek)', 'digent-appointments' ); ?></option>
						<option value="timeGridDay"><?php esc_html_e( 'Day (timeGridDay)', 'digent-appointments' ); ?></option>
						<option value="listWeek"><?php esc_html_e( 'List (listWeek)', 'digent-appointments' ); ?></option>
					</select>
				</div>
				<div>
					<label for="dgap-sc-scope" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;"><?php esc_html_e( 'Visibility (Scope)', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-scope" class="dgap-fc-sc-opt" style="width:100%;">
						<option value="all"><?php esc_html_e( 'All Bookings (Public Safe)', 'digent-appointments' ); ?></option>
						<option value="my_bookings"><?php esc_html_e( 'My Bookings (Customer)', 'digent-appointments' ); ?></option>
						<option value="worker"><?php esc_html_e( 'Worker Bookings (Staff)', 'digent-appointments' ); ?></option>
					</select>
				</div>
				<div>
					<label for="dgap-sc-location" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;"><?php esc_html_e( 'Location Filter', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-location" class="dgap-fc-sc-opt" style="width:100%;">
						<option value="0"><?php esc_html_e( 'All Locations', 'digent-appointments' ); ?></option>
						<?php foreach ( $fc_locations as $loc ) : ?>
							<option value="<?php echo esc_attr( $loc['id'] ); ?>"><?php echo esc_html( $loc['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="dgap-sc-service" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;"><?php esc_html_e( 'Service Filter', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-service" class="dgap-fc-sc-opt" style="width:100%;">
						<option value="0"><?php esc_html_e( 'All Services', 'digent-appointments' ); ?></option>
						<?php foreach ( $fc_services as $srv ) : ?>
							<option value="<?php echo esc_attr( $srv['id'] ); ?>"><?php echo esc_html( $srv['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="dgap-sc-worker" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;"><?php esc_html_e( 'Worker Filter', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-worker" class="dgap-fc-sc-opt" style="width:100%;">
						<option value="0"><?php esc_html_e( 'All Workers', 'digent-appointments' ); ?></option>
						<?php foreach ( $fc_workers as $wrk ) : ?>
							<option value="<?php echo esc_attr( $wrk['id'] ); ?>"><?php echo esc_html( $wrk['full_name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="dgap-sc-color" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;"><?php esc_html_e( 'Color Events By', 'digent-appointments' ); ?></label>
					<select id="dgap-sc-color" class="dgap-fc-sc-opt" style="width:100%;">
						<option value="status"><?php esc_html_e( 'Status', 'digent-appointments' ); ?></option>
						<option value="service"><?php esc_html_e( 'Service Color', 'digent-appointments' ); ?></option>
						<option value="worker"><?php esc_html_e( 'Worker Color', 'digent-appointments' ); ?></option>
					</select>
				</div>
			</div>
			<div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;font-size:13px;color:#334155;">
				<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
					<input type="checkbox" id="dgap-sc-filters" class="dgap-fc-sc-opt" checked>
					<span><?php esc_html_e( 'Show Filter Bar', 'digent-appointments' ); ?></span>
				</label>
				<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
					<input type="checkbox" id="dgap-sc-legend" class="dgap-fc-sc-opt" checked>
					<span><?php esc_html_e( 'Show Status Legend', 'digent-appointments' ); ?></span>
				</label>
				<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
					<input type="checkbox" id="dgap-sc-hide-cancelled" class="dgap-fc-sc-opt" checked>
					<span><?php esc_html_e( 'Hide Cancelled', 'digent-appointments' ); ?></span>
				</label>
			</div>
		</div>
	</div>
	<script>
	(function() {
		var codeEl   = document.getElementById('dgap-fc-shortcode-text');
		var panelEl  = document.getElementById('dgap-fc-builder-panel');
		var toggleEl = document.getElementById('dgap-fc-toggle-builder');
		var copyEl   = document.getElementById('dgap-fc-copy-shortcode');
		if (!codeEl || !panelEl || !toggleEl || !copyEl) return;

		function buildShortcode() {
			var parts = ['[dgap_full_calendar'];
			var view  = document.getElementById('dgap-sc-view').value;
			var scope = document.getElementById('dgap-sc-scope').value;
			var loc   = document.getElementById('dgap-sc-location').value;
			var srv   = document.getElementById('dgap-sc-service').value;
			var wrk   = document.getElementById('dgap-sc-worker').value;
			var clr   = document.getElementById('dgap-sc-color').value;

			if (view && view !== 'dayGridMonth') parts.push('view="' + view + '"');
			if (scope && scope !== 'all')        parts.push('scope="' + scope + '"');
			if (clr && clr !== 'status')         parts.push('color="' + clr + '"');
			if (loc && loc !== '0')              parts.push('location="' + loc + '"');
			if (srv && srv !== '0')              parts.push('service="' + srv + '"');
			if (wrk && wrk !== '0')              parts.push('worker="' + wrk + '"');
			if (!document.getElementById('dgap-sc-filters').checked)        parts.push('show_filters="0"');
			if (!document.getElementById('dgap-sc-legend').checked)         parts.push('show_legend="0"');
			if (!document.getElementById('dgap-sc-hide-cancelled').checked) parts.push('hide_cancelled="0"');

			codeEl.textContent = parts.join(' ') + ']';
		}

		toggleEl.addEventListener('click', function() {
			var isOpen = panelEl.style.display !== 'none';
			panelEl.style.display = isOpen ? 'none' : 'block';
			toggleEl.textContent = isOpen ? 'Customize Options ▾' : 'Hide Options ▴';
		});

		document.querySelectorAll('.dgap-fc-sc-opt').forEach(function(el) {
			el.addEventListener('change', buildShortcode);
		});

		copyEl.addEventListener('click', function() {
			var txt = codeEl.textContent || '[dgap_full_calendar]';
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(txt);
			}
			copyEl.textContent = 'Copied!';
			setTimeout(function() { copyEl.textContent = 'Copy Shortcode'; }, 1500);
		});
	})();
	</script>
</div>

<?php
include DGAP_PLUGIN_DIR_PATH . 'includes/templates/admin/booking-slide-panel.php';
