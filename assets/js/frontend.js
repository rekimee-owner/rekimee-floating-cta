/**
 * Rekimee Floating CTA: front-end behaviour.
 *
 * Reads window.rkfcConfig and the #rkfc markup. Sends nothing to the
 * site. Text from the config is inserted with text nodes only.
 */
( function () {
	'use strict';

	function start() {
		var cfg = window.rkfcConfig;
		var el = document.getElementById( 'rkfc' );
		if ( ! cfg || ! el ) {
			return;
		}
		var progressEl = cfg.progress ? document.getElementById( 'rkfc-progress' ) : null;
		var tabEl = cfg.closeTab ? document.getElementById( 'rkfc-tab' ) : null;

		// Device. Narrow screens, and phones held sideways, get the smartphone layout.
		var mq = window.matchMedia ? window.matchMedia( '(max-width: 767px), (pointer: coarse) and (max-height: 500px)' ) : null;
		var isSp = mq ? mq.matches : window.innerWidth < 768;
		if ( ( isSp && ! cfg.sp ) || ( ! isSp && ! cfg.pc ) ) {
			return;
		}
		var refresh = function () {};
		function setDevice( sp ) {
			isSp = sp;
			var nodes = tabEl ? [ el, tabEl ] : [ el ];
			for ( var i = 0; i < nodes.length; i++ ) {
				if ( sp ) {
					nodes[ i ].classList.add( 'rkfc--sp' );
				} else {
					nodes[ i ].classList.remove( 'rkfc--sp' );
				}
			}
			refresh();
		}
		setDevice( isSp );
		if ( mq && mq.addEventListener ) {
			mq.addEventListener( 'change', function ( e ) {
				setDevice( e.matches );
			} );
		}

		// Schedule, checked on the visitor's clock so cached pages respect it.
		var now = Math.floor( Date.now() / 1000 );
		if ( ( cfg.start && now < cfg.start ) || ( cfg.end && now >= cfg.end ) ) {
			return;
		}

		var KEY_CLOSED = 'rkfc_closed_' + cfg.campaign;
		var KEY_VARIANT = 'rkfc_variant_' + cfg.campaign;
		var KEY_SEEN = 'rkfc_seen_' + cfg.campaign;
		var KEY_SOURCE = 'rkfc_source';

		function storage( type ) {
			try {
				var s = window[ type ];
				s.setItem( '__rkfc', '1' );
				s.removeItem( '__rkfc' );
				return s;
			} catch ( e ) {
				return null;
			}
		}
		var local = storage( 'localStorage' );
		var session = storage( 'sessionStorage' );

		function read( s, key ) {
			try {
				return s ? s.getItem( key ) : null;
			} catch ( e ) {
				return null;
			}
		}
		function write( s, key, value ) {
			try {
				if ( s ) {
					s.setItem( key, value );
				}
			} catch ( e ) {}
		}

		// Closed earlier? With the reopen tab, only the tab comes back.
		var closedUntil = parseInt( read( local, KEY_CLOSED ) || '0', 10 );
		var closedBefore = !! ( ( closedUntil && Date.now() < closedUntil ) || read( session, KEY_CLOSED ) );
		if ( closedBefore && ! tabEl ) {
			return;
		}

		// Where the visitor came from, decided on the first page of the visit.
		function classify() {
			var search = ( window.location && window.location.search ) || '';
			if ( /[?&]fbclid=/.test( search ) ) {
				return 'social';
			}
			if ( /[?&](utm_source|utm_medium|utm_campaign|gclid|yclid|msclkid)=/.test( search ) ) {
				return 'campaign';
			}
			var ref = document.referrer || '';
			var match = /^https?:\/\/([^\/?#:]+)/i.exec( ref );
			if ( ! match ) {
				return 'direct';
			}
			var host = match[ 1 ].toLowerCase();
			if ( window.location && host === window.location.hostname ) {
				return 'internal';
			}
			if ( /(^|\.)(google|bing|yahoo|duckduckgo|ecosia|baidu|naver|yandex)\.|(^|\.)search\.brave\.com$/.test( host ) ) {
				return 'search';
			}
			if ( /(^|\.)(facebook\.com|fb\.me|instagram\.com|t\.co|twitter\.com|x\.com|line\.me|threads\.net|threads\.com|linkedin\.com|lnkd\.in|youtube\.com|tiktok\.com|b\.hatena\.ne\.jp)$|(^|\.)pinterest\./.test( host ) ) {
				return 'social';
			}
			return 'other';
		}
		if ( 'all' !== cfg.source ) {
			var source = read( session, KEY_SOURCE );
			if ( ! source ) {
				source = classify();
				if ( 'internal' !== source ) {
					write( session, KEY_SOURCE, source );
				}
			}
			if ( source !== cfg.source ) {
				return;
			}
		}

		// How many times it was shown today.
		function today() {
			var d = new Date();
			return String( d.getFullYear() * 10000 + ( d.getMonth() + 1 ) * 100 + d.getDate() );
		}
		function seenToday() {
			var saved = ( read( local, KEY_SEEN ) || '' ).split( ':' );
			return saved[ 0 ] === today() ? parseInt( saved[ 1 ], 10 ) || 0 : 0;
		}
		if ( cfg.maxPerDay > 0 && seenToday() >= cfg.maxPerDay ) {
			return;
		}

		// Opening hours, in the site's time zone.
		function zonedNow() {
			var d = new Date();
			var offset = /^([+-])(\d{2}):(\d{2})$/.exec( cfg.tz || '' );
			if ( offset ) {
				var mins = ( parseInt( offset[ 2 ], 10 ) * 60 + parseInt( offset[ 3 ], 10 ) ) * ( '-' === offset[ 1 ] ? -1 : 1 );
				var u = new Date( d.getTime() + mins * 60000 );
				return { day: u.getUTCDay(), min: u.getUTCHours() * 60 + u.getUTCMinutes() };
			}
			try {
				var parts = new Intl.DateTimeFormat( 'en-US', {
					timeZone: cfg.tz,
					weekday: 'short',
					hour: '2-digit',
					minute: '2-digit',
					hourCycle: 'h23'
				} ).formatToParts( d );
				var map = {};
				for ( var i = 0; i < parts.length; i++ ) {
					map[ parts[ i ].type ] = parts[ i ].value;
				}
				var days = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ];
				return { day: days.indexOf( map.weekday ), min: ( parseInt( map.hour, 10 ) % 24 ) * 60 + parseInt( map.minute, 10 ) };
			} catch ( e ) {
				return { day: d.getDay(), min: d.getHours() * 60 + d.getMinutes() };
			}
		}
		function isOpen() {
			var h = cfg.hours;
			var t = zonedNow();
			if ( h.days.indexOf( t.day ) === -1 ) {
				return false;
			}
			if ( h.start === h.end ) {
				return true;
			}
			if ( h.start < h.end ) {
				return t.min >= h.start && t.min < h.end;
			}
			// Past midnight, such as 18:00 to 02:00.
			return t.min >= h.start || t.min < h.end;
		}

		function setText( node, text ) {
			node.textContent = '';
			var lines = String( text ).split( '\n' );
			for ( var i = 0; i < lines.length; i++ ) {
				if ( i > 0 ) {
					node.appendChild( document.createElement( 'br' ) );
				}
				node.appendChild( document.createTextNode( lines[ i ] ) );
			}
		}
		function swapText( role, text ) {
			if ( ! text ) {
				return;
			}
			var nodes = el.querySelectorAll( '[data-rkfc-text="' + role + '"]' );
			for ( var i = 0; i < nodes.length; i++ ) {
				setText( nodes[ i ], text );
			}
		}

		var statusEl = el.querySelector( '[data-rkfc-status]' );
		var buttons = el.querySelectorAll( '[data-rkfc-btn]' );
		var open = true;

		// Hide buttons that cannot work right now: phone links on a PC,
		// and buttons marked for opening hours when the office is closed.
		var usable = 0;
		function applyButtons() {
			usable = 0;
			for ( var i = 0; i < buttons.length; i++ ) {
				var btn = buttons[ i ];
				var tel = /^tel:/i.test( btn.getAttribute( 'href' ) || '' );
				btn.hidden = ( tel && ! isSp ) || ( btn.hasAttribute( 'data-rkfc-hours' ) && ! open );
				if ( ! btn.hidden ) {
					usable++;
				}
			}
		}

		function applyHours() {
			if ( ! cfg.hours.enabled ) {
				applyButtons();
				return;
			}
			open = isOpen();
			applyButtons();
			if ( open ) {
				el.classList.add( 'is-live' );
			} else {
				el.classList.remove( 'is-live' );
			}
			if ( statusEl ) {
				var label = statusEl.querySelector( '[data-rkfc-status-text]' );
				if ( open ) {
					statusEl.hidden = false;
					if ( label && statusEl.getAttribute( 'data-rkfc-open-text' ) ) {
						label.textContent = statusEl.getAttribute( 'data-rkfc-open-text' );
					}
				} else {
					if ( cfg.hours.offText && label ) {
						if ( ! statusEl.getAttribute( 'data-rkfc-open-text' ) ) {
							statusEl.setAttribute( 'data-rkfc-open-text', label.textContent );
						}
						label.textContent = cfg.hours.offText;
					} else {
						statusEl.hidden = true;
					}
				}
			}
		}
		applyHours();
		refresh = applyButtons;

		// Nothing left to press and nothing to read: stay hidden.
		if ( 0 === usable && ! el.querySelector( '[data-rkfc-text="headline"]' ) ) {
			return;
		}

		// A/B variant: chosen once per visitor and campaign.
		var variant = 'A';
		if ( cfg.ab && cfg.ab.enabled ) {
			var saved = read( local, KEY_VARIANT );
			if ( 'A' === saved || 'B' === saved ) {
				variant = saved;
			} else {
				variant = Math.random() * 100 < cfg.ab.split ? 'B' : 'A';
				write( local, KEY_VARIANT, variant );
			}
			if ( 'B' === variant ) {
				swapText( 'headline', cfg.ab.headline );
				swapText( 'btn1', cfg.ab.btnText );
			}
		}

		var stage = 'first';

		function track( name, extra ) {
			if ( ! cfg.ga4 ) {
				return;
			}
			var params = {
				rkfc_variant: variant,
				rkfc_campaign: cfg.campaign,
				rkfc_template: cfg.template,
				rkfc_rule: cfg.rule,
				rkfc_stage: stage
			};
			for ( var k in extra ) {
				if ( Object.prototype.hasOwnProperty.call( extra, k ) ) {
					params[ k ] = extra[ k ];
				}
			}
			if ( 'function' === typeof window.gtag ) {
				window.gtag( 'event', name, params );
			} else if ( Array.isArray( window.dataLayer ) ) {
				params.event = name;
				window.dataLayer.push( params );
			}
		}

		var reduced = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
		var instant = el.className.indexOf( 'rkfc--anim-none' ) !== -1 || reduced;

		var shown = false;
		var closed = false;
		var anchorY = window.pageYOffset;
		var ticking = false;
		var timers = [];

		function maxScroll() {
			return Math.max( 0, document.documentElement.scrollHeight - window.innerHeight );
		}

		// Countdown to the end time.
		var countEl = el.querySelector( '.rkfc__count' );
		var countTime = countEl ? countEl.querySelector( '[data-rkfc-count]' ) : null;
		function pad( n ) {
			return n < 10 ? '0' + n : String( n );
		}
		function tick() {
			var left = cfg.end - Math.floor( Date.now() / 1000 );
			if ( left <= 0 ) {
				hide();
				return;
			}
			var days = Math.floor( left / 86400 );
			var rest = left % 86400;
			var text = pad( Math.floor( rest / 3600 ) ) + ':' + pad( Math.floor( rest % 3600 / 60 ) ) + ':' + pad( rest % 60 );
			if ( days > 0 ) {
				text = String( cfg.i18n.days ).replace( '%s', String( days ) ) + ' ' + text;
			}
			countTime.textContent = text;
		}
		var counting = !! ( cfg.countdown && cfg.end && countEl && countTime );
		if ( counting ) {
			countEl.hidden = false;
			tick();
		}

		// Reading progress line.
		function drawProgress( y ) {
			if ( ! progressEl ) {
				return;
			}
			var max = maxScroll();
			var ratio = max > 0 ? Math.min( 1, y / max ) : 1;
			progressEl.firstChild.style.transform = 'scaleX(' + ratio.toFixed( 4 ) + ')';
		}
		if ( progressEl ) {
			progressEl.hidden = false;
			drawProgress( window.pageYOffset );
		}

		// Different headline for readers who are near the end.
		function checkLate( y ) {
			if ( ! cfg.late.enabled || 'late' === stage ) {
				return;
			}
			var max = maxScroll();
			if ( max > 0 && y / max * 100 >= cfg.late.percent ) {
				stage = 'late';
				swapText( 'headline', cfg.late.text );
			}
		}

		// Already past the threshold (reload, back button), or the page is too short to reach it.
		var scrollDone = cfg.scroll <= 0 || window.pageYOffset >= cfg.scroll || maxScroll() < cfg.scroll;
		var delayDone = cfg.delay <= 0;

		// Keep the end of the page readable under a bar on smartphones.
		var body = document.body;
		var padBefore = body ? body.style.paddingBottom : '';
		function padPage( on ) {
			if ( ! body ) {
				return;
			}
			body.style.paddingBottom = on && isSp ? ( el.offsetHeight + 16 ) + 'px' : padBefore;
		}

		// Sit above an anchor ad at the bottom of the screen, if the site runs one.
		function liftOverAds() {
			var lift = 0;
			var ads = document.querySelectorAll( 'ins.adsbygoogle[data-anchor-status="displayed"]' );
			for ( var i = 0; i < ads.length; i++ ) {
				var r = ads[ i ].getBoundingClientRect();
				if ( r.height > 0 && r.bottom >= window.innerHeight - 2 ) {
					lift = Math.max( lift, Math.round( r.height ) );
				}
			}
			var value = lift + 'px';
			el.style.setProperty( '--rkfc-lift', value );
			if ( tabEl ) {
				tabEl.style.setProperty( '--rkfc-lift', value );
			}
		}

		function showTab() {
			if ( tabEl ) {
				liftOverAds();
				tabEl.hidden = false;
			}
		}

		function show() {
			if ( shown || closed ) {
				return;
			}
			shown = true;
			if ( tabEl ) {
				tabEl.hidden = true;
			}
			liftOverAds();
			timers.push( window.setInterval( liftOverAds, 3000 ) );
			anchorY = window.pageYOffset;
			checkLate( anchorY );
			el.hidden = false;
			if ( instant ) {
				el.classList.add( 'is-shown' );
			} else {
				// Next frame so the transition runs.
				window.requestAnimationFrame( function () {
					window.requestAnimationFrame( function () {
						el.classList.add( 'is-shown' );
					} );
				} );
			}
			if ( cfg.maxPerDay > 0 ) {
				write( local, KEY_SEEN, today() + ':' + ( seenToday() + 1 ) );
			}
			if ( counting ) {
				timers.push( window.setInterval( tick, 1000 ) );
			}
			if ( cfg.hours.enabled ) {
				timers.push( window.setInterval( applyHours, 60000 ) );
			}
			if ( cfg.attention && ! reduced ) {
				window.setTimeout( function () {
					el.classList.add( 'is-nudge' );
					window.setTimeout( function () {
						el.classList.remove( 'is-nudge' );
					}, 1200 );
				}, 2500 );
			}
			window.setTimeout( function () {
				padPage( true );
			}, 400 );
			track( 'rkfc_impression', {} );
		}

		function maybeShow() {
			if ( delayDone && scrollDone ) {
				show();
			}
		}

		function onScroll() {
			if ( ticking ) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame( function () {
				ticking = false;
				var y = window.pageYOffset;
				drawProgress( y );
				if ( ! scrollDone && y >= cfg.scroll ) {
					scrollDone = true;
					maybeShow();
					return;
				}
				if ( ! shown ) {
					return;
				}
				checkLate( y );
				if ( ! cfg.tuck ) {
					return;
				}
				// Direction is measured from the point where it last changed,
				// so slow scrolling counts too.
				var tucked = el.classList.contains( 'is-tucked' );
				if ( ! tucked && y - anchorY > 40 ) {
					el.classList.add( 'is-tucked' );
					anchorY = y;
				} else if ( tucked && anchorY - y > 40 ) {
					el.classList.remove( 'is-tucked' );
					anchorY = y;
				} else if ( ( tucked && y > anchorY ) || ( ! tucked && y < anchorY ) ) {
					anchorY = y;
				}
			} );
		}

		window.addEventListener( 'scroll', onScroll, { passive: true } );

		if ( ! delayDone ) {
			window.setTimeout( function () {
				delayDone = true;
				maybeShow();
			}, cfg.delay * 1000 );
		}

		if ( cfg.exitIntent && window.matchMedia && window.matchMedia( '(pointer: fine)' ).matches ) {
			document.addEventListener( 'mouseout', function ( e ) {
				if ( ! e.relatedTarget && e.clientY <= 0 ) {
					show();
				}
			} );
		}

		function hide() {
			closed = true;
			for ( var i = 0; i < timers.length; i++ ) {
				window.clearInterval( timers[ i ] );
			}
			timers = [];
			padPage( false );
			el.classList.remove( 'is-shown', 'is-tucked' );
			if ( instant ) {
				el.hidden = true;
			} else {
				window.setTimeout( function () {
					if ( closed ) {
						el.hidden = true;
					}
				}, 360 );
			}
		}

		function close() {
			hide();
			if ( cfg.closeDays > 0 && local ) {
				write( local, KEY_CLOSED, String( Date.now() + cfg.closeDays * 86400000 ) );
			} else {
				write( session, KEY_CLOSED, '1' );
			}
			track( 'rkfc_close', {} );
			if ( tabEl ) {
				window.setTimeout( showTab, instant ? 0 : 360 );
			}
		}

		function reopen() {
			write( local, KEY_CLOSED, '' );
			write( session, KEY_CLOSED, '' );
			closed = false;
			shown = false;
			show();
			track( 'rkfc_reopen', {} );
		}
		if ( tabEl ) {
			tabEl.addEventListener( 'click', reopen );
		}

		el.addEventListener( 'click', function ( e ) {
			var target = e.target;
			while ( target && target !== el ) {
				if ( target.hasAttribute && target.hasAttribute( 'data-rkfc-btn' ) ) {
					track( 'rkfc_click', {
						rkfc_button: target.getAttribute( 'data-rkfc-btn' ),
						link_url: target.getAttribute( 'href' ) || ''
					} );
					return;
				}
				if ( target.classList && target.classList.contains( 'rkfc__close' ) ) {
					close();
					return;
				}
				target = target.parentNode;
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && shown && ! closed && el.contains( document.activeElement ) ) {
				close();
			}
		} );

		if ( closedBefore ) {
			// Only the tab, once the visitor reaches the same point as before.
			closed = true;
			var tabWhenReady = function () {
				if ( window.pageYOffset >= cfg.scroll || maxScroll() < cfg.scroll ) {
					window.removeEventListener( 'scroll', tabWhenReady );
					showTab();
				}
			};
			window.addEventListener( 'scroll', tabWhenReady, { passive: true } );
			tabWhenReady();
			return;
		}

		maybeShow();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
