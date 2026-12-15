<?php
/**
 * API Endpoint: Update Member Information
 * 
 * Updates member information in the database
 */

require_once '../db_config.php';
require_once '../includes/user_account_helpers.php';

if (!function_exists('ensureUserCompTeamColumn')) {
    function ensureUserCompTeamColumn($link) {
        $check = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'comp_team'");
        $exists = $check && mysqli_num_rows($check) > 0;
        if ($check) {
            mysqli_free_result($check);
        }
        if ($exists) {
            return true;
        }
        $ok = mysqli_query($link, "ALTER TABLE users ADD COLUMN comp_team TINYINT(1) NOT NULL DEFAULT 0");
        if ($ok) {
            return true;
        }
        $err = mysqli_error($link);
        if (stripos($err, 'Duplicate column') !== false) {
            return true;
        }
        error_log('ensureUserCompTeamColumn: ' . $err);
        return false;
    }
}

ensureUserAccountColumns($link);

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST or PUT requests
if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'])) {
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

    // Get member ID
    $memberId = $data['id'] ?? null;
    
    if (!$memberId) {
        throw new Exception('Member ID is required');
    }
    
    // Clean member ID - remove 'm-' prefix if present
    $memberId = str_replace('m-', '', $memberId);
    $memberId = (int)$memberId;
    
    if ($memberId <= 0) {
        throw new Exception('Invalid member ID');
    }

    // Extract fields from data
    $firstName = isset($data['firstName']) ? trim($data['firstName']) : null;
    $lastName = isset($data['lastName']) ? trim($data['lastName']) : null;
    $nickname = isset($data['nickname']) ? trim($data['nickname']) : null;
    $email = isset($data['email']) ? trim($data['email']) : null;
    $phone = isset($data['phone']) ? trim($data['phone']) : null;
    $birthDate = isset($data['birthDate']) ? trim($data['birthDate']) : null;
    $beltColor = isset($data['beltColor']) ? trim($data['beltColor']) : null;
    $stripes = isset($data['stripes']) ? (int)$data['stripes'] : null;
    $address = isset($data['address']) ? trim($data['address']) : null;
    $lineId = isset($data['lineId']) ? trim($data['lineId']) : null;
    $profilePictureUrl = isset($data['profilePictureUrl']) ? trim($data['profilePictureUrl']) : null;
    $startDate = isset($data['startDate']) ? trim($data['startDate']) : null;
    $affiliate = isset($data['affiliate']) ? (int)(bool)$data['affiliate'] : null; // Convert to 0 or 1
    $memberType = isset($data['memberType']) ? trim($data['memberType']) : null;
    $role = isset($data['role']) ? trim($data['role']) : null;
    $username = array_key_exists('username', $data) ? trim((string)$data['username']) : null;
    $hasUsernameKey = array_key_exists('username', $data);
    $isNonPaying = null;
    if (array_key_exists('isNonPaying', $data)) {
        $isNonPaying = (int)(bool)$data['isNonPaying'];
    } elseif (array_key_exists('is_non_paying', $data)) {
        $isNonPaying = (int)(bool)$data['is_non_paying'];
    }

    // Build update query dynamically based on provided fields
    $updateFields = [];
    $updateValues = [];
    $types = '';

    if ($firstName !== null) {
        $updateFields[] = "first_name = ?";
        $updateValues[] = $firstName;
        $types .= 's';
    }

    if ($lastName !== null) {
        $updateFields[] = "last_name = ?";
        $updateValues[] = $lastName;
        $types .= 's';
    }

    if ($nickname !== null) {
        $updateFields[] = "nickname = ?";
        $updateValues[] = $nickname;
        $types .= 's';
    }

    if ($email !== null) {
        $updateFields[] = "email = ?";
        $updateValues[] = $email;
        $types .= 's';
    }

    if ($phone !== null) {
        $updateFields[] = "phone_number = ?";
        $updateValues[] = $phone;
        $types .= 's';
    }

    if ($birthDate !== null) {
        // Convert date format from "MMM d, YYYY" or "YYYY-MM-DD" to "YYYY-MM-DD"
        if (strtotime($birthDate)) {
            $birthDate = date('Y-m-d', strtotime($birthDate));
        }
        $updateFields[] = "dob = ?";
        $updateValues[] = $birthDate;
        $types .= 's';
    }

    if ($beltColor !== null) {
        // Remove "Belt" suffix if present
        $beltColor = str_replace(' Belt', '', $beltColor);
        $beltColor = trim($beltColor);
        $updateFields[] = "belt_color = ?";
        $updateValues[] = $beltColor;
        $types .= 's';
    }

    if ($stripes !== null) {
        $updateFields[] = "stripes = ?";
        $updateValues[] = $stripes;
        $types .= 'i';
    }

    if ($address !== null) {
        $updateFields[] = "address = ?";
        $updateValues[] = $address;
        $types .= 's';
    }

    if ($lineId !== null) {
        $updateFields[] = "line_id = ?";
        $updateValues[] = $lineId;
        $types .= 's';
    }

    if ($profilePictureUrl !== null) {
        $updateFields[] = "profile_picture_url = ?";
        $updateValues[] = $profilePictureUrl;
        $types .= 's';
    }

    if ($startDate !== null) {
        // Convert date format from "MMMM d, YYYY" or "YYYY-MM-DD" to "YYYY-MM-DD HH:MM:SS" for created_at
        // The startDate field updates the created_at timestamp
        $startDateTimestamp = null;
        if (strtotime($startDate)) {
            $startDateTimestamp = date('Y-m-d H:i:s', strtotime($startDate));
        }
        if ($startDateTimestamp) {
            $updateFields[] = "created_at = ?";
            $updateValues[] = $startDateTimestamp;
            $types .= 's';
        }
    }

    if ($affiliate !== null) {
        $updateFields[] = "affiliate = ?";
        $updateValues[] = $affiliate;
        $types .= 'i';
    }

    if ($memberType !== null) {
        $memberType = strtolower($memberType);
        $allowedMemberTypes = ['student', 'adult', 'child', 'girls', 'both'];
        if (in_array($memberType, $allowedMemberTypes, true)) {
            $updateFields[] = "member_type = ?";
            $updateValues[] = $memberType;
            $types .= 's';
        }
    }

    if ($role !== null) {
        $allowedRoles = ['member', 'tainan', 'coach', 'admin', 'parent', 'competitor'];
        if (in_array($role, $allowedRoles, true)) {
            $updateFields[] = "role = ?";
            $updateValues[] = $role;
            $types .= 's';
        }
    }

    if ($hasUsernameKey) {
        if ($username === '') {
            $updateFields[] = "username = NULL";
        } else {
            $usernameError = validateMemberUsername($username);
            if ($usernameError) {
                throw new Exception($usernameError);
            }
            if (isUsernameTaken($link, $username, $memberId)) {
                throw new Exception('That username is already taken.');
            }
            $updateFields[] = "username = ?";
            $updateValues[] = $username;
            $types .= 's';
        }
    }

    if ($isNonPaying !== null) {
        $updateFields[] = "is_non_paying = ?";
        $updateValues[] = $isNonPaying;
        $types .= 'i';
    }

    $hasTrainingStart = array_key_exists('trainingStartDate', $data) || array_key_exists('training_start_date', $data);
    if ($hasTrainingStart) {
        $rawStart = array_key_exists('trainingStartDate', $data)
            ? $data['trainingStartDate']
            : $data['training_start_date'];
        $rawStart = trim((string)$rawStart);
        if (!ensureUserTrainingStartColumn($link)) {
            throw new Exception('Could not save training start date.');
        }
        if ($rawStart === '') {
            $updateFields[] = 'training_start_date = NULL';
        } else {
            $ts = strtotime($rawStart);
            if (!$ts) {
                throw new Exception('Invalid training start date.');
            }
            $ymd = date('Y-m-d', $ts);
            if ($ymd > date('Y-m-d')) {
                throw new Exception('Training start date cannot be in the future.');
            }
            if ($ymd < '1980-01-01') {
                throw new Exception('Training start date is too far in the past.');
            }
            $signupYmd = null;
            if ($stmtSignup = mysqli_prepare($link, 'SELECT created_at FROM users WHERE id = ? LIMIT 1')) {
                mysqli_stmt_bind_param($stmtSignup, 'i', $memberId);
                if (mysqli_stmt_execute($stmtSignup)) {
                    $signupRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSignup));
                    if (!empty($signupRow['created_at']) && strncmp($signupRow['created_at'], '0000-00-00', 10) !== 0) {
                        $signupTs = strtotime($signupRow['created_at']);
                        if ($signupTs) {
                            $signupYmd = date('Y-m-d', $signupTs);
                        }
                    }
                }
                mysqli_stmt_close($stmtSignup);
            }
            if ($signupYmd !== null && $ymd === $signupYmd) {
                $updateFields[] = 'training_start_date = NULL';
            } else {
                $updateFields[] = 'training_start_date = ?';
                $updateValues[] = $ymd;
                $types .= 's';
            }
        }
    }

    $compTeam = null;
    if (array_key_exists('compTeam', $data)) {
        $compTeam = (int) (bool) $data['compTeam'];
    } elseif (array_key_exists('comp_team', $data)) {
        $compTeam = (int) (bool) $data['comp_team'];
    }
    if ($compTeam !== null) {
        if (!ensureUserCompTeamColumn($link)) {
            throw new Exception('Could not save Comp team. The users.comp_team column could not be added: ' . mysqli_error($link));
        }
        $updateFields[] = "comp_team = ?";
        $updateValues[] = $compTeam;
        $types .= 'i';
    }

    if (empty($updateFields)) {
        throw new Exception('No fields to update');
    }

    // Add member ID to the values array
    $updateValues[] = $memberId;
    $types .= 'i';

    // Build and execute update query
    $updateQuery = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
    
    $stmt = mysqli_prepare($link, $updateQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare update query: ' . mysqli_error($link));
    }

    // Bind parameters
    mysqli_stmt_bind_param($stmt, $types, ...$updateValues);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute update query: ' . mysqli_stmt_error($stmt));
    }

    $affectedRows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affectedRows === 0) {
        // Member might not exist, but that's okay - return success anyway
        // (or you could throw an error if you want to be strict)
    }

    echo json_encode([
        'success' => true,
        'message' => 'Member updated successfully',
        'affectedRows' => $affectedRows
    ]);

} catch (Exception $e) {
    error_log("Error in api/update-member.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while updating member',
        'error' => $e->getMessage()
    ]);
} catch (Error $e) {
    error_log("Fatal error in api/update-member.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'A fatal error occurred',
        'error' => $e->getMessage()
    ]);
}
?>

