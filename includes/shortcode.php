<?php
/**
 * AMW Login: [amw_login] shortcode.
 *
 * Prints the login form inside any page, styled with the plugin palette. The form
 * is only a front door: it is sent to the standard WordPress login (wp-login.php),
 * so authentication, two-factor plugins, password recovery and the other
 * protections keep working exactly as on the normal login screen.
 *
 * @package AMW_Login
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_shortcode( 'amw_login', 'amw_login_shortcode' );

// Late on purpose: the handler ends the request with a redirect, so it must run
// after the other plugins that count failed logins (security and lockout plugins).
add_action( 'wp_login_failed', 'amw_login_shortcode_failed', PHP_INT_MAX, 2 );

/**
 * Is the shortcode switched on in the settings?
 */
function amw_login_shortcode_enabled() {
    $opts = amw_login_get_options();
    return '0' !== (string) $opts['shortcode_on'];
}

/**
 * Registers the form stylesheet the first time a form is printed, so pages
 * without the shortcode do not pay anything for it.
 */
function amw_login_shortcode_register_assets() {
    if ( wp_style_is( 'amw-login-form', 'registered' ) ) {
        return;
    }
    $file = AMW_LOGIN_DIR . 'assets/css/shortcode.css';
    wp_register_style(
        'amw-login-form',
        AMW_LOGIN_URL . 'assets/css/shortcode.css',
        [],
        file_exists( $file ) ? filemtime( $file ) : AMW_LOGIN_VERSION
    );
}

/**
 * Where to send the visitor after logging in. In order of priority:
 *  1. a redirect_to value in the page URL (so other plugins can send people here),
 *  2. the shortcode's redirect="" attribute: a path (/mi-cuenta/), a full address
 *     of this site, or the words "admin" and "home",
 *  3. the page that holds the form.
 * Anything that points to another site is discarded.
 */
function amw_login_shortcode_destination( $attr ) {
    $target = '';

    if ( isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ) {
        $target = wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' );
    }

    if ( '' === $target ) {
        $value = trim( (string) $attr );
        if ( 'admin' === $value ) {
            $target = admin_url();
        } elseif ( 'home' === $value ) {
            $target = home_url( '/' );
        } elseif ( '' !== $value ) {
            if ( 0 === strpos( $value, '/' ) && 0 !== strpos( $value, '//' ) ) {
                $value = home_url( $value );
            }
            $target = wp_validate_redirect( esc_url_raw( $value ), '' );
        }
    }

    if ( '' === $target ) {
        $target = is_singular() ? get_permalink() : home_url( '/' );
    }

    return $target;
}

/**
 * [amw_login redirect="/mi-cuenta/" remember="1" lost_password="1" button="Acceder" logged_in="message"]
 */
