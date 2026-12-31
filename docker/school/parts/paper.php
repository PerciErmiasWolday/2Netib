<?php
namespace netibschool;

/**
 * Pages from an exercise book, photographed, and the same work as a PDF file.
 */
final class paper {
    private const WIDTH = 900;
    private const HEIGHT = 1240;
    /** Distance of the lines, and characters that the handwriting fonts lack, drawn as [character, size, height above the line]. */
    private const LINE = 46;
    private const MISSING = [
        '⁺' => ['+', 0.6, 0.45], '⁻' => ['-', 0.6, 0.45], '₁' => ['1', 0.6, -0.15], '₂' => ['2', 0.6, -0.15],
        '₃' => ['3', 0.6, -0.15], '₄' => ['4', 0.6, -0.15], '₈' => ['8', 0.6, -0.15], 'ρ' => ['p', 1, 0], '−' => ['-', 1, 0],
        '–' => ['-', 1, 0], '≡' => ['=', 1, 0], '∪' => ['U', 1, 0], '∩' => ['n', 1.1, 0], '≈' => ['~', 1, 0], '…' => ['...', 1, 0],
        '²' => ['2', 0.6, 0.45], '³' => ['3', 0.6, 0.45],
    ];

    /**
     * Photographs of handwritten work.
     *
     * @param string $who For the handwriting, the ink and the light, which stay the same for one student.
     * @param string[] $head Lines at the top of the first page.
     * @param array[] $answers Each [number, question, text].
     * @param bool $isdivided Two answers on a page at most.
     * @return string[] JPEG files.
     */
    public static function photos(string $who, array $head, array $answers, bool $isdivided): array {
        $pages = [];
        $page = null;
        $line = 0;
        $last = (int) floor((self::HEIGHT - 190) / self::LINE);
        foreach (array_chunk($answers, $isdivided ? 2 : 99) as $index => $chunk) {
            $page = self::page($who, count($pages));
            $line = 0;
            foreach ($index ? [] : $head as $text) {
                self::write($page, $who, $text, $line++, 0);
            }
            foreach ($chunk as [$number, $question, $text]) {
                $lines = [];
                $drawing = self::drawing($question);
                foreach (explode("\n", $text) as $paragraph) {
                    array_push($lines, ...self::wrap($who, $paragraph, self::WIDTH - 210));
                }
                $room = count($lines) + ($drawing ? 9 : 1);
                if ($line + min($room, 12) > $last) {
                    $pages[] = $page;
                    $page = self::page($who, count($pages));
                    $line = 0;
                }
                $line += $line ? 1 : 0;
                self::write($page, $who, "$number)", $line, 0);
                foreach ($lines as $written) {
                    if ($line >= $last) {
                        $pages[] = $page;
                        $page = self::page($who, count($pages));
                        $line = 0;
                    }
                    self::write($page, $who, $written, $line++, 55);
                }
                if ($drawing) {
                    $drawing($page, $who, $text, 150, 130 + $line * self::LINE);
                    $line += 8;
                }
            }
            $pages[] = $page;
        }
        return array_map(static fn($page) => self::develop($page, $who), $pages);
    }

    /** One empty page with lines and a margin. */
    private static function page(string $who, int $number): \GdImage {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $tint = (int) (8 * people::draw($who, 'paper'));
        imagefill($image, 0, 0, imagecolorallocate($image, 250 - $tint, 248 - $tint, 238 - 2 * $tint));
        $blue = imagecolorallocate($image, 186, 204, 224);
        for ($y = 130; $y < self::HEIGHT - 20; $y += self::LINE) {
            imageline($image, 0, $y, self::WIDTH, $y, $blue);
        }
        imageline($image, 88, 0, 88, self::HEIGHT, imagecolorallocate($image, 226, 150, 150));
        return $image;
    }

