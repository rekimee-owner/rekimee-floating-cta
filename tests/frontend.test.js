// Runs assets/js/frontend.js against the real markup that the plugin prints
// (from tests/fixture.php), inside a small fake browser. Tests our own code only.
'use strict';
const fs = require( 'fs' );
const path = require( 'path' );
const { execFileSync } = require( 'child_process' );
const src = fs.readFileSync( path.join( __dirname, '../assets/js/frontend.js' ), 'utf8' );

// ---- A very small DOM: enough for the selectors frontend.js uses. ----
class Node {
	constructor( tag, attrs, parent ) {
		this.tagName = tag;
		this.attrs = attrs || {};
		this.children = [];
		this.parentNode = parent || null;
		this.style = { _p: {}, paddingBottom: '', setProperty( k, v ) { this._p[ k ] = v; }, transform: '' };
		this._text = '';
		this.offsetHeight = 120;
		const self = this;
		this.classList = {
			add: ( ...c ) => self._setClasses( self._classes().concat( c ) ),
			remove: ( ...c ) => self._setClasses( self._classes().filter( x => ! c.includes( x ) ) ),
			contains: c => self._classes().includes( c ),
			toggle: ( c, on ) => ( on ?? ! self.classList.contains( c ) ) ? self.classList.add( c ) : self.classList.remove( c ),
		};
		this.listeners = {};
	}
	_classes() { return ( this.attrs.class || '' ).split( /\s+/ ).filter( Boolean ); }
	_setClasses( list ) { this.attrs.class = [ ...new Set( list ) ].join( ' ' ); }
	get className() { return this.attrs.class || ''; }
	get id() { return this.attrs.id || ''; }
	get hidden() { return 'hidden' in this.attrs; }
	set hidden( v ) { if ( v ) { this.attrs.hidden = ''; } else { delete this.attrs.hidden; } }
	get firstChild() { return this.children[ 0 ] || null; }
	get textContent() { return this._text + this.children.map( c => c.textContent ).join( '' ); }
	set textContent( v ) { this.children = []; this._text = String( v ); }
	getAttribute( k ) { return k in this.attrs ? this.attrs[ k ] : null; }
	setAttribute( k, v ) { this.attrs[ k ] = String( v ); }
	hasAttribute( k ) { return k in this.attrs; }
	appendChild( n ) { n.parentNode = this; this.children.push( n ); return n; }
	addEventListener( t, f ) { this.listeners[ t ] = f; }
	contains( n ) { for ( ; n; n = n.parentNode ) { if ( n === this ) { return true; } } return false; }
	getBoundingClientRect() { return { height: 0, bottom: 0 }; }
	all() { const out = []; const walk = n => n.children.forEach( c => { out.push( c ); walk( c ); } ); walk( this ); return out; }
	matches( sel ) {
		const m = sel.match( /^([a-z]*)((?:\.[\w-]+)*)((?:\[[^\]]+\])*)$/ );
		if ( ! m ) { throw new Error( 'selector not supported: ' + sel ); }
		if ( m[ 1 ] && m[ 1 ] !== this.tagName ) { return false; }
		for ( const c of m[ 2 ].split( '.' ).filter( Boolean ) ) { if ( ! this.classList.contains( c ) ) { return false; } }
		for ( const a of ( m[ 3 ].match( /\[[^\]]+\]/g ) || [] ) ) {
			const [ , k, v ] = a.match( /^\[([\w-]+)(?:="([^"]*)")?\]$/ );
			if ( ! this.hasAttribute( k ) || ( v !== undefined && this.attrs[ k ] !== v ) ) { return false; }
		}
		return true;
	}
	querySelectorAll( sel ) { return this.all().filter( n => n.matches( sel ) ); }
	querySelector( sel ) { return this.querySelectorAll( sel )[ 0 ] || null; }
}
function parse( html, root ) {
	const voids = new Set( [ 'img', 'br', 'path', 'input' ] );
	let cur = root;
	const re = /<\/?([a-z0-9]+)([^>]*?)(\/?)>|([^<]+)/gi;
	let m;
	while ( ( m = re.exec( html ) ) ) {
		if ( m[ 4 ] ) { cur.appendChild( new Node( '#text' ) )._text = m[ 4 ].replace( /&amp;/g, '&' ); continue; }
		if ( m[ 0 ][ 1 ] === '/' ) { cur = cur.parentNode; continue; }
		const attrs = {};
		m[ 2 ].replace( /([\w-]+)(?:="([^"]*)")?/g, ( _, k, v ) => { attrs[ k ] = v === undefined ? '' : v; } );
		const n = cur.appendChild( new Node( m[ 1 ].toLowerCase(), attrs ) );
		if ( ! voids.has( n.tagName ) && ! m[ 3 ] ) { cur = n; }
	}
}

