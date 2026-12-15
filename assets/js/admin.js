/**
 * Rekimee Floating CTA: settings screen.
 * Builds the PC and smartphone previews with DOM methods and text nodes only,
 * and opens the media library for the photo.
 */
( function ( $ ) {
	'use strict';

	var data = window.rkfcAdmin || { icons: {}, days: '%s' };
	var stagePc = document.getElementById( 'rkfc-preview-pc' );
	var stageSp = document.getElementById( 'rkfc-preview-sp' );
	if ( ! stagePc || ! stageSp ) {
		return;
	}
	var SVG = 'http://www.w3.org/2000/svg';

	function field( key ) {
		return document.querySelector( '[data-rkfc="' + key + '"]' );
	}
	function val( key ) {
		var input = field( key );
		if ( ! input ) {
			return '';
		}
		if ( 'checkbox' === input.type ) {
			return input.checked;
		}
		return input.value;
	}
	function pad( n ) {
		return n < 10 ? '0' + n : String( n );
	}
	function hex( value, fallback ) {
		return /^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/.test( value ) ? value : fallback;
	}
	function make( tag, className ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		return node;
	}
	function lines( node, text ) {
		var parts = String( text ).split( /\r\n|\r|\n/ );
		for ( var i = 0; i < parts.length; i++ ) {
			if ( i > 0 ) {
				node.appendChild( document.createElement( 'br' ) );
			}
			node.appendChild( document.createTextNode( parts[ i ] ) );
		}
		return node;
	}
	function icon( name, className, size ) {
		var d = data.icons[ name ];
		if ( ! d ) {
			return null;
		}
		var svg = document.createElementNS( SVG, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'width', size || '20' );
		svg.setAttribute( 'height', size || '20' );
		if ( className ) {
			svg.setAttribute( 'class', className );
		}
		var path = document.createElementNS( SVG, 'path' );
		path.setAttribute( 'd', d );
		svg.appendChild( path );
		return svg;
	}

	// Same rule as the front end: white or the text color, whichever reads better.
	function luminance( color ) {
		var h = color.replace( '#', '' );
		if ( 3 === h.length ) {
			h = h[ 0 ] + h[ 0 ] + h[ 1 ] + h[ 1 ] + h[ 2 ] + h[ 2 ];
		}
		var weights = [ 0.2126, 0.7152, 0.0722 ];
		var out = 0;
		for ( var i = 0; i < 3; i++ ) {
			var c = parseInt( h.substr( i * 2, 2 ), 16 ) / 255;
			c = c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
			out += weights[ i ] * c;
		}
		return out;
	}
	function textOn( bg, ink ) {
		var l = luminance( bg );
		var li = luminance( ink );
		var white = 1.05 / ( l + 0.05 );
		var dark = ( Math.max( l, li ) + 0.05 ) / ( Math.min( l, li ) + 0.05 );
		return white >= dark ? '#ffffff' : ink;
	}

	function bodyBlock( sp ) {
		var body = make( 'div', 'rkfc__body' );
		if ( val( 'chip_text' ) || val( 'kicker' ) ) {
			var meta = make( 'p', 'rkfc__meta' );
			if ( val( 'chip_text' ) ) {
				var chip = make( 'span', 'rkfc__chip' );
				var chipIn = make( 'span' );
				chipIn.textContent = val( 'chip_text' );
				chip.appendChild( chipIn );
				meta.appendChild( chip );
			}
			if ( val( 'kicker' ) ) {
				var kicker = make( 'span', 'rkfc__kicker' );
				kicker.textContent = val( 'kicker' );
				meta.appendChild( kicker );
			}
			body.appendChild( meta );
		}
		var headline = sp && val( 'headline_sp' ) ? val( 'headline_sp' ) : val( 'headline' );
		if ( headline ) {
			body.appendChild( lines( make( 'p', 'rkfc__headline' ), headline ) );
		}
		return body;
	}

	function personBlock( sp, avatarUrl ) {
		var frag = document.createDocumentFragment();
		if ( avatarUrl ) {
			var face = make( 'div', 'rkfc__face' );
			var img = make( 'img', 'rkfc__avatar' );
			img.src = avatarUrl;
			img.alt = '';
			face.appendChild( img );
			face.appendChild( make( 'span', 'rkfc__dot' ) );
			frag.appendChild( face );
		}
		var main = make( 'div', 'rkfc__main' );
		if ( val( 'person_name' ) || val( 'person_role' ) || val( 'status_text' ) ) {
			var who = make( 'p', 'rkfc__who' );
			if ( val( 'person_name' ) ) {
				var name = make( 'span', 'rkfc__name' );
				name.textContent = val( 'person_name' );
				who.appendChild( name );
			}
			if ( val( 'person_role' ) ) {
				var role = make( 'span', 'rkfc__role' );
				role.textContent = val( 'person_role' );
				who.appendChild( role );
			}
			if ( val( 'status_text' ) ) {
				var status = make( 'span', 'rkfc__status' );
				if ( ! avatarUrl ) {
					status.appendChild( make( 'span', 'rkfc__dot' ) );
				}
				var st = make( 'span' );
				st.textContent = val( 'status_text' );
				status.appendChild( st );
				who.appendChild( status );
			}
			main.appendChild( who );
		}
		main.appendChild( bodyBlock( sp ) );
		frag.appendChild( main );
		return frag;
	}

	function build( sp ) {
		var template = val( 'template' ) || 'bold';
		var avatar = field( 'avatar_id' );
		var avatarUrl = avatar ? avatar.getAttribute( 'data-url' ) : '';
		var classes = 'rkfc is-shown rkfc--t-' + template + ' rkfc--s-' + ( val( 'skin' ) || 'brand' ) + ' rkfc--pc-' + ( val( 'pc_position' ) || 'right' );
		if ( 'consult' === template && avatarUrl ) {
			classes += ' rkfc--has-face';
		}
		if ( val( 'status_text' ) ) {
			classes += ' is-live';
		}
		var box = make( 'div', classes + ( sp ? ' rkfc--sp' : '' ) );
		var ink = hex( val( 'ink' ), '#0b0b0f' );
		var accent = hex( val( 'accent' ), '#e5188c' );
		var accent2 = hex( val( 'accent2' ), '#5246f0' );
		var chipBg = hex( val( 'chip_bg' ), '#ffd23f' );
		var colors = {
			'--rkfc-ink': ink,
			'--rkfc-surface': hex( val( 'surface' ), '#ffffff' ),
			'--rkfc-accent': accent,
			'--rkfc-on-accent': textOn( accent, ink ),
			'--rkfc-accent2': accent2,
			'--rkfc-on-accent2': textOn( accent2, ink ),
			'--rkfc-chip': chipBg,
			'--rkfc-on-chip': textOn( chipBg, ink ),
			'--rkfc-fs-pc': ( parseInt( val( 'font_size_pc' ), 10 ) || 15 ) + 'px',
			'--rkfc-fs-sp': ( parseInt( val( 'font_size_sp' ), 10 ) || 14 ) + 'px'
		};
		for ( var c in colors ) {
			if ( Object.prototype.hasOwnProperty.call( colors, c ) ) {
				box.style.setProperty( c, colors[ c ] );
			}
		}

		if ( val( 'countdown_enabled' ) && val( 'schedule_end' ) ) {
			var count = make( 'p', 'rkfc__count' );
			var left = Math.max( 0, Math.floor( ( new Date( val( 'schedule_end' ) ).getTime() - Date.now() ) / 1000 ) ) || 0;
			var days = Math.floor( left / 86400 );
			var rest = left % 86400;
			var time = pad( Math.floor( rest / 3600 ) ) + ':' + pad( Math.floor( rest % 3600 / 60 ) ) + ':' + pad( rest % 60 );
			if ( days > 0 ) {
				time = String( data.days ).replace( '%s', String( days ) ) + ' ' + time;
			}
			var countLabel = make( 'span', 'rkfc__count-label' );
			countLabel.textContent = val( 'countdown_text' );
			count.appendChild( countLabel );
			count.appendChild( document.createTextNode( ' ' ) );
			var strong = make( 'span', 'rkfc__count-time' );
			strong.textContent = time;
			count.appendChild( strong );
			box.appendChild( count );
		}

		var card = make( 'div', 'rkfc__card' );
		if ( 'dock' !== template ) {
			var head = make( 'div', 'rkfc__head' );
			head.appendChild( 'consult' === template ? personBlock( sp, avatarUrl ) : bodyBlock( sp ) );
			card.appendChild( head );
		}

		var buttons = make( 'div', 'rkfc__buttons' );
		for ( var n = 1; n <= 3; n++ ) {
			var text = sp && val( 'btn' + n + '_text_sp' ) ? val( 'btn' + n + '_text_sp' ) : val( 'btn' + n + '_text' );
			if ( ! text ) {
				continue;
			}
			// Phone links are hidden on PC, as on the site.
			if ( ! sp && /^tel:/i.test( val( 'btn' + n + '_url' ) ) ) {
				continue;
			}
			var iconName = val( 'btn' + n + '_icon' );
			var btn = make( 'span', 'rkfc__btn rkfc__btn--' + n + ( iconName && 'none' !== iconName ? ' rkfc__btn--icon-' + iconName : '' ) );
			var inner = make( 'span', 'rkfc__btn-in' );
			var ic = icon( iconName, 'rkfc__icon' );
			if ( ic ) {
				inner.appendChild( ic );
			}
			var label = make( 'span', 'rkfc__btn-label' );
			label.textContent = text;
			inner.appendChild( label );
			btn.appendChild( inner );
			buttons.appendChild( btn );
		}
		card.appendChild( buttons );

		if ( val( 'closable' ) ) {
			var close = make( 'span', 'rkfc__close' );
			var x = document.createElementNS( SVG, 'svg' );
			x.setAttribute( 'viewBox', '0 0 24 24' );
			x.setAttribute( 'width', '18' );
			x.setAttribute( 'height', '18' );
			var xp = document.createElementNS( SVG, 'path' );
			xp.setAttribute( 'd', 'M6 6l12 12M18 6L6 18' );
			x.appendChild( xp );
			close.appendChild( x );
			card.appendChild( close );
		}
		box.appendChild( card );
		return box;
	}

	function render() {
		stagePc.textContent = '';
		stageSp.textContent = '';
		stagePc.appendChild( build( false ) );
		stageSp.appendChild( build( true ) );
	}

	$( '.rkfc-color' ).wpColorPicker( {
		change: function ( event, ui ) {
			event.target.value = ui.color.toString();
			render();
		},
		clear: render
	} );

	// Photo picker.
	var frame = null;
	$( document ).on( 'click', '.rkfc-avatar-pick', function ( e ) {
		e.preventDefault();
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		if ( ! frame ) {
			frame = window.wp.media( {
				title: data.pick,
				button: { text: data.use },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var item = frame.state().get( 'selection' ).first().toJSON();
				var url = item.sizes && item.sizes.thumbnail ? item.sizes.thumbnail.url : item.url;
				var input = field( 'avatar_id' );
				input.value = String( parseInt( item.id, 10 ) || 0 );
				input.setAttribute( 'data-url', url );
				var thumb = document.querySelector( '.rkfc-avatar-thumb' );
				thumb.src = url;
				thumb.hidden = false;
				render();
			} );
		}
		frame.open();
	} );
	$( document ).on( 'click', '.rkfc-avatar-clear', function ( e ) {
		e.preventDefault();
		var input = field( 'avatar_id' );
		input.value = '0';
		input.setAttribute( 'data-url', '' );
		var thumb = document.querySelector( '.rkfc-avatar-thumb' );
		thumb.removeAttribute( 'src' );
		thumb.hidden = true;
		render();
	} );

	document.addEventListener( 'input', render );
	document.addEventListener( 'change', render );
	render();
}( jQuery ) );
