<?php
declare(strict_types=1);

require_once __DIR__ . '/smtp_mailer.php';
require_once __DIR__ . '/trial_time.php';
require_once __DIR__ . '/trial_auth.php';
require_once __DIR__ . '/trial_booking.php';
require_once __DIR__ . '/trial_siblings.php';
require_once __DIR__ . '/trial_lang.php';

function trial_gym_address(): string
{
    return '3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City 801';
}

function trial_google_review_url(): string
{
    return 'https://search.google.com/local/writereview?placeid=ChIJlzDMkA4FbjQRh9bo-rH4_1A';
}

function trial_line_url(): string
{
    return 'https://line.me/R/ti/p/@catchjiujitsu';
}

function trial_cancel_url(string $token): string
{
    return trial_public_base_url() . '/trial-cancel.php?token=' . rawurlencode($token);
}

function trial_email_wrap(string $title, string $bodyHtml): string
{
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
        . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
        . '</title></head><body style="font-family:Arial,sans-serif;line-height:1.6;color:#222;background:#f4f4f5;">'
        . '<div style="max-width:600px;margin:0 auto;padding:24px;background:#fff;border-radius:8px;">'
        . '<p style="font-size:12px;letter-spacing:.2em;text-transform:uppercase;color:#7c3aed;">Catch Jiu Jitsu</p>'
        . '<h1 style="font-size:22px;margin:0 0 16px;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>'
        . $bodyHtml
        . '<p style="margin-top:28px;font-size:12px;color:#888;">Catch Jiu Jitsu · ' . htmlspecialchars(trial_gym_address(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '</div></body></html>';
}

function trial_format_when(array $booking, string $lang): string
{
    $date = (string) $booking['booking_date'];
    $start = date('H:i', strtotime((string) $booking['start_time']));
    $end = date('H:i', strtotime((string) $booking['end_time']));
    return trial_format_date_label($date, $lang) . ' ' . $start . '–' . $end;
}

function trial_class_label(array $booking, string $lang): string
{
    if ($lang === 'zh' && !empty($booking['name_zh'])) {
        return (string) $booking['name_zh'];
    }
    return (string) ($booking['name'] ?? 'Jiu Jitsu');
}

/**
 * @return list<string>
 */
function trial_email_attendee_names(mysqli $link, array $booking, string $lang = 'en'): array
{
    $memberId = (int) ($booking['trial_member_id'] ?? 0);
    $classId = (int) ($booking['class_id'] ?? 0);
    $date = (string) ($booking['booking_date'] ?? '');
    $parent = trim((string) ($booking['first_name'] ?? '') . ' ' . (string) ($booking['last_name'] ?? ''));
    if ($memberId <= 0 || $classId <= 0 || $date === '') {
        return $parent !== '' ? [$parent] : [];
    }

    $joinSibling = trial_booking_has_sibling_column($link) && trial_siblings_ready($link);
    $sql = 'SELECT tb.id';
    if ($joinSibling) {
        $sql .= ', tb.trial_sibling_id, ts.name AS sibling_name, ts.age AS sibling_age';
    }
    $sql .= ' FROM trial_bookings tb';
    if ($joinSibling) {
        $sql .= ' LEFT JOIN trial_siblings ts ON ts.id = tb.trial_sibling_id';
    }
    $sql .= " WHERE tb.trial_member_id = ? AND tb.class_id = ? AND tb.booking_date = ? AND tb.status IN ('scheduled', 'attended')
             ORDER BY tb.id ASC";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return $parent !== '' ? [$parent] : [];
    }
    mysqli_stmt_bind_param($stmt, 'iis', $memberId, $classId, $date);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $names = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            if ($joinSibling && !empty($row['trial_sibling_id'])) {
                $n = trim((string) ($row['sibling_name'] ?? ''));
                $age = (int) ($row['sibling_age'] ?? 0);
                if ($n === '') {
                    $n = $lang === 'zh' ? '兄弟姐妹' : 'Sibling';
                }
                $names[] = $age > 0
                    ? ($lang === 'zh' ? ($n . '（' . $age . ' 歲）') : ($n . ' (' . $age . ')'))
                    : $n;
            } else {
                $names[] = $parent !== '' ? $parent : ($lang === 'zh' ? '體驗學員' : 'Trial student');
            }
        }
    }
    mysqli_stmt_close($stmt);
    if ($names === [] && $parent !== '') {
        $names[] = $parent;
    }
    return $names;
}

