<?php
namespace netibschool;

/**
 * Knows which records are generated. Before the first one is written, the highest id of every table is noted, and again after
 * the last: what lies between belongs to the generator, and everything after that to the people who use the school.
 */
final class records {
    /** Where the notes are kept, in Moodle's table of settings, so that they travel with every copy of the database. */
    private const STORE = 'docker_school';
    /** Tables that say something about the site or the moment, not about the school. */
    private const IGNORED = '/^(adhoc|backup|cache|config|external_|lock|log_|mnet|registration|role|sessions|stats|task_|tool_|upgrade)/';
    /** Columns that hold a moment. */
    private const TIMES = '/^(time.*|.*date|.*time|firstaccess|lastaccess|added|created|modified|allowsubmissionsfromdate|dategraded|datesubmitted|lastcron)$/';

    public static function get(string $name): mixed {
        $value = get_config(self::STORE, $name);
        return $value === false ? null : json_decode($value, true);
    }

    public static function set(string $name, mixed $value): void {
        set_config($name, json_encode($value), self::STORE);
    }

    public static function forget(): void {
        unset_all_config_for_plugin(self::STORE);
    }

    /** The highest id of each table. */
    public static function mark(): array {
        global $DB;
        $marks = [];
        foreach ($DB->get_tables(false) as $table) {
            if (!preg_match(self::IGNORED, $table) && isset($DB->get_columns($table)['id'])) {
                $marks[$table] = (int) $DB->get_field_sql("SELECT MAX(id) FROM {{$table}}");
            }
        }
        return $marks;
    }

    /** The generated part of each table that has one, as [first, last]. */
    public static function ranges(): array {
        [$from, $to] = [self::get('from') ?? [], self::get('to') ?? []];
        $ranges = [];
        foreach ($to as $table => $last) {
            if ($last > ($from[$table] ?? 0)) {
                $ranges[$table] = [($from[$table] ?? 0) + 1, $last];
            }
        }
        return $ranges;
    }

