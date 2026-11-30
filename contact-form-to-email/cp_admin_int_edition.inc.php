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

$cpid        = 'CP_CFTE';
$plugslug    = $this->menu_parameter;
$can_edit_js = current_user_can( 'manage_options' );
$edit_mode   = ( isset($_GET["item"]) && $_GET["item"] === 'js' ) ? 'js' : 'css';

if ( $edit_mode === 'js' && ! $can_edit_js ) {
    wp_die( esc_html__('You do not have sufficient permissions to edit custom JavaScript.', 'contact-form-to-email'), 403 );
}

$settings_saved = ( 'POST' == $_SERVER['REQUEST_METHOD'] && isset( $_POST[$cpid.'_post_edition'] ) );

$saved_contents = '';
if ($edit_mode === 'js')
    $saved_contents = base64_decode(get_option($cpid.'_JS', ''));
else if ($edit_mode === 'css')
    $saved_contents = base64_decode(get_option($cpid.'_CSS', ''));

$nonce = wp_create_nonce( 'cfte_update_actions_custom' );
$cal_param = isset($_GET["cal"]) ? intval($_GET["cal"]) : 1;
?>

<script>
jQuery(function(){
    var $ = jQuery;
    <?php 
    if (function_exists('wp_enqueue_code_editor')) {
        $settings_js  = wp_enqueue_code_editor(array('type' => 'application/javascript'));
        $settings_css = wp_enqueue_code_editor(array('type' => 'text/css'));

        if (!(false === $settings_js && false === $settings_css)) {
            if ($edit_mode === 'js') {
                print sprintf('{window.cfteCodeEditor = wp.codeEditor.initialize( "editionarea", %s );}', wp_json_encode( $settings_js ));
            } else {
                print sprintf('{window.cfteCodeEditor = wp.codeEditor.initialize( "editionarea", %s );}', wp_json_encode( $settings_css ));
            }
        }
    }      
    ?>    
});
</script>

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
        max-width: 1240px;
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
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Mode Switcher Pill */
    .cfte-mode-switcher {
        display: inline-flex;
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        padding: 4px;
        border-radius: var(--cfte-radius-sm);
        gap: 4px;
    }
    .cfte-mode-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        color: var(--cfte-text-muted);
        transition: all 0.15s ease;
    }
    .cfte-mode-tab:hover {
        color: var(--cfte-text);
    }
    .cfte-mode-tab.active {
        background: var(--cfte-surface);
        color: var(--cfte-primary);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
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
    .cfte-mini-btn {
        background: #ffffff;
        border: 1px solid var(--cfte-border);
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 600;
        color: var(--cfte-text);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cfte-mini-btn:hover {
        border-color: var(--cfte-primary);
        color: var(--cfte-primary);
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
        font-size: 16px;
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
    }
    .cfte-card-body {
        padding: 24px;
    }

    /* Info Callout */
    .cfte-alert-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        padding: 12px 16px;
        border-radius: var(--cfte-radius-sm);
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .cfte-alert-info a {
        color: #1d4ed8;
        font-weight: 600;
    }

    /* Editor Frame & CodeMirror Overrides */
    .cfte-editor-frame {
        border: 1px solid #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        overflow: hidden;
        background: #ffffff;
    }
    .cfte-editor-frame .CodeMirror {
        height: 440px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 13.5px;
        line-height: 1.6;
    }
    .cfte-editor-frame textarea#editionarea {
        width: 100%;
        min-height: 420px;
        padding: 16px;
        border: none;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 13.5px;
        line-height: 1.6;
        color: var(--cfte-text);
        resize: vertical;
    }
    .cfte-editor-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 18px;
        padding-top: 18px;
        border-top: 1px solid var(--cfte-border);
    }

    /* Snippets Grid */
    .cfte-snippets-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
        gap: 18px;
    }
    @media (max-width: 600px) {
        .cfte-snippets-grid {
            grid-template-columns: 1fr;
        }
    }
    .cfte-snippet-card {
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        background: var(--cfte-bg);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .cfte-snippet-header {
        padding: 10px 14px;
        background: #ffffff;
        border-bottom: 1px solid var(--cfte-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 13px;
        font-weight: 600;
        color: var(--cfte-text);
    }
    .cfte-snippet-actions {
        display: inline-flex;
        gap: 6px;
    }
    .cfte-snippet-code {
        margin: 0;
        padding: 14px 16px;
        background: #0f172a;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12.5px;
        line-height: 1.55;
        overflow-x: auto;
        flex: 1;
        white-space: pre;
    }
</style>

<div class="wrap cfte-admin-wrap">

    <?php if ( $settings_saved ) : ?>
    <div id="setting-error-settings_updated" class="cfte-toast">
        <span>
            ✅ <strong><?php esc_html_e('Settings saved!', 'contact-form-to-email'); ?></strong>
            <?php echo ($edit_mode === 'js') ? esc_html__('Your custom JavaScript has been updated.', 'contact-form-to-email') : esc_html__('Your custom CSS styles have been updated.', 'contact-form-to-email'); ?>
        </span>
        <button type="button" class="cfte-mini-btn" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-header-left">
            <a href="<?php echo esc_url(admin_url('admin.php?page=' . $plugslug)); ?>" class="cfte-back-btn">
                &larr; <?php esc_html_e('Back to Forms List', 'contact-form-to-email'); ?>
            </a>
            <div class="cfte-title-group">
                <h1>
                    <?php if ($edit_mode === 'js') : ?>
                        📜 <?php esc_html_e('Custom JavaScript Editor', 'contact-form-to-email'); ?>
                        <span class="cfte-badge">JS</span>
                    <?php else : ?>
                        🎨 <?php esc_html_e('Custom Styles Editor', 'contact-form-to-email'); ?>
                        <span class="cfte-badge">CSS</span>
                    <?php endif; ?>
                </h1>
                <p class="cfte-subtitle"><?php echo esc_html($this->plugin_name); ?> &mdash; <?php esc_html_e('Global customizations stored safely in the database across plugin updates', 'contact-form-to-email'); ?></p>
            </div>
        </div>

        <div class="cfte-header-actions">
            <div class="cfte-mode-switcher">
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $plugslug . '&edit=1&cal=' . $cal_param . '&item=css')); ?>" class="cfte-mode-tab <?php echo ($edit_mode === 'css') ? 'active' : ''; ?>">
                    🎨 <?php esc_html_e('Custom CSS', 'contact-form-to-email'); ?>
                </a>
                <?php if ( $can_edit_js ) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $plugslug . '&edit=1&cal=' . $cal_param . '&item=js')); ?>" class="cfte-mode-tab <?php echo ($edit_mode === 'js') ? 'active' : ''; ?>">
                    📜 <?php esc_html_e('Custom JavaScript', 'contact-form-to-email'); ?>
                </a>
                <?php endif; ?>
            </div>
            <button type="button" class="cfte-btn cfte-btn-primary" onclick="document.cpformconf.submit();">
                💾 <?php esc_html_e('Save Changes', 'contact-form-to-email'); ?>
            </button>
        </div>
    </div>

    <!-- Main Code Editor Card -->
    <form method="post" action="" name="cpformconf" id="cpformconf"> 
        <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
        <input name="cfwpp_edit" type="hidden" value="<?php echo esc_attr($edit_mode); ?>" />
        <input name="rsave" type="hidden" value="<?php echo esc_attr($nonce); ?>" />  

        <div class="cfte-card">
            <div class="cfte-card-header">
                <div>
                    <h3 class="cfte-card-title">
                        <?php echo ($edit_mode === 'js') ? '⚡ ' . esc_html__('JavaScript Code', 'contact-form-to-email') : '🖌️ ' . esc_html__('CSS Stylesheet Rules', 'contact-form-to-email'); ?>
                    </h3>
                    <p class="cfte-card-desc">
                        <?php if ($edit_mode === 'css') : ?>
                            <?php esc_html_e('Add your custom CSS rules below. Do NOT include <style></style> wrapper tags.', 'contact-form-to-email'); ?>
                        <?php else : ?>
                            <?php esc_html_e('Add your custom JavaScript code below. Do NOT include <script></script> wrapper tags.', 'contact-form-to-email'); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <?php if ($edit_mode === 'css') : ?>
                    <a href="https://form2email.dwbooster.com/faq#design" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-secondary">
                        📖 <?php esc_html_e('Design & CSS FAQ', 'contact-form-to-email'); ?> &#8599;
                    </a>
                <?php endif; ?>
            </div>

            <div class="cfte-card-body">
                <div id="normal-sortables" class="meta-box-sortables">
                    <div class="cfte-editor-frame">
                        <textarea name="editionarea" id="editionarea" rows="20"><?php echo esc_textarea($saved_contents); ?></textarea>
                    </div>
                </div>

                <div class="cfte-editor-footer">
                    <span style="font-size:12.5px;color:var(--cfte-text-muted);">
                        💡 <?php esc_html_e('Tip: Use the ready-made snippets below to copy or insert common customizations directly into the editor.', 'contact-form-to-email'); ?>
                    </span>
                    <div style="display:flex;gap:10px;">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=' . $plugslug)); ?>" class="cfte-btn cfte-btn-secondary">
                            <?php esc_html_e('Cancel', 'contact-form-to-email'); ?>
                        </a>
                        <input type="submit" name="submit" id="submit" class="cfte-btn cfte-btn-primary" value="💾 <?php esc_attr_e('Save Changes', 'contact-form-to-email'); ?>" />
                    </div>
                </div>
            </div>
        </div>
    </form>

    <?php if ($edit_mode === 'css') : ?>
    <!-- Ready-to-Use CSS Snippets Card -->
    <div class="cfte-card">
        <div class="cfte-card-header">
            <div>
                <h3 class="cfte-card-title">✨ <?php esc_html_e('Sample CSS Styles & Snippets', 'contact-form-to-email'); ?></h3>
                <p class="cfte-card-desc"><?php esc_html_e('Click "Insert into Editor" to append any snippet directly to your stylesheet, or "Copy" to copy it to your clipboard.', 'contact-form-to-email'); ?></p>
            </div>
            <a href="https://form2email.dwbooster.com/faq?page=faq#design" target="_blank" rel="noopener noreferrer" class="cfte-btn cfte-btn-soft">
                🎨 <?php esc_html_e('More Styles in the FAQ', 'contact-form-to-email'); ?> &#8599;
            </a>
        </div>
        <div class="cfte-card-body">
            <div class="cfte-snippets-grid">

                <!-- Snippet 1 -->
                <div class="cfte-snippet-card">
                    <div class="cfte-snippet-header">
                        <span><?php esc_html_e('Make the Submit button change color on hover', 'contact-form-to-email'); ?></span>
                        <div class="cfte-snippet-actions">
                            <button type="button" class="cfte-mini-btn" onclick="cfteCopySnippet(this, 'snippet_css_1')"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                            <button type="button" class="cfte-mini-btn" onclick="cfteInsertSnippet(this, 'snippet_css_1')">➕ <?php esc_html_e('Insert into Editor', 'contact-form-to-email'); ?></button>
                        </div>
                    </div>
                    <pre class="cfte-snippet-code" id="snippet_css_1">.pbSubmit:hover {
    background-color: #4CAF50;
    color: white;
}</pre>
                </div>

                <!-- Snippet 2 -->
                <div class="cfte-snippet-card">
                    <div class="cfte-snippet-header">
                        <span><?php esc_html_e('Change the color of all form field labels', 'contact-form-to-email'); ?></span>
                        <div class="cfte-snippet-actions">
                            <button type="button" class="cfte-mini-btn" onclick="cfteCopySnippet(this, 'snippet_css_2')"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                            <button type="button" class="cfte-mini-btn" onclick="cfteInsertSnippet(this, 'snippet_css_2')">➕ <?php esc_html_e('Insert into Editor', 'contact-form-to-email'); ?></button>
                        </div>
                    </div>
                    <pre class="cfte-snippet-code" id="snippet_css_2">#fbuilder, #fbuilder label, #fbuilder span {
    color: #0000ff;
}</pre>
                </div>

                <!-- Snippet 3 -->
                <div class="cfte-snippet-card">
                    <div class="cfte-snippet-header">
                        <span><?php esc_html_e('Change font color inside all input fields', 'contact-form-to-email'); ?></span>
                        <div class="cfte-snippet-actions">
                            <button type="button" class="cfte-mini-btn" onclick="cfteCopySnippet(this, 'snippet_css_3')"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                            <button type="button" class="cfte-mini-btn" onclick="cfteInsertSnippet(this, 'snippet_css_3')">➕ <?php esc_html_e('Insert into Editor', 'contact-form-to-email'); ?></button>
                        </div>
                    </div>
                    <pre class="cfte-snippet-code" id="snippet_css_3">#fbuilder input[type=text], 
