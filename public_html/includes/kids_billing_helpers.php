<?php

const KIDS_BILLING_SIBLING_DISCOUNT = 500;
const KIDS_BILLING_COMP_ADDON = 1000;

function kidsBillingCatalog(): array {
    return [
        [
            'plan_name' => 'Unlimited Classes',
            'plan_name_zh' => '不限堂數',
            'duration_days' => 30,
            'price' => 3500.00,
            'description' => 'Unlimited classes',
            'description_zh' => '堂數不限',
        ],
        [
            'plan_name' => 'Unlimited Classes',
            'plan_name_zh' => '不限堂數',
            'duration_days' => 90,
            'price' => 9500.00,
            'description' => 'Unlimited classes for 3 months',
            'description_zh' => '不限堂數，3 個月',
        ],
        [
            'plan_name' => '3 Classes Per Week',
            'plan_name_zh' => '每週 3 堂',
            'duration_days' => 30,
            'price' => 3000.00,
            'description' => '3 classes per week only',
            'description_zh' => '每週僅限 3 堂課',
        ],
        [
            'plan_name' => '3 Classes Per Week',
            'plan_name_zh' => '每週 3 堂',
            'duration_days' => 90,
            'price' => 8500.00,
            'description' => '3 classes per week only, for 3 months',
            'description_zh' => '每週僅限 3 堂課，3 個月',
        ],
        [
            'plan_name' => 'Unlimited Classes + Competition Team',
            'plan_name_zh' => '不限堂數＋比賽隊',
            'duration_days' => 30,
            'price' => 4500.00,
            'description' => 'Unlimited classes plus NT$1000 competition team add-on',
            'description_zh' => '不限堂數，另加比賽隊 NT$1000',
        ],
        [
            'plan_name' => 'Unlimited Classes + Competition Team',
            'plan_name_zh' => '不限堂數＋比賽隊',
            'duration_days' => 90,
            'price' => 12500.00,
            'description' => 'Unlimited classes for 3 months plus NT$1000 x 3 competition team add-on',
            'description_zh' => '不限堂數 3 個月，另加比賽隊 NT$1000 × 3',
        ],
        [
            'plan_name' => '3 Classes Per Week + Competition Team',
            'plan_name_zh' => '每週 3 堂＋比賽隊',
            'duration_days' => 30,
            'price' => 4000.00,
            'description' => '3 classes per week only, plus NT$1000 competition team add-on',
            'description_zh' => '每週僅限 3 堂，另加比賽隊 NT$1000',
        ],
        [
            'plan_name' => '3 Classes Per Week + Competition Team',
            'plan_name_zh' => '每週 3 堂＋比賽隊',
            'duration_days' => 90,
            'price' => 11500.00,
            'description' => '3 classes per week only for 3 months, plus NT$1000 x 3 competition team add-on',
            'description_zh' => '每週僅限 3 堂，3 個月，另加比賽隊 NT$1000 × 3',
        ],
        [
            'plan_name' => 'Competition Team',
            'plan_name_zh' => '比賽隊加購',
            'duration_days' => 30,
            'price' => 1000.00,
            'description' => 'Add-on only: NT$1000 on top of a kids plan',
            'description_zh' => '加購：在兒童方案上加 NT$1000',
        ],
        [
            'plan_name' => 'Competition Team',
            'plan_name_zh' => '比賽隊加購',
            'duration_days' => 90,
            'price' => 3000.00,
            'description' => 'Add-on only: NT$1000 x 3 months',
            'description_zh' => '加購：NT$1000 × 3 個月',
        ],
    ];
}

function kidsBillingMembershipIncludesComp($membershipType): bool {
    return stripos((string) $membershipType, 'Competition Team') !== false;
}

