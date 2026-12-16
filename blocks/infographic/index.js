/**
 * Infographic block: the editor.
 *
 * Written against the `wp` globals with createElement, not JSX, because the
 * plugin deploys from a branch with no build step. The block is dynamic, so
 * save() returns null and the preview comes from the server through
 * ServerSideRender, wrapped in Disabled so its link does not act in the editor.
 *
 * The heading, source, date, background and width are set in the sidebar.
 * Tiles and charts are edited in the block itself while it is selected, each
 * in its own group with add, remove and move buttons whose names include the
 * item. After a move, the item's new position is spoken. After a remove, focus
 * goes to the previous item's first field, or to the add button when there is
 * no previous item. A tile or chart can name its own source and date in a section
 * that starts closed. While a number has no source or no date, or there is only
 * one tile, saving the post is locked and a notice names the block; when nothing
 * is missing, that is spoken too.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;

	var settings = window.uamswpInfographic || {};
	var limits = settings.limits || { tiles: 8, minTiles: 2, charts: 3, rows: 12, minRows: 2 };
	var backgrounds = settings.backgrounds || [ { value: 'bg-auto', label: __( 'Auto', 'uamswp-infographic' ) } ];
	var widths = settings.widths || [ { value: 'wide', label: __( 'Wide (1020px)', 'uamswp-infographic' ) } ];

	var units = [
		{ value: 'number', label: __( 'Number', 'uamswp-infographic' ) },
		{ value: 'percent', label: __( 'Percent (bars scale to 100)', 'uamswp-infographic' ) },
		{ value: 'dollars', label: __( 'Dollars', 'uamswp-infographic' ) },
	];

	var sorts = [
		{ value: 'entered', label: __( 'As entered', 'uamswp-infographic' ) },
		{ value: 'descending', label: __( 'Largest first', 'uamswp-infographic' ) },
	];

	/* The control props every core control here shares. */
	var sized = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

	function withSize( props ) {
		return Object.assign( {}, sized, props );
	}

	/*
	 * The saved value when it is one of the offered choices, else the fallback
	 * the block renders with, so a picker shows what the page displays.
	 */
	function offered( value, choices, fallback ) {
		return choices.some( function ( choice ) {
			return choice.value === value;
		} )
			? value
			: fallback;
	}

	/* Whether an "as of" value is a real date (YYYY-MM-DD) or month (YYYY-MM), as the server's ApDate accepts. */
	function isValidAsOf( value ) {
		var match = /^(\d{4})-(\d{2})(?:-(\d{2}))?$/.exec( ( value || '' ).trim() );
		if ( ! match ) {
			return false;
		}
		var year = Number( match[ 1 ] );
		var month = Number( match[ 2 ] );
		if ( year < 1 || month < 1 || month > 12 ) {
			return false;
		}
		if ( match[ 3 ] === undefined ) {
			return true;
		}
		var day = Number( match[ 3 ] );
		var date = new Date( Date.UTC( year, month - 1, day ) );
		return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
	}

	/* Whether a chart row's value is a number of 0 or more, commas allowed, as the server's Sanitizer accepts. */
	function isValidValue( value ) {
		return /^\s*\+?(\d+\.?\d*|\.\d+)(e[+-]?\d+)?\s*$/i.test( text( value ).replace( /,/g, '' ) );
	}

	/* The tiles the page can show: those with both a value and a label. */
	function usableTiles( attributes ) {
		return ( Array.isArray( attributes.tiles ) ? attributes.tiles : [] )
			.filter( function ( tile ) {
				return tile && text( tile.value ).trim() && text( tile.label ).trim();
			} )
			.slice( 0, limits.tiles );
	}

	/* The charts the page can show: those with a title and enough rows with a label and a value. */
	function usableCharts( attributes ) {
		return ( Array.isArray( attributes.charts ) ? attributes.charts : [] )
			.filter( function ( chart ) {
				var rows = chart && Array.isArray( chart.rows ) ? chart.rows : [];
				return (
					chart &&
					text( chart.title ).trim() &&
					rows.filter( function ( row ) {
						return row && text( row.label ).trim() && isValidValue( row.value );
					} ).length >= limits.minRows
				);
			} )
			.slice( 0, limits.charts );
	}

	/* Whether a tile or chart has its own source, or its own date. */
	function hasOwnSource( item ) {
		return text( item.sourceText ).trim() !== '';
	}

	function hasOwnDate( item ) {
		return text( item.asOf ).trim() !== '';
	}

	/*
	 * What the block still needs before the post can be saved: [] when nothing.
	 *
	 * The block's source is needed while a tile or chart has none of its own, and
	 * its date while one has neither a source nor a date of its own. A block with
	 * nothing to show yet needs both. This matches the server's Sanitizer.
	 */
	function missing( attributes ) {
		var needs = [];
		var tiles = usableTiles( attributes );
		var items = tiles.concat( usableCharts( attributes ) );
		var usesSource = ! items.length || ! items.every( hasOwnSource );
		var usesDate =
			! items.length ||
			! items.every( function ( item ) {
				return hasOwnSource( item ) || hasOwnDate( item );
			} );
		if ( usesSource && ! ( attributes.sourceText || '' ).trim() ) {
			needs.push( 'source' );
		}
		if ( usesDate && ! isValidAsOf( attributes.asOf ) ) {
			needs.push( 'date' );
		}
		if ( tiles.length > 0 && tiles.length < limits.minTiles ) {
			needs.push( 'tile' );
		}
		return needs;
	}

	/* The names of the tiles and charts that have their own source or date, and no valid date. */
	function undatedItems( attributes ) {
		return usableTiles( attributes )
			.concat( usableCharts( attributes ) )
			.filter( function ( item ) {
				return ( hasOwnSource( item ) || hasOwnDate( item ) ) && ! isValidAsOf( item.asOf );
			} )
			.map( function ( item ) {
				return text( item.label || item.title ).trim();
			} );
	}

	/* The block's name in notices: its heading, or a description when it has none. */
	function blockName( attributes ) {
		var heading = ( attributes.heading || '' ).trim();
		/* translators: %s: the block's heading. */
		return heading ? sprintf( __( 'The Infographic block "%s"', 'uamswp-infographic' ), heading ) : __( 'An Infographic block with no heading', 'uamswp-infographic' );
	}

	/* Why the page cannot be saved, or '' when the block has all it needs. */
	function lockMessage( attributes ) {
		var needs = missing( attributes );
		var undated = undatedItems( attributes )
			.map( function ( item ) {
				return '"' + item + '"';
			} )
			.join( ', ' );
		if ( ! undated ) {
			return needs.length ? blockMessage( attributes, needs ) : '';
		}
		if ( ! needs.length ) {
			/* translators: 1: the block's name, 2: the names of tiles and charts, each in quotation marks. */
			return sprintf( __( '%1$s needs a valid "as of" date for %2$s before this page can be saved. Set it under "Different source or date".', 'uamswp-infographic' ), blockName( attributes ), undated );
		}
		/* translators: 1: a sentence saying what the block needs, 2: the names of tiles and charts, each in quotation marks. */
		return sprintf( __( '%1$s It also needs a valid "as of" date for %2$s, under "Different source or date".', 'uamswp-infographic' ), blockMessage( attributes, needs ), undated );
	}

	function blockMessage( attributes, needs ) {
		var name = blockName( attributes );
		var noSource = needs.indexOf( 'source' ) !== -1;
		var noDate = needs.indexOf( 'date' ) !== -1;
		if ( needs.indexOf( 'tile' ) !== -1 ) {
			if ( noSource && noDate ) {
				/* translators: %s: the block's name. */
				return sprintf( __( '%s needs a second tile, a source and an "as of" date before this page can be saved.', 'uamswp-infographic' ), name );
			}
			if ( noSource ) {
				/* translators: %s: the block's name. */
				return sprintf( __( '%s needs a second tile and a source before this page can be saved.', 'uamswp-infographic' ), name );
			}
			if ( noDate ) {
				/* translators: %s: the block's name. */
				return sprintf( __( '%s needs a second tile and a valid "as of" date before this page can be saved.', 'uamswp-infographic' ), name );
			}
			/* translators: %s: the block's name. */
			return sprintf( __( '%s needs a second tile before this page can be saved. Add one, or remove the only tile.', 'uamswp-infographic' ), name );
		}
		if ( noSource && noDate ) {
			/* translators: %s: the block's name. */
			return sprintf( __( '%s needs a source and an "as of" date before this page can be saved.', 'uamswp-infographic' ), name );
		}
		if ( noSource ) {
			/* translators: %s: the block's name. */
			return sprintf( __( '%s needs a source before this page can be saved.', 'uamswp-infographic' ), name );
		}
		/* translators: %s: the block's name. */
		return sprintf( __( '%s needs a valid "as of" date before this page can be saved.', 'uamswp-infographic' ), name );
	}

	/* What a screen reader says once the block has all it needs: whether the page can be saved now. */
	function unlockedMessage( attributes ) {
		if ( ! wp.data.select( 'core/editor' ).isPostSavingLocked() ) {
			return __( 'This page can be saved now.', 'uamswp-infographic' );
		}
		/* translators: %s: the block's name. */
		return sprintf( __( '%s is ready. Something else on this page still needs attention before it can be saved.', 'uamswp-infographic' ), blockName( attributes ) );
	}

	/*
	 * Say that the page can be saved, after a block that was blocking the save
	 * goes away. A block also goes away for a moment when it is moved into
	 * another block, and when the editor switches to its code view or to
	 * another post, so this waits and then checks that it was deleted.
	 */
	function speakIfRemoved( clientId ) {
		var editor = wp.data.select( 'core/editor' );
		var postId = editor.getCurrentPostId();
		setTimeout( function () {
			var deleted = editor.getCurrentPostId() === postId && ! wp.data.select( 'core/block-editor' ).getBlock( clientId );
			if ( deleted && ! editor.isPostSavingLocked() ) {
				wp.a11y.speak( __( 'This page can be saved now.', 'uamswp-infographic' ) );
			}
		}, 1000 );
	}

	/* A copy of the list with one item replaced, removed or moved. */
	function replaced( list, index, item ) {
		var copy = list.slice();
		copy[ index ] = item;
		return copy;
	}

	function removed( list, index ) {
		var copy = list.slice();
		copy.splice( index, 1 );
		return copy;
	}

	function moved( list, from, to ) {
		var copy = list.slice();
		var item = copy.splice( from, 1 )[ 0 ];
		copy.splice( to, 0, item );
		return copy;
	}

	/* Text for a field that may hold a number or nothing. */
	function text( value ) {
		return value === undefined || value === null ? '' : String( value );
	}

	/*
	 * The add, remove and move buttons for one item. Their visible text is short;
	 * their names include the item, so a screen reader user knows which one acts.
	 */
	function ItemButtons( props ) {
		var name = props.name;
		return el(
			'div',
			{ className: 'uamswp-ig-editor__buttons' },
			el(
				components.Button,
				{
					id: props.idPrefix + '-up',
					variant: 'secondary',
					size: 'compact',
					disabled: props.index === 0,
					accessibleWhenDisabled: true,
					/* translators: %s: the item's name. */
					label: sprintf( __( 'Move up: %s', 'uamswp-infographic' ), name ),
					showTooltip: false,
					onClick: props.onUp,
				},
				__( 'Move up', 'uamswp-infographic' )
			),
			el(
				components.Button,
				{
					id: props.idPrefix + '-down',
					variant: 'secondary',
					size: 'compact',
					disabled: props.index === props.count - 1,
					accessibleWhenDisabled: true,
					/* translators: %s: the item's name. */
					label: sprintf( __( 'Move down: %s', 'uamswp-infographic' ), name ),
					showTooltip: false,
					onClick: props.onDown,
				},
				__( 'Move down', 'uamswp-infographic' )
			),
			el(
				components.Button,
				{
					id: props.idPrefix + '-remove',
					variant: 'secondary',
					size: 'compact',
					isDestructive: true,
					/* translators: %s: the item's name. */
					label: sprintf( __( 'Remove: %s', 'uamswp-infographic' ), name ),
					showTooltip: false,
					onClick: props.onRemove,
				},
				__( 'Remove', 'uamswp-infographic' )
			)
		);
	}

	/* An add button, disabled with a reason at the limit. */
	function AddButton( props ) {
		var atLimit = props.count >= props.max;
		return el(
			'div',
			{ className: 'uamswp-ig-editor__add' },
			el(
				components.Button,
				{
					id: props.id,
					variant: 'primary',
					disabled: atLimit,
					accessibleWhenDisabled: true,
					'aria-describedby': atLimit ? props.id + '-limit' : undefined,
					onClick: props.onAdd,
				},
				props.label
			),
			atLimit ? el( 'p', { id: props.id + '-limit', className: 'uamswp-ig-editor__limit' }, props.limitText ) : null
		);
	}

	/* An "as of" field: its help text becomes the error while the date typed is not a real one. */
	function AsOfControl( props ) {
		var value = text( props.value );
		var valid = ! value.trim() || isValidAsOf( value );
		var error = __( 'Not a real date. Use YYYY-MM-DD (2026-12-11), or YYYY-MM (2026-12) for a whole month.', 'uamswp-infographic' );
		return el(
			components.TextControl,
			withSize( {
				id: props.id,
				label: __( 'As of', 'uamswp-infographic' ),
				help: valid ? props.help : error,
				placeholder: 'YYYY-MM-DD',
				value: value,
				'aria-invalid': valid ? undefined : true,
				onChange: props.onChange,
				// Spoken on leaving the field, not on each key, because a date is not real until it is finished.
				onBlur: function () {
					if ( ! valid ) {
						wp.a11y.speak( error );
					}
				},
			} )
		);
	}

	/* An arrow drawn here because the icon font is not loaded in the editor canvas. */
	function chevron( open ) {
		return el(
			'svg',
			{ width: 24, height: 24, viewBox: '0 0 24 24', 'aria-hidden': true, focusable: false },
			el( 'path', { d: open ? 'M6.5 14.5 12 9.5l5.5 5' : 'M6.5 9.5 12 14.5l5.5-5', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5 } )
		);
	}

	/*
	 * A tile's or chart's own source and date, behind a button that says whether
	 * anything is filled in. It starts open when something is.
	 */
	function ItemSource( props ) {
		var item = props.item;
		var id = props.idPrefix + '-source';
		var filled = hasOwnSource( item ) || hasOwnDate( item ) || text( item.sourceUrl ).trim() !== '';
		var state = useState( filled );
		var open = state[ 0 ];
		var label = filled ? __( 'Different source or date (filled in)', 'uamswp-infographic' ) : __( 'Different source or date', 'uamswp-infographic' );

		return el(
			'div',
			{ className: 'uamswp-ig-editor__source' },
			el(
				components.Button,
				{
					id: id + '-toggle',
					variant: 'tertiary',
					size: 'compact',
					icon: chevron( open ),
					'aria-expanded': open,
					'aria-controls': open ? id : undefined,
					/* translators: 1: the button's text, 2: the item's name. */
					label: sprintf( __( '%1$s: %2$s', 'uamswp-infographic' ), label, props.name ),
					showTooltip: false,
					onClick: function () {
						state[ 1 ]( ! open );
					},
				},
				label
			),
			open
				? el(
						'div',
						{ id: id, className: 'uamswp-ig-editor__source-fields' },
						el(
							'p',
							{ className: 'uamswp-ig-editor__help' },
							__( 'Only for numbers the block\'s source and date do not cover. To change the date alone, fill in only the date.', 'uamswp-infographic' )
						),
						el(
							components.TextControl,
							withSize( {
								id: id + '-text',
								label: __( 'Source', 'uamswp-infographic' ),
								help: __( 'Leave empty to use the block\'s source.', 'uamswp-infographic' ),
								value: text( item.sourceText ),
								onChange: function ( value ) {
									props.onChange( 'sourceText', value );
								},
							} )
						),
						el(
							components.TextControl,
							withSize( {
								id: id + '-url',
								label: __( 'Source link (optional)', 'uamswp-infographic' ),
								help: __( 'A web address starting with https://.', 'uamswp-infographic' ),
								type: 'url',
								value: text( item.sourceUrl ),
								onChange: function ( value ) {
									props.onChange( 'sourceUrl', value );
								},
							} )
						),
						el( AsOfControl, {
							id: id + '-date',
							help: __( 'As YYYY-MM-DD (2026-12-11), or YYYY-MM (2026-12) for a whole month. Required when you fill in a source here.', 'uamswp-infographic' ),
							value: item.asOf,
							onChange: function ( value ) {
								props.onChange( 'asOf', value );
							},
						} )
				  )
				: null
		);
	}

	/* What a screen reader says after a move: the item and where it is now, counting from 1. */
	function movedMessage( name, index, count ) {
		/* translators: 1: the item's name, 2: its new position, 3: how many items there are. */
		return sprintf( __( '%1$s moved to position %2$d of %3$d.', 'uamswp-infographic' ), name, index + 1, count );
	}

	/*
	 * Move focus to an element of the block's editing form after the next render,
	 * by id, and then speak a message when one is given. It is spoken after the
	 * focus moves, so the newly focused element's name does not cut it off.
	 * The form renders in the editor canvas, which is an iframe, so the element is
	 * found through the form's own document.
	 */
	function useFocusAfterRender( rootRef ) {
		var state = useState( null );
		var target = state[ 0 ];
		var setTarget = state[ 1 ];

		useEffect(
			function () {
				if ( ! target || ! rootRef.current ) {
					return;
				}
				var node = rootRef.current.ownerDocument.getElementById( target.id );
				if ( node ) {
					node.focus();
				}
				if ( target.message ) {
					wp.a11y.speak( target.message );
				}
				setTarget( null );
			},
			[ target ]
		);

		return function ( id, message ) {
			setTarget( { id: id, message: message } );
		};
	}

	function TilesEditor( props ) {
		var tiles = Array.isArray( props.attributes.tiles ) ? props.attributes.tiles : [];
		var prefix = props.prefix;
		var focus = props.focus;
		var addId = prefix + '-add-tile';
		// Counts moves and removes: each one redraws the source sections, which are open or closed by position.
		var order = useState( 0 );

		function reorder( next ) {
			props.setAttributes( { tiles: next } );
			order[ 1 ]( order[ 0 ] + 1 );
		}

		function update( index, key, value ) {
			var tile = Object.assign( {}, tiles[ index ] );
			tile[ key ] = value;
			props.setAttributes( { tiles: replaced( tiles, index, tile ) } );
		}

		function name( tile, index ) {
			/* translators: %d: the tile's position. */
			return ( tile.label || '' ).trim() || sprintf( __( 'Tile %d', 'uamswp-infographic' ), index + 1 );
		}

		return el(
			'div',
			{ className: 'uamswp-ig-editor__group', role: 'group', 'aria-labelledby': prefix + '-tiles-heading' },
			el( 'h3', { id: prefix + '-tiles-heading', className: 'uamswp-ig-editor__group-title' }, __( 'Tiles', 'uamswp-infographic' ) ),
			el(
				'p',
				{ className: 'uamswp-ig-editor__help' },
				/* translators: %d: the most tiles a block shows. */
				sprintf( __( 'A big number and what it counts. Up to %d tiles.', 'uamswp-infographic' ), limits.tiles )
			),
			tiles.map( function ( tile, index ) {
				var id = prefix + '-tile-' + index;
				var itemName = name( tile, index );
				return el(
					'fieldset',
					{ key: index, className: 'uamswp-ig-editor__item' },
					el( 'legend', null, itemName ),
					el(
						components.TextControl,
						withSize( {
							id: id + '-value',
							label: __( 'Value', 'uamswp-infographic' ),
							help: __( 'Shown as typed: "1,652", "No. 1", "1 in 5", "$2.7 million".', 'uamswp-infographic' ),
							value: text( tile.value ),
							onChange: function ( value ) {
								update( index, 'value', value );
							},
						} )
					),
					el(
						components.TextControl,
						withSize( {
							id: id + '-label',
							label: __( 'Label', 'uamswp-infographic' ),
							help: __( 'What the value counts. It reads after the value: "62 programs".', 'uamswp-infographic' ),
							value: text( tile.label ),
							onChange: function ( value ) {
								update( index, 'label', value );
							},
						} )
					),
					el(
						components.TextControl,
						withSize( {
							id: id + '-detail',
							label: __( 'Detail (optional)', 'uamswp-infographic' ),
							value: text( tile.detail ),
							onChange: function ( value ) {
								update( index, 'detail', value );
							},
						} )
					),
					el( ItemSource, {
						key: 'source-' + order[ 0 ],
						idPrefix: id,
						name: itemName,
						item: tile,
						onChange: function ( key, value ) {
							update( index, key, value );
						},
					} ),
					el( ItemButtons, {
						idPrefix: id,
						name: itemName,
						index: index,
						count: tiles.length,
						onUp: function () {
							reorder( moved( tiles, index, index - 1 ) );
							focus( prefix + '-tile-' + ( index - 1 ) + '-up', movedMessage( itemName, index - 1, tiles.length ) );
						},
						onDown: function () {
							reorder( moved( tiles, index, index + 1 ) );
							focus( prefix + '-tile-' + ( index + 1 ) + '-down', movedMessage( itemName, index + 1, tiles.length ) );
						},
						onRemove: function () {
							reorder( removed( tiles, index ) );
							focus( index > 0 ? prefix + '-tile-' + ( index - 1 ) + '-value' : addId );
						},
					} )
				);
			} ),
			el( AddButton, {
				id: addId,
				label: __( 'Add a tile', 'uamswp-infographic' ),
				count: tiles.length,
				max: limits.tiles,
				/* translators: %d: the most tiles a block shows. */
				limitText: sprintf( __( 'A block shows at most %d tiles.', 'uamswp-infographic' ), limits.tiles ),
				onAdd: function () {
					props.setAttributes( { tiles: tiles.concat( [ { value: '', label: '', detail: '' } ] ) } );
					focus( prefix + '-tile-' + tiles.length + '-value' );
				},
			} )
		);
	}

	function RowsEditor( props ) {
		var rows = props.rows;
		var prefix = props.prefix;
		var focus = props.focus;
		var addId = prefix + '-add-row';

		function update( index, key, value ) {
			var row = Object.assign( {}, rows[ index ] );
			row[ key ] = value;
			props.onChange( replaced( rows, index, row ) );
		}

		function name( row, index ) {
			/* translators: 1: the row's position, 2: the chart's name. */
			var fallback = sprintf( __( 'Row %1$d of %2$s', 'uamswp-infographic' ), index + 1, props.chartName );
			return ( row.label || '' ).trim() ? row.label.trim() + ' (' + props.chartName + ')' : fallback;
		}

		return el(
			Fragment,
			null,
			rows.map( function ( row, index ) {
				var id = prefix + '-row-' + index;
				var itemName = name( row, index );
				return el(
					'fieldset',
					{ key: index, className: 'uamswp-ig-editor__item uamswp-ig-editor__row' },
					el( 'legend', null, itemName ),
					el(
						components.TextControl,
						withSize( {
							id: id + '-label',
							label: __( 'Label', 'uamswp-infographic' ),
							value: text( row.label ),
							onChange: function ( value ) {
								update( index, 'label', value );
							},
						} )
					),
					el(
						components.TextControl,
						withSize( {
							id: id + '-value',
							label: __( 'Value', 'uamswp-infographic' ),
							help: __( 'A number of 0 or more. The bar is drawn from it.', 'uamswp-infographic' ),
							type: 'text',
							inputMode: 'decimal',
							value: text( row.value ),
							onChange: function ( value ) {
								update( index, 'value', value );
							},
						} )
					),
					el(
						components.TextControl,
						withSize( {
							id: id + '-display',
							label: __( 'Show instead (optional)', 'uamswp-infographic' ),
							help: __( 'Text shown in place of the formatted value, such as "$2.7 million".', 'uamswp-infographic' ),
							value: text( row.display ),
							onChange: function ( value ) {
								update( index, 'display', value );
							},
						} )
					),
					el( ItemButtons, {
						idPrefix: id,
						name: itemName,
						index: index,
						count: rows.length,
						onUp: function () {
							props.onChange( moved( rows, index, index - 1 ) );
							focus( prefix + '-row-' + ( index - 1 ) + '-up', movedMessage( itemName, index - 1, rows.length ) );
						},
						onDown: function () {
							props.onChange( moved( rows, index, index + 1 ) );
							focus( prefix + '-row-' + ( index + 1 ) + '-down', movedMessage( itemName, index + 1, rows.length ) );
						},
						onRemove: function () {
							props.onChange( removed( rows, index ) );
							focus( index > 0 ? prefix + '-row-' + ( index - 1 ) + '-label' : addId );
						},
					} )
				);
			} ),
			el( AddButton, {
				id: addId,
				/* translators: %s: the chart's name. */
				label: sprintf( __( 'Add a row to %s', 'uamswp-infographic' ), props.chartName ),
				count: rows.length,
				max: limits.rows,
				/* translators: %d: the most rows a chart shows. */
				limitText: sprintf( __( 'A chart shows at most %d rows.', 'uamswp-infographic' ), limits.rows ),
				onAdd: function () {
					props.onChange( rows.concat( [ { label: '', value: '', display: '' } ] ) );
					focus( prefix + '-row-' + rows.length + '-label' );
				},
			} )
		);
	}

	function ChartsEditor( props ) {
		var charts = Array.isArray( props.attributes.charts ) ? props.attributes.charts : [];
		var prefix = props.prefix;
		var focus = props.focus;
		var addId = prefix + '-add-chart';
		// As in TilesEditor.
		var order = useState( 0 );

		function reorder( next ) {
			props.setAttributes( { charts: next } );
			order[ 1 ]( order[ 0 ] + 1 );
		}

		function update( index, key, value ) {
			var chart = Object.assign( {}, charts[ index ] );
			chart[ key ] = value;
			props.setAttributes( { charts: replaced( charts, index, chart ) } );
		}

		function name( chart, index ) {
			/* translators: %d: the chart's position. */
			return ( chart.title || '' ).trim() || sprintf( __( 'Chart %d', 'uamswp-infographic' ), index + 1 );
		}

		return el(
			'div',
			{ className: 'uamswp-ig-editor__group', role: 'group', 'aria-labelledby': prefix + '-charts-heading' },
			el( 'h3', { id: prefix + '-charts-heading', className: 'uamswp-ig-editor__group-title' }, __( 'Bar charts', 'uamswp-infographic' ) ),
			el(
				'p',
				{ className: 'uamswp-ig-editor__help' },
				/* translators: 1: the most charts a block shows, 2: the fewest rows a chart needs, 3: the most rows a chart shows. */
				sprintf( __( 'Up to %1$d charts, each with %2$d to %3$d rows. Bars start at zero; each row shows its value as text.', 'uamswp-infographic' ), limits.charts, limits.minRows, limits.rows )
			),
			charts.map( function ( chart, index ) {
				var id = prefix + '-chart-' + index;
				var chartName = name( chart, index );
				var rows = Array.isArray( chart.rows ) ? chart.rows : [];
				return el(
					'fieldset',
					{ key: index, className: 'uamswp-ig-editor__item uamswp-ig-editor__chart' },
					el( 'legend', null, chartName ),
					el(
						components.TextControl,
						withSize( {
							id: id + '-title',
							label: __( 'Title', 'uamswp-infographic' ),
							value: text( chart.title ),
							onChange: function ( value ) {
								update( index, 'title', value );
							},
						} )
					),
					el(
						components.SelectControl,
						withSize( {
							id: id + '-unit',
							label: __( 'Values are', 'uamswp-infographic' ),
							value: offered( chart.unit, units, 'number' ),
							options: units,
							onChange: function ( value ) {
								update( index, 'unit', value );
							},
						} )
					),
					el(
						components.SelectControl,
						withSize( {
							id: id + '-sort',
							label: __( 'Order', 'uamswp-infographic' ),
							value: offered( chart.sort, sorts, 'entered' ),
							options: sorts,
							onChange: function ( value ) {
								update( index, 'sort', value );
							},
						} )
					),
					el(
						components.TextControl,
						withSize( {
							id: id + '-label-heading',
							label: __( 'Name of the label column, for screen readers', 'uamswp-infographic' ),
							help: __( 'Such as "College". Leave empty for "Item".', 'uamswp-infographic' ),
							value: text( chart.labelHeading ),
							onChange: function ( value ) {
								update( index, 'labelHeading', value );
							},
						} )
					),
					el(
						components.TextControl,
						withSize( {
							id: id + '-value-heading',
							label: __( 'Name of the value column, for screen readers', 'uamswp-infographic' ),
							help: __( 'Such as "Programs". Leave empty for "Value".', 'uamswp-infographic' ),
							value: text( chart.valueHeading ),
							onChange: function ( value ) {
								update( index, 'valueHeading', value );
							},
						} )
					),
					el( RowsEditor, {
						rows: rows,
						prefix: id,
						focus: focus,
						chartName: chartName,
						onChange: function ( next ) {
							update( index, 'rows', next );
						},
					} ),
					el( ItemSource, {
						key: 'source-' + order[ 0 ],
						idPrefix: id,
						name: chartName,
						item: chart,
						onChange: function ( key, value ) {
							update( index, key, value );
						},
					} ),
					el( ItemButtons, {
						idPrefix: id,
						name: chartName,
						index: index,
						count: charts.length,
						onUp: function () {
							reorder( moved( charts, index, index - 1 ) );
							focus( prefix + '-chart-' + ( index - 1 ) + '-up', movedMessage( chartName, index - 1, charts.length ) );
						},
						onDown: function () {
							reorder( moved( charts, index, index + 1 ) );
							focus( prefix + '-chart-' + ( index + 1 ) + '-down', movedMessage( chartName, index + 1, charts.length ) );
						},
						onRemove: function () {
							reorder( removed( charts, index ) );
							focus( index > 0 ? prefix + '-chart-' + ( index - 1 ) + '-title' : addId );
						},
					} )
				);
			} ),
			el( AddButton, {
				id: addId,
				label: __( 'Add a chart', 'uamswp-infographic' ),
				count: charts.length,
				max: limits.charts,
				/* translators: %d: the most charts a block shows. */
				limitText: sprintf( __( 'A block shows at most %d charts.', 'uamswp-infographic' ), limits.charts ),
				onAdd: function () {
					props.setAttributes( {
						charts: charts.concat( [
							{
								title: '',
								unit: 'number',
								sort: 'entered',
								labelHeading: '',
								valueHeading: '',
								rows: [
									{ label: '', value: '', display: '' },
									{ label: '', value: '', display: '' },
								],
							},
						] ),
					} );
					focus( prefix + '-chart-' + charts.length + '-title' );
				},
			} )
		);
	}

	function Sidebar( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		return el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Heading and intro', 'uamswp-infographic' ) },
				el(
					components.TextControl,
					withSize( {
						label: __( 'Heading', 'uamswp-infographic' ),
						value: attributes.heading || '',
						onChange: function ( value ) {
							setAttributes( { heading: value } );
						},
					} )
				),
				el(
					components.SelectControl,
					withSize( {
						label: __( 'Heading level', 'uamswp-infographic' ),
						help: __( 'Match the page outline: H2 under the page title, H3 inside an H2 section.', 'uamswp-infographic' ),
						value: String( attributes.headingLevel || 2 ),
						options: [ 2, 3, 4, 5 ].map( function ( level ) {
							return { value: String( level ), label: 'H' + level };
						} ),
						onChange: function ( value ) {
							setAttributes( { headingLevel: Number( value ) } );
						},
					} )
				),
				el(
					components.ToggleControl,
					{
						__nextHasNoMarginBottom: true,
						label: __( 'Hide the heading visually', 'uamswp-infographic' ),
						help: __( 'Screen readers still read it, and it still names the block.', 'uamswp-infographic' ),
						checked: attributes.hideHeading === true,
						onChange: function ( value ) {
							setAttributes( { hideHeading: value } );
						},
					}
				),
				el(
					components.TextareaControl,
					{
						__nextHasNoMarginBottom: true,
						label: __( 'Intro (optional)', 'uamswp-infographic' ),
						help: __( 'One short paragraph. Links, bold and italic are kept.', 'uamswp-infographic' ),
						value: attributes.intro || '',
						onChange: function ( value ) {
							setAttributes( { intro: value } );
						},
					}
				)
			),
			el(
				components.PanelBody,
				{ title: __( 'Source and date', 'uamswp-infographic' ) },
				el(
					'p',
					null,
					__( 'Required, unless every tile and chart has its own. Shown under the numbers as "Source: Name, as of Dec. 11, 2026." Update the date whenever you update a number.', 'uamswp-infographic' )
				),
				el(
					components.TextControl,
					withSize( {
						label: __( 'Source', 'uamswp-infographic' ),
						help: __( 'Who the numbers come from, such as "UAMS Office of the Registrar".', 'uamswp-infographic' ),
						value: attributes.sourceText || '',
						onChange: function ( value ) {
							setAttributes( { sourceText: value } );
						},
					} )
				),
				el(
					components.TextControl,
					withSize( {
						label: __( 'Source link (optional)', 'uamswp-infographic' ),
						help: __( 'A web address starting with https://.', 'uamswp-infographic' ),
						type: 'url',
						value: attributes.sourceUrl || '',
						onChange: function ( value ) {
							setAttributes( { sourceUrl: value } );
						},
					} )
				),
				el( AsOfControl, {
					help: __( 'The date the numbers were true, as YYYY-MM-DD (2026-12-11), or YYYY-MM (2026-12) for a whole month.', 'uamswp-infographic' ),
					value: attributes.asOf,
					onChange: function ( value ) {
						setAttributes( { asOf: value } );
					},
				} )
			),
			el(
				components.PanelBody,
				{ title: __( 'Link under the numbers (optional)', 'uamswp-infographic' ), initialOpen: false },
				el(
					components.TextControl,
					withSize( {
						label: __( 'Text above the button (optional)', 'uamswp-infographic' ),
						help: __( 'One short line, such as "Want to know more about our programs?"', 'uamswp-infographic' ),
						value: attributes.moreText || '',
						onChange: function ( value ) {
							setAttributes( { moreText: value } );
						},
					} )
				),
				el(
					components.TextControl,
					withSize( {
						label: __( 'Button text', 'uamswp-infographic' ),
						help: __( 'Say where the link goes, such as "See all programs".', 'uamswp-infographic' ),
						value: attributes.moreButtonText || '',
						onChange: function ( value ) {
							setAttributes( { moreButtonText: value } );
						},
					} )
				),
				el(
					components.TextControl,
					withSize( {
						label: __( 'Button link', 'uamswp-infographic' ),
						help: __( 'A web address starting with https://.', 'uamswp-infographic' ),
						type: 'url',
						value: attributes.moreButtonUrl || '',
						onChange: function ( value ) {
							setAttributes( { moreButtonUrl: value } );
						},
					} )
				),
				el(
					components.TextControl,
					withSize( {
						label: __( 'Extra words for screen readers (optional)', 'uamswp-infographic' ),
						help: __( 'Read right after the button text. If the button says "Learn more", type "about graduate programs".', 'uamswp-infographic' ),
						value: attributes.moreButtonDescription || '',
						onChange: function ( value ) {
							setAttributes( { moreButtonDescription: value } );
						},
					} )
				)
			),
			el(
				components.PanelBody,
				{ title: __( 'Width and background', 'uamswp-infographic' ), initialOpen: false },
				el(
					components.SelectControl,
					withSize( {
						label: __( 'Content width', 'uamswp-infographic' ),
						help: __( 'The background always runs the full width of the page. The content stops at this width.', 'uamswp-infographic' ),
						value: offered( attributes.contentWidth, widths, 'wide' ),
						options: widths,
						onChange: function ( value ) {
							setAttributes( { contentWidth: value } );
						},
					} )
				),
				el(
					components.SelectControl,
					withSize( {
						label: __( 'Background color', 'uamswp-infographic' ),
						help: __( 'Auto alternates white and gray with the UAMS blocks next to it. The colors come from the UAMS 2020 theme.', 'uamswp-infographic' ),
						value: offered( attributes.backgroundColor, backgrounds, 'bg-auto' ),
						options: backgrounds,
						onChange: function ( value ) {
							setAttributes( { backgroundColor: value } );
						},
					} )
				)
			)
		);
	}

	/*
	 * Lock saving while a number has no source or no date, or there is only one tile,
	 * with a notice that names the block. Only the post editor has the lock; elsewhere this does nothing.
	 */
	function useSaveLock( clientId, attributes ) {
		var key = 'uamswp-infographic-' + clientId;
		var message = lockMessage( attributes );
		var previous = useRef( message );

		useEffect(
			function () {
				var wasLocked = previous.current !== '';
				previous.current = message;

				var editor = wp.data.dispatch( 'core/editor' );
				var notices = wp.data.dispatch( 'core/notices' );
				if ( ! editor || typeof editor.lockPostSaving !== 'function' ) {
					return;
				}
				if ( message ) {
					editor.lockPostSaving( key );
					if ( notices ) {
						notices.createNotice( 'warning', message, { id: key, isDismissible: false } );
					}
				} else {
					editor.unlockPostSaving( key );
					if ( notices ) {
						notices.removeNotice( key );
					}
					if ( wasLocked ) {
						// Wait for a pause: a date is valid for a moment at YYYY-MM while a full one is typed.
						var timer = setTimeout( function () {
							wp.a11y.speak( unlockedMessage( attributes ) );
						}, 1000 );
						return function () {
							clearTimeout( timer );
						};
					}
				}
			},
			[ message ]
		);

		useEffect( function () {
			return function () {
				var editor = wp.data.dispatch( 'core/editor' );
				var notices = wp.data.dispatch( 'core/notices' );
				if ( editor && typeof editor.unlockPostSaving === 'function' ) {
					editor.unlockPostSaving( key );
				}
				if ( notices ) {
					notices.removeNotice( key );
				}
				if ( previous.current !== '' ) {
					speakIfRemoved( clientId );
				}
			};
		}, [] );

		return message;
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var blockProps = blockEditor.useBlockProps( { className: 'uamswp-ig-editor-wrap' } );
		var formRef = useRef( null );
		var focus = useFocusAfterRender( formRef );
		var prefix = 'uamswp-ig-' + props.clientId;
		var lockMessageText = useSaveLock( props.clientId, attributes );
		var empty = ! ( attributes.tiles || [] ).length && ! ( attributes.charts || [] ).length;

		return el(
			'div',
			blockProps,
			el( Sidebar, props ),
			lockMessageText ? el( components.Notice, { status: 'warning', isDismissible: false }, lockMessageText ) : null,
			props.isSelected
				? el(
						'div',
						{ className: 'uamswp-ig-editor', ref: formRef },
						empty ? el( 'p', { className: 'uamswp-ig-editor__empty' }, __( 'Add a tile or a chart.', 'uamswp-infographic' ) ) : null,
						el( TilesEditor, { attributes: attributes, setAttributes: props.setAttributes, prefix: prefix, focus: focus } ),
						el( ChartsEditor, { attributes: attributes, setAttributes: props.setAttributes, prefix: prefix, focus: focus } )
				  )
				: null,
			el(
				components.Disabled,
				null,
				/*
				 * No skipBlockSupportAttributes: it drops every attribute named backgroundColor,
				 * this block's own included, and the preview would always show Auto.
				 *
				 * POST, because the default GET puts every attribute in the address, and a
				 * full block's address is longer than most servers accept.
				 */
				el( ServerSideRender, { block: 'uamswp/infographic', attributes: attributes, httpMethod: 'POST' } )
			)
		);
	}

	wp.blocks.registerBlockType( 'uamswp/infographic', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
