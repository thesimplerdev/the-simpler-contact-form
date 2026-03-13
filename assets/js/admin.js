/**
 * The Simpler Contact Form — Admin: form builder (add/remove/reorder fields).
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

(function () {
	'use strict';

	var list   = document.getElementById( 'the-simpler-cf-form-fields-list' );
	var tpl    = document.getElementById( 'the-simpler-cf-field-row-tpl' );
	var addBtn = document.getElementById( 'the-simpler-cf-add-field' );

	if ( ! list || ! tpl || ! addBtn ) {
		return;
	}

	function nextIndex() {
		var rows = list.querySelectorAll( '.the-simpler-cf-form-builder-row' );
		var max  = -1;
		rows.forEach( function ( row ) {
			var i = parseInt( row.getAttribute( 'data-index' ), 10 );
			if ( ! isNaN( i ) && i > max ) {
				max = i;
			}
		});
		return max + 1;
	}

	function generateId() {
		return 'tscf-' + Date.now().toString( 36 ) + '-' + Math.random().toString( 36 ).slice( 2, 6 );
	}

	function reindexRows() {
		var rows = list.querySelectorAll( '.the-simpler-cf-form-builder-row' );
		rows.forEach( function ( row, i ) {
			row.setAttribute( 'data-index', i );
			row.querySelectorAll( '[name^="the_simpler_cf_form_fields"]' ).forEach( function ( el ) {
				var name = el.getAttribute( 'name' );
				if ( ! name ) return;
				el.setAttribute( 'name', name.replace( /the_simpler_cf_form_fields\[\d+\]/, 'the_simpler_cf_form_fields[' + i + ']' ) );
			});
			var idInp = row.querySelector( 'input[name*="[id]"]' );
			if ( idInp && ! idInp.value ) {
				idInp.value = generateId();
			}
		});
	}

	function addRow() {
		var index = nextIndex();
		var html  = tpl.textContent
			.replace( /\{\{index\}\}/g, index )
			.replace( /\{\{id\}\}/g, generateId() );
		var wrap = document.createElement( 'div' );
		wrap.innerHTML = html.trim();
		var row = wrap.firstChild;
		list.appendChild( row );
		bindRow( row );
		toggleOptionsVisibility( row );
	}

	function bindRow( row ) {
		row.querySelectorAll( '.the-simpler-cf-fb-remove' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				row.remove();
				reindexRows();
			});
		});
		row.querySelectorAll( '.the-simpler-cf-fb-move-up' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var prev = row.previousElementSibling;
				if ( prev ) {
					list.insertBefore( row, prev );
					reindexRows();
				}
			});
		});
		row.querySelectorAll( '.the-simpler-cf-fb-move-down' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var next = row.nextElementSibling;
				if ( next ) {
					list.insertBefore( next, row );
					reindexRows();
				}
			});
		});
		row.querySelectorAll( '.the-simpler-cf-fb-input-type' ).forEach( function ( sel ) {
			sel.addEventListener( 'change', function () {
				toggleOptionsVisibility( row );
			});
		});
	}

	function toggleOptionsVisibility( row ) {
		var typeSel     = row.querySelector( '.the-simpler-cf-fb-input-type' );
		var optionsCell = row.querySelector( '.the-simpler-cf-fb-options' );
		if ( ! typeSel || ! optionsCell ) return;
		if ( typeSel.value === 'select' ) {
			optionsCell.classList.remove( 'the-simpler-cf-fb-options-hidden' );
		} else {
			optionsCell.classList.add( 'the-simpler-cf-fb-options-hidden' );
		}
	}

	addBtn.addEventListener( 'click', addRow );

	list.querySelectorAll( '.the-simpler-cf-form-builder-row' ).forEach( function ( row ) {
		bindRow( row );
	});

	function bindColorPair( textId, pickerId ) {
		var textInp = document.getElementById( textId );
		var picker  = document.getElementById( pickerId );
		if ( ! textInp || ! picker ) return;
		picker.addEventListener( 'input', function () {
			textInp.value = picker.value;
		});
		textInp.addEventListener( 'input', function () {
			var val = textInp.value;
			if ( /^#[0-9A-Fa-f]{6}$/.test( val ) ) {
				picker.value = val;
			}
		});
	}
	bindColorPair( 'the-simpler-cf-input-bg', 'the-simpler-cf-input-bg-picker' );
	bindColorPair( 'the-simpler-cf-label-color', 'the-simpler-cf-label-color-picker' );

	// Tab navigation
	var tabNav = document.getElementById( 'the-simpler-cf-tabs' );
	if ( tabNav ) {
		var tabs   = tabNav.querySelectorAll( '[data-tab]' );
		var panels = document.querySelectorAll( '.the-simpler-cf-tab-panel' );

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var target = tab.getAttribute( 'data-tab' );

				tabs.forEach( function ( t ) { t.classList.remove( 'nav-tab-active' ); });
				panels.forEach( function ( p ) { p.style.display = 'none'; });

				tab.classList.add( 'nav-tab-active' );
				var panel = document.getElementById( 'the-simpler-cf-tab-' + target );
				if ( panel ) {
					panel.style.display = '';
				}
			});
		});
	}
})();
