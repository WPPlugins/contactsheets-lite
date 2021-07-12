<?php
/**
 * Service class for WPSyncSheets Lite
 * @since 1.0
 */
if ( ! defined( 'ABSPATH' ) ) {
   exit; // Exit if accessed directly
}
/**
 * Wpsscf_lite_Service Class
 *
 * @since 1.0
 */
class Wpsscf_lite_Service {
 	private $allowed_tags =array('text', 'email', 'url', 'file', 'tel', 'number', 'range', 'date', 'textarea', 'select', 'checkbox', 'radio', 'acceptance', 'quiz');
   /**
    *  Set things up.
    *  @since 1.0
    */
   public function __construct() {
		
		if( !get_option( 'active_contactsheets' ) ){
			add_filter( 'wpcf7_editor_panels', array( $this, 'wpsscf_lite_editor_panels' ) );
			add_filter( 'plugin_row_meta', __CLASS__ . '::wpsscf_plugin_row_meta' , 10, 2 );
			add_action( 'wpcf7_after_save', array( $this, 'save_wpsscf_lite_settings' ) );
			add_action( 'wpcf7_before_send_mail', array( $this, 'wpsscf_lite_wpcf7_before_send_mail' ), 10, 1 );
			add_action( 'wpcf7_before_send_mail', array( $this, 'wpsscf_lite_save_to_google_spreadsheets' ), 50, 1 );
			add_action( 'admin_menu', array($this, 'register_wpsscf_lite_menu_pages'));
		}
   }
   /**
    * Add new tab to contact form 7 editors panel
    * @since 1.0
    */
   public function wpsscf_lite_editor_panels( $panels ) {
      $panels['google_sheets'] = array(
         'title' => __( 'WPSyncSheets Lite Settings', 'contact-form-7' ),
         'callback' => array( $this, 'cf7_editor_panel_google_sheet' )
      );
      return $panels;
   }
   /**
    * Show row meta on the plugin screen.
    *
    * @param mixed $wpsscf_links Plugin Row Meta
    * @param mixed $wpsscf_file  Plugin Base file
    * @return  array
    */
    public static function wpsscf_plugin_row_meta( $wpsscf_links, $wpsscf_file ) {
        if ( $wpsscf_file == 'contactsheets-lite/wpsyncsheets-lite-contact-form-7.php' ) {
          $wpsscf_row_meta = array(
		    'docs'    => '<a href="' . WPSSLCF_DOCUMENTATION_URL . '" title="' . esc_attr( __( 'View Documentation', 'wpsscf' ) ) . '" target="_blank">' . esc_html__( 'View Documentation', 'wpsscf' ) . '</a>'
          );
          return array_merge( $wpsscf_links, $wpsscf_row_meta );
        }
        return (array) $wpsscf_links;
    }
	
