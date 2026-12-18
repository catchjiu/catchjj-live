<?php
declare(strict_types=1);

require_once __DIR__ . '/class_show_helpers.php';

/**
 * Shared schedule loading for Youth / Junior / Adult Grapplers landing pages.
 */

function grapplers_schedule_has_program_column(mysqli $link): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $res = $link->query("SHOW COLUMNS FROM classes LIKE 'program'");
    $cache = $res && $res->num_rows > 0;
    if ($res) {
        $res->close();
    }
    return $cache;
}

/**
 * @return list<array<string, mixed>>
 */
function grapplers_fetch_schedule(mysqli $link, string $program, bool $use24h = false): array
{
    $program = strtolower(trim($program));
    if (!in_array($program, ['adult', 'junior', 'youth'], true)) {
        $program = 'adult';
    }

    try {
        return grapplers_fetch_schedule_inner($link, $program, $use24h);
    } catch (Throwable $e) {
        error_log('grapplers_fetch_schedule: ' . $e->getMessage());
        return grapplers_schedule_fallback($program, $use24h);
    }
}

/**
 * @return list<array<string, mixed>>
 */
function grapplers_fetch_schedule_inner(mysqli $link, string $program, bool $use24h): array
{
    $rows = [];

    if (grapplers_schedule_has_program_column($link)) {
        // Use query() + fetch_assoc (not get_result) for hosts without mysqlnd
        $programEsc = $link->real_escape_string($program);
        if ($program === 'youth' || $program === 'junior') {
            $sql = "SELECT name, name_zh, day_of_week, start_time, end_time, program, is_active
                    FROM classes
                    WHERE " . classes_public_visible_sql($link) . " AND program IN ('{$programEsc}', 'mixed')
                    ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time";
        } else {
            $sql = "SELECT name, name_zh, day_of_week, start_time, end_time, program, is_active
                    FROM classes
                    WHERE " . classes_public_visible_sql($link) . " AND program = '{$programEsc}'
                    ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time";
        }
        if ($res = $link->query($sql)) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->close();
        }
    } else {
        $rows = grapplers_fetch_schedule_legacy($link, $program);
    }

    foreach ($rows as &$row) {
        if ($use24h) {
            $row['_start_disp'] = date('H:i', strtotime((string) $row['start_time']));
            $row['_end_disp'] = date('H:i', strtotime((string) $row['end_time']));
        } else {
            $row['start_time'] = date('g:i A', strtotime((string) $row['start_time']));
            $row['end_time'] = date('g:i A', strtotime((string) $row['end_time']));
        }
    }
    unset($row);

    if ($rows === []) {
        return grapplers_schedule_fallback($program, $use24h);
    }

    return $rows;
}

/**
 * Legacy name/age heuristics when `program` column is not migrated yet.
 *
 * @return list<array<string, mixed>>
 */
function grapplers_fetch_schedule_legacy(mysqli $link, string $program): array
{
    $hasAge = false;
    if ($ac = $link->query("SHOW COLUMNS FROM classes LIKE 'age'")) {
        $hasAge = $ac->num_rows > 0;
        $ac->close();
    }
    $select = 'name, name_zh, day_of_week, start_time, end_time';
    if ($hasAge) {
        $select .= ', age';
    }
    $select .= ', is_active';
    $sql = "SELECT {$select} FROM classes WHERE " . classes_public_visible_sql($link) . "
            ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time";

    $rows = [];
    if ($res = $link->query($sql)) {
        while ($row = $res->fetch_assoc()) {
            $age = strtolower(trim((string) ($row['age'] ?? '')));
            $nameEn = strtolower((string) ($row['name'] ?? ''));
            $match = false;

            if ($program === 'youth') {
                $looksYouth = (bool) preg_match('/\b(youth|children\'s|children|kids|child)\b/i', $nameEn);
                $isYouthAge = in_array($age, ['child', 'children', 'kids'], true);
                $looksJunior = (bool) preg_match('/\b(junior|teen)\b/i', $nameEn);
                $match = ($looksYouth || $isYouthAge) && !$looksJunior;
            } elseif ($program === 'junior') {
                $looksJunior = (bool) preg_match('/\b(junior|teen)\b/i', $nameEn);
                $juniorAgeCol = in_array($age, ['junior', 'teen', 'teens'], true);
                $youthOnly = (bool) preg_match('/\b(youth|children\'s|children|kids)\b/i', $nameEn) && !$looksJunior;
                $match = ($looksJunior || $juniorAgeCol) && !$youthOnly;
            } else {
                $isChildAge = in_array($age, ['child', 'children', 'kids', 'junior', 'teen', 'teens'], true);
                $looksChildName = (bool) preg_match('/\b(youth|kids|children|child|junior|teen)\b/i', $nameEn);
                $looksAdultName = (bool) preg_match('/\b(adult|adults|open mat|comp|competition)\b/i', $nameEn);
                $isAdultAge = in_array($age, ['adult', 'adults'], true);
                $match = ($isAdultAge || $looksAdultName || ($hasAge && $age === '' && !$looksChildName))
                    && !$isChildAge && !$looksChildName;
            }

            if ($match) {
                $rows[] = $row;
            }
        }
        $res->close();
    }

    return $rows;
}

