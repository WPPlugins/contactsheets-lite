/**
 * The Pro popup for the Pro features shown locked in Lite, in the design of WPSyncSheets For
 * WooCommerce Lite's Pro popup.
 *
 * Any element with data-wpsslc-pro="<feature key>" opens it (click, or Enter / Space on a focusable
 * one). The popup names that feature ("Unlock <feature> with Pro") and lists other Pro features; its
 * "Buy Pro" opens the pricing in a new tab. Every text goes in through textContent. No dependencies.
 *
 * @package contactsheets-lite
 */
( function () {
	'use strict';

	var data = window.wpsslcProFeatures || { features: {}, i18n: {} };
	var i18n = data.i18n || {};
	var ALSO = 5;
	var ICON_CHECK = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" focusable="false"><circle cx="10" cy="10" r="10" fill="currentColor" opacity=".14"/><path d="M6 10.2l2.6 2.6L14 7.4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var modal = null;
	var lastFocus = null;

	function text( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function focusables() {
		return Array.prototype.filter.call(
			modal.querySelectorAll( 'a[href], button:not([disabled])' ),
			function ( el ) {
				return el.offsetWidth > 0 || el.offsetHeight > 0;
			}
		);
	}

	// The sentence under the title, with the plugin's name in blue on one line.
	function lead( node, sentence ) {
		var at = sentence.indexOf( '%2$s' );
		node.textContent = '';
		if ( -1 === at ) {
			node.textContent = sentence;
			return;
		}
		var product = document.createElement( 'strong' );
		product.className = 'wpsslc-pro-modal__product';
		product.textContent = text( 'product', 'WPSyncSheets For Contact Form 7 Pro' );
		node.appendChild( document.createTextNode( sentence.slice( 0, at ) ) );
		node.appendChild( product );
		node.appendChild( document.createTextNode( sentence.slice( at + 4 ) ) );
	}

	function close() {
		if ( ! modal || modal.hidden ) {
			return;
		}
		modal.classList.remove( 'is-open' );
		modal.hidden = true;
		document.documentElement.classList.remove( 'wpsslc-pro-modal-open' );
		if ( lastFocus && 'function' === typeof lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function open( key, opener ) {
		modal = modal || document.getElementById( 'wpsslc-pro-modal' );
		if ( ! modal ) {
			return false;
		}
		var feature = data.features[ key ];
		var name = feature ? feature[ 0 ] : '';

		modal.querySelector( '.wpsslc-pro-modal__title' ).textContent = name
			? text( 'titleNamed', 'Unlock %s with Pro' ).replace( '%s', name )
			: text( 'title', 'Unlock this feature with Pro' );
		lead(
			modal.querySelector( '.wpsslc-pro-modal__text' ),
			name
				? text( 'leadNamed', '%1$s is available in %2$s. Upgrade to use it, along with every other Pro feature.' ).replace( '%1$s', name )
				: text( 'lead', 'This feature is available in %2$s. Upgrade to use it, along with every other Pro feature.' )
		);

		// The other Pro features, the clicked one left out.
		var list = modal.querySelector( '[data-wpsslc-pro-list]' );
		list.textContent = '';
		Object.keys( data.features ).filter( function ( other ) {
			return other !== key;
		} ).slice( 0, ALSO ).forEach( function ( other ) {
			var li = document.createElement( 'li' );
			var icon = document.createElement( 'span' );
			icon.className = 'wpsslc-pro-modal__svg';
			icon.setAttribute( 'aria-hidden', 'true' );
			icon.innerHTML = ICON_CHECK; // A static icon written above, never page or server text.
			var label = document.createElement( 'span' );
			label.textContent = data.features[ other ][ 1 ];
			li.appendChild( icon );
			li.appendChild( label );
			list.appendChild( li );
		} );

		lastFocus = opener || document.activeElement;
		modal.hidden = false;
		document.documentElement.classList.add( 'wpsslc-pro-modal-open' );
		window.requestAnimationFrame( function () {
			modal.classList.add( 'is-open' );
			var buy = modal.querySelector( '[data-wpsslc-pro-buy]' );
			( buy || modal.querySelector( '.wpsslc-pro-modal__dialog' ) ).focus();
		} );
		return true;
	}

	// On window, in the capture phase: before any listener on the document. Other WPSyncSheets plugins
	// (WooCommerce Lite) catch clicks on .disabled-pro-version for their own Pro popup on every admin
	// page; this plugin's locked controls carry that class too, so this popup must answer them first.
	window.addEventListener(
		'click',
		function ( e ) {
			var target = e.target && e.target.closest ? e.target : null;
			if ( ! target ) {
				return;
			}
			if ( modal && ! modal.hidden ) {
				if ( target === modal || target.closest( '[data-wpsslc-pro-close]' ) ) {
					e.preventDefault();
					close();
				} else if ( target.closest( '[data-wpsslc-pro-buy]' ) ) {
					// The link itself opens the new tab; the popup goes.
					window.setTimeout( close, 0 );
				}
				return;
			}
			var locked = target.closest( '[data-wpsslc-pro]' );
			if ( locked && open( locked.getAttribute( 'data-wpsslc-pro' ), locked ) ) {
				// A locked control does nothing else (no navigation, no toggle, no drag, no other popup).
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
			}
		},
		true
	);

	window.addEventListener( 'keydown', function ( e ) {
		if ( modal && ! modal.hidden ) {
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				close();
				return;
			}
			if ( 'Tab' === e.key ) {
				// Keep the focus inside the popup.
				var items = focusables();
				if ( ! items.length ) {
					return;
				}
				var first = items[ 0 ];
				var last = items[ items.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			}
			return;
		}
		if ( 'Enter' !== e.key && ' ' !== e.key ) {
			return;
		}
		var locked = e.target && e.target.closest ? e.target.closest( '[data-wpsslc-pro]' ) : null;
		if ( locked && 'A' !== locked.tagName && open( locked.getAttribute( 'data-wpsslc-pro' ), locked ) ) {
			e.preventDefault();
			e.stopPropagation();
			e.stopImmediatePropagation();
		}
	}, true );
}() );
