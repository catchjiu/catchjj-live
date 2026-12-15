<?php
/**
 * Gym expense helpers — one-time and recurring operating costs.
 */

function ensureGymExpensesTable($link) {
    static $ready = false;
    if ($ready) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS gym_expenses (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        category VARCHAR(64) NOT NULL DEFAULT 'other',
        expense_type ENUM('one_time','recurring') NOT NULL DEFAULT 'one_time',
        expense_date DATE NOT NULL,
        recurrence_day TINYINT UNSIGNED DEFAULT NULL,
        end_date DATE DEFAULT NULL,
        notes TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_type_date (expense_type, expense_date),
        KEY idx_active_type (is_active, expense_type),
        KEY idx_category (category)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    mysqli_query($link, $sql);
    $ready = true;
}

/**
 * @return string[]
 */
function gymExpenseCategories() {
    return [
        'rent',
        'utilities',
        'salaries',
        'equipment',
        'marketing',
        'insurance',
        'supplies',
        'maintenance',
        'other',
    ];
}

function gymExpenseNormalizeCategory($category) {
    $category = strtolower(trim((string)$category));
    $allowed = gymExpenseCategories();
    return in_array($category, $allowed, true) ? $category : 'other';
}

function gymExpenseNormalizeType($type) {
    $type = strtolower(trim((string)$type));
    return $type === 'recurring' ? 'recurring' : 'one_time';
}

/**
 * Whether a recurring expense applies to a given calendar month (YYYY-MM).
 */
function gymExpenseRecurringAppliesToMonth(array $row, $monthYm) {
    if (($row['expense_type'] ?? '') !== 'recurring') {
        return false;
    }
    if (!(int)($row['is_active'] ?? 0)) {
        return false;
    }

    if (!preg_match('/^\d{4}-\d{2}$/', $monthYm)) {
        return false;
    }

    $monthStart = $monthYm . '-01';
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    $start = $row['expense_date'] ?? null;
    $end = $row['end_date'] ?? null;

    if (!$start || $start > $monthEnd) {
        return false;
    }
    if ($end && $end < $monthStart) {
        return false;
    }

    return true;
}

/**
 * Build month keys ending with current (or given) month.
 *
 * @return string[]
 */
function gymExpenseMonthKeys($months = 6, $endYm = null) {
    $months = max(1, min(24, (int)$months));
    if (!$endYm || !preg_match('/^\d{4}-\d{2}$/', $endYm)) {
        $endYm = date('Y-m');
    }

    $keys = [];
    $anchor = DateTime::createFromFormat('Y-m-d', $endYm . '-01');
    if (!$anchor) {
        $anchor = new DateTime('first day of this month');
    }

    for ($i = $months - 1; $i >= 0; $i--) {
        $dt = clone $anchor;
        if ($i > 0) {
            $dt->modify("-{$i} months");
        }
        $keys[] = $dt->format('Y-m');
    }

    return $keys;
}

/**
 * Format a DB row for JSON responses.
 */
function gymExpenseFormatRow(array $row) {
    return [
        'id'             => (int)$row['id'],
        'title'          => $row['title'] ?? '',
        'amount'         => (float)($row['amount'] ?? 0),
        'category'       => $row['category'] ?? 'other',
        'expense_type'   => $row['expense_type'] ?? 'one_time',
        'expense_date'   => $row['expense_date'] ?? null,
        'recurrence_day' => isset($row['recurrence_day']) && $row['recurrence_day'] !== null
            ? (int)$row['recurrence_day']
            : null,
        'end_date'       => $row['end_date'] ?? null,
        'notes'          => $row['notes'] ?? '',
        'is_active'      => (int)($row['is_active'] ?? 1) === 1,
        'created_by'     => isset($row['created_by']) ? (int)$row['created_by'] : null,
        'created_at'     => $row['created_at'] ?? null,
        'updated_at'     => $row['updated_at'] ?? null,
    ];
}

/**
 * List expenses relevant to a month: one-time in that month + recurring that apply.
 *
 * @return array{one_time: array, recurring: array, total: float}
 */
function gymExpenseListForMonth($link, $monthYm) {
    ensureGymExpensesTable($link);

    if (!preg_match('/^\d{4}-\d{2}$/', $monthYm)) {
        $monthYm = date('Y-m');
    }

    $monthStart = $monthYm . '-01';
    $monthEnd = date('Y-m-t', strtotime($monthStart));

    $oneTime = [];
    $recurring = [];
    $total = 0.0;

    $sql = "SELECT * FROM gym_expenses
            WHERE is_active = 1
              AND (
                    (expense_type = 'one_time' AND expense_date >= ? AND expense_date <= ?)
                 OR (expense_type = 'recurring' AND expense_date <= ? AND (end_date IS NULL OR end_date >= ?))
              )
            ORDER BY expense_type ASC, expense_date DESC, id DESC";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . mysqli_error($link));
    }

    mysqli_stmt_bind_param($stmt, 'ssss', $monthStart, $monthEnd, $monthEnd, $monthStart);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $formatted = gymExpenseFormatRow($row);
        if ($formatted['expense_type'] === 'recurring') {
            $recurring[] = $formatted;
        } else {
            $oneTime[] = $formatted;
        }
        $total += $formatted['amount'];
    }
    mysqli_stmt_close($stmt);

    return [
        'one_time'  => $oneTime,
        'recurring' => $recurring,
        'total'     => round($total, 2),
        'month'     => $monthYm,
    ];
}

