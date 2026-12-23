<?php
/*
Plugin Name: Contact Form Email
Plugin URI: https://form2email.dwbooster.com/download
Description: Contact form that sends the data to email and also to a database list and CSV file.
Version: 1.3.81
Author: CodePeople
Author URI: https://form2email.dwbooster.com
Text Domain: contact-form-to-email
License: GPLv2
*/

if ( ! defined( 'ABSPATH' ) ) exit;

if (!defined('CP_CFEMAIL_AUTH_INCLUDE')) define('CP_CFEMAIL_AUTH_INCLUDE',true);
if (!defined('CP_CFEMAIL_VERSION')) define('CP_CFEMAIL_VERSION', '1.3.81');

define('CP_CFEMAIL_DEFER_SCRIPTS_LOADING', (get_option('CP_CFTE_LOAD_SCRIPTS',"1") == "1"?true:false));

define('CP_CFEMAIL_DEFAULT_form_structure', '[[{"name":"fullname","index":0,"title":"Name","ftype":"ftext","userhelp":"","csslayout":"","required":true,"predefined":"","size":"medium"},{"name":"email","index":1,"title":"Email","ftype":"femail","userhelp":"","csslayout":"","required":true,"predefined":"","size":"medium"},{"name":"subject","index":2,"title":"Subject","required":true,"ftype":"ftext","userhelp":"","csslayout":"","predefined":"","size":"medium"},{"name":"message","index":3,"size":"large","required":true,"title":"Message","ftype":"ftextarea","userhelp":"","csslayout":"","predefined":""}],[{"title":"","description":"","formlayout":"top_aligned"}]]');

define('CP_CFEMAIL_DEFAULT_fp_subject', 'Contact from the website...');
define('CP_CFEMAIL_DEFAULT_fp_inc_additional_info', 'false');
define('CP_CFEMAIL_DEFAULT_fp_return_page', get_site_url());
define('CP_CFEMAIL_DEFAULT_fp_message', "The following contact message has been sent:\n\n<%INFO%>\n\n");

define('CP_CFEMAIL_DEFAULT_cu_enable_copy_to_user', 'true');
define('CP_CFEMAIL_DEFAULT_cu_user_email_field', 'email');
define('CP_CFEMAIL_DEFAULT_cu_subject', 'Confirmation: Message received...');
define('CP_CFEMAIL_DEFAULT_cu_message', "Thank you for your message. We will reply you as soon as possible.\n\nThis is a copy of the data sent:\n\n<%INFO%>\n\nBest Regards.");
define('CP_CFEMAIL_DEFAULT_email_format','text');

define('CP_CFEMAIL_DEFAULT_vs_use_validation', 'true');

define('CP_CFEMAIL_DEFAULT_vs_text_is_required', 'This field is required.');
define('CP_CFEMAIL_DEFAULT_vs_text_is_email', 'Please enter a valid email address.');

define('CP_CFEMAIL_DEFAULT_vs_text_datemmddyyyy', 'Please enter a valid date with the format mm/dd/yyyy');
define('CP_CFEMAIL_DEFAULT_vs_text_dateddmmyyyy', 'Please enter a valid date with the format dd/mm/yyyy');
define('CP_CFEMAIL_DEFAULT_vs_text_number', 'Please enter a valid number.');
define('CP_CFEMAIL_DEFAULT_vs_text_digits', 'Please enter only digits.');
define('CP_CFEMAIL_DEFAULT_vs_text_max', 'Please enter a value less than or equal to %0%.');
define('CP_CFEMAIL_DEFAULT_vs_text_min', 'Please enter a value greater than or equal to %0%.');

define('CP_CFEMAIL_DEFAULT_cv_enable_captcha', 'false');
define('CP_CFEMAIL_DEFAULT_cv_enable_captchainvisible', 'true');
define('CP_CFEMAIL_DEFAULT_cv_width', '170');
define('CP_CFEMAIL_DEFAULT_cv_height', '65');
define('CP_CFEMAIL_DEFAULT_cv_chars', '5');
define('CP_CFEMAIL_DEFAULT_cv_font', 'font-1.ttf');
define('CP_CFEMAIL_DEFAULT_cv_min_font_size', '25');
define('CP_CFEMAIL_DEFAULT_cv_max_font_size', '30');
define('CP_CFEMAIL_DEFAULT_cv_noise', '190');
define('CP_CFEMAIL_DEFAULT_cv_noise_length', '4');
define('CP_CFEMAIL_DEFAULT_cv_background', 'ffffff');
define('CP_CFEMAIL_DEFAULT_cv_border', 'ffffff');
define('CP_CFEMAIL_DEFAULT_cv_text_enter_valid_captcha', 'Please enter a valid captcha code.');


/* initialization / install */

include_once dirname( __FILE__ ) . '/classes/cp-base-class.inc.php';
include_once dirname( __FILE__ ) . '/cp-main-class.inc.php';
include_once dirname( __FILE__ ) . '/classes/cp-privacy.inc.php';
include_once dirname( __FILE__ ) . '/classes/cp-abilities.inc.php';
include_once dirname( __FILE__ ) . '/classes/cp-ai-engine.inc.php';
include_once dirname( __FILE__ ) . '/classes/cp-ai-chat.inc.php';

