<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( !defined('CP_CFEMAIL_AUTH_INCLUDE') ) { echo 'Direct access not allowed.'; exit; } 
 
if ( !is_admin() ) 
{
    echo 'Direct access not allowed.';
    exit;
}

if ( ! current_user_can( 'edit_pages' ) ) {
    wp_die( __('You do not have sufficient permissions to access this page.', 'contact-form-to-email') );
}

global $wpdb;
$message = "";
if (isset($_GET['a']) && $_GET['a'] == '1')
{
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }    
    
    $default_from = strtolower(get_the_author_meta('user_email', get_current_user_id()));
    $domain = str_replace('www.','', strtolower($_SERVER["HTTP_HOST"]));                                  
    while (substr_count($domain,".") > 1)
        $domain = substr($domain, strpos($domain, ".")+1);                
    $pos = strpos($default_from, $domain);
    if (substr_count($domain,".") == 1 && $pos === false)
        define('CP_CFEMAIL_DEFAULT_fp_from_email', 'admin@'.$domain );
    else    
        define('CP_CFEMAIL_DEFAULT_fp_from_email', $default_from );
    

    define('CP_CFEMAIL_DEFAULT_fp_destination_emails', get_the_author_meta('user_email', get_current_user_id()));
    
    $this->add_field_verify($wpdb->prefix.$this->table_items, "cv_enable_captchaintelligent", "VARCHAR(10)");
    
    $wpdb->insert( $wpdb->prefix.$this->table_items, array( 
                                      'form_name' => stripcslashes(sanitize_text_field($_GET["name"])),

                                      'form_structure' => CP_CFEMAIL_DEFAULT_form_structure,

                                      'fp_from_email' => $this->get_option('fp_from_email', CP_CFEMAIL_DEFAULT_fp_from_email),
                                      'fp_destination_emails' => $this->get_option('fp_destination_emails', CP_CFEMAIL_DEFAULT_fp_destination_emails),
                                      'fp_subject' => $this->get_option('fp_subject', CP_CFEMAIL_DEFAULT_fp_subject),
                                      'fp_inc_additional_info' => $this->get_option('fp_inc_additional_info', CP_CFEMAIL_DEFAULT_fp_inc_additional_info),
                                      'fp_return_page' => $this->get_option('fp_return_page', CP_CFEMAIL_DEFAULT_fp_return_page),
                                      'fp_message' => $this->get_option('fp_message', CP_CFEMAIL_DEFAULT_fp_message),
                                      'fp_emailformat' => $this->get_option('fp_emailformat', CP_CFEMAIL_DEFAULT_email_format),

                                      'cu_enable_copy_to_user' => $this->get_option('cu_enable_copy_to_user', CP_CFEMAIL_DEFAULT_cu_enable_copy_to_user),
                                      'cu_user_email_field' => $this->get_option('cu_user_email_field', CP_CFEMAIL_DEFAULT_cu_user_email_field),
                                      'cu_subject' => $this->get_option('cu_subject', CP_CFEMAIL_DEFAULT_cu_subject),
                                      'cu_message' => $this->get_option('cu_message', CP_CFEMAIL_DEFAULT_cu_message),
                                      'cu_emailformat' => $this->get_option('cu_emailformat', CP_CFEMAIL_DEFAULT_email_format),

                                      'vs_use_validation' => $this->get_option('vs_use_validation', CP_CFEMAIL_DEFAULT_vs_use_validation),
                                      'vs_text_is_required' => $this->get_option('vs_text_is_required', CP_CFEMAIL_DEFAULT_vs_text_is_required),
                                      'vs_text_is_email' => $this->get_option('vs_text_is_email', CP_CFEMAIL_DEFAULT_vs_text_is_email),
                                      'vs_text_datemmddyyyy' => $this->get_option('vs_text_datemmddyyyy', CP_CFEMAIL_DEFAULT_vs_text_datemmddyyyy),
                                      'vs_text_dateddmmyyyy' => $this->get_option('vs_text_dateddmmyyyy', CP_CFEMAIL_DEFAULT_vs_text_dateddmmyyyy),
                                      'vs_text_number' => $this->get_option('vs_text_number', CP_CFEMAIL_DEFAULT_vs_text_number),
                                      'vs_text_digits' => $this->get_option('vs_text_digits', CP_CFEMAIL_DEFAULT_vs_text_digits),
                                      'vs_text_max' => $this->get_option('vs_text_max', CP_CFEMAIL_DEFAULT_vs_text_max),
                                      'vs_text_min' => $this->get_option('vs_text_min', CP_CFEMAIL_DEFAULT_vs_text_min),                                       

                                      'cv_enable_captcha' => $this->get_option('cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha),
                                      'cv_enable_captchaintelligent' => $this->get_option('cv_enable_captchaintelligent', CP_CFEMAIL_DEFAULT_cv_enable_captchainvisible),
                                      'cv_width' => $this->get_option('cv_width', CP_CFEMAIL_DEFAULT_cv_width),
                                      'cv_height' => $this->get_option('cv_height', CP_CFEMAIL_DEFAULT_cv_height),
                                      'cv_chars' => $this->get_option('cv_chars', CP_CFEMAIL_DEFAULT_cv_chars),
                                      'cv_font' => $this->get_option('cv_font', CP_CFEMAIL_DEFAULT_cv_font),
                                      'cv_min_font_size' => $this->get_option('cv_min_font_size', CP_CFEMAIL_DEFAULT_cv_min_font_size),
                                      'cv_max_font_size' => $this->get_option('cv_max_font_size', CP_CFEMAIL_DEFAULT_cv_max_font_size),
                                      'cv_noise' => $this->get_option('cv_noise', CP_CFEMAIL_DEFAULT_cv_noise),
                                      'cv_noise_length' => $this->get_option('cv_noise_length', CP_CFEMAIL_DEFAULT_cv_noise_length),
                                      'cv_background' => $this->get_option('cv_background', CP_CFEMAIL_DEFAULT_cv_background),
                                      'cv_border' => $this->get_option('cv_border', CP_CFEMAIL_DEFAULT_cv_border),
                                      'cv_text_enter_valid_captcha' => $this->get_option('cv_text_enter_valid_captcha', CP_CFEMAIL_DEFAULT_cv_text_enter_valid_captcha)
                                     )
                      );   
    
    $message = __("Item added", "contact-form-to-email");
} 
else if (isset($_GET['u']) && $_GET['u'] != '')
{    
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }       
    $wpdb->query( $wpdb->prepare( 'UPDATE `'.$wpdb->prefix.$this->table_items.'` SET form_name=%s WHERE id=%d', sanitize_text_field($_GET["name"]), intval($_GET['u']) ) );
    $message = __("Item updated", "contact-form-to-email");        
}
else if (isset($_GET['d']) && $_GET['d'] != '')
{    
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }   
    $wpdb->query( $wpdb->prepare( 'DELETE FROM `'.$wpdb->prefix.$this->table_items.'` WHERE id=%d', intval($_GET['d']) ) );
    $message = __("Item deleted", "contact-form-to-email");
} 
else if (isset($_GET['c']) && $_GET['c'] != '')
{    
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }       
    $myrows = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->table_items." WHERE id=%d", intval($_GET['c']) ), ARRAY_A);    
    if (!empty($myrows)) {
        unset($myrows["id"]);
        $myrows["form_name"] = 'Cloned: '.$myrows["form_name"];
        $wpdb->insert( $wpdb->prefix.$this->table_items, $myrows);
        $message = __("Item duplicated/cloned", "contact-form-to-email");
    }
}
else if (isset($_GET['ac']) && $_GET['ac'] == 'st')
{   
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }       
    update_option( 'CP_CFTE_LOAD_SCRIPTS', ($_GET["scr"]=="1"?"0":"1") );   
    if ($_GET["chs"] != '')
    {
        $target_charset = str_replace('`','``',sanitize_text_field($_GET["chs"]));
        $tables = array( $wpdb->prefix.$this->table_messages, $wpdb->prefix.$this->table_items );                
        foreach ($tables as $tab)
        {  
            $myrows = $wpdb->get_results( "DESCRIBE {$tab}" );                                                                                 
            foreach ($myrows as $item)
            {
                $name = $item->Field;
                $type = $item->Type;
                if (preg_match("/^varchar\((\d+)\)$/i", $type, $mat) || !strcasecmp($type, "CHAR") || !strcasecmp($type, "TEXT") || !strcasecmp($type, "MEDIUMTEXT"))
                {
                    $wpdb->query("ALTER TABLE {$tab} CHANGE {$name} {$name} {$type} COLLATE `{$target_charset}`");	            
                }
            }
        }
    }
    $message = __("Troubleshoot settings updated", "contact-form-to-email");
} 
else if (isset($_POST["cp_cfte_rep_enable"]))
{
    $verify_nonce = wp_verify_nonce( $_POST['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }    
    update_option( 'cp_cfte_rep_enable', sanitize_text_field($_POST["cp_cfte_rep_enable"]));
    update_option( 'cp_cfte_rep_days', sanitize_text_field($_POST["cp_cfte_rep_days"]));
    update_option( 'cp_cfte_rep_hour', sanitize_text_field($_POST["cp_cfte_rep_hour"]));
    update_option( 'cp_cfte_rep_emails', sanitize_text_field($_POST["cp_cfte_rep_emails"]));
    update_option( 'cp_cfte_fp_from_email', sanitize_text_field($_POST["cp_cfte_fp_from_email"]));
    update_option( 'cp_cfte_rep_subject', sanitize_text_field($_POST["cp_cfte_rep_subject"]));
    update_option( 'cp_cfte_rep_emailformat', sanitize_text_field($_POST["cp_cfte_rep_emailformat"]));
    update_option( 'cp_cfte_rep_message', sanitize_text_field($_POST["cp_cfte_rep_message"]));
    $message = __("Report settings updated", "contact-form-to-email");
}

if (isset($_GET["confirm"]))
    $message = __('Settings updated', 'contact-form-to-email');

$nonce  = wp_create_nonce( 'cfte_update_actions_plist' );
$myrows = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix.$this->table_items );
?>

<style type="text/css">
    :root {
        --cfte-primary: #4f46e5;
        --cfte-primary-hover: #4338ca;
        --cfte-primary-light: #eef2ff;
        --cfte-success: #10b981;
        --cfte-success-bg: #ecfdf5;
        --cfte-warning: #f59e0b;
        --cfte-warning-bg: #fffbeb;
        --cfte-danger: #ef4444;
        --cfte-danger-bg: #fef2f2;
        --cfte-surface: #ffffff;
        --cfte-bg: #f8fafc;
        --cfte-border: #e2e8f0;
        --cfte-text: #0f172a;
        --cfte-text-muted: #64748b;
        --cfte-radius: 12px;
        --cfte-radius-sm: 8px;
        --cfte-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.06), 0 1px 2px -1px rgba(15, 23, 42, 0.06);
    }

    .cfte-admin-wrap {
        max-width: 1320px;
        margin: 20px auto 40px;
        padding-right: 20px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
        color: var(--cfte-text);
        box-sizing: border-box;
    }
    .cfte-admin-wrap *, .cfte-admin-wrap *::before, .cfte-admin-wrap *::after {
        box-sizing: border-box;
    }

    /* Toast Notification */
    .cfte-toast {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--cfte-success-bg);
        border: 1px solid #a7f3d0;
        color: #065f46;
        padding: 14px 20px;
        border-radius: var(--cfte-radius-sm);
        margin-bottom: 20px;
        font-weight: 500;
        box-shadow: var(--cfte-shadow);
        animation: cfteSlideDown 0.25s ease-out;
    }
    @keyframes cfteSlideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Top Header Card */
    .cfte-header {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        padding: 22px 26px;
        margin-bottom: 24px;
        box-shadow: var(--cfte-shadow);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .cfte-title-group h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0;
        line-height: 1.3;
    }
    .cfte-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--cfte-primary-light);
        color: var(--cfte-primary);
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid #c7d2fe;
    }
    .cfte-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--cfte-text-muted);
    }
    .cfte-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Buttons */
    .cfte-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: var(--cfte-radius-sm);
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        border: 1px solid transparent;
        line-height: 1.2;
        white-space: nowrap;
    }
    .cfte-btn-secondary {
        background: #ffffff;
        border-color: var(--cfte-border);
        color: var(--cfte-text);
    }
    .cfte-btn-secondary:hover {
        background: var(--cfte-bg);
        border-color: #cbd5e1;
        color: var(--cfte-primary);
    }
    .cfte-btn-primary {
        background: var(--cfte-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(79, 70, 229, 0.25);
    }
    .cfte-btn-primary:hover {
        background: var(--cfte-primary-hover);
        color: #ffffff;
        transform: translateY(-1px);
    }
    .cfte-btn-soft {
        background: var(--cfte-primary-light);
        color: var(--cfte-primary);
        border-color: #c7d2fe;
    }
    .cfte-btn-soft:hover {
        background: var(--cfte-primary);
        color: #ffffff;
        border-color: var(--cfte-primary);
    }
    .cfte-btn-danger {
        background: var(--cfte-danger-bg);
        color: #dc2626;
        border-color: #fecaca;
    }
    .cfte-btn-danger:hover {
        background: var(--cfte-danger);
        color: #ffffff;
        border-color: var(--cfte-danger);
    }

    /* Cards */
    .cfte-card,
    .cfte-admin-wrap .postbox {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        box-shadow: var(--cfte-shadow);
        margin-bottom: 24px;
        overflow: hidden;
    }
    .cfte-card-header,
    .cfte-admin-wrap .postbox > .hndle {
        padding: 16px 24px;
        border-bottom: 1px solid var(--cfte-border);
        background: #fcfcfd;
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        cursor: default;
    }
    .cfte-card-desc {
        margin: 3px 0 0;
        font-size: 13px;
        color: var(--cfte-text-muted);
        font-weight: 400;
    }
    .cfte-card-body,
    .cfte-admin-wrap .postbox > .inside {
        padding: 24px;
        margin: 0;
    }

    /* Form Controls */
    .cfte-admin-wrap input[type="text"],
    .cfte-admin-wrap input[type="email"],
    .cfte-admin-wrap input[type="number"],
    .cfte-admin-wrap select,
    .cfte-admin-wrap textarea {
        width: 100%;
        max-width: 100%;
        padding: 8px 12px;
        font-size: 13.5px;
        line-height: 1.4;
        color: var(--cfte-text);
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-shadow: none;
        min-height: 38px;
    }
    .cfte-admin-wrap input[type="text"]:focus,
    .cfte-admin-wrap input[type="email"]:focus,
    .cfte-admin-wrap input[type="number"]:focus,
    .cfte-admin-wrap select:focus,
    .cfte-admin-wrap textarea:focus {
        border-color: var(--cfte-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        outline: none;
    }

    /* Table */
    .cfte-table-wrap {
        overflow-x: auto;
    }
    .cfte-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .cfte-table th {
        background: var(--cfte-bg);
        color: var(--cfte-text-muted);
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 13px 16px;
        border-bottom: 1px solid var(--cfte-border);
    }
    .cfte-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 13.5px;
    }
    .cfte-table tr:last-child td {
        border-bottom: none;
    }
    .cfte-table tbody tr:hover td {
        background: #fafbff;
    }
    .cfte-id-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 28px;
        padding: 0 8px;
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: 6px;
        font-weight: 700;
        font-size: 12.5px;
        color: var(--cfte-text-muted);
    }

    /* Shortcode Pill */
    .cfte-shortcode-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--cfte-bg);
        border: 1px dashed #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        padding: 5px 10px;
        font-family: monospace;
        font-size: 12px;
        white-space: nowrap;
    }
    .cfte-mini-btn {
        background: #ffffff;
        border: 1px solid var(--cfte-border);
        border-radius: 6px;
        padding: 3px 8px;
        font-size: 11px;
        font-weight: 600;
        color: var(--cfte-primary);
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .cfte-mini-btn:hover {
        background: var(--cfte-primary);
        color: #ffffff;
        border-color: var(--cfte-primary);
    }

    .cfte-actions-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    /* Grids & Fields */
    .cfte-grid-2 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 24px;
    }
    .cfte-grid-3 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }
    .cfte-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 16px;
    }
    .cfte-field:last-child {
        margin-bottom: 0;
    }
    .cfte-field label {
        font-size: 13px;
        font-weight: 600;
        color: var(--cfte-text);
    }
    .cfte-help {
        font-size: 12px;
        color: var(--cfte-text-muted);
        line-height: 1.45;
    }
    .cfte-inline-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Alert Callout */
    .cfte-alert-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        padding: 12px 16px;
        border-radius: var(--cfte-radius-sm);
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 20px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    /* Add-ons Showcase Grid */
    .cfte-addon-cat-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--cfte-primary);
        margin: 22px 0 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--cfte-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cfte-addon-cat-title:first-of-type {
        margin-top: 0;
    }
    .cfte-addons-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 12px;
    }
    .cfte-addon-item {
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        padding: 12px 14px;
        background: var(--cfte-bg);
        transition: all 0.15s ease;
        cursor: pointer;
        position: relative;
    }
    .cfte-addon-item:hover {
        border-color: #a5b4fc;
        background: var(--cfte-primary-light);
        transform: translateY(-1px);
    }
    .cfte-addon-item label {
        font-weight: 600;
        font-size: 13px;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 4px;
        cursor: pointer;
    }
    .cfte-addon-desc {
        margin: 0 0 0 24px;
        font-size: 12px;
        color: var(--cfte-text-muted);
        line-height: 1.4;
    }
    .cfte-pro-pill {
        margin-left: auto;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        background: #e0e7ff;
        color: var(--cfte-primary);
        padding: 2px 6px;
        border-radius: 4px;
    }
