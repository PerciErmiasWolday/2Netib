<?php
// 2Netib configuration. Copied to /config.php by docker/netib; every value comes from the environment.
// Based on config-dist.php from Moodle (GPL v3 or later).

unset($CFG);
global $CFG;
$CFG = new stdClass();

$netibenv = static function (string $name, ?string $default = null): string {
    $value = getenv($name);
    if ($value === false || $value === '') {
        if ($default === null) {
            throw new RuntimeException("Missing environment variable: $name");
        }
        return $default;
    }
    return $value;
};

$CFG->dbtype    = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost    = $netibenv('NETIB_DB_HOST', 'db');
$CFG->dbname    = $netibenv('NETIB_DB_NAME', 'netib');
$CFG->dbuser    = $netibenv('NETIB_DB_USER', 'netib');
$CFG->dbpass    = $netibenv('NETIB_DB_PASSWORD');
$CFG->prefix    = 'mdl_';
$CFG->dboptions = ['dbpersist' => false, 'dbsocket' => false, 'dbport' => ''];

$CFG->wwwroot       = $netibenv('NETIB_WWWROOT', 'http://localhost:8080');
$CFG->dataroot      = '/var/moodledata';
$CFG->localcachedir = '/var/localcache';
$CFG->directorypermissions = 02770;
$CFG->admin = 'admin';
$CFG->routerconfigured = true;

if ($netibenv('NETIB_ENV', 'production') === 'development') {
    // Nothing leaves the machine in development: no email and no SMS.
    $CFG->noemailever = true;

    // Independent copies of the test site, so that parts of the test suite can run at the same time.
    $netibcopy = $netibenv('NETIB_TEST_COPY', '');
    $CFG->phpunit_prefix   = "phpu{$netibcopy}_";
    $CFG->phpunit_dataroot = $netibcopy === '' ? '/var/phpunitdata' : "/tmp/netib-phpunit-$netibcopy";
    unset($netibcopy);
}

if ($netibenv('NETIB_ENV', 'production') === 'development') {
    // A second site for the browser checks, so that nothing they do reaches the school that people look at. The web server
    // offers it on port 8081; commands ask for it with NETIB_SITE=check.
    if ($netibenv('NETIB_SITE', '') === 'check' || ($_SERVER['SERVER_PORT'] ?? '') === '8081') {
        $CFG->dbname        = 'netib_check';
        // Browsers do not tell the ports of one host apart when they send cookies.
        $CFG->sessioncookie = 'check';
        $CFG->wwwroot       = $netibenv('NETIB_CHECK_WWWROOT', 'http://localhost:8081');
        $CFG->dataroot      = '/var/moodledata-check';
        $CFG->localcachedir = '/var/localcache/check';
    }
}

unset($netibenv);
require_once(__DIR__ . '/lib/setup.php');
