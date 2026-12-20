## 5.0.0 / 2026-11-30 ##
* BREAKING CHANGE: PHP >= 8.3 is now required
* Security: Replace isolated combining characters to avoid corrupting HTML syntax (T387130)
* Security: Disallow classes during unserialization of unicode.org data (T436720)
* Performance: Add a workaround for quadratic worst-case in native normalizer_normalize() (T443645)
* Performance: Use mb_scrub() in quickIsNFCVerify() to bound memory use (T443103)
* Update tables from Unicode 8.0 to Unicode 16.0
* Fix deprecations from PHP 8.5 and use modern PHP features
* Other minor bug fixes
* Update dev dependencies

# 4.1.0 / 2026-12.20 ##
* BREAKING CHANGE: PHP >= 8.1 is now required
* Security: Replace isolated combining characters to avoid corrupting HTML syntax (T387130)
* Security: Disallow classes during unserialization of unicode.org data (T436720)
* Performance: Add a workaround for quadratic worst-case in native normalizer_normalize() (T443645)
* Performance: Use mb_scrub() in quickIsNFCVerify() to bound memory use (T443103)
* Update tables from Unicode 8.0 to Unicode 16.0
* Fix deprecations from PHP 8.5 and use modern PHP features
* Other minor bug fixes
* Update dev dependencies

## 4.0.0 / 2023-08-29 ##
* Micro optimization to code (Daimona Eaytoy)
* Add phan support to library (Reedy)
* Drop support for PHP 7.2 and 7.3 (James D. Forrester)
* cleanup: Various cleanups in library (Reedy)
* build: Update dependencies (James D. Forrester)

## 3.0.1 / 2021-01-30 ##
* Workaround mb_chr( 0 ) bug in PHP 7.2 (Kunal Mehta)
  * Utils::codepointToUtf8() is no longer deprecated.

## 3.0.0 / 2021-01-30 ##
* Replace a couple of methods with native functions (Max Semenik)
  * Utils::codepointToUtf8() is deprecated in favor of mb_chr()
  * Utils::utf8ToCodepoint() is deprecated in favor of mb_ord()
* Require mbstring PHP extension (Kunal Mehta)
* Drop support for PHP < 7.2, HHVM (James D. Forrester)
* Mark all constants as public (Reedy)

## 2.0.0 / 2018-02-26 ##
* Drop support for PHP 5.3 and PHP 5.4 (Timo Tijhof)
* Update to Unicode 8.0.0 (Brad Jorsch)

## 1.1.0 / 2016-10-05 ##
* Update to Unicode 6.3.0 (Brad Jorsch)

## 1.0.3 / 2015-08-29 ##
* Add description to composer.json (MarcoAurelio)
* Update repo bootstrap for libraries (Timo Tijhof)
* Add COPYING (Kunal Mehta)

## 1.0.2 / 2015-03-11 ##
* Use an explicit path when require'ing UtfNormalDataK.inc (Kunal Mehta)

## 1.0.1 / 2015-03-11 ##
* Ignore unnecessary files when exporting package (Kunal Mehta)

## 1.0.0 / 2015-03-06 ##
* Initial release, split from MediaWiki (Brooke Vibber & Kunal Mehta)
