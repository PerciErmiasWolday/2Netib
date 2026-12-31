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
 * The server's part in keeping unsent homework on a student's device: the key, and forgetting after a logout.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kept_work {
    /** Cookie that tells the next page who logged out. Read and removed by js/keep.js. */
    private const LOGGEDOUT = 'netib_loggedout';

    /**
     * Key for the copies on a device. The same for a student on every login, and never sent to anybody else.
     *
     * @param int $userid
     * @return string 32 bytes, in base64.
     */
    public static function get_secret(int $userid): string {
        global $DB;

        $secret = get_config('local_netib', 'keptsecret');
        if (!$secret) {
            // The first two students of a new site can come at the same moment, and both need the same key.
            $lock = \core\lock\lock_config::get_lock_factory('local_netib')->get_lock('keptsecret', 10);
            try {
                $secret = $DB->get_field('config_plugins', 'value', ['plugin' => 'local_netib', 'name' => 'keptsecret']);
                if (!$secret) {
                    $secret = random_string(64);
                    set_config('keptsecret', $secret, 'local_netib');
                }
            } finally {
                $lock && $lock->release();
            }
        }
        return base64_encode(hash_hmac('sha256', "kept-work-$userid", $secret, true));
    }

    /**
     * Asks the next page to remove what this device keeps of somebody who logged out. A session that ran out does not do this.
     *
     * @param \core\event\user_loggedout $event
     */
    public static function forget(\core\event\user_loggedout $event): void {
        global $CFG;

        if (CLI_SCRIPT || headers_sent()) {
            return;
        }
        // Several people may log out before a page gets to clean up.
        $before = array_filter(explode('.', clean_param($_COOKIE[self::LOGGEDOUT] ?? '', PARAM_FILE)), ctype_digit(...));
        setcookie(self::LOGGEDOUT, implode('.', array_unique([...$before, $event->objectid])), [
            'expires' => time() + 30 * DAYSECS,
            'path' => '/',
            'secure' => is_moodle_cookie_secure(),
            'samesite' => 'Lax',
        ]);
    }
}
