/* Trình soạn thảo cho block Form báo giá – không cần build. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;

	wp.blocks.registerBlockType( 'wriai/quote-form', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Cài đặt form', 'wriai-toolkit' ) },
						el( c.SelectControl, {
							label: __( 'Kiểu', 'wriai-toolkit' ),
							value: a.variant,
							options: [
								{ label: __( 'Đầy đủ (nhiều dòng)', 'wriai-toolkit' ), value: 'full' },
								{ label: __( 'Một hàng (dải báo giá nhanh)', 'wriai-toolkit' ), value: 'inline' },
							],
							onChange: function ( v ) { set( { variant: v } ); },
						} ),
						el( c.TextControl, {
							label: __( 'Chữ trên nút', 'wriai-toolkit' ),
							value: a.buttonText,
							onChange: function ( v ) { set( { buttonText: v } ); },
						} ),
						el( c.ToggleControl, {
							label: __( 'Chọn dịch vụ', 'wriai-toolkit' ),
							checked: a.showService,
							onChange: function ( v ) { set( { showService: v } ); },
						} ),
						el( c.ToggleControl, {
							label: __( 'Chọn khu vực', 'wriai-toolkit' ),
							checked: a.showArea,
							onChange: function ( v ) { set( { showArea: v } ); },
						} ),
						el( c.ToggleControl, {
							label: __( 'Ô mô tả nhu cầu', 'wriai-toolkit' ),
							checked: a.showMessage,
							onChange: function ( v ) { set( { showMessage: v } ); },
						} )
					)
				),
				el(
					c.Disabled,
					null,
					el( SSR, { block: 'wriai/quote-form', attributes: a } )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
