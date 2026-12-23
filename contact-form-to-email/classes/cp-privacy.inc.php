<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'CP_CFEMAIL_AUTH_INCLUDE' ) ) {
    echo 'Direct access not allowed.';
    exit;
}

/**
 * WordPress Privacy & GDPR integration for Contact Form Email.
 *
 * Provides:
 * - Privacy Policy Guide suggestions (Settings -> Privacy -> Policy Guide)
 * - Personal Data Exporter (Tools -> Export Personal Data)
 * - Personal Data Eraser (Tools -> Erase Personal Data) supporting Delete & Anonymize modes
 */
class CP_ContactFormToEmail_Privacy {

    /**
     * Daily WP-Cron hook for automatic submission retention cleanup.
     */
    const CRON_HOOK = 'cfte_daily_privacy_cleanup';

    /**
     * Main plugin instance.
     *
     * @var CP_ContactFormToEmail
     */
    private $plugin;

    /**
     * Number of submissions processed per exporter/eraser batch.
     *
     * @var int
     */
    private $batch_size = 50;

    /**
     * Per-request cache of form metadata keyed by form ID.
     *
     * @var array
     */
    private $form_cache = array();

    /**
     * Constructor.
     *
     * @param CP_ContactFormToEmail $plugin Main plugin instance.
     */
    public function __construct( $plugin ) {
        $this->plugin = $plugin;

        add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
        add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
        add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
        add_action( 'init', array( $this, 'maybe_schedule_retention_cron' ) );
        add_action( self::CRON_HOOK, array( $this, 'run_retention_cleanup' ) );
    }

    /**
     * Return privacy settings with safe defaults (populated via Settings & Tools in Step 2).
     *
     * @return array
     */
    public static function get_settings() {
        $retention_days = intval( get_option( 'cfte_privacy_retention_days', 0 ) );
        if ( $retention_days < 0 ) {
            $retention_days = 0;
        }

        $eraser_mode = get_option( 'cfte_privacy_eraser_mode', 'delete' );
        if ( ! in_array( $eraser_mode, array( 'delete', 'anonymize' ), true ) ) {
            $eraser_mode = 'delete';
        }

        return array(
            'retention_days'     => $retention_days,
            'eraser_mode'        => $eraser_mode,
            'anonymize_ip'       => ( get_option( 'cfte_privacy_anonymize_ip', '0' ) === '1' ),
            'store_referrer'     => ( get_option( 'cfte_privacy_store_referrer', '1' ) !== '0' ),
            'disable_db_storage' => ( get_option( 'cfte_privacy_disable_db_storage', '0' ) === '1' ),
        );
    }

    /**
     * Persist Privacy & GDPR settings from POST data and sync the retention WP-Cron schedule.
     *
     * @param array $post_data Raw $_POST array.
     * @return array Saved settings.
     */
    public static function save_settings( $post_data ) {
        $preset = isset( $post_data['cfte_privacy_retention_preset'] )
            ? sanitize_key( wp_unslash( $post_data['cfte_privacy_retention_preset'] ) )
            : '0';

        if ( $preset === 'custom' ) {
            $retention_days = isset( $post_data['cfte_privacy_retention_custom'] )
                ? intval( $post_data['cfte_privacy_retention_custom'] )
                : 0;
            $retention_days = max( 1, min( 3650, $retention_days ) );
        } elseif ( in_array( $preset, array( '0', '30', '90', '180', '365' ), true ) ) {
            $retention_days = intval( $preset );
        } else {
            $retention_days = 0;
        }

        $eraser_mode = isset( $post_data['cfte_privacy_eraser_mode'] )
            ? sanitize_key( wp_unslash( $post_data['cfte_privacy_eraser_mode'] ) )
            : 'delete';
        if ( ! in_array( $eraser_mode, array( 'delete', 'anonymize' ), true ) ) {
            $eraser_mode = 'delete';
        }

        $anonymize_ip       = ( isset( $post_data['cfte_privacy_anonymize_ip'] ) && $post_data['cfte_privacy_anonymize_ip'] === '1' ) ? '1' : '0';
        $store_referrer     = ( isset( $post_data['cfte_privacy_store_referrer'] ) && $post_data['cfte_privacy_store_referrer'] === '0' ) ? '0' : '1';
        $disable_db_storage = ( isset( $post_data['cfte_privacy_disable_db_storage'] ) && $post_data['cfte_privacy_disable_db_storage'] === '1' ) ? '1' : '0';

        update_option( 'cfte_privacy_retention_days', $retention_days );
        update_option( 'cfte_privacy_eraser_mode', $eraser_mode );
        update_option( 'cfte_privacy_anonymize_ip', $anonymize_ip );
        update_option( 'cfte_privacy_store_referrer', $store_referrer );
        update_option( 'cfte_privacy_disable_db_storage', $disable_db_storage );

        if ( $retention_days > 0 ) {
            self::schedule_retention_cron();
        } else {
            self::unschedule_retention_cron();
        }

        return self::get_settings();
    }