    private static function font(string $who): string {
        $fonts = ['PatrickHand', 'Kalam', 'Caveat', 'GochiHand'];
        return __DIR__ . '/../fonts/' . people::pick($fonts, $who, 'hand') . '.ttf';
    }

    private static function size(string $who): float {
        return (str_contains(self::font($who), 'Caveat') ? 27 : (str_contains(self::font($who), 'Kalam') ? 21 : 23))
            + 2 * people::draw($who, 'size');
    }

    /** Writes one line, letter by letter: people do not keep to a line exactly. */
    private static function write(\GdImage $page, string $who, string $text, int $line, int $indent): void {
        [$r, $g, $b] = people::pick([[28, 42, 120], [20, 30, 90], [35, 35, 45], [40, 60, 150]], $who, 'ink');
        $ink = imagecolorallocate($page, $r, $g, $b);
        $x = 100 + $indent + 4 * people::draw($who, $line, 'start');
        $slope = 0.006 * (people::draw($who, 'slope') - 0.4);
        self::letters($who, $text, static function ($char, $font, $size, $raise, $advance) use ($page, $ink, $line, $who, &$x, $slope) {
            $y = 130 + $line * self::LINE - 6 - $raise + 2.2 * (people::draw($who, $line, (int) $x) - 0.5) - $slope * $x;
            if ($char === '→') {
                imagesetthickness($page, 2);
                imageline($page, (int) $x + 3, (int) $y - 8, (int) $x + 26, (int) $y - 9, $ink);
                imageline($page, (int) $x + 18, (int) $y - 14, (int) $x + 26, (int) $y - 9, $ink);
                imageline($page, (int) $x + 18, (int) $y - 3, (int) $x + 26, (int) $y - 9, $ink);
                imagesetthickness($page, 1);
            } else if ($char !== ' ') {
                imagettftext($page, $size, 3 * (people::draw($who, (int) $x) - 0.5), (int) $x, (int) $y, $ink, $font, $char);
            }
            $x += $advance;
        });
    }

    /** Goes through a text and says for each character what to draw and how far it moves the pen. */
    private static function letters(string $who, string $text, callable $each): void {
        static $widths = [];
        $own = self::font($who);
        $size = self::size($who);
        foreach (mb_str_split($text) as $char) {
            [$drawn, $scale, $raise] = self::MISSING[$char] ?? [$char, 1, 0];
            // The two of the four fonts that have these signs lend them to the others.
            $font = in_array($char, ['√', 'π', '≤', '≥']) ? __DIR__ . '/../fonts/PatrickHand.ttf' : $own;
            $key = "$font|$drawn|" . round($size * $scale, 1);
            if (!isset($widths[$key])) {
                // Measured between two letters, because a box does not include the space around a character.
                $box = static fn($string) => imagettfbbox($size * $scale, 0, $font, $string)[2];
                $widths[$key] = $box("n{$drawn}n") - $box('nn');
            }
            $each($char === '→' ? $char : $drawn, $font, $size * $scale, $raise * $size, $char === '→' ? 34 : $widths[$key]);
        }
    }

    /** Lines that fit. */
    private static function wrap(string $who, string $text, int $width): array {
        $lines = [''];
        foreach (explode(' ', $text) as $word) {
            $try = ltrim(end($lines) . " $word");
            $length = 0;
            self::letters($who, $try, static function ($char, $font, $size, $raise, $advance) use (&$length) {
                $length += $advance;
            });
            if ($length > $width && end($lines) !== '') {
                $lines[] = $word;
            } else {
                $lines[array_key_last($lines)] = $try;
            }
        }
        return $lines;
    }

