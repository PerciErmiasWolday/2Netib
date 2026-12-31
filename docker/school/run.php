<?php
/**
 * Fills Selam Secondary School with the records of a semester, moves their dates, checks them and takes them away again.
 * For the development site on this computer only. What it does and why is described in README.md; ./docker/netib school calls it.
 */

namespace netibschool;

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/resourcelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/calendar/lib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/mod/forum/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
foreach (['clock', 'semester', 'people', 'paper', 'calendar', 'records', 'course', 'school', 'check'] as $part) {
    require_once(__DIR__ . "/parts/$part.php");
}

// Four conditions that a production site does not meet. Each alone is enough to stop.
$reasons = array_filter([
    getenv('NETIB_ENV') === 'development' ? '' : 'NETIB_ENV is not "development".',
    preg_match('~^http://(localhost|127\.0\.0\.1)(:\d+)?$~', $CFG->wwwroot) ? '' : "$CFG->wwwroot is not on this computer.",
    !empty($CFG->noemailever) ? '' : 'This site could send email.',
    $DB->record_exists('course_categories', ['idnumber' => 'SELAM-2019-G9']) ? ''
        : 'There is no Selam Secondary School here. ./docker/netib seed creates its accounts and courses.',
]);
if ($reasons) {
    cli_error('Nothing was changed. ' . implode(' ', $reasons));
}
set_debugging(DEBUG_NORMAL, true);
raise_memory_limit(MEMORY_HUGE);
// What is replaced is generated too, and a backup exists. It does not go to the recycle bin.
$CFG->forced_plugin_settings['tool_recyclebin'] = ['coursebinenable' => 0, 'categorybinenable' => 0];

[$options, $arguments] = cli_get_params(['also-work' => false], []);
$command = $arguments[0] ?? 'status';
$log = static function (string $line): void {
    mtrace($line);
};
$school = new school($log);

match ($command) {
    'populate' => $school->populate(),
    // Steps of populate, each in a process with a clock of its own.
    'step-prepare' => $school->prepare(),
    'step-course' => (new course(require(__DIR__ . "/content/{$arguments[1]}.php"), $school->semester()))->build($log),
    'step-finish' => $school->finish(),
    'today' => $school->move_to_today(),
    'remove' => $school->remove((bool) $options['also-work']),
    'status' => $school->status(),
    'check' => exit((new check($school->semester()))->run($log) ? 0 : 1),
    default => cli_error('Commands: populate, today, check, status, remove [--also-work]'),
};
