(function (blocks, element, components, blockEditor, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	function edit(props) {
		var attributes = props.attributes;
		var set = props.setAttributes;
		var lists = (window.cokamaPlBlock && window.cokamaPlBlock.lists) || [];
		var choices = [{ value: 0, label: __('Choose a price list', 'cokama-price-lists') }].concat(
			lists.map(function (one) {
				return { value: parseInt(one.value, 10), label: one.label };
			})
		);

		return el(
			'div',
			{},
			el(
				blockEditor.InspectorControls,
				{},
				el(
					components.PanelBody,
					{ title: __('Price list', 'cokama-price-lists'), initialOpen: true },
					el(components.SelectControl, {
						label: __('Price list', 'cokama-price-lists'),
						value: attributes.listId,
						options: choices,
						onChange: function (value) {
							set({ listId: parseInt(value, 10) || 0 });
						}
					}),
					el(components.SelectControl, {
						label: __('Layout', 'cokama-price-lists'),
						value: attributes.layout,
						options: [
							{ value: '', label: __('Use the list setting', 'cokama-price-lists') },
							{ value: 'menu', label: __('Menu', 'cokama-price-lists') },
							{ value: 'cards', label: __('Cards', 'cokama-price-lists') }
						],
						onChange: function (value) {
							set({ layout: value });
						}
					}),
					el(components.TextControl, {
						label: __('One section', 'cokama-price-lists'),
						value: attributes.section,
						onChange: function (value) {
							set({ section: value });
						}
					})
				)
			),
			el(ServerSideRender, {
				block: 'cokama/price-list',
				attributes: attributes
			})
		);
	}

	blocks.registerBlockType('cokama/price-list', {
		edit: edit,
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