function trial_email_attendees_html(mysqli $link, array $booking, string $lang): string
{
    $names = trial_email_attendee_names($link, $booking, $lang);
    if ($names === []) {
        return '';
    }
    $label = $lang === 'zh' ? '上課名單' : 'Attending';
    $safe = array_map(static fn($n) => htmlspecialchars($n, ENT_QUOTES, 'UTF-8'), $names);
    return $lang === 'zh'
        ? '<strong>' . $label . '：</strong>' . implode('、', $safe) . '<br>'
        : '<strong>' . $label . ':</strong> ' . implode(', ', $safe) . '<br>';
}

function trial_email_attendees_text(mysqli $link, array $booking, string $lang): string
{
    $names = trial_email_attendee_names($link, $booking, $lang);
    if ($names === []) {
        return '';
    }
    $label = $lang === 'zh' ? '上課名單' : 'Attending';
    return $label . ': ' . implode(', ', $names) . "\n";
}

function trial_send_booking_emails(mysqli $link, int $bookingId): bool
{
    $booking = trial_email_load_booking($link, $bookingId);
    if (!$booking) {
        return false;
    }
    $lang = (($booking['language'] ?? 'en') === 'zh') ? 'zh' : 'en';
    $token = (string) ($booking['cancel_token'] ?? '');
    $cancel = $token !== '' ? trial_cancel_url($token) : trial_public_base_url() . '/trial-dashboard.php';
    $when = trial_format_when($booking, $lang);
    $className = trial_class_label($booking, $lang);
    $name = trim($booking['first_name'] . ' ' . $booking['last_name']);
    $address = trial_gym_address();
    $attHtml = trial_email_attendees_html($link, $booking, $lang);
    $attText = trial_email_attendees_text($link, $booking, $lang);

    if ($lang === 'zh') {
        $subject = '體驗課預約確認 — Catch 柔術';
        $html = trial_email_wrap($subject, '<p>您好 ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '，</p>'
            . '<p>您的免費體驗課已預約成功。</p>'
            . '<p><strong>課程：</strong> ' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>時間：</strong> ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '<br>'
            . $attHtml
            . '<strong>地址：</strong> ' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>若無法前來，請至少於開課 <strong>2 小時前</strong>取消。</p>'
            . '<p><a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">取消預約</a></p>'
            . '<p>臨時取消請用 LINE @catchjiujitsu 聯絡我們。</p>');
        $alt = "體驗課：{$className}\n時間：{$when}\n{$attText}地址：{$address}\n取消：{$cancel}";
    } else {
        $subject = 'Your free trial class is booked — Catch Jiu Jitsu';
        $html = trial_email_wrap($subject, '<p>Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Your free trial class is confirmed.</p>'
            . '<p><strong>Class:</strong> ' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>When:</strong> ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '<br>'
            . $attHtml
            . '<strong>Where:</strong> ' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>If you cannot make it, please cancel at least <strong>2 hours before</strong> class.</p>'
            . '<p><a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">Cancel this booking</a></p>'
            . '<p>Last-minute changes: message us on LINE @catchjiujitsu.</p>');
        $alt = "Class: {$className}\nWhen: {$when}\n{$attText}Where: {$address}\nCancel: {$cancel}";
    }

    $ok = catchjj_send_mail([
        'to' => (string) $booking['email'],
        'to_name' => $name,
        'subject' => $subject,
        'html' => $html,
        'alt' => $alt,
    ]);

    $staffHtml = trial_email_wrap(
        'New trial booking',
        '<p>New self-serve trial booking.</p>'
        . '<p><strong>Name:</strong> ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Email:</strong> ' . htmlspecialchars((string) $booking['email'], ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Phone:</strong> ' . htmlspecialchars((string) ($booking['phone_number'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>LINE:</strong> ' . htmlspecialchars((string) ($booking['line_id'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>Program:</strong> ' . htmlspecialchars((string) ($booking['member_type'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>'
        . $attHtml
        . '<strong>Class:</strong> ' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>When:</strong> ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '</p>'
    );
    catchjj_send_mail([
        'to' => 'catchjiujitsu@gmail.com',
        'subject' => 'New trial booking — ' . $name,
        'html' => $staffHtml,
        'alt' => "{$name} / {$booking['email']} / {$attText}{$className} / {$when}",
        'reply_to' => (string) $booking['email'],
    ]);

    if ($ok && trial_column_exists($link, 'trial_bookings', 'confirmation_sent_at')) {
        trial_claim_party_column($link, $booking, 'confirmation_sent_at');
    }
    return $ok;
}

function trial_send_reminder_email(mysqli $link, array $booking): bool
{
    $lang = (($booking['language'] ?? 'en') === 'zh') ? 'zh' : 'en';
    $token = (string) ($booking['cancel_token'] ?? '');
    $cancel = $token !== '' ? trial_cancel_url($token) : trial_public_base_url() . '/trial-dashboard.php';
    $when = trial_format_when($booking, $lang);
    $className = trial_class_label($booking, $lang);
    $name = trim($booking['first_name'] . ' ' . $booking['last_name']);
    $bookingDate = (string) ($booking['booking_date'] ?? '');
    $isTomorrow = $bookingDate !== '' && trial_now()->format('Y-m-d') < $bookingDate;
    $attHtml = trial_email_attendees_html($link, $booking, $lang);

    if ($lang === 'zh') {
        $whenWord = $isTomorrow ? '明天' : '今天';
        $subject = $whenWord . '的體驗課提醒 — Catch 柔術';
        $html = trial_email_wrap($subject, '<p>您好 ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '，</p>'
            . '<p>' . $whenWord . '的體驗課：<strong>' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '</strong><br>'
            . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '<br>'
            . $attHtml . '</p>'
            . '<p>請穿著貼身衣物（rash guard、短褲或緊身褲），不要有金屬或拉鍊。請帶水壺，並提早約 10 分鐘到場。</p>'
            . '<p>地址：' . htmlspecialchars(trial_gym_address(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>若無法前來，請至少於開課 2 小時前<a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">取消</a>，或用 LINE @catchjiujitsu 聯絡我們。</p>');
    } else {
        $whenWord = $isTomorrow ? 'Tomorrow' : 'Today';
        $subject = $whenWord . '\'s trial class — Catch Jiu Jitsu';
        $html = trial_email_wrap($subject, '<p>Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>' . $whenWord . '\'s class: <strong>' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '</strong><br>'
            . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '<br>'
            . $attHtml . '</p>'
            . '<p>Wear tight-fitting clothing (rash guard, shorts or leggings). No metal, no zippers. Bring a water bottle, and arrive about 10 minutes early.</p>'
            . '<p>Address: ' . htmlspecialchars(trial_gym_address(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>If you cannot make it, <a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">cancel at least 2 hours before class</a>, or message LINE @catchjiujitsu.</p>');
    }

    return catchjj_send_mail([
        'to' => (string) $booking['email'],
        'to_name' => $name,
        'subject' => $subject,
        'html' => $html,
    ]);
}

function trial_duration_label(int $days, string $lang): string
{
    $zh = $lang === 'zh';
    if ($days === 30) {
        return $zh ? '1 個月' : '1 Month';
    }
    if ($days === 90) {
        return $zh ? '3 個月' : '3 Month';
    }
    if ($days === 180) {
        return $zh ? '6 個月' : '6 Month';
    }
    if ($days === 365) {
        return $zh ? '1 年' : '1 Year';
    }
    if ($days > 0 && $days % 30 === 0 && $days < 365) {
        $m = (int) ($days / 30);
        return $zh ? ($m . ' 個月') : ($m . ' Month');
    }
    if ($days > 0) {
        return $zh ? ($days . ' 天') : ($days . ' days');
    }
    return '—';
}

function trial_followup_programs_html(mysqli $link, string $lang): string
{
    $zh = $lang === 'zh';
    $html = '<h2>' . ($zh ? '年齡分組' : 'Our Age Groups') . '</h2><ul>';
    if ($zh) {
        $html .= '<li><strong>幼兒柔術（5–8 歲）</strong>：最小的學員組著重基礎動作、協調與趣味！透過遊戲與結構化活動，孩子在安全、支持的環境中學習柔術基礎。</li>'
            . '<li><strong>青少年柔術（9–15 歲）</strong>：在基礎之上深化 BJJ、柔道與摔角技術，強調技術、對練與運動家精神，為下一階段做好準備。</li>'
            . '<li><strong>成人（16+）</strong>：我們擁有國內頂尖的競賽隊之一，在國內外賽事表現出色。同時對初學者非常友善歡迎。</li>';
    } else {
        $html .= '<li><strong>Youth Grapplers (5–8 yrs)</strong>: Our youngest group focuses on fundamental movements, coordination, and fun! Through games and structured play, children learn the basics of Jiu Jitsu in a safe and supportive environment.</li>'
            . '<li><strong>Junior Grapplers (9–15 yrs)</strong>: This class builds on the fundamentals with more advanced techniques in BJJ, Judo, and Wrestling. We focus on technique, sparring, and sportsmanship to prepare them for the next level.</li>'
            . '<li><strong>Adult 16+</strong>: We have one of the top competition teams in the country and always do well in national and international competitions. However, we pride ourselves on being very welcoming and friendly to beginners.</li>';
    }
    $html .= '</ul>';

    $html .= '<h2>' . ($zh ? '會員方案與價格' : 'Membership plans and prices') . '</h2>';
    $res = mysqli_query(
        $link,
        'SELECT plan_name, plan_name_zh, category, price, duration_days, description, description_zh, class_pass
         FROM membership_plans
         ORDER BY category ASC, plan_name ASC, duration_days ASC, price ASC'
    );
    if ($res && mysqli_num_rows($res) > 0) {
        $html .= '<ul>';
        $seen = [];
        while ($plan = mysqli_fetch_assoc($res)) {
            $name = $zh && !empty($plan['plan_name_zh']) ? (string) $plan['plan_name_zh'] : (string) $plan['plan_name'];
            $cat = (string) ($plan['category'] ?? '');
            $days = (int) ($plan['duration_days'] ?? 0);
            $price = (int) round((float) ($plan['price'] ?? 0));
            $isPass = (int) ($plan['class_pass'] ?? 0) === 1;
            $desc = $zh && !empty($plan['description_zh']) ? (string) $plan['description_zh'] : (string) ($plan['description'] ?? '');
            $key = strtolower($cat . '|' . $name . '|' . $days . '|' . $price . '|' . ($isPass ? '1' : '0'));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $label = htmlspecialchars(trim($cat !== '' ? ($cat . ' · ' . $name) : $name), ENT_QUOTES, 'UTF-8');
            if ($isPass && $desc !== '') {
                $tier = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
            } else {
                $tier = htmlspecialchars(trial_duration_label($days, $lang), ENT_QUOTES, 'UTF-8');
            }
            $html .= '<li>' . $label . ' — ' . $tier . ': NT$' . number_format($price) . '</li>';
        }
        $html .= '</ul>';
        mysqli_free_result($res);
    } else {
        $html .= '<p>' . ($zh ? '請到網站查看目前方案。' : 'See the website for current plans.') . '</p>';
    }

    $html .= '<p>' . ($zh
        ? '免費體驗僅限在地居民。訪客單堂 NT$600，一週 NT$2,000。'
        : 'Free trials are for people living locally. Visitors pay drop-in: NT$600 per class or NT$2,000 per week.') . '</p>';
    return $html;
}

function trial_send_followup_email(mysqli $link, array $booking): bool
{
    $lang = (($booking['language'] ?? 'en') === 'zh') ? 'zh' : 'en';
    $name = trim($booking['first_name'] . ' ' . $booking['last_name']);
    $signup = trial_public_base_url() . '/signup.html';
    $review = trial_google_review_url();
    $programs = trial_followup_programs_html($link, $lang);
    $attHtml = trial_email_attendees_html($link, $booking, $lang);

    if ($lang === 'zh') {
        $subject = '謝謝您來體驗 — Catch 柔術';
        $html = trial_email_wrap($subject, '<p>您好 ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '，</p>'
            . '<p>謝謝您昨天來 Catch 體驗。歡迎直接回覆這封信給我們回饋，或在 Google 留下評價：<a href="' . htmlspecialchars($review, ENT_QUOTES, 'UTF-8') . '">寫評價</a>。</p>'
            . ($attHtml !== '' ? '<p>' . $attHtml . '</p>' : '')
            . $programs
            . '<p>成為會員：<a href="' . htmlspecialchars($signup, ENT_QUOTES, 'UTF-8') . '">會員註冊</a></p>'
            . '<p>有問題請 LINE @catchjiujitsu。</p>');
    } else {
        $subject = 'Thanks for training with us — Catch Jiu Jitsu';
        $html = trial_email_wrap($subject, '<p>Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Thanks for coming in for your trial class. Reply to this email with any feedback, or leave a Google review: <a href="' . htmlspecialchars($review, ENT_QUOTES, 'UTF-8') . '">Write a review</a>.</p>'
            . ($attHtml !== '' ? '<p>' . $attHtml . '</p>' : '')
            . $programs
            . '<p>Join as a member: <a href="' . htmlspecialchars($signup, ENT_QUOTES, 'UTF-8') . '">Create an account</a></p>'
            . '<p>Questions: LINE @catchjiujitsu.</p>');
    }

    return catchjj_send_mail([
        'to' => (string) $booking['email'],
        'to_name' => $name,
        'subject' => $subject,
        'html' => $html,
        'reply_to' => 'info@catchjj.com',
    ]);
}

function trial_email_load_booking(mysqli $link, int $bookingId): ?array
{
    $sql = "SELECT tb.*, c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week,
                   tm.first_name, tm.last_name, tm.email, tm.phone_number, tm.line_id,
                   tm.member_type, tm.language
            FROM trial_bookings tb
            JOIN classes c ON c.id = tb.class_id
            JOIN trial_members tm ON tm.id = tb.trial_member_id
            WHERE tb.id = ? LIMIT 1";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $bookingId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}
