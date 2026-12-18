<?php

/**
 * Class type labels and colors for schedule UI (admin + homepage).
 */

$classTypeLib = dirname(__DIR__) . '/admin/class_type_lib.php';
require_once __DIR__ . '/class_show_helpers.php';
if (is_file($classTypeLib)) {
    require_once $classTypeLib;
}

/** Infer type from class name when DB column is missing or empty. */
function class_type_infer_from_name($name, $program = 'adult', $nameZh = '')
{
    $n = strtolower((string) $name);
    $blob = $n . ' ' . (string) $nameZh;
    if (preg_match('/\b(all ages|mixed ages|family)\b/i', $n) || preg_match('/全齡|混合|親子/u', $blob)) {
        return 'mixed';
    }
    if (preg_match('/no[\s\-]?gi/i', $n)) {
        return 'no_gi';
    }
    if (preg_match('/\b(junior|teen|teens)\b/i', $n) || preg_match('/9[\-–]15/u', $blob)) {
        return 'junior';
    }
    if ((preg_match('/\b(youth|kids|children|child)\b/i', $n) || preg_match('/[56][\-–]8|6[\-–]8/u', $blob))
        && !preg_match('/\bjunior\b/i', $n)) {
        return 'youth';
    }
    if (preg_match('/\bjudo\b/i', $n)) {
        return 'judo';
    }
    $p = strtolower($program);
    if ($p === 'junior') {
        return 'junior';
    }
    if ($p === 'youth') {
        return 'youth';
    }
    return 'bjj';
}

/**
 * @return list<array<string, mixed>>
 */
function homepage_fetch_schedule_classes($link)
{
    classes_table_ensure_is_comp($link);
    $hasComp = classes_table_has_is_comp($link);
    $hasType = classes_table_has_class_type($link);
    $hasProgram = false;
    if ($pc = $link->query("SHOW COLUMNS FROM classes LIKE 'program'")) {
        $hasProgram = $pc->num_rows > 0;
        $pc->close();
    }
    $hasMemberTypes = false;
    if ($mc = $link->query("SHOW COLUMNS FROM classes LIKE 'member_types'")) {
        $hasMemberTypes = $mc->num_rows > 0;
        $mc->close();
    }

    $cols = 'id, name, name_zh, day_of_week, start_time, end_time';
    if ($hasProgram) {
        $cols .= ', program';
    }
    if ($hasMemberTypes) {
        $cols .= ', member_types';
    }
    if ($hasType) {
        $cols .= ', class_type';
    }
    if ($hasComp) {
        $cols .= ', is_comp';
    }
    // Active classes + inactive classes with Show = ON (shown dimmed, not bookable).
    $cols .= ', ' . classes_visibility_select_sql($link);

    $sql = "SELECT {$cols} FROM classes WHERE " . classes_public_visible_sql($link) . "
            ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time";

    $rows = [];
    if ($res = $link->query($sql)) {
        while ($row = $res->fetch_assoc()) {
            $program = (string) ($row['program'] ?? 'adult');
            $stored = $hasType ? ($row['class_type'] ?? null) : null;
            $row['class_type'] = $stored !== null && $stored !== ''
                ? class_type_normalize((string) $stored)
                : class_type_infer_from_name((string) $row['name'], $program, (string) ($row['name_zh'] ?? ''));
            $row['program'] = $program;
            $row['is_comp'] = $hasComp ? (int) ($row['is_comp'] ?? 0) : 0;
            $row['start_disp'] = date('g:i A', strtotime((string) $row['start_time']));
            $row['start_disp_24'] = date('H:i', strtotime((string) $row['start_time']));
            $rows[] = $row;
        }
        $res->close();
    }

    return $rows;
}

/** @param list<array<string, mixed>> $rows */
function homepage_schedule_by_day(array $rows)
{
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $byDay = [];
    foreach ($days as $day) {
        $byDay[$day] = [];
    }
    foreach ($rows as $row) {
        $d = homepage_schedule_normalize_day((string) ($row['day_of_week'] ?? ''));
        $row['day_of_week'] = $d;
        if (isset($byDay[$d])) {
            $byDay[$d][] = $row;
        }
    }
    return $byDay;
}

/**
 * True "kids + adults on the mat" class (homepage MIXED AGES group, trial any day).
 * Not the same as program=mixed (Youth + Junior ages 5–15 only).
 */
