<?php
/**
 * Coach's summary per class session (class + date), shown on members' training logs.
 *
 * Standard pasted format (one block per language, both can be pasted together):
 *   Catch Jiu Jitsu | 10/01 Adult No Gi
 *   Today: Closed guard: head → shoulder → knee inside
 *   ...
 * The header gives the date + class; the line after it becomes searchable tags.
 */

function ensureClassSessionSummariesTable($link) {
    static $ready = false;
    if ($ready) {
        return;
    }

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS class_session_summaries (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        class_id INT NOT NULL,
        session_date DATE NOT NULL,
        summary_en TEXT NULL,
        summary_zh TEXT NULL,
        created_by INT NULL,
        updated_by INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_class_session (class_id, session_date),
        KEY idx_session_date (session_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS class_summary_tags (
        summary_id INT UNSIGNED NOT NULL,
        lang ENUM('en','zh') NOT NULL,
        tag VARCHAR(100) NOT NULL,
        position TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (summary_id, lang, tag),
        KEY idx_tag (tag)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $ready = true;
}

function classSummaryNormalizeDate($date) {
    $date = trim((string)$date);
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        throw new Exception('Invalid date');
    }
    return $date;
}

function classSummaryHasHan($text) {
    return preg_match('/\p{Han}/u', (string)$text) === 1;
}

/* ── Parsing ─────────────────────────────────────────────────── */

/**
 * "Catch Jiu Jitsu | 10/01 Adult No Gi" → month, day, optional year, class label.
 */
function classSummaryParseHeader($line) {
    if (!preg_match('/^[^|｜]*[|｜]\s*(\d{1,2})\s*[\/.\-]\s*(\d{1,2})(?:\s*[\/.\-]\s*(\d{2,4}))?\s*(.*)$/u', trim((string)$line), $m)) {
        return null;
    }
    return [
        'month' => (int)$m[1],
        'day'   => (int)$m[2],
        'year'  => $m[3] ?? '',
        'label' => trim($m[4] ?? ''),
    ];
}

/**
 * Without a year, use this year unless that puts the date more than 60 days ahead.
 */
function classSummaryResolveDate($month, $day, $year = '') {
    $tz = new DateTimeZone('Asia/Taipei');
    $today = new DateTime('today', $tz);
    $y = $year !== '' ? (int)$year : (int)$today->format('Y');
    if ($y < 100) {
        $y += 2000;
    }
    if (!checkdate($month, $day, $y)) {
        return null;
    }
    $d = new DateTime(sprintf('%04d-%02d-%02d', $y, $month, $day), $tz);
    if ($year === '' && $d > (clone $today)->modify('+60 days')) {
        $d->modify('-1 year');
    }
    return $d->format('Y-m-d');
}

/**
 * Removes a leading "Catch Jiu Jitsu | MM/DD ..." header line if present.
 */
function classSummaryStripHeader($summary) {
    $lines = preg_split('/\r\n|\r|\n/', trim((string)$summary));
    if ($lines && classSummaryParseHeader($lines[0])) {
        array_shift($lines);
    }
    return trim(implode("\n", $lines));
}

/**
 * Tags from the first line of a summary ("Today: Closed guard: head → shoulder → knee inside").
 */
function classSummaryExtractTags($summary) {
    $first = '';
    foreach (preg_split('/\r\n|\r|\n/', trim((string)$summary)) as $line) {
        if (trim($line) !== '') {
            $first = trim($line);
            break;
        }
    }
    $first = preg_replace('/^\s*(today|今天|今日|本日)\s*[:：]\s*/iu', '', $first);
    if ($first === '') {
        return [];
    }

    $tags = [];
    $parts = preg_split('/\s*(?:→|->|=>|[:：,，、;；\/／+＋&|｜])\s*/u', $first);
    foreach ($parts as $part) {
        // "Closed guard 全防禦" → "closed guard", "全防禦"
        $segments = preg_split('/(?<=[A-Za-z0-9])\s*(?=\p{Han})|(?<=\p{Han})\s*(?=[A-Za-z0-9])/u', $part);
        foreach ($segments as $seg) {
            $seg = preg_replace('/^[\s\-–—.。()（）"\'「」]+|[\s\-–—.。()（）"\'「」]+$/u', '', $seg);
            if (!classSummaryHasHan($seg)) {
                $seg = mb_strtolower(preg_replace('/\s+/', ' ', $seg));
            }
            $len = mb_strlen($seg);
            if ($len < 2 || $len > 100) {
                continue;
            }
            $tags[$seg] = true;
        }
    }
    return array_keys($tags);
}

/**
 * Canonical keywords for matching a header label to a class name.
 */
function classSummaryKeywords($text) {
    $t = mb_strtolower((string)$text);
    $found = [];

    $nogi = ['no gi', 'no-gi', 'nogi', '無道服'];
    foreach ($nogi as $needle) {
        if (mb_strpos($t, $needle) !== false) {
            $found['nogi'] = true;
            $t = str_replace($needle, ' ', $t);
        }
    }

    $map = [
        'bjj'         => ['bjj', '巴西柔術', 'jiu jitsu', 'jiu-jitsu', '道服', ' gi '],
        'wrestling'   => ['wrestling', '角力', '摔跤', '摔角'],
        'judo'        => ['judo', '柔道'],
        'kids'        => ['kids', 'kid ', '兒童'],
        'youth'       => ['youth'],
        'junior'      => ['junior', '青少年'],
        'adult'       => ['adult', '成人'],
        'girls'       => ['girls', 'women', 'ladies', '女子', '女生'],
        'fitness'     => ['fitness', '體適能'],
        'beginner'    => ['beginner', '基礎'],
        'competition' => ['competition', 'comp ', '選手'],
    ];
    $padded = ' ' . $t . ' ';
    foreach ($map as $key => $needles) {
        foreach ($needles as $needle) {
            if (mb_strpos($padded, $needle) !== false) {
                $found[$key] = true;
                break;
            }
        }
    }
    return array_keys($found);
}

function classSummaryMatchScore(array $labelKeys, array $classKeys) {
    $ageGroups = ['kids', 'youth', 'junior', 'adult'];
    $disciplines = ['nogi', 'bjj', 'judo', 'fitness'];

    $score = 2 * count(array_intersect($labelKeys, $classKeys));

    $labelAge = array_values(array_intersect($labelKeys, $ageGroups));
    $classAge = array_values(array_intersect($classKeys, $ageGroups));
    $labelIsAdult = !$labelAge || $labelAge === ['adult'];
    $classIsAdult = !$classAge || $classAge === ['adult'];
    if ($labelIsAdult !== $classIsAdult || (!$labelIsAdult && !array_intersect($labelAge, $classAge))) {
        $score -= 3;
    }

    $labelDisc = array_intersect($labelKeys, $disciplines);
    if ($labelDisc && !array_intersect($labelDisc, $classKeys)) {
        $score -= 2;
    }
    return $score;
}

/**
 * Turns pasted text (one or more header blocks, either language) into sessions to save,
 * each with its date, the best-matching class and the extracted tags.
 */
function classSummaryParsePaste($link, $text) {
    $blocks = [];
    $current = null;
    foreach (preg_split('/\r\n|\r|\n/', (string)$text) as $line) {
        $header = classSummaryParseHeader($line);
        if ($header) {
            if ($current) {
                $blocks[] = $current;
            }
            $current = ['header' => $header, 'lines' => []];
            continue;
        }
        if ($current) {
            $current['lines'][] = rtrim($line);
        }
    }
    if ($current) {
        $blocks[] = $current;
    }
    if (!$blocks) {
        throw new Exception('No "Catch Jiu Jitsu | MM/DD Class" header line found');
    }

    // Pair the n-th English block with the n-th Chinese block on the same date.
    $sessions = [];
    $slotCount = [];
    $errors = [];
    foreach ($blocks as $block) {
        $h = $block['header'];
        $date = classSummaryResolveDate($h['month'], $h['day'], $h['year']);
        if (!$date) {
            $errors[] = sprintf('Invalid date %d/%d', $h['month'], $h['day']);
            continue;
        }
        $body = trim(implode("\n", $block['lines']));
        $lang = classSummaryHasHan($h['label'] . $body) ? 'zh' : 'en';
        $slotKey = $date . '|' . $lang;
        $slot = $slotCount[$slotKey] ?? 0;
        $slotCount[$slotKey] = $slot + 1;
        $key = $date . '#' . $slot;

        if (!isset($sessions[$key])) {
            $sessions[$key] = [
                'session_date' => $date,
                'label_en' => '', 'label_zh' => '',
                'summary_en' => '', 'summary_zh' => '',
            ];
        }
        $sessions[$key]['label_' . $lang] = $h['label'];
        $sessions[$key]['summary_' . $lang] = $body;
    }

    $classesByDate = [];
    foreach ($sessions as &$s) {
        $date = $s['session_date'];
        if (!isset($classesByDate[$date])) {
            $classesByDate[$date] = classSummaryListForDate($link, $date);
        }
        $labelKeys = classSummaryKeywords($s['label_en'] . ' ' . $s['label_zh']);

        $candidates = [];
        $bestScore = null;
        $bestCount = 0;
        foreach ($classesByDate[$date] as $c) {
            $score = classSummaryMatchScore($labelKeys, classSummaryKeywords($c['name'] . ' ' . ($c['name_zh'] ?? '')));
            $candidates[] = [
                'class_id'    => $c['class_id'],
                'name'        => $c['name'],
                'name_zh'     => $c['name_zh'],
                'start_time'  => $c['start_time'],
                'end_time'    => $c['end_time'],
                'has_summary' => $c['summary_id'] !== null,
                'score'       => $score,
            ];
            if ($bestScore === null || $score > $bestScore) {
                $bestScore = $score;
                $bestCount = 1;
            } elseif ($score === $bestScore) {
                $bestCount++;
            }
        }
        usort($candidates, function ($a, $b) {
            return $b['score'] <=> $a['score'] ?: strcmp($a['start_time'], $b['start_time']);
        });

        $s['candidates'] = $candidates;
        $s['class_id'] = $candidates ? $candidates[0]['class_id'] : null;
        $s['needs_confirm'] = !$candidates || $bestScore <= 0 || $bestCount > 1;
        $s['tags_en'] = classSummaryExtractTags($s['summary_en']);
        $s['tags_zh'] = classSummaryExtractTags($s['summary_zh']);
    }
    unset($s);

    return ['sessions' => array_values($sessions), 'errors' => $errors];
}

/* ── Reads ───────────────────────────────────────────────────── */

/**
 * "en:closed guard|en:head|zh:抓頭" → ['en' => [...], 'zh' => [...]]
 */
function classSummaryDecodeTags($packed) {
    $out = ['en' => [], 'zh' => []];
    foreach (array_filter(explode('|', (string)$packed)) as $item) {
        $parts = explode(':', $item, 2);
        if (count($parts) === 2 && isset($out[$parts[0]])) {
            $out[$parts[0]][] = $parts[1];
        }
    }
    return $out;
}

function classSummaryTagsSubquery($summaryIdExpr) {
    return "(SELECT GROUP_CONCAT(CONCAT(t.lang, ':', t.tag) ORDER BY t.lang, t.position SEPARATOR '|')
             FROM class_summary_tags t WHERE t.summary_id = {$summaryIdExpr})";
}

/**
 * Classes scheduled on a date (plus any class that already has a summary that day),
 * with their summary, tags and attendance count.
 */
function classSummaryListForDate($link, $date) {
    ensureClassSessionSummariesTable($link);
    $date = classSummaryNormalizeDate($date);
    $dayName = (new DateTime($date))->format('l');
    $tagsSql = classSummaryTagsSubquery('s.id');

    $sql = "SELECT c.id AS class_id, c.name, c.name_zh, c.start_time, c.end_time,
                   s.id AS summary_id, s.summary_en, s.summary_zh, s.updated_at,
                   {$tagsSql} AS tags_packed,
                   COALESCE(bk.booked, 0) AS booked_count,
                   COALESCE(bk.attended, 0) AS attended_count
            FROM classes c
            LEFT JOIN class_session_summaries s
                   ON s.class_id = c.id AND s.session_date = ?
            LEFT JOIN (
                SELECT class_id, COUNT(*) AS booked, SUM(attended = 1) AS attended
                FROM bookings
                WHERE booking_date = ?
                GROUP BY class_id
            ) bk ON bk.class_id = c.id
            WHERE (c.is_active = 1 AND c.day_of_week = ?) OR s.id IS NOT NULL
            ORDER BY c.start_time, c.name";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare class summary query');
    }
    mysqli_stmt_bind_param($stmt, 'sss', $date, $date, $dayName);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $tags = classSummaryDecodeTags($row['tags_packed'] ?? '');
        $rows[] = [
            'class_id'       => (int)$row['class_id'],
            'name'           => $row['name'],
            'name_zh'        => $row['name_zh'] ?? null,
            'start_time'     => $row['start_time'],
            'end_time'       => $row['end_time'] ?? null,
            'summary_id'     => $row['summary_id'] !== null ? (int)$row['summary_id'] : null,
            'summary_en'     => $row['summary_en'] ?? '',
            'summary_zh'     => $row['summary_zh'] ?? '',
            'tags_en'        => $tags['en'],
            'tags_zh'        => $tags['zh'],
            'updated_at'     => $row['updated_at'] ?? null,
            'booked_count'   => (int)$row['booked_count'],
            'attended_count' => (int)$row['attended_count'],
        ];
    }
    mysqli_stmt_close($stmt);

    return $rows;
}

