<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( !defined('CP_CFEMAIL_AUTH_INCLUDE') ) { echo 'Direct access not allowed.'; exit; } 
 
$this->item = intval($_GET["cal"]);
$edit_id    = isset($_GET["edititem"]) ? intval($_GET["edititem"]) : 0;

$current_user = wp_get_current_user();
$current_user_access = current_user_can('edit_pages');

if ( !is_admin() || (!$current_user_access && !@in_array($current_user->ID, unserialize($this->get_option("cp_user_access","")))))
{
    echo 'Direct access not allowed.';
    exit;
}

global $wpdb;

$settings_saved = ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST[$this->prefix.'_pform_process'] ) );
$nonce          = wp_create_nonce( 'cfte_actions_admin' );

$form_name = $this->get_option('form_name', 'Contact Form');
$msg_row   = null;
if ($edit_id > 0) {
    $msg_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE id=%d", $edit_id ) );
    if ($msg_row && !$this->item) {
        $this->item = intval($msg_row->formid);
        $form_name  = $this->get_option('form_name', 'Contact Form');
    }
}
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
        max-width: 1040px;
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
    .cfte-toast a {
        color: #047857;
        font-weight: 700;
        text-decoration: underline;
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

    /* Info Alert */
    .cfte-alert-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        padding: 13px 18px;
        border-radius: var(--cfte-radius-sm);
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Metadata Summary Strip */
    .cfte-meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .cfte-meta-item {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        padding: 12px 16px;
        box-shadow: var(--cfte-shadow);
    }
    .cfte-meta-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--cfte-text-muted);
        display: block;
        margin-bottom: 4px;
    }
    .cfte-meta-value {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--cfte-text);
        word-break: break-all;
    }

    /* Card Wrapper for the Form */
    .cfte-card {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        box-shadow: var(--cfte-shadow);
        overflow: hidden;
    }
    .cfte-card-header {
        padding: 16px 24px;
        border-bottom: 1px solid var(--cfte-border);
        background: #fcfcfd;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cfte-card-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: var(--cfte-text);
    }
    .cfte-card-body {
        padding: 24px;
    }

    /* Modernizing the Embedded #fbuilder Form inside Admin */
    .cfte-admin-wrap #fbuilder {
        max-width: 100%;
        font-family: inherit;
        color: var(--cfte-text);
    }
    .cfte-admin-wrap #fbuilder .fform h1,
    .cfte-admin-wrap #fbuilder .fform h2 {
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 6px;
        color: var(--cfte-text);
    }
    .cfte-admin-wrap #fbuilder .fields {
        margin-bottom: 18px;
        padding: 4px 0;
    }
    .cfte-admin-wrap #fbuilder .fields > label {
        font-size: 13px;
        font-weight: 600;
        color: var(--cfte-text);
        margin-bottom: 6px;
        display: block;
    }
    .cfte-admin-wrap #fbuilder input[type="text"],
    .cfte-admin-wrap #fbuilder input[type="email"],
    .cfte-admin-wrap #fbuilder input[type="number"],
    .cfte-admin-wrap #fbuilder input[type="password"],
    .cfte-admin-wrap #fbuilder select,
    .cfte-admin-wrap #fbuilder textarea {
        width: 100% !important;
        max-width: 620px;
        padding: 9px 12px !important;
        font-size: 13.5px !important;
        line-height: 1.4 !important;
        color: var(--cfte-text) !important;
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: var(--cfte-radius-sm) !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-shadow: none !important;
    }
    .cfte-admin-wrap #fbuilder input[type="text"]:focus,
    .cfte-admin-wrap #fbuilder input[type="email"]:focus,
    .cfte-admin-wrap #fbuilder input[type="number"]:focus,
    .cfte-admin-wrap #fbuilder select:focus,
    .cfte-admin-wrap #fbuilder textarea:focus {
        border-color: var(--cfte-primary) !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
        outline: none !important;
    }
    .cfte-admin-wrap .pbSubmit,
    .cfte-admin-wrap .cp_subbtn {
        /* Removed display !important so the JS can hide the duplicate button */
        padding: 10px 22px !important;
        background: var(--cfte-primary) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: var(--cfte-radius-sm) !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        box-shadow: 0 1px 2px rgba(79, 70, 229, 0.25) !important;
        transition: all 0.15s ease !important;
        margin-top: 8px !important;
    }
    
    .cfte-admin-wrap .pbSubmit:hover,
    .cfte-admin-wrap .cp_subbtn:hover {
        background: var(--cfte-primary-hover) !important;
        transform: translateY(-1px);
    }
    .cfte-admin-wrap .pbSubmit:hover,
    .cfte-admin-wrap .cp_subbtn:hover {
        background: var(--cfte-primary-hover) !important;
        transform: translateY(-1px);
    }
