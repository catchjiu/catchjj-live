<?php
declare(strict_types=1);

require_once __DIR__ . '/trial_db.php';
require_once __DIR__ . '/trial_time.php';

const TRIAL_SIBLING_MAX = 3;
const TRIAL_SIBLING_AGE_MIN = 3;
const TRIAL_SIBLING_AGE_MAX = 17;
const TRIAL_SIBLING_NAME_MAX = 100;

function trial_siblings_ready(mysqli $link): bool
{
    return trial_table_exists($link, 'trial_siblings');
}

function trial_mb_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Parse sibling rows from signup POST.
 *
 * @return array{ok:bool,siblings:list<array{name:string,age:int}>,errors:list<string>}
 */
function trial_parse_signup_siblings(array $post, string $lang = 'en'): array
{
    $zh = $lang === 'zh';
    $bring = !empty($post['bring_siblings']);
    if (!$bring) {
        return ['ok' => true, 'siblings' => [], 'errors' => []];
    }

    $names = $post['sibling_name'] ?? [];
    $ages = $post['sibling_age'] ?? [];
    if (!is_array($names)) {
        $names = [$names];
    }
    if (!is_array($ages)) {
        $ages = [$ages];
    }

    $siblings = [];
    $count = max(count($names), count($ages));
    for ($i = 0; $i < $count; $i++) {
        $name = trim((string) ($names[$i] ?? ''));
        $ageRaw = trim((string) ($ages[$i] ?? ''));
        if ($name === '' && $ageRaw === '') {
            continue;
        }
        $siblings[] = ['name' => $name, 'age_raw' => $ageRaw];
    }

    $errors = [];
    if ($siblings === []) {
        $errors[] = $zh ? '請填寫兄弟姐妹的姓名與年齡。' : 'Please enter each sibling’s name and age.';
        return ['ok' => false, 'siblings' => [], 'errors' => $errors];
    }
    if (count($siblings) > TRIAL_SIBLING_MAX) {
        $errors[] = $zh
            ? '最多可以為 3 位兄弟姐妹報名體驗。'
            : 'You can add at most 3 siblings.';
        return ['ok' => false, 'siblings' => [], 'errors' => $errors];
    }

    $clean = [];
    foreach ($siblings as $idx => $row) {
        $n = $idx + 1;
        $name = $row['name'];
        if ($name === '') {
            $errors[] = $zh ? "請輸入第 {$n} 位兄弟姐妹的姓名。" : "Sibling {$n} needs a name.";
        } elseif (trial_mb_len($name) > TRIAL_SIBLING_NAME_MAX) {
            $errors[] = $zh
                ? "第 {$n} 位兄弟姐妹的姓名最多 " . TRIAL_SIBLING_NAME_MAX . ' 個字。'
                : "Sibling {$n}’s name must be at most " . TRIAL_SIBLING_NAME_MAX . ' characters.';
        }
        if ($row['age_raw'] === '' || !preg_match('/^-?\d+$/', $row['age_raw'])) {
            $errors[] = $zh ? "請輸入第 {$n} 位兄弟姐妹的年齡（3–17）。" : "Sibling {$n} needs an age between 3 and 17.";
            continue;
        }
        $age = (int) $row['age_raw'];
        if ($age < TRIAL_SIBLING_AGE_MIN || $age > TRIAL_SIBLING_AGE_MAX) {
            $errors[] = $zh
                ? "第 {$n} 位兄弟姐妹的年齡需為 3 到 17 歲。"
                : "Sibling {$n} must be between 3 and 17 years old.";
            continue;
        }
        $clean[] = ['name' => $name, 'age' => $age];
    }

    if ($errors !== []) {
        return ['ok' => false, 'siblings' => [], 'errors' => $errors];
    }
    return ['ok' => true, 'siblings' => $clean, 'errors' => []];
}

/**
 * @param list<array{name:string,age:int}> $siblings
 */
function trial_insert_siblings(mysqli $link, int $trialMemberId, array $siblings): bool
{
    if ($siblings === [] || $trialMemberId <= 0 || !trial_siblings_ready($link)) {
        return true;
    }
    $created = trial_now()->format('Y-m-d H:i:s');
    $stmt = mysqli_prepare(
        $link,
        'INSERT INTO trial_siblings (trial_member_id, name, age, created_at) VALUES (?, ?, ?, ?)'
    );
    if (!$stmt) {
        return false;
    }
    foreach ($siblings as $row) {
        $name = (string) $row['name'];
        $age = (int) $row['age'];
        mysqli_stmt_bind_param($stmt, 'isis', $trialMemberId, $name, $age, $created);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return false;
        }
    }
    mysqli_stmt_close($stmt);
    return true;
}

