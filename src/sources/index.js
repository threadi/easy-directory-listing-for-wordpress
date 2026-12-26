import { createRoot, useMemo, useState } from '@wordpress/element';
import { Button, FormToggle, Notice, __experimentalHStack as HStack } from '@wordpress/components';
import { DataViews, filterSortAndPaginate } from '@wordpress/dataviews';
import { dispatch, select } from '@wordpress/data';
import { sprintf } from '@wordpress/i18n';
import { store as preferencesStore } from '@wordpress/preferences';
import { cautionFilled, help, settings as settingsIcon, update } from '@wordpress/icons';
import './style.scss';

const { items: allItems = [], columns = {}, search = '', empty = '', preferences = [], texts = {}, delete: deletion = {} } = window.edlfwSources || {};
const ICONS = { update, settings: settingsIcon };

const isPhone = window.matchMedia( '(max-width: 600px)' ).matches;

/** The columns, which are shown at first. The type is shown below the name. */
const COLUMNS = Object.keys( columns ).filter( ( id ) => 'type' !== id && ! columns[ id ].hidden );
const LAYOUTS = {
	table: { fields: COLUMNS, layout: { density: 'balanced', styles: { connect: { width: '1%' } } } },
	grid: { fields: COLUMNS, layout: { previewSize: 290 } },
};
const DEFAULT_SETTINGS = {
	type: isPhone ? 'grid' : 'table',
	perPage: 20,
	sort: { field: 'name', direction: 'asc' },
	showMedia: true,
	showTitle: true,
	showDescription: true,
};

const getPreferences = () => select( preferencesStore ).get( ...preferences );
const setPreferences = ( value ) => dispatch( preferencesStore ).set( ...preferences, value );
const pick = ( object, keys ) => Object.fromEntries( keys.filter( ( key ) => object?.[ key ] !== undefined ).map( ( key ) => [ key, object[ key ] ] ) );

/** Return the layouts with the settings of the user. Phones always use their own settings. */
const getLayouts = () => {
	const saved = isPhone ? {} : getPreferences()?.layouts || {};
	return Object.fromEntries(
		Object.entries( LAYOUTS ).map( ( [ type, { fields, layout } ] ) => [
			type,
			{
				fields: ( saved[ type ]?.fields || fields ).filter( ( id ) => columns[ id ] ),
				layout: { ...layout, ...pick( saved[ type ], [ 'previewSize', 'density' ] ) },
			},
		] )
	);
};

const getInitialView = () => {
	const settings = { ...DEFAULT_SETTINGS, ...( isPhone ? {} : pick( getPreferences(), Object.keys( DEFAULT_SETTINGS ) ) ) };
	const type = LAYOUTS[ settings.type ] ? settings.type : DEFAULT_SETTINGS.type;
	return { search, page: 1, filters: [], mediaField: 'icon', titleField: 'name', descriptionField: 'type', ...settings, ...getLayouts()[ type ], type };
};

/** Return the settings to save. Search and filters are not saved, as sources would seem to be missing later. */
const getSettings = ( view ) => ( {
	...pick( view, Object.keys( DEFAULT_SETTINGS ) ),
	layouts: { ...( getPreferences()?.layouts || {} ), [ view.type ]: { fields: view.fields, ...pick( view.layout, [ 'previewSize', 'density' ] ) } },
} );

/** Show a dialog with "easy-dialog-for-wordpress". */
const showDialog = ( detail ) => document.body.dispatchEvent( new CustomEvent( 'easy-dialog-for-wordpress', { detail } ) );

/** Send an AJAX request and return its response. */
const sendRequest = async ( data ) => {
	const response = await window.fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( data ) } );
	const result = response.ok ? await response.json() : null;
	if ( ! result || false === result.success ) {
		throw new Error();
	}
	return result;
};

/** Run an action: show its dialog, load its dialog or open its URL. */
const run = async ( { dialog, request, loading, url, target } ) => {
	if ( dialog ) {
		showDialog( dialog );
	} else if ( request ) {
		showDialog( { className: 'is-loading', title: loading?.title, texts: [ `<p>${ loading?.text || '' }</p>` ] } );
		try {
			showDialog( ( await sendRequest( request ) ).detail );
		} catch {
			showDialog( { title: texts.error, texts: [ `<p>${ texts.request_failed }</p>` ], buttons: [ { action: 'closeDialog();', variant: 'primary', text: texts.ok } ] } );
		}
	} else if ( url ) {
		if ( target ) {
			window.open( url, target, 'noopener' );
		} else {
			window.location.href = url;
		}
	}
};

/** A cell with HTML code, as in the classic table. Its dialogs are opened, as "easy-dialog-for-wordpress" does it. */
const HtmlCell = ( { html } ) => <span dangerouslySetInnerHTML={ { __html: html } } />;

