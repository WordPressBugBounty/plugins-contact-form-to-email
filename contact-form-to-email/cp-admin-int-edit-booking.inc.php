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


<div class="wrap cfte-admin-wrap cfte-admin-wrap--narrow" id="ahbadminedititem">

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