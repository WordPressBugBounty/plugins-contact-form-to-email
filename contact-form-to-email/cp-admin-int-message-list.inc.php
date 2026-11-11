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

$this->item = intval($_GET["cal"]);
$records_per_page = 50;   

global $wpdb;

if ($this->item < 0) $this->setId(0);
$message = "";

if (isset($_GET['delmark']) && $_GET['delmark'] != '')
{
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }     
    for ($i=0; $i<=$records_per_page; $i++)
    if (isset($_GET['c'.$i]) && $_GET['c'.$i] != '')   
        $wpdb->query('DELETE FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE id='.intval($_GET['c'.$i]));       
    $message = "Marked items deleted";
}
else if (isset($_GET['del']) && $_GET['del'] == 'all')
{    
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }     
    if ($this->item  == '' || $this->item  == 0)
        $wpdb->query('DELETE FROM `'.$wpdb->prefix.$this->table_messages.'`');           
    else
        $wpdb->query('DELETE FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE formid='.intval($this->item));           
    $message = "All items deleted";
} 
else if (isset($_GET['ld']) && $_GET['ld'] != '')
{
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }     
    $wpdb->query( $wpdb->prepare( 'DELETE FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE id=%d', intval($_GET['ld']) ) );       
    $message = "Item deleted";
}
else if (isset($_GET['import']) && $_GET['import'] == '1')
{    
    $verify_nonce = wp_verify_nonce( $_GET['rsave'], 'cfte_message_actions_plist');
    if (!$verify_nonce)
    {
        echo 'Error: Form cannot be authenticated (nonce failed). Please contact our <a href="form2email.dwbooster.com/contact-us">support service</a> for verification and solution. Thank you.';
        return;
    }     
    $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)));
    $form = $form[0];    
    
    if ( isset( $_FILES['importfile']['tmp_name'] ) && is_uploaded_file( $_FILES['importfile']['tmp_name'] ) && ( $handle = fopen( $_FILES['importfile']['tmp_name'], "r" ) ) !== FALSE ) {
        while ( ( $data = fgetcsv( $handle, 1000, ",", '"', "" ) ) !== FALSE ) {
            if ( empty( $data ) || ( count( $data ) === 1 && $data[0] === null ) ) {
                continue; // Skip empty lines
            }
            $rowdata = array(); 
            $formatted_data = '';
            $num = count( $data );
            
            $time  = isset( $data[0] ) ? sanitize_text_field( $data[0] ) : '';
            $ip    = isset( $data[1] ) ? sanitize_text_field( $data[1] ) : '';
            $email = isset( $data[2] ) ? sanitize_email( $data[2] ) : '';
            
            for ( $c = 3; $c < $num; $c++ ) {
                if ( isset( $form[ $c - 3 ] ) ) {
                    $cell_value = sanitize_textarea_field( $data[ $c ] );
                    $rowdata[ $form[ $c - 3 ]->name ] = $cell_value; 
                    $formatted_data .= $form[ $c - 3 ]->title . ": " . $cell_value . "\n\n";
                }
            }
            $wpdb->insert( $wpdb->prefix . $this->table_messages, array( 
                                   'formid' => $this->item,
                                   'time' => $time,
                                   'ipaddr' => $ip,
                                   'notifyto' => $email,
                                   'data' => $formatted_data,
                                   'posted_data' => serialize( $rowdata ),
                             ) );            
        }
        fclose( $handle );
    }   
    $message = "CSV File Imported.";
}

if ($this->item != 0)
    $myform = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM '.$wpdb->prefix.$this->table_items .' WHERE id=%d', intval($this->item) ) );

$current_page = intval( (isset($_GET["p"]) ? intval($_GET["p"]) : 0) );
if (!$current_page) $current_page = 1;
                                                                               

$cond = '';
if (!empty($_GET["search"])) $cond .= " AND (data like '%".esc_sql($_GET["search"])."%' OR posted_data LIKE '%".esc_sql($_GET["search"])."%')";
if (!empty($_GET["dfrom"])) $cond .= " AND (`time` >= '".esc_sql($_GET["dfrom"].(@$_GET["tfrom"]?' '.$_GET["tfrom"]:''))."')";
if (!empty($_GET["dto"])) $cond .= " AND (`time` <= '".esc_sql($_GET["dto"].(@$_GET["tto"]?' '.$_GET["tto"]:' 23:59:59'))."')";
if ($this->item != 0) $cond .= " AND formid=".intval($this->item);

