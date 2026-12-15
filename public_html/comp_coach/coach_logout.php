<?php
require_once 'coach_auth.php';

// Logout the coach
logoutCoach();

// Redirect to login page
header("Location: coach_login.php");
exit;
?>
