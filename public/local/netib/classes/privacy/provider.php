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

namespace local_netib\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider: this plugin stores nothing about anybody except what a teacher set last.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        return $collection->add_user_preference('local_netib_homework', 'privacy:preference:homework')
            ->add_user_preference('local_netib_lasthomework', 'privacy:preference:lasthomework')
            ->add_user_preference('local_netib_lastannouncement', 'privacy:preference:lastannouncement')
            ->add_user_preference('local_netib_lastmaterial', 'privacy:preference:lastmaterial');
    }

    #[\Override]
    public static function export_user_preferences(int $userid) {
        foreach (get_user_preferences(null, null, $userid) as $name => $value) {
            if (!str_starts_with($name, 'local_netib_')) {
                continue;
            }
            $key = match (true) {
                str_starts_with($name, 'local_netib_homework_') => 'homework',
                str_starts_with($name, 'local_netib_lastannouncement') => 'lastannouncement',
                str_starts_with($name, 'local_netib_lastmaterial') => 'lastmaterial',
                default => 'lasthomework',
            };
            writer::export_user_preference('local_netib', $name, $value, get_string("privacy:preference:$key", 'local_netib'));
        }
    }
}