function homepage_schedule_is_mixed_ages_class(array $row)
{
    if (class_type_normalize((string) ($row['class_type'] ?? '')) !== 'mixed') {
        return false;
    }

    $program = strtolower((string) ($row['program'] ?? 'adult'));
    if (in_array($program, ['youth', 'junior', 'mixed'], true)) {
        return false;
    }

    $memberTypes = json_decode((string) ($row['member_types'] ?? '[]'), true);
    if (is_array($memberTypes) && $memberTypes !== []) {
        $normalized = array_map('strtolower', array_map('strval', $memberTypes));
        $hasAdult = in_array('adult', $normalized, true);
        $hasChild = in_array('child', $normalized, true);
        if ($hasChild && !$hasAdult) {
            return false;
        }
        if ($hasAdult && $hasChild) {
            return true;
        }
    }

    return $program === 'adult';
}

function homepage_schedule_normalize_day(string $day): string
{
    $day = trim($day);
    static $map = [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ];
    $key = strtolower($day);
    return $map[$key] ?? $day;
}

function homepage_schedule_name_has_child_ages(string $nameBlob): bool
{
    return (bool) preg_match(
        '/(?:^|[\s(])(\d{1,2})\s*[\-–]\s*(\d{1,2})(?:\s*(?:歲|岁|years?|yrs?))?/iu',
        $nameBlob
    );
}

