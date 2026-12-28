<?php
/**
 * Stores the messages.
 *
 * @package Message_Hook_Customizer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class MHC_Messages {

    const OPTION = 'mhc_messages';

    /**
     * Placement => hook. "custom" uses the hook name typed by the user.
     */
    const PLACEMENTS = array(
        'top'    => 'wp_body_open',
        'before' => 'the_content',
        'after'  => 'the_content',
        'bottom' => 'wp_footer',
        'custom' => '',
    );

    /**
     * Hooks that run outside the visible page, where a message can never be shown.
     */
    const UNUSABLE_HOOKS = array(
        'muplugins_loaded', 'plugins_loaded', 'setup_theme', 'after_setup_theme', 'init', 'widgets_init', 'wp_loaded',
        'parse_request', 'send_headers', 'parse_query', 'pre_get_posts', 'posts_selection', 'wp', 'template_redirect',
        'get_header', 'wp_enqueue_scripts', 'wp_print_styles', 'wp_print_scripts', 'wp_head', 'shutdown',
        'rest_api_init', 'admin_init', 'admin_menu', 'admin_notices', 'admin_head', 'admin_footer', 'template_include',
    );

    /**
     * A new message.
     *
     * @return array
     */
    public static function defaults() {
        return array(
            'title'       => '',
            'enabled'     => true,
            'message'     => '',
            'style'       => 'info',
            'background'  => '#1f2937',
            'color'       => '#ffffff',
            'placement'   => 'top',
            'hook'        => '',
            'show_on'     => 'everywhere',
            'audience'    => 'everyone',
            'start'       => '',
            'end'         => '',
            'dismissible' => false,
            'css'         => '',
        );
    }

    /**
     * All messages, by id.
     *
     * @return array[]
     */
    public static function all() {
        $messages = get_option( self::OPTION, null );

        if ( ! is_array( $messages ) ) {
            $messages = self::from_old_settings();
        }

        foreach ( $messages as $id => $message ) {
            $messages[ $id ] = array_merge( self::defaults(), $message );
        }

        return $messages;
    }

    /**
     * The single message saved by early builds, which used separate options.
     *
     * @return array[]
     */
    private static function from_old_settings() {
        $text = (string) get_option( 'mhc_message_to_display', '' );
        $css  = (string) get_option( 'mhc_additional_css', '' );

        if ( '' === $text && '' === $css ) {
            return array();
        }

        return array(
            'first' => self::normalize_hook( array(
                'title'     => __( 'My message', 'message-hook-customizer' ),
                'message'   => $text,
                'style'     => 'plain',
                'placement' => 'custom',
                'hook'      => (string) get_option( 'mhc_hook_name', '' ),
                'css'       => $css,
            ) ),
        );
    }

    /**
     * Add or replace a message.
     *
     * @param string $id      Message id.
     * @param array  $message Sanitized message.
     */
    public static function save( $id, $message ) {
        $messages        = self::all();
        $messages[ $id ] = $message;
        update_option( self::OPTION, $messages );
    }

    /**
     * Remove a message.
     *
     * @param string $id Message id.
     */
    public static function delete( $id ) {
        $messages = self::all();
        unset( $messages[ $id ] );
        update_option( self::OPTION, $messages );
    }

    /**
     * Use the matching placement when a typed hook has one.
     *
     * @param array $message Message.
     * @return array
     */
    private static function normalize_hook( $message ) {
        $found = array_search( $message['hook'], self::PLACEMENTS, true );

        if ( 'custom' === $message['placement'] && $found && 'custom' !== $found ) {
            $message['placement'] = $found;
            $message['hook']      = '';
        }

        return $message;
    }

    /**
     * Clean submitted values. A value that can't be used keeps its previous one.
     *
     * @param array    $input    Unslashed input.
     * @param array    $previous Message before the change.
     * @param string[] $errors   Filled with "hook", "css" or "dates".
     * @return array
     */
    public static function sanitize( $input, $previous, &$errors ) {
        $text = static function ( $key ) use ( $input ) {
            return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
        };
        $pick = static function ( $key, $allowed ) use ( $text ) {
            return in_array( $text( $key ), $allowed, true ) ? $text( $key ) : $allowed[0];
        };

        $message = array(
            'title'       => sanitize_text_field( $text( 'title' ) ),
            'enabled'     => '1' === $text( 'enabled' ),
            'message'     => wp_kses_post( $text( 'message' ) ),
            'style'       => $pick( 'style', array( 'plain', 'info', 'success', 'warning', 'custom' ) ),
            'background'  => sanitize_hex_color( $text( 'background' ) ) ?: $previous['background'],
            'color'       => sanitize_hex_color( $text( 'color' ) ) ?: $previous['color'],
            'placement'   => $pick( 'placement', array_keys( self::PLACEMENTS ) ),
            'hook'        => sanitize_text_field( $text( 'hook' ) ),
            'show_on'     => $pick( 'show_on', array( 'everywhere', 'front', 'posts', 'pages' ) ),
            'audience'    => $pick( 'audience', array( 'everyone', 'guests', 'members' ) ),
            'start'       => self::sanitize_date( $text( 'start' ) ),
            'end'         => self::sanitize_date( $text( 'end' ) ),
            'dismissible' => '1' === $text( 'dismissible' ),
            'css'         => $text( 'css' ),
        );

        if ( '' === $message['title'] ) {
            $message['title'] = wp_trim_words( wp_strip_all_tags( $message['message'] ), 5 );
        }

        if ( 'custom' === $message['placement'] && '' !== $message['hook'] && ( in_array( $message['hook'], self::UNUSABLE_HOOKS, true ) || ! preg_match( '#^[A-Za-z0-9_\-/.:]+$#', $message['hook'] ) ) ) {
            $message['hook'] = in_array( $previous['hook'], self::UNUSABLE_HOOKS, true ) ? '' : $previous['hook'];
            $errors[]        = 'hook';
        }

        // CSS never contains tags; anything like </style> would end the style block.
        if ( preg_match( '#</?\w+#', $message['css'] ) ) {
            $message['css'] = $previous['css'];
            $errors[]       = 'css';
        }

        if ( '' !== $message['start'] && '' !== $message['end'] && $message['end'] <= $message['start'] ) {
            $message['end'] = '';
            $errors[]       = 'dates';
        }

        return self::normalize_hook( $message );
    }

    /**
     * Accept the format of a date and time field.
     *
     * @param string $value Input.
     * @return string
     */
    private static function sanitize_date( $value ) {
        $date = DateTime::createFromFormat( 'Y-m-d\TH:i', $value );
        return $date && $date->format( 'Y-m-d\TH:i' ) === $value ? $value : '';
    }

    /**
     * Whether a message is shown now.
     *
     * @param array $message Message.
     * @return string live, off, empty, hook, scheduled or ended.
     */
    public static function status( $message ) {
        $now = current_time( 'Y-m-d\TH:i' );

        if ( ! $message['enabled'] ) {
            return 'off';
        }
        if ( '' === $message['message'] ) {
            return 'empty';
        }
        if ( 'custom' === $message['placement'] && ( '' === $message['hook'] || in_array( $message['hook'], self::UNUSABLE_HOOKS, true ) ) ) {
            return 'hook';
        }
        if ( '' !== $message['start'] && $now < $message['start'] ) {
            return 'scheduled';
        }
        return '' !== $message['end'] && $now >= $message['end'] ? 'ended' : 'live';
    }
}
