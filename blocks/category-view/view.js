/**
 * Licinio Category View – Frontend view script.
 *
 * Manages the category selector dropdown, toggles between FullCalendar
 * and list views, and re-fetches events from the REST API when the
 * category changes.
 */
(function () {
	'use strict';

	var containers = document.querySelectorAll('.licinio-category-view-block');
	if (!containers.length) {
		return;
	}

	function initCategoryView(container) {

	var data = Object.assign({}, window.licinioCategoryViewBlock || {}, {
		category: container.getAttribute('data-category') || '',
		period: container.getAttribute('data-period') || 'month',
		postType: container.getAttribute('data-post-type') || '',
		maxEvents: parseInt(container.getAttribute('data-max-events') || '10', 10)
	});
	if (!data.restUrl) {
		return;
	}
	var i18n = data.i18n || {};

	/* ---------- DOM refs ---------- */
	var selectEl      = container.querySelector('.licinio-category-view-select');
	var toggleBtns    = container.querySelectorAll('.licinio-toggle-btn');
	var calendarEl    = container.querySelector('.licinio-category-view-calendar');
	var listEl        = container.querySelector('.licinio-category-view-list');
	var currentView   = 'calendar'; // calendar | list
	if (selectEl && data.category) {
		selectEl.value = data.category;
	}

	/* ---------- State ---------- */
	var calendar      = null;
	var eventsCache   = []; // raw event objects from the API

	/* ---------- Fetch events ---------- */
	function fetchEvents(categorySlug, callback) {
		var params = new URLSearchParams();
		if (categorySlug) {
			params.set('category', categorySlug);
		}
		if (data.period) {
			params.set('period', data.period);
		}
		if (data.postType) {
			params.set('post_type', data.postType);
		}
		if (data.initialDate) {
			params.set('start', data.initialDate);
		}

		params.set('limit', data.maxEvents);
		var url = new URL(data.restUrl, window.location.href);
		params.forEach(function (value, key) {
			url.searchParams.set(key, value);
		});

		fetch(url, {
			headers: {
				'X-WP-Nonce': data.nonce
			}
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error('HTTP ' + res.status);
				}
				return res.json();
			})
			.then(function (json) {
				eventsCache = Array.isArray(json) ? json : (json.events || []);
				if (typeof callback === 'function') {
					callback(eventsCache);
				}
			})
			.catch(function () {
				eventsCache = [];
				if (typeof callback === 'function') {
					callback(eventsCache);
				}
			});
	}

	/* ---------- List view render ---------- */
	function renderList(events) {
		if (!listEl) {
			return;
		}

		if (!events || !events.length) {
			listEl.innerHTML = '<div class="licinio-events-list licinio-events-list--empty">' +
				'<p>' + escHtml(i18n.noEvents || 'No events found.') + '</p>' +
				'</div>';
			return;
		}

		// Group by date (YYYY-MM-DD).
		var groups = {};
		events.forEach(function (ev) {
			var d = ev.start ? ev.start.substring(0, 10) : 'unknown';
			if (!groups[d]) {
				groups[d] = [];
			}
			groups[d].push(ev);
		});

		var sortedDates = Object.keys(groups).sort();
		var html = '<div class="licinio-events-list">';

		sortedDates.forEach(function (dateKey) {
			var dateObj = new Date(dateKey + 'T00:00:00');
			var day     = dateObj.getDate();
			var month   = dateObj.toLocaleString(data.locale || undefined, { month: 'short' });
			var year    = dateObj.getFullYear();
			var weekday = dateObj.toLocaleString(data.locale || undefined, { weekday: 'long' });

			html += '<div class="licinio-events-list-date-group">';
			html += '<h3 class="licinio-events-list-date-heading">';
			html += '<span class="licinio-events-list-date-day">' + day + '</span>';
			html += '<span class="licinio-events-list-date-month">' + month + '</span>';
			html += '<span class="licinio-events-list-date-year">' + year + '</span>';
			html += '<span class="licinio-events-list-date-weekday">' + weekday + '</span>';
			html += '</h3>';
			html += '<div class="licinio-events-list-items">';

			groups[dateKey].forEach(function (ev) {
				var timeStr = '';
				if (ev.start) {
					var t = new Date(ev.start);
					timeStr = t.toLocaleTimeString(data.locale || undefined, { hour: '2-digit', minute: '2-digit' });
				}
				var fullClass = ev.is_full ? ' fully-booked' : '';
				html += '<article class="licinio-events-list-item' + fullClass + '">';
				html += '<div class="licinio-events-list-item-body">';
				if (ev.is_full) {
					html += '<span class="licinio-events-list-item-badge fully-booked">' + escHtml(i18n.fullyBooked || 'Fully Booked') + '</span>';
				}
				html += '<h4 class="licinio-events-list-item-title">';
				if (ev.url) {
					html += '<a href="' + escHtml(ev.url).replace(/"/g, '&quot;') + '">' + escHtml(ev.title) + '</a>';
				} else {
					html += escHtml(ev.title);
				}
				html += '</h4>';
				html += '<div class="licinio-events-list-item-meta">';
				html += '<span class="licinio-events-list-item-date">' + dateObj.toLocaleDateString(data.locale || undefined, { year: 'numeric', month: 'long', day: 'numeric' }) + '</span>';
				if (timeStr && timeStr !== '00:00') {
					html += '<span class="licinio-events-list-item-time">' + timeStr + '</span>';
				}
				html += '</div>';
				html += '</div>';
				html += '</article>';
			});

			html += '</div></div>';
		});

		html += '</div>';
		listEl.innerHTML = html;
	}

	/* ---------- Simple escape helper ---------- */
	function escHtml(str) {
		if (typeof str !== 'string') {
			return '';
		}
		var div = document.createElement('div');
		div.appendChild(document.createTextNode(str));
		return div.innerHTML;
	}

	/* ---------- Show view ---------- */
	function showView(view) {
		if (view === 'calendar') {
			if (calendarEl) {
				calendarEl.style.display = '';
			}
			if (listEl) {
				listEl.style.display = 'none';
			}
			// Re-render calendar if it exists, initialise otherwise.
			if (calendar) {
				calendar.refetchEvents();
			} else {
				initCalendar();
			}
		} else {
			if (calendarEl) {
				calendarEl.style.display = 'none';
			}
			if (listEl) {
				listEl.style.display = '';
			}
			renderList(eventsCache);
		}
		currentView = view;
	}

	/* ---------- Initialise FullCalendar ---------- */
	function initCalendar() {
		if (!calendarEl || typeof FullCalendar === 'undefined') {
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

		calendar = new FullCalendar.Calendar(calendarEl, {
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
				extraParams: function () {
					return {
						category: selectEl ? selectEl.value : '',
						period: data.period,
						post_type: data.postType,
						limit: data.maxEvents,
					};
				},
				headers: {
					'X-WP-Nonce': data.nonce
				},
				failure: function () {
					// Silently fail.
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

	/* ---------- Initial load ---------- */
	var initialCategory = selectEl ? selectEl.value : '';
	fetchEvents(initialCategory, function (events) {
		if (currentView === 'list') {
			renderList(events);
		}
	});

	/* ---------- Category change handler ---------- */
	if (selectEl) {
		selectEl.addEventListener('change', function () {
			var slug = selectEl.value;

			if (currentView === 'calendar' && calendar) {
				calendar.refetchEvents();
			} else {
				fetchEvents(slug, function (events) {
					if (currentView === 'list') {
						renderList(events);
					}
				});
			}
		});
	}

	/* ---------- Toggle handlers ---------- */
	toggleBtns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var view = btn.getAttribute('data-view');
			if (view === currentView) {
				return;
			}

			toggleBtns.forEach(function (b) {
				b.classList.remove('active');
			});
			btn.classList.add('active');

			showView(view);
		});
	});

	// Start with calendar view visible.
	showView('calendar');
 	}

	for (var i = 0; i < containers.length; i++) {
		initCategoryView(containers[i]);
	}
})();
