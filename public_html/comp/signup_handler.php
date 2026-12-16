<?php

// Enable error display for debugging - REMOVE THESE LINES ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Increase upload limits to handle profile pictures
ini_set('upload_max_filesize', '10M');
ini_set('post_max_size', '12M');
ini_set('max_execution_time', 300);
ini_set('memory_limit', '256M');

// Set content type to JSON
header('Content-Type: application/json');

// Set error handler to return JSON instead of HTML
function jsonErrorHandler($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $error_message = "PHP Error: $errstr in $errfile on line $errline";
    echo json_encode(["success" => false, "message" => $error_message]);
    exit;
}
set_error_handler("jsonErrorHandler");

// Set exception handler to return JSON
function jsonExceptionHandler($exception) {
    $error_message = "PHP Exception: " . $exception->getMessage();
    echo json_encode(["success" => false, "message" => $error_message]);
    exit;
}
set_exception_handler("jsonExceptionHandler");

// Include the database config
require_once "../db_config.php"; 

// Now that the settings are loaded, start the session.
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

// --- reCAPTCHA Verification ---
$recaptcha_secret = getenv('RECAPTCHA_SECRET_KEY');
if ($recaptcha_secret === false || $recaptcha_secret === '') {
    echo json_encode(["success" => false, "message" => "reCAPTCHA is not configured."]);
    exit;
}
$recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
$response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=".$recaptcha_secret."&response=".$recaptcha_response);
$response_keys = json_decode($response, true);

if(intval($response_keys["success"]) !== 1) {
    echo json_encode(["success" => false, "message" => "reCAPTCHA verification failed. Please go back and try again."]);
    exit;
}

