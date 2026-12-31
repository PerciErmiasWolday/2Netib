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
 * Which class sections (groups) a member of staff may work with in a course.
 *
 * Someone without Moodle's "access all groups" capability, such as a teaching assistant, is limited to the sections they
 * belong to. This holds whatever group mode an activity uses.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scope {
    /** All the reader's own sections together. */
    public const MINE = 0;
    /** Everyone in the course. */
    public const EVERYONE = -1;

    /**
     * Constructor.
     *
     * @param int $selected A group id, MINE or EVERYONE.
     * @param int[]|null $groupids Groups to include, or null for everyone.
     * @param string[] $options Everything the reader may choose, keyed like $selected.
     */
    private function __construct(
        /** @var int A group id, MINE or EVERYONE. */
        public readonly int $selected,
        /** @var int[]|null Groups to include, or null for everyone. An empty list means nobody. */
        public readonly ?array $groupids,
        /** @var string[] What the reader may choose. */
        public readonly array $options,
    ) {
    }

    /**
     * The scope for the current user, corrected to what they are allowed to see.
     *
     * @param \core\context $context Course or activity.
     * @param int $courseid
     * @param int|null $wanted A group id, MINE or EVERYONE. Null for the usual choice.
     * @return self
     */
    public static function resolve(\core\context $context, int $courseid, ?int $wanted = null): self {
        global $USER;

        $sections = homework::get_class_sections($courseid);
        $mine = array_intersect_key($sections, array_flip(groups_get_user_groups($courseid, $USER->id)[0]));
        $seesall = !$sections || has_capability('moodle/site:accessallgroups', $context);

        $options = [];
        if ($mine) {
            $options[self::MINE] = implode(', ', $mine);
        }
        $options += $seesall ? $sections : $mine;
        if ($seesall) {
            $options[self::EVERYONE] = get_string('everyone', 'local_netib');
        }

        $selected = isset($options[$wanted ?? self::MINE]) ? $wanted ?? self::MINE : (int) array_key_first($options);
        if ($selected === self::MINE || !$options) {
            return new self(self::MINE, array_keys($mine), $options);
        }
        if (!$mine && $wanted === null) {
            $selected = self::EVERYONE;
        }
        return new self($selected, $selected === self::EVERYONE ? null : [$selected], $options);
    }

    /**
     * Name of the current choice, for display beside every count.
     *
     * @return string
     */
    public function get_name(): string {
        return $this->options[$this->selected] ?? get_string('nosections', 'local_netib');
    }

    /**
     * Keeps the people who are in scope.
     *
     * @param \stdClass[] $users Keyed by user id.
     * @return \stdClass[]
     */
    public function filter(array $users): array {
        global $DB;

        if ($this->groupids === null) {
            return $users;
        }
        if (!$this->groupids) {
            return [];
        }
        static $members = [];
        $key = implode(',', $this->groupids);
        if (!isset($members[$key]) || PHPUNIT_TEST) {
            [$insql, $params] = $DB->get_in_or_equal($this->groupids);
            $members[$key] = $DB->get_records_select_menu('groups_members', "groupid $insql", $params, '', 'DISTINCT userid, 1');
        }
        return array_intersect_key($users, $members[$key]);
    }
}