$events = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE 1=1 ".$cond." ORDER BY `time` DESC" );
$total_pages = ceil(count($events) / $records_per_page);

if ($message) echo "<div id='setting-error-settings_updated' class='updated settings-error'><p><strong>".esc_html($message)."</strong></p></div>";

$nonce = wp_create_nonce( 'cfte_message_actions_plist' );

?>
<script type="text/javascript">
 function cp_editItem(id)
 {
    document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal=<?php echo intval($_GET["cal"]); ?>&edititem='+id+'&r='+Math.random( );     
 } 
 function cp_deleteMessageItem(id)
 {
    if (confirm('Are you sure that you want to delete this item?'))
    {        
        document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&rsave=<?php echo $nonce; ?>&cal=<?php echo $this->item; ?>&list=1&ld='+id+'&r='+Math.random();
    }
 }
 function cp_deletemarked()
 {
    if (confirm('Are you sure that you want to delete the marked items?')) 
        document.dex_table_form.submit();
 }  
 function cp_deleteall()
 {
    if (confirm('Are you sure that you want to delete ALL messages for this form?'))
    {        
        document.location = 'admin.php?page=<?php echo esc_js($this->menu_parameter); ?>&cal=<?php echo intval($_GET["cal"]); ?>&rsave=<?php echo $nonce; ?>&list=1&del=all&r='+Math.random();
    }    
 }
 function cp_markall()
 {
     var ischecked = document.getElementById("cpcontrolck").checked;
     <?php for ($i=($current_page-1)*$records_per_page; $i<$current_page*$records_per_page; $i++) if (isset($events[$i])) { ?>
     document.forms.dex_table_form.c<?php echo $i-($current_page-1)*$records_per_page; ?>.checked = ischecked;
     <?php } ?>
 }  
</script>
<div class="wrap">
<h1><?php if ($this->item != 0) echo esc_html($myform[0]->form_name); else echo 'All forms'; ?> - <?php echo esc_html($this->plugin_name); ?> Message List</h1>

<div class="ahb-buttons-container">
	<a href="<?php print esc_attr(admin_url('admin.php?page='.esc_attr($this->menu_parameter)));?>" class="ahb-return-link">&larr;Return to the forms list</a>
	<div class="clear"></div>
</div>

