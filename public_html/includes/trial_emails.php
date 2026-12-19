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

/**
 * Sign-up language for the follow-up: trial_members.language (stored at signup
 * from the language shown on /trial-signup.html). If it is ever empty, fall back
 * to CJK characters in the name -> zh, otherwise en.
 */
function trial_followup_language(array $booking): string
{
    $lang = strtolower(trim((string) ($booking['language'] ?? '')));
    if ($lang === 'zh' || $lang === 'en') {
        return $lang;
    }
    $name = (string) ($booking['first_name'] ?? '') . (string) ($booking['last_name'] ?? '') . (string) ($booking['chinese_name'] ?? '');
    return preg_match('/\p{Han}/u', $name) ? 'zh' : 'en';
}

/**
 * Membership plans as shown on the homepage pricing section (same table).
 *
 * @return array<string, list<array{name:string,tier:string,price:int}>>
 */
/**
 * Age category of the follow-up recipient's party.
 *
 * adult/kids from trial_members.member_type (girls = adult women). If that is
 * missing, fall back to the booked class (kids class -> kids).
 * For kids, kids_groups lists which kids programs fit the party's ages:
 *   <= 8 -> youth (5-8), >= 9 -> junior (9-15); unknown age -> both.
 * Siblings in the same class/date are included, so mixed-age siblings get both.
 *
 * @return array{category:string,kids_groups:list<string>}
 */
function trial_followup_category(mysqli $link, array $booking): array
{
    $type = strtolower(trim((string) ($booking['member_type'] ?? '')));
    $classRow = [
        'name' => $booking['name'] ?? '',
        'name_zh' => $booking['name_zh'] ?? '',
        'program' => $booking['program'] ?? null,
        'class_type' => $booking['class_type'] ?? null,
        'member_types' => $booking['member_types'] ?? null,
        'age' => $booking['class_age'] ?? null,
    ];
    if (($classRow['program'] === null || $classRow['member_types'] === null) && !empty($booking['class_id'])) {
        $st = mysqli_prepare($link, 'SELECT program, class_type, member_types, age FROM classes WHERE id = ? LIMIT 1');
        if ($st) {
            $cid = (int) $booking['class_id'];
            mysqli_stmt_bind_param($st, 'i', $cid);
            mysqli_stmt_execute($st);
            $c = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
            mysqli_stmt_close($st);
            if ($c) {
                $classRow['program'] = $c['program'];
                $classRow['class_type'] = $c['class_type'];
                $classRow['member_types'] = $c['member_types'];
                $classRow['age'] = $c['age'];
            }
        }
    }
    $bookedKidsClass = homepage_schedule_is_kids_class($classRow);

    if ($type === 'child') {
        $kids = true;
    } elseif ($type === 'adult' || $type === 'girls') {
        $kids = false;
    } else {
        $kids = $bookedKidsClass;
    }
    if (!$kids) {
        return ['category' => 'adult', 'kids_groups' => []];
    }

    $groups = [];
    $ages = [];
    $memberId = (int) ($booking['trial_member_id'] ?? 0);
    $classId = (int) ($booking['class_id'] ?? 0);
    $date = (string) ($booking['booking_date'] ?? '');
    $mainAge = null;
    if ($memberId > 0) {
        $st = mysqli_prepare($link, 'SELECT age FROM trial_members WHERE id = ? LIMIT 1');
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $memberId);
            mysqli_stmt_execute($st);
            $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
            mysqli_stmt_close($st);
            $mainAge = isset($r['age']) ? (int) $r['age'] : null;
        }
    }
    $hasSiblingCol = trial_booking_has_sibling_column($link) && trial_siblings_ready($link);
    $partyHasMain = true;
    if ($memberId > 0 && $classId > 0 && $date !== '') {
        $sql = $hasSiblingCol
            ? "SELECT tb.trial_sibling_id, ts.age AS sibling_age FROM trial_bookings tb
               LEFT JOIN trial_siblings ts ON ts.id = tb.trial_sibling_id
               WHERE tb.trial_member_id = ? AND tb.class_id = ? AND tb.booking_date = ?
                 AND tb.status IN ('scheduled', 'attended')"
            : "SELECT NULL AS trial_sibling_id, NULL AS sibling_age FROM trial_bookings tb
               WHERE tb.trial_member_id = ? AND tb.class_id = ? AND tb.booking_date = ?
                 AND tb.status IN ('scheduled', 'attended')";
        $st = mysqli_prepare($link, $sql);
        if ($st) {
            mysqli_stmt_bind_param($st, 'iis', $memberId, $classId, $date);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            $partyHasMain = false;
            $rowsSeen = 0;
            while ($r = mysqli_fetch_assoc($res)) {
                $rowsSeen++;
                if (!empty($r['trial_sibling_id'])) {
                    $a = (int) ($r['sibling_age'] ?? 0);
                    if ($a > 0) {
                        $ages[] = $a;
                    } else {
                        $groups['youth'] = true;
                        $groups['junior'] = true;
                    }
                } else {
                    $partyHasMain = true;
                }
            }
            mysqli_stmt_close($st);
            if ($rowsSeen === 0) {
                $partyHasMain = true;
            }
        }
    }
    if ($partyHasMain) {
        if ($mainAge !== null && $mainAge > 0 && $mainAge < 100) {
            $ages[] = $mainAge;
        } else {
            $groups['youth'] = true;
            $groups['junior'] = true;
        }
    }
    foreach ($ages as $a) {
        if ($a <= 8) {
            $groups['youth'] = true;
        } else {
            $groups['junior'] = true;
        }
    }
    // The booked kids class itself tells us a group when ages are odd.
    $program = strtolower((string) ($classRow['program'] ?? ''));
    if ($groups === [] ) {
        $groups = ['youth' => true, 'junior' => true];
    }
    if (in_array($program, ['youth', 'junior'], true)) {
        $groups[$program] = true;
    }
    $out = [];
    foreach (['youth', 'junior'] as $g) {
        if (!empty($groups[$g])) {
            $out[] = $g;
        }
    }
    return ['category' => 'kids', 'kids_groups' => $out];
}

