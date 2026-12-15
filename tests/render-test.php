<?php
require __DIR__ . '/stubs.php';
$f = 0;
function ok( $c, $m ) { global $f; echo ( $c ? 'PASS ' : 'FAIL ' ) . $m . "\n"; if ( ! $c ) { $f++; } }

$base = array( 'mode' => 'everyone', 'headline' => '向いてる仕事', 'btn1_text' => '相談する', 'btn1_url' => 'https://example.com/' );

list( $o ) = rkfc_test_render( array_merge( $base, array( 'mode' => 'admins' ) ) );
ok( '' === $o, 'admins mode hidden from visitors' );
list( $o ) = rkfc_test_render( array_merge( $base, array( 'mode' => 'admins' ) ), true );
ok( false !== strpos( $o, 'Visible to administrators only' ), 'admin badge shown to admin' );

list( $o ) = rkfc_test_render( array_merge( $base, array( 'btn1_url' => 'https://example.com/a?b=1&c="x"', 'btn1_new_tab' => true, 'btn1_sponsored' => true ) ) );
ok( false !== strpos( $o, 'rel="noopener noreferrer sponsored"' ), 'rel built' );
ok( false !== strpos( $o, '&quot;x&quot;' ) && false === strpos( $o, '"x"' ), 'URL quotes escaped' );
ok( false === strpos( $o, 'Visible to administrators only' ), 'no badge in everyone mode' );

$evil = '"><script>alert(1)</script>';
list( $o, $in ) = rkfc_test_render(
	array_merge(
		$base,
		array(
			'template'     => 'consult',
			'avatar_id'    => 3,
			'person_name'  => $evil,
			'person_role'  => $evil,
			'status_text'  => $evil,
			'chip_text'    => $evil,
			'btn1_text_sp' => $evil,
			'ab_enabled'   => true,
			'ab_headline'  => '</script><script>alert(1)</script>',
			'ab_btn1_text' => "x'y",
		)
	)
);
ok( false === strpos( $o, '<script' ), 'no script tag from any text field' );
ok( false !== strpos( $o, 'rkfc__face' ) && false !== strpos( $o, 'rkfc--has-face' ), 'consult card with photo' );
ok( false === strpos( $in['js'], '</script' ) && false === strpos( $in['js'], '<' ), 'config JSON cannot close the script tag' );
ok( 0 === strpos( $in['css'], '#rkfc,#rkfc-tab,#rkfc-progress{--rkfc-ink:#0b0b0f;' ), 'inline CSS built from safe values' );
ok( false !== strpos( $in['css'], '--rkfc-on-chip:#0b0b0f' ), 'text on the label color picked automatically' );

// Close button sits inside the card; the reopen tab follows the setting.
list( $o, $in ) = rkfc_test_render( $base );
ok( (int) strpos( $o, 'rkfc__close' ) < (int) strrpos( $o, '</div></div>' ) && false !== strpos( $o, 'id="rkfc-tab"' ), 'close inside the card, reopen tab printed' );
ok( false !== strpos( $in['js'], '"closeTab":true' ), 'config tells the script to keep a tab' );
list( $o, $in ) = rkfc_test_render( array_merge( $base, array( 'after_close' => 'hide' ) ) );
ok( false === strpos( $o, 'rkfc-tab' ) && false !== strpos( $in['js'], '"closeTab":false' ), 'no tab when set to hide' );
list( $o ) = rkfc_test_render( array_merge( $base, array( 'closable' => false ) ) );
ok( false === strpos( $o, 'rkfc__close' ) && false === strpos( $o, 'rkfc-tab' ), 'no close button, no tab' );

// Dock has no headline block; smartphone text for every button.
list( $o ) = rkfc_test_render( array_merge( $base, array( 'template' => 'dock', 'btn2_text' => '電話で相談', 'btn2_text_sp' => '電話', 'btn2_url' => 'tel:0300000000', 'btn2_icon' => 'phone' ) ) );
ok( false === strpos( $o, 'rkfc__head' ), 'dock has no headline block' );
ok( false !== strpos( $o, '電話</span>' ) && false !== strpos( $o, 'href="tel:0300000000"' ), 'button 2 smartphone text and tel: link' );
ok( false !== strpos( $o, 'rkfc__btn--icon-phone' ), 'icon class on the button' );

// Skin class.
list( $o ) = rkfc_test_render( array_merge( $base, array( 'skin' => 'soft' ) ) );
ok( false !== strpos( $o, 'rkfc--s-soft' ) && false !== strpos( $o, 'rkfc-tab--s-soft' ), 'soft look on card and tab' );

ok( ! RKFC_Frontend::should_display( RKFC_Settings::sanitize( array_merge( $base, array( 'schedule_end' => '2020-01-01T00:00' ) ) ) + RKFC_Settings::get() ), 'ended schedule hides CTA' );
$GLOBALS['opt']['rkfc_settings'] = array_merge( $base, array( 'exclude_ids' => array( 10 ) ) );
ok( ! RKFC_Frontend::should_display( RKFC_Settings::get() ), 'excluded post hidden' );
$GLOBALS['opt']['rkfc_settings'] = array_merge( $base, array( 'mode' => 'off' ) );
ok( ! RKFC_Frontend::should_display( RKFC_Settings::get() ), 'off mode hidden' );

echo $f ? "\n$f FAILED\n" : "\nALL PASSED\n";
exit( $f ? 1 : 0 );