    /**
     * Anonymize an IPv4 or IPv6 address using WordPress core's helper when available.
     *
     * @param string $ip Raw IP address.
     * @return string Anonymized IP address.
     */
    public static function anonymize_ip( $ip ) {
        $ip = trim( (string) $ip );
        if ( $ip === '' || $ip === '-' ) {
            return '-';
        }

        if ( function_exists( 'wp_privacy_anonymize_ip' ) ) {
            $anon = wp_privacy_anonymize_ip( $ip );
            if ( ! empty( $anon ) && $anon !== '0.0.0.0' ) {
                return $anon;
            }
        }

        // Fallback if wp_privacy_anonymize_ip() is unavailable or returns empty
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            return preg_replace( '/\.\d+$/', '.0', $ip );
        }
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
            $parts = explode( ':', $ip );
            if ( count( $parts ) >= 4 ) {
                return implode( ':', array_slice( $parts, 0, 4 ) ) . '::';
            }
        }

        return '0.0.0.0';
    }

    /**
     * Ensure the daily retention WP-Cron event matches the saved retention setting.
     */
    public function maybe_schedule_retention_cron() {
        $settings = self::get_settings();
        if ( $settings['retention_days'] > 0 ) {
            self::schedule_retention_cron();
        } else {
            self::unschedule_retention_cron();
        }
    }

    /**
     * Schedule the daily retention cleanup WP-Cron event if not already scheduled.
     */
    public static function schedule_retention_cron() {
        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
        }
    }

    /**
     * Unschedule all instances of the retention cleanup WP-Cron event (used on deactivation or when disabled).
     */
    public static function unschedule_retention_cron() {
        if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
            wp_clear_scheduled_hook( self::CRON_HOOK );
        } else {
            $timestamp = wp_next_scheduled( self::CRON_HOOK );
            while ( $timestamp ) {
                wp_unschedule_event( $timestamp, self::CRON_HOOK );
                $timestamp = wp_next_scheduled( self::CRON_HOOK );
            }
        }
    }

    /**
     * Delete submissions older than the configured retention period.
     *
     * @param string   $table_messages Full prefixed messages table name.
     * @param int|null $days_override  Optional retention days override.
     * @return int Number of deleted submission rows.
     */
    public static function purge_expired_messages( $table_messages, $days_override = null ) {
        global $wpdb;

        $settings = self::get_settings();
        $days     = ( $days_override !== null ) ? intval( $days_override ) : intval( $settings['retention_days'] );

        if ( $days <= 0 ) {
            return 0;
        }

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_messages ) ) !== $table_messages ) {
            return 0;
        }

        // cftemail_messages.time is stored using current_time( 'mysql' ) (site-local time).
        // current_time( 'timestamp' ) is shifted by the site GMT offset, so gmdate() yields exact site-local Y-m-d H:i:s.
        $cutoff_ts   = current_time( 'timestamp' ) - ( $days * DAY_IN_SECONDS );
        $cutoff_date = gmdate( 'Y-m-d H:i:s', $cutoff_ts );

        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table_messages} WHERE `time` < %s AND `time` != '0000-00-00 00:00:00'",
                $cutoff_date
            )
        );

        $deleted_count = ( $deleted !== false ) ? intval( $deleted ) : 0;

        update_option( 'cfte_privacy_last_cleanup', current_time( 'mysql' ) );
        update_option( 'cfte_privacy_last_cleanup_count', $deleted_count );

        return $deleted_count;
    }

    /**
     * WP-Cron callback to purge expired submissions.
     *
     * @return int Number of deleted rows.
     */
    public function run_retention_cleanup() {
        global $wpdb;
        return self::purge_expired_messages( $wpdb->prefix . $this->plugin->table_messages );
    }

    /**
     * Register suggested privacy policy text in WordPress Settings -> Privacy -> Policy Guide.
     */
    public function add_privacy_policy_content() {
        if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
            return;
        }

        $content = $this->build_privacy_policy_content();

        wp_add_privacy_policy_content(
            __( 'Contact Form Email', 'contact-form-to-email' ),
            wp_kses_post( $content )
        );
    }

    /**
     * Build dynamic, site-aware privacy policy guide text reflecting current plugin configuration.
     *
     * @return string
     */
    private function build_privacy_policy_content() {
        global $wpdb;

        $settings         = self::get_settings();
        $ai_reply_enabled = ( get_option( 'cfte_ai_reply_enabled', '0' ) === '1' );

        $has_ip_logging      = false;
        $has_classic_captcha = false;

        $forms_table = $wpdb->prefix . $this->plugin->table_items;
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) === $forms_table ) {
            $has_ip_logging      = ( intval( $wpdb->get_var( "SELECT COUNT(id) FROM {$forms_table} WHERE fp_inc_additional_info = 'true'" ) ) > 0 );
            $has_classic_captcha = ( intval( $wpdb->get_var( "SELECT COUNT(id) FROM {$forms_table} WHERE cv_enable_captcha = 'true'" ) ) > 0 );
        }

        $paragraphs = array();

        $paragraphs[] = '<p class="privacy-policy-tutorial">'
            . esc_html__( 'This sample text reflects your current Contact Form Email configuration. Review and adapt it to match your website\'s actual privacy practices.', 'contact-form-to-email' )
            . '</p>';

        // 1. What personal data is collected
        $collected_text = __( 'When you submit a contact form on this website, we collect the information you enter into the form fields (such as your name, email address, subject, and message), along with the date and time of your submission.', 'contact-form-to-email' );

        if ( $settings['store_referrer'] ) {
            $collected_text .= ' ' . __( 'We also record the page URL from which the form was submitted.', 'contact-form-to-email' );
        }

        if ( $has_ip_logging ) {
            if ( $settings['anonymize_ip'] ) {
                $collected_text .= ' ' . __( 'An anonymized version of your IP address may also be recorded for security and spam prevention purposes.', 'contact-form-to-email' );
            } else {
                $collected_text .= ' ' . __( 'Your IP address may also be recorded for security, troubleshooting, and spam prevention purposes.', 'contact-form-to-email' );
            }
        }

        $paragraphs[] = '<h3>' . esc_html__( 'Contact Forms', 'contact-form-to-email' ) . '</h3>';
        $paragraphs[] = '<p>' . esc_html( $collected_text ) . '</p>';

        // 2. Storage & email delivery
        if ( $settings['disable_db_storage'] ) {
            $storage_text = __( 'Contact form submissions are delivered by email to the site administrators (and, where enabled, a confirmation copy is sent to your email address) and are not stored in the website database.', 'contact-form-to-email' );
        } else {
            $storage_text = __( 'Contact form submissions are sent by email to the site administrators (and, where enabled, a confirmation copy is sent to your email address) and stored in this website\'s database so we can review and reply to your inquiry.', 'contact-form-to-email' );
        }
        $paragraphs[] = '<p>' . esc_html( $storage_text ) . '</p>';

        // 3. Retention
        if ( ! $settings['disable_db_storage'] ) {
            if ( $settings['retention_days'] > 0 ) {
                $retention_text = sprintf(
                    /* translators: %d: number of days submissions are retained */
                    _n(
                        'Form submissions stored in the website database are automatically deleted after %d day, or earlier if you request erasure of your personal data.',
                        'Form submissions stored in the website database are automatically deleted after %d days, or earlier if you request erasure of your personal data.',
                        $settings['retention_days'],
                        'contact-form-to-email'
                    ),
                    $settings['retention_days']
                );
            } else {
                $retention_text = __( 'Form submissions stored in the website database are retained for as long as needed to handle your inquiry and maintain customer support records, unless you request their erasure.', 'contact-form-to-email' );
            }
            $paragraphs[] = '<p>' . esc_html( $retention_text ) . '</p>';
        }

        // 4. Cookies
        if ( $has_classic_captcha ) {
            $paragraphs[] = '<p>'
                . esc_html__( 'If a form displays a visual security captcha, a temporary strictly necessary functional cookie (rand_code) is set in your browser to verify the captcha code and protect the form against automated spam. This cookie does not track your browsing activity.', 'contact-form-to-email' )
                . '</p>';
        } else {
            $paragraphs[] = '<p>'
                . esc_html__( 'Our contact forms do not set tracking or advertising cookies in your browser.', 'contact-form-to-email' )
                . '</p>';
        }

        // 5. Third-party services (AI Reply Assistant)
        if ( $ai_reply_enabled ) {
            $ai_engine_settings = class_exists( 'CP_ContactFormToEmail_AI_Engine' )
                ? CP_ContactFormToEmail_AI_Engine::get_settings()
                : array( 'reply_engine' => 'pollinations' );
            $wp_ai_ready = class_exists( 'CP_ContactFormToEmail_AI_Engine' )
                && CP_ContactFormToEmail_AI_Engine::is_text_generation_supported();

            if ( $wp_ai_ready && $ai_engine_settings['reply_engine'] === 'wp_ai' ) {
                $ai_env           = CP_ContactFormToEmail_AI_Engine::get_environment_status();
                $provider_summary = ! empty( $ai_env['configured_names'] )
                    ? implode( ', ', $ai_env['configured_names'] )
                    : __( 'the site\'s configured WordPress AI Connector', 'contact-form-to-email' );

                $paragraphs[] = '<p>'
                    . esc_html(
                        sprintf(
                            /* translators: %s: configured AI provider name(s) */
                            __( 'If a site administrator chooses to use the optional AI Reply Assistant when responding to your message, your submitted message content and the website name may be sent to an AI text generation provider connected via WordPress Settings → Connectors (%s) — or, if manually selected, text.pollinations.ai — solely to draft a reply.', 'contact-form-to-email' ),
                            $provider_summary
                        )
                    )
                    . '</p>';
            } else {
                $paragraphs[] = '<p>'
                    . esc_html__( 'If a site administrator chooses to use the optional AI Reply Assistant when responding to your message, your submitted message content and the website name may be sent to an external AI text generation service (text.pollinations.ai) solely to draft a reply.', 'contact-form-to-email' )
                    . '</p>';
            }
        }

        // 6. Public AI FAQ Assistant & Site-Wide Floating Chatbot disclosure (WordPress 7.0+)
        $has_public_ai_chat = (
            isset( $this->plugin->ai_chat ) &&
            is_object( $this->plugin->ai_chat ) &&
            method_exists( $this->plugin->ai_chat, 'has_any_active_chatbot' ) &&
            $this->plugin->ai_chat->has_any_active_chatbot()
        );
        if ( $has_public_ai_chat ) {
            $ai_env           = class_exists( 'CP_ContactFormToEmail_AI_Engine' )
                ? CP_ContactFormToEmail_AI_Engine::get_environment_status()
                : array( 'configured_names' => array() );
            $provider_summary = ! empty( $ai_env['configured_names'] )
                ? implode( ', ', $ai_env['configured_names'] )
                : __( 'the website\'s configured WordPress AI Connector', 'contact-form-to-email' );

            $chat_text = sprintf(
                /* translators: %s: configured AI provider name(s) */
                __( 'When you voluntarily use the AI Support Assistant on our website, your typed question and recent conversation context are sent to our configured WordPress AI provider (%s) along with relevant public website information solely to generate an automated answer. Chat sessions do not set tracking cookies and are not stored in our database unless you explicitly choose to send a message to our team via the human handoff form.', 'contact-form-to-email' ),
                $provider_summary
            );

            if ( $settings['disable_db_storage'] ) {
                $chat_text .= ' ' . __( 'When Zero-Storage mode is active, submitted handoff inquiries are delivered directly by email and are not stored in the website database.', 'contact-form-to-email' );
            } else {
                $chat_text .= ' ' . __( 'If you submit a human handoff inquiry, the message and any attached chat summary are handled under the same retention, export, and erasure policies as standard contact form submissions.', 'contact-form-to-email' );
            }

            $paragraphs[] = '<h3>' . esc_html__( 'AI Support Assistant', 'contact-form-to-email' ) . '</h3>';
            $paragraphs[] = '<p>' . esc_html( $chat_text ) . '</p>';
        }

        // 7. WordPress Abilities API / MCP Adapter PII access disclosure
        if ( class_exists( 'CP_ContactFormToEmail_Abilities' ) ) {
            $abilities_settings = CP_ContactFormToEmail_Abilities::get_settings();
            if ( $abilities_settings['mcp_mode'] !== 'disabled' && ! empty( $abilities_settings['allow_pii_messages'] ) ) {
                $paragraphs[] = '<p>'
                    . esc_html__( 'Authenticated site administrators may also access or respond to stored contact form submissions through authorized WordPress Abilities API / Model Context Protocol (MCP) assistant tools connected to this website.', 'contact-form-to-email' )
                    . '</p>';
            }
        }

        return implode( "\n\n", $paragraphs );
    }

    /**
     * Register personal data exporter with WordPress core.
     *
     * @param array $exporters Existing exporters.
     * @return array
     */
    public function register_exporter( $exporters ) {
        $exporters['contact-form-to-email'] = array(
            'exporter_friendly_name' => __( 'Contact Form Email', 'contact-form-to-email' ),
            'callback'               => array( $this, 'export_personal_data' ),
        );

        return $exporters;
    }

    /**
     * Register personal data eraser with WordPress core.
     *
     * @param array $erasers Existing erasers.
     * @return array
     */
    public function register_eraser( $erasers ) {
        $erasers['contact-form-to-email'] = array(
            'eraser_friendly_name' => __( 'Contact Form Email', 'contact-form-to-email' ),
            'callback'             => array( $this, 'erase_personal_data' ),
        );

        return $erasers;
    }

    /**
     * Export personal data matching the given email address (paginated).
     *
     * @param string $email_address Email address to export data for.
     * @param int    $page          Current batch page (1-indexed).
     * @return array
     */
    public function export_personal_data( $email_address, $page = 1 ) {
        $email_address = sanitize_email( trim( (string) $email_address ) );
        $page          = max( 1, intval( $page ) );

        if ( empty( $email_address ) || ! $this->messages_table_exists() ) {
            return array(
                'data' => array(),
                'done' => true,
            );
        }

        $offset = ( $page - 1 ) * $this->batch_size;
        $batch  = $this->find_matching_messages( $email_address, $this->batch_size, $offset );

        $export_items = array();
        foreach ( $batch['rows'] as $row ) {
            $export_items[] = $this->format_export_item( $row );
        }

        return array(
            'data' => $export_items,
            'done' => ! $batch['has_more'],
        );
    }

    /**
     * Erase or anonymize personal data matching the given email address (paginated).
     *
     * Always fetches from offset 0 because erased/anonymized rows drop out of the
     * matching result set on subsequent pages.
     *
     * @param string $email_address Email address to erase data for.
     * @param int    $page          Current batch page (1-indexed).
     * @return array
     */
    public function erase_personal_data( $email_address, $page = 1 ) {
        global $wpdb;

        $email_address = sanitize_email( trim( (string) $email_address ) );

        if ( empty( $email_address ) || ! $this->messages_table_exists() ) {
            return array(
                'items_removed'  => false,
                'items_retained' => false,
                'messages'       => array(),
                'done'           => true,
            );
        }

        $settings       = self::get_settings();
        $eraser_mode    = $settings['eraser_mode'];
        $table_messages = $wpdb->prefix . $this->plugin->table_messages;

        $batch = $this->find_matching_messages( $email_address, $this->batch_size, 0 );

        $removed_count  = 0;
        $failed_count   = 0;
        $messages       = array();

        foreach ( $batch['rows'] as $row ) {
            $row_id = intval( $row->id );

            if ( $eraser_mode === 'anonymize' ) {
                $anonymized_notice = sprintf(
                    /* translators: %s: current date and time */
                    __( '[Personal data erased on %s]', 'contact-form-to-email' ),
                    current_time( 'Y-m-d H:i' )
                );

                $updated = $wpdb->update(
                    $table_messages,
                    array(
                        'notifyto'    => '',
                        'ipaddr'      => '-',
                        'data'        => $anonymized_notice,
                        'posted_data' => serialize( array( '_anonymized' => current_time( 'mysql' ) ) ),
                    ),
                    array( 'id' => $row_id ),
                    array( '%s', '%s', '%s', '%s' ),
                    array( '%d' )
                );

                if ( $updated !== false ) {
                    $removed_count++;
                } else {
                    $failed_count++;
                }
            } else {
                $deleted = $wpdb->delete(
                    $table_messages,
                    array( 'id' => $row_id ),
                    array( '%d' )
                );

                if ( $deleted !== false ) {
                    $removed_count++;
                } else {
                    $failed_count++;
                }
            }
        }

        if ( $removed_count > 0 && $eraser_mode === 'anonymize' ) {
            $messages[] = sprintf(
                /* translators: %d: number of anonymized submissions */
                _n(
                    'Anonymized %d Contact Form Email submission (aggregate analytics preserved).',
                    'Anonymized %d Contact Form Email submissions (aggregate analytics preserved).',
                    $removed_count,
                    'contact-form-to-email'
                ),
                $removed_count
            );
        }

        if ( $failed_count > 0 ) {
            $messages[] = sprintf(
                /* translators: %d: number of submissions that failed to erase */
                _n(
                    'Could not erase %d Contact Form Email submission due to a database error.',
                    'Could not erase %d Contact Form Email submissions due to a database error.',
                    $failed_count,
                    'contact-form-to-email'
                ),
                $failed_count
            );
        }

        // Prevent infinite loop if rows failed to update/delete in this batch
        $done = ( ! $batch['has_more'] ) || ( $removed_count === 0 && $failed_count > 0 );

        return array(
            'items_removed'  => $removed_count,
            'items_retained' => ( $failed_count > 0 ),
            'messages'       => $messages,
            'done'           => $done,
        );
    }

    /**
     * Check whether the messages table exists.
     *
     * @return bool
     */
    private function messages_table_exists() {
        global $wpdb;
        $table_messages = $wpdb->prefix . $this->plugin->table_messages;
        return ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_messages ) ) === $table_messages );
    }

    /**
     * Find submissions matching an email address across notifyto, posted_data, and data.
     *
     * Uses SQL pre-filtering plus exact PHP verification to eliminate substring false positives
     * (e.g., "ann@example.com" will not match "joann@example.com").
     *
     * @param string $email_address Normalized email address.
     * @param int    $limit         Maximum verified rows to return.
     * @param int    $offset        Number of verified rows to skip (used by exporter).
     * @return array{rows: array, has_more: bool}
     */
    private function find_matching_messages( $email_address, $limit, $offset = 0 ) {
        global $wpdb;

        $table_messages = $wpdb->prefix . $this->plugin->table_messages;
        $target_lower   = strtolower( trim( $email_address ) );
        $like_pattern   = '%' . $wpdb->esc_like( $email_address ) . '%';

        $verified_rows = array();
        $has_more      = false;
        $matched_seen  = 0;
        $last_id       = 0;
        $sql_chunk     = 100;

        while ( true ) {
            $candidates = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, formid, time, ipaddr, notifyto, data, posted_data
                     FROM {$table_messages}
                     WHERE id > %d
                       AND ( LOWER(TRIM(notifyto)) = %s OR posted_data LIKE %s OR data LIKE %s )
                     ORDER BY id ASC
                     LIMIT %d",
                    $last_id,
                    $target_lower,
                    $like_pattern,
                    $like_pattern,
                    $sql_chunk
                )
            );

            if ( empty( $candidates ) ) {
                break;
            }

            foreach ( $candidates as $row ) {
                $last_id = intval( $row->id );

                if ( ! $this->row_matches_email( $row, $target_lower ) ) {
                    continue;
                }

                if ( $matched_seen < $offset ) {
                    $matched_seen++;
                    continue;
                }

                if ( count( $verified_rows ) < $limit ) {
                    $verified_rows[] = $row;
                    $matched_seen++;
                } else {
                    $has_more = true;
                    break 2;
                }
            }

            if ( count( $candidates ) < $sql_chunk ) {
                break;
            }
        }

        return array(
            'rows'     => $verified_rows,
            'has_more' => $has_more,
        );
    }

    /**
     * Strictly verify whether a message row belongs to the target email address.
     *
     * @param object $row          Database row from cftemail_messages.
     * @param string $target_lower Lowercased, trimmed target email address.
     * @return bool
     */
    private function row_matches_email( $row, $target_lower ) {
        if ( strtolower( trim( (string) $row->notifyto ) ) === $target_lower ) {
            return true;
        }

        if ( ! empty( $row->posted_data ) ) {
            $posted = @unserialize( $row->posted_data, array( 'allowed_classes' => false ) );
            if ( is_array( $posted ) && $this->array_contains_email( $posted, $target_lower ) ) {
                return true;
            }
        }

        if ( ! empty( $row->data ) ) {
            $pattern = '/(?<![a-zA-Z0-9._%+\-])' . preg_quote( $target_lower, '/' ) . '(?![a-zA-Z0-9._%+\-])/i';
            if ( preg_match( $pattern, (string) $row->data ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recursively inspect posted_data values for an exact email match.
     *
     * @param array  $data         Unserialized posted_data array.
     * @param string $target_lower Lowercased, trimmed target email address.
     * @return bool
     */
    private function array_contains_email( $data, $target_lower ) {
        foreach ( $data as $value ) {
            if ( is_array( $value ) ) {
                if ( $this->array_contains_email( $value, $target_lower ) ) {
                    return true;
                }
            } elseif ( is_scalar( $value ) ) {
                $val_str = strtolower( trim( (string) $value ) );
                if ( $val_str === $target_lower ) {
                    return true;
                }
                if ( strpos( $val_str, $target_lower ) !== false ) {
                    $pattern = '/(?<![a-zA-Z0-9._%+\-])' . preg_quote( $target_lower, '/' ) . '(?![a-zA-Z0-9._%+\-])/i';
                    if ( preg_match( $pattern, $val_str ) ) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Fetch and cache form name and field structure for readable export labels.
     *
     * @param int $form_id Form ID.
     * @return array{name: string, fields: array}
     */
    private function get_form_meta( $form_id ) {
        global $wpdb;

        $form_id = intval( $form_id );
        if ( isset( $this->form_cache[ $form_id ] ) ) {
            return $this->form_cache[ $form_id ];
        }

        $meta = array(
            'name'   => '',
            'fields' => array(),
        );

        if ( $form_id > 0 ) {
            $forms_table = $wpdb->prefix . $this->plugin->table_items;
            $form_row    = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT form_name, form_structure FROM {$forms_table} WHERE id = %d",
                    $form_id
                )
            );

            if ( $form_row ) {
                $meta['name'] = (string) $form_row->form_name;
                $decoded      = json_decode( $this->plugin->cleanJSON( (string) $form_row->form_structure ) );
                if ( is_array( $decoded ) && isset( $decoded[0] ) && is_array( $decoded[0] ) ) {
                    $meta['fields'] = $decoded[0];
                }
            }
        }

        $this->form_cache[ $form_id ] = $meta;
        return $meta;
    }

    /**
     * Format a single submission row for WordPress Personal Data Export.
     *
     * @param object $row Database row from cftemail_messages.
     * @return array
     */
    private function format_export_item( $row ) {
        $form_meta = $this->get_form_meta( $row->formid );
        $data      = array();

        $data[] = array(
            'name'  => __( 'Submission ID', 'contact-form-to-email' ),
            'value' => intval( $row->id ),
        );

        if ( $form_meta['name'] !== '' ) {
            $data[] = array(
                'name'  => __( 'Form Name', 'contact-form-to-email' ),
                'value' => $form_meta['name'],
            );
        }

        if ( ! empty( $row->time ) && $row->time !== '0000-00-00 00:00:00' ) {
            $data[] = array(
                'name'  => __( 'Submission Date', 'contact-form-to-email' ),
                'value' => (string) $row->time,
            );
        }

        if ( ! empty( $row->notifyto ) ) {
            $data[] = array(
                'name'  => __( 'Email Address', 'contact-form-to-email' ),
                'value' => (string) $row->notifyto,
            );
        }

        if ( ! empty( $row->ipaddr ) && $row->ipaddr !== '-' ) {
            $data[] = array(
                'name'  => __( 'IP Address', 'contact-form-to-email' ),
                'value' => (string) $row->ipaddr,
            );
        }

        $posted = ! empty( $row->posted_data )
            ? @unserialize( $row->posted_data, array( 'allowed_classes' => false ) )
            : array();

        if ( is_array( $posted ) && ! empty( $posted ) ) {
            foreach ( $posted as $key => $val ) {
                if ( $key === 'itemnumber' || $key === '_anonymized' ) {
                    continue;
                }

                if ( is_array( $val ) ) {
                    $val = implode( ', ', array_map( 'strval', $val ) );
                } else {
                    $val = (string) $val;
                }

                if ( $val === '' ) {
                    continue;
                }

                if ( $key === 'referrer' ) {
                    $label = __( 'Referrer Page URL', 'contact-form-to-email' );
                } else {
                    $label = $this->plugin->get_form_field_label( $key, $form_meta['fields'] );
                }

                $data[] = array(
                    'name'  => wp_strip_all_tags( (string) $label ),
                    'value' => $val,
                );
            }
        } elseif ( ! empty( $row->data ) ) {
            $data[] = array(
                'name'  => __( 'Submitted Data', 'contact-form-to-email' ),
                'value' => trim( (string) $row->data ),
            );
        }

        return array(
            'group_id'          => 'cfte-submissions',
            'group_label'       => __( 'Contact Form Submissions', 'contact-form-to-email' ),
            'group_description' => __( 'Messages submitted through Contact Form Email forms on this website.', 'contact-form-to-email' ),
            'item_id'           => 'cfte-submission-' . intval( $row->id ),
            'data'              => $data,
        );
    }
}