/** The content of a column for an entry. */
const Cell = ( { item, id, onToggle } ) => {
	const cell = item.cells[ id ];
	if ( ! cell ) {
		return null;
	}
	const { toggle, state, buttons = [], links = [], hint, warning } = cell;

	// the reason, why something is not available. There could still be links, e.g. to files from earlier.
	if ( hint ) {
		return (
			<div className="edlfw-sources-options">
				<Button className="edlfw-sources-state" size="small" icon={ help } iconPosition="right" onClick={ () => run( hint ) } aria-label={ `${ columns[ id ].label }: ${ hint.label } (${ item.name })` }>
					{ hint.label }
				</Button>
				{ links.length > 0 && (
					<div className="edlfw-sources-info">
						{ links.map( ( link, index ) => (
							<a key={ index } href={ link.url }>
								{ link.label }
							</a>
						) ) }
					</div>
				) }
			</div>
		);
	}

	// a link as button.
	if ( ! toggle && ! state && links.length ) {
		return links.map( ( link, index ) => (
			<Button key={ index } variant="secondary" size="compact" href={ link.url } aria-label={ `${ link.label }: ${ item.name }` }>
				{ link.label }
			</Button>
		) );
	}

	// anything else is shown as in the classic table.
	if ( ! toggle && ! state ) {
		return <HtmlCell html={ cell.html } />;
	}

	// a switch or a state, which opens its settings, with its options.
	const text = ! cell.text_if_on || ( toggle ? toggle.checked : 'on' === cell.value ) ? cell.text : '';
	return (
		<div className="edlfw-sources-options">
			<HStack spacing={ 1 } justify="flex-start" expanded={ false }>
				{ toggle && (
					<>
						<FormToggle checked={ toggle.checked } disabled={ toggle.disabled || toggle.busy } onChange={ () => onToggle( item, id ) } aria-label={ `${ columns[ id ].label }: ${ item.name }` } />
						<span className="edlfw-sources-value" aria-hidden="true">
							{ toggle.checked ? toggle.on : toggle.off }
						</span>
					</>
				) }
				{ state && (
					<Button className="edlfw-sources-link" variant="link" onClick={ () => run( state ) } aria-label={ `${ columns[ id ].label }: ${ state.label } (${ item.name })` }>
						{ state.label }
					</Button>
				) }
				{ buttons.map( ( button, index ) => (
					<Button key={ index } size="small" icon={ ICONS[ button.icon ] } label={ button.label } onClick={ () => run( button ) } />
				) ) }
			</HStack>
			{ ( text || links.length > 0 ) && (
				<div className="edlfw-sources-info">
					{ text && <span>{ text }</span> }
					{ links.map( ( link, index ) => (
						<a key={ index } href={ link.url }>
							{ link.label }
						</a>
					) ) }
				</div>
			) }
			{ warning && (
				<div className="edlfw-sources-warning">
					{ cautionFilled }
					<span>{ warning }</span>
				</div>
			) }
		</div>
	);
};

/** Ask before entries are deleted. */
const DeleteDialog = ( { items, closeModal } ) => {
	const [ isBusy, setIsBusy ] = useState( false );
	const onDelete = () => {
		setIsBusy( true );
		if ( 1 === items.length ) {
			window.location.href = items[ 0 ].actions.delete.url;
			return;
		}
		// use the bulk action of WordPress for several entries.
		const form = document.createElement( 'form' );
		form.method = 'post';
		form.action = deletion.url;
		[ ...Object.entries( deletion.fields ), ...items.map( ( { id } ) => [ 'delete_tags[]', id ] ) ].forEach( ( [ name, value ] ) => {
			const input = document.createElement( 'input' );
			Object.assign( input, { type: 'hidden', name, value } );
			form.append( input );
		} );
		document.body.append( form );
		form.submit();
	};
	return (
		<>
			<p>
				{ 1 === items.length ? sprintf( texts.delete_one, items[ 0 ].name ) : sprintf( texts.delete_several, items.length ) }
			</p>
			<HStack justify="right">
				<Button variant="tertiary" onClick={ closeModal }>
					{ texts.cancel }
				</Button>
				<Button variant="primary" isDestructive isBusy={ isBusy } disabled={ isBusy } onClick={ onDelete }>
					{ texts.delete }
				</Button>
			</HStack>
		</>
	);
};

/** Return the position of an action: all without own position are in the middle, the deletion of the entry is the last one. */
const getPosition = ( id ) => ( 'delete' === id ? Infinity : allItems.find( ( item ) => item.actions[ id ] ).actions[ id ].position ?? 50 );

/** The actions of all entries: each entry shows only its own. */
const ACTION_IDS = [ ...new Set( allItems.flatMap( ( item ) => Object.keys( item.actions ) ) ) ].sort( ( a, b ) => {
	const [ first, second ] = [ getPosition( a ), getPosition( b ) ];
	return first === second ? 0 : first - second;
} );

