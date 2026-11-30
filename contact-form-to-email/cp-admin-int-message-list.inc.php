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

$this->item = isset($_GET["cal"]) ? intval($_GET["cal"]) : 0;
$records_per_page = 50;

global $wpdb;

if ($this->item < 0) $this->setId(0);
$message = "";
$rsave_nonce = isset($_POST['rsave']) ? sanitize_text_field(wp_unslash($_POST['rsave'])) : (isset($_GET['rsave']) ? sanitize_text_field(wp_unslash($_GET['rsave'])) : '');

if (isset($_GET['delmark']) && $_GET['delmark'] != '')
{
    $verify_nonce = wp_verify_nonce( $rsave_nonce, 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }
    for ($i=0; $i<=$records_per_page; $i++)
    if (isset($_GET['c'.$i]) && $_GET['c'.$i] != '')
        $wpdb->query( $wpdb->prepare( 'DELETE FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE id=%d', intval($_GET['c'.$i]) ) );
    $message = __("Marked items deleted", "contact-form-to-email");
}
else if (isset($_GET['del']) && $_GET['del'] == 'all')
{
    $verify_nonce = wp_verify_nonce( $rsave_nonce, 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }
    if ($this->item == '' || $this->item == 0)
        $wpdb->query('DELETE FROM `'.$wpdb->prefix.$this->table_messages.'`');
    else
        $wpdb->query( $wpdb->prepare( 'DELETE FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE formid=%d', intval($this->item) ) );
    $message = __("All items deleted", "contact-form-to-email");
}
else if (isset($_GET['ld']) && $_GET['ld'] != '')
{
    $verify_nonce = wp_verify_nonce( $rsave_nonce, 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }
    $wpdb->query( $wpdb->prepare( 'DELETE FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE id=%d', intval($_GET['ld']) ) );
    $message = __("Item deleted", "contact-form-to-email");
}
else if (isset($_SERVER['REQUEST_METHOD']) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset($_GET['import']) && $_GET['import'] == '1')
{
    $verify_nonce = wp_verify_nonce( $rsave_nonce, 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }     
    $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)));
    $form = $form[0];    
    
    if ( isset( $_FILES['importfile']['tmp_name'] ) && is_uploaded_file( $_FILES['importfile']['tmp_name'] ) && ( $handle = fopen( $_FILES['importfile']['tmp_name'], "r" ) ) !== FALSE ) {
        while ( ( $data = fgetcsv( $handle, 1000, ",", '"', "" ) ) !== FALSE ) {
            if ( empty( $data ) || ( count( $data ) === 1 && $data[0] === null ) ) {
                continue; // Skip empty lines
            }
            $rowdata = array(); 
            $formatted_data = '';
            $num = count( $data );
            
            $time  = isset( $data[0] ) ? sanitize_text_field( $data[0] ) : '';
            $ip    = isset( $data[1] ) ? sanitize_text_field( $data[1] ) : '';
            $email = isset( $data[2] ) ? sanitize_email( $data[2] ) : '';
            
            for ( $c = 3; $c < $num; $c++ ) {
                if ( isset( $form[ $c - 3 ] ) ) {
                    $cell_value = sanitize_textarea_field( $data[ $c ] );
                    $rowdata[ $form[ $c - 3 ]->name ] = $cell_value; 
                    $formatted_data .= $form[ $c - 3 ]->title . ": " . $cell_value . "\n\n";
                }
            }
            $wpdb->insert( $wpdb->prefix . $this->table_messages, array( 
                                   'formid' => $this->item,
                                   'time' => $time,
                                   'ipaddr' => $ip,
                                   'notifyto' => $email,
                                   'data' => $formatted_data,
                                   'posted_data' => serialize( $rowdata ),
                             ) );            
        }
        fclose( $handle );
    }   
    $message = __("CSV File Imported.", "contact-form-to-email");
}

if ($this->item != 0)
    $myform = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM '.$wpdb->prefix.$this->table_items .' WHERE id=%d', intval($this->item) ) );

$current_page = intval( (isset($_GET["p"]) ? intval($_GET["p"]) : 0) );
if (!$current_page) $current_page = 1;

$search_val = !empty($_GET["search"]) ? sanitize_text_field(wp_unslash($_GET["search"])) : '';
$dfrom_val  = !empty($_GET["dfrom"]) ? sanitize_text_field(wp_unslash($_GET["dfrom"])) : '';
$tfrom_val  = !empty($_GET["tfrom"]) ? sanitize_text_field(wp_unslash($_GET["tfrom"])) : '';
$dto_val    = !empty($_GET["dto"]) ? sanitize_text_field(wp_unslash($_GET["dto"])) : '';
$tto_val    = !empty($_GET["tto"]) ? sanitize_text_field(wp_unslash($_GET["tto"])) : '';

$cond = '';
$query_params = array();
if ($search_val !== '') {
    $like = '%' . $wpdb->esc_like($search_val) . '%';
    $cond .= ' AND (data LIKE %s OR posted_data LIKE %s)';
    $query_params[] = $like;
    $query_params[] = $like;
}
if ($dfrom_val !== '') {
    $cond .= ' AND (`time` >= %s)';
    $query_params[] = $dfrom_val . ($tfrom_val !== '' ? ' ' . $tfrom_val : '');
}
if ($dto_val !== '') {
    $cond .= ' AND (`time` <= %s)';
    $query_params[] = $dto_val . ($tto_val !== '' ? ' ' . $tto_val : ' 23:59:59');
}
if ($this->item != 0) {
    $cond .= ' AND formid = %d';
    $query_params[] = intval($this->item);
}