// --- Form Processing ---
if($_SERVER["REQUEST_METHOD"] == "POST"){

    // Initialize variables and errors
    $first_name = $last_name = $gender = $email = $password = $dob = $belt_color = $academy_id = "";
    $line_id = $address = $chinese_name = "";
    $waiver_acceptance = 0; // Default to 0 (false)

    $first_name_err = $last_name_err = $gender_err = $email_err = $password_err = $dob_err = $belt_color_err = $academy_id_err = "";
    $line_id_err = $address_err = $chinese_name_err = $waiver_acceptance_err = "";

    $lang = isset($_POST['lang']) && $_POST['lang'] === 'zh' ? 'zh' : 'en';
    
    // Validate all fields
    if(empty(trim($_POST["first_name"]))) $first_name_err = "Please enter a first name.";
    else $first_name = trim($_POST["first_name"]);

    if(empty(trim($_POST["last_name"]))) $last_name_err = "Please enter a last name.";
    else $last_name = trim($_POST["last_name"]);

    if(empty(trim($_POST["gender"]))) $gender_err = "Please select your gender.";
    else $gender = trim($_POST["gender"]);

    if(empty(trim($_POST["dob"]))) $dob_err = "Please enter your date of birth.";
    else $dob = trim($_POST["dob"]);

    if(empty(trim($_POST["belt_color"]))) $belt_color_err = "Please select your belt color.";
    else $belt_color = trim($_POST["belt_color"]);

    if(empty(trim($_POST["academy_id"]))) $academy_id_err = "Please select your academy.";
    else $academy_id = trim($_POST["academy_id"]);

    if(empty(trim($_POST["email"]))) $email_err = "Please enter an email.";
    else $email = trim($_POST["email"]);

    if(empty(trim($_POST["password"]))) $password_err = "Please enter a password.";
    elseif(strlen(trim($_POST["password"])) < 6) $password_err = "Password must have at least 6 characters.";
    else $password = trim($_POST["password"]);

    // New fields (optional, so no 'empty' check for error, just retrieve)
    $line_id = trim($_POST["line_id"] ?? '');
    $address = trim($_POST["address"] ?? '');
    $chinese_name = trim($_POST["chinese_name"] ?? '');
    
    // Profile picture handling
    $profile_picture_url = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Check for upload errors
        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $upload_error_messages = [
                UPLOAD_ERR_INI_SIZE => 'File size exceeds server limit.',
                UPLOAD_ERR_FORM_SIZE => 'File size exceeds form limit.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.'
            ];
            
            $error_message = $upload_error_messages[$_FILES['profile_picture']['error']] ?? 'Unknown upload error.';
            echo json_encode(["success" => false, "message" => "Profile picture upload failed: " . $error_message]);
            exit;
        }
        
        $file = $_FILES['profile_picture'];
        $file_name = $file['name'];
        $file_size = $file['size'];
        $file_tmp = $file['tmp_name'];
        $file_type = $file['type'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file_type, $allowed_types)) {
            echo json_encode(["success" => false, "message" => "Only JPG, JPEG, PNG & GIF files are allowed."]);
            exit;
        }
        
        // Validate file size (5MB max)
        if ($file_size > 5 * 1024 * 1024) {
            echo json_encode(["success" => false, "message" => "File size must be less than 5MB."]);
            exit;
        }
        
        // Generate unique filename
        $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
        $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
        $upload_path = "../uploads/profile_pictures/" . $unique_filename;
        
        // Create directory if it doesn't exist
        if (!is_dir("../uploads/profile_pictures/")) {
            if (!mkdir("../uploads/profile_pictures/", 0755, true)) {
                echo json_encode(["success" => false, "message" => "Failed to create upload directory."]);
                exit;
            }
        }
        
        // Move uploaded file
        if (move_uploaded_file($file_tmp, $upload_path)) {
            $profile_picture_url = "uploads/profile_pictures/" . $unique_filename;
        } else {
            echo json_encode(["success" => false, "message" => "Failed to upload profile picture. Please try again."]);
            exit;
        }
    }

    // Waiver acceptance (essential)
    if (!isset($_POST["waiver_acceptance"]) || $_POST["waiver_acceptance"] !== 'on') {
        $waiver_acceptance_err = "You must accept the waiver to sign up.";
    } else {
        $waiver_acceptance = 1; // Set to 1 (true) if checked
    }

    // Check if email is already taken
    if(empty($email_err)) {
        $sql = "SELECT id FROM users WHERE email = ?";
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $email);
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                if(mysqli_stmt_num_rows($stmt) == 1){
                    $email_err = "This email is already taken.";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

    // Check if there are any errors
    if(empty($first_name_err) && empty($last_name_err) && empty($gender_err) && empty($email_err) && empty($password_err) && empty($dob_err) && empty($belt_color_err) && empty($academy_id_err) && empty($waiver_acceptance_err)) {
        
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user into database (no verification token, user is verified immediately)
        $sql = "INSERT INTO users (first_name, last_name, gender, email, password_hash, dob, belt_color, academy_id, line_id, address, chinese_name, waiver_acceptance, role, is_verified, profile_picture_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'competitor', TRUE, ?, NOW())";
        
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "sssssssssssss", $first_name, $last_name, $gender, $email, $hashed_password, $dob, $belt_color, $academy_id, $line_id, $address, $chinese_name, $waiver_acceptance, $profile_picture_url);
            
            if(mysqli_stmt_execute($stmt)){
                $new_user_id = mysqli_insert_id($link);
                
                // --- Send Admin Notification Email ---
                $admin_mail = new PHPMailer(true);

                try {
                    // Server settings
                    $admin_mail->isSMTP();
                    $admin_mail->Host        = (getenv('SMTP_HOST') ?: 'mail.stackmail.com');
                    $admin_mail->SMTPAuth    = true;
                    $admin_mail->Username    = (getenv('SMTP_USER') ?: '');
                    $admin_mail->Password    = (getenv('SMTP_PASS') ?: '');
                    $admin_mail->SMTPSecure = ((getenv('SMTP_SECURE') ?: 'ssl') === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS);
                    $admin_mail->Port        = (int)(getenv('SMTP_PORT') ?: 465);
                    $admin_mail->CharSet     = 'UTF-8';

                    // Recipients
                    $admin_mail->setFrom((getenv('SMTP_FROM') ?: 'info@catchjj.com'), 'System Notification');
                    $admin_mail->addAddress('catchjiujitsu@gmail.com', 'Admin');

                    // Content
                    $admin_mail->isHTML(true);
                    $admin_mail->Subject = 'New Competitor Registration: ' . htmlspecialchars($first_name);
                    $admin_mail->Body    = "
                        <h2>New Competitor Registration Complete</h2>
                        <p>A new competitor has successfully registered and their account is immediately active.</p>
                        <h3>Competitor Details:</h3>
                        <ul>
                            <li><strong>Name:</strong> " . htmlspecialchars($first_name) . " " . htmlspecialchars($last_name) . "</li>
                            <li><strong>Email:</strong> " . htmlspecialchars($email) . "</li>
                            <li><strong>Date of Birth:</strong> " . htmlspecialchars($dob) . "</li>
                            <li><strong>Belt Color:</strong> " . htmlspecialchars($belt_color) . "</li>
                            <li><strong>Academy ID:</strong> " . htmlspecialchars($academy_id) . "</li>
                            <li><strong>Role:</strong> Competitor</li>
                            <li><strong>Line ID:</strong> " . htmlspecialchars($line_id) . "</li>
                            <li><strong>Address:</strong> " . htmlspecialchars($address) . "</li>
                            <li><strong>Chinese Name:</strong> " . htmlspecialchars($chinese_name) . "</li>
                            <li><strong>Profile Picture:</strong> " . ($profile_picture_url ? 'Uploaded' : 'Not provided') . "</li>
                            <li><strong>Waiver Accepted:</strong> " . ($waiver_acceptance ? 'Yes' : 'No') . "</li>
                        </ul>
                        <h3>Account Status:</h3>
                        <p><strong>Account is immediately verified and active.</strong> The competitor can now log in and access competition features.</p>
                        <p>No admin action required - the account is ready to use.</p>
                    ";
                    
                    $admin_mail->send();
                } catch (Exception $e) {
                    // Log error if admin email fails, but don't stop the process for the user
                    error_log("Admin notification email could not be sent. Mailer Error: {$admin_mail->ErrorInfo}");
                }

                // Success response - redirect to login page
                $success_message = ($lang === 'zh') ? 
                    "註冊成功！您的帳戶已激活，請立即登入。" :
                    "Registration successful! Your account is now active. Please log in.";
                
                echo json_encode([
                    "success" => true, 
                    "message" => $success_message,
                    "redirect" => "../login.html"
                ]);
                
            } else {
                $error_message = ($lang === 'zh') ? 
                    "發生錯誤。請稍後再試。" :
                    "Something went wrong. Please try again later.";
                echo json_encode(["success" => false, "message" => $error_message]);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $error_message = ($lang === 'zh') ? 
                "發生錯誤。請稍後再試。" :
                "Something went wrong. Please try again later.";
            echo json_encode(["success" => false, "message" => $error_message]);
        }
        
    } else {
        // There are validation errors
        $error_messages = [];
        if(!empty($first_name_err)) $error_messages[] = $first_name_err;
        if(!empty($last_name_err)) $error_messages[] = $last_name_err;
        if(!empty($email_err)) $error_messages[] = $email_err;
        if(!empty($password_err)) $error_messages[] = $password_err;
        if(!empty($dob_err)) $error_messages[] = $dob_err;
        if(!empty($belt_color_err)) $error_messages[] = $belt_color_err;
        if(!empty($academy_id_err)) $error_messages[] = $academy_id_err;
        if(!empty($waiver_acceptance_err)) $error_messages[] = $waiver_acceptance_err;
        
        $error_message = implode(" ", $error_messages);
        echo json_encode(["success" => false, "message" => $error_message]);
    }
    
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
}

mysqli_close($link);
?>