<style>
/* Clean up Filter Bar alignment */
.cfte-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}
.cfte-filter-group {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.cfte-filter-actions {
    margin-left: auto;
    display: inline-flex;
    gap: 8px;
}

/* Fix Table Column Proportions & Row Spacing */
.cfte-messages-table {
    border-collapse: collapse;
    margin-top: 10px;
}
.cfte-messages-table th, 
.cfte-messages-table td {
    vertical-align: middle !important;
    padding: 12px 10px !important;
}
.cfte-msg-content {
    line-height: 1.5;
    color: #2c3338;
}
.cfte-replied-badge {
    display: inline-block;
    margin-top: 6px;
    padding: 3px 8px;
    background: #edfaef;
    border-left: 3px solid #00a32a;
    color: #1e4620;
    font-size: 12px;
    border-radius: 2px;
}

/* Fix Action Buttons Layout */
.cfte-action-buttons {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: flex-start;
    flex-wrap: nowrap;
}
.cfte-action-buttons .button {
    margin: 0 !important;
    padding: 4px 12px !important;
    height: auto !important;
    line-height: 1.4 !important;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.cfte-btn-delete {
    color: #d63638 !important;
    border-color: #d63638 !important;
}
.cfte-btn-delete:hover {
    background: #d63638 !important;
    color: #fff !important;
}
</style>

<div class="ahb-section-container">
	<div class="ahb-section">
        <form action="admin.php" method="get" class="cfte-filter-bar">
            <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
            <input type="hidden" name="cal" value="<?php echo esc_attr($this->item); ?>" />
            <input type="hidden" name="list" value="1" />

            <div class="cfte-filter-group">
                <label>Search for:</label>
                <input autocomplete="off" type="text" name="search" style="width:160px;" value="<?php echo esc_attr((!empty($_GET["search"]) ? $_GET["search"] : '')); ?>" />
            </div>

            <div class="cfte-filter-group">
                <label>From:</label>
                <input autocomplete="off" type="text" id="dfrom" name="dfrom" style="width:110px;" placeholder="YYYY-MM-DD" value="<?php echo esc_attr((!empty($_GET["dfrom"]) ? $_GET["dfrom"] : '')); ?>" />
                <?php cfte_get_time_field('tfrom'); ?>
            </div>

            <div class="cfte-filter-group">
                <label>To:</label>
                <input autocomplete="off" type="text" id="dto" name="dto" style="width:110px;" placeholder="YYYY-MM-DD" value="<?php echo esc_attr((!empty($_GET["dto"]) ? $_GET["dto"] : '')); ?>" />
                <?php cfte_get_time_field('tto'); ?>
            </div>

            <div class="cfte-filter-group">
                <label>Item:</label>
                <select id="cal" name="cal" style="vertical-align:baseline;height:auto;">
                    <option value="-1">[All Items]</option>
                    <?php
                    $myrows = $wpdb->get_results("SELECT * FROM " . $wpdb->prefix . $this->table_items);
                    foreach ($myrows as $item)
                        echo '<option value="' . $item->id . '"' . (intval($item->id) == intval($this->item) ? " selected" : "") . '>' . esc_html($item->form_name) . '</option>';
                    ?>
                </select>
            </div>

            <div class="cfte-filter-actions">
                <input class="button-primary button" type="submit" name="ds" value="Filter" />
                <input class="button" type="submit" name="<?php echo $this->prefix; ?>_csv" value="Export to CSV" />
            </div>
        </form>
	</div>
</div>

<?php
echo paginate_links(array(
    'base'      => 'admin.php?page=' . esc_attr($this->menu_parameter) . '&cal=' . intval($this->item) . '&list=1%_%&dfrom=' . urlencode((!empty($_GET["dfrom"]) ? $_GET["dfrom"] : '')) . '&dto=' . urlencode((!empty($_GET["dto"]) ? $_GET["dto"] : '')) . '&search=' . urlencode((!empty($_GET["search"]) ? $_GET["search"] : '')),
    'format'    => '&p=%#%',
    'total'     => $total_pages,
    'current'   => $current_page,
    'show_all'  => False,
    'end_size'  => 1,
    'mid_size'  => 2,
    'prev_next' => True,
    'prev_text' => __('&laquo; Previous', 'contact-form-to-email'),
    'next_text' => __('Next &raquo;', 'contact-form-to-email'),
    'type'      => 'plain',
    'add_args'  => False
));
?>

<div id="dex_printable_contents">
<form name="dex_table_form" id="dex_table_form" action="admin.php" method="get">
 <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
 <input type="hidden" name="cal" value="<?php echo intval($_GET["cal"]); ?>" />
 <input type="hidden" name="list" value="1" />
 <input type="hidden" name="delmark" value="1" />
 <input type="hidden" name="rsave" value="<?php echo esc_attr($nonce); ?>" />
 
<table class="widefat fixed pages cfte-messages-table" cellspacing="0" width="100%">
	<thead>
	<tr>
	  <th style="width:35px;" class="cpnopr"><input type="checkbox" name="cpcontrolck" id="cpcontrolck" value="" onclick="cp_markall();"></th>
	  <th style="width:140px; font-weight:bold;">Date</th>
	  <th style="width:220px; font-weight:bold;">Email</th>
	  <th style="width:auto; font-weight:bold;">Message</th>
	  <th style="width:230px; font-weight:bold;" nowrap class="cpnopr">Options</th>	
	</tr>
	</thead>
	<tbody id="the-list">
	 <?php for ($i = ($current_page - 1) * $records_per_page; $i < $current_page * $records_per_page; $i++) if (isset($events[$i])) { 
            $data = $events[$i]->data;
            $posted_data = unserialize($events[$i]->posted_data);

            // Auto-detect email if notifyto is empty
            $display_email = trim($events[$i]->notifyto);
            if (empty($display_email) && preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $data, $matches)) {
                $display_email = $matches[0];
            }
     ?>
	  <tr class='<?php if (!($i % 2)) { ?>alternate <?php } ?>author-self status-draft format-default iedit'>
		<td class="cpnopr"><input type="checkbox" name="c<?php echo $i - ($current_page - 1) * $records_per_page; ?>" value="<?php echo $events[$i]->id; ?>" /></td>      
		<td><?php echo esc_html(substr($events[$i]->time, 0, 16)); ?></td>
		<td style="overflow:hidden; text-overflow:ellipsis;">
            <?php if ($display_email) : ?>
                <a href="mailto:<?php echo esc_attr($display_email); ?>"><?php echo esc_html($display_email); ?></a>
            <?php else : ?>
                <span style="color:#999;">—</span>
            <?php endif; ?>
        </td>
		<td class="cfte-msg-content" style="overflow:hidden;">
            <?php
            if (is_array($posted_data)) {
                foreach ($posted_data as $item => $value) {
                    if (strpos($item, "_url") && $value != '') {
                        $data = str_replace($posted_data[str_replace("_url", "", $item)], '<a href="' . esc_url($value) . '" target="_blank">' . esc_html($posted_data[str_replace("_url", "", $item)]) . '</a><br />', $data);
                    }
                }
            }
            // Collapse double line breaks into single clean line breaks
            $clean_data = preg_replace("/(\r?\n){2,}/", "\n", trim($data));
            echo nl2br(str_replace('<', '&lt;', $clean_data));
            ?>
        </td>
		<td class="cpnopr">
          <div class="cfte-action-buttons">
              <input class="button button-primary" type="button" value="Reply" 
                     data-id="<?php echo esc_attr($events[$i]->id); ?>" 
                     data-email="<?php echo esc_attr($display_email); ?>" 
                     data-message="<?php echo esc_attr(trim($data)); ?>" 
                     onclick="cp_openReplyModal(this);" />
              <input class="button" type="button" name="caltoggle_<?php echo $events[$i]->id; ?>" value="Edit" onclick="cp_editItem(<?php echo $events[$i]->id; ?>);" />
              <input class="button cfte-btn-delete" type="button" name="caldelete_<?php echo $events[$i]->id; ?>" value="Delete" onclick="cp_deleteMessageItem(<?php echo $events[$i]->id; ?>);" />
          </div>
		</td>
      </tr>
     <?php } ?>
	</tbody>
</table>
</form>
</div>
<input class="button-primary button" type="button" name="pbutton" value="Print" onclick="do_dexapp_print();" />
<div class="ahb-buttons-container">
	<a href="<?php print esc_attr(admin_url('admin.php?page='.$this->menu_parameter));?>" class="ahb-return-link">&larr;Return to the forms list</a>
	<div class="clear"></div>
</div>
<div style="clear:both"></div>
<p class="submit" style="float:left;"><input class="button" type="button" name="pbutton" value="Delete Marked Messages" onclick="cp_deletemarked();" /> &nbsp; &nbsp; &nbsp; </p>
<p class="submit" style="float:left;"><input class="button" type="button" name="pbutton" value="Delete All Messages" onclick="cp_deleteall();" /></p>
<div style="clear:both"></div>

</div>

<?php if ($this->item) { ?>
<div id="normal-sortables" class="meta-box-sortables">

 <div id="metabox_basic_settings" class="postbox" >
  <h3 class='hndle' style="padding:5px;"><span>Import CSV File</span></h3>
  <div class="inside">
  
   <form name="CPImportForm" action="admin.php?page=cp_contactformtoemail&rsave=<?php echo $nonce; ?>&cal=<?php echo $this->item; ?>&list=1&import=1" method="post" enctype="multipart/form-data">
   <input style="float:left"  type="file" name="importfile" />
   <input class="button" type="submit" name="pbuttonimport" value="Import"/>
   <div style="clear:both"></div>
   <p>Instructions: Comma separated CSV file. One record per line, one field per column. <strong>Don't use a header row with the field names</strong>.</p>
   <p>The first 3 columns into the CSV file are the <strong>time, IP address and email address</strong>, if you don't have this information then leave the first three columns empty. 
      After those initial columns the fields (columns) must appear in the same order than in the form.</p>
   <p>Sample format for the CSV file:</p>
   <pre>
<span style="color:#009900;">2017-03-21 18:50:00, 192.168.1.12, john@sample.com,</span> "john@sample.com", "sample subject", "sample message text"
<span style="color:#009900;">2017-04-16 20:49:00, 192.168.1.24, jane.smith@sample.com,</span> "jane.smith@sample.com", "other subject", "other message"
   </pre>
   </form>
  </div>
</div>
</div>
<?php } ?>

<script type="text/javascript">
 function do_dexapp_print()
 {
      w=window.open();
      w.document.write("<style>.cpnopr{display:none;};table{border:2px solid black;width:100%;}th{border-bottom:2px solid black;text-align:left}td{padding-left:15px;border-bottom:1px solid black;}</style>"+document.getElementById('dex_printable_contents').innerHTML);
      w.print();
      w.close();    
 }
 
 var $j = jQuery.noConflict();
 $j(function() {
 	$j("#dfrom").datepicker({     	                
                    dateFormat: 'yy-mm-dd'
                 });
 	$j("#dto").datepicker({     	                
                    dateFormat: 'yy-mm-dd'
                 });
 });
 
</script>
<?php
$reply_nonce = wp_create_nonce('cfte_reply_nonce');
$ai_reply_enabled = ( get_option( 'cfte_ai_reply_enabled', '0' ) === '1' );
?>

<style>
/* Modal Overlay & Box */
#cfte-reply-modal {
    display: none;
    position: fixed;
    z-index: 99999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    overflow-y: auto;
}
.cfte-modal-content {
    background: #fff;
    width: 90%;
    max-width: 620px;
    margin: 4% auto;
    padding: 24px 28px;
    border-radius: 8px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
    box-sizing: border-box;
}
.cfte-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #dcdcde;
    padding-bottom: 14px;
    margin-bottom: 16px;
}
.cfte-modal-header h2 {
    margin: 0 !important;
    font-size: 18px;
    color: #1d2327;
}
.cfte-modal-close {
    background: none;
    border: none;
    font-size: 22px;
    line-height: 1;
    color: #646970;
    cursor: pointer;
    padding: 0 4px;
}
.cfte-modal-close:hover {
    color: #d63638;
}