/**
 * Monthly expense totals for analytics (includes recurring applied per month).
 *
 * @return array<int, array{month: string, total_amount: float}>
 */
function gymExpenseMonthlyTotals($link, $months = 6, $endYm = null) {
    ensureGymExpensesTable($link);

    $monthKeys = gymExpenseMonthKeys($months, $endYm);
    if (!$monthKeys) {
        return [];
    }

    $startMonth = $monthKeys[0];
    $endMonth = $monthKeys[count($monthKeys) - 1];
    $rangeStart = $startMonth . '-01';
    $rangeEnd = date('Y-m-t', strtotime($endMonth . '-01'));

    $totals = array_fill_keys($monthKeys, 0.0);

    // One-time expenses in range
    $oneSql = "SELECT DATE_FORMAT(expense_date, '%Y-%m') AS month_key,
                      COALESCE(SUM(amount), 0) AS total_amount
               FROM gym_expenses
               WHERE is_active = 1
                 AND expense_type = 'one_time'
                 AND expense_date >= ?
                 AND expense_date <= ?
               GROUP BY month_key";

    $stmt = mysqli_prepare($link, $oneSql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'ss', $rangeStart, $rangeEnd);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $key = $row['month_key'];
        if (isset($totals[$key])) {
            $totals[$key] += (float)$row['total_amount'];
        }
    }
    mysqli_stmt_close($stmt);

    // Recurring templates that could apply in the window
    $recSql = "SELECT * FROM gym_expenses
               WHERE is_active = 1
                 AND expense_type = 'recurring'
                 AND expense_date <= ?
                 AND (end_date IS NULL OR end_date >= ?)";

    $stmt = mysqli_prepare($link, $recSql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'ss', $rangeEnd, $rangeStart);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $recurringRows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $recurringRows[] = $row;
    }
    mysqli_stmt_close($stmt);

    foreach ($monthKeys as $ym) {
        foreach ($recurringRows as $row) {
            if (gymExpenseRecurringAppliesToMonth($row, $ym)) {
                $totals[$ym] += (float)$row['amount'];
            }
        }
    }

    $out = [];
    foreach ($monthKeys as $ym) {
        $out[] = [
            'month'        => $ym,
            'total_amount' => round($totals[$ym], 2),
        ];
    }

    return $out;
}

/**
 * Create an expense row. Returns the new id.
 */
function gymExpenseCreate($link, array $data, $createdBy = null) {
    ensureGymExpensesTable($link);

    $title = trim((string)($data['title'] ?? ''));
    $amount = isset($data['amount']) ? (float)$data['amount'] : 0;
    $category = gymExpenseNormalizeCategory($data['category'] ?? 'other');
    $type = gymExpenseNormalizeType($data['expense_type'] ?? 'one_time');
    $expenseDate = trim((string)($data['expense_date'] ?? date('Y-m-d')));
    $notes = trim((string)($data['notes'] ?? ''));
    $endDate = trim((string)($data['end_date'] ?? ''));
    $recurrenceDay = isset($data['recurrence_day']) ? (int)$data['recurrence_day'] : null;

    if ($title === '') {
        throw new Exception('Title is required');
    }
    if ($amount <= 0) {
        throw new Exception('Amount must be greater than 0');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate)) {
        throw new Exception('Invalid expense date');
    }

    if ($type === 'recurring') {
        if ($recurrenceDay === null || $recurrenceDay < 1) {
            $recurrenceDay = (int)date('j', strtotime($expenseDate));
        }
        $recurrenceDay = max(1, min(28, $recurrenceDay));
        if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            throw new Exception('Invalid end date');
        }
        if ($endDate === '') {
            $endDate = null;
        }
    } else {
        $recurrenceDay = null;
        $endDate = null;
    }

    $createdBy = $createdBy ? (int)$createdBy : null;
    $notesVal = $notes !== '' ? $notes : null;
    $recurrenceDaySql = $recurrenceDay === null ? null : (int)$recurrenceDay;
    $endDateSql = $endDate;
    $createdBySql = $createdBy;

    $sql = "INSERT INTO gym_expenses
            (title, amount, category, expense_type, expense_date, recurrence_day, end_date, notes, is_active, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . mysqli_error($link));
    }

    // Bind nullable ints/dates as strings so NULL is preserved
    $recurrenceDayStr = $recurrenceDaySql === null ? null : (string)$recurrenceDaySql;
    $createdByStr = $createdBySql === null ? null : (string)$createdBySql;

    mysqli_stmt_bind_param(
        $stmt,
        'sdsssssss',
        $title,
        $amount,
        $category,
        $type,
        $expenseDate,
        $recurrenceDayStr,
        $endDateSql,
        $notesVal,
        $createdByStr
    );

    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Insert failed: ' . $err);
    }

    $id = (int)mysqli_insert_id($link);
    mysqli_stmt_close($stmt);

    return $id;
}

