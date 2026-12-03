<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DGAP_Frontend {

	public function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include all frontend files
	 */
	private function includes() {
		// Shortcodes
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/frontend/shortcodes/class-dgap-booking-shortcode.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/frontend/shortcodes/class-dgap-calendar-shortcode.php';

		// AJAX Handlers
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/frontend/ajax/class-dgap-frontend-booking-ajax.php';
		require_once DGAP_PLUGIN_DIR_PATH . 'includes/frontend/ajax/class-dgap-frontend-calendar-ajax.php';

		// Repos needed on frontend
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-location-repo.php';
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-service-repo.php';
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-worker-repo.php';
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-connection-repo.php';
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-booking-repo.php';
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/repositories/class-dgap-form-repo.php';
        require_once DGAP_PLUGIN_DIR_PATH . 'includes/admin/class-dgap-form-renderer.php';
	}

	/**
	 * Initialize frontend hooks
	 */
	private function init_hooks() {
		// Enqueue frontend scripts & styles
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );	
									
		( new DGAP_Booking_Shortcode() )->register();
		( new DGAP_Calendar_Shortcode() )->register();
		( new DGAP_Frontend_Booking_Ajax() )->register();
		( new DGAP_Frontend_Calendar_Ajax() )->register();
	}

	/**
	 * Enqueue frontend CSS & JS
	 */
	public function enqueue_assets() {
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		// CSS
		wp_register_style(
		    'dgap-forms-shared',
		    DGAP_PLUGIN_DIR_URL . "assets/shared/css/dgap-forms{$min}.css",
		    [],
		    filemtime( DGAP_PLUGIN_DIR_PATH . "assets/shared/css/dgap-forms{$min}.css" )
		);

		wp_register_style(
		    'dgap-frontend',
		    DGAP_PLUGIN_DIR_URL . "assets/frontend/css/dgap-frontend{$min}.css",
		    ['dgap-forms-shared'],
		    filemtime( DGAP_PLUGIN_DIR_PATH . "assets/frontend/css/dgap-frontend{$min}.css" )
		);

		wp_register_style(
		    'dgap-flatpickr-css',
		    DGAP_PLUGIN_DIR_URL . 'assets/admin/css/flatpickr.min.css',
		    [],
		    DGAP_VERSION
		);

		wp_register_style(
		    'dgap-frontend-calendar',
		    DGAP_PLUGIN_DIR_URL . "assets/frontend/css/dgap-frontend-calendar{$min}.css",
		    [],
		    filemtime( DGAP_PLUGIN_DIR_PATH . "assets/frontend/css/dgap-frontend-calendar{$min}.css" )
		);

		// Register scripts
		wp_register_script(
		    'dgap-flatpickr',
		    DGAP_PLUGIN_DIR_URL . 'assets/admin/js/flatpickr.min.js',
		    [],
		    DGAP_VERSION,
		    true
		);

		wp_register_script(
		    'dgap-fullcalendar',
		    DGAP_PLUGIN_DIR_URL . 'assets/external/js/fullcalendar.min.js',
		    [],
		    '6.1.20',
		    true
		);

		wp_register_script(
		    'dgap-frontend-calendar',
		    DGAP_PLUGIN_DIR_URL . "assets/frontend/js/dgap-frontend-calendar{$min}.js",
		    [ 'jquery', 'dgap-fullcalendar' ],
		    filemtime( DGAP_PLUGIN_DIR_PATH . "assets/frontend/js/dgap-frontend-calendar{$min}.js" ),
		    true
		);

		wp_register_script(
		    'dgap-frontend',
		    DGAP_PLUGIN_DIR_URL . "assets/frontend/js/dgap-frontend{$min}.js",
		    [ 'jquery', 'dgap-flatpickr', 'wp-i18n' ],
		    filemtime( DGAP_PLUGIN_DIR_PATH . "assets/frontend/js/dgap-frontend{$min}.js" ),
		    true
		);

		// Localize AJAX URL

		$general_settings = get_option( 'dgap_general_settings', [] );
		$show_price             = isset( $general_settings['show_price'] )
			? (bool) $general_settings['show_price']
			: empty( $general_settings['hide_price'] );
		$show_price_in_dropdown = $show_price && ! empty( $general_settings['show_price_in_dropdown'] );
		$show_decimals          = isset( $general_settings['show_decimals'] )
			? (bool) $general_settings['show_decimals']
			: empty( $general_settings['hide_decimals'] );
		$currency_symbol        = dgap_get_currency_symbol( $general_settings['currency_code'] ?? 'USD' );

		$localize_data    = [
			'ajax_url'               => admin_url( 'admin-ajax.php' ),
			'_dgap_frontend_nonce'   => wp_create_nonce( 'dgap_frontend_action' ),
			'time_format'            => $general_settings['time_format'] ?? '24',
			'show_price'             => $show_price ? '1' : '0',
			'show_price_in_dropdown' => $show_price_in_dropdown ? '1' : '0',
			'show_decimals'          => $show_decimals ? '1' : '0',
			'currency_symbol'        => $currency_symbol,
			'timezone'               => wp_timezone_string(),
			'enabled_calendars'      => apply_filters( 'dgap_enabled_calendar_links', [] ),
		];
		$localize_data1 	=	apply_filters( 'dgap_localize_front_data', [] );

		if ( ! empty( $localize_data ) && is_array( $localize_data ) ) {
			$localize_data 	=	array_merge( $localize_data, $localize_data1 );	
		}

		wp_localize_script( 'dgap-frontend', 'dgap_frontend', $localize_data );
		wp_localize_script(
			'dgap-frontend-calendar',
			'dgap_frontend_calendar',
			[
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'dgap_frontend_action' ),
				'time_format' => $general_settings['time_format'] ?? '24',
			]
		);
	}

}