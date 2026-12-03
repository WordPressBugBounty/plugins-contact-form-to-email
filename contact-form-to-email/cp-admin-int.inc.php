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
if ( $this->item <= 0 ) {
    echo 'Direct access not allowed.';
    exit;
}

$nonce = wp_create_nonce( 'cfpoll_update_actions_post_' . intval($this->item) );
    
if (!defined('CP_CFEMAIL_DEFAULT_fp_from_email'))
    define('CP_CFEMAIL_DEFAULT_fp_from_email', $this->get_default_from_email() );
if (!defined('CP_CFEMAIL_DEFAULT_fp_destination_emails'))
    define('CP_CFEMAIL_DEFAULT_fp_destination_emails', $this->get_default_destination_email() );

$settings_saved = ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST[$this->prefix.'_post_options'] ) );
$form_name      = $this->get_option('form_name', 'Contact Form');
$shortcode_str  = '[' . $this->shorttag . ' id="' . intval($this->item) . '"]';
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
        max-width: 1280px;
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
    .cfte-id-badge {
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
    .cfte-shortcode-pill {
        display: inline-flex;
        align-items: center;
        background: var(--cfte-bg);
        border: 1px dashed #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        padding: 6px 10px;
        font-size: 12px;
        color: var(--cfte-text-muted);
        gap: 8px;
    }
    .cfte-shortcode-pill code {
        background: transparent;
        color: var(--cfte-text);
        font-weight: 600;
        padding: 0;
    }
    .cfte-copy-btn {
        background: #ffffff;
        border: 1px solid var(--cfte-border);
        border-radius: 6px;
        padding: 3px 8px;
        font-size: 11px;
        font-weight: 600;
        color: var(--cfte-primary);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cfte-copy-btn:hover {
        background: var(--cfte-primary);
        color: #ffffff;
        border-color: var(--cfte-primary);
    }

    /* Buttons */
    .cfte-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 15px;
        border-radius: var(--cfte-radius-sm);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        border: 1px solid transparent;
        line-height: 1.2;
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
    .cfte-btn-soft {
        background: var(--cfte-primary-light);
        border-color: #c7d2fe;
        color: var(--cfte-primary);
    }
    .cfte-btn-soft:hover {
        background: var(--cfte-primary);
        color: #ffffff;
        border-color: var(--cfte-primary);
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

    /* Navigation Tabs */
    .cfte-tabs-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        padding: 8px;
        border-radius: var(--cfte-radius);
        margin-bottom: 24px;
        box-shadow: var(--cfte-shadow);
        flex-wrap: wrap;
    }
    .cfte-tabs-list {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .cfte-tab-trigger {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: var(--cfte-radius-sm);
        border: none;
        background: transparent;
        color: var(--cfte-text-muted);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cfte-tab-trigger:hover {
        color: var(--cfte-text);
        background: var(--cfte-bg);
    }
    .cfte-tab-trigger.ahb-step-active {
        background: var(--cfte-primary);
        color: #ffffff;
        box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2);
    }
    .cfte-view-mode-btn {
        font-size: 12px;
        color: var(--cfte-text-muted);
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        padding: 7px 12px;
        border-radius: var(--cfte-radius-sm);
        cursor: pointer;
        font-weight: 500;
    }
    .cfte-view-mode-btn:hover {
        color: var(--cfte-text);
        border-color: #cbd5e1;
    }

    /* Tab Panels & Cards */
    .ahb-adintsection {
        display: none;
    }
    .ahb-adintsection.ahb-adintsection-active,
    .cfte-show-all .ahb-adintsection {
        display: block;
        animation: cfteFadeIn 0.2s ease-out;
    }
    @keyframes cfteFadeIn {
        from { opacity: 0; transform: translateY(4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .cfte-card {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        box-shadow: var(--cfte-shadow);
        margin-bottom: 24px;
        overflow: hidden;
    }
    .cfte-card-header {
        padding: 18px 24px;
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
        font-size: 16px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .cfte-card-desc {
        margin: 3px 0 0;
        font-size: 13px;
        color: var(--cfte-text-muted);
        font-weight: 400;
    }
    .cfte-card-body {
        padding: 24px;
    }

    /* Section Dividers */
    .cfte-section-divider {
        margin: 26px 0 18px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--cfte-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cfte-section-divider:first-child {
        margin-top: 0;
    }
    .cfte-section-divider h4 {
        margin: 0;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--cfte-primary);
    }

    /* Form Grid & Controls */
    .cfte-grid {
        display: grid;
        gap: 20px;
        margin-bottom: 20px;
    }
    .cfte-grid:last-child {
        margin-bottom: 0;
    }
    .cfte-cols-2 { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
    .cfte-cols-3 { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .cfte-cols-4 { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }

    .cfte-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .cfte-field label,
    .cfte-label {
        font-size: 13px;
        font-weight: 600;
        color: var(--cfte-text);
        display: block;
    }
    .cfte-help {
        font-size: 12px;
        color: var(--cfte-text-muted);
        line-height: 1.45;
        margin-top: 2px;
    }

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
        height: auto;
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
    .cfte-admin-wrap input[type="color"] {
        height: 38px;
        width: 90px;
        padding: 2px;
        border: 1px solid #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        background: #ffffff;
        cursor: pointer;
    }

    /* Alert / Info Callouts */
    .cfte-alert {
        padding: 14px 18px;
        border-radius: var(--cfte-radius-sm);
        font-size: 13px;
        line-height: 1.5;
        margin: 16px 0;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .cfte-alert-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
    }
    .cfte-alert-warning {
        background: var(--cfte-warning-bg);
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .cfte-subbox {
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        padding: 18px;
        margin-top: 14px;
    }

    /* Form Builder Modernization */
    .cfte-builder-wrap .form-builder {
        background: var(--cfte-bg) !important;
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        
        min-width: 100% !important;
    }

    /* Visual Field Width Picker inside Form Builder */
    .cfte-width-picker {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        margin-top: 6px;
    }
    .cfte-width-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        padding: 7px 6px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        line-height: 1.2;
    }
    .cfte-width-btn:hover {
        border-color: var(--cfte-primary);
        color: var(--cfte-primary);
        background: var(--cfte-primary-light);
    }
    .cfte-width-btn.is-active {
        background: var(--cfte-primary);
        border-color: var(--cfte-primary);
        color: #ffffff;
        box-shadow: 0 1px 3px rgba(79, 70, 229, 0.25);
    }
    .cfte-width-bar {
        display: flex;
        gap: 2px;
        width: 28px;
        height: 6px;
    }
    .cfte-width-bar span {
        flex: 1;
        background: currentColor;
        border-radius: 2px;
        opacity: 0.75;
    }
    .cfte-width-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: #eef2ff;
        color: #4f46e5;
        border: 1px solid #c7d2fe;
    }

    /* Pro Upgrade Banner inside Builder */
    .cfte-pro-banner {
        background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
        border: 1px solid #c7d2fe;
        border-radius: var(--cfte-radius);
        padding: 20px 24px;
        margin-top: 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }
    .cfte-pro-banner h4 {
        margin: 0 0 6px;
        font-size: 15px;
        color: var(--cfte-text);
    }
    .cfte-pro-banner ul {
        margin: 8px 0 0;
        padding-left: 18px;
        font-size: 13px;
        color: var(--cfte-text-muted);
    }
    .cfte-pro-banner li {
        margin-bottom: 4px;
    }

    /* Step Navigation Bar inside Cards */
    .cfte-step-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 18px;
        margin-top: 20px;
        border-top: 1px solid var(--cfte-border);
    }

    /* Sticky Bottom Action Bar */
    .cfte-sticky-footer {
        position: sticky;
        bottom: 16px;
        z-index: 90;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(8px);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        padding: 14px 24px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 28px;
    }
    .cfte-footer-links {
        display: flex;
        align-items: center;
        gap: 16px;
        font-size: 13px;
        color: var(--cfte-text-muted);
    }
    .cfte-footer-links a {
        color: var(--cfte-primary);
        text-decoration: none;
        font-weight: 500;
    }
    .cfte-footer-links a:hover {
        text-decoration: underline;
    }
</style>

<div class="wrap cfte-admin-wrap" id="cfteAdminApp">

    <?php if ( $settings_saved ) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>✅ <strong><?php esc_html_e('Settings saved!', 'contact-form-to-email'); ?></strong> <?php esc_html_e('Your contact form configuration has been updated.', 'contact-form-to-email'); ?></span>
        <button type="button" class="cfte-copy-btn" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php elseif ( isset( $_GET['created'] ) && $_GET['created'] == '1' ) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>🎉 <strong><?php esc_html_e('New form created!', 'contact-form-to-email'); ?></strong> <?php esc_html_e('Customize your fields and email settings below, then click Save & Publish.', 'contact-form-to-email'); ?></span>
        <button type="button" class="cfte-copy-btn" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <form method="post" action="" name="cpformconf" id="cpformconf"> 
        <input name="<?php echo esc_attr($this->prefix); ?>_post_options" type="hidden" value="1" />
        <input name="rsave" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
        <input name="<?php echo esc_attr($this->prefix); ?>_id" type="hidden" value="<?php echo intval($this->item); ?>" />

        <!-- Top SaaS Header -->
        <div id="topadminsection" class="cfte-header">
            <div class="cfte-header-left">
                <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter)); ?>" class="cfte-back-btn">
                    &larr; <?php esc_html_e('All Forms', 'contact-form-to-email'); ?>
                </a>
                <div class="cfte-title-group">
                    <h1>
                        <?php echo esc_html($form_name); ?>
                        <span class="cfte-id-badge">ID #<?php echo intval($this->item); ?></span>
                    </h1>
                    <p class="cfte-subtitle"><?php echo esc_html($this->plugin_name); ?> &mdash; <?php esc_html_e('Configure Form Builder, Email Routing & Anti-Spam', 'contact-form-to-email'); ?></p>
                </div>
            </div>

            <div class="cfte-header-actions">
                <div class="cfte-shortcode-pill" title="Click Copy to paste this shortcode on any page or post">
                    <code><?php echo esc_html($shortcode_str); ?></code>
                    <button type="button" class="cfte-copy-btn" onclick="cfteCopyShortcode(this, '<?php echo esc_js($shortcode_str); ?>')">Copy</button>
                </div>
                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&list=1" class="cfte-btn cfte-btn-secondary">
                    📩 <?php esc_html_e('Messages', 'contact-form-to-email'); ?>
                </a>
                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&report=1" class="cfte-btn cfte-btn-secondary">
                    📊 <?php esc_html_e('Stats', 'contact-form-to-email'); ?>
                </a>
                <button type="submit" name="savekeep" class="cfte-btn cfte-btn-primary">
                    💾 <?php esc_html_e('Save Changes', 'contact-form-to-email'); ?>
                </button>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="cfte-tabs-bar">
            <div class="cfte-tabs-list" role="tablist">
                <button type="button" class="cfte-tab-trigger ahb-step ahb-step-active" data-step="1">
                    🎨 1. <?php esc_html_e('Form Builder', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="2">
                    ✉️ 2. <?php esc_html_e('Email Settings', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="3">
                    🤝 3. <?php esc_html_e('Autoreply to Customer', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="4">
                    🔤 4. <?php esc_html_e('Texts & Validation', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="5">
                    🛡️ 5. <?php esc_html_e('Antispam & Security', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="6">
                    📈 6. <?php esc_html_e('Reports', 'contact-form-to-email'); ?>
                </button>
            </div>
            <button type="button" class="cfte-view-mode-btn" id="cfteToggleAllBtn" onclick="cfteToggleAllSections()">
                <?php esc_html_e('Show All Sections', 'contact-form-to-email'); ?>
            </button>
        </div>

        <div class="ahb-adintsection-container">

            <!-- ==========================================
                 STEP 1: FORM BUILDER
                 ========================================== -->
            <div class="ahb-adintsection ahb-adintsection-active" data-step="1">
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🎨 <?php esc_html_e('Visual Form Builder', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Drag, drop, and configure fields for your contact form.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body cfte-builder-wrap">
                        <input type="hidden" name="form_structure_control" id="form_structure_control" value="&quot;&quot;&quot;&quot;&quot;&quot;" />
                        <input type="hidden" name="form_structure" id="form_structure" size="180" value="<?php echo str_replace('"','&quot;',str_replace("\r","",str_replace("\n","",esc_attr($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)))))); ?>" />             
                            
                        <script type="text/javascript">                 
                        if (typeof jQuery === "undefined") {
                            document.write ("<"+"script type='text/javascript' src='https://ajax.googleapis.com/ajax/libs/jquery/1.7.2/jquery.min.js'></"+"script>");
                            document.write ("<"+"script type='text/javascript' src='https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.20/jquery-ui.min.js'></"+"script>");
                        }
                        $easyFormQuery = jQuery.noConflict();
                        if (typeof $easyFormQuery == 'undefined')
                        {
                            document.write ("<"+"script type='text/javascript' src='<?php echo plugins_url('js/jquery.validate.js', __FILE__); ?>'></"+"script>");         
                            document.write ("<"+"script type='text/javascript' src='<?php echo plugins_url('js/fbuilderf.jquery.js?nc=1', __FILE__); ?>'></"+"script>");         
                        } 
                        </script> 
                                
                        <script>
                        jQuery(window).on('load', function(){
                            $easyFormQuery(document).ready(function() {
                                var f = $easyFormQuery("#fbuilder").CFTEfbuilder();
                                window.cfteFBuilderInstance = f;
                                f.fBuild.loadData("form_structure");


                            });
                        });
                        </script>
                        
                        <div style="background:#fafafa;min-width:600px;" class="form-builder">
                            <div class="column width50">
                                <div id="tabs">
                                    <ul>
                                        <li><a href="#tabs-1"><?php esc_html_e('Add a Field', 'contact-form-to-email'); ?></a></li>
                                        <li><a href="#tabs-2"><?php esc_html_e('Field Settings', 'contact-form-to-email'); ?></a></li>
                                        <li><a href="#tabs-3"><?php esc_html_e('Form Settings', 'contact-form-to-email'); ?></a></li>
                                    </ul>
                                    <div id="tabs-1"></div>
                                    <div id="tabs-2"></div>
                                    <div id="tabs-3"></div>
                                </div>	
                            </div>
                            <div class="columnr width50 padding10" id="fbuilder">
                                <div id="formheader"></div>
                                <div id="fieldlist"></div>
                            </div>
                            <div class="clearer"></div>
                        </div>        
                    
                        <div class="cfte-pro-banner">
                            <div style="flex:1;min-width:280px;">
                                <h4>⚡ <?php esc_html_e('Unlock the Full Visual Form Builder', 'contact-form-to-email'); ?></h4>
                                <div style="font-size:13px;color:var(--cfte-text-muted);">
                                    <?php esc_html_e('This version includes Single Line Text, Email, Textarea, and Acceptance Checkbox. Upgrade to unlock:', 'contact-form-to-email'); ?>
                                </div>
                                <ul>
                                    <li><strong>Conditional Logic:</strong> Hide or show fields dynamically based on user selections.</li>
                                    <li><strong>File Uploads, Datepickers, Multi-Page Forms</strong> &amp; Sidebar Widget support.</li>
                                    <li><strong>Payment &amp; Booking Integration:</strong> Stripe, PayPal, Square, Authorize.net, Mollie/iDeal, RedSys &amp; more.</li>
                                    <li><strong>All Pro Add-ons:</strong> Digital Signatures, Price Calculations, reCAPTCHA/Turnstile, MailChimp &amp; SMS.</li>
                                </ul>
                            </div>
                            <div>
                                <button type="button" class="cfte-btn cfte-btn-primary" onclick="window.open('https://form2email.dwbooster.com/download?src=activatebtn');">
                                    🚀 <?php esc_html_e('Activate Full Form Builder', 'contact-form-to-email'); ?>
                                </button>
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <span></span>
                            <button type="button" class="cfte-btn cfte-btn-soft" onclick="ahbGoToStep(2);">
                                <?php esc_html_e('Next Step: Email Settings', 'contact-form-to-email'); ?> &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 STEP 2: EMAIL SETTINGS & SUBMISSION ACTION
                 ========================================== -->
            <div class="ahb-adintsection" data-step="2">
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">📩 <?php esc_html_e('Email Delivery & Routing Settings', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Configure sender headers, recipient email addresses, and test your server email deliverability.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">
                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Send email "From"', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('fp_emailfrommethod', "fixed"); ?>
                                <select name="fp_emailfrommethod">
                                    <option value="fixed"<?php if ($option == 'fixed') echo ' selected'; ?>><?php esc_html_e('Fixed email address below (Recommended)', 'contact-form-to-email'); ?></option>
                                    <option value="customer"<?php if ($option == 'customer') echo ' selected'; ?>><?php esc_html_e('Customer email address submitted', 'contact-form-to-email'); ?></option>
                                </select>
                                <span class="cfte-help"><?php esc_html_e('"Fixed email" sets the customer address as Reply-To so you can still hit Reply while avoiding strict mail server blocks.', 'contact-form-to-email'); ?></span>
                            </div>

                            <div class="cfte-field">
                                <label for="fp_from_email"><?php esc_html_e('"From" email', 'contact-form-to-email'); ?></label>
                                <input required type="text" name="fp_from_email" id="fp_from_email" size="40" value="<?php echo esc_attr($this->get_option('fp_from_email', CP_CFEMAIL_DEFAULT_fp_from_email)); ?>" />
                                <span class="cfte-help">Example: admin@<?php echo esc_html(str_replace('www.','',$_SERVER["HTTP_HOST"])); ?></span>
                            </div>

                            <div class="cfte-field">
                                <label for="fp_destination_emails"><?php esc_html_e('Destination / Administrator email(s)', 'contact-form-to-email'); ?></label>
                                <input required type="text" name="fp_destination_emails" id="fp_destination_emails" size="40" value="<?php echo esc_attr($this->get_option('fp_destination_emails', CP_CFEMAIL_DEFAULT_fp_destination_emails)); ?>" />
                                <span class="cfte-help"><?php esc_html_e('Email(s) that will receive the notification. Comma-separated for multiple.', 'contact-form-to-email'); ?></span>
                            </div>
                        </div>

                        <div class="cfte-alert cfte-alert-warning">
                            <span>💡</span>
                            <div>
                                <strong><?php esc_html_e('Deliverability Best Practice:', 'contact-form-to-email'); ?></strong>
                                <?php esc_html_e('Use a "From" email address belonging to your website domain', 'contact-form-to-email'); ?>
                                (e.g., <code>admin@<?php echo esc_html(str_replace('www.','',$_SERVER["HTTP_HOST"])); ?></code>)
                                <?php esc_html_e('rather than @gmail.com, @hotmail.com, or @aol.com to prevent spam filters from blocking your notifications.', 'contact-form-to-email'); ?>
                            </div>
                        </div>

                        <!-- Diagnostic Tool -->
                        <div class="cfte-subbox">
                            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                                <div>
                                    <strong style="font-size:13.5px;display:block;"><?php esc_html_e('🩺 Email Deliverability Diagnostic & Test', 'contact-form-to-email'); ?></strong>
                                    <span class="cfte-help"><?php esc_html_e('Verify SMTP status, domain alignment, SPF/DMARC/MX records, and send a live test email.', 'contact-form-to-email'); ?></span>
                                </div>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <span id="diag-loader" class="spinner" style="float:none;margin:0;"></span>
                                    <button id="run-diagnostic-btn" type="button" class="cfte-btn cfte-btn-soft">
                                        🔍 <?php esc_html_e('Run Diagnostic & Send Test', 'contact-form-to-email'); ?>
                                    </button>
                                </div>
                            </div>
                            <div id="diagnostic-results-container" style="margin-top: 16px; display: none;"></div>
                        </div>

                        <script type="text/javascript">
                        jQuery(document).ready(function($) {
                            $('#run-diagnostic-btn').on('click', function(e) {
                                e.preventDefault();
                                
                                var fromEmail = $('#fp_from_email').val();
                                var toEmail = $('#fp_destination_emails').val();
                                var $results = $('#diagnostic-results-container');
                                var $loader = $('#diag-loader');

                                if(!toEmail) { alert('Please enter a destination email.'); return; }

                                $loader.addClass('is-active');
                                $results.fadeOut();

                                $.ajax({
                                    url: ajaxurl,
                                    type: 'POST',
                                    data: {
                                        action: 'run_email_diagnostic',
                                        nonce: '<?php echo wp_create_nonce("email_diag_nonce"); ?>',
                                        from_email: fromEmail,
                                        to_email: toEmail
                                    },
                                    success: function(response) {
                                        $loader.removeClass('is-active');
                                        if(response.success) {
                                            $results.html(response.data.html).fadeIn();
                                        } else {
                                            $results.html('<div class="cfte-alert cfte-alert-warning">' + response.data + '</div>').fadeIn();
                                        }
                                    }
                                });
                            });
                        });
                        </script>

                        <!-- Submission Action -->
                        <div class="cfte-section-divider">
                            <h4><?php esc_html_e('On Submit Action & Confirmation', 'contact-form-to-email'); ?></h4>
                        </div>

                        <div class="cfte-grid cfte-cols-2">
                            <div class="cfte-field">
                                <label><?php esc_html_e('On submit action', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('onsubmitaction', '3'); ?>
                                <select name="onsubmitaction" onchange="javascript:fte_action_display();">
                                    <option value="0"<?php if ($option == '0' || $option == '') echo ' selected'; ?>><?php esc_html_e('Redirect to a "Thank you" page', 'contact-form-to-email'); ?></option>
                                    <option value="1"<?php if ($option == '1') echo ' selected'; ?>><?php esc_html_e('Stay on page, display classic JavaScript alert box', 'contact-form-to-email'); ?></option>
                                    <option value="2"<?php if ($option == '2') echo ' selected'; ?>><?php esc_html_e('Stay on page, display jQuery dialog with message', 'contact-form-to-email'); ?></option>
                                    <option value="3"<?php if ($option == '3') echo ' selected'; ?>><?php esc_html_e('Replace form in-place with a thank you message', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>

                            <div class="cfte-field" id="opthank">
                                <label><?php esc_html_e('Thank you page URL (after sending the message)', 'contact-form-to-email'); ?></label>
                                <input type="text" name="fp_return_page" size="70" value="<?php echo esc_attr($this->get_option('fp_return_page', CP_CFEMAIL_DEFAULT_fp_return_page)); ?>" />
                            </div>

                            <div class="cfte-field" id="opmsg">
                                <label><?php esc_html_e('Message to display after submission', 'contact-form-to-email'); ?></label>
                                <textarea name="fp_return_message" cols="80" rows="2"><?php echo esc_textarea($this->get_option('fp_return_message', 'Your message has been successfully sent. Thank you!')); ?></textarea>
                            </div>
                        </div>

                        <!-- Admin Notification Message -->
                        <div class="cfte-section-divider">
                            <h4><?php esc_html_e('Notification Email to Administrator', 'contact-form-to-email'); ?></h4>
                        </div>

                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Enable notification email to administrator?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('fp_enableemail', 'true'); ?>
                                <select name="fp_enableemail" onchange="javascript:fte_enable_display();">
                                    <option value="true"<?php if ($option != 'false') echo ' selected'; ?>><?php esc_html_e('Yes', 'contact-form-to-email'); ?></option>
                                    <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>

                            <div class="cfte-field" id="fpemail2">
                                <label><?php esc_html_e('Include additional information (IP, Server Time)?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('fp_inc_additional_info', CP_CFEMAIL_DEFAULT_fp_inc_additional_info); ?>
                                <select name="fp_inc_additional_info">
                                    <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes', 'contact-form-to-email'); ?></option>
                                    <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>

                            <div class="cfte-field" id="fpemail3">
                                <label><?php esc_html_e('Email format?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('fp_emailformat', CP_CFEMAIL_DEFAULT_email_format); ?>
                                <select name="fp_emailformat">
                                    <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)', 'contact-form-to-email'); ?></option>
                                    <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cfte-grid" id="fpemail1">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Email subject', 'contact-form-to-email'); ?></label>
                                <input type="text" name="fp_subject" size="70" value="<?php echo esc_attr($this->get_option('fp_subject', CP_CFEMAIL_DEFAULT_fp_subject)); ?>" />
                            </div>
                        </div>

                        <div class="cfte-grid" id="fpemail4">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Message', 'contact-form-to-email'); ?></label>
                                <textarea name="fp_message" rows="6" cols="80"><?php echo esc_textarea($this->get_option('fp_message', CP_CFEMAIL_DEFAULT_fp_message)); ?></textarea>
                                <span class="cfte-help"><?php esc_html_e('Use the tag <%INFO%> to include all submitted form values, or <%fieldname1%> for specific fields.', 'contact-form-to-email'); ?></span>
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="ahbGoToStep(1);">
                                &larr; <?php esc_html_e('Previous: Form Builder', 'contact-form-to-email'); ?>
                            </button>
                            <button type="button" class="cfte-btn cfte-btn-soft" onclick="ahbGoToStep(3);">
                                <?php esc_html_e('Next Step: Autoreply to Customer', 'contact-form-to-email'); ?> &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 STEP 3: AUTOREPLY TO CUSTOMER
                 ========================================== -->
            <div class="ahb-adintsection" data-step="3">
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🤝 <?php esc_html_e('Autoreply / Confirmation Email to Customer', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Send an automatic confirmation or thank-you email to the person who submitted the form.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">
                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Send confirmation/thank you message to user?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('cu_enable_copy_to_user', CP_CFEMAIL_DEFAULT_cu_enable_copy_to_user); ?>
                                <select name="cu_enable_copy_to_user">
                                    <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes', 'contact-form-to-email'); ?></option>
                                    <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>

                            <div class="cfte-field">
                                <label for="cu_user_email_field"><?php esc_html_e('Email field on the form', 'contact-form-to-email'); ?></label>
                                <select id="cu_user_email_field" name="cu_user_email_field" def="<?php echo esc_attr($this->get_option('cu_user_email_field', CP_CFEMAIL_DEFAULT_cu_user_email_field)); ?>"></select>
                            </div>

                            <div class="cfte-field">
                                <label><?php esc_html_e('Email format?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('cu_emailformat', CP_CFEMAIL_DEFAULT_email_format); ?>
                                <select name="cu_emailformat">
                                    <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)', 'contact-form-to-email'); ?></option>
                                    <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cfte-grid">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Email subject', 'contact-form-to-email'); ?></label>
                                <input type="text" name="cu_subject" size="70" value="<?php echo esc_attr($this->get_option('cu_subject', CP_CFEMAIL_DEFAULT_cu_subject)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label><?php esc_html_e('Message', 'contact-form-to-email'); ?></label>
                                <textarea name="cu_message" rows="6" cols="80"><?php echo esc_textarea($this->get_option('cu_message', CP_CFEMAIL_DEFAULT_cu_message)); ?></textarea>
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="ahbGoToStep(2);">
                                &larr; <?php esc_html_e('Previous: Email Settings', 'contact-form-to-email'); ?>
                            </button>
                            <button type="button" class="cfte-btn cfte-btn-soft" onclick="ahbGoToStep(4);">
                                <?php esc_html_e('Next Step: Texts & Validation', 'contact-form-to-email'); ?> &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 STEP 4: TEXTS & VALIDATION
                 ========================================== -->
            <div class="ahb-adintsection" data-step="4">
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🔘 <?php esc_html_e('Submit & Navigation Buttons', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Customize button labels and pagination text displayed on the public form.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">
                        <div class="cfte-grid cfte-cols-4">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Submit button label (text):', 'contact-form-to-email'); ?></label>
                                <input type="text" name="vs_text_submitbtn" size="40" value="<?php $label = esc_attr($this->get_option('vs_text_submitbtn', 'Submit')); echo ($label==''?'Submit':$label); ?>" />
                            </div>
                            <div class="cfte-field cftesoft">
                                <label><?php esc_html_e('Previous button label (text):', 'contact-form-to-email'); ?></label>
                                <input type="text" name="vs_text_previousbtn" size="40" value="<?php $label = esc_attr($this->get_option('vs_text_previousbtn', 'Previous')); echo ($label==''?'Previous':$label); ?>" />
                            </div>
                            <div class="cfte-field cftesoft">
                                <label><?php esc_html_e('Next button label (text):', 'contact-form-to-email'); ?></label>
                                <input type="text" name="vs_text_nextbtn" size="40" value="<?php $label = esc_attr($this->get_option('vs_text_nextbtn', 'Next')); echo ($label==''?'Next':$label); ?>" />
                            </div>
                            <div class="cfte-field cftesoft">
                                <label><?php esc_html_e('Page {0} of {0} (text):', 'contact-form-to-email'); ?></label>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <input type="text" name="vs_text_page" size="6" value="<?php $label = esc_attr($this->get_option('vs_text_page', 'Page')); echo ($label==''?'Page':$label); ?>" />
                                    <span>X</span>
                                    <input type="text" name="vs_text_of" size="3" value="<?php $label = esc_attr($this->get_option('vs_text_of', 'of')); echo ($label==''?'of':$label); ?>" />
                                    <span>Y</span>
                                </div>
                            </div>
                        </div>

                        <div class="cfte-alert cfte-alert-info" style="margin-bottom:0;">
                            <span>💡</span>
                            <div>
                                The <code>class="pbSubmit"</code> can be used to modify the button styles in the <a href="?page=cp_contactformtoemail&edit=1&cal=<?php echo intval($this->item); ?>&item=css">CSS Customization Area</a>. For general CSS styling examples, <a href="https://form2email.dwbooster.com/faq#q82" target="_blank">check this FAQ</a>.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">⚠️ <?php esc_html_e('Validation Messages', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Customize error messages displayed when required or formatted fields fail validation.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">
                        <?php $option = $this->get_option('vs_use_validation', CP_CFEMAIL_DEFAULT_vs_use_validation); ?>
                        <input type="hidden" name="vs_use_validation" value="<?php echo esc_attr($option); ?>" />

                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label>"is required" text:</label>
                                <input type="text" required name="vs_text_is_required" size="40" value="<?php echo esc_attr($this->get_option('vs_text_is_required', CP_CFEMAIL_DEFAULT_vs_text_is_required)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"is email" text:</label>
                                <input type="text" required name="vs_text_is_email" size="50" value="<?php echo esc_attr($this->get_option('vs_text_is_email', CP_CFEMAIL_DEFAULT_vs_text_is_email)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"is valid captcha" text:</label>
                                <input type="text" name="cv_text_enter_valid_captcha" size="50" value="<?php echo esc_attr($this->get_option('cv_text_enter_valid_captcha', CP_CFEMAIL_DEFAULT_cv_text_enter_valid_captcha)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"is valid date (mm/dd/yyyy)" text:</label>
                                <input type="text" name="vs_text_datemmddyyyy" size="50" value="<?php echo esc_attr($this->get_option('vs_text_datemmddyyyy', CP_CFEMAIL_DEFAULT_vs_text_datemmddyyyy)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"is valid date (dd/mm/yyyy)" text:</label>
                                <input type="text" name="vs_text_dateddmmyyyy" size="50" value="<?php echo esc_attr($this->get_option('vs_text_dateddmmyyyy', CP_CFEMAIL_DEFAULT_vs_text_dateddmmyyyy)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"is number" text:</label>
                                <input type="text" name="vs_text_number" size="50" value="<?php echo esc_attr($this->get_option('vs_text_number', CP_CFEMAIL_DEFAULT_vs_text_number)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"only digits" text:</label>
                                <input type="text" name="vs_text_digits" size="50" value="<?php echo esc_attr($this->get_option('vs_text_digits', CP_CFEMAIL_DEFAULT_vs_text_digits)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"under maximum" text:</label>
                                <input type="text" name="vs_text_max" size="50" value="<?php echo esc_attr($this->get_option('vs_text_max', CP_CFEMAIL_DEFAULT_vs_text_max)); ?>" />
                            </div>
                            <div class="cfte-field">
                                <label>"over minimum" text:</label>
                                <input type="text" name="vs_text_min" size="50" value="<?php echo esc_attr($this->get_option('vs_text_min', CP_CFEMAIL_DEFAULT_vs_text_min)); ?>" />
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="ahbGoToStep(3);">
                                &larr; <?php esc_html_e('Previous: Autoreply', 'contact-form-to-email'); ?>
                            </button>
                            <button type="button" class="cfte-btn cfte-btn-soft" onclick="ahbGoToStep(5);">
                                <?php esc_html_e('Next Step: Antispam & Security', 'contact-form-to-email'); ?> &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 STEP 5: ANTISPAM & SECURITY
                 ========================================== -->
            <div class="ahb-adintsection" data-step="5">
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🤖 <?php esc_html_e('Invisible "Intelligent" Spam Prevention', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Protect your form silently using honeypots, nonces, and smart anti-bot scripts without inconveniencing users.', 'contact-form-to-email'); ?></p>
                        </div>
                        <div style="min-width:200px;">
                            <?php $option = $this->get_option('cv_enable_captchaintelligent', CP_CFEMAIL_DEFAULT_cv_enable_captchainvisible); ?>
                            <select name="cv_enable_captchaintelligent">
                                <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes — Enabled', 'contact-form-to-email'); ?></option>
                                <option value="false"<?php if ($option != 'true') echo ' selected'; ?>><?php esc_html_e('No — Disabled', 'contact-form-to-email'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="cfte-card-body">
                        <span class="cfte-help"><?php esc_html_e('Invisible spam protection can be used alongside the classic Captcha below, or kept enabled on its own for a frictionless user experience.', 'contact-form-to-email'); ?></span>
                    </div>
                </div>

                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🛡️ <?php esc_html_e('Classic Captcha Image Verification', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Customize the visual security code image displayed before form submission.', 'contact-form-to-email'); ?></p>
                        </div>
                        <div style="min-width:200px;">
                            <label class="cfte-label" style="margin-bottom:4px;"><?php esc_html_e('Use Classic Captcha?', 'contact-form-to-email'); ?></label>
                            <?php $option = $this->get_option('cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha); ?>
                            <select name="cv_enable_captcha">
                                <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e('Yes', 'contact-form-to-email'); ?></option>
                                <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e('No', 'contact-form-to-email'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="cfte-card-body">
                        <div class="cfte-grid cfte-cols-2" style="align-items: start;">
                            <div>
                                <div class="cfte-grid cfte-cols-3">
                                    <div class="cfte-field">
                                        <label>Width:</label>
                                        <input type="number" name="cv_width" size="10" value="<?php echo esc_attr($this->get_option('cv_width', CP_CFEMAIL_DEFAULT_cv_width)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                    <div class="cfte-field">
                                        <label>Height:</label>
                                        <input type="number" name="cv_height" size="10" value="<?php echo esc_attr($this->get_option('cv_height', CP_CFEMAIL_DEFAULT_cv_height)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                    <div class="cfte-field">
                                        <label>Chars:</label>
                                        <input type="number" name="cv_chars" size="10" value="<?php echo esc_attr($this->get_option('cv_chars', CP_CFEMAIL_DEFAULT_cv_chars)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                </div>

                                <div class="cfte-grid cfte-cols-2">
                                    <div class="cfte-field">
                                        <label>Min font size:</label>
                                        <input type="number" name="cv_min_font_size" size="10" value="<?php echo esc_attr($this->get_option('cv_min_font_size', CP_CFEMAIL_DEFAULT_cv_min_font_size)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                    <div class="cfte-field">
                                        <label>Max font size:</label>
                                        <input type="number" name="cv_max_font_size" size="10" value="<?php echo esc_attr($this->get_option('cv_max_font_size', CP_CFEMAIL_DEFAULT_cv_max_font_size)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                </div>

                                <div class="cfte-grid cfte-cols-2">
                                    <div class="cfte-field">
                                        <label>Noise:</label>
                                        <input type="number" name="cv_noise" size="10" value="<?php echo esc_attr($this->get_option('cv_noise', CP_CFEMAIL_DEFAULT_cv_noise)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                    <div class="cfte-field">
                                        <label>Noise Length:</label>
                                        <input type="number" name="cv_noise_length" size="10" value="<?php echo esc_attr($this->get_option('cv_noise_length', CP_CFEMAIL_DEFAULT_cv_noise_length)); ?>" onblur="generateCaptcha();" />
                                    </div>
                                </div>

                                <div class="cfte-grid cfte-cols-3">
                                    <div class="cfte-field">
                                        <label>Background:</label>
                                        <input type="color" name="cv_background" size="10" value="#<?php echo esc_attr(str_replace('#','',$this->get_option('cv_background', CP_CFEMAIL_DEFAULT_cv_background))); ?>" onchange="generateCaptcha();" />
                                    </div>
                                    <div class="cfte-field">
                                        <label>Border:</label>
                                        <input type="color" name="cv_border" size="10" value="#<?php echo esc_attr(str_replace('#','',$this->get_option('cv_border', CP_CFEMAIL_DEFAULT_cv_border))); ?>" onchange="generateCaptcha();" />
                                    </div>
                                    <div class="cfte-field">
                                        <label>Font:</label>
                                        <select name="cv_font" onchange="generateCaptcha();">
                                            <option value="font1"<?php if ("font1" == $this->get_option('cv_font', CP_CFEMAIL_DEFAULT_cv_font)) echo " selected"; ?>>Font 1</option>
                                            <option value="font2"<?php if ("font2" == $this->get_option('cv_font', CP_CFEMAIL_DEFAULT_cv_font)) echo " selected"; ?>>Font 2</option>
                                            <option value="font3"<?php if ("font3" == $this->get_option('cv_font', CP_CFEMAIL_DEFAULT_cv_font)) echo " selected"; ?>>Font 3</option>
                                            <option value="font4"<?php if ("font4" == $this->get_option('cv_font', CP_CFEMAIL_DEFAULT_cv_font)) echo " selected"; ?>>Font 4</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Live Captcha Preview -->
                            <div class="cfte-subbox" style="margin-top:0;text-align:center;padding:28px;">
                                <label class="cfte-label" style="margin-bottom:14px;"><?php esc_html_e('Live Captcha Preview:', 'contact-form-to-email'); ?></label>
                                <div style="display:inline-block;padding:16px;background:#ffffff;border:1px solid var(--cfte-border);border-radius:var(--cfte-radius-sm);box-shadow:var(--cfte-shadow);">
                                    <img src="<?php echo $this->get_site_url_slash(true).$this->prefix.'_captcha=captcha&inAdmin=1'; ?>" id="captchaimg" alt="security code" border="0" style="display:block;" />
                                </div>
                                <div style="margin-top:14px;">
                                    <button type="button" class="cfte-btn cfte-btn-secondary" onclick="generateCaptcha();">
                                        🔄 <?php esc_html_e('Refresh Preview', 'contact-form-to-email'); ?>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="ahbGoToStep(4);">
                                &larr; <?php esc_html_e('Previous: Texts & Validation', 'contact-form-to-email'); ?>
                            </button>
                            <button type="button" class="cfte-btn cfte-btn-soft" onclick="ahbGoToStep(6);">
                                <?php esc_html_e('Next Step: Automatic Reports', 'contact-form-to-email'); ?> &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 STEP 6: AUTOMATIC REPORTS
                 ========================================== -->
            <div class="ahb-adintsection" data-step="6">
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">📈 <?php esc_html_e('Automatic Reports: Send Submissions in CSV Format via Email', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Receive scheduled CSV summaries of new submissions for this form.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">
                        <div class="cfte-alert cfte-alert-info" style="margin-top:0;">
                            <span>ℹ️</span>
                            <div>
                                <strong><?php esc_html_e('Note:', 'contact-form-to-email'); ?></strong>
                                <?php esc_html_e('This section configures periodic CSV digest reports for this form. If you are looking for immediate per-submission email notifications, go to', 'contact-form-to-email'); ?>
                                <a href="javascript:ahbGoToStep(2);" style="font-weight:700;"><?php esc_html_e('Step 2: Email Settings', 'contact-form-to-email'); ?></a>.
                            </div>
                        </div>

                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Enable Reports?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('rep_enable', 'no'); ?>
                                <select name="rep_enable">
                                    <option value="no"<?php if ($option == 'no' || $option == '') echo ' selected'; ?>><?php esc_html_e('No', 'contact-form-to-email'); ?></option>
                                    <option value="yes"<?php if ($option == 'yes') echo ' selected'; ?>><?php esc_html_e('Yes', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>

                            <div class="cfte-field">
                                <label><?php esc_html_e('Send report every (days)', 'contact-form-to-email'); ?></label>
                                <input type="number" name="rep_days" size="4" value="<?php echo esc_attr($this->get_option('rep_days', '7')); ?>" />
                            </div>

                            <div class="cfte-field">
                                <label><?php esc_html_e('Send report after this hour (server time)', 'contact-form-to-email'); ?></label>
                                <select name="rep_hour">
                                    <?php
                                    $hour = $this->get_option('rep_hour', '0');
                                    for ($k=0;$k<24;$k++)
                                        echo '<option value="'.$k.'"'.($hour==$k?' selected':'').'>'.($k<10?'0':'').$k.':00</option>';
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Send report to email addresses (comma-separated)', 'contact-form-to-email'); ?></label>
                                <input type="text" name="rep_emails" size="70" value="<?php echo esc_attr($this->get_option('rep_emails', '')); ?>" />
                            </div>

                            <div class="cfte-field">
                                <label><?php esc_html_e('Email subject', 'contact-form-to-email'); ?></label>
                                <input type="text" name="rep_subject" size="70" value="<?php echo esc_attr($this->get_option('rep_subject', 'Submissions report...')); ?>" />
                            </div>

                            <div class="cfte-field">
                                <label><?php esc_html_e('Email format?', 'contact-form-to-email'); ?></label>
                                <?php $option = $this->get_option('rep_emailformat', 'text'); ?>
                                <select name="rep_emailformat">
                                    <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)', 'contact-form-to-email'); ?></option>
                                    <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cfte-grid">
                            <div class="cfte-field">
                                <label><?php esc_html_e('Email Text (CSV file will be attached with the submissions)', 'contact-form-to-email'); ?></label>
                                <textarea name="rep_message" rows="3" cols="80"><?php echo esc_textarea($this->get_option('rep_message', 'Attached you will find the data from the form submissions.')); ?></textarea>
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="ahbGoToStep(5);">
                                &larr; <?php esc_html_e('Previous: Antispam & Security', 'contact-form-to-email'); ?>
                            </button>
                            <span></span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Sticky Bottom Save Bar -->
        <div class="cfte-sticky-footer">
            <div class="cfte-footer-links">
                <span><?php echo esc_html($this->plugin_name); ?></span>
                <span>&bull;</span>
                <a href="https://wordpress.org/support/plugin/contact-form-to-email#new-post" target="_blank"><?php esc_html_e('Support', 'contact-form-to-email'); ?></a>
                <span>&bull;</span>
                <a href="<?php echo esc_url($this->plugin_URL); ?>" target="_blank"><?php esc_html_e('Documentation & Help', 'contact-form-to-email'); ?></a>
            </div>
            <div class="cfte-header-actions">
                <button type="submit" name="savepublish" value="1" class="cfte-btn cfte-btn-soft">
                    🚀 <?php esc_html_e('Save & Publish', 'contact-form-to-email'); ?>
                </button>
                <button type="submit" name="savekeep" value="1" class="cfte-btn cfte-btn-primary">
                    💾 <?php esc_html_e('Save Changes', 'contact-form-to-email'); ?>
                </button>
            </div>
        </div>

    </form>
</div>

<script type="text/javascript">
var randcaptcha = 1;
function generateCaptcha()
{            
    var d = new Date();
    var f = document.cpformconf;
    if (!f || !f.cv_background) return;
    var cv_background = f.cv_background.value.replace('#','');
    var cv_border = f.cv_border.value.replace('#','');
    var qs = "&width="+f.cv_width.value;
    qs += "&height="+f.cv_height.value;
    qs += "&letter_count="+f.cv_chars.value;
    qs += "&min_size="+f.cv_min_font_size.value;
    qs += "&max_size="+f.cv_max_font_size.value;
    qs += "&noise="+f.cv_noise.value;
    qs += "&noiselength="+f.cv_noise_length.value;
    qs += "&bcolor="+cv_background;
    qs += "&border="+cv_border;
    qs += "&font="+f.cv_font.options[f.cv_font.selectedIndex].value;
    qs += "&r="+(randcaptcha++);
    
    document.getElementById("captchaimg").src= "<?php echo $this->get_site_url_slash(true).$this->prefix.'_captcha=captcha&inAdmin=1'; ?>"+qs;
}

function fte_action_display()
{
    var f = document.cpformconf; 
    var selection = f.onsubmitaction.options[f.onsubmitaction.selectedIndex].value;
    if (selection == '0')
    {
        document.getElementById("opthank").style.display = '';
        document.getElementById("opmsg").style.display = 'none';
    }
    else
    {
        document.getElementById("opthank").style.display = 'none';
        document.getElementById("opmsg").style.display = '';
    }    
}
fte_action_display();

function fte_enable_display()
{
    var f = document.cpformconf; 
    var selection = f.fp_enableemail.options[f.fp_enableemail.selectedIndex].value;
    if (selection != 'false')
    {
        document.getElementById("fpemail1").style.display = '';
        document.getElementById("fpemail2").style.display = '';
        document.getElementById("fpemail3").style.display = '';
        document.getElementById("fpemail4").style.display = '';
    }
    else
    {
        document.getElementById("fpemail1").style.display = 'none';
        document.getElementById("fpemail2").style.display = 'none';
        document.getElementById("fpemail3").style.display = 'none';
        document.getElementById("fpemail4").style.display = 'none';
    }    
}
fte_enable_display();
generateCaptcha();

function cfteCopyShortcode(btn, text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function() {
            var orig = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(function() { btn.textContent = orig; }, 1800);
        });
    } else {
        var temp = document.createElement('input');
        document.body.appendChild(temp);
        temp.value = text;
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        btn.textContent = 'Copied!';
    }
}

jQuery(function(){
    var $ = jQuery;
    var appWrap = document.getElementById('cfteAdminApp');
    var toggleBtn = document.getElementById('cfteToggleAllBtn');
    var storageKey = 'cfte_active_step_v2_<?php echo intval($this->item); ?>';

    window['ahbGoToStep'] = function(s, skipScroll){
        if (appWrap) appWrap.classList.remove('cfte-show-all');
        if (toggleBtn) toggleBtn.textContent = '<?php echo esc_js(__('Show All Sections', 'contact-form-to-email')); ?>';

        $('.ahb-step.ahb-step-active').removeClass('ahb-step-active');
        $('.ahb-step[data-step="'+s+'"]').addClass('ahb-step-active');
        $('.ahb-adintsection.ahb-adintsection-active').removeClass('ahb-adintsection-active');
        $('.ahb-adintsection[data-step="'+s+'"]').addClass('ahb-adintsection-active');

        try { sessionStorage.setItem(storageKey, s); } catch(e) {}

        if (!skipScroll && $("#topadminsection").length) {
            $(window).scrollTop( $("#topadminsection").offset().top - 20 );
        }
    };

    $(document).on('click', '.ahb-step', function(){
        var s = $(this).data('step');
        ahbGoToStep(s, true);
    });

    window.cfteToggleAllSections = function() {
        var isShowingAll = appWrap.classList.toggle('cfte-show-all');
        if (toggleBtn) {
            toggleBtn.textContent = isShowingAll
                ? '<?php echo esc_js(__('Use Tabbed View', 'contact-form-to-email')); ?>'
                : '<?php echo esc_js(__('Show All Sections', 'contact-form-to-email')); ?>';
        }
    };

    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('run_diag') === '1') {
        ahbGoToStep(2, true);
        setTimeout(function() {
            var $diagBtn = $('#run-diagnostic-btn');
            if ($diagBtn.length) {
                $('html, body').animate({ scrollTop: $diagBtn.closest('.cfte-subbox').offset().top - 80 }, 300);
                $diagBtn.closest('.cfte-subbox').css({ borderColor: '#4f46e5', boxShadow: '0 0 0 3px rgba(79,70,229,0.18)' });
            }
        }, 150);
    } else {
        try {
            var savedStep = sessionStorage.getItem(storageKey);
            if (savedStep && $('.ahb-adintsection[data-step="'+savedStep+'"]').length) {
                ahbGoToStep(savedStep, true);
            }
        } catch(e) {}
    }

    /* Auto-save Form Builder structure before main form submit */
    $('#cpformconf').on('submit', function() {
        if (window.cfteFBuilderInstance && window.cfteFBuilderInstance.fBuild) {
            try { window.cfteFBuilderInstance.fBuild.saveData("form_structure"); } catch(e) {}
        }
    });
});
</script>