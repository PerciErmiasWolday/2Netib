<?php
namespace netibschool;

/**
 * The time that this process believes in. Moodle stamps every record itself; the records of a semester only come out right if
 * the clock says what it said then. libfaketime (docker/Dockerfile) reads the time from a file, and this class writes the file.
 */
final class clock {
    /** Where the library is, for the environment of a process that needs it. */
    public static function environment(string $file): array {
        $library = glob('/usr/lib/*/faketime/libfaketime.so.1')[0] ?? null;
        if (!$library) {
            throw new \RuntimeException('libfaketime is missing. Run ./docker/netib build and ./docker/netib up.');
        }
        return [
            'LD_PRELOAD' => $library,
            'FAKETIME_TIMESTAMP_FILE' => $file,
            'FAKETIME_NO_CACHE' => '1',
            'FAKETIME_DONT_FAKE_MONOTONIC' => '1',
        ];
    }

    /** Goes to a moment. From there the clock ticks on. */
    public static function set(int $time): void {
        self::write(getenv('FAKETIME_TIMESTAMP_FILE'), $time);
        if (abs(time() - $time) > 2) {
            throw new \RuntimeException('The clock does not follow. Is libfaketime loaded?');
        }
    }

    /** The first moment, before the process starts. */
    public static function write(string $file, int $time): void {
        file_put_contents($file, '@' . gmdate('Y-m-d H:i:s', $time) . "\n");
    }
}
