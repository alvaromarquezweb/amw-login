<?php
/**
 * AMW Login: login screen output (styles, heading, legal footer).
 *
 * Everything here is registered from login_init, so it only runs on wp-login.php
 * and never touches the rest of the site.
 *
 * @package AMW_Login
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'login_init', 'amw_login_init' );

/**
 * Registers every hook of the customised login screen.
 */
function amw_login_init() {
    if ( amw_login_preview_active() ) {
        amw_login_preview_boot();
    }
    add_action( 'login_enqueue_scripts', 'amw_login_estilos' );
    add_action( 'login_head', 'amw_login_dynamic_styles' );
    add_action( 'login_head', 'amw_login_theme_color', 1 );
    add_action( 'login_footer', 'amw_login_footer_legal' );
    add_filter( 'login_message', 'amw_login_heading' );

    add_filter( 'login_headerurl', 'amw_login_header_url' );
    add_filter( 'login_headertext', 'amw_login_header_text' );

    // The language switcher is hidden on purpose: the login keeps a clean, single-purpose look.
    add_filter( 'login_display_language_dropdown', '__return_false' );

    add_filter( 'login_body_class', 'amw_login_body_class' );

    // The core privacy policy link is removed from the login (the legal links of this
    // plugin replace it). Both filters are global by nature: registered outside
    // login_init they would strip the link across the whole site.
    add_filter( 'the_privacy_policy_link', '__return_empty_string', PHP_INT_MAX );
    add_filter( 'privacy_policy_url', '__return_empty_string', PHP_INT_MAX );

    // Shorten the username field label to just "User" / "Usuario".
    add_filter( 'gettext', 'amw_login_username_label', 20, 3 );

    // Tab title without the "WordPress" suffix.
    add_filter( 'login_title', 'amw_login_title', 10, 2 );
}

/**
 * Where the logo links to: the configured address, or the site home.
 * Filterable so other plugins can point it somewhere else per context.
 */
function amw_login_header_url() {
    $opts = amw_login_get_options();
    $url  = ! empty( $opts['logo_url'] ) ? $opts['logo_url'] : home_url( '/' );
    return apply_filters( 'amw_login_logo_link', $url );
}

/**
 * Text of the logo link (what screen readers announce): the site name.
 */
function amw_login_header_text() {
    return esc_html( get_bloginfo( 'name', 'display' ) );
}

/**
 * Browser tab title: "Page ‹ Site name", without WordPress' own suffix.
 *
 * @param string $login_title Full title built by core.
 * @param string $title       Page title only.
 */
function amw_login_title( $login_title, $title ) {
    return $title . ' ‹ ' . get_bloginfo( 'name', 'display' );
}

/**
 * Settings-page preview (administrators only, see amw_login_preview_active()).
 * The login screen is drawn as if nobody were signed in, so WordPress does not
 * redirect the administrator away from it. The real session is not touched:
 * only this request forgets it. The preview is also made non-interactive.
 */
function amw_login_preview_boot() {
    wp_set_current_user( 0 );
    foreach ( [ 'AUTH_COOKIE', 'SECURE_AUTH_COOKIE', 'LOGGED_IN_COOKIE' ] as $const ) {
        if ( defined( $const ) ) {
            unset( $_COOKIE[ constant( $const ) ] );
        }
    }
    add_action( 'login_head', function() {
        echo '<style>html{pointer-events:none}</style>';
        echo '<script>document.addEventListener("submit",function(e){e.preventDefault();},true);'
            // The settings page sends colour and radius changes here while they are being
            // edited, so they show at once without reloading this page.
            . 'window.addEventListener("message",function(e){var d=e.data;if(e.origin!==location.origin||!d||d.amwPv!=="vars"||!d.vars){return;}'
            . 'var ok=/^(#[0-9a-fA-F]{3,8}|rgba?\\([0-9., ]+\\)|[0-9]{1,2}px)$/;'
            . 'for(var k in d.vars){if(/^--amw-[a-z-]+$/.test(k)&&ok.test(d.vars[k])){document.documentElement.style.setProperty(k,d.vars[k]);}}});'
            . '</script>' . "\n";
    }, 99 );
}

/**
 * Optional heading shown above the form (via the login_message filter).
 */
