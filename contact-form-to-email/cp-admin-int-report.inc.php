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

global $wpdb;

if ($this->item != 0)
    $myform = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM '.$wpdb->prefix.$this->table_items .' WHERE id=%d', $this->item ) );

$date_start = '';
$date_end   = '';

$cond = '';
if (!empty($_GET["search"])) $cond .= " AND (data like '%".esc_sql($_GET["search"])."%' OR posted_data LIKE '%".esc_sql($_GET["search"])."%')";
if (!empty($_GET["dfrom"])) 
{ 
    $date_start = sanitize_text_field($_GET["dfrom"]);
    $cond .= " AND (`time` >= '".esc_sql($date_start)."')";    
}    
if (!empty($_GET["dto"])) 
{
    $date_end = sanitize_text_field($_GET["dto"]);
    $cond .= " AND (`time` <= '".esc_sql($date_end)." 23:59:59')";    
}    
if (isset($_GET["field"])) $_GET["field"] = strip_tags($_GET["field"]);
if ($this->item != 0) $cond .= " AND formid=".intval($this->item);

$events = $wpdb->get_results( "SELECT ipaddr,time,notifyto,posted_data FROM ".$wpdb->prefix.$this->table_messages." WHERE 1=1 ".$cond." ORDER BY `time` DESC" );
$total_submissions = count($events);

// General initialization & extended analytics
$fields = array();
$fields["date"]     = array();
$fields["time"]     = array();
$fields["notifyto"] = array();
$fields["ip"]       = array();

$weekdays_counts = array(0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0);
$weekday_names   = array(
    0 => __('Sun', 'contact-form-to-email'),
    1 => __('Mon', 'contact-form-to-email'),
    2 => __('Tue', 'contact-form-to-email'),
    3 => __('Wed', 'contact-form-to-email'),
    4 => __('Thu', 'contact-form-to-email'),
    5 => __('Fri', 'contact-form-to-email'),
    6 => __('Sat', 'contact-form-to-email'),
);

$unique_emails = array();
$unique_ips    = array();

foreach ($events as $item)
{
    $day_str  = substr($item->time, 0, 10);
    $hour_str = substr($item->time, 11, 2);

    if (!isset($fields["date"]["k".$day_str])) $fields["date"]["k".$day_str] = 0;
    if (!isset($fields["time"]["k".$hour_str])) $fields["time"]["k".$hour_str] = 0;
    if (!isset($fields["notifyto"]["k".$item->notifyto])) $fields["notifyto"]["k".$item->notifyto] = 0;
    if (!isset($fields["ip"]["k".$item->ipaddr])) $fields["ip"]["k".$item->ipaddr] = 0;
    
    $fields["date"]["k".$day_str]++;
    $fields["time"]["k".$hour_str]++;
    $fields["notifyto"]["k".$item->notifyto]++;
    $fields["ip"]["k".$item->ipaddr]++;

    if (!empty($item->notifyto)) {
        $unique_emails[strtolower(trim($item->notifyto))] = true;
    }
    if (!empty($item->ipaddr) && $item->ipaddr !== '-') {
        $unique_ips[$item->ipaddr] = true;
    }

    $ts = strtotime($item->time);
    if ($ts) {
        $w_idx = intval(date('w', $ts));
        $weekdays_counts[$w_idx]++;
    }

    $params = @unserialize($item->posted_data);
    if (is_array($params)) {
        foreach ($params as $param => $value) {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            if (strlen((string)$value) < 100) {
                if (!isset($fields[$param]["k".$value])) $fields[$param]["k".$value] = 0;
                $fields[$param]["k".$value]++;    
            }
        }
    }
}

// Hourly series (00 to 23)
$hourly_values = array();
$hourly_labels = array();
$peak_hour_val = 0;
$peak_hour_lbl = '—';
for ($i = 0; $i <= 23; $i++) {
    $h_key = ($i < 10 ? '0' : '') . $i;
    $cnt   = isset($fields['time']['k'.$h_key]) ? intval($fields['time']['k'.$h_key]) : 0;
    $hourly_values[] = $cnt;
    $hourly_labels[] = $h_key . ':00';
    if ($cnt > $peak_hour_val) {
        $peak_hour_val = $cnt;
        $peak_hour_lbl = $h_key . ':00 – ' . $h_key . ':59';
    }
}
$hourly_messages = implode(',', $hourly_values);

// Daily series & safe date bounds
if (count(array_keys($fields["date"]))) {
    $min_db_date = substr(min(array_keys($fields["date"])), 1);
    $max_db_date = substr(max(array_keys($fields["date"])), 1);
    if ($date_start == '' || !strtotime($date_start)) $date_start = $min_db_date;
    if ($date_end == '' || !strtotime($date_end))     $date_end   = $max_db_date;
} else {
    if ($date_start == '' || !strtotime($date_start)) $date_start = date("Y-m-d", strtotime("-6 days"));
    if ($date_end == '' || !strtotime($date_end))     $date_end   = date("Y-m-d");
}

