<?php
declare( strict_types = 1 );

/**
 * Copyright © 2004 Brooke Vibber <bvibber@pobox.com>
 * https://www.mediawiki.org/
 *
 * @license GPL-2.0-or-later
 * @file
 */

use PHPUnit\Framework\TestCase;
use UtfNormal\Constants;
use UtfNormal\Utils;
use UtfNormal\Validator;

/**
 * Implements the conformance test at:
 * http://www.unicode.org/Public/UNIDATA/NormalizationTest.txt
 *
 * @ingroup UtfNormal
 * @group UtfNormal
 * @group large
 */
class UtfNormalTest extends TestCase {

	private static array $testedChars = [];

	public static function provideNormalizationTest(): array {
		$in = fopen( __DIR__ . '/data/NormalizationTest.txt', "rt" );

		$testCases = [];
		while ( ( $line = fgets( $in ) ) !== false ) {
			[ $data, $comment ] = explode( '#', $line );
			if ( $data === '' ) {
				continue;
			}
			$matches = [];
			if ( preg_match( '/@Part([\d])/', $data, $matches ) ) {
				continue;
			}

			$columns = array_map(
				[ Utils::class, 'hexSequenceToUtf8' ],
				explode( ";", $data )
			);
			array_unshift( $columns, '' );

			self::$testedChars[$columns[1]] = true;
			$testCases[] = [ $columns, $comment ];
		}
		fclose( $in );

		return $testCases;
	}

	private function assertStringEquals( $a, $b, $desc ): void {
		$this->assertSame( Utils::utf8ToHexSequence( $a ), Utils::utf8ToHexSequence( $b ), $desc );
	}

	private function assertNFC( $c, $desc, $impl ): void {
		$this->assertStringEquals( $c[2], $impl( $c[1] ), $desc );
		$this->assertStringEquals( $c[2], $impl( $c[2] ), $desc );
		$this->assertStringEquals( $c[2], $impl( $c[3] ), $desc );
		$this->assertStringEquals( $c[4], $impl( $c[4] ), $desc );
		$this->assertStringEquals( $c[4], $impl( $c[5] ), $desc );
	}

	private function assertNFD( $c, $desc, $impl ): void {
		$this->assertStringEquals( $c[3], $impl( $c[1] ), $desc );
		$this->assertStringEquals( $c[3], $impl( $c[2] ), $desc );
		$this->assertStringEquals( $c[3], $impl( $c[3] ), $desc );
		$this->assertStringEquals( $c[5], $impl( $c[4] ), $desc );
		$this->assertStringEquals( $c[5], $impl( $c[5] ), $desc );
	}

	private function assertNFKC( $c, $desc, $impl ): void {
		$this->assertStringEquals( $c[4], $impl( $c[1] ), $desc );
		$this->assertStringEquals( $c[4], $impl( $c[2] ), $desc );
		$this->assertStringEquals( $c[4], $impl( $c[3] ), $desc );
		$this->assertStringEquals( $c[4], $impl( $c[4] ), $desc );
		$this->assertStringEquals( $c[4], $impl( $c[5] ), $desc );
	}

	private function assertNFKD( $c, $desc, $impl ): void {
		$this->assertStringEquals( $c[5], $impl( $c[1] ), $desc );
		$this->assertStringEquals( $c[5], $impl( $c[2] ), $desc );
		$this->assertStringEquals( $c[5], $impl( $c[3] ), $desc );
		$this->assertStringEquals( $c[5], $impl( $c[4] ), $desc );
		$this->assertStringEquals( $c[5], $impl( $c[5] ), $desc );
	}

	private function assertCleanUp( $c, $desc ): void {
		# Some of the test cases contain isolated combining characters.
		# Ensure we have a base character -- space is considered a base.
		$p = " ";
		$this->assertStringEquals( $p . $c[2], Validator::cleanUp( $p . $c[1] ), $desc );
		$this->assertStringEquals( $p . $c[2], Validator::cleanUp( $p . $c[2] ), $desc );
		$this->assertStringEquals( $p . $c[2], Validator::cleanUp( $p . $c[3] ), $desc );
		$this->assertStringEquals( $p . $c[4], Validator::cleanUp( $p . $c[4] ), $desc );
		$this->assertStringEquals( $p . $c[4], Validator::cleanUp( $p . $c[5] ), $desc );
	}

	/**
	 * @dataProvider provideNormalizationTest
	 * @coversNothing
	 */
	public function testNormals( $c, $desc ): void {
		$this->assertNFC( $c, $desc, Validator::toNFC( ... ) );
		$this->assertNFD( $c, $desc, Validator::toNFD( ... ) );
		$this->assertNFKC( $c, $desc, Validator::toNFKC( ... ) );
		$this->assertNFKD( $c, $desc, Validator::toNFKD( ... ) );
		$this->assertCleanUp( $c, $desc );
	}

	/**
	 * @dataProvider provideNormalizationTest
	 * @coversNothing
	 */
	public function testNativeNormals( $c, $desc ): void {
		if ( IntlChar::getUnicodeVersion()[0] < 16 ) {
			$this->markTestSkipped( 'PHP Unicode version is older than ours, some tests may not be supported' );
		}
		$this->assertNFC( $c, $desc, static fn ( $s ) => Validator::normalizerNormalize( $s, Normalizer::FORM_C ) );
		$this->assertNFD( $c, $desc, static fn ( $s ) => Validator::normalizerNormalize( $s, Normalizer::FORM_D ) );
		$this->assertNFKC( $c, $desc, static fn ( $s ) => Validator::normalizerNormalize( $s, Normalizer::FORM_KC ) );
		$this->assertNFKD( $c, $desc, static fn ( $s ) => Validator::normalizerNormalize( $s, Normalizer::FORM_KD ) );
		$this->assertCleanUp( $c, $desc );
	}

	public static function provideUnicodeData(): array {
		$in = fopen( dirname( __DIR__ ) . '/scripts/data/UnicodeData.txt', "rt" );
		$testCases = [];
		while ( ( $line = fgets( $in ) ) !== false ) {
			$cols = explode( ';', $line );
			try {
				$char = Utils::codepointToUtf8( hexdec( $cols[0] ) );
			} catch ( InvalidArgumentException $ex ) {
				// Skip codes out of range
				continue;
			}
			$desc = $cols[0] . ": " . $cols[1];
			if ( $char < "\x20" ||
				( $char >= Constants::UTF8_SURROGATE_FIRST && $char <= Constants::UTF8_SURROGATE_LAST )
			) {
				# Can't check NULL with the ICU plugin, as null bytes fail in C land.
				# Skip other control characters, as we strip them for XML safety.
				# Surrogates are illegal on their own or in UTF-8, ignore.
				continue;
			}
			if ( empty( self::$testedChars[$char] ) ) {
				$testCases[] = [ $char, $desc ];
			}
		}
		fclose( $in );

		return $testCases;
	}

	/**
	 * @depends testNormals
	 * @dataProvider provideUnicodeData
	 * @coversNothing
	 */
	public function testInvariant( $char, $desc ): void {
		$this->assertStringEquals( $char, Validator::toNFC( $char ), $desc );
		$this->assertStringEquals( $char, Validator::toNFD( $char ), $desc );
		$this->assertStringEquals( $char, Validator::toNFKC( $char ), $desc );
		$this->assertStringEquals( $char, Validator::toNFKD( $char ), $desc );
		# See ::assertCleanUp -- prefix with space to ensure combining
		# characters have a preceding base.
		$this->assertStringEquals( " $char", Validator::cleanUp( " $char" ), $desc );
	}
}
