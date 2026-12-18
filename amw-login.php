<?php
/**
 * Plugin Name: AMW Login
 * Plugin URI:  https://alvaromarquezweb.com
 * Description: Customises the WordPress login screen.
 * Version:     1.0.0
 * Update URI:  https://github.com/alvaromarquezweb/amw-login
 * Author:      Álvaro Márquez Díaz
 * Author URI:  https://alvaromarquezweb.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Requires Plugins: amw-core
 * Text Domain: amw-login
 * Domain Path: /languages
 */

// Stop on direct access before anything runs (WordPress functions are not loaded yet).
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Single source of truth: read the version from the plugin header above, so the
// constant can never drift from it. To release, bump ONLY the header line.
define( 'AMW_LOGIN_VERSION', get_file_data( __FILE__, [ 'Version' => 'Version' ] )['Version'] ?: '0.0.0' );
define( 'AMW_LOGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMW_LOGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AMW_LOGIN_BASENAME', plugin_basename( __FILE__ ) );

// Width of the login logo in px. It is printed as a CSS variable, so changing
// it here is enough; the height follows the image proportions (40 to 100 px).
define( 'AMW_LOGIN_LOGO_WIDTH', 160 );


// ─────────────────────────────────────────────────────────────
// Text domain
// ─────────────────────────────────────────────────────────────

add_action( 'init', 'amw_login_load_textdomain' );

/**
 * Loads the translations from /languages.
 */
function amw_login_load_textdomain() {
    load_plugin_textdomain(
        'amw-login',
        false,
        dirname( AMW_LOGIN_BASENAME ) . '/languages'
    );
}

// ── AMW Core guard ──────────────────────────────────────────────────
// The plugin does not run without AMW Core (menu, panel header and shared
// styles). WordPress 6.5+ already blocks activation through the
// "Requires Plugins" header; this covers older versions and a Core removed
// by FTP.
register_activation_hook( __FILE__, 'amw_login_activate' );
add_action( 'plugins_loaded', 'amw_login_boot' );

/**
 * Whether AMW Core is running at the minimum version this plugin needs.
 *
 * @return bool
 */
function amw_login_has_core() {
    return function_exists( 'amw_core_is_active' ) && amw_core_is_active( '1.0.0' );
}

/**
 * Message shown when AMW Core is missing.
 *
 * @return string
 */
function amw_login_missing_core_message() {
    return __( 'AMW Login needs AMW Core 1.0.0 or later, installed and active.', 'amw-login' );
}

/**
 * Stops the activation when AMW Core is not available.
 */
function amw_login_activate() {
    if ( ! amw_login_has_core() ) {
        wp_die( esc_html( amw_login_missing_core_message() ), '', [ 'back_link' => true ] );
    }
}

/**
 * Loads the modules once AMW Core is confirmed; otherwise shows a notice.
 */
function amw_login_boot() {
    if ( ! amw_login_has_core() ) {
        add_action( 'admin_notices', 'amw_login_missing_core_notice' );
        return;
    }

    require_once AMW_LOGIN_DIR . 'includes/options.php';
    require_once AMW_LOGIN_DIR . 'includes/login.php';
    require_once AMW_LOGIN_DIR . 'includes/settings-page.php';
    require_once AMW_LOGIN_DIR . 'includes/shortcode.php';
}

/**
 * Admin notice shown while AMW Core is missing.
 */
function amw_login_missing_core_notice() {
    if ( current_user_can( 'activate_plugins' ) ) {
        echo '<div class="notice notice-error"><p>' . esc_html( amw_login_missing_core_message() ) . '</p></div>';
    }
}
