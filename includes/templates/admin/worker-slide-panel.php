<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div id="dgap-slide-panel" style="display:none;">

	<!-- ================= Header ================= -->
	<div class="dgap-panel-header">
		<div class="dgap-panel-title">
			<span class="dashicons dashicons-businessperson"></span>
			<h2 id="dgap-panel-title">
				<?php esc_html_e( 'Add Worker', 'digent-appointments' ); ?>
			</h2>
		</div>
		<button class="dgap-close dashicons dashicons-no-alt"></button>
	</div>

	<!-- ================= Form ================= -->
	<form id="dgap-worker-form" class="dgap-form">

		<input type="hidden" name="id" value="">
		<?php wp_nonce_field( 'dgap_worker_action', '_dgap_nonce' ); ?>

		<!-- ================= Body ================= -->
		<div class="dgap-panel-body">

			<!-- ================= General Info ================= -->
			<div class="dgap-section dgap-worker-general-card" style="border:1px solid #e2e8f0;border-radius:6px;padding:16px;background:#ffffff;margin-bottom:16px;">
				<h3 style="margin-top:0;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #f1f5f9;"><?php esc_html_e( 'General Information', 'digent-appointments' ); ?></h3>

				<!-- Worker Image + Basic Info -->
				<div class="dgap-worker-top-grid" style="display:flex;gap:16px;align-items:stretch;margin-bottom:0;">
					<div class="dgap-avatar-box" style="flex:0 0 170px;box-sizing:border-box;background:#f8fafc;border:1px solid #e2e8f0;border-radius:4px;padding:14px 12px;display:flex;flex-direction:column;justify-content:center;">
						<div class="dgap-image-field">
							<label style="display:block;text-align:center;margin-bottom:10px;"><?php esc_html_e( 'Profile Image', 'digent-appointments' ); ?></label>

							<input type="hidden" name="image_id" value="">

							<div class="dgap-avatar-wrap" style="margin:0 auto 12px;">
								<img
									src="<?php echo esc_url( DGAP_PLUGIN_DIR_URL . 'assets/admin/img/person.avif' ); ?>"
									alt=""
									class="dgap-image-preview"
								>
							</div>

							<div class="dgap-avatar-actions" style="justify-content:center;">
								<button type="button" class="button dgap-upload-image">
									<?php esc_html_e( 'Upload', 'digent-appointments' ); ?>
								</button>

								<button type="button" class="button dgap-remove-image">
									<?php esc_html_e( 'Remove', 'digent-appointments' ); ?>
								</button>
							</div>
						</div>
					</div>

					<div class="dgap-worker-basic-fields" style="flex:1;min-width:0;display:flex;flex-direction:column;justify-content:space-between;gap:10px;">
						<!-- Full Name -->
						<p style="margin:0;">
							<label><?php esc_html_e( 'Full Name', 'digent-appointments' ); ?></label>
							<input type="text" name="full_name" required>
						</p>

						<p style="margin:0;">
							<label><?php esc_html_e( 'Email Address', 'digent-appointments' ); ?></label>
							<input type="email" name="email">
						</p>

						<div class="dgap-phone-field" style="margin:0;">
							<label><?php esc_html_e( 'Phone Number', 'digent-appointments' ); ?></label>

							<div class="dgap-phone-wrap">
								<input
									type="text"
									name="phone_dial_code"
									class="dgap-phone-dial-code"
									placeholder="+91"
									pattern="^\+?[0-9]+$"
									style="width:70px;"
								>

								<input
									type="number"
									name="phone"
									class="dgap-phone-number"
									placeholder="<?php esc_attr_e( 'Phone number', 'digent-appointments' ); ?>"
								>
							</div>
						</div>
					</div>
				</div>

			</div>

			<!-- ================= Description ================= -->
			<div class="dgap-section">
				<h3><?php esc_html_e( 'Description', 'digent-appointments' ); ?></h3>

				<p>
					<label><?php esc_html_e( 'Bio / Notes', 'digent-appointments' ); ?></label>
					<textarea name="description" rows="4"></textarea>
				</p>

				<p style="margin-bottom:0;">
					<label><?php esc_html_e( 'Color Code', 'digent-appointments' ); ?></label>
					<input type="color" name="color" value="#2563eb" style="display:block;width:56px;height:36px;padding:3px;border:1px solid #cbd5e1;border-radius:3px;cursor:pointer;background:#fff;">
					<span class="dgap-muted" style="display:block;margin-top:5px;">
						<?php esc_html_e( 'Used on calendars when coloring by Worker.', 'digent-appointments' ); ?>
					</span>
				</p>
			</div>

			<?php do_action( 'dgap_worker_panel_after_fields' ); ?>

			<!-- ================= Status ================= -->
			<div class="dgap-section">
				<h3><?php esc_html_e( 'Status', 'digent-appointments' ); ?></h3>

				<label class="dgap-switch">
					<input type="checkbox" name="status" value="1" checked>
					<span class="dgap-slider"></span>
				</label>
			</div>

		</div><!-- /.dgap-panel-body -->

		<!-- ================= Footer ================= -->
		<div class="dgap-panel-footer">

			<div class="dgap-footer-error" style="display:none;"></div>

			<div class="dgap-footer-actions">
				<button type="button" class="button button-secondary dgap-btn dgap-close">
					<?php esc_html_e( 'Cancel', 'digent-appointments' ); ?>
				</button>

				<button type="submit" class="button dgap-btn button-primary">
					<?php esc_html_e( 'Save Worker', 'digent-appointments' ); ?>
				</button>
			</div>

		</div>

	</form>
</div>