	public static function wpsscf_load_library(){
		if( !function_exists( 'composerRequired7e59b00b8fddc8385312f117ab4f39c' ) )
	  		require_once WPSYNCSHEETS_LITE_ROOT . '/includes/lib/vendor/autoload.php';	
	}
   /**
    * Set Google sheet settings with contact form
    * @since 1.0
    */
   public function save_wpsscf_lite_settings( $post ) {
	   if(!isset($_POST['advc-cf-sheet']['spreadsheetname']) || empty($_POST['advc-cf-sheet']['spreadsheetname']))
	   		return;
	   $client 			= Wpsscf_lite_Service::getClient();
	   $service 		= new Google_Service_Sheets($client);
	   $post_data 		= $this->get_form_data($post->id()); 
	   $form_fields 	= $this->single_array($post_data);
	   $advc_cf_sheet 	= array();
	   $active_header   = array();
	   $newsheet 		= '';
	 
		array_push($form_fields,"IP-address");
		array_push($form_fields,"page-URL");
		
	   if( sanitize_text_field( $_POST['advc-cf-sheet']['spreadsheetname'] ) == 'new' ){
		   $newsheet 						 = sanitize_text_field( 'new' );
		   $advc_cf_sheet['spreadsheetname'] = sanitize_text_field( $_POST['new_spreadsheetname'] );
		   $advc_cf_sheet['sheetname'] 	     = sanitize_text_field( $_POST['new_sheetname'] );
		   $requestBody = new Google_Service_Sheets_Spreadsheet([
	 
				 "properties" => [
					 "title"=> sanitize_text_field( $_POST['new_spreadsheetname'] )
				  ],
				 ]);
			$response = $service->spreadsheets->create($requestBody);
			$spreadsheetname = $advc_cf_sheet['spreadsheetname'] = sanitize_text_field( $response['spreadsheetId'] );
			
			$wpsscf_new_sheetname = sanitize_text_field( $_POST['new_sheetname'] );
			$requestBody = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(array(
					'requests' => array(
						'updateSheetProperties' => array(
								'fields' 	 => "title",
								'properties' => array(
									"sheetId"	 => 0,
									"title"		 => $wpsscf_new_sheetname
								)
							)
						)));
			$response = $service->spreadsheets->batchUpdate( $spreadsheetname, $requestBody );
  
	    }
		
	   $mapping = array();
	   
	   if( isset($_POST['header_value_0']) && $newsheet != 'new'){
		   
	   	   	$advc_cf_sheet['spreadsheetname'] = sanitize_text_field( $_POST['advc-cf-sheet']['spreadsheetname'] );
			$advc_cf_sheet['sheetname']       = sanitize_text_field( $_POST['advc-cf-sheet']['sheetname'] );
			$spreadsheetname 				  = sanitize_text_field( $advc_cf_sheet['spreadsheetname'] );
	   	   	$sheetname 		 				  = sanitize_text_field( $advc_cf_sheet['sheetname'] );
	   	   	
			$wpsscf_lite_existingsheets = array();
	   	   	$wpsscf_lite_response 	   = $service->spreadsheets->get( $spreadsheetname );
		    
			foreach($wpsscf_lite_response->getSheets() as $wpsscf_lite_s) {
				 $wpsscf_lite_existingsheets[$wpsscf_lite_s['properties']['sheetId']] = $wpsscf_lite_s['properties']['title'];
			}
			$wpsscf_lite_sheetID = array_search( $sheetname, $wpsscf_lite_existingsheets );
		   	
		   	$headers 					= array();
		   	$active_header 				= array();
		   	$previous_active_headers	= get_post_meta( $post->id(), 'wpsscf_lite_active_headers' );
			$wpsscf_lite_neworder = array();
			
			for($i = 0; $i<count($form_fields); $i++){
				if( isset( $_POST['header_value_'.$i] ) ) {
					$header_shortcode	= sanitize_text_field( $_POST['header_shortcode_'.$i] );
					if ($header_shortcode == "IP Address" || $header_shortcode == "Page URL"){
						$header_shortcode = strtolower(str_replace(" ","-",$header_shortcode));
						
					}
					if( isset( $_POST['active_header_value_'.$i] ) ) {
						
						$wpsscf_lite_neworder[]      = $header_shortcode;
						$headers[] 					        = sanitize_text_field( $_POST['header_value_'.$i] );
						$active_header[ $header_shortcode ] = sanitize_text_field( '1' );
						
					}
					$mapping[ $header_shortcode ] = sanitize_text_field( $_POST['header_value_'.$i] );
				}
			}
			$range = trim($sheetname).'!A1';
			$requestBody = new Google_Service_Sheets_ValueRange(array(
				'values' => array( $headers )
			));
			
			$params =array(
				'valueInputOption' => 'RAW'
			); 
			
			$response = $service->spreadsheets_values->update($spreadsheetname, $range, $requestBody, $params);	
		  
	   }
	  update_post_meta( $post->id(), 'contactsheets_active_headers', $active_header );
      update_post_meta( $post->id(), 'advc_cf_settings', $advc_cf_sheet );
	  update_post_meta( $post->id(), 'field_mapping_settings', $mapping );
   }
   
   /**
	 * Register a custom menu page.
	 */
	public function register_wpsscf_lite_menu_pages() {
		$wpsscf_lite_wpsscf_page = add_menu_page(
			__( 'WPSyncSheets For Contact Form 7', 'wpsscf' ),
			'WPSyncSheets For Contact Form 7',
			'manage_options',
			'wpsyncsheets-contact-form-7',
			'',
			'dashicons-admin-generic',
			85
		);
		add_submenu_page( 'WPSyncSheets For Contact Form 7', 'Google Sheets API Settings', 'Google Sheets API Settings', 'manage_options', 'wpsyncsheets-contact-form-7',  array( $this, 'google_sheet_config' ) );
	}
      
