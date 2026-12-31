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
 * Applies 2Netib's site settings and roles. Safe to run again.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** Capabilities a school administrator must not inherit from the manager archetype. */
    private const SCHOOLADMIN_REMOVED = [
        'moodle/role:manage',
        'moodle/role:override',
        'moodle/role:safeoverride',
        'moodle/user:loginas',
        'moodle/site:config',
        'moodle/site:configview',
        'moodle/site:readallmessages',
        'moodle/webservice:createtoken',
        'moodle/webservice:managealltokens',
        'moodle/api:createtoken',
        'moodle/site:manageoauth2clients',
        // Program code or unfiltered HTML that would run in a teacher's browser, with that teacher's rights.
        'enrol/lti:config',
        'moodle/h5p:deploy',
        'moodle/h5p:updatelibraries',
        'moodle/site:trustcontent',
        'tool/customlang:edit',
        'tool/usertours:managetours',
        // Grades by another route: a restored course brings the grades in its file, a reset removes them.
        'moodle/course:reset',
        'moodle/restore:createuser',
        'moodle/restore:userinfo',
        'tool/recyclebin:restoreitems',
        // Teaching. A school administrator runs the school; whoever also teaches gets a teacher's role in that course.
        'moodle/course:activityvisibility',
        'moodle/course:manageactivities',
        'moodle/course:movesections',
        'moodle/course:sectionvisibility',
        'moodle/course:setcurrentsection',
        'moodle/course:managescales',
        'moodle/course:markcomplete',
        'moodle/course:overridecompletion',
        'moodle/competency:competencygrade',
        'moodle/competency:planreview',
        'moodle/competency:usercompetencyreview',
        'moodle/rating:rate',
        'mod/forum:grade',
        'mod/forum:rate',
    ];

    /** Gives and takes teaching roles, and nothing else. Whoever holds this approves that a school administrator teaches. */
    private const APPOINTMENTS_ALLOWED = [
        'local/netib:approveteaching',
        'enrol/manual:enrol',
        'enrol/manual:manage',
        'enrol/manual:unenrol',
        'moodle/category:viewcourselist',
        'moodle/course:enrolreview',
        'moodle/course:managegroups',
        'moodle/course:view',
        'moodle/course:viewhiddencourses',
        'moodle/course:viewparticipants',
        'moodle/role:assign',
        'moodle/site:accessallgroups',
        'moodle/site:viewfullnames',
        'moodle/user:viewdetails',
    ];

    /** Groups of capabilities whose changing half belongs to teachers, not to school administrators. */
    private const TEACHING_AREAS = ['gradeimport/', 'gradepenalty/', 'mod/', 'moodle/grade:', 'moodle/question:'];

    /** Read-only oversight of the courses in a department's category. */
    private const DEPARTMENTHEAD_ALLOWED = [
        'moodle/category:viewcourselist',
        'moodle/course:view',
        'moodle/course:viewparticipants',
        'moodle/course:viewhiddencourses',
        'moodle/course:viewhiddenactivities',
        'moodle/course:viewhiddensections',
        'moodle/site:accessallgroups',
        'moodle/site:viewfullnames',
        'moodle/site:viewreports',
        'moodle/user:viewdetails',
        'moodle/grade:view',
        'moodle/grade:viewall',
        'moodle/grade:viewhidden',
        'moodle/grade:export',
        'gradereport/grader:view',
        'gradereport/user:view',
        'gradeexport/ods:view',
        'gradeexport/txt:view',
        'gradeexport/xls:view',
        'mod/assign:view',
        'mod/assign:viewgrades',
        'mod/quiz:view',
        'mod/quiz:viewreports',
        'report/outline:view',
        'report/progress:view',
    ];

    /** Applied on the child's user context only. */
    private const PARENT_ALLOWED = [
        'moodle/user:viewdetails',
        'moodle/user:viewalldetails',
        'moodle/user:viewuseractivitiesreport',
        'moodle/grade:viewall',
        'tool/policy:acceptbehalf',
    ];

    /**
     * Runs everything.
     */
    public static function run(): void {
        self::apply_settings();
        self::apply_roles();
    }

    /**
     * Site settings that make this a 2Netib site. All of them remain editable in site administration.
     */
    private static function apply_settings(): void {
        global $CFG;

        $settings = [
            'theme' => 'netib',
            // Records of minors: nothing is visible without an account, and accounts come from the school.
            'forcelogin' => 1,
            'guestloginbutton' => 0,
            'autologinguests' => 0,
            'registerauth' => '',
            'opentowebcrawlers' => 0,
            // Classmates see each other's names, not where or when they log in. Staff still see these.
            'hiddenuserfields' => 'city,country,timezone,firstaccess,lastaccess,lastip',
            // One dashboard, not two.
            'defaulthomepage' => '/local/netib/index.php',
            'enabledashboard' => 0,
            'enablemycourses' => 1,
            'timezone' => 'Africa/Addis_Ababa',
            'country' => 'ET',
            'enableavailability' => 1,
            'enablecompletion' => 1,
            // Letters follow the boundaries in Grades > Letters, which each school sets for itself.
            'grade_report_user_showlettergrade' => 1,
            // Totals leave hidden work out. Otherwise one unpublished homework takes every student's total away.
            'grade_report_user_showtotalsifcontainhidden' => 1,
            'grade_report_overview_showtotalsifcontainhidden' => 1,
            // Descriptions written by anyone are cleaned of scripts, so nobody can act with the rights of whoever reads them.
            'forceclean' => 1,
        ];
        foreach ($settings as $name => $value) {
            set_config($name, $value);
        }
        // Off until an institution without minors switches it on. Never overwritten afterwards.
        if (get_config('local_netib', 'studentmessages') === false) {
            set_config('studentmessages', 0, 'local_netib');
        }
        // Moodle remembers the defaults above for each course.
        \cache_helper::purge_by_definition('core', 'gradesetting');
        set_config('default', 1, 'assignsubmission_onlinetext');
        set_config('submissiondrafts', 1, 'assign');
        // Class sections are separate: a teaching assistant works with the sections they were put in, and no others.
        set_config('groupmode', SEPARATEGROUPS, 'moodlecourse');
        // This filter turns every mention of an activity's name into a link. For that it reads the whole course to show one text,
        // and it fails while a teacher is adding an activity. A teacher can still switch it on for a course.
        require_once($CFG->libdir . '/filterlib.php');
        filter_set_global_state('activitynames', TEXTFILTER_OFF);
        self::settle_annotation();
        theme_reset_all_caches();
    }

    /**
     * Offers writing on students' pages only where the server can do it. It needs Ghostscript to turn work into pages.
     */
    private static function settle_annotation(): void {
        $test = \assignfeedback_editpdf\pdf::test_gs_path(false);
        if ($test->status !== \assignfeedback_editpdf\pdf::GSPATH_OK) {
            set_config('disabled', 1, 'assignfeedback_editpdf');
        }
    }

    /**
     * Creates or refreshes the 2Netib roles.
     */
    private static function apply_roles(): void {
        global $DB;

        // Only the platform administrator may hold site-level roles above this one.
        $schooladmin = self::ensure_role('schooladmin', 'manager', [CONTEXT_SYSTEM, CONTEXT_COURSECAT]);
        $system = \core\context\system::instance();
        foreach (self::SCHOOLADMIN_REMOVED as $capability) {
            unassign_capability($capability, $schooladmin, $system);
        }
        foreach ($DB->get_records('role_capabilities', ['roleid' => $schooladmin, 'contextid' => $system->id]) as $held) {
            $info = get_capability_info($held->capability);
            // Reading stays, and so does writing in forums, where a school publishes its announcements.
            $isteaching = $info && ($info->captype === 'write' || str_starts_with($held->capability, 'gradeimport/'))
                && !str_starts_with($held->capability, 'mod/forum:')
                && array_filter(self::TEACHING_AREAS, static fn($area) => str_starts_with($held->capability, $area));
            if ($isteaching) {
                unassign_capability($held->capability, $schooladmin, $system);
            }
        }
        // Switching to the role of a teacher would give all of that back.
        $DB->delete_records('role_allow_switch', ['roleid' => $schooladmin]);

        $departmenthead = self::ensure_role('departmenthead', '', [CONTEXT_COURSECAT]);
        self::allow($departmenthead, self::DEPARTMENTHEAD_ALLOWED);

        $parent = self::ensure_role('parent', '', [CONTEXT_USER]);
        self::allow($parent, self::PARENT_ALLOWED);

        $DB->set_field('role', 'name', get_string('role_teacher', 'local_netib'), ['shortname' => 'teacher']);
        // An announcement reaches the whole course, and an assistant works with some sections only. A school that wants it
        // otherwise changes the role, and this does not change it back.
        if (!get_config('local_netib', 'assistantnews')) {
            $assistant = $DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
            assign_capability('mod/forum:addnews', CAP_PREVENT, $assistant, $system->id, true);
            set_config('assistantnews', 1, 'local_netib');
        }

        $appointments = self::ensure_role('appointments', '', [CONTEXT_SYSTEM, CONTEXT_COURSECAT]);
        self::allow($appointments, self::APPOINTMENTS_ALLOWED);

        // Each hands out these roles and no others. A school administrator who could make teachers could make themselves one,
        // or an account of their own, and grade with it.
        $teaching = ['editingteacher', 'teacher'];
        $others = ['departmenthead', 'student', 'parent'];
        self::let_assign($schooladmin, $others, [...$others, ...$teaching]);
        self::let_assign($appointments, $teaching, [...$others, ...$teaching]);
        $system->mark_dirty();
        accesslib_clear_all_caches(true);
    }

    /**
     * Sets which roles the holders of a role may give and take, and which they see.
     *
     * @param int $roleid
     * @param string[] $assign Short names.
     * @param string[] $view Short names.
     */
    private static function let_assign(int $roleid, array $assign, array $view): void {
        global $DB;

        foreach (['role_allow_assign', 'role_allow_view', 'role_allow_override'] as $table) {
            $DB->delete_records($table, ['roleid' => $roleid]);
        }
        foreach ($DB->get_records_list('role', 'shortname', $view) as $role) {
            core_role_set_view_allowed($roleid, $role->id);
            if (in_array($role->shortname, $assign)) {
                core_role_set_assign_allowed($roleid, $role->id);
            }
        }
    }

    /**
     * Finds or creates a role.
     *
     * @param string $shortname
     * @param string $archetype Archetype whose default capabilities it gets, or an empty string.
     * @param int[] $contextlevels Where it can be assigned.
     * @return int Role id.
     */
    private static function ensure_role(string $shortname, string $archetype, array $contextlevels): int {
        global $DB;

        $roleid = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        if (!$roleid) {
            $roleid = create_role(
                get_string("role_$shortname", 'local_netib'),
                $shortname,
                get_string("role_{$shortname}_desc", 'local_netib'),
                $archetype,
            );
            if ($archetype) {
                reset_role_capabilities($roleid);
            }
        }
        set_role_contextlevels($roleid, $contextlevels);
        return (int) $roleid;
    }

    /**
     * Allows capabilities at system level, skipping any that this installation does not have.
     *
     * @param int $roleid
     * @param string[] $capabilities
     */
    private static function allow(int $roleid, array $capabilities): void {
        $system = \core\context\system::instance();
        foreach ($capabilities as $capability) {
            if (get_capability_info($capability)) {
                assign_capability($capability, CAP_ALLOW, $roleid, $system, true);
            }
        }
    }
}