/**
 * Update an expense. Returns true on success.
 */
function gymExpenseUpdate($link, $id, array $data) {
    ensureGymExpensesTable($link);
    $id = (int)$id;
    if ($id <= 0) {
        throw new Exception('Invalid expense id');
    }

    $existing = gymExpenseGetById($link, $id);
    if (!$existing) {
        throw new Exception('Expense not found');
    }

    $title = array_key_exists('title', $data) ? trim((string)$data['title']) : $existing['title'];
    $amount = array_key_exists('amount', $data) ? (float)$data['amount'] : (float)$existing['amount'];
    $category = array_key_exists('category', $data)
        ? gymExpenseNormalizeCategory($data['category'])
        : $existing['category'];
    $type = array_key_exists('expense_type', $data)
        ? gymExpenseNormalizeType($data['expense_type'])
        : $existing['expense_type'];
    $expenseDate = array_key_exists('expense_date', $data)
        ? trim((string)$data['expense_date'])
        : $existing['expense_date'];
    $notes = array_key_exists('notes', $data)
        ? trim((string)$data['notes'])
        : ($existing['notes'] ?? '');
    $endDate = array_key_exists('end_date', $data)
        ? trim((string)$data['end_date'])
        : ($existing['end_date'] ?? '');
    $recurrenceDay = array_key_exists('recurrence_day', $data)
        ? (int)$data['recurrence_day']
        : ($existing['recurrence_day'] ?? null);
    $isActive = array_key_exists('is_active', $data)
        ? ((int)(bool)$data['is_active'])
        : ((int)(bool)$existing['is_active']);

    if ($title === '') {
        throw new Exception('Title is required');
    }
    if ($amount <= 0) {
        throw new Exception('Amount must be greater than 0');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate)) {
        throw new Exception('Invalid expense date');
    }

    if ($type === 'recurring') {
        if ($recurrenceDay === null || $recurrenceDay < 1) {
            $recurrenceDay = (int)date('j', strtotime($expenseDate));
        }
        $recurrenceDay = max(1, min(28, $recurrenceDay));
        if ($endDate !== '' && $endDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            throw new Exception('Invalid end date');
        }
        if ($endDate === '') {
            $endDate = null;
        }
    } else {
        $recurrenceDay = null;
        $endDate = null;
    }

    $notesVal = $notes !== '' ? $notes : null;
    $recurrenceDayStr = $recurrenceDay === null ? null : (string)(int)$recurrenceDay;

    $sql = "UPDATE gym_expenses SET
                title = ?, amount = ?, category = ?, expense_type = ?,
                expense_date = ?, recurrence_day = ?, end_date = ?, notes = ?, is_active = ?
            WHERE id = ?";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . mysqli_error($link));
    }

    mysqli_stmt_bind_param(
        $stmt,
        'sdssssssii',
        $title,
        $amount,
        $category,
        $type,
        $expenseDate,
        $recurrenceDayStr,
        $endDate,
        $notesVal,
        $isActive,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Update failed: ' . $err);
    }
    mysqli_stmt_close($stmt);

    return true;
}

function gymExpenseGetById($link, $id) {
    ensureGymExpensesTable($link);
    $id = (int)$id;
    $stmt = mysqli_prepare($link, 'SELECT * FROM gym_expenses WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $row ? gymExpenseFormatRow($row) : null;
}

/**
 * Soft-delete (deactivate) an expense.
 */
function gymExpenseDelete($link, $id) {
    ensureGymExpensesTable($link);
    $id = (int)$id;
    if ($id <= 0) {
        throw new Exception('Invalid expense id');
    }

    $stmt = mysqli_prepare($link, 'UPDATE gym_expenses SET is_active = 0 WHERE id = ?');
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Delete failed: ' . $err);
    }
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected < 1) {
        throw new Exception('Expense not found');
    }

    return true;
}
