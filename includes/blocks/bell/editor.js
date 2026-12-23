/**
 * Notification Bell block, and its place inside the core Navigation block.
 *
 * Written without JSX, so it needs no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl, ToggleControl } = wp.components;
	const NAME = 'wp-ulike/bell';

	const icon = el(
		'svg',
		{ viewBox: '0 0 24 24', width: 24, height: 24, fill: 'none', stroke: 'currentColor', strokeWidth: 1.75, strokeLinecap: 'round', strokeLinejoin: 'round' },
		el( 'path', { d: 'M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9' } ),
		el( 'path', { d: 'M10 20a2.2 2.2 0 0 0 4 0' } )
	);

	function Edit( { attributes, setAttributes } ) {
		const { label, showLabel } = attributes;
		const name = label || __( 'Notifications', 'wp-ulike' );

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Bell', 'wp-ulike' ) },
					el( ToggleControl, {
						label: __( 'Show the label next to the icon', 'wp-ulike' ),
						checked: showLabel,
						onChange: ( value ) => setAttributes( { showLabel: value } ),
						__nextHasNoMarginBottom: true,
					} ),
					el( TextControl, {
						label: __( 'Label', 'wp-ulike' ),
						help: __( 'Always read by screen readers.', 'wp-ulike' ),
						value: label,
						placeholder: __( 'Notifications', 'wp-ulike' ),
						onChange: ( value ) => setAttributes( { label: value } ),
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} )
				)
			),
			el(
				'span',
				useBlockProps( {
					style: { display: 'inline-flex', alignItems: 'center', gap: '0.4em', padding: '8px' },
				} ),
				icon,
				showLabel ? name : null
			)
		);
	}

	wp.blocks.registerBlockType( NAME, {
		icon,
		edit: Edit,
		save: () => null,
	} );

	// Newer WordPress lets other blocks into Navigation through this list.
	// Older versions have it built in, so there the sidebar offers a switch.
	let canInsert = false;

	wp.hooks.addFilter( 'blocks.registerBlockType', 'wp-ulike/bell-in-navigation', ( settings, name ) => {
		if ( 'core/navigation' !== name ) {
			return settings;
		}

		const next = {
			...settings,
			attributes: { ...settings.attributes, wpUlikeBell: { type: 'boolean', default: false } },
		};

		if ( Array.isArray( settings.allowedBlocks ) ) {
			canInsert = true;
			next.allowedBlocks = [ ...settings.allowedBlocks, NAME ];
		}

		return next;
	} );

	const withBellSwitch = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'core/navigation' !== props.name || ( canInsert && ! props.attributes.wpUlikeBell ) ) {
				return el( BlockEdit, props );
			}

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'WP ULike', 'wp-ulike' ) },
						el( ToggleControl, {
							label: __( 'Add the notification bell', 'wp-ulike' ),
							help: __( 'Shown as the last menu item, to logged-in members only.', 'wp-ulike' ),
							checked: !! props.attributes.wpUlikeBell,
							onChange: ( value ) => props.setAttributes( { wpUlikeBell: value } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				)
			);
		},
		'withWpUlikeBellSwitch'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'wp-ulike/bell-switch', withBellSwitch );
} )( window.wp );
