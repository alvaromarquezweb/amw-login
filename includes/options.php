<?php
/**
 * AMW Login: options, sanitisation and shared data helpers.
 *
 * @package AMW_Login
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Default value of every setting. Checkboxes are stored as '1' / '0'.
 *
 * @return array
 */
function amw_login_defaults() {
    return [
        'color_bg'          => '#0a0a0a',
        'color_surface'     => '#141414',
        'color_surface_alt' => '#1c1c1c',
        'color_input_bg'    => '#1c1c1c',
        'color_border'      => '#2a2a2a',
        'color_text'        => '#fafafa',
        'color_muted'       => '#888888',
        'color_accent'      => '#fafafa',
        'color_accent_fg'   => '#0a0a0a',
        'radius'            => 8,
        'hide_backtoblog'   => '0',
        'hide_forgotpw'     => '0',
        'show_legal'        => '0',
        'legal_aviso'            => '/aviso-legal/',
        'legal_aviso_label'      => __( 'Legal notice', 'amw-login' ),
        'legal_privacidad'       => '/politica-de-privacidad/',
        'legal_privacidad_label' => __( 'Privacy policy', 'amw-login' ),
        'legal_cookies'          => '/politica-de-cookies/',
        'legal_cookies_label'    => __( 'Cookie policy', 'amw-login' ),
        // Legal links look.
        'legal_sep'              => 'dot',     // dot | bar | slash | none
        'legal_size'             => 12,        // font size in px, 10-14
        'legal_color_custom'     => '0',       // '1' = use legal_color instead of the muted text colour
        'legal_color'            => '#888888',
        'legal_gap'              => 16,        // distance from the login box in px, 8-40
        'legal_new_tab'          => '1',       // open the links in a new tab
        'logo_id'                => '',
        'logo_url'               => '', // where the login logo links to; empty = site home
        'bg_id'                  => '',
        'layout'                 => 'center', // left | center | right (login position, always applies)
        // Background: solid | gradient | image.
        'bg_type'                => 'solid',
        'bg_color1'              => '#0a0a0a',  // solid colour / gradient start
        'bg_color2'              => '#1c1c1c',  // gradient end
        'bg_angle'               => 135,        // gradient angle 0-360
        'blur'                   => 0,          // image blur in px (0-20), image only
        // Overlay over the image (only when bg_type is image).
        'ov_type'                => 'solid',    // none | solid | gradient
        'ov_color1'              => '#05070d',
        'ov_color2'              => '#0a1830',
        'ov_angle'               => 135,
        'ov_opacity'             => 55,         // start / solid opacity, 0-100
        'ov_opacity2'            => 55,         // gradient end opacity, 0-100
        // Solid panel behind the form (left/right positions only).
        'panel_color'            => '#0a0a0a',
        // Login box drop shadow.
        'shadow_on'              => '1',
        'shadow_amount'          => 45,         // 0-100
        'shadow_color'           => '#000000',
        // Selected (focused) field colour.
        'focus_color'            => '#fafafa',
        'heading_text'           => '',     // optional text shown above the form
        'custom_css'             => '',      // extra CSS injected on the login screen
        // [amw_login] shortcode.
        'shortcode_on'           => '1',       // '0' = the shortcode prints nothing
    ];
}

/**
 * The nine palette colours (key => label shown in the settings page).
 *
 * @return array
 */
function amw_login_color_keys() {
    return [
        'color_bg'          => __( 'Page background', 'amw-login' ),
        'color_surface'     => __( 'Form background', 'amw-login' ),
        'color_surface_alt' => __( 'Notices and messages background', 'amw-login' ),
        'color_input_bg'    => __( 'Fields background', 'amw-login' ),
        'color_border'      => __( 'Border color', 'amw-login' ),
        'color_text'        => __( 'Primary text', 'amw-login' ),
        'color_muted'       => __( 'Secondary text / labels', 'amw-login' ),
        'color_accent'      => __( 'Button (background)', 'amw-login' ),
        'color_accent_fg'   => __( 'Button (text)', 'amw-login' ),
    ];
}

/**
 * Colour palette presets exposed as one-click buttons in the settings page.
 * Each preset provides the nine palette colours; applied client-side.
 */
