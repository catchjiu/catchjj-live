<?php
declare(strict_types=1);

require_once __DIR__ . '/smtp_mailer.php';
require_once __DIR__ . '/trial_time.php';
require_once __DIR__ . '/trial_auth.php';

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
    if ($lang === 'zh') {
        return date('Y年n月j日', strtotime($date)) . ' ' . $start . '–' . $end;
    }
    return date('l, j F Y', strtotime($date)) . ' ' . $start . '–' . $end;
}

function trial_class_label(array $booking, string $lang): string
{
    if ($lang === 'zh' && !empty($booking['name_zh'])) {
        return (string) $booking['name_zh'];
    }
    return (string) ($booking['name'] ?? 'Jiu Jitsu');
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

    if ($lang === 'zh') {
        $subject = '體驗課預約確認 — Catch 柔術';
        $html = trial_email_wrap($subject, '<p>您好 ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '，</p>'
            . '<p>您的免費體驗課已預約成功。</p>'
            . '<p><strong>課程：</strong> ' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>時間：</strong> ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>地址：</strong> ' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>若無法前來，請至少於開課 <strong>2 小時前</strong>取消。</p>'
            . '<p><a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">取消預約</a></p>'
            . '<p>臨時取消請用 LINE @catchjiujitsu 聯絡我們。</p>');
        $alt = "體驗課：{$className}\n時間：{$when}\n地址：{$address}\n取消：{$cancel}";
    } else {
        $subject = 'Your free trial class is booked — Catch Jiu Jitsu';
        $html = trial_email_wrap($subject, '<p>Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Your free trial class is confirmed.</p>'
            . '<p><strong>Class:</strong> ' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>When:</strong> ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Where:</strong> ' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>If you cannot make it, please cancel at least <strong>2 hours before</strong> class.</p>'
            . '<p><a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">Cancel this booking</a></p>'
            . '<p>Last-minute changes: message us on LINE @catchjiujitsu.</p>');
        $alt = "Class: {$className}\nWhen: {$when}\nWhere: {$address}\nCancel: {$cancel}";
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
        . '<strong>Class:</strong> ' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '<br>'
        . '<strong>When:</strong> ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '</p>'
    );
    catchjj_send_mail([
        'to' => 'catchjiujitsu@gmail.com',
        'subject' => 'New trial booking — ' . $name,
        'html' => $staffHtml,
        'alt' => "{$name} / {$booking['email']} / {$className} / {$when}",
        'reply_to' => (string) $booking['email'],
    ]);

    if ($ok && trial_column_exists($link, 'trial_bookings', 'confirmation_sent_at')) {
        $sentAt = trial_now()->format('Y-m-d H:i:s');
        $st = mysqli_prepare($link, 'UPDATE trial_bookings SET confirmation_sent_at = ? WHERE id = ? AND confirmation_sent_at IS NULL');
        mysqli_stmt_bind_param($st, 'si', $sentAt, $bookingId);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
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

    if ($lang === 'zh') {
        $subject = '今天的體驗課提醒 — Catch 柔術';
        $html = trial_email_wrap($subject, '<p>您好 ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '，</p>'
            . '<p>今天的體驗課：<strong>' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '</strong><br>'
            . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>請穿著貼身衣物（rash guard、短褲或緊身褲），不要有金屬或拉鍊。請帶水壺，並提早約 10 分鐘到場。</p>'
            . '<p>地址：' . htmlspecialchars(trial_gym_address(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>若無法前來，請至少於開課 2 小時前<a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">取消</a>，或用 LINE @catchjiujitsu 聯絡我們。</p>');
    } else {
        $subject = 'Today\'s trial class — Catch Jiu Jitsu';
        $html = trial_email_wrap($subject, '<p>Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Reminder: <strong>' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '</strong><br>'
            . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Wear tight-fitting clothing (rash guard, shorts or leggings). No metal, no zippers. Bring a water bottle, and arrive about 10 minutes early.</p>'
            . '<p>Address: ' . htmlspecialchars(trial_gym_address(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>If you cannot make it, <a href="' . htmlspecialchars($cancel, ENT_QUOTES, 'UTF-8') . '">cancel at least 2 hours before class</a>, or message LINE @catchjiujitsu.</p>');
    }

    $ok = catchjj_send_mail([
        'to' => (string) $booking['email'],
        'to_name' => $name,
        'subject' => $subject,
        'html' => $html,
    ]);
    if ($ok && trial_column_exists($link, 'trial_bookings', 'reminder_sent_at')) {
        $sentAt = trial_now()->format('Y-m-d H:i:s');
        $id = (int) $booking['id'];
        $st = mysqli_prepare($link, 'UPDATE trial_bookings SET reminder_sent_at = ? WHERE id = ? AND reminder_sent_at IS NULL');
        mysqli_stmt_bind_param($st, 'si', $sentAt, $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
    return $ok;
}

function trial_send_followup_email(mysqli $link, array $booking): bool
{
    $lang = (($booking['language'] ?? 'en') === 'zh') ? 'zh' : 'en';
    $name = trim($booking['first_name'] . ' ' . $booking['last_name']);
    $signup = trial_public_base_url() . '/signup.html';
    $review = trial_google_review_url();

    if ($lang === 'zh') {
        $subject = '謝謝您來體驗 — Catch 柔術';
        $html = trial_email_wrap($subject, '<p>您好 ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '，</p>'
            . '<p>謝謝您昨天來 Catch 體驗。歡迎直接回覆這封信給我們回饋，或在 Google 留下評價：<a href="' . htmlspecialchars($review, ENT_QUOTES, 'UTF-8') . '">寫評價</a>。</p>'
            . '<h2>課程與價格</h2>'
            . '<p>我們提供兒童、青少年與成人巴西柔術，另有柔道。成人常見方案包含每週 3 堂與 Unlimited；訪客單堂 NT$600，一週 NT$2,000。</p>'
            . '<p>兒童與青少年依年齡分班，強調安全、遊戲與技術。成人班從白帶基礎到比賽隊。</p>'
            . '<p>成為會員：<a href="' . htmlspecialchars($signup, ENT_QUOTES, 'UTF-8') . '">會員註冊</a></p>'
            . '<p>有問題請 LINE @catchjiujitsu。</p>');
    } else {
        $subject = 'Thanks for training with us — Catch Jiu Jitsu';
        $html = trial_email_wrap($subject, '<p>Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Thanks for coming in for your trial class. Reply to this email with any feedback, or leave a Google review: <a href="' . htmlspecialchars($review, ENT_QUOTES, 'UTF-8') . '">Write a review</a>.</p>'
            . '<h2>Programs and prices</h2>'
            . '<p>We teach Brazilian Jiu-Jitsu for kids, youth and adults, plus judo. Adult plans include 3 classes per week and Unlimited. Visitors pay NT$600 per class or NT$2,000 per week.</p>'
            . '<p>Kids and youth are grouped by age, with an emphasis on safety, games and technique. Adult classes run from white-belt fundamentals through competition team.</p>'
            . '<p>Join as a member: <a href="' . htmlspecialchars($signup, ENT_QUOTES, 'UTF-8') . '">Create an account</a></p>'
            . '<p>Questions: LINE @catchjiujitsu.</p>');
    }

    $ok = catchjj_send_mail([
        'to' => (string) $booking['email'],
        'to_name' => $name,
        'subject' => $subject,
        'html' => $html,
        'reply_to' => 'info@catchjj.com',
    ]);
    if ($ok && trial_column_exists($link, 'trial_bookings', 'followup_sent_at')) {
        $sentAt = trial_now()->format('Y-m-d H:i:s');
        $id = (int) $booking['id'];
        $st = mysqli_prepare($link, 'UPDATE trial_bookings SET followup_sent_at = ? WHERE id = ? AND followup_sent_at IS NULL');
        mysqli_stmt_bind_param($st, 'si', $sentAt, $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
    return $ok;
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
