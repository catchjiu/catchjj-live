<?php
/**
 * Active / Show class visibility (PIX-27).
 *
 *   is_active = 1                  -> shown normally, bookable
 *   is_active = 0, show = 1        -> shown dimmed ("Off this week" / 暫停) on public schedules, NOT bookable
 *   is_active = 0, show = 0        -> hidden from public schedules and booking
 *
 * Booking always requires is_active = 1, regardless of show_on_schedule.
 */

function classes_table_has_show_on_schedule($link): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = false;
    if ($link instanceof mysqli) {
        $res = @$link->query("SHOW COLUMNS FROM classes LIKE 'show_on_schedule'");
        if ($res) {
            $cache = $res->num_rows > 0;
            $res->close();
        }
    }
    return $cache;
}

/** SQL condition for classes that appear on public schedules (optionally table-qualified). */
function classes_public_visible_sql($link, string $alias = ''): string
{
    $p = $alias !== '' ? rtrim($alias, '.') . '.' : '';
    if (classes_table_has_show_on_schedule($link)) {
        return "({$p}is_active = 1 OR {$p}show_on_schedule = 1)";
    }
    return "{$p}is_active = 1";
}

/** Extra SELECT columns for visibility flags. */
function classes_visibility_select_sql($link, string $alias = ''): string
{
    $p = $alias !== '' ? rtrim($alias, '.') . '.' : '';
    $sql = "{$p}is_active";
    if (classes_table_has_show_on_schedule($link)) {
        $sql .= ", {$p}show_on_schedule";
    }
    return $sql;
}

/** True when a schedule row is an inactive class that is still shown (dimmed). */
function class_row_is_shown_inactive(array $row): bool
{
    return isset($row['is_active']) && (int) $row['is_active'] === 0;
}

/** Label for a dimmed (inactive but shown) class. */
function class_shown_inactive_label(string $lang): string
{
    return $lang === 'zh' ? '暫停' : 'Off this week';
}

/**
 * Resolve the Show value to store.
 * Active classes always keep Show = 1. Inactive classes use the posted value
 * (default 0 when the field is absent).
 */
function class_show_value_for_save(int $isActive, $postedShow): int
{
    if ($isActive === 1) {
        return 1;
    }
    if ($postedShow === null) {
        return 0;
    }
    return !empty($postedShow) && (string) $postedShow !== '0' ? 1 : 0;
}

/** Update show_on_schedule for one class (no-op if the column is missing). */
function class_save_show_on_schedule($link, int $classId, int $show): void
{
    if ($classId <= 0 || !classes_table_has_show_on_schedule($link)) {
        return;
    }
    $stmt = mysqli_prepare($link, 'UPDATE classes SET show_on_schedule = ? WHERE id = ?');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ii', $show, $classId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/** True when the class exists and is active (bookable). Missing class -> false. */
function class_is_active_for_booking($link, int $classId): bool
{
    if ($classId <= 0 || !($link instanceof mysqli)) {
        return false;
    }
    $stmt = mysqli_prepare($link, 'SELECT is_active FROM classes WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $classId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row !== null && (int) $row['is_active'] === 1;
}