function amw_login_presets() {
    return [
        'dark' => [
            'label'  => __( 'Dark', 'amw-login' ),
            'colors' => [
                'color_bg' => '#0a0a0a', 'color_surface' => '#141414', 'color_surface_alt' => '#1c1c1c',
                'color_input_bg' => '#1c1c1c', 'color_border' => '#2a2a2a', 'color_text' => '#fafafa',
                'color_muted' => '#888888', 'color_accent' => '#fafafa', 'color_accent_fg' => '#0a0a0a',
                'bg_color1' => '#0a0a0a', 'bg_color2' => '#1c1c1c',
                'ov_color1' => '#05070d', 'ov_color2' => '#0a1830',
                'panel_color' => '#0a0a0a', 'shadow_color' => '#000000', 'focus_color' => '#fafafa',
            ],
        ],
        'light' => [
            'label'  => __( 'Light', 'amw-login' ),
            'colors' => [
                'color_bg' => '#f5f5f5', 'color_surface' => '#ffffff', 'color_surface_alt' => '#f0f0f0',
                'color_input_bg' => '#ffffff', 'color_border' => '#dcdcdc', 'color_text' => '#1a1a1a',
                'color_muted' => '#666666', 'color_accent' => '#1a1a1a', 'color_accent_fg' => '#ffffff',
                'bg_color1' => '#f5f5f5', 'bg_color2' => '#e6e6e9',
                'ov_color1' => '#1a1a1a', 'ov_color2' => '#333333',
                'panel_color' => '#ffffff', 'shadow_color' => '#334155', 'focus_color' => '#1a1a1a',
            ],
        ],
        'slate' => [
            'label'  => __( 'Slate', 'amw-login' ),
            'colors' => [
                'color_bg' => '#0f172a', 'color_surface' => '#1e293b', 'color_surface_alt' => '#334155',
                'color_input_bg' => '#1e293b', 'color_border' => '#334155', 'color_text' => '#f1f5f9',
                'color_muted' => '#94a3b8', 'color_accent' => '#38bdf8', 'color_accent_fg' => '#0f172a',
                'bg_color1' => '#0f172a', 'bg_color2' => '#1e293b',
                'ov_color1' => '#020617', 'ov_color2' => '#0f172a',
                'panel_color' => '#0f172a', 'shadow_color' => '#020617', 'focus_color' => '#38bdf8',
            ],
        ],
        // Same palette as the "Espacio Retro" style of amw-reservas (Pizzaloriano):
        // black #0d0d0d, surface #121212, text #f1f1f1 and yellow #e0c62e.
        'retro' => [
            'label'  => __( 'Retro Space', 'amw-login' ),
            'colors' => [
                'color_bg' => '#0d0d0d', 'color_surface' => '#121212', 'color_surface_alt' => '#1c1c1c',
                'color_input_bg' => '#1a1a1a', 'color_border' => '#2a2a2a', 'color_text' => '#f1f1f1',
                'color_muted' => '#9a9a9a', 'color_accent' => '#e0c62e', 'color_accent_fg' => '#0d0d0d',
                'bg_color1' => '#0d0d0d', 'bg_color2' => '#1a1a1a',
                'ov_color1' => '#0d0d0d', 'ov_color2' => '#1a1608',
                'panel_color' => '#0d0d0d', 'shadow_color' => '#000000', 'focus_color' => '#e0c62e',
            ],
            // Non-colour values the preset also applies.
            'settings' => [ 'radius' => 6 ],
        ],
    ];
}

/**
 * Per-request store for the resolved options. Reading them involves merging the
 * defaults, migrating old layouts and (in the preview) sanitising, and the login
 * screen asks for them a dozen times, so the result is computed once.
 *
 * @param string $action 'get' (default), 'set' or 'flush'.
 * @param array  $value  Options to keep when the action is 'set'.
 * @return array|null
 */
function amw_login_options_cache( $action = 'get', $value = null ) {
    static $cache = null;
    if ( 'flush' === $action ) {
        $cache = null;
    } elseif ( 'set' === $action ) {
        $cache = $value;
    }
    return $cache;
}
add_action( 'add_option_amw_login_options', 'amw_login_options_cache_flush' );
add_action( 'update_option_amw_login_options', 'amw_login_options_cache_flush' );
add_action( 'delete_option_amw_login_options', 'amw_login_options_cache_flush' );

function amw_login_options_cache_flush() {
    amw_login_options_cache( 'flush' );
}

/**
 * Saved options merged with the defaults (and, for the settings-page preview,
 * with the unsaved values the page sends).
 *
 * @return array
 */
