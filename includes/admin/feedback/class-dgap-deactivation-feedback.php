<?php
/**
 * Deactivation Feedback Modal Handler.
 *
 * @package Digent_Appointments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DGAP_Deactivation_Feedback {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'admin_footer', [ __CLASS__, 'render_modal' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
		add_action( 'wp_ajax_dgap_send_feedback', [ __CLASS__, 'handle_feedback_submission' ] );
	}

	/**
	 * Check if current screen is the plugins list page.
	 *
	 * @return bool
	 */
	public static function is_plugins_page() {
		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( is_object( $screen ) && in_array( $screen->id, [ 'plugins', 'plugins-network' ], true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Render the deactivation feedback modal HTML in admin footer.
	 */
	public static function render_modal() {
		if ( is_admin() && self::is_plugins_page() ) {
			$email = '';
			if ( function_exists( 'wp_get_current_user' ) ) {
				$current_user = wp_get_current_user();
				if ( $current_user instanceof WP_User ) {
					$email = trim( (string) $current_user->user_email );
				}
			}
			?>
		<div id="dgap-feedback-overlay" style="display: none;">
			<div id="dgap-feedback-content">
				<div class="dgap-dp-header">
					<div class="dgap-dp-title">
						<span class="dashicons dashicons-calendar-alt dgap-dp-icon"></span>
						<h3><?php esc_html_e( 'Deactivating Digent Appointments', 'digent-appointments' ); ?></h3>
					</div>
					<button type="button" class="close dashicons dashicons-no dgap-fd-stop-deactivation" aria-label="<?php esc_attr_e( 'Close', 'digent-appointments' ); ?>">
						<span class="screen-reader-text"><?php esc_html_e( 'Close', 'digent-appointments' ); ?></span>
					</button>
				</div>
				<form action="" method="post">
					<div class="dgap-dp-body">
						<p class="dgap-dp-prompt"><strong><?php esc_html_e( 'Help us improve — why are you deactivating the plugin?', 'digent-appointments' ); ?></strong></p>
						<ul class="dgap-dp-reasons">
							<li>
								<input type="radio" id="dgap-reason1" name="dgap_disable_reason" value="temporary" />
								<label for="dgap-reason1">
									<span class="dgap-radio-dot"></span>
									<span class="dgap-radio-text"><?php esc_html_e( 'Temporary deactivation', 'digent-appointments' ); ?></span>
								</label>
							</li>
							<li>
								<input type="radio" id="dgap-reason2" name="dgap_disable_reason" value="stopped_using" />
								<label for="dgap-reason2">
									<span class="dgap-radio-dot"></span>
									<span class="dgap-radio-text"><?php esc_html_e( 'No longer need booking system', 'digent-appointments' ); ?></span>
								</label>
							</li>
							<li>
								<input type="radio" id="dgap-reason3" name="dgap_disable_reason" value="setup_confusion" />
								<label for="dgap-reason3">
									<span class="dgap-radio-dot"></span>
									<span class="dgap-radio-text"><?php esc_html_e( 'Confusing setup or UI', 'digent-appointments' ); ?></span>
								</label>
							</li>
							<li>
								<input type="radio" id="dgap-reason4" name="dgap_disable_reason" value="technical_difficulties" />
								<label for="dgap-reason4">
									<span class="dgap-radio-dot"></span>
									<span class="dgap-radio-text"><?php esc_html_e( 'Facing technical difficulties', 'digent-appointments' ); ?></span>
								</label>
							</li>
							<li>
								<input type="radio" id="dgap-reason5" name="dgap_disable_reason" value="missing_feature" />
								<label for="dgap-reason5">
									<span class="dgap-radio-dot"></span>
									<span class="dgap-radio-text"><?php esc_html_e( 'Missing a required feature', 'digent-appointments' ); ?></span>
								</label>
							</li>
							<li>
								<input type="radio" id="dgap-reason6" name="dgap_disable_reason" value="other_reason" />
								<label for="dgap-reason6">
									<span class="dgap-radio-dot"></span>
									<span class="dgap-radio-text"><?php esc_html_e( 'Other reason or feedback', 'digent-appointments' ); ?></span>
								</label>
							</li>
						</ul>

						<div class="dgap-reason-details">
							<textarea data-id="dgap-reason3" class="dgap-d-none" rows="3" name="dgap_setup_confusion_text" placeholder="<?php esc_attr_e( 'What part of the setup or interface felt confusing?', 'digent-appointments' ); ?>"></textarea>
							<textarea data-id="dgap-reason4" class="dgap-d-none" rows="3" name="dgap_technical_difficulties_text" placeholder="<?php esc_attr_e( 'Kindly provide details about the difficulties or error you encountered.', 'digent-appointments' ); ?>"></textarea>
							<textarea data-id="dgap-reason5" class="dgap-d-none" rows="3" name="dgap_missing_feature_text" placeholder="<?php esc_attr_e( 'Kindly describe the booking feature or integration you were looking for.', 'digent-appointments' ); ?>"></textarea>
							<textarea data-id="dgap-reason6" class="dgap-d-none" rows="3" name="dgap_other_reason_text" placeholder="<?php esc_attr_e( 'Kindly provide a brief explanation to help us improve.', 'digent-appointments' ); ?>"></textarea>
						</div>

						<p class="dgap-feedback-note">
							<strong><?php esc_html_e( 'Heads up: ', 'digent-appointments' ); ?></strong>
							<?php esc_html_e( 'Clicking "Submit & Deactivate" will email your feedback to the developer. No sensitive site data is collected. Click "Skip & Deactivate" to deactivate without sending feedback.', 'digent-appointments' ); ?>
						</p>
					</div>
					<hr/>
					<div class="dgap-dp-footer">
						<?php if ( ! empty( $email ) ) : ?>
							<input type="hidden" name="dgap_deactivated_from" value="<?php echo esc_attr( $email ); ?>" />
						<?php endif; ?>

						<input id="dgap-feedback-submit" class="button button-primary dgap-btn-submit" type="submit" name="dgap_disable_submit" value="<?php esc_attr_e( 'Submit & Deactivate', 'digent-appointments' ); ?>"/>
						<a href="#" class="button dgap-only-deactivate"><?php esc_html_e( 'Skip & Deactivate', 'digent-appointments' ); ?></a>
						<a href="#" class="button dgap-dt-de dgap-fd-stop-deactivation"><?php esc_html_e( "Don't Deactivate", 'digent-appointments' ); ?></a>
					</div>
				</form>
			</div>
		</div>
			<?php
		}
	}

	/**
	 * Enqueue feedback CSS and JS on plugins page.
	 */
	public static function enqueue_assets() {
		if ( is_admin() && self::is_plugins_page() ) {
			$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

			wp_enqueue_style(
				'dgap-feedback-css',
				DGAP_PLUGIN_DIR_URL . "assets/admin/css/dgap-feedback{$min}.css",
				[],
				DGAP_VERSION
			);

			wp_register_script(
				'dgap-feedback-js',
				DGAP_PLUGIN_DIR_URL . "assets/admin/js/dgap-feedback{$min}.js",
				[ 'jquery' ],
				DGAP_VERSION,
				true
			);

			wp_localize_script(
				'dgap-feedback-js',
				'dgap_feedback_local',
				[
					'ajax_url'          => admin_url( 'admin-ajax.php' ),
					'nonce'             => wp_create_nonce( 'dgap_feedback_nonce' ),
					'deactivating_text' => __( 'Deactivating...', 'digent-appointments' ),
				]
			);
			wp_enqueue_script( 'dgap-feedback-js' );
		}
	}

	/**
	 * Handle AJAX feedback submission.
	 */
	public static function handle_feedback_submission() {
		check_ajax_referer( 'dgap_feedback_nonce', '_dgap_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized user.', 'digent-appointments' ) ], 403 );
		}

		$form = [];
		if ( isset( $_POST['data'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Serialized form string parsed into array; each field sanitized below.
			parse_str( wp_unslash( $_POST['data'] ), $form );
		}

		$headers = [];
		$from    = isset( $form['dgap_deactivated_from'] ) ? sanitize_email( $form['dgap_deactivated_from'] ) : '';
		if ( ! empty( $from ) && is_email( $from ) ) {
			$headers[] = 'Reply-To: ' . $from;
		}

		$reason  = isset( $form['dgap_disable_reason'] ) ? sanitize_key( $form['dgap_disable_reason'] ) : '';
		$subject = 'No Reason Given';
		$details = '';

		switch ( $reason ) {
			case 'temporary':
				$subject = 'Temporary deactivation';
				$details = 'The deactivation is temporary.';
				break;
			case 'stopped_using':
				$subject = 'No longer need booking system';
				$details = "I don't need appointment booking functionality right now.";
				break;
			case 'setup_confusion':
				$subject = 'Confusing setup or UI';
				if ( ! empty( $form['dgap_setup_confusion_text'] ) ) {
					$details = sanitize_textarea_field( $form['dgap_setup_confusion_text'] );
				}
				break;
			case 'technical_difficulties':
				$subject = 'Facing technical difficulties';
				if ( ! empty( $form['dgap_technical_difficulties_text'] ) ) {
					$details = sanitize_textarea_field( $form['dgap_technical_difficulties_text'] );
				}
				break;
			case 'missing_feature':
				$subject = 'Missing a required feature';
				if ( ! empty( $form['dgap_missing_feature_text'] ) ) {
					$details = sanitize_textarea_field( $form['dgap_missing_feature_text'] );
				}
				break;
			case 'other_reason':
				$subject = 'Other reason or feedback';
				if ( ! empty( $form['dgap_other_reason_text'] ) ) {
					$details = sanitize_textarea_field( $form['dgap_other_reason_text'] );
				}
				break;
			default:
				$subject = 'No Reason Given';
				$details = 'No Reason Given';
				break;
		}

		$message  = "Digent Appointments Deactivation Feedback\n";
		$message .= "=========================================\n\n";
		$message .= 'Reason: ' . $subject . "\n";
		if ( '' !== $details ) {
			$message .= 'Details: ' . $details . "\n";
		}
		$message .= "\n--- Diagnostic Context ---\n";
		$message .= 'Site URL: ' . home_url() . "\n";
		$message .= 'Plugin Version: ' . DGAP_VERSION . "\n";
		$message .= 'WordPress Version: ' . get_bloginfo( 'version' ) . "\n";
		$message .= 'PHP Version: ' . PHP_VERSION . "\n";
		if ( ! empty( $from ) ) {
			$message .= 'Submitted By: ' . $from . "\n";
		}

		wp_mail( 'support@digentappointments.com', '[Digent Appointments Feedback] ' . $subject, $message, $headers );

		wp_send_json_success( [ 'sent' => true ] );
	}
}
