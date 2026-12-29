( function ( wp ) {
	const el = wp.element.createElement, __ = wp.i18n.__;
	const { TextControl, TextareaControl, SelectControl, PanelBody, Notice } = wp.components;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const SSR = wp.serverSideRender && wp.serverSideRender.default ? wp.serverSideRender.default : wp.serverSideRender;
	const Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	function EventPanel() {
		const type = wp.data.useSelect( ( s ) => s( 'core/editor' ).getCurrentPostType(), [] );
		const [ meta, setMeta ] = wp.coreData.useEntityProp( 'postType', type, 'meta' );
		if ( type !== 'event' || ! meta ) { return null; }
		const field = ( key, label, kind, help ) => el( TextControl, { key, label, type: kind || 'text', help, value: meta[ key ] || '', onChange: ( v ) => setMeta( { ...meta, [ key ]: v } ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } );
		const wrong = meta.event_start && meta.event_end && meta.event_end < meta.event_start;
		return el( Panel, { name: 'event-dates', title: __( 'Event date and place', 'event-dates' ) },
			el( 'div', { style: { display: 'grid', gap: '16px' } },
				field( 'event_start', __( 'First day', 'event-dates' ), 'date' ),
				field( 'event_end', __( 'Last day', 'event-dates' ), 'date', __( 'Empty means one day. The event moves to past events the day after.', 'event-dates' ) ),
				wrong ? el( Notice, { status: 'warning', isDismissible: false }, __( 'The last day is before the first day.', 'event-dates' ) ) : null,
				field( 'event_from', __( 'Starts at', 'event-dates' ), 'time' ), field( 'event_to', __( 'Ends at', 'event-dates' ), 'time' ),
				field( 'event_place', __( 'Place', 'event-dates' ) ), field( 'event_link', __( 'Link to reserve a seat', 'event-dates' ), 'url' ),
				el( TextareaControl, { label: __( 'Recap', 'event-dates' ), help: __( 'Shown only after the event.', 'event-dates' ), value: meta.event_recap || '', onChange: ( v ) => setMeta( { ...meta, event_recap: v } ), __nextHasNoMarginBottom: true } ) ) );
	}
	if ( Panel ) { wp.plugins.registerPlugin( 'event-dates', { render: EventPanel, icon: 'calendar-alt' } ); }

	wp.blocks.registerBlockType( 'event-dates/list', {
		edit: ( { attributes: a, setAttributes } ) => el( 'div', useBlockProps(),
			el( InspectorControls, null, el( PanelBody, { title: __( 'Events', 'event-dates' ) },
				el( SelectControl, { label: __( 'Show', 'event-dates' ), value: a.show, options: [ { label: __( 'Upcoming events', 'event-dates' ), value: 'upcoming' }, { label: __( 'Past events', 'event-dates' ), value: 'past' } ], onChange: ( show ) => setAttributes( { show } ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ),
				el( TextControl, { label: __( 'How many', 'event-dates' ), type: 'number', min: 1, max: 50, value: a.limit, onChange: ( v ) => setAttributes( { limit: Math.max( 1, parseInt( v, 10 ) || 1 ) } ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ),
				el( TextControl, { label: __( 'Text when the list is empty', 'event-dates' ), value: a.emptyText, onChange: ( emptyText ) => setAttributes( { emptyText } ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ) ) ),
			el( SSR, { block: 'event-dates/list', attributes: a } ) ),
		save: () => null,
	} );
	wp.blocks.registerBlockType( 'event-dates/details', {
		edit: () => el( 'div', useBlockProps(), el( 'p', { className: 'evd-details' }, __( 'Date, time and place of the event, with a button to reserve a seat.', 'event-dates' ) ) ),
		save: () => null,
	} );
} )( window.wp );
