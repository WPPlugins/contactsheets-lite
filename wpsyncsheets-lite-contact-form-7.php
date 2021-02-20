<?php
/*
  Plugin Name: WPSyncSheets Lite For Contact Form 7
  Plugin URI: https://www.wpsyncsheets.com/wpsyncsheets-for-contact-form-7/
  Description: Send your Contact Form 7 data to your Google Sheets spreadsheet.
  Version: 1.0
  Author: Creative Werk Designs 
  Author URI: http://www.creativewerkdesigns.com/
 */
if ( ! defined('ABSPATH') ) {
   exit; // Exit if accessed directly
}  
// Declare some global constants
define( 'WPSYNCSHEETS_LITE_VERSION', '1.0' );
define( 'WPSYNCSHEETS_LITE_DB_VERSION', '1.0' ); 
define( 'WPSYNCSHEETS_LITE_ROOT', dirname(__FILE__) );
define( 'WPSYNCSHEETS_LITE_URL', plugins_url('/', __FILE__) );
define( 'WPSYNCSHEETS_LITE_BASE_FILE', basename(dirname(__FILE__)) . '/wpsscf-lite.php' );
define( 'WPSYNCSHEETS_LITE_BASE_NAME', plugin_basename(__FILE__) );
define( 'WPSYNCSHEETS_LITE_PATH', plugin_dir_path(__FILE__) );//use for include files to other files
define( 'WPSSLCF_PRO_VERSION_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-contact-form-7/' ); 
define( 'WPSSLCF_DOCUMENTATION_URL', 'https://docs.wpsyncsheets.com/wpssc-introduction/' );
define( 'WPSSLCF_DOC_SHEET_SETTING_URL', 'https://docs.wpsyncsheets.com/wpssc-google-sheets-api-settings/');
define( 'WPSSLCF_SUPPORT_URL', 'https://support.wpsyncsheets.com/index.php/signup?plugin=wpssc' );

/*
 * include utility classes
 */  
if( !get_option( 'active_contactsheets' ) ){
	if ( ! class_exists( 'Wpsscf_lite_Utility' ) ) {
	   include( WPSYNCSHEETS_LITE_ROOT . '/includes/wpsscf-lite-utility.php' );
	}
	if ( ! class_exists( 'Wpsscf_lite_Service' ) ) {
	   include( WPSYNCSHEETS_LITE_ROOT . '/includes/wpsscf-lite-service.php' );
	}
	if( !function_exists( 'composerRequired7e59b00b8fddc8385312f117ab4f39c' ) )
	  require_once WPSYNCSHEETS_LITE_ROOT . '/includes/lib/vendor/autoload.php';
}
/*
 * Main WPSyncSheets Lite connector class 
 * @class Wpsscf_lite_Init
 * @since 1.0
 */
class Wpsscf_lite_Init {
   /**
    *  Set things up.
    *  @since 1.0
    */
   public function __construct() {
      // validate is contact form 7 plugin exist
      add_action( 'admin_init', array( $this, 'validate_parent_plugin_exists' ) );
      // load the js and css files
      add_action( 'init', array( $this, 'load_css_and_js_files' ) );
      // Add custom link for our plugin
      add_filter( 'plugin_action_links_' . WPSYNCSHEETS_LITE_BASE_NAME, array( $this, 'wpsscf_lite_plugin_action_links' ) );
   }
   /** 
    * Validate parent Plugin Contact Form 7 exist and activated
    * @access public
    * @since 1.0
    */
   public function validate_parent_plugin_exists() {
      $plugin = plugin_basename(__FILE__);
      if ( ( ! is_plugin_active('contact-form-7/wp-contact-form-7.php') ) && ( ! is_plugin_active('wpsscf-lite/wpsscf-lite') ) ) {
         add_action( 'admin_notices', array( $this, 'contact_form_7_missing_notice' ) );
      }
   }
   /**
    * If Contact Form 7 plugin is not installed or activated then throw the error
    *
    * @access public
    * @return mixed error_message, an array containing the error message
    *
    * @since 1.0 initial version 
    */
   public function contact_form_7_missing_notice() {
     
	  echo '<div class="notice error wpsslw-error">

				<div class="wpsscf-message-icon" style="padding: 10px 0px 23px 0px;">

				<img src="'.plugin_dir_url(__FILE__ ).'/assets/images/notice-logo.png" style="float:left;margin-right: 10px;">

					<p style="padding-left: 64px;padding-top: 11px;">WPSyncSheets Lite For Contact Form 7 plugin requires <a href='.esc_url("https://wordpress.org/plugins/contact-form-7/").'>Contact Form 7</a> plugin to be active!</p>

					</div>

			</div>';
	  
   }
   
   public function load_css_and_js_files() {
      add_action( 'admin_print_styles', array( $this, 'add_css_files' ) );
      add_action( 'admin_print_scripts', array( $this, 'add_js_files' ) );
   }
   /**
    * enqueue CSS files
    * @since 1.0
    */
   public function add_css_files() {
      if ( is_admin() && ( isset( $_GET['page'] ) && ( ( $_GET['page'] == 'wpcf7' ) || ( $_GET['page'] == 'wpsyncsheets-contact-form-7' ) || ( $_GET['page'] == 'wpcf7' ) ) ) ) {
         wp_enqueue_style( 'wpsscf', WPSYNCSHEETS_LITE_URL . 'assets/css/wpsscf.css', WPSYNCSHEETS_LITE_VERSION, true );
      }
   }
   /**
    * enqueue JS files
    * @since 1.0
    */
   public function add_js_files() {
      if ( is_admin() && ( isset( $_GET['page'] ) && ( ( $_GET['page'] == 'wpcf7' ) || ( $_GET['page'] == 'wpsyncsheets-contact-form-7' ) || ( $_GET['page'] == 'wpcf7' ) ) ) ) {
         	wp_enqueue_script( 'wpsscf', WPSYNCSHEETS_LITE_URL . 'assets/js/wpsscf.js', WPSYNCSHEETS_LITE_VERSION, true);
		    wp_localize_script( 'wpsscf','ajax_login_object',array( 'ajaxurl' => admin_url('admin-ajax.php' ) ) );
      }
   }
   /**
    * Add custom link for the plugin beside activate/deactivate links
    * @param array $links Array of links to display below our plugin listing.
    * @return array Amended array of links.    * 
    * @since 1.0
    */
   public function wpsscf_lite_plugin_action_links( $links ) {
      // We shouldn't encourage editing our plugin directly.
      unset( $links['edit'] );
      // Add our custom links to the returned array value.
      return array_merge( array(
          '<a href="' . admin_url('admin.php?page=wpsyncsheets-contact-form-7') . '">' . __('Settings', 'wpsscf') . '</a>'
              ), $links );
   }
}
if( !get_option( 'active_contactsheets' ) ){
// Initialize Wpsscf_lite_Init class
	$init = new Wpsscf_lite_Init();
}
