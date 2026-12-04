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
$error_message = "";

// Determine active view tab (forms | tools | addons)
if ( ! isset( $cfte_active_tab ) || ! in_array( $cfte_active_tab, array( 'forms', 'tools', 'addons' ), true ) ) {
    $cfte_active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'forms';
    if ( ! in_array( $cfte_active_tab, array( 'forms', 'tools', 'addons' ), true ) ) {
        $cfte_active_tab = 'forms';
    }
}

if (isset($_GET['a']) && $_GET['a'] == '1')
{
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }    
    
    $new_form_name = isset($_GET["name"]) ? trim( stripcslashes( sanitize_text_field( $_GET["name"] ) ) ) : '';
    if ( $new_form_name === '' ) {
        $error_message = __( 'Please enter a name for your new form.', 'contact-form-to-email' );
    } else {
        $this->ensure_form_table_columns();
        $inserted = $wpdb->insert( $wpdb->prefix.$this->table_items, $this->get_default_form_data( $new_form_name, false ) );
        if ( $inserted && ! empty( $wpdb->insert_id ) ) {
            $edit_url = admin_url( 'admin.php?page=' . $this->menu_parameter . '&cal=' . intval( $wpdb->insert_id ) . '&created=1' );
            echo '<script type="text/javascript">window.location.href=' . wp_json_encode( $edit_url ) . ';</script>';
            echo '<noscript><meta http-equiv="refresh" content="0;url=' . esc_url( $edit_url ) . '" /></noscript>';
            return;
        }
        $message = __("Item added", "contact-form-to-email");
    }
} 
else if (isset($_GET['u']) && $_GET['u'] != '')
{    
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_update_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }       
    $updated_name = isset($_GET["name"]) ? trim( sanitize_text_field( $_GET["name"] ) ) : '';
    if ( $updated_name !== '' ) {
        $wpdb->query( $wpdb->prepare( 'UPDATE `'.$wpdb->prefix.$this->table_items.'` SET form_name=%s WHERE id=%d', $updated_name, intval($_GET['u']) ) );
        $message = __("Item updated", "contact-form-to-email");
    }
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
    $cfte_active_tab = 'tools';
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
    $cfte_active_tab = 'tools';
    $message = __("Report settings updated", "contact-form-to-email");
}
else if (isset($_POST["cp_cfte_privacy_action"]))
{
    $cfte_active_tab = 'tools';
    if ( ! current_user_can( 'manage_options' ) ) {
        $error_message = __( 'You do not have sufficient permissions to modify Privacy & GDPR settings.', 'contact-form-to-email' );
    } else {
        $privacy_nonce = isset($_POST['cfte_privacy_nonce']) ? sanitize_text_field(wp_unslash($_POST['cfte_privacy_nonce'])) : '';
        if ( ! wp_verify_nonce( $privacy_nonce, 'cfte_update_privacy_settings' ) ) {
            echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
            return;
        }
        $privacy_action = sanitize_key( wp_unslash( $_POST['cp_cfte_privacy_action'] ) );
        if ( $privacy_action === 'save' && class_exists( 'CP_ContactFormToEmail_Privacy' ) ) {
            CP_ContactFormToEmail_Privacy::save_settings( $_POST );
            $message = __( 'Privacy & GDPR settings updated.', 'contact-form-to-email' );
        } elseif ( $privacy_action === 'cleanup_now' && class_exists( 'CP_ContactFormToEmail_Privacy' ) ) {
            $deleted_now = CP_ContactFormToEmail_Privacy::purge_expired_messages( $wpdb->prefix . $this->table_messages );
            $message = sprintf(
                /* translators: %d: number of expired submissions deleted */
                _n(
                    'Retention cleanup completed: %d expired submission deleted.',
                    'Retention cleanup completed: %d expired submissions deleted.',
                    $deleted_now,
                    'contact-form-to-email'
                ),
                $deleted_now
            );
        }
    }
}
else if (isset($_POST["cp_cfte_abilities_action"]))
{
    $cfte_active_tab = 'tools';
    if ( ! current_user_can( 'manage_options' ) ) {
        $error_message = __( 'You do not have sufficient permissions to modify AI & MCP integration settings.', 'contact-form-to-email' );
    } else {
        $abilities_nonce_post = isset($_POST['cfte_abilities_nonce']) ? sanitize_text_field(wp_unslash($_POST['cfte_abilities_nonce'])) : '';
        if ( ! wp_verify_nonce( $abilities_nonce_post, 'cfte_update_abilities_settings' ) ) {
            echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="https://form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
            return;
        }
        if ( class_exists( 'CP_ContactFormToEmail_Abilities' ) ) {
            CP_ContactFormToEmail_Abilities::save_settings( $_POST );
            $message = __( 'AI & MCP integration settings updated.', 'contact-form-to-email' );
        }
    }
}

if (isset($_GET["confirm"]))
    $message = __('Settings updated', 'contact-form-to-email');

$nonce           = wp_create_nonce( 'cfte_update_actions_plist' );
$quickstart_nonce = wp_create_nonce( 'cfte_quickstart_nonce' );
$privacy_nonce    = wp_create_nonce( 'cfte_update_privacy_settings' );
$abilities_nonce  = wp_create_nonce( 'cfte_update_abilities_settings' );
$myrows          = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix.$this->table_items );
$first_form_id   = ! empty( $myrows ) ? intval( $myrows[0]->id ) : 1;

// Per-form message counts for clean badges
$msg_counts = array();
$total_messages = 0;
$count_rows = $wpdb->get_results( "SELECT formid, COUNT(id) AS cnt FROM " . $wpdb->prefix . $this->table_messages . " GROUP BY formid" );
if ( is_array( $count_rows ) ) {
    foreach ( $count_rows as $cr ) {
        $msg_counts[ intval( $cr->formid ) ] = intval( $cr->cnt );
        $total_messages += intval( $cr->cnt );
    }
}

