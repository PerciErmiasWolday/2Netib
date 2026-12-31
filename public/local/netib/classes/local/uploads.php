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
 * Receives files into the current user's private draft area, through the checks of Moodle's own upload code.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class uploads {
    /**
     * Receives one file. A file with the same name in the draft area is replaced, so a failed upload can simply be repeated.
     *
     * @param array $file One entry in the form of $_FILES.
     * @param int $draftid
     * @param string $name Name to save it under.
     * @param \core\context $context Where the file will be used.
     * @param int $maxbytes
     * @param string[] $extensions Accepted file types, or none for any.
     * @return string The name it was saved under.
     */
    public static function receive(
        array $file,
        int $draftid,
        string $name,
        \core\context $context,
        int $maxbytes,
        array $extensions = [],
    ): string {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/repository/lib.php');
        require_once($CFG->dirroot . '/repository/upload/lib.php');

        $name = clean_param($name, PARAM_FILE);
        if (!$draftid || $name === '') {
            throw new \moodle_exception('nofile');
        }
        if (empty($file['error'])) {
            self::remove_location($file['tmp_name']);
        }
        $repository = $DB->get_record_sql(
            "SELECT i.id FROM {repository} r JOIN {repository_instances} i ON i.typeid = r.id WHERE r.type = 'upload'",
            null,
            IGNORE_MULTIPLE,
        );
        $_FILES['repo_upload_file'] = $file;
        $saved = (new \repository_upload($repository->id, $context))->process_upload(
            saveasfilename: $name,
            maxbytes: $maxbytes,
            types: $extensions ?: '*',
            itemid: $draftid,
            overwriteexisting: true,
        );
        return $saved['file'];
    }

    /**
     * Files that arrived with a form, one by one.
     *
     * @param string $field Name of a file field with [].
     * @return array[] Each in the form of $_FILES.
     */
    public static function from_form(string $field): array {
        $files = [];
        foreach ($_FILES[$field]['error'] ?? [] as $index => $error) {
            if ($error !== UPLOAD_ERR_NO_FILE) {
                $files[] = array_map(static fn($values) => $values[$index], $_FILES[$field]);
            }
        }
        return $files;
    }

    /**
     * Files of an area by name. Page numbers sort as numbers.
     *
     * @param int $contextid
     * @param string $component
     * @param string $area
     * @param int $itemid
     * @return \stored_file[] Keyed by file name.
     */
    public static function area_files(int $contextid, string $component, string $area, int $itemid): array {
        $files = [];
        $stored = get_file_storage()->get_area_files($contextid, $component, $area, $itemid, 'filepath, filename', false);
        foreach ($stored as $file) {
            $files[$file->get_filename()] = $file;
        }
        uksort($files, strnatcasecmp(...));
        return $files;
    }

    /**
     * Files in the current user's draft area.
     *
     * @param int $draftid
     * @return \stored_file[] Keyed by file name.
     */
    public static function draft_files(int $draftid): array {
        global $USER;
        return self::area_files(\core\context\user::instance($USER->id)->id, 'user', 'draft', $draftid);
    }

    /**
     * Removes the place and device that a phone writes into a photo, and turns the photo upright.
     *
     * The hand-in script does this before sending. This covers browsers without scripts and photos chosen as documents.
     *
     * @param string $path
     */
    public static function remove_location(string $path): void {
        if (!function_exists('exif_read_data') || !is_file($path) || @exif_imagetype($path) !== IMAGETYPE_JPEG) {
            return;
        }
        $exif = @exif_read_data($path, null, true) ?: [];
        $orientation = (int) ($exif['IFD0']['Orientation'] ?? 1);
        if ($orientation <= 1 && empty($exif['GPS'])) {
            return;
        }
        raise_memory_limit(MEMORY_EXTRA);
        $image = @imagecreatefromjpeg($path);
        if (!$image) {
            return;
        }
        if (in_array($orientation, [2, 4, 5, 7])) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $angle = [3 => 180, 5 => 90, 6 => -90, 7 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) {
            $image = imagerotate($image, $angle, 0);
        }
        imagejpeg($image, $path, 85);
        clearstatcache(true, $path);
    }
}
