<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'CP_CFEMAIL_AUTH_INCLUDE' ) ) {
    echo 'Direct access not allowed.';
    exit;
}

/**
 * WordPress Abilities API & MCP Adapter integration for Contact Form Email (Free).
 *
 * Registers the `contact-form-to-email` ability category and 12 typed abilities
 * compatible with WordPress 6.9+ Abilities API and the official WordPress MCP Adapter
 * default server (/wp-json/mcp/mcp-adapter-default-server).
 *
 * Security model (Free edition):
 * - All abilities strictly require the `manage_options` capability.
 * - Default MCP exposure mode is Read-Only (`readonly`).
 * - Raw submission PII access (`list-messages`, `reply-to-message`) is disabled by default
 *   until an administrator explicitly opts in under Settings & Tools.
 */
class CP_ContactFormToEmail_Abilities {

    /**
     * Ability category slug.
     */
    const CATEGORY_SLUG = 'contact-form-to-email';

    /**
     * Main plugin instance.
     *
     * @var CP_ContactFormToEmail
     */
    private $plugin;

    /**
     * Constructor.
     *
     * @param CP_ContactFormToEmail $plugin Main plugin instance.
     */
    public function __construct( $plugin ) {
        $this->plugin = $plugin;

        add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
        add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
    }

    /**
     * Return saved AI & MCP integration settings with safe defaults.
     *
     * @return array{mcp_mode: string, allow_pii_messages: bool, show_in_rest: bool}
     */
    public static function get_settings() {
        $mcp_mode = get_option( 'cfte_abilities_mcp_mode', 'readonly' );
        if ( ! in_array( $mcp_mode, array( 'disabled', 'readonly', 'full' ), true ) ) {
            $mcp_mode = 'readonly';
        }

        return array(
            'mcp_mode'           => $mcp_mode,
            'allow_pii_messages' => ( get_option( 'cfte_abilities_allow_pii', '0' ) === '1' ),
            'show_in_rest'       => ( get_option( 'cfte_abilities_show_in_rest', '1' ) !== '0' ),
        );
    }

    /**
     * Save AI & MCP integration settings from POST data.
     *
     * @param array $post_data Raw $_POST array.
     * @return array Saved settings.
     */
    public static function save_settings( $post_data ) {
        $mcp_mode = isset( $post_data['cfte_abilities_mcp_mode'] )
            ? sanitize_key( wp_unslash( $post_data['cfte_abilities_mcp_mode'] ) )
            : 'readonly';
        if ( ! in_array( $mcp_mode, array( 'disabled', 'readonly', 'full' ), true ) ) {
            $mcp_mode = 'readonly';
        }

        $allow_pii = ( isset( $post_data['cfte_abilities_allow_pii'] ) && $post_data['cfte_abilities_allow_pii'] === '1' ) ? '1' : '0';
        $show_rest = ( isset( $post_data['cfte_abilities_show_in_rest'] ) && $post_data['cfte_abilities_show_in_rest'] === '0' ) ? '0' : '1';

        update_option( 'cfte_abilities_mcp_mode', $mcp_mode );
        update_option( 'cfte_abilities_allow_pii', $allow_pii );
        update_option( 'cfte_abilities_show_in_rest', $show_rest );

        return self::get_settings();
    }

    /**
     * Detect availability of WordPress Abilities API (WP 6.9+) and the MCP Adapter plugin.
     *
     * @return array
     */
    public static function get_environment_status() {
        $abilities_api_active = function_exists( 'wp_register_ability' ) && function_exists( 'wp_register_ability_category' );

        $mcp_adapter_active = (
            class_exists( 'WP\\MCP\\Core\\McpAdapter' ) ||
            class_exists( 'WP\\MCP\\Plugin' ) ||
            defined( 'WP_MCP_ADAPTER_VERSION' ) ||
            has_action( 'mcp_adapter_init' ) !== false
        );

        return array(
            'abilities_api_active' => $abilities_api_active,
            'mcp_adapter_active'   => $mcp_adapter_active,
            'mcp_endpoint'         => rest_url( 'mcp/mcp-adapter-default-server' ),
            'rest_endpoint'        => rest_url( 'wp-abilities/v1/abilities' ),
        );
    }