/* Modal Fields */
.cfte-modal-field {
    margin-bottom: 14px;
}
.cfte-modal-field label {
    display: block;
    font-weight: 600;
    margin-bottom: 6px;
    color: #1d2327;
}
.cfte-modal-field input[type="email"],
.cfte-modal-field input[type="text"],
.cfte-modal-field textarea {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #8c8f94;
    border-radius: 4px;
    box-sizing: border-box;
}

/* AI Box & Toggle Switch */
.cfte-ai-box {
    background: #f0f6fc;
    padding: 14px 16px;
    border-left: 4px solid #2271b1;
    border-radius: 4px;
    margin-bottom: 16px;
}
.cfte-ai-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.cfte-ai-toggle-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #1d2327;
    cursor: pointer;
    user-select: none;
}
.cfte-switch {
    position: relative;
    display: inline-block;
    width: 38px;
    height: 20px;
}
.cfte-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.cfte-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #8c8f94;
    transition: .2s;
    border-radius: 20px;
}
.cfte-slider:before {
    position: absolute;
    content: "";
    height: 14px;
    width: 14px;
    left: 3px;
    bottom: 3px;
    background-color: #fff;
    transition: .2s;
    border-radius: 50%;
}
.cfte-switch input:checked + .cfte-slider {
    background-color: #2271b1;
}
.cfte-switch input:checked + .cfte-slider:before {
    transform: translateX(18px);
}
.cfte-ai-notice {
    margin: 8px 0 0;
    font-size: 12px;
    line-height: 1.5;
    color: #3c434a;
}
.cfte-ai-controls {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #d0e3f5;
}
.cfte-ai-row {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: 8px;
}
.cfte-ai-row input[type="text"] {
    flex: 1;
    margin: 0 !important;
    padding: 8px 10px;
}