/**
 * Tailored pricing for the category, read from membership_plans (homepage source).
 *
 * @return list<array{name:string,tier:string,price:int}>
 */
function trial_followup_category_prices(mysqli $link, string $category, string $lang): array
{
    $zh = $lang === 'zh';
    $rows = [];
    $res = mysqli_query($link, 'SELECT id, plan_name, plan_name_zh, category, price, duration_days, class_pass FROM membership_plans ORDER BY id ASC');
    if ($res) {
        while ($p = mysqli_fetch_assoc($res)) {
            $rows[] = $p;
        }
        mysqli_free_result($res);
    }
    $find = static function (string $cat, array $names, int $days, ?int $pass = null) use ($rows): ?array {
        foreach ($rows as $p) {
            if (strcasecmp(trim((string) $p['category']), $cat) !== 0) {
                continue;
            }
            if ((int) $p['duration_days'] !== $days) {
                continue;
            }
            if ($pass !== null && (int) $p['class_pass'] !== $pass) {
                continue;
            }
            foreach ($names as $n) {
                if (strcasecmp(trim((string) $p['plan_name']), $n) === 0) {
                    return $p;
                }
            }
        }
        return null;
    };
    $out = [];
    if ($category === 'adult') {
        $m = $find('Adult', ['BJJ/WRESTLING/NO GI／JUDO'], 30, 0);
        $out[] = [
            'name' => $zh ? '月費無限堂' : 'Monthly Unlimited',
            'tier' => $zh ? '每月' : 'per month',
            'price' => $m ? (int) round((float) $m['price']) : 3500,
        ];
        $p = $find('Adult', ['10 Class Pass'], 90, 1);
        $out[] = [
            'name' => $zh ? '10 堂課券' : '10-Class Pass',
            'tier' => $zh ? '3 個月內使用' : 'use within 3 months',
            'price' => $p ? (int) round((float) $p['price']) : 4500,
        ];
    } else {
        $f = $find('Child', ['Unlimited Classes', 'Full-Week Training Pass'], 30, 0);
        $out[] = [
            'name' => $zh ? '不限堂數（全週）' : 'Full Week / Unlimited',
            'tier' => $zh ? '每月' : 'per month',
            'price' => $f ? (int) round((float) $f['price']) : 3500,
        ];
        $t = $find('Child', ['3 Classes Per Week', '3 days Training Pass'], 30, 0);
        $out[] = [
            'name' => $zh ? '每週 3 堂' : '3 Classes per Week',
            'tier' => $zh ? '每月' : 'per month',
            'price' => $t ? (int) round((float) $t['price']) : 3000,
        ];
    }
    return $out;
}

