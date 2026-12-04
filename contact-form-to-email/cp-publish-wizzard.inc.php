<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! defined( 'CP_CFEMAIL_AUTH_INCLUDE' ) ) {
    echo 'Direct access not allowed.';
    exit;
}
if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
    echo 'Direct access not allowed.';
    exit;
}

global $wpdb;
$nonce  = wp_create_nonce( 'cpappb_actions_pwizard' );
$myrows = $wpdb->get_results( "SELECT id, form_name FROM " . $wpdb->prefix . $this->table_items );
if ( empty( $this->item ) && ! empty( $myrows ) ) {
    $this->item = intval( $myrows[0]->id );
}
?>


<div class="wrap cfte-admin-wrap cfte-admin-wrap--md">

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-header-left">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter ) ); ?>" class="cfte-back-btn">
                &larr; <?php esc_html_e( 'All Forms', 'contact-form-to-email' ); ?>
            </a>
            <div class="cfte-title-group">
                <h1>
                    🚀 <?php esc_html_e( 'Publish Contact Form', 'contact-form-to-email' ); ?>
                    <?php if ( ! empty( $this->item ) ) : ?>
                        <span class="cfte-badge" id="cfte_header_badge">ID #<?php echo intval( $this->item ); ?></span>
                    <?php endif; ?>
                </h1>
                <p class="cfte-subtitle"><?php echo esc_html( $this->plugin_name ); ?> &mdash; <?php esc_html_e( 'Embed your contact form into a new or existing page, post, or block editor', 'contact-form-to-email' ); ?></p>
            </div>
        </div>

        <div class="cfte-header-actions">
            <?php if ( ! empty( $this->item ) ) : ?>
                <a id="cfte_edit_settings_link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter . '&cal=' . intval( $this->item ) ) ); ?>" class="cfte-btn cfte-btn-secondary">
                    ⚙️ <?php esc_html_e( 'Form Settings', 'contact-form-to-email' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <form method="post" action="?page=<?php echo esc_attr( $this->menu_parameter ); ?>&pwizard=1" name="regForm" id="regForm">
        <input name="cp_contactformtoemail_do_action_loaded" type="hidden" value="wizard" />
        <input name="anonce" type="hidden" value="<?php echo esc_attr( $nonce ); ?>" />

        <?php if ( ! empty( $this->publishError ) ) : ?>
            <div class="cfte-error-notice">
                <span>⚠️</span>
                <span><?php echo esc_html( $this->publishError ); ?></span>
            </div>
        <?php endif; ?>

        <?php if ( $this->get_param( 'cp_contactformtoemail_do_action_loaded' ) == 'wizard' && empty( $this->publishError ) && ! empty( $this->postURL ) ) : 
            $cal_id   = intval( $this->get_param( 'cp_contactformtoemail_id' ) );
            $is_draft = ( isset( $this->postStatus ) && $this->postStatus === 'draft' );
        ?>
            <!-- Post-Publish Success Screen -->
            <div class="cfte-success-card">
                <div class="cfte-success-header">
                    <span class="cfte-success-icon">✓</span>
                    <div>
                        <h2><?php echo $is_draft ? esc_html__( 'Draft Created With Your Contact Form!', 'contact-form-to-email' ) : esc_html__( 'Great! Form Successfully Published', 'contact-form-to-email' ); ?></h2>
                        <p class="cfte-subtitle"><?php echo $is_draft ? esc_html__( 'Your contact form has been inserted into a private draft so you can preview it before going live.', 'contact-form-to-email' ) : esc_html__( 'Your contact form is live and ready to receive submissions.', 'contact-form-to-email' ); ?></p>
                    </div>
                </div>

                <div class="cfte-url-box">
                    <span><?php echo $is_draft ? esc_html__( 'Preview URL:', 'contact-form-to-email' ) : esc_html__( 'Live Page URL:', 'contact-form-to-email' ); ?></span>
                    <a href="<?php echo esc_url( $this->postURL ); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo esc_html( $this->postURL ); ?> &#8599;
                    </a>
                </div>

                <div style="display:flex;flex-wrap:wrap;gap:12px;">
                    <a class="cfte-btn cfte-btn-primary" href="<?php echo esc_url( $this->postURL ); ?>" target="_blank" rel="noopener noreferrer">
                        🌐 <?php echo $is_draft ? esc_html__( 'Preview Draft Page', 'contact-form-to-email' ) : esc_html__( 'View Page', 'contact-form-to-email' ); ?> &#8599;
                    </a>
                    <?php if ( ! empty( $this->postEditURL ) ) : ?>
                        <a class="cfte-btn cfte-btn-soft" href="<?php echo esc_url( $this->postEditURL ); ?>">
                            ✏️ <?php esc_html_e( 'Edit Page in WordPress', 'contact-form-to-email' ); ?>
                        </a>
                    <?php endif; ?>
                    <a class="cfte-btn cfte-btn-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter . '&cal=' . intval( $cal_id ) ) ); ?>">
                        ⚙️ <?php esc_html_e( 'Edit Form Settings', 'contact-form-to-email' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter ) ); ?>" class="cfte-btn cfte-btn-secondary">
                        🗂️ <?php esc_html_e( 'All Forms', 'contact-form-to-email' ); ?>
                    </a>
                </div>

                <?php if ( $is_draft ) : ?>
                <div class="cfte-draft-notice">
                    <span>💡</span>
                    <div>
                        <strong><?php esc_html_e( 'Draft Reminder:', 'contact-form-to-email' ); ?></strong>
                        <?php esc_html_e( 'This page is currently saved as a draft. Click "Edit Page in WordPress" and hit Publish when you are ready for visitors to see it.', 'contact-form-to-email' ); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        <?php else : ?>

            <div class="cfte-wizard-grid">
                <!-- Left Column: Interactive Publish Wizard -->
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">🪄 <?php esc_html_e( 'Automatic Page / Post Publisher', 'contact-form-to-email' ); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e( 'Automatically create a new page/post or insert the form into an existing one.', 'contact-form-to-email' ); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">

                        <div class="cfte-field">
                            <label for="cp_contactformtoemail_id"><?php esc_html_e( '1. Select contact form', 'contact-form-to-email' ); ?></label>
                            <select id="cp_contactformtoemail_id" name="cp_contactformtoemail_id" onchange="cfte_update_shortcode(this.value);">
                                <?php
                                foreach ( $myrows as $item ) {
                                    echo '<option value="' . esc_attr( $item->id ) . '"' . selected( $item->id, $this->item, false ) . '>#' . intval( $item->id ) . ' — ' . esc_html( $item->form_name ) . '</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="cfte-field">
                            <label for="whereto"><?php esc_html_e( '2. Where do you want to publish it?', 'contact-form-to-email' ); ?></label>
                            <select name="whereto" id="whereto" onchange="mvpublish_displayoption(this);">
                                <option value="0"><?php esc_html_e( 'Into a new page', 'contact-form-to-email' ); ?></option>
                                <option value="1"><?php esc_html_e( 'Into a new post', 'contact-form-to-email' ); ?></option>
                                <option value="2"><?php esc_html_e( 'Into an existing page', 'contact-form-to-email' ); ?></option>
                                <option value="3"><?php esc_html_e( 'Into an existing post', 'contact-form-to-email' ); ?></option>
                                <option value="4" style="color:#64748b;"><?php esc_html_e( 'Widget in a sidebar, header or footer (Pro version)', 'contact-form-to-email' ); ?></option>
                            </select>
                        </div>

                        <!-- Inline Pro Notice if Widget is clicked -->
                        <div id="cfte_widget_upgrade_notice" class="cfte-pro-callout">
                            <strong style="color:var(--cfte-primary);display:block;margin-bottom:4px;">⚡ <?php esc_html_e( 'Sidebar & Footer Widget Available in Pro', 'contact-form-to-email' ); ?></strong>
                            <span style="color:var(--cfte-text-muted);display:block;margin-bottom:10px;">
                                <?php esc_html_e( 'The dedicated sidebar, header, and footer widget is included in the upgraded commercial versions. Meanwhile, you can publish into any page or post below.', 'contact-form-to-email' ); ?>
                            </span>
                            <a href="https://form2email.dwbooster.com/download" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-soft" style="padding:6px 12px;font-size:12px;">
                                🚀 <?php esc_html_e( 'Explore Pro Features', 'contact-form-to-email' ); ?>
                            </a>
                        </div>

                        <div class="cfte-field" id="posttitle_row">
                            <label for="posttitle"><?php esc_html_e( '3. Page / Post Title', 'contact-form-to-email' ); ?></label>
                            <input type="text" name="posttitle" id="posttitle" value="<?php echo esc_attr__( 'Contact Form', 'contact-form-to-email' ); ?>" />
                        </div>

                        <div class="cfte-field" id="publishstatus_row">
                            <label for="publishstatus"><?php esc_html_e( '4. Initial Visibility Status', 'contact-form-to-email' ); ?></label>
                            <select name="publishstatus" id="publishstatus">
                                <option value="draft"><?php esc_html_e( 'Draft (Preview privately first)', 'contact-form-to-email' ); ?></option>
                                <option value="publish" selected><?php esc_html_e( 'Published immediately (Live)', 'contact-form-to-email' ); ?></option>
                            </select>
                        </div>

                        <div class="cfte-field" id="select_page_row" style="display:none;">
                            <label for="publishpage"><?php esc_html_e( '3. Select existing page', 'contact-form-to-email' ); ?></label>
                            <?php
                            wp_dropdown_pages( array(
                                'name'              => 'publishpage',
                                'id'                => 'publishpage',
                                'show_option_none'  => esc_html__( '— Select a page —', 'contact-form-to-email' ),
                                'option_none_value' => '0',
                            ) );
                            ?>
                        </div>

                        <div class="cfte-field" id="select_post_row" style="display:none;">
                            <label for="publishpost"><?php esc_html_e( '3. Select existing post', 'contact-form-to-email' ); ?></label>
                            <select name="publishpost" id="publishpost">
                                <?php
                                $posts_list = get_posts( array( 'numberposts' => 100, 'post_status' => array( 'publish', 'draft' ) ) );
                                foreach ( $posts_list as $p ) {
                                    echo '<option value="' . esc_attr( $p->ID ) . '">' . esc_html( $p->post_title ) . '</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="cfte-field" id="embedplacement_row" style="display:none;">
                            <label for="embedplacement"><?php esc_html_e( '4. Where in the page should the form be added?', 'contact-form-to-email' ); ?></label>
                            <select name="embedplacement" id="embedplacement">
                                <option value="bottom" selected><?php esc_html_e( 'At the bottom of the page (Recommended)', 'contact-form-to-email' ); ?></option>
                                <option value="top"><?php esc_html_e( 'At the top of the page', 'contact-form-to-email' ); ?></option>
                            </select>
                        </div>

                        <div class="cfte-field" id="embedmode_row">
                            <label for="embedmode"><?php esc_html_e( 'Embed Format', 'contact-form-to-email' ); ?></label>
                            <select name="embedmode" id="embedmode">
                                <option value="block" selected><?php esc_html_e( 'WordPress Block (Recommended for Block Editor)', 'contact-form-to-email' ); ?></option>
                                <option value="shortcode"><?php esc_html_e( 'Classic Shortcode (Best for Classic Editor / Page Builders)', 'contact-form-to-email' ); ?></option>
                            </select>
                        </div>

                        <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--cfte-border);display:flex;justify-content:flex-end;">
                            <button type="submit" id="subbtnnow" class="cfte-btn cfte-btn-primary">
                                🚀 <?php esc_html_e( 'Publish Contact Form Now', 'contact-form-to-email' ); ?>
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Right Column: Quick Shortcode & Page Builder Instructions -->
                <div class="cfte-card">
                    <div class="cfte-card-header">
                        <div>
                            <h3 class="cfte-card-title">📋 <?php esc_html_e( 'Manual Embed & Page Builders', 'contact-form-to-email' ); ?></h3>
                            <p class="cfte-card-desc"><?php esc_html_e( 'Prefer to place the form manually? Use any of these methods.', 'contact-form-to-email' ); ?></p>
                        </div>
                    </div>
                    <div class="cfte-card-body">

                        <div class="cfte-field">
                            <label><?php esc_html_e( 'Quick Shortcode', 'contact-form-to-email' ); ?></label>
                            <div class="cfte-shortcode-box">
                                <code id="cfte_shortcode_text">[<?php echo esc_html( $this->shorttag ); ?> id="<?php echo intval( $this->item ); ?>"]</code>
                                <button type="button" class="cfte-btn cfte-btn-soft" style="padding:6px 12px;font-size:12px;" onclick="cfte_copy_shortcode(this);">
                                    <?php esc_html_e( 'Copy', 'contact-form-to-email' ); ?>
                                </button>
                            </div>
                            <span class="cfte-help"><?php esc_html_e( 'Paste this shortcode into any WordPress page, post, Elementor widget, Divi module, or text widget.', 'contact-form-to-email' ); ?></span>
                        </div>

                        <div style="margin-top:20px;">
                            <div class="cfte-method-item">
                                <h4>🧱 <?php esc_html_e( 'Gutenberg Block Editor', 'contact-form-to-email' ); ?></h4>
                                <p><?php esc_html_e( 'In the WordPress Block Editor, click the "+" block inserter, search for "Contact Form to Email", and select your form from the block settings.', 'contact-form-to-email' ); ?></p>
                            </div>

                            <div class="cfte-method-item">
                                <h4>🎨 <?php esc_html_e( 'Elementor, Divi & Page Builders', 'contact-form-to-email' ); ?></h4>
                                <p><?php esc_html_e( 'Add a standard "Shortcode" or "Text/HTML" widget in your page builder and paste the shortcode above.', 'contact-form-to-email' ); ?></p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        <?php endif; ?>
    </form>
</div>

<script type="text/javascript">
function cfte_update_shortcode(calId) {
    var parsedId = parseInt(calId, 10);
    var codeEl = document.getElementById('cfte_shortcode_text');
    if (codeEl) {
        codeEl.textContent = '[<?php echo esc_js( $this->shorttag ); ?> id="' + parsedId + '"]';
    }
    var badgeEl = document.getElementById('cfte_header_badge');
    if (badgeEl) {
        badgeEl.textContent = 'ID #' + parsedId;
    }
    var settingsLink = document.getElementById('cfte_edit_settings_link');
    if (settingsLink) {
        settingsLink.href = '<?php echo esc_js( admin_url( 'admin.php?page=' . $this->menu_parameter . '&cal=' ) ); ?>' + parsedId;
    }
}

function cfte_copy_shortcode(btn) {
    var codeEl = document.getElementById('cfte_shortcode_text');
    if (!codeEl) return;

    var text = (codeEl.textContent || codeEl.innerText).trim();

    function showCopiedFeedback() {
        var originalText = btn.getAttribute('data-original') || btn.textContent;
        btn.setAttribute('data-original', originalText);
        btn.textContent = '✓ Copied!';
        setTimeout(function() {
            btn.textContent = originalText;
        }, 2000);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(showCopiedFeedback).catch(function() {
            cfte_fallback_copy(text, showCopiedFeedback);
        });
    } else {
        cfte_fallback_copy(text, showCopiedFeedback);
    }
}

function cfte_fallback_copy(text, callback) {
    var tempTextArea = document.createElement('textarea');
    tempTextArea.value = text;
    tempTextArea.style.position = 'fixed';
    tempTextArea.style.top = '0';
    tempTextArea.style.left = '-9999px';
    tempTextArea.setAttribute('readonly', '');
    
    document.body.appendChild(tempTextArea);
    tempTextArea.focus();
    tempTextArea.select();

    try {
        var successful = document.execCommand('copy');
        if (successful && typeof callback === 'function') {
            callback();
        }
    } catch (err) {
        console.error('Could not copy shortcode:', err);
    }

    document.body.removeChild(tempTextArea);
}

function mvpublish_displayoption(sel) {
    var val = sel.value;
    var upgradeBox = document.getElementById("cfte_widget_upgrade_notice");

    if (val === '4') {
        if (upgradeBox) upgradeBox.style.display = 'block';
        sel.value = '0';
        val = '0';
    } else if (upgradeBox) {
        upgradeBox.style.display = 'none';
    }

    document.getElementById("posttitle_row").style.display = (val === '0' || val === '1') ? '' : 'none';
    document.getElementById("publishstatus_row").style.display = (val === '0' || val === '1') ? '' : 'none';
    document.getElementById("select_page_row").style.display = (val === '2') ? '' : 'none';
    document.getElementById("select_post_row").style.display = (val === '3') ? '' : 'none';
    document.getElementById("embedplacement_row").style.display = (val === '2' || val === '3') ? '' : 'none';
}

(function() {
    var form = document.getElementById('regForm');
    if (!form) return;
    form.addEventListener('submit', function(e) {
        var whereto = document.getElementById('whereto');
        if (!whereto) return;
        if (whereto.value === '2') {
            var pageSel = document.getElementById('publishpage');
            if (!pageSel || !pageSel.value || pageSel.value === '0') {
                e.preventDefault();
                alert('<?php echo esc_js( __( 'Please select an existing page first.', 'contact-form-to-email' ) ); ?>');
                if (pageSel) pageSel.focus();
            }
        } else if (whereto.value === '3') {
            var postSel = document.getElementById('publishpost');
            if (!postSel || !postSel.value) {
                e.preventDefault();
                alert('<?php echo esc_js( __( 'Please select an existing post first.', 'contact-form-to-email' ) ); ?>');
                if (postSel) postSel.focus();
            }
        }
    });
})();
</script>