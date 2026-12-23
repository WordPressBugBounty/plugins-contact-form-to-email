<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( !defined('CP_CFEMAIL_AUTH_INCLUDE') ) { echo 'Direct access not allowed.'; exit; } 
 
class CP_ContactFormToEmail extends CP_CFTEMAIL_BaseClass {

    private $menu_parameter = 'cp_contactformtoemail';
    private $prefix = 'cp_contactformtoemail';
    private $plugin_name = 'Contact Form to Email';
    private $plugin_URL = 'https://form2email.dwbooster.com';
    public $table_items = "cftemail_forms";
    public $table_messages = "cftemail_messages";
    public $print_counter = 1;
    private $include_user_data_csv = false;

    public $shorttag = 'CONTACT_FORM_TO_EMAIL';
    public $postURL = '';
    public $postID = 0;
    public $postEditURL = '';
    public $postStatus = 'publish';
    public $publishError = '';
    public $ai_engine = null;
    public $ai_chat = null;
    
    protected $tags_allowed = array(
                                  'a' => array(
                                      'href' => array(),
                                      'title' => array(),
                                      'style' => array(),
                                      'class' => array(),
                                  ),
                                  'br' => array(),
                                  'em' => array(),
                                  'b' => array(),
                                  'strong' => array(),
                                  'img' => array(
                                            'src' => array(),
                                            'width' => array(),
                                            'height' => array(),
                                            'border' => array(),
                                            'style' => array(),
                                            'class' => array(),
                                            ),
                              );    

    function _install() {
        global $wpdb;
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        $charset_collate = $wpdb->get_charset_collate();

        $results = $wpdb->get_results("SHOW TABLES LIKE '".$wpdb->prefix.$this->table_messages."'");
        if (!count($results))
        {
            $sql = "CREATE TABLE ".$wpdb->prefix.$this->table_messages." (
                id int(10) NOT NULL AUTO_INCREMENT,
                formid INT NOT NULL,
                time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
                ipaddr VARCHAR(250) DEFAULT '' NOT NULL,
                notifyto VARCHAR(250) DEFAULT '' NOT NULL,
                data mediumtext,
                posted_data mediumtext,
                UNIQUE KEY id (id)
            ) ".$charset_collate.";";
            $wpdb->query($sql);
        }

