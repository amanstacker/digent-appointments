<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div id="dgap-slide-panel" style="display:none;">
	<div class="dgap-panel-header">
		<div class="dgap-panel-title">
			<span class="dashicons dashicons-location"></span>
			<h2 id="dgap-panel-title">
				<?php esc_html_e( 'Add Location', 'digent-appointments' ); ?>
			</h2>
		</div>
		<button class="dgap-close dashicons dashicons-no-alt"></button>
	</div>

	<form id="dgap-location-form" class="dgap-form">
		<input type="hidden" name="id" value="">
		<?php wp_nonce_field( 'dgap_location_action', '_dgap_nonce' ); ?>

		<div class="dgap-panel-body">

			<!-- ================= General ================= -->
			<div class="dgap-section">
				<h3><?php esc_html_e( 'General Information', 'digent-appointments' ); ?></h3>

				<p>
					<label><?php esc_html_e( 'Location Name', 'digent-appointments' ); ?></label>
					<input type="text" name="name" placeholder="<?php esc_attr_e( 'e.g. Manhattan Downtown Clinic', 'digent-appointments' ); ?>" required>
				</p>

				<p>
					<label><?php esc_html_e( 'Address', 'digent-appointments' ); ?></label>
					<textarea name="address" placeholder="<?php esc_attr_e( 'e.g. 350 5th Ave, Suite 4200, NY 10118', 'digent-appointments' ); ?>"></textarea>
				</p>

				<p>
					<label><?php esc_html_e( 'City', 'digent-appointments' ); ?></label>
					<input type="text" name="city" placeholder="<?php esc_attr_e( 'e.g. New York', 'digent-appointments' ); ?>">
				</p>
			</div>

			<!-- ================= Business Hours ================= -->
			<!-- ================= Status ================= -->
			<div class="dgap-section">
				<h3><?php esc_html_e( 'Status', 'digent-appointments' ); ?></h3>

				<label class="dgap-switch">
					<input type="checkbox" name="status" value="1" checked>
					<span class="dgap-slider"></span>
				</label>
			</div>
		</div>

		<!-- ================= Sticky Footer ================= -->
		<div class="dgap-panel-footer">

			<div class="dgap-footer-error" style="display:none;"></div>

			<div class="dgap-footer-actions">
				<button type="button" class="button button-secondary dgap-btn dgap-close">
					<?php esc_html_e( 'Cancel', 'digent-appointments' ); ?>
				</button>

				<button type="submit" class="button dgap-btn button-primary">
					<?php esc_html_e( 'Save Location', 'digent-appointments' ); ?>
				</button>
			</div>

		</div>

	</form>
</div>
