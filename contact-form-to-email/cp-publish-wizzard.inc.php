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
        max-width: 1140px;
        margin: 20px auto 40px;
        padding-right: 20px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
        color: var(--cfte-text);
        box-sizing: border-box;
    }
    .cfte-admin-wrap *, .cfte-admin-wrap *::before, .cfte-admin-wrap *::after {
        box-sizing: border-box;
    }

    /* Top Header Card */
    .cfte-header {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        padding: 20px 24px;
        margin-bottom: 24px;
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
        padding: 9px 16px;
        border-radius: var(--cfte-radius-sm);
        font-size: 13px;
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

    /* Layout Grid & Cards */
    .cfte-wizard-grid {
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 900px) {
        .cfte-wizard-grid {
            grid-template-columns: 1fr;
        }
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
    }
    .cfte-card-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .cfte-card-desc {
        margin: 4px 0 0;
        font-size: 13px;
        color: var(--cfte-text-muted);
    }
    .cfte-card-body {
        padding: 24px;
    }

    /* Form Controls */
    .cfte-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 18px;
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
    .cfte-admin-wrap input[type="text"],
    .cfte-admin-wrap select {
        width: 100%;
        max-width: 100%;
        padding: 9px 12px;
        font-size: 13.5px;
        line-height: 1.4;
        color: var(--cfte-text);
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-shadow: none;
        min-height: 40px;
    }
    .cfte-admin-wrap input[type="text"]:focus,
    .cfte-admin-wrap select:focus {
        border-color: var(--cfte-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        outline: none;
    }

    /* Shortcode Copy Box */
    .cfte-shortcode-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: var(--cfte-bg);
        border: 1px dashed #94a3b8;
        border-radius: var(--cfte-radius-sm);
        padding: 12px 16px;
        margin: 8px 0;
    }
    .cfte-shortcode-box code {
        font-size: 13.5px;
        font-weight: 700;
        color: var(--cfte-text);
        background: transparent;
        padding: 0;
        word-break: break-all;
    }

    /* Inline Widget Pro Callout */
    .cfte-pro-callout {
        display: none;
        background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
        border: 1px solid #c7d2fe;
        border-left: 4px solid var(--cfte-primary);
        border-radius: var(--cfte-radius-sm);
        padding: 14px 16px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.5;
    }

    /* Embed Method Items */
    .cfte-method-item {
        padding: 14px 16px;
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        margin-bottom: 14px;
    }
    .cfte-method-item:last-child {
        margin-bottom: 0;
    }
    .cfte-method-item h4 {
        margin: 0 0 6px;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cfte-method-item p {
        margin: 0;
        font-size: 12.5px;
        color: var(--cfte-text-muted);
        line-height: 1.5;
    }

    /* Published Success Card */
    .cfte-success-card {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-top: 4px solid var(--cfte-success);
        border-radius: var(--cfte-radius);
        padding: 32px;
        max-width: 760px;
        margin: 10px auto;
        box-shadow: var(--cfte-shadow);
    }
    .cfte-success-header {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 20px;
    }
    .cfte-success-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        background: var(--cfte-success-bg);
        color: var(--cfte-success);
        border: 1px solid #a7f3d0;
        border-radius: 50%;
        font-size: 22px;
        font-weight: 700;
        flex-shrink: 0;
    }
    .cfte-success-header h2 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: var(--cfte-text);
    }
    .cfte-url-box {
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        padding: 14px 18px;
        margin: 18px 0 24px;
        font-size: 13.5px;
        color: var(--cfte-text-muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .cfte-url-box a {
        font-weight: 600;
        color: var(--cfte-primary);
        text-decoration: none;
        word-break: break-all;
    }
    .cfte-url-box a:hover {
        text-decoration: underline;
    }
    .cfte-error-notice {
        background: var(--cfte-danger-bg);
        border: 1px solid #fecaca;
        border-radius: var(--cfte-radius-sm);
        padding: 14px 18px;
        font-size: 13.5px;
        color: #991b1b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 500;
    }
    .cfte-draft-notice {
        background: var(--cfte-warning-bg);
        border: 1px solid #fde68a;
        border-radius: var(--cfte-radius-sm);
        padding: 12px 16px;
        font-size: 13px;
        color: #92400e;
        line-height: 1.5;
        margin-top: 22px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }
</style>

<div class="wrap cfte-admin-wrap">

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
                        <h3 class="cfte-card-title">🪄 <?php esc_html_e( 'Automatic Page / Post Publisher', 'contact-form-to-email' ); ?></h3>
                        <p class="cfte-card-desc"><?php esc_html_e( 'Automatically create a new page/post or insert the form into an existing one.', 'contact-form-to-email' ); ?></p>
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
                        <h3 class="cfte-card-title">📋 <?php esc_html_e( 'Manual Embed & Page Builders', 'contact-form-to-email' ); ?></h3>
                        <p class="cfte-card-desc"><?php esc_html_e( 'Prefer to place the form manually? Use any of these methods.', 'contact-form-to-email' ); ?></p>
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