// 3-Step Quickstart Checklist state
$show_quickstart = ( $cfte_active_tab === 'forms' && get_option( 'cfte_quickstart_dismissed', '0' ) !== '1' );
$step_customized = ( get_option( 'cfte_onboarding_form_saved', '0' ) === '1' );
$step_published  = ( get_option( 'cfte_onboarding_published', '0' ) === '1' );
if ( ! $step_published && $show_quickstart ) {
    $embedded = $wpdb->get_var(
        "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private') AND post_type IN ('page','post') AND (post_content LIKE '%[CONTACT_FORM_TO_EMAIL%' OR post_content LIKE '%cfte/form-rendering%') LIMIT 1"
    );
    if ( ! empty( $embedded ) ) {
        $step_published = true;
        update_option( 'cfte_onboarding_published', '1' );
    }
}
$step_tested = ( get_option( 'cfte_onboarding_email_tested', '0' ) === '1' || $total_messages > 0 );
$completed_steps = ( $step_customized ? 1 : 0 ) + ( $step_published ? 1 : 0 ) + ( $step_tested ? 1 : 0 );
$progress_pct    = intval( round( ( $completed_steps / 3 ) * 100 ) );
?>


<script type="text/javascript">
function cp_addItem()
{
    var input = document.getElementById("cp_itemname");
    var calname = input ? input.value.trim() : '';
    if (!calname) {
        if (input) {
            input.focus();
            input.style.borderColor = '#ef4444';
        }
        alert('<?php echo esc_js(__('Please enter a name for your new form.', 'contact-form-to-email')); ?>');
        return false;
    }
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&a=1&r='+Math.random()+'&name='+encodeURIComponent(calname);
    return false;
}

function cp_openRename(id)
{
    cfteCloseDropdowns();
    var box = document.getElementById("cfte_rename_box_" + id);
    var label = document.getElementById("cfte_name_display_" + id);
    if (box && label) {
        label.style.display = 'none';
        box.classList.add('is-open');
        var inp = document.getElementById("calname_" + id);
        if (inp) { inp.focus(); inp.select(); }
    }
}

function cp_cancelRename(id)
{
    var box = document.getElementById("cfte_rename_box_" + id);
    var label = document.getElementById("cfte_name_display_" + id);
    if (box && label) {
        box.classList.remove('is-open');
        label.style.display = '';
    }
}

