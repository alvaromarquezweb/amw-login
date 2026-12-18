<?php
/**
 * AMW Login: admin settings page (AMW → AMW Login).
 *
 * @package AMW_Login
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( is_admin() ) {
    add_action( 'amw_core_register', 'amw_login_register_panel' );
    add_action( 'admin_init', 'amw_login_register_settings' );
    add_action( 'admin_enqueue_scripts', 'amw_login_admin_scripts' );
    add_action( 'admin_init', 'amw_login_register_transfer' );
    add_filter( 'plugin_action_links_' . AMW_LOGIN_BASENAME, 'amw_login_action_links' );
}

/**
 * Adds a "Settings" link on the plugins list row.
 */
function amw_login_action_links( $links ) {
    $link = '<a href="' . esc_url( amw_core_get_panel_url( 'amw-login' ) ) . '">' . esc_html__( 'Settings', 'amw-login' ) . '</a>';
    array_unshift( $links, $link );
    return $links;
}

/**
 * Registers the panel in the AMW menu. The Core adds the submenu entry and
 * redirects the old Settings URL to the new page.
 */
function amw_login_register_panel() {
    amw_core_register_plugin(
        'amw-login',
        [
            'name'            => __( 'AMW Login', 'amw-login' ),
            'version'         => AMW_LOGIN_VERSION,
            'description'     => __( 'Customises the WordPress login screen.', 'amw-login' ),
            'icon'            => 'dashicons-lock',
            'render_callback' => 'amw_login_settings_page',
            'legacy_url'      => 'options-general.php?page=amw-login-settings',
        ]
    );
}

function amw_login_register_settings() {
    register_setting( 'amw_login_group', 'amw_login_options', [
        'sanitize_callback' => 'amw_login_sanitize_options',
        'default'           => amw_login_defaults(),
    ] );
}