  /**
    * Google Sheets page action.
    * This method is called when the menu item "Google Spreadsheet Settings" is clicked.
    *
    * @since 1.0
    */
   public function google_sheet_config() {
	   if( isset( $_POST['submit'] ) ) {
			if(isset($_POST['client_token'])){
				$clienttoken = sanitize_text_field( $_POST['client_token'] );
			}else{
				$clienttoken = '';	
			}
			$client_id       = sanitize_text_field( $_POST['client_id'] );
			$client_secret   = sanitize_text_field( $_POST['client_secret'] );
			$google_settings = array( $client_id, $client_secret, $clienttoken );
			
			update_option('advc_cf_google_settings', $google_settings);
		}
		if( isset( $_POST['revoke'] ) ) {
			$google_settings = get_option('advc_cf_google_settings');
			$google_settings[2] = '';
			update_option('advc_cf_google_settings', $google_settings);
			update_option( 'contactsheets_google_accessToken', '' );
		}
		$google_settings_value = get_option('advc_cf_google_settings');
		$wpsscf_lite_error = '';
		if( !empty( $google_settings_value[2] ) ) {
			if( !Wpsscf_lite_Service::getClient() ){ 
				$wpsscf_lite_error = Wpsscf_lite_Service::getClient( 1 );
				if( $wpsscf_lite_error == 'Invalid token format' ){
					$wpsscf_lite_error = '<strong class="err-msg">Error: Invalid Token - Revoke Token with below settings and try again.</strong>';
				}else{
					$wpsscf_lite_error = '<strong class="err-msg">Error: '.$wpsscf_error.'</strong>';
				}
		   } 
		}
      ?>
      <div class="wrap gs-form"> 
         <div class="wpsscf-logo-section">
			<img src="<?php echo esc_url( WPSYNCSHEETS_LITE_URL.'assets/images/logo.png'); ?>">
				<sup>V<?php echo WPSYNCSHEETS_LITE_VERSION; ?></sup>
			 <div class="duc-btn2"> 
				<a target="_blank" href="<?php echo WPSSLCF_PRO_VERSION_URL; ?>"><?php echo esc_html(__('Pro Version', 'wpsscf')); ?></a>
			</div>
            <div class="duc-btn1"> 
                <a target="_blank" href="<?php echo WPSSLCF_SUPPORT_URL; ?>"><?php echo esc_html(__('Support', 'wpsscf')); ?></a>
			</div>
            <div class="duc-btn"> 
                <a target="_blank" href="<?php echo WPSSLCF_DOCUMENTATION_URL; ?>"><?php echo esc_html(__('Documentation', 'wpsscf')); ?></a>
			</div>
		</div>
        
        <div class="tab">
              <button class="tablinks googlesheet" onclick="wpsscftab(event, 'googlesheet')">
              	<span class="tab-icon"></span>
              	<?php echo esc_html__( "Google API", "wpsscf" ); ?> <br><?php echo esc_html__( "Settings", "wpsscf" ); ?></button>
              <button class="tablinks pro-features" onclick="wpsscftab(event, 'pro-features')"> <span class="tab-icon"></span> <?php echo esc_html__( "Pro Features", "wpsscf" ); ?></button>
              
        </div>
        
         <div class="card wpsscf-googlesheet-box" id="googlesheet">
            <h3 class="title google_sheet_setting"><?php echo esc_html(__('Google Sheets API Settings', 'wpsscf')); ?> </h3>
            <p><?php echo esc_html__( "Create new google APIs with Client ID and Client Secret keys to get an access for the google drive and google sheets. Please follow the documentation, login to your Gmail Account and start with", "wpsscf" ); ?> <a href="<?php echo WPSSLCF_DOC_SHEET_SETTING_URL; ?>" target="_blank"><?php echo esc_html__( "here", "wpsscf" ); ?>.</a></p>
            
            <br class="clear">
            <div class="inside">
            <?php if( !empty( $wpsscf_lite_error ) ){ 
					echo $wpsscf_lite_error;
				} ?>
               <form method="post" action="<?php echo esc_attr( admin_url( 'admin.php?page=wpsyncsheets-contact-form-7' ) ); ?>">
               	<div class="wpsscf-form-box">
               <p>
                  <label><?php echo esc_html(__('Client Id', 'wpsscf')); ?></label>
                  <input type="text" name="client_id" id="client_id" value="<?php echo esc_attr( $google_settings_value[0] ); ?>" placeholder=""/>
               </p>
               <p>
                  <label><?php echo esc_html(__('Client Secret', 'wpsscf')); ?></label>
                  <input type="text" name="client_secret" id="client_secret" value="<?php echo esc_attr( $google_settings_value[1] ); ?>" placeholder=""/>
               </p>
               
				 <?php 
					if( !empty( $google_settings_value[0] ) && !empty( $google_settings_value[1] ) ) {
						$token_value = sanitize_text_field( $google_settings_value[2] );
						
                    if( empty( $token_value ) && !isset( $_GET['code'] ) ){
                        $auth_url = Wpsscf_lite_Service::getClient();				
                    ?>
                    <p id="authbtn">
                        <label><?php echo esc_html(__('Client Token', 'wpsscf')); ?></label>
                        <a href="<?php echo $auth_url[0]; ?>" id="authlink" class="button button-secondary" target="_blank"><?php echo esc_html(__('Click here to generate an authentication token', 'wpsscf')); ?></a>
                    </p>
                    <?php 
                        }
						$wpsscf_lite_code = ''; 
						if( isset( $_GET['code'] ) && !empty( $_GET['code']) ){
							$wpsscf_lite_code = sanitize_text_field( $_GET['code'] );
						}
                    ?>
                    <p id="authtext" style=" <?php if( !empty( $token_value ) || ( isset( $_GET['code'] ) && !empty( $_GET['code']) ) ){ ?> display: inline; width: 70%; <?php } ?> " >
                      <label><?php echo esc_html(__('Client Token', 'wpsscf')); ?></label>
                      <input type="text" name="client_token" value="<?php  echo $token_value?$token_value:$wpsscf_lite_code; ?>" id="client_token"/>
                   </p>
                    <?php 
                   
				    }
                     if( !empty( $token_value ) ) {
                     ?>
                   	<p>
                        <label></label>
                        <input type="submit" name="revoke" id="revoke" value = "<?php echo esc_attr("Revoke Token"); ?>" class="button button-secondary"/>
                    </p>
                    <?php
					 }
                        
                    ?>  
                    <div class="submit-box"> <input type="Submit" name="submit" value="<?php _e('Save', 'wpsscf'); ?>"
                          class="button button-primary" />
                  <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span></div>
              </div>
              
               
               <p id="gs-validation-message"></p>
               <?php $site_url  = $_SERVER['SERVER_NAME']; ?>
               <table class="copy-url-table" cellpadding="0" cellspacing="0" width="100%" border="0px">
                    	<tr>
                    		<td><?php echo esc_html__( "Authorized Domain : ", "wpsscf" ); ?></td>
                    		<td><span id="authorized_domain"><?php echo esc_html( $site_url ); ?></span><span class="copy-icon wpsscf-button wpsscf-button-primary" id="a_domain" onclick="wpsscf_copy('authorized_domain','a_domain');"><?php echo esc_html( 'Copy', "wpsscf"  ); ?></span></td>
                    	</tr>
                    	<tr>
                    		<td width="22%"><?php echo esc_html__( "Authorised redirect URIs : ", "wpsscf" ); ?></td>
                    		<td><span id="authorized_uri"><?php echo esc_html( admin_url( 'admin.php?page=wpsyncsheets-contact-form-7' ) ); ?></span><span class="copy-icon wpsscf-button wpsscf-button-primary" onclick="wpsscf_copy('authorized_uri','a_uri');" id="a_uri"><?php echo esc_html( 'Copy', "wpsscf"  ); ?></span></td>
                    	</tr>
                     
                       </table>
               </form>
            </div>
         </div>
         
         <div  class="card wpsscf-googlesheet-box" id="pro-features">
         	<a target="_blank" href="<?php echo WPSSLCF_PRO_VERSION_URL; ?>">
	            <img src="<?php echo plugin_dir_url(__DIR__ ).'/assets/images/pro-features.png'; ?>" class="pro-features" />
            </a>
         </div>
         
      </div>
      <?php
   }
   public function wpsscf_lite_wpcf7_before_send_mail( $form ) {
   		Wpsscf_lite_Service::getClient();	
   }
   /**
    * Function - To send contact form data to google spreadsheet
    * @param object $form
    * @since 1.0
    */
   public function wpsscf_lite_save_to_google_spreadsheets( $form ) {
   	  
	  if( !Wpsscf_lite_Service::getClient() ){
		  return;
	  }
	  
	  $client     = Wpsscf_lite_Service::getClient();
	  $service    = new Google_Service_Sheets($client);	
      $submission = WPCF7_Submission::get_instance();
      
	  // get form data
      $form_id      		= $form->id();
      $form_data    		= get_post_meta( $form_id, 'advc_cf_settings' );
	  $mapping_data 		= get_post_meta( $form_id, 'field_mapping_settings' );
	  $active_headers		= get_post_meta( $form_id, 'contactsheets_active_headers' );
      $data         		= array();
	  if(!array_key_exists("IP-address",$mapping_data[0]))	{
			$mapping_data[0]['IP-address'] = "IP Address";
		}
		if(!array_key_exists("IP-address",$active_headers[0]))	{
		  
			$active_headers[0]['IP-address'] = '1';
		}
		if(!array_key_exists("page-URL",$mapping_data[0]))	{
			$mapping_data[0]['page-URL'] = "Page URL";
		}
		if(!array_key_exists("page-URL",$active_headers[0]))	{
		  
			$active_headers[0]['page-URL'] = '1';
		}
      // if contact form sheet name and tab name is not empty than send data to spreedsheet
      if ( $submission && (! empty( $form_data[0]['spreadsheetname'] ) ) && (! empty( $form_data[0]['sheetname'] ) ) ) {
         $posted_data = $submission->get_posted_data();
		 $file_data   = $submission->uploaded_files();
		 $field_data  = $this->get_form_data($form_id);
		
		 if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once( ABSPATH . 'wp-admin/includes/file.php' );
		 }
		
		 foreach( $mapping_data[0] as $key => $val ) {
		 	if( $active_headers ){
		 		if (!array_key_exists($key,$active_headers[0])){
					continue;
				}	
		 	}
			if($key == "IP-address"){
				if (!empty($_SERVER['HTTP_CLIENT_IP']))
					$data[] = $_SERVER['HTTP_CLIENT_IP'];
				elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))
					$data[] = $_SERVER['HTTP_X_FORWARDED_FOR'];
				else	
					$data[] = $_SERVER['REMOTE_ADDR'];
				continue;
			}
			if($key == "page-URL"){
				$data[] = $_SERVER['HTTP_REFERER'];
				continue;
			}
			if( is_array($posted_data[$key] ) ) {
					$data[] .= implode(',',$posted_data[$key]); 
			}else{
				$field_type = $this->searchForkey( $key, $field_data );
				if( $field_type == 'file'){
					if( !empty( $file_data[$key] ) ) {	
						$data[] = basename( $file_data[$key] );
					}else{
						$data[] = '';	
					}
					continue;
				}
				if( $field_type == 'acceptance'){
					if( $posted_data[$key] == 1 ){
						$data[] = 'Yes'	;
					}else{
						$data[] = 'No';	
					}
					continue;
				}
				$data[] = $posted_data[$key];				
			}   
		}
			$requestBody = new Google_Service_Sheets_ValueRange([
				'values' => [$data]
			]);
			
			$params = [
				'valueInputOption' => 'USER_ENTERED'
			]; 
			
			$response = $service->spreadsheets_values->append( $form_data[0]['spreadsheetname'], $form_data[0]['sheetname'], $requestBody, $params );
			
      }
   }
   /*
    * Google sheet settings page  
    * @since 1.0
    */
   public function cf7_editor_panel_google_sheet( $post ) {
   ?>
   	<div id="informationdivwpsscf" class="postbox">
			<div class="inside">
            <img src="<?php echo plugin_dir_url(__FILE__ );?>../assets/images/notice-logo.png">
			<?php /*?><h3><?php echo esc_html( __( 'WPSyncSheets Pro Features', 'wpsscf' ) ); ?></h3><?php */?>
				<ul>
					<li><?php echo esc_html( __( 'Enable / Disable Sheet Headers', 'wpsscf' ) ); ?></li>
					<li><?php echo esc_html( __( 'Edit Sheet Headers', 'wpsscf' ) ); ?></li>
					<li><?php echo esc_html( __( 'Sorting Sheet Headers', 'wpsscf' ) ); ?></li>
					<li><?php echo esc_html( __( 'Freeze Sheet Headers', 'wpsscf' ) ); ?></li>
                    <li><?php echo esc_html( __( 'IP Address and Page URL Sheet Headers', 'wpsscf' ) ); ?></li>
					
					<li><?php echo esc_html( __( 'Submission Date', 'wpsscf' ) ); ?></li>
                    <li><?php echo esc_html( __( 'Special Mail Tags Options', 'wpsscf' ) ); ?></li>
             
					<li><?php echo esc_html( __( 'Clear Spreadsheet', 'wpsscf' ) ); ?></li>
				</ul>
				<a class="button button-primary" target="_blank" href="<?php echo WPSSLCF_PRO_VERSION_URL; ?>"><?php echo esc_html( __( 'Buy Now', 'wpsscf' ) ); ?></a>
			</div>
		</div>
   <?php 
   	  if( isset($_GET['post'] ) ) {
		  $form_id    =  sanitize_text_field( $_GET['post'] );
		  $form_data  =  get_post_meta( $form_id, 'advc_cf_settings' );
		  $client     =  Wpsscf_lite_Service::getClient();
		  $google_settings_value = get_option('advc_cf_google_settings');
			$wpsscf_lite_error = '';
			if( empty( $google_settings_value[0] ) ) {
				$wpsscf_lite_error = '<strong class="err-msg">Error: Please generate authentication token , <a href="'. admin_url( 'admin.php?page=wpsyncsheets-contact-form-7' ) . '">Click here</a> to check more information.';	
			}else if( !empty( $google_settings_value[2] ) ) {
				if( !Wpsscf_lite_Service::getClient() ){ 
					$wpsscf_lite_error = Wpsscf_lite_Service::getClient( 1 );
					if( $wpsscf_lite_error == 'Invalid token format' ){
						$wpsscf_lite_error = '<strong class="err-msg">Error: Invalid Token - <a href="'. admin_url( 'admin.php?page=wpsscf' ) . '">Click here</a> to check more information.';
					}else{
						$wpsscf_lite_error = '<strong class="err-msg">Error: '.$wpsscf_lite_error.'</strong>';
					}
			   } 
			}
			if( !empty( $wpsscf_lite_error ) ){ 
				echo $wpsscf_lite_error;
				return;
			} 
		  
		  $sheetarray =  Wpsscf_lite_Service::list_googlespreedsheet();
		  
		  if( isset( $form_data[0]['spreadsheetname'] ) && $form_data[0]['spreadsheetname'] != 'new' ){
			$sheetname = Wpsscf_lite_Service::sheet_for_form_setting( $form_data );
		  }
		  if(isset($sheetname)){
			$checkheaders = Wpsscf_lite_Service::check_spreadsheet_header_value( $form_id );
		  }
		  ?>
		  <form method="post" id="googlesetting">
			
			 <div class="gs-fields">
				<h2><span><?php echo esc_html( __( 'WPSyncSheets Lite For Contact Form 7 Settings', 'wpsscf' ) ); ?></span></h2>
				<p>
				   <label><?php echo esc_html( __( 'Select Google Spreadsheet', 'wpsscf' ) ); ?></label>
				   <select name="advc-cf-sheet[spreadsheetname]" id="spreadsheetid" >
						<?php
							if (! empty($sheetarray)) {
							 foreach ($sheetarray as $key => $val)  {
								 if($form_data[0]['spreadsheetname'] == $key ){ ?>
									<option value="<?php echo esc_attr($key);?>" selected><?php echo esc_html__( $val, "wpsscf" ); ?></option>
									<?php
								}else{
							?>
							<option value="<?php echo esc_attr($key);?>"><?php echo esc_html__( $val, "wpsscf" ); ?></option>
							<?php
								}
							  }
							}
							?> 
					</select>
					<?php if( isset( $form_data[0]['spreadsheetname'] ) && !empty( $form_data[0]['spreadsheetname'] ) ){ ?>
					
					<a id="view_spreadsheet" target="_blank" href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/'. $form_data[0]['spreadsheetname']); ?>" class="wpsscf-button"><?php echo esc_html( __( 'View Spreadsheet', 'wpsscf' ) ); ?></a>
                    <a id="download_spreadsheet" target="_blank" href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/'. $form_data[0]['spreadsheetname'].'/export'); ?>" class="wpsscf-button"><?php echo esc_html( __( 'Download Spreadsheet', 'wpsscf' ) ); ?></a>
					<?php } ?>
				</p>
				<?php 
					if( isset($form_data[0]['spreadsheetname']) && $form_data[0]['spreadsheetname'] != 'new' ){
				?>
				<p class="custom-sheet">
				<input type="hidden" id="prev_selected_sheet" value="<?php echo $form_data[0]['spreadsheetname']; ?>" />
				   <label><?php echo esc_html( __( 'Select Sheet Name', 'wpsscf' ) ); ?></label>
				   <select name="advc-cf-sheet[sheetname]" id="sheetname" >
						<?php
							if (! empty($sheetname)) {
								?>
								<option value=""><?php echo esc_html( __( 'Select Sheet', 'wpsscf' ) ); ?></option>
								<?php
							 foreach ($sheetname as $key => $val)  {
								 if($form_data[0]['sheetname'] == $val ){ ?>
									<option value="<?php echo esc_attr($val);?>" selected><?php echo esc_html__( $val );?></option>
									<?php
								}else{
							?>
							<option value="<?php echo esc_attr($val);?>"><?php echo esc_html__( $val );?></option>
							<?php
								}
							 }
							}
							?> 
					</select>
				</p>
				<?php } ?>
					
					<p class="custom-new-sheet">
				   <label><?php echo esc_html( __( 'Enter Spreadsheet name', 'wpsscf' ) ); ?></label>
				   <input type="text" name="new_spreadsheetname">
				   </p>
				   <p class="custom-new-sheet">
					<label><?php echo esc_html( __( 'Enter Sheet name', 'wpsscf' ) ); ?></label>
					<input type="text" name="new_sheetname">
				   </p>
					
					<?php
					
					if( isset( $form_data[0]['sheetname'] ) && !empty( $form_data[0]['sheetname'] ) ) {
					?>
					<p class="mapfields">
					   <label><?php echo esc_html( __( 'Sheet Headers', 'wpsscf' ) ); ?></label>
					  <?php  $post_data = $this->get_form_data($_GET['post']);  ?>
					</p>
					<?php
					$form_fields    		= $this->single_array($post_data);
					$mapping_fields 		= get_post_meta( $form_id, 'field_mapping_settings');
					$active_headers			= get_post_meta( $form_id, 'contactsheets_active_headers' );
					$new_headers			= array();
						
					array_push($form_fields,"IP-address");
					array_push($form_fields,"page-URL");
					
					if( !empty( $mapping_fields[0] ) ) { 
						if(!array_key_exists("IP-address",$mapping_fields[0]))	{
							$mapping_fields[0]['IP-address'] = "IP Address";
						}
						if(!array_key_exists("page-URL",$mapping_fields[0]))	{
							$mapping_fields[0]['page-URL'] = "Page URL";
						}
						if(!array_key_exists("IP-address",$active_headers[0]))	{
							$active_headers[0]['IP-address'] = "1";
						}
						if(!array_key_exists("page-URL",$active_headers[0]))	{
							$active_headers[0]['page-URL'] = "1";
						}
						
						$j=0;
						echo '<ul class="sheet-headers">';
						
						foreach( $mapping_fields[0] as $shorcode => $header_title ){
							
						$is_active = '';
						if( $active_headers ){
							if ( array_key_exists( $shorcode,$active_headers[0] ) ) {
								$is_active = 'checked';
							}	
						}else{ $is_active = 'checked'; }
							
					?>   
					 
					 <li class="ui-state-default ui-sortable-handle"> 
					  <label for="c_<?php echo $j; ?>"><span class="contacttextfield"><?php echo esc_html($header_title); ?></span>
					  <input type="checkbox" class="wpsscf_active" id="c_<?php echo $j; ?>" name="active_header_value_<?php echo $j; ?>" value="1" <?php echo esc_attr( $is_active ); ?> >
					  <input type="hidden" class="header_shortcode" name="header_shortcode_<?php echo $j; ?>" value="<?php echo esc_attr( $shorcode ); ?>"/>
					  <input type="hidden" class="header_value" name="header_value_<?php echo $j; ?>" value="<?php echo esc_attr( $header_title ); ?>"/>
					  <span class="fieldsmap"><?php echo __( 'Map Field : ', 'wpsscf' ).esc_html( $shorcode ); ?></span>
					</li>
					
					<?php $j++; } ?> </ul>
					<?php }else{ ?>
						<ul class="sheet-headers">
					<?php 
						$is_active = 'checked';
						for( $i = 0; $i<count( $form_fields ); $i++ ){
							$field = ucwords(preg_replace('/[^A-Za-z0-9\-]/', ' ', $form_fields[$i]));
							$field = ucwords(str_replace('-',' ',$field));
					?>
					  <li class="ui-state-default ui-sortable-handle">
					  <label for="c_<?php echo $i; ?>"><span class="contacttextfield"><?php echo esc_html($field); ?></span>
					  <input type="checkbox" class="wpsscf_active" id="c_<?php echo $i; ?>" name="active_header_value_<?php echo $i; ?>" value="1" <?php echo esc_attr( $is_active ); ?> >
					  </label>
					  <input type="hidden" class="header_shortcode" name="header_shortcode_<?php echo $i; ?>" value="<?php echo esc_attr( $form_fields[$i] ); ?>"/>
					  <input type="hidden" class="header_value" name="header_value_<?php echo $i; ?>" value="<?php echo esc_attr( $field ); ?>"/>
					  <span class="fieldsmap"><?php echo __( 'Map Field : ', 'wpsscf' ).$form_fields[$i]; ?></span>
					</li>
					<?php } ?>
				</ul>
			<?php }  } ?>
		</div>
	</form>
		  <?php   
	 }else{    
		 echo esc_html( __( 'Please save your newly created form for WPSyncSheets settings.', 'wpsscf' ) );	 
	} 
}   
   
   /**
	* Prepare Google Spreadsheet list
	* 
	* @access public
	* @return array $sheetarray
	*/
   public static function list_googlespreedsheet()
	{	
		$client  = Wpsscf_lite_Service::getClient();
		
		$service = new Google_Service_Drive( $client );
	
		/* Build choices array. */
		$sheetarray = array(
				'' => __( 'Select Google Spreeadsheet List', 'wpsscf' ),
		);
		 
		// Print the names and IDs for up to 10 files.
		$optParams = array(
		  'fields' => 'nextPageToken, files(id, name, mimeType)',
		  'q' => "mimeType='application/vnd.google-apps.spreadsheet' and trashed = false"
		 
		);
		$results = $service->files->listFiles($optParams);
		if ( count($results->getFiles() ) == 0) {
			$sheetarray['new'] = __( "Create New", 'wpsscf');
		} else {
			foreach ( $results->getFiles() as $file ) {
				$sheetarray[$file->getId()] = __($file->getName(), 'wpsscf' );
			}				
			$sheetarray['new'] = __( "Create New Spreadsheet", 'wpsscf' );
		}
		return $sheetarray;
	}
	
		/**
	 * Prepare Google Spreedsheet sheet name for feed setting.
	 * 
	 * @access public
	 * @return array $choices
	 */
	public function sheet_for_form_setting($data) {
		
		/* Build choices array. */
		$choices = __( "Select a Sheet List", 'wpsscf' );
		
		/* Get feed settings. */
		$settings = isset( $data[0]['spreadsheetname'] ) ? $data[0]['spreadsheetname'] : '';
		
		if( $data[0]['spreadsheetname'] == '' || $data[0]['spreadsheetname'] == 'new' ){
			return $choices;
		}
		
		//get worksheet name
		$client        = $this->getClient();
		$servicesheet  = new Google_Service_Sheets( $client );
		$spreadsheetId = sanitize_text_field( $data[0]['spreadsheetname'] );
		$response      = $servicesheet->spreadsheets->get( $spreadsheetId );
		
		foreach($response->getSheets() as $s) {
			$sheets[] = $s['properties']['title'];
		}
		
		return $sheets;
	}	
	
   public function get_form_data( $form )
    {
        $assoc_arr = array();
        $meta      = get_post_meta( $form, '_form', true );
        $fields    = $this->get_fields( $meta );
        foreach ( $fields as $field ) {
            $single = $this->get_field_assoc( $field );
            if ( $single ) {
                $assoc_arr[] = $single;
            }
        }
        return $assoc_arr;
    }
   public function get_fields( $meta )
    {
        $regexp = '/\[.*\]/';
        $arr    = array();
		
        if ( preg_match_all( $regexp, $meta, $arr ) == false ) {
            return false;
        }
		
        return $arr[0];
    }
	
	
	public function get_field_assoc($content)
    {
        $regexp_type = '/(?<=\[)[^\s\*]*/';
        $regexp_name = '/(?<=\s)[^\s\]]*/';
		
        $arr_type = array();
        $arr_name = array();
        if ( preg_match( $regexp_type, $content, $arr_type ) == false ) {
            return false;
        }
        if ( !in_array( $arr_type[0], $this->allowed_tags ) ) {
            return false;
        }
        if ( preg_match( $regexp_name, $content, $arr_name ) == false ) {
            return false;
        }
			 
        return array( $arr_type[0] => $arr_name[0] );
    }
	
	public function searchForkey( $value, $array ) {
	   foreach ( $array as $key => $val ) {
		   $key  = array_search( $value, $val );
		   if( $key )
			   return $key;
	   }
	   return null;
	}
   
   /**
	* Generate token for the user and refresh the token if it's expired.
	*
	* @return array
	*/
	public static function getClient( $flag = 0 )
	{	
		Wpsscf_lite_Service::wpsscf_load_library();
		$google_settings = get_option( 'advc_cf_google_settings' );
		
		$clientId     = sanitize_text_field( $google_settings[0] );
		$clientSecert = sanitize_text_field( $google_settings[1] );
		$client       = new Google_Client();
		$client->setApplicationName('WPSyncSheets');
		$client->setScopes(Google_Service_Sheets::SPREADSHEETS_READONLY);
		$client->setScopes(Google_Service_Drive::DRIVE_METADATA_READONLY);
		$client->addScope(Google_Service_Sheets::SPREADSHEETS);
		$client->setClientId($clientId);
		$client->setClientSecret($clientSecert);
		$client->setRedirectUri( esc_html( admin_url( 'admin.php?page=wpsyncsheets-contact-form-7' ) ) );
		$client->setAccessType('offline');
		$client->setApprovalPrompt('force');
		try{
			// Load previously authorized credentials from a file.
			$auth_token = sanitize_text_field( $google_settings[2] );
			if(empty( $auth_token )){
				$auth_url = $client->createAuthUrl();
				$flag = 1;
				$var = array( $auth_url,$flag );
				return $var;
			}
			$wpsscf_lite_accessToken = get_option( 'contactsheets_google_accessToken' );
			if ( !empty( $wpsscf_lite_accessToken ) ) {
				$accessToken = json_decode( $wpsscf_lite_accessToken, true );
			} else {
				if ( empty( $auth_token ) ) {
					$auth_url = $client->createAuthUrl();
					return $auth_url;
				}
				else{
					$authCode = trim($auth_token);
					// Exchange authorization code for an access token.
					$accessToken = $client->fetchAccessTokenWithAuthCode( $authCode );
					// Store the credentials to disk.
					update_option('contactsheets_google_accessToken', json_encode( $accessToken ) );
				}
			}
			 $client->setAccessToken( $accessToken );
			// Refresh the token if it's expired.
			if ( $client->isAccessTokenExpired() ) {
				// save refresh token to some variable
				$refreshTokenSaved = $client->getRefreshToken();			
				$client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
				 // pass access token to some variable
				$accessTokenUpdated = $client->getAccessToken();
				// append refresh token
				$accessTokenUpdated['refresh_token'] = $refreshTokenSaved;
				//Set the new acces token
				$accessToken = $refreshTokenSaved;
				update_option('contactsheets_google_accessToken', json_encode( $accessTokenUpdated ) );
				$accessToken = json_decode( json_encode( $accessTokenUpdated ), true); 
				$client->setAccessToken($accessToken);
			}
		}catch( Exception $e ){
			if( $flag ){
				return $e->getMessage();
			}else{
				return false;	
			}		
		}
		return $client;
	}
	
	public static function single_array($arr){
		$new_arr = array();
		foreach( $arr as $key ){
			if( is_array( $key ) ){
				$arr1= Wpsscf_lite_Service::single_array($key);
				foreach( $arr1 as $k ){
					$new_arr[]=$k;
				}
			}
			else{
				$new_arr[]=$key;
			}
		}
		return $new_arr;
	}
  /**
	* Prepare Google Spreedsheet sheet headers for mapping fields to form fields.
	* 
	* @access public
	* @return array $choices
	*/
	public static function check_spreadsheet_header_value($form_id, $param = 0){
		
		$form_data = get_post_meta( $form_id, 'advc_cf_settings' );
		
		if((! empty( $form_data[0]['spreadsheetname'] ))  && (! empty( $form_data[0]['sheetname'] ) ) )
		{			
			$client        = Wpsscf_lite_Service::getClient();
			$servicesheet  = new Google_Service_Sheets( $client );
			$spreadsheetid = sanitize_text_field( $form_data[0]['spreadsheetname'] );
			$spredsheet    = sanitize_text_field( $form_data[0]['sheetname'].'!A1:Z1' );
			$response      = $servicesheet->spreadsheets_values->get( $spreadsheetid, $spredsheet );
			$values        = $response->getValues();
			
			if($param == 1){
				return $response['values'];	
			}
			if ( empty( $response['values'] ) ) {
				return true;
			} else {
				return false;
			}
		}
	}
}
$Wpsscf_lite_Service = new Wpsscf_lite_Service();