    /** Light from one side, a slight turn, and the table around the page. */
    private static function develop(\GdImage $page, string $who): string {
        imagealphablending($page, true);
        $side = people::draw($who, 'light') < 0.5;
        for ($x = 0; $x < self::WIDTH; $x += 6) {
            $share = $side ? $x / self::WIDTH : 1 - $x / self::WIDTH;
            $shade = imagecolorallocatealpha($page, 40, 34, 24, 127 - (int) (26 * $share * $share));
            imagefilledrectangle($page, $x, 0, $x + 5, self::HEIGHT, $shade);
        }
        [$r, $g, $b] = people::pick([[112, 82, 56], [88, 92, 96], [140, 112, 80]], $who, 'table');
        $angle = 2.4 * (people::draw($who, 'angle') - 0.5);
        $turned = imagerotate($page, $angle, imagecolorallocate($page, $r, $g, $b));
        $border = 14;
        $photo = imagecreatetruecolor(imagesx($turned) + 2 * $border, imagesy($turned) + 2 * $border);
        imagefill($photo, 0, 0, imagecolorallocate($photo, $r, $g, $b));
        imagecopy($photo, $turned, $border, $border, 0, 0, imagesx($turned), imagesy($turned));
        ob_start();
        imagejpeg($photo, null, 62);
        return ob_get_clean();
    }

    /** Some questions ask for a drawing. */
    private static function drawing(string $question): ?callable {
        return match (true) {
            str_starts_with($question, 'Draw a plant cell') => self::cell(...),
            str_starts_with($question, 'Draw or describe an atom') => self::atom(...),
            default => null,
        };
    }

    private static function pen(\GdImage $page): int {
        imagesetthickness($page, 3);
        return imagecolorallocate($page, 70, 70, 74);
    }

    private static function label(\GdImage $page, string $who, string $text, int $x, int $y, int $tox, int $toy): void {
        $grey = imagecolorallocate($page, 90, 90, 96);
        imagesetthickness($page, 1);
        imageline($page, $x - 6, $y - 8, $tox, $toy, $grey);
        imagettftext($page, 18, 0, $x, $y, imagecolorallocate($page, 28, 42, 120), self::font($who), $text);
    }

    /** A cell with the parts that the answer names, and no others. */
    private static function cell(\GdImage $page, string $who, string $text, int $x, int $y): void {
        $has = static fn($part) => stripos($text, $part) !== false;
        $pen = self::pen($page);
        $w = 330 + (int) (40 * people::draw($who, 'cell'));
        if ($has('cell wall')) {
            imagepolygon($page, [$x, $y + 20, $x + $w - 20, $y, $x + $w, $y + 285, $x + 15, $y + 300], $pen);
            imagesetthickness($page, 1);
            if ($has('membrane')) {
                imagepolygon($page, [$x + 10, $y + 29, $x + $w - 28, $y + 10, $x + $w - 10, $y + 276, $x + 23, $y + 290], $pen);
            }
        } else {
            imageellipse($page, $x + (int) ($w / 2), $y + 150, $w, 290, $pen);
        }
        imagesetthickness($page, 2);
        imageellipse($page, $x + 275, $y + 222, 62, 56, $pen);
        imagefilledellipse($page, $x + 279, $y + 225, 14, 13, $pen);
        if ($has('vacuole')) {
            imageellipse($page, $x + 150, $y + 150, 190, 170, $pen);
        }
        if ($has('chloroplast')) {
            $green = imagecolorallocate($page, 82, 128, 74);
            foreach ([[130, 42], [225, 40], [292, 76], [48, 235], [120, 262], [200, 266]] as [$dx, $dy]) {
                imagefilledellipse($page, $x + $dx, $y + $dy, 38, 20, $green);
            }
        }
        $right = $x + $w + 60;
        $labels = [
            ['cell wall', $w - 17, 32], ['cell membrane', $has('cell wall') ? $w - 22 : $w - 12, 95],
            ['chloroplast', 308, 80], ['vacuole', 243, 160], ['cytoplasm', 290, 180], ['nucleus', 305, 226],
        ];
        $row = 30;
        foreach ($labels as [$name, $dx, $dy]) {
            if ($has($name)) {
                self::label($page, $who, $name, $right, $y + $row, $x + $dx, $y + $dy);
                $row += 46;
            }
        }
    }

