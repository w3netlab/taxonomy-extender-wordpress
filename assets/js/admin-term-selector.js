( function () {
	'use strict';

	function getSelector( target ) {
		return target && target.closest ? target.closest( '[data-taxext-term-selector]' ) : null;
	}

	document.addEventListener( 'input', function ( event ) {
		if ( ! event.target.matches( '[data-taxext-term-search]' ) ) {
			return;
		}

		var selector = getSelector( event.target );
		var query = event.target.value.toLowerCase().trim();
		var visible = 0;

		if ( ! selector ) {
			return;
		}

		selector.querySelectorAll( '[data-taxext-term-item]' ).forEach( function ( item ) {
			var termName = ( item.getAttribute( 'data-term-name' ) || '' ).toLowerCase();
			var matches = ! query || termName.indexOf( query ) !== -1;
			item.hidden = ! matches;
			if ( matches ) {
				visible += 1;
			}
		} );

		var empty = selector.querySelector( '[data-taxext-term-empty]' );
		if ( empty ) {
			empty.hidden = visible !== 0;
		}
	} );

	// Enter in the search field must not submit the widget form.
	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' && event.target.matches && event.target.matches( '[data-taxext-term-search]' ) ) {
			event.preventDefault();
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var selector = getSelector( event.target );

		if ( ! selector ) {
			return;
		}

		if ( event.target.matches( '[data-taxext-select-visible]' ) ) {
			event.preventDefault();
			selector.querySelectorAll( '[data-taxext-term-item]:not([hidden]) input[type="checkbox"]' ).forEach( function ( checkbox ) {
				checkbox.checked = true;
				checkbox.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
		}

		if ( event.target.matches( '[data-taxext-clear-all]' ) ) {
			event.preventDefault();
			selector.querySelectorAll( '[data-taxext-term-item] input[type="checkbox"]' ).forEach( function ( checkbox ) {
				checkbox.checked = false;
				checkbox.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
		}
	} );
}() );