/* ── Audience (kids vs adults) ───────────────────────────────── */

/**
 * class_id → 'kids' | 'adults' | 'mixed', using the same rules as the public schedule.
 */
function classSummaryClassAudiences($link) {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    require_once __DIR__ . '/class_type_helpers.php';

    $cache = [];
    $res = mysqli_query($link, "SELECT * FROM classes");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $program = (string)($row['program'] ?? 'adult');
            $stored = (string)($row['class_type'] ?? '');
            $row['program'] = $program;
            $row['class_type'] = $stored !== ''
                ? class_type_normalize($stored)
                : class_type_infer_from_name((string)$row['name'], $program, (string)($row['name_zh'] ?? ''));
            $cache[(int)$row['id']] = homepage_schedule_audience_for_row($row);
        }
        mysqli_free_result($res);
    }
    return $cache;
}

/**
 * Which class summaries a member may browse: 'kids' for child / both members, otherwise 'adults'.
 */
function classSummaryMemberAudience($memberType) {
    $mt = strtolower(trim((string)$memberType));
    return in_array($mt, ['child', 'both'], true) ? 'kids' : 'adults';
}

/**
 * Class ids visible to an audience ('kids' | 'adults'); mixed-age classes are visible to both.
 */
function classSummaryVisibleClassIds($link, $audience) {
    $ids = [];
    foreach (classSummaryClassAudiences($link) as $classId => $classAudience) {
        if ($classAudience === $audience || $classAudience === 'mixed') {
            $ids[] = $classId;
        }
    }
    return $ids;
}

