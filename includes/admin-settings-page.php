<?php
/**
 * Admin screens: list of messages, and the form of one message.
 *
 * @package Message_Hook_Customizer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class MHC_Admin_Settings_Page {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_post_mhc_save', array( $this, 'handle_save' ) );
        add_action( 'admin_post_mhc_action', array( $this, 'handle_action' ) );
        add_filter( 'plugin_action_links_' . MHC_BASENAME, array( $this, 'add_settings_link' ) );
    }

    public function add_settings_page() {
        $hook = add_options_page(
            __( 'Message Hook Customizer', 'message-hook-customizer' ),
            __( 'Message Hook Customizer', 'message-hook-customizer' ),
            'manage_options',
            'mhc-settings',
            array( $this, 'render' )
        );
        add_action( 'load-' . $hook, array( $this, 'enqueue_assets' ) );
    }

    /**
     * Link from the plugins list to the settings.
     *
     * @param string[] $links Existing links.
     * @return string[]
     */
    public function add_settings_link( $links ) {
        array_unshift( $links, '<a href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Settings', 'message-hook-customizer' ) . '</a>' );
        return $links;
    }

    /**
     * Address of a screen.
     *
     * @param array $args Query arguments.
     * @return string
     */
    private function url( $args = array() ) {
        return add_query_arg( $args + array( 'page' => 'mhc-settings' ), admin_url( 'options-general.php' ) );
    }

    public function enqueue_assets() {
        wp_enqueue_style( 'mhc-admin', MHC_PLUGIN_URL . 'assets/css/admin.css', array(), MHC_VERSION );

        // False when the user has turned off syntax highlighting; the plain field still works.
        $editor = isset( $_GET['edit'] ) ? wp_enqueue_code_editor( array( 'type' => 'text/css' ) ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        wp_enqueue_script( 'mhc-admin', MHC_PLUGIN_URL . 'assets/js/admin.js', $editor ? array( 'wp-codemirror', 'code-editor' ) : array(), MHC_VERSION, true );
        wp_add_inline_script( 'mhc-admin', 'window.mhcAdmin = ' . wp_json_encode( array(
            'editor' => $editor,
            'styles' => MHC_PLUGIN_URL . 'assets/css/custom-style.css?ver=' . MHC_VERSION,
            'empty'  => __( 'Your message', 'message-hook-customizer' ),
        ) ) . ';', 'before' );
    }

    /**
     * Save the form.
     */
    public function handle_save() {
        check_admin_referer( 'mhc_save' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'message-hook-customizer' ), 403 );
        }

        $id       = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
        $input    = isset( $_POST['mhc'] ) && is_array( $_POST['mhc'] ) ? wp_unslash( $_POST['mhc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in sanitize().
        $messages = MHC_Messages::all();
        $errors   = array();

        if ( ! isset( $messages[ $id ] ) ) {
            $id = strtolower( wp_generate_password( 8, false ) );
        }

        $message = MHC_Messages::sanitize( $input, $messages[ $id ] ?? MHC_Messages::defaults(), $errors );
        MHC_Messages::save( $id, $message );

        wp_safe_redirect( $this->url( array( 'edit' => $id, 'notice' => implode( '-', $errors ? $errors : array( 'saved' ) ) ) ) );
        exit;
    }

    /**
     * Switch, copy or delete a message from the list.
     */
    public function handle_action() {
        check_admin_referer( 'mhc_action' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'message-hook-customizer' ), 403 );
        }

        $id       = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
        $do       = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
        $messages = MHC_Messages::all();
        $args     = array();

        if ( isset( $messages[ $id ] ) ) {
            $message = $messages[ $id ];

            if ( 'toggle' === $do ) {
                $message['enabled'] = ! $message['enabled'];
                MHC_Messages::save( $id, $message );
            } elseif ( 'copy' === $do ) {
                /* translators: %s: message name. */
                $message['title']   = sprintf( __( '%s (copy)', 'message-hook-customizer' ), $message['title'] );
                $message['enabled'] = false;
                MHC_Messages::save( strtolower( wp_generate_password( 8, false ) ), $message );
                $args['notice'] = 'copied';
            } elseif ( 'delete' === $do ) {
                MHC_Messages::delete( $id );
                $args['notice'] = 'deleted';
            }
        }

        wp_safe_redirect( $this->url( $args ) );
        exit;
    }

    /**
     * Result of the last action.
     */
    private function render_notice() {
        $texts = array(
            'saved'   => __( 'Message saved.', 'message-hook-customizer' ),
            'copied'  => __( 'Copy created. It is off until you switch it on.', 'message-hook-customizer' ),
            'deleted' => __( 'Message deleted.', 'message-hook-customizer' ),
            'hook'    => __( 'That hook can’t show a message, because it runs before the page is visible or isn’t a valid name. The previous hook was kept.', 'message-hook-customizer' ),
            'css'     => __( 'The CSS can’t contain HTML tags. The previous CSS was kept.', 'message-hook-customizer' ),
            'dates'   => __( 'The end must be after the start. The end date was removed.', 'message-hook-customizer' ),
        );
        $codes = isset( $_GET['notice'] ) ? explode( '-', sanitize_key( $_GET['notice'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        foreach ( array_intersect_key( $texts, array_flip( $codes ) ) as $code => $text ) {
            $type = in_array( $code, array( 'saved', 'copied', 'deleted' ), true ) ? 'success' : 'error';
            echo '<div class="notice notice-' . esc_attr( $type ) . ' inline"><p>' . esc_html( $text ) . '</p></div>';
        }
    }

    /**
     * Label and color of a status.
     *
     * @param array $message Message.
     */
    private function render_status( $message ) {
        $labels = array(
            'live'      => __( 'Live', 'message-hook-customizer' ),
            'off'       => __( 'Off', 'message-hook-customizer' ),
            'empty'     => __( 'No text yet', 'message-hook-customizer' ),
            'hook'      => __( 'Needs a place', 'message-hook-customizer' ),
            'scheduled' => __( 'Scheduled', 'message-hook-customizer' ),
            'ended'     => __( 'Ended', 'message-hook-customizer' ),
        );
        $status = MHC_Messages::status( $message );
        echo '<span class="mhc-status is-' . esc_attr( $status ) . '">' . esc_html( $labels[ $status ] ) . '</span>';
    }

    /**
     * Texts of the choices, shared by the list and the form.
     *
     * @param string $field Field name.
     * @return array
     */
    private function choices( $field ) {
        $choices = array(
            'placement' => array(
                'top'    => __( 'Top of the page', 'message-hook-customizer' ),
                'before' => __( 'Before the content', 'message-hook-customizer' ),
                'after'  => __( 'After the content', 'message-hook-customizer' ),
                'bottom' => __( 'Bottom of the page', 'message-hook-customizer' ),
                'custom' => __( 'Another hook', 'message-hook-customizer' ),
            ),
            'style'     => array(
                'plain'   => __( 'Plain', 'message-hook-customizer' ),
                'info'    => __( 'Info', 'message-hook-customizer' ),
                'success' => __( 'Success', 'message-hook-customizer' ),
                'warning' => __( 'Warning', 'message-hook-customizer' ),
                'custom'  => __( 'My colors', 'message-hook-customizer' ),
            ),
            'show_on'   => array(
                'everywhere' => __( 'The whole site', 'message-hook-customizer' ),
                'front'      => __( 'Only the homepage', 'message-hook-customizer' ),
                'posts'      => __( 'Only single posts', 'message-hook-customizer' ),
                'pages'      => __( 'Only pages', 'message-hook-customizer' ),
            ),
            'audience'  => array(
                'everyone' => __( 'Everyone', 'message-hook-customizer' ),
                'guests'   => __( 'Only visitors who are logged out', 'message-hook-customizer' ),
                'members'  => __( 'Only logged-in users', 'message-hook-customizer' ),
            ),
        );
        return $choices[ $field ];
    }

    public function render() {
        $id       = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $messages = MHC_Messages::all();

        echo '<div class="wrap mhc-admin">';
        if ( null !== $id && ( 'new' === $id || isset( $messages[ $id ] ) ) ) {
            $this->render_form( $id, $messages[ $id ] ?? MHC_Messages::defaults() );
        } else {
            $this->render_list( $messages );
        }
        echo '</div>';
    }

    /**
     * List of messages.
     *
     * @param array[] $messages Messages.
     */
    private function render_list( $messages ) {
        $new = $this->url( array( 'edit' => 'new' ) );
        ?>
        <header class="mhc-header">
            <div>
                <h1><?php esc_html_e( 'Messages', 'message-hook-customizer' ); ?></h1>
                <p><?php esc_html_e( 'Announcements, offers and notices, anywhere on your site.', 'message-hook-customizer' ); ?></p>
            </div>
            <?php if ( $messages ) : ?>
                <a class="button button-primary button-hero" href="<?php echo esc_url( $new ); ?>"><?php esc_html_e( 'Add message', 'message-hook-customizer' ); ?></a>
            <?php endif; ?>
        </header>
        <?php
        $this->render_notice();

        if ( ! $messages ) {
            ?>
            <div class="mhc-card mhc-empty">
                <span class="dashicons dashicons-megaphone" aria-hidden="true"></span>
                <h2><?php esc_html_e( 'Tell your visitors something', 'message-hook-customizer' ); ?></h2>
                <p><?php esc_html_e( 'Write a message, pick a look and a place, and see how it looks before it goes live.', 'message-hook-customizer' ); ?></p>
                <a class="button button-primary button-hero" href="<?php echo esc_url( $new ); ?>"><?php esc_html_e( 'Create your first message', 'message-hook-customizer' ); ?></a>
            </div>
            <?php
            return;
        }

        echo '<ul class="mhc-list">';
        foreach ( $messages as $id => $message ) {
            $title  = '' === $message['title'] ? __( 'Untitled', 'message-hook-customizer' ) : $message['title'];
            $places = $this->choices( 'placement' );
            $pages  = $this->choices( 'show_on' );
            $people = $this->choices( 'audience' );
            $facts  = array(
                'custom' === $message['placement'] && $message['hook'] ? $message['hook'] : $places[ $message['placement'] ],
                $pages[ $message['show_on'] ],
                $people[ $message['audience'] ],
            );
            ?>
            <li class="mhc-card mhc-item">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <?php wp_nonce_field( 'mhc_action', '_wpnonce', false ); ?>
                    <input type="hidden" name="action" value="mhc_action">
                    <input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
                    <?php /* translators: %s: message name. */ ?>
                    <button class="mhc-toggle" name="do" value="toggle" role="switch" aria-checked="<?php echo $message['enabled'] ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Show “%s”', 'message-hook-customizer' ), $title ) ); ?>"></button>
                    <div class="mhc-item__text">
                        <a class="mhc-item__title" href="<?php echo esc_url( $this->url( array( 'edit' => $id ) ) ); ?>"><?php echo esc_html( $title ); ?></a>
                        <?php $this->render_status( $message ); ?>
                        <p><?php echo esc_html( implode( '  ·  ', $facts ) ); ?></p>
                    </div>
                    <div class="mhc-item__actions">
                        <a class="button" href="<?php echo esc_url( $this->url( array( 'edit' => $id ) ) ); ?>"><?php esc_html_e( 'Edit', 'message-hook-customizer' ); ?></a>
                        <button class="button" name="do" value="copy"><?php esc_html_e( 'Duplicate', 'message-hook-customizer' ); ?></button>
                        <?php /* translators: %s: message name. */ ?>
                        <button class="button mhc-delete" name="do" value="delete" data-confirm="<?php echo esc_attr( sprintf( __( 'Delete “%s”? This can’t be undone.', 'message-hook-customizer' ), $title ) ); ?>"><?php esc_html_e( 'Delete', 'message-hook-customizer' ); ?></button>
                    </div>
                </form>
            </li>
            <?php
        }
        echo '</ul>';
    }

    /**
     * A drop-down field.
     *
     * @param string $field   Field name.
     * @param string $label   Label.
     * @param string $current Current value.
     */
    private function render_select( $field, $label, $current ) {
        echo '<div class="mhc-field"><label for="mhc-' . esc_attr( $field ) . '">' . esc_html( $label ) . '</label><select id="mhc-' . esc_attr( $field ) . '" name="mhc[' . esc_attr( $field ) . ']">';
        foreach ( $this->choices( $field ) as $value => $text ) {
            printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $text ) );
        }
        echo '</select></div>';
    }

    /**
     * Form of one message.
     *
     * @param string $id      Message id, or "new".
     * @param array  $message Message.
     */
    private function render_form( $id, $message ) {
        ?>
        <header class="mhc-header">
            <div>
                <a class="mhc-back" href="<?php echo esc_url( $this->url() ); ?>">&larr; <?php esc_html_e( 'All messages', 'message-hook-customizer' ); ?></a>
                <h1><?php echo 'new' === $id ? esc_html__( 'New message', 'message-hook-customizer' ) : esc_html( $message['title'] ); ?></h1>
                <?php
                if ( 'new' !== $id ) {
                    $this->render_status( $message );
                }
                ?>
            </div>
        </header>
        <?php $this->render_notice(); ?>

        <form class="mhc-layout" id="mhc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'mhc_save' ); ?>
            <input type="hidden" name="action" value="mhc_save">
            <input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">

            <div class="mhc-main">
                <section class="mhc-card">
                    <h2><?php esc_html_e( 'Message', 'message-hook-customizer' ); ?></h2>
                    <?php
                    wp_editor( $message['message'], 'mhc-message', array(
                        'textarea_name' => 'mhc[message]',
                        'textarea_rows' => 6,
                        'media_buttons' => false,
                        'teeny'         => true,
                    ) );
                    ?>
                    <div class="mhc-field">
                        <label for="mhc-title"><?php esc_html_e( 'Name', 'message-hook-customizer' ); ?></label>
                        <input type="text" id="mhc-title" name="mhc[title]" maxlength="80" value="<?php echo esc_attr( $message['title'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Only you see this. Leave it empty to use the first words.', 'message-hook-customizer' ); ?></p>
                    </div>
                </section>

                <section class="mhc-card">
                    <h2 id="mhc-look"><?php esc_html_e( 'Look', 'message-hook-customizer' ); ?></h2>
                    <div class="mhc-tiles" role="radiogroup" aria-labelledby="mhc-look">
                        <?php foreach ( $this->choices( 'style' ) as $value => $text ) : ?>
                            <label class="mhc-tile"><input type="radio" name="mhc[style]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $message['style'], $value ); ?>><i class="mhc-swatch mhc-swatch--<?php echo esc_attr( $value ); ?>" aria-hidden="true">Aa</i><?php echo esc_html( $text ); ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="mhc-colors" data-mhc-when="style=custom">
                        <label><input type="color" name="mhc[background]" value="<?php echo esc_attr( $message['background'] ); ?>"> <?php esc_html_e( 'Background', 'message-hook-customizer' ); ?></label>
                        <label><input type="color" name="mhc[color]" value="<?php echo esc_attr( $message['color'] ); ?>"> <?php esc_html_e( 'Text', 'message-hook-customizer' ); ?></label>
                    </div>
                    <label class="mhc-check"><input type="checkbox" name="mhc[dismissible]" value="1" <?php checked( $message['dismissible'] ); ?>> <?php esc_html_e( 'Visitors can close it', 'message-hook-customizer' ); ?></label>
                </section>

                <section class="mhc-card">
                    <h2 id="mhc-place"><?php esc_html_e( 'Place', 'message-hook-customizer' ); ?></h2>
                    <div class="mhc-tiles" role="radiogroup" aria-labelledby="mhc-place">
                        <?php foreach ( $this->choices( 'placement' ) as $value => $text ) : ?>
                            <label class="mhc-tile"><input type="radio" name="mhc[placement]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $message['placement'], $value ); ?>><i class="mhc-spot mhc-spot--<?php echo esc_attr( $value ); ?>" aria-hidden="true"></i><?php echo esc_html( $text ); ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="mhc-field" data-mhc-when="placement=custom">
                        <label for="mhc-hook"><?php esc_html_e( 'Hook name', 'message-hook-customizer' ); ?></label>
                        <input type="text" id="mhc-hook" name="mhc[hook]" class="code" list="mhc-hooks" spellcheck="false" placeholder="loop_start" value="<?php echo esc_attr( $message['hook'] ); ?>">
                        <p class="description"><?php esc_html_e( 'From your theme or a plugin. Start typing to see common ones.', 'message-hook-customizer' ); ?></p>
                        <datalist id="mhc-hooks">
                            <?php foreach ( array( 'loop_start', 'loop_end', 'comment_form_before', 'comment_form_after', 'get_sidebar', 'woocommerce_before_main_content', 'woocommerce_before_cart', 'woocommerce_before_single_product', 'bp_before_member_header', 'bp_before_activity_loop' ) as $hook ) : ?>
                                <option value="<?php echo esc_attr( $hook ); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </section>

                <section class="mhc-card">
                    <h2><?php esc_html_e( 'Who and when', 'message-hook-customizer' ); ?></h2>
                    <div class="mhc-columns">
                        <?php
                        $this->render_select( 'show_on', __( 'Pages', 'message-hook-customizer' ), $message['show_on'] );
                        $this->render_select( 'audience', __( 'Visitors', 'message-hook-customizer' ), $message['audience'] );
                        ?>
                        <div class="mhc-field">
                            <label for="mhc-start"><?php esc_html_e( 'Start (optional)', 'message-hook-customizer' ); ?></label>
                            <input type="datetime-local" id="mhc-start" name="mhc[start]" value="<?php echo esc_attr( $message['start'] ); ?>">
                        </div>
                        <div class="mhc-field">
                            <label for="mhc-end"><?php esc_html_e( 'End (optional)', 'message-hook-customizer' ); ?></label>
                            <input type="datetime-local" id="mhc-end" name="mhc[end]" value="<?php echo esc_attr( $message['end'] ); ?>">
                        </div>
                    </div>
                    <?php /* translators: 1: date and time, 2: time zone. */ ?>
                    <p class="description"><?php echo esc_html( sprintf( __( 'Your site’s time is now %1$s (%2$s).', 'message-hook-customizer' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ), wp_timezone_string() ) ); ?></p>
                </section>

                <details class="mhc-card" <?php echo '' === $message['css'] ? '' : 'open'; ?>>
                    <summary><?php esc_html_e( 'Your own CSS', 'message-hook-customizer' ); ?></summary>
                    <textarea id="mhc-css" name="mhc[css]" rows="7" class="large-text code" spellcheck="false" aria-label="<?php esc_attr_e( 'Your own CSS', 'message-hook-customizer' ); ?>"><?php echo esc_textarea( $message['css'] ); ?></textarea>
                    <p class="description">
                        <?php
                        /* translators: %s: CSS class. */
                        printf( esc_html__( 'Use %s to style the message.', 'message-hook-customizer' ), '<code>.mhc-message' . ( 'new' === $id ? '' : '-' . esc_html( $id ) ) . '</code>' );
                        ?>
                    </p>
                </details>
            </div>

            <aside class="mhc-side">
                <div class="mhc-card">
                    <label class="mhc-switch"><input type="checkbox" name="mhc[enabled]" value="1" <?php checked( $message['enabled'] ); ?>> <?php esc_html_e( 'Show on my site', 'message-hook-customizer' ); ?></label>
                    <button class="button button-primary button-hero"><?php esc_html_e( 'Save message', 'message-hook-customizer' ); ?></button>
                </div>
                <div class="mhc-card">
                    <h2><?php esc_html_e( 'Preview', 'message-hook-customizer' ); ?></h2>
                    <iframe id="mhc-preview" sandbox="" title="<?php esc_attr_e( 'Message preview', 'message-hook-customizer' ); ?>"></iframe>
                </div>
            </aside>
        </form>
        <?php
    }
}

new MHC_Admin_Settings_Page();
