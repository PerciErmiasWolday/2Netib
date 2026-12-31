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
 * Announcements of courses. They are the discussions of Moodle's announcements forum, which stays their only home: whatever is
 * written here also appears there, in notifications and in backups, and the other way round.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class announcements {
    /**
     * The announcements forums of a course.
     *
     * @param int $courseid
     * @return int[] Instance ids.
     */
    public static function forum_ids(int $courseid): array {
        global $DB;
        static $known = [];
        if (!isset($known[$courseid]) || PHPUNIT_TEST) {
            $known[$courseid] = array_map('intval', $DB->get_fieldset('forum', 'id', ['course' => $courseid, 'type' => 'news']));
        }
        return $known[$courseid];
    }

    /**
     * Latest announcements that the current user may read, newest first.
     *
     * @param \stdClass[] $courses Keyed by id.
     * @param int $limit
     * @return \stdClass[]
     */
    public static function latest(array $courses, int $limit): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        if (!$courses) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses));
        $forums = $DB->get_records_select_menu('forum', "type = 'news' AND course $insql", $params, '', 'id, course');

        $found = [];
        foreach ($forums as $forumid => $courseid) {
            $course = $courses[$courseid];
            $cm = course_activities::visible($course, 'forum')[$forumid] ?? null;
            if (!$cm) {
                continue;
            }
            // Core applies the capability, group and timed-post rules here.
            foreach (forum_get_discussions($cm, 'd.timemodified DESC', true, -1, $limit, false, -1, 0, 0) as $post) {
                $starts = (int) $post->timestart;
                $found[] = (object) [
                    'id' => (int) $post->discussion,
                    'postid' => (int) $post->id,
                    'subject' => format_string($post->name, true, ['context' => $cm->context, 'escape' => false]),
                    'summary' => shorten_text(trim(html_to_text($post->message, 0, false)), 140),
                    'coursename' => format_string($course->fullname, true, ['context' => $cm->context, 'escape' => false]),
                    'author' => fullname($post, has_capability('moodle/site:viewfullnames', $cm->context)),
                    'groupid' => (int) $post->groupid,
                    'time' => max($starts, (int) $post->timemodified),
                    'isscheduled' => $starts > time(),
                    'hasfiles' => (bool) $post->attachment,
                    'isunread' => false,
                    'isown' => $post->userid == $USER->id,
                    'url' => self::url((int) $post->discussion)->out(false),
                ];
            }
        }
        usort($found, static fn($a, $b) => $b->time <=> $a->time);
        $found = array_slice($found, 0, $limit);

        // Moodle's own record of what somebody has read. Like Moodle, this calls nothing old unread.
        // What people write themselves is not news to them.
        $recent = array_filter($found, static fn($one) => !$one->isown && $one->time > time() - $CFG->forum_oldpostdays * DAYSECS);
        if ($recent) {
            [$insql, $params] = $DB->get_in_or_equal(array_column($recent, 'postid'));
            $read = $DB->get_fieldset_select('forum_read', 'postid', "userid = ? AND postid $insql", [$USER->id, ...$params]);
            foreach ($recent as $one) {
                $one->isunread = !in_array($one->postid, $read);
            }
        }
        return $found;
    }

    /**
     * The page of one announcement.
     *
     * @param int $discussionid
     * @return \core\url
     */
    public static function url(int $discussionid): \core\url {
        return new \core\url('/local/netib/announcement.php', ['d' => $discussionid]);
    }

    /**
     * One announcement, if the current user may read it. It counts as read from now on.
     *
     * @param \stdClass $discussion Row of forum_discussions.
     * @param \cm_info $cm Its forum.
     * @return \stdClass
     */
    public static function read(\stdClass $discussion, \cm_info $cm): \stdClass {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $forum = $DB->get_record('forum', ['id' => $discussion->forum], '*', MUST_EXIST);
        $post = forum_get_post_full($discussion->firstpost);
        if (
            !$post || !forum_user_can_see_discussion($forum, $discussion, $cm->context)
                || !forum_user_can_see_post($forum, $discussion, $post, null, $cm, false)
        ) {
            throw new \moodle_exception('noviewdiscussionspermission', 'forum');
        }
        forum_discussion_view($cm->context, $forum, $discussion);
        if (!$DB->record_exists('forum_read', ['userid' => $USER->id, 'postid' => $post->id])) {
            forum_tp_add_read_record($USER->id, $post->id);
        }
        // The notification about it has done its work.
        $DB->set_field_select(
            'notifications',
            'timeread',
            time(),
            "useridto = :userid AND timeread IS NULL AND component = 'mod_forum' AND " . $DB->sql_like('contexturl', ':url'),
            ['userid' => $USER->id, 'url' => '%/mod/forum/discuss.php?d=' . (int) $discussion->id . '#%'],
        );

        $message = file_rewrite_pluginfile_urls($post->message, 'pluginfile.php', $cm->context->id, 'mod_forum', 'post', $post->id);
        $canmanage = has_capability('mod/forum:editanypost', $cm->context)
            || ($post->userid == $USER->id && has_capability('mod/forum:addnews', $cm->context));
        return (object) [
            'subject' => format_string($discussion->name, true, ['context' => $cm->context, 'escape' => false]),
            'author' => fullname($post, has_capability('moodle/site:viewfullnames', $cm->context)),
            'authorid' => (int) $post->userid,
            'time' => max((int) $discussion->timestart, (int) $post->created),
            'isscheduled' => $discussion->timestart > time(),
            'groupid' => (int) $discussion->groupid,
            'message' => format_text($message, $post->messageformat, ['context' => $cm->context, 'para' => false]),
            'files' => get_file_storage()->get_area_files(
                $cm->context->id,
                'mod_forum',
                'attachment',
                $post->id,
                'filename',
                false,
            ),
            // Answers are rare here, and Moodle's page has everything for them.
            'answers' => $DB->count_records_select('forum_posts', 'discussion = ? AND parent <> 0', [$discussion->id]),
            'editurl' => $canmanage ? new \core\url('/mod/forum/post.php', ['edit' => $post->id]) : null,
            'deleteurl' => $canmanage ? new \core\url('/mod/forum/post.php', ['delete' => $post->id]) : null,
        ];
    }

    /**
     * The forum in which the current user may announce something, and to whom.
     *
     * @param \stdClass $course
     * @return \stdClass|null With forum, cm and audiences (names keyed by group id, -1 for everyone). Null when they may not.
     */
    public static function get_place(\stdClass $course): ?\stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $context = \core\context\course::instance($course->id);
        if (!has_capability('mod/forum:addnews', $context)) {
            return null;
        }
        $forum = forum_get_course_forum($course->id, 'news');
        if (!$forum) {
            return null;
        }
        $cm = get_fast_modinfo($course)->get_instances_of('forum')[$forum->id] ?? null;
        if (!$cm || !$cm->uservisible || !has_capability('mod/forum:addnews', $cm->context)) {
            return null;
        }

        $audiences = [];
        if (forum_user_can_post_discussion($forum, -1, -1, $cm, $cm->context)) {
            $audiences[-1] = get_string('everyoneincourse', 'local_netib');
        }
        $sections = homework::get_class_sections($course->id);
        $mode = groups_get_activity_groupmode($cm);
        if ($mode == NOGROUPS) {
            // Without groups the forum shows everything to everybody. Someone who may change that can still write to one section.
            if (has_capability('moodle/course:manageactivities', $cm->context) && !$course->groupmodeforce) {
                $audiences += $sections;
            }
        } else {
            foreach ($sections as $id => $name) {
                if (forum_user_can_post_discussion($forum, $id, -1, $cm, $cm->context)) {
                    $audiences[$id] = $name;
                }
            }
        }
        return $audiences ? (object) ['forum' => $forum, 'cm' => $cm, 'audiences' => $audiences] : null;
    }

    /**
     * Publishes an announcement.
     *
     * @param \stdClass $course
     * @param \stdClass $data With subject, message (plain text), groupid, draftid (attachments) and starts (0 for now).
     * @return int The discussion.
     */
    public static function create(\stdClass $course, \stdClass $data): int {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        require_once($CFG->libdir . '/completionlib.php');

        $place = self::get_place($course);
        if (!$place || !isset($place->audiences[$data->groupid])) {
            throw new \moodle_exception('cannotcreatediscussion', 'forum');
        }
        [$forum, $cm] = [$place->forum, $place->cm];
        if ($data->groupid > 0 && groups_get_activity_groupmode($cm) != SEPARATEGROUPS) {
            // What is written for one section is only for that section. Earlier announcements were for everyone and stay so.
            \core_courseformat\formatactions::cm($course)->set_groupmode($cm->id, SEPARATEGROUPS);
            $cm = get_fast_modinfo($course)->get_cm($cm->id);
            if (groups_get_activity_groupmode($cm) != SEPARATEGROUPS) {
                throw new \moodle_exception('cannotcreatediscussion', 'forum');
            }
        }
        forum_check_blocking_threshold(forum_check_throttling($forum, $cm));

        $starts = !empty($CFG->forum_enabletimedposts) ? (int) $data->starts : 0;
        $discussion = (object) [
            'course' => $course->id,
            'forum' => $forum->id,
            'name' => trim($data->subject),
            'subject' => trim($data->subject),
            'message' => plain_text::to_html($data->message),
            'messageformat' => FORMAT_HTML,
            'messagetrust' => 0,
            'itemid' => 0,
            'groupid' => (int) $data->groupid,
            // Nobody waits for the time in which a forum lets people correct themselves: a notice about tomorrow is needed today.
            'mailnow' => $starts ? 0 : 1,
            'timestart' => $starts,
            'timeend' => 0,
            'timelocked' => 0,
            'pinned' => FORUM_DISCUSSION_UNPINNED,
            'attachments' => has_capability('mod/forum:createattachment', $cm->context) ? (int) $data->draftid : 0,
        ];
        // The third argument only has to exist for the attachments to be saved, as in mod_forum's web service.
        $discussion->id = forum_add_discussion($discussion, $discussion->attachments ?: null);
        $event = \mod_forum\event\discussion_created::create([
            'context' => $cm->context,
            'objectid' => $discussion->id,
            'other' => ['forumid' => $forum->id],
        ]);
        $event->add_record_snapshot('forum_discussions', $discussion);
        $event->trigger();
        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) && ($forum->completiondiscussions || $forum->completionposts)) {
            $completion->update_state($cm, COMPLETION_COMPLETE);
        }
        forum_post_subscription((object) ['discussionsubscribe' => 1], $forum, $discussion);
        return (int) $discussion->id;
    }
}
