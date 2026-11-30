<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

if ( !defined('CP_CFEMAIL_AUTH_INCLUDE') ) { echo 'Direct access not allowed.'; exit; } 

if (!is_admin()) {
    $full_url = get_permalink();

    // Parse the URL to get the path
    $path = parse_url($full_url, PHP_URL_PATH);
    if ($path == "") $path = $full_url;
    
    // Add a random GET parameter to the path to prevent cache
    $cache_buster = rand(100000, 999999);
    $path .= (strpos($path, '?') === false ? '?' : '&') . 'ahbnocache=' . $cache_buster;
}
else $path = "";  

?>
<form class="cpp_form no-prefetch" name="<?php echo $this->prefix; ?>_pform<?php echo '_'.$this->print_counter; ?>" id="<?php echo $this->prefix; ?>_pform<?php echo '_'.$this->print_counter; ?>" action="<?php echo esc_attr($path); ?>" method="post" enctype="multipart/form-data" onsubmit="return <?php echo $this->prefix; ?>_pform_doValidate<?php echo '_'.$this->print_counter; ?>(this);"><input type="hidden" name="cp_pform_psequence" value="<?php echo '_'.$this->print_counter; ?>" /><input type="hidden" name="<?php echo $this->prefix; ?>_pform_process" value="1" /><input type="hidden" name="<?php echo $this->prefix; ?>_id" value="<?php echo $this->item; ?>" /><input type="hidden" name="cp_ref_page" value="<?php esc_attr($this->get_site_url()); ?>" /><input type="hidden" name="form_structure<?php echo '_'.$this->print_counter; ?>" id="form_structure<?php echo '_'.$this->print_counter; ?>" size="180" value="<?php echo $raw_form_str; ?>" /><input type="hidden" name="refpage<?php echo '_'.$this->print_counter; ?>" id="refpage<?php echo '_'.$this->print_counter; ?>" value=""><input type="hidden" name="<?php echo $this->prefix; ?>_pform_status" value="0" /><?php if (count($preload_params)) { ?><input type="hidden" name="edititem" value="<?php echo $preload_params["itemnumber"]; ?>" /><?php } ?><input name="anonce" type="hidden" value="<?php echo wp_create_nonce( 'cfte_actions_emailform' ); ?>"/><input name="cftehp" id="cftehp<?php echo '_'.$this->print_counter; ?>" type="hidden" value="1"/>
<?php if (is_admin() && !defined('APHOURBK_ELEMENTOR_EDIT_MODE') && (!isset($_GET["action"]) || $_GET["action"] != 'edit')) { ?>
  <div style="background:#f8fafc;border:1px solid #e2e8f0;border-left:4px solid #4f46e5;border-radius:8px;padding:14px 18px;margin-bottom:22px;">
    <div style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#4f46e5;margin-bottom:6px;">
      ⚙️ <?php esc_html_e('Administrator Options', 'contact-form-to-email'); ?>
    </div>
    <label style="display:inline-flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;color:#0f172a;cursor:pointer;">
      <input type="checkbox" name="sendemails_admin" value="1" vt="1" style="margin:0;" />
      <?php esc_html_e('Send notification emails for this submission/booking', 'contact-form-to-email'); ?>
    </label>
  </div>
<?php } ?>
<div id="fbuilder">    
    <div id="fbuilder<?php echo '_'.$this->print_counter; ?>">
        <div id="formheader<?php echo '_'.$this->print_counter; ?>"></div>
        <div id="fieldlist<?php echo '_'.$this->print_counter; ?>"></div>
    </div>