$cp_cfte_plugin = new CP_ContactFormToEmail;
$cp_cfte_ai_engine = new CP_ContactFormToEmail_AI_Engine( $cp_cfte_plugin );
$cp_cfte_plugin->ai_engine = $cp_cfte_ai_engine;
$cp_cfte_ai_chat = new CP_ContactFormToEmail_AI_Chat( $cp_cfte_plugin );
$cp_cfte_plugin->ai_chat = $cp_cfte_ai_chat;
$cp_cfte_privacy = new CP_ContactFormToEmail_Privacy( $cp_cfte_plugin );
$cp_cfte_abilities = new CP_ContactFormToEmail_Abilities( $cp_cfte_plugin );

register_activation_hook(__FILE__, array($cp_cfte_plugin,'install') );
register_deactivation_hook(__FILE__, array('CP_ContactFormToEmail_Privacy', 'unschedule_retention_cron') );
add_action( 'media_buttons', array($cp_cfte_plugin, 'insert_button'), 11);
add_action( 'init', array($cp_cfte_plugin, 'data_management'));

function cfte_plugin_init() {
   load_plugin_textdomain( 'contact-form-to-email', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
   $ao_options = get_option('autoptimize_js_exclude',"seal.js, js/jquery/jquery.js");
   if (!strpos($ao_options,'stringify.js'))
      update_option('autoptimize_js_exclude',"jQuery.stringify.js,jquery.validate.js,".$ao_options);
}
add_action('init', 'cfte_plugin_init');

//START: activation redirection
function cfte_activation_redirect( $plugin, $network_wide = false ) {
    if (
        $plugin === plugin_basename( __FILE__ ) &&
        ! $network_wide &&
        ( ! isset( $_POST['action'] ) || $_POST['action'] !== 'activate-selected' ) &&
        ( ! isset( $_POST['action2'] ) || $_POST['action2'] !== 'activate-selected' ) &&
        ! isset( $_GET['activate-multi'] )
    ) {
        set_transient( 'cfte_do_activation_redirect', 1, 30 );
    }
}
add_action( 'activated_plugin', 'cfte_activation_redirect', 10, 2 );

function cfte_maybe_activation_redirect() {
    if ( ! get_transient( 'cfte_do_activation_redirect' ) ) {
        return;
    }
    delete_transient( 'cfte_do_activation_redirect' );

    if (
        wp_doing_ajax() ||
        ( defined( 'WP_CLI' ) && WP_CLI ) ||
        is_network_admin() ||
        isset( $_GET['activate-multi'] ) ||
        ! current_user_can( 'edit_pages' )
    ) {
        return;
    }

    wp_safe_redirect( admin_url( 'admin.php?page=cp_contactformtoemail' ) );
    exit;
}
add_action( 'admin_init', 'cfte_maybe_activation_redirect' );
//END: activation redirection

if ( is_admin() ) {    
    add_action('admin_enqueue_scripts', array($cp_cfte_plugin,'insert_adminScripts'), 1);    
    add_filter("plugin_action_links_".plugin_basename(__FILE__), array($cp_cfte_plugin,'plugin_page_links'));   
    add_action('admin_menu', array($cp_cfte_plugin,'admin_menu') );
    add_action('enqueue_block_editor_assets', array($cp_cfte_plugin,'gutenberg_block') );
    add_action('enqueue_block_assets', array($cp_cfte_plugin,'gutenberg_block_editor_styles') );
    add_action('wp_loaded', array($cp_cfte_plugin, 'data_management_loaded') );
    add_action('wp_ajax_run_email_diagnostic',  array($cp_cfte_plugin, 'handle_email_diagnostic_ajax') );

    add_action( 'wp_ajax_cfte_toggle_ai_reply', array( $cp_cfte_plugin, 'handle_toggle_ai_reply_ajax' ) );
    add_action( 'wp_ajax_cfte_set_ai_reply_engine', array( $cp_cfte_plugin, 'handle_set_ai_reply_engine_ajax' ) );
    add_action('wp_ajax_cfte_generate_ai_reply', array($cp_cfte_plugin, 'handle_generate_ai_reply_ajax') );
    add_action( 'wp_ajax_cfte_run_ai_diagnostic', array( $cp_cfte_ai_engine, 'handle_run_ai_diagnostic_ajax' ) );
    add_action( 'wp_ajax_cfte_clear_ai_cooldowns', array( $cp_cfte_ai_engine, 'handle_clear_cooldowns_ajax' ) );
    add_action('wp_ajax_cfte_send_reply', array($cp_cfte_plugin, 'handle_send_reply_ajax') );
    add_action('wp_ajax_cfte_get_nonce', array($cp_cfte_plugin, 'handle_get_nonce_ajax') );
    add_action('wp_ajax_nopriv_cfte_get_nonce', array($cp_cfte_plugin, 'handle_get_nonce_ajax') );
    add_action( 'wp_ajax_cfte_ai_chat', array( $cp_cfte_ai_chat, 'handle_chat_ajax_request' ) );
    add_action( 'wp_ajax_nopriv_cfte_ai_chat', array( $cp_cfte_ai_chat, 'handle_chat_ajax_request' ) );
    add_action( 'wp_ajax_cfte_ai_handoff', array( $cp_cfte_ai_chat, 'handle_handoff_ajax_request' ) );
    add_action( 'wp_ajax_nopriv_cfte_ai_handoff', array( $cp_cfte_ai_chat, 'handle_handoff_ajax_request' ) );
    add_action('wp_ajax_cfte_dismiss_quickstart', array($cp_cfte_plugin, 'handle_dismiss_quickstart_ajax') );
} else {    
    add_shortcode( $cp_cfte_plugin->shorttag, array($cp_cfte_plugin, 'filter_content') );    
}  

// register gutemberg block
if (function_exists('register_block_type'))
{
    register_block_type('cfte/form-rendering', array(
                        'api_version'     => 3,     
                        'attributes'      => array(
                                'formId'    => array(
                                    'type'      => 'string'
                                ),
                                'instanceId'    => array(
                                    'type'      => 'string'
                                ),
                            ),
                        'render_callback' => array($cp_cfte_plugin, 'render_form_admin')
                    )); 
}

add_filter( 'block_categories_all', 'cfte_register_block_category', 10, 2 );

function cfte_register_block_category( $categories, $post ) {
    return array_merge(
        $categories,
        array(
            array(
                'slug'  => 'contact-form-to-email',
                'title' => __( 'Contact Form to Email', 'contact-form-to-email' ),
            ),
        )
    );
}

$codepeople_promote_banner_plugins[ 'contact-form-to-email' ] = array( 'plugin_name' => 'Contact Form Email', 'plugin_url'  => 'https://wordpress.org/support/plugin/contact-form-to-email/reviews/?#new-post');
require_once 'banner.php';

// improve block
$codepeople_cftedk_banner_plugins[ 'contact-form-to-email' ] = array( 'plugin_name' => 'Contact Form Email', 'plugin_url'  => 'https://form2email.dwbooster.com/download');
require_once 'bannerdk.php';

// optional opt-in deactivation feedback
require_once 'cp-feedback.php';


// code for compatibility with third party scripts
add_filter('litespeed_cache_optimize_js_excludes', 'cfte_litespeed_cache_optimize_js_excludes' );
function cfte_litespeed_cache_optimize_js_excludes($options)
{
    return  "jquery.validate.min.js\njQuery.stringify.js\njquery.validate.js\njquery.js\n".$options;
}


// code for compatibility with third party scripts
add_filter('option_sbp_settings', 'cpcfte_sbp_fix_conflict' );
function cpcfte_sbp_fix_conflict($option)
{
    if(!is_admin())
    {
       if(is_array($option) && isset($option['jquery_to_footer'])) 
           unset($option['jquery_to_footer']);
    }
    return $option;
}

// elementor integration
include_once dirname( __FILE__ ) . '/controllers/elementor/cp-elementor-widget.inc.php';


add_action( 'init', function(){
    add_filter( 'get_post_metadata', function( $v, $object_id, $meta_key, $single, $meta_type = '' ){
        if ( '_elementor_element_cache' == $meta_key ) {
            global $wpdb;
            if ( $wpdb->get_var( $wpdb->prepare('SELECT COUNT(*) FROM ' . $wpdb->postmeta . ' WHERE post_id=%d AND meta_key="_elementor_element_cache" AND meta_value LIKE "%orm_structure%";', $object_id ) ) ) return false;
        }
        return $v;
    }, 10, 5 );
} );



// Exclude from SiteGround Speed Optimizer JS Combination
add_filter( 'sgo_javascript_combine_exclude', 'cfte_plugin_apphourbk_exclude_js_from_combination' );
function cfte_plugin_apphourbk_exclude_js_from_combination( $exclude_list ) {
    $exclude_list[] = 'cp_contactformtoemail_validate_script';
    $exclude_list[] = 'cp_contactformtoemail_builder_script';
    $exclude_list[] = 'cp_contactformtoemail_customjs';
    $exclude_list[] = 'cfte-ai-chat-script';
    return $exclude_list;
}

// Exclude from SiteGround Speed Optimizer JS Minification
add_filter( 'sgo_js_minify_exclude', 'cfte_plugin_apphourbk_exclude_js_from_minification' );
    function cfte_plugin_apphourbk_exclude_js_from_minification( $exclude_list ) {
    $exclude_list[] = 'cp_contactformtoemail_validate_script';
    $exclude_list[] = 'cp_contactformtoemail_builder_script';
    $exclude_list[] = 'cp_contactformtoemail_customjs';
    $exclude_list[] = 'cfte-ai-chat-script';
    return $exclude_list;
}