$sql = "SELECT * FROM " . $wpdb->prefix . $this->table_messages . " WHERE 1=1 " . $cond . " ORDER BY `time` DESC";
$events = !empty($query_params) ? $wpdb->get_results($wpdb->prepare($sql, $query_params)) : $wpdb->get_results($sql);
$total_items = count($events);
$total_pages = ceil($total_items / $records_per_page);

$nonce = wp_create_nonce( 'cfte_message_actions_plist' );
$csv_nonce = wp_create_nonce( 'cfte_export_csv' );
$has_active_filters = ($search_val !== '' || $dfrom_val !== '' || $dto_val !== '');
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
        padding: 20px 24px;
        margin-bottom: 20px;
        box-shadow: var(--cfte-shadow);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .cfte-header-left {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .cfte-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        color: var(--cfte-text);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cfte-back-btn:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: var(--cfte-primary);
    }
    .cfte-title-group h1 {
        margin: 0;
        font-size: 20px;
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
        font-size: 13px;
        color: var(--cfte-text-muted);
    }
    .cfte-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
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
    .cfte-card {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        box-shadow: var(--cfte-shadow);
        margin-bottom: 24px;
        overflow: hidden;
    }
    .cfte-card-header {
        padding: 16px 24px;
        border-bottom: 1px solid var(--cfte-border);
        background: #fcfcfd;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .cfte-card-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .cfte-card-desc {
        margin: 3px 0 0;
        font-size: 13px;
        color: var(--cfte-text-muted);
        font-weight: 400;
    }
    .cfte-card-body {
        padding: 20px 24px;
    }

    /* Filter Bar */
    .cfte-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
    }
    .cfte-filter-field {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .cfte-filter-field label {
        font-size: 12px;
        font-weight: 600;
        color: var(--cfte-text-muted);
    }
    .cfte-filter-inline {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cfte-filter-actions {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Inputs & Selects */
    .cfte-admin-wrap input[type="text"],
    .cfte-admin-wrap input[type="email"],
    .cfte-admin-wrap input[type="file"],
    .cfte-admin-wrap select,
    .cfte-admin-wrap textarea {
        padding: 7px 11px;
        font-size: 13px;
        line-height: 1.4;
        color: var(--cfte-text);
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-shadow: none;
        min-height: 36px;
    }
    .cfte-admin-wrap input[type="text"]:focus,
    .cfte-admin-wrap input[type="email"]:focus,
    .cfte-admin-wrap select:focus,
    .cfte-admin-wrap textarea:focus {
        border-color: var(--cfte-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        outline: none;
    }

    /* Table & Bulk Toolbar */
    .cfte-toolbar {
        padding: 12px 20px;
        background: #fcfcfd;
        border-bottom: 1px solid var(--cfte-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .cfte-toolbar-footer {
        border-top: 1px solid var(--cfte-border);
        border-bottom: none;
    }
    .cfte-bulk-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Pagination Styling */
    .cfte-pagination {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
    }
    .cfte-pagination .page-numbers {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 0 10px;
        border-radius: 6px;
        border: 1px solid var(--cfte-border);
        background: #ffffff;
        color: var(--cfte-text);
        text-decoration: none;
        font-weight: 600;
        font-size: 12.5px;
        transition: all 0.15s ease;
    }
    .cfte-pagination .page-numbers:hover {
        background: var(--cfte-bg);
        border-color: #cbd5e1;
        color: var(--cfte-primary);
    }
    .cfte-pagination .page-numbers.current {
        background: var(--cfte-primary);
        border-color: var(--cfte-primary);
        color: #ffffff;
    }

    /* Messages Table */
    .cfte-table-wrap {
        overflow-x: auto;
    }
    .cfte-messages-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .cfte-messages-table th {
        background: var(--cfte-bg);
        color: var(--cfte-text-muted);
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 13px 16px;
        border-bottom: 1px solid var(--cfte-border);
    }
    .cfte-messages-table td {
        padding: 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
        font-size: 13.5px;
    }
    .cfte-messages-table tr:last-child td {
        border-bottom: none;
    }
    .cfte-messages-table tbody tr:hover td {
        background: #fafbff;
    }

    .cfte-date-meta {
        font-weight: 600;
        color: var(--cfte-text);
        display: block;
        margin-bottom: 4px;
    }
    .cfte-sub-meta {
        font-size: 11.5px;
        color: var(--cfte-text-muted);
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .cfte-email-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: var(--cfte-primary-light);
        color: var(--cfte-primary);
        padding: 4px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12.5px;
        text-decoration: none;
        word-break: break-all;
    }
    .cfte-email-pill:hover {
        background: var(--cfte-primary);
        color: #ffffff;
    }
    .cfte-msg-content {
        line-height: 1.55;
        color: #1e293b;
        word-break: break-word;
    }
    .cfte-replied-badge {
        display: block;
        margin-top: 8px;
        padding: 8px 12px;
        background: var(--cfte-success-bg);
        border: 1px solid #a7f3d0;
        border-left: 3px solid var(--cfte-success);
        color: #065f46;
        font-size: 12.5px;
        border-radius: 6px;
    }
    .cfte-action-buttons {
        display: flex;
        gap: 6px;
        align-items: center;
        justify-content: flex-start;
        flex-wrap: wrap;
    }

    /* Empty State */
    .cfte-empty-state {
        text-align: center;
        padding: 48px 24px;
        color: var(--cfte-text-muted);
    }
    .cfte-empty-state-icon {
        font-size: 36px;
        margin-bottom: 10px;
        display: block;
    }

    /* CSV Sample Pre */
    .cfte-code-sample {
        background: #0f172a;
        color: #e2e8f0;
        padding: 14px 18px;
        border-radius: var(--cfte-radius-sm);
        font-family: monospace;
        font-size: 12.5px;
        line-height: 1.6;
        overflow-x: auto;
        margin: 10px 0 0;
    }

    /* Reply Modal Overlay & Box */
    #cfte-reply-modal {
        display: none;
        position: fixed;
        z-index: 99999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(4px);
        overflow-y: auto;
        padding: 20px;
    }
    .cfte-modal-content {
        background: #ffffff;
        width: 100%;
        max-width: 640px;
        margin: 3% auto;
        border-radius: var(--cfte-radius);
        border: 1px solid var(--cfte-border);
        box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.2);
        overflow: hidden;
        animation: cfteSlideDown 0.2s ease-out;
    }
    .cfte-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 24px;
        background: #fcfcfd;
        border-bottom: 1px solid var(--cfte-border);
    }
    .cfte-modal-header h2 {
        margin: 0 !important;
        font-size: 17px;
        font-weight: 700;
        color: var(--cfte-text);
    }
    .cfte-modal-close {
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: 6px;
        width: 30px;
        height: 30px;
        font-size: 18px;
        line-height: 1;
        color: var(--cfte-text-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .cfte-modal-close:hover {
        background: var(--cfte-danger-bg);
        color: var(--cfte-danger);
        border-color: #fecaca;
    }
    .cfte-modal-body {
        padding: 22px 24px;
    }
    .cfte-modal-field {
        margin-bottom: 16px;
    }
    .cfte-modal-field:last-child {
        margin-bottom: 0;
    }
    .cfte-modal-field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
        color: var(--cfte-text);
    }
    .cfte-modal-field input[type="email"],
    .cfte-modal-field input[type="text"],
    .cfte-modal-field textarea {
        width: 100%;
    }

    /* AI Box & Toggle Switch */
    .cfte-ai-box {
        background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
        padding: 16px;
        border: 1px solid #c7d2fe;
        border-left: 4px solid var(--cfte-primary);
        border-radius: var(--cfte-radius-sm);
        margin-bottom: 16px;
    }
    .cfte-ai-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    .cfte-ai-toggle-wrap {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 600;
        color: var(--cfte-text);
        cursor: pointer;
        user-select: none;
    }
    .cfte-switch {
        position: relative;
        display: inline-block;
        width: 38px;
        height: 20px;
    }
    .cfte-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .cfte-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #94a3b8;
        transition: .2s;
        border-radius: 20px;
    }
    .cfte-slider:before {
        position: absolute;
        content: "";
        height: 14px;
        width: 14px;
        left: 3px;
        bottom: 3px;
        background-color: #fff;
        transition: .2s;
        border-radius: 50%;
    }
    .cfte-switch input:checked + .cfte-slider {
        background-color: var(--cfte-primary);
    }
    .cfte-switch input:checked + .cfte-slider:before {
        transform: translateX(18px);
    }
    .cfte-ai-notice {
        margin: 8px 0 0;
        font-size: 12px;
        line-height: 1.5;
        color: var(--cfte-text-muted);
    }
    .cfte-ai-controls {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #c7d2fe;
    }
    .cfte-ai-row {
        display: flex;
        gap: 8px;
        align-items: center;
        margin-top: 6px;
    }
    .cfte-ai-row input[type="text"] {
        flex: 1;
    }

    .cfte-modal-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        padding: 16px 24px;
        background: #fcfcfd;
        border-top: 1px solid var(--cfte-border);
    }
    #cfte-reply-status {
        margin-right: auto;
        font-size: 13px;
        font-weight: 600;
    }
</style>

<script type="text/javascript">
function cp_editItem(id)
{
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&edititem='+id+'&r='+Math.random();     
} 
function cp_deleteMessageItem(id, btn)
{
    if (confirm('<?php echo esc_js(__('Are you sure that you want to delete this item?', 'contact-form-to-email')); ?>'))
    {        
        var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&cal=<?php echo intval($this->item); ?>&list=1&ld='+id+'&r='+Math.random();
        if (typeof jQuery !== 'undefined' && btn) {
            var $tr = jQuery(btn).closest('tr');
            $tr.css('opacity', '0.4');
            jQuery.get(url, function() {
                $tr.fadeOut(300, function() { jQuery(this).remove(); });
            });
        } else {
            document.location = url;
        }
    }
}
function cp_deletemarked()
{
    if (confirm('<?php echo esc_js(__('Are you sure that you want to delete the marked items?', 'contact-form-to-email')); ?>')) 
        document.dex_table_form.submit();
}  
function cp_deleteall()
{
    if (confirm('<?php echo esc_js(__('Are you sure that you want to delete ALL messages for this form?', 'contact-form-to-email')); ?>'))
    {        
        document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&rsave=<?php echo esc_js($nonce); ?>&list=1&del=all&r='+Math.random();
    }    
}
function cp_markall(source)
{
    var ischecked = source ? source.checked : document.getElementById("cpcontrolck").checked;
    var topCk = document.getElementById("cpcontrolck");
    var botCk = document.getElementById("cpcontrolck_bottom");
    if (topCk) topCk.checked = ischecked;
    if (botCk) botCk.checked = ischecked;
    <?php for ($i=($current_page-1)*$records_per_page; $i<$current_page*$records_per_page; $i++) if (isset($events[$i])) { ?>
    if (document.forms.dex_table_form.c<?php echo $i-($current_page-1)*$records_per_page; ?>) {
        document.forms.dex_table_form.c<?php echo $i-($current_page-1)*$records_per_page; ?>.checked = ischecked;
    }
    <?php } ?>
}  
</script>

<div class="wrap cfte-admin-wrap">

    <?php if ($message && !isset($_GET['ld'])) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>✅ <strong><?php echo esc_html($message); ?></strong></span>
        <button type="button" class="cfte-btn cfte-btn-secondary" style="padding:4px 10px;font-size:11px;" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-header-left">
            <a href="<?php echo esc_url(admin_url('admin.php?page='.esc_attr($this->menu_parameter))); ?>" class="cfte-back-btn">
                &larr; <?php esc_html_e('All Forms', 'contact-form-to-email'); ?>
            </a>
            <div class="cfte-title-group">
                <h1>
                    📩 <?php echo ($this->item != 0 && !empty($myform)) ? esc_html($myform[0]->form_name) : esc_html__('All Forms', 'contact-form-to-email'); ?>
                    <span class="cfte-badge"><?php echo intval($total_items); ?> <?php echo ($total_items === 1 ? __('Submission', 'contact-form-to-email') : __('Submissions', 'contact-form-to-email')); ?></span>
                </h1>
                <p class="cfte-subtitle"><?php echo esc_html($this->plugin_name); ?> &mdash; <?php esc_html_e('Browse, search, export, and reply to customer messages', 'contact-form-to-email'); ?></p>
            </div>
        </div>

        <div class="cfte-header-actions">
            <?php if ($this->item > 0) : ?>
                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>" class="cfte-btn cfte-btn-secondary">
                    ⚙️ <?php esc_html_e('Form Settings', 'contact-form-to-email'); ?>
                </a>
                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&addbk=1" class="cfte-btn cfte-btn-secondary">
                    ➕ <?php esc_html_e('Add Message', 'contact-form-to-email'); ?>
                </a>
                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&report=1" class="cfte-btn cfte-btn-secondary">
                    📊 <?php esc_html_e('Stats', 'contact-form-to-email'); ?>
                </a>
            <?php endif; ?>
            <button type="button" class="cfte-btn cfte-btn-soft" onclick="do_dexapp_print();">
                🖨️ <?php esc_html_e('Print List', 'contact-form-to-email'); ?>
            </button>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="cfte-card">
        <div class="cfte-card-body">
            <form action="admin.php" method="get" class="cfte-filter-bar">
                <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
                <input type="hidden" name="list" value="1" />
                <input type="hidden" name="cfte_csv_nonce" value="<?php echo esc_attr($csv_nonce); ?>" />

                <div class="cfte-filter-field" style="flex:1;min-width:180px;">
                    <label for="cfte_search"><?php esc_html_e('Search keyword', 'contact-form-to-email'); ?></label>
                    <input autocomplete="off" type="text" id="cfte_search" name="search" placeholder="<?php esc_attr_e('Name, email, content...', 'contact-form-to-email'); ?>" value="<?php echo esc_attr($search_val); ?>" />
                </div>

                <div class="cfte-filter-field">
                    <label for="dfrom"><?php esc_html_e('From date & time', 'contact-form-to-email'); ?></label>
                    <div class="cfte-filter-inline">
                        <input autocomplete="off" type="text" id="dfrom" name="dfrom" style="width:125px;" placeholder="YYYY-MM-DD" value="<?php echo esc_attr($dfrom_val); ?>" />
                        <?php cfte_get_time_field('tfrom'); ?>
                    </div>
                </div>

                <div class="cfte-filter-field">
                    <label for="dto"><?php esc_html_e('To date & time', 'contact-form-to-email'); ?></label>
                    <div class="cfte-filter-inline">
                        <input autocomplete="off" type="text" id="dto" name="dto" style="width:125px;" placeholder="YYYY-MM-DD" value="<?php echo esc_attr($dto_val); ?>" />
                        <?php cfte_get_time_field('tto'); ?>
                    </div>
                </div>

                <div class="cfte-filter-field" style="min-width:180px;">
                    <label for="cal"><?php esc_html_e('Form', 'contact-form-to-email'); ?></label>
                    <select id="cal" name="cal">
                        <option value="-1"><?php esc_html_e('[All Forms]', 'contact-form-to-email'); ?></option>
                        <?php
                        $myrows = $wpdb->get_results("SELECT * FROM " . $wpdb->prefix . $this->table_items);
                        foreach ($myrows as $item)
                            echo '<option value="' . intval($item->id) . '"' . (intval($item->id) == intval($this->item) ? " selected" : "") . '>' . esc_html($item->form_name) . '</option>';
                        ?>
                    </select>
                </div>

                <div class="cfte-filter-actions">
                    <button class="cfte-btn cfte-btn-primary" type="submit" name="ds" value="Filter">
                        🔍 <?php esc_html_e('Filter', 'contact-form-to-email'); ?>
                    </button>
                    <button class="cfte-btn cfte-btn-secondary" type="submit" name="<?php echo esc_attr($this->prefix); ?>_csv" value="Export to CSV">
                        ⬇️ <?php esc_html_e('Export to CSV', 'contact-form-to-email'); ?>
                    </button>
                    <?php if ($has_active_filters) : ?>
                        <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&list=1" class="cfte-btn cfte-btn-secondary">
                            ✕ <?php esc_html_e('Reset', 'contact-form-to-email'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php
    $pagination_links = paginate_links(array(
        'base'      => 'admin.php?page=' . esc_attr($this->menu_parameter) . '&cal=' . intval($this->item) . '&list=1%_%&dfrom=' . urlencode($dfrom_val) . '&dto=' . urlencode($dto_val) . '&search=' . urlencode($search_val),
        'format'    => '&p=%#%',
        'total'     => $total_pages,
        'current'   => $current_page,
        'show_all'  => False,
        'end_size'  => 1,
        'mid_size'  => 2,
        'prev_next' => True,
        'prev_text' => __('&laquo; Prev', 'contact-form-to-email'),
        'next_text' => __('Next &raquo;', 'contact-form-to-email'),
        'type'      => 'plain',
        'add_args'  => False
    ));
    ?>

    <!-- Messages Table Card -->
    <div class="cfte-card">
        <!-- Top Bulk Actions & Pagination Toolbar -->
        <div class="cfte-toolbar">
            <div class="cfte-bulk-group">
                <button type="button" class="cfte-btn cfte-btn-secondary" onclick="cp_deletemarked();">
                    🗑️ <?php esc_html_e('Delete Marked Messages', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-btn cfte-btn-danger" onclick="cp_deleteall();">
                    ⚠️ <?php esc_html_e('Delete All Messages', 'contact-form-to-email'); ?>
                </button>
            </div>
            <?php if ($pagination_links) : ?>
                <div class="cfte-pagination"><?php echo $pagination_links; ?></div>
            <?php endif; ?>
        </div>

        <div id="dex_printable_contents" class="cfte-table-wrap">
            <form name="dex_table_form" id="dex_table_form" action="admin.php" method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
                <input type="hidden" name="cal" value="<?php echo intval($this->item); ?>" />
                <input type="hidden" name="list" value="1" />
                <input type="hidden" name="delmark" value="1" />
                <input type="hidden" name="rsave" value="<?php echo esc_attr($nonce); ?>" />

                <table class="cfte-messages-table" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th style="width:42px;text-align:center;" class="cpnopr">
                                <input type="checkbox" name="cpcontrolck" id="cpcontrolck" value="" onclick="cp_markall(this);" />
                            </th>
                            <th style="width:170px;"><?php esc_html_e('Date & Details', 'contact-form-to-email'); ?></th>
                            <th style="width:220px;"><?php esc_html_e('Sender Email', 'contact-form-to-email'); ?></th>
                            <th><?php esc_html_e('Message & Replies', 'contact-form-to-email'); ?></th>
                            <th style="width:240px;" class="cpnopr"><?php esc_html_e('Actions', 'contact-form-to-email'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="the-list">
                        <?php if ($total_items === 0) : ?>
                        <tr>
                            <td colspan="5">
                                <div class="cfte-empty-state">
                                    <span class="cfte-empty-state-icon">📭</span>
                                    <strong style="font-size:15px;color:var(--cfte-text);display:block;margin-bottom:4px;"><?php esc_html_e('No messages found', 'contact-form-to-email'); ?></strong>
                                    <span><?php esc_html_e('No form submissions match your current filter criteria.', 'contact-form-to-email'); ?></span>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>

                        <?php for ($i = ($current_page - 1) * $records_per_page; $i < $current_page * $records_per_page; $i++) if (isset($events[$i])) { 
                            $data = $events[$i]->data;
                            $posted_data = @unserialize($events[$i]->posted_data, array('allowed_classes' => false));

                            // Auto-detect email if notifyto is empty
                            $display_email = trim($events[$i]->notifyto);
                            if (empty($display_email) && preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $data, $matches)) {
                                $display_email = $matches[0];
                            }
                        ?>
                        <tr>
                            <td style="text-align:center;" class="cpnopr">
                                <input type="checkbox" name="c<?php echo $i - ($current_page - 1) * $records_per_page; ?>" value="<?php echo intval($events[$i]->id); ?>" />
                            </td>      
                            <td>
                                <span class="cfte-date-meta"><?php echo esc_html(substr($events[$i]->time, 0, 16)); ?></span>
                                <span class="cfte-sub-meta">
                                    <span>#<?php echo intval($events[$i]->id); ?></span>
                                    <?php if (!empty($events[$i]->ipaddr) && $events[$i]->ipaddr !== '-') : ?>
                                        <span>&bull; <?php echo esc_html($events[$i]->ipaddr); ?></span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($display_email) : ?>
                                    <a class="cfte-email-pill" href="mailto:<?php echo esc_attr($display_email); ?>">
                                        ✉️ <?php echo esc_html($display_email); ?>
                                    </a>
                                <?php else : ?>
                                    <span style="color:var(--cfte-text-muted);">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="cfte-msg-content">
                                <?php
                                $formatted_msg = $data;
                                if (is_array($posted_data)) {
                                    foreach ($posted_data as $item => $value) {
                                        if (strpos($item, "_url") && $value != '') {
                                            $formatted_msg = str_replace($posted_data[str_replace("_url", "", $item)], '<a href="' . esc_url($value) . '" target="_blank">' . esc_html($posted_data[str_replace("_url", "", $item)]) . '</a><br />', $formatted_msg);
                                        }
                                    }
                                }
                                // Split out logged replies if present to style them cleanly
                                $parts = preg_split('/\n--- Replied on (.*?) ---\n/s', trim($formatted_msg), -1, PREG_SPLIT_DELIM_CAPTURE);
                                $main_submission = preg_replace("/(\r?\n){2,}/", "\n", trim($parts[0]));
                                echo nl2br(str_replace('<', '&lt;', $main_submission));

                                if (count($parts) > 1) {
                                    for ($r = 1; $r < count($parts); $r += 2) {
                                        $reply_date = isset($parts[$r]) ? $parts[$r] : '';
                                        $reply_text = isset($parts[$r + 1]) ? trim($parts[$r + 1]) : '';
                                        echo '<div class="cfte-replied-badge">';
                                        echo '<strong>✓ ' . esc_html__('Replied on', 'contact-form-to-email') . ' ' . esc_html($reply_date) . ':</strong><br />';
                                        echo nl2br(esc_html($reply_text));
                                        echo '</div>';
                                    }
                                }
                                ?>
                            </td>
                            <td class="cpnopr">
                                <div class="cfte-action-buttons">
                                    <button class="cfte-btn cfte-btn-primary" type="button"
                                            data-id="<?php echo esc_attr($events[$i]->id); ?>" 
                                            data-email="<?php echo esc_attr($display_email); ?>" 
                                            data-message="<?php echo esc_attr(trim($data)); ?>" 
                                            onclick="cp_openReplyModal(this);">
                                        💬 <?php esc_html_e('Reply', 'contact-form-to-email'); ?>
                                    </button>
                                    <button class="cfte-btn cfte-btn-secondary" type="button" name="caltoggle_<?php echo intval($events[$i]->id); ?>" onclick="cp_editItem(<?php echo intval($events[$i]->id); ?>);">
                                        ✏️ <?php esc_html_e('Edit', 'contact-form-to-email'); ?>
                                    </button>
                                    <button class="cfte-btn cfte-btn-danger" type="button" name="caldelete_<?php echo intval($events[$i]->id); ?>" onclick="cp_deleteMessageItem(<?php echo intval($events[$i]->id); ?>, this);">
                                        🗑️ <?php esc_html_e('Delete', 'contact-form-to-email'); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </form>
        </div>

        <!-- Bottom Bulk Actions & Pagination Toolbar -->
        <div class="cfte-toolbar cfte-toolbar-footer">
            <div class="cfte-bulk-group">
                <button type="button" class="cfte-btn cfte-btn-secondary" onclick="cp_deletemarked();">
                    🗑️ <?php esc_html_e('Delete Marked Messages', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-btn cfte-btn-danger" onclick="cp_deleteall();">
                    ⚠️ <?php esc_html_e('Delete All Messages', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-btn cfte-btn-soft" onclick="do_dexapp_print();">
                    🖨️ <?php esc_html_e('Print', 'contact-form-to-email'); ?>
                </button>
            </div>
            <?php if ($pagination_links) : ?>
                <div class="cfte-pagination"><?php echo $pagination_links; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CSV Import Card -->
    <?php if ($this->item) { ?>
    <div class="cfte-card">
        <div class="cfte-card-header">
            <div>
                <h3 class="cfte-card-title">⬆️ <?php esc_html_e('Import Submissions from CSV File', 'contact-form-to-email'); ?></h3>
                <p class="cfte-card-desc"><?php esc_html_e('Bulk import historical submissions into this form from a comma-separated CSV file.', 'contact-form-to-email'); ?></p>
            </div>
        </div>
        <div class="cfte-card-body">
            <form name="CPImportForm" action="admin.php?page=cp_contactformtoemail&rsave=<?php echo esc_attr($nonce); ?>&cal=<?php echo intval($this->item); ?>&list=1&import=1" method="post" enctype="multipart/form-data">
                <input type="hidden" name="rsave" value="<?php echo esc_attr($nonce); ?>" />
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                    <input type="file" name="importfile" accept=".csv" required style="min-width:280px;" />
                    <button class="cfte-btn cfte-btn-primary" type="submit" name="pbuttonimport">
                        ⬆️ <?php esc_html_e('Import CSV File', 'contact-form-to-email'); ?>
                    </button>
                </div>
                <div style="font-size:13px;color:var(--cfte-text-muted);line-height:1.55;">
                    <p style="margin:0 0 6px;"><strong><?php esc_html_e('Instructions:', 'contact-form-to-email'); ?></strong> <?php esc_html_e('Use a comma-separated CSV file with one record per line and one field per column. Do not include a header row with field names.', 'contact-form-to-email'); ?></p>
                    <p style="margin:0 0 8px;"><?php esc_html_e('The first 3 columns in the CSV file are Time, IP Address, and Email Address (leave them empty if unavailable). Subsequent columns must appear in the exact order of the fields in your form.', 'contact-form-to-email'); ?></p>
                    <strong style="color:var(--cfte-text);font-size:12px;"><?php esc_html_e('Sample format for the CSV file:', 'contact-form-to-email'); ?></strong>
                    <pre class="cfte-code-sample"><span style="color:#34d399;">2026-03-21 18:50:00, 192.168.1.12, john@sample.com,</span> "john@sample.com", "sample subject", "sample message text"
<span style="color:#34d399;">2026-04-16 20:49:00, 192.168.1.24, jane.smith@sample.com,</span> "jane.smith@sample.com", "other subject", "other message"</pre>
                </div>
            </form>
        </div>
    </div>
    <?php } ?>

</div>

<script type="text/javascript">
function do_dexapp_print()
{
    w = window.open();
    w.document.write("<style>.cpnopr{display:none;}body{font-family:sans-serif;}table{border-collapse:collapse;border:2px solid #000;width:100%;}th{border-bottom:2px solid #000;text-align:left;padding:10px;}td{padding:10px;border-bottom:1px solid #ccc;vertical-align:top;}</style>"+document.getElementById('dex_printable_contents').innerHTML);
    w.print();
    w.close();    
}

var $j = jQuery.noConflict();
$j(function() {
    $j("#dfrom").datepicker({ dateFormat: 'yy-mm-dd' });
    $j("#dto").datepicker({ dateFormat: 'yy-mm-dd' });
});
</script>

<?php
$reply_nonce = wp_create_nonce('cfte_reply_nonce');
$ai_reply_enabled = ( get_option( 'cfte_ai_reply_enabled', '0' ) === '1' );
?>

<!-- Modern Reply & AI Assistant Modal -->
<div id="cfte-reply-modal" onclick="if(event.target === this) this.style.display='none';">
    <div class="cfte-modal-content">
        <div class="cfte-modal-header">
            <h2>💬 <?php esc_html_e('Reply to Customer Message', 'contact-form-to-email'); ?></h2>
            <button type="button" class="cfte-modal-close" onclick="document.getElementById('cfte-reply-modal').style.display='none';">&times;</button>
        </div>

        <div class="cfte-modal-body">
            <input type="hidden" id="cfte-reply-msg-id" value="" />
            
            <div class="cfte-modal-field">
                <label for="cfte-reply-to"><?php esc_html_e('To:', 'contact-form-to-email'); ?></label>
                <input type="email" id="cfte-reply-to" placeholder="customer@example.com" />
            </div>

            <div class="cfte-modal-field">
                <label for="cfte-reply-original"><?php esc_html_e('Original Submission:', 'contact-form-to-email'); ?></label>
                <textarea id="cfte-reply-original" rows="3" style="background:var(--cfte-bg);color:var(--cfte-text-muted);" readonly></textarea>
            </div>

            <div class="cfte-ai-box">
                <div class="cfte-ai-header">
                    <strong style="color:var(--cfte-text);font-size:13.5px;">✨ <?php esc_html_e('AI Reply Assistant', 'contact-form-to-email'); ?></strong>
                    <label class="cfte-ai-toggle-wrap" for="cfte-ai-toggle">
                        <span id="cfte-ai-toggle-label"><?php echo $ai_reply_enabled ? 'On' : 'Off'; ?></span>
                        <span class="cfte-switch">
                            <input type="checkbox" id="cfte-ai-toggle" <?php checked( $ai_reply_enabled ); ?> onchange="cp_toggleAiAssistant(this);" />
                            <span class="cfte-slider"></span>
                        </span>
                    </label>
                </div>

                <p class="cfte-ai-notice">
                    <?php esc_html_e('Privacy Notice: When enabled, clicking "Generate with AI" sends your site name, the Original Submission shown above, and your instructions to the external AI service text.pollinations.ai to generate a draft reply.', 'contact-form-to-email'); ?>
                </p>

                <div id="cfte-ai-controls" class="cfte-ai-controls" style="<?php echo $ai_reply_enabled ? '' : 'display:none;'; ?>">
                    <label for="cfte-ai-instructions" style="font-weight:600;font-size:12.5px;color:var(--cfte-text);display:block;"><?php esc_html_e('AI Assistant Instructions (optional):', 'contact-form-to-email'); ?></label>
                    <div class="cfte-ai-row">
                        <input type="text" id="cfte-ai-instructions" placeholder="<?php esc_attr_e('e.g., Confirm receipt, answer politely, and offer a call on Tuesday at 10 AM', 'contact-form-to-email'); ?>" <?php disabled( ! $ai_reply_enabled ); ?> />
                        <button type="button" class="cfte-btn cfte-btn-soft" id="cfte-btn-ai" onclick="cp_generateAiReply();" <?php disabled( ! $ai_reply_enabled ); ?>>
                            ✨ <?php esc_html_e('Generate with AI', 'contact-form-to-email'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <div class="cfte-modal-field">
                <label for="cfte-reply-subject"><?php esc_html_e('Subject:', 'contact-form-to-email'); ?></label>
                <input type="text" id="cfte-reply-subject" value="Re: <?php echo esc_attr($this->get_option('fp_subject', CP_CFEMAIL_DEFAULT_fp_subject)); ?>" />
            </div>

            <div class="cfte-modal-field">
                <label for="cfte-reply-body"><?php esc_html_e('Your Reply:', 'contact-form-to-email'); ?></label>
                <textarea id="cfte-reply-body" rows="6" placeholder="<?php esc_attr_e('Write your message here...', 'contact-form-to-email'); ?>"></textarea>
            </div>
        </div>

        <div class="cfte-modal-footer">
            <span id="cfte-reply-status"></span>
            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="document.getElementById('cfte-reply-modal').style.display='none';">
                <?php esc_html_e('Cancel', 'contact-form-to-email'); ?>
            </button>
            <button type="button" class="cfte-btn cfte-btn-primary" id="cfte-btn-send" onclick="cp_sendReplyEmail();">
                🚀 <?php esc_html_e('Send Reply', 'contact-form-to-email'); ?>
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var modal = document.getElementById('cfte-reply-modal');
        if (modal && modal.style.display === 'block') {
            modal.style.display = 'none';
        }
    }
});

function cp_openReplyModal(btn) {
    document.getElementById('cfte-reply-msg-id').value = btn.getAttribute('data-id');
    document.getElementById('cfte-reply-to').value = btn.getAttribute('data-email');
    document.getElementById('cfte-reply-original').value = btn.getAttribute('data-message');
    document.getElementById('cfte-reply-body').value = '';
    document.getElementById('cfte-reply-status').innerText = '';
    document.getElementById('cfte-reply-modal').style.display = 'block';
}

function cp_toggleAiAssistant(checkbox) {
    var enabled = checkbox.checked;
    var controls = document.getElementById('cfte-ai-controls');
    var label = document.getElementById('cfte-ai-toggle-label');
    var input = document.getElementById('cfte-ai-instructions');
    var btn = document.getElementById('cfte-btn-ai');
    var status = document.getElementById('cfte-reply-status');

    controls.style.display = enabled ? 'block' : 'none';
    input.disabled = !enabled;
    btn.disabled = !enabled;
    label.innerText = enabled ? 'On' : 'Off';

    $j.post(ajaxurl, {
        action: 'cfte_toggle_ai_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        enabled: enabled ? 1 : 0
    }, function(response) {
        if (!response || !response.success) {
            checkbox.checked = !enabled;
            controls.style.display = !enabled ? 'block' : 'none';
            input.disabled = enabled;
            btn.disabled = enabled;
            label.innerText = !enabled ? 'On' : 'Off';
            status.style.color = '#dc2626';
            status.innerText = (response && response.data) ? response.data : 'Could not save setting.';
        }
    }).fail(function() {
        checkbox.checked = !enabled;
        controls.style.display = !enabled ? 'block' : 'none';
        input.disabled = enabled;
        btn.disabled = enabled;
        label.innerText = !enabled ? 'On' : 'Off';
        status.style.color = '#dc2626';
        status.innerText = 'Request failed while saving AI preference.';
    });
}

function cp_generateAiReply() {
    var toggle = document.getElementById('cfte-ai-toggle');
    var status = document.getElementById('cfte-reply-status');

    if (!toggle || !toggle.checked) {
        status.style.color = '#dc2626';
        status.innerText = 'Please enable the AI Reply Assistant first.';
        return;
    }

    var original = document.getElementById('cfte-reply-original').value;
    var instructions = document.getElementById('cfte-ai-instructions').value;
    var btn = document.getElementById('cfte-btn-ai');

    btn.disabled = true;
    btn.innerText = 'Generating...';
    status.style.color = '#4f46e5';
    status.innerText = 'Contacting AI...';

    $j.post(ajaxurl, {
        action: 'cfte_generate_ai_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        original_message: original,
        instructions: instructions
    }, function(response) {
        btn.disabled = false;
        btn.innerText = '✨ Generate with AI';
        if (response.success) {
            document.getElementById('cfte-reply-body').value = response.data.reply;
            status.style.color = '#059669';
            status.innerText = '✓ Draft generated!';
        } else {
            status.style.color = '#dc2626';
            status.innerText = response.data || 'Failed to generate reply.';
        }
    }).fail(function() {
        btn.disabled = false;
        btn.innerText = '✨ Generate with AI';
        status.style.color = '#dc2626';
        status.innerText = 'Request failed.';
    });
}

function cp_sendReplyEmail() {
    var btn = document.getElementById('cfte-btn-send');
    var status = document.getElementById('cfte-reply-status');

    btn.disabled = true;
    status.style.color = '#4f46e5';
    status.innerText = 'Sending...';

    $j.post(ajaxurl, {
        action: 'cfte_send_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        message_id: document.getElementById('cfte-reply-msg-id').value,
        to_email: document.getElementById('cfte-reply-to').value,
        subject: document.getElementById('cfte-reply-subject').value,
        reply_body: document.getElementById('cfte-reply-body').value
    }, function(response) {
        btn.disabled = false;
        if (response.success) {
            status.style.color = '#059669';
            status.innerText = '✓ ' + response.data;
            setTimeout(function() {
                location.reload();
            }, 900);
        } else {
            status.style.color = '#dc2626';
            status.innerText = response.data || 'Error sending email.';
        }
    }).fail(function() {
        btn.disabled = false;
        status.style.color = '#dc2626';
        status.innerText = 'Server error while sending.';
    });
}
</script>

<?php
function cfte_get_time_field($field)
{
    echo '<select name="'.esc_attr($field).'" style="width:92px;"><option value="">--:--</option>';
    for ($i=0; $i<=23; $i++)
    {
        $h = ($i<10 ? '0' : '') . $i;
        foreach (array('00', '15', '30', '45') as $m) {
            $val = $h . ':' . $m;
            $sel = (!empty($_GET[$field]) && $_GET[$field] == $val) ? ' selected' : '';
            echo '<option value="'.esc_attr($val).'"'.$sel.'>'.esc_html($val).'</option>';
        }
    }
    echo '</select>';
}
?>