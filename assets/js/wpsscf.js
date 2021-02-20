jQuery(document).ready(function () {
     
     /**
    * verify the api code
    * @since 1.0
    */
    jQuery(document).on('click', '#save-gs-code', function () {
        jQuery( ".loading-sign" ).addClass( "loading" );
        var data = {
        action: 'verify_gs_integation',
        code: jQuery('#gs-code').val(),
        security: jQuery('#gs-ajax-nonce').val()
      };
      jQuery.post(ajaxurl, data, function (response ) {
          if( ! response.success ) { 
            jQuery( ".loading-sign" ).removeClass( "loading" );
            jQuery( "#gs-validation-message" ).empty();
            jQuery("<span class='error-message'>Access code Can't be blank</span>").appendTo('#gs-validation-message');
          } else {
            jQuery( ".loading-sign" ).removeClass( "loading" );
            jQuery( "#gs-validation-message" ).empty();
            jQuery("<span class='gs-valid-message'>Access Code Saved. But do check the debug log for invalid access code.</span>").appendTo('#gs-validation-message'); 
          }
      });
      
    });
  jQuery(document).on('click', '#setheaders', function () {
	jQuery( ".loading-sign-header" ).addClass( "loading" );
	var data = {
	action: 'set_headers_func'
  };
  jQuery.post(ajax_login_object.ajaxurl, data, function (response ) {
	  if( ! response.success ) { 
		jQuery( ".loading-sign-header" ).removeClass( "loading" );
		jQuery( "#gs-validation-message" ).empty();
		jQuery("<span class='error-message'>Access code Can't be blank</span>").appendTo('#gs-validation-message');
	  } else {
		jQuery( "loading-sign-header" ).removeClass( "loading" );
		jQuery( "#gs-validation-message" ).empty();
		jQuery("<span class='gs-valid-message'>Access Code Saved. But do check the debug log for invalid access code.</span>").appendTo('#gs-validation-message'); 
	  }
  });  
}); 
         
});
jQuery(document).ready(function(){
	jQuery("#authlink").click(function(e){ 
		jQuery( '#authbtn' ).hide();
		document.getElementById("authtext").style.display="block";				
	});
	jQuery("#revoke").click(function(e){ 
		document.getElementById("authtext").style.display="none";
		document.getElementById("client_token").style.display="none";				
	});
	
});
jQuery(document).ready(function(){
	var prev_val;
	jQuery('.custom-new-sheet').hide();
	jQuery('#spreadsheetid').focus(function() {
   		prev_val = jQuery(this).val();
	}).change(function() {	
		if( jQuery(this).val() == 'new'){
			jQuery('.custom-sheet').hide();
			jQuery('.custom-new-sheet').show();
			jQuery('.mapfields').hide();
		}else{
			var prev_selected_sheet = jQuery("#prev_selected_sheet").val();
			if( prev_selected_sheet == jQuery(this).val() ){
				jQuery('.mapfields').show();
				jQuery('.custom-new-sheet').hide();
				jQuery('.custom-sheet').show();
			}else{
			jQuery(this).blur();
			alert('Selected spreadsheet will be mismatch match your entry data with respect to the sheet headers so please create new spreadsheet.');
			jQuery(this).val(prev_val);
				return false;	
		    }
		}
	});
	
	jQuery('#sheetname').on('change', function() {	
		jQuery( '.button-primary' ).trigger( 'click' );
	});
	var prohtml = jQuery('#informationdivwpsscf').wrap('<p/>').parent().html();
	jQuery('#informationdivwpsscf').remove();
	jQuery('#informationdiv').before(prohtml);
	
});
jQuery(document).ready(function(){
		var activetab = getParameterByName('tab');
		if( activetab != null){
			woosheetstab(event, activetab);
			var classnm = "button."+activetab;	
			jQuery(classnm).addClass('active');
		}else{
			var classnm = "button.googlesheet";	
			jQuery(classnm).addClass('active');
		}
	});
function wpsscf_copy( id, targetid ) {
    var copyText = document.getElementById(id);
    var textArea = document.createElement("textarea");
	textArea.value = copyText.textContent;
	document.body.appendChild(textArea);
	textArea.select();
	document.execCommand("Copy");
	textArea.remove();
}
 
function wpsscftab(evt, tabName) {
"use strict"; 
  var i, tabcontent, tablinks;
  tabcontent = document.getElementsByClassName("wpsscf-googlesheet-box");
  for (i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablinks");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].className = tablinks[i].className.replace(" active", "");
  }
  document.getElementById(tabName).style.display = "block";
  evt.currentTarget.className += " active";
}
function getParameterByName(name, url) {
	"use strict";
    if (!url) url = window.location.href;
    name = name.replace(/[\[\]]/g, '\\jQuery&');
    var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|jQuery)'),
        results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
}