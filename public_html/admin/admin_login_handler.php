<?php
// THE FIX: Include the database config FIRST. 
// This loads the session cookie settings BEFORE the session is started.
require_once "../db_config.php";

// Now that the settings are loaded, start the session.
session_start();

// If the user is already logged in as an admin, send them directly to the dashboard
if(isset($_SESSION["admin_loggedin"]) && $_SESSION["admin_loggedin"] === true){
    header("location: admin_dashboard.php");
    exit;
}

// Define variables to hold form data and any login errors
$email = "";
$login_err = "";

// Process the form only when it's submitted via POST
if($_SERVER["REQUEST_METHOD"] == "POST"){

    // 1. VALIDATE FORM INPUTS
    if(empty(trim($_POST["email"]))){
        $login_err = "Please enter your email.";
    } else{
        $email = trim($_POST["email"]);
    }
    
    if(empty(trim($_POST["password"]))){
        $login_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // 2. VALIDATE CREDENTIALS AGAINST DATABASE
    if(empty($login_err)){
        $sql = "SELECT id, first_name, last_name, email, password_hash, role FROM users WHERE email = ?";
        
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            $param_email = $email;
            
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1){                    
                    mysqli_stmt_bind_result($stmt, $id, $first_name, $last_name, $email_from_db, $hashed_password, $role);
                    if(mysqli_stmt_fetch($stmt)){
                        if(password_verify($password, $hashed_password)){
                            if($role === 'admin' || $role === 'coach'){
                                $_SESSION["admin_loggedin"] = true;
                                $_SESSION["id"] = $id;
                                $_SESSION["full_name"] = trim($first_name . " " . $last_name);
                                $_SESSION["email"] = $email_from_db;
                                $_SESSION["role"] = $role;                            
                                
                                header("location: admin_dashboard.php");
                                exit;
                            } else {
                                $login_err = "Access Denied. This portal is for authorized staff only.";
                            }
                        } else{
                            $login_err = "The email or password you entered is incorrect.";
                        }
                    }
                } else{
                    $login_err = "The email or password you entered is incorrect.";
                }
            } else{
                $login_err = "Oops! Something went wrong on our end. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $login_err = "Database error. Could not prepare your request.";
        }
    }
    
    mysqli_close($link);

    // 3. REDIRECT WITH ERROR
    if(!empty($login_err)){
        header("location: admin_login.html?error=" . urlencode($login_err));
        exit;
    }

} else {
    header("location: admin_login.html");
    exit;
}
?>