/**
 * Weekly classes available to the category, INCLUDING classes hidden from the
 * public schedule (show_on_schedule = 0). Excludes turned-off classes
 * (is_active = 0), competition and invite-only classes.
 *
 * @param list<string> $kidsGroups
 * @return list<array{day:string,time:string,name:string,group:string,hidden:bool}>
 */
function trial_followup_classes(mysqli $link, string $category, array $kidsGroups, string $lang): array
{
    $zh = $lang === 'zh';
    $res = mysqli_query($link, 'SELECT * FROM classes WHERE is_active = 1');
    if (!$res) {
        return [];
    }
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $daysZh = ['Monday' => '週一', 'Tuesday' => '週二', 'Wednesday' => '週三', 'Thursday' => '週四', 'Friday' => '週五', 'Saturday' => '週六', 'Sunday' => '週日'];
    $out = [];
    while ($c = mysqli_fetch_assoc($res)) {
        if (!empty($c['is_comp']) || trial_class_is_invite_only($c)) {
            continue;
        }
        $isKids = homepage_schedule_is_kids_class($c);
        $program = strtolower((string) ($c['program'] ?? ''));
        $group = '';
        if ($category === 'adult') {
            if ($isKids) {
                continue;
            }
            $group = 'adult';
        } else {
            if (!$isKids) {
                continue;
            }
            if ($program === 'youth' || $program === 'junior') {
                if (!in_array($program, $kidsGroups, true)) {
                    continue;
                }
                $group = $program;
            } else {
                $group = 'kids';
            }
        }
        $day = (string) $c['day_of_week'];
        $name = $zh && !empty($c['name_zh']) ? (string) $c['name_zh'] : trim(preg_replace('/\s+/', ' ', (string) $c['name']) ?? (string) $c['name']);
        $out[] = [
            'day' => $zh ? ($daysZh[$day] ?? $day) : $day,
            'day_idx' => (int) array_search($day, $days, true),
            'start' => (string) $c['start_time'],
            'time' => date('H:i', strtotime((string) $c['start_time'])) . '–' . date('H:i', strtotime((string) $c['end_time'])),
            'name' => $name,
            'group' => $group,
            'hidden' => isset($c['show_on_schedule']) && (int) $c['show_on_schedule'] === 0,
        ];
    }
    mysqli_free_result($res);
    usort($out, static fn($a, $b) => [$a['day_idx'], $a['start']] <=> [$b['day_idx'], $b['start']]);
    return $out;
}

function trial_followup_plans(mysqli $link, string $lang): array
{
    $zh = $lang === 'zh';
    $out = ['adult' => [], 'child' => []];
    $res = mysqli_query(
        $link,
        'SELECT id, plan_name, plan_name_zh, category, price, duration_days, description, description_zh, class_pass
         FROM membership_plans
         ORDER BY category ASC, price ASC, duration_days ASC, id ASC'
    );
    if (!$res) {
        return $out;
    }
    $seen = [];
    while ($plan = mysqli_fetch_assoc($res)) {
        $cat = strtolower(trim((string) ($plan['category'] ?? '')));
        $key = $cat === 'adult' ? 'adult' : ($cat === 'child' ? 'child' : '');
        if ($key === '') {
            continue;
        }
        $name = $zh && !empty($plan['plan_name_zh']) ? (string) $plan['plan_name_zh'] : (string) $plan['plan_name'];
        $days = (int) ($plan['duration_days'] ?? 0);
        $price = (int) round((float) ($plan['price'] ?? 0));
        $isPass = (int) ($plan['class_pass'] ?? 0) === 1;
        $desc = $zh && !empty($plan['description_zh']) ? (string) $plan['description_zh'] : (string) ($plan['description'] ?? '');
        $tier = ($isPass && $desc !== '') ? $desc : trial_duration_label($days, $lang);
        $dedupe = strtolower($key . '|' . $name . '|' . $tier . '|' . $price);
        if (isset($seen[$dedupe])) {
            continue;
        }
        $seen[$dedupe] = true;
        $out[$key][] = ['name' => $name, 'tier' => $tier, 'price' => $price];
    }
    mysqli_free_result($res);
    return $out;
}

