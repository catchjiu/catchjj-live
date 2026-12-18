<?php
/**
 * Training gear shop — products, sizes/stock, and desk orders.
 * Members order from the dashboard. Guests order from the public page.
 * Staff fulfill both in the member-update app.
 */

function ensureGearShopTables($link)
{
    static $ready = false;
    if ($ready || !$link) {
        return;
    }

    $statements = [
        "CREATE TABLE IF NOT EXISTS gear_products (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(160) NOT NULL,
            name_zh VARCHAR(160) NOT NULL DEFAULT '',
            blurb VARCHAR(400) NOT NULL DEFAULT '',
            blurb_zh VARCHAR(400) NOT NULL DEFAULT '',
            description TEXT NULL,
            description_zh TEXT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0,
            price_shorts DECIMAL(10,2) NOT NULL DEFAULT 0,
            image_url VARCHAR(500) NOT NULL DEFAULT '',
            catalog VARCHAR(20) NOT NULL DEFAULT 'gear',
            comp_legal TINYINT(1) NOT NULL DEFAULT 0,
            tags VARCHAR(160) NOT NULL DEFAULT '',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_gear_products_active (is_active, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS gear_variants (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id INT UNSIGNED NOT NULL,
            size_label VARCHAR(40) NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_gear_variants_product (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS gear_orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NULL,
            guest_english_name VARCHAR(80) NOT NULL DEFAULT '',
            guest_chinese_name VARCHAR(80) NOT NULL DEFAULT '',
            guest_phone VARCHAR(40) NOT NULL DEFAULT '',
            guest_phone_key VARCHAR(20) NOT NULL DEFAULT '',
            guest_line_id VARCHAR(80) NOT NULL DEFAULT '',
            guest_email VARCHAR(160) NOT NULL DEFAULT '',
            status ENUM('new','paid','done','cancelled') NOT NULL DEFAULT 'new',
            payment_method ENUM('cash','bank_transfer') NOT NULL,
            catalog VARCHAR(20) NOT NULL DEFAULT 'gear',
            last_five VARCHAR(5) NULL,
            total DECIMAL(10,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            paid_at DATETIME NULL,
            completed_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_gear_orders_status (status, created_at),
            KEY idx_gear_orders_user (user_id, created_at),
            KEY idx_gear_orders_guest_phone (guest_phone_key, last_five)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS gear_order_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NULL,
            variant_id INT UNSIGNED NULL,
            product_name VARCHAR(160) NOT NULL,
            product_name_zh VARCHAR(160) NOT NULL DEFAULT '',
            size_label VARCHAR(40) NOT NULL DEFAULT '',
            qty INT NOT NULL DEFAULT 1,
            unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_gear_items_order (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $sql) {
        if (!mysqli_query($link, $sql)) {
            throw new Exception('Could not prepare the gear shop.');
        }
    }
    gearShopEnsureGuestColumns($link);
    gearShopEnsureCatalogColumn($link);
    gearShopEnsureCompLegalColumn($link);
    gearShopEnsureTagsColumn($link);
    gearShopEnsureShortsPriceColumn($link);
    $ready = true;
}

function gearShopEnsureShortsPriceColumn($link)
{
    $exists = mysqli_query($link, "SHOW COLUMNS FROM gear_products LIKE 'price_shorts'");
    if ($exists && mysqli_num_rows($exists) > 0) {
        return;
    }
    if (!mysqli_query($link, "ALTER TABLE gear_products ADD COLUMN price_shorts DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER price")) {
        throw new Exception('Could not prepare the gear shop.');
    }
}

function gearShopEnsureTagsColumn($link)
{
    $exists = mysqli_query($link, "SHOW COLUMNS FROM gear_products LIKE 'tags'");
    if ($exists && mysqli_num_rows($exists) > 0) {
        return;
    }
    if (!mysqli_query($link, "ALTER TABLE gear_products ADD COLUMN tags VARCHAR(160) NOT NULL DEFAULT '' AFTER comp_legal")) {
        throw new Exception('Could not prepare the gear shop.');
    }
}

function gearShopNormalizeTags($value)
{
    $allowed = ['peanut', 'shorts', 'rashguard', 'white', 'grey', 'blue', 'purple', 'brown', 'black'];
    $parts = is_array($value) ? $value : preg_split('/[,|]/', (string) $value);
    $out = [];
    foreach ($parts as $part) {
        $key = strtolower(trim((string) $part));
        $key = str_replace([' ', '-', '_'], '', $key);
        if ($key === 'gray') {
            $key = 'grey';
        }
        if ($key === 'rashguard' || $key === 'rash') {
            $key = 'rashguard';
        }
        if (!in_array($key, $allowed, true) || in_array($key, $out, true)) {
            continue;
        }
        $out[] = $key;
    }
    return $out;
}

function gearShopEnsureCompLegalColumn($link)
{
    $exists = mysqli_query($link, "SHOW COLUMNS FROM gear_products LIKE 'comp_legal'");
    if ($exists && mysqli_num_rows($exists) > 0) {
        return;
    }
    if (!mysqli_query($link, "ALTER TABLE gear_products ADD COLUMN comp_legal TINYINT(1) NOT NULL DEFAULT 0 AFTER catalog")) {
        throw new Exception('Could not prepare the gear shop.');
    }
}

function gearShopNormalizeCatalog($catalog)
{
    return $catalog === 'preorder' ? 'preorder' : 'gear';
}

function gearShopEnsureCatalogColumn($link)
{
    foreach (['gear_products', 'gear_orders'] as $table) {
        $exists = mysqli_query($link, "SHOW COLUMNS FROM {$table} LIKE 'catalog'");
        if ($exists && mysqli_num_rows($exists) > 0) {
            continue;
        }
        if (!mysqli_query($link, "ALTER TABLE {$table} ADD COLUMN catalog VARCHAR(20) NOT NULL DEFAULT 'gear'")) {
            throw new Exception('Could not prepare the gear shop.');
        }
    }
}

function gearShopEnsureGuestColumns($link)
{
    $user = mysqli_query($link, "SHOW COLUMNS FROM gear_orders LIKE 'user_id'");
    $userRow = $user ? mysqli_fetch_assoc($user) : null;
    if ($userRow && strtoupper((string) $userRow['Null']) === 'NO') {
        if (!mysqli_query($link, "ALTER TABLE gear_orders MODIFY COLUMN user_id INT UNSIGNED NULL")) {
            throw new Exception('Could not prepare the gear shop.');
        }
    }

    $columns = [
        'guest_english_name' => "VARCHAR(80) NOT NULL DEFAULT '' AFTER user_id",
        'guest_chinese_name' => "VARCHAR(80) NOT NULL DEFAULT '' AFTER guest_english_name",
        'guest_phone' => "VARCHAR(40) NOT NULL DEFAULT '' AFTER guest_chinese_name",
        'guest_phone_key' => "VARCHAR(20) NOT NULL DEFAULT '' AFTER guest_phone",
        'guest_line_id' => "VARCHAR(80) NOT NULL DEFAULT '' AFTER guest_phone_key",
        'guest_email' => "VARCHAR(160) NOT NULL DEFAULT '' AFTER guest_line_id",
    ];
    foreach ($columns as $name => $definition) {
        $exists = mysqli_query($link, "SHOW COLUMNS FROM gear_orders LIKE '" . $name . "'");
        if ($exists && mysqli_num_rows($exists) > 0) {
            continue;
        }
        if (!mysqli_query($link, "ALTER TABLE gear_orders ADD COLUMN {$name} {$definition}")) {
            throw new Exception('Could not prepare the gear shop.');
        }
    }

    $hasGuestIndex = false;
    $index = mysqli_query($link, "SHOW INDEX FROM gear_orders");
    if ($index) {
        while ($indexRow = mysqli_fetch_assoc($index)) {
            if (($indexRow['Key_name'] ?? '') === 'idx_gear_orders_guest_phone') {
                $hasGuestIndex = true;
                break;
            }
        }
    }
    if (!$hasGuestIndex) {
        mysqli_query($link, "ALTER TABLE gear_orders ADD KEY idx_gear_orders_guest_phone (guest_phone_key, last_five)");
    }
}

function gearShopIsStaff()
{
    ensureSessionStarted();
    $role = $_SESSION['role'] ?? '';
    return !empty($_SESSION['admin_loggedin'])
        && $_SESSION['admin_loggedin'] === true
        && $role === 'admin';
}

function gearShopMemberId()
{
    ensureSessionStarted();
    if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        return 0;
    }
    if (!empty($_SESSION['view_as_user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
        return (int) $_SESSION['view_as_user_id'];
    }
    return (int) ($_SESSION['id'] ?? 0);
}

function gearShopFail($error, $message)
{
    return ['ok' => false, 'error' => $error, 'message' => $message];
}

function gearShopPublicImage($stored)
{
    $stored = trim((string) $stored);
    if ($stored === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $stored) || str_starts_with($stored, '//')) {
        return $stored;
    }
    return app_path('/' . ltrim($stored, '/'));
}

function gearShopBankDetails()
{
    return [
        'bank_code' => '808',
        'bank_name' => 'E.SUN Bank',
        'account_number' => '0152968348025',
    ];
}

function gearShopClip($value, $max)
{
    $value = trim((string) $value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function gearShopFetchProducts($link, $activeOnly, $catalog = null)
{
    $sql = "SELECT id, name, name_zh, blurb, blurb_zh, description, description_zh, price, price_shorts, image_url, is_active, sort_order, catalog, comp_legal, tags
            FROM gear_products";
    $where = [];
    if ($activeOnly) {
        $where[] = 'is_active = 1';
    }
    if ($catalog !== null) {
        $where[] = "catalog = '" . gearShopNormalizeCatalog($catalog) . "'";
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";
    $result = mysqli_query($link, $sql);
    if (!$result) {
        throw new Exception('Could not load products.');
    }

    $products = [];
    $ids = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $id = (int) $row['id'];
        $ids[] = $id;
        $products[$id] = [
            'id' => $id,
            'name' => $row['name'],
            'name_zh' => $row['name_zh'],
            'blurb' => $row['blurb'],
            'blurb_zh' => $row['blurb_zh'],
            'description' => (string) ($row['description'] ?? ''),
            'description_zh' => (string) ($row['description_zh'] ?? ''),
            'price' => (float) $row['price'],
            'price_shorts' => (float) ($row['price_shorts'] ?? 0),
            'image_url' => $row['image_url'],
            'image_src' => gearShopPublicImage($row['image_url']),
            'catalog' => gearShopNormalizeCatalog($row['catalog'] ?? 'gear'),
            'comp_legal' => (int) ($row['comp_legal'] ?? 0) === 1,
            'tags' => gearShopNormalizeTags($row['tags'] ?? ''),
            'is_active' => (int) $row['is_active'] === 1,
            'sort_order' => (int) $row['sort_order'],
            'sizes' => [],
        ];
    }

    if (!$ids) {
        return [];
    }

    $idList = implode(',', array_map('intval', $ids));
    $sizeResult = mysqli_query(
        $link,
        "SELECT id, product_id, size_label, stock, sort_order
         FROM gear_variants
         WHERE product_id IN ($idList)
         ORDER BY sort_order ASC, id ASC"
    );
    if (!$sizeResult) {
        throw new Exception('Could not load sizes.');
    }
    while ($size = mysqli_fetch_assoc($sizeResult)) {
        $productId = (int) $size['product_id'];
        if (!isset($products[$productId])) {
            continue;
        }
        $stock = (int) $size['stock'];
        $products[$productId]['sizes'][] = [
            'id' => (int) $size['id'],
            'label' => $size['size_label'],
            'stock' => $stock,
            'in_stock' => $stock > 0,
        ];
    }

    return array_values($products);
}

function gearShopCounts($link)
{
    $newCount = 0;
    $paidCount = 0;
    $result = mysqli_query(
        $link,
        "SELECT
            SUM(status = 'new') AS new_count,
            SUM(status = 'paid') AS paid_count
         FROM gear_orders"
    );
    if ($result && ($row = mysqli_fetch_assoc($result))) {
        $newCount = (int) ($row['new_count'] ?? 0);
        $paidCount = (int) ($row['paid_count'] ?? 0);
    }
    return [
        'new_count' => $newCount,
        'paid_count' => $paidCount,
        'open_count' => $newCount + $paidCount,
    ];
}

function gearShopAttachItems($link, array $orders)
{
    if (!$orders) {
        return [];
    }
    $ids = array_map(function ($order) {
        return (int) $order['id'];
    }, $orders);
    $idList = implode(',', $ids);
    $result = mysqli_query(
        $link,
        "SELECT i.order_id, i.product_id, i.variant_id, i.product_name, i.product_name_zh,
                i.size_label, i.qty, i.unit_price, p.image_url
         FROM gear_order_items i
         LEFT JOIN gear_products p ON p.id = i.product_id
         WHERE i.order_id IN ($idList)
         ORDER BY i.id ASC"
    );
    $byOrder = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $orderId = (int) $row['order_id'];
            $byOrder[$orderId][] = [
                'product_id' => $row['product_id'] !== null ? (int) $row['product_id'] : null,
                'variant_id' => $row['variant_id'] !== null ? (int) $row['variant_id'] : null,
                'product_name' => $row['product_name'],
                'product_name_zh' => $row['product_name_zh'],
                'size_label' => $row['size_label'],
                'qty' => (int) $row['qty'],
                'unit_price' => (float) $row['unit_price'],
                'image_src' => gearShopPublicImage($row['image_url'] ?? ''),
            ];
        }
    }
    foreach ($orders as &$order) {
        $order['items'] = $byOrder[(int) $order['id']] ?? [];
    }
    unset($order);
    return $orders;
}

function gearShopOrderSelect()
{
    return "SELECT o.id, o.user_id, o.status, o.payment_method, o.catalog, o.last_five, o.total,
                   o.created_at, o.paid_at, o.completed_at,
                   o.guest_english_name, o.guest_chinese_name, o.guest_phone, o.guest_line_id, o.guest_email,
                   u.first_name, u.last_name, u.nickname, u.email, u.phone_number
            FROM gear_orders o
            LEFT JOIN users u ON u.id = o.user_id";
}

function gearShopRowsToOrders($link, $result)
{
    $orders = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $orders[] = gearShopMapOrder($row);
        }
    }
    return gearShopAttachItems($link, $orders);
}

function gearShopMapOrder(array $row)
{
    $userId = ($row['user_id'] === null || $row['user_id'] === '') ? 0 : (int) $row['user_id'];
    $isGuest = $userId <= 0;
    $chinese = trim((string) ($row['guest_chinese_name'] ?? ''));
    $lineId = trim((string) ($row['guest_line_id'] ?? ''));
    $guestEmail = trim((string) ($row['guest_email'] ?? ''));
    if ($isGuest) {
        $english = trim((string) ($row['guest_english_name'] ?? ''));
        $name = $english !== '' ? $english : ($chinese !== '' ? $chinese : 'Guest');
        $nickname = ($english !== '' && $chinese !== '' && $chinese !== $english) ? $chinese : '';
        $phone = trim((string) ($row['guest_phone'] ?? ''));
    } else {
        $legal = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $nickname = trim((string) ($row['nickname'] ?? ''));
        $email = trim((string) ($row['email'] ?? ''));
        $name = $legal !== '' ? $legal : ($email !== '' ? $email : ('Member ' . $userId));
        $phone = trim((string) ($row['phone_number'] ?? ''));
        $chinese = '';
        $lineId = '';
        $guestEmail = '';
    }
    return [
        'id' => (int) $row['id'],
        'user_id' => $userId,
        'is_guest' => $isGuest,
        'status' => $row['status'],
        'payment_method' => $row['payment_method'],
        'catalog' => gearShopNormalizeCatalog($row['catalog'] ?? 'gear'),
        'last_five' => $row['last_five'] ?? '',
        'total' => (float) $row['total'],
        'created_at' => $row['created_at'],
        'paid_at' => $row['paid_at'],
        'completed_at' => $row['completed_at'],
        'member_name' => $name,
        'nickname' => $nickname,
        'chinese_name' => $chinese,
        'phone' => $phone,
        'line_id' => $lineId,
        'email' => $guestEmail,
        'items' => [],
    ];
}

function gearShopFetchOrders($link, $userId = null, $includeDone = true, $catalog = null)
{
    $sql = gearShopOrderSelect() . " WHERE o.status <> 'cancelled'";
    if ($userId !== null) {
        $sql .= " AND o.user_id = " . (int) $userId;
    } elseif (!$includeDone) {
        $sql .= " AND o.status IN ('new','paid')";
    }
    if ($catalog !== null) {
        $sql .= " AND o.catalog = '" . gearShopNormalizeCatalog($catalog) . "'";
    }
    $sql .= " ORDER BY FIELD(o.status, 'new', 'paid', 'done'), o.created_at DESC";
    if ($userId === null) {
        $sql .= " LIMIT 80";
    } else {
        $sql .= " LIMIT 20";
    }
    $result = mysqli_query($link, $sql);
    if (!$result) {
        throw new Exception('Could not load orders.');
    }
    return gearShopRowsToOrders($link, $result);
}

function gearShopFetchOrderById($link, $orderId)
{
    $orderId = (int) $orderId;
    $stmt = mysqli_prepare($link, gearShopOrderSelect() . " WHERE o.id = ? LIMIT 1");
    if (!$stmt) {
        throw new Exception(mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $orders = gearShopRowsToOrders($link, mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $orders[0] ?? null;
}

function gearShopPhoneKey($phone)
{
    $digits = preg_replace('/\D/', '', (string) $phone);
    if (str_starts_with($digits, '886')) {
        $rest = substr($digits, 3);
        $digits = ($rest !== '' && $rest[0] !== '0') ? ('0' . $rest) : $rest;
    }
    return $digits;
}

function gearShopGuestContact(array $input)
{
    if (trim((string) ($input['website'] ?? '')) !== '') {
        return gearShopFail('unavailable', 'This item is no longer available.');
    }
    $english = gearShopClip($input['english_name'] ?? '', 80);
    $chinese = gearShopClip($input['chinese_name'] ?? '', 80);
    $phone = gearShopClip($input['phone'] ?? '', 40);
    $phoneKey = gearShopPhoneKey($phone);
    $line = gearShopClip($input['line_id'] ?? '', 80);
    $email = gearShopClip($input['email'] ?? '', 160);

    if ($english === '' && $chinese === '') {
        return gearShopFail('name', 'Add an English or Chinese name.');
    }
    if (strlen($phoneKey) < 8 || strlen($phoneKey) > 20) {
        return gearShopFail('phone', 'Enter a phone number.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return gearShopFail('email', 'Enter a valid email or leave it blank.');
    }
    return [
        'ok' => true,
        'english_name' => $english,
        'chinese_name' => $chinese,
        'phone' => $phone,
        'phone_key' => $phoneKey,
        'line_id' => $line,
        'email' => $email,
    ];
}

function gearShopGuestRecentCount($link, $phoneKey)
{
    $stmt = mysqli_prepare(
        $link,
        "SELECT COUNT(*) AS n FROM gear_orders WHERE guest_phone_key = ? AND created_at > (NOW() - INTERVAL 1 HOUR)"
    );
    if (!$stmt) {
        throw new Exception(mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 's', $phoneKey);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (int) ($row['n'] ?? 0);
}

function gearShopGuestOrders($link, $phone, $lastFive, $catalog = null)
{
    $phoneKey = gearShopPhoneKey($phone);
    $lastFive = preg_replace('/\D/', '', (string) $lastFive);
    if (strlen($phoneKey) < 8 || strlen($lastFive) !== 5) {
        return [];
    }
    $catalogSql = '';
    if ($catalog !== null) {
        $catalogSql = " AND o.catalog = '" . gearShopNormalizeCatalog($catalog) . "'";
    }
    $stmt = mysqli_prepare(
        $link,
        gearShopOrderSelect() . " WHERE o.guest_phone_key = ? AND o.last_five = ? AND o.status <> 'cancelled'{$catalogSql}
         ORDER BY o.created_at DESC LIMIT 10"
    );
    if (!$stmt) {
        throw new Exception(mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'ss', $phoneKey, $lastFive);
    mysqli_stmt_execute($stmt);
    $orders = gearShopRowsToOrders($link, mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $orders;
}

function gearShopLookupGuestOrders($link, $phone, $lastFive, $catalog = null)
{
    $orders = gearShopGuestOrders($link, $phone, $lastFive, $catalog);
    if (!$orders) {
        return gearShopFail('not_found', 'No order found.');
    }
    return ['ok' => true, 'orders' => $orders];
}

function gearShopNormalizeLines(array $input)
{
    $raw = $input['items'] ?? null;
    if (!is_array($raw)) {
        return [[
            'product_id' => (int) ($input['product_id'] ?? 0),
            'variant_id' => (int) ($input['variant_id'] ?? 0),
            'qty' => (int) ($input['qty'] ?? 1),
        ]];
    }
    $merged = [];
    foreach ($raw as $line) {
        if (!is_array($line)) {
            continue;
        }
        $productId = (int) ($line['product_id'] ?? 0);
        $variantId = (int) ($line['variant_id'] ?? 0);
        $qty = (int) ($line['qty'] ?? 0);
        if ($productId <= 0 || $variantId <= 0 || $qty < 1) {
            continue;
        }
        $key = $productId . ':' . $variantId;
        if (!isset($merged[$key])) {
            $merged[$key] = ['product_id' => $productId, 'variant_id' => $variantId, 'qty' => 0];
        }
        $merged[$key]['qty'] += $qty;
    }
    $lines = array_values($merged);
    usort($lines, function ($a, $b) {
        return $a['variant_id'] <=> $b['variant_id'];
    });
    return $lines;
}

function gearShopPreorderSizeLabel($group, $size)
{
    $charts = [
        'male' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
        'female' => ['XS', 'S', 'M', 'L', 'XL'],
        'kids' => ['XS', 'S', 'M', 'L', 'XL'],
    ];
    $names = [
        'male' => 'Male adult',
        'female' => 'Female adult',
        'kids' => 'Kids',
    ];
    $group = strtolower(trim((string) $group));
    $size = strtoupper(trim((string) $size));
    if (!isset($charts[$group]) || !in_array($size, $charts[$group], true)) {
        return '';
    }
    return $names[$group] . ' ' . $size;
}

function gearShopPreorderLines(array $input)
{
    $raw = $input['items'] ?? null;
    if (!is_array($raw)) {
        $raw = [[
            'product_id' => $input['product_id'] ?? 0,
            'size_group' => $input['size_group'] ?? '',
            'size' => $input['size'] ?? ($input['size_label'] ?? ''),
            'qty' => $input['qty'] ?? 1,
            'piece' => $input['piece'] ?? '',
        ]];
    }
    $merged = [];
    foreach ($raw as $line) {
        if (!is_array($line)) {
            continue;
        }
        $productId = (int) ($line['product_id'] ?? 0);
        $label = gearShopPreorderSizeLabel($line['size_group'] ?? '', $line['size'] ?? ($line['size_label'] ?? ''));
        $qty = (int) ($line['qty'] ?? 0);
        $piece = strtolower(trim((string) ($line['piece'] ?? '')));
        if ($piece !== 'rashguard' && $piece !== 'shorts') {
            $piece = '';
        }
        if ($productId <= 0 || $label === '' || $qty < 1) {
            continue;
        }
        $key = $productId . ':' . $label . ':' . $piece;
        if (!isset($merged[$key])) {
            $merged[$key] = ['product_id' => $productId, 'size_label' => $label, 'qty' => 0, 'piece' => $piece];
        }
        $merged[$key]['qty'] += $qty;
    }
    return array_values($merged);
}

function gearShopPlacePreorder($link, $userId, array $input, ?array $guest = null)
{
    $catalog = 'preorder';
    $method = trim((string) ($input['payment_method'] ?? ''));
    $lastFive = preg_replace('/\D/', '', (string) ($input['last_five'] ?? ''));
    if ($guest !== null) {
        $method = 'bank_transfer';
    }
    if ($guest === null && $userId <= 0) {
        return gearShopFail('unauthorized', 'Please sign in again.');
    }
    if (!in_array($method, ['cash', 'bank_transfer'], true)) {
        return gearShopFail('payment_method', 'Choose cash or bank transfer.');
    }
    if ($method === 'bank_transfer') {
        if (strlen($lastFive) !== 5) {
            return gearShopFail('last_five', 'Enter the last 5 digits of the transfer.');
        }
    } else {
        $lastFive = '';
    }

    $lines = gearShopPreorderLines($input);
    if (!$lines) {
        return gearShopFail('items', 'Choose a size first.');
    }
    if (count($lines) > 12) {
        return gearShopFail('too_many', 'That order has too many sizes.');
    }
    foreach ($lines as $line) {
        if ($line['qty'] > 10) {
            return gearShopFail('qty', 'Choose a quantity between 1 and 10 for each size.');
        }
    }

    if (!mysqli_begin_transaction($link)) {
        throw new Exception('Could not start the order.');
    }

    try {
        $select = mysqli_prepare(
            $link,
            "SELECT id, name, name_zh, price, price_shorts, tags, is_active, catalog FROM gear_products WHERE id = ? FOR UPDATE"
        );
        if (!$select) {
            throw new Exception(mysqli_error($link));
        }
        $reserved = [];
        $total = 0.0;
        foreach ($lines as $line) {
            $productId = (int) $line['product_id'];
            $qty = (int) $line['qty'];
            mysqli_stmt_bind_param($select, 'i', $productId);
            mysqli_stmt_execute($select);
            $result = mysqli_stmt_get_result($select);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            if ($result) {
                mysqli_free_result($result);
            }
            if (!$row || !(int) $row['is_active'] || gearShopNormalizeCatalog($row['catalog'] ?? 'gear') !== $catalog) {
                mysqli_stmt_close($select);
                mysqli_rollback($link);
                return gearShopFail('unavailable', 'This item is no longer available.');
            }
            $tags = gearShopNormalizeTags($row['tags'] ?? '');
            $shortsPrice = round((float) ($row['price_shorts'] ?? 0), 2);
            $dual = in_array('rashguard', $tags, true) && in_array('shorts', $tags, true) && $shortsPrice > 0;
            $piece = (string) ($line['piece'] ?? '');
            if ($dual && $piece !== 'rashguard' && $piece !== 'shorts') {
                mysqli_stmt_close($select);
                mysqli_rollback($link);
                return gearShopFail('piece', 'Choose the rash guard or the shorts.');
            }
            $unit = ($dual && $piece === 'shorts') ? $shortsPrice : round((float) $row['price'], 2);
            $name = (string) $row['name'];
            $nameZh = (string) $row['name_zh'];
            if ($dual) {
                if ($piece === 'shorts') {
                    $name .= ' — Shorts';
                    $nameZh = ($nameZh !== '' ? $nameZh : $name) . ' — 短褲';
                } else {
                    $name .= ' — Rash guard';
                    $nameZh = ($nameZh !== '' ? $nameZh : $name) . ' — 防磨衣';
                }
            }
            $total += round($unit * $qty, 2);
            $reserved[] = [
                'product_id' => $productId,
                'name' => gearShopClip($name, 160),
                'name_zh' => gearShopClip($nameZh, 160),
                'size_label' => $line['size_label'],
                'qty' => $qty,
                'unit' => $unit,
            ];
        }
        mysqli_stmt_close($select);
        $total = round($total, 2);

        if ($guest !== null) {
            $gEnglish = $guest['english_name'];
            $gChinese = $guest['chinese_name'];
            $gPhone = $guest['phone'];
            $gPhoneKey = $guest['phone_key'];
            $gLine = $guest['line_id'];
            $gEmail = $guest['email'];
            $orderStmt = mysqli_prepare(
                $link,
                "INSERT INTO gear_orders
                    (user_id, status, payment_method, last_five, total, catalog,
                     guest_english_name, guest_chinese_name, guest_phone, guest_phone_key, guest_line_id, guest_email)
                 VALUES (NULL, 'new', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $orderStmt,
                'ssdsssssss',
                $method,
                $lastFive,
                $total,
                $catalog,
                $gEnglish,
                $gChinese,
                $gPhone,
                $gPhoneKey,
                $gLine,
                $gEmail
            );
        } else {
            $orderStmt = mysqli_prepare(
                $link,
                "INSERT INTO gear_orders (user_id, status, payment_method, last_five, total, catalog)
                 VALUES (?, 'new', ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($orderStmt, 'issds', $userId, $method, $lastFive, $total, $catalog);
        }
        if (!$orderStmt || !mysqli_stmt_execute($orderStmt)) {
            $err = $orderStmt ? mysqli_stmt_error($orderStmt) : mysqli_error($link);
            if ($orderStmt) {
                mysqli_stmt_close($orderStmt);
            }
            throw new Exception($err ?: 'Could not save the order.');
        }
        $orderId = (int) mysqli_insert_id($link);
        mysqli_stmt_close($orderStmt);

        $itemStmt = mysqli_prepare(
            $link,
            "INSERT INTO gear_order_items
                (order_id, product_id, variant_id, product_name, product_name_zh, size_label, qty, unit_price)
             VALUES (?, ?, NULL, ?, ?, ?, ?, ?)"
        );
        if (!$itemStmt) {
            throw new Exception(mysqli_error($link));
        }
        foreach ($reserved as $line) {
            $productId = $line['product_id'];
            $name = $line['name'];
            $nameZh = $line['name_zh'];
            $sizeLabel = $line['size_label'];
            $qty = $line['qty'];
            $unit = $line['unit'];
            mysqli_stmt_bind_param($itemStmt, 'iisssid', $orderId, $productId, $name, $nameZh, $sizeLabel, $qty, $unit);
            if (!mysqli_stmt_execute($itemStmt)) {
                $err = mysqli_stmt_error($itemStmt);
                mysqli_stmt_close($itemStmt);
                throw new Exception($err);
            }
        }
        mysqli_stmt_close($itemStmt);
        mysqli_commit($link);
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }

    if ($guest !== null) {
        return [
            'ok' => true,
            'order' => gearShopFetchOrderById($link, $orderId),
            'order_id' => $orderId,
        ];
    }
    $orders = gearShopFetchOrders($link, $userId, true, $catalog);
    $placed = null;
    foreach ($orders as $order) {
        if ((int) $order['id'] === $orderId) {
            $placed = $order;
            break;
        }
    }
    return ['ok' => true, 'order' => $placed, 'order_id' => $orderId];
}

function gearShopPlaceGuestLines($link, array $input, array $guest)
{
    $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
    if ($catalog === 'preorder') {
        return gearShopPlacePreorder($link, 0, $input, $guest);
    }
    $lastFive = preg_replace('/\D/', '', (string) ($input['last_five'] ?? ''));
    if (strlen($lastFive) !== 5) {
        return gearShopFail('last_five', 'Enter the last 5 digits of the transfer.');
    }
    $lines = gearShopNormalizeLines($input);
    if (!$lines) {
        return gearShopFail('items', 'Choose a size first.');
    }
    if (count($lines) > 12) {
        return gearShopFail('too_many', 'That order has too many sizes.');
    }
    foreach ($lines as $line) {
        if ($line['qty'] > 10) {
            return gearShopFail('qty', 'Choose a quantity between 1 and 10 for each size.');
        }
    }

    if (!mysqli_begin_transaction($link)) {
        throw new Exception('Could not start the order.');
    }

    $orderId = 0;
    try {
        $select = mysqli_prepare(
            $link,
            "SELECT v.id, v.stock, v.size_label, p.id AS product_id, p.name, p.name_zh, p.price, p.is_active, p.catalog
             FROM gear_variants v
             INNER JOIN gear_products p ON p.id = v.product_id
             WHERE v.id = ? AND p.id = ?
             FOR UPDATE"
        );
        $update = mysqli_prepare(
            $link,
            "UPDATE gear_variants SET stock = stock - ? WHERE id = ? AND stock >= ?"
        );
        if (!$select || !$update) {
            throw new Exception(mysqli_error($link));
        }

        $reserved = [];
        $total = 0.0;
        $fail = null;
        foreach ($lines as $line) {
            $variantId = (int) $line['variant_id'];
            $productId = (int) $line['product_id'];
            $qty = (int) $line['qty'];
            mysqli_stmt_bind_param($select, 'ii', $variantId, $productId);
            mysqli_stmt_execute($select);
            $result = mysqli_stmt_get_result($select);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            if ($result) {
                mysqli_free_result($result);
            }
            if (!$row || !(int) $row['is_active'] || gearShopNormalizeCatalog($row['catalog'] ?? 'gear') !== $catalog) {
                $fail = gearShopFail('unavailable', 'This item is no longer available.');
                break;
            }
            if ((int) $row['stock'] < $qty) {
                $fail = [
                    'ok' => false,
                    'error' => 'out_of_stock',
                    'message' => 'That size does not have enough in stock.',
                    'size' => (string) $row['size_label'],
                ];
                break;
            }
            mysqli_stmt_bind_param($update, 'iii', $qty, $variantId, $qty);
            mysqli_stmt_execute($update);
            if (mysqli_stmt_affected_rows($update) !== 1) {
                $fail = [
                    'ok' => false,
                    'error' => 'out_of_stock',
                    'message' => 'That size does not have enough in stock.',
                    'size' => (string) $row['size_label'],
                ];
                break;
            }
            $unit = round((float) $row['price'], 2);
            $total += round($unit * $qty, 2);
            $reserved[] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'name' => gearShopClip($row['name'], 160),
                'name_zh' => gearShopClip($row['name_zh'], 160),
                'size_label' => gearShopClip($row['size_label'], 40),
                'qty' => $qty,
                'unit' => $unit,
            ];
        }
        mysqli_stmt_close($select);
        mysqli_stmt_close($update);
        if ($fail) {
            mysqli_rollback($link);
            return $fail;
        }

        $total = round($total, 2);
        $method = 'bank_transfer';
        $gEnglish = $guest['english_name'];
        $gChinese = $guest['chinese_name'];
        $gPhone = $guest['phone'];
        $gPhoneKey = $guest['phone_key'];
        $gLine = $guest['line_id'];
        $gEmail = $guest['email'];
        $orderStmt = mysqli_prepare(
            $link,
            "INSERT INTO gear_orders
                (user_id, status, payment_method, last_five, total, catalog,
                 guest_english_name, guest_chinese_name, guest_phone, guest_phone_key, guest_line_id, guest_email)
             VALUES (NULL, 'new', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$orderStmt) {
            throw new Exception(mysqli_error($link) ?: 'Could not save the order.');
        }
        mysqli_stmt_bind_param(
            $orderStmt,
            'ssdsssssss',
            $method,
            $lastFive,
            $total,
            $catalog,
            $gEnglish,
            $gChinese,
            $gPhone,
            $gPhoneKey,
            $gLine,
            $gEmail
        );
        if (!mysqli_stmt_execute($orderStmt)) {
            $err = mysqli_stmt_error($orderStmt);
            mysqli_stmt_close($orderStmt);
            throw new Exception($err);
        }
        $orderId = (int) mysqli_insert_id($link);
        mysqli_stmt_close($orderStmt);

        $itemStmt = mysqli_prepare(
            $link,
            "INSERT INTO gear_order_items
                (order_id, product_id, variant_id, product_name, product_name_zh, size_label, qty, unit_price)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$itemStmt) {
            throw new Exception(mysqli_error($link));
        }
        foreach ($reserved as $line) {
            $productId = $line['product_id'];
            $variantId = $line['variant_id'];
            $name = $line['name'];
            $nameZh = $line['name_zh'];
            $sizeLabel = $line['size_label'];
            $qty = $line['qty'];
            $unit = $line['unit'];
            mysqli_stmt_bind_param(
                $itemStmt,
                'iiisssid',
                $orderId,
                $productId,
                $variantId,
                $name,
                $nameZh,
                $sizeLabel,
                $qty,
                $unit
            );
            if (!mysqli_stmt_execute($itemStmt)) {
                $err = mysqli_stmt_error($itemStmt);
                mysqli_stmt_close($itemStmt);
                throw new Exception($err);
            }
        }
        mysqli_stmt_close($itemStmt);
        mysqli_commit($link);
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }

    return [
        'ok' => true,
        'order' => gearShopFetchOrderById($link, $orderId),
        'order_id' => $orderId,
    ];
}

function gearShopPlaceGuestOrder($link, array $input)
{
    $contact = gearShopGuestContact($input);
    if (!$contact['ok']) {
        return $contact;
    }
    if (gearShopGuestRecentCount($link, $contact['phone_key']) >= 5) {
        return gearShopFail('rate', 'Too many orders from this phone. Please wait and try again.');
    }
    $input['payment_method'] = 'bank_transfer';
    if (isset($input['items']) && is_array($input['items'])) {
        return gearShopPlaceGuestLines($link, $input, $contact);
    }
    return gearShopPlaceOrder($link, 0, $input, $contact);
}

function gearShopGuestCancel($link, $phone, $lastFive, $orderId)
{
    $phoneKey = gearShopPhoneKey($phone);
    $lastFive = preg_replace('/\D/', '', (string) $lastFive);
    $orderId = (int) $orderId;
    if (strlen($phoneKey) < 8 || strlen($lastFive) !== 5 || $orderId <= 0) {
        return gearShopFail('not_found', 'No order found.');
    }

    $stmt = mysqli_prepare(
        $link,
        "SELECT user_id, guest_phone_key, last_five, status FROM gear_orders WHERE id = ?"
    );
    if (!$stmt) {
        throw new Exception(mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $ownerId = ($row['user_id'] ?? null);
    $isGuest = $row && ($ownerId === null || $ownerId === '' || (int) $ownerId <= 0);
    if (!$isGuest || (string) $row['guest_phone_key'] !== $phoneKey || (string) $row['last_five'] !== $lastFive) {
        return gearShopFail('not_found', 'No order found.');
    }
    if ($row['status'] !== 'new') {
        return gearShopFail('status', 'This order can no longer be cancelled.');
    }
    return gearShopSetStatus($link, $orderId, 'cancelled');
}

function gearShopPlaceOrder($link, $userId, array $input, ?array $guest = null)
{
    $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
    if ($catalog === 'preorder') {
        return gearShopPlacePreorder($link, $userId, $input, $guest);
    }
    $productId = (int) ($input['product_id'] ?? 0);
    $variantId = (int) ($input['variant_id'] ?? 0);
    $qty = (int) ($input['qty'] ?? 1);
    $method = trim((string) ($input['payment_method'] ?? ''));
    $lastFive = preg_replace('/\D/', '', (string) ($input['last_five'] ?? ''));
    if ($guest !== null) {
        $method = 'bank_transfer';
    }

    if ($guest === null && $userId <= 0) {
        return gearShopFail('unauthorized', 'Please sign in again.');
    }
    if ($qty < 1 || $qty > 10) {
        return gearShopFail('qty', 'Choose a quantity between 1 and 10.');
    }
    if (!in_array($method, ['cash', 'bank_transfer'], true)) {
        return gearShopFail('payment_method', 'Choose cash or bank transfer.');
    }
    if ($method === 'bank_transfer') {
        if (strlen($lastFive) !== 5) {
            return gearShopFail('last_five', 'Enter the last 5 digits of the transfer.');
        }
    } else {
        $lastFive = '';
    }

    if (!mysqli_begin_transaction($link)) {
        throw new Exception('Could not start the order.');
    }

    try {
        $stmt = mysqli_prepare(
            $link,
            "SELECT v.id, v.stock, v.size_label, p.id AS product_id, p.name, p.name_zh, p.price, p.is_active, p.catalog
             FROM gear_variants v
             INNER JOIN gear_products p ON p.id = v.product_id
             WHERE v.id = ? AND p.id = ?
             FOR UPDATE"
        );
        if (!$stmt) {
            throw new Exception(mysqli_error($link));
        }
        mysqli_stmt_bind_param($stmt, 'ii', $variantId, $productId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$row || !(int) $row['is_active'] || gearShopNormalizeCatalog($row['catalog'] ?? 'gear') !== $catalog) {
            mysqli_rollback($link);
            return gearShopFail('unavailable', 'This item is no longer available.');
        }
        if ((int) $row['stock'] < $qty) {
            mysqli_rollback($link);
            return gearShopFail('out_of_stock', 'That size does not have enough in stock.');
        }

        $update = mysqli_prepare(
            $link,
            "UPDATE gear_variants SET stock = stock - ? WHERE id = ? AND stock >= ?"
        );
        mysqli_stmt_bind_param($update, 'iii', $qty, $variantId, $qty);
        mysqli_stmt_execute($update);
        $changed = mysqli_stmt_affected_rows($update);
        mysqli_stmt_close($update);
        if ($changed !== 1) {
            mysqli_rollback($link);
            return gearShopFail('out_of_stock', 'That size does not have enough in stock.');
        }

        $unit = round((float) $row['price'], 2);
        $total = round($unit * $qty, 2);
        $name = gearShopClip($row['name'], 160);
        $nameZh = gearShopClip($row['name_zh'], 160);
        $sizeLabel = gearShopClip($row['size_label'], 40);

        if ($guest !== null) {
            $gEnglish = $guest['english_name'];
            $gChinese = $guest['chinese_name'];
            $gPhone = $guest['phone'];
            $gPhoneKey = $guest['phone_key'];
            $gLine = $guest['line_id'];
            $gEmail = $guest['email'];
            $orderStmt = mysqli_prepare(
                $link,
                "INSERT INTO gear_orders
                    (user_id, status, payment_method, last_five, total, catalog,
                     guest_english_name, guest_chinese_name, guest_phone, guest_phone_key, guest_line_id, guest_email)
                 VALUES (NULL, 'new', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $orderStmt,
                'ssdsssssss',
                $method,
                $lastFive,
                $total,
                $catalog,
                $gEnglish,
                $gChinese,
                $gPhone,
                $gPhoneKey,
                $gLine,
                $gEmail
            );
        } else {
            $orderStmt = mysqli_prepare(
                $link,
                "INSERT INTO gear_orders (user_id, status, payment_method, last_five, total, catalog)
                 VALUES (?, 'new', ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($orderStmt, 'issds', $userId, $method, $lastFive, $total, $catalog);
        }
        if (!$orderStmt) {
            throw new Exception(mysqli_error($link) ?: 'Could not save the order.');
        }
        if (!mysqli_stmt_execute($orderStmt)) {
            $err = mysqli_stmt_error($orderStmt);
            mysqli_stmt_close($orderStmt);
            throw new Exception($err);
        }
        $orderId = (int) mysqli_insert_id($link);
        mysqli_stmt_close($orderStmt);

        $itemStmt = mysqli_prepare(
            $link,
            "INSERT INTO gear_order_items
                (order_id, product_id, variant_id, product_name, product_name_zh, size_label, qty, unit_price)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $itemStmt,
            'iiisssid',
            $orderId,
            $productId,
            $variantId,
            $name,
            $nameZh,
            $sizeLabel,
            $qty,
            $unit
        );
        if (!mysqli_stmt_execute($itemStmt)) {
            $err = mysqli_stmt_error($itemStmt);
            mysqli_stmt_close($itemStmt);
            throw new Exception($err);
        }
        mysqli_stmt_close($itemStmt);
        mysqli_commit($link);
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }

    if ($guest !== null) {
        return [
            'ok' => true,
            'order' => gearShopFetchOrderById($link, $orderId),
            'order_id' => $orderId,
        ];
    }

    $orders = gearShopFetchOrders($link, $userId, true, $catalog);
    $placed = null;
    foreach ($orders as $order) {
        if ((int) $order['id'] === $orderId) {
            $placed = $order;
            break;
        }
    }
    return ['ok' => true, 'order' => $placed, 'order_id' => $orderId];
}

function gearShopSetStatus($link, $orderId, $next)
{
    $allowed = ['paid', 'done', 'cancelled'];
    if (!in_array($next, $allowed, true)) {
        return gearShopFail('status', 'That update is not available.');
    }

    if (!mysqli_begin_transaction($link)) {
        throw new Exception('Could not update the order.');
    }

    try {
        $stmt = mysqli_prepare(
            $link,
            "SELECT id, status FROM gear_orders WHERE id = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $orderId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $order = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$order) {
            mysqli_rollback($link);
            return gearShopFail('not_found', 'Order not found.');
        }

        $current = $order['status'];
        $ok = ($next === 'paid' && $current === 'new')
            || ($next === 'done' && in_array($current, ['new', 'paid'], true))
            || ($next === 'cancelled' && in_array($current, ['new', 'paid'], true));
        if (!$ok) {
            mysqli_rollback($link);
            return gearShopFail('status', 'This order was already updated.');
        }

        if ($next === 'cancelled') {
            $items = mysqli_prepare(
                $link,
                "SELECT variant_id, qty FROM gear_order_items WHERE order_id = ?"
            );
            mysqli_stmt_bind_param($items, 'i', $orderId);
            mysqli_stmt_execute($items);
            $itemResult = mysqli_stmt_get_result($items);
            $rows = [];
            if ($itemResult) {
                while ($itemRow = mysqli_fetch_assoc($itemResult)) {
                    $rows[] = $itemRow;
                }
            }
            mysqli_stmt_close($items);
            foreach ($rows as $item) {
                $variantId = (int) ($item['variant_id'] ?? 0);
                $qty = (int) $item['qty'];
                if ($variantId <= 0 || $qty <= 0) {
                    continue;
                }
                $restore = mysqli_prepare(
                    $link,
                    "UPDATE gear_variants SET stock = stock + ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($restore, 'ii', $qty, $variantId);
                mysqli_stmt_execute($restore);
                mysqli_stmt_close($restore);
            }
        }

        if ($next === 'paid') {
            $update = mysqli_prepare($link, "UPDATE gear_orders SET status = 'paid', paid_at = NOW() WHERE id = ?");
        } elseif ($next === 'done') {
            $update = mysqli_prepare(
                $link,
                "UPDATE gear_orders
                 SET status = 'done',
                     paid_at = COALESCE(paid_at, NOW()),
                     completed_at = NOW()
                 WHERE id = ?"
            );
        } else {
            $update = mysqli_prepare($link, "UPDATE gear_orders SET status = 'cancelled' WHERE id = ?");
        }
        mysqli_stmt_bind_param($update, 'i', $orderId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        mysqli_commit($link);
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }

    return ['ok' => true];
}

function gearShopMemberCancel($link, $userId, $orderId)
{
    $userId = (int) $userId;
    $orderId = (int) $orderId;
    $stmt = mysqli_prepare($link, "SELECT user_id, status FROM gear_orders WHERE id = ?");
    if (!$stmt) {
        throw new Exception(mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    if (!$row || (int) $row['user_id'] !== $userId) {
        return gearShopFail('not_found', 'Order not found.');
    }
    if ($row['status'] !== 'new') {
        return gearShopFail('status', 'This order can no longer be cancelled.');
    }
    return gearShopSetStatus($link, $orderId, 'cancelled');
}

function gearShopNormalizeSizes(array $sizes)
{
    $clean = [];
    $seen = [];
    foreach ($sizes as $size) {
        if (!is_array($size)) {
            continue;
        }
        $label = gearShopClip($size['label'] ?? ($size['size_label'] ?? ''), 40);
        if ($label === '') {
            continue;
        }
        $key = function_exists('mb_strtolower') ? mb_strtolower($label) : strtolower($label);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $clean[] = [
            'id' => (int) ($size['id'] ?? 0),
            'label' => $label,
            'stock' => max(0, (int) ($size['stock'] ?? 0)),
        ];
    }
    return $clean;
}

function gearShopSaveProduct($link, array $input)
{
    $id = (int) ($input['id'] ?? 0);
    $name = gearShopClip($input['name'] ?? '', 160);
    $nameZh = gearShopClip($input['name_zh'] ?? '', 160);
    $blurb = gearShopClip($input['blurb'] ?? '', 400);
    $blurbZh = gearShopClip($input['blurb_zh'] ?? '', 400);
    $description = trim((string) ($input['description'] ?? ''));
    $descriptionZh = trim((string) ($input['description_zh'] ?? ''));
    $price = round((float) ($input['price'] ?? 0), 2);
    $priceShorts = round((float) ($input['price_shorts'] ?? 0), 2);
    $image = gearShopClip($input['image_url'] ?? '', 500);
    $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
    $compLegal = !empty($input['comp_legal']) ? 1 : 0;
    $tagList = gearShopNormalizeTags($input['tags'] ?? '');
    $tags = implode(',', $tagList);
    $dual = in_array('rashguard', $tagList, true) && in_array('shorts', $tagList, true);
    if (!$dual) {
        $priceShorts = 0;
    }
    $isActive = !empty($input['is_active']) ? 1 : 0;
    $sizes = gearShopNormalizeSizes(is_array($input['sizes'] ?? null) ? $input['sizes'] : []);

    if ($name === '') {
        return gearShopFail('name_required', 'Add a product name.');
    }
    if ($price < 0 || $price > 1000000 || $priceShorts < 0 || $priceShorts > 1000000) {
        return gearShopFail('price_invalid', 'Enter a valid price.');
    }
    if ($dual && ($price <= 0 || $priceShorts <= 0)) {
        return gearShopFail('price_invalid', 'Enter a rash guard price and a shorts price.');
    }
    if (!$sizes) {
        return gearShopFail('size_required', 'Add at least one size.');
    }

    if (!mysqli_begin_transaction($link)) {
        throw new Exception('Could not save the product.');
    }

    try {
        if ($id > 0) {
            $exists = mysqli_prepare($link, "SELECT id, image_url FROM gear_products WHERE id = ? FOR UPDATE");
            mysqli_stmt_bind_param($exists, 'i', $id);
            mysqli_stmt_execute($exists);
            $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($exists));
            mysqli_stmt_close($exists);
            if (!$existing) {
                mysqli_rollback($link);
                return gearShopFail('not_found', 'Product not found.');
            }
            $update = mysqli_prepare(
                $link,
                "UPDATE gear_products
                 SET name = ?, name_zh = ?, blurb = ?, blurb_zh = ?, description = ?, description_zh = ?,
                     price = ?, price_shorts = ?, image_url = ?, catalog = ?, tags = ?, comp_legal = ?, is_active = ?
                 WHERE id = ?"
            );
            mysqli_stmt_bind_param(
                $update,
                'ssssssddsssiii',
                $name,
                $nameZh,
                $blurb,
                $blurbZh,
                $description,
                $descriptionZh,
                $price,
                $priceShorts,
                $image,
                $catalog,
                $tags,
                $compLegal,
                $isActive,
                $id
            );
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        } else {
            $sort = 0;
            $sortResult = mysqli_query($link, "SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_sort FROM gear_products");
            if ($sortResult && ($sortRow = mysqli_fetch_assoc($sortResult))) {
                $sort = (int) $sortRow['next_sort'];
            }
            $insert = mysqli_prepare(
                $link,
                "INSERT INTO gear_products
                    (name, name_zh, blurb, blurb_zh, description, description_zh, price, price_shorts, image_url, catalog, tags, comp_legal, is_active, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $insert,
                'ssssssddsssiii',
                $name,
                $nameZh,
                $blurb,
                $blurbZh,
                $description,
                $descriptionZh,
                $price,
                $priceShorts,
                $image,
                $catalog,
                $tags,
                $compLegal,
                $isActive,
                $sort
            );
            mysqli_stmt_execute($insert);
            $id = (int) mysqli_insert_id($link);
            mysqli_stmt_close($insert);
        }

        $current = [];
        $currentStmt = mysqli_prepare($link, "SELECT id FROM gear_variants WHERE product_id = ?");
        mysqli_stmt_bind_param($currentStmt, 'i', $id);
        mysqli_stmt_execute($currentStmt);
        $currentResult = mysqli_stmt_get_result($currentStmt);
        while ($variant = mysqli_fetch_assoc($currentResult)) {
            $current[(int) $variant['id']] = true;
        }
        mysqli_stmt_close($currentStmt);

        $keep = [];
        foreach ($sizes as $index => $size) {
            $variantId = (int) $size['id'];
            $label = $size['label'];
            $stock = (int) $size['stock'];
            if ($variantId > 0 && isset($current[$variantId])) {
                $keep[$variantId] = true;
                $upd = mysqli_prepare(
                    $link,
                    "UPDATE gear_variants SET size_label = ?, sort_order = ? WHERE id = ? AND product_id = ?"
                );
                mysqli_stmt_bind_param($upd, 'siii', $label, $index, $variantId, $id);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
                continue;
            }
            $ins = mysqli_prepare(
                $link,
                "INSERT INTO gear_variants (product_id, size_label, stock, sort_order) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($ins, 'isii', $id, $label, $stock, $index);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }

        foreach (array_keys($current) as $variantId) {
            if (isset($keep[$variantId])) {
                continue;
            }
            $busy = mysqli_prepare(
                $link,
                "SELECT COUNT(*) AS n
                 FROM gear_order_items i
                 INNER JOIN gear_orders o ON o.id = i.order_id
                 WHERE i.variant_id = ? AND o.status IN ('new','paid')"
            );
            mysqli_stmt_bind_param($busy, 'i', $variantId);
            mysqli_stmt_execute($busy);
            $busyRow = mysqli_fetch_assoc(mysqli_stmt_get_result($busy));
            mysqli_stmt_close($busy);
            if ((int) ($busyRow['n'] ?? 0) > 0) {
                mysqli_rollback($link);
                return gearShopFail('size_in_use', 'A size still has an open order, so it cannot be removed.');
            }
            $del = mysqli_prepare($link, "DELETE FROM gear_variants WHERE id = ? AND product_id = ?");
            mysqli_stmt_bind_param($del, 'ii', $variantId, $id);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
        }

        mysqli_commit($link);
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }

    return ['ok' => true, 'id' => $id];
}

function gearShopAdjustStock($link, $variantId, $delta)
{
    $variantId = (int) $variantId;
    $delta = (int) $delta;
    if ($variantId <= 0 || $delta === 0 || abs($delta) > 100) {
        return gearShopFail('stock', 'Could not change the stock.');
    }

    if ($delta > 0) {
        $stmt = mysqli_prepare($link, "UPDATE gear_variants SET stock = stock + ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $delta, $variantId);
    } else {
        $need = abs($delta);
        $stmt = mysqli_prepare(
            $link,
            "UPDATE gear_variants SET stock = stock - ? WHERE id = ? AND stock >= ?"
        );
        mysqli_stmt_bind_param($stmt, 'iii', $need, $variantId, $need);
    }
    mysqli_stmt_execute($stmt);
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($changed !== 1) {
        return gearShopFail('stock', 'Stock cannot go below zero.');
    }

    $read = mysqli_prepare($link, "SELECT id, product_id, stock FROM gear_variants WHERE id = ?");
    mysqli_stmt_bind_param($read, 'i', $variantId);
    mysqli_stmt_execute($read);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($read));
    mysqli_stmt_close($read);
    if (!$row) {
        return gearShopFail('not_found', 'Size not found.');
    }
    return [
        'ok' => true,
        'variant_id' => (int) $row['id'],
        'product_id' => (int) $row['product_id'],
        'stock' => (int) $row['stock'],
    ];
}

function gearShopSetActive($link, $productId, $active)
{
    $productId = (int) $productId;
    $active = $active ? 1 : 0;
    $stmt = mysqli_prepare($link, "UPDATE gear_products SET is_active = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $active, $productId);
    mysqli_stmt_execute($stmt);
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($changed < 0) {
        return gearShopFail('not_found', 'Product not found.');
    }
    return ['ok' => true];
}

function gearShopDeleteProduct($link, $productId)
{
    $productId = (int) $productId;
    $stmt = mysqli_prepare($link, "SELECT COUNT(*) AS n FROM gear_order_items WHERE product_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ((int) ($row['n'] ?? 0) > 0) {
        $hide = gearShopSetActive($link, $productId, false);
        if (!$hide['ok']) {
            return $hide;
        }
        return ['ok' => true, 'hidden' => true];
    }
    mysqli_begin_transaction($link);
    $delSizes = mysqli_prepare($link, "DELETE FROM gear_variants WHERE product_id = ?");
    mysqli_stmt_bind_param($delSizes, 'i', $productId);
    mysqli_stmt_execute($delSizes);
    mysqli_stmt_close($delSizes);
    $del = mysqli_prepare($link, "DELETE FROM gear_products WHERE id = ?");
    mysqli_stmt_bind_param($del, 'i', $productId);
    mysqli_stmt_execute($del);
    $gone = mysqli_stmt_affected_rows($del) === 1;
    mysqli_stmt_close($del);
    mysqli_commit($link);
    if (!$gone) {
        return gearShopFail('not_found', 'Product not found.');
    }
    return ['ok' => true, 'hidden' => false];
}

function gearShopIniBytes($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return 0;
    }
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;
    if ($unit === 'g') {
        return (int) round($number * 1024 * 1024 * 1024);
    }
    if ($unit === 'm') {
        return (int) round($number * 1024 * 1024);
    }
    if ($unit === 'k') {
        return (int) round($number * 1024);
    }
    return (int) round($number);
}

function gearShopStoreImage(array $file)
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        return gearShopFail('image', 'That photo is too large. Use one under 5 MB.');
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        return gearShopFail('image', 'The photo did not upload.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return gearShopFail('image', 'Use a photo under 5 MB.');
    }
    $tmp = $file['tmp_name'] ?? '';
    $info = @getimagesize($tmp);
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    $type = (int) ($info[2] ?? 0);
    if (!$info || !isset($allowed[$type])) {
        return gearShopFail('image', 'Use a JPG, PNG, or WebP photo.');
    }

    $dir = dirname(__DIR__) . '/uploads/gear';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return gearShopFail('image', 'Could not store the photo.');
    }
    $name = 'gear_' . bin2hex(random_bytes(8)) . '.' . $allowed[$type];
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return gearShopFail('image', 'Could not store the photo.');
    }
    $stored = 'uploads/gear/' . $name;
    return [
        'ok' => true,
        'image_url' => $stored,
        'image_src' => gearShopPublicImage($stored),
    ];
}

/**
 * Export to Google Sheets (Shop Desk button).
 * Builds Size Tally / Pre-Orders / Training Gear tabs and posts them to the
 * Apps Script web app configured by GEAR_SHEETS_WEBHOOK_URL + GEAR_SHEETS_WEBHOOK_TOKEN.
 */

function gearShopEnvValue($name)
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        $value = $_ENV[$name] ?? ($_SERVER[$name] ?? '');
    }
    return trim((string) $value);
}

function gearShopFetchAllOrdersForExport($link)
{
    $sql = gearShopOrderSelect() . " WHERE o.status <> 'cancelled'"
        . " ORDER BY FIELD(o.status, 'new', 'paid', 'done'), o.created_at DESC, o.id DESC";
    $result = mysqli_query($link, $sql);
    if (!$result) {
        throw new Exception('Could not load orders.');
    }
    return gearShopRowsToOrders($link, $result);
}

function gearShopLower($value)
{
    $value = (string) $value;
    return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
}

function gearShopExportTime($value)
{
    $value = trim((string) ($value ?? ''));
    if ($value === '' || strpos($value, '0000-00-00') === 0) {
        return '';
    }
    try {
        // The database stores these timestamps in UTC; show them in Taipei time.
        $dt = new DateTime($value, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone('Asia/Taipei'));
        return $dt->format('Y-m-d H:i');
    } catch (Exception $e) {
        return $value;
    }
}

function gearShopExportText($value)
{
    $value = (string) ($value ?? '');
    // Keep phones, LINE IDs and codes as plain text (never a formula).
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
        return "'" . $value;
    }
    return $value;
}

function gearShopExportStatusLabel($status)
{
    if ($status === 'new') {
        return 'Waiting for payment';
    }
    if ($status === 'paid') {
        return 'Ready to hand over';
    }
    if ($status === 'done') {
        return 'Handed over';
    }
    return ucfirst((string) $status);
}

function gearShopExportPaymentLabel($method)
{
    return $method === 'cash' ? 'Cash' : ($method === 'bank_transfer' ? 'Bank transfer' : (string) $method);
}

function gearShopSizeRank($label)
{
    $label = trim((string) $label);
    $group = 0;
    if (preg_match('/^male\b/i', $label)) {
        $group = 1;
    } elseif (preg_match('/^(female|women)\b/i', $label)) {
        $group = 2;
    } elseif (preg_match('/^(kids?|youth|junior)\b/i', $label)) {
        $group = 3;
    }
    $order = ['XXXS' => 0, 'XXS' => 1, 'XS' => 2, 'S' => 3, 'M' => 4, 'L' => 5, 'XL' => 6, 'XXL' => 7, '2XL' => 7, 'XXXL' => 8, '3XL' => 8, 'XXXXL' => 9, '4XL' => 9];
    $parts = preg_split('/\s+/', strtoupper($label));
    $last = end($parts);
    if (isset($order[$last])) {
        return [$group, $order[$last], 0.0, $label];
    }
    if (is_numeric($last)) {
        return [$group, 20, (float) $last, $label];
    }
    if (preg_match('/^(\d+)/', (string) $last, $m)) {
        return [$group, 20, (float) $m[1], $label];
    }
    return [$group, 40, 0.0, $label];
}

function gearShopBuildSheetsPayload($link)
{
    $orders = gearShopFetchAllOrdersForExport($link);

    $tally = [];
    $catalogRows = ['preorder' => [], 'gear' => []];
    $counts = ['preorder' => 0, 'gear' => 0, 'lines' => 0];

    foreach ($orders as $order) {
        $catalog = gearShopNormalizeCatalog($order['catalog'] ?? 'gear');
        $counts[$catalog]++;
        $status = (string) $order['status'];
        $statusRank = ['new' => 0, 'paid' => 1, 'done' => 2][$status] ?? 3;
        $items = $order['items'] ?: [['product_name' => '', 'size_label' => '', 'qty' => 0, 'unit_price' => 0]];
        foreach ($items as $item) {
            $counts['lines']++;
            $qty = (int) ($item['qty'] ?? 0);
            $lineTotal = round($qty * (float) ($item['unit_price'] ?? 0), 2);
            $product = trim((string) ($item['product_name'] ?? ''));
            $size = trim((string) ($item['size_label'] ?? ''));

            $key = $catalog . "\0" . gearShopLower($product) . "\0" . gearShopLower($size);
            if (!isset($tally[$key])) {
                $tally[$key] = [
                    'catalog' => $catalog,
                    'product' => $product,
                    'size' => $size,
                    'new' => 0, 'paid' => 0, 'done' => 0,
                    'paid_rev' => 0.0, 'pending_rev' => 0.0,
                ];
            }
            if (isset($tally[$key][$status])) {
                $tally[$key][$status] += $qty;
            }
            if ($status === 'new') {
                $tally[$key]['pending_rev'] += $lineTotal;
            } elseif ($status === 'paid' || $status === 'done') {
                $tally[$key]['paid_rev'] += $lineTotal;
            }

            $catalogRows[$catalog][] = [
                'rank' => $statusRank,
                'created' => (string) $order['created_at'],
                'id' => (int) $order['id'],
                'row' => [
                    gearShopExportText((string) $order['id']),
                    gearShopExportStatusLabel($status),
                    (string) ($order['member_name'] ?? ''),
                    (string) (($order['nickname'] ?? '') !== '' ? $order['nickname'] : ($order['chinese_name'] ?? '')),
                    !empty($order['is_guest']) ? 'Guest' : 'Member',
                    gearShopExportText($order['phone'] ?? ''),
                    gearShopExportText($order['line_id'] ?? ''),
                    $product,
                    $size,
                    $qty,
                    $lineTotal,
                    round((float) $order['total'], 2),
                    gearShopExportPaymentLabel($order['payment_method'] ?? ''),
                    gearShopExportText($order['last_five'] ?? ''),
                    gearShopExportTime($order['created_at'] ?? ''),
                    gearShopExportTime($order['paid_at'] ?? ''),
                    gearShopExportTime($order['completed_at'] ?? ''),
                ],
            ];
        }
    }

    $tally = array_values($tally);
    usort($tally, function ($a, $b) {
        $ca = $a['catalog'] === 'preorder' ? 0 : 1;
        $cb = $b['catalog'] === 'preorder' ? 0 : 1;
        if ($ca !== $cb) {
            return $ca <=> $cb;
        }
        $p = strcasecmp($a['product'], $b['product']);
        if ($p !== 0) {
            return $p;
        }
        $ra = gearShopSizeRank($a['size']);
        $rb = gearShopSizeRank($b['size']);
        for ($i = 0; $i < 3; $i++) {
            if ($ra[$i] != $rb[$i]) {
                return $ra[$i] <=> $rb[$i];
            }
        }
        return strcasecmp($ra[3], $rb[3]);
    });
    $tallyRows = [];
    foreach ($tally as $t) {
        $paidRev = round($t['paid_rev'], 2);
        $pendingRev = round($t['pending_rev'], 2);
        $tallyRows[] = [
            $t['catalog'] === 'preorder' ? 'Pre-Order' : 'Training Gear',
            $t['product'],
            $t['size'],
            $t['new'],
            $t['paid'],
            $t['done'],
            $t['new'] + $t['paid'] + $t['done'],
            $paidRev,
            $pendingRev,
            round($paidRev + $pendingRev, 2),
        ];
    }

    $orderHeaders = ['Order #', 'Status', 'Customer', 'Nickname / Chinese', 'Type', 'Phone', 'LINE ID', 'Product', 'Size', 'Qty', 'Line Total', 'Order Total', 'Payment', 'Last 5', 'Ordered At', 'Paid At', 'Handed Over At'];
    $sortRows = function ($rows) {
        usort($rows, function ($a, $b) {
            if ($a['rank'] !== $b['rank']) {
                return $a['rank'] <=> $b['rank'];
            }
            $c = strcmp($b['created'], $a['created']);
            if ($c !== 0) {
                return $c;
            }
            return $b['id'] <=> $a['id'];
        });
        return array_map(function ($r) {
            return $r['row'];
        }, $rows);
    };
    $orderTab = function ($name, $rows) use ($orderHeaders, $sortRows) {
        return [
            'name' => $name,
            'headers' => $orderHeaders,
            'rows' => $sortRows($rows),
            'textCols' => [1, 6, 7, 14],
            'currencyCols' => [11, 12],
            'statusCol' => 2,
        ];
    };

    return [
        'tabs' => [
            [
                'name' => 'Size Tally',
                'headers' => ['Catalog', 'Product', 'Size', 'Waiting Payment', 'Ready to Hand Over', 'Handed Over', 'Total Qty', 'Paid Revenue', 'Pending Revenue', 'Total Revenue'],
                'rows' => $tallyRows,
                'textCols' => [],
                'currencyCols' => [8, 9, 10],
            ],
            $orderTab('Pre-Orders', $catalogRows['preorder']),
            $orderTab('Training Gear', $catalogRows['gear']),
        ],
        'counts' => [
            'orders' => $counts['preorder'] + $counts['gear'],
            'preorder_orders' => $counts['preorder'],
            'gear_orders' => $counts['gear'],
            'size_tally_rows' => count($tallyRows),
            'preorder_rows' => count($catalogRows['preorder']),
            'gear_rows' => count($catalogRows['gear']),
        ],
    ];
}

function gearShopExportToSheets($link)
{
    $url = gearShopEnvValue('GEAR_SHEETS_WEBHOOK_URL');
    $token = gearShopEnvValue('GEAR_SHEETS_WEBHOOK_TOKEN');
    if ($url === '' || $token === '') {
        return ['ok' => false, 'error' => 'not_configured', 'message' => 'Sheets export is not configured yet.'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'no_curl', 'message' => 'Sheets export is unavailable on this server.'];
    }

    $built = gearShopBuildSheetsPayload($link);
    $body = json_encode(['token' => $token, 'tabs' => $built['tabs']], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        // Apps Script answers POST with a 302 to script.googleusercontent.com; curl follows it with GET by default.
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        error_log('gear-shop sheets export: curl error: ' . $curlError);
        return ['ok' => false, 'error' => 'network', 'message' => 'Could not reach Google Sheets. Please try again.'];
    }
    $decoded = json_decode((string) $response, true);
    if (!is_array($decoded)) {
        error_log('gear-shop sheets export: unexpected response, HTTP ' . $httpCode);
        if (in_array($httpCode, [401, 403], true)) {
            return ['ok' => false, 'error' => 'sheets_access_denied', 'message' => 'Google Sheets refused access (HTTP ' . $httpCode . '). In Apps Script, redeploy the web app with "Who has access" set to "Anyone".'];
        }
        return ['ok' => false, 'error' => 'bad_response', 'message' => 'Google Sheets returned an unexpected response (HTTP ' . $httpCode . ').'];
    }
    if (empty($decoded['ok'])) {
        $reason = (string) ($decoded['error'] ?? 'unknown');
        error_log('gear-shop sheets export: Apps Script error: ' . $reason);
        $message = stripos($reason, 'unauthorized') !== false
            ? 'Google Sheets rejected the export (wrong secret). Check the Sheets webhook secret.'
            : 'Google Sheets could not save the export: ' . $reason;
        return ['ok' => false, 'error' => 'sheets_error', 'message' => $message];
    }

    return [
        'ok' => true,
        'sheet_url' => (string) ($decoded['sheet_url'] ?? ''),
        'tabs' => array_values(array_map('strval', (array) ($decoded['tabs'] ?? []))),
        'counts' => $built['counts'],
        'exported_at' => (new DateTime('now', new DateTimeZone('Asia/Taipei')))->format('Y-m-d H:i'),
    ];
}
