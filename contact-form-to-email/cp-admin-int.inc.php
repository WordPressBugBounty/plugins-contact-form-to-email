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

$ai_faq_cfg = class_exists( 'CP_ContactFormToEmail_AI_Chat' )
    ? CP_ContactFormToEmail_AI_Chat::parse_form_config( $this->get_option( 'ai_faq_config', '' ) )
    : array( 'enabled' => false );
$ai_env = class_exists( 'CP_ContactFormToEmail_AI_Engine' )
    ? CP_ContactFormToEmail_AI_Engine::get_environment_status()
    : array( 'wp_ai_available' => false, 'text_supported' => false, 'connectors_url' => admin_url( 'options-connectors.php' ) );

$form_fields_list = array();
$decoded_struct   = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_CFEMAIL_DEFAULT_form_structure ) ) );
if ( is_array( $decoded_struct ) && isset( $decoded_struct[0] ) && is_array( $decoded_struct[0] ) ) {
    foreach ( $decoded_struct[0] as $fobj ) {
        if ( is_object( $fobj ) && ! empty( $fobj->name ) ) {
            $form_fields_list[] = array(
                'name'  => (string) $fobj->name,
                'title' => isset( $fobj->title ) && $fobj->title !== '' ? (string) $fobj->title : (string) $fobj->name,
                'ftype' => isset( $fobj->ftype ) ? (string) $fobj->ftype : '',
            );
        }
    }
}
$published_pages = get_pages(
    array(
        'post_status' => 'publish',
        'sort_column' => 'post_title',
        'sort_order'  => 'ASC',
        'number'      => 100,
    )
);
?>


