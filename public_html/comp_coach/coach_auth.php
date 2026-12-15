<?php
/**
 * Competition Coach Authentication System
 * 
 * This file provides centralized authentication for competition coach pages.
 * It handles coach login, session management, and access control.
 */

session_start();

// Include database configuration
require_once '../db_config.php';

/**
 * Require coach authentication
 * Redirects to login if not authenticated
 */
function requireCoachAccess() {
    if (!isCoachLoggedIn()) {
        header("Location: coach_login.php");
        exit;
    }
}

/**
 * Check if coach is logged in
 */
function isCoachLoggedIn() {
    return isset($_SESSION['coach_loggedin']) && $_SESSION['coach_loggedin'] === true;
}

/**
 * Get current coach ID from session
 */
function getCurrentCoachId() {
    return $_SESSION['coach_id'] ?? null;
}

/**
 * Get current coach username from session
 */
function getCurrentCoachUsername() {
    return $_SESSION['coach_username'] ?? null;
}

/**
 * Authenticate coach login
 */
function authenticateCoach($username, $password) {
    global $link;
    
    try {
        $stmt = $link->prepare("SELECT c.id, c.username, c.password_hash, c.full_name, c.academy_id, a.name as academy_name, a.logo_url as academy_logo, c.status FROM comp_coaches c LEFT JOIN academies a ON c.academy_id = a.id WHERE c.username = ? AND c.status = 'active'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $coach = $result->fetch_assoc();
            
            if (password_verify($password, $coach['password_hash'])) {
                // Update last login
                $updateStmt = $link->prepare("UPDATE comp_coaches SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
                $updateStmt->bind_param("i", $coach['id']);
                $updateStmt->execute();
                
                // Set session variables
                $_SESSION['coach_loggedin'] = true;
                $_SESSION['coach_id'] = $coach['id'];
                $_SESSION['coach_username'] = $coach['username'];
                $_SESSION['coach_name'] = $coach['full_name'];
                $_SESSION['coach_academy'] = $coach['academy_name'];
                $_SESSION['coach_academy_logo'] = $coach['academy_logo'];
                
                return ['success' => true, 'message' => 'Login successful'];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid username or password'];
        
    } catch (Exception $e) {
        error_log("Coach authentication error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Authentication error occurred'];
    }
}

/**
 * Logout coach
 */
function logoutCoach() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Check if coach has specific permission
 */
function coachHasPermission($permission_type) {
    global $link;
    
    if (!isCoachLoggedIn()) {
        return false;
    }
    
    $coach_id = getCurrentCoachId();
    
    try {
        $stmt = $link->prepare("SELECT granted FROM comp_coach_permissions WHERE coach_id = ? AND permission_type = ?");
        $stmt->bind_param("is", $coach_id, $permission_type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $permission = $result->fetch_assoc();
            return $permission['granted'] == 1;
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log("Permission check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get coach's directly assigned athletes
 */
function getCoachAthletes($coach_id) {
    global $link;
    
    try {
        $stmt = $link->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.account_status,
                   cca.assigned_date, cca.status as assignment_status, cca.notes,
                   ce.birth_year, ce.weight, ce.belt_level, ce.age_division, ce.weight_class,
                   ce.registration_status, ce.payment_status, ce.competition_id
            FROM users u
            INNER JOIN comp_coach_athletes cca ON u.id = cca.user_id
            LEFT JOIN competition_entries ce ON u.id = ce.user_id
            WHERE cca.coach_id = ? AND cca.status = 'active'
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $athletes = [];
        while ($row = $result->fetch_assoc()) {
            $athletes[] = $row;
        }
        
        return $athletes;
        
    } catch (Exception $e) {
        error_log("Get coach athletes error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get athletes from coach's academy who are registered for competitions
 * This function gives coaches access to athletes who are actively competing
 */
function getAllAcademyAthletes($coach_id) {
    global $link;
    
    try {
        // Get the coach's academy_id first
        $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return [];
        }
        
        $coach = $result->fetch_assoc();
        $academy_id = $coach['academy_id'];
        
        if (!$academy_id) {
            return [];
        }
        
        // Get athletes from this academy who are registered for competitions
        $stmt = $link->prepare("
            SELECT DISTINCT
                u.id,
                u.first_name,
                u.last_name,
                u.email,
                u.role,
                u.account_status,
                u.academy_id,
                u.created_at,
                u.profile_picture_url,
                cca.assigned_date,
                cca.status as assignment_status,
                cca.notes,
                ce.birth_year,
                ce.weight,
                ce.belt_level,
                ce.age_division,
                ce.weight_class,
                ce.registration_status,
                ce.payment_status,
                ce.competition_id,
                COUNT(DISTINCT ce.competition_id) as competition_count,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.date DESC SEPARATOR ', ') as competitions,
                (
                    SELECT COUNT(DISTINCT ce2.user_id)
                    FROM competition_entries ce2
                    WHERE ce2.competition_id = ce.competition_id
                    AND ce2.weight_class = ce.weight_class
                    AND ce2.age_division = ce.age_division
                    AND ce2.belt_level = ce.belt_level
                    AND ce2.registration_status = 'confirmed'
                ) as division_competitors_count
            FROM users u
            INNER JOIN competition_entries ce ON u.id = ce.user_id
            LEFT JOIN competitions c ON ce.competition_id = c.id
            LEFT JOIN comp_coach_athletes cca ON u.id = cca.user_id AND cca.coach_id = ? AND cca.status = 'active'
            WHERE ce.academy_id = ? AND (u.role = 'competitor' OR u.role = 'member') AND u.account_status = 'active'
            GROUP BY u.id
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->bind_param("ii", $coach_id, $academy_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $athletes = [];
        while ($row = $result->fetch_assoc()) {
            // Mark if athlete is directly assigned to this coach
            $row['is_directly_assigned'] = !empty($row['assigned_date']);
            $athletes[] = $row;
        }
        
        return $athletes;
        
    } catch (Exception $e) {
        error_log("Get all academy athletes error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all competitions
 */
function getAllCompetitions() {
    global $link;
    
    try {
        $stmt = $link->prepare("
            SELECT id, name, date, start_time, location, description, registration_deadline, max_participants, status
            FROM competitions
            ORDER BY date DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $competitions = [];
        while ($row = $result->fetch_assoc()) {
            $competitions[] = $row;
        }
        
        return $competitions;
        
    } catch (Exception $e) {
        error_log("Get competitions error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get competition divisions
 */
function getCompetitionDivisions($competition_id) {
    global $link;
    
    try {
        $stmt = $link->prepare("
            SELECT id, age_division, weight_class, min_weight, max_weight, max_participants, current_participants
            FROM competition_categories
            WHERE competition_id = ?
            ORDER BY age_division, min_weight
        ");
        $stmt->bind_param("i", $competition_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $divisions = [];
        while ($row = $result->fetch_assoc()) {
            $divisions[] = $row;
        }
        
        return $divisions;
        
    } catch (Exception $e) {
        error_log("Get competition divisions error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get live brackets - only divisions that have competitors, sorted by belt level
 */
function getLiveBrackets($competition_id) {
    global $link;
    
    try {
        $stmt = $link->prepare("
            SELECT DISTINCT
                cc.id,
                cc.age_division,
                cc.weight_class,
                cc.belt_level,
                cc.min_weight,
                cc.max_weight,
                cc.max_participants,
                COUNT(ce.id) as current_participants
            FROM competition_categories cc
            INNER JOIN competition_entries ce ON (
                cc.competition_id = ce.competition_id 
                AND cc.age_division = ce.age_division 
                AND cc.weight_class = ce.weight_class 
                AND cc.belt_level = ce.belt_level
            )
            WHERE cc.competition_id = ? 
            AND ce.registration_status = 'confirmed'
            GROUP BY cc.id, cc.age_division, cc.weight_class, cc.belt_level
            HAVING COUNT(ce.id) > 0
            ORDER BY 
                CASE cc.belt_level
                    WHEN 'White' THEN 1
                    WHEN 'Grey' THEN 2
                    WHEN 'Yellow' THEN 3
                    WHEN 'Orange' THEN 4
                    WHEN 'Green' THEN 5
                    WHEN 'Blue' THEN 6
                    WHEN 'Purple' THEN 7
                    WHEN 'Brown' THEN 8
                    WHEN 'Black' THEN 9
                    ELSE 10
                END,
                cc.age_division,
                cc.min_weight
        ");
        $stmt->bind_param("i", $competition_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $live_brackets = [];
        while ($row = $result->fetch_assoc()) {
            $live_brackets[] = $row;
        }
        
        return $live_brackets;
        
    } catch (Exception $e) {
        error_log("Get live brackets error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all athletes from coach's academy who are registered in competitions
 * Updated to use academy_id column in competition_entries table
 */
function getAcademyAthletesFromCompetitions($coach_id) {
    global $link;
    
    try {
        // Get the coach's academy_id first
        $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return [];
        }
        
        $coach = $result->fetch_assoc();
        $academy_id = $coach['academy_id'];
        
        if (!$academy_id) {
            return [];
        }
        
        // Get all athletes from this academy who are registered in competitions
        // Now using the academy_id column in competition_entries for better performance
        $stmt = $link->prepare("
            SELECT DISTINCT 
                u.id,
                u.first_name,
                u.last_name,
                u.email,
                u.role,
                u.account_status,
                ce.birth_year,
                ce.weight,
                ce.belt_level,
                ce.age_division,
                ce.weight_class,
                ce.registration_status,
                ce.payment_status,
                ce.payment_date,
                ce.registration_date,
                COUNT(ce.competition_id) as competition_count,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.date DESC SEPARATOR ', ') as competitions
            FROM users u
            INNER JOIN competition_entries ce ON u.id = ce.user_id
            INNER JOIN competitions c ON ce.competition_id = c.id
            WHERE ce.academy_id = ? AND (u.role = 'competitor' OR u.role = 'member') AND u.account_status = 'active'
            GROUP BY u.id
            ORDER BY u.first_name, u.last_name
        ");
        $stmt->bind_param("i", $academy_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $athletes = [];
        while ($row = $result->fetch_assoc()) {
            $athletes[] = $row;
        }
        
        return $athletes;
        
    } catch (Exception $e) {
        error_log("Get academy athletes from competitions error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get competition registration count for coach's academy
 * Updated to use academy_id column in competition_entries table
 */
function getAcademyCompetitionRegistrations($coach_id) {
    global $link;
    
    try {
        // Get the coach's academy_id first
        $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return [];
        }
        
        $coach = $result->fetch_assoc();
        $academy_id = $coach['academy_id'];
        
        if (!$academy_id) {
            return [];
        }
        
        // Get competition registration counts for this academy
        // Now using the academy_id column in competition_entries for better performance
        $stmt = $link->prepare("
            SELECT 
                c.id,
                c.name,
                c.date,
                COUNT(DISTINCT ce.user_id) as athlete_count
            FROM competitions c
            LEFT JOIN competition_entries ce ON c.id = ce.competition_id AND ce.academy_id = ?
            WHERE c.status = 'active'
            GROUP BY c.id
            ORDER BY c.date ASC
        ");
        $stmt->bind_param("i", $academy_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $competitions = [];
        while ($row = $result->fetch_assoc()) {
            $competitions[] = $row;
        }
        
        return $competitions;
        
    } catch (Exception $e) {
        error_log("Get academy competition registrations error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get count of coach's athletes registered in a specific competition
 */
function getCoachAthletesInCompetition($coach_id, $competition_id) {
    global $link;
    
    try {
        // Get the coach's academy_id first
        $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return 0;
        }
        
        $coach = $result->fetch_assoc();
        $academy_id = $coach['academy_id'];
        
        if (!$academy_id) {
            return 0;
        }
        
        // Count athletes from this academy registered in this competition
        $stmt = $link->prepare("
            SELECT COUNT(DISTINCT ce.user_id) as athlete_count
            FROM competition_entries ce
            WHERE ce.academy_id = ? 
            AND ce.competition_id = ? 
            AND ce.registration_status = 'confirmed'
        ");
        $stmt->bind_param("ii", $academy_id, $competition_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['athlete_count'];
        }
        
        return 0;
        
    } catch (Exception $e) {
        error_log("Get coach athletes in competition error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get coach's academy information
 */
function getCoachAcademyInfo($coach_id) {
    global $link;
    
    try {
        $stmt = $link->prepare("
            SELECT c.academy_id, a.name as academy_name, a.logo_url
            FROM comp_coaches c
            INNER JOIN academies a ON c.academy_id = a.id
            WHERE c.id = ? AND c.status = 'active'
        ");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
        
    } catch (Exception $e) {
        error_log("Get coach academy info error: " . $e->getMessage());
        return null;
    }
}

/**
 * Automatically assign a user to an academy based on coach's academy
 */
function assignUserToAcademy($user_id, $coach_id) {
    global $link;
    
    try {
        // Get coach's academy_id
        $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return false;
        }
        
        $coach = $result->fetch_assoc();
        $academy_id = $coach['academy_id'];
        
        if (!$academy_id) {
            return false;
        }
        
        // Get academy name
        $stmt = $link->prepare("SELECT name FROM academies WHERE id = ?");
        $stmt->bind_param("i", $academy_id);
        $stmt->execute();
        $academy_result = $stmt->get_result();
        $academy_name = $academy_result->fetch_assoc()['name'];
        
        // Update user's academy_id and academy name
        $stmt = $link->prepare("UPDATE users SET academy_id = ?, academy = ? WHERE id = ?");
        $stmt->bind_param("isi", $academy_id, $academy_name, $user_id);
        $stmt->execute();
        
        return true;
        
    } catch (Exception $e) {
        error_log("Assign user to academy error: " . $e->getMessage());
        return false;
    }
}
?>