</div>    
<div style="display:none">
<input name="cftecontrolmessage" type="text" value=""/> 
<div id="cpcaptchalayer<?php echo '_'.intval($this->print_counter); ?>" class="cpcaptchalayer">
<?php if (!is_admin() && $this->get_option('cv_enable_captcha', CP_CFEMAIL_DEFAULT_cv_enable_captcha) != 'false') {
    $cfte_captcha_src = $this->get_site_url_slash()
        . $this->prefix . '_captcha=captcha&ps=_' . intval($this->print_counter)
        . '&inAdmin=1&width=' . urlencode($this->get_option('cv_width', CP_CFEMAIL_DEFAULT_cv_width))
        . '&height=' . urlencode($this->get_option('cv_height', CP_CFEMAIL_DEFAULT_cv_height))
        . '&letter_count=' . urlencode($this->get_option('cv_chars', CP_CFEMAIL_DEFAULT_cv_chars))
        . '&min_size=' . urlencode($this->get_option('cv_min_font_size', CP_CFEMAIL_DEFAULT_cv_min_font_size))
        . '&max_size=' . urlencode($this->get_option('cv_max_font_size', CP_CFEMAIL_DEFAULT_cv_max_font_size))
        . '&noise=' . urlencode($this->get_option('cv_noise', CP_CFEMAIL_DEFAULT_cv_noise))
        . '&noiselength=' . urlencode($this->get_option('cv_noise_length', CP_CFEMAIL_DEFAULT_cv_noise_length))
        . '&bcolor=' . urlencode($this->get_option('cv_background', CP_CFEMAIL_DEFAULT_cv_background))
        . '&border=' . urlencode($this->get_option('cv_border', CP_CFEMAIL_DEFAULT_cv_border))
        . '&font=' . urlencode($this->get_option('cv_font', CP_CFEMAIL_DEFAULT_cv_font));
    $cfte_captcha_id     = 'captchaimg_' . intval($this->print_counter);
    $cfte_captcha_input  = 'hdcaptcha_' . $this->prefix . '_post_' . intval($this->print_counter);
    $cfte_captcha_err_id = 'hdcaptcha_error_' . intval($this->print_counter);
?>
  <div class="cfte-captcha-box">
    <div class="cfte-captcha-title">
      <span class="cfte-captcha-icon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
      <?php esc_html_e("Security Code", 'contact-form-to-email'); ?><span class="r">*</span>
    </div>
    <div class="cfte-captcha-body">
      <div class="cfte-captcha-media">
        <img src="<?php echo esc_url($cfte_captcha_src); ?>" id="<?php echo esc_attr($cfte_captcha_id); ?>" alt="<?php esc_attr_e('Security code', 'contact-form-to-email'); ?>" class="skip-lazy cfte-captcha-img" />
        <button type="button" class="cfte-captcha-refresh" title="<?php esc_attr_e('Refresh security code', 'contact-form-to-email'); ?>" aria-label="<?php esc_attr_e('Refresh security code', 'contact-form-to-email'); ?>" onclick="(function(imgId,inpId,errId){var img=document.getElementById(imgId);if(img){var s=img.src.replace(/([&?])r=\d+/g,'').replace(/&\d+$/,'');img.src=s+(s.indexOf('?')===-1?'?':'&')+'r='+Date.now();}var inp=document.getElementById(inpId);if(inp){inp.value='';inp.focus();}var err=document.getElementById(errId);if(err){err.style.display='none';}})('<?php echo esc_js($cfte_captcha_id); ?>','<?php echo esc_js($cfte_captcha_input); ?>','<?php echo esc_js($cfte_captcha_err_id); ?>');">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
        </button>
      </div>
      <div class="cfte-captcha-field">
        <label class="cfte-captcha-prompt" for="<?php echo esc_attr($cfte_captcha_input); ?>"><?php esc_html_e("Please enter the security code", 'contact-form-to-email'); ?>:</label>
        <div class="dfield cfte-captcha-input-wrap">
          <input type="text" class="cfte-captcha-input" size="20" name="hdcaptcha_<?php echo esc_attr($this->prefix); ?>_post" id="<?php echo esc_attr($cfte_captcha_input); ?>" value="" autocomplete="off" oninput="var e=document.getElementById('<?php echo esc_js($cfte_captcha_err_id); ?>');if(e){e.style.display='none';}" />
          <div class="cpefb_error message" id="<?php echo esc_attr($cfte_captcha_err_id); ?>" generated="true" style="display:none;position: absolute; left: 0px; top: 25px;"><?php echo esc_html(__($this->get_option('cv_text_enter_valid_captcha', CP_CFEMAIL_DEFAULT_cv_text_enter_valid_captcha), 'contact-form-to-email')); ?></div>
        </div>
      </div>
    </div>
  </div>
<?php } ?>
</div>
</div>
<div id="cp_subbtn<?php echo '_'.$this->print_counter; ?>" class="cp_subbtn"><?php esc_html_e($button_label,'contact-form-to-email'); ?></div>
</form>
<script>
try{document.getElementById("cftehp<?php echo '_'.$this->print_counter; ?>").value="25";}catch(e){}
</script>
<?php if (defined('APBCT_NAME')) { ?>
<script>
setInterval('cfte<?php echo '_'.$this->print_counter; ?>()',2000);
function cfte<?php echo '_'.$this->print_counter; ?>() {
document.<?php echo $this->prefix; ?>_pform<?php echo '_'.$this->print_counter; ?>.onsubmit = function(){ return <?php echo $this->prefix; ?>_pform_doValidate<?php echo '_'.$this->print_counter; ?>(this);};
}
</script>
<?php } ?>