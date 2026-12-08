<?php
declare( strict_types = 1 );

use PHPUnit\Framework\TestCase;
use UtfNormal\Validator;

/**
 * Copyright © 2004 Brooke Vibber <bvibber@pobox.com>
 * https://www.mediawiki.org/
 *
 * @license GPL-2.0-or-later
 * @file
 */

/**
 * Runs the UTF-8 decoder test at:
 * http://www.cl.cam.ac.uk/~mgk25/ucs/examples/UTF-8-test.txt
 *
 * @ingroup UtfNormal
 * @group UtfNormal
 */
class Utf8Test extends TestCase {
	public static function provideLines(): array {
		$in = fopen( __DIR__ . '/data/UTF-8-test.txt', "rt" );

		$columns = 0;
		while ( ( $line = fgets( $in ) ) !== false ) {
			$matches = [];
			if ( preg_match( '/^(Here come the tests:\s*)\|$/', $line, $matches ) ) {
				$columns = strpos( $line, '|' );
				break;
			}
		}

		if ( !$columns ) {
			print "Something seems to be wrong; couldn't extract line length.\n";
			print "Check that UTF-8-test.txt was downloaded correctly from\n";
			print "http://www.cl.cam.ac.uk/~mgk25/ucs/examples/UTF-8-test.txt\n";
			exit( -1 );
		}

		$ignore = [
			# These two lines actually seem to be corrupt
			'2.1.1', '2.2.1'
		];

		$exceptions = [
			# Tests that should mark invalid characters due to using long
			# sequences beyond what is now considered legal.
			'2.1.5', '2.1.6', '2.2.4', '2.2.5', '2.2.6', '2.3.5',

			# Literal 0xffff, which is illegal
			'2.2.3'
		];

		$longTests = [
			# These tests span multiple lines
			'3.1.9', '3.2.1', '3.2.2', '3.2.3', '3.2.4', '3.2.5',
			'3.4'
		];

		$testCases = [];

		while ( ( $line = fgets( $in ) ) !== false ) {
			$matches = [];
			if ( preg_match( '/^(\d+)\s+(.*?)\s*\|/', $line, $matches ) ) {
				continue;
			}
			if ( preg_match( '/^(\d+\.\d+\.\d+)\s*/', $line, $matches ) ) {
				$test = $matches[1];

				if ( in_array( $test, $ignore ) ) {
					continue;
				}
				if ( in_array( $test, $longTests ) ) {
					fgets( $in );

					for ( $line = fgets( $in ); !preg_match( '/^\s+\|/', $line ); $line = fgets( $in ) ) {
						$testCases[] = [ $test, $line, $columns, $exceptions ];
					}
				} else {
					$testCases[] = [ $test, $line, $columns, $exceptions ];
				}
			}
		}

		return $testCases;
	}

	/**
	 * @dataProvider provideLines
	 * @covers \UtfNormal\Validator::quickisNFCVerify
	 */
	public function testLine( $test, $line, $columns, $exceptions ): void {
		$stripped = $line;
		Validator::quickisNFCVerify( $stripped );

		$same = ( $line == $stripped );
		$len = mb_strlen( substr( $stripped, 0, strpos( $stripped, '|' ) ), 'UTF-8' );
		if ( $len == 0 ) {
			$len = strlen( substr( $stripped, 0, strpos( $stripped, '|' ) ) );
		}

		$ok = $same ^ ( $test >= 3 );

		$ok ^= in_array( $test, $exceptions );

		if ( $same ) {
			$ok &= ( $columns == $len );
		} else {
			# Each maximal subpart of an invalid sequence becomes a replacement
			# character, rather than each sequence, so the "|" column doesn't
			# line up; the test file allows this. Check instead that resyncing
			# didn't swallow any of the ASCII following an invalid sequence.
			$ok &= ( preg_replace( '/[\x80-\xff]/', '', $line ) === preg_replace( '/[\x80-\xff]/', '', $stripped ) );
		}

		$this->assertSame( 1, $ok );
	}

}