function homepage_schedule_row_member_types(array $row): array
{
    $decoded = json_decode((string) ($row['member_types'] ?? '[]'), true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_map('strtolower', array_map('strval', $decoded));
}

function homepage_schedule_is_kids_class(array $row)
{
    if (homepage_schedule_is_mixed_ages_class($row)) {
        return false;
    }

    $program = strtolower((string) ($row['program'] ?? 'adult'));
    if (in_array($program, ['youth', 'junior', 'mixed'], true)) {
        return true;
    }

    $type = strtolower((string) ($row['class_type'] ?? ''));
    if (in_array($type, ['youth', 'junior'], true)) {
        return true;
    }

    $members = homepage_schedule_row_member_types($row);
    if ($members !== []) {
        $hasAdult = in_array('adult', $members, true);
        $hasChild = in_array('child', $members, true);
        if ($hasChild && !$hasAdult) {
            return true;
        }
    }

    $nameBlob = strtolower((string) ($row['name'] ?? '')) . ' ' . (string) ($row['name_zh'] ?? '');

    if (preg_match('/\b(kids?|children\'?s?|youth|junior|teens?|幼兒|兒童|青少年|小孩)\b/ui', $nameBlob)
        || preg_match('/\bcct\b/i', $nameBlob)) {
        return true;
    }

    if ($program === 'adult') {
        return false;
    }

    if (homepage_schedule_name_has_child_ages($nameBlob)) {
        return true;
    }

    return false;
}

function homepage_schedule_audience($program)
{
    $p = strtolower($program);
    return in_array($p, ['youth', 'junior', 'mixed'], true) ? 'kids' : 'adults';
}

function homepage_schedule_audience_for_row(array $row)
{
    if (homepage_schedule_is_mixed_ages_class($row)) {
        return 'mixed';
    }
    return homepage_schedule_is_kids_class($row) ? 'kids' : 'adults';
}

/** Martial-art discipline only (Gi / No-Gi / Judo) — not age band. */
function homepage_schedule_discipline_for_row(array $row): string
{
    $classType = class_type_normalize((string) ($row['class_type'] ?? 'bjj'));
    if (in_array($classType, ['bjj', 'no_gi', 'judo'], true)) {
        return $classType;
    }

    $name = (string) ($row['name'] ?? '');
    $nameZh = (string) ($row['name_zh'] ?? '');
    $n = strtolower($name);
    if (preg_match('/no[\s\-]?gi/i', $n)) {
        return 'no_gi';
    }
    if (preg_match('/\bjudo\b/i', $n) || preg_match('/柔道/u', $nameZh)) {
        return 'judo';
    }

    return 'bjj';
}

/** @return array<string, array<string, string>> */
function homepage_schedule_discipline_definitions(): array
{
    $all = class_type_definitions();
    return array_intersect_key($all, array_flip(['bjj', 'no_gi', 'judo']));
}

function homepage_schedule_discipline_meta(array $row): array
{
    return class_type_meta(homepage_schedule_discipline_for_row($row));
}

/** Age category for schedule badge: adult, youth, junior, or mixed. */
function homepage_schedule_age_category_for_row(array $row): string
{
    if (homepage_schedule_is_mixed_ages_class($row)) {
        return 'mixed';
    }

    $program = strtolower((string) ($row['program'] ?? 'adult'));
    $nameBlob = strtolower((string) ($row['name'] ?? '')) . ' ' . (string) ($row['name_zh'] ?? '');
    if (preg_match('/\b(kids?|youth|幼兒|兒童)\b/ui', $nameBlob) || preg_match('/\bcct\b/i', $nameBlob)
        || preg_match('/[56][\-–]8|6[\-–]8/u', $nameBlob)) {
        return 'youth';
    }
    if (preg_match('/\bjunior\b|\bteens?\b/ui', $nameBlob) || preg_match('/9[\-–]15/u', $nameBlob)) {
        return 'junior';
    }
    if (in_array($program, ['youth', 'junior', 'mixed', 'adult'], true)) {
        return $program;
    }

    $classType = class_type_normalize((string) ($row['class_type'] ?? 'bjj'));
    if (in_array($classType, ['youth', 'junior', 'mixed'], true)) {
        return $classType;
    }

    if (homepage_schedule_is_kids_class($row)) {
        $nameBlob = strtolower((string) ($row['name'] ?? '')) . ' ' . (string) ($row['name_zh'] ?? '');
        if (preg_match('/\b(?:youth|幼兒)\b/ui', $nameBlob) || preg_match('/[56][\-–]8|6[\-–]8/u', $nameBlob)) {
            return 'youth';
        }
        if (preg_match('/\bjunior\b|\bteens?\b/ui', $nameBlob) || preg_match('/9[\-–]15/u', $nameBlob)) {
            return 'junior';
        }
        return 'mixed';
    }

    return 'adult';
}

/** @return array<string, array<string, string>> */
function homepage_schedule_age_category_definitions(): array
{
    return [
        'adult' => [
            'label'    => 'Adult',
            'label_zh' => '成人',
            'badge'    => 'ADULT',
            'badge_zh' => '成人',
            'color'    => '#6ee7b7',
            'bg'       => 'rgba(16, 185, 129, 0.15)',
            'border'   => 'rgba(16, 185, 129, 0.35)',
        ],
        'youth' => [
            'label'    => 'Youth',
            'label_zh' => '幼兒',
            'badge'    => 'YOUTH',
            'badge_zh' => '幼兒',
            'color'    => '#93c5fd',
            'bg'       => 'rgba(59, 130, 246, 0.15)',
            'border'   => 'rgba(59, 130, 246, 0.35)',
        ],
        'junior' => [
            'label'    => 'Junior',
            'label_zh' => '青少年',
            'badge'    => 'JR',
            'badge_zh' => '青少年',
            'color'    => '#c4b5fd',
            'bg'       => 'rgba(139, 92, 246, 0.15)',
            'border'   => 'rgba(139, 92, 246, 0.35)',
        ],
        'mixed' => [
            'label'    => 'Mixed',
            'label_zh' => '混合',
            'badge'    => 'MIX',
            'badge_zh' => '混合',
            'color'    => '#fdba74',
            'bg'       => 'rgba(249, 115, 22, 0.15)',
            'border'   => 'rgba(249, 115, 22, 0.35)',
        ],
    ];
}

function homepage_schedule_age_category_meta(array $row, string $lang = 'en'): array
{
    $key = homepage_schedule_age_category_for_row($row);
    $defs = homepage_schedule_age_category_definitions();
    $meta = $defs[$key] ?? $defs['adult'];
    $meta['key'] = $key;
    $meta['badge'] = ($lang === 'zh' && !empty($meta['badge_zh'])) ? $meta['badge_zh'] : $meta['badge'];
    return $meta;
}

/** Format age range for homepage schedule, e.g. 6-8歲 / 6-8 years. */
function homepage_schedule_format_age_range(string $range, string $lang = 'en')
{
    $range = str_replace(['–', '—'], '-', trim($range));
    if ($range === '16+') {
        return $lang === 'zh' ? '16+' : '16+ years';
    }
    if ($lang === 'zh') {
        return $range . '歲';
    }
    return $range . ' years';
}

/** Age label for a schedule row (without parentheses). */
function homepage_schedule_row_age_label(array $row, $lang = 'en')
{
    if (homepage_schedule_is_mixed_ages_class($row)) {
        return $lang === 'zh' ? '全齡' : 'All ages';
    }

    $program = strtolower((string) ($row['program'] ?? 'adult'));
    $classType = class_type_normalize((string) ($row['class_type'] ?? 'bjj'));
    $nameBlob = strtolower((string) ($row['name'] ?? '')) . ' ' . (string) ($row['name_zh'] ?? '');
    if (preg_match('/6[\-–]8/u', $nameBlob)) {
        return homepage_schedule_format_age_range('6-8', $lang);
    }
    if (preg_match('/5[\-–]8/u', $nameBlob)) {
        return homepage_schedule_format_age_range('5-8', $lang);
    }

    $byProgram = [
        'youth'  => '5-8',
        'junior' => '9-15',
        'mixed'  => '5-15',
        'adult'  => '16+',
    ];
    if (isset($byProgram[$program]) && !homepage_schedule_is_kids_class($row)) {
        return homepage_schedule_format_age_range($byProgram[$program], $lang);
    }
    if (isset($byProgram[$program]) && in_array($program, ['youth', 'junior', 'mixed'], true)) {
        return homepage_schedule_format_age_range($byProgram[$program], $lang);
    }

    if ($classType === 'youth') {
        return homepage_schedule_format_age_range('5-8', $lang);
    }
    if ($classType === 'junior') {
        return homepage_schedule_format_age_range('9-15', $lang);
    }

    if (homepage_schedule_is_kids_class($row)) {
        $nameBlob = strtolower((string) ($row['name'] ?? '')) . ' ' . (string) ($row['name_zh'] ?? '');
        if (preg_match('/(?:^|[\s(])([56])[\-–]8|6[\-–]8/iu', $nameBlob)) {
            return homepage_schedule_format_age_range(
                preg_match('/6[\-–]8/iu', $nameBlob) ? '6-8' : '5-8',
                $lang
            );
        }
        if (preg_match('/9[\-–]15/iu', $nameBlob)) {
            return homepage_schedule_format_age_range('9-15', $lang);
        }
        if (preg_match('/(?:^|[\s(])([56])[\-–]15|6[\-–]15/iu', $nameBlob)) {
            return homepage_schedule_format_age_range(
                preg_match('/6[\-–]15/iu', $nameBlob) ? '6-15' : '5-15',
                $lang
            );
        }
        return homepage_schedule_format_age_range('5-15', $lang);
    }

    return homepage_schedule_format_age_range('16+', $lang);
}

function homepage_schedule_age_note(array $row, $lang = 'en')
{
    $label = homepage_schedule_row_age_label($row, $lang);
    if ($label === '') {
        return '';
    }

    // Always show program age for kids (same as adults always get 16+ under the title).
    if (homepage_schedule_is_kids_class($row) || homepage_schedule_is_mixed_ages_class($row)) {
        return '(' . $label . ')';
    }

    $name = (string) ($row['name'] ?? '');
    $nameZh = (string) ($row['name_zh'] ?? '');
    if (preg_match('/\d|歲|岁|\(.*\)/u', $name . $nameZh)) {
        return '';
    }

    return '(' . $label . ')';
}

/** Days when kids trial bookings are offered on the homepage schedule. */
function homepage_kids_trial_days()
{
    return ['Wednesday', 'Friday', 'Saturday'];
}

function homepage_is_kids_trial_day($dayOfWeek)
{
    return in_array(homepage_schedule_normalize_day((string) $dayOfWeek), homepage_kids_trial_days(), true);
}

/** Judo classes are not offered as free trials (kids or adults). */
function homepage_schedule_is_judo_class(array $row)
{
    if (class_type_normalize((string) ($row['class_type'] ?? '')) === 'judo') {
        return true;
    }
    $nameBlob = strtolower((string) ($row['name'] ?? '')) . ' ' . (string) ($row['name_zh'] ?? '');
    return (bool) preg_match('/\bjudo\b|柔道/u', $nameBlob);
}

function homepage_schedule_trial_button(array $row, $lang = 'en', ?string $scheduleDay = null)
{
    if (!empty($row['is_comp'])) {
        return ['show' => false];
    }

    $bookTrialLabel = $lang === 'zh' ? '預約體驗' : 'BOOK TRIAL';

    if (homepage_schedule_is_judo_class($row)) {
        return ['show' => false];
    }

    if (homepage_schedule_is_mixed_ages_class($row)) {
        return [
            'show'  => true,
            'label' => $bookTrialLabel,
            'class' => 'border-orange-500/50 text-orange-300 hover:bg-orange-500/10 js-open-trial-modal cursor-pointer',
        ];
    }

    $isKids = homepage_schedule_is_kids_class($row);
    $day = homepage_schedule_normalize_day((string) ($row['day_of_week'] ?? $scheduleDay ?? ''));

    if ($isKids && !homepage_is_kids_trial_day($day)) {
        return ['show' => false];
    }
    if ($isKids) {
        return [
            'show'  => true,
            'label' => $bookTrialLabel,
            'class' => 'border-emerald-500/50 text-emerald-300 hover:bg-emerald-500/10 js-open-trial-modal cursor-pointer',
        ];
    }
    return [
        'show'  => true,
        'label' => $bookTrialLabel,
        'class' => 'border-violet-500/50 text-violet-300 hover:bg-violet-500/10 js-open-trial-modal cursor-pointer',
    ];
}