function amw_login_heading( $message ) {
    $opts = amw_login_get_options();
    /**
     * Filters the heading text shown above the form. Lets other plugins (for
     * example amw-reservas) change it per context without coupling to this one.
     */
    $text = trim( (string) apply_filters( 'amw_login_heading_text', $opts['heading_text'] ) );
    /**
     * Optional notice above the form (for example "Your session has expired").
     * Other plugins hook amw_login_notice and return plain text; it is escaped here.
     */
    $notice = trim( (string) apply_filters( 'amw_login_notice', '' ) );

    $html = '';
    if ( '' !== $text ) {
        $html .= '<p class="amw-heading">' . esc_html( $text ) . '</p>';
    }
    if ( '' !== $notice ) {
        $html .= '<p class="message">' . esc_html( $notice ) . '</p>';
    }
    return $html . $message;
}

/**
 * <body> classes for the login: always the position, plus flags for an image
 * background and for the side panel (left/right only).
 */
function amw_login_body_class( $classes ) {
    $opts = amw_login_get_options();
    $pos  = in_array( $opts['layout'], [ 'left', 'center', 'right' ], true ) ? $opts['layout'] : 'center';

    $classes[] = 'amw-pos-' . $pos;

    if ( 'image' === $opts['bg_type'] && amw_login_bg_url() ) {
        $classes[] = 'amw-has-image';
        if ( 'none' === $opts['ov_type'] ) {
            $classes[] = 'amw-ov-none';
        }
    }
    if ( 'center' !== $pos ) {
        $classes[] = 'amw-has-panel';
    }
    if ( '1' === $opts['hide_backtoblog'] ) {
        $classes[] = 'amw-hide-backtoblog';
    }
    // Only on the login screen: on lostpassword, #nav is the "back to login" link.
    if ( '1' === $opts['hide_forgotpw'] && 'login' === amw_login_current_action() ) {
        $classes[] = 'amw-hide-forgotpw';
    }
    return $classes;
}

/**
 * Replaces the default "Username or Email Address" login label with a short
 * "User" (translated as "Usuario" in es_ES). Registered inside login_init, so
 * it only runs on the login screen. The field still accepts an email address
 * for login; only the label changes.
 */
function amw_login_username_label( $translated, $text, $domain ) {
    if ( 'default' === $domain && 'Username or Email Address' === $text ) {
        return __( 'User', 'amw-login' );
    }
    return $translated;
}

/**
 * Loads the login stylesheet (and the Shield one when Shield is active).
 * The per-site values are printed separately by amw_login_dynamic_styles().
 */
function amw_login_estilos() {
    $css_file = AMW_LOGIN_DIR . 'assets/css/login.css';
    $version  = file_exists( $css_file ) ? filemtime( $css_file ) : AMW_LOGIN_VERSION;
    wp_enqueue_style( 'amw-login', AMW_LOGIN_URL . 'assets/css/login.css', [], $version );

    // Styles for the two-factor screen of Shield Security, only when it is active.
    if ( amw_login_shield_active() ) {
        $shield_css = AMW_LOGIN_DIR . 'assets/css/login-shield.css';
        wp_enqueue_style(
            'amw-login-shield',
            AMW_LOGIN_URL . 'assets/css/login-shield.css',
            [ 'amw-login' ],
            file_exists( $shield_css ) ? filemtime( $shield_css ) : AMW_LOGIN_VERSION
        );
    }
}

/**
 * Whether Shield Security is active. The amw_login_load_shield_css filter can
 * force it on or off.
 */
function amw_login_shield_active() {
    return (bool) apply_filters( 'amw_login_load_shield_css', amw_core_detect( 'shield' ) );
}

/**
 * Colours the mobile browser bar (and an installed web app's status bar) with the
 * login page background, so the screen looks seamless on phones. Image backgrounds
 * use the panel colour, which is the solid base painted under the image.
 */
function amw_login_theme_color() {
    $opts  = amw_login_get_options();
    $color = ( 'image' === $opts['bg_type'] && amw_login_bg_url() )
        ? amw_login_css_color( $opts, 'panel_color' )
        : amw_login_css_color( $opts, 'bg_color1' );
    echo '<meta name="theme-color" content="' . esc_attr( $color ) . '">' . "\n";
}

/**
 * Current wp-login.php action (login, lostpassword, resetpass, register...).
 */