    /** An atom of carbon as the answer describes it. */
    private static function atom(\GdImage $page, string $who, string $text, int $x, int $y): void {
        $pen = self::pen($page);
        [$cx, $cy] = [$x + 190, $y + 155];
        $isswapped = str_starts_with($text, 'Nucleus with 6 electrons');
        $isone = str_contains($text, 'One shell');
        imagesetthickness($page, 2);
        imageellipse($page, $cx, $cy, 62, 60, $pen);
        imageellipse($page, $cx, $cy, 290, 284, $pen);
        $places = [[145, 0], [-145, 0], [0, 142], [0, -142]];
        if ($isone || $isswapped) {
            $places = [[145, 0], [-145, 0], [72, 123], [-72, 123], [72, -123], [-72, -123]];
        } else {
            imageellipse($page, $cx, $cy, 160, 156, $pen);
            array_push($places, [80, 0], [-80, 0]);
        }
        $blue = imagecolorallocate($page, 40, 60, 150);
        foreach ($places as [$dx, $dy]) {
            imagefilledellipse($page, $cx + $dx, $cy + $dy, 17, 17, $blue);
        }
        imagettftext($page, 15, 0, $cx - 22, $cy - 3, $pen, self::font($who), $isswapped ? '6 e' : '6 p');
        if (!$isswapped) {
            imagettftext($page, 15, 0, $cx - 22, $cy + 18, $pen, self::font($who), '6 n');
        }
        [$dx, $dy] = $isone || $isswapped ? [80, -123] : [10, -142];
        self::label($page, $who, $isswapped ? 'proton' : 'electron', $x + 420, $y + 60, $cx + $dx, $cy + $dy);
        self::label($page, $who, 'nucleus', $x + 420, $y + 150, $cx + 32, $cy);
        if (!$isswapped) {
            self::label($page, $who, 'shell', $x + 420, $y + 230, $cx + 128, $cy + 68);
        }
    }

    /** A new PDF document with fonts that have the signs of mathematics. */
    private static function document(string $title): \pdf {
        $pdf = new \pdf();
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(20, 18, 20);
        $pdf->SetFont('freesans', '', 11);
        return $pdf;
    }

    /** Typed work. */
    public static function typed(string $title, array $head, array $answers): string {
        $pdf = self::document($title);
        $pdf->AddPage();
        $html = '<p>' . implode('<br>', array_map('s', $head)) . '</p>';
        foreach ($answers as [$number, , $text]) {
            $html .= '<p><b>' . $number . '.</b> ' . nl2br(s($text)) . '</p>';
        }
        $pdf->writeHTML($html);
        return $pdf->Output('', 'S');
    }

    /** Photographs in one document, as scanning applications make it. */
    public static function scan(string $title, array $photos): string {
        $pdf = self::document($title);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        foreach ($photos as $photo) {
            $pdf->AddPage();
            $pdf->Image("@$photo", 0, 0, 210, 0, 'JPG');
        }
        return $pdf->Output('', 'S');
    }

    /** Something to print: questions with room for the answers. */
    public static function worksheet(string $course, string $week, string $title, array $questions): string {
        $pdf = self::document($title);
        $pdf->AddPage();
        $pdf->writeHTML('<p style="color:#555">Selam Secondary School &nbsp;·&nbsp; ' . s($course) . ' &nbsp;·&nbsp; ' . s($week) . '</p>'
            . '<h1>' . s($title) . '</h1><p>Name: ______________________________ &nbsp;&nbsp; Section: ________ &nbsp;&nbsp; '
            . 'Date: ______________</p>');
        $pdf->Ln(3);
        $height = min(38, (int) (175 / count($questions)));
        foreach ($questions as $number => $question) {
            $pdf->MultiCell(0, 0, ($number + 1) . '.  ' . $question, 0, 'L', false, 1);
            $pdf->Ln($height - 8);
        }
        return $pdf->Output('', 'S');
    }
}
