/**
 * dgap-forms.js
 * Shared — runs on both admin preview and frontend
 */
jQuery(function ($) {

    /* ================================================
        CONTEXT DETECTION
    ================================================ */
    const isAdmin    = typeof dgap_booking_form !== 'undefined';
    const isFrontend = typeof dgap_frontend     !== 'undefined';

    if ( !isAdmin && !isFrontend ) return;

    /* ================================================
        AJAX CONFIG
    ================================================ */
    function getAjax() {
        if ( isFrontend ) {
            return {
                url:   dgap_frontend.ajax_url,
                nonce: dgap_frontend._dgap_frontend_nonce
            };
        }
        return {
            url:   dgap_booking_form.ajax_url,
            nonce: dgap_booking_form._dgap_frontend_nonce
        };
    }

    /* ================================================
        WRAP — scoped DOM root
        Admin  → #dgap-live-preview
        Frontend → .dgap-form-wrap
    ================================================ */
    function getWrap() {
        return isFrontend
            ? $('.dgap-form-wrap')
            : $('#dgap-live-preview');
    }

    /* ================================================
        STATE
    ================================================ */
    let currentMonth      = new Date();
    currentMonth.setDate(1);

    let wizardStep        = 1;
    const totalSteps      = 4;
    let selectedDate      = '';
    let selectedSlotStart = '';
    let selectedSlotEnd   = '';

    /* ================================================
        LABELS
        Admin  → reads from builder input fields
        Frontend → reads from digent_form_data
    ================================================ */
    function getLabels() {
        if ( isFrontend && window.dgap_form_data ) {
            return window.dgap_form_data.labels || {};
        }
        return {
            location:            $('input[name="settings[labels][location]"]').val() || '',
            service:             $('input[name="settings[labels][service]"]').val()  || '',
            worker:              $('input[name="settings[labels][worker]"]').val()   || '',
            section_appointment: $('input[name="settings[labels][section_appointment]"]').val() || '',
            section_datetime:    $('input[name="settings[labels][section_datetime]"]').val()    || '',
            section_personal:          $('input[name="settings[labels][section_personal]"]').val()    || '',
            section_summary:           $('input[name="settings[labels][section_summary]"]').val()     || '',
            submit_button:             $('input[name="settings[labels][submit_button]"]').val()       || '',
            start_over_button:         $('input[name="settings[labels][start_over_button]"]').val()   || '',
            confirm_pending_title:     $('[name="settings[labels][confirm_pending_title]"]').val()    || '',
            confirm_pending_message:   $('[name="settings[labels][confirm_pending_message]"]').val()  || '',
            confirm_confirmed_title:   $('[name="settings[labels][confirm_confirmed_title]"]').val()  || '',
            confirm_confirmed_message: $('[name="settings[labels][confirm_confirmed_message]"]').val()|| ''
        };
    }

    function applyLabels( overrideLabels ) {
        const $wrap  = getWrap();
        const labels = overrideLabels || getLabels();

        if ( labels.location ) {
            $wrap.find('[data-label="location"]').text( labels.location );
            $wrap.find('#dgap-location option[data-placeholder="1"]')
                 .text( '-- Select ' + labels.location + ' --' );
        }
        if ( labels.service ) {
            $wrap.find('[data-label="service"]').text( labels.service );
            $wrap.find('#dgap-service option[data-placeholder="1"]')
                 .text( '-- Select ' + labels.service + ' --' );
        }
        if ( labels.worker ) {
            $wrap.find('[data-label="worker"]').text( labels.worker );
            $wrap.find('#dgap-worker option[data-placeholder="1"]')
                 .text( '-- Select ' + labels.worker + ' --' );
        }
        $wrap.find('[data-label="section_appointment"]').text( labels.section_appointment || 'Choose Appointment' );
        $wrap.find('[data-label="section_datetime"]').text( labels.section_datetime || 'Select Date & Time' );
        $wrap.find('[data-label="section_personal"]').text( labels.section_personal || 'Personal Information' );
        $wrap.find('[data-label="section_summary"]').text( labels.section_summary || 'Booking Overview' );
        $wrap.find('[data-label="submit_button"]').text( labels.submit_button || 'Submit' );
    }

    /* ================================================
        CUSTOM FIELDS
    ================================================ */
    function getCustomFields() {
        if ( isFrontend && window.dgap_form_data ) {
            return window.dgap_form_data.custom_fields || [];
        }
        // Admin passes fields via window.dgapAdminFields set by admin JS
        return window.dgapAdminFields || [];
    }

    function renderPersonalInfoFields( overrideFields ) {
        const $container = getWrap().find('.dgap-personal-info');
        if ( !$container.length ) return;

        const fields = overrideFields || getCustomFields();

        // Save existing values
        const savedValues = {};
        $container.find('input, textarea').each(function () {
            const name = $(this).attr('name');
            if ( name ) {
                savedValues[name] = $(this).is(':checkbox') ? $(this).is(':checked') : $(this).val();
            }
        });

        $container.html('');

        fields.forEach(function (field) {

            if ( !field.label ) return;

            let inputHtml = '';
            switch ( field.type ) {
                case 'text': {
                    const maxLen = field.name === '_dgap_form_name' ? 100 : 255;
                    inputHtml = `<input type="text" name="${field.name}" class="dgap-custom-field" maxlength="${maxLen}" ${field.required ? 'required' : ''}>`;
                    break;
                }
                case 'email':
                    inputHtml = `<input type="email" name="${field.name}" class="dgap-custom-field" maxlength="190" ${field.required ? 'required' : ''}>`;
                    break;
                case 'phone':
                    inputHtml = `
                        <div class="dgap-phone-wrap" style="display:flex;gap:8px;align-items:center;width:100%;">
                            <input type="text" name="phone_dial_code" class="dgap-phone-dial-code" placeholder="+1" maxlength="5" inputmode="tel" pattern="^\\+?[0-9]{1,4}$" style="width:78px;flex:0 0 78px;" ${field.required ? 'required' : ''}>
                            <input type="tel" name="${field.name}" class="dgap-custom-field dgap-phone-number" placeholder="Phone number" maxlength="18" inputmode="tel" style="flex:1;min-width:0;" ${field.required ? 'required' : ''}>
                        </div>
                    `;
                    break;
                case 'textarea':
                    inputHtml = `<textarea name="${field.name}" class="dgap-custom-field" rows="3" maxlength="1000" ${field.required ? 'required' : ''}></textarea>`;
                    break;
            }

            $container.append(`
                <div class="dgap-field-vertical">
                    <label>
                        ${field.label}${field.required ? ' <span class="dgap-required">*</span>' : ''}
                    </label>
                    ${inputHtml}
                </div>
            `);
        });

        const recapCfg = isFrontend && window.dgap_form_data && window.dgap_form_data.recaptcha;
        if ( recapCfg && recapCfg.enabled && recapCfg.version === 'v2' && recapCfg.site_key && window.grecaptcha && typeof window.grecaptcha.render === 'function' ) {
            try {
                const box = document.getElementById('dgap-g-recaptcha-box');
                if ( box && !box.hasChildNodes() ) {
                    window.dgap_recaptcha_widget_id = window.grecaptcha.render(box, { sitekey: recapCfg.site_key });
                }
            } catch (e) {}
        }

        // Restore values
        Object.keys(savedValues).forEach(function (name) {
            const $el = $container.find(`[name="${name}"]`);
            if ( $el.is(':checkbox') ) {
                $el.prop('checked', Boolean(savedValues[name]));
            } else {
                $el.val(savedValues[name]);
            }
        });

        syncSummaryCustomerDetails(getWrap());
    }
    window.dgapRenderPersonalInfoFields = renderPersonalInfoFields;

    /* ================================================
        CALENDAR
    ================================================ */
    function renderCalendar() {
        const year        = currentMonth.getFullYear();
        const month       = currentMonth.getMonth();
        const firstDay    = new Date(year, month, 1);
        const startDay    = (firstDay.getDay() + 6) % 7;
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        getWrap().find('.dgap-month-label').text(
            firstDay.toLocaleString('default', { month: 'long', year: 'numeric' })
        );

        let html = '';
        for (let i = 0; i < startDay; i++) {
            html += '<div class="dgap-day empty"></div>';
        }
        for (let d = 1; d <= daysInMonth; d++) {
            const mm      = String(month + 1).padStart(2, '0');
            const dd      = String(d).padStart(2, '0');
            const dateStr = `${year}-${mm}-${dd}`;
            const isSel   = selectedDate && selectedDate === dateStr ? ' active' : '';
            html += `<div class="dgap-day${isSel}" data-date="${dateStr}">${d}</div>`;
        }

        const totalRendered = startDay + daysInMonth;
        const trailingEmpty = (7 - (totalRendered % 7)) % 7;
        for (let i = 0; i < trailingEmpty; i++) {
            html += '<div class="dgap-day empty"></div>';
        }

        getWrap().find('.dgap-calendar-days').html(html);
    }

    function disableCalendar() {
        getWrap().find('.dgap-calendar').addClass('disabled');
        getWrap().find('.dgap-day:not(.empty)').removeClass('active disabled');
        getWrap().find('.dgap-slots, .dgap-inline-slots-container').empty();
        selectedDate = '';
        selectedSlotStart = '';
        selectedSlotEnd = '';
        updateSummary();
    }

    function refreshCalendarAvailability() {
        const $wrap       = getWrap();
        const location_id = $wrap.find('#dgap-location').val();
        const service_id  = $wrap.find('#dgap-service').val();
        const worker_id    = $wrap.find('#dgap-worker').val();
        if (!location_id || !service_id || !worker_id) return;

        const ajax  = getAjax();
        const year  = currentMonth.getFullYear();
        const month = currentMonth.getMonth() + 1;

        $.post(ajax.url, {
            action:      'dgap_front_get_available_dates',
            location_id: location_id,
            service_id:  service_id,
            worker_id:    worker_id,
            year:        year,
            month:       month,
            _dgap_nonce: ajax.nonce
        }, function (res) {
            if (!res.success || !Array.isArray(res.data)) return;
            const availSet = new Set(res.data);
            getWrap().find('.dgap-calendar .dgap-day:not(.empty)').each(function () {
                const d = $(this).data('date');
                const isAvail = availSet.has(d);
                $(this).toggleClass('disabled', !isAvail);
                if (!isAvail) {
                    $(this).removeClass('active');
                }
            });

            if (selectedDate) {
                const $selDay = getWrap().find('.dgap-calendar .dgap-day[data-date="' + selectedDate + '"]:not(.disabled)');
                const hasSlotsShown = getWrap().find('.dgap-inline-slots-container .dgap-slot, .dgap-slots .dgap-slot').length > 0;
                if ($selDay.length && !hasSlotsShown) {
                    $selDay.trigger('click');
                }
            }
        });
    }

    function enableCalendar() {
        getWrap().find('.dgap-calendar').removeClass('disabled');
        refreshCalendarAvailability();
        updateSummary();
    }

    function isWizard() {
        return getWrap().find('.dgap-wizard-wrap').length > 0;
    }

    /* ================================================
        MONTH NAVIGATION
    ================================================ */
    function handleMonthChange(delta) {
        currentMonth.setMonth(currentMonth.getMonth() + delta);
        renderCalendar();
        if (!selectedDate || !getWrap().find('.dgap-calendar .dgap-day[data-date="' + selectedDate + '"]').length) {
            getWrap().find('.dgap-slots, .dgap-inline-slots-container').empty();
        }
        if (!getWrap().find('.dgap-calendar').hasClass('disabled')) {
            refreshCalendarAvailability();
        }
    }

    $(document).on('click', '.dgap-prev-month', function () {
        handleMonthChange(-1);
    });

    $(document).on('click', '.dgap-next-month', function () {
        handleMonthChange(1);
    });

    /* ================================================
        LOCATION → SERVICES
    ================================================ */
    $(document).on('change', '#dgap-location', function () {

        const location_id = $(this).val();
        const labels      = getLabels();
        const ajax        = getAjax();
        const sLabel      = labels.service || 'Service';
        const wLabel      = labels.worker  || 'Worker';

        $('#dgap-service')
            .prop('disabled', !location_id)
            .html(`<option value="" data-placeholder="1">-- Select ${sLabel} --</option>`);

        $('#dgap-worker')
            .prop('disabled', true)
            .html(`<option value="" data-placeholder="1">-- Select ${wLabel} --</option>`);

        disableCalendar();

        if (!location_id) return;

        $.post(ajax.url, {
            action:           'dgap_front_get_services',
            location_id:      location_id,
            _dgap_nonce: ajax.nonce
        }, function (res) {
            if (res.success) {
                const cfg                 = isFrontend ? dgap_frontend : dgap_booking_form;
                const sp                  = cfg.show_price;
                const spdd                = cfg.show_price_in_dropdown;
                const sd                  = cfg.show_decimals;
                const showPrice           = !(sp === false || sp === 0 || sp === '0' || sp === '' || sp === null || sp === undefined);
                const showPriceInDropdown = showPrice && !(spdd === false || spdd === 0 || spdd === '0' || spdd === '' || spdd === null || spdd === undefined);
                const showDecimals        = !(sd === false || sd === 0 || sd === '0' || sd === '' || sd === null || sd === undefined);
                const sym                 = cfg.currency_symbol || '$';

                $('#dgap-service').prop('disabled', false);
                $.each(res.data, function (_, srv) {
                    const num      = parseFloat(srv.price || 0);
                    const dec      = (!showDecimals && Math.floor(num) === num) ? 0 : 2;
                    const priceStr = showPrice ? (sym + num.toFixed(dec)) : '';
                    const label    = showPriceInDropdown ? `${srv.name} - ${priceStr}` : srv.name;

                    $('#dgap-service').append(
                        `<option value="${srv.id}" data-price="${priceStr}">${label}</option>`
                    );
                });
                // $('#dgap-service').prop('disabled', false);
            }
        });
    });

    function getSelectionMode() {
        return getWrap().find('.dgap-preview-wrap').attr('data-selection-mode') || 'location_service_worker';
    }

    /* ================================================
        SERVICE → Worker (or auto-resolve in hidden modes)
    ================================================ */
    $(document).on('change', '#dgap-service', function () {

        const mode        = getSelectionMode();
        const location_id = $('#dgap-location').val();
        const service_id  = $(this).val();
        const labels      = getLabels();
        const ajax        = getAjax();
        const wLabel      = labels.worker || 'Worker';

        $('#dgap-worker')
            .prop('disabled', true)
            .html(`<option value="" data-placeholder="1">-- Select ${wLabel} --</option>`);

        disableCalendar();

        if (mode === 'service_only') {
            $('#dgap-location').val('');
            if (!service_id) return;

            $.post(ajax.url, {
                action:      'dgap_front_resolve_service',
                service_id:  service_id,
                _dgap_nonce: ajax.nonce
            }, function (res) {
                if (res.success && res.data && res.data.location_id && res.data.worker_id) {
                    const locId   = String(res.data.location_id);
                    const workerId = String(res.data.worker_id);

                    if (!$('#dgap-location option[value="' + locId + '"]').length) {
                        $('#dgap-location').append(`<option value="${locId}">${res.data.location_name || ''}</option>`);
                    }
                    $('#dgap-location').val(locId);

                    $('#dgap-worker')
                        .html(`<option value="${workerId}">${res.data.worker_name || ''}</option>`)
                        .val(workerId)
                        .prop('disabled', false);

                    enableCalendar();
                }
            });
            return;
        }

        if (!location_id || !service_id) return;

        $.post(ajax.url, {
            action:           'dgap_front_get_workers',
            location_id:      location_id,
            service_id:       service_id,
            _dgap_nonce: ajax.nonce
        }, function (res) {
            if (res.success) {
                $.each(res.data, function (_, worker) {
                    let fullName = worker.full_name || '';
                    $('#dgap-worker').append(
                        `<option value="${worker.id}">${fullName}</option>`
                    );
                });
                $('#dgap-worker').prop('disabled', false);

                if (mode === 'location_service' && res.data.length) {
                    $('#dgap-worker').val(String(res.data[0].id));
                    enableCalendar();
                }
            }
        });
    });

    /* ================================================
        Worker → ENABLE CALENDAR
    ================================================ */
    $(document).on('change', '#dgap-worker', function () {
        const location_id = $('#dgap-location').val();
        const service_id  = $('#dgap-service').val();
        const worker_id    = $(this).val();

        if (location_id && service_id && worker_id) {
            enableCalendar();
        } else {
            disableCalendar();
        }
    });

    /* ================================================
        DATE CLICK → LOAD SLOTS
    ================================================ */
    $(document).on('click', '.dgap-calendar:not(.disabled) .dgap-day:not(.empty):not(.disabled)', function () {

        const date        = $(this).data('date');
        const location_id = $('#dgap-location').val();
        const service_id  = $('#dgap-service').val();
        const worker_id    = $('#dgap-worker').val();
        const ajax        = getAjax();
        const $calendar   = $(this).closest('.dgap-calendar');
        const isInline    = $calendar.attr('data-slot-position') === 'inside' || $calendar.hasClass('dgap-calendar-style-inline');

        const isSameDate = (selectedDate === date);
        selectedDate = date;
        if (!isSameDate) {
            selectedSlotStart = '';
            selectedSlotEnd = '';
        }
        updateSummary();

        getWrap().find('.dgap-day').removeClass('active');
        $(this).addClass('active');

        // Remove any existing inline slot containers
        getWrap().find('.dgap-inline-slots-container').remove();

        if (isInline) {
            const $days = $calendar.find('.dgap-calendar-days .dgap-day');
            const clickedIdx = $days.index(this);
            const row = Math.floor(clickedIdx / 7);
            const endOfRowIdx = Math.min($days.length - 1, (row * 7) + 6);
            $days.eq(endOfRowIdx).after('<div class="dgap-inline-slots-container"><p>Loading slots...</p></div>');
            getWrap().find('.dgap-slots').empty();
        } else {
            getWrap().find('.dgap-slots').html('<p>Loading slots...</p>');
        }

        if (!location_id || !service_id || !worker_id) return;

        $.post(ajax.url, {
            action:           'dgap_front_get_slots',
            location_id:      location_id,
            service_id:       service_id,
            worker_id:         worker_id,
            date:             date,
            _dgap_nonce: ajax.nonce
        }, function (res) {

            const firstLabel    = res.success && res.data.length ? String(res.data[0].label || '') : '';
            const hasRangeLabel = firstLabel.indexOf(' - ') !== -1;
            const hasAmPm       = /\b(AM|PM)\b/i.test(firstLabel);
            const rangeClass    = hasRangeLabel
                ? (hasAmPm ? ' dgap-slots-range dgap-slots-range-ampm' : ' dgap-slots-range')
                : '';

            if (isInline) {
                let html = '<p class="dgap-inline-title">Available Time Slots</p>';
                html += `<div class="dgap-inline-slots-grid${rangeClass}">`;
                if (res.success && res.data.length) {
                    $.each(res.data, function (_, slot) {
                        const isDis = !!slot.disabled;
                        html += `
                            <button type="button" class="dgap-slot${isDis ? ' is-disabled' : ''}"
                                data-start="${slot.start}"
                                data-end="${slot.end}"
                                ${isDis ? 'disabled aria-disabled="true"' : ''}>
                                ${slot.label}
                            </button>`;
                    });
                } else {
                    html += '<p class="dgap-no-slots">No slots available</p>';
                }
                html += '</div>';
                getWrap().find('.dgap-inline-slots-container').html(html);
            } else {
                let html = `<div class="dgap-slots-row${rangeClass}">`;
                if (res.success && res.data.length) {
                    $.each(res.data, function (_, slot) {
                        const isDis = !!slot.disabled;
                        html += `
                            <button type="button" class="dgap-slot${isDis ? ' is-disabled' : ''}"
                                data-start="${slot.start}"
                                data-end="${slot.end}"
                                ${isDis ? 'disabled aria-disabled="true"' : ''}>
                                ${slot.label}
                            </button>`;
                    });
                } else {
                    html += '<p class="dgap-no-slots">No slots available</p>';
                }
                html += '</div>';
                getWrap().find('.dgap-slots').html(html);
            }
        });
    });

    /* ================================================
        SLOT SELECTION
    ================================================ */
    function timeToMinutes(time) {
        const parts = time.split(':');
        return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10);
    }

    $(document).on('click', '.dgap-slot', function () {
        if ($(this).is(':disabled') || $(this).hasClass('is-disabled')) {
            return;
        }

        getWrap().find('.dgap-slot').removeClass('active selected');

        const $clicked = $(this);
        $clicked.addClass('active selected');

        selectedSlotStart = $clicked.data('start');
        selectedSlotEnd   = $clicked.data('end');

        updateSummary();
        getWrap().find('.dgap-summary').removeClass('disabled');
    });

    /* ================================================
        SUMMARY
    ================================================ */
    function syncSummaryCustomerDetails($root) {
        const $wrap = ($root && $root.length) ? $root : getWrap();
        if (!$wrap.length) return;

        const name = ($wrap.find('[name="_dgap_form_name"], [name="full_name"]').first().val() || '').trim();
        const email = ($wrap.find('[name="_dgap_form_email"], [name="email"]').first().val() || '').trim();
        const dial = ($wrap.find('[name="phone_dial_code"]').first().val() || '').trim();
        const phone = ($wrap.find('[name="_dgap_form_phone"], [name="phone"]').first().val() || '').trim();
        const fullPhone = [dial, phone].filter(Boolean).join(' ');
        const notes = ($wrap.find('[name="_dgap_form_description"], [name="notes"]').first().val() || '').trim();

        $wrap.find('#dgap-form-render-customer-name').text(name || '—');
        $wrap.find('#dgap-form-render-customer-email').text(email || '—');
        $wrap.find('#dgap-form-render-customer-phone').text(fullPhone || '—');
        $wrap.find('#dgap-form-render-customer-notes').text(notes || '—');

        const $summaryWrapper = $wrap.find('.dgap-summary-wrapper');
        if ($summaryWrapper.length) {
            $summaryWrapper.find('.dgap-summary-custom-item').remove();
            if ($wrap.find('.dgap-summary').attr('data-hide-summary-custom') === '1') {
                return;
            }
            $wrap.find('.dgap-personal-info .dgap-custom-field').each(function () {
                const fieldName = $(this).attr('name') || '';
                if (fieldName === '_dgap_form_name' || fieldName === '_dgap_form_email' || fieldName === '_dgap_form_phone' || fieldName === '_dgap_form_description' || fieldName === 'notes') {
                    return;
                }
                const val = ($(this).val() || '').trim();
                const rawLabel = $(this).closest('.dgap-field-vertical').find('label').first().text().replace(/\*/g, '').trim();
                if (!rawLabel) return;

                const $row = $('<div class="dgap-summary-item dgap-summary-custom-item"></div>');
                $row.append($('<label></label>').text(rawLabel + ':'));
                $row.append($('<span class="dgap-value"></span>').text(val || '—'));
                $summaryWrapper.append($row);
            });
        }
    }
    window.dgapSyncSummaryCustomerDetails = syncSummaryCustomerDetails;

    $(document).on('input change', '.dgap-personal-info input, .dgap-personal-info textarea', function () {
        syncSummaryCustomerDetails($(this).closest('.dgap-form-wrap, #dgap-live-preview'));
    });

    function formatDateHuman(ymd) {
        if (!ymd) return '';
        const parts = String(ymd).split('-');
        if (parts.length !== 3) return ymd;
        const dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        if (isNaN(dt.getTime())) return ymd;
        return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function formatTimeHuman(hhmm) {
        if (!hhmm) return '';
        const parts = String(hhmm).split(':');
        if (parts.length < 2) return hhmm;
        let h = parseInt(parts[0], 10);
        const m = parts[1];
        const is12 = String((typeof dgap_frontend !== 'undefined' && dgap_frontend.time_format) || '24') === '12';
        if (!is12) {
            return String(h).padStart(2, '0') + ':' + m;
        }
        const ap = h >= 12 ? 'PM' : 'AM';
        h = h % 12;
        if (h === 0) h = 12;
        return h + ':' + m + ' ' + ap;
    }

    function updateSummary() {
        const $wrap     = getWrap();
        const $locOpt   = $wrap.find('#dgap-location option:selected');
        const $srvOpt   = $wrap.find('#dgap-service option:selected');
        const $stfOpt   = $wrap.find('#dgap-worker option:selected');

        const optText = function ($opt) {
            return ($opt.length && $opt.val() && !$opt.data('placeholder')) ? $opt.text().trim() : '';
        };

        const location  = optText($locOpt);
        const service   = optText($srvOpt);
        const worker    = optText($stfOpt);
        const price     = service ? ($srvOpt.data('price') || (service.indexOf(' - ') !== -1 ? service.split(' - ').pop() : '')) : '';
        const dateHuman = formatDateHuman(selectedDate);
        const timeRange = selectedSlotStart
            ? `${formatTimeHuman(selectedSlotStart)}${selectedSlotEnd ? ' – ' + formatTimeHuman(selectedSlotEnd) : ''}`
            : '';
        const dateTime  = [dateHuman, timeRange].filter(Boolean).join(' · ');

        $wrap.find('#dgap-form-render-loc').text(location || '—');
        $wrap.find('#dgap-form-render-service').text(service || '—');
        $wrap.find('#dgap-form-render-worker').text(worker || '—');
        $wrap.find('#dgap-form-render-price').text(price || '—');
        $wrap.find('#dgap-form-render-date').text(dateTime || '—');
        syncSummaryCustomerDetails($wrap);

        if (location || service || worker || dateTime) {
            $wrap.find('.dgap-summary').removeClass('disabled');
        }
    }

    /* ================================================
        WIZARD STEP NAVIGATION
        Uses dgap-* classes — matches all wizard templates
    ================================================ */
    function getTotalSteps($wizard) {
        const $w = ($wizard && $wizard.length) ? $wizard : getWrap().find('.dgap-wizard-wrap');
        return $w.find('.dgap-wizard-step').length || 4;
    }

    function goToStep(step) {

        wizardStep       = step;
        const $wrap      = getWrap();
        const $wizard    = $wrap.find('.dgap-wizard-wrap');

        if (!$wizard.length) return;

        const total = getTotalSteps($wizard);

        // Show correct step
        $wizard.find('.dgap-wizard-step').removeClass('active');
        $wizard.find(`.dgap-wizard-step[data-step="${step}"]`).addClass('active');

        // Update all indicator types
        updateStepIndicators($wizard, step);

        // Progress bar
        const pct = total > 1 ? ((step - 1) / (total - 1)) * 100 : 100;
        $wizard.find('.dgap-wizard-bar-fill').css('width', pct + '%');
        $wizard.find('.dgap-wizard-steps').css('--progress-width', pct + '%');

        // Nav buttons
        $wizard.find('.dgap-wizard-prev').toggle(step > 1);
        $wizard.find('.dgap-wizard-next').toggle(step < total);
        $wizard.find('.dgap-wizard-submit').toggle(step === total);

        // Step-specific actions
        if (step === 2) {
            renderCalendar();
            if (!$wrap.find('.dgap-calendar').hasClass('disabled')) {
                refreshCalendarAvailability();
            }
        }
        if (step === 3) renderPersonalInfoFields();
        if (step === 4) updateSummary();

        // Scroll to top on frontend
        if (isFrontend) {
            $('html, body').animate({
                scrollTop: $('.dgap-form-wrap').offset().top - 80
            }, 300);
        }
    }

    function updateStepIndicators($wizard, step) {

        function updateSet(selector) {
            $wizard.find(selector).removeClass('active completed').each(function () {
                const s = parseInt($(this).data('step'));
                if (s < step)        $(this).addClass('completed');
                else if (s === step) $(this).addClass('active');
            });
        }

        updateSet('.dgap-step-dot');       // wizard 1 & 2
        updateSet('.dgap-tab');            // wizard 3
        updateSet('.dgap-vertical-step'); // wizard 4
        updateSet('.dgap-boxed-step');    // wizard 5
    }

    // Next
    $(document).on('click', '.dgap-wizard-next', function () {
        const total = getTotalSteps();
        if (wizardStep < total) goToStep(wizardStep + 1);
    });

    // Back
    $(document).on('click', '.dgap-wizard-prev', function () {
        if (wizardStep > 1) goToStep(wizardStep - 1);
    });

    // Step indicators click
    $(document).on('click',
        '.dgap-step-dot, .dgap-tab, .dgap-vertical-step, .dgap-boxed-step',
        function () {
            const target = parseInt($(this).data('step'));
            if (target) goToStep(target);
        }
    );

    /* ================================================
        ADMIN PREVIEW SUBMIT (Simulated Confirmation)
    ================================================ */
    if (isAdmin) {
        function validatePreviewForm($wrap) {
            $wrap.find('.dgap-preview-inline-error').remove();
            $wrap.find('.dgap-error').removeClass('dgap-error');

            const mode       = getSelectionMode();
            const locationId = $wrap.find('#dgap-location').val();
            const serviceId  = $wrap.find('#dgap-service').val();
            const workerId    = $wrap.find('#dgap-worker').val();
            const missing    = [];

            if (mode === 'location_service_worker' && (!locationId || !serviceId || !workerId)) {
                missing.push('Please select location, service and worker.');
            } else if (mode === 'location_service' && (!locationId || !serviceId)) {
                missing.push('Please select location and service.');
            } else if (mode === 'service_only' && !serviceId) {
                missing.push('Please select a service.');
            }

            if (!selectedDate || !$wrap.find('.dgap-slot.active').length) {
                missing.push('Please select a date and time slot.');
            }

            let hasEmptyRequired = false;
            $wrap.find('.dgap-personal-info [required]').each(function () {
                if (!($(this).val() || '').trim()) {
                    $(this).addClass('dgap-error');
                    hasEmptyRequired = true;
                }
            });
            if (hasEmptyRequired) {
                missing.push('Please fill in all required personal information fields.');
            }

            $wrap.find('.dgap-personal-info .dgap-custom-field').each(function () {
                const $el   = $(this);
                const val   = ($el.val() || '').trim();
                const name  = $el.attr('name') || '';
                const type  = $el.attr('type') || ($el.is('textarea') ? 'textarea' : 'text');
                if (!val) return;

                if (/<[^>]*>/.test(val)) {
                    $el.addClass('dgap-error');
                    missing.push('Invalid HTML characters are not allowed.');
                    return false;
                }
                if (name === '_dgap_form_name' && (val.length < 2 || val.length > 100)) {
                    $el.addClass('dgap-error');
                    missing.push('Full Name must be between 2 and 100 characters.');
                    return false;
                }
                if (type === 'email' && (val.length > 190 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val))) {
                    $el.addClass('dgap-error');
                    missing.push('Please enter a valid email address.');
                    return false;
                }
                if ($el.hasClass('dgap-phone-number')) {
                    const $dial = $el.closest('.dgap-phone-wrap').find('.dgap-phone-dial-code');
                    const dial  = ($dial.val() || '').trim();
                    if (dial && !/^\+?[0-9]{1,4}$/.test(dial)) {
                        $dial.addClass('dgap-error');
                        missing.push('Please enter a valid dial code (e.g. +1).');
                        return false;
                    }
                    const digits = val.replace(/\D/g, '');
                    if (!/^[0-9\s\-()+]+$/.test(val) || digits.length < 7 || digits.length > 15) {
                        $el.addClass('dgap-error');
                        missing.push('Please enter a valid phone number (7 to 15 digits).');
                        return false;
                    }
                }
                if (type === 'text' && val.length > 255) {
                    $el.addClass('dgap-error');
                    missing.push('Text field must be 255 characters or less.');
                    return false;
                }
                if (type === 'textarea' && val.length > 1000) {
                    $el.addClass('dgap-error');
                    missing.push('Notes must be 1000 characters or less.');
                    return false;
                }
            });

            const $gdpr = $wrap.find('.dgap-gdpr-consent:visible');
            if ($gdpr.length && !$gdpr.is(':checked')) {
                missing.push('Please accept the privacy consent checkbox.');
            }

            return missing;
        }

        // Live input sanitization for preview phone & dial code + error clearing
        $(document).on('input', '#dgap-live-preview .dgap-phone-number', function () {
            const cleaned = $(this).val().replace(/[^0-9\s\-().]/g, '');
            if (cleaned !== $(this).val()) $(this).val(cleaned);
            $(this).removeClass('dgap-error');
        });
        $(document).on('input', '#dgap-live-preview .dgap-phone-dial-code', function () {
            const cleaned = $(this).val().replace(/[^0-9+]/g, '');
            if (cleaned !== $(this).val()) $(this).val(cleaned);
            $(this).removeClass('dgap-error');
        });
        $(document).on('input change', '#dgap-live-preview .dgap-custom-field, #dgap-live-preview .dgap-gdpr-consent', function () {
            $(this).removeClass('dgap-error');
            getWrap().find('.dgap-preview-inline-error').remove();
        });

        $(document).on('click', '#dgap-live-preview .dgap-btn-submit, #dgap-live-preview .dgap-wizard-submit', function (e) {
            e.preventDefault();
            e.stopPropagation();

            const $wrap   = getWrap();
            const $previewWrap = $wrap.find('.dgap-preview-wrap');
            const errors  = validatePreviewForm($wrap);

            if (errors.length) {
                const $err = $('<div class="dgap-preview-inline-error"></div>').text(errors[0]);
                const $target = isWizard()
                    ? $wrap.find('.dgap-wizard-nav')
                    : $wrap.find('.dgap-actions').last();
                $target.before($err);
                return;
            }

            const escHtml = function (str) {
                return $('<div>').text(str == null ? '' : String(str)).html();
            };

            const $locOpt      = $wrap.find('#dgap-location option:selected');
            const locationText = ($locOpt.length && $locOpt.val() && !$locOpt.data('placeholder')) ? $locOpt.text().trim() : '';
            const $srvOpt      = $wrap.find('#dgap-service option:selected');
            const serviceText  = ($srvOpt.length && $srvOpt.val() && !$srvOpt.data('placeholder')) ? $srvOpt.text().trim() : '';
            const priceText    = serviceText
                ? (String($srvOpt.data('price') || '').trim() || (serviceText.indexOf(' - ') !== -1 ? serviceText.split(' - ').pop().trim() : ''))
                : '';
            const $stfOpt      = $wrap.find('#dgap-worker option:selected');
            const workerText    = ($stfOpt.length && $stfOpt.val() && !$stfOpt.data('placeholder')) ? $stfOpt.text().trim() : '';

            const dateStr      = selectedDate ? formatDateHuman(selectedDate) : '';
            const timeStr      = selectedSlotStart
                ? (selectedSlotEnd ? `${formatTimeHuman(selectedSlotStart)} – ${formatTimeHuman(selectedSlotEnd)}` : formatTimeHuman(selectedSlotStart))
                : '';
            const dateTimeText = [dateStr, timeStr].filter(Boolean).join(' · ');

            const customerName  = ($wrap.find('[name="_dgap_form_name"], [name="full_name"]').first().val() || '').trim();
            const customerEmail = ($wrap.find('[name="_dgap_form_email"], [name="email"]').first().val() || '').trim();
            const dialCode      = ($wrap.find('[name="phone_dial_code"]').first().val() || '').trim();
            const phoneNum      = ($wrap.find('[name="_dgap_form_phone"], [name="phone"]').first().val() || '').trim();
            const customerPhone = [dialCode, phoneNum].filter(Boolean).join(' ');
            const customerNotes = ($wrap.find('[name="_dgap_form_description"], [name="notes"]').first().val() || '').trim();

            const statusCfg     = (typeof dgap_booking_form !== 'undefined' && dgap_booking_form)
                ? dgap_booking_form
                : ((typeof dgap_frontend !== 'undefined' && dgap_frontend) ? dgap_frontend : {});
            const previewLabels = getLabels();
            const defaultStatus = String(statusCfg.default_booking_status || 'pending').toLowerCase();
            const isPending     = defaultStatus === 'pending' || defaultStatus === 'reserved';
            const titleText     = isPending
                ? (previewLabels.confirm_pending_title || 'Booking Submitted!')
                : (previewLabels.confirm_confirmed_title || 'Booking Confirmed!');
            const subText       = isPending
                ? (previewLabels.confirm_pending_message || 'Your appointment request has been submitted and is awaiting approval. Once confirmed, you will be notified via your communication channel.')
                : (previewLabels.confirm_confirmed_message || 'Your appointment has been successfully booked.');
            const startOverText = previewLabels.start_over_button || 'Start Over';
            const statusLabel   = isPending ? 'Pending' : 'Confirmed';
            const statusClass   = isPending ? 'is-pending' : 'is-confirmed';

            const $summaryEl = $wrap.find('.dgap-summary').first();
            const showOverviewField = function (key) {
                if (!$summaryEl.length) return true;
                const $item = $summaryEl.find(`[data-summary-field="${key}"]`).first();
                if (!$item.length) return key !== 'price' ? true : false;
                return $item.css('display') !== 'none';
            };
            const showCustomOverview = !$summaryEl.length || $summaryEl.attr('data-hide-summary-custom') !== '1';

            const rows = [];
            if (locationText && showOverviewField('location'))        rows.push({ label: 'Location', value: locationText });
            if (serviceText && showOverviewField('service'))          rows.push({ label: 'Service', value: serviceText });
            if (workerText && showOverviewField('worker'))            rows.push({ label: 'Worker', value: workerText });
            if (priceText && showOverviewField('price'))              rows.push({ label: 'Price', value: priceText });
            if (dateTimeText && showOverviewField('date_time'))       rows.push({ label: 'Date & Time', value: dateTimeText });
            if (customerName && showOverviewField('customer_name'))   rows.push({ label: 'Name', value: customerName });
            if (customerEmail && showOverviewField('customer_email')) rows.push({ label: 'Email', value: customerEmail });
            if (customerPhone && showOverviewField('customer_phone')) rows.push({ label: 'Phone', value: customerPhone });
            if (customerNotes && showOverviewField('notes'))          rows.push({ label: 'Notes', value: customerNotes });

            if (showCustomOverview) {
                const defaultCustom = ['_dgap_form_name', '_dgap_form_email', '_dgap_form_phone', '_dgap_form_description'];
                $wrap.find('.dgap-personal-info').find('input, select, textarea').each(function () {
                    const name = $(this).attr('name') || '';
                    if (!name || name.indexOf('_dgap_form_') !== 0 || defaultCustom.indexOf(name) !== -1) return;
                    if (($(this).attr('type') === 'checkbox' || $(this).attr('type') === 'radio') && !$(this).is(':checked')) return;
                    const val = String($(this).val() || '').trim();
                    if (!val) return;
                    const lbl = ($(this).closest('.dgap-field').find('label').first().text() || name).replace(/\*$/, '').trim();
                    rows.push({ label: lbl, value: val });
                });
            }
            rows.push({ label: 'Status', value: statusLabel, isBadge: true });

            const rowsHtml = rows.map(function (r) {
                const valHtml = r.isBadge
                    ? `<span class="dgap-success-status ${statusClass}">${escHtml(r.value)}</span>`
                    : escHtml(r.value);
                return `<div class="dgap-success-row"><span class="dgap-success-label">${escHtml(r.label)}</span><span class="dgap-success-value">${valHtml}</span></div>`;
            }).join('');

            const enabledCalendars = Array.isArray(statusCfg.enabled_calendars) ? statusCfg.enabled_calendars : [];
            const calendarHtml = (function () {
                if (!enabledCalendars.length) return '';
                const dateCompact = String(selectedDate || '').replace(/-/g, '') || new Date().toISOString().slice(0, 10).replace(/-/g, '');
                const padT = function (t, fb) {
                    const parts = String(t || fb || '09:00').trim().split(':');
                    return `${(parts[0] || '09').padStart(2, '0').slice(0, 2)}${(parts[1] || '00').padStart(2, '0').slice(0, 2)}00`;
                };
                const sC = padT(selectedSlotStart, '09:00');
                const eC = selectedSlotEnd ? padT(selectedSlotEnd, '') : `${String((parseInt(sC.slice(0, 2), 10) + 1) % 24).padStart(2, '0')}${sC.slice(2, 4)}00`;
                const isoD = selectedDate || new Date().toISOString().slice(0, 10);
                const sIso = `${isoD}T${sC.slice(0, 2)}:${sC.slice(2, 4)}:00`;
                const eIso = `${isoD}T${eC.slice(0, 2)}:${eC.slice(2, 4)}:00`;
                const title = serviceText || 'Appointment';
                const desc  = [workerText ? `Staff: ${workerText}` : '', customerNotes].filter(Boolean).join('\n');
                const loc   = locationText || '';
                const tz    = (window.dgap_frontend && dgap_frontend.timezone)
                    ? String(dgap_frontend.timezone)
                    : ((window.dgap_booking_form && dgap_booking_form.timezone) ? String(dgap_booking_form.timezone) : '');
                const ctzQ  = tz ? `&ctz=${encodeURIComponent(tz)}` : '';
                const map = {
                    google_calendar: {
                        label: 'Google Calendar', cls: 'is-google',
                        href: `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${dateCompact}T${sC}/${dateCompact}T${eC}&details=${encodeURIComponent(desc)}&location=${encodeURIComponent(loc)}${ctzQ}`,
                        icon: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="#4285F4" d="M21.35 11.1h-9.17v2.73h6.51c-.33 3.81-3.5 5.44-6.5 5.44C8.36 19.27 5 16.25 5 12c0-4.1 3.2-7.27 7.2-7.27 3.09 0 4.9 1.97 4.9 1.97L19 4.72S16.56 2 12.1 2C6.42 2 2.03 6.8 2.03 12c0 5.05 4.13 10 10.22 10 5.35 0 9.25-3.67 9.25-9.09 0-1.15-.15-1.81-.15-1.81z"/></svg>'
                    },
                    outlook_calendar: {
                        label: 'Outlook Calendar', cls: 'is-outlook',
                        href: `https://outlook.live.com/calendar/0/deeplink/compose?subject=${encodeURIComponent(title)}&startdt=${encodeURIComponent(sIso)}&enddt=${encodeURIComponent(eIso)}&body=${encodeURIComponent(desc)}&location=${encodeURIComponent(loc)}`,
                        icon: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="#0078D4" d="M2 5.5A2.5 2.5 0 0 1 4.5 3h15A2.5 2.5 0 0 1 22 5.5v13a2.5 2.5 0 0 1-2.5 2.5h-15A2.5 2.5 0 0 1 2 18.5v-13zm2.5-.5a.5.5 0 0 0-.5.5v1.6l8 4.8 8-4.8V5.5a.5.5 0 0 0-.5-.5h-15zm15.5 4.4-7.48 4.49a1 1 0 0 1-1.04 0L4 9.4v9.1a.5.5 0 0 0 .5.5h15a.5.5 0 0 0 .5-.5V9.4z"/></svg>'
                    },
                    apple_calendar: {
                        label: 'Apple Calendar', cls: 'is-apple', download: 'appointment.ics',
                        href: 'data:text/calendar;charset=utf-8,' + encodeURIComponent(['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Digent Appointments//EN','BEGIN:VEVENT',`DTSTART:${dateCompact}T${sC}`,`DTEND:${dateCompact}T${eC}`,`SUMMARY:${title.replace(/\r?\n/g, ' ')}`,`DESCRIPTION:${desc.replace(/\r?\n/g, '\\n')}`,`LOCATION:${loc.replace(/\r?\n/g, ' ')}`,'END:VEVENT','END:VCALENDAR'].join('\r\n')),
                        icon: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M16.365 1.43c0 1.14-.493 2.27-1.177 3.08-.744.9-1.99 1.57-2.987 1.57-.12 0-.23-.02-.3-.03-.01-.06-.04-.22-.04-.39 0-1.15.572-2.27 1.206-2.98.804-.94 2.142-1.64 3.248-1.68.03.13.05.28.05.43zm4.565 15.71c-.03.07-.463 1.58-1.518 3.12-.945 1.34-1.94 2.71-3.43 2.71-1.517 0-1.9-.88-3.63-.88-1.698 0-2.302.91-3.67.91-1.377 0-2.332-1.26-3.428-2.8-1.287-1.82-2.323-4.63-2.323-7.28 0-4.28 2.797-6.55 5.552-6.55 1.448 0 2.675.95 3.6.95.865 0 2.222-1.01 3.902-1.01.613 0 2.886.06 4.374 2.19-.13.09-2.383 1.37-2.383 4.19 0 3.26 2.854 4.42 2.955 4.45z"/></svg>'
                    },
                    yahoo_calendar: {
                        label: 'Yahoo Calendar', cls: 'is-yahoo',
                        href: `https://calendar.yahoo.com/?v=60&title=${encodeURIComponent(title)}&st=${dateCompact}T${sC}&et=${dateCompact}T${eC}&desc=${encodeURIComponent(desc)}&in_loc=${encodeURIComponent(loc)}`,
                        icon: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="#6001D2" d="M3 4h4.2l4.8 8.3L16.8 4H21l-7 11.4V20h-4v-4.6L3 4z"/></svg>'
                    }
                };
                const btns = enabledCalendars.filter(s => map[s]).map(s => {
                    const p = map[s];
                    const attr = p.download ? ` download="${escHtml(p.download)}"` : ' target="_blank" rel="noopener noreferrer"';
                    return `<a href="${escHtml(p.href)}" class="dgap-calendar-btn ${p.cls}"${attr}>${p.icon}<span>${escHtml(p.label)}</span></a>`;
                }).join('');
                return btns ? `<div class="dgap-add-to-calendar"><div class="dgap-add-to-calendar-title">Add to Calendar</div><div class="dgap-calendar-buttons">${btns}</div></div>` : '';
            })();

            const successHtml = `
                <div class="dgap-success dgap-preview-success-box">
                    <span class="dgap-preview-mode-badge">Preview Mode — No real booking saved</span>
                    <div class="dgap-success-icon ${statusClass}">&#10003;</div>
                    <h3>${escHtml(titleText)}</h3>
                    <p class="dgap-success-subtitle">${escHtml(subText)}</p>
                    <div class="dgap-success-details">${rowsHtml}</div>
                    ${calendarHtml}
                    <div class="dgap-success-actions">
                        <button type="button" class="dgap-preview-reset-btn dgap-start-over-btn">${escHtml(startOverText)}</button>
                    </div>
                </div>
            `;

            if (isWizard()) {
                const $wizard = $wrap.find('.dgap-wizard-wrap');
                $wizard.find('.dgap-step-dot, .dgap-tab, .dgap-vertical-step, .dgap-boxed-step')
                    .removeClass('active')
                    .addClass('completed');
                $wizard.find('.dgap-wizard-bar-fill').css('width', '100%');
                $wizard.find('.dgap-wizard-steps').css('--progress-width', '100%');
                $wizard.find('.dgap-wizard-step, .dgap-wizard-nav, .dgap-preview-success-box').hide();

                let $container = $wizard.find('.dgap-wizard-main, .dgap-tabs-body, .dgap-vertical-content, .dgap-boxed-body').first();
                if (!$container.length) {
                    $container = $wizard;
                }
                $container.find('.dgap-preview-success-box').remove();
                $container.append(successHtml);
            } else {
                $previewWrap.find('.dgap-card').hide();
                $previewWrap.find('.dgap-preview-success-box').remove();
                $previewWrap.append(successHtml);
            }
        });

        $(document).on('click', '#dgap-live-preview .dgap-preview-reset-btn', function (e) {
            e.preventDefault();
            $('#dgap-refresh-preview').trigger('click');
        });
    }

    /* ================================================
        PUBLIC API — called by admin JS
    ================================================ */
    window.dgapForms = {
        renderCalendar,
        renderPersonalInfoFields,
        applyLabels,
        goToStep,
        disableCalendar,
        enableCalendar,
        isWizard,
        updateSummary
    };

    /* ================================================
        FRONTEND INIT
    ================================================ */
    if (isFrontend) {
        applyLabels();
        renderPersonalInfoFields();
        renderCalendar();
        disableCalendar();

        const design = (window.dgap_form_data || {}).design || 'flat';
        if (design === 'wizard') {
            goToStep(1);
        }
    }

});