if (strtotime($date_start) > strtotime($date_end)) {
    $tmp = $date_start;
    $date_start = $date_end;
    $date_end = $tmp;
}

$daily_values = array();
$daily_labels = array();
$peak_day_val = 0;
$peak_day_lbl = '—';

$date = $date_start;
$safety_counter = 0;
while ($date <= $date_end && $safety_counter < 1500) 
{
    $cnt = isset($fields['date']['k'.$date]) ? intval($fields['date']['k'.$date]) : 0;
    $daily_values[] = $cnt;
    $daily_labels[] = $date;
    if ($cnt > $peak_day_val) {
        $peak_day_val = $cnt;
        $peak_day_lbl = $date;
    }
    $date = date("Y-m-d", strtotime($date." +1 day"));
    $safety_counter++;
}   
$daily_messages = implode(',', $daily_values);
$days_span      = max(1, count($daily_values));
$daily_avg      = round($total_submissions / $days_span, 1);

// Busiest weekday
$peak_weekday_val = max($weekdays_counts);
$peak_weekday_lbl = '—';
if ($peak_weekday_val > 0) {
    $w_key = array_search($peak_weekday_val, $weekdays_counts);
    $peak_weekday_lbl = $weekday_names[$w_key];
}

if (!isset($_GET["field"]) || !isset($fields[$_GET["field"]])) {
    $_GET["field"] = 'time';
}

$bar_colors = array('#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6', '#f97316', '#6366f1', '#06b6d4');

if ($this->item)
{
    $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_CFEMAIL_DEFAULT_form_structure)));
    $form = !empty($form[0]) ? $form[0] : array();
}    
else
    $form = array();

function cfte_pretty_report_field_label($field_key, $plugin_obj, $form_fields) {
    $system_labels = array(
        'date'     => __('Submission Date (YYYY-MM-DD)', 'contact-form-to-email'),
        'time'     => __('Hour of Day (00h – 23h)', 'contact-form-to-email'),
        'notifyto' => __('Sender / Notification Email', 'contact-form-to-email'),
        'ip'       => __('Sender IP Address', 'contact-form-to-email'),
        'referrer' => __('Referrer Page URL', 'contact-form-to-email'),
    );
    if (isset($system_labels[$field_key])) {
        return $system_labels[$field_key];
    }
    return $plugin_obj->get_form_field_label($field_key, $form_fields);
}

