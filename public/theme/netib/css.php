<?php
// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// 2Netib is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with 2Netib.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Sends the small stylesheet of the 2Netib pages. Cached by the browser until the theme revision changes.
 *
 * Moodle's own stylesheet is 228 KB compressed because it covers every page of Moodle. These pages need a small part of it.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Like theme/styles.php: no session and no database, so that it answers fast.
define('NO_DEBUG_DISPLAY', true);
define('ABORT_AFTER_CONFIG', true);
// phpcs:ignore moodle.Files.RequireLogin.Missing
require('../../config.php');

$rev = min_clean_param(ltrim((string) min_get_slash_argument(), '/'), 'INT');
$css = file_get_contents(__DIR__ . '/style/base.css') . file_get_contents(__DIR__ . '/style/components.css')
    . file_get_contents(__DIR__ . '/style/frame.css');
$css = str_replace(['[[wwwroot]]', '[[rev]]'], [$CFG->wwwroot, $rev], $css);
$css = preg_replace(['~/\*.*?\*/~s', '~\s*\n\s*~'], ['', "\n"], $css);

header('Content-Type: text/css; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if (min_is_revision_valid_and_current($rev)) {
    header('Cache-Control: public, max-age=31536000, immutable');
} else {
    header('Cache-Control: no-cache');
}
if (!min_enable_zlib_compression()) {
    header('Content-Length: ' . strlen($css));
}
echo $css;
