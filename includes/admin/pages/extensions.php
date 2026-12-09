<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( static function () {
$active_tab = apply_filters( 'dgap_extensions_active_tab', 'extensions' );

$dgap_extensions = [
	[
		'title'            => esc_html__( 'Google Calendar', 'digent-appointments' ),
		'description'      => esc_html__( 'Sync appointments with Google Calendar and let customers add bookings in one click.', 'digent-appointments' ),
		'slug'             => 'google_calendar',
		'icon'             => 'dashicons-calendar-alt',
		'settings_tab'     => 'calendar',
		'settings_section' => 'google',
	],
	[
		'title'            => esc_html__( 'Outlook Calendar', 'digent-appointments' ),
		'description'      => esc_html__( 'Sync appointments with Microsoft Outlook / 365 and offer one-click Outlook calendar links.', 'digent-appointments' ),
		'slug'             => 'outlook_calendar',
		'icon'             => 'dashicons-calendar-alt',
		'settings_tab'     => 'calendar',
		'settings_section' => 'outlook',
	],
	[
		'title'            => esc_html__( 'Apple Calendar', 'digent-appointments' ),
		'description'      => esc_html__( 'Sync via Apple iCloud CalDAV and provide one-click .ics downloads for Apple Calendar.', 'digent-appointments' ),
		'slug'             => 'apple_calendar',
		'icon'             => 'dashicons-calendar-alt',
		'settings_tab'     => 'calendar',
		'settings_section' => 'apple',
	],
	[
		'title'            => esc_html__( 'Yahoo Calendar', 'digent-appointments' ),
		'description'      => esc_html__( 'Allow customers to add confirmed or pending bookings directly to Yahoo Calendar.', 'digent-appointments' ),
		'slug'             => 'yahoo_calendar',
		'icon'             => 'dashicons-calendar-alt',
		'settings_tab'     => 'calendar',
		'settings_section' => 'yahoo',
	],
	[
		'title'        => esc_html__( 'Stripe Payments', 'digent-appointments' ),
		'description'  => esc_html__( 'Accept card payments, deposits, and automated invoices via Stripe.', 'digent-appointments' ),
		'slug'         => 'stripe_payment',
		'icon'         => 'dashicons-money-alt',
		'settings_tab' => 'payments',
	],
	[
		'title'        => esc_html__( 'PayPal Payments', 'digent-appointments' ),
		'description'  => esc_html__( 'Accept online appointment payments and deposits securely via PayPal.', 'digent-appointments' ),
		'slug'         => 'paypal_payment',
		'icon'         => 'dashicons-money-alt',
		'settings_tab' => 'payments',
	],
	[
		'title'        => esc_html__( 'Razorpay Payments', 'digent-appointments' ),
		'description'  => esc_html__( 'Accept UPI, cards, netbanking, and deposits via Razorpay.', 'digent-appointments' ),
		'slug'         => 'razorpay_payment',
		'icon'         => 'dashicons-money-alt',
		'settings_tab' => 'payments',
	],
	[
		'title'        => esc_html__( 'SMS Notifications', 'digent-appointments' ),
		'description'  => esc_html__( 'Send automated booking confirmations and reminders via SMS (Twilio).', 'digent-appointments' ),
		'slug'         => 'sms_notifications',
		'icon'         => 'dashicons-smartphone',
		'settings_tab' => 'sms_notifications',
	],
	[
		'title'         => esc_html__( 'Service-Based Email Templates', 'digent-appointments' ),
		'description'   => esc_html__( 'Create custom service-specific email templates for customers, staff, and admins by booking status.', 'digent-appointments' ),
		'slug'          => 'email-automation',
		'icon'          => 'dashicons-email-alt',
		'settings_page' => 'digent-appointments-email-templates',
	],
	[
		'title'         => esc_html__( 'Worker Portal & Self-Service', 'digent-appointments' ),
		'description'   => esc_html__( 'Link or create WordPress accounts for workers with custom roles, login email delivery, per-worker CRUD permissions, and a dedicated Worker Portal.', 'digent-appointments' ),
		'slug'          => 'worker',
		'icon'          => 'dashicons-groups',
		'settings_page' => 'digent-appointments-workers',
	],
	[
		'title'        => esc_html__( 'Client Portal & Self-Service', 'digent-appointments' ),
		'description'  => esc_html__( 'Allow clients to view, reschedule, cancel appointments, and access booking history.', 'digent-appointments' ),
		'slug'         => 'client-dashboard',
		'icon'         => 'dashicons-id-alt',
		'settings_tab' => 'general&section=client_portal',
	],
	[
		'title'         => esc_html__( 'Analytics & Reports', 'digent-appointments' ),
		'description'   => esc_html__( 'Detailed revenue reports, booking trends, worker performance metrics, and CSV export.', 'digent-appointments' ),
		'slug'          => 'reports',
		'icon'          => 'dashicons-analytics',
		'settings_page' => 'digent-appointments-reports',
	],
	[
		'title'        => esc_html__( 'API & Webhooks', 'digent-appointments' ),
		'description'  => esc_html__( 'Trigger real-time signed outgoing webhooks on booking events and access external REST API endpoints.', 'digent-appointments' ),
		'slug'         => 'webhooks',
		'icon'         => 'dashicons-rest-api',
		'settings_tab' => 'api_webhooks',
	],
];

/**
 * Allow filtering extensions list.
 */
$dgap_extensions = apply_filters( 'dgap_extensions_list', $dgap_extensions );
?>

<div class="dgap-top-strip">
	<div class="dgap-strip-inner">
		<div class="dgap-strip-left">
			<h1>
				<?php dgap_render_brand_logo(); ?>
				<?php esc_html_e( 'Premium Extensions', 'digent-appointments' ); ?>
				<?php do_action( 'dgap_extensions_strip_badges' ); ?>
			</h1>
			<span><?php esc_html_e( 'Extend digent with powerful premium features. Enable only what you need.', 'digent-appointments' ); ?></span>
		</div>

		<div class="dgap-strip-right">
			<?php do_action( 'dgap_extensions_strip_right', $active_tab ); ?>
			<a href="https://profiles.wordpress.org/amanstacker/" target="_blank" class="button button-secondary">
				<?php esc_html_e( 'Documentation', 'digent-appointments' ); ?>
			</a>
			<a href="https://profiles.wordpress.org/amanstacker/" target="_blank" class="button button-secondary">
				<?php esc_html_e( 'Support', 'digent-appointments' ); ?>
			</a>
		</div>
	</div>

	<?php do_action( 'dgap_extensions_strip_nav', $active_tab, count( $dgap_extensions ) ); ?>
</div>

<div class="wrap dgap-admin-wrap dgap-extensions">
	<div id="dgapp-toast" class="dgapp-toast"></div>

	<?php if ( ! apply_filters( 'dgap_extensions_render_custom_tab', false, $active_tab ) ) : ?>
		<?php do_action( 'dgap_extensions_before_grid', $active_tab ); ?>

		<div class="dgap-extensions-grid">
			<?php
			foreach ( $dgap_extensions as $dgap_extension ) :
				$slug         = $dgap_extension['slug'];
				$icon         = ! empty( $dgap_extension['icon'] ) ? $dgap_extension['icon'] : 'dashicons-admin-plugins';
				$tab          = ! empty( $dgap_extension['settings_tab'] ) ? $dgap_extension['settings_tab'] : '';
				$section      = ! empty( $dgap_extension['settings_section'] ) ? $dgap_extension['settings_section'] : '';
				$custom_page  = ! empty( $dgap_extension['settings_page'] ) ? $dgap_extension['settings_page'] : '';
				$settings_url = $custom_page
					? admin_url( 'admin.php?page=' . $custom_page )
					: admin_url( 'admin.php?page=digent-appointments-settings' . ( $tab ? '&tab=' . $tab : '' ) . ( $section ? '&section=' . $section : '' ) );

				$card_class = apply_filters( 'dgap_extensions_card_class', 'is-pro-preview', $dgap_extension );
				$badge_html = apply_filters(
					'dgap_extensions_card_badge_html',
					'<span class="dgap-badge-pro">' . esc_html__( 'PREMIUM', 'digent-appointments' ) . '</span>',
					$dgap_extension
				);
				$footer_html = apply_filters(
					'dgap_extensions_card_footer_html',
					'<a href="#" class="button button-primary dgap-btn-upgrade">' . esc_html__( 'Upgrade Now', 'digent-appointments' ) . '</a>',
					$dgap_extension,
					$settings_url
				);
			?>
				<div class="dgap-extension-card <?php echo esc_attr( $card_class ); ?>" data-module="<?php echo esc_attr( $slug ); ?>">
					<div class="dgap-extension-body">
						<div class="dgap-extension-icon">
							<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
						</div>

						<div class="dgap-extension-content">
							<div class="dgap-extension-title-wrap">
								<h3><?php echo esc_html( $dgap_extension['title'] ); ?></h3>
								<?php echo wp_kses_post( $badge_html ); ?>
							</div>
							<p><?php echo esc_html( $dgap_extension['description'] ); ?></p>
						</div>
					</div>

					<div class="dgap-extension-footer">
						<?php echo $footer_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
<?php
} );