/**
 * Summaries whose tags, text or class name contain the query (newest first).
 * An empty query returns the latest summaries. $classIds (when not null) limits the classes searched.
 * $month is YYYY-MM; omit or pass '' for all months.
 */
function classSummarySearch($link, $query, $limit = 50, $classIds = null, $month = '') {
    ensureClassSessionSummariesTable($link);
    $query = trim((string)$query);
    $limit = max(1, min(200, (int)$limit));
    $tagsSql = classSummaryTagsSubquery('s.id');

    $where = [];
    $types = '';
    $params = [];
    if ($query !== '') {
        $like = '%' . addcslashes($query, '%_\\') . '%';
        $where[] = "(s.id IN (SELECT summary_id FROM class_summary_tags WHERE tag LIKE ?)
               OR s.summary_en LIKE ? OR s.summary_zh LIKE ?
               OR c.name LIKE ? OR c.name_zh LIKE ?)";
        $types .= 'sssss';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $month = trim((string)$month);
    if (preg_match('/^\d{4}-\d{2}$/', $month)) {
        $where[] = 's.session_date BETWEEN ? AND ?';
        $types .= 'ss';
        $params[] = $month . '-01';
        $params[] = date('Y-m-t', strtotime($month . '-01'));
    }
    if ($classIds !== null) {
        $classIds = array_values(array_filter(array_map('intval', $classIds)));
        if (!$classIds) {
            return [];
        }
        $where[] = 's.class_id IN (' . implode(',', $classIds) . ')';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT s.id AS summary_id, s.class_id, s.session_date, s.summary_en, s.summary_zh,
                   c.name, c.name_zh, c.start_time, c.end_time,
                   {$tagsSql} AS tags_packed
            FROM class_session_summaries s
            LEFT JOIN classes c ON c.id = s.class_id
            {$whereSql}
            ORDER BY s.session_date DESC, c.start_time
            LIMIT {$limit}";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare summary search');
    }
    if ($params) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $tags = classSummaryDecodeTags($row['tags_packed'] ?? '');
        $rows[] = [
            'summary_id'   => (int)$row['summary_id'],
            'class_id'     => (int)$row['class_id'],
            'session_date' => $row['session_date'],
            'name'         => $row['name'],
            'name_zh'      => $row['name_zh'] ?? null,
            'start_time'   => $row['start_time'],
            'end_time'     => $row['end_time'] ?? null,
            'summary_en'   => $row['summary_en'] ?? '',
            'summary_zh'   => $row['summary_zh'] ?? '',
            'tags_en'      => $tags['en'],
            'tags_zh'      => $tags['zh'],
        ];
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/* ── Writes ──────────────────────────────────────────────────── */

function classSummaryReplaceTags($link, $summaryId, $summaryEn, $summaryZh) {
    $stmt = mysqli_prepare($link, "DELETE FROM class_summary_tags WHERE summary_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $summaryId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $insert = mysqli_prepare($link, "INSERT IGNORE INTO class_summary_tags (summary_id, lang, tag, position) VALUES (?, ?, ?, ?)");
    foreach (['en' => $summaryEn, 'zh' => $summaryZh] as $lang => $text) {
        foreach (classSummaryExtractTags($text) as $i => $tag) {
            $pos = min($i, 255);
            mysqli_stmt_bind_param($insert, 'issi', $summaryId, $lang, $tag, $pos);
            mysqli_stmt_execute($insert);
        }
    }
    mysqli_stmt_close($insert);
}

/**
 * Insert or update a session summary and rebuild its tags.
 * With $keepExisting, a blank language keeps whatever was saved before.
 * Clearing both languages deletes the summary.
 */
function classSummarySave($link, $classId, $date, $summaryEn, $summaryZh, $userId = null, $keepExisting = false) {
    ensureClassSessionSummariesTable($link);
    $classId = (int)$classId;
    $date = classSummaryNormalizeDate($date);
    $summaryEn = classSummaryStripHeader($summaryEn);
    $summaryZh = classSummaryStripHeader($summaryZh);

    if ($classId <= 0) {
        throw new Exception('Invalid class');
    }

    $existingId = null;
    $stmt = mysqli_prepare($link, "SELECT id, summary_en, summary_zh FROM class_session_summaries WHERE class_id = ? AND session_date = ?");
    mysqli_stmt_bind_param($stmt, 'is', $classId, $date);
    mysqli_stmt_execute($stmt);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($existing) {
        $existingId = (int)$existing['id'];
        if ($keepExisting) {
            if ($summaryEn === '') $summaryEn = (string)$existing['summary_en'];
            if ($summaryZh === '') $summaryZh = (string)$existing['summary_zh'];
        }
    }

    if ($summaryEn === '' && $summaryZh === '') {
        if ($existingId) {
            $stmt = mysqli_prepare($link, "DELETE FROM class_summary_tags WHERE summary_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $existingId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare($link, "DELETE FROM class_session_summaries WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $existingId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        return false;
    }

    if ($existingId) {
        $stmt = mysqli_prepare($link, "UPDATE class_session_summaries SET summary_en = ?, summary_zh = ?, updated_by = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ssii', $summaryEn, $summaryZh, $userId, $existingId);
        $summaryId = $existingId;
    } else {
        $stmt = mysqli_prepare($link, "INSERT INTO class_session_summaries (class_id, session_date, summary_en, summary_zh, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'isssii', $classId, $date, $summaryEn, $summaryZh, $userId, $userId);
    }
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception('Failed to save summary');
    }
    if (!$existingId) {
        $summaryId = (int)mysqli_insert_id($link);
    }
    mysqli_stmt_close($stmt);

    classSummaryReplaceTags($link, $summaryId, $summaryEn, $summaryZh);
    return true;
}