$active_form_title = ($this->item != 0) ? $this->get_option("form_name", "Contact Form") : __('All Forms', 'contact-form-to-email');
$has_active_filters = (!empty($_GET["search"]) || !empty($_GET["dfrom"]) || !empty($_GET["dto"]));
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
        max-width: 1320px;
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
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Buttons */
    .cfte-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: var(--cfte-radius-sm);
        font-size: 12.5px;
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
        font-size: 15px;
        font-weight: 700;
        color: var(--cfte-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .cfte-card-desc {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: var(--cfte-text-muted);
        font-weight: 400;
    }
    .cfte-card-body {
        padding: 20px 24px;
    }

    /* Filter Bar & Date Presets */
    .cfte-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
    }
    .cfte-filter-field {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .cfte-filter-field label {
        font-size: 12px;
        font-weight: 600;
        color: var(--cfte-text-muted);
    }
    .cfte-filter-actions {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .cfte-presets-row {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        flex-wrap: wrap;
    }
    .cfte-preset-pill {
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 600;
        color: var(--cfte-text-muted);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cfte-preset-pill:hover {
        background: var(--cfte-primary-light);
        color: var(--cfte-primary);
        border-color: #c7d2fe;
    }

    .cfte-admin-wrap input[type="text"],
    .cfte-admin-wrap select {
        padding: 7px 11px;
        font-size: 13px;
        line-height: 1.4;
        color: var(--cfte-text);
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: var(--cfte-radius-sm);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        box-shadow: none;
        min-height: 36px;
    }
    .cfte-admin-wrap input[type="text"]:focus,
    .cfte-admin-wrap select:focus {
        border-color: var(--cfte-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        outline: none;
    }

    /* Executive KPI Cards */
    .cfte-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .cfte-kpi-card {
        background: var(--cfte-surface);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius);
        padding: 18px 20px;
        box-shadow: var(--cfte-shadow);
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .cfte-kpi-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--cfte-text-muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cfte-kpi-value {
        font-size: 24px;
        font-weight: 800;
        color: var(--cfte-text);
        line-height: 1.2;
        margin-top: 2px;
    }
    .cfte-kpi-sub {
        font-size: 12px;
        color: var(--cfte-text-muted);
        margin-top: 2px;
    }

    /* Charts Grid */
    .cfte-charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(460px, 1fr));
        gap: 24px;
        margin-bottom: 24px;
    }
    @media (max-width: 782px) {
        .cfte-charts-grid {
            grid-template-columns: 1fr;
        }
    }
    .cfte-canvas-wrap {
        position: relative;
        width: 100%;
        height: 260px;
    }
    .cfte-canvas-wrap canvas {
        width: 100% !important;
        height: 100% !important;
        display: block;
    }
    .cfte-chart-tooltip {
        position: absolute;
        display: none;
        pointer-events: none;
        background: rgba(15, 23, 42, 0.92);
        color: #ffffff;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        z-index: 20;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        transform: translate(-50%, -115%);
    }

    /* Weekday Bar Strip */
    .cfte-weekday-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 10px;
        padding-top: 6px;
    }
    .cfte-weekday-col {
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: var(--cfte-radius-sm);
        padding: 12px 8px;
        text-align: center;
    }
    .cfte-weekday-name {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--cfte-text-muted);
        text-transform: uppercase;
        display: block;
    }
    .cfte-weekday-count {
        font-size: 16px;
        font-weight: 800;
        color: var(--cfte-text);
        margin: 4px 0 2px;
        display: block;
    }
    .cfte-weekday-pct {
        font-size: 11px;
        color: var(--cfte-primary);
        font-weight: 600;
    }

    /* Field Distribution Table */
    .cfte-dist-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .cfte-dist-table th {
        background: var(--cfte-bg);
        color: var(--cfte-text-muted);
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 12px 16px;
        border-bottom: 1px solid var(--cfte-border);
    }
    .cfte-dist-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13.5px;
        vertical-align: middle;
    }
    .cfte-dist-table tr:last-child td {
        border-bottom: none;
    }
    .cfte-rank-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 24px;
        background: var(--cfte-bg);
        border: 1px solid var(--cfte-border);
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 700;
        color: var(--cfte-text-muted);
    }
    .cfte-progress-row {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .cfte-progress-track {
        flex: 1;
        height: 10px;
        background: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
    }
    .cfte-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.4s ease;
    }
    .cfte-progress-pct {
        min-width: 48px;
        text-align: right;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--cfte-text);
    }
</style>