function amw_login_shortcode( $atts ) {
    if ( ! amw_login_shortcode_enabled() ) {
        return '';
    }

    static $count = 0;
    ++$count;

    $atts = shortcode_atts(
        [
            'redirect'      => '',
            'remember'      => '1',
            'lost_password' => '1',
            'button'        => '',
            'logged_in'     => 'message', // message | hide
        ],
        $atts,
        'amw_login'
    );

    $destination = amw_login_shortcode_destination( $atts['redirect'] );

    amw_login_shortcode_register_assets();
    wp_enqueue_style( 'amw-login-form' );
    if ( 1 === $count ) {
        wp_add_inline_style( 'amw-login-form', amw_login_shortcode_vars_css() );
    }

    // Already signed in: a short message (or nothing) instead of the form.
    if ( is_user_logged_in() ) {
        if ( 'hide' === $atts['logged_in'] ) {
            return '';
        }
        ob_start();
        ?>
        <div class="amw-login-form amw-login-form--in">
            <p class="amw-login-form__msg"><?php esc_html_e( 'You are already logged in.', 'amw-login' ); ?></p>
            <p class="amw-login-form__links">
                <a href="<?php echo esc_url( $destination ); ?>"><?php esc_html_e( 'Continue', 'amw-login' ); ?></a>
                <span aria-hidden="true">&middot;</span>
                <a href="<?php echo esc_url( wp_logout_url( is_singular() ? get_permalink() : home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'amw-login' ); ?></a>
            </p>
        </div>
        <?php
        return ob_get_clean();
    }

    $show_remember = ! in_array( strtolower( (string) $atts['remember'] ), [ '0', 'no', 'false' ], true );
    $show_lost     = ! in_array( strtolower( (string) $atts['lost_password'] ), [ '0', 'no', 'false' ], true );
    $button        = '' !== trim( (string) $atts['button'] ) ? $atts['button'] : __( 'Log in', 'amw-login' );
    $uid           = 'amw-lf-' . $count;
    $failed        = isset( $_GET['amw_login_error'] ) && is_string( $_GET['amw_login_error'] )
        ? sanitize_key( wp_unslash( $_GET['amw_login_error'] ) )
        : '';

    ob_start();
    ?>
    <div class="amw-login-form">
        <?php if ( '' !== $failed ) : ?>
            <p class="amw-login-form__error" role="alert">
                <?php
                if ( 'other' === $failed ) {
                    esc_html_e( 'The login could not be completed. Try again in a few minutes.', 'amw-login' );
                } else {
                    esc_html_e( 'The credentials you entered are not correct.', 'amw-login' );
                }
                ?>
            </p>
        <?php endif; ?>
        <form class="amw-login-form__form" method="post" action="<?php echo esc_url( site_url( 'wp-login.php', 'login_post' ) ); ?>">
            <p>
                <label for="<?php echo esc_attr( $uid ); ?>-user"><?php esc_html_e( 'User', 'amw-login' ); ?></label>
                <input type="text" name="log" id="<?php echo esc_attr( $uid ); ?>-user" autocomplete="username" required>
            </p>
            <p>
                <label for="<?php echo esc_attr( $uid ); ?>-pass"><?php esc_html_e( 'Password', 'amw-login' ); ?></label>
                <input type="password" name="pwd" id="<?php echo esc_attr( $uid ); ?>-pass" autocomplete="current-password" required>
            </p>
            <?php
            // Fields that other plugins add to the login form.
            /** This action is documented in wp-login.php. */
            do_action( 'login_form' );
            ?>
            <?php if ( $show_remember ) : ?>
                <p class="amw-login-form__remember">
                    <label for="<?php echo esc_attr( $uid ); ?>-remember">
                        <input type="checkbox" name="rememberme" value="forever" id="<?php echo esc_attr( $uid ); ?>-remember">
                        <?php esc_html_e( 'Remember me', 'amw-login' ); ?>
                    </label>
                </p>
            <?php endif; ?>
            <p>
                <button type="submit" class="amw-login-form__submit"><?php echo esc_html( $button ); ?></button>
            </p>
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( $destination ); ?>">
            <input type="hidden" name="amw_login_form" value="1">
        </form>
        <?php if ( $show_lost ) : ?>
            <p class="amw-login-form__links">
                <a href="<?php echo esc_url( wp_lostpassword_url( $destination ) ); ?>"><?php esc_html_e( 'Forgot your password?', 'amw-login' ); ?></a>
            </p>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Palette variables for the form, taken from the same colours as the login screen.
 */
function amw_login_shortcode_vars_css() {
    $o = amw_login_get_options();
    return sprintf(
        '.amw-login-form{--amw-surface:%s;--amw-input-bg:%s;--amw-border:%s;--amw-text:%s;--amw-text-muted:%s;--amw-accent:%s;--amw-accent-fg:%s;--amw-radius:%dpx;--amw-focus:%s}',
        amw_login_css_color( $o, 'color_surface' ),
        amw_login_css_color( $o, 'color_input_bg' ),
        amw_login_css_color( $o, 'color_border' ),
        amw_login_css_color( $o, 'color_text' ),
        amw_login_css_color( $o, 'color_muted' ),
        amw_login_css_color( $o, 'color_accent' ),
        amw_login_css_color( $o, 'color_accent_fg' ),
        (int) $o['radius'],
        amw_login_css_color( $o, 'focus_color' )
    );
}

/**
 * A failed attempt sent from the shortcode form returns to that page with a
 * short error, instead of leaving the visitor on wp-login.php. Everything else
 * (attempts from the normal login screen, API) is left alone.
 *
 * Wrong credentials give the usual generic message. Any other failure (a
 * lockout, a blocked address, a security plugin refusing the attempt) gets a
 * different one, so the visitor is not told their password is wrong when it is not.
 *
 * @param string        $username Username that was tried.
 * @param WP_Error|null $error    Error that made the login fail (WordPress 5.4+).
 */
function amw_login_shortcode_failed( $username = '', $error = null ) {
    if ( ! amw_login_shortcode_enabled() ) {
        return;
    }
    if ( empty( $_POST['amw_login_form'] ) ) {
        return;
    }
    $back = wp_get_referer();
    if ( ! $back ) {
        return;
    }
    $back = wp_validate_redirect( remove_query_arg( 'amw_login_error', $back ), '' );
    if ( '' === $back ) {
        return;
    }

    // Codes that simply mean "these credentials do not work".
    $credential_codes = [
        'invalid_username', 'invalid_email', 'incorrect_password', 'invalidcombo',
        'empty_username', 'empty_password', 'authentication_failed', 'amw_honeypot',
    ];
    $kind = '1';
    if ( $error instanceof WP_Error ) {
        $codes = $error->get_error_codes();
        if ( $codes && array_diff( $codes, $credential_codes ) ) {
            $kind = 'other';
        }
    }

    wp_safe_redirect( add_query_arg( 'amw_login_error', $kind, $back ) );
    exit;
}
