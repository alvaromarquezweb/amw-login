/**
 * AMW Login: settings page scripts.
 * Enqueued only on the AMW → AMW Login panel. Translated strings and config
 * arrive from PHP via wp_localize_script as window.amwLoginAdmin.
 */
( function( $ ) {
	'use strict';

	var L = window.amwLoginAdmin || { logo: {}, bg: {} };

	$( function() {

		// ── Colour fields: WordPress Iris picker (type or paste a hex) ──
		$( '.amw-color-field' ).wpColorPicker();

		// ── Media picker helper ──
		function mediaPicker( uploadId, hiddenId, previewId, removeId, cfg, previewStyle ) {
			var frame;
			$( uploadId ).on( 'click', function( e ) {
				e.preventDefault();
				if ( frame ) { frame.open(); return; }
				frame = wp.media( {
					title: cfg.frameTitle,
					button: { text: cfg.frameBtn },
					multiple: false,
					library: { type: 'image' }
				} );
				frame.on( 'select', function() {
					var a = frame.state().get( 'selection' ).first().toJSON();
					$( hiddenId ).val( a.id );
					$( previewId ).html( $( '<img>' ).attr( 'src', a.url ).attr( 'style', previewStyle ) );
					$( uploadId ).text( cfg.change );
					if ( ! $( removeId ).length ) {
						$( '<button type="button" class="button"></button>' )
							.attr( 'id', removeId.slice( 1 ) )
							.css( 'margin-left', '6px' )
							.text( cfg.remove )
							.insertAfter( uploadId );
					}
				} );
				frame.open();
			} );
			$( document ).on( 'click', removeId, function( e ) {
				e.preventDefault();
				$( hiddenId ).val( '' );
				$( previewId ).empty();
				$( uploadId ).text( cfg.select );
				$( this ).remove();
			} );
		}

		mediaPicker(
			'#amw-logo-upload', '#amw_logo_id', '#amw-logo-preview', '#amw-logo-remove',
			L.logo, 'max-width:200px;max-height:80px;display:block;background:#111;padding:8px;border-radius:4px;'
		);
		mediaPicker(
			'#amw-bg-upload', '#amw_bg_id', '#amw-bg-preview', '#amw-bg-remove',
			L.bg, 'max-width:280px;max-height:120px;display:block;border-radius:4px;'
		);

		// ── Background type / overlay show-hide ──
		function ovToggle() {
			var img = $( 'input.amw-bg-type:checked' ).val() === 'image';
			var ov  = $( 'input.amw-ov-type:checked' ).val();
			$( '.amw-ov-on' ).toggle( img && ov !== 'none' );
			$( '.amw-ov-grad' ).toggle( img && ov === 'gradient' );
		}
		function bgToggle() {
			var t = $( 'input.amw-bg-type:checked' ).val();
			$( '.amw-bg-fill' ).toggle( t !== 'image' );
			$( '.amw-bg-grad' ).toggle( t === 'gradient' );
			$( '.amw-bg-image' ).toggle( t === 'image' );
			ovToggle();
		}
		$( 'input.amw-bg-type' ).on( 'change', bgToggle );
		$( 'input.amw-ov-type' ).on( 'change', ovToggle );
		if ( $( 'input.amw-bg-type' ).length ) { bgToggle(); }

		// ── Panel section only for left/right positions ──
		function panelToggle() {
			$( '#amw-panel-section' ).toggle( $( 'input.amw-pos-radio:checked' ).val() !== 'center' );
		}
		$( 'input.amw-pos-radio' ).on( 'change', panelToggle );
		if ( $( 'input.amw-pos-radio' ).length ) { panelToggle(); }

		// ── Palette presets ──
		$( '.amw-preset' ).on( 'click', function( e ) {
			e.preventDefault();
			var colors = $( this ).data( 'colors' );
			$.each( colors, function( key, hex ) {
				var $f = $( '#amw_' + key );
				if ( $f.hasClass( 'wp-color-picker' ) ) {
					$f.wpColorPicker( 'color', hex );
				} else if ( $f.length ) {
					// Non-colour values (e.g. the corner radius slider): set the value and
					// fire "input" so the live readout next to the slider updates too.
					$f.val( hex );
					$f[0].dispatchEvent( new Event( 'input', { bubbles: true } ) );
				}
			} );
		} );

		// ── Live preview ──
		// The real login screen is loaded in an iframe with the unsaved form values in
		// the URL (administrators only, checked on the server). Nothing is saved.
		( function() {
			var P       = L.preview;
			var $toggle = $( '#amw-pv-toggle' );
			if ( ! P || ! P.url || ! $toggle.length ) { return; }

			var $form  = $( '.amw-login-wrap form[action="options.php"]' );
			var $stage = $( '#amw-pv-stage' );
			var frames = $stage.find( '.amw-pv-frame' ).get();
			var note   = document.getElementById( 'amw-pv-note' );
			var widths = { desktop: 960, mobile: 390 };
			var device = 'desktop';
			var front  = 0;
			var last   = '';
			var queued = '';
			var queuedAt = 0;
			var poll   = null;
			var base   = null;

			function store( k, v ) { try { window.localStorage.setItem( 'amwLoginPv' + k, v ); } catch ( e ) {} }
			function recall( k ) { try { return window.localStorage.getItem( 'amwLoginPv' + k ); } catch ( e ) { return null; } }

			// Colours and the corner radius are applied at once inside the preview (no reload):
			// the settings key maps to the CSS variable used on the login screen.
			var instant = {
				color_bg: '--amw-bg', color_surface: '--amw-surface', color_surface_alt: '--amw-surface-alt',
				color_input_bg: '--amw-input-bg', color_border: '--amw-border', color_text: '--amw-text',
				color_muted: '--amw-text-muted', color_accent: '--amw-accent', color_accent_fg: '--amw-accent-fg',
				focus_color: '--amw-focus', panel_color: '--amw-panel', radius: '--amw-radius'
			};
			var sentVars = '';

			function hexToRgba( hex, a ) {
				var h = hex.replace( '#', '' );
				if ( h.length === 3 ) { h = h.replace( /./g, '$&$&' ); }
				if ( ! /^[0-9a-fA-F]{6}$/.test( h ) ) { return ''; }
				return 'rgba(' + parseInt( h.slice( 0, 2 ), 16 ) + ',' + parseInt( h.slice( 2, 4 ), 16 ) + ',' + parseInt( h.slice( 4, 6 ), 16 ) + ',' + a + ')';
			}

			// CSS variables for the current values of the instant fields.
			function instantVars( cur ) {
				var vars = {}, k, v;
				for ( k in instant ) {
					v = cur[ k ];
					if ( v === undefined || v === '' ) { continue; }
					if ( k === 'radius' ) {
						if ( /^\d{1,2}$/.test( v ) ) { vars[ instant[ k ] ] = v + 'px'; }
					} else if ( /^#[0-9a-fA-F]{3,8}$/.test( v ) ) {
						vars[ instant[ k ] ] = v;
						if ( k === 'focus_color' && hexToRgba( v, 0.25 ) ) { vars[ '--amw-focus-ring' ] = hexToRgba( v, 0.25 ); }
					}
				}
				return vars;
			}

			function pushVars( force ) {
				var vars = instantVars( collect() ), sig = JSON.stringify( vars );
				if ( ! force && sig === sentVars ) { return; }
				sentVars = sig;
				$.each( frames, function( i, f ) {
					try { f.contentWindow.postMessage( { amwPv: 'vars', vars: vars }, window.location.origin ); } catch ( e ) {}
				} );
			}

			function collect() {
				var out = {};
				$.each( $form.find( ':input[name^="amw_login_options["]' ).serializeArray(), function( i, f ) {
					var m = /^amw_login_options\[(\w+)\]$/.exec( f.name );
					if ( m ) { out[ m[1] ] = f.value; }
				} );
				return out;
			}

			// Only the values that differ from what was loaded travel in the URL.
			function diff() {
				var cur = collect(), d = {}, k;
				for ( k in base ) {
					if ( ( cur[ k ] === undefined ? '' : cur[ k ] ) !== base[ k ] ) {
						d[ k ] = cur[ k ] === undefined ? '' : cur[ k ];
					}
				}
				for ( k in cur ) {
					if ( base[ k ] === undefined && cur[ k ] !== '' ) { d[ k ] = cur[ k ]; }
				}
				return d;
			}

			function buildUrl() {
				var d   = diff();
				var sep = P.url.indexOf( '?' ) > -1 ? '&' : '?';
				var url = P.url + sep + 'amw_pv=' + encodeURIComponent( JSON.stringify( d ) );
				if ( url.length > 7000 && d.custom_css !== undefined ) {
					delete d.custom_css; // long custom CSS would not fit in a URL
					url = P.url + sep + 'amw_pv=' + encodeURIComponent( JSON.stringify( d ) );
				}
				return url;
			}

			function layout() {
				var w = widths[ device ];
				var s = Math.min( 1, $stage.width() / w );
				$( frames ).css( {
					width: w + 'px',
					height: Math.round( $stage.height() / s ) + 'px',
					transform: 'scale(' + s + ')'
				} );
			}

			// Two stacked frames: the new one loads hidden and replaces the old one, so
			// the preview does not flash white on every change.
			function load( url, sig ) {
				var back = frames[ 1 - front ];
				last = sig;
				note.hidden = true;
				back.onload = function() {
					var ok = false;
					back.onload = null;
					try {
						ok = back.contentWindow.location.href.indexOf( 'amw_pv=' ) > -1 &&
							!! back.contentDocument.querySelector( '#loginform, #login' );
					} catch ( e ) {}
					if ( ! ok ) {
						note.textContent = P.expired;
						note.hidden = false;
						return;
					}
					$( frames[ front ] ).removeClass( 'is-on' );
					$( back ).addClass( 'is-on' );
					front = 1 - front;
					pushVars( true ); // edits made while the page was loading
				};
				back.src = url;
			}

			// Only changes outside the instant fields (background, logo, texts, layout...)
			// need the server to draw the page again.
			function slowSignature() {
				var d = diff(), k, out = {};
				for ( k in d ) { if ( ! instant[ k ] ) { out[ k ] = d[ k ]; } }
				return JSON.stringify( out );
			}

			// The form is only read while the user is interacting with the page (typing,
			// clicking, dragging a colour) and for a short while afterwards, so an open but
			// idle preview costs nothing.
			var dirtyUntil = 0;
			function markDirty() { dirtyUntil = Date.now() + 700; }
			$( document ).on( 'input change keyup click mouseup touchend', markDirty );
			$( document ).on( 'mousemove touchmove', function( e ) {
				var oe = e.originalEvent;
				if ( ( oe && oe.buttons ) || e.type === 'touchmove' ) { markDirty(); }
			} );

			function tick() {
				if ( document.hidden || Date.now() > dirtyUntil ) { return; }
				pushVars( false );
				var sig = slowSignature();
				if ( sig !== queued ) { queued = sig; queuedAt = Date.now(); return; }
				if ( sig !== last && Date.now() - queuedAt >= 200 ) { load( buildUrl(), sig ); }
			}

			function setDevice( d ) {
				device = d;
				$( '.amw-login-wrap' ).toggleClass( 'amw-pv-mobile', d === 'mobile' );
				$( '.amw-pv-dev-btn' ).each( function() {
					var on = $( this ).data( 'amwDev' ) === d;
					$( this ).toggleClass( 'is-on', on ).attr( 'aria-pressed', on ? 'true' : 'false' );
				} );
				store( 'Device', d );
				layout();
			}

			function setOpen( on ) {
				$( '.amw-login-wrap' ).toggleClass( 'amw-preview-open', on );
				$toggle.attr( 'aria-expanded', on ? 'true' : 'false' );
				store( 'Open', on ? '1' : '0' );
				window.clearInterval( poll );
				if ( on ) {
					layout();
					queued = slowSignature();
					sentVars = '';
					load( buildUrl(), queued );
					poll = window.setInterval( tick, 120 );
				}
			}

			base = collect();
			$toggle.on( 'click', function() { setOpen( ! $( '.amw-login-wrap' ).hasClass( 'amw-preview-open' ) ); } );
			$( '#amw-pv-close' ).on( 'click', function() { setOpen( false ); $toggle.trigger( 'focus' ); } );
			$( '.amw-pv-dev-btn' ).on( 'click', function() { setDevice( $( this ).data( 'amwDev' ) ); } );
			$( window ).on( 'resize', function() { layout(); } );

			setDevice( recall( 'Device' ) === 'mobile' ? 'mobile' : 'desktop' );
			if ( recall( 'Open' ) === '1' ) { setOpen( true ); }
		}() );

		// ── Shortcode tab: off notice follows the switch ──
		$( '#amw_shortcode_on' ).on( 'change', function() {
			$( '.amw-sc-off' ).prop( 'hidden', this.checked );
		} );

		// ── Shortcode tab: copy buttons ──
		$( '.amw-copy' ).on( 'click', function( e ) {
			e.preventDefault();
			var $btn = $( this );
			var text = $btn.attr( 'data-amw-copy' ) || '';
			function done() {
				var $label = $btn.find( '.amw-copy-label' );
				var orig = $btn.data( 'amwOrig' ) || $label.text();
				$btn.data( 'amwOrig', orig );
				$label.text( $btn.attr( 'data-copied' ) );
				window.clearTimeout( $btn.data( 'amwT' ) );
				$btn.data( 'amwT', window.setTimeout( function() { $label.text( orig ); }, 1500 ) );
			}
			function legacyCopy() {
				var ta = document.createElement( 'textarea' );
				ta.value = text;
				ta.setAttribute( 'readonly', '' );
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild( ta );
				ta.select();
				try { document.execCommand( 'copy' ); } catch ( err ) {}
				document.body.removeChild( ta );
				done();
			}
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( done, legacyCopy );
			} else {
				legacyCopy();
			}
		} );
	} );

}( jQuery ) );