function amw_login_current_action() {
    $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
    return $action ?: 'login';
}

/**
 * Injects ONLY the per-site values: the :root CSS variables (colours, radius,
 * page background, panel, shadow, focus, and the image overlay/blur) plus the
 * logo rule. All structure lives in login.css and reads these variables.
 * Printed in login_head (priority 10), after login.css, so the values win.
 */
function amw_login_dynamic_styles() {
    $opts = amw_login_get_options();
    $logo = amw_login_logo_data();

    $bg_type   = in_array( $opts['bg_type'], [ 'solid', 'gradient', 'image' ], true ) ? $opts['bg_type'] : 'solid';
    $img_url   = ( 'image' === $bg_type ) ? amw_login_bg_url() : '';
    $has_image = ( '' !== $img_url );

    $bg1   = amw_login_css_color( $opts, 'bg_color1' );
    $bg2   = amw_login_css_color( $opts, 'bg_color2' );
    $bgang = max( 0, min( 360, (int) $opts['bg_angle'] ) );
    $panel = amw_login_css_color( $opts, 'panel_color' );
    $focus = amw_login_css_color( $opts, 'focus_color' );

    // Base page background: solid colour, gradient, or (for an image) the panel colour.
    if ( 'gradient' === $bg_type ) {
        $page_bg = sprintf( 'linear-gradient(%ddeg, %s, %s)', $bgang, $bg1, $bg2 );
    } else {
        $page_bg = $bg1;
    }
    if ( $has_image ) {
        $page_bg = $panel;
    }

    // Login box drop shadow.
    if ( '1' === $opts['shadow_on'] ) {
        $amt    = max( 0, min( 100, (int) $opts['shadow_amount'] ) );
        $shadow = sprintf(
            '0 %dpx %dpx %s',
            (int) round( $amt * 0.5 ),
            (int) round( $amt * 1.4 ),
            amw_login_hex_to_rgba( amw_login_css_color( $opts, 'shadow_color' ), 0.35 + $amt / 300 )
        );
    } else {
        $shadow = 'none';
    }

    // Overlay over the image (only when the overlay is not None).
    if ( $has_image ) {
        $ov_type = in_array( $opts['ov_type'], [ 'none', 'solid', 'gradient' ], true ) ? $opts['ov_type'] : 'solid';
        $overlay = '';
        if ( 'none' !== $ov_type ) {
            $ov1   = amw_login_css_color( $opts, 'ov_color1' );
            $ov2   = amw_login_css_color( $opts, 'ov_color2' );
            $ovang = max( 0, min( 360, (int) $opts['ov_angle'] ) );
            $ovop1 = max( 0, min( 100, (int) $opts['ov_opacity'] ) ) / 100;
            $ovop2 = max( 0, min( 100, (int) $opts['ov_opacity2'] ) ) / 100;
            if ( 'gradient' === $ov_type ) {
                $overlay = sprintf(
                    'linear-gradient(%ddeg, %s, %s)',
                    $ovang,
                    amw_login_hex_to_rgba( $ov1, $ovop1 ),
                    amw_login_hex_to_rgba( $ov2, $ovop2 )
                );
            } else {
                $r       = amw_login_hex_to_rgba( $ov1, $ovop1 );
                $overlay = sprintf( 'linear-gradient(%s, %s)', $r, $r );
            }
        }
    }
    ?>
    <style id="amw-login-dynamic">
        :root {
            --amw-bg:          <?php echo amw_login_css_color( $opts, 'color_bg' ); ?>;
            --amw-surface:     <?php echo amw_login_css_color( $opts, 'color_surface' ); ?>;
            --amw-surface-alt: <?php echo amw_login_css_color( $opts, 'color_surface_alt' ); ?>;
            --amw-input-bg:    <?php echo amw_login_css_color( $opts, 'color_input_bg' ); ?>;
            --amw-border:      <?php echo amw_login_css_color( $opts, 'color_border' ); ?>;
            --amw-text:        <?php echo amw_login_css_color( $opts, 'color_text' ); ?>;
            --amw-text-muted:  <?php echo amw_login_css_color( $opts, 'color_muted' ); ?>;
            --amw-accent:      <?php echo amw_login_css_color( $opts, 'color_accent' ); ?>;
            --amw-accent-fg:   <?php echo amw_login_css_color( $opts, 'color_accent_fg' ); ?>;
            --amw-radius:      <?php echo (int) $opts['radius']; ?>px;
            --amw-logo-width:  <?php echo (int) $logo['width']; ?>px;
            --amw-logo-height: <?php echo (int) $logo['height']; ?>px;
            --amw-page-bg:     <?php echo $page_bg; ?>;
            --amw-panel:       <?php echo $panel; ?>;
            --amw-shadow:      <?php echo $shadow; ?>;
            --amw-focus:       <?php echo $focus; ?>;
            --amw-focus-ring:  <?php echo amw_login_hex_to_rgba( $focus, 0.25 ); ?>;
            --amw-legal-size:  <?php echo max( 10, min( 14, (int) $opts['legal_size'] ) ); ?>px;
            --amw-legal-gap:   <?php echo max( 8, min( 40, (int) $opts['legal_gap'] ) ); ?>px;
            <?php if ( '1' === $opts['legal_color_custom'] ) : ?>
            --amw-legal-color: <?php echo amw_login_css_color( $opts, 'legal_color' ); ?>;
            <?php endif; ?>
            <?php if ( $has_image ) : ?>
            --amw-bg-image:    url('<?php echo esc_url( $img_url ); ?>');
            <?php
            // Lighter file for mobile (used only inside the mobile media query).
            $img_sm = amw_login_bg_url( 'large' );
            if ( $img_sm && $img_sm !== $img_url ) : ?>
            --amw-bg-image-sm: url('<?php echo esc_url( $img_sm ); ?>');
            <?php endif; ?>
            <?php if ( 'none' !== $ov_type ) : ?>
            --amw-overlay:     <?php echo $overlay; ?>;
            <?php endif; ?>
            --amw-blur:        <?php echo (int) $opts['blur']; ?>px;
            <?php endif; ?>
        }
        <?php if ( $logo['url'] ) : ?>
        .login h1 a {
            background-image: url("<?php echo ( 0 === strpos( $logo['url'], 'data:' ) ) ? $logo['url'] : esc_url( $logo['url'] ); ?>") !important;
        }
        <?php endif; ?>
    </style>
    <?php
    // Extra CSS from the settings (admin-only, sanitized on save).
    $custom = trim( $opts['custom_css'] );
    if ( '' !== $custom ) {
        echo "\n<style id=\"amw-login-custom\">\n" . $custom . "\n</style>\n";
    }
}