function amw_login_get_options() {
    $cached = amw_login_options_cache();
    if ( null !== $cached ) {
        return $cached;
    }

    $raw  = get_option( 'amw_login_options', [] );
    if ( ! is_array( $raw ) ) {
        $raw = [];
    }
    $opts = wp_parse_args( $raw, amw_login_defaults() );

    // Settings-page preview: unsaved form values replace the saved ones for this
    // request only (see amw_login_preview_overrides()). Nothing is stored.
    $preview = amw_login_preview_overrides();
    if ( $preview ) {
        $opts = array_merge( $opts, amw_login_sanitize_options( array_merge( $opts, $preview ) ) );
    }

    // Pluggable functions (nonce, capabilities) load after the plugins. Before that
    // the preview check cannot be answered, so an early result is not kept.
    if ( function_exists( 'wp_verify_nonce' ) ) {
        amw_login_options_cache( 'set', $opts );
    }
    return $opts;
}

/**
 * True when the current request is the live preview shown inside the settings
 * page: it needs the preview nonce and an administrator. Anyone else just gets
 * the normal login screen, so the overrides can never be forced from outside.
 */
function amw_login_preview_active() {
    static $active = null;
    if ( null !== $active ) {
        return $active;
    }
    // Pluggable functions load after the plugins: do not cache a false answer before then.
    if ( ! function_exists( 'wp_verify_nonce' ) || ! function_exists( 'current_user_can' ) ) {
        return false;
    }
    $active = false;
    if ( isset( $_GET['amw_pv'], $_GET['amw_pvn'] ) && is_string( $_GET['amw_pvn'] ) ) {
        $nonce  = sanitize_text_field( wp_unslash( $_GET['amw_pvn'] ) );
        $active = wp_verify_nonce( $nonce, 'amw_login_preview' ) && current_user_can( 'manage_options' );
    }
    return (bool) $active;
}

/**
 * Unsaved option values sent by the settings page preview, limited to known
 * option keys. They are sanitized with the same function used when saving.
 */
function amw_login_preview_overrides() {
    if ( ! amw_login_preview_active() || ! isset( $_GET['amw_pv'] ) || ! is_string( $_GET['amw_pv'] ) ) {
        return [];
    }
    $data = json_decode( wp_unslash( $_GET['amw_pv'] ), true );
    if ( ! is_array( $data ) ) {
        return [];
    }
    $defaults = amw_login_defaults();
    $out      = [];
    foreach ( $data as $key => $value ) {
        if ( is_string( $key ) && array_key_exists( $key, $defaults ) && is_scalar( $value ) ) {
            $out[ $key ] = (string) $value;
        }
    }
    return $out;
}

/**
 * Converts a #hex colour (3 or 6 digits) to an rgba() string with the given
 * alpha (0-1). Used to build the semi-transparent tint over the image.
 */
function amw_login_hex_to_rgba( $hex, $alpha ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( 6 !== strlen( $hex ) ) {
        $hex = '000000';
    }
    return sprintf(
        'rgba(%d, %d, %d, %.2f)',
        hexdec( substr( $hex, 0, 2 ) ),
        hexdec( substr( $hex, 2, 2 ) ),
        hexdec( substr( $hex, 4, 2 ) ),
        max( 0, min( 1, (float) $alpha ) )
    );
}

/**
 * Sanitises the extra CSS field. Admin-only (manage_options), so the goal is
 * only to keep it from breaking out of its own <style> block, not to police
 * the CSS itself. Preserves ">" and "<" so selectors keep working.
 */
function amw_login_sanitize_css( $css ) {
    $css = wp_unslash( (string) $css );
    // Repeat until nothing changes: a single pass can leave a working tag behind
    // when the input hides one inside another ("</sty</style>le>").
    do {
        $before = $css;
        $css    = preg_replace( '#</?\s*style[^>]*>#i', '', $css );
        $css    = preg_replace( '#<\s*/?\s*script[^>]*>#i', '', $css );
    } while ( $css !== $before );
    return trim( $css );
}

/**
 * Sanitises the whole option array. Used by the Settings API on save, by the
 * import and by the live preview, so every path applies the same limits.
 * A missing key falls back to its default (checkboxes excepted, see below).
 *
 * @param array $input Raw values.
 * @return array Clean values, one for every known setting.
 */
