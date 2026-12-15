<?php

function ensureTrialMemberReferralColumns($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $table_check = mysqli_query($link, "SHOW TABLES LIKE 'trial_members'");
    if (!$table_check || mysqli_num_rows($table_check) === 0) {
        return;
    }

    $source_exists = false;
    $source_result = mysqli_query($link, "SHOW COLUMNS FROM trial_members LIKE 'source'");
    if ($source_result && mysqli_num_rows($source_result) > 0) {
        $source_exists = true;
    }

    $column_defs = [
        'referred_by_user_id' => $source_exists ? "INT NULL AFTER source" : "INT NULL",
        'referrer_name' => "VARCHAR(255) NULL",
    ];

    foreach ($column_defs as $column => $definition) {
        $result = mysqli_query($link, "SHOW COLUMNS FROM trial_members LIKE '$column'");
        if ($result && mysqli_num_rows($result) === 0) {
            mysqli_query($link, "ALTER TABLE trial_members ADD COLUMN $column $definition");
        }
    }

    ensureTrialMemberReferralSource($link);
}

function ensureTrialMemberReferralSource($link) {
    $result = mysqli_query($link, "SHOW COLUMNS FROM trial_members LIKE 'source'");
    if (!$result) {
        return;
    }
    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);
    if (!$row) {
        return;
    }

    $type = $row['Type'] ?? '';
    if (stripos($type, 'enum') === false) {
        return;
    }
    if (stripos($type, "'referral'") !== false) {
        return;
    }

    if (!preg_match("/^enum\\((.*)\\)$/i", $type, $matches)) {
        return;
    }

    $values = array_filter(array_map('trim', explode(',', $matches[1])));
    $values[] = "'referral'";
    $values = array_unique($values);
    $enum_sql = 'ENUM(' . implode(',', $values) . ')';

    mysqli_query(
        $link,
        "ALTER TABLE trial_members MODIFY COLUMN source $enum_sql NOT NULL DEFAULT 'website'"
    );
}

function createReferralTrialMember($link, array $data) {
    ensureTrialMemberReferralColumns($link);

    $name_parts = explode(' ', trim($data['name']), 2);
    $first_name = $name_parts[0];
    $last_name = $name_parts[1] ?? '';

    $age = (int)$data['age'];
    $member_type = ($age > 0 && $age < 16) ? 'child' : 'adult';

    $referrer_name = trim($data['referrer_name'] ?? '');
    $referrer_id = (int)($data['referrer_user_id'] ?? 0);
    $notes = sprintf(
        'Member referral submitted by %s (member #%d).',
        $referrer_name !== '' ? $referrer_name : 'Unknown member',
        $referrer_id
    );

    $sql = "INSERT INTO trial_members
        (first_name, last_name, email, phone_number, age, line_id, member_type, language, status, source, notes, referred_by_user_id, referrer_name)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'referral', ?, ?, ?)";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return ['success' => false, 'message' => 'Database error.'];
    }

    $email = $data['email'];
    $phone = $data['phone'];
    $line_id = $data['line_id'] ?? '';
    $member_type_val = $member_type;
    $language = $data['language'];
    $referrer_name_val = $referrer_name;

    mysqli_stmt_bind_param(
        $stmt,
        'ssssissssis',
        $first_name,
        $last_name,
        $email,
        $phone,
        $age,
        $line_id,
        $member_type_val,
        $language,
        $notes,
        $referrer_id,
        $referrer_name_val
    );

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_error($link);
        mysqli_stmt_close($stmt);
        error_log('Referral trial member insert failed: ' . $error);
        return ['success' => false, 'message' => 'Could not save referral. Please try again.'];
    }

    $id = mysqli_insert_id($link);
    mysqli_stmt_close($stmt);

    return [
        'success' => true,
        'id' => $id,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'member_type' => $member_type,
        'notes' => $notes,
    ];
}

function sendReferralAdminEmail(array $friend, array $referrer) {
    $friend_name = trim(($friend['first_name'] ?? '') . ' ' . ($friend['last_name'] ?? ''));
    $referrer_name = $referrer['name'] ?? 'Unknown member';
    $referrer_id = (int)($referrer['user_id'] ?? 0);

    $to = 'catchjiujitsu@gmail.com';
    $subject = 'New Member Referral - ' . $friend_name;

    $message_body = "New Member Referral\n\n"
        . "Referred by:\n"
        . "- Name: {$referrer_name}\n"
        . "- Member ID: {$referrer_id}\n\n"
        . "Friend details:\n"
        . "- Name: {$friend_name}\n"
        . "- Age: " . ($friend['age'] ?? '') . "\n"
        . "- Phone: " . ($friend['phone'] ?? '') . "\n"
        . "- Email: " . ($friend['email'] ?? '') . "\n"
        . "- Line ID: " . ($friend['line_id'] ?? '') . "\n"
        . "- Language: " . (($friend['language'] ?? 'en') === 'zh' ? 'Chinese' : 'English') . "\n\n"
        . "Submitted: " . date('Y-m-d H:i:s') . "\n\n"
        . "This record is in Trial Members with source \"referral\".\n";

    $headers = "From: info@catchjj.com\r\n";
    $headers .= "Reply-To: " . ($friend['email'] ?? 'info@catchjj.com') . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    return mail($to, $subject, $message_body, $headers);
}
