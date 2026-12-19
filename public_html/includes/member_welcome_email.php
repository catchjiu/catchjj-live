<?php
declare(strict_types=1);

/**
 * "New sign-up email" (welcome email) for regular members.
 * Sent manually by staff from the Coach Portal (long-press on a member row).
 * Single language (en | zh), same branded table-based design as the trial follow-up.
 * Reuses the trial follow-up helpers for the weekly classes list (active classes,
 * including classes hidden from the public schedule; excludes inactive, invite-only
 * and competition classes).
 */

require_once __DIR__ . '/trial_emails.php';

function member_welcome_column_exists(mysqli $link): bool
{
    return trial_column_exists($link, 'users', 'welcome_email_sent_at');
}

function member_welcome_load_user(mysqli $link, int $userId): ?array
{
    $sentCol = member_welcome_column_exists($link) ? 'u.welcome_email_sent_at' : 'NULL AS welcome_email_sent_at';
    $sql = "SELECT u.id, u.first_name, u.last_name, u.chinese_name, u.nickname, u.email,
                   u.member_type, u.role, u.dob, u.default_language, {$sentCol}
            FROM users u WHERE u.id = ? LIMIT 1";
    $st = mysqli_prepare($link, $sql);
    if (!$st) {
        return null;
    }
    mysqli_stmt_bind_param($st, 'i', $userId);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    return $row ?: null;
}

/**
 * Member sign-up does not store the sign-up page language (users.default_language
 * defaults to 'zh' for everyone), so: CJK characters in the name -> zh,
 * otherwise default_language 'en' -> en, otherwise en. Staff can override with
 * the EN / 中文 toggle before sending.
 */
function member_welcome_language(array $u): string
{
    $name = (string) ($u['first_name'] ?? '') . (string) ($u['last_name'] ?? '')
        . (string) ($u['chinese_name'] ?? '') . (string) ($u['nickname'] ?? '');
    if (preg_match('/\p{Han}/u', $name)) {
        return 'zh';
    }
    return 'en';
}

