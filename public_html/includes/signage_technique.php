<?php
require_once __DIR__ . '/signage_youtube.php';
/**
 * Technique-of-the-week rows for the gym TV.
 * The public board only reads this table. Saving happens from the staff app.
 */

function signage_technique_chars(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    $count = preg_match_all('/./u', $text);
    return $count === false ? strlen($text) : $count;
}

function signage_technique_ensure(mysqli $link): bool
{
    $sql = "CREATE TABLE IF NOT EXISTS signage_technique (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        audience ENUM('kids', 'adults') NOT NULL,
        title_en VARCHAR(120) NOT NULL DEFAULT '',
        title_zh VARCHAR(120) NOT NULL DEFAULT '',
        desc_en VARCHAR(180) NOT NULL DEFAULT '',
        desc_zh VARCHAR(180) NOT NULL DEFAULT '',
        image VARCHAR(255) NULL,
        week_of DATE NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_signage_technique_audience (audience)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    try {
        if (mysqli_query($link, $sql) !== true) {
            return false;
        }
        $res = mysqli_query($link, "SHOW COLUMNS FROM signage_technique LIKE 'video_id'");
        if ($res && mysqli_num_rows($res) === 0) {
            mysqli_query($link, 'ALTER TABLE signage_technique ADD COLUMN video_id VARCHAR(20) NULL DEFAULT NULL AFTER image');
        }
        if ($res) {
            mysqli_free_result($res);
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function signage_technique_blank(string $audience): array
{
    return [
        'audience' => $audience,
        'titleEn' => '',
        'titleZh' => '',
        'descEn' => '',
        'descZh' => '',
        'image' => '',
        'videoId' => '',
        'weekOf' => '',
    ];
}

function signage_technique_map(array $row): array
{
    return [
        'audience' => (string) ($row['audience'] ?? ''),
        'titleEn' => (string) ($row['title_en'] ?? ''),
        'titleZh' => (string) ($row['title_zh'] ?? ''),
        'descEn' => (string) ($row['desc_en'] ?? ''),
        'descZh' => (string) ($row['desc_zh'] ?? ''),
        'image' => (string) ($row['image'] ?? ''),
        'videoId' => (string) ($row['video_id'] ?? ''),
        'weekOf' => !empty($row['week_of']) ? (string) $row['week_of'] : '',
    ];
}

function signage_technique_fetch(mysqli $link): array
{
    $out = [
        'kids' => signage_technique_blank('kids'),
        'adults' => signage_technique_blank('adults'),
    ];
    $result = mysqli_query($link, "SELECT audience, title_en, title_zh, desc_en, desc_zh, image, video_id, week_of FROM signage_technique WHERE audience IN ('kids','adults')");
    if (!$result) {
        return $out;
    }
    while ($row = mysqli_fetch_assoc($result)) {
        $audience = (string) ($row['audience'] ?? '');
        if (isset($out[$audience])) {
            $out[$audience] = signage_technique_map($row);
        }
    }
    mysqli_free_result($result);
    return $out;
}

function signage_technique_store_image(string $audience, array $file, string $previous): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'image' => $previous];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Could not read that image.'];
    }
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        return ['ok' => false, 'message' => 'Image is larger than 8 MB.'];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $info = @getimagesize($tmp);
    if (!$info) {
        return ['ok' => false, 'message' => 'That file is not an image.'];
    }
    $mime = (string) ($info['mime'] ?? '');
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'message' => 'Use a JPG, PNG, GIF, or WebP image.'];
    }
    if (!function_exists('imagewebp') || !function_exists('imagecreatetruecolor')) {
        return ['ok' => false, 'message' => 'This server cannot save WebP images.'];
    }
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png' => @imagecreatefrompng($tmp),
        'image/gif' => @imagecreatefromgif($tmp),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default => false,
    };
    if (!$src) {
        return ['ok' => false, 'message' => 'Could not open that image.'];
    }
    $origW = (int) $info[0];
    $origH = (int) $info[1];
    $scale = min(1200 / max(1, $origW), 1200 / max(1, $origH), 1);
    $newW = max(1, (int) round($origW * $scale));
    $newH = max(1, (int) round($origH * $scale));
    $dst = imagecreatetruecolor($newW, $newH);
    if (!$dst) {
        imagedestroy($src);
        return ['ok' => false, 'message' => 'Could not resize that image.'];
    }
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $clear = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $newW, $newH, $clear);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
    imagedestroy($src);

    $dir = dirname(__DIR__) . '/signage/img/technique';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        imagedestroy($dst);
        return ['ok' => false, 'message' => 'Could not create the image folder.'];
    }
    $name = $audience . '-' . bin2hex(random_bytes(4)) . '.webp';
    $dest = $dir . '/' . $name;
    $saved = imagewebp($dst, $dest, 82);
    imagedestroy($dst);
    if (!$saved) {
        return ['ok' => false, 'message' => 'Could not save the WebP image.'];
    }
    $old = str_replace('\\', '/', $previous);
    if ($old !== '' && strpos($old, 'img/technique/') === 0 && strpos($old, '..') === false) {
        $oldFile = dirname(__DIR__) . '/signage/' . $old;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }
    return ['ok' => true, 'image' => 'img/technique/' . $name];
}

