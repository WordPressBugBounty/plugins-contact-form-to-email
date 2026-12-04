<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( !defined('CP_CFEMAIL_AUTH_INCLUDE') ) { echo 'Direct access not allowed.'; exit; } 
 
add_action('admin_enqueue_scripts', 'cfte_feedback_insert_adminScripts', 1); 
add_action( 'wp_ajax_cpcfte_feedback', 'cpcfte_feedback' );

if (!get_option('installed_contact-form-to-email', ''))
    update_option('installed_contact-form-to-email', time() );

function cfte_feedback_insert_adminScripts($hook) {
    if( 'plugins.php' == $hook  )            
    {
        wp_enqueue_style('wp-jquery-ui-dialog');
        wp_add_inline_style(
            'wp-jquery-ui-dialog',
            '.cfte-fb-wrap{padding:10px;}' .
            '.abcreasonblock{margin-top:8px;}' .
            '.cfte-fb-help{margin-left:25px;padding:10px;border:1px dotted gray;color:#660000;}' .
            '.cfte-fb-indent{margin-left:25px;}' .
            '.cfte-fb-indent--bold{margin-left:25px;font-weight:bold;}' .
            '.cfte-fb-input{width:100%;}' .
            '.cfte-fb-anon{margin-top:30px;text-align:right;}'
        );
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-dialog');       
        add_action( 'admin_footer', 'cpcfte_feedback_javascript' );            
    }
}
    


// This function is used only if explicitly accepted (opt-in) by the user
function cpcfte_feedback() {
	if (
		isset( $_POST['_wpnonce'] ) &&
		wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cfte-feedback' )
	) {        
        $plugin_data = get_plugin_data( dirname(__FILE__).'/form-to-email.php' );
        $plugin_version = $plugin_data['Version'];
        $time = time() - get_option('installed_contact-form-to-email', '');
        $data = array(
                     'answer' => sanitize_textarea_field(@$_POST["answer"]),
                     'otherplugin' => sanitize_textarea_field(@$_POST["opinfo"]),
                     'otherinfo' => sanitize_textarea_field(@$_POST["oinfo"]),
                     'plugin' => ($plugin_data['Name']),
                     'pluginv' => ($plugin_version),
                     'wordpress' => (get_bloginfo( 'version' )),
                     'itime' => ($time),
                     'phpversion' => (phpversion ())
                     );
        if (@$_POST["onymous"] == 'false') // send this data only if explicitly accepted
        {
            $current_user = wp_get_current_user();
            $data['email'] = ($current_user->user_email);
            $data['website'] = ($_SERVER['HTTP_HOST']);
            $data['url'] = (get_site_url());
            // for detecting theme and plugin conflicts:
            $data['theme'] = (wp_get_theme()->get('Name') . " " .wp_get_theme()->get('Version'));
            $plist = "";
            $activeplugins = get_option('active_plugins');
            $plugins =  get_plugins();
            foreach ($activeplugins as $plugin)
               $plist .= $plugins[$plugin]["Title"]." ".$plugins[$plugin]["Version"]."\n";
            $data['plugins'] = ($plist);
        }
        
        //extract data from the post
        //set POST variables
        $url = 'https://wordpress.dwbooster.com/licensesystem/debug-data.php';
        $fields = $data;
        
        wp_remote_post( 
                         $url,
                         array ( 'body' => $fields )
                      );
        
	    wp_die(); // this is required to terminate immediately and return a proper response
    }
}