function member_welcome_age(array $u): ?int
{
    $dob = (string) ($u['dob'] ?? '');
    if ($dob === '' || strncmp($dob, '0000', 4) === 0) {
        return null;
    }
    try {
        $d = new DateTimeImmutable(substr($dob, 0, 10), new DateTimeZone('Asia/Taipei'));
        $age = (int) $d->diff(new DateTimeImmutable('now', new DateTimeZone('Asia/Taipei')))->y;
        return ($age > 0 && $age < 110) ? $age : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * @return array{category:string,kids_groups:list<string>}
 */
function member_welcome_category(array $u): array
{
    $type = strtolower(trim((string) ($u['member_type'] ?? '')));
    $age = member_welcome_age($u);
    $kids = $type === 'child' || (!in_array($type, ['adult', 'girls'], true) && $age !== null && $age < 16);
    if (!$kids) {
        return ['category' => 'adult', 'kids_groups' => []];
    }
    if ($age === null) {
        return ['category' => 'kids', 'kids_groups' => ['youth', 'junior']];
    }
    return ['category' => 'kids', 'kids_groups' => [$age <= 8 ? 'youth' : 'junior']];
}

function member_welcome_display_name(array $u, string $lang): string
{
    $first = trim((string) ($u['first_name'] ?? ''));
    $last = trim((string) ($u['last_name'] ?? ''));
    $han = static fn(string $x): bool => $x !== '' && preg_match('/\p{Han}/u', $x) === 1;
    $name = ($han($first) && $han($last)) ? $last . $first : trim($first . ' ' . $last);
    if ($name === '') {
        $name = trim((string) ($u['chinese_name'] ?? ''));
    }
    return $name;
}

/**
 * @return array{subject:string,html:string,alt:string,to_name:string,lang:string,category:string}
 */
function member_build_welcome_email(mysqli $link, array $u, ?string $langOverride = null): array
{
    $lang = in_array($langOverride, ['en', 'zh'], true) ? $langOverride : member_welcome_language($u);
    $zh = $lang === 'zh';
    $base = 'https://catchjj.com';
    $name = member_welcome_display_name($u, $lang);
    $login = $base . '/login.php';
    $schedule = $base . ($zh ? '/index-zh' : '/') . '#weekly-schedule';
    $line = trial_line_url();
    $review = trial_google_review_url();
    $cat = member_welcome_category($u);
    $category = $cat['category'];
    $classes = trial_followup_classes($link, $category, $cat['kids_groups'], $lang);
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $address = trial_gym_address();

    if ($zh) {
        $subject = '歡迎加入 Catch 柔術！';
        $t = [
            'header' => '歡迎加入 Catch 柔術！',
            'hello' => $name !== '' ? $name . ' 您好，' : '您好，',
            'thanks' => '歡迎加入 Catch 柔術，很高興您成為我們的一份子！期待很快在墊上見到您。',
            'login_h' => '登入會員專區',
            'login_p' => '登入會員專區即可預約課程、查看課表與您的會員資料。請使用註冊時的電子郵件登入。',
            'login_btn' => '登入並預約課程',
            'sched_h' => $category === 'kids' ? '適合孩子的課程' : '成人課程',
            'sched_p' => $category === 'kids' ? '以下是適合孩子的每週課程：' : '以下是成人每週課程：',
            'col_day' => '星期',
            'col_time' => '時間',
            'col_class' => '課程',
            'sched_btn' => '查看完整課表',
            'tips_h' => '上課小提醒',
            'tips' => [
                '請提早約 10 分鐘抵達。',
                '請自備水壺。',
                '請穿著道服（Gi）；無道服（No-Gi）課程請穿著貼身運動服，例如緊身衣或短褲。第一次上課沒有道服也沒關係，請先詢問教練。',
                '地址：' . $address,
            ],
            'review_h' => '喜歡在 Catch 柔術訓練嗎？',
            'review_p' => '如果您願意在 Google 留下評價，對我們幫助很大，也能讓更多人認識 Catch 柔術。',
            'review_btn' => '★ 在 Google 留下評價',
            'line_h' => '有任何問題嗎？',
            'line_p' => '有任何問題，歡迎用 LINE 聯絡我們（@catchjiujitsu），我們會盡快回覆。',
            'line_btn' => 'LINE 聯絡我們',
            'sign' => 'Catch 柔術 全體教練',
        ];
    } else {
        $subject = 'Welcome to Catch Jiu Jitsu!';
        $t = [
            'header' => 'Welcome to Catch Jiu Jitsu!',
            'hello' => $name !== '' ? 'Hi ' . $name . ',' : 'Hi,',
            'thanks' => 'Welcome to Catch Jiu Jitsu, and thank you for joining us! We are glad to have you as part of the team and look forward to seeing you on the mats.',
            'login_h' => 'Your member portal',
            'login_p' => 'Log in to the member portal to book classes, check the schedule and see your membership details. Use the email address you signed up with.',
            'login_btn' => 'Log in & Book Classes',
            'sched_h' => $category === 'kids' ? 'Classes for your child' : 'Adult classes',
            'sched_p' => $category === 'kids' ? 'Here are the weekly classes available for kids:' : 'Here are the weekly adult classes:',
            'col_day' => 'Day',
            'col_time' => 'Time',
            'col_class' => 'Class',
            'sched_btn' => 'View Full Schedule',
            'tips_h' => 'Quick tips for class',
            'tips' => [
                'Arrive about 10 minutes early.',
                'Bring a water bottle.',
                'Wear a gi, or fitted athletic clothing (rash guard, shorts) for no-gi classes. No gi yet? No problem, just ask a coach at your first class.',
                'Address: ' . $address,
            ],
            'review_h' => 'Enjoying Catch Jiu Jitsu?',
            'review_p' => 'If you have a minute, a Google review helps us a lot and helps more people find our gym.',
            'review_btn' => '★ Leave a Google Review',
            'line_h' => 'Questions?',
            'line_p' => 'If you have any questions, message us on LINE (@catchjiujitsu) and we will get back to you quickly.',
            'line_btn' => 'Chat on LINE',
            'sign' => 'The Catch Jiu Jitsu coaches',
        ];
    }

    $font = 'font-family:Arial,Helvetica,sans-serif;';
    $groupLabels = $zh
        ? ['youth' => '幼兒 5–8 歲', 'junior' => '青少年 9–15 歲', 'kids' => '兒童全齡', 'adult' => '']
        : ['youth' => 'Youth 5–8', 'junior' => 'Junior 9–15', 'kids' => 'All kids', 'adult' => ''];
    $showGroup = $category === 'kids' && count(array_unique(array_column($classes, 'group'))) > 1;
    $th = $font . 'padding:8px 10px;font-size:12px;font-weight:bold;letter-spacing:.06em;text-transform:uppercase;color:#ffffff;text-align:left;';
    $classTable = '';
    if ($classes !== []) {
        $classTable = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border:1px solid #ececf0;border-radius:8px;border-collapse:separate;overflow:hidden;">'
            . '<tr><th bgcolor="#18181b" style="' . $th . '">' . $e($t['col_day']) . '</th>'
            . '<th bgcolor="#18181b" style="' . $th . 'white-space:nowrap;">' . $e($t['col_time']) . '</th>'
            . '<th bgcolor="#18181b" style="' . $th . '">' . $e($t['col_class']) . '</th></tr>';
        foreach ($classes as $i => $c) {
            $bg = $i % 2 === 0 ? '#fafafa' : '#ffffff';
            $td = $font . 'padding:9px 10px;font-size:14px;color:#27272a;border-bottom:1px solid #ececf0;vertical-align:top;';
            $g = $showGroup && !empty($groupLabels[$c['group']])
                ? '<br><span style="font-size:12px;color:#71717a;">' . $e($groupLabels[$c['group']]) . '</span>'
                : '';
            $classTable .= '<tr>'
                . '<td bgcolor="' . $bg . '" style="' . $td . 'white-space:nowrap;">' . $e($c['day']) . '</td>'
                . '<td bgcolor="' . $bg . '" style="' . $td . 'white-space:nowrap;">' . $e($c['time']) . '</td>'
                . '<td bgcolor="' . $bg . '" style="' . $td . '">' . $e($c['name']) . $g . '</td>'
                . '</tr>';
        }
        $classTable .= '</table><div style="height:14px;line-height:14px;">&nbsp;</div>';
    }

    $tipsHtml = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">';
    foreach ($t['tips'] as $tip) {
        $tipsHtml .= '<tr><td valign="top" style="' . $font . 'padding:0 8px 8px 0;font-size:15px;line-height:1.6;color:#7c3aed;">&#8226;</td>'
            . '<td valign="top" style="' . $font . 'padding:0 0 8px;font-size:15px;line-height:1.6;color:#3f3f46;">' . $e($tip) . '</td></tr>';
    }
    $tipsHtml .= '</table>';

    $h2 = 'margin:0 0 8px;' . $font . 'font-size:18px;line-height:1.3;color:#18181b;';
    $p = 'margin:0 0 14px;' . $font . 'font-size:15px;line-height:1.6;color:#3f3f46;';

    $html = '<!DOCTYPE html><html lang="' . ($zh ? 'zh-Hant' : 'en') . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">'
        . '<title>' . $e($subject) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f1f1f4;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" bgcolor="#f1f1f4"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="600" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">'
        . '<tr><td bgcolor="#111114" align="center" style="padding:28px 24px 24px;border-bottom:4px solid #7c3aed;">'
        . '<p style="margin:0;' . $font . 'font-size:12px;letter-spacing:.28em;text-transform:uppercase;color:#c4b5fd;">Catch Jiu Jitsu</p>'
        . '<h1 style="margin:10px 0 0;' . $font . 'font-size:24px;line-height:1.3;color:#ffffff;">' . $e($t['header']) . '</h1>'
        . '</td></tr>'
        . '<tr><td style="padding:28px 28px 8px;">'
        . '<p style="' . $p . 'color:#18181b;">' . $e($t['hello']) . '</p>'
        . '<p style="' . $p . '">' . $e($t['thanks']) . '</p>'
        . '</td></tr>'
        . '<tr><td style="padding:8px 28px 8px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr><td bgcolor="#f7f5ff" style="padding:20px;border-radius:10px;border:1px solid #e9e3ff;">'
        . '<h2 style="' . $h2 . '">' . $e($t['login_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['login_p']) . '</p>'
        . trial_followup_button($login, $t['login_btn'], '#7c3aed')
        . '</td></tr></table></td></tr>'
        . '<tr><td style="padding:24px 28px 8px;">'
        . '<h2 style="' . $h2 . '">' . $e($t['sched_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['sched_p']) . '</p>'
        . $classTable
        . trial_followup_button($schedule, $t['sched_btn'], '#18181b')
        . '</td></tr>'
        . '<tr><td style="padding:16px 28px 8px;">'
        . '<h2 style="' . $h2 . '">' . $e($t['tips_h']) . '</h2>'
        . $tipsHtml
        . '</td></tr>'
        . '<tr><td style="padding:12px 28px 8px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr><td bgcolor="#f7f5ff" style="padding:20px;border-radius:10px;border:1px solid #e9e3ff;">'
        . '<h2 style="' . $h2 . '">' . $e($t['review_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['review_p']) . '</p>'
        . trial_followup_button($review, $t['review_btn'], '#7c3aed')
        . '</td></tr></table></td></tr>'
        . '<tr><td style="padding:16px 28px 8px;">'
        . '<h2 style="' . $h2 . '">' . $e($t['line_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['line_p']) . '</p>'
        . trial_followup_button($line, $t['line_btn'], '#06c755')
        . '</td></tr>'
        . '<tr><td style="padding:12px 28px 28px;">'
        . '<p style="margin:0;' . $font . 'font-size:15px;color:#18181b;">' . $e($t['sign']) . '</p>'
        . '</td></tr>'
        . '<tr><td bgcolor="#111114" align="center" style="padding:18px 24px;">'
        . '<p style="margin:0;' . $font . 'font-size:12px;line-height:1.6;color:#a1a1aa;">Catch Jiu Jitsu · ' . $e($address) . '<br>'
        . '<a href="' . $e($base) . '" style="color:#c4b5fd;text-decoration:none;">catchjj.com</a> · LINE @catchjiujitsu</p>'
        . '</td></tr>'
        . '</table></td></tr></table></body></html>';

    $alt = [$t['hello'], '', $t['thanks'], '', $t['login_h'], $t['login_p'], $t['login_btn'] . ': ' . $login, '', $t['sched_h']];
    foreach ($classes as $c) {
        $g = $showGroup && !empty($groupLabels[$c['group']]) ? ' (' . $groupLabels[$c['group']] . ')' : '';
        $alt[] = '- ' . $c['day'] . ' ' . $c['time'] . '  ' . $c['name'] . $g;
    }
    $alt[] = $t['sched_btn'] . ': ' . $schedule;
    $alt[] = '';
    $alt[] = $t['tips_h'];
    foreach ($t['tips'] as $tip) {
        $alt[] = '- ' . $tip;
    }
    $alt[] = '';
    $alt[] = $t['review_h'];
    $alt[] = $t['review_p'];
    $alt[] = $t['review_btn'] . ': ' . $review;
    $alt[] = '';
    $alt[] = $t['line_h'];
    $alt[] = $t['line_p'];
    $alt[] = $t['line_btn'] . ': ' . $line;
    $alt[] = '';
    $alt[] = $t['sign'];
    $alt[] = 'Catch Jiu Jitsu · ' . $address;

    return [
        'subject' => $subject,
        'html' => $html,
        'alt' => implode("\n", $alt),
        'to_name' => $name,
        'lang' => $lang,
        'category' => $category,
    ];
}

function member_send_welcome_email(mysqli $link, array $u, ?string $langOverride = null): bool
{
    $m = member_build_welcome_email($link, $u, $langOverride);
    return catchjj_send_mail([
        'to' => (string) $u['email'],
        'to_name' => $m['to_name'],
        'subject' => $m['subject'],
        'html' => $m['html'],
        'alt' => $m['alt'],
        'reply_to' => 'info@catchjj.com',
    ]);
}
