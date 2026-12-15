<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Successful</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .success-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .success-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 3rem;
            text-align: center;
            max-width: 500px;
        }
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        .countdown {
            font-size: 1.2rem;
            color: #6c757d;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h2 class="text-success mb-3">
                <?php 
                $action = $_GET['action'] ?? 'assign';
                echo $action === 'assign' ? 'Athlete Assigned Successfully!' : 'Athlete Unassigned Successfully!';
                ?>
            </h2>
            
            <p class="text-muted mb-4">
                <?php 
                if ($action === 'assign') {
                    echo 'The athlete has been successfully assigned to you. You can now manage their training and competition preparation.';
                } else {
                    echo 'The athlete has been successfully unassigned from your coaching roster.';
                }
                ?>
            </p>
            
            <div class="d-grid gap-2">
                <a href="coach_dashboard.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-tachometer-alt me-2"></i>Return to Dashboard
                </a>
                
                <?php if ($action === 'assign'): ?>
                <a href="assign_athlete_handler.php?user_id=<?php echo $_GET['user_id'] ?? ''; ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-user-plus me-2"></i>Assign Another Athlete
                </a>
                <?php endif; ?>
            </div>
            
            <div class="countdown mt-4">
                <small>Redirecting to dashboard in <span id="timer">5</span> seconds...</small>
            </div>
        </div>
    </div>

    <script>
        // Set refresh flag for dashboard
        localStorage.setItem('refreshDashboard', 'true');
        
        // Countdown timer
        let timeLeft = 5;
        const timerElement = document.getElementById('timer');
        
        const countdown = setInterval(() => {
            timeLeft--;
            timerElement.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                clearInterval(countdown);
                window.location.href = 'coach_dashboard.php';
            }
        }, 1000);
    </script>
</body>
</html>
