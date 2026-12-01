(function ($) {
	'use strict';

	function formatTimeHi(hi, timeFormat) {
		if (!hi) return '';
		const parts = String(hi).split(':');
		if (parts.length < 2) return hi;
		const h24 = parseInt(parts[0], 10);
		const m   = parts[1];
		if (String(timeFormat) === '12') {
			const suffix = h24 >= 12 ? 'PM' : 'AM';
			const h12    = (h24 % 12) || 12;
			return h12 + ':' + m + ' ' + suffix;
		}
		return String(h24).padStart(2, '0') + ':' + m;
	}

	function escapeHtml(str) {
		return $('<div>').text(str == null ? '' : String(str)).html();
	}

	function initCalendarWrap($wrap) {
		const calEl = $wrap.find('.dgap-fc-calendar').get(0);
		if (!calEl || typeof FullCalendar === 'undefined') {
			return;
		}

		const cfg         = window.dgap_frontend_calendar || {};
		const timeFormat  = cfg.time_format || '24';
		const initialView = $wrap.data('view') || 'dayGridMonth';
		const hideCancel  = $wrap.data('hide-cancelled') !== undefined ? $wrap.data('hide-cancelled') : 1;
		const scope       = $wrap.data('scope') || 'all';
		const colorBy     = $wrap.data('color') || 'status';
		const heightAttr  = $wrap.data('height') || 'auto';

		let filterLocation = parseInt($wrap.data('location'), 10) || 0;
		let filterService  = parseInt($wrap.data('service'), 10) || 0;
		let filterWorker   = parseInt($wrap.data('worker'), 10) || 0;

		const $loading = $wrap.find('.dgap-fc-loading');
		const $modal   = $wrap.find('.dgap-fc-modal');

		function openModal(event) {
			const props  = event.extendedProps || {};
			const status = String(props.status || 'pending').toLowerCase();
			const label  = status.charAt(0).toUpperCase() + status.slice(1);
			const startT = formatTimeHi(props.start, timeFormat);
			const endT   = formatTimeHi(props.end, timeFormat);
			const timeTx = endT ? (startT + ' – ' + endT) : startT;

			$modal.find('.dgap-fc-modal-title').text(props.service || event.title || 'Appointment');

			let rows = '';
			rows += '<div class="dgap-fc-modal-row"><span>Status</span><strong class="dgap-fc-badge is-' + escapeHtml(status) + '">' + escapeHtml(label) + '</strong></div>';
			if (props.date) {
				rows += '<div class="dgap-fc-modal-row"><span>Date</span><strong>' + escapeHtml(props.date) + '</strong></div>';
			}
			if (timeTx) {
				rows += '<div class="dgap-fc-modal-row"><span>Time</span><strong>' + escapeHtml(timeTx) + '</strong></div>';
			}
			if (props.worker) {
				rows += '<div class="dgap-fc-modal-row"><span>Worker</span><strong>' + escapeHtml(props.worker) + '</strong></div>';
			}
			if (props.location) {
				rows += '<div class="dgap-fc-modal-row"><span>Location</span><strong>' + escapeHtml(props.location) + '</strong></div>';
			}
			if (props.customer) {
				rows += '<div class="dgap-fc-modal-row"><span>Customer</span><strong>' + escapeHtml(props.customer) + '</strong></div>';
			}

			$modal.find('.dgap-fc-modal-body').html(rows);
			$modal.fadeIn(150);
		}

		const calendar = new FullCalendar.Calendar(calEl, {
			initialView: window.innerWidth < 640 && initialView === 'dayGridMonth' ? 'listWeek' : initialView,
			height: heightAttr,
			dayMaxEvents: 3,
			editable: false,
			headerToolbar: {
				left: 'prev,next today',
				center: 'title',
				right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
			},
			eventTimeFormat: String(timeFormat) === '12'
				? { hour: 'numeric', minute: '2-digit', meridiem: 'short' }
				: { hour: '2-digit', minute: '2-digit', hour12: false },
			loading: function (isLoading) {
				if (isLoading) {
					$loading.show();
				} else {
					$loading.hide();
				}
			},
			events: function (info, successCallback, failureCallback) {
				$.ajax({
					url: cfg.ajax_url,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'dgap_get_frontend_calendar_bookings',
						_dgap_nonce: cfg.nonce,
						start: info.startStr,
						end: info.endStr,
						location_id: filterLocation,
						service_id: filterService,
						worker_id: filterWorker,
						hide_cancelled: hideCancel,
						scope: scope,
						color_by: colorBy
					}
				})
				.done(function (res) {
					if (res && res.success && Array.isArray(res.data)) {
						successCallback(res.data);
					} else {
						successCallback([]);
					}
				})
				.fail(function (err) {
					failureCallback(err);
				});
			},
			eventClick: function (info) {
				info.jsEvent.preventDefault();
				openModal(info.event);
			}
		});

		calendar.render();

		$wrap.on('change', '.dgap-fc-filter-select', function () {
			const filterKey = $(this).data('filter');
			const val       = parseInt($(this).val(), 10) || 0;
			if (filterKey === 'location') filterLocation = val;
			if (filterKey === 'service')  filterService  = val;
			if (filterKey === 'worker')   filterWorker   = val;
			calendar.refetchEvents();
		});

		$modal.on('click', '.dgap-fc-modal-close', function () {
			$modal.fadeOut(120);
		});

		$modal.on('click', function (e) {
			if (e.target === $modal.get(0)) {
				$modal.fadeOut(120);
			}
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $modal.is(':visible')) {
				$modal.fadeOut(120);
			}
		});
	}

	$(function () {
		$('.dgap-fc-wrap').each(function () {
			initCalendarWrap($(this));
		});
	});
})(jQuery);
