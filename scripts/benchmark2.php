<?php
declare( strict_types = 1 );

use UtfNormal\Validator;

if ( PHP_SAPI != 'cli' ) {
	die( "Run me from the command line please.\n" );
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

Validator::loadDataNative();
echo "The time taken should approximately double when doubling the length of the input,\n";
echo "but it must not grow quadratically.\n\n";

// Construct a string that exercises the worst-case quadratic performance of ICU:
// a long sequence of combining characters in the wrong order.
$highCh = "\u{0300}";
$lowCh  = "\u{0316}";
$prev = INF;
// Check that when we double the length of the input, the runtime also at most doubles,
// rather than quadrupling
for ( $n = 2 ** 16; $n <= 2 ** 20; $n *= 2 ) {
	$input = 'a' . str_repeat( $highCh, $n ) . str_repeat( $lowCh, $n );
	$expected = 'a' . str_repeat( $lowCh, $n ) . str_repeat( $highCh, $n );
	$t = -hrtime( true );
	$actual = Validator::normalizerNormalize( $input, Normalizer::FORM_D );
	$t += hrtime( true );

	printf( "Input length: %7d   Time taken: %2.2f s  (%1.1fx)\n",
		$n, $t / 1e9, $t / $prev );
	$prev = $t;
}
