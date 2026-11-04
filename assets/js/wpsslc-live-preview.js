/**
 * Live Preview (WordPress Playground): "Connect with Google" in a new tab (WPSSLC_Live_Preview).
 *
 * The preview site has no address Google's sign-in could return to, so the sign-in opens in a new tab and ends on the
 * WPSyncSheets relay's page; this page asks the site every few seconds whether the sign-in is done (the site polls the
 * relay), or takes the code the visitor pastes from that page. Both connect buttons (the API Integration tab and the
 * setup wizard) are taken over before their own handlers run. Only loaded in a preview.
 *
 * @package contactsheets-lite
 */
( function ( $, window, document ) {
	'use strict';

	var settings = window.wpsslcLivePreview || {};
	var i18n     = settings.i18n || {};
	// The setup wizard's button and the API Integration tab's button (the tab shares its markup with WPForms Lite).
	var BUTTONS  = '#wpsslc-api-connect-direct, #wpsslwp-api-connect-direct';
	var POLL_MS  = 3000;
	var LIMIT_MS = 10 * 60 * 1000;

	function text( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function post( action, data ) {
		return $.ajax( {
			url: settings.ajaxurl,
			type: 'POST',
			dataType: 'json',
			data: $.extend( { action: action, nonce: settings.nonce }, data || {} )
		} );
	}

	// The notice above each connect button.
	function addNotices() {
		$( BUTTONS ).each( function () {
			var $holder = $( this ).parent();
			if ( $holder.prevAll( '.wpsslc-live-preview-notice' ).length || $holder.find( '.wpsslc-live-preview-notice' ).length ) {
				return;
			}
			$( '<p class="wpsslc-live-preview-notice" role="note"></p>' ).text( text( 'notice', 'This is a temporary Live Preview site.' ) ).insertBefore( $holder );
		} );
	}

	function connect( button ) {
		var $button = $( button );
		var label   = $button.data( 'wpsslc-preview-label' ) || $button.text();
		$button.data( 'wpsslc-preview-label', label );

		// The tab opens now, inside the click, so the browser allows it; its address is set once the site answers.
		var tab = window.open( 'about:blank', '_blank' );
		try {
			if ( tab ) {
				tab.document.title = text( 'starting', 'Opening Google sign-in…' );
				tab.document.body.textContent = text( 'starting', 'Opening Google sign-in…' );
			}
		} catch ( e ) {}

		$button.prop( 'disabled', true ).text( text( 'starting', 'Opening Google sign-in…' ) );
		var $panel = panel( $button );

		// In the setup wizard (step "api") the sign-in continues with the next step; anywhere else it is the settings tab.
		post( 'wpsslc_preview_start', { from_settings: $button.closest( '#wpsslc-step-api' ).length ? '' : 1 } )
			.done( function ( res ) {
				if ( ! res || ! res.success || ! res.data || ! res.data.auth_url ) {
					if ( tab ) {
						tab.close();
					}
					fail( $button, $panel, label, ( res && res.data && res.data.message ) || text( 'failed', 'Could not reach the connection service.' ) );
					return;
				}
				if ( tab ) {
					tab.location.href = res.data.auth_url;
				} else {
					// Blocked: offer the sign-in as a link the visitor opens.
					$panel.find( '.wpsslc-live-preview__blocked' ).prop( 'hidden', false ).find( 'a' ).attr( 'href', res.data.auth_url );
				}
				$button.text( text( 'waiting', 'Waiting for Google sign-in…' ) );
				wait( $button, $panel, label );
			} )
			.fail( function () {
				if ( tab ) {
					tab.close();
				}
				fail( $button, $panel, label, text( 'failed', 'Could not reach the connection service.' ) );
			} );
	}

	// The waiting panel under the button: what to do, the paste field, Cancel.
	function panel( $button ) {
		var $holder = $button.parent();
		$holder.nextAll( '.wpsslc-live-preview' ).remove();
		var $panel = $( '<div class="wpsslc-live-preview" role="status" aria-live="polite"></div>' );
		$( '<p class="wpsslc-live-preview__steps"></p>' ).text( text( 'steps', 'Sign in with Google in the new tab, then come back here.' ) ).appendTo( $panel );
		var $blocked = $( '<p class="wpsslc-live-preview__blocked" hidden></p>' ).text( text( 'blocked', 'The browser blocked the new tab.' ) + ' ' );
		$( '<a target="_blank" rel="noopener noreferrer"></a>' ).text( text( 'openLink', 'Open Google sign-in' ) ).appendTo( $blocked );
		$blocked.appendTo( $panel );
		$( '<label class="wpsslc-live-preview__label"></label>' ).text( text( 'pasteLbl', 'Or paste the code shown after signing in:' ) ).attr( 'for', 'wpsslc-live-preview-code' ).appendTo( $panel );
		var $row = $( '<div class="wpsslc-live-preview__row"></div>' ).appendTo( $panel );
		$( '<input type="text" id="wpsslc-live-preview-code" autocomplete="off" spellcheck="false">' ).appendTo( $row );
		$( '<button type="button" class="wpsslc-live-preview__paste"></button>' ).text( text( 'pasteBtn', 'Connect with code' ) ).appendTo( $row );
		$( '<button type="button" class="wpsslc-live-preview__cancel"></button>' ).text( text( 'cancel', 'Cancel' ) ).appendTo( $row );
		$( '<p class="wpsslc-live-preview__error" role="alert" hidden></p>' ).appendTo( $panel );
		$panel.insertAfter( $holder );
		return $panel;
	}

	function showError( $panel, message ) {
		$panel.find( '.wpsslc-live-preview__error' ).text( message ).prop( 'hidden', false );
	}

	function fail( $button, $panel, label, message ) {
		$button.prop( 'disabled', false ).text( label );
		showError( $panel, message );
	}

	function done( $button, $panel, redirect ) {
		$panel.data( 'stopped', true );
		$button.text( text( 'done', 'Connected. Loading…' ) );
		window.location.href = redirect;
	}

	function wait( $button, $panel, label ) {
		var started = Date.now();

		function tick() {
			if ( $panel.data( 'stopped' ) ) {
				return;
			}
			if ( Date.now() - started > LIMIT_MS ) {
				$button.prop( 'disabled', false ).text( label );
				showError( $panel, text( 'timeout', 'Still waiting. If you finished signing in, paste the code.' ) );
				return;
			}
			post( 'wpsslc_preview_poll' )
				.done( function ( res ) {
					if ( $panel.data( 'stopped' ) ) {
						return;
					}
					if ( res && res.success && res.data && res.data.ready && res.data.redirect ) {
						done( $button, $panel, res.data.redirect );
						return;
					}
					if ( res && ! res.success ) {
						$panel.data( 'stopped', true );
						fail( $button, $panel, label, ( res.data && res.data.message ) || text( 'failed', 'Could not reach the connection service.' ) );
						return;
					}
					window.setTimeout( tick, POLL_MS );
				} )
				.fail( function () {
					window.setTimeout( tick, POLL_MS ); // A hiccup: ask again.
				} );
		}
		window.setTimeout( tick, POLL_MS );

		$panel.on( 'click', '.wpsslc-live-preview__paste', function () {
			var code = $.trim( $panel.find( 'input' ).val() );
			if ( ! code ) {
				return;
			}
			var $paste = $( this ).prop( 'disabled', true );
			post( 'wpsslc_preview_code', { code: code } )
				.done( function ( res ) {
					if ( res && res.success && res.data && res.data.redirect ) {
						done( $button, $panel, res.data.redirect );
						return;
					}
					$paste.prop( 'disabled', false );
					showError( $panel, ( res && res.data && res.data.message ) || text( 'failed', 'Could not reach the connection service.' ) );
				} )
				.fail( function () {
					$paste.prop( 'disabled', false );
					showError( $panel, text( 'failed', 'Could not reach the connection service.' ) );
				} );
		} );
		$panel.on( 'click', '.wpsslc-live-preview__cancel', function () {
			$panel.data( 'stopped', true ).remove();
			$button.prop( 'disabled', false ).text( label );
		} );
	}

	// Before the buttons' own handlers (delegated on the document, bubbling), so they never start a redirect sign-in.
	document.addEventListener( 'click', function ( e ) {
		var link = e.target && e.target.closest ? e.target.closest( 'a[href^="javascript:"]' ) : null;
		if ( link ) {
			// Playground treats a javascript: address as an outside link and gives it target="_blank", so the browser
			// would open an empty tab. The address does nothing anyway; the link's own handlers still run.
			e.preventDefault();
		}
		var button = e.target && e.target.closest ? e.target.closest( BUTTONS ) : null;
		if ( ! button ) {
			return;
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		if ( ! button.disabled ) {
			connect( button );
		}
	}, true );

	$( addNotices );
}( jQuery, window, document ) );
