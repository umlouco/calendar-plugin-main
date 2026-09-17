/**
 * Licinio Event Calendar Block – Block Editor Script
 *
 * Registers the 'licinio/calendar' block with a server-rendered WYSIWYG preview
 * and InspectorControls for selecting category, period and post type.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var PanelBody = wp.components.PanelBody;
	var __ = wp.i18n.__;
	var ServerSideRender = wp.serverSideRender;
	var useBlockProps = wp.blockEditor.useBlockProps;

	registerBlockType('licinio/calendar', {
		icon: 'calendar-alt',
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el('div', useBlockProps(),
				el(InspectorControls, null,
					el(PanelBody, { title: __('Calendar Settings', 'licinio-event-calendar') },
						el(TextControl, {
							label: __('Category (term slugs, comma-separated)', 'licinio-event-calendar'),
							value: attributes.category,
							onChange: function (value) {
								setAttributes({ category: value });
							},
						}),
						el(SelectControl, {
							label: __('Period', 'licinio-event-calendar'),
							value: attributes.period,
							options: [
								{ label: 'Day', value: 'day' },
								{ label: 'Week', value: 'week' },
								{ label: 'Month', value: 'month' },
								{ label: 'Year', value: 'year' },
							],
							onChange: function (value) {
								setAttributes({ period: value });
							},
						}),
						el(TextControl, {
							label: __('Post Type (comma-separated slugs)', 'licinio-event-calendar'),
							value: attributes.post_type,
							onChange: function (value) {
								setAttributes({ post_type: value });
							},
						})
					)
				),
				el(ServerSideRender, {
					block: 'licinio/calendar',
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
