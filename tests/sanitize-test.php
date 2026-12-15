<?php
require __DIR__ . '/stubs.php';
$f = 0;
function ok( $c, $m ) { global $f; echo ( $c ? 'PASS ' : 'FAIL ' ) . $m . "\n"; if ( ! $c ) { $f++; } }

$d = RKFC_Settings::get();
ok( 'admins' === $d['mode'], 'fresh install: visible to admins only' );
ok( true === $d['show_pc'] && true === $d['closable'], 'fresh install keeps true defaults' );
ok( 'brand' === $d['skin'] && 'tab' === $d['after_close'], 'new defaults: brand look, reopen tab' );

$s = RKFC_Settings::sanitize(
	array(
		'mode'           => 'everyone<script>',
		'template'       => 'evil',
		'skin'           => 'evil',
		'after_close'    => 'evil',
		'btn2_icon'      => 'line',
		'btn3_icon'      => 'evil',
		'evil_key'       => 'x',
		'headline'       => "<img src=x onerror=alert(1)>Hi\n<b>x</b>",
		'person_name'    => '<b>田中</b> さき',
		'btn2_text_sp'   => "<script>x</script>電話",
		'btn1_url'       => 'javascript:alert(1)',
		'btn2_url'       => '/contact/',
		'btn3_url'       => 'tel:0300000000',
		'accent'         => 'red;}body{display:none',
		'accent_text'    => '#ff0000',
		'font_size_pc'   => '9999',
		'ab_split'       => '-5',
		'post_types'     => array( 'post', 'evil', 'page' ),
		'exclude_ids'    => '12, 34、abc -5 0',
		'schedule_start' => '2026-02-31T10:00',
		'schedule_end'   => '2027-01-01T09:30',
		'trigger_delay'  => array( 'x' ),
	)
);
ok( 'admins' === $s['mode'], 'bad choice falls back to default' );
ok( 'bold' === $s['template'] && 'brand' === $s['skin'] && 'tab' === $s['after_close'], 'bad design, look and after-close fall back' );
ok( 'line' === $s['btn2_icon'] && 'none' === $s['btn3_icon'], 'icons limited to the list' );
ok( ! isset( $s['evil_key'] ) && ! isset( $s['accent_text'] ), 'unknown and removed keys dropped' );
ok( false === strpos( $s['headline'], '<' ), 'tags stripped from headline' );
ok( '田中 さき' === $s['person_name'] && false === strpos( $s['btn2_text_sp'], '<' ), 'tags stripped from new text fields' );
ok( '' === $s['btn1_url'], 'javascript: link rejected' );
ok( 'https://example.com/contact/' === $s['btn2_url'], 'relative path made absolute' );
ok( 'tel:0300000000' === $s['btn3_url'], 'tel: link kept' );
ok( $d['accent'] === $s['accent'], 'CSS injection in color rejected' );
ok( 24 === $s['font_size_pc'] && 0 === $s['ab_split'], 'numbers clamped' );
ok( array( 'post', 'page' ) === $s['post_types'], 'unknown post types dropped' );
ok( array( 12, 34, 5 ) === $s['exclude_ids'], 'id list parsed: ' . json_encode( $s['exclude_ids'] ) );
ok( '' === $s['schedule_start'], 'impossible date rejected' );
ok( '2027-01-01T09:30' === $s['schedule_end'], 'valid date kept' );
ok( 0 === $s['trigger_delay'], 'array in number field rejected' );
ok( false === $s['show_pc'], 'unchecked box saved as false' );
ok( 'admins' === RKFC_Settings::sanitize( 'string' )['mode'], 'non-array input handled' );
$u = RKFC_Settings::sanitize( array( 'btn1_url' => '//evil.example/x' ) );
ok( 'https://evil.example/x' === $u['btn1_url'], 'protocol-relative URL forced to https' );
ok( RKFC_Settings::to_timestamp( '2027-01-01T09:00' ) === strtotime( '2027-01-01T00:00:00Z' ), 'timestamp uses site time zone' );
ok( 80 === mb_strlen( RKFC_Settings::sanitize( array( 'btn1_text' => str_repeat( 'あ', 500 ) ) )['btn1_text'] ), 'text length capped at 80' );
ok( 120 >= mb_strlen( RKFC_Settings::sanitize( array( 'headline' => str_repeat( 'あ', 500 ) ) )['headline'] ), 'headline length capped' );

// Automatic text color.
ok( '#ffffff' === RKFC_Frontend::text_on( '#5246f0', '#0b0b0f' ), 'white text on violet' );
ok( '#0b0b0f' === RKFC_Frontend::text_on( '#ffd23f', '#0b0b0f' ), 'dark text on yellow' );
ok( '#0b0b0f' === RKFC_Frontend::text_on( '#06c755', '#0b0b0f' ), 'dark text on LINE green (white fails contrast)' );
ok( '#0b0b0f' === RKFC_Frontend::text_on( '#e5188c', '#0b0b0f' ), 'dark text on magenta (white is 4.3:1, below 4.5:1)' );

echo $f ? "\n$f FAILED\n" : "\nALL PASSED\n";
exit( $f ? 1 : 0 );
