<?php
/**
 * Plugin Name: Message Hook Customizer
 * Description: Shows custom messages on any WordPress hook, with your own CSS. No code needed.
 * Version: 1.0.0
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Author: justchill
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: message-hook-customizer
 * Domain Path: /languages
 *
 * @package Message_Hook_Customizer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

define( 'MHC_VERSION', '1.0.0' );
define( 'MHC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'MHC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MHC_BASENAME', plugin_basename( __FILE__ ) );

require_once MHC_PLUGIN_PATH . 'includes/class-mhc-messages.php';

if ( is_admin() ) {
    require_once MHC_PLUGIN_PATH . 'includes/admin-settings-page.php';
}

class MHC_Message_Hook_Customizer {

    /**
     * Messages of this page, by placement or hook name.
     *
     * @var array[]
     */
    private $messages = array();

    /**
     * Whether the messages at the top of the page were printed.
     *
     * @var bool
     */
    private $top_shown = false;

    public function __construct() {
        // Attach once the page is known, so other requests are never touched.
        add_action( 'wp', array( $this, 'load_hooks' ) );
    }

    /**
     * Attach the messages that belong on this page.
     */
    public function load_hooks() {
        if ( is_admin() || is_feed() || wp_is_json_request() ) {
            return;
        }

        foreach ( MHC_Messages::all() as $id => $message ) {
            if ( 'live' === MHC_Messages::status( $message ) && $this->is_target_page( $message ) && $this->is_target_visitor( $message ) ) {
                $key = 'custom' === $message['placement'] ? $message['hook'] : $message['placement'];

                $this->messages[ $key ][ $id ] = $message;
            }
        }

        if ( ! $this->messages ) {
            return;
        }

        foreach ( array_keys( $this->messages ) as $key ) {
            switch ( $key ) {
                case 'top':
                    add_action( 'wp_body_open', array( $this, 'display_top' ) );
                    add_action( 'buddyx_wp_body_open', array( $this, 'display_top' ) ); // BuddyX uses its own hook.
                    add_action( 'wp_footer', array( $this, 'display_top_fallback' ) );
                    break;
                case 'before':
                case 'after':
                    add_filter( 'the_content', array( $this, 'add_to_content_' . $key ), 'after' === $key ? 20 : 10 );
                    break;
                case 'bottom':
                    add_action( 'wp_footer', array( $this, 'display_bottom' ) );
                    break;
                default:
                    add_filter( $key, array( $this, 'display_on_hook' ) );
            }
        }

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }

    /**
     * Whether this page was chosen under "Show on".
     *
     * @param array $message Message.
     * @return bool
     */
    private function is_target_page( $message ) {
        switch ( $message['show_on'] ) {
            case 'front':
                return is_front_page();
            case 'posts':
                return is_singular( 'post' );
            case 'pages':
                return is_page();
            default:
                return true;
        }
    }

    /**
     * Whether the message is meant for this visitor.
     *
     * @param array $message Message.
     * @return bool
     */
    private function is_target_visitor( $message ) {
        return 'everyone' === $message['audience'] || ( 'members' === $message['audience'] ) === is_user_logged_in();
    }

    /**
     * Messages of a placement as safe HTML.
     *
     * @param string $key Placement or hook name.
     * @return string
     */
    private function get_html( $key ) {
        $html = '';

        foreach ( $this->messages[ $key ] ?? array() as $id => $message ) {
            $colors = 'custom' === $message['style'] ? ' style="' . esc_attr( 'background:' . $message['background'] . ';color:' . $message['color'] ) . '"' : '';
            $class  = 'mhc-message mhc-message--' . $message['style'] . ' mhc-message-' . $id . ( $message['dismissible'] ? ' mhc-message--closable' : '' );
            $html  .= '<div class="' . esc_attr( $class ) . '"' . ( 'top' === $key ? ' data-mhc-top' : '' ) . $colors . '>' . wp_kses_post( wpautop( $message['message'] ) );

            if ( $message['dismissible'] ) {
                $html .= '<button type="button" class="mhc-close" aria-label="' . esc_attr__( 'Close message', 'message-hook-customizer' ) . '">&times;</button>';
            }

            $html .= '</div>';

            if ( $message['dismissible'] ) {
                // An edited message gets a new key, so it is shown again.
                $storage = 'mhc-closed-' . $id . '-' . substr( md5( $message['message'] ), 0, 8 );
                $html   .= trim( wp_get_inline_script_tag( '(function(s){var m=s.previousElementSibling,k=' . wp_json_encode( $storage ) . ';try{if(localStorage.getItem(k)){m.remove();return}}catch(e){}m.querySelector(".mhc-close").addEventListener("click",function(){m.remove();try{localStorage.setItem(k,"1")}catch(e){}})})(document.currentScript);' ) );
            }
        }

        return $html;
    }

    /**
     * Print the messages at the top of the page, once.
     */
    public function display_top() {
        if ( ! $this->top_shown ) {
            $this->top_shown = true;
            echo $this->get_html( 'top' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_html().
        }
    }

    /**
     * Some themes have no hook at the top of the page. Print the messages at the
     * end instead and let the browser move them up.
     */
    public function display_top_fallback() {
        if ( ! $this->top_shown ) {
            $this->display_top();
            wp_print_inline_script_tag( 'document.body.prepend( ...document.querySelectorAll( "[data-mhc-top]" ) );' );
        }
    }

    public function display_bottom() {
        echo $this->get_html( 'bottom' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_html().
    }

    public function add_to_content_before( $content ) {
        return $this->is_main_text( $content ) ? $this->get_html( 'before' ) . $content : $content;
    }

    public function add_to_content_after( $content ) {
        return $this->is_main_text( $content ) ? $content . $this->get_html( 'after' ) : $content;
    }

    /**
     * Only the main text of a single post or page, not lists or excerpts.
     *
     * @param mixed $content Filtered content.
     * @return bool
     */
    private function is_main_text( $content ) {
        return is_string( $content ) && is_singular() && in_the_loop() && is_main_query() && ! doing_filter( 'get_the_excerpt' );
    }

    /**
     * Print the messages of a custom hook, or add them to the value of a filter.
     *
     * Always returns the value it was given: returning nothing would empty
     * whatever is being filtered.
     *
     * @param mixed $value Filtered value; unused for actions.
     * @return mixed
     */
    public function display_on_hook( $value = '' ) {
        $hook = current_filter();

        // Filters are never counted by did_action().
        if ( ! did_action( $hook ) ) {
            return is_string( $value ) ? $this->get_html( $hook ) . $value : $value;
        }

        // Text printed before the page body starts would break the page.
        if ( did_action( 'wp_head' ) && ! doing_action( 'wp_head' ) ) {
            echo $this->get_html( $hook ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_html().
        }

        return $value;
    }

    /**
     * Styles of the looks, followed by the user's own CSS.
     */
    public function enqueue_styles() {
        wp_enqueue_style( 'mhc-custom-style', MHC_PLUGIN_URL . 'assets/css/custom-style.css', array(), MHC_VERSION );

        foreach ( $this->messages as $messages ) {
            foreach ( $messages as $message ) {
                if ( '' !== $message['css'] ) {
                    wp_add_inline_style( 'mhc-custom-style', $message['css'] );
                }
            }
        }
    }
}

new MHC_Message_Hook_Customizer();
