<?php
/**
 * Helpers for member dashboard membership status display.
 */

if (!function_exists('membership_type_is_class_pass')) {
    /**
     * Punch cards such as "10 Class Pass". Monthly plans whose names contain
     * "Class" (Unlimited Classes, 3 Classes Per Week) are not punch cards.
     */
    function membership_type_is_class_pass($membershipType): bool
    {
        $name = trim((string) $membershipType);
        if ($name === '') {
            return false;
        }
        if (preg_match('/unlimited|per week|training pass|competition team/i', $name)) {
            return false;
        }
        return (bool) preg_match('/\d+\s*Class\s*Pass/i', $name);
    }
}

if (!function_exists('build_membership_status_data')) {
    /**
     * @param array<string, mixed> $member_details
     * @return array<string, mixed>
     */
    function build_membership_status_data(array $member_details): array
    {
        $membership_type = trim((string) ($member_details['membership_type'] ?? ''));
        $end_date = $member_details['end_date'] ?? null;
        $start_date = $member_details['start_date'] ?? null;
        $class_credits = array_key_exists('class_credits', $member_details) && $member_details['class_credits'] !== null
            ? (int) $member_details['class_credits']
            : null;

        $is_class_pass = membership_type_is_class_pass($membership_type);

        $total_credits = null;
        if ($is_class_pass) {
            if (preg_match('/(\d+)\s*Class/i', $membership_type, $matches)) {
                $total_credits = (int) $matches[1];
            } elseif ($class_credits !== null) {
                $total_credits = max($class_credits, 0);
            }
        }

        $days_left = null;
        $days_total = null;
        $time_pct_remaining = 0.0;
        $status = 'none';

        if (!empty($end_date)) {
            $end_ts = strtotime((string) $end_date);
            $days_left = (int) floor(($end_ts - time()) / 86400);

            if (!empty($start_date)) {
                $start_ts = strtotime((string) $start_date);
                $days_total = max(1, (int) round(($end_ts - $start_ts) / 86400));
            } else {
                $days_total = 30;
            }

            if ($days_left < 0) {
                $status = 'expired';
            } elseif ($is_class_pass && $class_credits !== null && $class_credits <= 0) {
                $status = 'expiring';
            } elseif ($days_left <= 7) {
                $status = 'expiring';
            } else {
                $status = 'active';
            }

            $time_pct_remaining = $days_left < 0
                ? 0.0
                : min(100.0, max(0.0, ($days_left / $days_total) * 100));
        }

        $credits_used = null;
        $credits_pct_remaining = null;
        if ($is_class_pass && $total_credits !== null && $total_credits > 0 && $class_credits !== null) {
            $credits_used = max(0, $total_credits - $class_credits);
            $credits_pct_remaining = min(100.0, max(0.0, ($class_credits / $total_credits) * 100));
        }

        return [
            'membership_type' => $membership_type,
            'end_date' => $end_date,
            'start_date' => $start_date,
            'days_left' => $days_left,
            'days_total' => $days_total,
            'time_pct_remaining' => $time_pct_remaining,
            'status' => $status,
            'is_class_pass' => $is_class_pass,
            'class_credits' => $class_credits,
            'total_credits' => $total_credits,
            'credits_used' => $credits_used,
            'credits_pct_remaining' => $credits_pct_remaining,
            'has_membership' => $membership_type !== '' && !empty($end_date),
        ];
    }
}

if (!function_exists('membership_status_bar_tone')) {
    /**
     * @param array<string, mixed> $status
     * @return array<string, string>
     */
    function membership_status_bar_tone(array $status): array
    {
        $key = $status['status'] ?? 'none';

        $tones = [
            'active' => [
                'badge' => 'bg-green-500/15 text-green-400 border-green-500/30',
                'bar' => 'from-emerald-500 to-green-400',
                'label' => 'Active',
                'label_zh' => '有效',
                'label_ja' => '有効',
            ],
            'expiring' => [
                'badge' => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                'bar' => 'from-amber-500 to-yellow-400',
                'label' => 'Expiring Soon',
                'label_zh' => '即將到期',
                'label_ja' => 'まもなく期限切れ',
            ],
            'expired' => [
                'badge' => 'bg-red-500/15 text-red-400 border-red-500/30',
                'bar' => 'from-red-600 to-red-400',
                'label' => 'Expired',
                'label_zh' => '已過期',
                'label_ja' => '期限切れ',
            ],
            'none' => [
                'badge' => 'bg-slate-700/40 text-slate-500 border-slate-600/30',
                'bar' => 'from-slate-600 to-slate-500',
                'label' => 'No Membership',
                'label_zh' => '無會員資格',
                'label_ja' => '会員資格なし',
            ],
        ];

        return $tones[$key] ?? $tones['none'];
    }
}