/* Modal Buttons & Footer */
#cfte-reply-modal .button {
    float: none !important;
    margin: 0 !important;
    padding: 8px 18px !important;
    height: auto !important;
    line-height: 1.4 !important;
    font-size: 13px !important;
    border-radius: 4px !important;
    cursor: pointer;
    white-space: nowrap;
}
.cfte-modal-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #dcdcde;
    clear: both;
}
#cfte-reply-status {
    margin-right: auto;
    font-weight: 600;
}
</style>

<div id="cfte-reply-modal">
    <div class="cfte-modal-content">
        <div class="cfte-modal-header">
            <h2>Reply to Booking / Message</h2>
            <button type="button" class="cfte-modal-close" onclick="document.getElementById('cfte-reply-modal').style.display='none';">&times;</button>
        </div>

        <input type="hidden" id="cfte-reply-msg-id" value="" />
        
        <div class="cfte-modal-field">
            <label for="cfte-reply-to">To:</label>
            <input type="email" id="cfte-reply-to" />
        </div>

        <div class="cfte-modal-field">
            <label for="cfte-reply-original">Original Submission:</label>
            <textarea id="cfte-reply-original" rows="3" style="background:#f6f7f7;" readonly></textarea>
        </div>

        <div class="cfte-ai-box">
            <div class="cfte-ai-header">
                <strong style="color:#1d2327;">✨ AI Reply Assistant</strong>
                <label class="cfte-ai-toggle-wrap" for="cfte-ai-toggle">
                    <span id="cfte-ai-toggle-label"><?php echo $ai_reply_enabled ? 'On' : 'Off'; ?></span>
                    <span class="cfte-switch">
                        <input type="checkbox" id="cfte-ai-toggle" <?php checked( $ai_reply_enabled ); ?> onchange="cp_toggleAiAssistant(this);" />
                        <span class="cfte-slider"></span>
                    </span>
                </label>
            </div>

            <p class="cfte-ai-notice">
                Privacy Notice: When enabled, clicking "Generate with AI" sends your site name, the Original Submission shown above, and your instructions to the external AI service text.pollinations.ai to generate a draft reply.
            </p>

            <div id="cfte-ai-controls" class="cfte-ai-controls" style="<?php echo $ai_reply_enabled ? '' : 'display:none;'; ?>">
                <label for="cfte-ai-instructions" style="font-weight:600; color:#1d2327; display:block;">AI Assistant Instructions (optional):</label>
                <div class="cfte-ai-row">
                    <input type="text" id="cfte-ai-instructions" placeholder="e.g., Confirm the booking for Tuesday at 10 AM and thank them" <?php disabled( ! $ai_reply_enabled ); ?> />
                    <button type="button" class="button" id="cfte-btn-ai" onclick="cp_generateAiReply();" <?php disabled( ! $ai_reply_enabled ); ?>>✨ Generate with AI</button>
                </div>
            </div>
        </div>

        <div class="cfte-modal-field">
            <label for="cfte-reply-subject">Subject:</label>
            <input type="text" id="cfte-reply-subject" value="Re: <?php echo esc_attr($this->get_option('fp_subject', CP_CFEMAIL_DEFAULT_fp_subject)); ?>" />
        </div>

        <div class="cfte-modal-field">
            <label for="cfte-reply-body">Your Reply:</label>
            <textarea id="cfte-reply-body" rows="6"></textarea>
        </div>

        <div class="cfte-modal-footer">
            <span id="cfte-reply-status"></span>
            <button type="button" class="button" onclick="document.getElementById('cfte-reply-modal').style.display='none';">Cancel</button>
            <button type="button" class="button button-primary" id="cfte-btn-send" onclick="cp_sendReplyEmail();">Send Reply</button>
        </div>
    </div>
