<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DGAP_Loader {

	public function run() {
		$this->load_core();
		$this->load_shared();
		$this->load_admin();
		$this->load_frontend();
	}

	/**
	 * Core files (DB, activation)
	 */
	private function load_core() {
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/core/class-dgap-activator.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/core/class-dgap-db.php';

		register_activation_hook(
			DGAP_PLUGIN_DIR_PATH . 'digent-appointments.php',
			[ 'DGAP_Activator', 'activate' ]
		);
	}

	/**
	 * Admin-only loading
	 */
	private function load_admin() {

		if ( ! is_admin() ) {
			return;
		}

		/* ===============================
		 * Admin Bootstrap
		 * =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/common/common_functions.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/class-dgap-admin.php';
		new DGAP_Admin();

		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/feedback/class-dgap-deactivation-feedback.php';
		DGAP_Deactivation_Feedback::init();
		
		/* ===============================
		* Settings (Admin)
		* =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/notifications/general.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/notifications/admin-email.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/notifications/employee-email.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/notifications/customer-email.php';		
		
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/class-dgap-settings-fields.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/class-dgap-settings.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/class-dgap-settings-sections.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/class-dgap-settings-render.php';

		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/settings/email-templates/notification-emails.php';

		( new DGAP_Settings_Sections() )->init();

		add_action(
			'admin_init',
			function () {
				( new DGAP_Settings() )->register();
			}
		);

		/* ===============================
		 * Repositories (DB Layer)
		 * =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-location-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-service-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-worker-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-vacation-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-connection-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-customer-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-booking-repo.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-form-repo.php';

		/* ===============================
		 * AJAX Handlers
		 * =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-locations-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-services-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-workers-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-vacations-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-connections-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-customers-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-bookings-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/ajax/class-dgap-form-ajax.php';

		( new DGAP_Locations_Ajax() )->register();
		( new DGAP_Services_Ajax() )->register();
		( new DGAP_Workers_Ajax() )->register();
		( new DGAP_Vacations_Ajax() )->register();
		( new DGAP_Connections_Ajax() )->register();
		( new DGAP_Customers_Ajax() )->register();
		( new DGAP_Bookings_Ajax() )->register();
		( new DGAP_Form_Ajax() )->register();

		/* ===============================
		 * List Tables
		 * =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/list-tables/class-dgap-locations-table.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/list-tables/class-dgap-services-table.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/list-tables/class-dgap-workers-table.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/list-tables/class-dgap-vacations-table.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/list-tables/class-dgap-connections-table.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/list-tables/class-dgap-bookings-table.php';
	}

	/**
	 * Frontend loader
	 */
	private function load_frontend() {		
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/frontend/class-dgap-frontend.php';
		new DGAP_Frontend();
	}
		/**
	 * Shared files (Admin + Frontend)
	 */
	private function load_shared() {
		/* ===============================
		* Helpers / Utilities
		* =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/common/common_functions.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/helpers/class-dgap-slot-generator.php';	
		
		/* ===============================
		* Notifications
		* =============================== */
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/notifications/class-dgap-email-notification.php';		
		new DGAP_Email_Notification();		

	}

}