</style>

<div class="wrap cfte-admin-wrap" id="ahbadminedititem">

    <?php if ( $settings_saved ) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>
            ✅ <strong><?php esc_html_e('Message updated successfully!', 'contact-form-to-email'); ?></strong>
            <?php esc_html_e('You can review all records in the', 'contact-form-to-email'); ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'&cal='.$this->item.'&list=1')); ?>"><?php esc_html_e('Messages List', 'contact-form-to-email'); ?></a>.
        </span>
        <button type="button" class="cfte-btn cfte-btn-secondary" style="padding:4px 10px;font-size:11px;" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-header-left">
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'&cal='.$this->item.'&list=1')); ?>" class="cfte-back-btn">
                &larr; <?php esc_html_e('Back to Messages List', 'contact-form-to-email'); ?>
            </a>
            <div class="cfte-title-group">
                <h1>
                    ✏️ <?php esc_html_e('Edit Message', 'contact-form-to-email'); ?>
                    <?php if ($edit_id > 0) : ?>
                        <span class="cfte-badge">#<?php echo intval($edit_id); ?></span>
                    <?php endif; ?>
                </h1>
                <p class="cfte-subtitle"><?php echo esc_html($form_name); ?> &mdash; <?php esc_html_e('Modify submitted field values from the administration area', 'contact-form-to-email'); ?></p>
            </div>
        </div>

        <div class="cfte-header-actions">
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'&cal='.$this->item)); ?>" class="cfte-btn cfte-btn-secondary">
                ⚙️ <?php esc_html_e('Form Settings', 'contact-form-to-email'); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter)); ?>" class="cfte-btn cfte-btn-secondary">
                🗂️ <?php esc_html_e('All Forms', 'contact-form-to-email'); ?>
            </a>
        </div>
    </div>

    <?php if ($msg_row) : ?>
    <!-- Submission Metadata Summary -->
    <div class="cfte-meta-grid">
        <div class="cfte-meta-item">
            <span class="cfte-meta-label"><?php esc_html_e('Submission ID', 'contact-form-to-email'); ?></span>
            <span class="cfte-meta-value">#<?php echo intval($msg_row->id); ?></span>
        </div>
        <div class="cfte-meta-item">
            <span class="cfte-meta-label"><?php esc_html_e('Date Received', 'contact-form-to-email'); ?></span>
            <span class="cfte-meta-value"><?php echo esc_html(substr($msg_row->time, 0, 16)); ?></span>
        </div>
        <div class="cfte-meta-item">
            <span class="cfte-meta-label"><?php esc_html_e('Recipient / Sender Email', 'contact-form-to-email'); ?></span>
            <span class="cfte-meta-value"><?php echo !empty($msg_row->notifyto) ? esc_html($msg_row->notifyto) : '—'; ?></span>
        </div>
        <div class="cfte-meta-item">
            <span class="cfte-meta-label"><?php esc_html_e('IP Address', 'contact-form-to-email'); ?></span>
            <span class="cfte-meta-value"><?php echo (!empty($msg_row->ipaddr) && $msg_row->ipaddr !== '-') ? esc_html($msg_row->ipaddr) : '—'; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <div class="cfte-alert-info">
        <span>ℹ️</span>
        <div>
            <?php esc_html_e('This page allows administrators to edit submissions directly. Security captcha and payment gateways are automatically bypassed so you can update records effortlessly.', 'contact-form-to-email'); ?>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="cfte-card">
        <div class="cfte-card-header">
            <h3 class="cfte-card-title">📝 <?php esc_html_e('Submission Fields & Administrator Options', 'contact-form-to-email'); ?></h3>
        </div>
        <div class="cfte-card-body">
            <?php echo $this->filter_content(array('id' => $this->item, 'prefill' => $edit_id)); ?>
        </div>
    </div>

</div>