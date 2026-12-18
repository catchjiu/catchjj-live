<?php
/**
 * Training gear shop.
 *
 * Member:
 *   GET                          catalog + this member's orders
 *   POST action=place_order     reserve a size and create an order
 *
 * Guest (public order page, no login):
 *   GET  ?view=public            active products and bank details
 *   POST place_guest_order       bank transfer only, with contact details
 *   POST lookup_guest_order      phone + last 5 digits
 *   POST cancel_guest_order      cancel while still waiting for payment
 *
 * Admin (member-update app):
 *   GET  ?view=staff             products, orders, counts
 *   GET  ?view=staff&summary=1   open-order counts only
 *   POST export_sheets                push all orders to the Google Sheet
 *   POST save_product | adjust_stock | set_active | set_status | delete_product
 *   POST multipart image        upload a product photo
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/gear_shop_helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ensureSessionStarted();

function gearShopJson($payload, $code = 200)
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }
    ensureGearShopTables($link);

    $isStaff = gearShopIsStaff();
    $memberId = gearShopMemberId();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $view = trim((string) ($_GET['view'] ?? 'catalog'));
        if ($view === 'public') {
            $catalog = gearShopNormalizeCatalog($_GET['catalog'] ?? 'gear');
            gearShopJson([
                'success' => true,
                'catalog' => $catalog,
                'products' => gearShopFetchProducts($link, true, $catalog),
                'bank' => gearShopBankDetails(),
            ]);
        }

        if ($view === 'staff') {
            if (!$isStaff) {
                gearShopJson(['success' => false, 'error' => 'unauthorized', 'message' => 'Unauthorized'], 401);
            }
            $counts = gearShopCounts($link);
            if (!empty($_GET['summary'])) {
                gearShopJson(['success' => true] + $counts);
            }
            gearShopJson([
                'success' => true,
                'products' => gearShopFetchProducts($link, false),
                'orders' => gearShopFetchOrders($link, null, true),
                'bank' => gearShopBankDetails(),
            ] + $counts);
        }

        if ($memberId <= 0) {
            gearShopJson(['success' => false, 'error' => 'unauthorized', 'message' => 'Please sign in.'], 401);
        }
        $catalog = gearShopNormalizeCatalog($_GET['catalog'] ?? 'gear');
        gearShopJson([
            'success' => true,
            'catalog' => $catalog,
            'products' => gearShopFetchProducts($link, true, $catalog),
            'orders' => gearShopFetchOrders($link, $memberId, true, $catalog),
            'bank' => gearShopBankDetails(),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        gearShopJson(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMax = gearShopIniBytes((string) ini_get('post_max_size'));
    if ($contentLength > 0 && $postMax > 0 && $contentLength > $postMax && empty($_POST) && empty($_FILES)) {
        gearShopJson(['success' => false, 'message' => 'That photo is too large. Use one under 5 MB.'], 413);
    }

    if (!empty($_FILES['image'])) {
        if (!$isStaff) {
            gearShopJson(['success' => false, 'error' => 'unauthorized', 'message' => 'Unauthorized'], 401);
        }
        $stored = gearShopStoreImage($_FILES['image']);
        if (!$stored['ok']) {
            gearShopJson(['success' => false, 'error' => $stored['error'], 'message' => $stored['message']], 400);
        }
        gearShopJson([
            'success' => true,
            'image_url' => $stored['image_url'],
            'image_src' => $stored['image_src'],
        ]);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }
    $action = trim((string) ($input['action'] ?? ''));

    if ($action === 'place_order') {
        if ($memberId <= 0) {
            gearShopJson(['success' => false, 'error' => 'unauthorized', 'message' => 'Please sign in.'], 401);
        }
        $placed = gearShopPlaceOrder($link, $memberId, $input);
        if (!$placed['ok']) {
            gearShopJson(['success' => false, 'error' => $placed['error'], 'message' => $placed['message']], 400);
        }
        $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
        gearShopJson([
            'success' => true,
            'order' => $placed['order'],
            'products' => gearShopFetchProducts($link, true, $catalog),
            'orders' => gearShopFetchOrders($link, $memberId, true, $catalog),
        ]);
    }

    if ($action === 'place_guest_order') {
        $placed = gearShopPlaceGuestOrder($link, $input);
        if (!$placed['ok']) {
            $payload = ['success' => false, 'error' => $placed['error'], 'message' => $placed['message']];
            if (!empty($placed['size'])) {
                $payload['size'] = $placed['size'];
            }
            gearShopJson($payload, 400);
        }
        $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
        gearShopJson([
            'success' => true,
            'order' => $placed['order'],
            'products' => gearShopFetchProducts($link, true, $catalog),
        ]);
    }

    if ($action === 'lookup_guest_order') {
        $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
        $found = gearShopLookupGuestOrders($link, $input['phone'] ?? '', $input['last_five'] ?? '', $catalog);
        if (!$found['ok']) {
            gearShopJson(['success' => false, 'error' => $found['error'], 'message' => $found['message']], 404);
        }
        gearShopJson(['success' => true, 'orders' => $found['orders']]);
    }

    if ($action === 'cancel_guest_order') {
        $phone = $input['phone'] ?? '';
        $lastFive = $input['last_five'] ?? '';
        $cancelled = gearShopGuestCancel($link, $phone, $lastFive, (int) ($input['order_id'] ?? 0));
        if (!$cancelled['ok']) {
            $code = $cancelled['error'] === 'not_found' ? 404 : 400;
            gearShopJson(['success' => false, 'error' => $cancelled['error'], 'message' => $cancelled['message']], $code);
        }
        $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
        gearShopJson([
            'success' => true,
            'orders' => gearShopGuestOrders($link, $phone, $lastFive, $catalog),
            'products' => gearShopFetchProducts($link, true, $catalog),
        ]);
    }

    if ($action === 'cancel_order') {
        if ($memberId <= 0) {
            gearShopJson(['success' => false, 'error' => 'unauthorized', 'message' => 'Please sign in.'], 401);
        }
        $cancelled = gearShopMemberCancel($link, $memberId, (int) ($input['order_id'] ?? 0));
        if (!$cancelled['ok']) {
            gearShopJson(['success' => false, 'error' => $cancelled['error'], 'message' => $cancelled['message']], 400);
        }
        $catalog = gearShopNormalizeCatalog($input['catalog'] ?? 'gear');
        gearShopJson([
            'success' => true,
            'products' => gearShopFetchProducts($link, true, $catalog),
            'orders' => gearShopFetchOrders($link, $memberId, true, $catalog),
        ]);
    }

    if (!$isStaff) {
        gearShopJson(['success' => false, 'error' => 'unauthorized', 'message' => 'Unauthorized'], 401);
    }

    if ($action === 'export_sheets') {
        $exported = gearShopExportToSheets($link);
        if (!$exported['ok']) {
            $code = ($exported['error'] ?? '') === 'not_configured' ? 503 : 502;
            gearShopJson(['success' => false, 'error' => $exported['error'], 'message' => $exported['message']], $code);
        }
        gearShopJson([
            'success' => true,
            'sheet_url' => $exported['sheet_url'],
            'tabs' => $exported['tabs'],
            'counts' => $exported['counts'],
            'exported_at' => $exported['exported_at'],
        ]);
    }

    if ($action === 'save_product') {
        $saved = gearShopSaveProduct($link, $input);
        if (!$saved['ok']) {
            gearShopJson(['success' => false, 'error' => $saved['error'], 'message' => $saved['message']], 400);
        }
        gearShopJson([
            'success' => true,
            'id' => $saved['id'],
            'products' => gearShopFetchProducts($link, false),
        ]);
    }

    if ($action === 'adjust_stock') {
        $adjusted = gearShopAdjustStock($link, $input['variant_id'] ?? 0, $input['delta'] ?? 0);
        if (!$adjusted['ok']) {
            gearShopJson(['success' => false, 'error' => $adjusted['error'], 'message' => $adjusted['message']], 400);
        }
        gearShopJson(['success' => true] + $adjusted);
    }

    if ($action === 'set_active') {
        $active = gearShopSetActive($link, $input['product_id'] ?? 0, !empty($input['is_active']));
        if (!$active['ok']) {
            gearShopJson(['success' => false, 'error' => $active['error'], 'message' => $active['message']], 400);
        }
        gearShopJson(['success' => true, 'products' => gearShopFetchProducts($link, false)]);
    }

    if ($action === 'set_status') {
        $updated = gearShopSetStatus($link, (int) ($input['order_id'] ?? 0), trim((string) ($input['status'] ?? '')));
        if (!$updated['ok']) {
            gearShopJson(['success' => false, 'error' => $updated['error'], 'message' => $updated['message']], 400);
        }
        gearShopJson([
            'success' => true,
            'orders' => gearShopFetchOrders($link, null, true),
            'products' => gearShopFetchProducts($link, false),
        ] + gearShopCounts($link));
    }

    if ($action === 'delete_product') {
        $deleted = gearShopDeleteProduct($link, $input['product_id'] ?? 0);
        if (!$deleted['ok']) {
            gearShopJson(['success' => false, 'error' => $deleted['error'], 'message' => $deleted['message']], 400);
        }
        gearShopJson([
            'success' => true,
            'hidden' => !empty($deleted['hidden']),
            'products' => gearShopFetchProducts($link, false),
        ]);
    }

    gearShopJson(['success' => false, 'message' => 'Unknown action'], 400);
} catch (Exception $e) {
    error_log('gear-shop: ' . $e->getMessage());
    gearShopJson(['success' => false, 'message' => 'Something went wrong. Please try again.'], 500);
}
