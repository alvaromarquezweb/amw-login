# AMW Login

Customises the WordPress login screen from a single panel in the AMW menu: backgrounds, colours, logo, layout, and a few sensible extras, with no external assets and no bloat.

![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)
![Requires PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![Requires WordPress](https://img.shields.io/badge/WordPress-5.9%2B-21759b)

## Features

### Appearance
- Logo from the media library, with a configurable link destination. Falls back to the Customizer logo, and then to a built in logo.
- Form position: left, centre, or right. Left and right use a two column layout with a solid panel behind the form.
- Background: solid colour, gradient, or image.
  - Image backgrounds support blur and an overlay (none, solid, or gradient). Gradient overlays have separate start and end opacity, so they can fade to transparent.
- Login box drop shadow (toggle, amount, colour) and a colour for the selected field.
- Colour palette of nine tokens with four presets: Dark, Light, Slate, and Retro Space (black and yellow; it also sets a 6 px corner radius).
- Corner radius, optional heading text above the form, and an extra CSS box for per site tweaks.
- Legal links right below the login box (legal notice, privacy, cookies), with a choice of separator, text size, colour, distance from the box, and whether they open in a new tab. Options to hide the default WordPress links.
- The login screen is kept deliberately plain: the language switcher and the core privacy policy link are always hidden (the legal links above replace the latter).
- Every screen of wp-login.php follows the same design: log in, lost password, new password (including the strength meter), and register.

### Mobile
- No automatic zoom on iPhone when a field gets focus.
- The form never gets cut off when the keyboard is open or the screen is short; the page scrolls instead.
- Tap areas of about 44 px for the password toggle, "Remember me", and the legal links.
- No sticky hover effects on touch screens.
- The mobile browser bar takes the login background colour (`theme-color`).
- A lighter version of the background image is loaded on small screens.

### Admin experience
- Panel inside the shared AMW menu (AMW Core), with tabs, native WordPress styling, keyboard navigation, and ARIA roles.
- The WordPress colour picker on every colour field, so you can type or paste a hex value.
- Export and import all settings as JSON from the AMW panel.
- Fully translatable. Ships with English source strings and a Spanish (es_ES) translation, including the plugin description shown on the Plugins screen.

### Under the hood
- No external fonts or assets; uses the system font stack.
- Structural CSS lives in stylesheets and is driven by CSS variables; PHP injects only the per site values.
- Keeps the `amw_login_options` option name across versions, so upgrades never lose a site's configuration.

## Requirements

- WordPress 5.9 or newer
- PHP 7.4 or newer
- [AMW Core](https://github.com/alvaromarquezweb/amw-core) 1.0.0 or later, installed and active. Without it the plugin does not load and cannot be activated; an admin notice explains why. WordPress 6.5 and later enforces this through the `Requires Plugins` header.

## Installation

1. Download the latest release as a ZIP, or clone this repository.
2. Upload it via Plugins > Add New > Upload Plugin, or copy the folder into `wp-content/plugins/`.
3. Install and activate AMW Core first, then activate this plugin and open AMW > AMW Login.

Once installed, the plugin keeps itself up to date from this repository.

## Configuration

Everything lives under AMW > AMW Login, organised into tabs. The old address (Settings > AMW Login) redirects to the new panel:

- **Design**: logo, colour palette, login box, and interface options.
- **Background**: form position, background type, and the side panel.
- **Content**: heading text, legal links and their look, and extra CSS.
- **Shortcode**: a guide to `[amw_login]` with its options and copyable examples.
- **Export and import** (in the AMW panel). The export leaves out the logo and the background image (they belong to the media library of each site) and an import keeps the ones already set. A JSON with no known setting is rejected.

Use the **Preview** button at the top to see the login screen change as you edit, before saving. Changes apply to the login screen once saved.

## Shortcode

`[amw_login]` prints the login form inside any page, using the plugin palette. The form is sent to the standard WordPress login, so two-factor plugins, password recovery and other protections keep working as usual. A failed attempt returns to the page with a short error: the usual "credentials are not correct" message for a wrong user or password, and a different one when the login was refused for another reason (for example a lockout). The shortcode can be switched off in the **Shortcode** tab; when off it prints nothing and loads no styles.

Options:

- `redirect`: where to send the visitor after logging in. A path (`redirect="/my-account/"`), an address on this site, or the words `admin` and `home`. Anything pointing to another site is ignored. Default: the page that holds the form. A `redirect_to` value in the page address takes priority, so other plugins can send people to that page and back.
- `remember`: `1` or `0`, show the "Remember me" checkbox. Default `1`.
- `lost_password`: `1` or `0`, show the recovery link. Default `1`.
- `button`: text of the button. Default "Log in".
- `logged_in`: what to show to someone already signed in, `message` (a short note with a continue link and a log out link) or `hide` (nothing). Default `message`.

Example: `[amw_login redirect="/reservations/" remember="0" button="Enter"]`

## For developers

- `amw_login_heading_text` (filter): change the text shown above the form. Receives the saved heading and returns the text to display.
- `amw_login_notice` (filter): show a short plain-text notice above the form, for example after a session expires. Return an empty string to show nothing. The text is escaped automatically.
- `amw_login_logo_link` (filter): change the URL the login logo links to. Receives the URL from settings (or the site home) and returns the final URL.
- `amw_login_load_shield_css` (filter): the styles for Shield Security's two-factor screen load only when Shield is active. Return `true` or `false` to force them on or off, for example if Shield runs as a must-use plugin.
- All settings are stored in a single option, `amw_login_options`.
- Uninstalling removes that option and leaves nothing else behind.

## Translations

Source strings are in English. A Spanish (es_ES) translation is included under `languages/`. To translate into another language, copy `languages/amw-login.pot`, translate it with a tool such as Poedit, and save the resulting `.po` and `.mo` as `amw-login-{locale}` in the same folder.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Author

Álvaro Márquez Díaz, [alvaromarquezweb.com](https://alvaromarquezweb.com)
