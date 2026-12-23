<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'CP_CFEMAIL_AUTH_INCLUDE' ) ) {
    echo 'Direct access not allowed.';
    exit;
}

/**
 * WordPress 7.0+ Core AI Client Engine, Model Fallback Chain & Diagnostics for Contact Form Email.
 *
 * Uses WordPress core's wp_ai_client_prompt() and Settings > Connectors (no custom BYOK key storage).
 * Gracefully preserves the legacy keyless admin reply assistant (text.pollinations.ai) on WP < 7.0
 * and allows administrators on WP 7.0+ to opt into configured WordPress AI Connectors with
 * multi-slot model fallback and cooldown protection.
 */
class CP_ContactFormToEmail_AI_Engine {

    /**
     * WordPress option name storing global AI engine and fallback chain settings.
     */
    const OPTION_NAME = 'cfte_ai_engine_settings';

    /**
     * Transient key prefix for per-slot temporary cooldowns after availability errors.
     */
    const COOLDOWN_PREFIX = 'cfte_ai_cd_';

    /**
     * Transient key storing rolling 24-hour failover telemetry events.
     */
    const FAILOVER_LOG_TRANSIENT = 'cfte_ai_failover_log';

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
    }

    /**
     * Return default AI engine settings.
     *
     * @return array
     */
    public static function get_default_settings() {
        return array(
            'reply_engine'        => 'pollinations', // 'wp_ai' | 'pollinations'
            'primary_provider'    => '',
            'primary_model'       => '',
            'fallback1_provider'  => '',
            'fallback1_model'     => '',
            'fallback2_provider'  => '',
            'fallback2_model'     => '',
            'allow_auto_fallback' => true,
            'cooldown_seconds'    => 180,
        );
    }

    /**
     * Load sanitized AI engine settings merged with defaults.
     *
     * @return array
     */
    public static function get_settings() {
        $defaults = self::get_default_settings();
        $saved    = get_option( self::OPTION_NAME, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }

        $settings = wp_parse_args( $saved, $defaults );

        if ( ! in_array( $settings['reply_engine'], array( 'wp_ai', 'pollinations' ), true ) ) {
            $settings['reply_engine'] = 'pollinations';
        }

        $settings['primary_provider']   = self::sanitize_provider_id( $settings['primary_provider'] );
        $settings['primary_model']      = self::sanitize_model_id( $settings['primary_model'] );
        $settings['fallback1_provider'] = self::sanitize_provider_id( $settings['fallback1_provider'] );
        $settings['fallback1_model']    = self::sanitize_model_id( $settings['fallback1_model'] );
        $settings['fallback2_provider'] = self::sanitize_provider_id( $settings['fallback2_provider'] );
        $settings['fallback2_model']    = self::sanitize_model_id( $settings['fallback2_model'] );

        $settings['allow_auto_fallback'] = ! empty( $settings['allow_auto_fallback'] );

        $cooldown = intval( $settings['cooldown_seconds'] );
        if ( $cooldown < 60 ) {
            $cooldown = 60;
        } elseif ( $cooldown > 1800 ) {
            $cooldown = 1800;
        }
        $settings['cooldown_seconds'] = $cooldown;

        return $settings;
    }

    /**
     * Save global AI engine and fallback chain settings from POST data.
     *
     * @param array $post_data Raw $_POST array.
     * @return array Saved settings.
     */
    public static function save_settings( $post_data ) {
        $reply_engine = isset( $post_data['cfte_ai_reply_engine'] )
            ? sanitize_key( wp_unslash( $post_data['cfte_ai_reply_engine'] ) )
            : 'pollinations';
        if ( ! in_array( $reply_engine, array( 'wp_ai', 'pollinations' ), true ) ) {
            $reply_engine = 'pollinations';
        }

        $cooldown_minutes = isset( $post_data['cfte_ai_cooldown_minutes'] )
            ? intval( $post_data['cfte_ai_cooldown_minutes'] )
            : 3;
        $cooldown_seconds = max( 60, min( 1800, $cooldown_minutes * 60 ) );

        $new_settings = array(
            'reply_engine'        => $reply_engine,
            'primary_provider'    => isset( $post_data['cfte_ai_primary_provider'] ) ? self::sanitize_provider_id( wp_unslash( $post_data['cfte_ai_primary_provider'] ) ) : '',
            'primary_model'       => isset( $post_data['cfte_ai_primary_model'] ) ? self::sanitize_model_id( wp_unslash( $post_data['cfte_ai_primary_model'] ) ) : '',
            'fallback1_provider'  => isset( $post_data['cfte_ai_fallback1_provider'] ) ? self::sanitize_provider_id( wp_unslash( $post_data['cfte_ai_fallback1_provider'] ) ) : '',
            'fallback1_model'     => isset( $post_data['cfte_ai_fallback1_model'] ) ? self::sanitize_model_id( wp_unslash( $post_data['cfte_ai_fallback1_model'] ) ) : '',
            'fallback2_provider'  => isset( $post_data['cfte_ai_fallback2_provider'] ) ? self::sanitize_provider_id( wp_unslash( $post_data['cfte_ai_fallback2_provider'] ) ) : '',
            'fallback2_model'     => isset( $post_data['cfte_ai_fallback2_model'] ) ? self::sanitize_model_id( wp_unslash( $post_data['cfte_ai_fallback2_model'] ) ) : '',
            'allow_auto_fallback' => ! empty( $post_data['cfte_ai_allow_auto_fallback'] ) && $post_data['cfte_ai_allow_auto_fallback'] !== '0',
            'cooldown_seconds'    => $cooldown_seconds,
        );

        update_option( self::OPTION_NAME, $new_settings );

        return self::get_settings();
    }

    /**
     * Update only the preferred Admin Reply AI engine ('wp_ai' or 'pollinations').
     *
     * @param string $engine Engine identifier.
     * @return string Persisted engine identifier.
     */
    public static function set_reply_engine( $engine ) {
        $engine = sanitize_key( (string) $engine );
        if ( ! in_array( $engine, array( 'wp_ai', 'pollinations' ), true ) ) {
            $engine = 'pollinations';
        }
        $settings                 = self::get_settings();
        $settings['reply_engine'] = $engine;
        update_option( self::OPTION_NAME, $settings );
        return $engine;
    }

    /**
     * Sanitize a WordPress AI Client provider identifier.
     *
     * @param mixed $provider Raw provider ID.
     * @return string
     */
    public static function sanitize_provider_id( $provider ) {
        if ( ! is_string( $provider ) ) {
            return '';
        }
        return sanitize_key( trim( $provider ) );
    }

    /**
     * Sanitize a model identifier (allowing slashes, colons, dots, dashes, underscores).
     *
     * @param mixed $model Raw model slug.
     * @return string
     */
    public static function sanitize_model_id( $model ) {
        if ( ! is_string( $model ) ) {
            return '';
        }
        $clean = preg_replace( '/[^a-zA-Z0-9._:\/\-]/', '', trim( $model ) );
        return substr( (string) $clean, 0, 120 );
    }

    /**
     * Check whether WordPress 7.0+ Core AI Client is available.
     *
     * @return bool
     */
    public static function is_wp_ai_available() {
        return function_exists( 'wp_ai_client_prompt' );
    }

    /**
     * Check whether text generation is supported for an optional provider/model pair.
     *
     * Note: Must only be called after WordPress init priority 20 when connector auth is wired.
     *
     * @param string $provider Optional provider ID.
     * @param string $model    Optional model preference slug.
     * @return bool
     */
    public static function is_text_generation_supported( $provider = '', $model = '' ) {
        if ( ! self::is_wp_ai_available() ) {
            return false;
        }

        if ( function_exists( 'wp_supports_ai' ) && ! wp_supports_ai() ) {
            return false;
        }

        try {
            // Note: WP_AI_Client_Prompt_Builder proxies snake_case methods via magic __call(),
            // so method_exists() would always return false on these fluent methods.
            $builder = wp_ai_client_prompt( 'ping' );
            if ( ! is_object( $builder ) ) {
                return false;
            }
            if ( $provider !== '' ) {
                $builder = $builder->using_provider( $provider );
            }
            if ( $model !== '' ) {
                $builder = $builder->using_model_preference( $model );
            }
            return (bool) $builder->is_supported_for_text_generation();
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    /**
     * Inspect the WordPress AI Client provider registry safely.
     *
     * @return array List of provider descriptors: id, name, configured, text_supported.
     */
    public static function get_registered_providers() {
        $providers = array();

        if ( ! self::is_wp_ai_available() ) {
            return $providers;
        }

        if ( ! class_exists( '\\WordPress\\AiClient\\AiClient' ) ) {
            return $providers;
        }

        try {
            if ( ! method_exists( '\\WordPress\\AiClient\\AiClient', 'defaultRegistry' ) ) {
                return $providers;
            }
            $registry = \WordPress\AiClient\AiClient::defaultRegistry();
            if ( ! is_object( $registry ) || ! method_exists( $registry, 'getRegisteredProviderIds' ) ) {
                return $providers;
            }

            $ids = $registry->getRegisteredProviderIds();
            if ( ! is_array( $ids ) ) {
                return $providers;
            }

            foreach ( $ids as $provider_id ) {
                $provider_id = self::sanitize_provider_id( (string) $provider_id );
                if ( $provider_id === '' ) {
                    continue;
                }

                $configured = false;
                if ( method_exists( $registry, 'isProviderConfigured' ) ) {
                    try {
                        $configured = (bool) $registry->isProviderConfigured( $provider_id );
                    } catch ( \Throwable $e ) {
                        $configured = false;
                    }
                }

                $name = ucwords( str_replace( array( '_', '-' ), ' ', $provider_id ) );
                if ( method_exists( $registry, 'getProviderMetadata' ) ) {
                    try {
                        $meta = $registry->getProviderMetadata( $provider_id );
                        if ( is_object( $meta ) && method_exists( $meta, 'getName' ) && $meta->getName() ) {
                            $name = (string) $meta->getName();
                        }
                    } catch ( \Throwable $e ) {
                        // Keep friendly fallback label.
                    }
                }

                $text_supported = $configured ? self::is_text_generation_supported( $provider_id ) : false;

                $providers[] = array(
                    'id'             => $provider_id,
                    'name'           => $name,
                    'configured'     => $configured,
                    'text_supported' => $text_supported,
                );
            }
        } catch ( \Throwable $e ) {
            return $providers;
        }

        return $providers;
    }

    /**
     * Return a comprehensive status snapshot for admin UIs and diagnostics.
     *
     * @return array
     */
    public static function get_environment_status() {
        $wp_ai_available = self::is_wp_ai_available();
        $providers       = self::get_registered_providers();
        $configured_ids  = array();
        $configured_names = array();

        foreach ( $providers as $prov ) {
            if ( ! empty( $prov['configured'] ) ) {
                $configured_ids[]   = $prov['id'];
                $configured_names[] = $prov['name'];
            }
        }

        $wp_supports_ai_disabled = ( $wp_ai_available && function_exists( 'wp_supports_ai' ) && ! wp_supports_ai() );
        $text_supported          = ( $wp_ai_available && ! $wp_supports_ai_disabled ) ? self::is_text_generation_supported() : false;
        $prevent_prompt_active   = false;

        if ( $wp_ai_available && ! $wp_supports_ai_disabled && ! $text_supported && ! empty( $configured_ids ) ) {
            try {
                $probe_builder         = wp_ai_client_prompt( 'ping' );
                $prevent_prompt_active = (bool) apply_filters( 'wp_ai_client_prevent_prompt', false, $probe_builder );
            } catch ( \Throwable $e ) {
                $prevent_prompt_active = false;
            }
        }

        $failover_log = self::get_recent_failovers();

        return array(
            'wp_ai_available'          => $wp_ai_available,
            'wp_supports_ai_disabled'  => $wp_supports_ai_disabled,
            'text_supported'           => $text_supported,
            'has_configured_connector' => ( ! empty( $configured_ids ) || $text_supported ),
            'configured_count'         => count( $configured_ids ),
            'configured_names'         => $configured_names,
            'providers'                => $providers,
            'prevent_prompt_active'    => $prevent_prompt_active,
            'connectors_url'           => admin_url( 'options-connectors.php' ),
            'recent_failovers'         => $failover_log,
            'recent_failover_count'    => count( $failover_log ),
            'active_cooldowns'         => self::get_active_cooldowns(),
        );
    }

    /**
     * Return ordered fast/reliable default model IDs per provider.
     *
     * Avoids deprecated provider auto-defaults (e.g., Google's retired gemini-4-argon)
     * while preferring fast, low-error models first with automatic failover for brand-new API projects.
     *
     * @param string $provider_id Optional provider ID. If empty, returns full map.
     * @return array
     */
    public static function get_provider_default_models( $provider_id = '' ) {
        $defaults = array(
            'google'    => array(
                'gemini-3.5-flash-lite',
                'gemini-helium',
                'gemini-4-carbon',
                'gemini-4-neon',
            ),
            'openai'    => array(
                'gpt-6-luna',
                'gpt-6.1-terra',
                'gpt-5.4-mini',
            ),
            'anthropic' => array(
                'claude-haiku-4-5',
                'claude-sonnet-4-6',
            ),
        );

        /**
         * Filter default fast/fallback model preferences per AI provider.
         *
         * @param array $defaults Associative array of provider_id => ordered model slugs.
         */
        $defaults = apply_filters( 'cfte_ai_provider_default_models', $defaults );
        if ( ! is_array( $defaults ) ) {
            $defaults = array();
        }

        if ( $provider_id !== '' ) {
            $key = self::sanitize_provider_id( $provider_id );
            return ( isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) ) ? array_values( $defaults[ $key ] ) : array();
        }

        return $defaults;
    }

    /**
     * Return a flattened cross-provider preference list for safe Auto fallback slots.
     *
     * @param array $exclude_models Optional model IDs already tried in earlier slots.
     * @return array
     */
    public static function get_safe_auto_preferences( $exclude_models = array() ) {
        $prefs = array();
        foreach ( self::get_provider_default_models() as $models ) {
            if ( ! is_array( $models ) ) {
                continue;
            }
            foreach ( $models as $m ) {
                $m = self::sanitize_model_id( $m );
                if ( $m !== '' && ! in_array( $m, $exclude_models, true ) && ! in_array( $m, $prefs, true ) ) {
                    $prefs[] = $m;
                }
            }
        }
        return $prefs;
    }

    /**
     * Build the ordered, deduplicated list of execution slots from current settings.
     *
     * When all manual slots are left blank, builds a provider-aware Smart Default chain
     * (e.g., for Google: gemini-3.5-flash-lite -> gemini-helium -> gemini-4-carbon)
     * so sites do not fail on retired connector defaults like gemini-4-argon.
     *
     * @param array|null $settings Optional settings override.
     * @return array
     */
    public static function get_configured_slots( $settings = null ) {
        if ( ! is_array( $settings ) ) {
            $settings = self::get_settings();
        }

        $has_manual_config = (
            $settings['primary_provider'] !== '' ||
            $settings['primary_model'] !== '' ||
            $settings['fallback1_provider'] !== '' ||
            $settings['fallback1_model'] !== '' ||
            $settings['fallback2_provider'] !== '' ||
            $settings['fallback2_model'] !== ''
        );

        $slots       = array();
        $seen        = array();
        $used_models = array();

        if ( ! $has_manual_config ) {
            $configured_providers = array();
            foreach ( self::get_registered_providers() as $prov ) {
                if ( ! empty( $prov['configured'] ) ) {
                    $configured_providers[] = $prov['id'];
                }
            }

            $smart_candidates = array();
            if ( count( $configured_providers ) === 1 ) {
                $pid = $configured_providers[0];
                foreach ( array_slice( self::get_provider_default_models( $pid ), 0, 3 ) as $m ) {
                    $smart_candidates[] = array( 'provider' => $pid, 'model' => $m );
                }
            } elseif ( count( $configured_providers ) > 1 ) {
                // Primary + Fallback #1 from first configured provider, Fallback #2 from second provider for cross-provider resilience.
                $first_pid  = $configured_providers[0];
                $second_pid = $configured_providers[1];
                foreach ( array_slice( self::get_provider_default_models( $first_pid ), 0, 2 ) as $m ) {
                    $smart_candidates[] = array( 'provider' => $first_pid, 'model' => $m );
                }
                $second_models = self::get_provider_default_models( $second_pid );
                if ( ! empty( $second_models ) ) {
                    $smart_candidates[] = array( 'provider' => $second_pid, 'model' => $second_models[0] );
                }
            }

            $slot_meta = array(
                array( 'slot_key' => 'primary',   'label' => __( 'Primary (Smart Default)', 'contact-form-to-email' ) ),
                array( 'slot_key' => 'fallback1', 'label' => __( 'Fallback #1 (Smart Default)', 'contact-form-to-email' ) ),
                array( 'slot_key' => 'fallback2', 'label' => __( 'Fallback #2 (Smart Default)', 'contact-form-to-email' ) ),
            );

            foreach ( $smart_candidates as $idx => $cand ) {
                if ( ! isset( $slot_meta[ $idx ] ) ) {
                    break;
                }
                $sig = $cand['provider'] . '|' . $cand['model'];
                if ( isset( $seen[ $sig ] ) ) {
                    continue;
                }
                $seen[ $sig ]  = true;
                $used_models[] = $cand['model'];
                $slots[]       = array(
                    'slot_key' => $slot_meta[ $idx ]['slot_key'],
                    'label'    => $slot_meta[ $idx ]['label'],
                    'provider' => $cand['provider'],
                    'model'    => $cand['model'],
                    'is_auto'  => false,
                );
            }
        } else {
            $raw_slots = array(
                array(
                    'slot_key' => 'primary',
                    'label'    => __( 'Primary', 'contact-form-to-email' ),
                    'provider' => $settings['primary_provider'],
                    'model'    => $settings['primary_model'],
                    'is_auto'  => false,
                ),
                array(
                    'slot_key' => 'fallback1',
                    'label'    => __( 'Fallback #1', 'contact-form-to-email' ),
                    'provider' => $settings['fallback1_provider'],
                    'model'    => $settings['fallback1_model'],
                    'is_auto'  => false,
                ),
                array(
                    'slot_key' => 'fallback2',
                    'label'    => __( 'Fallback #2', 'contact-form-to-email' ),
                    'provider' => $settings['fallback2_provider'],
                    'model'    => $settings['fallback2_model'],
                    'is_auto'  => false,
                ),
            );

            foreach ( $raw_slots as $slot ) {
                if ( $slot['slot_key'] !== 'primary' && $slot['provider'] === '' && $slot['model'] === '' ) {
                    continue;
                }

                // If provider is chosen with blank model, apply provider smart default preference to avoid retired defaults.
                if ( $slot['provider'] !== '' && $slot['model'] === '' ) {
                    $prov_defaults = self::get_provider_default_models( $slot['provider'] );
                    if ( ! empty( $prov_defaults ) ) {
                        $slot['model_preferences'] = $prov_defaults;
                    }
                } elseif ( $slot['provider'] === '' && $slot['model'] === '' ) {
                    $slot['model_preferences'] = self::get_safe_auto_preferences();
                }

                $sig = $slot['provider'] . '|' . $slot['model'];
                if ( isset( $seen[ $sig ] ) ) {
                    continue;
                }
                $seen[ $sig ] = true;
                if ( $slot['model'] !== '' ) {
                    $used_models[] = $slot['model'];
                }
                $slots[] = $slot;
            }
        }

        if ( ! empty( $settings['allow_auto_fallback'] ) ) {
            $auto_sig = '|';
            if ( ! isset( $seen[ $auto_sig ] ) ) {
                $safe_prefs = self::get_safe_auto_preferences( $used_models );
                $slots[]    = array(
                    'slot_key'          => 'auto',
                    'label'             => __( 'WordPress Auto-Fallback', 'contact-form-to-email' ),
                    'provider'          => '',
                    'model'             => '',
                    'model_preferences' => $safe_prefs,
                    'is_auto'           => true,
                );
            }
        }

        if ( empty( $slots ) ) {
            $slots[] = array(
                'slot_key'          => 'auto',
                'label'             => __( 'WordPress Auto', 'contact-form-to-email' ),
                'provider'          => '',
                'model'             => '',
                'model_preferences' => self::get_safe_auto_preferences(),
                'is_auto'           => true,
            );
        }

        return $slots;
    }

    /**
     * Format a human-readable descriptor for a configured slot.
     *
     * @param array $slot Slot descriptor.
     * @return string
     */
    public static function format_slot_descriptor( $slot ) {
        $provider = isset( $slot['provider'] ) ? (string) $slot['provider'] : '';
        $model    = isset( $slot['model'] ) ? (string) $slot['model'] : '';
        $prefs    = ( isset( $slot['model_preferences'] ) && is_array( $slot['model_preferences'] ) ) ? $slot['model_preferences'] : array();

        if ( $provider === '' && $model === '' ) {
            if ( ! empty( $prefs ) ) {
                return sprintf(
                    /* translators: %s: preferred fallback model slug(s) */
                    __( 'Auto (prefers %s)', 'contact-form-to-email' ),
                    implode( ', ', array_slice( $prefs, 0, 2 ) )
                );
            }
            return __( 'Auto (WordPress Default Connector)', 'contact-form-to-email' );
        }
        if ( $provider !== '' && $model !== '' ) {
            return $provider . ' / ' . $model;
        }
        if ( $provider !== '' ) {
            if ( ! empty( $prefs ) ) {
                return $provider . ' / ' . sprintf(
                    /* translators: %s: preferred default model slug */
                    __( 'Auto (prefers %s)', 'contact-form-to-email' ),
                    $prefs[0]
                );
            }
            return $provider . ' / ' . __( 'Auto model', 'contact-form-to-email' );
        }
        return __( 'Any provider', 'contact-form-to-email' ) . ' / ' . $model;
    }

    /**
     * Compute the transient key for a slot's cooldown state.
     *
     * @param string $provider Provider ID.
     * @param string $model    Model slug.
     * @return string
     */
    private static function get_cooldown_key( $provider, $model ) {
        return self::COOLDOWN_PREFIX . substr( md5( $provider . '|' . $model ), 0, 16 );
    }

    /**
     * Check if a provider/model slot is currently in temporary cooldown.
     *
     * @param string $provider Provider ID.
     * @param string $model    Model slug.
     * @return array|false Cooldown data array or false if healthy.
     */
    public static function get_slot_cooldown( $provider, $model ) {
        $data = get_transient( self::get_cooldown_key( $provider, $model ) );
        return is_array( $data ) ? $data : false;
    }

    /**
     * Put a provider/model slot into temporary cooldown after a transient/rate-limit failure.
     *
     * @param string $provider Provider ID.
     * @param string $model    Model slug.
     * @param string $reason   Short failure message.
     * @param int    $ttl      Cooldown duration in seconds.
     */
    private static function mark_slot_cooldown( $provider, $model, $reason, $ttl ) {
        $ttl = max( 60, min( 1800, intval( $ttl ) ) );
        set_transient(
            self::get_cooldown_key( $provider, $model ),
            array(
                'provider'   => $provider,
                'model'      => $model,
                'reason'     => substr( sanitize_text_field( (string) $reason ), 0, 180 ),
                'expires_at' => time() + $ttl,
                'marked_at'  => current_time( 'mysql' ),
            ),
            $ttl
        );
    }

    /**
     * List active cooldowns across currently configured slots.
     *
     * @return array
     */
    public static function get_active_cooldowns() {
        $active = array();
        foreach ( self::get_configured_slots() as $slot ) {
            $cd = self::get_slot_cooldown( $slot['provider'], $slot['model'] );
            if ( $cd ) {
                $cd['slot_key']   = $slot['slot_key'];
                $cd['slot_label'] = $slot['label'];
                $cd['descriptor'] = self::format_slot_descriptor( $slot );
                $active[]         = $cd;
            }
        }
        return $active;
    }

    /**
     * Clear all active slot cooldown transients and return count cleared.
     *
     * @return int
     */
    public static function clear_all_cooldowns() {
        $cleared = 0;
        foreach ( self::get_configured_slots() as $slot ) {
            $key = self::get_cooldown_key( $slot['provider'], $slot['model'] );
            if ( false !== get_transient( $key ) ) {
                delete_transient( $key );
                $cleared++;
            }
        }
        return $cleared;
    }

    /**
     * Record a failover event into a rolling 24-hour transient log (max 25 entries).
     *
     * @param array $entry Event data.
     */
    private static function record_failover_event( $entry ) {
        $log = get_transient( self::FAILOVER_LOG_TRANSIENT );
        if ( ! is_array( $log ) ) {
            $log = array();
        }

        $cutoff = time() - DAY_IN_SECONDS;
        $log    = array_values(
            array_filter(
                $log,
                function ( $item ) use ( $cutoff ) {
                    return isset( $item['timestamp'] ) && intval( $item['timestamp'] ) >= $cutoff;
                }
            )
        );

        $log[] = array(
            'timestamp'   => time(),
            'time'        => current_time( 'mysql' ),
            'from_slot'   => isset( $entry['from_slot'] ) ? sanitize_text_field( (string) $entry['from_slot'] ) : '',
            'to_slot'     => isset( $entry['to_slot'] ) ? sanitize_text_field( (string) $entry['to_slot'] ) : '',
            'reason'      => isset( $entry['reason'] ) ? substr( sanitize_text_field( (string) $entry['reason'] ), 0, 160 ) : '',
        );

        if ( count( $log ) > 25 ) {
            $log = array_slice( $log, -25 );
        }

        set_transient( self::FAILOVER_LOG_TRANSIENT, $log, DAY_IN_SECONDS );
    }

    /**
     * Retrieve recent 24-hour failover events.
     *
     * @return array
     */
    public static function get_recent_failovers() {
        $log = get_transient( self::FAILOVER_LOG_TRANSIENT );
        if ( ! is_array( $log ) ) {
            return array();
        }
        $cutoff = time() - DAY_IN_SECONDS;
        return array_values(
            array_filter(
                $log,
                function ( $item ) use ( $cutoff ) {
                    return isset( $item['timestamp'] ) && intval( $item['timestamp'] ) >= $cutoff;
                }
            )
        );
    }

    /**
     * Determine whether an error message/code represents a transient availability/rate-limit failure
     * that should trigger temporary slot cooldown.
     *
     * @param string $code    Error code.
     * @param string $message Error message.
     * @return bool
     */
    private static function is_transient_availability_error( $code, $message ) {
        $haystack = strtolower( $code . ' ' . $message );

        // Hard auth / invalid API key errors should not merely cool down a single model name.
        $auth_markers = array( 'unauthorized', 'invalid_api_key', 'invalid api key', 'authentication', 'permission_denied', '401' );
        foreach ( $auth_markers as $marker ) {
            if ( strpos( $haystack, $marker ) !== false ) {
                return false;
            }
        }

        $transient_markers = array(
            '429',
            '500',
            '502',
            '503',
            '504',
            '529',
            'rate limit',
            'rate_limit',
            'too many requests',
            'overloaded',
            'capacity',
            'quota',
            'temporarily unavailable',
            'service unavailable',
            'timed out',
            'timeout',
            'curl error 28',
            '404',
            'not found',
            'model not found',
            'no longer available',
            'not available',
            'deprecated',
            'retired',
            'no models found',
        );

        foreach ( $transient_markers as $marker ) {
            if ( strpos( $haystack, $marker ) !== false ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Execute a single slot against WordPress 7.0+ Core AI Client.
     *
     * @param string $prompt User prompt text.
     * @param array  $slot   Slot descriptor (slot_key, label, provider, model).
     * @param array  $args   Optional parameters (system_instruction, temperature, max_tokens).
     * @return array|WP_Error Structured generation metadata or WP_Error.
     */
    public function execute_slot( $prompt, $slot, $args = array() ) {
        if ( ! self::is_wp_ai_available() ) {
            return new WP_Error(
                'cfte_wp_ai_unavailable',
                __( 'WordPress 7.0+ Core AI Client is not available on this site.', 'contact-form-to-email' )
            );
        }

        $provider = isset( $slot['provider'] ) ? self::sanitize_provider_id( $slot['provider'] ) : '';
        $model    = isset( $slot['model'] ) ? self::sanitize_model_id( $slot['model'] ) : '';
        $start    = microtime( true );

        try {
            // Note: WP_AI_Client_Prompt_Builder proxies snake_case methods via magic __call(),
            // so do not guard fluent calls with method_exists().
            $builder = wp_ai_client_prompt( (string) $prompt );
            if ( ! is_object( $builder ) ) {
                return new WP_Error(
                    'cfte_wp_ai_builder_error',
                    __( 'WordPress AI Client failed to initialize a prompt builder.', 'contact-form-to-email' )
                );
            }

            if ( ! empty( $args['system_instruction'] ) ) {
                $builder = $builder->using_system_instruction( (string) $args['system_instruction'] );
            }
            if ( isset( $args['temperature'] ) && is_numeric( $args['temperature'] ) ) {
                $builder = $builder->using_temperature( floatval( $args['temperature'] ) );
            }
            if ( ! empty( $args['max_tokens'] ) ) {
                $builder = $builder->using_max_tokens( max( 1, intval( $args['max_tokens'] ) ) );
            }
            if ( $provider !== '' ) {
                $builder = $builder->using_provider( $provider );
            }
            if ( $model !== '' ) {
                $builder = $builder->using_model_preference( $model );
            } elseif ( ! empty( $slot['model_preferences'] ) && is_array( $slot['model_preferences'] ) ) {
                $builder = $builder->using_model_preference( ...array_values( $slot['model_preferences'] ) );
            }

            if ( ! $builder->is_supported_for_text_generation() ) {
                return new WP_Error(
                    'cfte_ai_slot_unsupported',
                    sprintf(
                        /* translators: %s: configured provider/model descriptor */
                        __( 'No configured connector currently supports text generation for %s.', 'contact-form-to-email' ),
                        self::format_slot_descriptor( $slot )
                    )
                );
            }

            $result = $builder->generate_text_result();

            $latency_ms = intval( round( ( microtime( true ) - $start ) * 1000 ) );

            if ( is_wp_error( $result ) ) {
                return $result;
            }

            $text          = '';
            $provider_id   = $provider;
            $provider_name = $provider !== '' ? ucwords( str_replace( array( '_', '-' ), ' ', $provider ) ) : __( 'WordPress AI', 'contact-form-to-email' );
            $model_id      = $model;
            $model_name    = $model;
            $token_usage   = array(
                'prompt_tokens'     => 0,
                'completion_tokens' => 0,
                'total_tokens'      => 0,
            );

            if ( is_string( $result ) ) {
                $text = trim( $result );
            } elseif ( is_object( $result ) ) {
                if ( method_exists( $result, 'toText' ) ) {
                    $text = trim( (string) $result->toText() );
                }
                if ( method_exists( $result, 'getProviderMetadata' ) ) {
                    $pmeta = $result->getProviderMetadata();
                    if ( is_object( $pmeta ) ) {
                        if ( method_exists( $pmeta, 'getId' ) && $pmeta->getId() ) {
                            $provider_id = (string) $pmeta->getId();
                        }
                        if ( method_exists( $pmeta, 'getName' ) && $pmeta->getName() ) {
                            $provider_name = (string) $pmeta->getName();
                        }
                    }
                }
                if ( method_exists( $result, 'getModelMetadata' ) ) {
                    $mmeta = $result->getModelMetadata();
                    if ( is_object( $mmeta ) ) {
                        if ( method_exists( $mmeta, 'getId' ) && $mmeta->getId() ) {
                            $model_id = (string) $mmeta->getId();
                        }
                        if ( method_exists( $mmeta, 'getName' ) && $mmeta->getName() ) {
                            $model_name = (string) $mmeta->getName();
                        }
                    }
                }
                if ( method_exists( $result, 'getTokenUsage' ) ) {
                    $usage = $result->getTokenUsage();
                    if ( is_object( $usage ) ) {
                        $prompt_t     = method_exists( $usage, 'getPromptTokens' ) ? intval( $usage->getPromptTokens() ) : 0;
                        $completion_t = method_exists( $usage, 'getCompletionTokens' ) ? intval( $usage->getCompletionTokens() ) : 0;
                        $total_t      = method_exists( $usage, 'getTotalTokens' ) ? intval( $usage->getTotalTokens() ) : 0;
                        // Guard against providers that omit prompt tokens from totalTokens.
                        $token_usage = array(
                            'prompt_tokens'     => $prompt_t,
                            'completion_tokens' => $completion_t,
                            'total_tokens'      => max( $total_t, $prompt_t + $completion_t ),
                        );
                    }
                }
            }

            if ( $text === '' ) {
                return new WP_Error(
                    'cfte_ai_empty_response',
                    __( 'The AI model returned an empty response.', 'contact-form-to-email' )
                );
            }

            return array(
                'text'          => $text,
                'engine'        => 'wp_ai',
                'provider_id'   => $provider_id,
                'provider_name' => $provider_name,
                'model_id'      => $model_id !== '' ? $model_id : $model_name,
                'model_name'    => $model_name !== '' ? $model_name : $model_id,
                'slot_key'      => isset( $slot['slot_key'] ) ? (string) $slot['slot_key'] : 'primary',
                'slot_label'    => isset( $slot['label'] ) ? (string) $slot['label'] : __( 'Primary', 'contact-form-to-email' ),
                'token_usage'   => $token_usage,
                'latency_ms'    => $latency_ms,
            );
        } catch ( \Throwable $e ) {
            return new WP_Error(
                'cfte_ai_exception',
                $e->getMessage()
            );
        }
    }

    /**
     * Generate text using the configured WordPress 7.0+ model fallback chain with cooldown protection.
     *
     * @param string $prompt User prompt.
     * @param array  $args   Optional: system_instruction, temperature, max_tokens, respect_cooldown, slots_override.
     * @return array|WP_Error
     */
    public function generate_text( $prompt, $args = array() ) {
        if ( ! self::is_wp_ai_available() ) {
            return new WP_Error(
                'cfte_wp_ai_unavailable',
                __( 'WordPress 7.0+ Core AI Client is required for this feature.', 'contact-form-to-email' )
            );
        }

        $settings         = self::get_settings();
        $slots            = ! empty( $args['slots_override'] ) && is_array( $args['slots_override'] )
            ? $args['slots_override']
            : self::get_configured_slots( $settings );
        $respect_cooldown = ! isset( $args['respect_cooldown'] ) || (bool) $args['respect_cooldown'];

        $ready_slots    = array();
        $cooldown_slots = array();

        foreach ( $slots as $index => $slot ) {
            $slot['_index'] = $index;
            if ( $respect_cooldown && self::get_slot_cooldown( $slot['provider'], $slot['model'] ) ) {
                $cooldown_slots[] = $slot;
            } else {
                $ready_slots[] = $slot;
            }
        }

        // Try healthy slots first; if all fail or all were in cooldown, still retry cooldown slots as last resort.
        $ordered_slots = array_merge( $ready_slots, $cooldown_slots );
        $attempts      = array();
        $first_failure = null;

        foreach ( $ordered_slots as $slot ) {
            $response = $this->execute_slot( $prompt, $slot, $args );

            if ( ! is_wp_error( $response ) ) {
                $used_fallback = ( intval( $slot['_index'] ) > 0 );
                if ( $used_fallback && $first_failure !== null ) {
                    self::record_failover_event(
                        array(
                            'from_slot' => $first_failure['slot_label'] . ' (' . $first_failure['descriptor'] . ')',
                            'to_slot'   => $response['slot_label'] . ' (' . $response['provider_name'] . ( $response['model_id'] ? ' · ' . $response['model_id'] : '' ) . ')',
                            'reason'    => $first_failure['error'],
                        )
                    );
                }

                $response['used_fallback'] = $used_fallback;
                $response['attempts']      = $attempts;
                return $response;
            }

            $err_code = (string) $response->get_error_code();
            $err_msg  = (string) $response->get_error_message();

            $attempts[] = array(
                'slot_key'   => $slot['slot_key'],
                'slot_label' => $slot['label'],
                'descriptor' => self::format_slot_descriptor( $slot ),
                'error_code' => $err_code,
                'error'      => $err_msg,
            );

            if ( $first_failure === null ) {
                $first_failure = end( $attempts );
            }

            if ( self::is_transient_availability_error( $err_code, $err_msg ) ) {
                self::mark_slot_cooldown( $slot['provider'], $slot['model'], $err_msg, $settings['cooldown_seconds'] );
            }
        }

        $last_error = ! empty( $attempts ) ? end( $attempts )['error'] : __( 'No AI model was able to complete the request.', 'contact-form-to-email' );

        return new WP_Error(
            'cfte_ai_all_models_failed',
            sprintf(
                /* translators: %s: last error message returned by provider */
                __( 'All configured AI models failed to respond. Last error: %s', 'contact-form-to-email' ),
                $last_error
            ),
            array( 'attempts' => $attempts )
        );
    }

    /**
     * Generate a draft admin reply using either WordPress 7.0+ AI Client or the free Pollinations.ai service.
     *
     * @param string $original_message Original customer submission.
     * @param string $instructions     Admin instructions for drafting the reply.
     * @param string $engine_override  Optional engine override ('wp_ai' or 'pollinations').
     * @return array|WP_Error
     */
    public function generate_admin_reply( $original_message, $instructions = '', $engine_override = '' ) {
        $original_message = trim( (string) $original_message );
        $instructions     = trim( (string) $instructions );
        if ( $instructions === '' ) {
            $instructions = 'Write a polite, helpful, and professional reply.';
        }

        if ( $original_message === '' ) {
            return new WP_Error( 'cfte_empty_message', __( 'Original message is empty.', 'contact-form-to-email' ) );
        }

        $settings = self::get_settings();
        $engine   = in_array( $engine_override, array( 'wp_ai', 'pollinations' ), true )
            ? $engine_override
            : $settings['reply_engine'];

        $site_name     = get_bloginfo( 'name' );
        $system_prompt = "You are a helpful customer support assistant for '{$site_name}'. "
                       . "Draft a direct email reply to the customer's submission below. "
                       . "Follow the same language used by the customer unless instructed otherwise. "
                       . "Output ONLY the email body text without a 'Subject:' line.";

        $user_prompt = "Customer Submission:\n{$original_message}\n\nAdmin Instructions for Reply:\n{$instructions}";

        if ( $engine === 'wp_ai' ) {
            if ( ! self::is_wp_ai_available() || ! self::is_text_generation_supported() ) {
                return new WP_Error(
                    'cfte_wp_ai_not_ready',
                    __( 'WordPress AI is not configured yet. Configure a provider under Settings → Connectors or switch to Free Keyless AI (text.pollinations.ai).', 'contact-form-to-email' )
                );
            }

            $res = $this->generate_text(
                $user_prompt,
                array(
                    'system_instruction' => $system_prompt,
                    'temperature'        => 0.5,
                    'max_tokens'         => 800,
                )
            );

            if ( is_wp_error( $res ) ) {
                return $res;
            }

            return array(
                'reply'         => $res['text'],
                'engine'        => 'wp_ai',
                'provider_id'   => $res['provider_id'],
                'provider_name' => $res['provider_name'],
                'model_id'      => $res['model_id'],
                'slot_label'    => $res['slot_label'],
                'used_fallback' => ! empty( $res['used_fallback'] ),
                'latency_ms'    => $res['latency_ms'],
                'token_usage'   => $res['token_usage'],
            );
        }

        return $this->call_pollinations_reply( $system_prompt, $user_prompt );
    }

    /**
     * Call the optional free keyless Pollinations.ai text endpoint for admin reply drafts.
     *
     * @param string $system_prompt System instruction text.
     * @param string $user_prompt   User prompt text.
     * @return array|WP_Error
     */
    public function call_pollinations_reply( $system_prompt, $user_prompt ) {
        $start = microtime( true );
        $url   = 'https://text.pollinations.ai/' . rawurlencode( $system_prompt . "\n\n" . $user_prompt );

        $response = wp_remote_get(
            $url,
            array(
                'timeout' => 30,
                'headers' => array(
                    'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_site_url(),
                ),
            )
        );

        $latency_ms = intval( round( ( microtime( true ) - $start ) * 1000 ) );

        if ( is_wp_error( $response ) ) {
            return new WP_Error(
                'cfte_pollinations_connection',
                sprintf(
                    /* translators: %s: connection error message */
                    __( 'Error connecting to AI service: %s', 'contact-form-to-email' ),
                    $response->get_error_message()
                )
            );
        }

        $status_code = intval( wp_remote_retrieve_response_code( $response ) );
        $body        = trim( (string) wp_remote_retrieve_body( $response ) );

        if ( $status_code !== 200 || $body === '' ) {
            return new WP_Error(
                'cfte_pollinations_http',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'AI service is temporarily busy (HTTP %d). Please try again or switch to a configured WordPress AI Connector.', 'contact-form-to-email' ),
                    $status_code
                )
            );
        }

        return array(
            'reply'         => $body,
            'engine'        => 'pollinations',
            'provider_id'   => 'pollinations',
            'provider_name' => 'Pollinations.ai',
            'model_id'      => 'text.pollinations.ai',
            'slot_label'    => __( 'Free Keyless', 'contact-form-to-email' ),
            'used_fallback' => false,
            'latency_ms'    => $latency_ms,
            'token_usage'   => array(
                'prompt_tokens'     => 0,
                'completion_tokens' => 0,
                'total_tokens'      => 0,
            ),
        );
    }

    /**
     * Run live diagnostics across WordPress 7.0+ AI Client, Connectors, configured Model Fallback Chain,
     * optional Pollinations.ai connectivity, and any registered External Channel Bridges (via filter).
     *
     * @param array $options Optional flags: test_pollinations (bool), run_live_probes (bool).
     * @return array Diagnostic report compatible with render_ai_diagnostic_report().
     */
    public function run_diagnostics( $options = array() ) {
        $test_pollinations = ! empty( $options['test_pollinations'] );
        $run_live_probes   = ! isset( $options['run_live_probes'] ) || (bool) $options['run_live_probes'];

        $report   = array();
        $env      = self::get_environment_status();
        $settings = self::get_settings();

        // --- CHECK 1: WordPress 7.0+ Core AI Client ---
        if ( ! $env['wp_ai_available'] ) {
            $report['wp_ai_core'] = array(
                'title'    => __( 'WordPress AI Client', 'contact-form-to-email' ),
                'status'   => 'WARNING',
                'severity' => 'medium',
                'message'  => sprintf(
                    /* translators: %s: current WordPress version */
                    __( 'WordPress %s detected. The native AI Client and Connectors screen require WordPress 7.0 or later.', 'contact-form-to-email' ),
                    get_bloginfo( 'version' )
                ),
                'fix'      => __( 'Upgrade to WordPress 7.0+ to unlock Connectors, model fallbacks, and AI FAQ features. The optional Free Keyless AI Reply Assistant continues working on older versions.', 'contact-form-to-email' ),
            );
        } elseif ( ! empty( $env['wp_supports_ai_disabled'] ) ) {
            $report['wp_ai_core'] = array(
                'title'    => __( 'WordPress AI Client', 'contact-form-to-email' ),
                'status'   => 'CRITICAL',
                'severity' => 'critical',
                'message'  => __( 'WordPress AI features are currently disabled site-wide (wp_supports_ai() returned false).', 'contact-form-to-email' ),
                'fix'      => __( 'Check wp-config.php for WP_AI_SUPPORT set to false or plugins hooking the wp_supports_ai filter.', 'contact-form-to-email' ),
            );
        } elseif ( $env['prevent_prompt_active'] ) {
            $report['wp_ai_core'] = array(
                'title'    => __( 'WordPress AI Client', 'contact-form-to-email' ),
                'status'   => 'CRITICAL',
                'severity' => 'critical',
                'message'  => __( 'WordPress 7.0+ AI Client is installed, but the wp_ai_client_prevent_prompt filter is currently blocking AI requests.', 'contact-form-to-email' ),
                'fix'      => __( 'Check your theme or security/AI governance plugins for filters hooked to wp_ai_client_prevent_prompt.', 'contact-form-to-email' ),
            );
        } else {
            $report['wp_ai_core'] = array(
                'title'    => __( 'WordPress AI Client', 'contact-form-to-email' ),
                'status'   => 'PASS',
                'severity' => 'low',
                'message'  => sprintf(
                    /* translators: %s: current WordPress version */
                    __( 'WordPress %s Core AI Client (wp_ai_client_prompt) is active and ready.', 'contact-form-to-email' ),
                    get_bloginfo( 'version' )
                ),
                'fix'      => '',
            );
        }

        // --- CHECK 2: Registered AI Connectors ---
        if ( $env['wp_ai_available'] ) {
            if ( $env['has_configured_connector'] ) {
                $names_str = ! empty( $env['configured_names'] )
                    ? implode( ', ', $env['configured_names'] )
                    : __( 'Active text-capable provider', 'contact-form-to-email' );

                $report['ai_connectors'] = array(
                    'title'    => __( 'WordPress AI Connectors', 'contact-form-to-email' ),
                    'status'   => $env['text_supported'] ? 'PASS' : 'WARNING',
                    'severity' => $env['text_supported'] ? 'low' : 'high',
                    'message'  => $env['text_supported']
                        ? sprintf(
                            /* translators: %s: list of configured AI connector names */
                            __( 'Configured connector(s) ready for text generation: %s.', 'contact-form-to-email' ),
                            $names_str
                        )
                        : sprintf(
                            /* translators: %s: list of configured AI connector names */
                            __( 'Connector(s) detected (%s), but none report text generation support.', 'contact-form-to-email' ),
                            $names_str
                        ),
                    'fix'      => $env['text_supported']
                        ? ''
                        : __( 'Open Settings → Connectors and verify that a text-capable AI provider plugin is activated and configured with a valid credential.', 'contact-form-to-email' ),
                );
            } else {
                $report['ai_connectors'] = array(
                    'title'    => __( 'WordPress AI Connectors', 'contact-form-to-email' ),
                    'status'   => 'FAIL',
                    'severity' => 'high',
                    'message'  => __( 'No configured AI provider was found in WordPress Settings → Connectors.', 'contact-form-to-email' ),
                    'fix'      => __( 'Install an official WordPress AI provider plugin (such as OpenAI, Anthropic, or Google) and enter your API key under Settings → Connectors.', 'contact-form-to-email' ),
                );
            }

            // --- CHECK 3: Live Probe of Each Configured Model Fallback Slot ---
            if ( $run_live_probes && $env['text_supported'] ) {
                $slots = self::get_configured_slots( $settings );
                foreach ( $slots as $slot ) {
                    $descriptor = self::format_slot_descriptor( $slot );
                    $cd         = self::get_slot_cooldown( $slot['provider'], $slot['model'] );

                    $probe = $this->execute_slot(
                        'Reply with only the single word OK.',
                        $slot,
                        array(
                            'system_instruction' => 'You are a connectivity probe. Reply strictly with: OK',
                            'temperature'        => 0.0,
                            'max_tokens'         => 16,
                        )
                    );

                    if ( ! is_wp_error( $probe ) ) {
                        $detail = sprintf(
                            /* translators: 1: provider name, 2: model id, 3: latency in ms */
                            __( 'Responded via %1$s (%2$s) in %3$d ms.', 'contact-form-to-email' ),
                            $probe['provider_name'],
                            $probe['model_id'] !== '' ? $probe['model_id'] : __( 'default model', 'contact-form-to-email' ),
                            intval( $probe['latency_ms'] )
                        );
                        if ( ! empty( $probe['token_usage']['total_tokens'] ) ) {
                            $detail .= ' ' . sprintf(
                                /* translators: %d: total tokens used */
                                __( 'Tokens: %d.', 'contact-form-to-email' ),
                                intval( $probe['token_usage']['total_tokens'] )
                            );
                        }
                        if ( $cd ) {
                            $detail .= ' ' . __( '(Previously in cooldown — live probe succeeded; you can safely reset cooldowns.)', 'contact-form-to-email' );
                        }

                        $report[ 'model_slot_' . $slot['slot_key'] ] = array(
                            'title'    => sprintf(
                                /* translators: %s: slot label (Primary, Fallback #1, etc.) */
                                __( 'Model Slot: %s', 'contact-form-to-email' ),
                                $slot['label']
                            ),
                            'status'   => 'PASS',
                            'severity' => 'low',
                            'message'  => $descriptor . ' — ' . $detail,
                            'fix'      => '',
                        );
                    } else {
                        $err_msg = $probe->get_error_message();
                        $is_primary = ( $slot['slot_key'] === 'primary' );
                        $report[ 'model_slot_' . $slot['slot_key'] ] = array(
                            'title'    => sprintf(
                                /* translators: %s: slot label */
                                __( 'Model Slot: %s', 'contact-form-to-email' ),
                                $slot['label']
                            ),
                            'status'   => $is_primary ? 'FAIL' : 'WARNING',
                            'severity' => $is_primary ? 'high' : 'medium',
                            'message'  => $descriptor . ' — ' . $err_msg,
                            'fix'      => __( 'Verify the exact model ID for your provider or configure an available smaller/older model in Fallback #1 / #2.', 'contact-form-to-email' ),
                        );
                    }
                }
            }

            // --- CHECK 4: Failover & Cooldown Telemetry ---
            $cd_count       = count( $env['active_cooldowns'] );
            $failover_count = intval( $env['recent_failover_count'] );

            $report['failover_health'] = array(
                'title'    => __( 'Failover & Cooldown Status', 'contact-form-to-email' ),
                'status'   => ( $cd_count > 0 ) ? 'WARNING' : 'PASS',
                'severity' => ( $cd_count > 0 ) ? 'medium' : 'low',
                'message'  => sprintf(
                    /* translators: 1: active cooldown count, 2: failover count in last 24h */
                    __( '%1$d model slot(s) currently in temporary cooldown; %2$d automatic failover(s) recorded in the last 24 hours.', 'contact-form-to-email' ),
                    $cd_count,
                    $failover_count
                ),
                'fix'      => ( $cd_count > 0 )
                    ? __( 'Traffic is automatically routing to your next healthy fallback slot until cooldown expires. Click "Reset Cooldowns" if the primary model has recovered.', 'contact-form-to-email' )
                    : '',
            );
        }

        // --- CHECK 5: Free Keyless Reply Service (Pollinations.ai) ---
        if ( $test_pollinations || $settings['reply_engine'] === 'pollinations' ) {
            $poll_probe = $this->call_pollinations_reply(
                'Connectivity test. Reply strictly with: OK',
                'OK'
            );

            if ( ! is_wp_error( $poll_probe ) ) {
                $report['pollinations_reply'] = array(
                    'title'    => __( 'Free Keyless AI (text.pollinations.ai)', 'contact-form-to-email' ),
                    'status'   => 'PASS',
                    'severity' => 'low',
                    'message'  => sprintf(
                        /* translators: %d: response latency in ms */
                        __( 'Endpoint text.pollinations.ai responded in %d ms.', 'contact-form-to-email' ),
                        intval( $poll_probe['latency_ms'] )
                    ),
                    'fix'      => '',
                );
            } else {
                $report['pollinations_reply'] = array(
                    'title'    => __( 'Free Keyless AI (text.pollinations.ai)', 'contact-form-to-email' ),
                    'status'   => 'WARNING',
                    'severity' => 'medium',
                    'message'  => $poll_probe->get_error_message(),
                    'fix'      => $env['wp_ai_available']
                        ? __( 'Public keyless endpoints can experience rate limits or downtime. For reliable drafts, switch the Admin Reply AI Service to WordPress AI Connectors above.', 'contact-form-to-email' )
                        : __( 'Public keyless endpoints can experience temporary rate limits. Retry in a few moments or upgrade to WordPress 7.0+ to use dedicated AI Connectors.', 'contact-form-to-email' ),
                );
            }
        }

        /**
         * Allow add-ons and commercial External Channel Bridges (WhatsApp Cloud API, WhatsApp Flows,
         * n8n / Make Webhooks, etc.) to append their own diagnostic status checks to this report.
         *
         * Each entry should provide: title, status (PASS|WARNING|FAIL|CRITICAL|INFO), severity (low|medium|high|critical), message, fix.
         *
         * @param array                            $report  Current diagnostic checks keyed by check ID.
         * @param array                            $context Diagnostic execution context (run_live_probes, engine).
         */
        $report = apply_filters(
            'cfte_ai_diagnostic_checks',
            $report,
            array(
                'run_live_probes' => $run_live_probes,
                'engine'          => $this,
            )
        );

        return is_array( $report ) ? $report : array();
    }

    /**
     * AJAX Handler: Run AI & External Channel Bridges Diagnostic.
     */
    public function handle_run_ai_diagnostic_ajax() {
        check_ajax_referer( 'cfte_ai_diag_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'contact-form-to-email' ) );
        }

        $test_pollinations = ( isset( $_POST['test_pollinations'] ) && $_POST['test_pollinations'] === '1' );
        $results           = $this->run_diagnostics(
            array(
                'test_pollinations' => $test_pollinations,
                'run_live_probes'   => true,
            )
        );

        ob_start();
        $this->plugin->render_ai_diagnostic_report( $results );
        $html_output = ob_get_clean();

        wp_send_json_success(
            array(
                'html'    => $html_output,
                'results' => $results,
            )
        );
    }

    /**
     * AJAX Handler: Clear temporary model cooldowns.
     */
    public function handle_clear_cooldowns_ajax() {
        check_ajax_referer( 'cfte_ai_diag_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized access.', 'contact-form-to-email' ) );
        }

        $cleared = self::clear_all_cooldowns();

        wp_send_json_success(
            array(
                'cleared' => $cleared,
                'message' => sprintf(
                    /* translators: %d: number of cleared cooldown entries */
                    _n(
                        'Cleared %d model cooldown. All configured slots are ready for testing.',
                        'Cleared %d model cooldowns. All configured slots are ready for testing.',
                        $cleared,
                        'contact-form-to-email'
                    ),
                    $cleared
                ),
            )
        );
    }
}