// ---- Fake window around the real markup. ----
function env( settings, opts = {} ) {
	const out = JSON.parse( execFileSync( 'php', [ path.join( __dirname, 'fixture.php' ), JSON.stringify( Object.assign( { mode: 'everyone', trigger_scroll: 300, close_days: 7, ga4: true }, settings ) ) ] ).toString() );
	const body = new Node( 'body' );
	parse( out.html, body );
	const mk = o => ( { getItem: k => ( k in o ? o[ k ] : null ), setItem: ( k, v ) => { o[ k ] = String( v ); }, removeItem: k => { delete o[ k ]; } } );
	const ls = opts.ls || {};
	const ss = opts.ss || {};
	const listeners = {};
	const timeouts = [];
	const w = opts.w || 1280;
	const win = {
		pageYOffset: opts.y || 0, innerHeight: 800, innerWidth: w,
		localStorage: mk( ls ), sessionStorage: mk( ss ), dataLayer: [],
		matchMedia: q => ( { matches: q.includes( 'max-width: 767px' ) ? w < 768 : ( q.includes( 'reduce' ) ? !! opts.reduced : false ), addEventListener() {} } ),
		requestAnimationFrame: f => f(),
		setTimeout: f => { timeouts.push( f ); return timeouts.length; },
		setInterval: () => 0, clearInterval() {},
		addEventListener: ( t, f ) => { ( listeners[ t ] = listeners[ t ] || [] ).push( f ); },
		removeEventListener: ( t, f ) => { listeners[ t ] = ( listeners[ t ] || [] ).filter( x => x !== f ); },
	};
	const doc = {
		readyState: 'complete', referrer: '', body,
		documentElement: { scrollHeight: opts.h || 5000 },
		getElementById: id => body.all().find( n => n.id === id ) || null,
		querySelectorAll: sel => ( sel.startsWith( 'ins.' ) ? [] : body.querySelectorAll( sel ) ),
		addEventListener() {}, activeElement: null,
		createElement: t => new Node( t ), createTextNode: t => { const n = new Node( '#text' ); n._text = t; return n; },
	};
	win.location = { search: '' };
	new Function( 'window', 'document', 'location', out.js + '\n' + src )( win, doc, win.location );
	const el = doc.getElementById( 'rkfc' );
	return {
		el, win, doc, ls, ss, tab: doc.getElementById( 'rkfc-tab' ),
		flush() { while ( timeouts.length ) { timeouts.shift()(); } },
		scroll( y ) { win.pageYOffset = y; ( listeners.scroll || [] ).slice().forEach( f => f() ); },
		click( node ) { ( node.id === 'rkfc-tab' ? node : el ).listeners.click( { target: node, preventDefault() {} } ); },
		btn( n ) { return el.querySelector( '[data-rkfc-btn="' + n + '"]' ); },
	};
}

let failed = 0;
const ok = ( c, m ) => { console.log( ( c ? 'PASS ' : 'FAIL ' ) + m ); if ( ! c ) { failed++; } };
const base = { headline: '向いてる仕事', btn1_text: '相談する', btn1_url: 'https://example.com/a', btn2_text: '電話で相談', btn2_url: 'tel:0300000000' };

let t = env( base );
ok( t.el.hidden, 'hidden before scrolling' );
t.scroll( 350 ); t.flush();
ok( ! t.el.hidden && t.el.classList.contains( 'is-shown' ), 'shown after 300px' );
ok( t.win.dataLayer.some( e => e.event === 'rkfc_impression' ), 'impression sent to dataLayer' );
ok( t.btn( 2 ).hidden && ! t.btn( 1 ).hidden, 'phone button hidden on PC' );
ok( t.doc.body.style.paddingBottom === '', 'no page padding on PC' );

t = env( base, { w: 390, y: 1000 } ); t.flush();
ok( ! t.el.hidden && t.el.classList.contains( 'rkfc--sp' ), 'smartphone layout on a narrow screen' );
ok( ! t.btn( 2 ).hidden, 'phone button shown on smartphones' );
ok( t.doc.body.style.paddingBottom === '136px', 'page end kept readable under the bar' );

