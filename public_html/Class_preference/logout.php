<?php
// Start session
session_start();

// Include session manager
require_once __DIR__ . '/../session_manager.php';

// Destroy session
destroySession();

// Redirect to login page
header('Location: login.php');
exit;
?>