/** DataViews knows disabled actions only for all entries. So there is a second one for the entries, which could not use it. */
const ACTIONS = ACTION_IDS.flatMap( ( id ) =>
	[ false, true ]
		.filter( ( disabled ) => allItems.some( ( item ) => item.actions[ id ] && disabled === !! item.actions[ id ].disabled ) )
		.map( ( disabled ) => ( {
			id: disabled ? `${ id }-disabled` : id,
			label: ( items ) => ( items?.[ 0 ]?.actions[ id ] || allItems.find( ( item ) => item.actions[ id ] ).actions[ id ] ).label,
			isPrimary: allItems.some( ( item ) => item.actions[ id ]?.primary ),
			isEligible: ( item ) => !! item.actions[ id ] && disabled === !! item.actions[ id ].disabled,
			isDestructive: 'delete' === id || allItems.some( ( item ) => item.actions[ id ]?.destructive ),
			disabled,
			...( 'delete' === id
				? { supportsBulk: true, RenderModal: DeleteDialog, modalHeader: texts.delete_title }
				: { callback: ( [ item ] ) => run( item.actions[ id ] ) } ),
		} ) )
);

const App = () => {
	const [ items, setItems ] = useState( allItems );
	const [ view, setView ] = useState( getInitialView );
	const [ selection, setSelection ] = useState( [] );
	const [ error, setError ] = useState( '' );

	const onChangeView = ( newView ) => {
		if ( ! isPhone && JSON.stringify( getSettings( newView ) ) !== JSON.stringify( getSettings( view ) ) ) {
			setPreferences( getSettings( newView ) );
		}
		setView( newView );
	};

	const onReset = () => {
		setPreferences( undefined );
		setView( { ...getInitialView(), search: view.search, filters: view.filters } );
	};

	// change the state at once and go back, if it could not be saved.
	const setToggle = ( item, id, checked, busy ) =>
		setItems( ( current ) => current.map( ( entry ) => ( entry.id === item.id ? { ...entry, cells: { ...entry.cells, [ id ]: { ...entry.cells[ id ], value: checked ? 'on' : 'off', toggle: { ...entry.cells[ id ].toggle, checked, busy } } } } : entry ) ) );
	const onToggle = async ( item, id ) => {
		const { checked, request } = item.cells[ id ].toggle;
		setError( '' );
		setToggle( item, id, ! checked, true );
		try {
			await sendRequest( { ...request, state: checked ? 0 : 1 } );
			setToggle( item, id, ! checked, false );
		} catch {
			setToggle( item, id, checked, false );
			setError( `${ item.name }: ${ texts.not_saved }` );
		}
	};

	const fields = useMemo(
		() => [
			{
				id: 'icon',
				label: texts.logo,
				enableSorting: false,
				filterBy: false,
				render: ( { item } ) => (
					<span className="edlfw-sources-media">
						<span className={ item.icon } aria-hidden="true" />
					</span>
				),
			},
			{
				id: 'name',
				type: 'text',
				label: texts.name,
				enableGlobalSearch: true,
				enableHiding: false,
				filterBy: false,
				render: ( { item } ) => (
					<span className="edlfw-sources-name" title={ item.path && item.path !== item.name ? `${ item.name }\n${ item.path }` : item.name }>
						{ item.name }
					</span>
				),
			},
			{ id: 'path', type: 'text', label: 'path', enableGlobalSearch: true, enableHiding: false, enableSorting: false, filterBy: false },
			...Object.entries( columns ).map( ( [ id, { label, options } ] ) => {
				const values = 'type' === id ? [ ...new Set( allItems.map( ( item ) => item.cells.type?.value ).filter( Boolean ) ) ].sort() : [];
				const elements = 'type' === id ? values.map( ( value ) => ( { value, label: value } ) ) : Object.entries( options || {} ).map( ( [ value, text ] ) => ( { value, label: text } ) );
				return {
					id,
					label,
					getValue: ( { item } ) => item.cells[ id ]?.value ?? '',
					sort: ( a, b, direction ) => {
						const result = 'number' === typeof a && 'number' === typeof b ? a - b : String( a ).localeCompare( String( b ) );
						return 'asc' === direction ? result : -result;
					},
					enableGlobalSearch: 'type' === id,
					enableSorting: 'connect' !== id,
					...( elements.length > 1 ? { elements, filterBy: { operators: [ 'isAny' ], isPrimary: false } } : { filterBy: false } ),
					render: ( { item } ) => <Cell item={ item } id={ id } onToggle={ onToggle } />,
				};
			} ),
		],
		[]
	);

	const { data, paginationInfo } = useMemo( () => filterSortAndPaginate( items, view, fields ), [ items, view, fields ] );

	return (
		<>
			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }
			<div className="edlfw-sources-list">
				<DataViews
					data={ data }
					fields={ fields }
					view={ view }
					onChangeView={ onChangeView }
					actions={ ACTIONS }
					selection={ selection }
					onChangeSelection={ setSelection }
					paginationInfo={ paginationInfo }
					getItemId={ ( item ) => String( item.id ) }
					defaultLayouts={ getLayouts() }
					onReset={ getPreferences() ? onReset : false }
					empty={ allItems.length || ! empty ? undefined : <p dangerouslySetInnerHTML={ { __html: empty } } /> }
					searchLabel={ texts.search }
					isItemClickable={ ( item ) => !! item.url }
					renderItemLink={ ( { item, ...props } ) => (
						<a href={ item.url } { ...props }>
							{ props.children }
						</a>
					) }
				/>
			</div>
		</>
	);
};

const element = document.getElementById( 'edlfw-sources' );
if ( element ) {
	createRoot( element ).render( <App /> );
}