#fbuilder textarea, 
#fbuilder select { 
    color: #0000ff; 
}</pre>
                </div>

                <!-- Snippet 4 -->
                <div class="cfte-snippet-card">
                    <div class="cfte-snippet-header">
                        <span><?php esc_html_e('Replace submit button text with an icon/image', 'contact-form-to-email'); ?></span>
                        <div class="cfte-snippet-actions">
                            <button type="button" class="cfte-mini-btn" onclick="cfteCopySnippet(this, 'snippet_css_4')"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                            <button type="button" class="cfte-mini-btn" onclick="cfteInsertSnippet(this, 'snippet_css_4')">➕ <?php esc_html_e('Insert into Editor', 'contact-form-to-email'); ?></button>
                        </div>
                    </div>
                    <pre class="cfte-snippet-code" id="snippet_css_4">.pbSubmit {
    background-image: url(https://form2email.dwbooster.com/images/logo.png);
    color: transparent;
}</pre>
                </div>

            </div>
        </div>
    </div>
    <?php else : ?>
    <!-- Ready-to-Use JS Snippets Card -->
    <div class="cfte-card">
        <div class="cfte-card-header">
            <div>
                <h3 class="cfte-card-title">✨ <?php esc_html_e('Sample JavaScript Snippets', 'contact-form-to-email'); ?></h3>
                <p class="cfte-card-desc"><?php esc_html_e('Click "Insert into Editor" to append a starter snippet directly to your script editor.', 'contact-form-to-email'); ?></p>
            </div>
        </div>
        <div class="cfte-card-body">
            <div class="cfte-snippets-grid">

                <div class="cfte-snippet-card">
                    <div class="cfte-snippet-header">
                        <span><?php esc_html_e('Run custom logic after the form finishes loading', 'contact-form-to-email'); ?></span>
                        <div class="cfte-snippet-actions">
                            <button type="button" class="cfte-mini-btn" onclick="cfteCopySnippet(this, 'snippet_js_1')"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                            <button type="button" class="cfte-mini-btn" onclick="cfteInsertSnippet(this, 'snippet_js_1')">➕ <?php esc_html_e('Insert into Editor', 'contact-form-to-email'); ?></button>
                        </div>
                    </div>
                    <pre class="cfte-snippet-code" id="snippet_js_1">jQuery(document).one('showHideDepEvent', function(){
    (function($) {
            // Custom initialization code when the form loads
            console.log("Contact Form to Email loaded");
    })(jQuery); 
});</pre>
                </div>

                <div class="cfte-snippet-card">
                    <div class="cfte-snippet-header">
                        <span><?php esc_html_e('Listen for Submit button click event', 'contact-form-to-email'); ?></span>
                        <div class="cfte-snippet-actions">
                            <button type="button" class="cfte-mini-btn" onclick="cfteCopySnippet(this, 'snippet_js_2')"><?php esc_html_e('Copy', 'contact-form-to-email'); ?></button>
                            <button type="button" class="cfte-mini-btn" onclick="cfteInsertSnippet(this, 'snippet_js_2')">➕ <?php esc_html_e('Insert into Editor', 'contact-form-to-email'); ?></button>
                        </div>
                    </div>
                    <pre class="cfte-snippet-code" id="snippet_js_2">jQuery(document).on("click", ".pbSubmit", function() {
    // Optional analytics or custom tracking trigger
});</pre>
                </div>

            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<script type="text/javascript">
function cfteCopySnippet(btn, elementId) {
    var el = document.getElementById(elementId);
    if (!el) return;
    var code = el.textContent || el.innerText;

    function feedback() {
        var orig = btn.getAttribute('data-orig') || btn.textContent;
        btn.setAttribute('data-orig', orig);
        btn.textContent = '✓ Copied';
        setTimeout(function() { btn.textContent = orig; }, 1600);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(code).then(feedback);
    } else {
        var ta = document.createElement('textarea');
        ta.value = code;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); feedback(); } catch (e) {}
        document.body.removeChild(ta);
    }
}

function cfteInsertSnippet(btn, elementId) {
    var el = document.getElementById(elementId);
    if (!el) return;
    var code = (el.textContent || el.innerText).trim();

    if (window.cfteCodeEditor && window.cfteCodeEditor.codemirror) {
        var cm = window.cfteCodeEditor.codemirror;
        var currentVal = cm.getValue();
        var prefix = currentVal.trim().length > 0 ? "\n\n" : "";
        cm.setValue(currentVal + prefix + code + "\n");
        cm.focus();
        cm.setCursor(cm.lineCount(), 0);
    } else {
        var textarea = document.getElementById('editionarea');
        if (textarea) {
            var prefix = textarea.value.trim().length > 0 ? "\n\n" : "";
            textarea.value = textarea.value + prefix + code + "\n";
            textarea.focus();
        }
    }

    var orig = btn.getAttribute('data-orig') || btn.textContent;
    btn.setAttribute('data-orig', orig);
    btn.textContent = '✓ Inserted!';
    setTimeout(function() { btn.textContent = orig; }, 1600);
}
</script>