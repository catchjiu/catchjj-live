<?php

function getEventPaymentMethods()
{
    return ['Line Pay', 'Cash', 'Bank Transfer'];
}

function getEventBankTransferDetails()
{
    return [
        'bank_code' => '822',
        'bank_name' => 'CTBC Bank (China Trust)',
        'account_number' => '037-540606649',
        'account_name' => 'Xie Ming Jie - 謝明潔',
    ];
}

function eventRegistrationColumnExists($link, $column)
{
    if (!$link) {
        return false;
    }
    $column = mysqli_real_escape_string($link, $column);
    $result = @mysqli_query($link, "SHOW COLUMNS FROM event_registrations LIKE '{$column}'");
    return $result && mysqli_num_rows($result) > 0;
}

function ensureEventRegistrationPaymentColumns($link)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    if (!$link) {
        return;
    }

    $table_check = @mysqli_query($link, "SHOW TABLES LIKE 'event_registrations'");
    if (!$table_check || mysqli_num_rows($table_check) === 0) {
        return;
    }

    $columns = [
        'payment_method' => 'VARCHAR(50) NULL DEFAULT NULL',
        'last_five' => 'VARCHAR(5) NULL DEFAULT NULL',
        'payment_submitted_at' => 'DATETIME NULL DEFAULT NULL',
    ];
    foreach ($columns as $column => $definition) {
        if (!eventRegistrationColumnExists($link, $column)) {
            @mysqli_query($link, "ALTER TABLE event_registrations ADD COLUMN {$column} {$definition}");
        }
    }
}

/**
 * @return array{ok:bool,message?:string,payment_method:?string,last_five:?string}
 */
function validateEventPaymentSelection($payment_method, $last_five, $require_payment = true)
{
    $allowed = getEventPaymentMethods();
    $payment_method = trim((string) $payment_method);
    $last_five = trim((string) $last_five);

    if (!$require_payment && $payment_method === '') {
        return ['ok' => true, 'payment_method' => null, 'last_five' => null];
    }

    if (!in_array($payment_method, $allowed, true)) {
        return ['ok' => false, 'message' => 'Please select Line Pay, cash, or bank transfer.'];
    }

    if ($payment_method === 'Bank Transfer') {
        if ($last_five === '' || strlen($last_five) !== 5 || !ctype_digit($last_five)) {
            return ['ok' => false, 'message' => 'Please enter the last 5 digits of your transaction.'];
        }
        return ['ok' => true, 'payment_method' => $payment_method, 'last_five' => $last_five];
    }

    return ['ok' => true, 'payment_method' => $payment_method, 'last_five' => null];
}

function eventRegistrationSuccessMessage($payment_method)
{
    if ($payment_method === 'Cash') {
        return 'Registration successful! Please pay cash at the front desk.';
    }
    if ($payment_method === 'Bank Transfer') {
        return 'Registration successful! We will confirm your bank transfer using the last 5 digits you provided.';
    }
    if ($payment_method === 'Line Pay') {
        return 'Registration successful! We will confirm your Line Pay shortly.';
    }
    return 'Registration successful!';
}
