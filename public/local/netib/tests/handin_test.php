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

use local_netib\local\handin;

/**
 * Tests for handing in work.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\handin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\uploads::class)]
final class handin_test extends tests\school_testcase {
    /**
     * A photograph as a phone sends it.
     *
     * @param int $orientation EXIF orientation.
     * @param bool $located Whether it carries a GPS block.
     * @return array An entry in the form of $_FILES.
     */
    private function photo(int $orientation = 1, bool $located = false): array {
        $image = imagecreatetruecolor(60, 40);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        // A black mark in the top left corner shows which way up the picture is.
        imagefilledrectangle($image, 0, 0, 15, 15, imagecolorallocate($image, 0, 0, 0));
        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = ob_get_clean();
        // One TIFF directory with the orientation and, if asked, a pointer to a GPS directory with a latitude.
        $tag = static fn(int $tag, int $type, int $count, string $value)
            => pack('vvV', $tag, $type, $count) . str_pad($value, 4, "\0");
        $tags = $tag(0x0112, 3, 1, pack('v', $orientation)) . ($located ? $tag(0x8825, 4, 1, pack('V', 8 + 2 + 24 + 4)) : '');
        $tiff = "II*\0" . pack('V', 8) . pack('v', $located ? 2 : 1) . $tags . pack('V', 0);
        if ($located) {
            $tiff .= pack('v', 2) . $tag(1, 2, 2, "N\0") . $tag(2, 5, 3, pack('V', 8 + 2 + 24 + 4 + 2 + 24 + 4)) . pack('V', 0)
                . pack('V6', 9, 1, 1, 1, 48, 1);
        }
        $exif = "Exif\0\0" . $tiff;
        $jpeg = substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
        return $this->upload('page.jpg', $jpeg);
    }

    /**
     * An uploaded file.
     *
     * @param string $name
     * @param string $content
     * @return array An entry in the form of $_FILES.
     */
    private function upload(string $name, string $content): array {
        $path = make_request_directory() . '/upload';
        file_put_contents($path, $content);
        return ['name' => $name, 'type' => '', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen($content)];
    }

    /**
     * Opens the hand-in page as a student.
     *
     * @param \assign $assign
     * @param \stdClass|null $student
     * @return handin
     */
    private function open(\assign $assign, ?\stdClass $student = null): handin {
        $this->setUser($student ?? $this->hanna);
        return new handin($this->load($assign->get_course_module()->id));
    }

    public function test_five_pages_in_the_chosen_order(): void {
        global $DB;
        $assign = $this->set_homework();
        $handin = $this->open($assign);
        $draftid = $handin->prepare_draft();
        $names = [];
        for ($i = 1; $i <= 5; $i++) {
            $names[] = $handin->receive($this->upload('page.txt', "Page $i"), $draftid, "kabcdefg$i-page.txt");
        }
        $contents = fn(handin $handin) => array_values(array_map(
            static fn($file) => $file->get_content(),
            $handin->get_files($handin->get_submission()),
        ));

        $this->assertSame([], $handin->save($draftid, $names, '', false, 0));
        $this->assertSame(['Page 1', 'Page 2', 'Page 3', 'Page 4', 'Page 5'], $contents($this->open($assign)));

        // Later, from another page load: the last page first, and one page left out.
        $handin = $this->open($assign);
        $draftid = $handin->prepare_draft();
        $names = array_keys($handin->get_draft_files($draftid));
        $this->assertSame('01-page.txt', $names[0]);
        $order = [$names[4], $names[0], $names[1], $names[3]];
        $this->assertSame([], $handin->save($draftid, $order, 'With a note', true, 0));

        $handin = $this->open($assign);
        $this->assertSame(['Page 5', 'Page 1', 'Page 2', 'Page 4'], $contents($handin));
        $this->assertSame('With a note', $handin->get_answer_text());
        $this->assertSame(ASSIGN_SUBMISSION_STATUS_SUBMITTED, $handin->get_submission()->status);
        $this->assertEquals(4, $DB->get_field('assignsubmission_file', 'numfiles', ['assignment' => $assign->get_instance()->id]));
    }

    public function test_second_click_hands_in_once(): void {
        $assign = $this->set_homework();
        $sink = $this->redirectEvents();
        $this->assertSame([], $this->answer($assign, $this->hanna));
        $this->assertSame([], $this->answer($assign, $this->hanna), 'A retry after a lost answer succeeds quietly');
        $submitted = array_filter($sink->get_events(), static fn($event)
            => $event instanceof \mod_assign\event\assessable_submitted);
        $this->assertCount(1, $submitted);
        // But the work cannot change any more.
        $this->assertNotSame([], $this->answer($assign, $this->hanna, false, 'Changed'));
        $this->assertSame('My answer', $this->open($assign)->get_answer_text());
    }

    public function test_missing_page_is_never_reported_as_handed_in(): void {
        $assign = $this->set_homework();
        $handin = $this->open($assign);
        $draftid = $handin->prepare_draft();
        $name = $handin->receive($this->upload('one.txt', '1'), $draftid, 'kabcdefg1-one.txt');
        $this->assertNotSame([], $handin->save($draftid, [$name, 'kabcdefg2-lost.txt'], '', true, 0));
        $this->assertNull($this->open($assign)->get_submission());
        // The page that did arrive is still there for the next try, and sending it again does not double it.
        $handin->receive($this->upload('one.txt', '1'), $draftid, 'kabcdefg1-one.txt');
        $this->assertCount(1, $handin->get_draft_files($draftid));
        $this->assertSame([], $handin->save($draftid, [$name], '', true, 0));
    }

    public function test_nothing_to_hand_in(): void {
        $assign = $this->set_homework();
        $this->assertNotSame([], $this->answer($assign, $this->hanna, true, "  \n "));
        $this->assertSame(local\work_state::TODO, $this->state_of($this->hanna)->status);
        // Emptying a draft takes it away.
        $this->answer($assign, $this->hanna, false);
        $this->assertSame([], $this->answer($assign, $this->hanna, false, ''));
        $this->assertNotSame(local\work_state::DRAFT, $this->state_of($this->hanna)->status);
    }

    public function test_page_that_was_opened_before_the_work_came_back(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '5', ['addattempt' => true]);
        $handin = $this->open($assign);
        $this->assertNotSame([], $handin->save($handin->prepare_draft(), [], 'Old page', true, 0));
        $this->assertSame([], $handin->save($handin->prepare_draft(), [], 'New page', true, 1));
    }

    public function test_limits_of_the_assignment(): void {
        $assign = $this->set_homework();
        $assign->get_submission_plugin_by_type('file')->set_config('maxfilesubmissions', 1);
        $assign->get_submission_plugin_by_type('file')->set_config('filetypeslist', '.pdf');
        $handin = $this->open($assign);
        $draftid = $handin->prepare_draft();
        try {
            $handin->receive($this->upload('virus.exe', 'x'), $draftid, 'virus.exe');
            $this->fail('A file type that is not accepted must be refused');
        } catch (\moodle_exception $exception) {
            $this->assertStringContainsString('filetype', $exception->errorcode);
        }
        $handin->receive($this->upload('a.pdf', '%PDF-1.4'), $draftid, 'a.pdf');
        $this->expectExceptionMessage(get_string('error_toomanyfiles', 'local_netib', 1));
        $handin->receive($this->upload('b.pdf', '%PDF-1.4'), $draftid, 'b.pdf');
    }

    public function test_file_that_is_too_large(): void {
        $assign = $this->set_homework();
        $assign->get_submission_plugin_by_type('file')->set_config('maxsubmissionsizebytes', 1024);
        $handin = $this->open($assign);
        $this->assertSame(1024, $handin->get_file_rules()->maxbytes);
        $this->expectException(\moodle_exception::class);
        $handin->receive($this->upload('a.txt', str_repeat('x', 1025)), $handin->prepare_draft(), 'a.txt');
    }

    public function test_closed_homework_takes_no_files(): void {
        global $DB;
        $assign = $this->set_homework();
        $DB->update_record('assign', (object) [
            'id' => $assign->get_instance()->id, 'duedate' => time() - DAYSECS, 'cutoffdate' => time() - HOURSECS,
        ]);
        $handin = $this->open($assign);
        $this->assertFalse($handin->can_edit());
        $this->expectExceptionMessage(get_string('error_closed', 'local_netib'));
        $handin->receive($this->upload('a.txt', 'x'), $handin->prepare_draft(), 'a.txt');
    }

    /**
     * EXIF orientations with the corner in which the mark of photo() belongs.
     *
     * @return array[]
     */
    public static function orientation_provider(): array {
        return [
            'upright' => [1, 0, 0], 'mirrored' => [2, 1, 0], 'upside down' => [3, 1, 1], 'mirrored upside down' => [4, 0, 1],
            'transposed' => [5, 0, 0], 'held to the right' => [6, 1, 0], 'transversed' => [7, 1, 1],
            'held to the left' => [8, 0, 1],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('orientation_provider')]
    public function test_photo_is_upright_without_its_location(int $orientation, int $right, int $bottom): void {
        $file = $this->photo($orientation, true);
        $this->assertNotEmpty(exif_read_data($file['tmp_name'], null, true)['GPS'], 'The sample must carry a location');
        local\uploads::remove_location($file['tmp_name']);

        $exif = exif_read_data($file['tmp_name'], null, true);
        $this->assertArrayNotHasKey('GPS', $exif);
        $this->assertArrayNotHasKey('Orientation', $exif['IFD0'] ?? []);
        $image = imagecreatefromjpeg($file['tmp_name']);
        $this->assertSame($orientation >= 5 ? [40, 60] : [60, 40], [imagesx($image), imagesy($image)]);
        $at = imagecolorat($image, $right ? imagesx($image) - 5 : 5, $bottom ? imagesy($image) - 5 : 5);
        $this->assertLessThan(60, $at & 0xFF, 'The mark is not where it belongs');
    }

    public function test_settings_that_need_moodles_own_page(): void {
        global $DB;
        $assign = $this->set_homework();
        $this->assertTrue($this->open($assign)->is_supported());
        foreach (['teamsubmission', 'requiresubmissionstatement', 'timelimit'] as $field) {
            $DB->set_field('assign', $field, 1, ['id' => $assign->get_instance()->id]);
            $this->assertFalse($this->open($assign)->is_supported(), $field);
            $DB->set_field('assign', $field, 0, ['id' => $assign->get_instance()->id]);
        }
    }
}
