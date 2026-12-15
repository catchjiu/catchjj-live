<?php
/**
 * API Endpoint: Add Payment and Membership
 * 
 * Creates a new payment record and active membership
 */

require_once '../db_config.php';
require_once '../includes/payment_notification_helpers.php';

/**
 * Punch-card plans keep a class count. Monthly plans store NULL so leftover
 * class-pass credits are cleared on the switch.
 *
 * @return int|null
 */
function resolveSavedClassCredits($link, $membershipType, $requestedCredits) {
    $membershipType = (string) $membershipType;
    if (preg_match('/unlimited|per week|training pass|competition team/i', $membershipType)) {
        return null;
    }

    $isPunchCard = (bool) preg_match('/\d+\s*Class\s*Pass/i', $membershipType);
    $planFound = false;

    $stmt = mysqli_prepare($link, "SELECT class_pass FROM membership_plans WHERE plan_name = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $membershipType);
        mysqli_stmt_execute($stmt);
        $plan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($plan) {
            $planFound = true;
            if (!empty($plan['class_pass'])) {
                $isPunchCard = true;
            }
        }
    }

    if ($isPunchCard) {
        $fromName = 0;
        if (preg_match('/(\d+)\s*Class/i', (string) $membershipType, $matches)) {
            $fromName = (int) $matches[1];
        }
        if ($requestedCredits > 0) {
            return $requestedCredits;
        }
        return $fromName > 0 ? $fromName : 0;
    }

    if ($planFound) {
        return null;
    }

    return $requestedCredits;
}

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Invalid JSON input');
    }

    // Get and validate member ID
    $memberId = $data['memberId'] ?? $data['member_id'] ?? null;
    
    if (!$memberId) {
        throw new Exception('Member ID is required');
    }
    
    // Clean member ID - remove 'm-' prefix if present
    $memberId = str_replace('m-', '', $memberId);
    $memberId = (int)$memberId;
    
    if ($memberId <= 0) {
        throw new Exception('Invalid member ID');
    }

    // Get payment and membership data
    $paymentAmount = isset($data['paymentAmount']) ? (float)$data['paymentAmount'] : null;
    $membershipType = isset($data['membershipType']) ? trim($data['membershipType']) : null;
    $startDate = isset($data['startDate']) ? trim($data['startDate']) : null;
    $endDate = isset($data['endDate']) ? trim($data['endDate']) : null;
    $paymentMethod = normalizeSubmittedPaymentMethod(isset($data['paymentMethod']) ? trim($data['paymentMethod']) : 'Cash');
    $paymentDate = isset($data['paymentDate']) ? trim($data['paymentDate']) : date('Y-m-d');
    $requestedCredits = (isset($data['classCredits']) && $data['classCredits'] !== '' && $data['classCredits'] !== null)
        ? (int) $data['classCredits']
        : 0;
    $classCredits = resolveSavedClassCredits($link, $membershipType, $requestedCredits);

    // Validate required fields
    if ($paymentAmount === null || $paymentAmount <= 0) {
        throw new Exception('Payment amount is required and must be greater than 0');
    }

    if (!$membershipType) {
        throw new Exception('Membership type is required');
    }

    if (!$startDate) {
        throw new Exception('Start date is required');
    }

    if (!$endDate) {
        throw new Exception('End date is required');
    }

    // Convert dates to YYYY-MM-DD format
    $startDateTimestamp = strtotime($startDate);
    $endDateTimestamp = strtotime($endDate);
    $paymentDateTimestamp = strtotime($paymentDate);

    if ($startDateTimestamp === false || $endDateTimestamp === false || $paymentDateTimestamp === false) {
        throw new Exception('Invalid date format');
    }

    $startDate = date('Y-m-d', $startDateTimestamp);
    $endDate = date('Y-m-d', $endDateTimestamp);
    $paymentDate = date('Y-m-d', $paymentDateTimestamp);

    // Start transaction
    mysqli_begin_transaction($link);

    try {
        // Check if a membership already exists for this user with this exact end_date
        $checkQuery = "SELECT id FROM active_memberships WHERE user_id = ? AND end_date = ? LIMIT 1";
        $checkStmt = mysqli_prepare($link, $checkQuery);
        if (!$checkStmt) {
            throw new Exception('Failed to prepare check query: ' . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($checkStmt, "is", $memberId, $endDate);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $existingMembership = mysqli_fetch_assoc($checkResult);
        mysqli_stmt_close($checkStmt);
        
        $membershipId = null;
        
        if ($existingMembership) {
            // Update existing membership with same end_date
            $creditsSql = $classCredits === null ? 'NULL' : '?';
            $membershipQuery = "
                UPDATE active_memberships 
                SET membership_type = ?,
                    start_date = ?,
                    end_date = ?,
                    payment_status = 'paid',
                    payment_amount = ?,
                    payment_due_date = ?,
                    last_payment_date = ?,
                    class_credits = {$creditsSql},
                    is_frozen = 0,
                    updated_at = NOW()
                WHERE id = ?
            ";

            $stmt = mysqli_prepare($link, $membershipQuery);
            if (!$stmt) {
                throw new Exception('Failed to prepare membership update query: ' . mysqli_error($link));
            }

            if ($classCredits === null) {
                mysqli_stmt_bind_param($stmt, "sssdssi",
                    $membershipType,
                    $startDate,
                    $endDate,
                    $paymentAmount,
                    $endDate, // payment_due_date = end_date
                    $paymentDate, // last_payment_date
                    $existingMembership['id']
                );
            } else {
                mysqli_stmt_bind_param($stmt, "sssdssii",
                    $membershipType,
                    $startDate,
                    $endDate,
                    $paymentAmount,
                    $endDate, // payment_due_date = end_date
                    $paymentDate, // last_payment_date
                    $classCredits,
                    $existingMembership['id']
                );
            }

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to update membership: ' . mysqli_stmt_error($stmt));
            }

            $membershipId = $existingMembership['id'];
            mysqli_stmt_close($stmt);
        } else {
            // Use INSERT ... ON DUPLICATE KEY UPDATE to handle race conditions
            // This will insert if no duplicate exists, or update if the unique constraint is violated
            $creditsSql = $classCredits === null ? 'NULL' : '?';
            $membershipQuery = "
                INSERT INTO active_memberships 
                (user_id, membership_type, start_date, end_date, payment_status, payment_amount, payment_due_date, last_payment_date, class_credits, is_frozen)
                VALUES (?, ?, ?, ?, 'paid', ?, ?, ?, {$creditsSql}, 0)
                ON DUPLICATE KEY UPDATE
                    membership_type = VALUES(membership_type),
                    start_date = VALUES(start_date),
                    end_date = VALUES(end_date),
                    payment_status = 'paid',
                    payment_amount = VALUES(payment_amount),
                    payment_due_date = VALUES(payment_due_date),
                    last_payment_date = VALUES(last_payment_date),
                    class_credits = VALUES(class_credits),
                    is_frozen = 0,
                    updated_at = NOW()
            ";

            $stmt = mysqli_prepare($link, $membershipQuery);
            if (!$stmt) {
                throw new Exception('Failed to prepare membership query: ' . mysqli_error($link));
            }

            if ($classCredits === null) {
                mysqli_stmt_bind_param($stmt, "isssdss",
                    $memberId,
                    $membershipType,
                    $startDate,
                    $endDate,
                    $paymentAmount,
                    $endDate, // payment_due_date = end_date
                    $paymentDate // last_payment_date
                );
            } else {
                mysqli_stmt_bind_param($stmt, "isssdssi",
                    $memberId,
                    $membershipType,
                    $startDate,
                    $endDate,
                    $paymentAmount,
                    $endDate, // payment_due_date = end_date
                    $paymentDate, // last_payment_date
                    $classCredits
                );
            }

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to create/update membership: ' . mysqli_stmt_error($stmt));
            }

            // Get the membership ID - check if it was an insert or update
            $membershipId = mysqli_insert_id($link);
            
            // If insert_id is 0, it was an update, so we need to get the ID differently
            if ($membershipId == 0) {
                $getIdQuery = "SELECT id FROM active_memberships WHERE user_id = ? AND end_date = ? LIMIT 1";
                $getIdStmt = mysqli_prepare($link, $getIdQuery);
                if ($getIdStmt) {
                    mysqli_stmt_bind_param($getIdStmt, "is", $memberId, $endDate);
                    mysqli_stmt_execute($getIdStmt);
                    $getIdResult = mysqli_stmt_get_result($getIdStmt);
                    $membershipRow = mysqli_fetch_assoc($getIdResult);
                    if ($membershipRow) {
                        $membershipId = $membershipRow['id'];
                    }
                    mysqli_stmt_close($getIdStmt);
                }
            }
            
            mysqli_stmt_close($stmt);
        }

        // Insert into payment_history as admin-confirmed submission
        $notes = 'Confirmed via Member Update · ' . $membershipType
            . ' (' . date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)) . ')';

        $paymentId = insertAdminConfirmedPaymentSubmission($link, [
            'user_id'         => $memberId,
            'membership_id'   => $membershipId,
            'payment_amount'  => $paymentAmount,
            'payment_date'    => $paymentDate,
            'payment_method'  => $paymentMethod,
            'notes'           => $notes,
            'membership_type' => $membershipType,
            'end_date'        => $endDate,
        ]);

        // Commit transaction
        mysqli_commit($link);

        echo json_encode([
            'success' => true,
            'message' => 'Payment and membership created successfully',
            'membershipId' => $membershipId,
            'paymentId' => $paymentId,
            'classCredits' => $classCredits
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($link);
        throw $e;
    }

} catch (Exception $e) {
    error_log("Error in api/add-payment.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    // For debugging - include the actual error message
    $errorMessage = $e->getMessage();
    
    echo json_encode([
        'success' => false,
        'message' => $errorMessage, // Show actual error for debugging
        'error' => $errorMessage
    ]);
} catch (Error $e) {
    error_log("Fatal error in api/add-payment.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'A fatal error occurred: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ]);
}
?>

