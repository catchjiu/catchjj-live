<?php
/** Pull an 11-character YouTube video ID out of a pasted link (or a bare ID). '' = none/invalid. */
function signage_youtube_id(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $raw)) {
        return $raw;
    }
    $patterns = [
        '#youtu\.be/([A-Za-z0-9_-]{11})#i',
        '#youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)([A-Za-z0-9_-]{11})#i',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $raw, $m)) {
            return $m[1];
        }
    }
    return '';
}