function trial_followup_button(string $url, string $label, string $bg, string $color = '#ffffff'): string
{
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 10px;">'
        . '<tr><td align="center" bgcolor="' . $bg . '" style="border-radius:8px;">'
        . '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" '
        . 'style="display:block;padding:14px 20px;font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;'
        . 'color:' . $color . ';text-decoration:none;border-radius:8px;">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>'
        . '</td></tr></table>';
}

function trial_send_followup_email(mysqli $link, array $booking, ?string $langOverride = null): bool
{
    $m = trial_build_followup_email($link, $booking, $langOverride);
    return catchjj_send_mail([
        'to' => (string) $booking['email'],
        'to_name' => $m['to_name'],
        'subject' => $m['subject'],
        'html' => $m['html'],
        'alt' => $m['alt'],
        'reply_to' => 'info@catchjj.com',
    ]);
}

/**
 * Build the post-class follow-up (single language: the trial member's sign-up language).
 *
 * @return array{subject:string,html:string,alt:string,to_name:string,lang:string}
 */
function trial_build_followup_email(mysqli $link, array $booking, ?string $langOverride = null): array
{
    $lang = in_array($langOverride, ['en', 'zh'], true) ? $langOverride : trial_followup_language($booking);
    $zh = $lang === 'zh';
    $base = trial_public_base_url();
    $name = trim((string) $booking['first_name'] . ' ' . (string) $booking['last_name']);
    $className = trial_class_label($booking, $lang);
    $review = trial_google_review_url();
    $line = trial_line_url();
    $schedule = $base . ($zh ? '/index-zh' : '/') . '#weekly-schedule';
    $pricingUrl = $base . ($zh ? '/index-zh' : '/') . '#pricing';
    $signup = $base . '/signup.html';
    $cat = trial_followup_category($link, $booking);
    $category = $cat['category'];
    $prices = trial_followup_category_prices($link, $category, $lang);
    $classes = trial_followup_classes($link, $category, $cat['kids_groups'], $lang);
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $money = static fn(int $p): string => 'NT$' . number_format($p);

    if ($zh) {
        $subject = '謝謝您來 Catch 柔術體驗！';
        $t = [
            'hello' => '您好 ' . $name . '，',
            'thanks' => '謝謝您來參加 ' . $className . ' 體驗課！希望您在墊上玩得開心，也期待很快再見到您。',
            'review_h' => '喜歡這堂課嗎？',
            'review_p' => '如果您願意在 Google 留下評價，對我們幫助很大，也能讓更多人認識 Catch 柔術。',
            'review_btn' => '★ 在 Google 留下評價',
            'price_h' => $category === 'kids' ? '兒童會員方案' : '成人會員方案',
            'sibling' => '兄弟姊妹優惠：歡迎透過 LINE 洽詢。',
            'dropin' => '訪客單堂 NT$600，一週 NT$2,000。',
            'price_link' => '查看完整價格',
            'sched_h' => $category === 'kids' ? '適合孩子的課程' : '成人課程',
            'sched_p' => $category === 'kids' ? '以下是適合孩子的每週課程：' : '以下是成人每週課程：',
            'col_day' => '星期',
            'col_time' => '時間',
            'col_class' => '課程',
            'sched_btn' => '查看完整課表',
            'line_h' => '想了解更多？',
            'line_p' => '有任何問題，或想了解會員方案，歡迎用 LINE 聯絡我們（@catchjiujitsu），我們會盡快回覆。',
            'line_btn' => 'LINE 聯絡我們',
            'join' => '想直接加入會員？',
            'join_link' => '會員註冊',
            'sign' => 'Catch 柔術 全體教練',
        ];
    } else {
        $subject = 'Thanks for training with Catch Jiu Jitsu!';
        $t = [
            'hello' => 'Hi ' . $name . ',',
            'thanks' => 'Thank you for coming to your ' . $className . ' trial class! We hope you enjoyed your time on the mats, and we would love to see you again soon.',
            'review_h' => 'Enjoyed your class?',
            'review_p' => 'If you have a minute, a Google review helps us a lot and helps more people find Catch Jiu Jitsu.',
            'review_btn' => '★ Leave a Google Review',
            'price_h' => $category === 'kids' ? 'Kids membership' : 'Adult membership',
            'sibling' => 'Sibling discount available — ask us on LINE.',
            'dropin' => 'Visitors pay drop-in: NT$600 per class or NT$2,000 per week.',
            'price_link' => 'See full pricing',
            'sched_h' => $category === 'kids' ? 'Classes for your child' : 'Adult classes',
            'sched_p' => $category === 'kids' ? 'Here are the weekly classes available for kids:' : 'Here are the weekly adult classes:',
            'col_day' => 'Day',
            'col_time' => 'Time',
            'col_class' => 'Class',
            'sched_btn' => 'View Full Schedule',
            'line_h' => 'Want to know more?',
            'line_p' => 'If you have any questions or would like more information, message us on LINE (@catchjiujitsu) and we will get back to you quickly.',
            'line_btn' => 'Chat on LINE',
            'join' => 'Ready to join?',
            'join_link' => 'Create a member account',
            'sign' => 'The Catch Jiu Jitsu coaches',
        ];
    }

    $font = 'font-family:Arial,Helvetica,sans-serif;';
    $planBlock = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border:1px solid #ececf0;border-radius:8px;">';
    foreach ($prices as $i => $p) {
        $bg = $i % 2 === 0 ? '#fafafa' : '#ffffff';
        $planBlock .= '<tr>'
            . '<td bgcolor="' . $bg . '" style="' . $font . 'padding:11px 12px;font-size:15px;color:#27272a;border-bottom:1px solid #ececf0;">' . $e($p['name']) . '</td>'
            . '<td bgcolor="' . $bg . '" align="right" style="' . $font . 'padding:11px 12px;font-size:15px;font-weight:bold;color:#18181b;border-bottom:1px solid #ececf0;white-space:nowrap;">' . $money($p['price'])
            . '<span style="font-size:12px;font-weight:normal;color:#71717a;"> ' . $e($p['tier'] === '每月' ? '/ 月' : ($p['tier'] === 'per month' ? '/ month' : '(' . $p['tier'] . ')')) . '</span></td>'
            . '</tr>';
    }
    $planBlock .= '</table>';
    $siblingHtml = $category === 'kids'
        ? '<p style="margin:12px 0 0;' . $font . 'font-size:14px;line-height:1.6;color:#3f3f46;">' . $e($t['sibling']) . '</p>'
        : '';

    // Classes available to this category (includes classes hidden from the public schedule).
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
        . '<h1 style="margin:10px 0 0;' . $font . 'font-size:24px;line-height:1.3;color:#ffffff;">' . $e($zh ? '謝謝您來體驗！' : 'Thanks for training with us!') . '</h1>'
        . '</td></tr>'
        . '<tr><td style="padding:28px 28px 8px;">'
        . '<p style="' . $p . 'color:#18181b;">' . $e($t['hello']) . '</p>'
        . '<p style="' . $p . '">' . $e($t['thanks']) . '</p>'
        . '</td></tr>'
        . '<tr><td style="padding:8px 28px 8px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr><td bgcolor="#f7f5ff" style="padding:20px;border-radius:10px;border:1px solid #e9e3ff;">'
        . '<h2 style="' . $h2 . '">' . $e($t['review_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['review_p']) . '</p>'
        . trial_followup_button($review, $t['review_btn'], '#7c3aed')
        . '</td></tr></table></td></tr>'
        . '<tr><td style="padding:20px 28px 8px;">'
        . '<h2 style="' . $h2 . '">' . $e($t['price_h']) . '</h2>'
        . $planBlock
        . $siblingHtml
        . '<p style="margin:12px 0 6px;' . $font . 'font-size:14px;line-height:1.6;color:#3f3f46;">' . $e($t['dropin']) . '</p>'
        . '<p style="margin:0;' . $font . 'font-size:14px;"><a href="' . $e($pricingUrl) . '" style="color:#6d28d9;font-weight:bold;">' . $e($t['price_link']) . ' →</a></p>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 28px 8px;">'
        . '<h2 style="' . $h2 . '">' . $e($t['sched_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['sched_p']) . '</p>'
        . $classTable
        . trial_followup_button($schedule, $t['sched_btn'], '#18181b')
        . '</td></tr>'
        . '<tr><td style="padding:16px 28px 8px;">'
        . '<h2 style="' . $h2 . '">' . $e($t['line_h']) . '</h2>'
        . '<p style="' . $p . '">' . $e($t['line_p']) . '</p>'
        . trial_followup_button($line, $t['line_btn'], '#06c755')
        . '</td></tr>'
        . '<tr><td style="padding:12px 28px 28px;">'
        . '<p style="margin:0 0 16px;' . $font . 'font-size:14px;color:#3f3f46;">' . $e($t['join']) . ' <a href="' . $e($signup) . '" style="color:#6d28d9;">' . $e($t['join_link']) . '</a></p>'
        . '<p style="margin:0;' . $font . 'font-size:15px;color:#18181b;">' . $e($t['sign']) . '</p>'
        . '</td></tr>'
        . '<tr><td bgcolor="#111114" align="center" style="padding:18px 24px;">'
        . '<p style="margin:0;' . $font . 'font-size:12px;line-height:1.6;color:#a1a1aa;">Catch Jiu Jitsu · ' . $e(trial_gym_address()) . '<br>'
        . '<a href="' . $e($base) . '" style="color:#c4b5fd;text-decoration:none;">catchjj.com</a> · LINE @catchjiujitsu</p>'
        . '</td></tr>'
        . '</table></td></tr></table></body></html>';

    $alt = [$t['hello'], '', $t['thanks'], ''];
    $alt[] = $t['review_h'];
    $alt[] = $t['review_p'];
    $alt[] = $t['review_btn'] . ': ' . $review;
    $alt[] = '';
    $alt[] = $t['price_h'];
    foreach ($prices as $pl) {
        $alt[] = '- ' . $pl['name'] . ': ' . $money($pl['price']) . ' ' . ($pl['tier'] === '每月' ? '/ 月' : ($pl['tier'] === 'per month' ? '/ month' : '(' . $pl['tier'] . ')'));
    }
    if ($category === 'kids') {
        $alt[] = $t['sibling'];
    }
    $alt[] = $t['dropin'];
    $alt[] = $t['price_link'] . ': ' . $pricingUrl;
    $alt[] = '';
    $alt[] = $t['sched_h'];
    $alt[] = $t['sched_p'];
    foreach ($classes as $c) {
        $g = $showGroup && !empty($groupLabels[$c['group']]) ? ' (' . $groupLabels[$c['group']] . ')' : '';
        $alt[] = '- ' . $c['day'] . ' ' . $c['time'] . '  ' . $c['name'] . $g;
    }
    $alt[] = $t['sched_btn'] . ': ' . $schedule;
    $alt[] = '';
    $alt[] = $t['line_h'];
    $alt[] = $t['line_p'];
    $alt[] = $t['line_btn'] . ': ' . $line;
    $alt[] = '';
    $alt[] = $t['join'] . ' ' . $signup;
    $alt[] = '';
    $alt[] = $t['sign'];
    $alt[] = 'Catch Jiu Jitsu · ' . trial_gym_address();

    return [
        'subject' => $subject,
        'html' => $html,
        'alt' => implode("\n", $alt),
        'to_name' => $name,
        'lang' => $lang,
    ];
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