function cpcfte_feedback_javascript() { ?>
	<script type="text/javascript" >

$ = jQuery.noConflict()
$(window).on('load',function() {
        document.querySelector('[data-slug="contact-form-to-email"] .deactivate a').addEventListener('click', function(event){
            event.preventDefault()
            var urlRedirect = document.querySelector('[data-slug="contact-form-to-email"] .deactivate a').getAttribute('href');
            $ = jQuery.noConflict()
            
            $('<div title="QUICK FEEDBACK"><div class="cfte-fb-wrap">'+
      		   '<h3><strong>If you have a moment, please let us know why you are deactivating:</strong></h3>'+
               '<form id="cpfeedbackform">'+ 
               
               '<div class="abcreasonblock"><input type="radio" name="abcm_reason" onclick="cpabc_update_reason(this);" value="no-work-email-not-received"> Didn\'t work: Emails not received<br />'+
                '<div id="abcm_nowork" class="cfte-fb-help" style="display:none;"><strong>We can help!</strong> We offer <strong>free support</strong> for this plugin with <strong>timely answers</strong> and <strong>solution for almost 100% of cases</strong>. <a href="https://form2email.dwbooster.com/contact-us?priority-support=yes"><strong>Send a message to support</strong></a> and we will be happy to help.</div></div>'+
               
               '<div class="abcreasonblock"><input type="radio" name="abcm_reason" onclick="cpabc_update_reason(this);" value="no-work-form-not-displayed"> Didn\'t work: Form not displayed<br />'+
               '<div id="abcm_nowork2" class="cfte-fb-help" style="display:none;"><strong>We can help!</strong> We offer <strong>free support</strong> for this plugin with <strong>timely answers</strong> and <strong>solution for almost 100% of cases</strong>. <a href="https://form2email.dwbooster.com/contact-us?priority-support=yes"><strong>Send a message to support</strong></a> and we will be happy to help.</div></div>'+ 
                
               '<div class="abcreasonblock"><input type="radio" name="abcm_reason" onclick="cpabc_update_reason(this);" value="-"> I don\'t like to share this information with you<br /></div>'+
               
               '<div class="abcreasonblock"><input type="radio" name="abcm_reason" onclick="cpabc_update_reason(this);" value="temporary-deactivation"> It\'s a temporary deactivation. I\'m just debugging an issue.<br /></div>'+
               
               '<div class="abcreasonblock"><input type="radio" name="abcm_reason" onclick="cpabc_update_reason(this);" value="better-plugin"> I found a better plugin<br />'+
               '<div id="abcm_otherplugin" class="cfte-fb-indent" style="display:none;"><input type="text" name="abcm_otherpinfo" placeholder="What\'s the plugin name?" class="cfte-fb-input"></div></div>'+
               
               '<div class="abcreasonblock"><input type="radio" name="abcm_reason" onclick="cpabc_update_reason(this);" value="other"> Other<br />'+
               '<div id="abcm_other" class="cfte-fb-indent--bold" style="display:none;">Kindly tell us the reason so we can improve.<br /><input type="text" name="abcm_otherinfo" class="cfte-fb-input"></div></div>'+
            
               '<div id="abcnofeedback" class="cfte-fb-anon" style="display:none;"><input type="checkbox" name="cpabcanonymous" value="yes"> Anonymous feedback</div>'+
               
               '</form>'+               
      		   '</div></div>'
      		  ).dialog({
                  width:'600',
      			dialogClass: 'wp-dialog',
                  modal: true,
                  close: function(event, ui)
                  {
                      $(this).dialog("close");
                      $(this).remove();
                  },
                  closeOnEscape: true,
                  buttons: [
                      {
                        id: 'abcdeactivatebtn',
                        text: "Skip & Deactivate", 
                        click: function() {                               
                                   var answer = $("input[name='abcm_reason']:checked").val();
                                   if (answer == undefined || answer == '' || answer == '-')
                                       window.location.href = urlRedirect; 
                                   else
                                   {
                                       var opinfo = $("input[name='abcm_otherpinfo']").val();
                                       var oinfo = $("input[name='abcm_otherinfo']").val();
                                       var isAnonymous = $("input[name='cpabcanonymous']:checked").length > 0;
                                       var data = {
		                                   	'action': 'cpcfte_feedback',
                                            '_wpnonce' : '<?php echo esc_js(wp_create_nonce( 'cfte-feedback' )); ?>',
		                                   	'answer': $("input[name='abcm_reason']:checked").val(),
                                            'opinfo': $("input[name='abcm_otherpinfo']").val(),
                                            'oinfo': $("input[name='abcm_otherinfo']").val(),
                                            'onymous': $("input[name='cpabcanonymous']:checked").length > 0
		                                   };                                       
                                       $.post(ajaxurl, data, function(response) {
			                               window.location.href = urlRedirect;      						           
		                               });    
                                   }                                   
      				           }                            
                      },
                      {
                        text: "We can help: Support Service", 
                        click: function() {
                                   window.open('https://form2email.dwbooster.com/contact-us?priority-support=yes');
      						       $(this).dialog("close");
      				           }                            
                      },
                      {
                        text: "Cancel", 
                        "class": 'button button-primary button-close',
                        click: function() {
      						       $(this).dialog("close");
      				           }                            
                      }
                  ]
              });
        })
});

function cpabc_update_reason(field)
{
    document.getElementById("abcdeactivatebtn").value = 'Submit & Deactivate';
    document.getElementById("abcdeactivatebtn").innerHTML = '<span class="ui-button-text">Submit &amp; Deactivate</span>';
    document.getElementById("abcnofeedback").style.display = '';
    document.getElementById("abcm_other").style.display = 'none';
    document.getElementById("abcm_otherplugin").style.display = 'none';
    document.getElementById("abcm_nowork").style.display = 'none';
    document.getElementById("abcm_nowork2").style.display = 'none';
    if (field.value == '-')
    {
        document.getElementById("abcdeactivatebtn").value = 'Skip & Deactivate';
        document.getElementById("abcdeactivatebtn").innerHTML = '<span class="ui-button-text">Skip &amp; Deactivate</span>'; 
        document.getElementById("abcnofeedback").style.display = 'none';        
    }    
    else if (field.value == 'other')
        document.getElementById("abcm_other").style.display = '';
    else if (field.value == 'better-plugin')
        document.getElementById("abcm_otherplugin").style.display = '';
    else if (field.value == 'no-work-form-not-displayed')
        document.getElementById("abcm_nowork2").style.display = '';    
    else if (field.value == 'no-work-email-not-received')
        document.getElementById("abcm_nowork").style.display = '';  
}

	</script> <?php
}

?>