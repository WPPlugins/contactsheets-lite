/**
 * "Choose from Google Drive" for a One-Click connection (the form settings and the Setup Wizard), as
 * WPSyncSheets For Contact Form 7 Pro.
 *
 * The picker runs in a popup on the WPSyncSheets relay; when a spreadsheet is picked, the relay posts
 * it back to this site, whose callback writes it to localStorage under the key this script chose and
 * closes the popup. This script watches that key (storage event and polling), selects the pick in the
 * spreadsheet list (whose own change handler loads the sheet tabs) and confirms it under the list.
 *
 * @package contactsheets-lite
 */
( function ( $, window ) {
	'use strict';

	var settings = window.wpsslcPicker || {};
	var i18n = settings.i18n || {};
	var BUTTON = 'Choose from Google Drive';

	function busy( button, on ) {
		var $b = $( button );
		// Only the words change, so the button keeps its Drive logo.
		var $label = $b.find( '.wpsslc-sheet-picker__label' );
		if ( on ) {
			$b.data( 'wpsslc-picker-label', $label.text() ).prop( 'disabled', true ).attr( 'aria-busy', 'true' );
			$label.text( i18n.opening || 'Opening Google Drive…' );
		} else {
			$b.prop( 'disabled', false ).removeAttr( 'aria-busy' );
			if ( $b.data( 'wpsslc-picker-label' ) ) {
				$label.text( $b.data( 'wpsslc-picker-label' ) );
			}
		}
	}

	/**
	 * The notices box that belongs to a picker button (next to its spreadsheet list).
	 *
	 * @param {Element} button The picker button.
	 * @return {jQuery}
	 */
	function noticesFor( button ) {
		return $( button ).closest( '[data-wpsslc-picker-row]' ).find( '[data-wpsslc-sheet-notices]' ).first();
	}

	/**
	 * Show a notice under the spreadsheet list: a bold first line, then the others.
	 *
	 * @param {jQuery}   $box  Notices box.
	 * @param {string}   type  success | error.
	 * @param {string[]} lines Lines.
	 */
	function notice( $box, type, lines ) {
		if ( ! $box.length ) {
			window.alert( lines.join( '\n' ) );
			return;
		}
		$box.find( '.wpsslc-sheet-notice--' + type ).remove();
		var $notice = $( '<div class="wpsslc-sheet-notice" />' ).addClass( 'wpsslc-sheet-notice--' + type ).attr( 'role', 'error' === type ? 'alert' : 'status' );
		$notice.append( $( '<span class="wpsslc-sheet-notice__icon dashicons" aria-hidden="true" />' ).addClass( 'error' === type ? 'dashicons-warning' : 'dashicons-yes-alt' ) );
		var $body = $( '<div class="wpsslc-sheet-notice__body" />' );
		lines.forEach( function ( line, index ) {
			$body.append( $( '<p />' ).toggleClass( 'wpsslc-sheet-notice__title', 0 === index && lines.length > 1 ).text( line ) );
		} );
		$box.append( $notice.append( $body ) );
	}

	function watch( storageKey, popup, button, onPicked, onError ) {
		var done = false;
		var timer = null;

		function finish( raw ) {
			if ( done ) {
				return;
			}
			done = true;
			window.removeEventListener( 'storage', onStorage );
			window.clearInterval( timer );
			busy( button, false );
			try {
				window.localStorage.removeItem( storageKey );
			} catch ( e ) {}
			if ( null === raw ) {
				return; // The popup was closed without a pick.
			}
			var data = null;
			try {
				data = JSON.parse( raw );
			} catch ( e ) {}
			if ( data && data.success && data.sheet_id ) {
				onPicked( { id: String( data.sheet_id ), name: String( data.sheet_name || data.sheet_id ) } );
			} else {
				onError( i18n.failed || 'Google Drive could not be opened. Please try again.' );
			}
		}

		function onStorage( e ) {
			if ( e.key === storageKey && e.newValue ) {
				finish( e.newValue );
			}
		}

		window.addEventListener( 'storage', onStorage );
		timer = window.setInterval( function () {
			var raw = null;
			try {
				raw = window.localStorage.getItem( storageKey );
			} catch ( e ) {}
			if ( raw ) {
				finish( raw );
			} else if ( popup && popup.closed ) {
				window.clearInterval( timer );
				// One last look: the callback may have written just before the popup closed itself.
				window.setTimeout( function () {
					var last = null;
					try {
						last = window.localStorage.getItem( storageKey );
					} catch ( e ) {}
					finish( last );
				}, 400 );
			}
		}, 700 );
	}

	/**
	 * Open Google Picker.
	 *
	 * @param {Element}  button   The picker button.
	 * @param {Function} onPicked Called with { id, name }.
	 * @param {Function} onError  Called with a message.
	 */
	function open( button, onPicked, onError ) {
		// Open the window now, inside the click, so the browser does not block it; its address is set
		// once the server has answered.
		var width = 820;
		var height = 650;
		var left = Math.max( 0, ( window.screen.width - width ) / 2 );
		var top = Math.max( 0, ( window.screen.height - height ) / 2 );
		var popup = window.open( '', 'wpsslc_google_picker', 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',menubar=no,status=no,toolbar=no' );
		if ( ! popup ) {
			onError( i18n.blocked || 'The Google Drive window was blocked by the browser. Allow pop-ups for this site and try again.' );
			return;
		}
		try {
			popup.document.title = i18n.opening || 'Opening Google Drive…';
		} catch ( e ) {}
		busy( button, true );

		$.post( settings.ajaxurl, { action: 'wpsslc_get_picker_token', nonce: settings.nonce } )
			.done( function ( response ) {
				if ( response && response.success && response.data && response.data.popup_url ) {
					popup.location.href = response.data.popup_url;
					watch( response.data.storage_key, popup, button, onPicked, onError );
					return;
				}
				popup.close();
				busy( button, false );
				onError( ( response && response.data && response.data.message ) || i18n.failed || 'Google Drive could not be opened. Please try again.' );
			} )
			.fail( function ( xhr ) {
				popup.close();
				busy( button, false );
				var reply = xhr && xhr.responseJSON;
				onError( ( reply && reply.data && reply.data.message ) || i18n.failed || 'Google Drive could not be opened. Please try again.' );
			} );
	}

	/**
	 * Put a picked spreadsheet into the spreadsheet <select> and select it. A fresh option with the
	 * picked name replaces any old one for the same spreadsheet (e.g. "Saved spreadsheet (cannot be opened)").
	 *
	 * @param {jQuery} $select The spreadsheet list.
	 * @param {Object} sheet   { id, name }.
	 */
	window.wpsslcPickerSelect = function ( $select, sheet ) {
		if ( ! $select.length || ! sheet || ! sheet.id ) {
			return;
		}
		$select.find( 'option' ).filter( function () {
			return this.value === sheet.id;
		} ).remove();
		var $new = $select.find( 'option[value="new"]' );
		var option = new window.Option( sheet.name, sheet.id, true, true );
		if ( $new.length ) {
			$new.before( option );
		} else {
			$select.append( option );
		}
		$select.val( sheet.id ).trigger( 'change' );
	};

	// Any button with data-wpsslc-picker-target="<select>" opens the picker and selects the pick in that list.
	$( document ).on( 'click', '[data-wpsslc-picker-target]', function ( e ) {
		e.preventDefault();
		var button = this;
		var $select = $( $( button ).attr( 'data-wpsslc-picker-target' ) );
		var $box = noticesFor( button );
		open(
			button,
			function ( sheet ) {
				$box.empty();
				$( button ).closest( '[data-wpsslc-picker-row]' ).removeAttr( 'data-wpsslc-unopenable' );
				window.wpsslcPickerSelect( $select, sheet );
				var title = ( i18n.pickedTitle || 'Spreadsheet selected: %s' ).replace( '%s', sheet.name );
				// The form editor saves with Contact Form 7's "Save"; the wizard goes on to the next step.
				notice( $box, 'success', [ title, '#spreadsheetid' === $( button ).attr( 'data-wpsslc-picker-target' ) ? ( i18n.pickedSave || '' ) : ( i18n.pickedNext || '' ) ] );
				if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
					window.wp.a11y.speak( title, 'polite' );
				}
			},
			function ( message ) {
				notice( $box, 'error', [ message ] );
			}
		);
	} );

	$( function () {
		$( '[data-wpsslc-picker-row]' ).each( function () {
			var $row = $( this );
			var $button = $row.find( '[data-wpsslc-picker-target]' );
			var $select = $( $button.attr( 'data-wpsslc-picker-target' ) );

			// The quoted "Choose from Google Drive" in the warning opens the picker right there.
			$row.find( '.wpsslc-sheet-notice--missing p' ).each( function () {
				var $p = $( this );
				var text = $p.text();
				var quoted = '"' + BUTTON + '"';
				var at = text.indexOf( quoted );
				if ( -1 === at || ! $button.length ) {
					return;
				}
				var $action = $( '<button type="button" class="wpsslc-sheet-notice__action" />' )
					.append( $( '<img alt="" width="14" height="13" />' ).attr( 'src', settings.driveIcon || '' ) )
					.append( document.createTextNode( BUTTON ) )
					.on( 'click', function () {
						$button.trigger( 'click' );
					} );
				$p.empty().append( document.createTextNode( text.slice( 0, at ) ) ).append( $action ).append( document.createTextNode( text.slice( at + quoted.length ) ) );
			} );

			// Not with "Create New Spreadsheet"; a different spreadsheet leaves the warning behind.
			var toggle = function () {
				$row.find( '.wpsslc-sheet-picker' ).toggle( 'new' !== $select.val() );
			};
			$select.on( 'change', function () {
				toggle();
				if ( this.value !== $row.attr( 'data-wpsslc-unopenable' ) ) {
					$row.find( '.wpsslc-sheet-notice--missing' ).remove();
				}
			} );
			toggle();
		} );
	} );
}( jQuery, window ) );