        $results = $wpdb->get_results("SHOW TABLES LIKE '".$wpdb->prefix.$this->table_items."'");
        if (!count($results))
        {
            $sql = "CREATE TABLE ".$wpdb->prefix.$this->table_items." (
                 id mediumint(9) NOT NULL AUTO_INCREMENT,

                 form_name VARCHAR(250) DEFAULT '' NOT NULL,

                 form_structure mediumtext,

                 fp_from_email VARCHAR(250) DEFAULT '' NOT NULL,
                 fp_destination_emails text,
                 fp_subject text,
                 fp_inc_additional_info VARCHAR(20) DEFAULT '' NOT NULL,
                 fp_return_page VARCHAR(250) DEFAULT '' NOT NULL,
                 fp_message text,
                 fp_emailformat VARCHAR(20) DEFAULT '' NOT NULL,

                 cu_enable_copy_to_user VARCHAR(10) DEFAULT '' NOT NULL,
                 cu_user_email_field VARCHAR(250) DEFAULT '' NOT NULL,
                 cu_subject text,
                 cu_message text,
                 cu_emailformat VARCHAR(20) DEFAULT '' NOT NULL,
                 fp_emailfrommethod VARCHAR(20) DEFAULT '' NOT NULL,

                 fp_enableemail VARCHAR(10) DEFAULT '' NOT NULL,
                 onsubmitaction VARCHAR(10) DEFAULT '' NOT NULL,
                 fp_return_message text,

                 vs_use_validation text,
                 vs_text_is_required text,
                 vs_text_is_email text,
                 vs_text_datemmddyyyy text,
                 vs_text_dateddmmyyyy text,
                 vs_text_number text,
                 vs_text_digits text,
                 vs_text_max text,
                 vs_text_min text,
                 vs_text_page text,
                 vs_text_of text,
                 vs_text_submitbtn text,
                 vs_text_previousbtn text,
                 vs_text_nextbtn text,

                 rep_enable VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_days VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_hour VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_emails text,
                 rep_subject text,
                 rep_emailformat VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_message text,

                 cv_enable_captcha VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_enable_captchaintelligent VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_width VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_height VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_chars VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_font VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_min_font_size VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_max_font_size VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_noise VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_noise_length VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_background VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_border VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_text_enter_valid_captcha text,
                 ai_faq_config mediumtext,

                 UNIQUE KEY id (id)
            ) ".$charset_collate.";";
            $wpdb->query($sql);
        }

        // insert initial data
        $count = $wpdb->get_var(  "SELECT COUNT(id) FROM ".$wpdb->prefix.$this->table_items  );
        if (!$count)
        {
            $wpdb->insert( $wpdb->prefix.$this->table_items, $this->get_default_form_data( 'Form 1', true ) );
        }
    }


    public function get_default_destination_email() {
        $user_email = get_the_author_meta( 'user_email', get_current_user_id() );
        if ( ! is_email( $user_email ) ) {
            $user_email = get_option( 'admin_email', '' );
        }
        return strtolower( trim( (string) $user_email ) );
    }


    public function get_default_from_email() {
        $default_from = $this->get_default_destination_email();

        $host = parse_url( get_site_url(), PHP_URL_HOST );
        if ( empty( $host ) && ! empty( $_SERVER['HTTP_HOST'] ) ) {
            $host = $_SERVER['HTTP_HOST'];
        }
        $domain = strtolower( trim( (string) $host ) );
        $domain = preg_replace( '/:\d+$/', '', $domain );
        $domain = trim( $domain, '[]' );
        $domain = preg_replace( '/^www\./i', '', $domain );

        // Keep admin email on localhost, IP addresses, or invalid hostnames
        if ( empty( $domain ) || strpos( $domain, '.' ) === false || filter_var( $domain, FILTER_VALIDATE_IP ) ) {
            return $default_from;
        }

        $email_domain = is_email( $default_from ) ? strtolower( substr( strrchr( $default_from, '@' ), 1 ) ) : '';

        // Preserve admin email if it already aligns with the site domain (exact, subdomain, or parent domain)
        $email_matches_site = false;
        if ( $email_domain !== '' ) {
            if (
                $email_domain === $domain ||
                substr( $email_domain, -strlen( '.' . $domain ) ) === '.' . $domain ||
                substr( $domain, -strlen( '.' . $email_domain ) ) === '.' . $email_domain
            ) {
                $email_matches_site = true;
            }
        }

        if ( $email_matches_site ) {
            return $default_from;
        }

        $candidate = 'admin@' . $domain;
        return is_email( $candidate ) ? $candidate : $default_from;
    }


    public function ensure_form_table_columns() {
        global $wpdb;

        if (
            false == get_option( 'CFTE_ONE_TIME_2UPDATE', false ) ||
            false == get_option( 'CFTE_SCHEMA_CHECK_1378', false ) ||
            false == get_option( 'CFTE_SCHEMA_CHECK_1381', false )
        ) {
            $table = $wpdb->prefix . $this->table_items;
            $this->add_field_verify( $table, 'rep_enable', 'text' );
            $this->add_field_verify( $table, 'rep_days', 'text' );
            $this->add_field_verify( $table, 'rep_hour', 'text' );
            $this->add_field_verify( $table, 'rep_emails', 'text' );
            $this->add_field_verify( $table, 'rep_subject', 'text' );
            $this->add_field_verify( $table, 'rep_emailformat', 'text' );
            $this->add_field_verify( $table, 'rep_message', 'text' );
            $this->add_field_verify( $table, 'vs_text_page', 'text' );
            $this->add_field_verify( $table, 'vs_text_of', 'text' );
            $this->add_field_verify( $table, 'vs_text_submitbtn', 'text' );
            $this->add_field_verify( $table, 'vs_text_previousbtn', 'text' );
            $this->add_field_verify( $table, 'vs_text_nextbtn', 'text' );

            $this->add_field_verify( $table, 'onsubmitaction', 'text' );
            $this->add_field_verify( $table, 'fp_return_message', 'text' );
            $this->add_field_verify( $table, 'fp_enableemail', 'text' );

            $this->add_field_verify( $table, 'fp_emailfrommethod', 'text' );

            $this->add_field_verify( $table, 'cv_enable_captchaintelligent', 'text' );
            $this->add_field_verify( $table, 'ai_faq_config', 'mediumtext' );
            update_option( 'CFTE_ONE_TIME_2UPDATE', true );
            update_option( 'CFTE_SCHEMA_CHECK_1378', true );
            update_option( 'CFTE_SCHEMA_CHECK_1381', true );
        }
    }


    private function get_non_empty_option( $key, $default ) {
        $val = $this->get_option( $key, $default );
        return ( $val === '' || $val === null ) ? $default : $val;
    }


    public function get_default_form_data( $form_name = 'Form 1', $include_id = false ) {
        $default_from = $this->get_default_from_email();
        $default_dest = $this->get_default_destination_email();

        if ( ! defined( 'CP_CFEMAIL_DEFAULT_fp_from_email' ) ) {
            define( 'CP_CFEMAIL_DEFAULT_fp_from_email', $default_from );
        }
        if ( ! defined( 'CP_CFEMAIL_DEFAULT_fp_destination_emails' ) ) {
            define( 'CP_CFEMAIL_DEFAULT_fp_destination_emails', $default_dest );
        }

        $form_name = trim( (string) $form_name );
        if ( $form_name === '' ) {
            $form_name = 'Contact Form';
        }

        $cu_email_field = $include_id
            ? trim( (string) $this->get_option( 'cu_user_email_field', CP_CFEMAIL_DEFAULT_cu_user_email_field ) )
            : CP_CFEMAIL_DEFAULT_cu_user_email_field;
        if ( $cu_email_field === '' ) {
            $cu_email_field = CP_CFEMAIL_DEFAULT_cu_user_email_field;
        }

        $data = array(
            'form_name' => $form_name,

            'form_structure' => $include_id
                ? $this->get_option( 'form_structure', CP_CFEMAIL_DEFAULT_form_structure )
                : CP_CFEMAIL_DEFAULT_form_structure,

            'fp_from_email' => $this->get_non_empty_option( 'fp_from_email', CP_CFEMAIL_DEFAULT_fp_from_email ),
            'fp_destination_emails' => $this->get_non_empty_option( 'fp_destination_emails', CP_CFEMAIL_DEFAULT_fp_destination_emails ),
            'fp_subject' => $this->get_option( 'fp_subject', CP_CFEMAIL_DEFAULT_fp_subject ),
            'fp_inc_additional_info' => $this->get_option( 'fp_inc_additional_info', CP_CFEMAIL_DEFAULT_fp_inc_additional_info ),
            'fp_return_page' => $this->get_option( 'fp_return_page', CP_CFEMAIL_DEFAULT_fp_return_page ),
            'fp_message' => $this->get_option( 'fp_message', CP_CFEMAIL_DEFAULT_fp_message ),
            'fp_emailformat' => $this->get_non_empty_option( 'fp_emailformat', CP_CFEMAIL_DEFAULT_email_format ),
            'fp_emailfrommethod' => $this->get_non_empty_option( 'fp_emailfrommethod', 'fixed' ),

            'cu_enable_copy_to_user' => $this->get_non_empty_option( 'cu_enable_copy_to_user', CP_CFEMAIL_DEFAULT_cu_enable_copy_to_user ),
            'cu_user_email_field' => $cu_email_field,
            'cu_subject' => $this->get_option( 'cu_subject', CP_CFEMAIL_DEFAULT_cu_subject ),
            'cu_message' => $this->get_option( 'cu_message', CP_CFEMAIL_DEFAULT_cu_message ),
            'cu_emailformat' => $this->get_non_empty_option( 'cu_emailformat', CP_CFEMAIL_DEFAULT_email_format ),

            'fp_return_message' => $this->get_non_empty_option( 'fp_return_message', 'Your message has been sent. Thank you!' ),
            'onsubmitaction' => $this->get_non_empty_option( 'onsubmitaction', '3' ),
            'fp_enableemail' => $this->get_non_empty_option( 'fp_enableemail', 'true' ),

            'vs_use_validation' => $this->get_option( 'vs_use_validation', CP_CFEMAIL_DEFAULT_vs_use_validation ),
            'vs_text_is_required' => $this->get_option( 'vs_text_is_required', CP_CFEMAIL_DEFAULT_vs_text_is_required ),
            'vs_text_is_email' => $this->get_option( 'vs_text_is_email', CP_CFEMAIL_DEFAULT_vs_text_is_email ),
            'vs_text_datemmddyyyy' => $this->get_option( 'vs_text_datemmddyyyy', CP_CFEMAIL_DEFAULT_vs_text_datemmddyyyy ),
            'vs_text_dateddmmyyyy' => $this->get_option( 'vs_text_dateddmmyyyy', CP_CFEMAIL_DEFAULT_vs_text_dateddmmyyyy ),
            'vs_text_number' => $this->get_option( 'vs_text_number', CP_CFEMAIL_DEFAULT_vs_text_number ),
            'vs_text_digits' => $this->get_option( 'vs_text_digits', CP_CFEMAIL_DEFAULT_vs_text_digits ),
            'vs_text_max' => $this->get_option( 'vs_text_max', CP_CFEMAIL_DEFAULT_vs_text_max ),
            'vs_text_min' => $this->get_option( 'vs_text_min', CP_CFEMAIL_DEFAULT_vs_text_min ),
            'vs_text_page' => $this->get_non_empty_option( 'vs_text_page', 'Page' ),
            'vs_text_of' => $this->get_non_empty_option( 'vs_text_of', 'of' ),
            'vs_text_submitbtn' => $this->get_non_empty_option( 'vs_text_submitbtn', 'Submit' ),
            'vs_text_previousbtn' => $this->get_non_empty_option( 'vs_text_previousbtn', 'Previous' ),
            'vs_text_nextbtn' => $this->get_non_empty_option( 'vs_text_nextbtn', 'Next' ),

            'rep_enable' => $this->get_non_empty_option( 'rep_enable', 'no' ),
            'rep_days' => $this->get_non_empty_option( 'rep_days', '1' ),
            'rep_hour' => $this->get_non_empty_option( 'rep_hour', '0' ),
            'rep_emails' => $this->get_option( 'rep_emails', '' ),
            'rep_subject' => $this->get_non_empty_option( 'rep_subject', 'Submissions report...' ),
            'rep_emailformat' => $this->get_non_empty_option( 'rep_emailformat', 'text' ),
            'rep_message' => $this->get_non_empty_option( 'rep_message', 'Attached you will find the data with the form submissions.' ),

            'cv_enable_captcha' => $this->get_non_empty_option( 'cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha ),
            'cv_enable_captchaintelligent' => $this->get_non_empty_option( 'cv_enable_captchaintelligent', CP_CFEMAIL_DEFAULT_cv_enable_captchainvisible ),
            'cv_width' => $this->get_option( 'cv_width', CP_CFEMAIL_DEFAULT_cv_width ),
            'cv_height' => $this->get_option( 'cv_height', CP_CFEMAIL_DEFAULT_cv_height ),
            'cv_chars' => $this->get_option( 'cv_chars', CP_CFEMAIL_DEFAULT_cv_chars ),
            'cv_font' => $this->get_option( 'cv_font', CP_CFEMAIL_DEFAULT_cv_font ),
            'cv_min_font_size' => $this->get_option( 'cv_min_font_size', CP_CFEMAIL_DEFAULT_cv_min_font_size ),
            'cv_max_font_size' => $this->get_option( 'cv_max_font_size', CP_CFEMAIL_DEFAULT_cv_max_font_size ),
            'cv_noise' => $this->get_option( 'cv_noise', CP_CFEMAIL_DEFAULT_cv_noise ),
            'cv_noise_length' => $this->get_option( 'cv_noise_length', CP_CFEMAIL_DEFAULT_cv_noise_length ),
            'cv_background' => $this->get_option( 'cv_background', CP_CFEMAIL_DEFAULT_cv_background ),
            'cv_border' => $this->get_option( 'cv_border', CP_CFEMAIL_DEFAULT_cv_border ),
            'cv_text_enter_valid_captcha' => $this->get_option( 'cv_text_enter_valid_captcha', CP_CFEMAIL_DEFAULT_cv_text_enter_valid_captcha )
        );

        if ( $include_id ) {
            $data = array_merge( array( 'id' => 1 ), $data );
        }

        return $data;
    }


    public function plugins_loaded() {
        load_plugin_textdomain( 'contact-form-to-email', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );        
    }


    /* Filter for placing the maps into the contents */
    public function filter_content($atts) {
        global $wpdb;
        extract( shortcode_atts( array(
    		                           'id' => '',
                                       'prefill' => '',
    	                        ), $atts ) );
        if ($id != '')
            $this->item = intval($id);
        if ( !is_admin() || !current_user_can('manage_options') )
            $prefill = '';
        ob_start();
        $this->insert_public_item($prefill);
        $buffered_contents = ob_get_contents();
        ob_end_clean();
        return $buffered_contents;
    }


    function insert_public_item($prefill = '') {
        global $wpdb;

        $page_label = $this->get_option('vs_text_page', 'Page');
        $page_label = ($page_label==''?'Page':$page_label);
        $of_label = $this->get_option('vs_text_of', 'of');
        $of_label = ($of_label==''?'of':$of_label);
        $previous_label = $this->get_option('vs_text_previousbtn', 'Previous');
        $previous_label = ($previous_label==''?'Previous':$previous_label);
        $next_label = $this->get_option('vs_text_nextbtn', 'Next');
        $next_label = ($next_label==''?'Next':$next_label);

        if (CP_CFEMAIL_DEFER_SCRIPTS_LOADING)
        {
            $cfte_ver = defined('CP_CFEMAIL_VERSION') ? CP_CFEMAIL_VERSION : '1.3.78';
            wp_enqueue_style('cfte-stylepublic',  plugins_url('css/stylepublic.css', __FILE__), array(), $cfte_ver );
            wp_enqueue_style('cfte-stylecalendar', plugins_url('css/cupertino/jquery-ui-1.8.20.custom.css', __FILE__), array(), $cfte_ver );
            wp_enqueue_style('cfte-custompublicstyle', $this->get_site_url( false ).'?cp_cfte_resources=css', array(), $cfte_ver );
            
            wp_deregister_script($this->prefix.'_validate_script');
            wp_register_script($this->prefix.'_validate_script', plugins_url('/js/jquery.validate.js', __FILE__));

            wp_enqueue_script( $this->prefix.'_builder_script',
               plugins_url('/js/fbuilderf.jquery.js?nc=5', __FILE__),array("jquery","jquery-ui-core","jquery-ui-datepicker","jquery-ui-widget","jquery-ui-dialog","jquery-ui-position","jquery-ui-tooltip",$this->prefix."_validate_script"), false, true );

            wp_enqueue_script( $this->prefix.'_customjs', $this->get_site_url( false ).'?cp_cfte_resources=customjs',array($this->prefix.'_builder_script'));

            if ( ! is_admin() && is_object( $this->ai_chat ) && $this->ai_chat->is_form_chat_ready( $this->item ) ) {
                wp_enqueue_script(
                    'cfte-ai-chat-script',
                    plugins_url( '/js/cfte-ai-chat.js', __FILE__ ),
                    array(),
                    $cfte_ver,
                    true
                );
            }

            wp_localize_script($this->prefix.'_builder_script', $this->prefix.'_fbuilder_config'.('_'.$this->print_counter), array('obj' =>
            '{"pub":true,"identifier":"'.('_'.$this->print_counter).'","messages": {
"required": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_is_required', CP_CFEMAIL_DEFAULT_vs_text_is_required),'contact-form-to-email')).'",
"email": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_is_email', CP_CFEMAIL_DEFAULT_vs_text_is_email),'contact-form-to-email')).'",
"datemmddyyyy": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_datemmddyyyy', CP_CFEMAIL_DEFAULT_vs_text_datemmddyyyy),'contact-form-to-email')).'",
"dateddmmyyyy": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_dateddmmyyyy', CP_CFEMAIL_DEFAULT_vs_text_dateddmmyyyy),'contact-form-to-email')).'",
"number": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_number', CP_CFEMAIL_DEFAULT_vs_text_number),'contact-form-to-email')).'",
"digits": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_digits', CP_CFEMAIL_DEFAULT_vs_text_digits),'contact-form-to-email')).'",
"max": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_max', CP_CFEMAIL_DEFAULT_vs_text_max),'contact-form-to-email')).'",
"min": "'.str_replace(array('"'),array('\\"'),__($this->get_option('vs_text_min', CP_CFEMAIL_DEFAULT_vs_text_min),'contact-form-to-email')).'",
"previous": "'.str_replace(array('"'),array('\\"'),$previous_label).'",
"next": "'.str_replace(array('"'),array('\\"'),$next_label).'",
"page": "'.str_replace(array('"'),array('\\"'),$page_label).'",
"of": "'.str_replace(array('"'),array('\\"'),$of_label).'"
}}'
            ));
        }
        else
        {
            wp_enqueue_script( "jquery" );
            wp_enqueue_script( "jquery-ui-core" );
            wp_enqueue_script( "jquery-ui-datepicker" );
            wp_enqueue_script( "jquery-ui-dialog" );
        }
        ?>
        <script type="text/javascript">
         function <?php echo esc_js($this->prefix); ?>_pform_doValidate<?php echo '_'.esc_js($this->print_counter); ?>(form)
         {
            document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.cp_ref_page.value = document.location;
            $dexQuery = jQuery.noConflict();<?php if (!(is_admin() && current_user_can('edit_pages')) && $this->get_option('cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha) != 'false') { ?>
            if (document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.hdcaptcha_<?php echo esc_js($this->prefix); ?>_post.value == '') { setTimeout( "<?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>()", 100); return false; }
            var result = $dexQuery.ajax({ type: "GET", url: "<?php echo $this->get_site_url_slash(); ?>ps=<?php echo '_'.esc_js($this->print_counter); ?>&<?php echo esc_js($this->prefix); ?>_pform_process=2&<?php echo esc_js($this->prefix); ?>_id=<?php echo $this->item; ?>&inAdmin=1&ps=<?php echo '_'.esc_js($this->print_counter); ?>&hdcaptcha_<?php echo esc_js($this->prefix); ?>_post="+document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.hdcaptcha_<?php echo esc_js($this->prefix); ?>_post.value, async: false }).responseText;
            if (result.indexOf("captchafailed") != -1) {
                $dexQuery("#captchaimg<?php echo '_'.esc_js($this->print_counter); ?>").attr('src', $dexQuery("#captchaimg<?php echo '_'.esc_js($this->print_counter); ?>").attr('src')+'&'+Math.floor((Math.random() * 99999) + 1));
                setTimeout( "<?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>()", 100);
                return false;
            } else <?php } ?>
            {
                var cpefb_error = 0;
                $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find(".cpefb_error").each(function(index){
                    if ($dexQuery(this).css("display")!="none")
                        cpefb_error++;
                    });
                if (cpefb_error) return false;
                if (document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value != '0')
                           return false;
                document.getElementById("refpage<?php echo '_'.esc_js($this->print_counter); ?>").value = document.location;
                cfte_blink(".pbSubmit");
                document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value = '2';<?php
                 $option = $this->get_option('onsubmitaction', '3');
                 $message = str_replace("\n","\\n",str_replace("\r","",str_replace("'","\'", __($this->get_option('fp_return_message', 'Your message has been successfully sent.')) )));
                 if ($option == '1' || $option == '2' || $option == '3')
                 {
                    ?>document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value = '1';
                       (function cfteDoAjaxSubmit(retried) {
                         var $form = $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>");
                         $form.find(".cfte_submit_error").remove();
                         function resetSubmitUi() {
                             document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value = '0';
                             $form.find(".pbSubmit").stop(true, true).css('opacity', 1).show();
                         }
                         function showSubmitError(errText) {
                             resetSubmitUi();
                             var $err = $dexQuery(document.createElement('div'))
                                 .addClass('cfte_submit_error')
                                 .attr('role', 'alert')
                                 .text(errText);
                             $form.prepend($err);
                         }
                         $dexQuery.ajax({
                           type: "POST",
                           url: '<?php $this->get_site_url(); ?>',
                           data: $form.serialize(),
                           success: function(data)
                           {
                               var resp = (typeof data === 'string') ? $dexQuery.trim(data.replace(/^\uFEFF/, '')) : '';
                               var isOk = false;
                               if (resp === 'OK')
                               {
                                   isOk = true;
                               }
                               else if (Math.floor(resp.length / 1500) === 0)
                               {
                                   if (!/\x3chtml|\x3c!doctype/i.test(resp))
                                   {
                                       if (/(?:\r?\n|\x3cbr\s*\/?\x3e|\s)OK$/.test(resp))
                                       {
                                           isOk = true;
                                       }
                                   }
                               }
                               if (isOk)
                               {
                                   resetSubmitUi();
                                   <?php
                                   if ($option == '3') {
                                     ?>
                                       document.getElementById('<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>').innerHTML ='<a id="cftejump"></a><?php echo esc_js($message); ?>';
                                       var tag = $dexQuery("#cftejump");
                                       $dexQuery('html,body').animate({scrollTop: tag.offset().top-60},'fast');
                                     <?php
                                   }
                                   else if ($option == '1') {
                                     ?>
                                       alert('<?php echo esc_js($message); ?>');
                                       document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.reset();
                                     <?php
                                   }
                                   else if ($option == '2') {
                                     ?>
                                       $dexQuery("#cftedialog").dialog({
                                         buttons: {
                                           Ok: function() {
                                             $dexQuery( this ).dialog( "close" );
                                             document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.reset();
                                           }
                                         }
                                       });
                                       $dexQuery(".ui-dialog-titlebar").hide();
                                     <?php
                                   }
                                   ?>
                               }
                               else if (resp === 'captchafailed')
                               {
                                   resetSubmitUi();
                                   var $cimg = $dexQuery("#captchaimg<?php echo '_'.esc_js($this->print_counter); ?>");
                                   if ($cimg.length) {
                                       $cimg.attr('src', $cimg.attr('src') + '\x26' + Math.floor((Math.random() * 99999) + 1));
                                   }
                                   setTimeout("<?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>()", 100);
                               }
                               else if (resp.indexOf('Nonce not detected') !== -1)
                               {
                                   if (!retried)
                                   {
                                       $dexQuery.ajax({
                                           type: "POST",
                                           url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
                                           data: { action: 'cfte_get_nonce' },
                                           dataType: 'json',
                                           success: function(nresp) {
                                               var freshNonce = '';
                                               if (nresp) {
                                                   if (nresp.success) {
                                                       if (nresp.data) {
                                                           if (nresp.data.nonce) {
                                                               freshNonce = nresp.data.nonce;
                                                           }
                                                       }
                                                   }
                                               }
                                               if (freshNonce !== '') {
                                                   var $nonceInput = $form.find('input[name="anonce"]');
                                                   if ($nonceInput.length) {
                                                       $nonceInput.val(freshNonce);
                                                       cfteDoAjaxSubmit(true);
                                                       return;
                                                   }
                                               }
                                               showSubmitError('<?php echo esc_js( __( 'Your session has expired. Please reload the page and try again.', 'contact-form-to-email' ) ); ?>');
                                           },
                                           error: function() {
                                               showSubmitError('<?php echo esc_js( __( 'Your session has expired. Please reload the page and try again.', 'contact-form-to-email' ) ); ?>');
                                           }
                                       });
                                   }
                                   else
                                   {
                                       showSubmitError('<?php echo esc_js( __( 'Your session has expired. Please reload the page and try again.', 'contact-form-to-email' ) ); ?>');
                                   }
                               }
                               else
                               {
                                   var fallbackErr = '<?php echo esc_js( __( 'There was an error sending your message. Please reload the page and try again.', 'contact-form-to-email' ) ); ?>';
                                   var isHtml = (resp === '' || Math.floor(resp.length / 401) !== 0 || /\x3c[a-z][\s\S]*\x3e/i.test(resp));
                                   showSubmitError(isHtml ? fallbackErr : resp);
                               }
                           },
                           error: function()
                           {
                               showSubmitError('<?php echo esc_js( __( 'Could not submit the form due to a server or network error. Please try again.', 'contact-form-to-email' ) ); ?>');
                           }
                         });
                       })(false);
                       return false;
                    <?php
                 }
                 else
                     echo 'return true;';
                ?>
            }
         }
         function cfte_blink(selector){
                 try {
                     $dexQuery = jQuery.noConflict();
                     $dexQuery(selector).fadeOut(700, function(){
                         $dexQuery(this).fadeIn(700, function(){
                             try {
                                 if (document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value != '0')
                                     cfte_blink(this);
                             } catch (e) {}
                         });
                     });
                 } catch (e) {}
         }
         function <?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>(){$dexQuery = jQuery.noConflict();$dexQuery("#hdcaptcha_error<?php echo '_'.esc_js($this->print_counter); ?>").css('top',$dexQuery("#hdcaptcha_<?php echo esc_js($this->prefix); ?>_post<?php echo '_'.esc_js($this->print_counter); ?>").outerHeight());$dexQuery("#hdcaptcha_error<?php echo '_'.esc_js($this->print_counter); ?>").css("display","inline");}
        </script>
        <div id="cftedialog" style="display:none;"><?php echo esc_html(__($this->get_option('fp_return_message', 'Thank you.'))); ?></div>
        <?php

        $button_label = $this->get_option('vs_text_submitbtn', 'Submit');
        $button_label = ($button_label==''?'Submit':$button_label);

        // START:: code to load form settings
        $raw_form_str = str_replace("\r"," ",str_replace("\n"," ",$this->cleanJSON($this->translate_json($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)))));
        
        $form_data = json_decode( $raw_form_str );
        if( is_null( $form_data ) ){
        	$json = new JSON;
        	$form_data = $json->unserialize( $raw_form_str );
        }
        
        $preload_params = array();
        if ($prefill)
        {
            $prefill = intval($prefill);
            $event_query = "SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE id=".intval($prefill);
            $event = $wpdb->get_results( $event_query );
            if (count($event))
                $preload_params = unserialize($event[0]->posted_data);
            $preload_params["itemnumber"] = $prefill;
        }        
        
        if( !is_null( $form_data ) )	
        {
        	if( !empty( $form_data[ 0 ] ) )
        	{
        		foreach( $form_data[ 0 ] as $key => $object )
        		{
        			if( isset( $object->isDataSource ) && $object->isDataSource && function_exists( 'mcrypt_encrypt' ) )
        			{
        				$connection = new stdClass();
        				$connection->connection = base64_encode( mcrypt_encrypt( MCRYPT_RIJNDAEL_256, $this->get_option('form_structure', CP_CONTACTFORMPP_DEFAULT_form_structure,$id), serialize( $object->list->database->databaseData ), MCRYPT_MODE_ECB ) );
        				$connection->form = $id;
        				
        				$object->list->database->databaseData = $connection;
        				$form_data[ 0 ][ $key ] = $object;
        				$raw_form_str = json_encode( $form_data );
        			} 
        			else if ($object->ftype == 'fcheck' || $object->ftype == 'fradio' || $object->ftype == 'fdropdown')
        			{
        			    for($ki=0; $ki<count($object->choicesVal); $ki++)
        			        $object->choicesVal[$ki] = $object->choicesVal[$ki];
        			    $form_data[ 0 ][ $key ] = $object;
        				$raw_form_str = json_encode( $form_data );   
        			}
                    if (count($preload_params))
                    {
                        if ($object->ftype == 'fdate')
                            $object->defaultDate = $preload_params[$object->name];
                        else if ($object->ftype == 'fradio' || $object->ftype == 'fdropdown')
                        {
                            for($ki=0; $ki<count($object->choicesVal); $ki++)
                                if ($object->choices[$ki] == $preload_params[$object->name])
                                    $object->choiceSelected = $object->choices[$ki];
                        }
                        else if ($object->ftype == 'fcheck' && is_array($preload_params[$object->name]))
                        {
                            for($ki=0; $ki<count($object->choices); $ki++)
                                if (in_array($object->choices[$ki], $preload_params[$object->name]))
        			                $object->choiceSelected[$ki] = true;
                        }
                        else if ($object->ftype == 'fPhone')
                            $object->predefined = str_replace("-", " ", $preload_params[$object->name]);
                        else if (property_exists($object, 'predefined'))
                            $object->predefined = $preload_params[$object->name];
                        
                        if (property_exists($object, 'predefinedClick')) // remove placeholders 
                            $object->predefinedClick = 0;
                            
                            
                        $form_data[ 0 ][ $key ] = $object;                        
                    }
        		}
                $raw_form_str = wp_json_encode( $form_data, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS );
        	}
        	
        }
        
        $raw_form_str = htmlspecialchars( $raw_form_str, ENT_QUOTES, 'UTF-8', true );
        // END:: code to load form settings
        
        @include __DIR__ . '/cp-public-int.inc.php';
        if (!CP_CFEMAIL_DEFER_SCRIPTS_LOADING)
        {
            $prefix_ui = '';
            if (@file_exists(__DIR__.'/../../../wp-includes/js/jquery/ui/jquery.ui.core.min.js'))
                $prefix_ui = 'jquery.ui.';
            // This code won't be used in most cases. This code is for preventing problems in wrong WP themes and conflicts with third party plugins.
            // It can be manually activated by the user if needed from the troubleshoot settings area of the plugin
            ?>
                 <?php $plugin_url = plugins_url('', __FILE__); ?>
                 <link href="<?php echo esc_url( plugins_url('css/stylepublic.css?ver=' . (defined('CP_CFEMAIL_VERSION') ? CP_CFEMAIL_VERSION : '1.3.78'), __FILE__) ); ?>" type="text/css" rel="stylesheet" />
                 <link href="<?php echo plugins_url('css/cupertino/jquery-ui-1.8.20.custom.css', __FILE__); ?>" type="text/css" rel="stylesheet" />
                 <script type='text/javascript' src='<?php echo $plugin_url.'/../../../wp-includes/js/jquery/jquery.js'; ?>'></script>
                 <script type='text/javascript' src='<?php echo $plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'core.min.js'; ?>'></script>
                 <script type='text/javascript' src='<?php echo $plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'datepicker.min.js'; ?>'></script>
<?php if (@file_exists(__DIR__.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'widget.min.js')) { ?><script type='text/javascript' src='<?php echo $plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'widget.min.js'; ?>'></script><?php } ?>
<?php if (@file_exists(__DIR__.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'position.min.js')) { ?><script type='text/javascript' src='<?php echo $plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'position.min.js'; ?>'></script><?php } ?>
                 <script type='text/javascript' src='<?php echo $plugin_url.'/../../../wp-includes/js/jquery/ui/'.$prefix_ui.'tooltip.min.js'; ?>'></script>                 
                 <script type='text/javascript' src='<?php echo plugins_url('js/jquery.validate.js', __FILE__); ?>'></script>
                 <script type='text/javascript'>
                 /* <![CDATA[ */
                 var <?php echo esc_js($this->prefix); ?>_fbuilder_config<?php echo '_'.esc_js($this->print_counter); ?> = {"obj":"{\"pub\":true,\"identifier\":\"<?php echo '_'.esc_js($this->print_counter); ?>\",\"messages\": {\n    \t                \t\"required\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_is_required', CP_CFEMAIL_DEFAULT_vs_text_is_required));?>\",\n    \t                \t\"email\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_is_email', CP_CFEMAIL_DEFAULT_vs_text_is_email));?>\",\n    \t                \t\"datemmddyyyy\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_datemmddyyyy', CP_CFEMAIL_DEFAULT_vs_text_datemmddyyyy));?>\",\n    \t                \t\"dateddmmyyyy\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_dateddmmyyyy', CP_CFEMAIL_DEFAULT_vs_text_dateddmmyyyy));?>\",\n    \t                \t\"number\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_number', CP_CFEMAIL_DEFAULT_vs_text_number));?>\",\n    \t                \t\"digits\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_digits', CP_CFEMAIL_DEFAULT_vs_text_digits));?>\",\n    \t                \t\"max\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_max', CP_CFEMAIL_DEFAULT_vs_text_max));?>\",\n    \t                \t\"min\": \"<?php echo str_replace(array('"'),array('\\"'),$this->get_option('vs_text_min', CP_CFEMAIL_DEFAULT_vs_text_min));?>\",\"previous\": \"<?php echo str_replace(array('"'),array('\\"'),$previous_label); ?>\",\"next\": \"<?php echo str_replace(array('"'),array('\\"'),$next_label); ?>\"\n    \t                }}"};
                 /* ]]> */
                 </script>
                 <script type='text/javascript' src='<?php echo plugins_url('js/fbuilderf.jquery.js?nc=5', __FILE__); ?>'></script>
                 <script type='text/javascript' src='<?php echo $this->get_site_url( false ).'?cp_cfte_resources=customjs'; ?>'></script>
<?php if ( ! is_admin() && is_object( $this->ai_chat ) && $this->ai_chat->is_form_chat_ready( $this->item ) ) { ?>
                 <script type='text/javascript' src='<?php echo esc_url( plugins_url( 'js/cfte-ai-chat.js?ver=' . ( defined( 'CP_CFEMAIL_VERSION' ) ? CP_CFEMAIL_VERSION : '1.3.80' ), __FILE__ ) ); ?>'></script>
<?php } ?>
            <?php
        }
        $this->print_counter++;
    }


    /* Code for the admin area */

    public function plugin_page_links($links) {
        $customAdjustments_link = '<a href="https://form2email.dwbooster.com/download">'.__('Upgrade','contact-form-to-email').'</a>';
    	array_unshift($links, $customAdjustments_link);
        $settings_link = '<a href="admin.php?page='.$this->menu_parameter.'">'.__('Settings','contact-form-to-email').'</a>';
    	array_unshift($links, $settings_link);
    	$help_link = '<a href="https://form2email.dwbooster.com/support">'.__('Documentation','contact-form-to-email').'</a>';
    	array_unshift($links, $help_link);
    	$s_link = '<a href="https://wordpress.org/support/plugin/contact-form-to-email#new-post">'.__('Support','contact-form-to-email').'</a>';
    	array_unshift($links, $s_link);
    	return $links;
    }


    public function admin_menu() {
        global $wpdb;

        $msg_badge = '';
        $table_msg = $wpdb->prefix . $this->table_messages;
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_msg ) ) === $table_msg ) {
            $msg_count = intval( $wpdb->get_var( "SELECT COUNT(id) FROM {$table_msg}" ) );
            if ( $msg_count > 0 ) {
                $msg_badge = ' <span class="update-plugins count-' . $msg_count . '"><span class="plugin-count">' . number_format_i18n( $msg_count ) . '</span></span>';
            }
        }

        add_menu_page(
            $this->plugin_name,
            $this->plugin_name,
            'edit_pages',
            $this->menu_parameter,
            array( $this, 'settings_page' ),
            'dashicons-email-alt'
        );

        add_submenu_page(
            $this->menu_parameter,
            __( 'All Forms', 'contact-form-to-email' ),
            __( 'All Forms', 'contact-form-to-email' ),
            'edit_pages',
            $this->menu_parameter,
            array( $this, 'settings_page' )
        );

        add_submenu_page(
            $this->menu_parameter,
            __( 'Messages', 'contact-form-to-email' ),
            __( 'Messages', 'contact-form-to-email' ) . $msg_badge,
            'edit_pages',
            $this->menu_parameter . '_messages',
            array( $this, 'settings_page' )
        );

        add_submenu_page(
            $this->menu_parameter,
            __( 'Reports', 'contact-form-to-email' ),
            __( 'Reports', 'contact-form-to-email' ),
            'edit_pages',
            $this->menu_parameter . '_reports',
            array( $this, 'settings_page' )
        );

        add_submenu_page(
            $this->menu_parameter,
            __( 'Add-ons', 'contact-form-to-email' ),
            __( 'Add-ons', 'contact-form-to-email' ),
            'edit_pages',
            $this->menu_parameter . '_addons',
            array( $this, 'settings_page' )
        );

        add_submenu_page(
            $this->menu_parameter,
            __( 'Settings & Tools', 'contact-form-to-email' ),
            __( 'Settings & Tools', 'contact-form-to-email' ),
            'edit_pages',
            $this->menu_parameter . '_tools',
            array( $this, 'settings_page' )
        );
    }


    function insert_button() {
        print '<a href="javascript:send_to_editor(\'[CONTACT_FORM_TO_EMAIL]\');" title="'.__('Insert','contact-form-to-email').' '.$this->plugin_name.'"><img hspace="5" src="'.plugins_url('/images/cp_form.gif', __FILE__).'" alt="'.__('Insert','contact-form-to-email').' '.$this->plugin_name.'" /></a>';
    }


    public function settings_page() {
        global $wpdb;
        
        // Enforce capability check immediately
        if ( ! current_user_can( 'edit_pages' ) ) {
            wp_die( __('You do not have sufficient permissions to access this page.', 'contact-form-to-email') );
        }

        // Normalize the page parameter by trimming slashes (matching plugin_basename behavior)
        $current_page = trim( (string) $this->get_param("page"), '/' );

        if ( $current_page == $this->menu_parameter.'_messages' )
        {
            $this->item = $this->get_param("cal") ? intval($this->get_param("cal")) : 0;
            @include_once __DIR__ . '/cp-admin-int-message-list.inc.php';
        }
        else if ( $current_page == $this->menu_parameter.'_reports' )
        {
            $this->item = $this->get_param("cal") ? intval($this->get_param("cal")) : 0;
            @include_once __DIR__ . '/cp-admin-int-report.inc.php';
        }
        else if ( $current_page == $this->menu_parameter.'_addons' )
        {
            $cfte_active_tab = 'addons';
            @include_once __DIR__ . '/cp-admin-int-list.inc.php';
        }
        else if ( $current_page == $this->menu_parameter.'_tools' )
        {
            $cfte_active_tab = 'tools';
            @include_once __DIR__ . '/cp-admin-int-list.inc.php';
        }
        else if ( $current_page == $this->menu_parameter.'_reftracking' )
        {
            if (class_exists('CP_REFTRACK_Plugin'))
                echo("Redirecting to referral report...<script type='text/javascript'>document.location='?page=cp_reftrack';</script>");
            else    
                echo("Redirecting to referral add-on page...<script type='text/javascript'>document.location='https://wordpress.org/plugins/cp-referrer-and-conversions-tracking/';</script>");
            exit;
        }        
        else if ( $current_page == $this->menu_parameter.'_upgrade' )
        {
            echo("Redirecting to upgrade page...<script type='text/javascript'>document.location='https://form2email.dwbooster.com/download';</script>");
            exit;
        }
        else if ( $current_page == $this->menu_parameter.'_demo' )
        {
            echo("Redirecting to demo page...<script type='text/javascript'>document.location='https://form2email.dwbooster.com/home#demos';</script>");
            exit;
        }
        else if ( $current_page == $this->menu_parameter.'_docs' )
        {
            echo("Redirecting to documentation page...<script type='text/javascript'>document.location='https://form2email.dwbooster.com/documentation?open=1';</script>");
            exit;
        }
        else if ( $current_page == $this->menu_parameter.'_fsupport' )
        {
            echo("Redirecting to support page...<script type='text/javascript'>document.location='https://wordpress.org/support/plugin/contact-form-to-email#new-post';</script>");
            exit;
        } 
        else if ($this->get_param("cal") || $this->get_param("cal") == '0' || $this->get_param("pwizard") == '1')
        {
            $this->item = intval($this->get_param("cal"));
            if (isset($_GET["edit"]) && $_GET["edit"] == '1')
                @include_once __DIR__ . '/cp_admin_int_edition.inc.php';
            else if ($this->get_param("list") == '1')
                @include_once __DIR__ . '/cp-admin-int-message-list.inc.php';
            else if ($this->get_param("edititem"))
                @include_once __DIR__ . '/cp-admin-int-edit-booking.inc.php';            
            else if ($this->get_param("addbk") == '1')
                @include_once __DIR__ . '/cp-admin-int-add-booking.inc.php';
            else if ($this->get_param("report") == '1')
                @include_once __DIR__ . '/cp-admin-int-report.inc.php';
            else if ($this->get_param("pwizard") == '1')
            {
                if ($this->get_param("cal"))
                    $this->item = intval($this->get_param("cal"));
                @include_once __DIR__ . '/cp-publish-wizzard.inc.php';
            }
            else
                @include_once __DIR__ . '/cp-admin-int.inc.php';
        }
        else
            @include_once __DIR__ . '/cp-admin-int-list.inc.php';
    }

    
    function gutenberg_block_editor_styles() {
        if ( ! is_admin() ) {
            return;
        }
        $cfte_ver = defined('CP_CFEMAIL_VERSION') ? CP_CFEMAIL_VERSION : '1.3.78';
        wp_enqueue_style('cfte-block-editor', plugins_url('css/cfte-block-editor.css', __FILE__), array(), $cfte_ver);
    }


    function gutenberg_block() {
        global $wpdb;

        $cfte_ver = defined('CP_CFEMAIL_VERSION') ? CP_CFEMAIL_VERSION : '1.3.78';

        wp_enqueue_script(
            'cfte_gutenberg_editor',
            plugins_url('/js/block.js?nc=2', __FILE__),
            array('wp-blocks', 'wp-element', 'wp-components', 'wp-server-side-render', 'wp-block-editor'),
            $cfte_ver,
            true
        );

        wp_enqueue_style('cfte-publicstyle', plugins_url('css/stylepublic.css', __FILE__), array(), $cfte_ver);
        wp_enqueue_style('cfte-block-editor', plugins_url('css/cfte-block-editor.css', __FILE__), array(), $cfte_ver);

        $forms = array();
        $rows = $wpdb->get_results("SELECT id,form_name FROM ".$wpdb->prefix.$this->table_items." ORDER BY form_name");
        foreach ($rows as $item)
           $forms[] = array (
                            'value' => (string) $item->id,
                            'label' => $item->form_name,
                            );

        wp_localize_script( 'cfte_gutenberg_editor', 'cfte_forms', array(
                            'forms'    => $forms,
                            'siteUrl'  => get_site_url(),
                            'adminUrl' => admin_url( 'admin.php?page=' . $this->menu_parameter ),
                          ) );
    }


    public function render_form_admin ($atts) {
        global $wpdb;
        
        // 1. Check if formId is set. If not, bail early.
        if ( empty( $atts['formId'] ) ) {
            return __( 'Please select a contact form.', 'contact-form-to-email' );
        }

        $form_id = intval( $atts['formId'] );

        // 2. Run the query ONCE, and only select the ID to save memory.    
        $table_name = $wpdb->prefix . 'cftemail_forms';
        $myrows = $wpdb->get_results( 
            $wpdb->prepare( "SELECT id FROM {$table_name} WHERE id = %d", $form_id ) 
        );

        // If the form doesn't exist in the DB, bail early.
        if ( empty( $myrows ) ) {
            return __( 'Please select a contact form.', 'contact-form-to-email' );
        }

        // 3. Determine if we are inside the Gutenberg Editor via the REST API
        $is_gutenberg_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_REQUEST['context'] ) && 'edit' === $_REQUEST['context'];

        // 4. Handle Frontend Output
        if ( ! $is_gutenberg_editor ) {
            return $this->filter_content( array( 'id' => $form_id ) );
        }

        // 5. Handle Editor Output — render a lightweight, disabled HTML preview of the form's fields
        $this->setId( $form_id );

        $form_name    = $this->get_option( 'form_name', __( 'Contact Form', 'contact-form-to-email' ) );
        $submit_label = trim( (string) $this->get_option( 'vs_text_submitbtn', 'Submit' ) );
        if ( $submit_label === '' ) {
            $submit_label = __( 'Submit', 'contact-form-to-email' );
        }

        $raw_json  = $this->cleanJSON( $this->get_option( 'form_structure', CP_CFEMAIL_DEFAULT_form_structure ) );
        $form_data = json_decode( $raw_json );

        $header_html = '';
        if ( is_array( $form_data ) && ! empty( $form_data[1][0] ) ) {
            $meta = $form_data[1][0];
            if ( ! empty( $meta->title ) ) {
                $header_html .= '<div class="cfte-gb-title">' . esc_html( $meta->title ) . '</div>';
            }
            if ( ! empty( $meta->description ) ) {
                $header_html .= '<div class="cfte-gb-desc">' . esc_html( $meta->description ) . '</div>';
            }
        }

        $fields_html = '';
        if ( is_array( $form_data ) && ! empty( $form_data[0] ) && is_array( $form_data[0] ) ) {
            $fields_html .= '<div class="cfte-gb-fields">';
            foreach ( $form_data[0] as $field ) {
                $ftype      = isset( $field->ftype ) ? (string) $field->ftype : 'ftext';
                $title      = isset( $field->title ) ? (string) $field->title : '';
                $required   = ! empty( $field->required );
                $predefined = isset( $field->predefined ) ? (string) $field->predefined : '';
                $userhelp   = isset( $field->userhelp ) ? (string) $field->userhelp : '';
                $csslayout  = isset( $field->csslayout ) ? (string) $field->csslayout : '';
                $size       = isset( $field->size ) ? (string) $field->size : 'medium';

                // Column width mapping
                $col_class = '';
                if ( preg_match( '/\bcolumn4\b/', $csslayout ) ) {
                    $col_class = ' cfte-gb-field--col4';
                } elseif ( preg_match( '/\bcolumn3\b/', $csslayout ) ) {
                    $col_class = ' cfte-gb-field--col3';
                } elseif ( preg_match( '/\bcolumn2\b/', $csslayout ) ) {
                    $col_class = ' cfte-gb-field--col2';
                }

                // Input width mapping (full column width when placed in columns)
                $input_class = 'cfte-gb-input';
                if ( $col_class === '' ) {
                    if ( $size === 'small' ) {
                        $input_class .= ' cfte-gb-input--sm';
                    } elseif ( $size === 'medium' ) {
                        $input_class .= ' cfte-gb-input--md';
                    }
                }

                $req_mark = $required ? '<span class="cfte-gb-req">*</span>' : '';

                $fields_html .= '<div class="cfte-gb-field' . $col_class . '">';

                if ( $ftype === 'fSectionBreak' ) {
                    $fields_html .= '<hr class="cfte-gb-hr" />';
                    if ( $title !== '' ) {
                        $fields_html .= '<div class="cfte-gb-section-title">' . esc_html( $title ) . '</div>';
                    }
                } elseif ( $ftype === 'fCommentArea' ) {
                    $fields_html .= '<div class="cfte-gb-comment">' . esc_html( $userhelp !== '' ? $userhelp : $title ) . '</div>';
                } elseif ( $ftype === 'facceptance' ) {
                    $fields_html .= '<label class="cfte-gb-acceptance">'
                        . '<input type="checkbox" disabled="disabled" />'
                        . '<span>' . esc_html( $title ) . $req_mark . '</span>'
                        . '</label>';
                } elseif ( $ftype === 'ftextarea' ) {
                    $fields_html .= '<label class="cfte-gb-label">' . esc_html( $title ) . $req_mark . '</label>'
                        . '<textarea disabled="disabled" rows="3" placeholder="' . esc_attr( $predefined ) . '" class="' . $input_class . ' cfte-gb-textarea"></textarea>';
                } elseif ( $ftype === 'fdropdown' ) {
                    $first_choice = ( ! empty( $field->choices ) && is_array( $field->choices ) ) ? $field->choices[0] : __( 'Select an option...', 'contact-form-to-email' );
                    $fields_html .= '<label class="cfte-gb-label">' . esc_html( $title ) . $req_mark . '</label>'
                        . '<select disabled="disabled" class="' . $input_class . '"><option>' . esc_html( $first_choice ) . '</option></select>';
                } elseif ( $ftype === 'fradio' || $ftype === 'fcheck' ) {
                    $itype = ( $ftype === 'fradio' ) ? 'radio' : 'checkbox';
                    $fields_html .= '<div class="cfte-gb-label">' . esc_html( $title ) . $req_mark . '</div>';
                    $choices = ( ! empty( $field->choices ) && is_array( $field->choices ) ) ? $field->choices : array();
                    foreach ( $choices as $ch ) {
                        $fields_html .= '<label class="cfte-gb-choice">'
                            . '<input type="' . $itype . '" disabled="disabled" /> ' . esc_html( $ch )
                            . '</label>';
                    }
                } else {
                    $html_type = ( $ftype === 'femail' ) ? 'email' : ( $ftype === 'fpassword' ? 'password' : 'text' );
                    $placeholder = $predefined !== '' ? $predefined : ( $ftype === 'femail' ? 'name@example.com' : '' );
                    $fields_html .= '<label class="cfte-gb-label">' . esc_html( $title ) . $req_mark . '</label>'
                        . '<input type="' . $html_type . '" disabled="disabled" value="" placeholder="' . esc_attr( $placeholder ) . '" class="' . $input_class . '" />';
                }

                if ( $userhelp !== '' && $ftype !== 'fCommentArea' ) {
                    $fields_html .= '<div class="cfte-gb-help">' . esc_html( $userhelp ) . '</div>';
                }

                $fields_html .= '</div>';
            }
            $fields_html .= '</div>';
        } else {
            $fields_html = '<div class="cfte-gb-empty">' . esc_html__( 'This form has no fields yet.', 'contact-form-to-email' ) . '</div>';
        }

        $captcha_note = '';
        if ( $this->get_option( 'cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha ) === 'true' ) {
            $captcha_note = '<div class="cfte-gb-captcha">🛡️ '
                . esc_html__( 'Anti-spam Captcha Verification', 'contact-form-to-email' )
                . '</div>';
        }

        return '<div class="cfte-gutenberg-preview">'
            . '<div class="cfte-gb-topbar">'
            . '<span class="cfte-gb-badge">✉️ ' . esc_html( $form_name ) . ' (#' . $form_id . ')</span>'
            . '<span class="cfte-gb-tag">' . esc_html__( 'Editor Preview', 'contact-form-to-email' ) . '</span>'
            . '</div>'
            . $header_html
            . $fields_html
            . $captcha_note
            . '<div class="cfte-gb-actions">'
            . '<button type="button" disabled="disabled" class="cfte-gb-submit">' . esc_html( $submit_label ) . '</button>'
            . '</div>'
            . '</div>';
        
        /**$is_gutemberg_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_REQUEST['context'] ) && 'edit' === $_REQUEST['context'];
        if (!$is_gutemberg_editor)
            return $this->filter_content (array('id' => $atts["formId"]));
        else if ($atts["formId"])
        {
            $this->setId($atts["formId"]);
            return '<input type="hidden" name="form_structure'.$atts["instanceId"].'" id="form_structure'.$atts["instanceId"].'" value="'.esc_attr($this->get_option('form_structure')).'" /><fieldset class="ahbgutenberg_editor" disabled><div id="fbuilder"><div id="fbuilder_'.$atts["instanceId"].'"><div id="formheader_'.$atts["instanceId"].'"></div><div id="fieldlist_'.$atts["instanceId"].'"></div></div></div></fieldset>';
        }
        else
            return __('Contact form inserted. <b>Save and reload this page</b> to render the contact form.','contact-form-to-email');
        */
    }


    function insert_adminScripts($hook) {
        $current_page = trim( (string) $this->get_param("page"), '/' );
        $plugin_pages = array(
            $this->menu_parameter,
            $this->menu_parameter . '_messages',
            $this->menu_parameter . '_reports',
            $this->menu_parameter . '_addons',
            $this->menu_parameter . '_tools',
        );
        if (in_array($current_page, $plugin_pages, true))
        {
            $cfte_ver = defined('CP_CFEMAIL_VERSION') ? CP_CFEMAIL_VERSION : '1.3.78';

            // Shared admin UI stylesheet loads on ALL plugin admin screens (including addbk & edititem)
            wp_enqueue_style('cfte-admin-ui', plugins_url('css/cfte-admin-ui.css', __FILE__), array(), $cfte_ver );

            $is_edit_code  = ( isset($_GET["edit"]) && $_GET["edit"] == '1' );
            $is_messages   = ( $current_page === $this->menu_parameter . '_messages' || ($current_page === $this->menu_parameter && $this->get_param("list") == '1') );
            $is_reports    = ( $current_page === $this->menu_parameter . '_reports' || ($current_page === $this->menu_parameter && $this->get_param("report") == '1') );
            $is_add_or_ed  = ( $this->get_param("addbk") == '1' || (bool) $this->get_param("edititem") );
            $is_pwizard    = ( $this->get_param("pwizard") == '1' );
            $has_cal_param = ( $this->get_param("cal") || $this->get_param("cal") === '0' );

            $is_form_builder = (
                $current_page === $this->menu_parameter &&
                $has_cal_param &&
                ! $is_edit_code &&
                ! $is_messages &&
                ! $is_reports &&
                ! $is_add_or_ed &&
                ! $is_pwizard
            );

            if ( $is_form_builder )
            {
                wp_enqueue_script(
                    $this->prefix.'_builder_script',
                    plugins_url('/js/fbuilderf.jquery.js?nc=5', __FILE__),
                    array("jquery","jquery-ui-core","jquery-ui-sortable","jquery-ui-tabs","jquery-ui-droppable","jquery-ui-button","jquery-ui-datepicker"),
                    $cfte_ver
                );
                wp_enqueue_style('cfte-admincalendarstyles', plugins_url('css/cupertino/jquery-ui-1.8.20.custom.css', __FILE__), array(), $cfte_ver );
                wp_enqueue_style('cfte-adminstyles', plugins_url('css/style.css', __FILE__), array('cfte-admin-ui', 'cfte-admincalendarstyles'), $cfte_ver );
            }
            elseif ( $is_messages || $is_reports )
            {
                wp_enqueue_script('jquery-ui-datepicker');
                wp_enqueue_style('cfte-admincalendarstyles', plugins_url('css/cupertino/jquery-ui-1.8.20.custom.css', __FILE__), array(), $cfte_ver );
                if ( $is_reports )
                {
                    wp_enqueue_script( $this->prefix.'_excanvas', plugins_url('/js/excanvas.min.js', __FILE__), array(), $cfte_ver );
                }
            }
        }
        if( 'post.php' != $hook  && 'post-new.php' != $hook )
            return;
        // space to include some script in the post or page areas if needed
    }


    /* hook for checking posted data for the admin area */

    function data_management_loaded() {
        global $wpdb;

        $action = $this->get_param('cp_contactformtoemail_do_action_loaded');
        if (!$action) return; // go out if the call isn't for this one

        if ($this->get_param('cp_contactformtoemail_id')) $this->item = intval($this->get_param('cp_contactformtoemail_id'));

        if ($action == "wizard" && current_user_can('manage_options') && isset($_POST['anonce']) && wp_verify_nonce( $_POST['anonce'], 'cpappb_actions_pwizard'))
        {
            $whereto       = isset($_POST["whereto"]) ? sanitize_text_field($_POST["whereto"]) : '0';
            $publishpage   = isset($_POST["publishpage"]) ? sanitize_text_field($_POST["publishpage"]) : '';
            $publishpost   = isset($_POST["publishpost"]) ? sanitize_text_field($_POST["publishpost"]) : '';
            $posttitle     = isset($_POST["posttitle"]) ? sanitize_text_field($_POST["posttitle"]) : 'Contact Form';
            $publishstatus = (isset($_POST["publishstatus"]) && $_POST["publishstatus"] === 'draft') ? 'draft' : 'publish';
            $placement     = (isset($_POST["embedplacement"]) && $_POST["embedplacement"] === 'top') ? 'top' : 'bottom';
            $embedmode     = (isset($_POST["embedmode"]) && $_POST["embedmode"] === 'shortcode') ? 'shortcode' : 'block';

            $target_post_type = ($whereto == '1' || $whereto == '3') ? 'post' : 'page';
            $use_block = (
                $embedmode === 'block' &&
                function_exists('register_block_type') &&
                ( ! function_exists('use_block_editor_for_post_type') || use_block_editor_for_post_type($target_post_type) )
            );

            $shortcode = '['.$this->shorttag.' id="'.intval($this->item).'"]';
            if ($use_block) {
                $instance_id = intval($this->item) . wp_rand(10000, 99999);
                $content = '<!-- wp:cfte/form-rendering {"formId":"' . intval($this->item) . '","instanceId":"' . $instance_id . '"} /-->';
            } else {
                $content = $shortcode;
            }

            $this->postURL = $this->publish_on(
                $whereto,
                $publishpage,
                $publishpost,
                $content,
                $posttitle,
                $publishstatus,
                $placement
            );
            return;
        }

        // ...
        echo 'Some unexpected error happened. If you see this error contact the support service at https://form2email.dwbooster.com/contact-us';

        exit();
    }


    private function publish_on($whereto, $publishpage = '', $publishpost = '', $content = '', $posttitle = 'Contact Form', $publishstatus = 'publish', $placement = 'bottom')
    {
        global $wpdb;
        $id = 0;
        $this->publishError = '';
        $this->postID = 0;
        $this->postEditURL = '';
        $this->postStatus = $publishstatus;

        if ($whereto == '0' || $whereto == '1') // new page or post
        {
            $posttitle = trim((string) $posttitle);
            if ($posttitle === '') {
                $posttitle = __('Contact Form', 'contact-form-to-email');
            }
            $my_post = array(
              'post_title'   => $posttitle,
              'post_type'    => ($whereto == '0' ? 'page' : 'post'),
              'post_content' => $content,
              'post_status'  => ($publishstatus === 'draft' ? 'draft' : 'publish')
            );

            // Insert the post into the database
            $id = wp_insert_post( $my_post );
            if ( is_wp_error( $id ) || empty( $id ) ) {
                $this->publishError = __( 'Could not create the new page or post. Please try again.', 'contact-form-to-email' );
                return '';
            }
        }
        else
        {
            $id = intval($whereto == '2' ? $publishpage : $publishpost);
            $post = $id > 0 ? get_post( $id ) : null;
            if ( ! $post ) {
                $this->publishError = __( 'Please select an existing page or post to embed the form.', 'contact-form-to-email' );
                return '';
            }
            $this->postStatus = $post->post_status;

            $form_id_int    = intval($this->item);
            $has_shortcode  = ( strpos($post->post_content, '['.$this->shorttag.' id="'.$form_id_int.'"]') !== false );
            $has_block      = ( strpos($post->post_content, 'wp:cfte/form-rendering {"formId":"'.$form_id_int.'"') !== false );
            if ( ! $has_shortcode && ! $has_block )
            {
                $existing = $post->post_content;
                if ( $placement === 'top' ) {
                    $new_content = $content . ( trim($existing) !== '' ? "\n\n" . $existing : '' );
                } else {
                    $new_content = ( trim($existing) !== '' ? rtrim($existing) . "\n\n" : '' ) . $content;
                }
                $my_post = array(
                    'ID'           => $id,
                    'post_content' => $new_content,
                );
                wp_update_post( $my_post );
            }
        }

        if ( ! empty( $id ) && ! is_wp_error( $id ) ) {
            $this->postID = intval($id);
            $this->postEditURL = get_edit_post_link( $id, 'raw' );
            update_option( 'cfte_onboarding_published', '1' );
            if ( $this->postStatus === 'draft' && function_exists('get_preview_post_link') ) {
                return get_preview_post_link( $id );
            }
            return get_permalink( $id );
        }
        return '';
    }


    function data_management() {
        global $wpdb, $cp_cfte_plugin;

    	if( isset( $_REQUEST[ 'cp_cfte_resources' ] ) )
    	{
    		if( $_REQUEST[ 'cp_cfte_resources' ] == 'css' )
    		{
                header("Content-type: text/css; charset=utf-8");
                header("X-Content-Type-Options: nosniff");
    			$custom_styles = base64_decode(get_option('CP_CFTE_CSS', ''));
                echo $custom_styles;
    		}
            else if( $_REQUEST[ 'cp_cfte_resources' ] == 'customjs' )
    		{
                header("Content-type: application/javascript; charset=utf-8");
                header("X-Content-Type-Options: nosniff");
    			$custom_scripts = base64_decode(get_option('CP_CFTE_JS', ''));
                echo $custom_scripts;
    		}
    		exit;
    	}
        
        $this->check_reports();

        if (
            isset($_SERVER['REQUEST_METHOD']) &&
            'POST' === $_SERVER['REQUEST_METHOD'] &&
            isset($_POST[$this->prefix.'_encodingfix']) &&
            $_POST[$this->prefix.'_encodingfix'] == '1' &&
            is_admin() &&
            current_user_can('manage_options')
        )
        {
            $enc_nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
            if ( ! wp_verify_nonce($enc_nonce, 'cfte_encodingfix') ) {
                wp_die( esc_html__('Security check failed.', 'contact-form-to-email'), 403 );
            }
            $wpdb->query('alter table '.$wpdb->prefix.$this->table_items.' convert to character set utf8 collate utf8_unicode_ci;');
            $wpdb->query('alter table '.$wpdb->prefix.$this->table_messages.' convert to character set utf8 collate utf8_unicode_ci;');
            echo 'Ok, encoding fixed.';
            exit;
        }

        if ($this->get_param($this->prefix.'_captcha') == 'captcha' )
        {
            @include_once __DIR__ . '/captcha/captcha.php';
            exit;
        }


        if ($this->get_param($this->prefix.'_csv') && current_user_can('edit_pages') && is_admin() )
        {
            $this->export_csv();
            return;
        }

        if (
            isset($_SERVER['REQUEST_METHOD']) &&
            'POST' === $_SERVER['REQUEST_METHOD'] &&
            ! empty($_POST[$this->prefix.'_post_options']) &&
            is_admin()
        )
        {
            if ( ! current_user_can('edit_pages') ) {
                wp_die( esc_html__('You do not have sufficient permissions to perform this action.', 'contact-form-to-email'), 403 );
            }

            $target_form_id = isset($_POST[$this->prefix.'_id']) ? intval($_POST[$this->prefix.'_id']) : 0;

            if ( isset($_GET[$this->prefix.'_id']) && intval($_GET[$this->prefix.'_id']) !== $target_form_id ) {
                wp_die( esc_html__('Invalid form target.', 'contact-form-to-email'), 400 );
            }
            if ( isset($_GET['cal']) && $_GET['cal'] !== '' && intval($_GET['cal']) !== $target_form_id ) {
                wp_die( esc_html__('Invalid form target.', 'contact-form-to-email'), 400 );
            }
            if ( $target_form_id <= 0 ) {
                wp_die( esc_html__('Invalid form target.', 'contact-form-to-email'), 400 );
            }

            $this->save_options($target_form_id);
            return;
        }

        if ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST['CP_CFTE_post_edition'] ) && current_user_can('edit_pages') && is_admin() )
        {
            $this->save_edition();
            return;
        }

    	if ( 'POST' != $_SERVER['REQUEST_METHOD'] || ! isset( $_POST[$this->prefix.'_pform_process'] ) )
    	    if ( 'GET' != $_SERVER['REQUEST_METHOD'] || !isset( $_GET['hdcaptcha_'.$this->prefix.'_post'] ) )
    		    return;

        if ($this->get_param($this->prefix.'_id')) $this->item = intval($this->get_param($this->prefix.'_id'));

        $sequence = '';
        if (isset($_GET["ps"]) && is_string($_GET["ps"])) {
            $sequence = sanitize_key(wp_unslash($_GET["ps"]));
        } elseif (isset($_POST["cp_pform_psequence"]) && is_string($_POST["cp_pform_psequence"])) {
            $sequence = sanitize_key(wp_unslash($_POST["cp_pform_psequence"]));
        }

        $is_authorized_admin = ( is_admin() && current_user_can( 'edit_pages' ) );
        $classic_captcha_enabled = ( !$is_authorized_admin && $this->get_option('cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha) !== 'false' );

        // Only start a PHP session when Classic Captcha verification is required or a session cookie already exists
        if (
            function_exists('session_start') &&
            ( $classic_captcha_enabled || isset($_GET['hdcaptcha_'.$this->prefix.'_post']) || !empty($_COOKIE[session_name()]) )
        ) {
            @session_start();
        }

        if ( $classic_captcha_enabled )
        {
            $raw_submitted_captcha = $this->get_param('hdcaptcha_'.$this->prefix.'_post');
            $submitted_captcha = is_string($raw_submitted_captcha) ? strtolower(trim($raw_submitted_captcha)) : '';

            $configured_chars = intval($this->get_option('cv_chars', CP_CFEMAIL_DEFAULT_cv_chars));
            $min_captcha_len  = max( 4, min( $configured_chars > 0 ? $configured_chars : 5, 20 ) );

            $session_code = ( isset($_SESSION['rand_code'.$sequence]) && is_string($_SESSION['rand_code'.$sequence]) )
                ? strtolower(trim($_SESSION['rand_code'.$sequence]))
                : '';

            $transient_code = '';
            if ( !empty($_COOKIE['rand_code'.$sequence]) && is_string($_COOKIE['rand_code'.$sequence]) ) {
                $cookie_token = sanitize_key(wp_unslash($_COOKIE['rand_code'.$sequence]));
                if ( $cookie_token !== '' ) {
                    $captcha_tr = get_transient( 'cpeople-captcha-' . $cookie_token );
                    if ( is_string($captcha_tr) ) {
                        $transient_code = strtolower(trim($captcha_tr));
                    }
                }
            }

            $session_valid = (
                $submitted_captcha !== '' &&
                $session_code !== '' &&
                strlen($session_code) >= $min_captcha_len &&
                hash_equals($session_code, $submitted_captcha)
            );

            $transient_valid = (
                $submitted_captcha !== '' &&
                $transient_code !== '' &&
                strlen($transient_code) >= $min_captcha_len &&
                hash_equals($transient_code, $submitted_captcha)
            );

            if ( ! $session_valid && ! $transient_valid )
            {
                if (isset($_SESSION['rand_code'.$sequence])) {
                    unset($_SESSION['rand_code'.$sequence]);
                }
                $this->clear_captcha_cookie($sequence);
                echo 'captchafailed';
                exit;
            }
        }

    	// if this isn't the real post (it was the captcha verification) then echo ok and exit
        if ( 'POST' != $_SERVER['REQUEST_METHOD'] || ! isset( $_POST[$this->prefix.'_pform_process'] ) )
    	{
    	    echo 'ok';
            exit;
    	}
        
        if ($this->get_option('cv_enable_captchaintelligent', CP_CFEMAIL_DEFAULT_cv_enable_captchainvisible) == 'true')
        {
            if (
                (!isset($_POST["cftecontrolmessage"]) || $_POST["cftecontrolmessage"] != '') ||
                (!isset($_POST["cftehp"]) || $_POST["cftehp"] != '25')
               )
               {
                   echo 'Invisible antispam protection prevented this submission. Please contact our support service if you think this is an error. Thank you.';
                   exit;
               }
        }
        
        if (!isset($_POST['anonce']) || !wp_verify_nonce( $_POST['anonce'], 'cfte_actions_emailform'))
        {
            echo 'Nonce not detected. Possible spam. Antispam protection prevented this submission. Please contact our support service if you think this is an error. Thank you.';
            exit;
        }
        
        

        foreach ( $_POST as $item => $value ) {
            $unslashed = wp_unslash( $value );
            $_POST[ $item ] = is_array( $unslashed )
                ? array_map( 'sanitize_textarea_field', $unslashed )
                : sanitize_textarea_field( $unslashed );
        }

        // get form info
        //---------------------------       
        $form_data = json_decode($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)));
        $fields = array();
        $first_email_field = '';
        if (is_array($form_data) && isset($form_data[0]) && is_array($form_data[0]))
        {
            foreach ($form_data[0] as $item)
            {
                $fields[$item->name] = $item->title;
                if ($first_email_field === '' && isset($item->ftype) && $item->ftype == 'femail')
                    $first_email_field = $item->name;
                if ($item->ftype == 'fPhone') // join fields for phone fields
                {
                    for($i=0; $i<=substr_count($item->dformat," "); $i++)
                    {
                        $_POST[$item->name.$sequence] .= ($_POST[$item->name.$sequence."_".$i]!=''?($i==0?'':'-').$_POST[$item->name.$sequence."_".$i]:'');
                        unset($_POST[$item->name.$sequence."_".$i]);
                    }
                }
            }
        }


        $privacy_settings = class_exists('CP_ContactFormToEmail_Privacy')
            ? CP_ContactFormToEmail_Privacy::get_settings()
            : array('anonymize_ip' => false, 'store_referrer' => true, 'disable_db_storage' => false);

        // grab posted data
        //---------------------------
        $buffer = "";
        $params = array();
        $founddata = false;
        if (!(isset($_POST["edititem"]) && $_POST["edititem"]) && !empty($privacy_settings['store_referrer']))
            $params["referrer"] = esc_url_raw($_POST["refpage".$sequence]);
        foreach ($_POST as $item => $value)
            if (isset($fields[str_replace($sequence,'',$item)]))
            {
                $buffer .= $fields[str_replace($sequence,'',$item)] . ": ". (is_array($value)?(implode(", ",$value)):($value)) . "\n\n";
                $params[str_replace($sequence,'',$item)] = $value;
                $founddata = true;
            }
        
        $buffer_A = $buffer;

        if (!$founddata)
        {
            echo 'Empty post! No data received.';
            exit;
        }
                
        if (isset($_SESSION['rand_code'.$sequence])) {
            unset($_SESSION['rand_code'.$sequence]);
        }
        $this->clear_captcha_cookie($sequence);

        $saveipaddr = ('true' == $this->get_option('fp_inc_additional_info', CP_CFEMAIL_DEFAULT_fp_inc_additional_info));
        $stored_ipaddr = '-';
        if ($saveipaddr)
        {
            $raw_ip = $this->getRealUserIP();
            $stored_ipaddr = (!empty($privacy_settings['anonymize_ip']) && class_exists('CP_ContactFormToEmail_Privacy'))
                ? CP_ContactFormToEmail_Privacy::anonymize_ip($raw_ip)
                : $raw_ip;
        }
        
        if ( isset( $_POST['cfte_ai_handoff_meta'] ) && $_POST['cfte_ai_handoff_meta'] === '1' ) {
            if ( class_exists( 'CP_ContactFormToEmail_AI_Chat' ) ) {
                CP_ContactFormToEmail_AI_Chat::increment_stat( 'handoffs' );
                $handoff_cfg = is_object( $this->ai_chat ) ? $this->ai_chat->get_form_config( $this->item ) : array();
                $params      = apply_filters( 'cfte_ai_handoff_payload', $params, intval( $this->item ), $handoff_cfg );
            }
        }

	    /**
	     * Action called before insert the data into database. 
	     * To the function is passed an array with submitted data.
	     */							
	    do_action_ref_array( 'cfte_process_data_before_insert', array(&$params) );
        
        $to = trim((string) $this->get_option('cu_user_email_field', CP_CFEMAIL_DEFAULT_cu_user_email_field));
        if (($to === '' || !isset($fields[$to])) && $first_email_field !== '')
            $to = $first_email_field;
        $notify_to_val = ($to !== '' && isset($_POST[$to.$sequence])) ? sanitize_email($_POST[$to.$sequence]) : '';

        $is_edit_item       = ( isset($_POST["edititem"]) && $_POST["edititem"] && current_user_can('edit_pages') );
        $disable_db_storage = ( ! $is_edit_item && ! empty($privacy_settings['disable_db_storage']) );
        $submission_record  = null;

        if ( $disable_db_storage )
        {
            // Email-only / Zero-storage mode: send emails from memory without persisting PII in the database
            $item_number = 0;
            $submission_record = (object) array(
                'id'          => 0,
                'formid'      => intval($this->item),
                'time'        => current_time('mysql'),
                'ipaddr'      => $stored_ipaddr,
                'notifyto'    => $notify_to_val,
                'data'        => $buffer_A,
                'posted_data' => serialize($params),
            );
        }
        else
        {
            // insert into database
            //---------------------------
            $wpdb->query("ALTER TABLE ".$wpdb->prefix.$this->table_messages." CHANGE `ipaddr` `ipaddr` VARCHAR(250)");
            if ( $is_edit_item )
            {
                $rows_affected = $wpdb->update( $wpdb->prefix.$this->table_messages, array( 
                                                                                        'notifyto' => $notify_to_val,
                                                                                        'posted_data' => serialize($params),
                                                                                        'data' =>$buffer_A
                                                                                       ),
                                                                                       array (
                                                                                        'id' => intval($_POST["edititem"])
                                                                                       )
                                                                                       );
            }
            else        
                $rows_affected = $wpdb->insert( $wpdb->prefix.$this->table_messages, array( 'formid' => $this->item,
                                                                                        'time' => current_time('mysql'),
                                                                                        'ipaddr' => $stored_ipaddr,
                                                                                        'notifyto' => $notify_to_val,
                                                                                        'posted_data' => serialize($params),
                                                                                        'data' =>$buffer_A
                                                                                       ) );
            if (!$rows_affected && !isset($_POST["edititem"]))
            {
                echo 'Error saving data! Please try again.';
                echo '<br /><br />If the error persists  please be sure you are using the latest version and in that case contact support service at https://form2email.dwbooster.com/contact-us?debug=db';
                exit;
            }

            if (isset($_POST["edititem"]) && $_POST["edititem"])
                $item_number = intval($_POST["edititem"]);
            else
            {
                $myrows = $wpdb->get_results( "SELECT MAX(id) as max_id FROM ".$wpdb->prefix.$this->table_messages );
                $item_number = $myrows[0]->max_id;
            }
        }


	    // Call action for data processing
	    //---------------------------------
	    $params[ 'itemnumber' ] = $item_number;
	    
	    /**
	     * Action called after inserted the data into database. 
	     * To the function is passed an array with submitted data.
	     */							
	    do_action( 'cfte_process_data', $params );

        $this->ready_to_go_reservation($item_number, "", $params, $submission_record);

        if ($is_authorized_admin)
        {
            if (isset($_POST[$this->prefix."_pform_status"]) && $_POST[$this->prefix."_pform_status"] == '1')
            {
                echo 'OK';
                exit();
            }
            return;
        }
         
        if (isset($_POST[ $this->prefix."_pform_status"]) && $_POST[ $this->prefix."_pform_status"] == '1')
            echo 'OK';
        else
            header("Location: ".$this->get_option('fp_return_page', CP_CFEMAIL_DEFAULT_fp_return_page));
        exit();
    }


    /**
     * Delete the captcha transient and expire the functional rand_code cookie only when it exists.
     *
     * @param string $sequence Sanitized form instance sequence suffix.
     */
    private function clear_captcha_cookie( $sequence )
    {
        $cookie_name = 'rand_code' . $sequence;
        if ( empty( $_COOKIE[ $cookie_name ] ) || ! is_string( $_COOKIE[ $cookie_name ] ) ) {
            return;
        }

        $cookie_token = sanitize_key( wp_unslash( $_COOKIE[ $cookie_name ] ) );
        if ( $cookie_token !== '' ) {
            delete_transient( 'cpeople-captcha-' . $cookie_token );
        }

        if ( ! headers_sent() ) {
            $is_secure = function_exists( 'is_ssl' ) ? is_ssl() : false;
            if ( defined( 'PHP_VERSION_ID' ) && PHP_VERSION_ID >= 70300 ) {
                setcookie( $cookie_name, '', array(
                    'expires'  => time() - 3600,
                    'path'     => '/',
                    'secure'   => $is_secure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ) );
            } else {
                setcookie( $cookie_name, '', time() - 3600, '/; samesite=Lax', '', $is_secure, true );
            }
        }

        unset( $_COOKIE[ $cookie_name ] );
    }


    function ready_to_go_reservation($itemnumber, $payer_email = "", $params = array(), $submission_record = null)
    {

        global $wpdb;

        if ( is_object( $submission_record ) )
        {
            $record = $submission_record;
        }
        else
        {
            $myrows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE id=%d", $itemnumber ) );
            if ( empty( $myrows ) )
                return;
            $record = $myrows[0];
        }

        $mycalendarrows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM '.$wpdb->prefix.$this->table_items.' WHERE `id`=%d', $record->formid ) );

        $this->item = $record->formid;

        $buffer_A = $record->data;
        $buffer = $buffer_A;

        if ('true' == $this->get_option('fp_inc_additional_info', CP_CFEMAIL_DEFAULT_fp_inc_additional_info))
        {
            $buffer .="ADDITIONAL INFORMATION\n"
                  ."*********************************\n"
                  ."IP: ".$record->ipaddr."\n"
                  ."Server Time:  ".date("Y-m-d H:i:s")."\n";
        }

        // 1- Send email
        //---------------------------
        $attachments = array();
        if ('html' == $this->get_option('fp_emailformat', CP_CFEMAIL_DEFAULT_email_format))
            $message = str_replace('<'.'%INFO%'.'>',str_replace("\n","<br />",str_replace('<','&lt;',$buffer)),$this->get_option('fp_message', CP_CFEMAIL_DEFAULT_fp_message));
        else
            $message = str_replace('<'.'%INFO%'.'>',$buffer,$this->get_option('fp_message', CP_CFEMAIL_DEFAULT_fp_message));
        $subject = $this->get_option('fp_subject', CP_CFEMAIL_DEFAULT_fp_subject);
        foreach ($params as $item => $value)
        {
            $message = str_replace('<'.'%'.$item.'%'.'>',(is_array($value)?(implode(", ",$value)):($value)),$message);
            $subject = str_replace('<'.'%'.$item.'%'.'>',(is_array($value)?(implode(", ",$value)):($value)),$subject);
        }

        $display_itemnumber = ( intval($itemnumber) > 0 ) ? $itemnumber : '';
        $message = str_replace('<'.'%itemnumber%'.'>',$display_itemnumber,$message);
        $subject = str_replace('<'.'%itemnumber%'.'>',$display_itemnumber,$subject);

        for ($i=0;$i<500;$i++)
        {
            $subject = str_replace('<'.'%fieldname'.$i.'%'.'>',"",$subject);
            $message = str_replace('<'.'%fieldname'.$i.'%'.'>',"",$message);
        }

        $from = trim($this->get_option('fp_from_email', (defined('CP_CFEMAIL_DEFAULT_fp_from_email') ? CP_CFEMAIL_DEFAULT_fp_from_email : '') ));
        $to = explode(",",$this->get_option('fp_destination_emails', (defined('CP_CFEMAIL_DEFAULT_fp_destination_emails') ? CP_CFEMAIL_DEFAULT_fp_destination_emails : '') ));
        if ('html' == $this->get_option('fp_emailformat', CP_CFEMAIL_DEFAULT_email_format)) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";

        $replyto = $record->notifyto;
        if ($this->get_option('fp_emailfrommethod', "fixed") == "customer")
            $from_1 = $replyto;
        else
            $from_1 = $from;

        // if authorized admin and not required emails end function here
        if (is_admin() && current_user_can('edit_pages') && !isset($_POST["sendemails_admin"]))   
            return;   
        
        if ($this->get_option('fp_enableemail', 'true') != 'false')
        {
            foreach ($to as $item)
                if (trim($item) != '')
                {
                    if (!strpos($from_1,">"))
                        $from_1 = '"'.$from_1.'" <'.$from_1.'>';
                    wp_mail(trim($item), $subject, $message,
                        "From: ".$from_1."\r\n".
                        ($replyto!=''?"Reply-To: ".$replyto."\r\n":'').
                        $content_type.
                        "X-Mailer: PHP/" . phpversion(), $attachments);
                }
        }

        // 2- Send copy to user
        //---------------------------
        $to = trim((string) $this->get_option('cu_user_email_field', CP_CFEMAIL_DEFAULT_cu_user_email_field));
        $user_email = trim((string) $record->notifyto);
        if ($to !== '')
            $_POST[$to] = $user_email;
        if (($user_email != '' || $payer_email != '') && 'true' == $this->get_option('cu_enable_copy_to_user', CP_CFEMAIL_DEFAULT_cu_enable_copy_to_user))
        {
            if ('html' == $this->get_option('cu_emailformat', CP_CFEMAIL_DEFAULT_email_format))
                $message = str_replace('<'.'%INFO%'.'>',str_replace("\n","<br />",str_replace('<','&lt;',$buffer_A)).'</pre>',$this->get_option('cu_message', CP_CFEMAIL_DEFAULT_cu_message));
            else
                $message = str_replace('<'.'%INFO%'.'>',$buffer_A,$this->get_option('cu_message', CP_CFEMAIL_DEFAULT_cu_message));
            $subject = $this->get_option('cu_subject', CP_CFEMAIL_DEFAULT_cu_subject);
            foreach ($params as $item => $value)
            {
                $message = str_replace('<'.'%'.$item.'%'.'>',(is_array($value)?(implode(", ",$value)):($value)),$message);
                $subject = str_replace('<'.'%'.$item.'%'.'>',(is_array($value)?(implode(", ",$value)):($value)),$subject);
            }
            if ('html' == $this->get_option('cu_emailformat', CP_CFEMAIL_DEFAULT_email_format)) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";

            for ($i=0;$i<500;$i++)
            {
                $subject = str_replace('<'.'%fieldname'.$i.'%'.'>',"",$subject);
                $message = str_replace('<'.'%fieldname'.$i.'%'.'>',"",$message);
            }

            if (!strpos($from,">"))
                $from = '"'.$from.'" <'.$from.'>';

            if ($user_email != '')
                wp_mail($user_email, $subject, $message,
                        "From: ".$from."\r\n".
                        $content_type.
                        "X-Mailer: PHP/" . phpversion());
            if ($user_email != $payer_email && $payer_email != '')
                wp_mail(trim($payer_email), $subject, $message,
                        "From: ".$from."\r\n".
                        $content_type.
                        "X-Mailer: PHP/" . phpversion());
        }

    }


    function save_edition()
    {
        if ( ! is_admin() || ! current_user_can('edit_pages') ) {
            wp_die( esc_html__('You do not have sufficient permissions to perform this action.', 'contact-form-to-email'), 403 );
        }

        $nonce = isset($_POST['rsave']) ? sanitize_text_field(wp_unslash($_POST['rsave'])) : '';
        $verify_nonce = wp_verify_nonce($nonce, 'cfte_update_actions_custom');
        if (!$verify_nonce)
        {
            echo 'Error: Form cannot be authenticated. Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
            return;
        }

        $edit_type = isset($_POST['cfwpp_edit']) ? sanitize_key(wp_unslash($_POST['cfwpp_edit'])) : '';
        $editionarea = isset($_POST['editionarea']) && !is_array($_POST['editionarea'])
            ? wp_unslash($_POST['editionarea'])
            : '';

        if ($edit_type === 'js') {
            if ( ! current_user_can('manage_options') ) {
                wp_die( esc_html__('You do not have sufficient permissions to edit custom JavaScript.', 'contact-form-to-email'), 403 );
            }
            update_option('CP_CFTE_JS', base64_encode($editionarea));
        } else if ($edit_type === 'css') {
            update_option('CP_CFTE_CSS', base64_encode($editionarea));
        }
    }


    function save_options($authorized_id = 0)
    {
        global $wpdb;

        if ( ! is_admin() || ! current_user_can('edit_pages') ) {
            wp_die( esc_html__('You do not have sufficient permissions to perform this action.', 'contact-form-to-email'), 403 );
        }

        $authorized_id = intval($authorized_id);
        if ( $authorized_id <= 0 ) {
            wp_die( esc_html__('Invalid form target.', 'contact-form-to-email'), 400 );
        }

        $this->item = $authorized_id;

        $nonce = isset($_POST['rsave']) ? sanitize_text_field(wp_unslash($_POST['rsave'])) : '';
        $verify_nonce = wp_verify_nonce($nonce, 'cfpoll_update_actions_post_' . $this->item);
        if (!$verify_nonce)
        {
            echo 'Error: Form cannot be authenticated. Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
            return;
        }

        $scalars_unslashed = false;
        if (isset($_POST['form_structure_control']) && ((substr_count($_POST['form_structure_control'],"\\") > 1) || substr_count($_POST['form_structure_control'],"\\\"title\\\":")))
        {
            $scalars_unslashed = true;
            foreach ($_POST as $item => $value)
                if (!is_array($value))
                    $_POST[$item] = stripcslashes($value);
        }
        
        
        $this->ensure_form_table_columns();        
        


        $wpdb->update ( $wpdb->prefix.$this->table_items,
                        array(
                              'form_structure' => $this->clean_sanitize($_POST['form_structure']),

                              'fp_from_email' => sanitize_text_field($_POST['fp_from_email']),
                              'fp_destination_emails' => sanitize_text_field($_POST['fp_destination_emails']),
                              'fp_subject' => $this->clean_sanitize($_POST['fp_subject']),
                              'fp_inc_additional_info' => sanitize_text_field($_POST['fp_inc_additional_info']),
                              'fp_return_page' => sanitize_text_field($_POST['fp_return_page']),
                              'fp_message' => $this->clean_sanitize($_POST['fp_message']),
                              'fp_emailformat' => sanitize_text_field($_POST['fp_emailformat']),

                              'cu_enable_copy_to_user' => sanitize_text_field($_POST['cu_enable_copy_to_user']),
                              'cu_user_email_field' => sanitize_text_field(@$_POST['cu_user_email_field']),
                              'cu_subject' => $this->clean_sanitize($_POST['cu_subject']),
                              'cu_message' => $this->clean_sanitize($_POST['cu_message']),
                              'cu_emailformat' => sanitize_text_field($_POST['cu_emailformat']),
                              'fp_emailfrommethod' => sanitize_text_field($_POST['fp_emailfrommethod']),

                              'onsubmitaction' => sanitize_text_field($_POST['onsubmitaction']),
                              'fp_return_message' => sanitize_text_field($_POST['fp_return_message']),
                              'fp_enableemail' => sanitize_text_field($_POST['fp_enableemail']),

                              'vs_text_is_required' => sanitize_text_field($_POST['vs_text_is_required']),
                              'vs_text_is_email' => sanitize_text_field($_POST['vs_text_is_email']),
                              'vs_text_datemmddyyyy' => sanitize_text_field($_POST['vs_text_datemmddyyyy']),
                              'vs_text_dateddmmyyyy' => sanitize_text_field($_POST['vs_text_dateddmmyyyy']),
                              'vs_text_number' => sanitize_text_field($_POST['vs_text_number']),
                              'vs_text_digits' => sanitize_text_field($_POST['vs_text_digits']),
                              'vs_text_max' => sanitize_text_field($_POST['vs_text_max']),
                              'vs_text_min' => sanitize_text_field($_POST['vs_text_min']),
                              'vs_text_page' => sanitize_text_field($_POST['vs_text_page']),
                              'vs_text_of' => sanitize_text_field($_POST['vs_text_of']),
                              'vs_text_submitbtn' => sanitize_text_field($_POST['vs_text_submitbtn']),
                              'vs_text_previousbtn' => sanitize_text_field($_POST['vs_text_previousbtn']),
                              'vs_text_nextbtn' => sanitize_text_field($_POST['vs_text_nextbtn']),

                              'rep_enable' => sanitize_text_field($_POST['rep_enable']),
                              'rep_days' => sanitize_text_field($_POST['rep_days']),
                              'rep_hour' => sanitize_text_field($_POST['rep_hour']),
                              'rep_emails' => sanitize_text_field($_POST['rep_emails']),
                              'rep_subject' => $this->clean_sanitize($_POST['rep_subject']),
                              'rep_emailformat' => sanitize_text_field($_POST['rep_emailformat']),
                              'rep_message' => $this->clean_sanitize($_POST['rep_message']),

                              'cv_enable_captchaintelligent' => sanitize_text_field(isset($_POST['cv_enable_captchaintelligent']) ? $_POST['cv_enable_captchaintelligent'] : ''),
                              'cv_enable_captcha' => sanitize_text_field($_POST['cv_enable_captcha']),
                              'cv_width' => sanitize_text_field($_POST['cv_width']),
                              'cv_height' => sanitize_text_field($_POST['cv_height']),
                              'cv_chars' => sanitize_text_field($_POST['cv_chars']),
                              'cv_font' => sanitize_text_field($_POST['cv_font']),
                              'cv_min_font_size' => sanitize_text_field($_POST['cv_min_font_size']),
                              'cv_max_font_size' => sanitize_text_field($_POST['cv_max_font_size']),
                              'cv_noise' => sanitize_text_field($_POST['cv_noise']),
                              'cv_noise_length' => sanitize_text_field($_POST['cv_noise_length']),
                              'cv_background' => sanitize_text_field(str_replace('#','',$_POST['cv_background'])),
                              'cv_border' => sanitize_text_field(str_replace('#','',$_POST['cv_border'])),
                              'cv_text_enter_valid_captcha' => sanitize_text_field($_POST['cv_text_enter_valid_captcha']),
                              'ai_faq_config' => ( isset( $_POST['ai_faq_section_present'] ) && class_exists( 'CP_ContactFormToEmail_AI_Chat' ) )
                                  ? CP_ContactFormToEmail_AI_Chat::sanitize_form_config_from_post( $_POST, $scalars_unslashed )
                                  : (string) $this->get_option( 'ai_faq_config', '' )
    	                     )
                        , array( 'id' => $this->item ), null, array( '%d' ));

        update_option( 'cfte_onboarding_form_saved', '1' );
                        
        if (isset($_POST["savepublish"]))
        {
            echo '<script type="text/javascript">document.location="?page='.esc_js($this->menu_parameter).'&pwizard=1&cal='.intval($this->item).'";</script>';
        } else if (isset($_POST["savereturn"]))
        {
            echo '<script type="text/javascript">document.location="?page='.esc_js($this->menu_parameter).'&confirm=1";</script>';
        }                        
    }


    function get_form_field_label ($fieldid, $form)
    {
            foreach($form as $item)
                if ($item->name == $fieldid)
                {
                    if (isset($item->shortlabel) && $item->shortlabel != '')
                        return $item->shortlabel;
                    else
                        return $item->title;
                }
        return $fieldid;
    }


    function clean_csv_value($value)
    {
        $value = trim($value);
        while (strlen($value) > 1 && in_array($value[0],array('=','@')))
            $value = trim(substr($value, 1));
        return $value;
    }
    

    function export_csv ()
    {
        if (!is_admin() || !current_user_can('edit_pages'))
            return;

        $csv_nonce = isset($_REQUEST['cfte_csv_nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['cfte_csv_nonce'])) : '';
        if ( ! wp_verify_nonce($csv_nonce, 'cfte_export_csv') ) {
            wp_die( esc_html__('Security check failed.', 'contact-form-to-email'), 403 );
        }

        global $wpdb;

        $this->item = intval($this->get_param("cal"));

        if ($this->item > 0)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();

        $cond = '';
        $params = array();
        if ($this->get_param("search")) {
            $like = '%' . $wpdb->esc_like(sanitize_text_field($this->get_param("search"))) . '%';
            $cond .= ' AND (data LIKE %s OR posted_data LIKE %s)';
            $params[] = $like;
            $params[] = $like;
        }
        if ($this->get_param("dfrom")) {
            $tfrom = $this->get_param("tfrom") ? ' ' . sanitize_text_field($this->get_param("tfrom")) : '';
            $cond .= ' AND (`time` >= %s)';
            $params[] = sanitize_text_field($this->get_param("dfrom")) . $tfrom;
        }
        if ($this->get_param("dto")) {
            $tto = $this->get_param("tto") ? ' ' . sanitize_text_field($this->get_param("tto")) : ' 23:59:59';
            $cond .= ' AND (`time` <= %s)';
            $params[] = sanitize_text_field($this->get_param("dto")) . $tto;
        }
        if ($this->item > 0) {
            $cond .= ' AND formid = %d';
            $params[] = $this->item;
        }

        $sql = "SELECT * FROM " . $wpdb->prefix . $this->table_messages . " WHERE 1=1 " . $cond . " ORDER BY `time` DESC";
        $events = !empty($params) ? $wpdb->get_results($wpdb->prepare($sql, $params)) : $wpdb->get_results($sql);

        if ($this->include_user_data_csv)
            $fields = array("ID","Form ID",  "IP Address", "email");
        else
            $fields = array("ID","Form", "Time", "email");
        $values = array();
        foreach ($events as $item)
        {
            if ($this->include_user_data_csv)
                $value = array($item->id,$item->formid, $item->time, $item->ipaddr, $item->notifyto);
            else
                $value = array($item->id,$this->get_option('form_name',''), $item->time, $item->notifyto);
            if ($item->posted_data)
                $data = @unserialize($item->posted_data, array('allowed_classes' => false));
            else
                $data = array();

            $end = count($fields);
            for ($i=0; $i<$end; $i++)
                if (isset($data[$fields[$i]]) ){
                    $value[$i] = $data[$fields[$i]];
                    unset($data[$fields[$i]]);
                }

            if (is_array($data)) foreach ($data as $k => $d)
            {
               $fields[] = $k;
               $value[] = $d;
            }
            $values[] = $value;
        }

        $filename = sanitize_file_name($this->get_option('form_name','export')).'_'.date("m_d_y");

        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=".$filename.".csv");

        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->encodeFormula(iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form)));
            echo '"'.str_replace('"','""', $this->clean_csv_value($hlabel)).'",';
        }
        echo "\n";
        foreach ($values as $item)
        {
            for ($i=0; $i<$end; $i++)
            {
                if (!isset($item[$i]))
                    $item[$i] = '';
                if (is_array($item[$i]))
                    $item[$i] = implode(',', $item[$i]);
                $item[$i] = $this->encodeFormula(iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $item[$i]));
                echo '"'.str_replace('"','""', $this->clean_csv_value($item[$i])).'",';
            }
            echo "\n";
        }

        exit;
    }
    
    
    public function encodeFormula($text)
    {
        $text = trim($text);
        if ( strlen($text) > 1 && (in_array(substr($text,0,1), array('=','@','+','-'))) )
        {
            if (substr($text,0,1) != '-' || floatval($text)."" != $text)
                $text = chr(9).$text;
        }
        return $text;
    }

    public function setId($id)
    {
        $this->item = $id;
    }


    public function translate_json($str)
    {
        $form_data = json_decode($this->cleanJSON($str));

        $form_data[1][0]->title = __($form_data[1][0]->title,'contact-form-to-email');
        $form_data[1][0]->description = __($form_data[1][0]->description,'contact-form-to-email');

        for ($i=0; $i < count($form_data[0]); $i++)
        {
            $form_data[0][$i]->title = $this->filter_allowed_tags(__($form_data[0][$i]->title,'contact-form-to-email'));
            if (isset($form_data[0][$i]->userhelpTooltip)) $form_data[0][$i]->userhelpTooltip = $this->filter_allowed_tags(__($form_data[0][$i]->userhelpTooltip,'contact-form-to-email'));
            $form_data[0][$i]->userhelp = $this->filter_allowed_tags(__($form_data[0][$i]->userhelp,'contact-form-to-email'));

            $form_data[0][$i]->csslayout = sanitize_text_field($form_data[0][$i]->csslayout);
            
            
            if ($form_data[0][$i]->ftype == 'fCommentArea')
                $form_data[0][$i]->userhelp = __($form_data[0][$i]->userhelp,'contact-form-to-email');
            else
                if ($form_data[0][$i]->ftype == 'fradio' || $form_data[0][$i]->ftype == 'fcheck' || $form_data[0][$i]->ftype == 'fradio')
                {
                    for ($j=0; $j < count($form_data[0][$i]->choices); $j++)
                        $form_data[0][$i]->choices[$j] = __($form_data[0][$i]->choices[$j],'contact-form-to-email');
                }
        }
        $str = json_encode($form_data);
        return $str;
    }


    public function filter_allowed_tags($content)
    {
        //$allowed_tags = wp_kses_allowed_html( 'post' );
        //return  wp_kses( $content, $allowed_tags );
        return  wp_kses( $content, $this->tags_allowed );
    }
    

    private function get_records_csv($formid, $form_name = "")
    {
        global $wpdb;

        $saved_item = $this->item;
        $this->item = intval($formid);

        $last_sent_id = get_option('cp_cfte_last_sent_id_'.$formid, '0');
        $events = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE formid=%d AND id>%d ORDER BY id ASC", $formid, $last_sent_id) );

        if ($wpdb->num_rows <= 0) // if no rows, return empty
            return '';

        if ($this->item)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();

        $buffer = '';
        if ($this->include_user_data_csv)
            $fields = array("Submission ID","Form ID", "Time", "IP Address", "email");
        else
            $fields = array("Submission ID", "Form", "email");
        $values = array();
        foreach ($events as $item)
        {
            if ($this->include_user_data_csv)
                $value = array($item->id, $item->formid, $item->time, $item->ipaddr, $item->notifyto);
            else
                $value = array($item->id, $form_name, $item->notifyto);
            $last_sent_id = $item->id;
            if ($item->posted_data)
                $data = unserialize($item->posted_data);
            else
                $data = array();

            $end = count($fields);
            for ($i=0; $i<$end; $i++)
                if (isset($data[$fields[$i]]) ){
                    $value[$i] = $data[$fields[$i]];
                    unset($data[$fields[$i]]);
                }

            if (is_array($data)) foreach ($data as $k => $d)
            {
               $fields[] = $k;
               $value[] = $d;
            }
            $values[] = $value;
        }
        update_option('cp_cfte_last_sent_id_'.$formid, $last_sent_id);

        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->encodeFormula($this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form)));
            $buffer .= '"'.str_replace('"','""', $hlabel).'",';
        }
        $buffer .= "\n";
        foreach ($values as $item)
        {
            for ($i=0; $i<$end; $i++)
            {
                if (!isset($item[$i]))
                    $item[$i] = '';
                if (is_array($item[$i]))
                    $item[$i] = implode(',',$item[$i]);
                $item[$i] = $this->encodeFormula($this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $item[$i]));
                $buffer .= '"'.str_replace('"','""', $item[$i]).'",';
            }
            $buffer .= "\n";
        }

        $this->item = $saved_item;
        return $buffer;

    }

    private function check_reports() {
        global $wpdb;

        $last_verified = get_option('cp_cfte_last_verified','');
        if ( $last_verified == '' || $last_verified < date("Y-m-d H:i:s", strtotime("-1 minutes")) )  // verification to don't check too fast to avoid overloading the site
        {
            update_option('cp_cfte_last_verified',date("Y-m-d H:i:s"));           
            
            $tmp_dir = ini_get('upload_tmp_dir') ? ini_get('upload_tmp_dir') : sys_get_temp_dir();
            
            // global reports for all forms
            if (get_option('cp_cfte_rep_enable', 'no') == 'yes' && get_option('cp_cfte_rep_days', '') != '' && get_option('cp_cfte_rep_emails', '') != '' )
            {
                $formid = 0;
                $verify_after = date("Y-m-d H:i:s", strtotime("-".get_option('cp_cfte_rep_days', '')." days"));
                $last_sent = get_option('cp_cfte_last_sent'.$formid, '');
                if ($last_sent == '' || $last_sent < $verify_after)  // check if this form needs to check for a new report
                {
                    update_option('cp_cfte_last_sent'.$formid, date("Y-m-d ".(get_option('cp_cfte_rep_hour', '')<'10'?'0':'').get_option('cp_cfte_rep_hour', '').":00:00"));
                    $text = '';
                    $forms = $wpdb->get_results("SELECT id,fp_from_email,form_name,rep_days,rep_hour,rep_emails,rep_subject,rep_emailformat,rep_message,rep_enable FROM ".$wpdb->prefix.$this->table_items); // " WHERE rep_emails<>'' AND rep_enable='yes'"
                    $attachments = array();                    
                    foreach ($forms as $form)  // for each form with the reports enabled
                    {
                        $csv = $this->get_records_csv($form->id, $form->form_name);
                        if ($csv != '')
                        {
                            $text = "- ".substr_count($csv,",\n\"").' submissions from '.$form->form_name."\n";
                            $filename = sanitize_file_name($form->form_name).'_'.date("m_d_y");
                            $filename = $tmp_dir . '/'.$filename .'.csv';
                            $handle = fopen($filename, 'w');
                            fwrite($handle,$csv);
                            fclose($handle);
                            $attachments[] = $filename;
                        }
                    }                    
                    if ('html' == get_option('cp_cfte_rep_emailformat','')) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";
                    if (count($attachments))
                    {    
                        $from = get_option('cp_cfte_fp_from_email','');
                        if (!strpos($from,">"))
                            $from = '"'.$from.'" <'.$from.'>';
                        wp_mail( str_replace(" ","",str_replace(";",",",get_option('cp_cfte_rep_emails',''))), get_option('cp_cfte_rep_subject',''), get_option('cp_cfte_rep_message','')."\n".$text,
                                    "From: ".$from."\r\n".
                                    $content_type.
                                    "X-Mailer: PHP/" . phpversion(),
                                    $attachments);
                    }
                    foreach ($attachments as $file)
                        @unlink($file);
                }
            }

            // reports for specific forms
            $forms = $wpdb->get_results("SELECT id,form_name,fp_from_email,rep_days,rep_hour,rep_emails,rep_subject,rep_emailformat,rep_message,rep_enable FROM ".$wpdb->prefix.$this->table_items." WHERE rep_emails<>'' AND rep_enable='yes'");
            foreach ($forms as $form)  // for each form with the reports enabled
            {
                $formid = $form->id;
                $verify_after = date("Y-m-d H:i:s", strtotime("-".$form->rep_days." days"));
                $last_sent = get_option('cp_cfte_last_sent'.$formid, '');
                if ($last_sent == '' || $last_sent < $verify_after)  // check if this form needs to check for a new report
                {
                    update_option('cp_cfte_last_sent'.$formid, date("Y-m-d ".($form->rep_hour<'10'?'0':'').$form->rep_hour.":00:00"));
                    $csv = $this->get_records_csv($formid, $form->form_name);
                    if ($csv != '')
                    {
                        $filename = sanitize_file_name($form->form_name).'_'.date("m_d_y");
                        $filename = $tmp_dir . '/'.$filename .'.csv';
                        $handle = fopen($filename, 'w');
                        fwrite($handle,$csv);
                        fclose($handle);
                        $attachments = array( $filename );
                        if ('html' == $form->rep_emailformat) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";
                        $from = $form->fp_from_email;
                        if (!strpos($from,">"))
                            $from = '"'.$from.'" <'.$from.'>';                        
                        wp_mail( str_replace(" ","",str_replace(";",",",$form->rep_emails)), $form->rep_subject, $form->rep_message,
                                "From: ".$from."\r\n".
                                $content_type.
                                "X-Mailer: PHP/" . phpversion(),
                                $attachments);
                        foreach ($attachments as $file)
                            @unlink($file);                                
                    }
                }
            } // end foreach
        } // end if
    }  // end check_reports function


    protected function iconv($from, $to, $text)
    {
        if (function_exists('iconv'))
            return iconv($from, $to, $text);
        else
            return $text;
    }
    
    
