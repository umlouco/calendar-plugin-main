/**
 * Licinio Event Calendar Block – Frontend view script.
 *
 * Initialises a FullCalendar v6 instance on the block container,
 * fetching events from the REST API endpoint.
 */
(function () {
	'use strict';

	var containers = document.querySelectorAll('.licinio-event-calendar-block');
	if (!containers.length) {
		return;
	}

	function initCalendarBlock(container) {

	var data = Object.assign({}, window.licinioCalendarBlock || {}, {
		category: container.getAttribute('data-category') || '',
		period: container.getAttribute('data-period') || 'week',
		postType: container.getAttribute('data-post-type') || '',
		maxEvents: parseInt(container.getAttribute('data-max-events') || '10', 10)
	});
	if (!data.restUrl) {
		return;
	}

	var initialView = 'dayGridMonth';
	switch (data.period) {
		case 'day':
			initialView = 'timeGridDay';
			break;
		case 'week':
			initialView = 'timeGridWeek';
			break;
		case 'month':
			initialView = 'dayGridMonth';
			break;
		case 'year':
			initialView = 'dayGridYear';
			break;
	}

	var calendar = new FullCalendar.Calendar(container, {
		initialView: initialView,
		initialDate: data.initialDate || new Date(),
		locale: data.locale || 'en',
		timeZone: data.timeZone || 'UTC',
		headerToolbar: {
			left: 'prev,next today',
			center: 'title',
			 right: 'dayGridMonth,timeGridWeek,listMonth',
		},
		buttonText: data.buttonText || {
			today: 'Today',
			month: 'Month',
			week: 'Week',
			day: 'Day',
			list: 'List',
		},
		navLinks: true,
		editable: false,
		selectable: false,
		dayMaxEvents: true,
		eventClassNames: function (arg) {
			if (arg.event.extendedProps.is_full) {
				return ['licinio-fc-event-fully-booked'];
			}
			return [];
		},
		events: {
			url: data.restUrl,
			method: 'GET',
			extraParams: {
				category: data.category,
				period: data.period,
				post_type: data.postType,
				limit: data.maxEvents,
			},
			headers: {
				'X-WP-Nonce': data.nonce,
			},
			failure: function () {
				// Silently fail – the calendar will show empty.
			},
		},
		eventClick: function (info) {
			if (info.event.url) {
				window.open(info.event.url, '_blank');
				info.jsEvent.preventDefault();
			}
		},
	});

	calendar.render();
 	}

	for (var i = 0; i < containers.length; i++) {
		initCalendarBlock(containers[i]);
	}
})();
