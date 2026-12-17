<?php
// Simplified Signup Handler - With reCAPTCHA, No Email Verification
// Enable error display for debugging - REMOVE THESE LINES ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Start output buffering to catch any unwanted output
ob_start();

// Set content type to JSON
header('Content-Type: application/json');

// Error handler to catch any fatal errors
function handleError($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "PHP Error: $errstr"]);
    exit;
}
set_error_handler("handleError");

// Fatal error handler
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("Fatal Error: " . print_r($error, true));
        ob_end_clean();
        echo json_encode(["success" => false, "message" => "Fatal Error: " . $error['message']]);
        exit;
    }
});

try {
    // Include the database config
    require_once "db_config.php";
    require_once "includes/signup_field_rules.php";
    require_once "includes/user_account_helpers.php";
    
    // Start the session
    session_start();

    // --- Form Processing ---
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        
        // --- reCAPTCHA Verification ---
        $recaptcha_secret = getenv('RECAPTCHA_SECRET_KEY');
        if ($recaptcha_secret === false || $recaptcha_secret === '') {
            echo json_encode(["success" => false, "message" => "reCAPTCHA is not configured."]);
            exit();
        }
        $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
        
        if (empty($recaptcha_response)) {
            echo json_encode(["success" => false, "message" => "reCAPTCHA verification required. Please complete the reCAPTCHA verification."]);
            exit();
        }
        
        // Verify reCAPTCHA with Google
        $response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=".$recaptcha_secret."&response=".$recaptcha_response);
        $response_keys = json_decode($response, true);
        
        if (!$response_keys["success"]) {
            echo json_encode(["success" => false, "message" => "reCAPTCHA verification failed. Please try again."]);
            exit();
        }

        // --- Form Data Collection ---
        $first_name = trim($_POST["first_name"] ?? '');
        $last_name = trim($_POST["last_name"] ?? '');
        $email = trim($_POST["email"] ?? '');
        $password = trim($_POST["password"] ?? '');
        $confirm_password = (string) ($_POST["confirm-password"] ?? $_POST["confirm_password"] ?? '');
        $dob = trim($_POST["dob"] ?? '');
        $gender = trim($_POST["gender"] ?? '');
        $member_type = signup_normalize_member_type((string) ($_POST["member_type"] ?? ''));
        $waiver_acceptance = isset($_POST["waiver_acceptance"]) ? 1 : 0;
        $belt_color = signup_normalize_belt((string) ($_POST["belt_color"] ?? ''));
        $academy_id = 1; // Default to academy_id = 1 for "Catch Jiu Jitsu - Tainan"
        $line_id = trim($_POST["line_id"] ?? '');
        $address = trim($_POST["address"] ?? '');
        $chinese_name = trim($_POST["chinese_name"] ?? '');
        $phone = trim((string) ($_POST["phone"] ?? $_POST["phone_number"] ?? ''));
        $lang = trim($_POST["lang"] ?? 'en');

        $errors = signup_collect_common_errors([
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'password' => $password,
            'confirm_password' => $confirm_password,
            'dob' => $dob,
            'gender' => $gender,
            'member_type' => $member_type,
            'phone' => $phone,
            'line_id' => $line_id,
            'address' => $address,
            'waiver_acceptance' => $waiver_acceptance,
        ], $lang === 'zh' ? 'zh' : 'en');

        if (empty($errors) && $email !== '') {
            $sql = "SELECT id FROM users WHERE email = ?";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $email);
                if(mysqli_stmt_execute($stmt)){
                    mysqli_stmt_store_result($stmt);
                    if(mysqli_stmt_num_rows($stmt) > 0){
                        $errors[] = $lang === 'zh' ? '此電子郵件已被註冊。' : 'This email is already registered.';
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Debug: Log validation errors if any
        if (!empty($errors)) {
            error_log("Validation errors found: " . print_r($errors, true));
        }

        // Proceed if no errors
        if(empty($errors)){
            
            // Get the next available old_card number
            $sql_get_next_card = "SELECT MAX(CAST(old_card AS UNSIGNED)) as max_card FROM users WHERE role = 'member' AND old_card IS NOT NULL AND old_card != '' AND old_card REGEXP '^[0-9]+$'";
            $result_next_card = mysqli_query($link, $sql_get_next_card);
            $row_next_card = mysqli_fetch_assoc($result_next_card);
            $next_card_number = ($row_next_card['max_card'] ?: 0) + 1;
            
            // Insert user directly with verified status (no email verification needed)
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $has_phone = userAccountColumnExists($link, 'phone_number');
            if ($has_phone) {
                $sql = "INSERT INTO users (first_name, last_name, gender, email, phone_number, member_type, password_hash, belt_color, old_card, dob, is_verified, role, line_id, address, chinese_name, waiver_acceptance, academy_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'member', ?, ?, ?, ?, ?)";
            } else {
                $sql = "INSERT INTO users (first_name, last_name, gender, email, member_type, password_hash, belt_color, old_card, dob, is_verified, role, line_id, address, chinese_name, waiver_acceptance, academy_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'member', ?, ?, ?, ?, ?)";
            }

            if($stmt = mysqli_prepare($link, $sql)){
                if ($has_phone) {
                    mysqli_stmt_bind_param($stmt, "ssssssssssssssi",
                        $first_name,
                        $last_name,
                        $gender,
                        $email,
                        $phone,
                        $member_type,
                        $hashed_password,
                        $belt_color,
                        $next_card_number,
                        $dob,
                        $line_id,
                        $address,
                        $chinese_name,
                        $waiver_acceptance,
                        $academy_id
                    );
                } else {
                    mysqli_stmt_bind_param($stmt, "sssssssssssssi",
                        $first_name,
                        $last_name,
                        $gender,
                        $email,
                        $member_type,
                        $hashed_password,
                        $belt_color,
                        $next_card_number,
                        $dob,
                        $line_id,
                        $address,
                        $chinese_name,
                        $waiver_acceptance,
                        $academy_id
                    );
                }
                
                if(mysqli_stmt_execute($stmt)){
                    // Get the ID of the new user
                    $new_user_id = mysqli_insert_id($link);
                    $_SESSION['signup_upload_user_id'] = (int) $new_user_id;
                    $_SESSION['signup_upload_expires'] = time() + 600;

                    // Success response - user can now log in immediately
                    echo json_encode([
                        "success" => true, 
                        "message" => "Registration successful! You can now log in with your email and password.", 
                        "user_id" => $new_user_id
                    ]);
                    exit();

                } else {
                    error_log("User insertion SQL execution error: " . mysqli_error($link));
                    echo json_encode(["success" => false, "message" => "Something went wrong during registration. Please try again later."]);
                    exit();
                }
                mysqli_stmt_close($stmt);
            } else {
                error_log("SQL prepare statement error: " . mysqli_error($link));
                echo json_encode(["success" => false, "message" => "Database error during registration setup. Please try again later."]);
                exit();
            }
        } else {
            // Return all validation errors
            echo json_encode(["success" => false, "message" => implode(" ", $errors)]);
            exit();
        }
    } else {
        // Not a POST request
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit();
    }
} catch (Exception $e) {
    // Catch any other unexpected errors
    error_log("Unexpected error during signup process: " . $e->getMessage());
    ob_end_clean();
    echo json_encode(["success" => false, "message" => "An unexpected error occurred during registration. Please try again later."]);
    exit();
}

// If we reach here, something went wrong
ob_end_clean();
echo json_encode(["success" => false, "message" => "Unexpected end of script"]);
exit();
?>
