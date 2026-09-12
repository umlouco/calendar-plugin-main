/**
 * MF Timeline Block – Block Editor Script
 *
 * Registers the 'mf/event-timeline' block with a server-rendered WYSIWYG
 * preview and InspectorControls for its display settings.
 */
(function (wp) {
	'use strict';

	var el                = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var TextControl       = wp.components.TextControl;
	var SelectControl     = wp.components.SelectControl;
	var RangeControl      = wp.components.RangeControl;
	var PanelBody         = wp.components.PanelBody;
	var __                = wp.i18n.__;
	var ServerSideRender = wp.serverSideRender;
	var useBlockProps    = wp.blockEditor.useBlockProps;

	registerBlockType('mf/event-timeline', {
		icon: 'editor-ol',
		edit: function (props) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;

			return el('div', useBlockProps(),
				el(InspectorControls, null,
					el(PanelBody, { title: __('Timeline Settings', 'mf-calendar') },
						el(TextControl, {
							label: __('Category (term slugs, comma-separated)', 'mf-calendar'),
							value: attributes.category,
							onChange: function (value) {
								setAttributes({ category: value });
							},
						}),
						el(SelectControl, {
							label: __('Period', 'mf-calendar'),
							value: attributes.period,
							options: [
								{ label: 'Month', value: 'month' },
								{ label: 'Year', value: 'year' },
								{ label: '15 Months', value: '15-months' },
							],
							onChange: function (value) {
								setAttributes({ period: value });
							},
						}),
						el(TextControl, {
							label: __('Post Type (comma-separated slugs)', 'mf-calendar'),
							value: attributes.post_type,
							onChange: function (value) {
								setAttributes({ post_type: value });
							},
						}),
						el(RangeControl, {
							label: __('Max events', 'mf-calendar'),
							value: attributes.max_events || 20,
							min: 1,
							max: 100,
							onChange: function (value) {
								setAttributes({ max_events: value });
							},
						})
					)
				),
				el(ServerSideRender, {
					block: 'mf/event-timeline',
					attributes: attributes,
					urlQueryArgs: { mf_editor_preview: '1' },
				})
			);
		},
		save: function () {
			return null; // dynamic block – rendered server-side
		},
	});
})(window.wp);
