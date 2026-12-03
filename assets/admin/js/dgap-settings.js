jQuery(document).ready(function($){
	$('.dgap-accordion-title').on('click', function(e){
		if ($(e.target).closest('.dgap-switch').length) {
			return;
		}
		$(this).toggleClass('active');
		$(this).next('.dgap-accordion-content').slideToggle(200);
	});

	function dgapSyncPriceChildren() {
		const $toggle = $('input[type="checkbox"][name="dgap_general_settings[show_price]"]');
		if (!$toggle.length) return;
		const show = $toggle.is(':checked');
		$('.dgap-price-child-row').toggle(show);
	}

	dgapSyncPriceChildren();
	$(document).on('change', 'input[type="checkbox"][name="dgap_general_settings[show_price]"]', dgapSyncPriceChildren);

	function bindParentChildToggle(inputSelector, rowSelector) {
		function sync() {
			const $toggle = $(inputSelector);
			if (!$toggle.length) return;
			$(rowSelector).toggle($toggle.is(':checked'));
		}
		sync();
		$(document).on('change', inputSelector, sync);
	}

	bindParentChildToggle('input[type="checkbox"][name="dgap_advanced_settings[recaptcha_enabled]"]', '.dgap-recaptcha-sub-row');
	bindParentChildToggle('input[type="checkbox"][name="dgap_advanced_settings[gdpr_enabled]"]', '.dgap-gdpr-sub-row');
	bindParentChildToggle('input[type="checkbox"][name="dgap_email_notifications_settings[enable_notifications]"]', '.dgap-notifications-sub-row');

	// Reminder custom timing toggle
	$('#dgap_reminder_hours_before').on('change', function () {
		$('#dgap-reminder-custom-wrap').toggleClass('is-visible', $(this).val() === 'custom');
	});

	// Send test email
	$('#dgap-send-test-email-btn').on('click', function () {
		const $btn = $(this);
		const $res = $('#dgap-test-email-result');
		const to   = ($('#dgap_test_email_to').val() || '').trim();
		const nonce = $btn.data('nonce') || '';

		$res.text('').removeClass('is-success is-error');
		if (!to) {
			$res.addClass('is-error').text($btn.data('msgInvalid') || 'Please enter a valid email address.');
			return;
		}

		$btn.prop('disabled', true);
		$.post(ajaxurl, {
			action: 'dgap_send_test_email',
			_dgap_nonce: nonce,
			to: to
		}, function (response) {
			$btn.prop('disabled', false);
			if (response && response.success) {
				$res.addClass('is-success').text(response.data);
			} else {
				$res.addClass('is-error').text((response && response.data) ? response.data : ($btn.data('msgFail') || 'Failed to send test email.'));
			}
		}).fail(function () {
			$btn.prop('disabled', false);
			$res.addClass('is-error').text($btn.data('msgReqFail') || 'Request failed.');
		});
	});

	// Copy notification tag chips
	$(document).off('click.dgapTagCopy').on('click.dgapTagCopy', '.dgap-copy-tag', function () {
		const $el = $(this);
		const tag = $el.data('tag');
		if (navigator.clipboard && tag) {
			navigator.clipboard.writeText(tag).then(function () {
				$el.addClass('is-copied');
				setTimeout(function () {
					$el.removeClass('is-copied');
				}, 700);
			});
		}
	});

	// Custom Frontend CSS CodeMirror
	const cssTextarea = document.getElementById('dgap_custom_frontend_css');
	if (cssTextarea && window.wp && wp.codeEditor) {
		let cmSettings = $(cssTextarea).data('cmSettings');
		if (typeof cmSettings === 'string') {
			try { cmSettings = JSON.parse(cmSettings); } catch (e) { cmSettings = null; }
		}
		if (cmSettings) {
			const editorInstance = wp.codeEditor.initialize(cssTextarea, cmSettings);
			const cm = editorInstance && editorInstance.codemirror ? editorInstance.codemirror : null;
			if (cm) {
				cm.on('change', function () {
					cm.save();
				});

				$(document).on('click', '.dgap-css-chip', function () {
					const snippet = $(this).data('snippet');
					const current = cm.getValue();
					const nextVal = current.trim() ? current.replace(/\s*$/, '\n\n') + snippet : snippet;
					cm.setValue(nextVal);
					cm.focus();
				});

				$('#dgap-css-clear-btn').on('click', function () {
					cm.setValue('');
					cm.save();
					cm.focus();
				});
			}
		}
	}

	// Tools reset confirm modal
	let pendingResetUrl = null;

	$(document).on('click', '.dgap-reset-confirm-trigger', function (e) {
		e.preventDefault();
		const $trigger = $(this);
		pendingResetUrl = $trigger.attr('href');

		const $modal   = $('#dgap-confirm-modal');
		const $icon    = $('#dgap-confirm-icon');
		const $proceed = $('#dgap-confirm-proceed');

		$('#dgap-confirm-error').hide().text('');
		$('#dgap-confirm-title').text($trigger.data('confirm-title') || 'Confirm Action');
		$('#dgap-confirm-message').text($trigger.data('confirm-message') || '');

		$icon.removeClass('is-emerald').addClass('is-danger');
		$icon.find('.dashicons')
			.removeClass('dashicons-yes-alt dashicons-trash')
			.addClass('dashicons-warning');

		$proceed.addClass('is-danger')
			.prop('disabled', false)
			.text($trigger.data('confirm-text') || 'Confirm & Proceed');

		$modal.fadeIn(140);
	});

	$(document).on('click', '#dgap-confirm-proceed', function () {
		if (!pendingResetUrl) return;
		const targetUrl = pendingResetUrl;
		pendingResetUrl = null;
		$(this).prop('disabled', true).text('Processing...');
		window.location.href = targetUrl;
	});

	$(document).on('click', '#dgap-confirm-cancel', function () {
		pendingResetUrl = null;
	});

	$(document).on('click', '#dgap-confirm-modal', function (e) {
		if (e.target === this) {
			pendingResetUrl = null;
		}
	});

	$(document).on('keydown', function (e) {
		if (e.key === 'Escape') {
			pendingResetUrl = null;
		}
	});

	// Support ticket submission
	$(document).on('click', '#dgap-submit-ticket-btn', function () {
		const $btn = $(this);
		const $msg = $('#dgap-ticket-message');
		const subject = ($('#dgap_ticket_subject').val() || '').trim();
		const email   = ($('#dgap_ticket_email').val() || '').trim();
		const desc    = ($('#dgap_detailed_description').val() || '').trim();

		$msg.hide().removeClass('is-success is-error').text('');

		if (!subject || !email || !desc) {
			$msg.addClass('is-error').text('All fields are required.').show();
			return;
		}

		$btn.prop('disabled', true);
		$btn.find('.dgap-btn-text').text('Sending...');

		$.post(dgap_admin.ajax_url, {
			action: 'dgap_submit_support_ticket',
			_dgap_nonce: dgap_admin.nonce,
			ticket_subject: subject,
			ticket_email: email,
			detailed_description: desc
		}, function (res) {
			if (res && res.success) {
				$msg.addClass('is-success').text(res.data || 'Your support ticket has been submitted successfully.').show();
				$('#dgap_ticket_subject').val('');
				$('#dgap_detailed_description').val('');
			} else {
				const err = (res && res.data && res.data.message) ? res.data.message : (res && res.data ? res.data : 'Something went wrong. Please try again.');
				$msg.addClass('is-error').text(err).show();
			}
		}).fail(function () {
			$msg.addClass('is-error').text('Request failed. Please try again.').show();
		}).always(function () {
			$btn.prop('disabled', false);
			$btn.find('.dgap-btn-text').text('Submit Ticket');
		});
	});
});