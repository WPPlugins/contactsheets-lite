/**
 * Admin Enqueue Script
 *
 * @package contactsheets-lite
 */

jQuery( document ).ready(
	function () {

		/**
		* Verify the api code
		 *
		* @since 1.0
		*/
		jQuery( document ).on(
			'click',
			'#save-gs-code',
			function () {
				jQuery( ".loading-sign" ).addClass( "loading" );
				var data = {
					action: 'verify_gs_integation',
					code: jQuery( '#gs-code' ).val(),
					security: jQuery( '#gs-ajax-nonce' ).val()
				};
				jQuery.post(
					ajaxurl,
					data,
					function (response ) {
						if ( ! response.success ) {
							jQuery( ".loading-sign" ).removeClass( "loading" );
							jQuery( "#gs-validation-message" ).empty();
							jQuery( "<span class='error-message'>Access code Can't be blank</span>" ).appendTo( '#gs-validation-message' );
						} else {
							jQuery( ".loading-sign" ).removeClass( "loading" );
							jQuery( "#gs-validation-message" ).empty();
							jQuery( "<span class='gs-valid-message'>Access Code Saved. But do check the debug log for invalid access code.</span>" ).appendTo( '#gs-validation-message' );
						}
					}
				);

			}
		);
		jQuery( document ).on(
			'click',
			'#setheaders',
			function () {
				jQuery( ".loading-sign-header" ).addClass( "loading" );
				var data = {
					action: 'set_headers_func'
				};
				jQuery.post(
					ajax_login_object.ajaxurl,
					data,
					function (response ) {
						if ( ! response.success ) {
							jQuery( ".loading-sign-header" ).removeClass( "loading" );
							jQuery( "#gs-validation-message" ).empty();
							jQuery( "<span class='error-message'>Access code Can't be blank</span>" ).appendTo( '#gs-validation-message' );
						} else {
							jQuery( "loading-sign-header" ).removeClass( "loading" );
							jQuery( "#gs-validation-message" ).empty();
							jQuery( "<span class='gs-valid-message'>Access Code Saved. But do check the debug log for invalid access code.</span>" ).appendTo( '#gs-validation-message' );
						}
					}
				);
			}
		);
		jQuery( document ).on(
			'click',
			"#clear_spreadsheet",
			function(e) {
				e.preventDefault();

				var formId = jQuery( this ).attr( 'data-form-id' );

				jQuery.ajax(
					{
						url : ajax_login_object.ajaxurl,
						type : 'post',
						data :"action=wpsslc_clear_sheet&form_id=" + formId + "&wpnonce=" + jQuery( '#wpsslc_clearsheets' ).val(),
						beforeSend:function(){
							if (confirm( "Are you sure?" )) {
								jQuery( '#clearloader' ).attr( 'src',jQuery( '#syncloader' ).attr( 'src' ) );
								jQuery( '#clearloader' ).show();
							} else {
								return false;
							}
						},
						success : function( response ) {
							if (response == 'successful') {
								alert( 'Spreadsheet Cleared successfully' );
								jQuery( '#clearloader' ).hide();
							} else {
								alert( response );
								jQuery( '#clearloader' ).hide();
							}
						},
						error: function (s) {
							alert( 'Error' );
							jQuery( '#clearloader' ).hide();
						}
					}
				);
			}
		);
		// Select all headers.
		jQuery( "#selectall" ).on(
			'click',
			function(){
				jQuery( ".wpsslc_active" ).prop( 'checked', true );
			}
		);
		// Select all headers.
		jQuery( "#selectnone" ).on(
			'click',
			function(){
				jQuery( ".wpsslc_active" ).prop( 'checked', false );
			}
		);
		if ( jQuery( '#wpsslc_all_settings' ).is( ':checked' ) ) {
			jQuery( '.all_settings_div' ).show();
		} else {
			jQuery( '.all_settings_div' ).hide();
		}
		jQuery( document ).on(
			'change',
			'#wpsslc_all_settings',
			function () {
				if (jQuery( this ).is( ':checked' ) == false) {
					jQuery( ".all_settings_div" ).fadeOut();
				} else {
					jQuery( ".all_settings_div" ).fadeIn();
				}
			}
		);

	}
);
jQuery( document ).ready(
	function(){
		jQuery( "#authlink" ).click(
			function(e){
				jQuery( '#authbtn' ).hide();
				document.getElementById( "authtext" ).style.display = "block";
			}
		);
		jQuery( "#revoke" ).click(
			function(e){
				document.getElementById( "authtext" ).style.display     = "none";
				document.getElementById( "client_token" ).style.display = "none";
			}
		);
		jQuery( "#reset_settings" ).on(
			"click",
			function(e){
				e.preventDefault();

				jQuery.ajax(
					{
						url : ajax_login_object.ajaxurl,
						type : 'post',
						data :"action=wpsslc_reset_settings",
						beforeSend:function(){
							if (confirm( "Are you sure you want to reset settings?" )) {

							} else {
								return false;
							}
						},
						success : function( response ) {
							if (String( response ) === 'successful') {
								location.reload();
							} else {
								alert( response );
							}
						},
						error: function (s) {
							alert( 'Error' );
						}
					}
				);
			}
		);

	}
);
jQuery( document ).ready(
	function(){
		var prev_val;
		jQuery( '.custom-new-sheet' ).hide();
		jQuery( '#spreadsheetid' ).focus(
			function() {
				prev_val = jQuery( this ).val();
			}
		).change(
			function() {
				if ( jQuery( this ).val() == 'new') {
					jQuery( '.custom-sheet' ).hide();
					jQuery( '.custom-new-sheet' ).show();
					jQuery( '.mapfields' ).hide();
					jQuery( '#sortable' ).hide();
					jQuery( '.freeze_header' ).hide();
					jQuery( '.created_date' ).hide();
					jQuery( '#view_spreadsheet' ).hide();
					jQuery( '#download_spreadsheet' ).hide();
					jQuery( '.clear-spreadsheet' ).hide();
					jQuery( '#selectall' ).hide();
					jQuery( '#selectnone' ).hide();
				} else {
					var prev_selected_sheet = jQuery( "#prev_selected_sheet" ).val();
					if ( prev_selected_sheet == jQuery( this ).val() ) {
						prevVal = jQuery( this ).val();
						jQuery( '.mapfields' ).show();
						jQuery( '.custom-new-sheet' ).hide();
						jQuery( '.custom-sheet' ).show();
						jQuery( '#sortable' ).show();
						jQuery( '.freeze_header' ).show();
						jQuery( '.created_date' ).show();
						jQuery( '#view_spreadsheet' ).show();
						jQuery( '#download_spreadsheet' ).show();
						jQuery( '.clear-spreadsheet' ).show();
						jQuery( '#selectall' ).show();
						jQuery( '#selectnone' ).show();
					} else {
						jQuery( this ).blur();
						alert( 'Selected spreadsheet will be mismatch match your entry data with respect to the sheet headers so please create new spreadsheet.' );
						jQuery( this ).val( prev_val );
					}
				}
			}
		);

		jQuery( '#sheetname' ).on(
			'change',
			function() {
				jQuery( '.button-primary' ).trigger( 'click' );
				jQuery( '#publishing-action .spinner' ).show();
			}
		);
		jQuery( '#wpcf7-admin-form-element' ).on(
			'submit',
			function() {
				
				if (jQuery( '#wpsslc_all_settings' ).is( ':checked' ) != false) {
					
					var spreadsheetid = jQuery( "#spreadsheetid option:selected" ).val();
					var sheetname     = jQuery( "#sheetname option:selected" ).val();
					if ( spreadsheetid != '' && spreadsheetid != 'new' && sheetname == '' ) {
						alert( 'Please select sheet name' );
						jQuery( '#publishing-action .spinner' ).hide();
						return false;
					} else {
						jQuery( '#publishing-action .spinner' ).show();
					}
					if ( spreadsheetid == '' ) {
						alert( 'Please select spreadsheet' );
						jQuery( '#publishing-action .spinner' ).hide();
						return false;
					} else if (spreadsheetid == 'new') {
						var new_spreadsheetname = jQuery( "#new_spreadsheetname" ).val();
						var new_sheetname       = jQuery( "#new_sheetname" ).val();
						if (new_spreadsheetname == '' || new_sheetname == '') {
							alert( 'Spreadsheet name and Sheet name can not be blank' );
							jQuery( '#publishing-action .spinner' ).hide();
							return false;
						} else {
							jQuery( '#publishing-action .spinner' ).show();
						}
					} else {
						jQuery( '#publishing-action .spinner' ).show();
					}
		
					if (spreadsheetid != 'new' && spreadsheetid != '' && parseInt( jQuery( '.sheet-headers input[type="checkbox"]:checked' ).length ) < 1 ) {
						alert( 'Please select at least one sheet headers to get it work in spreadsheet' );
						jQuery( '#publishing-action .spinner' ).hide();
						return false;
					}
				}
			}
		);
		var prohtml = jQuery( '#informationdivwpsslc' ).wrap( '<p/>' ).parent().html();
		jQuery( '#informationdivwpsslc' ).remove();
		jQuery( '#informationdiv' ).before( prohtml );

	}
);
jQuery( document ).ready(
	function(){
		var activetab = getParameterByName( 'tab' );
		if ( activetab != null) {
			woosheetstab( event, activetab );
			var classnm = "button." + activetab;
			jQuery( classnm ).addClass( 'active' );
		} else {
			var classnm = "button.googlesheet";
			jQuery( classnm ).addClass( 'active' );
		}
	}
);
function wpsslc_copy( id, targetid ) {
	var copyText   = document.getElementById( id );
	var textArea   = document.createElement( "textarea" );
	textArea.value = copyText.textContent;
	document.body.appendChild( textArea );
	textArea.select();
	document.execCommand( "Copy" );
	textArea.remove();
}

function wpsslctab(evt, tabName) {
	"use strict";
	var i, tabcontent, tablinks;
	tabcontent           = document.getElementsByClassName( "wpsslc-googlesheet-box" );
	var tabcontentlength = tabcontent.length;
	for (i = 0; i < tabcontentlength; i++) {
		tabcontent[i].style.display = "none";
	}
	tablinks           = document.getElementsByClassName( "tablinks" );
	var tablinkslength = tablinks.length;
	for (i = 0; i < tablinkslength; i++) {
		tablinks[i].className = tablinks[i].className.replace( " active", "" );
	}
	document.getElementById( tabName ).style.display = "block";
	evt.currentTarget.className                     += " active";
}
function getParameterByName(name, url) {
	"use strict";
	if ( ! url) {
		url = window.location.href;
	}
	name        = name.replace( /[\[\]]/g, '\\jQuery&' );
	var regex   = new RegExp( '[?&]' + name + '(=([^&#]*)|&|#|jQuery)' ),
		results = regex.exec( url );
	if ( ! results) {
		return null;
	}
	if ( ! results[2]) {
		return '';
	}
	return decodeURIComponent( results[2].replace( /\+/g, ' ' ) );
}