// Close, reopen tab, and coming back.
const store = {};
t = env( base, { w: 390, y: 1000, ls: store } ); t.flush();
t.click( t.el.querySelector( '.rkfc__close' ) ); t.flush();
ok( t.el.hidden && ! t.tab.hidden, 'close hides the card and leaves the tab' );
ok( t.doc.body.style.paddingBottom === '', 'page padding removed on close' );
ok( +store[ Object.keys( store ).find( k => k.startsWith( 'rkfc_closed_' ) ) ] > Date.now() + 6 * 86400000, 'closed for 7 days' );
ok( t.win.dataLayer.some( e => e.event === 'rkfc_close' ), 'close tracked' );
t.click( t.tab ); t.flush();
ok( ! t.el.hidden && t.tab.hidden, 'tab brings the card back' );
ok( t.win.dataLayer.some( e => e.event === 'rkfc_reopen' ), 'reopen tracked' );
ok( ! Object.values( store ).some( v => +v > Date.now() ), 'reopening clears the closed state' );
t.click( t.el.querySelector( '.rkfc__close' ) ); t.flush();
t = env( base, { w: 390, y: 1000, ls: store } ); t.flush();
ok( t.el.hidden && ! t.tab.hidden, 'next visit: only the tab' );

const store2 = {};
t = env( Object.assign( { after_close: 'hide' }, base ), { y: 1000, ls: store2, reduced: true } ); t.flush();
t.click( t.el.querySelector( '.rkfc__close' ) ); t.flush();
ok( t.el.hidden && ! t.tab, 'set to hide: no tab at all' );
t = env( Object.assign( { after_close: 'hide' }, base ), { y: 1000, ls: store2 } ); t.flush();
ok( t.el.hidden, 'set to hide: stays closed on next visit' );

// Opening hours: closed hours hide the marked button and turn off the green dot.
const now = new Date( new Date().toLocaleString( 'en-US', { timeZone: 'Asia/Tokyo' } ) );
const hh = n => String( ( now.getHours() + n + 24 ) % 24 ).padStart( 2, '0' ) + ':00';
const hours = { template: 'consult', status_text: 'いま返信できます', off_text: '明日返信します', hours_enabled: true, hours_days: [ 0, 1, 2, 3, 4, 5, 6 ], btn3_text: 'チャット', btn3_url: 'https://example.com/c', btn3_hours_only: true };
t = env( Object.assign( {}, base, hours, { hours_start: hh( 2 ), hours_end: hh( 3 ) } ), { y: 1000 } ); t.flush();
ok( t.btn( 3 ).hidden && ! t.el.classList.contains( 'is-live' ), 'outside hours: chat button hidden, no green dot' );
ok( t.el.querySelector( '[data-rkfc-status-text]' ).textContent === '明日返信します', 'outside hours: off text shown' );
t = env( Object.assign( {}, base, hours, { hours_start: hh( -1 ), hours_end: hh( 2 ) } ), { y: 1000 } ); t.flush();
ok( ! t.btn( 3 ).hidden && t.el.classList.contains( 'is-live' ), 'during hours: chat button and green dot' );

// Other gates.
t = env( Object.assign( { show_sp: false }, base ), { w: 400, y: 1000 } ); t.flush();
ok( t.el.hidden && t.win.dataLayer.length === 0, 'smartphone off: nothing shown or tracked on phone' );
t = env( Object.assign( { trigger_delay: 5 }, base ), { y: 1000 } );
ok( t.el.hidden, 'waits for the delay' );
t.flush();
ok( ! t.el.hidden, 'shown after the delay' );
t = env( Object.assign( { ab_enabled: true, ab_split: 100, ab_headline: 'B案' }, base ), { y: 1000 } ); t.flush();
ok( t.el.querySelector( '[data-rkfc-text="headline"]' ).textContent === 'B案', 'version B text applied with text nodes' );
const evil = '<img src=x onerror=alert(1)>';
t = env( Object.assign( { ab_enabled: true, ab_split: 100, ab_headline: evil }, base ), { y: 1000 } ); t.flush();
ok( ! t.el.querySelector( '[data-rkfc-text="headline"]' ).all().some( n => n.tagName === 'img' ), 'version B text never becomes markup' );

console.log( failed ? '\n' + failed + ' FAILED' : '\nALL PASSED' );
process.exit( failed ? 1 : 0 );
