<?php
declare(strict_types=1);

function trial_table_exists(mysqli $link, string $table): bool
{
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    $stmt = mysqli_prepare(
        $link,
        'SELECT COUNT(*) AS c FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    if (!$stmt) {
        $cache[$table] = false;
        return false;
    }
    mysqli_stmt_bind_param($stmt, 's', $table);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $cache[$table] = ((int) ($row['c'] ?? 0)) > 0;
    return $cache[$table];
}

function trial_column_exists(mysqli $link, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = mysqli_prepare(
        $link,
        'SELECT COUNT(*) AS c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    if (!$stmt) {
        $cache[$key] = false;
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $cache[$key] = ((int) ($row['c'] ?? 0)) > 0;
    return $cache[$key];
}

function trial_fetch_member(mysqli $link, int $id): ?array
{
    $stmt = mysqli_prepare($link, 'SELECT * FROM trial_members WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function trial_list_members_by_email(mysqli $link, string $email): array
{
    $email = trim($email);
    if ($email === '') {
        return [];
    }
    $stmt = mysqli_prepare($link, 'SELECT * FROM trial_members WHERE email = ? ORDER BY id DESC');
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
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

function trial_member_has_password(?array $row): bool
{
    return trim((string) ($row['password_hash'] ?? '')) !== '';
}

function trial_pick_member_from_rows(mysqli $link, array $rows): ?array
{
    if ($rows === []) {
        return null;
    }
    $ids = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0) {
            $ids[$id] = $row;
        }
    }
    if ($ids === []) {
        return null;
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $idList = array_keys($ids);
    $sql = "SELECT trial_member_id, COUNT(*) AS c
            FROM trial_bookings
            WHERE trial_member_id IN ({$placeholders})
            GROUP BY trial_member_id
            ORDER BY c DESC, trial_member_id DESC";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$idList);
        mysqli_stmt_execute($stmt);
        $hit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        $picked = (int) ($hit['trial_member_id'] ?? 0);
        if ($picked > 0 && isset($ids[$picked])) {
            return $ids[$picked];
        }
    }
    $newestId = max($idList);
    return $ids[$newestId] ?? null;
}

function trial_fetch_member_by_email(mysqli $link, string $email): ?array
{
    return trial_pick_member_from_rows($link, trial_list_members_by_email($link, $email));
}

function trial_member_ids_by_email(mysqli $link, string $email): array
{
    $ids = [];
    foreach (trial_list_members_by_email($link, $email) as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    return $ids;
}

function trial_member_ids_sharing_email(mysqli $link, int $trialMemberId): array
{
    $member = trial_fetch_member($link, $trialMemberId);
    if (!$member) {
        return $trialMemberId > 0 ? [$trialMemberId] : [];
    }
    $email = trim((string) ($member['email'] ?? ''));
    $ids = $email !== '' ? trial_member_ids_by_email($link, $email) : [];
    if ($ids === []) {
        return [$trialMemberId];
    }
    return $ids;
}

function trial_sql_int_in(array $ids): array
{
    $clean = [];
    foreach ($ids as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $clean[$id] = $id;
        }
    }
    $clean = array_values($clean);
    if ($clean === []) {
        $clean = [0];
    }
    return [
        'ids' => $clean,
        'placeholders' => implode(',', array_fill(0, count($clean), '?')),
        'types' => str_repeat('i', count($clean)),
    ];
}

function trial_value_is_blank($value): bool
{
    if ($value === null) {
        return true;
    }
    if (is_int($value) || is_float($value)) {
        return (int) $value === 0;
    }
    $s = trim((string) $value);
    return $s === '' || $s === '—' || $s === '-' || $s === '–';
}

/**
 * Fill only empty columns on an existing trial_members row. Never writes blanks
 * or "—" over data, and never changes status.
 */
function trial_reuse_fill_empty_fields(mysqli $link, array $existing, array $incoming): bool
{
    $id = (int) ($existing['id'] ?? 0);
    if ($id <= 0) {
        return false;
    }
    $sets = [];
    $types = '';
    $params = [];
    $stringCols = ['first_name', 'last_name', 'phone_number', 'line_id', 'member_type', 'notes', 'language'];
    foreach ($stringCols as $col) {
        if (!array_key_exists($col, $incoming)) {
            continue;
        }
        if (!trial_value_is_blank($existing[$col] ?? null)) {
            continue;
        }
        $new = $incoming[$col];
        if (trial_value_is_blank($new)) {
            continue;
        }
        $sets[] = $col . ' = ?';
        $types .= 's';
        $params[] = is_string($new) ? trim($new) : (string) $new;
    }
    if (array_key_exists('age', $incoming) && trial_value_is_blank($existing['age'] ?? null)) {
        $age = $incoming['age'];
        if ($age !== null && $age !== '' && (int) $age > 0) {
            $sets[] = 'age = ?';
            $types .= 'i';
            $params[] = (int) $age;
        }
    }
    if ($sets === []) {
        return true;
    }
    $types .= 'i';
    $params[] = $id;
    $sql = 'UPDATE trial_members SET ' . implode(', ', $sets) . ' WHERE id = ?';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}
