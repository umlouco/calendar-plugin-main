/**
 * Licinio Event Calendar – Event Poster picker for the licinio_event edit screen.
 *
 * Opens the WordPress media library and stores the chosen attachment ID in
 * the hidden #licinio_event_poster_id field rendered by the Event Poster metabox.
 */
(function ($) {
	'use strict';

	$(function () {
		var strings  = window.licinioCalendarPoster || {};
		var $input   = $('#licinio_event_poster_id');
		var $preview = $('.licinio-poster-preview');
		var $btn     = $('#licinio_poster_upload_btn');
		var frame;

		if (!$btn.length || !window.wp || !wp.media) {
			return;
		}

		function removePoster(e) {
			if (e) {
				e.preventDefault();
			}
			$input.val('');
			$preview.empty();
			$btn.text(strings.set || 'Set Poster');
			$('#licinio_poster_remove_btn').remove();
		}

		function ensureRemoveButton() {
			if ($('#licinio_poster_remove_btn').length) {
				return;
			}
			$('<button type="button" class="button licinio-poster-remove" id="licinio_poster_remove_btn"></button>')
				.text(strings.remove || 'Remove')
				.insertAfter($btn)
				.on('click', removePoster);
		}

		$btn.on('click', function (e) {
			e.preventDefault();
			if (frame) {
				frame.open();
				return;
			}
			frame = wp.media({
				title: strings.title || 'Select Event Poster',
				button: { text: strings.button || 'Use as Poster' },
				multiple: false,
				library: { type: 'image' }
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				$input.val(attachment.id);
				$preview.empty().append(
					$('<img alt="" style="max-width:100%;height:auto;" />').attr('src', attachment.url)
				);
				$btn.text(strings.change || 'Change Poster');
				ensureRemoveButton();
			});
			frame.open();
		});

		$('#licinio_poster_remove_btn').on('click', removePoster);
	});
})(jQuery);
