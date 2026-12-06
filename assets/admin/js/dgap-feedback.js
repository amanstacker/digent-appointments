jQuery(document).ready(function ($) {
    /**
     * DIGENT APPOINTMENTS - DEACTIVATION FEEDBACK FORM
     */
    var $deactivateLink = $('#the-list').find(
        'tr[data-slug="digent-appointments"] .deactivate a, tr[data-plugin="digent-appointments/digent-appointments.php"] .deactivate a, #deactivate-digent-appointments'
    );
    var deactivateUrl = $deactivateLink.attr('href');

    if (!$deactivateLink.length || !deactivateUrl) {
        return;
    }

    $deactivateLink.on('click', function (e) {
        e.preventDefault();

        // Check if user already skipped or submitted within last 30 days.
        if (getCookie('dgap_keep_hidden_feedback_popup') === undefined) {
            $('#dgap-feedback-overlay').fadeIn(150);
        } else {
            window.location.href = deactivateUrl;
        }
    });

    // Toggle detail textareas on reason change.
    $('input[name="dgap_disable_reason"]').on('change', function () {
        var selectedId = $(this).attr('id');
        $('.dgap-reason-details textarea').addClass('dgap-d-none');
        $('.dgap-reason-details textarea[data-id="' + selectedId + '"]')
            .removeClass('dgap-d-none')
            .trigger('focus');
    });

    // Submit feedback & deactivate.
    $('#dgap-feedback-content form').on('submit', function (e) {
        e.preventDefault();

        var $submitBtn = $('#dgap-feedback-submit');
        $submitBtn.prop('disabled', true).val(dgap_feedback_local.deactivating_text || 'Deactivating...');

        setFeedbackCookie();

        $.post(dgap_feedback_local.ajax_url, {
            action: 'dgap_send_feedback',
            _dgap_nonce: dgap_feedback_local.nonce,
            data: $(this).serialize()
        })
        .always(function () {
            $('#dgap-feedback-overlay').remove();
            window.location.href = deactivateUrl;
        });
    });

    // Skip feedback & deactivate directly.
    $('#dgap-feedback-content .dgap-only-deactivate').on('click', function (e) {
        e.preventDefault();
        setFeedbackCookie();
        $('#dgap-feedback-overlay').remove();
        window.location.href = deactivateUrl;
    });

    // Cancel / Stop deactivation.
    $('.dgap-fd-stop-deactivation').on('click', function (e) {
        e.preventDefault();
        $('#dgap-feedback-content form')[0].reset();
        $('.dgap-reason-details textarea').addClass('dgap-d-none');
        $('#dgap-feedback-overlay').fadeOut(150);
    });

    // Close on Escape key.
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#dgap-feedback-overlay').is(':visible')) {
            $('.dgap-fd-stop-deactivation').trigger('click');
        }
    });

    function getCookie(name) {
        var cookies = document.cookie.split(';');
        for (var i = 0; i < cookies.length; i++) {
            var eqIdx = cookies[i].indexOf('=');
            if (eqIdx === -1) {
                continue;
            }
            var key = cookies[i].substr(0, eqIdx).trim();
            var val = cookies[i].substr(eqIdx + 1);
            if (key === name) {
                return decodeURIComponent(val);
            }
        }
        return undefined;
    }

    function setFeedbackCookie() {
        var exdate = new Date();
        exdate.setSeconds(exdate.getSeconds() + 2592000); // 30 days.
        document.cookie = 'dgap_keep_hidden_feedback_popup=1; expires=' + exdate.toUTCString() + '; path=/; SameSite=Lax';
    }
});
