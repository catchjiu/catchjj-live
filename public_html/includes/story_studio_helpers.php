<?php
/**
 * Catch Story Studio — website timetable + gym photo library.
 */

require_once __DIR__ . '/class_type_helpers.php';

function storyStudioRequireAdmin(): array
{
    require_once __DIR__ . '/../session_manager.php';
    ensureSessionStarted();

    $role = $_SESSION['role'] ?? '';
    $ok = !empty($_SESSION['admin_loggedin'])
        && $_SESSION['admin_loggedin'] === true
        && $role === 'admin';

    if (!$ok) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Admin only']);
        exit;
    }

    return [
        'id'   => (int)($_SESSION['id'] ?? 0),
        'role' => $role,
    ];
}

function storyStudioWeekMonday(): DateTime
{
    $now = new DateTime('now', new DateTimeZone('Asia/Taipei'));
    $dow = (int) $now->format('N'); // 1 = Monday
    $monday = (clone $now)->modify('-' . ($dow - 1) . ' days');
    $monday->setTime(12, 0, 0);
    return $monday;
}

function storyStudioEnsureLibraryTable($link): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS story_library_photos (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        filename VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) NOT NULL DEFAULT '',
        mime VARCHAR(64) NOT NULL DEFAULT 'image/jpeg',
        created_by INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    mysqli_query($link, $sql);
    $ready = true;
}

function storyStudioUploadDir(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'story-library';
}

function storyStudioPublicPath(string $filename): string
{
    return 'uploads/story-library/' . ltrim($filename, '/');
}

function storyStudioClassLine(array $row): string
{
    $discipline = homepage_schedule_discipline_meta($row);
    $badge = strtoupper((string) ($discipline['badge'] ?? 'GI'));
    if ($badge === 'GI') {
        $disc = 'Gi';
    } elseif ($badge === 'NO-GI') {
        $disc = 'No-Gi';
    } else {
        $disc = ucfirst(strtolower($badge));
    }

    $ageMeta = homepage_schedule_age_category_meta($row, 'en');
    $ageCat = (string) ($ageMeta['label'] ?? 'Adult');
    $ageLabel = homepage_schedule_row_age_label($row, 'en');
    $ageLabel = trim(str_replace([' years', '歲', '岁'], '', (string) $ageLabel));
    $ageLabel = str_replace('-', '–', $ageLabel);

    $parts = [$disc, $ageCat];
    if ($ageLabel !== '' && !preg_match('/all ages|全齡/iu', $ageLabel)) {
        $parts[] = $ageLabel;
    } elseif (preg_match('/all ages|全齡/iu', $ageLabel)) {
        $parts[] = 'All ages';
    }

    return implode('  ·  ', $parts);
}

function storyStudioPosterSchedule($link): array
{
    $rows = homepage_fetch_schedule_classes($link);
    $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    $schedule = [];
    foreach ($days as $day) {
        $schedule[$day] = [];
    }

    foreach ($rows as $row) {
        $day = strtolower(homepage_schedule_normalize_day((string) ($row['day_of_week'] ?? '')));
        if (!isset($schedule[$day])) {
            continue;
        }
        $start = substr((string) ($row['start_time'] ?? ''), 0, 5);
        $schedule[$day][] = [
            'time'  => $start,
            'title' => strtoupper(trim((string) ($row['name'] ?? ''))),
            'zh'    => trim((string) ($row['name_zh'] ?? '')),
            'line'  => storyStudioClassLine($row),
        ];
    }

    return $schedule;
}

function storyStudioLibraryList($link): array
{
    storyStudioEnsureLibraryTable($link);
    $photos = [];
    $res = mysqli_query($link, 'SELECT id, filename, original_name, created_at FROM story_library_photos ORDER BY id ASC');
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $photos[] = [
                'id'            => (int) $row['id'],
                'filename'      => $row['filename'],
                'original_name' => $row['original_name'],
                'path'          => storyStudioPublicPath($row['filename']),
                'url'           => app_url(storyStudioPublicPath($row['filename'])),
                'created_at'    => $row['created_at'],
            ];
        }
        mysqli_free_result($res);
    }
    return $photos;
}

function storyStudioLibraryGet($link, int $id): ?array
{
    storyStudioEnsureLibraryTable($link);
    $stmt = mysqli_prepare($link, 'SELECT id, filename, original_name FROM story_library_photos WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function storyStudioSafeExtension(string $mime): ?string
{
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    return $map[$mime] ?? null;
}

function storyStudioUploadedFileList($field = 'photo'): array
{
    $files = [];
    $keys = $field === 'photo' ? array_keys($_FILES) : [$field];
    foreach ($keys as $key) {
        if (empty($_FILES[$key])) {
            continue;
        }
        $f = $_FILES[$key];
        if (!isset($f['name'])) {
            continue;
        }
        if (!is_array($f['name'])) {
            $files[] = $f;
            continue;
        }
        foreach ($f['name'] as $i => $name) {
            $files[] = [
                'name'     => $f['name'][$i] ?? $name,
                'type'     => $f['type'][$i] ?? '',
                'tmp_name' => $f['tmp_name'][$i] ?? '',
                'error'    => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $f['size'][$i] ?? 0,
            ];
        }
    }
    return $files;
}

function storyStudioLibraryAdd($link, array $file, int $userId): array
{
    storyStudioEnsureLibraryTable($link);

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new Exception('Photo is too large for the server');
        }
        throw new Exception('Upload failed (code ' . $err . ')');
    }
    if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
        throw new Exception('Photo must be under 10MB');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $info = @getimagesize($tmp);
    if (!$info || empty($info['mime'])) {
        throw new Exception('Not a valid image');
    }
    $ext = storyStudioSafeExtension($info['mime']);
    if (!$ext) {
        throw new Exception('Use JPG, PNG, or WebP');
    }

    $dir = storyStudioUploadDir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new Exception('Could not create photo library folder');
    }

    $filename = 'lib-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmp, $dest)) {
        throw new Exception('Could not save photo');
    }

    $original = basename((string) ($file['name'] ?? $filename));
    $mime = $info['mime'];
    $stmt = mysqli_prepare(
        $link,
        'INSERT INTO story_library_photos (filename, original_name, mime, created_by) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'sssi', $filename, $original, $mime, $userId);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_insert_id($link);
    mysqli_stmt_close($stmt);

    return [
        'id'            => $id,
        'filename'      => $filename,
        'original_name' => $original,
        'path'          => storyStudioPublicPath($filename),
        'url'           => app_url(storyStudioPublicPath($filename)),
    ];
}

function storyStudioLibraryDelete($link, int $id): bool
{
    $row = storyStudioLibraryGet($link, $id);
    if (!$row) {
        return false;
    }

    $stmt = mysqli_prepare($link, 'DELETE FROM story_library_photos WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $path = storyStudioUploadDir() . DIRECTORY_SEPARATOR . $row['filename'];
    if (is_file($path)) {
        @unlink($path);
    }
    return true;
}