function trial_delete_siblings_for_member(mysqli $link, int $trialMemberId): void
{
    if ($trialMemberId <= 0 || !trial_siblings_ready($link)) {
        return;
    }
    $stmt = mysqli_prepare($link, 'DELETE FROM trial_siblings WHERE trial_member_id = ?');
    if (!$stmt) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'i', $trialMemberId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * @return list<array<string,mixed>>
 */
function trial_list_siblings(mysqli $link, int $trialMemberId): array
{
    if ($trialMemberId <= 0 || !trial_siblings_ready($link)) {
        return [];
    }
    $stmt = mysqli_prepare(
        $link,
        'SELECT id, trial_member_id, name, age, created_at
         FROM trial_siblings
         WHERE trial_member_id = ?
         ORDER BY id ASC'
    );
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $trialMemberId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function trial_fetch_sibling(mysqli $link, int $siblingId, int $trialMemberId): ?array
{
    if ($siblingId <= 0 || $trialMemberId <= 0 || !trial_siblings_ready($link)) {
        return null;
    }
    $stmt = mysqli_prepare(
        $link,
        'SELECT id, trial_member_id, name, age, created_at
         FROM trial_siblings
         WHERE id = ? AND trial_member_id = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'ii', $siblingId, $trialMemberId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/**
 * @param list<int> $memberIds
 * @return array<int,list<array<string,mixed>>>
 */
function trial_siblings_grouped_by_member(mysqli $link, array $memberIds): array
{
    $clean = [];
    foreach ($memberIds as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $clean[$id] = $id;
        }
    }
    $clean = array_values($clean);
    if ($clean === [] || !trial_siblings_ready($link)) {
        return [];
    }
    $in = trial_sql_int_in($clean);
    $sql = 'SELECT id, trial_member_id, name, age, created_at
            FROM trial_siblings
            WHERE trial_member_id IN (' . $in['placeholders'] . ')
            ORDER BY id ASC';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, $in['types'], ...$in['ids']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $map = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $mid = (int) ($row['trial_member_id'] ?? 0);
            $map[$mid][] = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $map;
}

function trial_sibling_member_type(int $age): string
{
    return 'child';
}

function trial_main_display_name(array $member): string
{
    return trim((string) ($member['first_name'] ?? '') . ' ' . (string) ($member['last_name'] ?? ''));
}

function trial_attendee_label(array $member, ?array $sibling, string $lang = 'en'): string
{
    if ($sibling) {
        $name = trim((string) ($sibling['name'] ?? ''));
        $age = (int) ($sibling['age'] ?? 0);
        if ($age > 0) {
            return $lang === 'zh' ? ($name . '（' . $age . ' 歲）') : ($name . ' (' . $age . ')');
        }
        return $name;
    }
    $name = trial_main_display_name($member);
    return $lang === 'zh' ? ($name . '（本人）') : ($name . ' (you)');
}

/**
 * @return list<array{kind:string,id:int,name:string,age:?int,member_type:string,label:string}>
 */
function trial_account_attendees(mysqli $link, array $member, string $lang = 'en'): array
{
    $mainAge = isset($member['age']) && (int) $member['age'] > 0 ? (int) $member['age'] : null;
    $out = [[
        'kind' => 'main',
        'id' => 0,
        'name' => trial_main_display_name($member),
        'age' => $mainAge,
        'member_type' => (string) ($member['member_type'] ?? 'adult'),
        'label' => trial_attendee_label($member, null, $lang),
    ]];
    foreach (trial_list_siblings($link, (int) ($member['id'] ?? 0)) as $sib) {
        $age = (int) ($sib['age'] ?? 0);
        $out[] = [
            'kind' => 'sibling',
            'id' => (int) ($sib['id'] ?? 0),
            'name' => (string) ($sib['name'] ?? ''),
            'age' => $age,
            'member_type' => trial_sibling_member_type($age),
            'label' => trial_attendee_label($member, $sib, $lang),
            'sibling' => $sib,
        ];
    }
    return $out;
}