    /**
     * Moves the generated records to another day. Records that people have added or changed since stay as they are, and so does
     * everything that they have done.
     *
     * @param int $days
     * @param int $written The moment up to which the generated history goes.
     * @return int[] Number of records moved, by table.
     */
    public static function shift(int $days, int $written): array {
        global $DB;

        $by = $days * DAYSECS;
        // Only values that are a moment of this semester. A duration, such as 45 minutes, is far below.
        [$low, $high] = [$written - 400 * DAYSECS, $written + 400 * DAYSECS];
        $times = [];
        foreach (array_keys(self::ranges()) as $table) {
            if ($DB->get_manager()->table_exists($table)) {
                $columns = $DB->get_columns($table);
                $times[$table] = array_filter(
                    array_keys($columns),
                    static fn($name) => preg_match(self::TIMES, $name) && !str_contains($name, 'timezone') && $columns[$name]->meta_type === 'I',
                );
            }
        }
        $times = array_filter($times);
        $moved = [];
        $transaction = $DB->start_delegated_transaction();
        // All of it is looked up before the first date moves, because one table tells about another.
        $kept = self::find_kept($times, $written);
        foreach ($times as $table => $columns) {
            [$not, $params] = empty($kept[$table]) ? ['', []] : $DB->get_in_or_equal($kept[$table], SQL_PARAMS_QM, '', false);
            $where = "id BETWEEN ? AND ?" . ($not ? " AND id $not" : '');
            $params = [...self::ranges()[$table], ...$params];
            $sets = implode(', ', array_map(
                static fn($name) => "$name = CASE WHEN $name BETWEEN $low AND $high THEN $name + $by ELSE $name END",
                $columns,
            ));
            $moved[$table] = $DB->count_records_select($table, $where, $params);
            $DB->execute("UPDATE {{$table}} SET $sets WHERE $where", $params);
        }

        // Records that were there before and only got dates.
        [$insql, $courseids] = $DB->get_in_or_equal(self::get('courses'));
        $DB->execute("UPDATE {course} SET startdate = startdate + $by, enddate = enddate + $by WHERE id $insql", $courseids);
        $before = (int) (self::get('from')['user_enrolments'] ?? 0);
        $DB->execute("UPDATE {user_enrolments} SET timecreated = timecreated + $by
            WHERE timecreated BETWEEN $low AND $written AND id <= $before AND enrolid IN (SELECT id FROM {enrol} WHERE courseid $insql)", $courseids);
        [$insql, $userids] = $DB->get_in_or_equal(self::get('users'));
        foreach (['timecreated', 'firstaccess', 'lastaccess'] as $column) {
            $DB->execute("UPDATE {user} SET $column = $column + $by WHERE $column BETWEEN $low AND $written AND id $insql", $userids);
        }
        self::set('kept', $kept);
        $transaction->allow_commit();
        return $moved;
    }

    /**
     * Generated records that somebody has changed since. From then on they are theirs.
     *
     * @param string[][] $times Columns that hold a moment, by table.
     * @param int $written
     * @return int[][] Ids by table, with those of earlier times.
     */
    private static function find_kept(array $times, int $written): array {
        global $DB;

        $kept = self::get('kept') ?? [];
        $ranges = self::ranges();
        $keep = static function (string $table, string $sql, array $params) use (&$kept, $ranges, $DB): void {
            if (isset($ranges[$table])) {
                $ids = array_map('intval', $DB->get_fieldset_sql("$sql AND t.id BETWEEN ? AND ?", [...$params, ...$ranges[$table]]));
                $kept[$table] = array_values(array_unique(array_merge($kept[$table] ?? [], $ids)));
            }
        };
        foreach ($times as $table => $columns) {
            foreach (array_intersect(['timemodified', 'modified'], $columns) as $column) {
                $keep($table, "SELECT t.id FROM {{$table}} t WHERE t.$column > ?", [$written]);
            }
        }
        // An extension has no date of change of its own, but its entry in the calendar has.
        $keep('assign_user_flags', "SELECT t.id FROM {assign_user_flags} t
             JOIN {event} e ON e.modulename = 'assign' AND e.instance = t.assignment AND e.userid = t.userid
            WHERE e.eventtype = 'extension' AND e.timemodified > ?", [$written]);
        // Which came first, the work or its grade, decides whether it is waiting for the teacher. So both stay if one does.
        foreach (['assign_submission', 'assign_grades'] as $table) {
            $keep($table, "SELECT t.id FROM {{$table}} t
                WHERE (EXISTS (SELECT 1 FROM {assign_submission} s WHERE s.assignment = t.assignment AND s.userid = t.userid AND s.timemodified > ?)
                   OR EXISTS (SELECT 1 FROM {assign_grades} g WHERE g.assignment = t.assignment AND g.userid = t.userid AND g.timemodified > ?))",
                [$written, $written]);
        }
        return array_filter($kept);
    }

    /** What people have done with generated activities, as text for a warning. */
    public static function find_genuine(): array {
        global $DB;

        $found = [];
        $to = self::get('to') ?? [];
        $written = (int) self::get('written');
        $places = "SELECT cm.instance FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module WHERE m.name = '%s' AND cm.idnumber LIKE '"
            . course::MARK . "%%'";
        foreach ([
            'assign_submission' => ['assignment', 'assign', 'submissions', "AND status <> 'new'"],
            'assign_grades' => ['assignment', 'assign', 'grades', ''],
            'quiz_attempts' => ['quiz', 'quiz', 'quiz attempts', ''],
        ] as $table => [$column, $module, $name, $more]) {
            $count = $DB->count_records_select(
                $table,
                "$column IN (" . sprintf($places, $module) . ") $more AND (id > ? OR timemodified > ?)",
                [$to[$table] ?? 0, $written],
            );
            if ($count) {
                $found[] = "$count $name";
            }
        }
        return $found;
    }
}
