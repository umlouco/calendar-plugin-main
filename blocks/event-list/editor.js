/**
 * Licinio Event List – Block Editor Script
 *
 * Registers the 'licinio/event-list' block with a server-rendered WYSIWYG
 * preview and InspectorControls for its display attributes.
 */
(function (wp) {
	'use strict';

	var el                 = wp.element.createElement;
	var registerBlockType  = wp.blocks.registerBlockType;
	var InspectorControls  = wp.blockEditor.InspectorControls;
	var TextControl        = wp.components.TextControl;
	var ToggleControl      = wp.components.ToggleControl;
	var RangeControl       = wp.components.RangeControl;
	var PanelBody          = wp.components.PanelBody;
	var __                 = wp.i18n.__;
	var ServerSideRender  = wp.serverSideRender;
	var useBlockProps     = wp.blockEditor.useBlockProps;

	registerBlockType('licinio/event-list', {
		icon: 'list-view',
		edit: function (props) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;

			return el('div', useBlockProps(),
				el(InspectorControls, null,
					el(PanelBody, { title: __('Event List Settings', 'licinio-event-calendar') },
						el(TextControl, {
							label: __('Category (term slugs, comma-separated)', 'licinio-event-calendar'),
							value: attributes.category,
							onChange: function (value) {
								setAttributes({ category: value });
							},
						}),
						el(TextControl, {
							label: __('Post Type (comma-separated slugs)', 'licinio-event-calendar'),
							value: attributes.post_type,
							onChange: function (value) {
								setAttributes({ post_type: value });
							},
						}),
						el(RangeControl, {
							label: __('Number of events', 'licinio-event-calendar'),
							value: attributes.limit || 10,
							min: 1,
							max: 50,
							onChange: function (value) {
								setAttributes({ limit: value });
							},
						}),
						el(ToggleControl, {
							label: __('Show thumbnails', 'licinio-event-calendar'),
							checked: attributes.show_thumbnails !== false,
							onChange: function (value) {
								setAttributes({ show_thumbnails: value });
							},
						})
					)
				),
				el(ServerSideRender, {
					block: 'licinio/event-list',
					attributes: attributes,
					urlQueryArgs: { licinio_editor_preview: '1' },
				})
			);
		},
		save: function () {
			return null; // dynamic block – rendered server-side
		},
	});
})(window.wp);
