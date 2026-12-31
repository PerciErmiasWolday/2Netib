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

namespace local_netib\local;

/**
 * Converts between plain text in a text box and the simple HTML that Moodle stores for it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plain_text {
    /**
     * Whether HTML can be edited as plain text without losing anything.
     *
     * @param string $html
     * @return bool
     */
    public static function is_plain(string $html): bool {
        return !preg_match('~<(?!/?p>|br\s*/?>)[a-z/!]~i', $html);
    }

    /**
     * Plain text of simple HTML.
     *
     * @param string $html
     * @return string
     */
    public static function from_html(string $html): string {
        $text = preg_replace(['~\s*<br\s*/?>[ \t]*\n?~i', '~</p>\s*<p>~i', '~</?p>~i'], ["\n", "\n\n", ''], $html);
        return trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * HTML of plain text.
     *
     * @param string $text
     * @return string
     */
    public static function to_html(string $text): string {
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === '' ? '' : '<p>' . str_replace(["\n\n", "\n"], ['</p><p>', '<br>'], s($text)) . '</p>';
    }
}
