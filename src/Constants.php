<?php
declare( strict_types = 1 );

namespace UtfNormal;

/**
 * @license GPL-2.0-or-later
 * @file
 */

/**
 * Some constant definitions for the unicode normalization module.
 *
 * Note: these constants must all be resolvable at compile time by HipHop,
 * since this file will not be executed during request startup for a compiled
 * MediaWiki.
 *
 * @ingroup UtfNormal
 */
class Constants {
	public const int UNICODE_HANGUL_FIRST = 0xac00;
	public const int UNICODE_HANGUL_LAST = 0xd7a3;

	public const int UNICODE_HANGUL_LBASE = 0x1100;
	public const int UNICODE_HANGUL_VBASE = 0x1161;
	public const int UNICODE_HANGUL_TBASE = 0x11a7;

	public const int UNICODE_HANGUL_LCOUNT = 19;
	public const int UNICODE_HANGUL_VCOUNT = 21;
	public const int UNICODE_HANGUL_TCOUNT = 28;

	public const int UNICODE_HANGUL_NCOUNT = self::UNICODE_HANGUL_VCOUNT * self::UNICODE_HANGUL_TCOUNT;

	public const int UNICODE_HANGUL_LEND = self::UNICODE_HANGUL_LBASE + self::UNICODE_HANGUL_LCOUNT - 1;
	public const int UNICODE_HANGUL_VEND = self::UNICODE_HANGUL_VBASE + self::UNICODE_HANGUL_VCOUNT - 1;
	public const int UNICODE_HANGUL_TEND = self::UNICODE_HANGUL_TBASE + self::UNICODE_HANGUL_TCOUNT - 1;

	public const int UNICODE_SURROGATE_FIRST = 0xd800;
	public const int UNICODE_SURROGATE_LAST = 0xdfff;
	public const int UNICODE_MAX = 0x10ffff;
	public const int UNICODE_REPLACEMENT = 0xfffd;

	# codepointToUtf8( UNICODE_HANGUL_FIRST )
	public const string UTF8_HANGUL_FIRST = "\xea\xb0\x80";
	# codepointToUtf8( UNICODE_HANGUL_LAST )
	public const string UTF8_HANGUL_LAST = "\xed\x9e\xa3";

	# codepointToUtf8( UNICODE_HANGUL_LBASE )
	public const string UTF8_HANGUL_LBASE = "\xe1\x84\x80";
	# codepointToUtf8( UNICODE_HANGUL_VBASE )
	public const string UTF8_HANGUL_VBASE = "\xe1\x85\xa1";
	# codepointToUtf8( UNICODE_HANGUL_TBASE )
	public const string UTF8_HANGUL_TBASE = "\xe1\x86\xa7";

	# codepointToUtf8( UNICODE_HANGUL_LEND )
	public const string UTF8_HANGUL_LEND = "\xe1\x84\x92";
	# codepointToUtf8( UNICODE_HANGUL_VEND )
	public const string UTF8_HANGUL_VEND = "\xe1\x85\xb5";
	# codepointToUtf8( UNICODE_HANGUL_TEND )
	public const string UTF8_HANGUL_TEND = "\xe1\x87\x82";

	# codepointToUtf8( UNICODE_SURROGATE_FIRST )
	public const string UTF8_SURROGATE_FIRST = "\xed\xa0\x80";
	# codepointToUtf8( UNICODE_SURROGATE_LAST )
	public const string UTF8_SURROGATE_LAST = "\xed\xbf\xbf";
	# codepointToUtf8( UNICODE_MAX )
	public const string UTF8_MAX = "\xf4\x8f\xbf\xbf";
	# codepointToUtf8( UNICODE_REPLACEMENT )
	public const string UTF8_REPLACEMENT = "\xef\xbf\xbd";
	# public const UTF8_REPLACEMENT = '!';

	public const string UTF8_OVERLONG_A = "\xc1\xbf";
	public const string UTF8_OVERLONG_B = "\xe0\x9f\xbf";
	public const string UTF8_OVERLONG_C = "\xf0\x8f\xbf\xbf";

	# These two ranges are illegal
	# codepointToUtf8( 0xfdd0 )
	public const string UTF8_FDD0 = "\xef\xb7\x90";
	# codepointToUtf8( 0xfdef )
	public const string UTF8_FDEF = "\xef\xb7\xaf";
	# codepointToUtf8( 0xfffe )
	public const string UTF8_FFFE = "\xef\xbf\xbe";
	# codepointToUtf8( 0xffff )
	public const string UTF8_FFFF = "\xef\xbf\xbf";

	public const bool UTF8_HEAD = false;
	public const bool UTF8_TAIL = true;

}