function amw_login_admin_scripts( $hook ) {
    if ( ! amw_core_is_plugin_screen( 'amw-login', $hook ) ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style( 'wp-color-picker' );

    $css = AMW_LOGIN_DIR . 'assets/css/admin-settings.css';
    wp_enqueue_style(
        'amw-login-admin',
        AMW_LOGIN_URL . 'assets/css/admin-settings.css',
        [ 'amw-core-admin' ],
        file_exists( $css ) ? filemtime( $css ) : AMW_LOGIN_VERSION
    );

    $js = AMW_LOGIN_DIR . 'assets/js/admin-settings.js';
    wp_enqueue_script(
        'amw-login-admin',
        AMW_LOGIN_URL . 'assets/js/admin-settings.js',
        [ 'amw-core-admin', 'jquery', 'wp-color-picker' ],
        file_exists( $js ) ? filemtime( $js ) : AMW_LOGIN_VERSION,
        true
    );

    // Translated strings for the script (kept translatable and JS-safe).
    wp_localize_script( 'amw-login-admin', 'amwLoginAdmin', [
        'logo' => [
            'frameTitle' => __( 'Select logo', 'amw-login' ),
            'frameBtn'   => __( 'Use this logo', 'amw-login' ),
            'select'     => __( 'Select logo', 'amw-login' ),
            'change'     => __( 'Change logo', 'amw-login' ),
            'remove'     => __( 'Remove', 'amw-login' ),
        ],
        'bg' => [
            'frameTitle' => __( 'Select background image', 'amw-login' ),
            'frameBtn'   => __( 'Use this image', 'amw-login' ),
            'select'     => __( 'Select image', 'amw-login' ),
            'change'     => __( 'Change image', 'amw-login' ),
            'remove'     => __( 'Remove', 'amw-login' ),
        ],
        'preview'      => [
            // The nonce lets an administrator render the login screen with unsaved values.
            'url'     => add_query_arg( 'amw_pvn', wp_create_nonce( 'amw_login_preview' ), wp_login_url() ),
            'expired' => __( 'The preview could not be loaded. Reload this page and try again.', 'amw-login' ),
        ],
    ] );
}

/**
 * Offer export and import of the settings through AMW Core.
 */
function amw_login_register_transfer() {
    amw_core_register_transfer(
        'amw-login',
        [
            'version'     => AMW_LOGIN_VERSION,
            'export'      => 'amw_login_export_settings',
            'import'      => 'amw_login_import_settings',
            'export_note' => __( 'The logo and the background image are not included: choose them again on each site.', 'amw-login' ),
        ]
    );
}

/**
 * Settings to export. The media IDs only mean something on this site.
 *
 * @return array
 */
function amw_login_export_settings() {
    return array_diff_key( amw_login_get_options(), [ 'logo_id' => 1, 'bg_id' => 1 ] );
}

/**
 * Save imported settings.
 *
 * @param array $settings Decoded settings.
 * @return bool False when they hold no known setting.
 */
function amw_login_import_settings( $settings ) {
    // Only a configuration that holds at least one known setting is accepted, so an
    // empty or unrelated JSON cannot reset everything to the defaults.
    if ( ! array_intersect_key( $settings, amw_login_defaults() ) ) {
        return false;
    }

    // The export leaves out the logo and background image: keep the ones set here.
    $current = get_option( 'amw_login_options', [] );
    $current = is_array( $current ) ? $current : [];
    foreach ( [ 'logo_id', 'bg_id' ] as $key ) {
        if ( ! array_key_exists( $key, $settings ) ) {
            $settings[ $key ] = isset( $current[ $key ] ) ? $current[ $key ] : '';
        }
    }
    update_option( 'amw_login_options', amw_login_sanitize_options( $settings ) );

    return true;
}


/**
 * One copyable shortcode example for the Shortcode tab.
 *
 * @param string $code Shortcode text (not translated).
 * @param string $note Optional explanation, already translated.
 */
function amw_login_doc_snippet( $code, $note = '' ) {
    ?>
    <div class="amw-snippet">
        <div class="amw-snippet-row">
            <code class="amw-snippet-code"><?php echo esc_html( $code ); ?></code>
            <button type="button" class="button amw-copy" data-amw-copy="<?php echo esc_attr( $code ); ?>" data-copied="<?php esc_attr_e( 'Copied', 'amw-login' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="amw-copy-label"><?php esc_html_e( 'Copy', 'amw-login' ); ?></span></button>
        </div>
        <?php if ( '' !== $note ) : ?>
            <p class="description"><?php echo esc_html( $note ); ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function amw_login_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $opts     = amw_login_get_options();
    $logo_id  = ! empty( $opts['logo_id'] ) ? (int) $opts['logo_id'] : 0;
    $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
    $bg_id    = ! empty( $opts['bg_id'] ) ? (int) $opts['bg_id'] : 0;
    $bg_url   = $bg_id ? wp_get_attachment_image_url( $bg_id, 'medium' ) : '';
    $presets  = amw_login_presets();

    // Initial labels for the logo buttons rendered on load. The rest of the
    // script strings are passed to admin-settings.js via wp_localize_script.
    $i18n = [
        'select' => __( 'Select logo', 'amw-login' ),
        'change' => __( 'Change logo', 'amw-login' ),
        'remove' => __( 'Remove', 'amw-login' ),
    ];
    ?>
    <?php
    amw_core_page_open(
        [
            'title'          => __( 'AMW Login', 'amw-login' ),
            'version'        => AMW_LOGIN_VERSION,
            'class'          => 'amw-login-wrap',
            'right_callback' => 'amw_login_header_actions',
        ]
    );
    ?>

        <aside class="amw-pv" id="amw-pv" aria-label="<?php esc_attr_e( 'Login screen preview', 'amw-login' ); ?>">
            <div class="amw-pv-bar">
                <strong><?php esc_html_e( 'Preview', 'amw-login' ); ?></strong>
                <div class="amw-pv-dev" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'amw-login' ); ?>">
                    <button type="button" class="button amw-pv-dev-btn is-on" data-amw-dev="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'amw-login' ); ?></button>
                    <button type="button" class="button amw-pv-dev-btn" data-amw-dev="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'amw-login' ); ?></button>
                </div>
                <button type="button" class="button amw-pv-close" id="amw-pv-close"><?php esc_html_e( 'Close', 'amw-login' ); ?></button>
            </div>
            <div class="amw-pv-stage" id="amw-pv-stage">
                <iframe class="amw-pv-frame" title="<?php esc_attr_e( 'Login screen preview', 'amw-login' ); ?>" tabindex="-1"></iframe>
                <iframe class="amw-pv-frame" title="<?php esc_attr_e( 'Login screen preview', 'amw-login' ); ?>" tabindex="-1"></iframe>
                <p class="amw-pv-note" id="amw-pv-note" hidden></p>
            </div>
        </aside>

        <div class="amw-core-layout">
        <nav class="nav-tab-wrapper amw-core-tabs" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e( 'Settings sections', 'amw-login' ); ?>">
            <a href="#" class="nav-tab nav-tab-active" data-amw-tab="diseno" id="amw-tab-diseno" role="tab" aria-controls="amw-panel-diseno" aria-selected="true" tabindex="0"><?php esc_html_e( 'Design', 'amw-login' ); ?></a>
            <a href="#" class="nav-tab" data-amw-tab="fondo" id="amw-tab-fondo" role="tab" aria-controls="amw-panel-fondo" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Background', 'amw-login' ); ?></a>
            <a href="#" class="nav-tab" data-amw-tab="contenido" id="amw-tab-contenido" role="tab" aria-controls="amw-panel-contenido" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Content', 'amw-login' ); ?></a>
            <a href="#" class="nav-tab" data-amw-tab="shortcode" id="amw-tab-shortcode" role="tab" aria-controls="amw-panel-shortcode" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Shortcode', 'amw-login' ); ?></a>
        </nav>

        <div class="amw-core-content">
        <form method="post" action="options.php">
            <?php settings_fields( 'amw_login_group' ); ?>

            <div class="amw-core-panel amw-core-active" data-amw-panel="diseno" id="amw-panel-diseno" role="tabpanel" aria-labelledby="amw-tab-diseno" tabindex="0">
            <h2><?php esc_html_e( 'Logo', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Login logo', 'amw-login' ); ?></th>
                    <td>
                        <input type="hidden" id="amw_logo_id" name="amw_login_options[logo_id]" value="<?php echo esc_attr( $logo_id ?: '' ); ?>">

                        <div id="amw-logo-preview" style="margin-bottom:10px;">
                            <?php if ( $logo_url ) : ?>
                                <img src="<?php echo esc_url( $logo_url ); ?>" style="max-width:200px; max-height:80px; display:block; background:#111; padding:8px; border-radius:4px;">
                            <?php endif; ?>
                        </div>

                        <button type="button" class="button" id="amw-logo-upload">
                            <?php echo esc_html( $logo_id ? $i18n['change'] : $i18n['select'] ); ?>
                        </button>
                        <?php if ( $logo_id ) : ?>
                            <button type="button" class="button" id="amw-logo-remove" style="margin-left:6px;">
                                <?php echo esc_html( $i18n['remove'] ); ?>
                            </button>
                        <?php endif; ?>

                        <p class="description" style="margin-top:8px;">
                            <?php esc_html_e( 'If you do not select a logo, the Customizer logo (Site Identity) is used. If there is none either, the plugin fallback logo is shown.', 'amw-login' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="amw_logo_url"><?php esc_html_e( 'Logo link', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="url" id="amw_logo_url" name="amw_login_options[logo_url]" value="<?php echo esc_attr( $opts['logo_url'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" style="width:360px;">
                        <p class="description"><?php esc_html_e( 'Where the logo links to. Leave empty to use the site home.', 'amw-login' ); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Color palette', 'amw-login' ); ?></h2>
            <p class="amw-presets">
                <strong><?php esc_html_e( 'Presets:', 'amw-login' ); ?></strong>
                <?php foreach ( $presets as $id => $preset ) : ?>
                    <?php $preset_values = array_merge( $preset['colors'], isset( $preset['settings'] ) ? $preset['settings'] : [] ); ?>
                    <button type="button" class="button amw-preset" data-colors="<?php echo esc_attr( wp_json_encode( $preset_values ) ); ?>">
                        <?php echo esc_html( $preset['label'] ); ?>
                    </button>
                <?php endforeach; ?>
                <span class="description"><?php esc_html_e( 'Fills the colors below. Remember to save.', 'amw-login' ); ?></span>
            </p>
            <table class="form-table" role="presentation">
                <?php foreach ( amw_login_color_keys() as $key => $label ) : ?>
                    <tr class="amw-row-half">
                        <th scope="row">
                            <label for="amw_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
                        </th>
                        <td>
                            <input type="text" class="amw-color-field" id="amw_<?php echo esc_attr( $key ); ?>" name="amw_login_options[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $opts[ $key ] ); ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <h2><?php esc_html_e( 'Login box', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr class="amw-core-row-bool">
                    <th scope="row"><?php esc_html_e( 'Shadow', 'amw-login' ); ?></th>
                    <td>
                        <label><input type="checkbox" id="amw_shadow_on" name="amw_login_options[shadow_on]" value="1" <?php checked( $opts['shadow_on'], '1' ); ?>> <?php esc_html_e( 'Shadow', 'amw-login' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="amw_shadow_amount"><?php esc_html_e( 'Shadow amount', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="range" id="amw_shadow_amount" name="amw_login_options[shadow_amount]" min="0" max="100" step="1" value="<?php echo esc_attr( (int) $opts['shadow_amount'] ); ?>" style="vertical-align:middle; width:220px;" oninput="document.getElementById('amw_shadow_val').textContent = this.value;">
                        <code id="amw_shadow_val" style="margin-left:8px;"><?php echo esc_html( (int) $opts['shadow_amount'] ); ?></code>
                    </td>
                </tr>
                <tr class="amw-row-half">
                    <th scope="row"><label for="amw_shadow_color"><?php esc_html_e( 'Shadow color', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="text" class="amw-color-field" id="amw_shadow_color" name="amw_login_options[shadow_color]" value="<?php echo esc_attr( $opts['shadow_color'] ); ?>">
                    </td>
                </tr>
                <tr class="amw-row-half">
                    <th scope="row"><label for="amw_focus_color"><?php esc_html_e( 'Selected field color', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="text" class="amw-color-field" id="amw_focus_color" name="amw_login_options[focus_color]" value="<?php echo esc_attr( $opts['focus_color'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Border and glow color of the focused input.', 'amw-login' ); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Interface options', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="amw_radius"><?php esc_html_e( 'Corner radius', 'amw-login' ); ?></label>
                    </th>
                    <td>
                        <input
                            type="range"
                            id="amw_radius"
                            name="amw_login_options[radius]"
                            min="0"
                            max="24"
                            step="1"
                            value="<?php echo esc_attr( $opts['radius'] ); ?>"
                            style="vertical-align:middle; width:220px;"
                            oninput="document.getElementById('amw_radius_val').textContent = this.value + ' px';"
                        >
                        <code id="amw_radius_val" style="margin-left:8px;"><?php echo esc_html( $opts['radius'] ); ?> px</code>
                        <p class="description">
                            <?php esc_html_e( 'From 0 (square corners) to 24. Fields and the button use a slightly smaller radius so the box stays balanced.', 'amw-login' ); ?>
                        </p>
                    </td>
                </tr>
                <tr class="amw-core-row-bool">
                    <th scope="row"><?php esc_html_e( 'Hide "Go to [site]"', 'amw-login' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="amw_login_options[hide_backtoblog]" value="1" <?php checked( $opts['hide_backtoblog'], '1' ); ?>> <?php esc_html_e( 'Hide "Go to [site]"', 'amw-login' ); ?></label>
                    </td>
                </tr>
                <tr class="amw-core-row-bool">
                    <th scope="row"><?php esc_html_e( 'Hide "Lost your password?"', 'amw-login' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="amw_login_options[hide_forgotpw]" value="1" <?php checked( $opts['hide_forgotpw'], '1' ); ?>> <?php esc_html_e( 'Hide "Lost your password?"', 'amw-login' ); ?></label>
                        <p class="description">
                            <?php esc_html_e( 'Only hides the link on the login screen. Password recovery still works via direct URL.', 'amw-login' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
            </div>

            <div class="amw-core-panel" data-amw-panel="fondo" id="amw-panel-fondo" role="tabpanel" aria-labelledby="amw-tab-fondo" tabindex="0">
            <h2><?php esc_html_e( 'Form position', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Position', 'amw-login' ); ?></th>
                    <td>
                        <?php
                        $layouts = [
                            'left'   => __( 'Left', 'amw-login' ),
                            'center' => __( 'Center', 'amw-login' ),
                            'right'  => __( 'Right', 'amw-login' ),
                        ];
                        foreach ( $layouts as $val => $label ) : ?>
                            <label style="display:inline-block; margin-right:16px;">
                                <input type="radio" class="amw-pos-radio" name="amw_login_options[layout]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $opts['layout'], $val ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description">
                            <?php esc_html_e( 'Where the login sits. In left and right, an image (if set) shows on the opposite side and a solid panel sits behind the form. Center has no panel. On mobile the form is always centered.', 'amw-login' ); ?>
                        </p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Background', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Type', 'amw-login' ); ?></th>
                    <td>
                        <?php
                        $bg_types = [
                            'solid'    => __( 'Solid color', 'amw-login' ),
                            'gradient' => __( 'Gradient', 'amw-login' ),
                            'image'    => __( 'Image', 'amw-login' ),
                        ];
                        foreach ( $bg_types as $val => $label ) : ?>
                            <label style="display:inline-block; margin-right:16px;">
                                <input type="radio" class="amw-bg-type" name="amw_login_options[bg_type]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $opts['bg_type'], $val ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>

                <tr class="amw-bg-fill">
                    <th scope="row"><label for="amw_bg_color1"><?php esc_html_e( 'Color / start', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="text" class="amw-color-field" id="amw_bg_color1" name="amw_login_options[bg_color1]" value="<?php echo esc_attr( $opts['bg_color1'] ); ?>">
                    </td>
                </tr>
                <tr class="amw-bg-grad">
                    <th scope="row"><?php esc_html_e( 'Gradient end & angle', 'amw-login' ); ?></th>
                    <td>
                        <span style="margin-right:16px;"><?php esc_html_e( 'End', 'amw-login' ); ?>
                            <input type="text" class="amw-color-field" id="amw_bg_color2" name="amw_login_options[bg_color2]" value="<?php echo esc_attr( $opts['bg_color2'] ); ?>"></span>
                        <label><?php esc_html_e( 'Angle', 'amw-login' ); ?>
                            <input type="number" name="amw_login_options[bg_angle]" min="0" max="360" step="1" value="<?php echo esc_attr( (int) $opts['bg_angle'] ); ?>" style="width:80px;">&deg;</label>
                    </td>
                </tr>

                <tr class="amw-bg-image">
                    <th scope="row"><?php esc_html_e( 'Image', 'amw-login' ); ?></th>
                    <td>
                        <input type="hidden" id="amw_bg_id" name="amw_login_options[bg_id]" value="<?php echo esc_attr( $bg_id ?: '' ); ?>">
                        <div id="amw-bg-preview" style="margin-bottom:10px;">
                            <?php if ( $bg_url ) : ?>
                                <img src="<?php echo esc_url( $bg_url ); ?>" style="max-width:280px; max-height:120px; display:block; border-radius:4px;">
                            <?php endif; ?>
                        </div>
                        <button type="button" class="button" id="amw-bg-upload"><?php echo esc_html( $bg_id ? __( 'Change image', 'amw-login' ) : __( 'Select image', 'amw-login' ) ); ?></button>
                        <?php if ( $bg_id ) : ?>
                            <button type="button" class="button" id="amw-bg-remove" style="margin-left:6px;"><?php esc_html_e( 'Remove', 'amw-login' ); ?></button>
                        <?php endif; ?>
                        <p class="description" style="margin-top:8px;"><?php esc_html_e( 'Use a light image: the login screen is not cached and loads fully on every visit.', 'amw-login' ); ?></p>
                    </td>
                </tr>
                <tr class="amw-bg-image">
                    <th scope="row"><label for="amw_blur"><?php esc_html_e( 'Image blur', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="range" id="amw_blur" name="amw_login_options[blur]" min="0" max="20" step="1" value="<?php echo esc_attr( (int) $opts['blur'] ); ?>" style="vertical-align:middle; width:220px;" oninput="document.getElementById('amw_blur_val').textContent = this.value + ' px';">
                        <code id="amw_blur_val" style="margin-left:8px;"><?php echo esc_html( (int) $opts['blur'] ); ?> px</code>
                        <p class="description"><?php esc_html_e( 'From 0 (no blur) to 20. Combined with the overlay it gives a frosted-glass effect and improves legibility over busy photos.', 'amw-login' ); ?></p>
                    </td>
                </tr>
                <tr class="amw-bg-image">
                    <th scope="row"><?php esc_html_e( 'Overlay', 'amw-login' ); ?></th>
                    <td>
                        <?php
                        $ov_types = [ 'none' => __( 'None', 'amw-login' ), 'solid' => __( 'Solid color', 'amw-login' ), 'gradient' => __( 'Gradient', 'amw-login' ) ];
                        foreach ( $ov_types as $val => $label ) : ?>
                            <label style="display:inline-block; margin-right:16px;">
                                <input type="radio" class="amw-ov-type" name="amw_login_options[ov_type]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $opts['ov_type'], $val ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr class="amw-bg-image amw-ov-on">
                    <th scope="row"><label for="amw_ov_color1"><?php esc_html_e( 'Color / start', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="text" class="amw-color-field" id="amw_ov_color1" name="amw_login_options[ov_color1]" value="<?php echo esc_attr( $opts['ov_color1'] ); ?>">
                    </td>
                </tr>
                <tr class="amw-bg-image amw-ov-grad">
                    <th scope="row"><?php esc_html_e( 'Gradient end & angle', 'amw-login' ); ?></th>
                    <td>
                        <span style="margin-right:16px;"><?php esc_html_e( 'End', 'amw-login' ); ?>
                            <input type="text" class="amw-color-field" id="amw_ov_color2" name="amw_login_options[ov_color2]" value="<?php echo esc_attr( $opts['ov_color2'] ); ?>"></span>
                        <label><?php esc_html_e( 'Angle', 'amw-login' ); ?>
                            <input type="number" name="amw_login_options[ov_angle]" min="0" max="360" step="1" value="<?php echo esc_attr( (int) $opts['ov_angle'] ); ?>" style="width:80px;">&deg;</label>
                    </td>
                </tr>
                <tr class="amw-bg-image amw-ov-on">
                    <th scope="row"><label for="amw_ov_opacity"><?php esc_html_e( 'Overlay opacity', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="range" id="amw_ov_opacity" name="amw_login_options[ov_opacity]" min="0" max="100" step="1" value="<?php echo esc_attr( (int) $opts['ov_opacity'] ); ?>" style="vertical-align:middle; width:220px;" oninput="document.getElementById('amw_ov_val').textContent = this.value + ' %';">
                        <code id="amw_ov_val" style="margin-left:8px;"><?php echo esc_html( (int) $opts['ov_opacity'] ); ?> %</code>
                    </td>
                </tr>
                <tr class="amw-bg-image amw-ov-grad">
                    <th scope="row"><label for="amw_ov_opacity2"><?php esc_html_e( 'End opacity', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="range" id="amw_ov_opacity2" name="amw_login_options[ov_opacity2]" min="0" max="100" step="1" value="<?php echo esc_attr( (int) $opts['ov_opacity2'] ); ?>" style="vertical-align:middle; width:220px;" oninput="document.getElementById('amw_ov_val2').textContent = this.value + ' %';">
                        <code id="amw_ov_val2" style="margin-left:8px;"><?php echo esc_html( (int) $opts['ov_opacity2'] ); ?> %</code>
                        <p class="description"><?php esc_html_e( 'Opacity at the end of the gradient. Lower it to fade the overlay to transparent.', 'amw-login' ); ?></p>
                    </td>
                </tr>
            </table>

            <div id="amw-panel-section">

            <h2><?php esc_html_e( 'Panel behind the login', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="amw_panel_color"><?php esc_html_e( 'Color', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="text" class="amw-color-field" id="amw_panel_color" name="amw_login_options[panel_color]" value="<?php echo esc_attr( $opts['panel_color'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Solid color behind the form. Shown only in the left and right positions.', 'amw-login' ); ?></p>
                    </td>
                </tr>
            </table>
            </div>
            </div>

            <div class="amw-core-panel" data-amw-panel="contenido" id="amw-panel-contenido" role="tabpanel" aria-labelledby="amw-tab-contenido" tabindex="0">
            <h2><?php esc_html_e( 'Heading text', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="amw_heading_text"><?php esc_html_e( 'Text above the form', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="text" id="amw_heading_text" name="amw_login_options[heading_text]" value="<?php echo esc_attr( $opts['heading_text'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Welcome to Client Name', 'amw-login' ); ?>" style="width:100%; max-width:420px;">
                        <p class="description"><?php esc_html_e( 'Optional. Shown between the logo and the form. Leave empty to hide it.', 'amw-login' ); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Extra CSS', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="amw_custom_css"><?php esc_html_e( 'Custom CSS for the login', 'amw-login' ); ?></label></th>
                    <td>
                        <textarea id="amw_custom_css" name="amw_login_options[custom_css]" rows="8" class="large-text code" placeholder=".login h1 a { ... }"><?php echo esc_textarea( $opts['custom_css'] ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'Injected only on the login screen, after the plugin styles. For per-site tweaks without editing files.', 'amw-login' ); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Legal links in the login footer', 'amw-login' ); ?></h2>
            <table class="form-table" role="presentation">
                <tr class="amw-core-row-bool">
                    <th scope="row"><?php esc_html_e( 'Show legal links', 'amw-login' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="amw_login_options[show_legal]" value="1" <?php checked( $opts['show_legal'], '1' ); ?>> <?php esc_html_e( 'Show legal links', 'amw-login' ); ?></label>
                    </td>
                </tr>
                <?php
                $legal_fields = [
                    'aviso'      => __( 'Legal notice', 'amw-login' ),
                    'privacidad' => __( 'Privacy policy', 'amw-login' ),
                    'cookies'    => __( 'Cookie policy', 'amw-login' ),
                ];
                foreach ( $legal_fields as $key => $default_label ) :
                    $url_key   = 'legal_' . $key;
                    $label_key = 'legal_' . $key . '_label';
                    ?>
                    <tr>
                        <th scope="row"><?php echo esc_html( $default_label ); ?></th>
                        <td>
                            <input type="text" name="amw_login_options[<?php echo esc_attr( $label_key ); ?>]" value="<?php echo esc_attr( $opts[ $label_key ] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $default_label ); ?>" style="width:180px;">
                            <input type="text" name="amw_login_options[<?php echo esc_attr( $url_key ); ?>]" value="<?php echo esc_attr( $opts[ $url_key ] ); ?>" class="regular-text" placeholder="/page-url/" style="width:260px; margin-left:8px;">
                            <p class="description"><?php esc_html_e( 'Link text · Page URL', 'amw-login' ); ?></p>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Separator', 'amw-login' ); ?></th>
                    <td>
                        <?php
                        $legal_seps = [
                            'dot'   => '&middot;',
                            'bar'   => '|',
                            'slash' => '/',
                            'none'  => esc_html__( 'None', 'amw-login' ),
                        ];
                        foreach ( $legal_seps as $val => $label ) : ?>
                            <label style="display:inline-block; margin-right:16px;">
                                <input type="radio" name="amw_login_options[legal_sep]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $opts['legal_sep'], $val ); ?>>
                                <?php echo $label; // Static markup or escaped above. ?>
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="amw_legal_size"><?php esc_html_e( 'Text size', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="range" id="amw_legal_size" name="amw_login_options[legal_size]" min="10" max="14" step="1" value="<?php echo esc_attr( (int) $opts['legal_size'] ); ?>" style="vertical-align:middle; width:220px;" oninput="document.getElementById('amw_legal_size_val').textContent = this.value + ' px';">
                        <code id="amw_legal_size_val" style="margin-left:8px;"><?php echo esc_html( (int) $opts['legal_size'] ); ?> px</code>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="amw_legal_color"><?php esc_html_e( 'Color', 'amw-login' ); ?></label></th>
                    <td>
                        <label style="display:block; margin-bottom:8px;">
                            <input type="checkbox" name="amw_login_options[legal_color_custom]" value="1" <?php checked( $opts['legal_color_custom'], '1' ); ?>>
                            <?php esc_html_e( 'Use a custom color', 'amw-login' ); ?>
                        </label>
                        <input type="text" class="amw-color-field" id="amw_legal_color" name="amw_login_options[legal_color]" value="<?php echo esc_attr( $opts['legal_color'] ); ?>">
                        <p class="description"><?php esc_html_e( 'When unchecked, the links use the secondary text color of the palette.', 'amw-login' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="amw_legal_gap"><?php esc_html_e( 'Distance from the box', 'amw-login' ); ?></label></th>
                    <td>
                        <input type="range" id="amw_legal_gap" name="amw_login_options[legal_gap]" min="8" max="40" step="1" value="<?php echo esc_attr( (int) $opts['legal_gap'] ); ?>" style="vertical-align:middle; width:220px;" oninput="document.getElementById('amw_legal_gap_val').textContent = this.value + ' px';">
                        <code id="amw_legal_gap_val" style="margin-left:8px;"><?php echo esc_html( (int) $opts['legal_gap'] ); ?> px</code>
                    </td>
                </tr>
                <tr class="amw-core-row-bool">
                    <th scope="row"><?php esc_html_e( 'Open in a new tab', 'amw-login' ); ?></th>
                    <td>
                        <input type="hidden" name="amw_login_options[legal_new_tab]" value="0">
                        <label>
                            <input type="checkbox" name="amw_login_options[legal_new_tab]" value="1" <?php checked( $opts['legal_new_tab'], '1' ); ?>>
                            <?php esc_html_e( 'Open the legal pages in a new tab', 'amw-login' ); ?>
                        </label>
                    </td>
                </tr>
            </table>
            </div>

        <div class="amw-core-panel" data-amw-panel="shortcode" id="amw-panel-shortcode" role="tabpanel" aria-labelledby="amw-tab-shortcode" tabindex="0">
        <h2><?php esc_html_e( 'Login form shortcode', 'amw-login' ); ?></h2>
        <p class="description amw-core-intro">
            <?php esc_html_e( 'Place a login form on any page, post or widget with [amw_login]. It uses the palette of this plugin and signs in through the WordPress login, so two-factor and security plugins keep working.', 'amw-login' ); ?>
        </p>

        <table class="form-table amw-sc-toggle" role="presentation">
            <tr class="amw-core-row-bool">
                <th scope="row"><?php esc_html_e( 'Enable shortcode', 'amw-login' ); ?></th>
                <td>
                    <input type="hidden" name="amw_login_options[shortcode_on]" value="0">
                    <label>
                        <input type="checkbox" id="amw_shortcode_on" name="amw_login_options[shortcode_on]" value="1" <?php checked( $opts['shortcode_on'], '1' ); ?>>
                        <?php esc_html_e( 'Allow the [amw_login] shortcode on this site', 'amw-login' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'When off, the shortcode prints nothing and its styles are not loaded. The guide below stays available.', 'amw-login' ); ?></p>
                    <p class="description amw-sc-off"<?php echo '1' === $opts['shortcode_on'] ? ' hidden' : ''; ?>><?php esc_html_e( 'The shortcode is off. Pages that use it will show nothing until you turn it on and save.', 'amw-login' ); ?></p>
                </td>
            </tr>
        </table>

        <div class="amw-login-docs">
            <section class="amw-core-card">
                <h3><?php esc_html_e( 'Basic use', 'amw-login' ); ?></h3>
                <p class="description"><?php esc_html_e( 'Paste it in a page, a post or a Shortcode block. Visitors see the form and logged-in users see a short message.', 'amw-login' ); ?></p>
                <?php amw_login_doc_snippet( '[amw_login]', '' ); ?>
            </section>

            <section class="amw-core-card">
                <h3><?php esc_html_e( 'Options', 'amw-login' ); ?></h3>
                <div class="amw-doc-scroll">
                <table class="amw-doc-table">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e( 'Option', 'amw-login' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Values', 'amw-login' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Default', 'amw-login' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'What it does', 'amw-login' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>redirect</code></td>
                            <td><code>admin</code>, <code>home</code>, <?php esc_html_e( 'a path such as', 'amw-login' ); ?> <code>/my-account/</code> <?php esc_html_e( 'or an address of this site', 'amw-login' ); ?></td>
                            <td><?php esc_html_e( 'The current page', 'amw-login' ); ?></td>
                            <td><?php esc_html_e( 'Where the user lands after logging in.', 'amw-login' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>remember</code></td>
                            <td><code>1</code>, <code>0</code></td>
                            <td><code>1</code></td>
                            <td><?php esc_html_e( 'Shows or hides the "Remember me" checkbox.', 'amw-login' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>lost_password</code></td>
                            <td><code>1</code>, <code>0</code></td>
                            <td><code>1</code></td>
                            <td><?php esc_html_e( 'Shows or hides the "Forgot your password?" link.', 'amw-login' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>button</code></td>
                            <td><?php esc_html_e( 'Any text', 'amw-login' ); ?></td>
                            <td><?php esc_html_e( 'Log in', 'amw-login' ); ?></td>
                            <td><?php esc_html_e( 'Text of the submit button.', 'amw-login' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>logged_in</code></td>
                            <td><code>message</code>, <code>hide</code></td>
                            <td><code>message</code></td>
                            <td><?php esc_html_e( 'What logged-in users see: a short message with Continue and Log out links, or nothing.', 'amw-login' ); ?></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </section>

            <section class="amw-core-card">
                <h3><?php esc_html_e( 'Examples', 'amw-login' ); ?></h3>
                <?php
                amw_login_doc_snippet( '[amw_login redirect="admin"]', __( 'After logging in, the user goes to the WordPress dashboard.', 'amw-login' ) );
                amw_login_doc_snippet( '[amw_login redirect="/my-account/"]', __( 'After logging in, the user goes to a page of this site. Start the path with a slash.', 'amw-login' ) );
                amw_login_doc_snippet( '[amw_login button="Acceder" remember="0"]', __( 'Custom button text and no "Remember me" checkbox.', 'amw-login' ) );
                amw_login_doc_snippet( '[amw_login logged_in="hide"]', __( 'Logged-in users see nothing, handy for a header or a sidebar.', 'amw-login' ) );
                ?>
            </section>

            <section class="amw-core-card">
                <h3><?php esc_html_e( 'Good to know', 'amw-login' ); ?></h3>
                <ul class="amw-doc-list">
                    <li><?php esc_html_e( 'A redirect_to value in the page address wins over the redirect option, so a link like /login/?redirect_to=/bookings/ keeps working.', 'amw-login' ); ?></li>
                    <li><?php esc_html_e( 'Only addresses of this site are accepted. An external address is ignored and the current page is used instead.', 'amw-login' ); ?></li>
                    <li><?php esc_html_e( 'A wrong password brings the user back to the same page with an error message.', 'amw-login' ); ?></li>
                    <li><?php esc_html_e( 'If the account uses two-factor authentication, the second step appears on the WordPress login screen.', 'amw-login' ); ?></li>
                    <li><?php esc_html_e( 'Colours and corner radius follow the palette set in this plugin.', 'amw-login' ); ?></li>
                </ul>
            </section>
        </div>
        </div>

            <div class="amw-core-submit"><?php submit_button(); ?></div>
        </form>


        </div><!-- .amw-core-content -->
        </div><!-- .amw-core-layout -->
    <?php
    amw_core_page_close();
}

/**
 * Prints the right side of the panel header: the live preview toggle.
 */
function amw_login_header_actions() {
    ?>
    <button type="button" class="button amw-pv-toggle" id="amw-pv-toggle" aria-expanded="false" aria-controls="amw-pv">
        <span class="dashicons dashicons-visibility" aria-hidden="true"></span>
        <?php esc_html_e( 'Preview', 'amw-login' ); ?>
    </button>
    <?php
}