/**
 * @return list<array<string, mixed>>
 */
function grapplers_schedule_fallback(string $program, bool $use24h): array
{
    if ($program === 'youth') {
        $rows = [
            ['name' => 'Youth BJJ', 'name_zh' => '幼兒巴西柔術', 'day_of_week' => 'Saturday', 'start_time' => '10:00:00', 'end_time' => '11:00:00'],
            ['name' => 'Youth BJJ', 'name_zh' => '幼兒巴西柔術', 'day_of_week' => 'Sunday', 'start_time' => '10:00:00', 'end_time' => '11:00:00'],
        ];
    } elseif ($program === 'junior') {
        $rows = [
            ['name' => 'Junior BJJ', 'name_zh' => '青少年巴西柔術', 'day_of_week' => 'Monday', 'start_time' => '18:00:00', 'end_time' => '19:00:00'],
            ['name' => 'Junior BJJ', 'name_zh' => '青少年巴西柔術', 'day_of_week' => 'Wednesday', 'start_time' => '18:00:00', 'end_time' => '19:00:00'],
            ['name' => 'Junior BJJ', 'name_zh' => '青少年巴西柔術', 'day_of_week' => 'Friday', 'start_time' => '17:00:00', 'end_time' => '18:00:00'],
        ];
    } else {
        $rows = [
            ['name' => 'Adult BJJ', 'name_zh' => '成人巴西柔術', 'day_of_week' => 'Tuesday', 'start_time' => '19:00:00', 'end_time' => '20:30:00'],
            ['name' => 'Adult BJJ', 'name_zh' => '成人巴西柔術', 'day_of_week' => 'Thursday', 'start_time' => '19:00:00', 'end_time' => '20:30:00'],
            ['name' => 'Adult BJJ', 'name_zh' => '成人巴西柔術', 'day_of_week' => 'Saturday', 'start_time' => '10:00:00', 'end_time' => '11:30:00'],
        ];
    }

    foreach ($rows as &$row) {
        if ($use24h) {
            $row['_start_disp'] = date('H:i', strtotime((string) $row['start_time']));
            $row['_end_disp'] = date('H:i', strtotime((string) $row['end_time']));
        } else {
            $row['start_time'] = date('g:i A', strtotime((string) $row['start_time']));
            $row['end_time'] = date('g:i A', strtotime((string) $row['end_time']));
        }
    }
    unset($row);

    return $rows;
}

/** @return array<string, array{en: string, zh: string, ages_en: string, ages_zh: string}> */
function grapplers_program_meta(): array
{
    return [
        'youth' => [
            'en' => 'youth-grapplers.php',
            'zh' => 'youth-grapplers-zh.php',
            'label_en' => 'Youth (5–8)',
            'label_zh' => '幼兒（5–8 歲）',
            'title_en' => 'Youth class schedule',
            'title_zh' => '幼兒課程表',
            'ages_en' => '5–8',
            'ages_zh' => '5–8 歲',
        ],
        'junior' => [
            'en' => 'junior-grapplers.php',
            'zh' => 'junior-grapplers-zh.php',
            'label_en' => 'Junior (9–15)',
            'label_zh' => '青少年（9–15 歲）',
            'title_en' => 'Junior class schedule',
            'title_zh' => '青少年課程表',
            'ages_en' => '9–15',
            'ages_zh' => '9–15 歲',
        ],
        'adult' => [
            'en' => 'adult-grapplers.php',
            'zh' => 'adult-grapplers-zh.php',
            'label_en' => 'Adult (16+)',
            'label_zh' => '成人（16+）',
            'title_en' => 'Adult class schedule',
            'title_zh' => '成人課程表',
            'ages_en' => '16+',
            'ages_zh' => '16+',
        ],
        'mixed' => [
            'en' => 'youth-grapplers.php',
            'zh' => 'youth-grapplers-zh.php',
            'label_en' => 'Mixed (5–15)',
            'label_zh' => '混合（5–15 歲）',
            'title_en' => 'Youth & Junior schedule',
            'title_zh' => '幼兒與青少年課程表',
            'ages_en' => '5–15',
            'ages_zh' => '5–15 歲',
        ],
    ];
}

function grapplers_program_ages_label(string $program, string $lang): string
{
    if ($program === 'mixed') {
        return $lang === 'zh' ? '5–15 歲' : '5–15';
    }
    $meta = grapplers_program_meta()[$program] ?? grapplers_program_meta()['adult'];
    return $lang === 'zh' ? $meta['ages_zh'] : $meta['ages_en'];
}

/** Ages column for a schedule row (mixed rows span youth + junior). */
function grapplers_schedule_row_ages_label(array $row, string $pageProgram, string $lang): string
{
    if (strtolower((string) ($row['program'] ?? '')) === 'mixed') {
        return grapplers_program_ages_label('mixed', $lang);
    }
    return grapplers_program_ages_label($pageProgram, $lang);
}
