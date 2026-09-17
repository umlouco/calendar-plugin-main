/**
 * Licinio Timeline Block – Frontend View Script
 *
 * Handles horizontal scroll, card interactions, and "Book Now"
 * click-to-scroll behaviour that navigates to or opens the
 * associated CF7 form.
 */
(function (window, document) {
	'use strict';

	var containers = document.querySelectorAll('.licinio-timeline');

	if (!containers.length) {
		return;
	}

	/**
	 * Initialise one timeline block instance.
	 *
	 * @param {HTMLElement} container The top-level .licinio-timeline element.
	 */
	function initTimeline(container) {
		var track    = container.querySelector('.licinio-timeline-track');
		var cards    = container.querySelectorAll('.licinio-timeline-card');
		var bookBtns = container.querySelectorAll('.licinio-timeline-card-book');

		if (!track) {
			return;
		}

		/* ---- Horizontal scroll with mouse wheel / drag ---- */

		// Mouse wheel horizontal scroll (shift key not required).
		track.addEventListener('wheel', function (e) {
			// Only handle vertical scroll; horizontal scroll is native.
			if (Math.abs(e.deltaX) > Math.abs(e.deltaY)) {
				return; // Let the browser handle horizontal wheel natively.
			}
			e.preventDefault();
			track.scrollBy({
				left: e.deltaY * 1.5,
				behavior: 'auto',
			});
		}, { passive: false });

		// Simple drag-to-scroll.
		var isDown    = false;
		var startX    = 0;
		var scrollLeft = 0;

		track.addEventListener('mousedown', function (e) {
			isDown     = true;
			startX     = e.pageX - track.offsetLeft;
			scrollLeft = track.scrollLeft;
			track.classList.add('licinio-timeline-grabbing');
		});

		track.addEventListener('mouseleave', function () {
			isDown = false;
			track.classList.remove('licinio-timeline-grabbing');
		});

		track.addEventListener('mouseup', function () {
			isDown = false;
			track.classList.remove('licinio-timeline-grabbing');
		});

		track.addEventListener('mousemove', function (e) {
			if (!isDown) {
				return;
			}
			e.preventDefault();
			var x = e.pageX - track.offsetLeft;
			var walk = (x - startX) * 2;
			track.scrollLeft = scrollLeft - walk;
		});

		/* ---- Book Now click handler ---- */

		bookBtns.forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();

				var cf7Id   = btn.getAttribute('data-cf7-id');
				var eventId = btn.getAttribute('data-event-id');
				var href    = btn.getAttribute('href');

				if (!cf7Id || cf7Id === '0') {
					// No CF7 form – just navigate to the event page.
					if (href) {
						window.location.href = href;
					}
					return;
				}

				// Try to find a CF7 form already on the page with this id.
				var cf7Form = document.querySelector(
					'div.wpcf7[data-id="' + cf7Id + '"], ' +
					'div.wpcf7[id="wpcf7-f' + cf7Id + '"], ' +
					'form.wpcf7-form[data-form-id="' + cf7Id + '"]'
				);

				if (cf7Form) {
					// Scroll to the form smoothly.
					cf7Form.scrollIntoView({ behavior: 'smooth', block: 'center' });
					// Focus the first input.
					var firstInput = cf7Form.querySelector('input, textarea, select');
					if (firstInput) {
						firstInput.focus();
					}
				} else {
					// No CF7 form on this page – navigate to event page with cf7_id.
					window.location.href = href;
				}
			});
		});

		/* ---- Keyboard navigation within the track ---- */

		track.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') {
				e.preventDefault();
				track.scrollBy({ left: 300, behavior: 'smooth' });
			} else if (e.key === 'ArrowLeft') {
				e.preventDefault();
				track.scrollBy({ left: -300, behavior: 'smooth' });
			}
		});

		/* ---- Touch swipe support ---- */

		var touchStartX = 0;
		var touchStartY = 0;
		var touchScrollLeft = 0;

		track.addEventListener('touchstart', function (e) {
			var touch = e.touches[0];
			touchStartX      = touch.clientX;
			touchStartY      = touch.clientY;
			touchScrollLeft  = track.scrollLeft;
		}, { passive: true });

		track.addEventListener('touchmove', function (e) {
			var touch = e.touches[0];
			var dx    = touch.clientX - touchStartX;
			var dy    = touch.clientY - touchStartY;

			// Only prevent vertical page scroll if horizontal swipe is dominant.
			if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 10) {
				e.preventDefault();
				track.scrollLeft = touchScrollLeft - dx;
			}
		}, { passive: false });
	}

	// Initialise all timeline blocks on the page.
	for (var i = 0; i < containers.length; i++) {
		initTimeline(containers[i]);
	}
})(window, document);
