<?php

/**
 * UI strings for daily brief emails.
 *
 * @return array<string, string>
 */
function dailyBriefStrings(string $lang = 'en'): array
{
    $strings = [
        'en' => [
            'html_lang' => 'en',
            'title' => 'Catch Jiu Jitsu Daily Brief',
            'subject' => 'Catch Jiu Jitsu Daily Brief',
            'good_morning' => 'Good Morning',
            'todays_classes' => "Today's Classes",
            'time' => 'Time',
            'class' => 'Class',
            'instructor' => 'Instructor',
            'booked' => 'Booked',
            'no_classes_today' => 'No classes scheduled for today.',
            'yesterday_numbers' => "Yesterday's Numbers",
            'new_bookings_yesterday' => 'New bookings (yesterday)',
            'classes_booked_yesterday' => 'Classes booked (yesterday)',
            'bookings_for_today' => 'Bookings for today',
            'cancellations' => 'Cancellations',
            'revenue_yesterday' => 'Revenue (yesterday)',
            'revenue_week' => 'Revenue (this week)',
            'revenue_month' => 'Revenue (this month)',
            'recently_overdue' => 'Recently overdue (last 2 weeks)',
            'members' => 'Members',
            'active_members' => 'Active members',
            'new_signups' => 'New sign-ups (24h)',
            'no_new_signups' => 'No new sign-ups in the last 24 hours.',
            'expiring_7_days' => 'Expiring in 7 days',
            'no_expiring' => 'No memberships expiring in the next 7 days.',
            'expires' => 'expires',
            'trial' => 'Trial',
            'action_items' => 'Action Items',
            'no_action_items' => 'No urgent action items today — keep up the great work!',
            'this_week' => 'This Week\'s Class Sign-ups',
            'week_range' => 'Week of',
            'no_week_classes' => 'No classes scheduled this week.',
            'full' => 'FULL',
            'low' => 'LOW',
            'no_notable_week' => 'All classes this week look healthy.',
            'churn_risk' => 'Churn Risk Analysis',
            'no_churn_risk' => 'No at-risk members flagged today.',
            'days_since_attendance' => 'days since last class',
            'avg_per_week' => 'avg/week (prior 90 days)',
            'birthdays' => 'Birthdays (next 7 days)',
            'no_birthdays' => 'No member birthdays in the next 7 days.',
            'turns' => 'turns',
            'low_credit_passes' => 'Low Credit Pass Holders',
            'no_low_credit_passes' => 'No class pass holders with 2 or fewer credits.',
            'credits_remaining' => 'credits left',
            're_engagement' => 'Re-engagement',
            'no_re_engagement' => 'No active members without a booking in 2+ weeks.',
            'days_since_booking' => 'days since last booking',
            'last_booked' => 'last booked',
            'footer' => 'Catch Jiu Jitsu | catchjj.com',
        ],
        'zh' => [
            'html_lang' => 'zh-Hant',
            'title' => 'Catch 柔術 每日簡報',
            'subject' => 'Catch 柔術 每日簡報',
            'good_morning' => '早安',
            'todays_classes' => '今日課程',
            'time' => '時間',
            'class' => '課程',
            'instructor' => '教練',
            'booked' => '預約',
            'no_classes_today' => '今日沒有排定課程。',
            'yesterday_numbers' => '昨日數據',
            'new_bookings_yesterday' => '昨日新增預約',
            'classes_booked_yesterday' => '昨日課程預約數',
            'bookings_for_today' => '今日課程預約數',
            'cancellations' => '取消預約',
            'revenue_yesterday' => '昨日收入',
            'revenue_week' => '本週收入',
            'revenue_month' => '本月收入',
            'recently_overdue' => '近兩週新逾期會員',
            'members' => '會員',
            'active_members' => '有效會員',
            'new_signups' => '近 24 小時新註冊',
            'no_new_signups' => '近 24 小時沒有新註冊。',
            'expiring_7_days' => '7 天內到期',
            'no_expiring' => '7 天內沒有會員到期。',
            'expires' => '到期',
            'trial' => '試訓',
            'action_items' => '待辦事項',
            'no_action_items' => '今天沒有緊急事項 — 繼續保持！',
            'this_week' => '本週課程預約概況',
            'week_range' => '本週',
            'no_week_classes' => '本週沒有排定課程。',
            'full' => '已滿',
            'low' => '偏低',
            'no_notable_week' => '本週課程預約狀況良好。',
            'churn_risk' => '流失風險分析',
            'no_churn_risk' => '今日沒有標記高流失風險會員。',
            'days_since_attendance' => '天未出席',
            'avg_per_week' => '平均/週（前 90 天）',
            'birthdays' => '生日（未來 7 天）',
            'no_birthdays' => '未來 7 天沒有會員生日。',
            'turns' => '歲',
            'low_credit_passes' => '低點數堂票會員',
            'no_low_credit_passes' => '沒有剩餘 2 點或以下的堂票會員。',
            'credits_remaining' => '點剩餘',
            're_engagement' => '重新激活',
            'no_re_engagement' => '沒有超過 2 週未預約的有效會員。',
            'days_since_booking' => '天未預約',
            'last_booked' => '上次預約',
            'footer' => 'Catch 柔術 | catchjj.com',
        ],
    ];

    return $strings[$lang] ?? $strings['en'];
}

/**
 * @return array<string, string>
 */
function dailyBriefDayNames(string $lang = 'en'): array
{
    if ($lang === 'zh') {
        return [
            'Monday' => '星期一',
            'Tuesday' => '星期二',
            'Wednesday' => '星期三',
            'Thursday' => '星期四',
            'Friday' => '星期五',
            'Saturday' => '星期六',
            'Sunday' => '星期日',
        ];
    }

    return [
        'Monday' => 'Monday',
        'Tuesday' => 'Tuesday',
        'Wednesday' => 'Wednesday',
        'Thursday' => 'Thursday',
        'Friday' => 'Friday',
        'Saturday' => 'Saturday',
        'Sunday' => 'Sunday',
    ];
}

function dailyBriefFormatDate(string $date, string $lang = 'en'): string
{
    $timestamp = strtotime($date);
    if ($lang === 'zh') {
        return date('Y年n月j日', $timestamp);
    }

    return date('M j, Y', $timestamp);
}

function dailyBriefFormatWeekdayDate(string $dayName, string $date, string $lang = 'en'): string
{
    $dayNames = dailyBriefDayNames($lang);
    $label = $dayNames[$dayName] ?? $dayName;

    if ($lang === 'zh') {
        return $label . '（' . dailyBriefFormatDate($date, $lang) . '）';
    }

    return $label . ', ' . dailyBriefFormatDate($date, $lang);
}
