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

namespace theme_netib\output;

/**
 * Labels every cell of the submissions table, so that the theme can stack its columns on a phone.
 *
 * @package    theme_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_assign_renderer extends \mod_assign\output\renderer {
    #[\Override]
    public function render_assign_grading_table(\assign_grading_table $table) {
        $attributes = [];
        foreach ($table->columns as $column => $index) {
            $attributes[$column] = [
                'data-column' => $column,
                'data-label' => trim(html_to_text($table->headers[$index] ?? '', 0, false)),
            ];
        }
        $table->set_columnsattributes($attributes);
        return parent::render_assign_grading_table($table);
    }
}