// ─────────────────────────────────────────────────────────────
// Legal footer
// ─────────────────────────────────────────────────────────────

/**
 * Prints the legal links (notice, privacy, cookies) under the login box. A link
 * with an empty address or label is skipped; relative addresses are resolved
 * against the site home.
 */
function amw_login_footer_legal() {
    $opts = amw_login_get_options();
    if ( '1' !== $opts['show_legal'] ) {
        return;
    }

    $links = [
        [ 'label' => $opts['legal_aviso_label'],      'url' => $opts['legal_aviso'] ],
        [ 'label' => $opts['legal_privacidad_label'], 'url' => $opts['legal_privacidad'] ],
        [ 'label' => $opts['legal_cookies_label'],    'url' => $opts['legal_cookies'] ],
    ];

    $target = ( '1' === $opts['legal_new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';

    $items = [];
    foreach ( $links as $link ) {
        if ( ! $link['url'] || ! $link['label'] ) {
            continue;
        }
        $href    = ( 0 === strpos( $link['url'], 'http' ) ) ? $link['url'] : home_url( $link['url'] );
        $items[] = '<a href="' . esc_url( $href ) . '"' . $target . '>' . esc_html( $link['label'] ) . '</a>';
    }

    if ( empty( $items ) ) {
        return;
    }

    // Separator as its own element, so the flex gap spaces it evenly on both sides.
    $seps = [ 'dot' => '&middot;', 'bar' => '|', 'slash' => '/', 'none' => '' ];
    $sep  = isset( $seps[ $opts['legal_sep'] ] ) ? $seps[ $opts['legal_sep'] ] : $seps['dot'];
    $glue = ( '' === $sep ) ? '' : '<span class="amw-legal-sep" aria-hidden="true">' . $sep . '</span>';

    echo '<p class="amw-legal-links">' . implode( $glue, $items ) . '</p>';
}