/**
     * Advanced Email Deliverability Diagnostic
     *
     * @param string      $from_email The configured 'From' email address.
     * @param string|null $test_email Optional. If provided, attempts to send a test email.
     * @return array Diagnostic report with status, severity, and actionable advice.
     */
    public function diagnose_email_health( $from_email, $test_email = null ) {
        $report   = [];
        $site_url = get_site_url();
        $host     = parse_url( $site_url, PHP_URL_HOST );
        $domain   = preg_replace( '/^www\./i', '', (string) $host );

        // --- CHECK 1: Environment & SMTP ---
        // Check if wp_mail() is overridden by an external plugin, known SMTP constants/classes exist,
        // or if phpmailer_init hooks actually switch the mailer away from default PHP 'mail'.
        $uses_smtp = has_action( 'phpmailer_init' ) !== false
            || defined( 'WPMS_ON' )
            || defined( 'FLUENTMAIL' )
            || class_exists( 'PostmanUtils' );

        $report['smtp_status'] = [
            'title'    => 'SMTP Configuration',
            'status'   => $uses_smtp ? 'PASS' : 'WARNING',
            'severity' => $uses_smtp ? 'low' : 'high',
            'message'  => $uses_smtp
                ? 'External SMTP or mail handler hook detected.'
                : 'Using default PHP mail(). This is unreliable and often blocked by hosts.',
            'fix'      => $uses_smtp ? '' : 'Install an SMTP plugin (e.g., WP Mail SMTP, FluentSMTP).'
        ];

        // --- CHECK 2: 'From' Address Alignment ---
        $mail_domain = is_email( $from_email ) ? strtolower( substr( strrchr( $from_email, '@' ), 1 ) ) : '';
        $clean_domain = strtolower( $domain );

        // Match exact root domain or a valid subdomain of the site domain
        $is_aligned = ( $mail_domain !== '' ) && (
            $mail_domain === $clean_domain ||
            substr( $mail_domain, -strlen( '.' . $clean_domain ) ) === '.' . $clean_domain
        );

        $report['domain_alignment'] = [
            'title'    => 'Domain Alignment',
            'status'   => $is_aligned ? 'PASS' : 'CRITICAL',
            'severity' => $is_aligned ? 'low' : 'critical',
            'message'  => $is_aligned
                ? "Sending domain ($mail_domain) matches site domain."
                : "Sending domain (" . ( $mail_domain ?: 'invalid/empty' ) . ") does NOT match site domain ($clean_domain).",
            'fix'      => $is_aligned ? '' : "Change your 'From' email settings to use an address ending in @$clean_domain."
        ];

        // --- CHECK 3: DNS Records (SPF, DMARC, MX) ---
        if ( function_exists( 'dns_get_record' ) && ! empty( $clean_domain ) ) {

            // 3a. SPF Check
            $spf_records = @dns_get_record( $clean_domain, DNS_TXT );
            $has_spf     = false;
            if ( is_array( $spf_records ) ) {
                foreach ( $spf_records as $rec ) {
                    if ( isset( $rec['txt'] ) && stripos( $rec['txt'], 'v=spf1' ) !== false ) {
                        $has_spf = true;
                        break;
                    }
                }
            }
            $report['spf'] = [
                'title'    => 'SPF Record',
                'status'   => $has_spf ? 'PASS' : 'FAIL',
                'severity' => $has_spf ? 'low' : 'high',
                'message'  => $has_spf ? 'SPF record found.' : 'Missing SPF record.',
                'fix'      => $has_spf ? '' : 'Add a TXT record: v=spf1 include:_spf.google.com ~all (customize for your host).'
            ];

            // 3b. DMARC Check
            $dmarc_records = @dns_get_record( "_dmarc.$clean_domain", DNS_TXT );
            $has_dmarc     = false;
            if ( is_array( $dmarc_records ) ) {
                foreach ( $dmarc_records as $rec ) {
                    if ( isset( $rec['txt'] ) && stripos( $rec['txt'], 'v=DMARC1' ) !== false ) {
                        $has_dmarc = true;
                        break;
                    }
                }
            }
            $report['dmarc'] = [
                'title'    => 'DMARC Record',
                'status'   => $has_dmarc ? 'PASS' : 'WARNING',
                'severity' => $has_dmarc ? 'low' : 'medium',
                'message'  => $has_dmarc ? 'DMARC record found.' : 'Missing DMARC record.',
                'fix'      => $has_dmarc ? '' : 'Add a basic DMARC TXT record: v=DMARC1; p=none;'
            ];

            // 3c. MX Check
            $mx_records = @dns_get_record( $clean_domain, DNS_MX );
            $has_mx     = is_array( $mx_records ) && ! empty( $mx_records );
            $report['mx'] = [
                'title'    => 'MX Records',
                'status'   => $has_mx ? 'PASS' : 'FAIL',
                'severity' => $has_mx ? 'low' : 'high',
                'message'  => $has_mx ? 'MX records valid.' : 'No MX records found. You cannot receive replies.',
                'fix'      => $has_mx ? '' : "Configure your domain's MX records to point to your email provider."
            ];
        }

        // --- CHECK 4: Actual Transmission Test ---
        if ( $test_email ) {
            $filter_from = function( $original ) use ( $from_email ) {
                return is_email( $from_email ) ? $from_email : $original;
            };
            $filter_name = function() {
                return get_bloginfo( 'name' ) . ' Diagnostic';
            };

            add_filter( 'wp_mail_from', $filter_from );
            add_filter( 'wp_mail_from_name', $filter_name );

            $sent = wp_mail( $test_email, "Test Email from $clean_domain", 'If you see this, basic delivery is working.' );

            remove_filter( 'wp_mail_from', $filter_from );
            remove_filter( 'wp_mail_from_name', $filter_name );

            // Verify actual PHPMailer transport used if available
            global $phpmailer;
            if ( isset( $phpmailer ) && is_object( $phpmailer ) && isset( $phpmailer->Mailer ) ) {
                $actual_smtp = ( $phpmailer->Mailer !== 'mail' );
                $report['smtp_status']['status']   = $actual_smtp ? 'PASS' : 'WARNING';
                $report['smtp_status']['severity'] = $actual_smtp ? 'low' : 'high';
                $report['smtp_status']['message']  = $actual_smtp
                    ? 'External mailer active (Transport: ' . strtoupper( $phpmailer->Mailer ) . ').'
                    : 'Using default PHP mail(). This is unreliable and often blocked by hosts.';
                $report['smtp_status']['fix']      = $actual_smtp ? '' : 'Install an SMTP plugin (e.g., WP Mail SMTP, FluentSMTP).';
            }

            $display_to = is_array( $test_email ) ? implode( ', ', $test_email ) : $test_email;
            $report['send_test'] = [
                'title'    => 'Transmission Test',
                'status'   => $sent ? 'PASS' : 'FAIL',
                'severity' => $sent ? 'low' : 'critical',
                'message'  => $sent
                    ? 'WordPress attempted to send the email successfully.'
                    : 'wp_mail() returned FALSE. The server refused to send the mail.',
                'fix'      => $sent ? "Check your inbox and spam folder ($display_to)." : 'Contact your hosting provider.'
            ];
        }

        return $report;
    }

    /**
     * AJAX Handler for Email Diagnostic
     */
    function handle_email_diagnostic_ajax() {
        check_ajax_referer( 'email_diag_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_pages' ) ) {
            wp_send_json_error( 'Unauthorized access.' );
        }

        $from_email = isset( $_POST['from_email'] ) ? sanitize_email( wp_unslash( $_POST['from_email'] ) ) : '';
        $raw_to     = isset( $_POST['to_email'] ) ? sanitize_text_field( wp_unslash( $_POST['to_email'] ) ) : '';

        // Support comma-separated destination emails
        $valid_recipients = [];
        foreach ( explode( ',', $raw_to ) as $candidate ) {
            $clean_email = sanitize_email( trim( $candidate ) );
            if ( is_email( $clean_email ) ) {
                $valid_recipients[] = $clean_email;
            }
        }

        if ( empty( $valid_recipients ) ) {
            wp_send_json_error( 'Invalid destination email address.' );
        }

        $results = $this->diagnose_email_health( $from_email, $valid_recipients );

        ob_start();
        $this->render_email_diagnostic_report( $results );
        $html_output = ob_get_clean();

        update_option( 'cfte_onboarding_email_tested', '1' );
        wp_send_json_success( [ 'html' => $html_output ] );
    }
    
    
    /**
     * Renders the diagnostic report in a WordPress-friendly HTML format.
     * * @param array $diagnostics The array returned from diagnose_email_health()
     */
    protected function render_email_diagnostic_report( $diagnostics ) {
        ?>
        <div class="wrap">
            <h2>Email Deliverability Diagnostic</h2>
            <p class="description">This tool checks if your server is properly configured to ensure contact form emails reach your inbox.</p>
            
            <table class="wp-list-table widefat fixed striped posts cfte-diag-table">
                <thead>
                    <tr>
                        <th class="cfte-diag-col-test">&nbsp;&nbsp;Test</th>
                        <th class="cfte-diag-col-status">&nbsp;&nbsp;Status</th>
                        <th>&nbsp;&nbsp;Details & Recommendations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $diagnostics as $key => $data ) : 
                        // Determine styling based on severity/status
                        $status_class = ($data['status'] === 'PASS') ? 'cfte-diag-status--pass' : (($data['severity'] === 'critical') ? 'cfte-diag-status--critical' : 'cfte-diag-status--warn');
                        $icon = ($data['status'] === 'PASS') ? 'dashicons-yes' : (($data['severity'] === 'critical') ? 'dashicons-dismiss' : 'dashicons-warning');
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html( $data['title'] ); ?></strong>
                            </td>
                            <td>
                                <span class="cfte-diag-status <?php echo esc_attr( $status_class ); ?>">
                                    <span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
                                    <?php echo esc_html( $data['status'] ); ?>
                                </span>
                            </td>
                            <td>
                                <p class="cfte-diag-msg"><?php echo esc_html( $data['message'] ); ?></p>
                                <?php if ( ! empty( $data['fix'] ) ) : ?>
                                    <div class="cfte-diag-fix">
                                        <strong><span class="dashicons dashicons-lightbulb"></span> Next Step:</strong> 
                                        <?php echo esc_html( $data['fix'] ); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    

    /**
     * Render AI & External Channel Bridges Diagnostic Report in the shared diagnostic table layout.
     *
     * @param array $diagnostics Structured diagnostic checks returned by CP_ContactFormToEmail_AI_Engine::run_diagnostics().
     */
    public function render_ai_diagnostic_report( $diagnostics ) {
        ?>
        <div class="cfte-diag-report-wrap">
            <h4 style="margin:0 0 6px;font-size:15px;font-weight:700;color:var(--cfte-text);"><?php esc_html_e( 'AI & External Integrations Diagnostic Report', 'contact-form-to-email' ); ?></h4>
            <p class="description" style="margin:0 0 12px;"><?php esc_html_e( 'Live status of WordPress 7.0+ AI Connectors, configured fallback models, keyless reply service, and active channel bridges.', 'contact-form-to-email' ); ?></p>

            <table class="wp-list-table widefat fixed striped posts cfte-diag-table">
                <thead>
                    <tr>
                        <th class="cfte-diag-col-test">&nbsp;&nbsp;<?php esc_html_e( 'Check', 'contact-form-to-email' ); ?></th>
                        <th class="cfte-diag-col-status">&nbsp;&nbsp;<?php esc_html_e( 'Status', 'contact-form-to-email' ); ?></th>
                        <th>&nbsp;&nbsp;<?php esc_html_e( 'Details & Recommendations', 'contact-form-to-email' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $diagnostics as $key => $data ) :
                        $st  = isset( $data['status'] ) ? strtoupper( (string) $data['status'] ) : 'INFO';
                        $sev = isset( $data['severity'] ) ? strtolower( (string) $data['severity'] ) : 'low';
                        if ( $st === 'PASS' ) {
                            $status_class = 'cfte-diag-status--pass';
                            $icon         = 'dashicons-yes';
                        } elseif ( $st === 'INFO' ) {
                            $status_class = 'cfte-diag-status--info';
                            $icon         = 'dashicons-info';
                        } elseif ( $sev === 'critical' || $st === 'FAIL' ) {
                            $status_class = 'cfte-diag-status--critical';
                            $icon         = 'dashicons-dismiss';
                        } else {
                            $status_class = 'cfte-diag-status--warn';
                            $icon         = 'dashicons-warning';
                        }
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html( isset( $data['title'] ) ? $data['title'] : $key ); ?></strong>
                            </td>
                            <td>
                                <span class="cfte-diag-status <?php echo esc_attr( $status_class ); ?>">
                                    <span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
                                    <?php echo esc_html( $st ); ?>
                                </span>
                            </td>
                            <td>
                                <p class="cfte-diag-msg"><?php echo esc_html( isset( $data['message'] ) ? $data['message'] : '' ); ?></p>
                                <?php if ( ! empty( $data['fix'] ) ) : ?>
                                    <div class="cfte-diag-fix">
                                        <strong><span class="dashicons dashicons-lightbulb"></span> <?php esc_html_e( 'Next Step:', 'contact-form-to-email' ); ?></strong>
                                        <?php echo esc_html( $data['fix'] ); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }


    /**
     * AJAX Handler: Persist AI Reply Assistant Opt-In State (Off / On)
     */
    function handle_toggle_ai_reply_ajax() {
        check_ajax_referer('cfte_reply_nonce', 'nonce');

        if (!current_user_can('edit_pages')) {
            wp_send_json_error('Unauthorized access.');
        }

        $enabled = (isset($_POST['enabled']) && intval($_POST['enabled']) === 1) ? '1' : '0';
        update_option('cfte_ai_reply_enabled', $enabled);

        wp_send_json_success(array('enabled' => ($enabled === '1')));
    }


    /**
     * AJAX Handler: Persist preferred AI Reply Assistant Engine ('wp_ai' or 'pollinations')
     */
    function handle_set_ai_reply_engine_ajax() {
        check_ajax_referer( 'cfte_reply_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_pages' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'contact-form-to-email' ) );
        }

        $engine = isset( $_POST['ai_engine'] ) ? sanitize_key( wp_unslash( $_POST['ai_engine'] ) ) : 'pollinations';
        if ( ! in_array( $engine, array( 'wp_ai', 'pollinations' ), true ) ) {
            $engine = 'pollinations';
        }

        if ( $engine === 'wp_ai' && ( ! class_exists( 'CP_ContactFormToEmail_AI_Engine' ) || ! CP_ContactFormToEmail_AI_Engine::is_text_generation_supported() ) ) {
            wp_send_json_error( __( 'No configured WordPress 7.0+ AI Connector is currently ready for text generation.', 'contact-form-to-email' ) );
        }

        if ( class_exists( 'CP_ContactFormToEmail_AI_Engine' ) ) {
            $engine = CP_ContactFormToEmail_AI_Engine::set_reply_engine( $engine );
        }

        wp_send_json_success( array( 'ai_engine' => $engine ) );
    }


    /**
     * AJAX Handler: Generate Reply with configured AI Engine (WordPress 7.0+ AI Client or Pollinations.ai)
     */
    function handle_generate_ai_reply_ajax() {
        check_ajax_referer('cfte_reply_nonce', 'nonce');

        if (!current_user_can('edit_pages')) {
            wp_send_json_error('Unauthorized access.');
        }

        if (get_option('cfte_ai_reply_enabled', '0') !== '1') {
            wp_send_json_error('AI Reply Assistant is disabled. Please turn it on first.');
        }

        $original_message = isset($_POST['original_message']) ? sanitize_textarea_field(wp_unslash($_POST['original_message'])) : '';
        $instructions     = isset($_POST['instructions']) && trim($_POST['instructions']) !== ''
            ? sanitize_text_field(wp_unslash($_POST['instructions']))
            : 'Write a polite, helpful, and professional reply.';
        $engine_override  = isset($_POST['ai_engine']) ? sanitize_key(wp_unslash($_POST['ai_engine'])) : '';

        if (empty($original_message)) {
            wp_send_json_error('Original message is empty.');
        }

        if ( is_object( $this->ai_engine ) && method_exists( $this->ai_engine, 'generate_admin_reply' ) ) {
            $result = $this->ai_engine->generate_admin_reply( $original_message, $instructions, $engine_override );
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( $result->get_error_message() );
            }
            wp_send_json_success( $result );
        }

        // Legacy fallback if AI engine class is unavailable
        $site_name = get_bloginfo('name');
        $system_prompt = "You are a helpful customer support assistant for '{$site_name}'. "
                       . "Draft a direct email reply to the customer's submission below. "
                       . "Follow the same language used by the customer unless instructed otherwise. "
                       . "Output ONLY the email body text without a 'Subject:' line.";

        $user_prompt = "Customer Submission:\n{$original_message}\n\nAdmin Instructions for Reply:\n{$instructions}";

        $url = 'https://text.pollinations.ai/' . rawurlencode($system_prompt . "\n\n" . $user_prompt);

        $response = wp_remote_get($url, array(
            'timeout' => 30,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . get_site_url(),
            ),
        ));

        if (is_wp_error($response)) {
            wp_send_json_error('Error connecting to AI service: ' . $response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body        = wp_remote_retrieve_body($response);

        if ($status_code !== 200 || empty(trim($body))) {
            wp_send_json_error('AI service is temporarily busy (HTTP ' . $status_code . '). Please try again.');
        }

        wp_send_json_success(array(
            'reply'         => trim($body),
            'engine'        => 'pollinations',
            'provider_name' => 'Pollinations.ai',
            'model_id'      => 'text.pollinations.ai',
            'used_fallback' => false,
            'slot_label'    => 'Free Keyless',
        ));
    }
    

    /**
     * Send a direct plain-text email reply to a submission and log it in cftemail_messages.
     * Shared by the Messages AJAX reply handler and the WordPress Abilities API.
     *
     * @param int    $message_id Submission ID (optional, 0 to skip DB logging).
     * @param string $to_email   Recipient email address.
     * @param string $subject    Email subject line.
     * @param string $reply_body Plain-text reply body.
     * @return true|WP_Error
     */
    public function send_message_reply( $message_id, $to_email, $subject, $reply_body ) {
        global $wpdb;

        $message_id = intval( $message_id );
        $to_email   = sanitize_email( trim( (string) $to_email ) );
        $subject    = sanitize_text_field( (string) $subject );
        $reply_body = sanitize_textarea_field( (string) $reply_body );

        if ( ! is_email( $to_email ) ) {
            return new WP_Error( 'cfte_invalid_email', __( 'Invalid recipient email address.', 'contact-form-to-email' ), array( 'status' => 400 ) );
        }
        if ( empty( $subject ) || empty( $reply_body ) ) {
            return new WP_Error( 'cfte_empty_reply', __( 'Subject and message body are required.', 'contact-form-to-email' ), array( 'status' => 400 ) );
        }

        // Retrieve the form's configured 'From' email if available
        $from_email = get_option( 'admin_email' );
        $msg_row    = null;
        if ( $message_id > 0 ) {
            $msg_row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}{$this->table_messages} WHERE id = %d",
                    $message_id
                )
            );
            if ( $msg_row && $msg_row->formid ) {
                $this->item      = intval( $msg_row->formid );
                $configured_from = trim( (string) $this->get_option( 'fp_from_email', '' ) );
                if ( is_email( $configured_from ) ) {
                    $from_email = $configured_from;
                }
            }
        }

        $site_name = get_bloginfo( 'name' );
        $headers   = array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: "' . $site_name . '" <' . $from_email . '>',
        );

        $sent = wp_mail( $to_email, $subject, $reply_body, $headers );
        if ( ! $sent ) {
            return new WP_Error( 'cfte_mail_failed', __( 'wp_mail() failed to send the email. Please check your SMTP settings.', 'contact-form-to-email' ), array( 'status' => 500 ) );
        }

        // Append reply log to the message record so it is visible in the Messages list
        if ( ! empty( $msg_row ) ) {
            $updated_data = $msg_row->data . "\n--- Replied on " . current_time( 'Y-m-d H:i' ) . " ---\n" . $reply_body . "\n";
            $wpdb->update(
                $wpdb->prefix . $this->table_messages,
                array( 'data' => $updated_data ),
                array( 'id' => $message_id ),
                array( '%s' ),
                array( '%d' )
            );
        }

        /**
         * Fires after an administrator reply email has been sent to a contact form submission.
         *
         * @param int         $message_id Submission ID.
         * @param string      $to_email   Recipient email address.
         * @param string      $subject    Email subject line.
         * @param string      $reply_body Plain-text reply body.
         * @param object|null $msg_row    Original database row from cftemail_messages.
         */
        do_action( 'cfte_after_reply_sent', $message_id, $to_email, $subject, $reply_body, $msg_row );

        return true;
    }


    /**
     * AJAX Handler: Send Email Reply & Log it in the Database
     */
    function handle_send_reply_ajax() {
        check_ajax_referer('cfte_reply_nonce', 'nonce');

        if (!current_user_can('edit_pages')) {
            wp_send_json_error('Unauthorized access.');
        }

        $message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;
        $to_email   = isset($_POST['to_email']) ? sanitize_email(wp_unslash($_POST['to_email'])) : '';
        $subject    = isset($_POST['subject']) ? sanitize_text_field(wp_unslash($_POST['subject'])) : '';
        $reply_body = isset($_POST['reply_body']) ? sanitize_textarea_field(wp_unslash($_POST['reply_body'])) : '';

        $result = $this->send_message_reply( $message_id, $to_email, $subject, $reply_body );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        wp_send_json_success('Reply sent successfully!');
    }


    /**
     * Public AJAX Handler: Return a fresh form submission nonce for cached pages
     */
    function handle_get_nonce_ajax() {
        nocache_headers();
        $form_id    = isset( $_REQUEST['form_id'] ) ? intval( $_REQUEST['form_id'] ) : 0;
        $chat_nonce = class_exists( 'CP_ContactFormToEmail_AI_Chat' )
            ? CP_ContactFormToEmail_AI_Chat::create_chat_token( $form_id )
            : wp_create_nonce( 'cfte_ai_chat_public' );

        wp_send_json_success(array(
            'nonce'      => wp_create_nonce('cfte_actions_emailform'),
            'chat_nonce' => $chat_nonce,
        ));
    }


    /**
     * AJAX Handler: Dismiss the 3-step Quickstart Checklist on the Forms Dashboard
     */
    function handle_dismiss_quickstart_ajax() {
        check_ajax_referer( 'cfte_quickstart_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_pages' ) ) {
            wp_send_json_error( 'Unauthorized access.' );
        }

        update_option( 'cfte_quickstart_dismissed', '1' );
        wp_send_json_success( array( 'dismissed' => true ) );
    }

} // end class

