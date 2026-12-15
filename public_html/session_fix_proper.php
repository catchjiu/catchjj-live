<?php
// Proper session fix - no output before session_start()
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configure session BEFORE any output
ini_set('session.cookie_lifetime', 0);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

// Start session
session_start();

// Now we can output
?>
<!DOCTYPE html>
<html>
<head>
    <title>Session Fix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>Session Configuration Fix</h2>
        
        <h3>Current Session Settings:</h3>
        <ul>
            <li><strong>session.save_path:</strong> <?php echo ini_get('session.save_path'); ?></li>
            <li><strong>session.cookie_lifetime:</strong> <?php echo ini_get('session.cookie_lifetime'); ?></li>
            <li><strong>session.cookie_domain:</strong> <?php echo ini_get('session.cookie_domain'); ?></li>
            <li><strong>session.cookie_path:</strong> <?php echo ini_get('session.cookie_path'); ?></li>
            <li><strong>session.use_cookies:</strong> <?php echo ini_get('session.use_cookies'); ?></li>
            <li><strong>session.use_only_cookies:</strong> <?php echo ini_get('session.use_only_cookies'); ?></li>
        </ul>
        
        <h3>Session Status:</h3>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
        <p><strong>Session Status:</strong> 
            <?php if (session_status() === PHP_SESSION_ACTIVE): ?>
                <span class="text-success">✓ Active</span>
            <?php else: ?>
                <span class="text-danger">✗ Not Active</span>
            <?php endif; ?>
        </p>
        
        <?php
        // Test session functionality
        $_SESSION['test_var'] = 'test_value_' . time();
        ?>
        
        <h3>Session Test:</h3>
        <p>✓ Set test session variable: <?php echo $_SESSION['test_var']; ?></p>
        
        <h3>Current Session Variables:</h3>
        <?php if (empty($_SESSION)): ?>
            <p class="text-danger">No session variables found</p>
        <?php else: ?>
            <ul>
                <?php foreach ($_SESSION as $key => $value): ?>
                    <li><strong><?php echo htmlspecialchars($key); ?>:</strong> <?php echo htmlspecialchars($value); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <h3>Next Steps:</h3>
        <div class="alert alert-info">
            <ol>
                <li>If session is now <strong>Active</strong>, try <a href="checkout.php" class="btn btn-primary">Checkout</a></li>
                <li>If still not working, try <a href="test_login_session.php" class="btn btn-secondary">Test Login</a></li>
                <li>Make sure you're logged in on the main site first</li>
            </ol>
        </div>
    </div>
</body>
</html>
