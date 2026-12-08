<?php
declare( strict_types = 1 );

/**
 * Tests for UtfNormal\UtfNormal::cleanUp() function.
 *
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
 * Additional tests for UtfNormal\Validator::cleanUp() function, inclusion
 * regression checks for known problems.
 * Requires PHPUnit.
 *
 * @ingroup UtfNormal
 * @group Large
 *
 * @todo covers tags, will be UtfNormal\Validator::cleanUp once the below is resolved
 * @todo split me into test methods and providers per the below comment
 * @todo Document individual tests
 *
 * @covers \UtfNormal\Validator
 */
class CleanUpTest extends TestCase {
	public function testAscii(): void {
		$text = 'This is plain ASCII text.';
		$this->assertEquals( $text, Validator::cleanUp( $text ) );
	}

	public function testNull(): void {
		$text = "a \x00 null";
		$expect = "a \xef\xbf\xbd null";
		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testLatin(): void {
		$text = "L'\xc3\xa9cole";
		$this->assertEquals( $text, Validator::cleanUp( $text ) );
	}

	public function testLatinNormal(): void {
		$text = "L'e\xcc\x81cole";
		$expect = "L'\xc3\xa9cole";
		$this->assertEquals( $expect, Validator::cleanUp( $text ) );
	}

	/**
	 * This test is *very* expensive!
	 */
	public function XtestAllChars(): void {
		$rep = Constants::UTF8_REPLACEMENT;
		for ( $i = 0x0; $i < Constants::UNICODE_MAX; $i++ ) {
			$char = Utils::codepointToUtf8( $i );
			$clean = Validator::cleanUp( $char );
			$x = sprintf( "%04X", $i );

			if ( $i % 0x1000 == 0 ) {
				echo "U+$x\n";
			}

			if ( $i == 0x0009 ||
				$i == 0x000a ||
				$i == 0x000d ||
				( $i > 0x001f && $i < Constants::UNICODE_SURROGATE_FIRST ) ||
				( $i > Constants::UNICODE_SURROGATE_LAST && $i < 0xfffe ) ||
				( $i > 0xffff && $i <= Constants::UNICODE_MAX )
			) {
				if ( isset( Validator::$utfCanonicalComp[$char] )
					|| isset( Validator::$utfCanonicalDecomp[$char] )
				) {
					$comp = Validator::NFC( $char );
					$this->assertEquals(
						bin2hex( $comp ),
						bin2hex( $clean ),
						"U+$x should be decomposed"
					);
				} else {
					$this->assertEquals(
						bin2hex( $char ),
						bin2hex( $clean ),
						"U+$x should be intact"
					);
				}
			} else {
				$this->assertEquals( bin2hex( $rep ), bin2hex( $clean ), $x );
			}
		}
	}

	public static function provideAllBytes(): array {
		return [
			[ '', '' ],
			[ 'x', '' ],
			[ '', 'x' ],
			[ 'x', 'x' ],
		];
	}

	/**
	 * Whether $second may follow head byte $first in a well-formed UTF-8
	 * sequence, per table 3-7 of the Unicode Standard.
	 */
	private static function isWellFormedPrefix( int $first, int $second ): bool {
		[ $min, $max ] = match ( true ) {
			$first === 0xe0 => [ 0xa0, 0xbf ],
			$first === 0xed => [ 0x80, 0x9f ],
			$first === 0xf0 => [ 0x90, 0xbf ],
			$first === 0xf4 => [ 0x80, 0x8f ],
			$first >= 0xc2 && $first <= 0xf3 => [ 0x80, 0xbf ],
			# Never a head byte
			default => [ 1, 0 ],
		};
		return $second >= $min && $second <= $max;
	}

	/**
	 * @dataProvider provideAllBytes
	 */
	public function testBytes( $head, $tail ): void {
		for ( $i = 0x0; $i < 256; $i++ ) {
			$char = $head . chr( $i ) . $tail;
			$clean = Validator::cleanUp( $char );
			$x = sprintf( "%02X", $i );

			if ( $i == 0x0009 ||
				$i == 0x000a ||
				$i == 0x000d ||
				( $i > 0x001f && $i < 0x80 )
			) {
				$this->assertEquals(
					bin2hex( $char ),
					bin2hex( $clean ),
					"ASCII byte $x should be intact"
				);
				if ( $char != $clean ) {
					return;
				}
			} else {
				$norm = $head . Constants::UTF8_REPLACEMENT . $tail;
				$this->assertEquals(
					bin2hex( $norm ),
					bin2hex( $clean ),
					"Forbidden byte $x should be rejected"
				);
				if ( $norm != $clean ) {
					return;
				}
			}
		}
	}

	/**
	 * @dataProvider provideAllBytes
	 */
	public function testDoubleBytes( $head, $tail ): void {
		for ( $first = 0xc0; $first < 0x100; $first += 2 ) {
			for ( $second = 0x80; $second < 0x100; $second += 2 ) {
				$char = $head . chr( $first ) . chr( $second ) . $tail;
				$clean = Validator::cleanUp( $char );
				$x = sprintf( "%02X,%02X", $first, $second );
				if ( $first > 0xc1 &&
					$first < 0xe0 &&
					$second < 0xc0
				) {
					$norm = Validator::NFC( $char );
					if ( $head === '' && $norm !== $clean ) {
						# Isolated combining characters in leading position
						# can get DOTTED CIRCLE inserted as prefix.
						$norm = "\u{25CC}" . $norm;
					}
					$this->assertEquals(
						bin2hex( $norm ),
						bin2hex( $clean ),
						"Pair $x should be intact"
					);
					if ( $norm != $clean ) {
						return;
					}
				} elseif ( $first > 0xfd || $second > 0xbf ) {
					# fe and ff are not legal head bytes -- expect two replacement chars
					$norm = $head . Constants::UTF8_REPLACEMENT . Constants::UTF8_REPLACEMENT . $tail;
					$this->assertEquals(
						bin2hex( $norm ),
						bin2hex( $clean ),
						"Forbidden pair $x should be rejected"
					);
					if ( $norm != $clean ) {
						return;
					}
				} else {
					# Truncated sequence, or else a head byte that can't be
					# followed by this tail byte, which is two bad bytes.
					$norm = $head . Constants::UTF8_REPLACEMENT .
						( self::isWellFormedPrefix( $first, $second ) ? '' : Constants::UTF8_REPLACEMENT ) .
						$tail;
					$this->assertEquals(
						bin2hex( $norm ),
						bin2hex( $clean ),
						"Forbidden pair $x should be rejected"
					);
					if ( $norm != $clean ) {
						return;
					}
				}
			}
		}
	}

	/**
	 * @dataProvider provideAllBytes
	 */
	public function testTripleBytes( $head, $tail ): void {
		for ( $first = 0xc0; $first < 0x100; $first += 2 ) {
			for ( $second = 0x80; $second < 0x100; $second += 2 ) {
				# for( $third = 0x80; $third < 0x100; $third++ ) {
				for ( $third = 0x80; $third < 0x81; $third++ ) {
					$char = $head . chr( $first ) . chr( $second ) . chr( $third ) . $tail;
					$clean = Validator::cleanUp( $char );
					$x = sprintf( "%02X,%02X,%02X", $first, $second, $third );

					if ( $first >= 0xe0 &&
						$first < 0xf0 &&
						$second < 0xc0 &&
						$third < 0xc0
					) {
						if ( $first == 0xe0 && $second < 0xa0 ) {
							# 0xe0 can't be followed by a tail byte below 0xa0, so three bad bytes
							$this->assertEquals(
								bin2hex( $head . str_repeat( Constants::UTF8_REPLACEMENT, 3 ) . $tail ),
								bin2hex( $clean ),
								"Overlong triplet $x should be rejected"
							);
						} elseif ( $first == 0xed &&
							( chr( $first ) . chr( $second ) . chr( $third ) ) >= Constants::UTF8_SURROGATE_FIRST
						) {
							# 0xed can't be followed by a tail byte above 0x9f, so three bad bytes
							$this->assertEquals(
								bin2hex( $head . str_repeat( Constants::UTF8_REPLACEMENT, 3 ) . $tail ),
								bin2hex( $clean ),
								"Surrogate triplet $x should be rejected"
							);
						} else {
							$norm = Validator::NFC( $char );
							if ( $head === '' && $norm !== $clean ) {
								# Isolated combining characters in leading position
								# can get DOTTED CIRCLE inserted as prefix.
								$norm = "\u{25CC}" . $norm;
							}
							$this->assertEquals(
								bin2hex( $norm ),
								bin2hex( $clean ),
								"Triplet $x should be intact"
							);
						}
					} elseif ( $first > 0xc1 && $first < 0xe0 && $second < 0xc0 ) {
						$norm = Validator::NFC( $head . chr( $first ) . chr( $second ) ) .
							  Constants::UTF8_REPLACEMENT . $tail;
						if ( $head === '' && $norm !== $clean ) {
							# Isolated combining characters in leading position
							# can get DOTTED CIRCLE inserted as prefix.
							$norm = "\u{25CC}" . $norm;
						}
						$this->assertEquals(
							bin2hex( $norm ),
							bin2hex( $clean ),
							"Valid 2-byte $x + broken tail"
						);
					} elseif ( $second > 0xc1 && $second < 0xe0 && $third < 0xc0 ) {
						$this->assertEquals(
							bin2hex( $head . Constants::UTF8_REPLACEMENT .
								Validator::NFC( chr( $second ) . chr( $third ) . $tail ) ),
							bin2hex( $clean ),
							"Broken head + valid 2-byte $x"
						);
					} elseif ( ( $first > 0xfd || $second > 0xfd ) &&
						( ( $second > 0xbf && $third > 0xbf ) ||
							( $second < 0xc0 && $third < 0xc0 ) ||
							( $second > 0xfd ) ||
							( $third > 0xfd ) )
					) {
						# fe and ff are not legal head bytes -- expect three replacement chars
						$this->assertEquals(
							bin2hex(
								$head . Constants::UTF8_REPLACEMENT .
								Constants::UTF8_REPLACEMENT . Constants::UTF8_REPLACEMENT . $tail
							),
							bin2hex( $clean ),
							"Forbidden triplet $x should be rejected"
						);
					} elseif ( $first > 0xc2 && $second < 0xc0 && $third < 0xc0 ) {
						# Truncated sequence, or else a head byte that can't be
						# followed by this tail byte, which is three bad bytes.
						$this->assertEquals(
							bin2hex( $head . str_repeat( Constants::UTF8_REPLACEMENT,
								self::isWellFormedPrefix( $first, $second ) ? 1 : 3 ) . $tail ),
							bin2hex( $clean ),
							"Forbidden triplet $x should be rejected"
						);
					} else {
						# Bad first byte, then a truncated sequence, or else
						# a head byte that can't be followed by this tail byte.
						$this->assertEquals(
							bin2hex( $head . str_repeat( Constants::UTF8_REPLACEMENT,
								self::isWellFormedPrefix( $second, $third ) ? 2 : 3 ) . $tail ),
							bin2hex( $clean ),
							"Forbidden triplet $x should be rejected"
						);
					}
				}
			}
		}
	}

	public function testChunkRegression(): void {
		# Check for regression against a chunking bug
		$text = "\x46\x55\xb8" .
			"\xdc\x96" .
			"\xee" .
			"\xe7" .
			"\x44" .
			"\xaa" .
			"\x2f\x25";
		$expect = "\x46\x55\xef\xbf\xbd" .
			"\xdc\x96" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\x44" .
			"\xef\xbf\xbd" .
			"\x2f\x25";

		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) ) );
	}

	public function testInterposeRegression(): void {
		$text = "\x4e\x30" .
			# bad tail
			"\xb1" .
			"\x3a" .
			# bad tail
			"\x92" .
			"\x62\x3a" .
			# bad tail
			"\x84" .
			"\x43" .
			# bad head
			"\xc6" .
			"\x3f" .
			# bad tail
			"\x92" .
			# bad tail
			"\xad" .
			"\x7d" .
			"\xd9\x95";

		$expect = "\x4e\x30" .
			"\xef\xbf\xbd" .
			"\x3a" .
			"\xef\xbf\xbd" .
			"\x62\x3a" .
			"\xef\xbf\xbd" .
			"\x43" .
			"\xef\xbf\xbd" .
			"\x3f" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\x7d" .
			"\xd9\x95";

		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testOverlongRegression(): void {
		$text = "\x67" .
			# forbidden ascii
			"\x1a" .
			# bad head
			"\xea" .
			# overlong sequence; 0xc1 is never a head byte, so two bad bytes
			"\xc1\xa6" .
			# bad tail
			"\xad" .
			# forbidden ascii
			"\x1c" .
			# bad tail
			"\xb0" .
			"\x3c" .
			# bad tail
			"\x9e";

		$expect = "\x67" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\x3c" .
			"\xef\xbf\xbd";
		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testSurrogateRegression(): void {
		$text =
			# surrogate 0xDD16; 0xed can't be followed by 0xb4, so three bad bytes
			"\xed\xb4\x96" .
			# bad tail
			"\x83" .
			# bad tail
			"\xb4" .
			# bad head
			"\xac";

		$expect = "\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd";

		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testBomRegression(): void {
		$text =
			# U+FFFE, illegal char
			"\xef\xbf\xbe" .
			# bad tail
			"\xb2" .
			# bad head
			"\xef" .
			"\x59";

		$expect = "\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\xef\xbf\xbd" .
			"\x59";

		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testForbiddenRegression(): void {
		# U+FFFF, illegal char
		$text = "\xef\xbf\xbf";
		$expect = "\xef\xbf\xbd";
		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testHangulRegression(): void {
		$text =
			# Hangul char
			"\xed\x9c\xaf" .
			# followed by another final jamo
			"\xe1\x87\x81";
		# Should *not* change.
		$expect = $text;
		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}

	public function testU0338(): void {
		$text = "\u{0338}<\u{0338}>\u{0338}";
		$expect = "\u{25CC}\u{0338}\u{226E}\u{226F}";
		$this->assertEquals(
			bin2hex( $expect ),
			bin2hex( Validator::cleanUp( $text ) )
		);
	}
}
