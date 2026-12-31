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

namespace local_netib;

/**
 * Words of a school in place of Moodle's own, on the pages that Moodle draws.
 *
 * They are stored with Moodle's language customisation, so a platform administrator can change each of them at Site
 * administration > General > Language > Language customisation. A word that somebody has changed there is left alone.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class terms {
    /** Strings by component. A class section is a cohort for the school and a group in each course. */
    public const WORDS = [
        'core' => [
            'group' => 'Class section',
            'groups' => 'Class sections',
            'groupsnone' => 'No class sections',
            'groupsseparate' => 'Separate class sections',
            'groupsvisible' => 'Visible class sections',
        ],
        'core_group' => ['allgroups' => 'All class sections'],
        'core_cohort' => ['cohort' => 'Class section', 'cohorts' => 'Class sections'],
        'gradereport_grader' => ['pluginname' => 'Gradebook'],
        'gradereport_user' => ['pluginname' => 'Student grades'],
        'gradereport_overview' => ['pluginname' => 'My grades'],
        'assign' => [
            'addsubmission' => 'Submit homework',
            'editsubmission' => 'Change homework',
        ],
        'assignsubmission_onlinetext' => ['pluginname' => 'Type an answer', 'onlinetext' => 'Type an answer'],
        'assignsubmission_file' => ['pluginname' => 'Upload work', 'file' => 'Upload work'],
    ];

    /**
     * Writes the words into the English language customisation of the site.
     *
     * @return int How many were changed.
     */
    public static function apply(): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/admin/tool/customlang/locallib.php');

        \tool_customlang_utils::checkout('en');
        $changed = 0;
        foreach (self::WORDS as $component => $words) {
            $name = $component === 'assign' ? 'mod_assign' : $component;
            foreach ($words as $id => $word) {
                $string = $DB->get_record_sql('SELECT s.* FROM {tool_customlang} s
                    JOIN {tool_customlang_components} c ON c.id = s.componentid
                    WHERE s.lang = ? AND c.name = ? AND s.stringid = ?', ['en', $name, $id]);
                if (!$string || $string->local !== null || $string->master === $word) {
                    continue;
                }
                $DB->update_record('tool_customlang', [
                    'id' => $string->id, 'local' => $word, 'modified' => 1, 'timecustomized' => time(), 'outdated' => 0,
                ]);
                $changed++;
            }
        }
        if ($changed) {
            \tool_customlang_utils::checkin('en');
        }
        return $changed;
    }
}
