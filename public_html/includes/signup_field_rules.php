<?php
declare(strict_types=1);

require_once __DIR__ . '/trial_time.php';

function signup_allowed_belts(): array
{
    return ['White', 'Yellow', 'Orange', 'Green', 'Blue', 'Grey', 'Purple', 'Brown', 'Black'];
}

function signup_normalize_belt(?string $belt): string
{
    $belt = trim((string) $belt);
    return in_array($belt, signup_allowed_belts(), true) ? $belt : 'White';
}

function signup_normalize_member_type(?string $type): string
{
    $type = strtolower(trim((string) $type));
    return in_array($type, ['child', 'adult'], true) ? $type : '';
}

/**
 * Shared required-field checks for member and trial signup.
 *
 * @return list<string>
 */
function signup_collect_common_errors(array $data, string $lang = 'en', bool $addressAsCity = false): array
{
    $zh = $lang === 'zh';
    $errors = [];
    if (trim((string) ($data['first_name'] ?? '')) === '') {
        $errors[] = $zh ? '請輸入名字。' : 'First name is required.';
    }
    if (trim((string) ($data['last_name'] ?? '')) === '') {
        $errors[] = $zh ? '請輸入姓氏。' : 'Last name is required.';
    }
    $email = trim((string) ($data['email'] ?? ''));
    if ($email === '') {
        $errors[] = $zh ? '請輸入電子郵件。' : 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = $zh ? '電子郵件格式無效。' : 'Invalid email format.';
    }
    $password = (string) ($data['password'] ?? '');
    $confirm = (string) ($data['confirm_password'] ?? $data['confirm-password'] ?? '');
    if ($password === '') {
        $errors[] = $zh ? '請輸入密碼。' : 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = $zh ? '密碼至少需要 6 個字元。' : 'Password must have at least 6 characters.';
    } elseif ($confirm === '' || !hash_equals($password, $confirm)) {
        $errors[] = $zh ? '兩次輸入的密碼不一致。' : 'Password confirmation does not match.';
    }
    if (trim((string) ($data['dob'] ?? '')) === '') {
        $errors[] = $zh ? '請輸入出生日期。' : 'Date of birth is required.';
    }
    $gender = strtolower(trim((string) ($data['gender'] ?? '')));
    if (!in_array($gender, ['male', 'female'], true)) {
        $errors[] = $zh ? '請選擇性別。' : 'Please select a valid gender.';
    }
    if (signup_normalize_member_type((string) ($data['member_type'] ?? '')) === '') {
        $errors[] = $zh ? '請選擇課程類型。' : 'Member type is required.';
    }
    $phone = trim((string) ($data['phone'] ?? $data['phone_number'] ?? ''));
    if ($phone === '') {
        $errors[] = $zh ? '請輸入電話。' : 'Phone is required.';
    } elseif (!signup_phone_is_valid($phone)) {
        $errors[] = $zh ? '電話格式無效（最多 20 字，僅數字、空格、+、-）。' : 'Phone must be at most 20 characters and may only include digits, spaces, + and -.';
    }
    if (trim((string) ($data['line_id'] ?? '')) === '') {
        $errors[] = $zh ? '請輸入 LINE ID。' : 'LINE ID is required.';
    }
    $address = trim((string) ($data['address'] ?? ''));
    if ($address === '') {
        $errors[] = $addressAsCity
            ? ($zh ? '請輸入居住城市。' : 'City of residence is required.')
            : ($zh ? '請輸入地址。' : 'Address is required.');
    } elseif ($addressAsCity) {
        $len = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
        if ($len > 100) {
            $errors[] = $zh ? '居住城市最多 100 個字。' : 'City of residence must be at most 100 characters.';
        }
    }
    if (empty($data['waiver_acceptance'])) {
        $errors[] = $zh ? '您必須接受免責聲明才能繼續。' : 'You must accept the waiver to continue.';
    }
    return $errors;
}

function signup_phone_is_valid(string $phone): bool
{
    $phone = trim($phone);
    if ($phone === '' || strlen($phone) > 20) {
        return false;
    }
    if (!preg_match('/^[0-9+ \-]+$/', $phone)) {
        return false;
    }
    return (bool) preg_match('/[0-9]/', $phone);
}

function signup_age_from_dob(string $dob): ?int
{
    try {
        $born = new DateTimeImmutable($dob, trial_taipei_tz());
        return (int) $born->diff(trial_now())->y;
    } catch (Exception $e) {
        return null;
    }
}