function cp_updateItem(id, btn)
{
    var inp = document.getElementById("calname_" + id);
    var calname = inp ? inp.value.trim() : '';
    if (!calname) {
        if (inp) inp.focus();
        return;
    }
    var url = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo esc_js($nonce); ?>&u='+id+'&r='+Math.random()+'&name='+encodeURIComponent(calname);
    if (typeof jQuery !== 'undefined' && btn) {
        var $btn = jQuery(btn);
        $btn.prop('disabled', true);
        jQuery.get(url, function() {
            $btn.prop('disabled', false);
            var label = document.getElementById("cfte_name_display_" + id);
            if (label) {
                label.textContent = calname;
            }
            cp_cancelRename(id);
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
    cfteCloseDropdowns();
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
        document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>_tools&rsave=<?php echo esc_js($nonce); ?>&ac=st&scr='+scr+'&chs='+chs+'&r='+Math.random();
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

function cfteCloseDropdowns() {
    var openMenus = document.querySelectorAll('.cfte-dropdown.is-open');
    for (var i = 0; i < openMenus.length; i++) {
        openMenus[i].classList.remove('is-open');
    }
}

function cfteToggleDropdown(btn, evt) {
    if (evt) evt.stopPropagation();
    var parent = btn.closest('.cfte-dropdown');
    var wasOpen = parent.classList.contains('is-open');
    cfteCloseDropdowns();
    if (!wasOpen) {
        parent.classList.add('is-open');
    }
}

document.addEventListener('click', function() {
    cfteCloseDropdowns();
});

function cfteDismissQuickstart() {
    var el = document.getElementById('cfteQuickstartBanner');
    if (el) el.style.display = 'none';
    if (typeof jQuery !== 'undefined' && typeof ajaxurl !== 'undefined') {
        jQuery.post(ajaxurl, {
            action: 'cfte_dismiss_quickstart',
            nonce: '<?php echo esc_js( $quickstart_nonce ); ?>'
        });
    }
}
</script>

<div class="wrap cfte-admin-wrap">

    <?php if ($error_message) : ?>
    <div class="cfte-toast cfte-toast-error">
        <span>⚠️ <strong><?php echo esc_html($error_message); ?></strong></span>
        <button type="button" class="cfte-mini-btn" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php elseif ($message && !isset($_GET['u']) && !isset($_GET['d'])) : ?>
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
            <p class="cfte-subtitle"><?php esc_html_e('Create contact forms, manage submissions with AI-assisted replies, and monitor email deliverability.', 'contact-form-to-email'); ?></p>
        </div>

        <div class="cfte-header-actions">
            <a href="https://wordpress.org/support/plugin/contact-form-to-email#new-post" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-secondary">
                💬 <?php esc_html_e('Support', 'contact-form-to-email'); ?>
            </a>
            <a href="https://form2email.dwbooster.com/download" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-primary">
                ⚡ <?php esc_html_e('Upgrade to Pro', 'contact-form-to-email'); ?>
            </a>
        </div>
    </div>

    <!-- Native Internal Navigation Tabs -->
    <div class="cfte-nav-bar">
        <div class="cfte-nav-links">
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>" class="cfte-nav-tab<?php echo ($cfte_active_tab === 'forms' ? ' is-active' : ''); ?>">
                🗂️ <?php esc_html_e('All Forms', 'contact-form-to-email'); ?>
            </a>
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>_messages" class="cfte-nav-tab">
                📥 <?php esc_html_e('Messages', 'contact-form-to-email'); ?>
                <?php if ($total_messages > 0) : ?>
                    <span class="cfte-count-pill"><?php echo intval($total_messages); ?></span>
                <?php endif; ?>
            </a>
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>_reports" class="cfte-nav-tab">
                📊 <?php esc_html_e('Reports', 'contact-form-to-email'); ?>
            </a>
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>_tools" class="cfte-nav-tab<?php echo ($cfte_active_tab === 'tools' ? ' is-active' : ''); ?>">
                🛠️ <?php esc_html_e('Settings & Tools', 'contact-form-to-email'); ?>
            </a>
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>_addons" class="cfte-nav-tab<?php echo ($cfte_active_tab === 'addons' ? ' is-active' : ''); ?>">
                🧩 <?php esc_html_e('Add-ons', 'contact-form-to-email'); ?>
            </a>
        </div>
    </div>

    <div id="normal-sortables" class="meta-box-sortables">

    <?php if ( $cfte_active_tab === 'forms' ) : ?>

        <?php if ( $show_quickstart ) : ?>
        <!-- 3-Step Quickstart Checklist -->
        <div class="cfte-quickstart" id="cfteQuickstartBanner">
            <div class="cfte-qs-top">
                <h2 class="cfte-qs-title">
                    🚀 <?php esc_html_e('Quickstart: Go Live in 3 Minutes', 'contact-form-to-email'); ?>
                </h2>
                <div class="cfte-qs-progress-wrap">
                    <span style="font-size:12px;font-weight:600;color:var(--cfte-text-muted);">
                        <?php echo sprintf( esc_html__( '%1$d of 3 completed', 'contact-form-to-email' ), $completed_steps ); ?>
                    </span>
                    <div class="cfte-qs-bar">
                        <div class="cfte-qs-bar-fill" style="width: <?php echo intval( $progress_pct ); ?>%;"></div>
                    </div>
                    <button type="button" class="cfte-mini-btn" onclick="cfteDismissQuickstart();">
                        <?php esc_html_e('Dismiss', 'contact-form-to-email'); ?>
                    </button>
                </div>
            </div>

            <div class="cfte-qs-steps">
                <div class="cfte-qs-step<?php echo $step_customized ? ' is-done' : ''; ?>">
                    <div class="cfte-qs-step-info">
                        <span class="cfte-qs-check"><?php echo $step_customized ? '✓' : '1'; ?></span>
                        <div>
                            <strong><?php esc_html_e('Customize your form', 'contact-form-to-email'); ?></strong>
                            <p><?php esc_html_e('Review fields, labels, and destination email address.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($first_form_id); ?>" class="cfte-btn <?php echo $step_customized ? 'cfte-btn-secondary' : 'cfte-btn-primary'; ?>">
                        <?php echo $step_customized ? esc_html__('Edit', 'contact-form-to-email') : esc_html__('Customize', 'contact-form-to-email'); ?>
                    </a>
                </div>

                <div class="cfte-qs-step<?php echo $step_published ? ' is-done' : ''; ?>">
                    <div class="cfte-qs-step-info">
                        <span class="cfte-qs-check"><?php echo $step_published ? '✓' : '2'; ?></span>
                        <div>
                            <strong><?php esc_html_e('Publish it to a page (1-click)', 'contact-form-to-email'); ?></strong>
                            <p><?php esc_html_e('Create a new Contact page or add the form to an existing page.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&pwizard=1&cal=<?php echo intval($first_form_id); ?>" class="cfte-btn <?php echo $step_published ? 'cfte-btn-secondary' : 'cfte-btn-soft'; ?>">
                        <?php echo $step_published ? esc_html__('Publish Again', 'contact-form-to-email') : esc_html__('Publish', 'contact-form-to-email'); ?>
                    </a>
                </div>

                <div class="cfte-qs-step<?php echo $step_tested ? ' is-done' : ''; ?>">
                    <div class="cfte-qs-step-info">
                        <span class="cfte-qs-check"><?php echo $step_tested ? '✓' : '3'; ?></span>
                        <div>
                            <strong><?php esc_html_e('Send & verify a test email', 'contact-form-to-email'); ?></strong>
                            <p><?php esc_html_e('Run the built-in diagnostic to confirm emails reach your inbox.', 'contact-form-to-email'); ?></p>
                        </div>
                    </div>
                    <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($first_form_id); ?>&run_diag=1" class="cfte-btn <?php echo $step_tested ? 'cfte-btn-secondary' : 'cfte-btn-soft'; ?>">
                        <?php echo $step_tested ? esc_html__('Re-test', 'contact-form-to-email') : esc_html__('Run Test', 'contact-form-to-email'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Form List / Items List -->
        <div id="metabox_form_list" class="cfte-card cfte-card--overflow-visible">
            <div class="cfte-card-header">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;">🗂️ <?php esc_html_e('Your Contact Forms', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Edit fields and email settings, view submitted messages, or publish a form to any page.', 'contact-form-to-email'); ?></p>
                </div>
                <form name="additem" onsubmit="return cp_addItem();" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <input type="text" name="cp_itemname" id="cp_itemname" placeholder="<?php esc_attr_e('New form name...', 'contact-form-to-email'); ?>" class="ahb-new-calendar" style="width:220px;" />
                    <button type="submit" class="cfte-btn cfte-btn-primary">
                        ➕ <?php esc_html_e('Create New Form', 'contact-form-to-email'); ?>
                    </button>
                </form>
            </div>
            <div class="cfte-table-wrap">
                <table class="cfte-table ahb-calendars-list">  
                    <thead>
                        <tr>
                            <th style="width:65px;"><?php esc_html_e('ID', 'contact-form-to-email'); ?></th>
                            <th style="min-width:220px;"><?php esc_html_e('Form Name', 'contact-form-to-email'); ?></th>
                            <th style="width:270px;"><?php esc_html_e('Shortcode', 'contact-form-to-email'); ?></th>
                            <th><?php esc_html_e('Actions', 'contact-form-to-email'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php  
                    foreach ($myrows as $item) {
                        $form_id = intval($item->id);
                        $shortcode_str = '['.$this->shorttag.' id="'.$form_id.'"]';
                        $form_msg_count = isset($msg_counts[$form_id]) ? $msg_counts[$form_id] : 0;
                    ?>
                        <tr> 
                            <td>
                                <span class="cfte-id-pill">#<?php echo $form_id; ?></span>
                            </td>
                            <td>
                                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo $form_id; ?>" class="cfte-form-name-link" id="cfte_name_display_<?php echo $form_id; ?>">
                                    <?php echo esc_html($item->form_name); ?>
                                </a>
                                <div class="cfte-rename-inline" id="cfte_rename_box_<?php echo $form_id; ?>">
                                    <input type="text" name="calname_<?php echo $form_id; ?>" id="calname_<?php echo $form_id; ?>" value="<?php echo esc_attr($item->form_name); ?>" style="max-width:200px;min-height:32px;padding:4px 8px;" />
                                    <button type="button" class="cfte-btn cfte-btn-primary" style="padding:6px 10px;" onclick="cp_updateItem(<?php echo $form_id; ?>, this);"><?php esc_html_e('Save', 'contact-form-to-email'); ?></button>
                                    <button type="button" class="cfte-btn cfte-btn-secondary" style="padding:6px 10px;" onclick="cp_cancelRename(<?php echo $form_id; ?>);"><?php esc_html_e('Cancel', 'contact-form-to-email'); ?></button>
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
                            <td>
                                <div class="cfte-actions-wrap">
                                    <button type="button" class="cfte-btn cfte-btn-primary" onclick="cp_manageSettings(<?php echo $form_id; ?>);">
                                        ⚙️ <?php esc_html_e('Edit', 'contact-form-to-email'); ?>
                                    </button>
                                    <button type="button" class="cfte-btn cfte-btn-soft" onclick="cp_viewMessages(<?php echo $form_id; ?>);">
                                        📩 <?php esc_html_e('Messages', 'contact-form-to-email'); ?>
                                        <?php if ($form_msg_count > 0) : ?>
                                            <span class="cfte-count-pill"><?php echo intval($form_msg_count); ?></span>
                                        <?php endif; ?>
                                    </button>
                                    <?php if (current_user_can('manage_options')) : ?>
                                        <button type="button" class="cfte-btn cfte-btn-secondary" onclick="cp_publish(<?php echo $form_id; ?>);">
                                            🚀 <?php esc_html_e('Publish', 'contact-form-to-email'); ?>
                                        </button>
                                    <?php endif; ?>

                                    <div class="cfte-dropdown">
                                        <button type="button" class="cfte-dropdown-trigger" title="<?php esc_attr_e('More actions', 'contact-form-to-email'); ?>" onclick="cfteToggleDropdown(this, event);">&#8943;</button>
                                        <div class="cfte-dropdown-menu" onclick="event.stopPropagation();">
                                            <button type="button" class="cfte-dropdown-item" onclick="cp_openRename(<?php echo $form_id; ?>);">
                                                ✏️ <?php esc_html_e('Rename', 'contact-form-to-email'); ?>
                                            </button>
                                            <button type="button" class="cfte-dropdown-item" onclick="cp_viewReport(<?php echo $form_id; ?>);">
                                                📊 <?php esc_html_e('Stats & Reports', 'contact-form-to-email'); ?>
                                            </button>
                                            <button type="button" class="cfte-dropdown-item" onclick="cp_addbk(<?php echo $form_id; ?>);">
                                                ➕ <?php esc_html_e('Add Message', 'contact-form-to-email'); ?>
                                            </button>
                                            <button type="button" class="cfte-dropdown-item" onclick="cp_cloneItem(<?php echo $form_id; ?>);">
                                                📑 <?php esc_html_e('Clone Form', 'contact-form-to-email'); ?>
                                            </button>
                                            <div class="cfte-dropdown-sep"></div>
                                            <button type="button" class="cfte-dropdown-item is-danger" onclick="cp_deleteItem(<?php echo $form_id; ?>, this);">
                                                🗑️ <?php esc_html_e('Delete Form', 'contact-form-to-email'); ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>   
                    </tbody>
                </table> 
            </div>    
        </div>

    <?php elseif ( $cfte_active_tab === 'tools' ) : ?>

        <?php
        $privacy_settings   = class_exists( 'CP_ContactFormToEmail_Privacy' )
            ? CP_ContactFormToEmail_Privacy::get_settings()
            : array( 'retention_days' => 0, 'eraser_mode' => 'delete', 'anonymize_ip' => false, 'store_referrer' => true, 'disable_db_storage' => false );
        $ret_days           = intval( $privacy_settings['retention_days'] );
        $ret_presets        = array( 0, 30, 90, 180, 365 );
        $ret_selected_key   = in_array( $ret_days, $ret_presets, true ) ? (string) $ret_days : 'custom';
        $ret_custom_val     = ( $ret_selected_key === 'custom' ) ? $ret_days : 60;
        $next_cron_ts       = class_exists( 'CP_ContactFormToEmail_Privacy' ) ? wp_next_scheduled( CP_ContactFormToEmail_Privacy::CRON_HOOK ) : false;
        $last_cleanup_time  = get_option( 'cfte_privacy_last_cleanup', '' );
        $last_cleanup_count = intval( get_option( 'cfte_privacy_last_cleanup_count', 0 ) );
        $can_manage_privacy = current_user_can( 'manage_options' );
        ?>

        <!-- Privacy & GDPR Compliance Card -->
        <div id="metabox_privacy_gdpr" class="cfte-card">
            <div class="cfte-card-header">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;">🛡️ <?php esc_html_e('Privacy & GDPR Compliance', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Configure automatic data retention, IP anonymization, referrer minimization, and WordPress Personal Data Eraser behavior.', 'contact-form-to-email'); ?></p>
                </div>
                <?php if ( $can_manage_privacy ) : ?>
                <div class="cfte-inline-row">
                    <a href="<?php echo esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) ); ?>" class="cfte-btn cfte-btn-secondary">
                        📄 <?php esc_html_e('Policy Guide', 'contact-form-to-email'); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>" class="cfte-btn cfte-btn-secondary">
                        ⬇️ <?php esc_html_e('Export Data', 'contact-form-to-email'); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>" class="cfte-btn cfte-btn-secondary">
                        🧹 <?php esc_html_e('Erase Data', 'contact-form-to-email'); ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <div class="cfte-card-body">
                <?php if ( ! $can_manage_privacy ) : ?>
                    <div class="cfte-alert cfte-alert-info" style="margin:0;">
                        <span>ℹ️</span>
                        <div><?php esc_html_e('Only site administrators (manage_options capability) can modify Privacy & GDPR settings.', 'contact-form-to-email'); ?></div>
                    </div>
                <?php else : ?>
                <form name="cfte_privacy_settings_form" action="" method="post">
                    <input type="hidden" name="cfte_privacy_nonce" value="<?php echo esc_attr( $privacy_nonce ); ?>" />
                    <input type="hidden" name="cp_cfte_privacy_action" id="cp_cfte_privacy_action" value="save" />

                    <div class="cfte-grid-2">
                        <div class="cfte-field">
                            <label for="cfte_privacy_retention_preset"><?php esc_html_e('Automatic submission retention period:', 'contact-form-to-email'); ?></label>
                            <select id="cfte_privacy_retention_preset" name="cfte_privacy_retention_preset" onchange="cfteToggleCustomRetention(this.value);">
                                <option value="0" <?php selected( $ret_selected_key, '0' ); ?>><?php esc_html_e('Keep forever (default — manual deletion only)', 'contact-form-to-email'); ?></option>
                                <option value="30" <?php selected( $ret_selected_key, '30' ); ?>><?php esc_html_e('Delete automatically after 30 days', 'contact-form-to-email'); ?></option>
                                <option value="90" <?php selected( $ret_selected_key, '90' ); ?>><?php esc_html_e('Delete automatically after 90 days', 'contact-form-to-email'); ?></option>
                                <option value="180" <?php selected( $ret_selected_key, '180' ); ?>><?php esc_html_e('Delete automatically after 180 days (6 months)', 'contact-form-to-email'); ?></option>
                                <option value="365" <?php selected( $ret_selected_key, '365' ); ?>><?php esc_html_e('Delete automatically after 365 days (1 year)', 'contact-form-to-email'); ?></option>
                                <option value="custom" <?php selected( $ret_selected_key, 'custom' ); ?>><?php esc_html_e('Custom number of days...', 'contact-form-to-email'); ?></option>
                            </select>
                            <div id="cfte_retention_custom_wrap" style="margin-top:8px;<?php echo ( $ret_selected_key === 'custom' ) ? '' : 'display:none;'; ?>">
                                <label for="cfte_privacy_retention_custom" style="font-size:12px;"><?php esc_html_e('Custom retention (days, 1–3650):', 'contact-form-to-email'); ?></label>
                                <input type="number" id="cfte_privacy_retention_custom" name="cfte_privacy_retention_custom" min="1" max="3650" value="<?php echo intval( $ret_custom_val ); ?>" />
                            </div>
                            <span class="cfte-help"><?php esc_html_e('Runs automatically once per day via WP-Cron to delete older entries from the messages database.', 'contact-form-to-email'); ?></span>
                        </div>

                        <div class="cfte-field">
                            <label for="cfte_privacy_eraser_mode"><?php esc_html_e('WordPress Personal Data Eraser behavior:', 'contact-form-to-email'); ?></label>
                            <select id="cfte_privacy_eraser_mode" name="cfte_privacy_eraser_mode">
                                <option value="delete" <?php selected( $privacy_settings['eraser_mode'], 'delete' ); ?>><?php esc_html_e('Delete matching submissions permanently (Recommended)', 'contact-form-to-email'); ?></option>
                                <option value="anonymize" <?php selected( $privacy_settings['eraser_mode'], 'anonymize' ); ?>><?php esc_html_e('Anonymize personal data (preserve submission counts for Reports)', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Controls what happens when you process a request under WordPress Tools → Erase Personal Data.', 'contact-form-to-email'); ?></span>
                        </div>
                    </div>

                    <div class="cfte-grid-2" style="margin-top:16px;">
                        <div class="cfte-field">
                            <label for="cfte_privacy_anonymize_ip"><?php esc_html_e('IP address anonymization:', 'contact-form-to-email'); ?></label>
                            <select id="cfte_privacy_anonymize_ip" name="cfte_privacy_anonymize_ip">
                                <option value="0" <?php selected( $privacy_settings['anonymize_ip'], false ); ?>><?php esc_html_e('Store full IP address (when IP logging is enabled on a form)', 'contact-form-to-email'); ?></option>
                                <option value="1" <?php selected( $privacy_settings['anonymize_ip'], true ); ?>><?php esc_html_e('Anonymize IP addresses before saving (GDPR recommended)', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Uses WordPress core wp_privacy_anonymize_ip() (masks the last IPv4 octet / IPv6 suffix) whenever a form has "Include additional information (IP)" enabled.', 'contact-form-to-email'); ?></span>
                        </div>

                        <div class="cfte-field">
                            <label for="cfte_privacy_store_referrer"><?php esc_html_e('Referrer page URL storage:', 'contact-form-to-email'); ?></label>
                            <select id="cfte_privacy_store_referrer" name="cfte_privacy_store_referrer">
                                <option value="1" <?php selected( $privacy_settings['store_referrer'], true ); ?>><?php esc_html_e('Record submitting page URL (default)', 'contact-form-to-email'); ?></option>
                                <option value="0" <?php selected( $privacy_settings['store_referrer'], false ); ?>><?php esc_html_e('Do not store referrer URL (stricter data minimization)', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Controls whether the URL of the page containing the form is saved alongside each submission.', 'contact-form-to-email'); ?></span>
                        </div>
                    </div>

                    <div class="cfte-field" style="margin-top:16px;">
                        <label for="cfte_privacy_disable_db_storage"><?php esc_html_e('Database storage mode (Email-Only / Zero-Storage):', 'contact-form-to-email'); ?></label>
                        <select id="cfte_privacy_disable_db_storage" name="cfte_privacy_disable_db_storage" onchange="cfteToggleZeroStorageNote(this.value);">
                            <option value="0" <?php selected( $privacy_settings['disable_db_storage'], false ); ?>><?php esc_html_e('Store submissions in database & send emails (default)', 'contact-form-to-email'); ?></option>
                            <option value="1" <?php selected( $privacy_settings['disable_db_storage'], true ); ?>><?php esc_html_e('Email-only / Zero-storage mode — do not save new submissions in the database', 'contact-form-to-email'); ?></option>
                        </select>
                        <span class="cfte-help"><?php esc_html_e('In Email-Only mode, submissions are delivered straight to email without writing personal data to the website database.', 'contact-form-to-email'); ?></span>
                        <div id="cfte_zero_storage_notice" class="cfte-alert cfte-alert-warning" style="margin:10px 0 0;<?php echo $privacy_settings['disable_db_storage'] ? '' : 'display:none;'; ?>">
                            <span>⚠️</span>
                            <div>
                                <strong><?php esc_html_e('Zero-Storage Mode Notice:', 'contact-form-to-email'); ?></strong>
                                <?php esc_html_e('New form submissions will not appear in Messages, Reports, or CSV exports while this option is enabled. Make sure administrator email notifications are active and tested before enabling.', 'contact-form-to-email'); ?>
                            </div>
                        </div>
                    </div>

                    <?php if ( $ret_days > 0 || $last_cleanup_time !== '' ) : ?>
                    <div class="cfte-subbox" style="margin-top:16px;padding:12px 16px;">
                        <div class="cfte-inline-row" style="justify-content:space-between;">
                            <div style="font-size:12.5px;color:var(--cfte-text-muted);line-height:1.5;">
                                <?php if ( $ret_days > 0 && $next_cron_ts ) : ?>
                                    <strong><?php esc_html_e('Scheduled cleanup:', 'contact-form-to-email'); ?></strong>
                                    <?php echo esc_html( get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $next_cron_ts ), 'Y-m-d H:i' ) ); ?>
                                <?php elseif ( $ret_days > 0 ) : ?>
                                    <strong><?php esc_html_e('Scheduled cleanup:', 'contact-form-to-email'); ?></strong>
                                    <?php esc_html_e('Will be scheduled automatically on next page load.', 'contact-form-to-email'); ?>
                                <?php endif; ?>
                                <?php if ( $last_cleanup_time !== '' ) : ?>
                                    <?php if ( $ret_days > 0 ) echo ' &bull; '; ?>
                                    <strong><?php esc_html_e('Last run:', 'contact-form-to-email'); ?></strong>
                                    <?php echo esc_html( $last_cleanup_time ); ?>
                                    (<?php echo sprintf( esc_html( _n( '%d deleted', '%d deleted', $last_cleanup_count, 'contact-form-to-email' ) ), intval( $last_cleanup_count ) ); ?>)
                                <?php endif; ?>
                            </div>
                            <?php if ( $ret_days > 0 ) : ?>
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="cfteRunPrivacyCleanupNow();">
                                🧹 <?php esc_html_e('Run Cleanup Now', 'contact-form-to-email'); ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="cfte-inline-row" style="justify-content:space-between;margin-top:18px;">
                        <span class="cfte-help"><?php esc_html_e('WordPress Privacy Policy Guide, Export Personal Data, and Erase Personal Data tools are automatically active and reflect these settings.', 'contact-form-to-email'); ?></span>
                        <button type="submit" class="cfte-btn cfte-btn-primary" onclick="document.getElementById('cp_cfte_privacy_action').value='save';">
                            💾 <?php esc_html_e('Save Privacy Settings', 'contact-form-to-email'); ?>
                        </button>
                    </div>
                </form>

                <script type="text/javascript">
                function cfteToggleCustomRetention(val) {
                    var wrap = document.getElementById('cfte_retention_custom_wrap');
                    if (wrap) {
                        wrap.style.display = (val === 'custom') ? '' : 'none';
                    }
                }
                function cfteToggleZeroStorageNote(val) {
                    var note = document.getElementById('cfte_zero_storage_notice');
                    if (note) {
                        note.style.display = (val === '1') ? 'flex' : 'none';
                    }
                }
                function cfteRunPrivacyCleanupNow() {
                    if (!confirm('<?php echo esc_js( sprintf( __( 'Delete all submissions older than %d days right now? This cannot be undone.', 'contact-form-to-email' ), intval( $ret_days ) ) ); ?>')) {
                        return;
                    }
                    document.getElementById('cp_cfte_privacy_action').value = 'cleanup_now';
                    document.forms.cfte_privacy_settings_form.submit();
                }
                </script>
                <?php endif; ?>
            </div>
        </div>

        <?php
        $abilities_settings = class_exists( 'CP_ContactFormToEmail_Abilities' )
            ? CP_ContactFormToEmail_Abilities::get_settings()
            : array( 'mcp_mode' => 'readonly', 'allow_pii_messages' => false, 'show_in_rest' => true );
        $abilities_env = class_exists( 'CP_ContactFormToEmail_Abilities' )
            ? CP_ContactFormToEmail_Abilities::get_environment_status()
            : array( 'abilities_api_active' => false, 'mcp_adapter_active' => false, 'mcp_endpoint' => '', 'rest_endpoint' => '' );
        $abilities_catalog = class_exists( 'CP_ContactFormToEmail_Abilities' )
            ? CP_ContactFormToEmail_Abilities::get_abilities_catalog()
            : array();
        ?>

        <!-- AI & MCP Integration (WordPress Abilities API) Card -->
        <div id="metabox_abilities_mcp" class="cfte-card">
            <div class="cfte-card-header">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:700;">🤖 <?php esc_html_e('AI & MCP Integration (WordPress Abilities API)', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Expose Contact Form to Email tools to WordPress 6.9+ Abilities API and the official WordPress MCP Adapter. Strictly limited to site administrators (manage_options).', 'contact-form-to-email'); ?></p>
                </div>
                <div class="cfte-inline-row">
                    <span class="cfte-badge" style="<?php echo $abilities_env['abilities_api_active'] ? 'background:#dcfce7;color:#166534;' : 'background:#fef3c7;color:#92400e;'; ?>">
                        <?php echo $abilities_env['abilities_api_active'] ? '✅ ' . esc_html__('Abilities API Active', 'contact-form-to-email') : 'ℹ️ ' . esc_html__('Requires WP 6.9+', 'contact-form-to-email'); ?>
                    </span>
                    <span class="cfte-badge" style="<?php echo $abilities_env['mcp_adapter_active'] ? 'background:#dcfce7;color:#166534;' : 'background:#f1f5f9;color:#475569;'; ?>">
                        <?php echo $abilities_env['mcp_adapter_active'] ? '✅ ' . esc_html__('MCP Adapter Detected', 'contact-form-to-email') : '🔌 ' . esc_html__('MCP Adapter Optional', 'contact-form-to-email'); ?>
                    </span>
                </div>
            </div>
            <div class="cfte-card-body">
                <?php if ( ! $can_manage_privacy ) : ?>
                    <div class="cfte-alert cfte-alert-info" style="margin:0;">
                        <span>ℹ️</span>
                        <div><?php esc_html_e('Only site administrators (manage_options capability) can configure AI & MCP integration settings or execute plugin abilities.', 'contact-form-to-email'); ?></div>
                    </div>
                <?php else : ?>
                <form name="cfte_abilities_settings_form" action="" method="post">
                    <input type="hidden" name="cfte_abilities_nonce" value="<?php echo esc_attr( $abilities_nonce ); ?>" />
                    <input type="hidden" name="cp_cfte_abilities_action" value="save" />

                    <div class="cfte-grid-3">
                        <div class="cfte-field">
                            <label for="cfte_abilities_mcp_mode"><?php esc_html_e('MCP & Client Exposure Mode:', 'contact-form-to-email'); ?></label>
                            <select id="cfte_abilities_mcp_mode" name="cfte_abilities_mcp_mode">
                                <option value="readonly" <?php selected( $abilities_settings['mcp_mode'], 'readonly' ); ?>><?php esc_html_e('Read-Only (Recommended — forms, stats & diagnostics)', 'contact-form-to-email'); ?></option>
                                <option value="full" <?php selected( $abilities_settings['mcp_mode'], 'full' ); ?>><?php esc_html_e('Full Access (Read + Write & Cleanup tools)', 'contact-form-to-email'); ?></option>
                                <option value="disabled" <?php selected( $abilities_settings['mcp_mode'], 'disabled' ); ?>><?php esc_html_e('Disabled (Internal PHP / WP-CLI only)', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Controls which abilities are publicly discoverable through the WordPress MCP Adapter default server.', 'contact-form-to-email'); ?></span>
                        </div>

                        <div class="cfte-field">
                            <label for="cfte_abilities_allow_pii"><?php esc_html_e('Submission PII Access (Messages & Replies):', 'contact-form-to-email'); ?></label>
                            <select id="cfte_abilities_allow_pii" name="cfte_abilities_allow_pii">
                                <option value="0" <?php selected( $abilities_settings['allow_pii_messages'], false ); ?>><?php esc_html_e('Blocked (default — protects visitor message PII)', 'contact-form-to-email'); ?></option>
                                <option value="1" <?php selected( $abilities_settings['allow_pii_messages'], true ); ?>><?php esc_html_e('Allowed for authenticated administrators (list & reply)', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Keep blocked if you want AI assistants to inspect forms, stats, and email health without reading visitor messages.', 'contact-form-to-email'); ?></span>
                        </div>

                        <div class="cfte-field">
                            <label for="cfte_abilities_show_in_rest"><?php esc_html_e('WordPress Abilities REST API:', 'contact-form-to-email'); ?></label>
                            <select id="cfte_abilities_show_in_rest" name="cfte_abilities_show_in_rest">
                                <option value="1" <?php selected( $abilities_settings['show_in_rest'], true ); ?>><?php esc_html_e('Expose active abilities via REST API (default)', 'contact-form-to-email'); ?></option>
                                <option value="0" <?php selected( $abilities_settings['show_in_rest'], false ); ?>><?php esc_html_e('MCP only — hide from /wp-abilities/v1/ REST routes', 'contact-form-to-email'); ?></option>
                            </select>
                            <span class="cfte-help"><?php esc_html_e('Sets show_in_rest on exposed abilities for WordPress 6.9, 7.0, and 7.1+ REST compatibility.', 'contact-form-to-email'); ?></span>
                        </div>
                    </div>

                    <div class="cfte-subbox" style="margin-top:16px;padding:12px 16px;">
                        <div class="cfte-grid-2" style="gap:12px;">
                            <div>
                                <div style="font-size:12px;font-weight:700;color:var(--cfte-text);margin-bottom:4px;"><?php esc_html_e('MCP Adapter Default Server Endpoint:', 'contact-form-to-email'); ?></div>
                                <div class="cfte-shortcode-pill" style="max-width:100%;">
                                    <span style="overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html( $abilities_env['mcp_endpoint'] ); ?></span>
                                    <button type="button" class="cfte-mini-btn" onclick="cfte_copy_shortcode('<?php echo esc_js( $abilities_env['mcp_endpoint'] ); ?>', this);"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:12px;font-weight:700;color:var(--cfte-text);margin-bottom:4px;"><?php esc_html_e('WordPress Abilities REST Endpoint:', 'contact-form-to-email'); ?></div>
                                <div class="cfte-shortcode-pill" style="max-width:100%;">
                                    <span style="overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html( $abilities_env['rest_endpoint'] ); ?></span>
                                    <button type="button" class="cfte-mini-btn" onclick="cfte_copy_shortcode('<?php echo esc_js( $abilities_env['rest_endpoint'] ); ?>', this);"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cfte-inline-row" style="justify-content:space-between;margin-top:16px;">
                        <span class="cfte-help"><?php esc_html_e('All 12 abilities enforce WordPress Application Password / cookie authentication and require manage_options.', 'contact-form-to-email'); ?></span>
                        <button type="submit" class="cfte-btn cfte-btn-primary">
                            💾 <?php esc_html_e('Save AI & MCP Settings', 'contact-form-to-email'); ?>
                        </button>
                    </div>
                </form>

                <?php if ( ! empty( $abilities_catalog ) ) : ?>
                <details style="margin-top:16px;">
                    <summary style="cursor:pointer;font-weight:600;font-size:13px;color:var(--cfte-primary);">
                        <?php echo sprintf( esc_html__( 'View Registered Abilities & Live Exposure Status (%d)', 'contact-form-to-email' ), count( $abilities_catalog ) ); ?>
                    </summary>
                    <div class="cfte-table-wrap" style="margin-top:10px;border:1px solid var(--cfte-border);border-radius:8px;">
                        <table class="cfte-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Ability Name', 'contact-form-to-email'); ?></th>
                                    <th><?php esc_html_e('Type', 'contact-form-to-email'); ?></th>
                                    <th><?php esc_html_e('Access', 'contact-form-to-email'); ?></th>
                                    <th><?php esc_html_e('MCP Status', 'contact-form-to-email'); ?></th>
                                    <th><?php esc_html_e('Description', 'contact-form-to-email'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ( $abilities_catalog as $ab ) :
                                $ab_exposed = CP_ContactFormToEmail_Abilities::is_ability_exposed( $ab['tier'], ! empty( $ab['pii'] ), $abilities_settings );
                                $access_lbl = ! empty( $ab['destructive'] )
                                    ? __( 'Destructive', 'contact-form-to-email' )
                                    : ( $ab['tier'] === 'write' ? __( 'Write', 'contact-form-to-email' ) : __( 'Read-Only', 'contact-form-to-email' ) );
                                $access_style = ! empty( $ab['destructive'] )
                                    ? 'background:#fee2e2;color:#991b1b;'
                                    : ( $ab['tier'] === 'write' ? 'background:#fef3c7;color:#92400e;' : 'background:#e0f2fe;color:#075985;' );
                            ?>
                                <tr>
                                    <td><code><?php echo esc_html( $ab['name'] ); ?></code><?php if ( ! empty( $ab['pii'] ) ) : ?> <span class="cfte-badge" style="background:#f3e8ff;color:#6b21a8;font-size:10.5px;">PII</span><?php endif; ?></td>
                                    <td><?php echo esc_html( ucfirst( $ab['mcp_type'] ) ); ?></td>
                                    <td><span class="cfte-badge" style="<?php echo esc_attr( $access_style ); ?>font-size:11px;"><?php echo esc_html( $access_lbl ); ?></span></td>
                                    <td>
                                        <?php if ( $ab_exposed ) : ?>
                                            <span style="color:#166534;font-weight:600;font-size:12px;">● <?php esc_html_e('Exposed', 'contact-form-to-email'); ?></span>
                                        <?php else : ?>
                                            <span style="color:#64748b;font-size:12px;">○ <?php esc_html_e('Private', 'contact-form-to-email'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:12.5px;color:var(--cfte-text-muted);"><?php echo esc_html( $ab['summary'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
                <?php endif; ?>
                <?php endif; ?>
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

    <?php elseif ( $cfte_active_tab === 'addons' ) : ?>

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

    <?php endif; ?>

    </div> 
</div>