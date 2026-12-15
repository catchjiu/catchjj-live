<?php

require_once __DIR__ . '/translations.php';

/**
 * Build the HTML email for the daily brief.
 *
 * @param array<string, mixed> $data
 * @param array{summary: string, action_items: string[], motivation: string} $insights
 */
function buildEmailHTML(array $data, array $insights, string $lang = 'en'): string
{
    $t = dailyBriefStrings($lang);
    $dayNames = dailyBriefDayNames($lang);

    $todayDate = htmlspecialchars(dailyBriefFormatDate($data['meta']['today_date'] ?? date('Y-m-d'), $lang));
    $todayDay = htmlspecialchars($dayNames[$data['meta']['today_day'] ?? date('l')] ?? ($data['meta']['today_day'] ?? date('l')));
    $summary = nl2br(htmlspecialchars($insights['summary'] ?? ''));
    $motivation = htmlspecialchars($insights['motivation'] ?? '');

    $classesRows = '';
    foreach ($data['classes_today'] as $class) {
        $rowStyle = 'border-bottom:1px solid #eee;padding:10px 8px;';
        if (!empty($class['is_full'])) {
            $rowStyle .= 'background-color:#fff5f5;';
        } elseif (!empty($class['is_low'])) {
            $rowStyle .= 'background-color:#fffbeb;';
        }

        $statusBadge = '';
        if (!empty($class['is_full'])) {
            $statusBadge = '<span style="color:#e63946;font-size:11px;font-weight:bold;">' . htmlspecialchars($t['full']) . '</span>';
        } elseif (!empty($class['is_low'])) {
            $statusBadge = '<span style="color:#d97706;font-size:11px;font-weight:bold;">' . htmlspecialchars($t['low']) . '</span>';
        }

        $className = ($lang === 'zh' && !empty($class['name_zh'])) ? $class['name_zh'] : $class['name'];

        $classesRows .= '<tr>'
            . '<td style="' . $rowStyle . 'font-size:13px;">' . htmlspecialchars($class['time']) . '</td>'
            . '<td style="' . $rowStyle . 'font-size:13px;font-weight:600;">' . htmlspecialchars($className) . ' ' . $statusBadge . '</td>'
            . '<td style="' . $rowStyle . 'font-size:13px;">' . htmlspecialchars($class['instructor']) . '</td>'
            . '<td style="' . $rowStyle . 'font-size:13px;text-align:center;">' . (int) $class['booked'] . '/' . (int) $class['capacity'] . '</td>'
            . '</tr>';
    }

    if ($classesRows === '') {
        $classesRows = '<tr><td colspan="4" style="padding:12px 8px;color:#666;font-size:13px;">' . htmlspecialchars($t['no_classes_today']) . '</td></tr>';
    }

    $actionItemsHtml = '';
    foreach ($insights['action_items'] as $item) {
        $actionItemsHtml .= '<li style="margin-bottom:8px;font-size:14px;line-height:1.5;">' . htmlspecialchars($item) . '</li>';
    }
    if ($actionItemsHtml === '') {
        $actionItemsHtml = '<li style="font-size:14px;color:#666;">' . htmlspecialchars($t['no_action_items']) . '</li>';
    }

    $newSignupsHtml = '';
    foreach ($data['members']['new_signups'] as $member) {
        $label = htmlspecialchars($member['name']);
        if (!empty($member['type']) && $member['type'] === 'trial') {
            $label .= ' <span style="color:#e63946;font-size:11px;">(' . htmlspecialchars($t['trial']) . ')</span>';
        }
        $newSignupsHtml .= '<li style="margin-bottom:6px;font-size:13px;">' . $label . '</li>';
    }
    if ($newSignupsHtml === '') {
        $newSignupsHtml = '<li style="font-size:13px;color:#666;">' . htmlspecialchars($t['no_new_signups']) . '</li>';
    }

    $expiringHtml = '';
    foreach ($data['members']['expiring_soon'] as $member) {
        $expiringHtml .= '<li style="margin-bottom:6px;font-size:13px;">'
            . htmlspecialchars($member['name'])
            . ' — ' . htmlspecialchars($t['expires']) . ' '
            . htmlspecialchars(dailyBriefFormatDate($member['expiry_date'], $lang))
            . '</li>';
    }
    if ($expiringHtml === '') {
        $expiringHtml = '<li style="font-size:13px;color:#666;">' . htmlspecialchars($t['no_expiring']) . '</li>';
    }

    $churnHtml = '';
    foreach ($data['churn_risk'] ?? [] as $member) {
        $churnHtml .= '<li style="margin-bottom:6px;font-size:13px;">'
            . htmlspecialchars($member['name'])
            . ' — ' . (int) $member['days_since_attendance'] . ' ' . htmlspecialchars($t['days_since_attendance'])
            . ' (' . htmlspecialchars($t['avg_per_week']) . ': ' . number_format((float) $member['avg_classes_per_week'], 1) . ')'
            . '</li>';
    }
    if ($churnHtml === '') {
        $churnHtml = '<li style="font-size:13px;color:#666;">' . htmlspecialchars($t['no_churn_risk']) . '</li>';
    }

    $birthdaysHtml = '';
    foreach ($data['birthdays'] ?? [] as $member) {
        $ageTurning = '';
        if (!empty($member['dob']) && !empty($member['next_birthday'])) {
            $birthYear = (int) date('Y', strtotime($member['dob']));
            $nextYear = (int) date('Y', strtotime($member['next_birthday']));
            $age = $nextYear - $birthYear;
            if ($age > 0) {
                $ageTurning = ' — ' . $age . ' ' . htmlspecialchars($t['turns']);
            }
        }

        $birthdaysHtml .= '<li style="margin-bottom:6px;font-size:13px;">'
            . htmlspecialchars($member['name'])
            . ' — ' . htmlspecialchars(dailyBriefFormatDate($member['next_birthday'], $lang))
            . $ageTurning
            . '</li>';
    }
    if ($birthdaysHtml === '') {
        $birthdaysHtml = '<li style="font-size:13px;color:#666;">' . htmlspecialchars($t['no_birthdays']) . '</li>';
    }

    $lowCreditsHtml = '';
    foreach ($data['low_credit_passes'] ?? [] as $member) {
        $lowCreditsHtml .= '<li style="margin-bottom:6px;font-size:13px;">'
            . htmlspecialchars($member['name'])
            . ' — ' . (int) $member['credits_remaining'] . ' ' . htmlspecialchars($t['credits_remaining'])
            . ' (' . htmlspecialchars($member['membership_type']) . ')'
            . '</li>';
    }
    if ($lowCreditsHtml === '') {
        $lowCreditsHtml = '<li style="font-size:13px;color:#666;">' . htmlspecialchars($t['no_low_credit_passes']) . '</li>';
    }

    $reEngagementHtml = '';
    foreach ($data['re_engagement'] ?? [] as $member) {
        $reEngagementHtml .= '<li style="margin-bottom:6px;font-size:13px;">'
            . htmlspecialchars($member['name'])
            . ' — ' . (int) $member['days_since_booking'] . ' ' . htmlspecialchars($t['days_since_booking'])
            . ' (' . htmlspecialchars($t['last_booked']) . ' '
            . htmlspecialchars(dailyBriefFormatDate($member['last_booking'], $lang))
            . ')'
            . '</li>';
    }
    if ($reEngagementHtml === '') {
        $reEngagementHtml = '<li style="font-size:13px;color:#666;">' . htmlspecialchars($t['no_re_engagement']) . '</li>';
    }

    $revenueSection = '';
    if ($data['revenue']['yesterday'] !== null) {
        $revenueSection .= '<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['revenue_yesterday']) . '</td>'
            . '<td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">$'
            . number_format((float) $data['revenue']['yesterday'], 2)
            . '</td></tr>';
    }
    if ($data['revenue']['week'] !== null) {
        $revenueSection .= '<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['revenue_week']) . '</td>'
            . '<td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">$'
            . number_format((float) $data['revenue']['week'], 2)
            . '</td></tr>';
    }
    if ($data['revenue']['month'] !== null) {
        $revenueSection .= '<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['revenue_month']) . '</td>'
            . '<td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">$'
            . number_format((float) $data['revenue']['month'], 2)
            . '</td></tr>';
    }

    $overdueHtml = '';
    if (!empty($data['revenue']['recently_overdue'])) {
        $overdueHtml = '<p style="margin:12px 0 6px;font-size:12px;color:#e63946;font-weight:bold;">'
            . htmlspecialchars($t['recently_overdue']) . ' (' . count($data['revenue']['recently_overdue']) . ')</p><ul style="margin:0;padding-left:18px;">';
        foreach ($data['revenue']['recently_overdue'] as $item) {
            $overdueHtml .= '<li style="margin-bottom:4px;font-size:12px;">'
                . htmlspecialchars($item['name'])
                . ' — '
                . htmlspecialchars(dailyBriefFormatDate($item['end_date'], $lang))
                . '</li>';
        }
        $overdueHtml .= '</ul>';
    }

    $weekHtml = '';
    $weekHasClasses = false;
    foreach ($data['week']['days'] ?? [] as $day) {
        if (empty($day['classes'])) {
            continue;
        }
        $weekHasClasses = true;
        $weekHtml .= '<div style="margin-bottom:18px;">';
        $weekHtml .= '<p style="margin:0 0 8px;font-size:13px;font-weight:bold;color:#333;">'
            . htmlspecialchars(dailyBriefFormatWeekdayDate($day['day'], $day['date'], $lang))
            . '</p>';
        $weekHtml .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:4px;">';

        foreach ($day['classes'] as $class) {
            $rowStyle = 'border-bottom:1px solid #eee;padding:8px 6px;';
            if (!empty($class['is_full'])) {
                $rowStyle .= 'background-color:#fff5f5;';
            } elseif (!empty($class['is_low'])) {
                $rowStyle .= 'background-color:#fffbeb;';
            }

            $badge = '';
            if (!empty($class['is_full'])) {
                $badge = ' <span style="color:#e63946;font-size:11px;font-weight:bold;">' . htmlspecialchars($t['full']) . '</span>';
            } elseif (!empty($class['is_low'])) {
                $badge = ' <span style="color:#d97706;font-size:11px;font-weight:bold;">' . htmlspecialchars($t['low']) . '</span>';
            }

            $className = ($lang === 'zh' && !empty($class['name_zh'])) ? $class['name_zh'] : $class['name'];

            $weekHtml .= '<tr>'
                . '<td style="' . $rowStyle . 'font-size:12px;width:22%;">' . htmlspecialchars($class['time']) . '</td>'
                . '<td style="' . $rowStyle . 'font-size:12px;font-weight:600;">' . htmlspecialchars($className) . $badge . '</td>'
                . '<td style="' . $rowStyle . 'font-size:12px;width:18%;text-align:center;">' . (int) $class['booked'] . '/' . (int) $class['capacity'] . '</td>'
                . '</tr>';
        }

        $weekHtml .= '</table></div>';
    }

    if (!$weekHasClasses) {
        $weekHtml = '<p style="font-size:13px;color:#666;margin:0;">' . htmlspecialchars($t['no_week_classes']) . '</p>';
    }

    $weekRange = htmlspecialchars($t['week_range']) . ': '
        . htmlspecialchars(dailyBriefFormatDate($data['meta']['week_start'] ?? '', $lang))
        . ' – '
        . htmlspecialchars(dailyBriefFormatDate($data['meta']['week_end'] ?? '', $lang));

    return '<!DOCTYPE html>
<html lang="' . htmlspecialchars($t['html_lang']) . '">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . htmlspecialchars($t['title']) . '</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f8;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f4f8;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">

<tr>
<td style="background-color:#1a1a2e;padding:28px 24px;text-align:center;">
<h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:bold;">' . htmlspecialchars($t['title']) . '</h1>
<p style="margin:8px 0 0;color:#ccccdd;font-size:14px;">' . $todayDay . ', ' . $todayDate . '</p>
</td>
</tr>

<tr><td style="padding:24px;">
<h2 style="margin:0 0 10px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['good_morning']) . '</h2>
<p style="margin:0;font-size:14px;line-height:1.6;color:#333;">' . $summary . '</p>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['todays_classes']) . ' (' . (int) $data['classes_today_total'] . ')</h2>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
<tr style="background-color:#f8f8fa;">
<th align="left" style="padding:8px;font-size:11px;color:#666;text-transform:uppercase;">' . htmlspecialchars($t['time']) . '</th>
<th align="left" style="padding:8px;font-size:11px;color:#666;text-transform:uppercase;">' . htmlspecialchars($t['class']) . '</th>
<th align="left" style="padding:8px;font-size:11px;color:#666;text-transform:uppercase;">' . htmlspecialchars($t['instructor']) . '</th>
<th align="center" style="padding:8px;font-size:11px;color:#666;text-transform:uppercase;">' . htmlspecialchars($t['booked']) . '</th>
</tr>
' . $classesRows . '
</table>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['yesterday_numbers']) . '</h2>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0">
<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['new_bookings_yesterday']) . '</td><td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">' . (int) $data['bookings']['new_yesterday'] . '</td></tr>
<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['classes_booked_yesterday']) . '</td><td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">' . (int) $data['bookings']['classes_yesterday'] . '</td></tr>
<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['bookings_for_today']) . '</td><td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">' . (int) $data['bookings']['for_today'] . '</td></tr>
<tr><td style="padding:8px 0;font-size:13px;color:#555;">' . htmlspecialchars($t['cancellations']) . '</td><td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">' . (int) $data['bookings']['cancellations_yesterday'] . '</td></tr>
' . $revenueSection . '
</table>
' . $overdueHtml . '
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['members']) . '</h2>
<p style="margin:0 0 6px;font-size:13px;font-weight:bold;color:#333;">' . htmlspecialchars($t['active_members']) . ': ' . (int) $data['members']['active_count'] . '</p>
<p style="margin:12px 0 6px;font-size:12px;color:#555;font-weight:bold;">' . htmlspecialchars($t['new_signups']) . '</p>
<ul style="margin:0;padding-left:18px;">' . $newSignupsHtml . '</ul>
<p style="margin:12px 0 6px;font-size:12px;color:#555;font-weight:bold;">' . htmlspecialchars($t['expiring_7_days']) . '</p>
<ul style="margin:0;padding-left:18px;">' . $expiringHtml . '</ul>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['churn_risk']) . '</h2>
<ul style="margin:0;padding-left:18px;">' . $churnHtml . '</ul>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['birthdays']) . '</h2>
<ul style="margin:0;padding-left:18px;">' . $birthdaysHtml . '</ul>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['low_credit_passes']) . '</h2>
<ul style="margin:0;padding-left:18px;">' . $lowCreditsHtml . '</ul>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 12px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['re_engagement']) . '</h2>
<ul style="margin:0;padding-left:18px;">' . $reEngagementHtml . '</ul>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<div style="background-color:#fff5f5;border-left:4px solid #e63946;padding:16px 18px;border-radius:4px;">
<h2 style="margin:0 0 10px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['action_items']) . '</h2>
<ul style="margin:0;padding-left:18px;color:#333;">' . $actionItemsHtml . '</ul>
</div>
</td></tr>

<tr><td style="padding:0 24px 24px;">
<h2 style="margin:0 0 6px;font-size:16px;color:#e63946;">' . htmlspecialchars($t['this_week']) . '</h2>
<p style="margin:0 0 14px;font-size:12px;color:#666;">' . $weekRange . '</p>
' . $weekHtml . '
</td></tr>

<tr><td style="padding:0 24px 28px;text-align:center;">
<p style="margin:0;font-size:14px;font-style:italic;color:#555;line-height:1.6;">"' . $motivation . '"</p>
</td></tr>

<tr>
<td style="background-color:#f8f8fa;padding:16px 24px;text-align:center;border-top:1px solid #eee;">
<p style="margin:0;font-size:11px;color:#999;">' . htmlspecialchars($t['footer']) . '</p>
</td>
</tr>

</table>
</td></tr>
</table>
</body>
</html>';
}