</style>

<script type="text/javascript">
function cp_addItem()
{
    var calname = document.getElementById("cp_itemname").value;
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&a=1&r='+Math.random()+'&name='+encodeURIComponent(calname);       
}

function cp_updateItem(id, btn)
{
    var calname = document.getElementById("calname_"+id).value;    
    var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&u='+id+'&r='+Math.random()+'&name='+encodeURIComponent(calname);
    if (typeof jQuery !== 'undefined' && btn) {
        var $btn = jQuery(btn);
        $btn.prop('disabled', true);
        jQuery.get(url, function() {
            $btn.prop('disabled', false);
            var check = jQuery('<span style="color:#10b981; margin-left:4px; font-weight:bold;">&#10003;</span>');
            $btn.after(check);
            setTimeout(function() { check.fadeOut(400, function() { jQuery(this).remove(); }); }, 1800);
        });
    } else {
        document.location = url;
    }
}

function cp_cloneItem(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&c='+id+'&r='+Math.random();  
} 

function cp_manageSettings(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&r='+Math.random();
}

function cp_publish(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&pwizard=1&cal='+id+'&r='+Math.random();
} 

function cp_addbk(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&addbk=1&cal='+id+'&r='+Math.random();
}  
 
function cp_viewMessages(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&list=1&r='+Math.random();
} 