</div>

<script type="text/javascript">
function cp_openReplyModal(btn) {
    document.getElementById('cfte-reply-msg-id').value = btn.getAttribute('data-id');
    document.getElementById('cfte-reply-to').value = btn.getAttribute('data-email');
    document.getElementById('cfte-reply-original').value = btn.getAttribute('data-message');
    document.getElementById('cfte-reply-body').value = '';
    document.getElementById('cfte-reply-status').innerText = '';
    document.getElementById('cfte-reply-modal').style.display = 'block';
}

function cp_toggleAiAssistant(checkbox) {
    var enabled = checkbox.checked;
    var controls = document.getElementById('cfte-ai-controls');
    var label = document.getElementById('cfte-ai-toggle-label');
    var input = document.getElementById('cfte-ai-instructions');
    var btn = document.getElementById('cfte-btn-ai');
    var status = document.getElementById('cfte-reply-status');

    controls.style.display = enabled ? 'block' : 'none';
    input.disabled = !enabled;
    btn.disabled = !enabled;
    label.innerText = enabled ? 'On' : 'Off';

    $j.post(ajaxurl, {
        action: 'cfte_toggle_ai_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        enabled: enabled ? 1 : 0
    }, function(response) {
        if (!response || !response.success) {
            checkbox.checked = !enabled;
            controls.style.display = !enabled ? 'block' : 'none';
            input.disabled = enabled;
            btn.disabled = enabled;
            label.innerText = !enabled ? 'On' : 'Off';
            status.style.color = '#d63638';
            status.innerText = (response && response.data) ? response.data : 'Could not save setting.';
        }
    }).fail(function() {
        checkbox.checked = !enabled;
        controls.style.display = !enabled ? 'block' : 'none';
        input.disabled = enabled;
        btn.disabled = enabled;
        label.innerText = !enabled ? 'On' : 'Off';
        status.style.color = '#d63638';
        status.innerText = 'Request failed while saving AI preference.';
    });
}