<div class="wrap cfte-admin-wrap">

    <!-- Top SaaS Header -->
    <div class="cfte-header">
        <div class="cfte-header-left">
            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter)); ?>" class="cfte-back-btn">
                &larr; <?php esc_html_e('All Forms', 'contact-form-to-email'); ?>
            </a>
            <div class="cfte-title-group">
                <h1>
                    📊 <?php echo esc_html($active_form_title); ?>
                    <span class="cfte-badge"><?php esc_html_e('Analytics & Stats', 'contact-form-to-email'); ?></span>
                </h1>
                <p class="cfte-subtitle">
                    <?php echo esc_html($this->plugin_name); ?> &mdash;
                    <?php printf(esc_html__('Showing data from %1$s to %2$s', 'contact-form-to-email'), esc_html($date_start), esc_html($date_end)); ?>
                </p>
            </div>
        </div>

        <div class="cfte-header-actions">
            <?php if ($this->item > 0) : ?>
                <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>" class="cfte-btn cfte-btn-secondary">
                    ⚙️ <?php esc_html_e('Form Settings', 'contact-form-to-email'); ?>
                </a>
            <?php endif; ?>
            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&list=1" class="cfte-btn cfte-btn-secondary">
                📩 <?php esc_html_e('Messages List', 'contact-form-to-email'); ?>
            </a>
            <button type="button" class="cfte-btn cfte-btn-soft" onclick="do_dexapp_print();">
                🖨️ <?php esc_html_e('Print Report', 'contact-form-to-email'); ?>
            </button>
        </div>
    </div>

    <!-- Filter & Date Range Card -->
    <div class="cfte-card">
        <div class="cfte-card-body">
            <form action="admin.php" method="get" id="cfte_stats_filter_form">
                <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
                <input type="hidden" name="report" value="1" />
                <input type="hidden" name="field" value="<?php echo esc_attr($_GET["field"]); ?>" />

                <div class="cfte-filter-bar">
                    <div class="cfte-filter-field" style="flex:1;min-width:180px;">
                        <label for="cfte_search"><?php esc_html_e('Search keyword', 'contact-form-to-email'); ?></label>
                        <input type="text" id="cfte_search" name="search" placeholder="<?php esc_attr_e('Filter by text or value...', 'contact-form-to-email'); ?>" value="<?php echo !empty($_GET["search"]) ? esc_attr($_GET["search"]) : ''; ?>" />
                    </div>

                    <div class="cfte-filter-field">
                        <label for="dfrom"><?php esc_html_e('From date', 'contact-form-to-email'); ?></label>
                        <input autocomplete="off" type="text" id="dfrom" name="dfrom" style="width:135px;" placeholder="YYYY-MM-DD" value="<?php echo empty($_GET["dfrom"]) ? '' : esc_attr($_GET["dfrom"]); ?>" />
                    </div>

                    <div class="cfte-filter-field">
                        <label for="dto"><?php esc_html_e('To date', 'contact-form-to-email'); ?></label>
                        <input autocomplete="off" type="text" id="dto" name="dto" style="width:135px;" placeholder="YYYY-MM-DD" value="<?php echo empty($_GET["dto"]) ? '' : esc_attr($_GET["dto"]); ?>" />
                    </div>

                    <div class="cfte-filter-field" style="min-width:190px;">
                        <label for="cal"><?php esc_html_e('Form', 'contact-form-to-email'); ?></label>
                        <select id="cal" name="cal">
                            <option value="0">[<?php esc_html_e('All Items', 'contact-form-to-email'); ?>]</option>
                            <?php
                            $myrows = $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix.$this->table_items );
                            foreach ($myrows as $item)
                                echo '<option value="'.intval($item->id).'"'.(intval($item->id)==intval($this->item)?" selected":"").'>'.esc_html($item->form_name).'</option>';
                            ?>
                        </select>
                    </div>

                    <div class="cfte-filter-actions">
                        <button type="submit" name="ds" value="Filter" class="cfte-btn cfte-btn-primary">
                            🔍 <?php esc_html_e('Apply Filter', 'contact-form-to-email'); ?>
                        </button>
                        <button type="submit" name="<?php echo esc_attr($this->prefix); ?>_csv" value="Export to CSV" class="cfte-btn cfte-btn-secondary">
                            ⬇️ <?php esc_html_e('Export to CSV', 'contact-form-to-email'); ?>
                        </button>
                        <?php if ($has_active_filters) : ?>
                            <a href="admin.php?page=<?php echo esc_attr($this->menu_parameter); ?>&cal=<?php echo intval($this->item); ?>&report=1" class="cfte-btn cfte-btn-secondary">
                                ✕ <?php esc_html_e('Reset', 'contact-form-to-email'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Date Range Presets -->
                <div class="cfte-presets-row">
                    <span style="font-size:11.5px;font-weight:600;color:var(--cfte-text-muted);margin-right:4px;">⚡ <?php esc_html_e('Quick Ranges:', 'contact-form-to-email'); ?></span>
                    <button type="button" class="cfte-preset-pill" onclick="cfteSetDateRange(7)"><?php esc_html_e('Last 7 Days', 'contact-form-to-email'); ?></button>
                    <button type="button" class="cfte-preset-pill" onclick="cfteSetDateRange(30)"><?php esc_html_e('Last 30 Days', 'contact-form-to-email'); ?></button>
                    <button type="button" class="cfte-preset-pill" onclick="cfteSetDateRange(90)"><?php esc_html_e('Last 90 Days', 'contact-form-to-email'); ?></button>
                    <button type="button" class="cfte-preset-pill" onclick="cfteSetThisMonth()"><?php esc_html_e('This Month', 'contact-form-to-email'); ?></button>
                    <button type="button" class="cfte-preset-pill" onclick="cfteSetDateRange(0)"><?php esc_html_e('All Time', 'contact-form-to-email'); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Executive KPI Summary Strip -->
    <div class="cfte-kpi-grid">
        <div class="cfte-kpi-card">
            <span class="cfte-kpi-label">
                <?php esc_html_e('Total Submissions', 'contact-form-to-email'); ?>
                <span>📥</span>
            </span>
            <span class="cfte-kpi-value"><?php echo number_format_i18n($total_submissions); ?></span>
            <span class="cfte-kpi-sub"><?php printf(esc_html__('Across %d days in range', 'contact-form-to-email'), intval($days_span)); ?></span>
        </div>

        <div class="cfte-kpi-card">
            <span class="cfte-kpi-label">
                <?php esc_html_e('Daily Average', 'contact-form-to-email'); ?>
                <span>📈</span>
            </span>
            <span class="cfte-kpi-value"><?php echo esc_html($daily_avg); ?></span>
            <span class="cfte-kpi-sub">
                <?php echo ($peak_day_val > 0) ? sprintf(esc_html__('Peak: %1$s (%2$d)', 'contact-form-to-email'), esc_html($peak_day_lbl), intval($peak_day_val)) : esc_html__('No peak date yet', 'contact-form-to-email'); ?>
            </span>
        </div>

        <div class="cfte-kpi-card">
            <span class="cfte-kpi-label">
                <?php esc_html_e('Peak Hour of Day', 'contact-form-to-email'); ?>
                <span>⏰</span>
            </span>
            <span class="cfte-kpi-value" style="font-size:20px;"><?php echo esc_html($peak_hour_lbl); ?></span>
            <span class="cfte-kpi-sub">
                <?php echo ($peak_hour_val > 0) ? sprintf(esc_html__('%1$d submissions in this hour', 'contact-form-to-email'), intval($peak_hour_val)) : esc_html__('No hourly activity', 'contact-form-to-email'); ?>
            </span>
        </div>

        <div class="cfte-kpi-card">
            <span class="cfte-kpi-label">
                <?php esc_html_e('Busiest Day of Week', 'contact-form-to-email'); ?>
                <span>📅</span>
            </span>
            <span class="cfte-kpi-value"><?php echo esc_html($peak_weekday_lbl); ?></span>
            <span class="cfte-kpi-sub">
                <?php echo ($peak_weekday_val > 0) ? sprintf(esc_html__('%1$d submissions on %2$s', 'contact-form-to-email'), intval($peak_weekday_val), esc_html($peak_weekday_lbl)) : esc_html__('No weekday data', 'contact-form-to-email'); ?>
            </span>
        </div>

        <div class="cfte-kpi-card">
            <span class="cfte-kpi-label">
                <?php esc_html_e('Unique Senders', 'contact-form-to-email'); ?>
                <span>👤</span>
            </span>
            <span class="cfte-kpi-value"><?php echo number_format_i18n(count($unique_emails)); ?></span>
            <span class="cfte-kpi-sub"><?php printf(esc_html__('%d unique IP addresses', 'contact-form-to-email'), count($unique_ips)); ?></span>
        </div>
    </div>

    <!-- Charts Grid: Submissions per Day & Submissions per Hour -->
    <div class="cfte-charts-grid">
        <div class="cfte-card" style="margin-bottom:0;">
            <div class="cfte-card-header">
                <div>
                    <h3 class="cfte-card-title">📅 <?php esc_html_e('Submissions per Day', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php printf(esc_html__('Daily volume from %1$s to %2$s', 'contact-form-to-email'), esc_html($date_start), esc_html($date_end)); ?></p>
                </div>
            </div>
            <div class="cfte-card-body">
                <div class="cfte-canvas-wrap" id="cardiocontainer1">
                    <canvas id="cardio1"
                            data-type="area"
                            data-labels='<?php echo esc_attr(wp_json_encode($daily_labels)); ?>'
                            questions='[{"color":"#4f46e5","values":[<?php echo esc_attr($daily_messages); ?>]}]'></canvas>
                    <div class="cfte-chart-tooltip" id="tooltip_cardio1"></div>
                </div>
            </div>
        </div>

        <div class="cfte-card" style="margin-bottom:0;">
            <div class="cfte-card-header">
                <div>
                    <h3 class="cfte-card-title">⏰ <?php esc_html_e('Submissions per Hour of Day', 'contact-form-to-email'); ?></h3>
                    <p class="cfte-card-desc"><?php esc_html_e('Cumulative hourly distribution (00:00 to 23:00 server time)', 'contact-form-to-email'); ?></p>
                </div>
            </div>
            <div class="cfte-card-body">
                <div class="cfte-canvas-wrap" id="cardiocontainer2">
                    <canvas id="cardio2"
                            data-type="bar"
                            data-labels='<?php echo esc_attr(wp_json_encode($hourly_labels)); ?>'
                            questions='[{"color":"#0ea5e9","values":[<?php echo esc_attr($hourly_messages); ?>]}]'></canvas>
                    <div class="cfte-chart-tooltip" id="tooltip_cardio2"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Weekday Activity Card -->
    <div class="cfte-card">
        <div class="cfte-card-header">
            <div>
                <h3 class="cfte-card-title">🗓️ <?php esc_html_e('Activity by Day of the Week', 'contact-form-to-email'); ?></h3>
                <p class="cfte-card-desc"><?php esc_html_e('See which days of the week generate the most form submissions.', 'contact-form-to-email'); ?></p>
            </div>
        </div>
        <div class="cfte-card-body">
            <div class="cfte-weekday-grid">
                <?php foreach ($weekdays_counts as $w_idx => $w_count) : 
                    $w_pct = ($total_submissions > 0) ? round(($w_count / $total_submissions) * 100, 1) : 0;
                ?>
                <div class="cfte-weekday-col">
                    <span class="cfte-weekday-name"><?php echo esc_html($weekday_names[$w_idx]); ?></span>
                    <span class="cfte-weekday-count"><?php echo intval($w_count); ?></span>
                    <span class="cfte-weekday-pct"><?php echo esc_html($w_pct); ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Field Value Breakdown Report Card -->
    <div class="cfte-card" id="dex_printable_contents">
        <div class="cfte-card-header">
            <div>
                <h3 class="cfte-card-title">
                    🎯 <?php esc_html_e('Field Value Distribution:', 'contact-form-to-email'); ?>
                    <span style="color:var(--cfte-primary);"><?php echo esc_html(cfte_pretty_report_field_label($_GET["field"], $this, $form)); ?></span>
                </h3>
                <p class="cfte-card-desc">
                    <?php printf(esc_html__('Frequency and percentage share of each value submitted from %1$s to %2$s.', 'contact-form-to-email'), esc_html($date_start), esc_html($date_end)); ?>
                </p>
            </div>

            <form action="admin.php" name="cfm_formrep" method="get" class="cpnopr" style="display:flex;align-items:center;gap:8px;">
                <input type="hidden" name="page" value="<?php echo esc_attr($this->menu_parameter); ?>" />
                <input type="hidden" name="cal" value="<?php echo esc_attr($this->item); ?>" />
                <input type="hidden" name="report" value="1" />
                <input type="hidden" name="search" value="<?php echo empty($_GET["search"]) ? '' : esc_attr($_GET["search"]); ?>" />
                <input type="hidden" name="dfrom" value="<?php echo empty($_GET["dfrom"]) ? '' : esc_attr($_GET["dfrom"]); ?>" />
                <input type="hidden" name="dto" value="<?php echo empty($_GET["dto"]) ? '' : esc_attr($_GET["dto"]); ?>" />
                <label for="cfte_report_field_select" style="font-size:12.5px;font-weight:600;color:var(--cfte-text-muted);">
                    <?php esc_html_e('Select Field:', 'contact-form-to-email'); ?>
                </label>
                <select id="cfte_report_field_select" name="field" onchange="document.cfm_formrep.submit();">
                    <?php
                    foreach ($fields as $item => $value) {
                        echo '<option value="'.esc_attr($item).'"'.($_GET["field"]==$item?' selected':'').'>'.esc_html(cfte_pretty_report_field_label($item, $this, $form)).'</option>';
                    }
                    ?>
                </select>
            </form>
        </div>

        <div class="cfte-card-body" style="padding:0;">
            <?php
            $arr = empty($_GET["field"]) || !isset($fields[$_GET["field"]]) ? array() : $fields[$_GET["field"]];
            if (is_array($arr) && count($arr) > 0 && $total_submissions > 0) :
                arsort($arr, SORT_NUMERIC);
                $total = 0;
                foreach ($arr as $item => $value) {
                    $total += $value;
                }
            ?>
            <table class="cfte-dist-table">
                <thead>
                    <tr>
                        <th style="width:60px;"><?php esc_html_e('Rank', 'contact-form-to-email'); ?></th>
                        <th><?php esc_html_e('Submitted Value', 'contact-form-to-email'); ?></th>
                        <th style="width:140px;text-align:right;"><?php esc_html_e('Occurrences', 'contact-form-to-email'); ?></th>
                        <th style="width:320px;"><?php esc_html_e('Share of Total', 'contact-form-to-email'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $count = 0;
                    foreach ($arr as $item => $value) :
                        $raw_val = substr((string)$item, 1);
                        if ($_GET["field"] === 'time' && is_numeric($raw_val)) {
                            $display_val = sprintf('%02d:00 – %02d:59', intval($raw_val), intval($raw_val));
                        } else if (trim($raw_val) === '') {
                            $display_val = __('(Empty / Not provided)', 'contact-form-to-email');
                        } else {
                            $display_val = (strlen($raw_val) > 85) ? substr($raw_val, 0, 85) . '...' : $raw_val;
                        }
                        $pct = round(($value / max(1, $total)) * 100, 2);
                        $bar_color = $bar_colors[$count % count($bar_colors)];
                        $count++;
                    ?>
                    <tr>
                        <td><span class="cfte-rank-pill">#<?php echo intval($count); ?></span></td>
                        <td style="font-weight:600;color:var(--cfte-text);"><?php echo esc_html($display_val); ?></td>
                        <td style="text-align:right;font-weight:600;color:var(--cfte-text-muted);">
                            <?php printf(esc_html(_n('%d time', '%d times', $value, 'contact-form-to-email')), intval($value)); ?>
                        </td>
                        <td>
                            <div class="cfte-progress-row">
                                <div class="cfte-progress-track">
                                    <div class="cfte-progress-fill" style="width:<?php echo esc_attr(min(100, round($pct))); ?>%;background-color:<?php echo esc_attr($bar_color); ?>;"></div>
                                </div>
                                <span class="cfte-progress-pct"><?php echo esc_html($pct); ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else : ?>
            <div style="text-align:center;padding:40px 20px;color:var(--cfte-text-muted);">
                <span style="font-size:32px;display:block;margin-bottom:8px;">📉</span>
                <strong style="color:var(--cfte-text);display:block;"><?php esc_html_e('No submission data available for this range', 'contact-form-to-email'); ?></strong>
                <span style="font-size:13px;"><?php esc_html_e('Try expanding your date filter or selecting a different form above.', 'contact-form-to-email'); ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script type="text/javascript">
function cfteFormatYMD(d) {
    var m = (d.getMonth() + 1);
    var day = d.getDate();
    return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
}

function cfteSetDateRange(days) {
    var dfrom = document.getElementById('dfrom');
    var dto   = document.getElementById('dto');
    if (days === 0) {
        dfrom.value = '';
        dto.value   = '';
    } else {
        var end = new Date();
        var start = new Date();
        start.setDate(end.getDate() - (days - 1));
        dfrom.value = cfteFormatYMD(start);
        dto.value   = cfteFormatYMD(end);
    }
    document.getElementById('cfte_stats_filter_form').submit();
}

function cfteSetThisMonth() {
    var now = new Date();
    var start = new Date(now.getFullYear(), now.getMonth(), 1);
    document.getElementById('dfrom').value = cfteFormatYMD(start);
    document.getElementById('dto').value   = cfteFormatYMD(now);
    document.getElementById('cfte_stats_filter_form').submit();
}

function do_dexapp_print()
{
    w = window.open();
    w.document.write("<style>.cpnopr{display:none;}body{font-family:sans-serif;padding:20px;}table{border-collapse:collapse;border:1px solid #cbd5e1;width:100%;}th{border-bottom:2px solid #0f172a;text-align:left;padding:10px;background:#f8fafc;}td{padding:10px;border-bottom:1px solid #e2e8f0;}</style>"+document.getElementById('dex_printable_contents').innerHTML);
    w.print();
    w.close();
}

var $j = jQuery.noConflict();
$j(function() {
    $j("#dfrom").datepicker({ dateFormat: 'yy-mm-dd' });
    $j("#dto").datepicker({ dateFormat: 'yy-mm-dd' });
});
</script>

<script type='text/javascript' src='<?php echo plugins_url('js/excanvas.min.js', __FILE__); ?>'></script>
<script type="text/javascript">
(function($) {
    function renderModernChart(canvasEl, tooltipEl) {
        if (!canvasEl) return;
        var rawQuestions = canvasEl.getAttribute('questions');
        var rawLabels    = canvasEl.getAttribute('data-labels');
        var chartType    = canvasEl.getAttribute('data-type') || 'area';
        if (!rawQuestions) return;

        var series = [];
        var labels = [];
        try { series = JSON.parse(rawQuestions); } catch(e) { return; }
        try { labels = rawLabels ? JSON.parse(rawLabels) : []; } catch(e) {}

        var values = (series[0] && series[0].values) ? series[0].values : [];
        var primaryColor = (series[0] && series[0].color) ? series[0].color : '#4f46e5';

        var parent = canvasEl.parentElement;
        var dpr = window.devicePixelRatio || 1;
        var rect = parent.getBoundingClientRect();
        var width = Math.max(300, rect.width);
        var height = Math.max(220, rect.height);

        canvasEl.width = width * dpr;
        canvasEl.height = height * dpr;
        var ctx = canvasEl.getContext('2d');
        if (!ctx) return;
        ctx.scale(dpr, dpr);

        var padLeft = 38, padRight = 16, padTop = 18, padBottom = 32;
        var plotW = width - padLeft - padRight;
        var plotH = height - padTop - padBottom;

        var maxVal = 0;
        for (var i = 0; i < values.length; i++) {
            if (values[i] > maxVal) maxVal = values[i];
        }
        if (maxVal === 0) maxVal = 4;
        else maxVal = Math.ceil(maxVal * 1.15);

        ctx.clearRect(0, 0, width, height);
        ctx.font = '600 11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

        // Horizontal gridlines & Y labels
        var gridSteps = 4;
        for (var g = 0; g <= gridSteps; g++) {
            var yVal = Math.round((maxVal / gridSteps) * (gridSteps - g));
            var yPos = padTop + (plotH / gridSteps) * g;

            ctx.beginPath();
            ctx.moveTo(padLeft, yPos);
            ctx.lineTo(width - padRight, yPos);
            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 1;
            ctx.stroke();

            ctx.fillStyle = '#64748b';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            ctx.fillText(yVal.toString(), padLeft - 8, yPos);
        }

        var hitPoints = [];
        var count = values.length;

        if (chartType === 'bar') {
            var slotW = plotW / Math.max(1, count);
            var barW  = Math.max(4, Math.min(22, slotW * 0.62));

            for (var i = 0; i < count; i++) {
                var val = values[i];
                var barH = (val / maxVal) * plotH;
                var xCenter = padLeft + slotW * i + slotW / 2;
                var xLeft = xCenter - barW / 2;
                var yTop = padTop + plotH - barH;

                ctx.fillStyle = primaryColor;
                ctx.beginPath();
                if (ctx.roundRect && barH > 0) {
                    ctx.roundRect(xLeft, yTop, barW, Math.max(2, barH), [4, 4, 0, 0]);
                } else {
                    ctx.rect(xLeft, yTop, barW, Math.max(2, barH));
                }
                ctx.fill();

                hitPoints.push({ x: xCenter, y: yTop, val: val, label: labels[i] || i });

                if (i % 3 === 0 || i === count - 1) {
                    ctx.fillStyle = '#64748b';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'top';
                    ctx.fillText((labels[i] || i).toString().replace(':00', 'h'), xCenter, padTop + plotH + 8);
                }
            }
        } else {
            var stepX = count > 1 ? (plotW / (count - 1)) : 0;
            for (var i = 0; i < count; i++) {
                var val = values[i];
                var px = count > 1 ? (padLeft + stepX * i) : (padLeft + plotW / 2);
                var py = padTop + plotH - (val / maxVal) * plotH;
                hitPoints.push({ x: px, y: py, val: val, label: labels[i] || (i + 1) });
            }

            if (hitPoints.length > 1) {
                var grad = ctx.createLinearGradient(0, padTop, 0, padTop + plotH);
                grad.addColorStop(0, 'rgba(79, 70, 229, 0.25)');
                grad.addColorStop(1, 'rgba(79, 70, 229, 0.01)');

                ctx.beginPath();
                ctx.moveTo(hitPoints[0].x, padTop + plotH);
                for (var i = 0; i < hitPoints.length; i++) {
                    ctx.lineTo(hitPoints[i].x, hitPoints[i].y);
                }
                ctx.lineTo(hitPoints[hitPoints.length - 1].x, padTop + plotH);
                ctx.closePath();
                ctx.fillStyle = grad;
                ctx.fill();

                ctx.beginPath();
                for (var i = 0; i < hitPoints.length; i++) {
                    if (i === 0) ctx.moveTo(hitPoints[i].x, hitPoints[i].y);
                    else ctx.lineTo(hitPoints[i].x, hitPoints[i].y);
                }
                ctx.strokeStyle = primaryColor;
                ctx.lineWidth = 2.5;
                ctx.stroke();
            }

            var labelStep = Math.max(1, Math.ceil(count / 6));
            for (var i = 0; i < hitPoints.length; i++) {
                if (count <= 45) {
                    ctx.beginPath();
                    ctx.arc(hitPoints[i].x, hitPoints[i].y, 3.5, 0, Math.PI * 2);
                    ctx.fillStyle = '#ffffff';
                    ctx.fill();
                    ctx.lineWidth = 2;
                    ctx.strokeStyle = primaryColor;
                    ctx.stroke();
                }

                if (i % labelStep === 0 || i === hitPoints.length - 1) {
                    ctx.fillStyle = '#64748b';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'top';
                    var lbl = (hitPoints[i].label || '').toString();
                    if (lbl.length === 10) lbl = lbl.substring(5);
                    ctx.fillText(lbl, hitPoints[i].x, padTop + plotH + 8);
                }
            }
        }

        // Interactive Tooltip
        if (tooltipEl) {
            canvasEl.onmousemove = function(e) {
                var r = canvasEl.getBoundingClientRect();
                var mx = e.clientX - r.left;
                var closest = null;
                var minDist = 9999;
                for (var i = 0; i < hitPoints.length; i++) {
                    var d = Math.abs(mx - hitPoints[i].x);
                    if (d < minDist) {
                        minDist = d;
                        closest = hitPoints[i];
                    }
                }
                if (closest && minDist < 36) {
                    tooltipEl.style.display = 'block';
                    tooltipEl.style.left = closest.x + 'px';
                    tooltipEl.style.top  = Math.max(24, closest.y) + 'px';
                    tooltipEl.textContent = closest.label + ': ' + closest.val + (closest.val === 1 ? ' submission' : ' submissions');
                } else {
                    tooltipEl.style.display = 'none';
                }
            };
            canvasEl.onmouseleave = function() {
                tooltipEl.style.display = 'none';
            };
        }
    }

    function initAllCharts() {
        renderModernChart(document.getElementById('cardio1'), document.getElementById('tooltip_cardio1'));
        renderModernChart(document.getElementById('cardio2'), document.getElementById('tooltip_cardio2'));
    }

    $(window).on('load resize', function() {
        initAllCharts();
    });
})(jQuery);
</script>