function amw_login_sanitize_options( $input ) {
    $defaults = amw_login_defaults();
    $output   = [];

    foreach ( array_keys( amw_login_color_keys() ) as $key ) {
        $val            = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
        $output[ $key ] = $val ?: $defaults[ $key ];
    }

    // Corner radius: bounded integer, never an arbitrary value in the CSS.
    $output['radius'] = isset( $input['radius'] )
        ? max( 0, min( 24, absint( $input['radius'] ) ) )
        : $defaults['radius'];

    foreach ( [ 'hide_backtoblog', 'hide_forgotpw', 'show_legal' ] as $key ) {
        $output[ $key ] = ! empty( $input[ $key ] ) ? '1' : '0';
    }

    foreach ( [ 'legal_aviso', 'legal_privacidad', 'legal_cookies' ] as $key ) {
        $output[ $key ] = isset( $input[ $key ] ) ? esc_url_raw( $input[ $key ] ) : $defaults[ $key ];
    }

    foreach ( [ 'legal_aviso_label', 'legal_privacidad_label', 'legal_cookies_label' ] as $key ) {
        $output[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : $defaults[ $key ];
    }

    // Legal links look.
    $sep                 = isset( $input['legal_sep'] ) ? sanitize_key( $input['legal_sep'] ) : '';
    $output['legal_sep'] = in_array( $sep, [ 'dot', 'bar', 'slash', 'none' ], true ) ? $sep : $defaults['legal_sep'];
    $output['legal_size'] = isset( $input['legal_size'] ) ? max( 10, min( 14, absint( $input['legal_size'] ) ) ) : $defaults['legal_size'];
    $output['legal_gap']  = isset( $input['legal_gap'] ) ? max( 8, min( 40, absint( $input['legal_gap'] ) ) ) : $defaults['legal_gap'];
    $output['legal_color_custom'] = ! empty( $input['legal_color_custom'] ) ? '1' : '0';
    $legal_color           = isset( $input['legal_color'] ) ? sanitize_hex_color( $input['legal_color'] ) : '';
    $output['legal_color'] = $legal_color ?: $defaults['legal_color'];
    // Defaults to on. The settings form always sends the key (a hidden "0" precedes
    // the checkbox), so a missing key only happens on an older import: keep the default.
    $output['legal_new_tab'] = isset( $input['legal_new_tab'] )
        ? ( ! empty( $input['legal_new_tab'] ) ? '1' : '0' )
        : $defaults['legal_new_tab'];

    // Defaults to on; the form always sends the key (hidden "0" before the checkbox).
    $output['shortcode_on'] = isset( $input['shortcode_on'] )
        ? ( ! empty( $input['shortcode_on'] ) ? '1' : '0' )
        : $defaults['shortcode_on'];

    $output['logo_id'] = ! empty( $input['logo_id'] ) ? absint( $input['logo_id'] ) : '';
    $output['logo_url'] = isset( $input['logo_url'] ) ? esc_url_raw( trim( $input['logo_url'] ) ) : $defaults['logo_url'];
    $output['bg_id']   = ! empty( $input['bg_id'] ) ? absint( $input['bg_id'] ) : '';

    $layout           = isset( $input['layout'] ) ? sanitize_key( $input['layout'] ) : '';
    $output['layout'] = in_array( $layout, [ 'left', 'center', 'right' ], true ) ? $layout : $defaults['layout'];

    $output['blur'] = isset( $input['blur'] ) ? max( 0, min( 20, absint( $input['blur'] ) ) ) : $defaults['blur'];

    // ── Background ──
    $bg_type           = isset( $input['bg_type'] ) ? sanitize_key( $input['bg_type'] ) : '';
    $output['bg_type'] = in_array( $bg_type, [ 'solid', 'gradient', 'image' ], true ) ? $bg_type : $defaults['bg_type'];

    $ov_type           = isset( $input['ov_type'] ) ? sanitize_key( $input['ov_type'] ) : '';
    $output['ov_type'] = in_array( $ov_type, [ 'none', 'solid', 'gradient' ], true ) ? $ov_type : $defaults['ov_type'];

    foreach ( [ 'bg_color1', 'bg_color2', 'ov_color1', 'ov_color2', 'panel_color', 'shadow_color', 'focus_color' ] as $key ) {
        $val            = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
        $output[ $key ] = $val ?: $defaults[ $key ];
    }

    $output['bg_angle']   = isset( $input['bg_angle'] ) ? max( 0, min( 360, absint( $input['bg_angle'] ) ) ) : $defaults['bg_angle'];
    $output['ov_angle']   = isset( $input['ov_angle'] ) ? max( 0, min( 360, absint( $input['ov_angle'] ) ) ) : $defaults['ov_angle'];
    $output['ov_opacity']  = isset( $input['ov_opacity'] ) ? max( 0, min( 100, absint( $input['ov_opacity'] ) ) ) : $defaults['ov_opacity'];
    $output['ov_opacity2'] = isset( $input['ov_opacity2'] ) ? max( 0, min( 100, absint( $input['ov_opacity2'] ) ) ) : $defaults['ov_opacity2'];

    $output['shadow_on']     = ! empty( $input['shadow_on'] ) ? '1' : '0';
    $output['shadow_amount'] = isset( $input['shadow_amount'] ) ? max( 0, min( 100, absint( $input['shadow_amount'] ) ) ) : $defaults['shadow_amount'];

    $output['heading_text'] = isset( $input['heading_text'] ) ? sanitize_text_field( $input['heading_text'] ) : $defaults['heading_text'];
    $output['custom_css']   = isset( $input['custom_css'] ) ? amw_login_sanitize_css( $input['custom_css'] ) : $defaults['custom_css'];

    return $output;
}

/**
 * Returns a colour ready to print inside <style>.
 * sanitize_hex_color is the correct escaping in a CSS context (esc_attr is not).
 */
function amw_login_css_color( $opts, $key ) {
    $defaults = amw_login_defaults();
    $color    = sanitize_hex_color( isset( $opts[ $key ] ) ? $opts[ $key ] : '' );
    return $color ?: $defaults[ $key ];
}

/**
 * Resolves the login logo and its dimensions.
 * Priority: 1) plugin option  2) Customizer  2b) Divi logo  3) inline fallback SVG.
 */
function amw_login_logo_data() {
    $width  = (int) AMW_LOGIN_LOGO_WIDTH;
    $data   = [ 'url' => '', 'width' => $width, 'height' => 60 ];
    $opts   = amw_login_get_options();

    $calc_height = function( $w, $h ) use ( $width ) {
        if ( $w <= 0 || $h <= 0 ) {
            return 60;
        }
        return max( 40, min( (int) round( $width * ( $h / $w ) ), 100 ) );
    };

    // 1. Logo configured in the plugin.
    if ( ! empty( $opts['logo_id'] ) ) {
        $src = wp_get_attachment_image_src( (int) $opts['logo_id'], 'full' );
        if ( $src ) {
            $data['url']    = $src[0];
            $data['height'] = $calc_height( $src[1], $src[2] );
            return $data;
        }
    }

    // 2. Customizer logo (Site Identity).
    $theme_logo_id = get_theme_mod( 'custom_logo' );
    if ( $theme_logo_id ) {
        $src = wp_get_attachment_image_src( $theme_logo_id, 'full' );
        if ( $src ) {
            $data['url']    = $src[0];
            $data['height'] = $calc_height( $src[1], $src[2] );
            return $data;
        }
    }

    // 2b. Divi logo (Theme Options). Divi does not use the core custom_logo:
    //     it stores the logo URL in the et_divi['divi_logo'] option.
    $divi_logo = '';
    if ( function_exists( 'et_get_option' ) ) {
        $divi_logo = et_get_option( 'divi_logo' );
    } else {
        $et_divi = get_option( 'et_divi' );
        if ( is_array( $et_divi ) && ! empty( $et_divi['divi_logo'] ) ) {
            $divi_logo = $et_divi['divi_logo'];
        }
    }
    if ( ! empty( $divi_logo ) ) {
        $data['url'] = $divi_logo;
        // It is a URL; if it lives in the media library we read the real
        // dimensions to compute the height, otherwise we keep the default.
        $att_id = attachment_url_to_postid( $divi_logo );
        if ( $att_id ) {
            $src = wp_get_attachment_image_src( $att_id, 'full' );
            if ( $src ) {
                $data['height'] = $calc_height( $src[1], $src[2] );
            }
        }
        return $data;
    }

    // 3. Fallback: inline SVG logo (no files, no assets folder).
    $data['url']    = amw_login_fallback_logo_uri();
    $data['height'] = $calc_height( 120, 60 ); // matches the SVG viewBox ratio

    return $data;
}

/**
 * Fallback logo as an inline SVG (data URI). No files, no assets folder.
 * Takes the configured text colour, so it adapts to the theme palette.
 * To use your own logo, replace the contents of $svg with your SVG
 * (exported from Affinity); use $color on the "fill" values you want to follow the theme.
 */
function amw_login_fallback_logo_uri() {
    $color = amw_login_css_color( amw_login_get_options(), 'color_text' );

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 60" role="img" aria-label="Logo">'
         . '<text x="60" y="43" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif"'
         . ' font-size="34" font-weight="700" letter-spacing="1" fill="' . $color . '">AMW</text>'
         . '</svg>';

    return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

/**
 * Background image URL, or '' when none is configured.
 */
function amw_login_bg_url( $size = 'full' ) {
    $opts = amw_login_get_options();
    if ( empty( $opts['bg_id'] ) ) {
        return '';
    }
    $src = wp_get_attachment_image_src( (int) $opts['bg_id'], $size );
    return $src ? $src[0] : '';
}