function signage_technique_save(mysqli $link, array $input, ?array $file): array
{
    $audience = (string) ($input['audience'] ?? '');
    if ($audience !== 'kids' && $audience !== 'adults') {
        return ['ok' => false, 'message' => 'Choose kids or adults.'];
    }
    $titleEn = trim((string) ($input['title_en'] ?? ''));
    $titleZh = trim((string) ($input['title_zh'] ?? ''));
    $descEn = trim((string) ($input['desc_en'] ?? ''));
    $descZh = trim((string) ($input['desc_zh'] ?? ''));
    $weekOf = trim((string) ($input['week_of'] ?? ''));
    if (signage_technique_chars($titleEn) > 120 || signage_technique_chars($titleZh) > 120) {
        return ['ok' => false, 'message' => 'Titles can be at most 120 characters.'];
    }
    if (signage_technique_chars($descEn) > 140 || signage_technique_chars($descZh) > 140) {
        return ['ok' => false, 'message' => 'Descriptions can be at most 140 characters.'];
    }
    if ($weekOf !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekOf)) {
        return ['ok' => false, 'message' => 'Week of needs a date.'];
    }
    if (!signage_technique_ensure($link)) {
        return ['ok' => false, 'message' => 'Could not prepare the technique table. Run migrations/add_signage_round3.sql.'];
    }
    $current = signage_technique_fetch($link);
    $previous = (string) ($current[$audience]['image'] ?? '');
    $stored = signage_technique_store_image($audience, $file ?? ['error' => UPLOAD_ERR_NO_FILE], $previous);
    if (!$stored['ok']) {
        return $stored;
    }
    $image = (string) $stored['image'];
    $videoId = (string) ($current[$audience]['videoId'] ?? '');
    if (array_key_exists('video_url', $input)) {
        $rawVideo = trim((string) $input['video_url']);
        $videoId = signage_youtube_id($rawVideo);
        if ($rawVideo !== '' && $videoId === '') {
            return ['ok' => false, 'message' => 'That does not look like a YouTube link.'];
        }
    }
    $sql = "INSERT INTO signage_technique (audience, title_en, title_zh, desc_en, desc_zh, image, video_id, week_of)
            VALUES (?, ?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))
            ON DUPLICATE KEY UPDATE
                title_en = VALUES(title_en),
                title_zh = VALUES(title_zh),
                desc_en = VALUES(desc_en),
                desc_zh = VALUES(desc_zh),
                image = VALUES(image),
                video_id = VALUES(video_id),
                week_of = VALUES(week_of)";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return ['ok' => false, 'message' => 'Could not save the technique.'];
    }
    mysqli_stmt_bind_param($stmt, 'ssssssss', $audience, $titleEn, $titleZh, $descEn, $descZh, $image, $videoId, $weekOf);
    $ok = mysqli_stmt_execute($stmt);
    $err = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    if (!$ok) {
        return ['ok' => false, 'message' => $err !== '' ? $err : 'Could not save the technique.'];
    }
    $rows = signage_technique_fetch($link);
    return ['ok' => true, 'technique' => $rows[$audience], 'all' => $rows];
}