function kidsBillingMemberHasCompAccess($link, $userId, $membershipType = null): bool {
    if (kidsBillingMembershipIncludesComp($membershipType)) {
        return true;
    }
    if (!function_exists('ensureUserCompTeamColumn')) {
        $helpers = __DIR__ . '/user_account_helpers.php';
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }
    if (!function_exists('ensureUserCompTeamColumn') || !function_exists('userAccountColumnExists')) {
        return false;
    }
    ensureUserCompTeamColumn($link);
    if (!userAccountColumnExists($link, 'comp_team')) {
        return false;
    }
    $stmt = mysqli_prepare($link, 'SELECT comp_team FROM users WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $id = (int) $userId;
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row && (int) $row['comp_team'] === 1;
}

function kidsBillingDiscountPlanNames(): array {
    return [
        'Unlimited Classes',
        '3 Classes Per Week',
        'Unlimited Classes + Competition Team',
        '3 Classes Per Week + Competition Team',
    ];
}

function kidsBillingPlanNote($planName, $durationDays = 30): string {
    if ($planName === 'Competition Team') {
        return (int) $durationDays === 90
            ? 'Add-on NT$1000 x 3 months'
            : 'Add-on +NT$1000, not a full plan';
    }
    $notes = [
        'Unlimited Classes' => 'Unlimited classes',
        '3 Classes Per Week' => '3 classes per week only',
        'Unlimited Classes + Competition Team' => 'Unlimited + competition team add-on',
        '3 Classes Per Week + Competition Team' => '3 classes per week only + competition team add-on',
    ];
    $note = $notes[$planName] ?? '';
    if ($note !== '' && (int) $durationDays === 90) {
        $note .= ', 3 months';
    }
    return $note;
}

function kidsBillingNormalizePhone($phone): string {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === null || $digits === '') {
        return '';
    }
    if (strpos($digits, '886') === 0) {
        $digits = substr($digits, 3);
    }
    $digits = ltrim($digits, '0');
    return strlen($digits) >= 8 ? $digits : '';
}

/**
 * A child counts as a sibling when another child or "both" member
 * shares their parent link or the same phone number.
 */
function kidsBillingSiblingUserIds($link): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = [];
    $result = mysqli_query(
        $link,
        "SELECT id, parent_id, phone_number
         FROM users
         WHERE member_type IN ('child', 'both')"
    );
    if (!$result) {
        return $cache;
    }

    $byParent = [];
    $byPhone = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $id = (int) $row['id'];
        $parentId = (int) ($row['parent_id'] ?? 0);
        if ($parentId > 0) {
            $byParent[$parentId][] = $id;
        }
        $phone = kidsBillingNormalizePhone($row['phone_number'] ?? '');
        if ($phone !== '') {
            $byPhone[$phone][] = $id;
        }
    }

    $ids = [];
    foreach ([$byParent, $byPhone] as $groups) {
        foreach ($groups as $group) {
            if (count($group) < 2) {
                continue;
            }
            foreach ($group as $id) {
                $ids[$id] = true;
            }
        }
    }

    $cache = $ids;
    return $cache;
}

function kidsBillingIsSibling($link, $userId): bool {
    $ids = kidsBillingSiblingUserIds($link);
    return !empty($ids[(int) $userId]);
}

function kidsBillingPlanPayableAmount($planName, $listPrice, $isSibling): float {
    $price = (float) $listPrice;
    if ($isSibling && in_array((string) $planName, kidsBillingDiscountPlanNames(), true)) {
        return max(0, $price - KIDS_BILLING_SIBLING_DISCOUNT);
    }
    return $price;
}

function ensureKidsBillingPlans($link): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $check = mysqli_prepare(
        $link,
        "SELECT id FROM membership_plans WHERE plan_name = ? AND category = 'Child' AND duration_days = ? LIMIT 1"
    );
    $insert = mysqli_prepare(
        $link,
        "INSERT INTO membership_plans (plan_name, plan_name_zh, category, duration_days, price, class_pass, description, description_zh)
         VALUES (?, ?, 'Child', ?, ?, 0, ?, ?)"
    );
    $update = mysqli_prepare(
        $link,
        "UPDATE membership_plans
         SET plan_name_zh = ?, price = ?, description = ?, description_zh = ?
         WHERE plan_name = ? AND category = 'Child' AND duration_days = ?"
    );
    if (!$check || !$insert || !$update) {
        return;
    }

    foreach (kidsBillingCatalog() as $plan) {
        $name = $plan['plan_name'];
        $nameZh = $plan['plan_name_zh'];
        $duration = (int) $plan['duration_days'];
        $price = (float) $plan['price'];
        $desc = $plan['description'];
        $descZh = $plan['description_zh'];

        mysqli_stmt_bind_param($check, 'si', $name, $duration);
        mysqli_stmt_execute($check);
        $existing = mysqli_stmt_get_result($check);
        if ($existing && mysqli_fetch_assoc($existing)) {
            mysqli_stmt_bind_param($update, 'sdsssi', $nameZh, $price, $desc, $descZh, $name, $duration);
            mysqli_stmt_execute($update);
            continue;
        }

        mysqli_stmt_bind_param($insert, 'ssidss', $name, $nameZh, $duration, $price, $desc, $descZh);
        mysqli_stmt_execute($insert);
    }

    mysqli_stmt_close($check);
    mysqli_stmt_close($insert);
    mysqli_stmt_close($update);
}
