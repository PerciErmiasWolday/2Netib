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
 * Creates the fictional demonstration school. Development only.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');

if (getenv('NETIB_ENV') !== 'development') {
    cli_error('The demonstration school can only be created when NETIB_ENV is "development".');
}

\core\session\manager::set_user(get_admin());
$start = microtime(true);
$school = new \local_netib\demo\school();
$log = static fn(string $line) => mtrace("  $line");
if ($school->create($log)) {
    mtrace(sprintf('Demonstration school created in %.0f seconds. Accounts: docs/DEVELOPMENT.md', microtime(true) - $start));
} else if ($school->add_missing($log)) {
    mtrace('The demonstration school already existed; the missing parts above were added.');
} else {
    mtrace('The demonstration school already exists; nothing was changed.');
}
