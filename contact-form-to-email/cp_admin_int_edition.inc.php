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


<div class="wrap cfte-admin-wrap cfte-admin-wrap--editor">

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