function cp_viewReport(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal='+id+'&report=1&r='+Math.random();
} 

function cp_deleteItem(id, btn)
{
    if (confirm('<?php echo esc_js(__('Are you sure that you want to delete this item?', 'contact-form-to-email')); ?>'))
    {        
        var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&d='+id+'&r='+Math.random();
        if (typeof jQuery !== 'undefined' && btn) {
            var $tr = jQuery(btn).closest('tr');
            $tr.css('opacity', '0.4');
            jQuery.get(url, function() {
                $tr.fadeOut(350, function() { jQuery(this).remove(); });
            });
        } else {
            document.location = url;
        }
    }
}

function cp_updateConfig()
{
    if (confirm('<?php echo esc_js(__('Are you sure that you want to update these settings?', 'contact-form-to-email')); ?>'))
    {        
        var scr = document.getElementById("ccscriptload").value;    
        var chs = document.getElementById("cccharsets").value;    
        document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&ac=st&scr='+scr+'&chs='+chs+'&r='+Math.random();
    }    
}

function cp_editArea(id)
{       
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&edit=1&cal=1&item='+id+'&r='+Math.random();
}

function cfte_copy_shortcode(text, btn)
{
    function showFeedback() {
        var orig = btn.getAttribute('data-orig') || btn.textContent;
        btn.setAttribute('data-orig', orig);
        btn.textContent = '✓ Copied';
        setTimeout(function() { btn.textContent = orig; }, 1600);
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(showFeedback);
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); showFeedback(); } catch (e) {}
        document.body.removeChild(ta);
    }
}
</script>

