(function (wp) {
	const { registerBlockType } = wp.blocks;
	const { AlignmentControl, BlockControls, InspectorControls, useBlockProps } = wp.blockEditor;
	const { Disabled, PanelBody, TextControl } = wp.components;
	const { createElement, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

	registerBlockType('pelican/download', {
		edit({ attributes, setAttributes, context }) {
			const blockProps = useBlockProps();
			return createElement(
				Fragment,
				null,
				createElement(
					BlockControls,
					null,
					createElement(AlignmentControl, {
						value: attributes.textAlign,
						onChange: (textAlign) => setAttributes({ textAlign }),
					})
				),
				createElement(
					InspectorControls,
					null,
					createElement(
						PanelBody,
						{ title: __('Download settings', 'pelican-pdf-product-sheets') },
						createElement(TextControl, {
							label: __('Product ID', 'pelican-pdf-product-sheets'),
							help: __('Leave blank to use the current product.', 'pelican-pdf-product-sheets'),
							type: 'number',
							min: 1,
							step: 1,
							value: attributes.productId || '',
							onChange(value) {
								const id = Number(value);
								if (value === '' || (/^[1-9][0-9]*$/.test(value) && Number.isSafeInteger(id))) {
									setAttributes({ productId: id });
								}
							},
						}),
						createElement(TextControl, {
							label: __('Button label', 'pelican-pdf-product-sheets'),
							help: __('Leave blank to use the store’s download label.', 'pelican-pdf-product-sheets'),
							maxLength: 100,
							value: attributes.label,
							onChange: (label) => setAttributes({ label }),
						})
					)
				),
				createElement(
					'div',
					blockProps,
					createElement(
						Disabled,
						null,
						createElement(ServerSideRender, {
							block: 'pelican/download',
							attributes,
							urlQueryArgs: context.postId ? { post_id: context.postId } : {},
							EmptyResponsePlaceholder: () => createElement(
								'p',
								null,
								__('A download button will appear when this block has a public product.', 'pelican-pdf-product-sheets')
							),
						})
					)
				)
			);
		},
		save() {
			return null;
		},
	});
})(window.wp);