<div class="wrap cfte-admin-wrap cfte-admin-wrap--lg" id="cfteAdminApp">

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
                        <span class="cfte-badge">ID #<?php echo intval($this->item); ?></span>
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
                    🤝 3. <?php esc_html_e('Autoreply', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="4">
                    🔤 4. <?php esc_html_e('Texts & Validation', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="5">
                    🛡️ 5. <?php esc_html_e('Antispam', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="6">
                    📈 6. <?php esc_html_e('Reports', 'contact-form-to-email'); ?>
                </button>
                <button type="button" class="cfte-tab-trigger ahb-step" data-step="7">
                    🤖 7. <?php esc_html_e('AI Assistant', 'contact-form-to-email'); ?>
                    <?php if ( ! empty( $ai_faq_cfg['enabled'] ) ) : ?>
                        <span class="cfte-tab-live-dot" title="<?php esc_attr_e( 'Enabled', 'contact-form-to-email' ); ?>"></span>
                    <?php endif; ?>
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
                        var $easyFormQuery = jQuery.noConflict();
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
                        
                        <div class="form-builder">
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
                                <?php esc_html_e('Next Step: Autoreply', 'contact-form-to-email'); ?> &rarr;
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
                                <?php esc_html_e('Next Step: Antispam', 'contact-form-to-email'); ?> &rarr;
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
                                &larr; <?php esc_html_e('Previous: Antispam', 'contact-form-to-email'); ?>
                            </button>
                            <button type="button" class="cfte-btn cfte-btn-soft" onclick="ahbGoToStep(7);">
                                <?php esc_html_e('Next Step: AI Assistant', 'contact-form-to-email'); ?> &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 STEP 7: AI FAQ ASSISTANT & HUMAN HANDOFF (WP 7.0+)
                 ========================================== -->
            <div class="ahb-adintsection" data-step="7">
                <input type="hidden" name="ai_faq_section_present" value="1" />

                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🤖 <?php esc_html_e('AI FAQ Assistant & Human Handoff (WordPress 7.0+)', 'contact-form-to-email'); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e('Answer common visitor questions automatically from your site knowledge before they contact you, with 1-click handoff straight into this contact form.', 'contact-form-to-email'); ?></p>
                        </div>
                        <div style="min-width:220px;">
                            <label class="cfte-label" style="margin-bottom:4px;"><?php esc_html_e('Enable AI FAQ Assistant?', 'contact-form-to-email'); ?></label>
                            <select name="ai_faq_enabled" id="ai_faq_enabled">
                                <option value="false" <?php selected( empty( $ai_faq_cfg['enabled'] ), true ); ?>><?php esc_html_e('No — Disabled (default)', 'contact-form-to-email'); ?></option>
                                <option value="true" <?php selected( ! empty( $ai_faq_cfg['enabled'] ), true ); ?>><?php esc_html_e('Yes — Enabled on this form', 'contact-form-to-email'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="cfte-card-body">
                        <?php if ( empty( $ai_env['wp_ai_available'] ) ) : ?>
                        <div class="cfte-alert cfte-alert-warning" style="margin-top:0;">
                            <span>ℹ️</span>
                            <div>
                                <strong><?php esc_html_e('Requires WordPress 7.0+:', 'contact-form-to-email'); ?></strong>
                                <?php esc_html_e('The AI FAQ Assistant uses WordPress core\'s native AI Client (wp_ai_client_prompt). Upgrade to WordPress 7.0+ and configure a provider under Settings → Connectors to activate it on the frontend.', 'contact-form-to-email'); ?>
                            </div>
                        </div>
                        <?php elseif ( empty( $ai_env['text_supported'] ) ) : ?>
                        <div class="cfte-alert cfte-alert-warning" style="margin-top:0;">
                            <span>🔑</span>
                            <div>
                                <strong><?php esc_html_e('No AI Connector Ready Yet:', 'contact-form-to-email'); ?></strong>
                                <?php esc_html_e('Configure an AI provider under', 'contact-form-to-email'); ?>
                                <a href="<?php echo esc_url( $ai_env['connectors_url'] ); ?>" style="font-weight:700;"><?php esc_html_e('Settings → Connectors', 'contact-form-to-email'); ?></a>
                                <?php esc_html_e('and verify your models under', 'contact-form-to-email'); ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter . '_tools#metabox_ai_engine' ) ); ?>" style="font-weight:700;"><?php esc_html_e('Settings & Tools → AI Models & Diagnostics', 'contact-form-to-email'); ?></a>.
                            </div>
                        </div>
                        <?php else : ?>
                        <div class="cfte-alert cfte-alert-info" style="margin-top:0;">
                            <span>✅</span>
                            <div>
                                <strong><?php esc_html_e('WordPress AI Ready:', 'contact-form-to-email'); ?></strong>
                                <?php esc_html_e('Requests automatically use your global model fallback chain and cooldown rules configured under', 'contact-form-to-email'); ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter . '_tools#metabox_ai_engine' ) ); ?>" style="font-weight:700;"><?php esc_html_e('Settings & Tools', 'contact-form-to-email'); ?></a>.
                                <?php esc_html_e('If all models fail or daily budget is reached, the widget degrades smoothly to the standard contact form so zero leads are lost.', 'contact-form-to-email'); ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Appearance & Placement -->
                        <div class="cfte-section-divider">
                            <h4><?php esc_html_e('Appearance, Placement & Labels', 'contact-form-to-email'); ?></h4>
                        </div>

                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label for="ai_faq_display_mode"><?php esc_html_e('Display Mode', 'contact-form-to-email'); ?></label>
                                <select id="ai_faq_display_mode" name="ai_faq_display_mode">
                                    <option value="inline" <?php selected( $ai_faq_cfg['display_mode'], 'inline' ); ?>><?php esc_html_e('Inline "Ask AI First" panel above the form (Recommended)', 'contact-form-to-email'); ?></option>
                                    <option value="floating" <?php selected( $ai_faq_cfg['display_mode'], 'floating' ); ?>><?php esc_html_e('Floating chat button & drawer linked to this form', 'contact-form-to-email'); ?></option>
                                </select>
                                <span class="cfte-help"><?php esc_html_e('Inline mode blends naturally into Contact pages with zero floating clutter.', 'contact-form-to-email'); ?></span>
                            </div>

                            <div class="cfte-field">
                                <label for="ai_faq_assistant_title"><?php esc_html_e('Assistant Title', 'contact-form-to-email'); ?></label>
                                <input type="text" id="ai_faq_assistant_title" name="ai_faq_assistant_title" value="<?php echo esc_attr( $ai_faq_cfg['assistant_title'] ); ?>" />
                            </div>

                            <div class="cfte-field">
                                <label for="ai_faq_accent_color"><?php esc_html_e('Accent Color', 'contact-form-to-email'); ?></label>
                                <input type="color" id="ai_faq_accent_color" name="ai_faq_accent_color" value="<?php echo esc_attr( $ai_faq_cfg['accent_color'] ); ?>" />
                            </div>
                        </div>

                        <div class="cfte-grid cfte-cols-2">
                            <div class="cfte-field">
                                <label for="ai_faq_welcome_message"><?php esc_html_e('Welcome Message', 'contact-form-to-email'); ?></label>
                                <textarea id="ai_faq_welcome_message" name="ai_faq_welcome_message" rows="2"><?php echo esc_textarea( $ai_faq_cfg['welcome_message'] ); ?></textarea>
                            </div>
                            <div class="cfte-field">
                                <label for="ai_faq_input_placeholder"><?php esc_html_e('Input Placeholder', 'contact-form-to-email'); ?></label>
                                <input type="text" id="ai_faq_input_placeholder" name="ai_faq_input_placeholder" value="<?php echo esc_attr( $ai_faq_cfg['input_placeholder'] ); ?>" />
                                <label for="ai_faq_handoff_label" style="margin-top:8px;"><?php esc_html_e('Human Handoff Button Label', 'contact-form-to-email'); ?></label>
                                <input type="text" id="ai_faq_handoff_label" name="ai_faq_handoff_label" value="<?php echo esc_attr( $ai_faq_cfg['handoff_label'] ); ?>" />
                            </div>
                        </div>

                        <!-- Knowledge Base -->
                        <div class="cfte-section-divider">
                            <h4><?php esc_html_e('Knowledge Base (Strictly Grounded Local Retrieval)', 'contact-form-to-email'); ?></h4>
                        </div>

                        <div class="cfte-grid">
                            <div class="cfte-field">
                                <label for="ai_faq_business_context"><?php esc_html_e('Business Summary, Hours & Key Policies', 'contact-form-to-email'); ?></label>
                                <textarea id="ai_faq_business_context" name="ai_faq_business_context" rows="4" placeholder="<?php esc_attr_e( 'Example: We are open Monday–Friday 9am–6pm CET. Standard shipping takes 2–4 business days. Returns are accepted within 30 days...', 'contact-form-to-email' ); ?>"><?php echo esc_textarea( $ai_faq_cfg['business_context'] ); ?></textarea>
                                <span class="cfte-help"><?php esc_html_e('Up to 6,000 characters. Plain text facts about your business, services, pricing rules, hours, and policies.', 'contact-form-to-email'); ?></span>
                            </div>
                        </div>

                        <!-- Q&A Pairs Repeater -->
                        <div class="cfte-field" style="margin-top:16px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                                <label style="margin:0;"><?php esc_html_e('Frequently Asked Questions (Q&A Pairs)', 'contact-form-to-email'); ?></label>
                                <button type="button" class="cfte-btn cfte-btn-soft" id="cfte-add-qa-btn">
                                    ➕ <?php esc_html_e('Add Q&A Pair', 'contact-form-to-email'); ?>
                                </button>
                            </div>
                            <span class="cfte-help"><?php esc_html_e('Add up to 30 concise Q&A pairs. Only the most relevant entries are sent with each visitor question to keep responses fast and accurate.', 'contact-form-to-email'); ?></span>

                            <div id="cfte-qa-list" class="cfte-qa-list">
                                <?php
                                $qa_pairs = ! empty( $ai_faq_cfg['faq_pairs'] ) && is_array( $ai_faq_cfg['faq_pairs'] ) ? $ai_faq_cfg['faq_pairs'] : array();
                                foreach ( $qa_pairs as $pair ) :
                                ?>
                                <div class="cfte-qa-row">
                                    <div class="cfte-qa-inputs">
                                        <input type="text" name="ai_faq_qa_q[]" value="<?php echo esc_attr( $pair['q'] ); ?>" placeholder="<?php esc_attr_e( 'Question (e.g., What are your support hours?)', 'contact-form-to-email' ); ?>" />
                                        <textarea name="ai_faq_qa_a[]" rows="2" placeholder="<?php esc_attr_e( 'Answer...', 'contact-form-to-email' ); ?>"><?php echo esc_textarea( $pair['a'] ); ?></textarea>
                                    </div>
                                    <button type="button" class="cfte-btn cfte-btn-danger cfte-qa-remove" title="<?php esc_attr_e( 'Remove Q&A pair', 'contact-form-to-email' ); ?>">&times;</button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Published WordPress Pages Selector -->
                        <div class="cfte-field" style="margin-top:16px;">
                            <label><?php esc_html_e('Include Published WordPress Pages (Optional — up to 10 pages)', 'contact-form-to-email'); ?></label>
                            <span class="cfte-help"><?php esc_html_e('Select public pages (such as FAQ, About, Shipping, or Pricing). Shortcodes and HTML are stripped automatically; password-protected or draft pages are never included.', 'contact-form-to-email'); ?></span>
                            <?php if ( ! empty( $published_pages ) ) : ?>
                            <div class="cfte-pages-checklist">
                                <?php
                                $selected_pids = ! empty( $ai_faq_cfg['source_page_ids'] ) && is_array( $ai_faq_cfg['source_page_ids'] ) ? $ai_faq_cfg['source_page_ids'] : array();
                                foreach ( $published_pages as $pg ) :
                                    if ( ! empty( $pg->post_password ) ) {
                                        continue;
                                    }
                                ?>
                                <label class="cfte-pages-check-item">
                                    <input type="checkbox" name="ai_faq_source_pages[]" value="<?php echo intval( $pg->ID ); ?>" <?php checked( in_array( intval( $pg->ID ), $selected_pids, true ) ); ?> />
                                    <span><?php echo esc_html( $pg->post_title !== '' ? $pg->post_title : '#' . intval( $pg->ID ) ); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <?php else : ?>
                            <div class="cfte-help"><?php esc_html_e('No published pages found yet.', 'contact-form-to-email'); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Guardrails, Transparency & Cost Controls -->
                        <div class="cfte-section-divider">
                            <h4><?php esc_html_e('Guardrails, EU AI Act Transparency & Cost Controls', 'contact-form-to-email'); ?></h4>
                        </div>

                        <div class="cfte-grid cfte-cols-2">
                            <div class="cfte-field">
                                <label for="ai_faq_system_guardrail"><?php esc_html_e('Assistant Grounding & Tone Instructions', 'contact-form-to-email'); ?></label>
                                <textarea id="ai_faq_system_guardrail" name="ai_faq_system_guardrail" rows="3"><?php echo esc_textarea( $ai_faq_cfg['system_guardrail'] ); ?></textarea>
                                <span class="cfte-help"><?php esc_html_e('Core anti-hallucination and anti-prompt-injection rules are always enforced server-side in addition to these instructions.', 'contact-form-to-email'); ?></span>
                            </div>

                            <div class="cfte-field">
                                <label for="ai_faq_disclosure_text"><?php esc_html_e('AI Disclosure Badge (EU AI Act Art. 50)', 'contact-form-to-email'); ?></label>
                                <input type="text" id="ai_faq_disclosure_text" name="ai_faq_disclosure_text" value="<?php echo esc_attr( $ai_faq_cfg['disclosure_text'] ); ?>" />
                                <span class="cfte-help"><?php esc_html_e('Clearly informs visitors they are interacting with an AI assistant.', 'contact-form-to-email'); ?></span>

                                <label for="ai_faq_require_consent" style="margin-top:10px;"><?php esc_html_e('Require Pre-Chat Privacy/GDPR Checkbox?', 'contact-form-to-email'); ?></label>
                                <select id="ai_faq_require_consent" name="ai_faq_require_consent">
                                    <option value="false" <?php selected( empty( $ai_faq_cfg['require_consent'] ), true ); ?>><?php esc_html_e('No — Show disclosure banner only', 'contact-form-to-email'); ?></option>
                                    <option value="true" <?php selected( ! empty( $ai_faq_cfg['require_consent'] ), true ); ?>><?php esc_html_e('Yes — Visitor must check consent box before asking', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cfte-grid">
                            <div class="cfte-field">
                                <label for="ai_faq_consent_label"><?php esc_html_e('Pre-Chat Consent Checkbox Text', 'contact-form-to-email'); ?></label>
                                <input type="text" id="ai_faq_consent_label" name="ai_faq_consent_label" value="<?php echo esc_attr( $ai_faq_cfg['consent_label'] ); ?>" />
                            </div>
                        </div>

                        <div class="cfte-grid cfte-cols-4">
                            <div class="cfte-field">
                                <label for="ai_faq_max_turns"><?php esc_html_e('Max Turns / Session', 'contact-form-to-email'); ?></label>
                                <input type="number" id="ai_faq_max_turns" name="ai_faq_max_turns" min="1" max="20" value="<?php echo intval( $ai_faq_cfg['max_turns'] ); ?>" />
                                <span class="cfte-help"><?php esc_html_e('Auto-hands off to form when reached.', 'contact-form-to-email'); ?></span>
                            </div>
                            <div class="cfte-field">
                                <label for="ai_faq_rate_limit_per_min"><?php esc_html_e('Rate Limit (req/min/IP)', 'contact-form-to-email'); ?></label>
                                <input type="number" id="ai_faq_rate_limit_per_min" name="ai_faq_rate_limit_per_min" min="1" max="30" value="<?php echo intval( $ai_faq_cfg['rate_limit_per_min'] ); ?>" />
                                <span class="cfte-help"><?php esc_html_e('Prevents automated flooding.', 'contact-form-to-email'); ?></span>
                            </div>
                            <div class="cfte-field">
                                <label for="ai_faq_daily_budget"><?php esc_html_e('Daily Request Budget', 'contact-form-to-email'); ?></label>
                                <input type="number" id="ai_faq_daily_budget" name="ai_faq_daily_budget" min="10" max="5000" value="<?php echo intval( $ai_faq_cfg['daily_budget'] ); ?>" />
                                <span class="cfte-help"><?php esc_html_e('Protects your AI API spend.', 'contact-form-to-email'); ?></span>
                            </div>
                            <div class="cfte-field">
                                <label for="ai_faq_max_tokens"><?php esc_html_e('Max Reply Tokens', 'contact-form-to-email'); ?></label>
                                <input type="number" id="ai_faq_max_tokens" name="ai_faq_max_tokens" min="100" max="800" value="<?php echo intval( $ai_faq_cfg['max_tokens'] ); ?>" />
                                <span class="cfte-help"><?php esc_html_e('Keeps replies concise and fast.', 'contact-form-to-email'); ?></span>
                            </div>
                        </div>

                        <!-- Human Handoff Mapping -->
                        <div class="cfte-section-divider">
                            <h4><?php esc_html_e('Human Handoff Field Mapping', 'contact-form-to-email'); ?></h4>
                        </div>

                        <div class="cfte-grid cfte-cols-3">
                            <div class="cfte-field">
                                <label for="ai_faq_handoff_subject_field"><?php esc_html_e('Pre-fill Subject Field', 'contact-form-to-email'); ?></label>
                                <select id="ai_faq_handoff_subject_field" name="ai_faq_handoff_subject_field">
                                    <option value=""><?php esc_html_e('Auto-detect (Recommended)', 'contact-form-to-email'); ?></option>
                                    <?php foreach ( $form_fields_list as $fl ) : ?>
                                        <option value="<?php echo esc_attr( $fl['name'] ); ?>" <?php selected( $ai_faq_cfg['handoff_subject_field'], $fl['name'] ); ?>>
                                            <?php echo esc_html( $fl['title'] . ' (' . $fl['name'] . ')' ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="cfte-field">
                                <label for="ai_faq_handoff_message_field"><?php esc_html_e('Pre-fill Message Field', 'contact-form-to-email'); ?></label>
                                <select id="ai_faq_handoff_message_field" name="ai_faq_handoff_message_field">
                                    <option value=""><?php esc_html_e('Auto-detect textarea (Recommended)', 'contact-form-to-email'); ?></option>
                                    <?php foreach ( $form_fields_list as $fl ) : ?>
                                        <option value="<?php echo esc_attr( $fl['name'] ); ?>" <?php selected( $ai_faq_cfg['handoff_message_field'], $fl['name'] ); ?>>
                                            <?php echo esc_html( $fl['title'] . ' (' . $fl['name'] . ')' ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="cfte-field">
                                <label for="ai_faq_attach_transcript"><?php esc_html_e('Attach Chat Transcript on Handoff?', 'contact-form-to-email'); ?></label>
                                <select id="ai_faq_attach_transcript" name="ai_faq_attach_transcript">
                                    <option value="true" <?php selected( ! empty( $ai_faq_cfg['attach_transcript'] ), true ); ?>><?php esc_html_e('Yes — Append short Q&A summary to message (Recommended)', 'contact-form-to-email'); ?></option>
                                    <option value="false" <?php selected( empty( $ai_faq_cfg['attach_transcript'] ), true ); ?>><?php esc_html_e('No — Pre-fill visitor\'s latest question only', 'contact-form-to-email'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cfte-step-nav">
                            <button type="button" class="cfte-btn cfte-btn-secondary" onclick="ahbGoToStep(6);">
                                &larr; <?php esc_html_e('Previous: Automatic Reports', 'contact-form-to-email'); ?>
                            </button>
                            <span></span>
                        </div>
                    </div>
                </div>

                <script type="text/javascript">
                jQuery(function($) {
                    var maxQa = 30;
                    $('#cfte-add-qa-btn').on('click', function() {
                        var $list = $('#cfte-qa-list');
                        if ($list.find('.cfte-qa-row').length >= maxQa) {
                            alert('<?php echo esc_js( __( 'Maximum of 30 Q&A pairs reached for this form.', 'contact-form-to-email' ) ); ?>');
                            return;
                        }
                        var rowHtml = '<div class="cfte-qa-row">'
                            + '<div class="cfte-qa-inputs">'
                            + '<input type="text" name="ai_faq_qa_q[]" value="" placeholder="<?php echo esc_js( __( 'Question (e.g., What are your support hours?)', 'contact-form-to-email' ) ); ?>" />'
                            + '<textarea name="ai_faq_qa_a[]" rows="2" placeholder="<?php echo esc_js( __( 'Answer...', 'contact-form-to-email' ) ); ?>"></textarea>'
                            + '</div>'
                            + '<button type="button" class="cfte-btn cfte-btn-danger cfte-qa-remove" title="<?php echo esc_js( __( 'Remove Q&A pair', 'contact-form-to-email' ) ); ?>">&times;</button>'
                            + '</div>';
                        $list.append(rowHtml);
                    });

                    $('#cfte-qa-list').on('click', '.cfte-qa-remove', function() {
                        $(this).closest('.cfte-qa-row').remove();
                    });
                });
                </script>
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