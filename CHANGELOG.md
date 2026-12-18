# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.0.0]

First release of AMW Login.

### Added
- Updates from GitHub releases, through AMW Core.
- Login screen design: logo (with link), nine colour tokens with four presets (Dark, Light, Slate, Retro Space), corner radius, login box shadow, selected field colour, heading text and an extra CSS box.
- Form position (left, centre, right) and background: solid colour, gradient or image, with blur and an overlay (none, solid or gradient).
- Legal links under the login box, with separator, size, colour, distance and new tab options, and options to hide the default WordPress links.
- Every screen of wp-login.php follows the design: log in, lost password, new password and register.
- Mobile fixes: no zoom on focus, keyboard friendly layout, 44 px tap areas and a lighter background image.
- `[amw_login]` shortcode (`redirect`, `remember`, `lost_password`, `button`, `logged_in`), with an on/off switch and a guide in the panel.
- Live preview of the login screen while editing, before saving.
- Export and import of the settings as JSON.
- Filters for other plugins: `amw_login_heading_text`, `amw_login_notice` and `amw_login_logo_link`.
- Styling for the Shield Security two-factor screen, loaded only when Shield is active.
- Spanish (es_ES) translation.
- Panel inside the AMW menu through AMW Core. The old Settings address redirects to it.

### Requirements
- AMW Core 1.0.0 or later, installed and active. The plugin does not load and cannot be activated without it.
