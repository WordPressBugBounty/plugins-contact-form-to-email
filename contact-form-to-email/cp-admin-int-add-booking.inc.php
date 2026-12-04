<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( !defined('CP_CFEMAIL_AUTH_INCLUDE') ) { echo 'Direct access not allowed.'; exit; } 
 
$this->item = intval($_GET["cal"]);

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
$form_name      = $this->get_option( 'form_name', 'Contact Form' );
$all_forms      = $wpdb->get_results( "SELECT id, form_name FROM " . $wpdb->prefix . $this->table_items );
?>


<div class="wrap cfte-admin-wrap cfte-admin-wrap--narrow">

    <?php if ( $settings_saved ) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>
            ✅ <strong><?php esc_html_e('Message added successfully!', 'contact-form-to-email'); ?></strong>
            <?php esc_html_e('It is now available in the', 'contact-form-to-email'); ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'&cal='.$this->item.'&list=1')); ?>"><?php esc_html_e('Messages List', 'contact-form-to-email'); ?></a>.
        </span>
        <button type="button" class="cfte-btn cfte-btn-secondary" style="padding:4px 10px;font-size:11px;" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-header-left">
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'&cal='.$this->item.'&list=1')); ?>" class="cfte-back-btn">
                &larr; <?php esc_html_e('Messages List', 'contact-form-to-email'); ?>
            </a>
            <div class="cfte-title-group">
                <h1>
                    ➕ <?php esc_html_e('Add Message', 'contact-form-to-email'); ?>
                    <span class="cfte-badge"><?php echo esc_html($form_name); ?> (#<?php echo intval($this->item); ?>)</span>
                </h1>
                <p class="cfte-subtitle"><?php echo esc_html($this->plugin_name); ?> &mdash; <?php esc_html_e('Manually record a new submission or booking from the administration area', 'contact-form-to-email'); ?></p>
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

    <div class="cfte-alert-info">
        <span>ℹ️</span>
        <div>
            <?php esc_html_e('This page is for adding messages or bookings directly from the administration area. Captcha verification and payment gateways are disabled so website managers can log entries effortlessly.', 'contact-form-to-email'); ?>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="cfte-card">
        <div class="cfte-card-header">
            <h3 class="cfte-card-title">📝 <?php esc_html_e('New Submission Entry', 'contact-form-to-email'); ?></h3>
            <?php if ( count( $all_forms ) > 1 ) : ?>
            <div style="display:flex;align-items:center;gap:8px;font-size:12.5px;">
                <label for="cfte_switch_form" style="font-weight:600;color:var(--cfte-text-muted);"><?php esc_html_e('Switch Form:', 'contact-form-to-email'); ?></label>
                <select id="cfte_switch_form" onchange="window.location.href='admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&addbk=1&cal='+this.value;" style="width:auto;padding:5px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:12.5px;">
                    <?php foreach ( $all_forms as $f ) : ?>
                        <option value="<?php echo intval( $f->id ); ?>" <?php selected( intval( $f->id ), intval( $this->item ) ); ?>>
                            #<?php echo intval( $f->id ); ?> — <?php echo esc_html( $f->form_name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
        <div class="cfte-card-body">
            <?php echo $this->filter_content(array('id' => $this->item)); ?>
        </div>
    </div>

</div>