<div class="wrap cfte-admin-wrap">

    <?php if ($message && !isset($_GET['u']) && !isset($_GET['d'])) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>✅ <strong><?php echo esc_html($message); ?></strong></span>
        <button type="button" class="cfte-mini-btn" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-title-group">
            <h1>
                ✉️ <?php echo esc_html($this->plugin_name); ?>
                <span class="cfte-badge"><?php echo count($myrows); ?> <?php echo (count($myrows) === 1 ? __('Form', 'contact-form-to-email') : __('Forms', 'contact-form-to-email')); ?></span>
            </h1>
            <p class="cfte-subtitle"><?php esc_html_e('Manage your contact forms, email notifications, submissions, analytics reports, and integrations.', 'contact-form-to-email'); ?></p>
        </div>

        <div class="cfte-header-actions">
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=0&list=1" class="cfte-btn cfte-btn-secondary">
                📥 <?php esc_html_e('All Submissions', 'contact-form-to-email'); ?>
            </a>
            <a href="<?php echo esc_url($this->plugin_URL); ?>" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-secondary">
                📖 <?php esc_html_e('Help & Docs', 'contact-form-to-email'); ?>
            </a>
            <a href="https://wordpress.org/support/plugin/contact-form-to-email#new-post" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-secondary">
                💬 <?php esc_html_e('Support', 'contact-form-to-email'); ?>
            </a>
            <a href="https://form2email.dwbooster.com/download" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-primary">
                ⚡ <?php esc_html_e('Upgrade to Pro', 'contact-form-to-email'); ?>
            </a>
        </div>
    </div>

    <div id="normal-sortables" class="meta-box-sortables">

        <!-- Form List / Items List -->
        <div id="metabox_form_list" class="cfte-card">
            <div class="cfte-card-header">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;">🗂️ <?php esc_html_e('Form List / Items List', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Configure form fields & email settings, view submitted messages, check conversion stats, or copy shortcodes.', 'contact-form-to-email'); ?></p>
                </div>
            </div>
            <div class="cfte-table-wrap">
                <table class="cfte-table ahb-calendars-list">  
                    <thead>
                        <tr>
                            <th style="width:65px;"><?php esc_html_e('ID', 'contact-form-to-email'); ?></th>
                            <th style="min-width:220px;"><?php esc_html_e('Form Name', 'contact-form-to-email'); ?></th>
                            <th><?php esc_html_e('Options & Actions', 'contact-form-to-email'); ?></th>
                            <th style="width:280px;"><?php esc_html_e('Shortcode for Pages & Posts', 'contact-form-to-email'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php  
                    foreach ($myrows as $item) {
                        $shortcode_str = '['.$this->shorttag.' id="'.intval($item->id).'"]';
                    ?>
                        <tr> 
                            <td>
                                <span class="cfte-id-pill">#<?php echo intval($item->id); ?></span>
                            </td>
                            <td>
                                <input type="text" name="calname_<?php echo intval($item->id); ?>" id="calname_<?php echo intval($item->id); ?>" value="<?php echo esc_attr($item->form_name); ?>" />
                            </td>
                            <td>
                                <div class="cfte-actions-wrap">
                                    <input class="cfte-btn cfte-btn-secondary" type="button" name="calupdate_<?php echo intval($item->id); ?>" value="💾 <?php esc_attr_e('Rename', 'contact-form-to-email'); ?>" onclick="cp_updateItem(<?php echo intval($item->id); ?>, this);" /> 
                                    <input class="cfte-btn cfte-btn-primary" type="button" name="calmanage_<?php echo intval($item->id); ?>" value="⚙️ <?php esc_attr_e('Edit & Settings', 'contact-form-to-email'); ?>" onclick="cp_manageSettings(<?php echo intval($item->id); ?>);" /> 
                                    <?php if (current_user_can('manage_options')) { ?>
                                        <input class="cfte-btn cfte-btn-soft" type="button" name="calpublish_<?php echo intval($item->id); ?>" value="🚀 <?php esc_attr_e('Publish', 'contact-form-to-email'); ?>" onclick="cp_publish(<?php echo intval($item->id); ?>);" />                              
                                    <?php } ?>
                                    <input class="cfte-btn cfte-btn-soft" type="button" name="calmessages_<?php echo intval($item->id); ?>" value="📩 <?php esc_attr_e('Messages', 'contact-form-to-email'); ?>" onclick="cp_viewMessages(<?php echo intval($item->id); ?>);" />
                                    <input class="cfte-btn cfte-btn-secondary" type="button" name="caladdbk_<?php echo intval($item->id); ?>" value="➕ <?php esc_attr_e('Add Message', 'contact-form-to-email'); ?>" onclick="cp_addbk(<?php echo intval($item->id); ?>);" />                             
                                    <input class="cfte-btn cfte-btn-secondary" type="button" name="calreport_<?php echo intval($item->id); ?>" value="📊 <?php esc_attr_e('Stats', 'contact-form-to-email'); ?>" onclick="cp_viewReport(<?php echo intval($item->id); ?>);" />                            
                                    <input class="cfte-btn cfte-btn-secondary" type="button" name="calclone_<?php echo intval($item->id); ?>" value="📑 <?php esc_attr_e('Clone', 'contact-form-to-email'); ?>" onclick="cp_cloneItem(<?php echo intval($item->id); ?>);" />                             
                                    <input class="cfte-btn cfte-btn-danger" type="button" name="caldelete_<?php echo intval($item->id); ?>" value="🗑️ <?php esc_attr_e('Delete', 'contact-form-to-email'); ?>" onclick="cp_deleteItem(<?php echo intval($item->id); ?>, this);" />                             
                                </div>
                            </td>
                            <td>
                                <div class="cfte-shortcode-pill">
                                    <span><?php echo esc_html($shortcode_str); ?></span>
                                    <button type="button" class="cfte-mini-btn" onclick="cfte_copy_shortcode('<?php echo esc_js($shortcode_str); ?>', this);">
                                        <?php esc_html_e('Copy', 'contact-form-to-email'); ?>
                                    </button>
                                </div>
                            </td>          
                        </tr>
                    <?php } ?>   
                    </tbody>
                </table> 
            </div>    
        </div> 

        <!-- Grid: New Form + Customization Area -->
        <div class="cfte-grid-2">
            <!-- New Form -->
            <div class="cfte-card">
                <div class="cfte-card-header">
                    <div>
                        <h3 style="margin:0;font-size:16px;font-weight:700;">➕ <?php esc_html_e('Create New Form', 'contact-form-to-email'); ?></h3>
                        <p class="cfte-card-desc"><?php esc_html_e('Add a new contact form with independent fields and email routing.', 'contact-form-to-email'); ?></p>
                    </div>
                </div>
                <div class="cfte-card-body">
                    <form name="additem" onsubmit="cp_addItem(); return false;">
                        <div class="cfte-field">
                            <label for="cp_itemname"><?php esc_html_e('Form Name:', 'contact-form-to-email'); ?></label>
                            <div class="cfte-inline-row">
                                <input type="text" name="cp_itemname" id="cp_itemname" placeholder="<?php esc_attr_e('e.g., Customer Support Inquiry...', 'contact-form-to-email'); ?>" class="ahb-new-calendar" style="flex:1;" />
                                <input type="button" class="cfte-btn cfte-btn-primary" value="➕ <?php esc_attr_e('Add New Form', 'contact-form-to-email'); ?>" onclick="cp_addItem();" />
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Customization Area -->
            <div class="cfte-card">
                <div class="cfte-card-header">
                    <div>
                        <h3 style="margin:0;font-size:16px;font-weight:700;">🎨 <?php esc_html_e('Customization Area', 'contact-form-to-email'); ?></h3>
                        <p class="cfte-card-desc"><?php esc_html_e('Add custom CSS styles or JavaScript that remain safe across plugin updates.', 'contact-form-to-email'); ?></p>
                    </div>
                </div>
                <div class="cfte-card-body"> 
                    <div class="cfte-inline-row" style="margin-top:8px;">
                        <input class="cfte-btn cfte-btn-secondary" type="button" onclick="cp_editArea('css');" name="gobtn3" value="🎨 <?php esc_attr_e('Add Custom Styles (CSS)', 'contact-form-to-email'); ?>" />
                        <input class="cfte-btn cfte-btn-secondary" type="button" onclick="cp_editArea('js');" name="gobtn2" value="📜 <?php esc_attr_e('Add Custom JavaScript', 'contact-form-to-email'); ?>" />
                    </div>
                </div>    
            </div>
        </div>

        <!-- Global Automatic Email Reports + Troubleshoot Area -->
        <div class="cfte-card">
            <div class="cfte-card-header">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;">📊 <?php esc_html_e('Automatic Email Reports for ALL Forms (CSV Attachment)', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Schedule periodic CSV digest reports across all forms. For immediate per-submission notifications, click "Edit & Settings" on a specific form above.', 'contact-form-to-email'); ?></p>
                </div>
            </div>
            <div class="cfte-card-body">
                <form name="updatereportsettings" action="" method="post">
                    <input type="hidden" name="rsave" value="<?php echo esc_attr($nonce); ?>" />

                    <div class="cfte-grid-3">
                        <div class="cfte-field">
                            <label><?php esc_html_e('Enable Global Reports?', 'contact-form-to-email'); ?></label>
                            <?php $option = get_option('cp_cfte_rep_enable', 'no'); ?>
                            <select name="cp_cfte_rep_enable">
                                <option value="no"<?php if ($option == 'no' || $option == '') echo ' selected'; ?>><?php esc_html_e('No', 'contact-form-to-email'); ?></option>
                                <option value="yes"<?php if ($option == 'yes') echo ' selected'; ?>><?php esc_html_e('Yes', 'contact-form-to-email'); ?></option>
                            </select>
                        </div>

                        <div class="cfte-field">
                            <label><?php esc_html_e('Send report every (days):', 'contact-form-to-email'); ?></label>
                            <input type="text" name="cp_cfte_rep_days" size="1" value="<?php echo esc_attr(get_option('cp_cfte_rep_days', '7')); ?>" />
                        </div>

                        <div class="cfte-field">
                            <label><?php esc_html_e('Send after this hour (server time):', 'contact-form-to-email'); ?></label>
                            <select name="cp_cfte_rep_hour">
                                <?php
                                $hour = get_option('cp_cfte_rep_hour', '0');
                                for ($k=0;$k<24;$k++)
                                    echo '<option value="'.$k.'"'.($hour==$k?' selected':'').'>'.($k<10?'0':'').$k.':00</option>';
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="cfte-grid-2" style="margin-top:16px;">
                        <div class="cfte-field">
                            <label><?php esc_html_e('Send email from:', 'contact-form-to-email'); ?></label>
                            <input type="text" name="cp_cfte_fp_from_email" size="70" value="<?php echo esc_attr(get_option('cp_cfte_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) )); ?>" />
                        </div>
                        <div class="cfte-field">
                            <label><?php esc_html_e('Send to email(s) (comma-separated):', 'contact-form-to-email'); ?></label>
                            <input type="text" name="cp_cfte_rep_emails" size="70" value="<?php echo esc_attr(get_option('cp_cfte_rep_emails', '')); ?>" placeholder="admin@example.com, manager@example.com" />
                        </div>
                    </div>

                    <div class="cfte-grid-2" style="margin-top:16px;">
                        <div class="cfte-field">
                            <label><?php esc_html_e('Email subject:', 'contact-form-to-email'); ?></label>
                            <input type="text" name="cp_cfte_rep_subject" size="70" value="<?php echo esc_attr(get_option('cp_cfte_rep_subject', 'Submissions report...')); ?>" />
                        </div>
                        <div class="cfte-field">
                            <label><?php esc_html_e('Email format:', 'contact-form-to-email'); ?></label>
                            <?php $option = get_option('cp_cfte_rep_emailformat', 'text'); ?>
                            <select name="cp_cfte_rep_emailformat">
                                <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)', 'contact-form-to-email'); ?></option>
                                <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)', 'contact-form-to-email'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="cfte-field" style="margin-top:16px;">
                        <label><?php esc_html_e('Email Text (CSV file will be attached):', 'contact-form-to-email'); ?></label>
                        <textarea name="cp_cfte_rep_message" rows="3" cols="80"><?php echo esc_textarea(get_option('cp_cfte_rep_message', 'Attached you will find the data from the form submissions.')); ?></textarea>
                    </div>

                    <div class="cfte-inline-row" style="justify-content:space-between;margin-top:16px;">
                        <span class="cfte-help"><?php esc_html_e('Note: For setting up a report only for a specific form, use the Reports tab inside that form\'s settings.', 'contact-form-to-email'); ?></span>
                        <input class="cfte-btn cfte-btn-primary" type="submit" name="cftesubbtn" value="💾 <?php esc_attr_e('Update Report Settings', 'contact-form-to-email'); ?>" />
                    </div>
                </form>
            </div>    
        </div>

        <!-- Add-ons Area -->
        <div id="addonsarea">
            <a name="addons-section"></a> 
            <div id="metabox_addons_settings" class="cfte-card">
                <div class="cfte-card-header">
                    <div>
                        <h3 style="margin:0;font-size:16px;font-weight:700;">🧩 <?php esc_html_e('Add-ons & Integrations Marketplace', 'contact-form-to-email'); ?></h3>
                        <p class="cfte-card-desc"><?php esc_html_e('Supercharge your forms with payment gateways, CRM connections, SMS alerts, file uploads, and signature fields.', 'contact-form-to-email'); ?></p>
                    </div>
                    <div>
                        <button type="button" class="cfte-btn cfte-btn-primary" onclick="window.open('https://form2email.dwbooster.com/download?src=activateaddons');">
                            ⚡ <?php esc_html_e('Unlock & Activate Add-ons', 'contact-form-to-email'); ?>
                        </button>
                    </div>
                </div>
                <div class="cfte-card-body"> 

                    <div class="cfte-addon-cat-title">
                        <span>💳 <?php esc_html_e('Payment Gateways Integration', 'contact-form-to-email'); ?></span>
                    </div>
                    <div class="cfte-addons-grid">
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Stripe <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Accept Stripe credit card &amp; digital wallet payments.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> PayPal Standard <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Add support for PayPal Standard checkout payments.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> PayPal Pro <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Accept credit cards directly on your site via PayPal Pro.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Square Payments <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Accept payments seamlessly via Square (squareup.com).</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Authorize.net SIM <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Support for Authorize.net Server Integration Method.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> iDeal Mollie &amp; TargetPay <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Support for iDeal payments via Mollie or TargetPay.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> RedSys TPV &amp; Flow.cl <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Support for RedSys TPV and Flow.cl payment gateways.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Skrill &amp; SagePay <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Support for Skrill, SagePay, and SagePayments gateways.</div>
                        </div>
                    </div>

                    <div class="cfte-addon-cat-title">
                        <span>🚀 <?php esc_html_e('Form Improvements & Advanced Fields', 'contact-form-to-email'); ?></span>
                    </div>
                    <div class="cfte-addons-grid">
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> File Uploads &amp; Media <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Sync uploaded files to the WP Media Library and add custom MIME types.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Signature Fields <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Convert form fields into interactive digital signature pads.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Payment Calculations <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Calculate dynamic prices from dropdowns, checkboxes, and radio buttons.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Coupon / Discount Codes <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Offer promotional discount codes for payment forms.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Attach Files to Autoreply <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Automatically attach PDFs or files to customer confirmation emails.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Submission Limits <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Limit total submissions per user or per form.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> User Registration <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Automatically create a WordPress user account upon submission.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> iCal Export Attached <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Attach an iCal calendar invite file generated from a date field.</div>
                        </div>
                    </div>

                    <div class="cfte-addon-cat-title">
                        <span>🔗 <?php esc_html_e('Third-Party Services, Security & SMS', 'contact-form-to-email'); ?></span>
                    </div>
                    <div class="cfte-addons-grid">
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Cloudflare Turnstile &amp; reCAPTCHA <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Protect forms with Cloudflare Turnstile or Google reCAPTCHA.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> WooCommerce Integration <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Integrate custom contact &amp; order forms directly with WooCommerce products.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> MailChimp &amp; Salesforce <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Automatically add subscribers to MailChimp or leads to Salesforce.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> WebHooks &amp; Zapier <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Send form submissions to any Webhook URL or Zapier workflow.</div>
                        </div>
                        <div class="cfte-addon-item" onclick="window.open('https://form2email.dwbooster.com/download');">
                            <label><input type="checkbox" disabled> Twilio &amp; Clickatell SMS <span class="cfte-pro-pill">Pro</span></label>
                            <div class="cfte-addon-desc">Send instant SMS text notifications via Twilio or Clickatell.</div>
                        </div>
                    </div>

                    <div class="cfte-inline-row" style="justify-content:space-between;margin-top:20px;padding-top:16px;border-top:1px solid var(--cfte-border);">
                        <span class="cfte-help">* <?php esc_html_e('Add-ons are included in upgraded commercial versions.', 'contact-form-to-email'); ?></span>
                        <button type="button" class="cfte-btn cfte-btn-primary" onclick="window.open('https://form2email.dwbooster.com/download?src=activateaddons');">
                            ⚡ <?php esc_html_e('Explore Upgraded Versions', 'contact-form-to-email'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Troubleshoot Area -->
        <div id="metabox_troubleshoot" class="cfte-card">
            <div class="cfte-card-header">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;">🛠️ <?php esc_html_e('Troubleshoot Area', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Use this area only if you are experiencing conflicts with third-party plugins, theme scripts, or character encoding.', 'contact-form-to-email'); ?></p>
                </div>
            </div>
            <div class="cfte-card-body"> 
                <form name="updatesettings">
                    <input type="hidden" name="rsave" value="<?php echo esc_attr($nonce); ?>" />
                    <div class="cfte-grid-2">
                        <div class="cfte-field">
                            <label for="ccscriptload"><?php esc_html_e('Script load method:', 'contact-form-to-email'); ?></label>
                            <select id="ccscriptload" name="ccscriptload">
                                <option value="0" <?php if (get_option('CP_CFTE_LOAD_SCRIPTS',"1") == "1") echo 'selected'; ?>><?php esc_html_e('Classic (Recommended)', 'contact-form-to-email'); ?></option>
                                <option value="1" <?php if (get_option('CP_CFTE_LOAD_SCRIPTS',"1") != "1") echo 'selected'; ?>><?php esc_html_e('Direct', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Change the script load method if the form does not appear on the public website.', 'contact-form-to-email'); ?></span>
                        </div>

                        <div class="cfte-field">
                            <label for="cccharsets"><?php esc_html_e('Character encoding:', 'contact-form-to-email'); ?></label>
                            <select id="cccharsets" name="cccharsets">
                                <option value=""><?php esc_html_e('Keep current charset (Recommended)', 'contact-form-to-email'); ?></option>
                                <option value="utf8_general_ci">UTF-8 (try this first)</option>
                                <option value="latin1_swedish_ci">latin1_swedish_ci</option>
                                <option value="hebrew_general_ci">hebrew_general_ci</option>
                                <option value="gb2312_chinese_ci">gb2312_chinese_ci</option>        
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Update the charset if you have problems displaying special/non-Latin characters.', 'contact-form-to-email'); ?></span>
                        </div>
                    </div>
                    <div style="margin-top:16px;">
                        <input class="cfte-btn cfte-btn-secondary" type="button" onclick="cp_updateConfig();" name="gobtn" value="💾 <?php esc_attr_e('Update Troubleshoot Settings', 'contact-form-to-email'); ?>" />
                    </div>
                </form>
            </div>    
        </div>

    </div> 
</div>