function cp_generateAiReply() {
    var toggle = document.getElementById('cfte-ai-toggle');
    var status = document.getElementById('cfte-reply-status');

    if (!toggle || !toggle.checked) {
        status.style.color = '#d63638';
        status.innerText = 'Please enable the AI Reply Assistant first.';
        return;
    }

    var original = document.getElementById('cfte-reply-original').value;
    var instructions = document.getElementById('cfte-ai-instructions').value;
    var btn = document.getElementById('cfte-btn-ai');

    btn.disabled = true;
    btn.innerText = 'Generating...';
    status.style.color = '#2271b1';
    status.innerText = 'Contacting AI...';

    $j.post(ajaxurl, {
        action: 'cfte_generate_ai_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        original_message: original,
        instructions: instructions
    }, function(response) {
        btn.disabled = false;
        btn.innerText = '✨ Generate with AI';
        if (response.success) {
            document.getElementById('cfte-reply-body').value = response.data.reply;
            status.style.color = '#00a32a';
            status.innerText = 'Draft generated!';
        } else {
            status.style.color = '#d63638';
            status.innerText = response.data || 'Failed to generate reply.';
        }
    }).fail(function() {
        btn.disabled = false;
        btn.innerText = '✨ Generate with AI';
        status.style.color = '#d63638';
        status.innerText = 'Request failed.';
    });
}

function cp_sendReplyEmail() {
    var btn = document.getElementById('cfte-btn-send');
    var status = document.getElementById('cfte-reply-status');

    btn.disabled = true;
    status.style.color = '#2271b1';
    status.innerText = 'Sending...';

    $j.post(ajaxurl, {
        action: 'cfte_send_reply',
        nonce: '<?php echo esc_js($reply_nonce); ?>',
        message_id: document.getElementById('cfte-reply-msg-id').value,
        to_email: document.getElementById('cfte-reply-to').value,
        subject: document.getElementById('cfte-reply-subject').value,
        reply_body: document.getElementById('cfte-reply-body').value
    }, function(response) {
        btn.disabled = false;
        if (response.success) {
            status.style.color = '#00a32a';
            status.innerText = response.data;
            setTimeout(function() {
                location.reload();
            }, 1000);
        } else {
            status.style.color = '#d63638';
            status.innerText = response.data || 'Error sending email.';
        }
    }).fail(function() {
        btn.disabled = false;
        status.style.color = '#d63638';
        status.innerText = 'Server error while sending.';
    });
}
</script>
<?php

function cfte_get_time_field($field)
{
  echo '<select style="vertical-align:baseline;height:auto;" name="'.esc_attr($field).'">  <option value=""></option>';
  for ($i=0; $i<23; $i++)
  {
      echo '<option'.(!empty($_GET[$field]) && $_GET[$field]==($i<10?'0':'').$i.":00"?' selected':'').'>'.($i<10?'0':'').$i.":00</option>";
      echo '<option'.(!empty($_GET[$field]) && $_GET[$field]==($i<10?'0':'').$i.":15"?' selected':'').'>'.($i<10?'0':'').$i.":15</option>";
      echo '<option'.(!empty($_GET[$field]) && $_GET[$field]==($i<10?'0':'').$i.":30"?' selected':'').'>'.($i<10?'0':'').$i.":30</option>";
      echo '<option'.(!empty($_GET[$field]) && $_GET[$field]==($i<10?'0':'').$i.":45"?' selected':'').'>'.($i<10?'0':'').$i.":45</option>";
  }
  echo '</select>';
}











