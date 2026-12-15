<?php
// Prints the real markup and config for the settings given as JSON, for frontend.test.js.
require __DIR__ . '/stubs.php';
list( $html, $inline ) = rkfc_test_render( json_decode( (string) $argv[1], true ) );
echo json_encode( array( 'html' => $html, 'js' => $inline['js'] ?? '' ) );