    /**
     * Return catalog metadata for all 12 abilities (used by both registration and Admin UI).
     *
     * @return array
     */
    public static function get_abilities_catalog() {
        return array(
            array(
                'name'        => 'contact-form-to-email/site-overview',
                'label'       => __( 'Site Contact Forms Overview', 'contact-form-to-email' ),
                'mcp_type'    => 'resource',
                'uri'         => 'cfte://overview',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Summary of total forms, total submissions, GDPR/Zero-Storage status, and plugin version.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/list-forms',
                'label'       => __( 'List Contact Forms', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'List all contact forms with ID, name, shortcode, submission count, email routing, and captcha status.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/get-form',
                'label'       => __( 'Get Contact Form Configuration', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Retrieve a form\'s parsed fields, email notification settings, auto-reply config, and anti-spam options.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/list-messages',
                'label'       => __( 'List Form Submissions', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => true,
                'capability'  => 'manage_options',
                'summary'     => __( 'Search and paginate submitted messages by form ID, keyword, and date range (requires PII access opt-in).', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/get-stats',
                'label'       => __( 'Get Submission Statistics', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Aggregate daily counts, hourly distribution, and optional field-value breakdowns for a form.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/get-privacy-settings',
                'label'       => __( 'Get Privacy & GDPR Settings', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Read current GDPR settings including retention period, eraser mode, IP anonymization, referrer storage, and Zero-Storage mode.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/diagnose-email',
                'label'       => __( 'Diagnose Email Deliverability', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'readonly',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Inspect SMTP configuration, From-domain alignment, SPF/DMARC/MX DNS records, and optionally run a live test send.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/create-form',
                'label'       => __( 'Create Contact Form', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'write',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Create a new contact form with default or custom fields and notification email settings.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/create-form-draft-page',
                'label'       => __( 'Create Draft Page with Form', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'write',
                'destructive' => false,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Create a Draft WordPress page embedding an existing form via Gutenberg block or shortcode for admin review.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/reply-to-message',
                'label'       => __( 'Reply to Form Submission', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'write',
                'destructive' => false,
                'pii'         => true,
                'capability'  => 'manage_options',
                'summary'     => __( 'Send a direct email reply to a submission and log it in the Messages database (requires Full Access + PII opt-in).', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/delete-message',
                'label'       => __( 'Delete Form Submission', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'write',
                'destructive' => true,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Permanently delete a single submission record from the database by message ID.', 'contact-form-to-email' ),
            ),
            array(
                'name'        => 'contact-form-to-email/run-retention-cleanup',
                'label'       => __( 'Run GDPR Retention Cleanup', 'contact-form-to-email' ),
                'mcp_type'    => 'tool',
                'uri'         => '',
                'tier'        => 'write',
                'destructive' => true,
                'pii'         => false,
                'capability'  => 'manage_options',
                'summary'     => __( 'Purge stored submissions older than the configured (or specified) retention period in days.', 'contact-form-to-email' ),
            ),
        );
    }

    /**
     * Determine whether an ability should be publicly exposed to MCP / REST clients
     * under the current admin settings.
     *
     * @param string     $tier     'readonly' or 'write'.
     * @param bool       $is_pii   Whether the ability accesses raw visitor PII.
     * @param array|null $settings Optional settings array.
     * @return bool
     */
    public static function is_ability_exposed( $tier, $is_pii = false, $settings = null ) {
        if ( $settings === null ) {
            $settings = self::get_settings();
        }

        if ( $settings['mcp_mode'] === 'disabled' ) {
            return false;
        }

        if ( $is_pii && ! $settings['allow_pii_messages'] ) {
            return false;
        }

        if ( $tier === 'write' && $settings['mcp_mode'] !== 'full' ) {
            return false;
        }

        return true;
    }

    /**
     * Build the `meta` array for wp_register_ability() compatible with WP 6.9 / 7.0 / 7.1+
     * and the official WordPress MCP Adapter.
     *
     * @param string $tier        'readonly' or 'write'.
     * @param bool   $destructive Whether the ability performs destructive updates.
     * @param bool   $idempotent  Whether repeated calls with the same input have no extra effect.
     * @param bool   $is_pii      Whether the ability accesses raw visitor PII.
     * @param string $mcp_type    'tool' or 'resource'.
     * @param string $uri         Resource URI when $mcp_type === 'resource'.
     * @return array
     */
    private function build_meta( $tier, $destructive = false, $idempotent = false, $is_pii = false, $mcp_type = 'tool', $uri = '' ) {
        $settings   = self::get_settings();
        $is_exposed = self::is_ability_exposed( $tier, $is_pii, $settings );
        $show_rest  = ( $is_exposed && ! empty( $settings['show_in_rest'] ) );

        $mcp_meta = array(
            'public' => $is_exposed,
            'type'   => $mcp_type,
        );

        if ( $mcp_type === 'resource' ) {
            $annotations = array(
                'audience' => array( 'user', 'assistant' ),
                'priority' => 0.8,
            );
        } else {
            $annotations = array(
                'readonly'    => ( $tier === 'readonly' ),
                'destructive' => (bool) $destructive,
                'idempotent'  => (bool) $idempotent,
            );
        }

        $meta = array(
            'public'       => $is_exposed,
            'show_in_rest' => $show_rest,
            'mcp'          => $mcp_meta,
            'annotations'  => $annotations,
        );

        if ( $mcp_type === 'resource' && $uri !== '' ) {
            $meta['uri'] = $uri;
        }

        return $meta;
    }

    /**
     * Register the plugin's ability category on `wp_abilities_api_categories_init`.
     */
    public function register_category() {
        if ( ! function_exists( 'wp_register_ability_category' ) ) {
            return;
        }

        wp_register_ability_category(
            self::CATEGORY_SLUG,
            array(
                'label'       => __( 'Contact Form to Email', 'contact-form-to-email' ),
                'description' => __( 'Manage Contact Form to Email forms, analytics reports, email deliverability diagnostics, and GDPR privacy settings.', 'contact-form-to-email' ),
            )
        );
    }

    /**
     * Register all plugin abilities on `wp_abilities_api_init`.
     */
    public function register_abilities() {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            return;
        }

        // 1. Site Overview (MCP Resource)
        wp_register_ability(
            'contact-form-to-email/site-overview',
            array(
                'label'               => __( 'Site Contact Forms Overview', 'contact-form-to-email' ),
                'description'         => __( 'Returns a compact overview of Contact Form to Email on this site: total forms, total stored submissions, plugin version, and GDPR/Zero-Storage status.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_site_overview' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'plugin_version'       => array( 'type' => 'string' ),
                        'edition'              => array( 'type' => 'string' ),
                        'total_forms'          => array( 'type' => 'integer' ),
                        'total_messages'       => array( 'type' => 'integer' ),
                        'zero_storage_enabled' => array( 'type' => 'boolean' ),
                        'retention_days'       => array( 'type' => 'integer' ),
                        'anonymize_ip'         => array( 'type' => 'boolean' ),
                        'ai_reply_enabled'     => array( 'type' => 'boolean' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, true, false, 'resource', 'cfte://overview' ),
            )
        );

        // 2. List Forms
        wp_register_ability(
            'contact-form-to-email/list-forms',
            array(
                'label'               => __( 'List Contact Forms', 'contact-form-to-email' ),
                'description'         => __( 'Lists all Contact Form to Email forms configured on this website, including form ID, name, shortcode, submission count, email routing, and anti-spam settings.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_list_forms' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'search' => array(
                            'type'        => 'string',
                            'description' => __( 'Optional case-insensitive filter matched against form names.', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'total' => array( 'type' => 'integer' ),
                        'forms' => array(
                            'type'  => 'array',
                            'items' => array(
                                'type'       => 'object',
                                'properties' => array(
                                    'id'                  => array( 'type' => 'integer' ),
                                    'form_name'           => array( 'type' => 'string' ),
                                    'shortcode'           => array( 'type' => 'string' ),
                                    'message_count'       => array( 'type' => 'integer' ),
                                    'from_email'          => array( 'type' => 'string' ),
                                    'destination_emails'  => array( 'type' => 'string' ),
                                    'email_enabled'       => array( 'type' => 'boolean' ),
                                    'copy_to_user'        => array( 'type' => 'boolean' ),
                                    'visual_captcha'      => array( 'type' => 'boolean' ),
                                    'invisible_antispam'  => array( 'type' => 'boolean' ),
                                    'edit_url'            => array( 'type' => 'string' ),
                                ),
                            ),
                        ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, true, false ),
            )
        );

        // 3. Get Form
        wp_register_ability(
            'contact-form-to-email/get-form',
            array(
                'label'               => __( 'Get Contact Form Configuration', 'contact-form-to-email' ),
                'description'         => __( 'Returns detailed configuration for a specific contact form by ID, including parsed fields, email notification settings, auto-reply configuration, and anti-spam options.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_get_form' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'required'             => array( 'form_id' ),
                    'properties'           => array(
                        'form_id' => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'description' => __( 'Numeric ID of the contact form.', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'id'             => array( 'type' => 'integer' ),
                        'form_name'      => array( 'type' => 'string' ),
                        'shortcode'      => array( 'type' => 'string' ),
                        'form_title'     => array( 'type' => 'string' ),
                        'form_layout'    => array( 'type' => 'string' ),
                        'fields'         => array( 'type' => 'array' ),
                        'email_settings' => array( 'type' => 'object' ),
                        'autoreply'      => array( 'type' => 'object' ),
                        'antispam'       => array( 'type' => 'object' ),
                        'message_count'  => array( 'type' => 'integer' ),
                        'edit_url'       => array( 'type' => 'string' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, true, false ),
            )
        );

        // 4. List Messages (PII-gated)
        wp_register_ability(
            'contact-form-to-email/list-messages',
            array(
                'label'               => __( 'List Form Submissions', 'contact-form-to-email' ),
                'description'         => __( 'Searches and paginates stored contact form submissions by optional form ID, keyword, and date range. Requires the admin Submission PII Access opt-in.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_list_messages' ),
                'permission_callback' => array( $this, 'check_pii_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'form_id'   => array(
                            'type'        => 'integer',
                            'minimum'     => 0,
                            'description' => __( 'Optional form ID to filter messages (0 for all forms).', 'contact-form-to-email' ),
                        ),
                        'search'    => array(
                            'type'        => 'string',
                            'description' => __( 'Optional keyword searched in submitted message text and sender email.', 'contact-form-to-email' ),
                        ),
                        'date_from' => array(
                            'type'        => 'string',
                            'description' => __( 'Optional start date in YYYY-MM-DD format.', 'contact-form-to-email' ),
                        ),
                        'date_to'   => array(
                            'type'        => 'string',
                            'description' => __( 'Optional end date in YYYY-MM-DD format.', 'contact-form-to-email' ),
                        ),
                        'limit'     => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'maximum'     => 100,
                            'default'     => 20,
                            'description' => __( 'Maximum number of messages to return (1–100, default 20).', 'contact-form-to-email' ),
                        ),
                        'offset'    => array(
                            'type'        => 'integer',
                            'minimum'     => 0,
                            'default'     => 0,
                            'description' => __( 'Pagination offset (default 0).', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'total'    => array( 'type' => 'integer' ),
                        'limit'    => array( 'type' => 'integer' ),
                        'offset'   => array( 'type' => 'integer' ),
                        'messages' => array( 'type' => 'array' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, true, true ),
            )
        );

        // 5. Get Stats
        wp_register_ability(
            'contact-form-to-email/get-stats',
            array(
                'label'               => __( 'Get Submission Statistics', 'contact-form-to-email' ),
                'description'         => __( 'Returns non-PII aggregate submission analytics: total count, daily volume, hourly distribution (00–23), and optional value counts for a selected field.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_get_stats' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'form_id'   => array(
                            'type'        => 'integer',
                            'minimum'     => 0,
                            'default'     => 0,
                            'description' => __( 'Form ID to analyze (0 for all forms).', 'contact-form-to-email' ),
                        ),
                        'days'      => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'maximum'     => 365,
                            'default'     => 30,
                            'description' => __( 'Number of recent days to include when date_from/date_to are not provided (default 30).', 'contact-form-to-email' ),
                        ),
                        'date_from' => array(
                            'type'        => 'string',
                            'description' => __( 'Optional start date in YYYY-MM-DD format.', 'contact-form-to-email' ),
                        ),
                        'date_to'   => array(
                            'type'        => 'string',
                            'description' => __( 'Optional end date in YYYY-MM-DD format.', 'contact-form-to-email' ),
                        ),
                        'field_name' => array(
                            'type'        => 'string',
                            'description' => __( 'Optional field name (e.g., subject or fieldname1) to aggregate top submitted values for.', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'form_id'            => array( 'type' => 'integer' ),
                        'date_from'          => array( 'type' => 'string' ),
                        'date_to'            => array( 'type' => 'string' ),
                        'total_submissions'  => array( 'type' => 'integer' ),
                        'by_day'             => array( 'type' => 'object' ),
                        'by_hour'            => array( 'type' => 'object' ),
                        'field_distribution' => array( 'type' => 'object' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, true, false ),
            )
        );

        // 6. Get Privacy Settings
        wp_register_ability(
            'contact-form-to-email/get-privacy-settings',
            array(
                'label'               => __( 'Get Privacy & GDPR Settings', 'contact-form-to-email' ),
                'description'         => __( 'Returns the current Contact Form to Email GDPR & Privacy configuration, scheduled retention WP-Cron timestamp, and last cleanup summary.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_get_privacy_settings' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'retention_days'       => array( 'type' => 'integer' ),
                        'eraser_mode'          => array( 'type' => 'string' ),
                        'anonymize_ip'         => array( 'type' => 'boolean' ),
                        'store_referrer'       => array( 'type' => 'boolean' ),
                        'disable_db_storage'   => array( 'type' => 'boolean' ),
                        'next_scheduled_clean' => array( 'type' => 'string' ),
                        'last_cleanup_time'    => array( 'type' => 'string' ),
                        'last_cleanup_count'   => array( 'type' => 'integer' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, true, false ),
            )
        );

        // 7. Diagnose Email Deliverability
        wp_register_ability(
            'contact-form-to-email/diagnose-email',
            array(
                'label'               => __( 'Diagnose Email Deliverability', 'contact-form-to-email' ),
                'description'         => __( 'Checks SMTP configuration, From-email domain alignment, and DNS records (SPF, DMARC, MX). Optionally sends a live test email when send_test_email is true.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_diagnose_email' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'form_id'         => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'description' => __( 'Optional form ID to read configured From/Destination emails from.', 'contact-form-to-email' ),
                        ),
                        'from_email'      => array(
                            'type'        => 'string',
                            'description' => __( 'Optional From email address override.', 'contact-form-to-email' ),
                        ),
                        'to_email'        => array(
                            'type'        => 'string',
                            'description' => __( 'Optional recipient email address for a live test send.', 'contact-form-to-email' ),
                        ),
                        'send_test_email' => array(
                            'type'        => 'boolean',
                            'default'     => false,
                            'description' => __( 'Set true to also send a live diagnostic test email via wp_mail(). Default false.', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'from_email'   => array( 'type' => 'string' ),
                        'test_sent'    => array( 'type' => 'boolean' ),
                        'checks'       => array( 'type' => 'object' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'readonly', false, false, false ),
            )
        );

        // 8. Create Form (Write)
        wp_register_ability(
            'contact-form-to-email/create-form',
            array(
                'label'               => __( 'Create Contact Form', 'contact-form-to-email' ),
                'description'         => __( 'Creates a new Contact Form to Email form with default or custom fields and email notification settings, returning the new form ID, shortcode, and edit URL.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_create_form' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'required'             => array( 'form_name' ),
                    'properties'           => array(
                        'form_name'          => array(
                            'type'        => 'string',
                            'minLength'   => 1,
                            'maxLength'   => 200,
                            'description' => __( 'Internal name of the new contact form.', 'contact-form-to-email' ),
                        ),
                        'destination_emails' => array(
                            'type'        => 'string',
                            'description' => __( 'Optional comma-separated destination email address(es) for notifications.', 'contact-form-to-email' ),
                        ),
                        'from_email'         => array(
                            'type'        => 'string',
                            'description' => __( 'Optional From email address (defaults to domain-aligned admin email).', 'contact-form-to-email' ),
                        ),
                        'subject'            => array(
                            'type'        => 'string',
                            'description' => __( 'Optional notification email subject line.', 'contact-form-to-email' ),
                        ),
                        'fields'             => array(
                            'type'        => 'array',
                            'description' => __( 'Optional list of custom fields (defaults to Name, Email, Subject, Message).', 'contact-form-to-email' ),
                            'items'       => array(
                                'type'       => 'object',
                                'required'   => array( 'title', 'type' ),
                                'properties' => array(
                                    'title'    => array( 'type' => 'string' ),
                                    'type'     => array(
                                        'type' => 'string',
                                        'enum' => array( 'text', 'email', 'textarea', 'number', 'phone', 'date', 'checkbox', 'radio', 'dropdown', 'acceptance' ),
                                    ),
                                    'required' => array( 'type' => 'boolean', 'default' => false ),
                                    'choices'  => array(
                                        'type'  => 'array',
                                        'items' => array( 'type' => 'string' ),
                                    ),
                                ),
                            ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'form_id'   => array( 'type' => 'integer' ),
                        'form_name' => array( 'type' => 'string' ),
                        'shortcode' => array( 'type' => 'string' ),
                        'edit_url'  => array( 'type' => 'string' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'write', false, false, false ),
            )
        );

        // 9. Create Draft Page with Form (Write)
        wp_register_ability(
            'contact-form-to-email/create-form-draft-page',
            array(
                'label'               => __( 'Create Draft Page with Form', 'contact-form-to-email' ),
                'description'         => __( 'Creates a WordPress Draft page embedding an existing contact form via Gutenberg block or shortcode so an administrator can review and publish it.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_create_form_draft_page' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'required'             => array( 'form_id' ),
                    'properties'           => array(
                        'form_id'    => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'description' => __( 'ID of the existing form to embed.', 'contact-form-to-email' ),
                        ),
                        'page_title' => array(
                            'type'        => 'string',
                            'description' => __( 'Title for the new Draft page (defaults to the form name).', 'contact-form-to-email' ),
                        ),
                        'embed_mode' => array(
                            'type'        => 'string',
                            'enum'        => array( 'block', 'shortcode' ),
                            'default'     => 'block',
                            'description' => __( 'Embed as a Gutenberg block (default) or classic shortcode.', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id'     => array( 'type' => 'integer' ),
                        'post_status' => array( 'type' => 'string' ),
                        'edit_url'    => array( 'type' => 'string' ),
                        'preview_url' => array( 'type' => 'string' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'write', false, false, false ),
            )
        );

        // 10. Reply to Message (Write + PII-gated)
        wp_register_ability(
            'contact-form-to-email/reply-to-message',
            array(
                'label'               => __( 'Reply to Form Submission', 'contact-form-to-email' ),
                'description'         => __( 'Sends an email reply to a stored submission via wp_mail() and logs the reply timestamp and body in the Messages database. Requires Full Access and PII opt-in.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_reply_to_message' ),
                'permission_callback' => array( $this, 'check_pii_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'required'             => array( 'message_id', 'subject', 'reply_body' ),
                    'properties'           => array(
                        'message_id' => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'description' => __( 'ID of the submission in the Messages list.', 'contact-form-to-email' ),
                        ),
                        'subject'    => array(
                            'type'        => 'string',
                            'minLength'   => 1,
                            'description' => __( 'Email subject line for the reply.', 'contact-form-to-email' ),
                        ),
                        'reply_body' => array(
                            'type'        => 'string',
                            'minLength'   => 1,
                            'description' => __( 'Plain-text body of the email reply.', 'contact-form-to-email' ),
                        ),
                        'to_email'   => array(
                            'type'        => 'string',
                            'description' => __( 'Optional recipient email override (defaults to the submission\'s notifyto email).', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'sent'       => array( 'type' => 'boolean' ),
                        'message_id' => array( 'type' => 'integer' ),
                        'to_email'   => array( 'type' => 'string' ),
                        'logged_at'  => array( 'type' => 'string' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'write', false, false, true ),
            )
        );

        // 11. Delete Message (Destructive)
        wp_register_ability(
            'contact-form-to-email/delete-message',
            array(
                'label'               => __( 'Delete Form Submission', 'contact-form-to-email' ),
                'description'         => __( 'Permanently deletes a single contact form submission from the database by message ID.', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_delete_message' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'required'             => array( 'message_id' ),
                    'properties'           => array(
                        'message_id' => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'description' => __( 'ID of the submission to delete permanently.', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'deleted'    => array( 'type' => 'boolean' ),
                        'message_id' => array( 'type' => 'integer' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'write', true, false, false ),
            )
        );

        // 12. Run Retention Cleanup (Destructive)
        wp_register_ability(
            'contact-form-to-email/run-retention-cleanup',
            array(
                'label'               => __( 'Run GDPR Retention Cleanup', 'contact-form-to-email' ),
                'description'         => __( 'Deletes stored form submissions older than the configured GDPR retention period (or an explicit days override).', 'contact-form-to-email' ),
                'category'            => self::CATEGORY_SLUG,
                'execute_callback'    => array( $this, 'execute_run_retention_cleanup' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
                'input_schema'        => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'days' => array(
                            'type'        => 'integer',
                            'minimum'     => 1,
                            'maximum'     => 3650,
                            'description' => __( 'Optional retention window in days (overrides saved setting for this run).', 'contact-form-to-email' ),
                        ),
                    ),
                    'additionalProperties' => false,
                ),
                'output_schema'       => array(
                    'type'       => 'object',
                    'properties' => array(
                        'deleted_count'  => array( 'type' => 'integer' ),
                        'retention_days' => array( 'type' => 'integer' ),
                        'executed_at'    => array( 'type' => 'string' ),
                    ),
                ),
                'meta'                => $this->build_meta( 'write', true, false, false ),
            )
        );
    }

    /**
     * Permission callback: Free edition restricts all abilities strictly to manage_options.
     *
     * @param mixed $input Optional validated input.
     * @return bool|WP_Error
     */
    public function check_admin_permission( $input = null ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error(
                'cfte_forbidden',
                __( 'Administrator privileges (manage_options) are required to execute Contact Form to Email abilities.', 'contact-form-to-email' ),
                array( 'status' => 403 )
            );
        }

        return true;
    }

    /**
     * Permission callback for PII abilities (`list-messages`, `reply-to-message`).
     *
     * @param mixed $input Optional validated input.
     * @return bool|WP_Error
     */
    public function check_pii_admin_permission( $input = null ) {
        $admin_check = $this->check_admin_permission( $input );
        if ( is_wp_error( $admin_check ) ) {
            return $admin_check;
        }

        $settings = self::get_settings();
        if ( empty( $settings['allow_pii_messages'] ) ) {
            return new WP_Error(
                'cfte_pii_disabled',
                __( 'Submission PII access via Abilities/MCP is disabled. Enable it under Contact Form to Email -> Settings & Tools -> AI & MCP Integration.', 'contact-form-to-email' ),
                array( 'status' => 403 )
            );
        }

        return true;
    }

    /**
     * Execute: site-overview resource.
     *
     * @return array
     */
    public function execute_site_overview() {
        global $wpdb;

        $table_forms = $wpdb->prefix . $this->plugin->table_items;
        $table_msgs  = $wpdb->prefix . $this->plugin->table_messages;

        $total_forms = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_forms ) ) === $table_forms )
            ? intval( $wpdb->get_var( "SELECT COUNT(id) FROM {$table_forms}" ) )
            : 0;
        $total_msgs = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_msgs ) ) === $table_msgs )
            ? intval( $wpdb->get_var( "SELECT COUNT(id) FROM {$table_msgs}" ) )
            : 0;

        $privacy = class_exists( 'CP_ContactFormToEmail_Privacy' )
            ? CP_ContactFormToEmail_Privacy::get_settings()
            : array( 'retention_days' => 0, 'anonymize_ip' => false, 'disable_db_storage' => false );

        return array(
            'plugin_version'       => defined( 'CP_CFEMAIL_VERSION' ) ? CP_CFEMAIL_VERSION : '1.3.80',
            'edition'              => 'free',
            'total_forms'          => $total_forms,
            'total_messages'       => $total_msgs,
            'zero_storage_enabled' => ! empty( $privacy['disable_db_storage'] ),
            'retention_days'       => intval( $privacy['retention_days'] ),
            'anonymize_ip'         => ! empty( $privacy['anonymize_ip'] ),
            'ai_reply_enabled'     => ( get_option( 'cfte_ai_reply_enabled', '0' ) === '1' ),
        );
    }

    /**
     * Execute: list-forms tool.
     *
     * @param array $input Validated input arguments.
     * @return array
     */
    public function execute_list_forms( $input = array() ) {
        global $wpdb;

        $input       = is_array( $input ) ? $input : array();
        $search      = isset( $input['search'] ) ? trim( sanitize_text_field( (string) $input['search'] ) ) : '';
        $table_forms = $wpdb->prefix . $this->plugin->table_items;
        $table_msgs  = $wpdb->prefix . $this->plugin->table_messages;

        if ( $search !== '' ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, form_name, fp_from_email, fp_destination_emails, fp_enableemail, cu_enable_copy_to_user, cv_enable_captcha, cv_enable_captchaintelligent
                     FROM {$table_forms}
                     WHERE form_name LIKE %s
                     ORDER BY id ASC",
                    $like
                )
            );
        } else {
            $rows = $wpdb->get_results(
                "SELECT id, form_name, fp_from_email, fp_destination_emails, fp_enableemail, cu_enable_copy_to_user, cv_enable_captcha, cv_enable_captchaintelligent
                 FROM {$table_forms}
                 ORDER BY id ASC"
            );
        }

        $counts = array();
        $crows  = $wpdb->get_results( "SELECT formid, COUNT(id) AS cnt FROM {$table_msgs} GROUP BY formid" );
        if ( is_array( $crows ) ) {
            foreach ( $crows as $cr ) {
                $counts[ intval( $cr->formid ) ] = intval( $cr->cnt );
            }
        }

        $forms = array();
        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $fid     = intval( $row->id );
                $forms[] = array(
                    'id'                 => $fid,
                    'form_name'          => (string) $row->form_name,
                    'shortcode'          => '[' . $this->plugin->shorttag . ' id="' . $fid . '"]',
                    'message_count'      => isset( $counts[ $fid ] ) ? $counts[ $fid ] : 0,
                    'from_email'         => (string) $row->fp_from_email,
                    'destination_emails' => (string) $row->fp_destination_emails,
                    'email_enabled'      => ( (string) $row->fp_enableemail !== 'false' ),
                    'copy_to_user'       => ( (string) $row->cu_enable_copy_to_user === 'true' ),
                    'visual_captcha'     => ( (string) $row->cv_enable_captcha === 'true' ),
                    'invisible_antispam' => ( (string) $row->cv_enable_captchaintelligent !== 'false' ),
                    'edit_url'           => admin_url( 'admin.php?page=cp_contactformtoemail&cal=' . $fid ),
                );
            }
        }

        return array(
            'total' => count( $forms ),
            'forms' => $forms,
        );
    }

    /**
     * Execute: get-form tool.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_get_form( $input = array() ) {
        global $wpdb;

        $form_id     = isset( $input['form_id'] ) ? intval( $input['form_id'] ) : 0;
        $table_forms = $wpdb->prefix . $this->plugin->table_items;
        $table_msgs  = $wpdb->prefix . $this->plugin->table_messages;

        $row = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$table_forms} WHERE id = %d", $form_id )
        );
        if ( ! $row ) {
            return new WP_Error(
                'cfte_form_not_found',
                sprintf( __( 'Contact form #%d was not found.', 'contact-form-to-email' ), $form_id ),
                array( 'status' => 404 )
            );
        }

        $decoded     = json_decode( $this->plugin->cleanJSON( (string) $row->form_structure ) );
        $fields      = array();
        $form_title  = '';
        $form_layout = 'top_aligned';

        if ( is_array( $decoded ) ) {
            if ( isset( $decoded[0] ) && is_array( $decoded[0] ) ) {
                foreach ( $decoded[0] as $f ) {
                    $field_entry = array(
                        'name'     => isset( $f->name ) ? (string) $f->name : '',
                        'title'    => isset( $f->title ) ? wp_strip_all_tags( (string) $f->title ) : '',
                        'ftype'    => isset( $f->ftype ) ? (string) $f->ftype : 'ftext',
                        'required' => ! empty( $f->required ),
                    );
                    if ( ! empty( $f->choices ) && is_array( $f->choices ) ) {
                        $field_entry['choices'] = array_values( array_map( 'strval', $f->choices ) );
                    }
                    $fields[] = $field_entry;
                }
            }
            if ( isset( $decoded[1][0] ) ) {
                $form_title  = isset( $decoded[1][0]->title ) ? (string) $decoded[1][0]->title : '';
                $form_layout = isset( $decoded[1][0]->formlayout ) ? (string) $decoded[1][0]->formlayout : 'top_aligned';
            }
        }

        $msg_count = intval(
            $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM {$table_msgs} WHERE formid = %d", $form_id ) )
        );

        return array(
            'id'             => $form_id,
            'form_name'      => (string) $row->form_name,
            'shortcode'      => '[' . $this->plugin->shorttag . ' id="' . $form_id . '"]',
            'form_title'     => $form_title,
            'form_layout'    => $form_layout,
            'fields'         => $fields,
            'email_settings' => array(
                'enabled'            => ( (string) $row->fp_enableemail !== 'false' ),
                'from_email'         => (string) $row->fp_from_email,
                'from_method'        => (string) $row->fp_emailfrommethod,
                'destination_emails' => (string) $row->fp_destination_emails,
                'subject'            => (string) $row->fp_subject,
                'format'             => ( (string) $row->fp_emailformat === 'html' ) ? 'html' : 'text',
                'include_ip'         => ( (string) $row->fp_inc_additional_info === 'true' ),
                'onsubmit_action'    => (string) $row->onsubmitaction,
                'return_page'        => (string) $row->fp_return_page,
            ),
            'autoreply'      => array(
                'enabled'     => ( (string) $row->cu_enable_copy_to_user === 'true' ),
                'email_field' => (string) $row->cu_user_email_field,
                'subject'     => (string) $row->cu_subject,
                'format'      => ( (string) $row->cu_emailformat === 'html' ) ? 'html' : 'text',
            ),
            'antispam'       => array(
                'invisible_antispam' => ( (string) $row->cv_enable_captchaintelligent !== 'false' ),
                'visual_captcha'     => ( (string) $row->cv_enable_captcha === 'true' ),
            ),
            'message_count'  => $msg_count,
            'edit_url'       => admin_url( 'admin.php?page=cp_contactformtoemail&cal=' . $form_id ),
        );
    }

    /**
     * Execute: list-messages tool.
     *
     * @param array $input Validated input arguments.
     * @return array
     */
    public function execute_list_messages( $input = array() ) {
        global $wpdb;

        $input      = is_array( $input ) ? $input : array();
        $form_id    = isset( $input['form_id'] ) ? intval( $input['form_id'] ) : 0;
        $search     = isset( $input['search'] ) ? trim( sanitize_text_field( (string) $input['search'] ) ) : '';
        $date_from  = isset( $input['date_from'] ) ? sanitize_text_field( (string) $input['date_from'] ) : '';
        $date_to    = isset( $input['date_to'] ) ? sanitize_text_field( (string) $input['date_to'] ) : '';
        $limit      = isset( $input['limit'] ) ? max( 1, min( 100, intval( $input['limit'] ) ) ) : 20;
        $offset     = isset( $input['offset'] ) ? max( 0, intval( $input['offset'] ) ) : 0;
        $table_msgs = $wpdb->prefix . $this->plugin->table_messages;

        $where  = array( '1=1' );
        $params = array();

        if ( $form_id > 0 ) {
            $where[]  = 'formid = %d';
            $params[] = $form_id;
        }
        if ( $search !== '' ) {
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $where[]  = '(data LIKE %s OR posted_data LIKE %s OR notifyto LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
            $where[]  = '`time` >= %s';
            $params[] = $date_from . ' 00:00:00';
        }
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
            $where[]  = '`time` <= %s';
            $params[] = $date_to . ' 23:59:59';
        }

        $where_sql = implode( ' AND ', $where );

        $count_sql = "SELECT COUNT(id) FROM {$table_msgs} WHERE {$where_sql}";
        $total     = ! empty( $params )
            ? intval( $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) )
            : intval( $wpdb->get_var( $count_sql ) );

        $query_params = array_merge( $params, array( $limit, $offset ) );
        $rows         = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, formid, `time`, ipaddr, notifyto, data, posted_data
                 FROM {$table_msgs}
                 WHERE {$where_sql}
                 ORDER BY `time` DESC, id DESC
                 LIMIT %d OFFSET %d",
                $query_params
            )
        );

        $messages = array();
        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $posted = ! empty( $row->posted_data )
                    ? @unserialize( $row->posted_data, array( 'allowed_classes' => false ) )
                    : array();
                if ( ! is_array( $posted ) ) {
                    $posted = array();
                }

                $messages[] = array(
                    'id'          => intval( $row->id ),
                    'form_id'     => intval( $row->formid ),
                    'time'        => (string) $row->time,
                    'email'       => (string) $row->notifyto,
                    'ip_address'  => (string) $row->ipaddr,
                    'data_text'   => (string) $row->data,
                    'posted_data' => $posted,
                );
            }
        }

        return array(
            'total'    => $total,
            'limit'    => $limit,
            'offset'   => $offset,
            'messages' => $messages,
        );
    }

    /**
     * Execute: get-stats tool.
     *
     * @param array $input Validated input arguments.
     * @return array
     */
    public function execute_get_stats( $input = array() ) {
        global $wpdb;

        $input      = is_array( $input ) ? $input : array();
        $form_id    = isset( $input['form_id'] ) ? intval( $input['form_id'] ) : 0;
        $days       = isset( $input['days'] ) ? max( 1, min( 365, intval( $input['days'] ) ) ) : 30;
        $date_from  = isset( $input['date_from'] ) ? sanitize_text_field( (string) $input['date_from'] ) : '';
        $date_to    = isset( $input['date_to'] ) ? sanitize_text_field( (string) $input['date_to'] ) : '';
        $field_name = isset( $input['field_name'] ) ? sanitize_key( (string) $input['field_name'] ) : '';

        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
            $date_to = gmdate( 'Y-m-d', current_time( 'timestamp' ) );
        }
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
            $date_from = gmdate( 'Y-m-d', current_time( 'timestamp' ) - ( ( $days - 1 ) * DAY_IN_SECONDS ) );
        }

        $table_msgs = $wpdb->prefix . $this->plugin->table_messages;
        $where      = array( "`time` >= %s", "`time` <= %s" );
        $params     = array( $date_from . ' 00:00:00', $date_to . ' 23:59:59' );

        if ( $form_id > 0 ) {
            $where[]  = 'formid = %d';
            $params[] = $form_id;
        }
        $where_sql = implode( ' AND ', $where );

        $select_cols = $field_name !== '' ? '`time`, posted_data' : '`time`';
        $rows        = $wpdb->get_results(
            $wpdb->prepare( "SELECT {$select_cols} FROM {$table_msgs} WHERE {$where_sql} ORDER BY `time` ASC", $params )
        );

        $by_day  = array();
        $by_hour = array();
        for ( $h = 0; $h < 24; $h++ ) {
            $by_hour[ sprintf( '%02d', $h ) ] = 0;
        }
        $field_dist = array();

        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $t = (string) $row->time;
                if ( strlen( $t ) >= 13 ) {
                    $day_key  = substr( $t, 0, 10 );
                    $hour_key = substr( $t, 11, 2 );
                    $by_day[ $day_key ] = isset( $by_day[ $day_key ] ) ? ( $by_day[ $day_key ] + 1 ) : 1;
                    if ( isset( $by_hour[ $hour_key ] ) ) {
                        $by_hour[ $hour_key ]++;
                    }
                }

                if ( $field_name !== '' && ! empty( $row->posted_data ) ) {
                    $posted = @unserialize( $row->posted_data, array( 'allowed_classes' => false ) );
                    if ( is_array( $posted ) && isset( $posted[ $field_name ] ) ) {
                        $vals = is_array( $posted[ $field_name ] ) ? $posted[ $field_name ] : array( $posted[ $field_name ] );
                        foreach ( $vals as $v ) {
                            $v_str = trim( (string) $v );
                            if ( $v_str !== '' ) {
                                $field_dist[ $v_str ] = isset( $field_dist[ $v_str ] ) ? ( $field_dist[ $v_str ] + 1 ) : 1;
                            }
                        }
                    }
                }
            }
        }

        if ( ! empty( $field_dist ) ) {
            arsort( $field_dist );
            $field_dist = array_slice( $field_dist, 0, 50, true );
        }

        return array(
            'form_id'            => $form_id,
            'date_from'          => $date_from,
            'date_to'            => $date_to,
            'total_submissions'  => is_array( $rows ) ? count( $rows ) : 0,
            'by_day'             => $by_day,
            'by_hour'            => $by_hour,
            'field_distribution' => $field_dist,
        );
    }

    /**
     * Execute: get-privacy-settings tool.
     *
     * @return array
     */
    public function execute_get_privacy_settings() {
        $privacy = class_exists( 'CP_ContactFormToEmail_Privacy' )
            ? CP_ContactFormToEmail_Privacy::get_settings()
            : array(
                'retention_days'     => 0,
                'eraser_mode'        => 'delete',
                'anonymize_ip'       => false,
                'store_referrer'     => true,
                'disable_db_storage' => false,
            );

        $next_ts = class_exists( 'CP_ContactFormToEmail_Privacy' )
            ? wp_next_scheduled( CP_ContactFormToEmail_Privacy::CRON_HOOK )
            : false;

        return array(
            'retention_days'       => intval( $privacy['retention_days'] ),
            'eraser_mode'          => (string) $privacy['eraser_mode'],
            'anonymize_ip'         => ! empty( $privacy['anonymize_ip'] ),
            'store_referrer'       => ! empty( $privacy['store_referrer'] ),
            'disable_db_storage'   => ! empty( $privacy['disable_db_storage'] ),
            'next_scheduled_clean' => $next_ts ? get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $next_ts ), 'Y-m-d H:i:s' ) : '',
            'last_cleanup_time'    => (string) get_option( 'cfte_privacy_last_cleanup', '' ),
            'last_cleanup_count'   => intval( get_option( 'cfte_privacy_last_cleanup_count', 0 ) ),
        );
    }

    /**
     * Execute: diagnose-email tool.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_diagnose_email( $input = array() ) {
        global $wpdb;

        $input           = is_array( $input ) ? $input : array();
        $form_id         = isset( $input['form_id'] ) ? intval( $input['form_id'] ) : 0;
        $from_email      = isset( $input['from_email'] ) ? sanitize_email( (string) $input['from_email'] ) : '';
        $to_email        = isset( $input['to_email'] ) ? sanitize_email( (string) $input['to_email'] ) : '';
        $send_test_email = ! empty( $input['send_test_email'] );

        if ( $form_id > 0 && ( $from_email === '' || ( $send_test_email && $to_email === '' ) ) ) {
            $table_forms = $wpdb->prefix . $this->plugin->table_items;
            $form_row    = $wpdb->get_row(
                $wpdb->prepare( "SELECT fp_from_email, fp_destination_emails FROM {$table_forms} WHERE id = %d", $form_id )
            );
            if ( ! $form_row ) {
                return new WP_Error(
                    'cfte_form_not_found',
                    sprintf( __( 'Contact form #%d was not found.', 'contact-form-to-email' ), $form_id ),
                    array( 'status' => 404 )
                );
            }
            if ( $from_email === '' ) {
                $from_email = sanitize_email( trim( (string) $form_row->fp_from_email ) );
            }
            if ( $send_test_email && $to_email === '' ) {
                $parts = explode( ',', (string) $form_row->fp_destination_emails );
                $to_email = sanitize_email( trim( (string) $parts[0] ) );
            }
        }

        if ( $from_email === '' ) {
            $from_email = $this->plugin->get_default_from_email();
        }
        if ( $send_test_email && ! is_email( $to_email ) ) {
            $to_email = $this->plugin->get_default_destination_email();
        }

        $test_target = ( $send_test_email && is_email( $to_email ) ) ? $to_email : null;
        $checks      = $this->plugin->diagnose_email_health( $from_email, $test_target );

        if ( $test_target !== null ) {
            update_option( 'cfte_onboarding_email_tested', '1' );
        }

        return array(
            'from_email' => $from_email,
            'test_sent'  => ( $test_target !== null ),
            'checks'     => $checks,
        );
    }

    /**
     * Execute: create-form tool.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_create_form( $input = array() ) {
        global $wpdb;

        $form_name = isset( $input['form_name'] ) ? trim( sanitize_text_field( (string) $input['form_name'] ) ) : '';
        if ( $form_name === '' ) {
            return new WP_Error( 'cfte_invalid_form_name', __( 'Form name cannot be empty.', 'contact-form-to-email' ), array( 'status' => 400 ) );
        }

        $this->plugin->ensure_form_table_columns();
        $data = $this->plugin->get_default_form_data( $form_name, false );

        if ( ! empty( $input['destination_emails'] ) ) {
            $clean_dest = array();
            foreach ( explode( ',', (string) $input['destination_emails'] ) as $candidate ) {
                $c = sanitize_email( trim( $candidate ) );
                if ( is_email( $c ) ) {
                    $clean_dest[] = $c;
                }
            }
            if ( ! empty( $clean_dest ) ) {
                $data['fp_destination_emails'] = implode( ', ', $clean_dest );
            }
        }

        if ( ! empty( $input['from_email'] ) ) {
            $clean_from = sanitize_email( trim( (string) $input['from_email'] ) );
            if ( is_email( $clean_from ) ) {
                $data['fp_from_email'] = $clean_from;
            }
        }

        if ( ! empty( $input['subject'] ) ) {
            $data['fp_subject'] = sanitize_text_field( (string) $input['subject'] );
        }

        if ( ! empty( $input['fields'] ) && is_array( $input['fields'] ) ) {
            $type_map = array(
                'text'       => 'ftext',
                'email'      => 'femail',
                'textarea'   => 'ftextarea',
                'number'     => 'fnumber',
                'phone'      => 'fPhone',
                'date'       => 'fdate',
                'checkbox'   => 'fcheck',
                'radio'      => 'fradio',
                'dropdown'   => 'fdropdown',
                'acceptance' => 'facceptance',
            );

            $built_fields      = array();
            $first_email_field = '';
            $idx               = 0;

            foreach ( $input['fields'] as $fdef ) {
                if ( ! is_array( $fdef ) || empty( $fdef['title'] ) ) {
                    continue;
                }
                $ftype_key = isset( $fdef['type'] ) ? sanitize_key( (string) $fdef['type'] ) : 'text';
                $ftype     = isset( $type_map[ $ftype_key ] ) ? $type_map[ $ftype_key ] : 'ftext';
                $fname     = 'fieldname' . ( $idx + 1 );

                if ( $first_email_field === '' && $ftype === 'femail' ) {
                    $first_email_field = $fname;
                }

                $field_obj = array(
                    'name'       => $fname,
                    'index'      => $idx,
                    'title'      => sanitize_text_field( (string) $fdef['title'] ),
                    'ftype'      => $ftype,
                    'userhelp'   => '',
                    'csslayout'  => '',
                    'required'   => ! empty( $fdef['required'] ),
                    'predefined' => '',
                    'size'       => ( $ftype === 'ftextarea' ) ? 'large' : 'medium',
                );

                if ( in_array( $ftype, array( 'fcheck', 'fradio', 'fdropdown' ), true ) ) {
                    $choices = ( ! empty( $fdef['choices'] ) && is_array( $fdef['choices'] ) )
                        ? array_values( array_map( 'sanitize_text_field', $fdef['choices'] ) )
                        : array( __( 'Option 1', 'contact-form-to-email' ), __( 'Option 2', 'contact-form-to-email' ) );
                    $field_obj['choices']    = $choices;
                    $field_obj['choicesVal'] = $choices;
                } elseif ( $ftype === 'fPhone' ) {
                    $field_obj['dformat'] = '### ### ####';
                } elseif ( $ftype === 'fdate' ) {
                    $field_obj['dformat'] = 'mm/dd/yyyy';
                }

                $built_fields[] = $field_obj;
                $idx++;
            }

            if ( ! empty( $built_fields ) ) {
                $structure = array(
                    $built_fields,
                    array(
                        array(
                            'title'       => '',
                            'description' => '',
                            'formlayout'  => 'top_aligned',
                        ),
                    ),
                );
                $data['form_structure'] = wp_json_encode( $structure );
                if ( $first_email_field !== '' ) {
                    $data['cu_user_email_field'] = $first_email_field;
                }
            }
        }

        $inserted = $wpdb->insert( $wpdb->prefix . $this->plugin->table_items, $data );
        if ( ! $inserted || empty( $wpdb->insert_id ) ) {
            return new WP_Error( 'cfte_db_error', __( 'Could not create the contact form in the database.', 'contact-form-to-email' ), array( 'status' => 500 ) );
        }

        $form_id = intval( $wpdb->insert_id );

        return array(
            'form_id'   => $form_id,
            'form_name' => $form_name,
            'shortcode' => '[' . $this->plugin->shorttag . ' id="' . $form_id . '"]',
            'edit_url'  => admin_url( 'admin.php?page=cp_contactformtoemail&cal=' . $form_id ),
        );
    }

    /**
     * Execute: create-form-draft-page tool.
     *
     * Always creates a Draft page so a human administrator reviews before publishing.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_create_form_draft_page( $input = array() ) {
        global $wpdb;

        $form_id    = isset( $input['form_id'] ) ? intval( $input['form_id'] ) : 0;
        $embed_mode = ( isset( $input['embed_mode'] ) && $input['embed_mode'] === 'shortcode' ) ? 'shortcode' : 'block';

        $table_forms = $wpdb->prefix . $this->plugin->table_items;
        $form_row    = $wpdb->get_row(
            $wpdb->prepare( "SELECT id, form_name FROM {$table_forms} WHERE id = %d", $form_id )
        );
        if ( ! $form_row ) {
            return new WP_Error(
                'cfte_form_not_found',
                sprintf( __( 'Contact form #%d was not found.', 'contact-form-to-email' ), $form_id ),
                array( 'status' => 404 )
            );
        }

        $page_title = ! empty( $input['page_title'] )
            ? trim( sanitize_text_field( (string) $input['page_title'] ) )
            : (string) $form_row->form_name;
        if ( $page_title === '' ) {
            $page_title = __( 'Contact Form', 'contact-form-to-email' );
        }

        if ( $embed_mode === 'block' && function_exists( 'register_block_type' ) ) {
            $instance_id = $form_id . wp_rand( 10000, 99999 );
            $content     = '<!-- wp:cfte/form-rendering {"formId":"' . $form_id . '","instanceId":"' . $instance_id . '"} /-->';
        } else {
            $content = '[' . $this->plugin->shorttag . ' id="' . $form_id . '"]';
        }

        $post_id = wp_insert_post(
            array(
                'post_title'   => $page_title,
                'post_type'    => 'page',
                'post_content' => $content,
                'post_status'  => 'draft',
            ),
            true
        );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        update_option( 'cfte_onboarding_published', '1' );

        return array(
            'post_id'     => intval( $post_id ),
            'post_status' => 'draft',
            'edit_url'    => (string) get_edit_post_link( $post_id, 'raw' ),
            'preview_url' => function_exists( 'get_preview_post_link' ) ? (string) get_preview_post_link( $post_id ) : (string) get_permalink( $post_id ),
        );
    }

    /**
     * Execute: reply-to-message tool.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_reply_to_message( $input = array() ) {
        global $wpdb;

        $message_id = isset( $input['message_id'] ) ? intval( $input['message_id'] ) : 0;
        $subject    = isset( $input['subject'] ) ? sanitize_text_field( (string) $input['subject'] ) : '';
        $reply_body = isset( $input['reply_body'] ) ? sanitize_textarea_field( (string) $input['reply_body'] ) : '';
        $to_email   = isset( $input['to_email'] ) ? sanitize_email( (string) $input['to_email'] ) : '';

        $table_msgs = $wpdb->prefix . $this->plugin->table_messages;
        $msg_row    = $wpdb->get_row(
            $wpdb->prepare( "SELECT id, formid, notifyto FROM {$table_msgs} WHERE id = %d", $message_id )
        );
        if ( ! $msg_row ) {
            return new WP_Error(
                'cfte_message_not_found',
                sprintf( __( 'Submission #%d was not found.', 'contact-form-to-email' ), $message_id ),
                array( 'status' => 404 )
            );
        }

        if ( $to_email === '' ) {
            $to_email = sanitize_email( (string) $msg_row->notifyto );
        }

        $result = $this->plugin->send_message_reply( $message_id, $to_email, $subject, $reply_body );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return array(
            'sent'       => true,
            'message_id' => $message_id,
            'to_email'   => $to_email,
            'logged_at'  => current_time( 'Y-m-d H:i' ),
        );
    }

    /**
     * Execute: delete-message tool.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_delete_message( $input = array() ) {
        global $wpdb;

        $message_id = isset( $input['message_id'] ) ? intval( $input['message_id'] ) : 0;
        $table_msgs = $wpdb->prefix . $this->plugin->table_messages;

        $exists = $wpdb->get_var(
            $wpdb->prepare( "SELECT id FROM {$table_msgs} WHERE id = %d", $message_id )
        );
        if ( ! $exists ) {
            return new WP_Error(
                'cfte_message_not_found',
                sprintf( __( 'Submission #%d was not found.', 'contact-form-to-email' ), $message_id ),
                array( 'status' => 404 )
            );
        }

        $deleted = $wpdb->delete( $table_msgs, array( 'id' => $message_id ), array( '%d' ) );
        if ( $deleted === false ) {
            return new WP_Error( 'cfte_db_error', __( 'Could not delete the submission from the database.', 'contact-form-to-email' ), array( 'status' => 500 ) );
        }

        return array(
            'deleted'    => true,
            'message_id' => $message_id,
        );
    }

    /**
     * Execute: run-retention-cleanup tool.
     *
     * @param array $input Validated input arguments.
     * @return array|WP_Error
     */
    public function execute_run_retention_cleanup( $input = array() ) {
        global $wpdb;

        if ( ! class_exists( 'CP_ContactFormToEmail_Privacy' ) ) {
            return new WP_Error( 'cfte_privacy_unavailable', __( 'Privacy cleanup module is not available.', 'contact-form-to-email' ), array( 'status' => 500 ) );
        }

        $input         = is_array( $input ) ? $input : array();
        $days_override = isset( $input['days'] ) ? intval( $input['days'] ) : null;
        $privacy       = CP_ContactFormToEmail_Privacy::get_settings();
        $effective     = ( $days_override !== null ) ? $days_override : intval( $privacy['retention_days'] );

        if ( $effective <= 0 ) {
            return new WP_Error(
                'cfte_retention_not_set',
                __( 'Automatic retention is currently set to keep forever. Specify a positive "days" parameter or configure a retention period first.', 'contact-form-to-email' ),
                array( 'status' => 400 )
            );
        }

        $deleted = CP_ContactFormToEmail_Privacy::purge_expired_messages(
            $wpdb->prefix . $this->plugin->table_messages,
            $effective
        );

        return array(
            'deleted_count'  => intval( $deleted ),
            'retention_days' => $effective,
            'executed_at'    => current_time( 'mysql' ),
        );
    }
}
