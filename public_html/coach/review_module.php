<?php
// Start session
session_start();

// Check if db_config exists and load it
$db_config_path = "../db_config.php";
if (!file_exists($db_config_path)) {
    error_log("Review module - db_config.php not found at: " . realpath($db_config_path));
    // Try alternative paths
    $alt_paths = ["../../db_config.php", "../db_config.php", "db_config.php"];
    foreach ($alt_paths as $path) {
        if (file_exists($path)) {
            $db_config_path = $path;
            error_log("Review module - Found db_config.php at: " . realpath($path));
            break;
        }
    }
}

require_once $db_config_path;

// Check if user is logged in and is a coach or admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["id"]) || !in_array($_SESSION["role"], ['admin', 'coach'])) {
    header('Location: ../login.html');
    exit();
}

$user_id = $_SESSION["id"];

// AJAX handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'get_pending_reviews':
            // Debug logging
            error_log("get_pending_reviews called with user_id: " . $user_id);
            error_log("Session data: " . print_r($_SESSION, true));
            error_log("User ID from session: " . ($_SESSION["id"] ?? 'NOT SET'));
            error_log("User role from session: " . ($_SESSION["role"] ?? 'NOT SET'));
            error_log("Logged in status: " . ($_SESSION["loggedin"] ?? 'NOT SET'));
            
            $sql = "SELECT 
                cl.id,
                cl.class_date,
                cl.techniques_taught,
                cl.attendance_count,
                cl.what_went_well,
                cl.improvements_needed,
                cl.notes,
                cl.youtube_video_url,
                cl.submitted_for_review,
                cl.review_status,
                c.name,
                c.name_zh,
                u.first_name,
                u.last_name,
                u.profile_picture_url,
                CASE WHEN cl.coach_id = ? THEN 1 ELSE 0 END as is_own_class
            FROM coaching_logs cl
            LEFT JOIN classes c ON cl.class_id = c.id
            LEFT JOIN users u ON cl.coach_id = u.id
            WHERE cl.submitted_for_review = 1
            ORDER BY is_own_class ASC, cl.created_at DESC";
            
            error_log("SQL Query: " . $sql);
            
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                error_log("Prepare failed: " . mysqli_error($link));
                echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . mysqli_error($link)]);
                break;
            }
            
            mysqli_stmt_bind_param($stmt, 'i', $user_id);
            if (!mysqli_stmt_execute($stmt)) {
                error_log("Execute failed: " . mysqli_stmt_error($stmt));
                echo json_encode(['success' => false, 'message' => 'Database execute failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $result = mysqli_stmt_get_result($stmt);
            if (!$result) {
                error_log("Get result failed: " . mysqli_stmt_error($stmt));
                echo json_encode(['success' => false, 'message' => 'Database get result failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $pending_reviews = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $pending_reviews[] = $row;
            }
            
            error_log("Found " . count($pending_reviews) . " pending reviews");
            echo json_encode(['success' => true, 'pending_reviews' => $pending_reviews]);
            break;
            
        case 'get_comments':
            $coaching_log_id = $_POST['coaching_log_id'];
            
            $sql = "SELECT 
                cr.id,
                cr.comment_text,
                cr.rating,
                cr.parent_comment_id,
                cr.created_at,
                u.first_name,
                u.last_name,
                u.profile_picture_url
            FROM coaching_reviews cr
            LEFT JOIN users u ON cr.reviewer_id = u.id
            WHERE cr.coaching_log_id = ?
            ORDER BY cr.parent_comment_id ASC, cr.created_at ASC";
            
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, 'i', $coaching_log_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $comments = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $comments[] = $row;
            }
            
            echo json_encode(['success' => true, 'comments' => $comments]);
            break;
            
        case 'add_comment':
            $coaching_log_id = $_POST['coaching_log_id'];
            $comment_text = $_POST['comment_text'];
            $rating = isset($_POST['rating']) && $_POST['rating'] !== '' ? $_POST['rating'] : null;
            $parent_comment_id = isset($_POST['parent_comment_id']) && $_POST['parent_comment_id'] !== '' ? $_POST['parent_comment_id'] : null;
            
            $sql = "INSERT INTO coaching_reviews (coaching_log_id, reviewer_id, parent_comment_id, comment_text, rating) VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, 'iissi', $coaching_log_id, $user_id, $parent_comment_id, $comment_text, $rating);
            
            if (mysqli_stmt_execute($stmt)) {
                $comment_id = mysqli_insert_id($link);
                
                // Get the newly created comment with user info
                $get_comment_sql = "SELECT 
                    cr.id,
                    cr.comment_text,
                    cr.rating,
                    cr.parent_comment_id,
                    cr.created_at,
                    u.first_name,
                    u.last_name,
                    u.profile_picture_url
                FROM coaching_reviews cr
                LEFT JOIN users u ON cr.reviewer_id = u.id
                WHERE cr.id = ?";
                
                $get_stmt = mysqli_prepare($link, $get_comment_sql);
                mysqli_stmt_bind_param($get_stmt, 'i', $comment_id);
                mysqli_stmt_execute($get_stmt);
                $comment_result = mysqli_stmt_get_result($get_stmt);
                $new_comment = mysqli_fetch_assoc($comment_result);
                
                echo json_encode(['success' => true, 'comment' => $new_comment]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add comment']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
    exit();
}

// Translations are now defined directly in JavaScript
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peer Review Module</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .card { background: white; border-radius: 0.5rem; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); }
        .loader { border: 4px solid #f3f3f3; border-top: 4px solid #3498db; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .comment-thread { border-left: 2px solid #e5e7eb; margin-left: 1rem; padding-left: 1rem; }
        .comment-input { resize: none; min-height: 60px; }
        .rating-dropdown { min-width: 120px; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <div class="flex justify-between items-start mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 lang" data-lang-en="Peer Review Module" data-lang-zh="同儕審查模組">Peer Review Module</h1>
                <p class="text-gray-500 lang" data-lang-en="Review and discuss other coaches' classes. Build on ideas and share feedback." data-lang-zh="審查並討論其他教練的課程。建立想法並分享反饋。">Review and discuss other coaches' classes. Build on ideas and share feedback.</p>
            </div>
            <div class="flex items-center gap-4">
                <div id="lang-switcher-desktop" class="flex items-center space-x-2 text-sm">
                    <button id="lang-en-desktop" class="font-bold text-blue-600">EN</button>
                    <span class="text-gray-300">|</span>
                    <button id="lang-zh-desktop" class="font-normal text-gray-500 hover:text-blue-600">中文</button>
                </div>
                <a href="coach_dashboard.php" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition">
                    <span class="lang" data-lang-en="← Back to Dashboard" data-lang-zh="← 返回儀表板">← Back to Dashboard</span>
                </a>
            </div>
        </div>

        <div class="card p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 lang" data-lang-en="Pending Reviews" data-lang-zh="待審查">Pending Reviews</h2>
            <div id="pending-reviews-list" class="space-y-4">
                <div class="loader mx-auto"></div>
            </div>
        </div>
    </div>

    <!-- Comment Modal -->
    <div id="comment-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 h-full w-full hidden modal overflow-y-auto pt-10">
        <div class="relative mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-xl bg-white mb-10">
            <div class="flex justify-between items-center pb-3 border-b">
                <p class="text-2xl font-bold lang" data-lang-en="Add Comment" data-lang-zh="新增評論">Add Comment</p>
                <button id="close-comment-modal" class="text-gray-700 text-3xl leading-none hover:text-black">&times;</button>
            </div>
            <div class="mt-4">
                <form id="comment-form">
                    <input type="hidden" name="coaching_log_id" id="coaching_log_id_input">
                    <input type="hidden" name="parent_comment_id" id="parent_comment_id_input" value="">
                    
                    <!-- Class Information Display -->
                    <div id="class-info-display" class="bg-gray-50 p-4 rounded-lg mb-4">
                        <!-- Class info will be populated here -->
                    </div>

                    <!-- Comment Form -->
                    <div class="space-y-4">
                        <div>
                            <label for="comment_text" class="font-semibold text-gray-700 lang" data-lang-en="Your Comment" data-lang-zh="您的評論">Your Comment</label>
                            <textarea name="comment_text" id="comment_text" rows="3" class="w-full p-2 border rounded mt-1 bg-gray-50 comment-input" placeholder="Share your thoughts, feedback, or suggestions..."></textarea>
                        </div>
                        
                        <div>
                            <label for="rating" class="font-semibold text-gray-700 lang" data-lang-en="Rating (Optional)" data-lang-zh="評分（可選）">Rating (Optional)</label>
                            <select name="rating" id="rating" class="w-full p-2 border rounded mt-1 bg-gray-50 rating-dropdown">
                                <option value="">No rating</option>
                                <option value="1">1 - Poor</option>
                                <option value="2">2 - Below Average</option>
                                <option value="3">3 - Average</option>
                                <option value="4">4 - Above Average</option>
                                <option value="5">5 - Good</option>
                                <option value="6">6 - Very Good</option>
                                <option value="7">7 - Excellent</option>
                                <option value="8">8 - Outstanding</option>
                                <option value="9">9 - Exceptional</option>
                                <option value="10">10 - Perfect</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-6 text-right space-x-3">
                        <button type="button" id="cancel-comment" class="bg-gray-500 text-white font-bold py-2 px-6 rounded-lg hover:bg-gray-600 transition">
                            <span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span>
                        </button>
                        <button type="submit" class="bg-blue-600 text-white font-bold py-2 px-6 rounded-lg hover:bg-blue-700 transition">
                            <span class="lang" data-lang-en="Submit" data-lang-zh="提交">Submit</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Define translations globally to avoid scope issues
    const translations = {
        'en': {
            'peer_review_module': 'Peer Review Module',
            'peer_review_desc': 'Review and discuss other coaches\' classes. Build on ideas and share feedback.',
            'back_to_dashboard': '← Back to Dashboard',
            'pending_reviews': 'Pending Reviews',
            'no_pending_reviews': 'No classes submitted for review yet.',
            'class_date': 'Class Date',
            'class_taught_by': 'Taught by',
            'techniques_taught': 'Techniques Taught',
            'attendance': 'Attendance',
            'what_went_well': 'What Went Well',
            'improvements_needed': 'Improvements Needed',
            'notes': 'Notes',
            'youtube_video': 'YouTube Video',
            'watch_video': 'Watch Video',
            'your_class': 'Your Class',
            'waiting_for_reviews': 'Waiting for peer reviews',
            'add_comment': 'Add Comment',
            'reply': 'Reply',
            'submit': 'Submit',
            'cancel': 'Cancel',
            'comment_placeholder': 'Share your thoughts, feedback, or suggestions...',
            'rating_placeholder': 'Rate this class (optional)',
            'no_comments': 'No comments yet. Be the first to share your thoughts!',
            'load_comments': 'Load Comments',
            'hide_comments': 'Hide Comments'
        },
        'zh': {
            'peer_review_module': '同儕審查模組',
            'peer_review_desc': '審查並討論其他教練的課程。建立想法並分享反饋。',
            'back_to_dashboard': '← 返回儀表板',
            'pending_reviews': '待審查',
            'no_pending_reviews': '尚未提交課程進行審查。',
            'class_date': '課程日期',
            'class_taught_by': '授課教練',
            'techniques_taught': '教授技巧',
            'attendance': '出席人數',
            'what_went_well': '做得好的地方',
            'improvements_needed': '需要改進的地方',
            'notes': '備註',
            'youtube_video': 'YouTube 影片',
            'watch_video': '觀看影片',
            'your_class': '您的課程',
            'waiting_for_reviews': '等待同儕審查',
            'add_comment': '新增評論',
            'reply': '回覆',
            'submit': '提交',
            'cancel': '取消',
            'comment_placeholder': '分享您的想法、反饋或建議...',
            'rating_placeholder': '評分此課程（可選）',
            'no_comments': '尚無評論。成為第一個分享想法的人！',
            'load_comments': '載入評論',
            'hide_comments': '隱藏評論'
        }
    };

    

    // Global variables
    let pendingReviewsList, commentModal, closeCommentModalBtn, commentForm, cancelCommentBtn;
    let currentLang = localStorage.getItem('coachLang') || 'en';
    let currentCoachingLogId = null;
    
    // Gemini API configuration
    const GEMINI_API_KEY = <?php echo json_encode((string)(getenv('GEMINI_REVIEW_API_KEY') ?: '')); ?>;
    const GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent';

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DOM elements
        pendingReviewsList = document.getElementById('pending-reviews-list');
        commentModal = document.getElementById('comment-modal');
        closeCommentModalBtn = document.getElementById('close-comment-modal');
        commentForm = document.getElementById('comment-form');
        cancelCommentBtn = document.getElementById('cancel-comment');

        function updateLanguage() {
            document.querySelectorAll('.lang').forEach(el => {
                const text = el.getAttribute(`data-lang-${currentLang}`);
                if (text) el.textContent = text;
            });
            
            const allEnBtns = document.querySelectorAll('#lang-en-desktop');
            const allZhBtns = document.querySelectorAll('#lang-zh-desktop');
            
            allEnBtns.forEach(btn => {
                btn.classList.toggle('font-bold', currentLang === 'en');
                btn.classList.toggle('text-blue-600', currentLang === 'en');
                btn.classList.toggle('text-gray-500', currentLang !== 'en');
            });
            
            allZhBtns.forEach(btn => {
                btn.classList.toggle('font-bold', currentLang === 'zh');
                btn.classList.toggle('text-blue-600', currentLang === 'zh');
                btn.classList.toggle('text-gray-500', currentLang !== 'zh');
            });
        }

        function setLanguage(lang) {
            currentLang = lang;
            localStorage.setItem('coachLang', lang);
            updateLanguage();
            loadPendingReviews();
        }

        document.querySelectorAll('#lang-en-desktop').forEach(btn => btn.addEventListener('click', () => setLanguage('en')));
        document.querySelectorAll('#lang-zh-desktop').forEach(btn => btn.addEventListener('click', () => setLanguage('zh')));

        function getProfilePictureUrl(profilePictureUrl) {
            if (!profilePictureUrl || profilePictureUrl === '') {
                return 'https://placehold.co/40x40/e2e8f0/333333?text=👤';
            }
            
            if (profilePictureUrl.startsWith('http://') || profilePictureUrl.startsWith('https://')) {
                return profilePictureUrl;
            }
            
            const currentPath = window.location.pathname;
            const basePath = currentPath.substring(0, currentPath.lastIndexOf('/'));
            const rootPath = basePath.substring(0, basePath.lastIndexOf('/'));
            
            return `${window.location.origin}${rootPath}/${profilePictureUrl}`;
        }

        function getYouTubeEmbedUrl(url) {
            if (!url) return '';
            
            // Handle different YouTube URL formats
            let videoId = '';
            
            if (url.includes('youtube.com/watch?v=')) {
                videoId = url.split('v=')[1];
            } else if (url.includes('youtu.be/')) {
                videoId = url.split('youtu.be/')[1];
            } else if (url.includes('youtube.com/embed/')) {
                videoId = url.split('embed/')[1];
            }
            
            // Remove any additional parameters
            if (videoId.includes('&')) {
                videoId = videoId.split('&')[0];
            }
            
            return `https://www.youtube.com/embed/${videoId}`;
        }

        async function translateText(text, targetLang) {
            try {
                console.log(`translateText called with text: "${text}", targetLang: ${targetLang}`);
                console.log(`Gemini API URL: ${GEMINI_API_URL}`);
                console.log(`Gemini API Key: ${GEMINI_API_KEY ? 'Set' : 'Not set'}`);
                
                const requestBody = {
                    contents: [{
                        parts: [{
                            text: `Translate the following text to ${targetLang === 'zh' ? 'Traditional Chinese' : 'English'}. Only return the translation, nothing else: ${text}`
                        }]
                    }]
                };
                
                console.log('Request body:', requestBody);
                
                const response = await fetch(`${GEMINI_API_URL}?key=${GEMINI_API_KEY}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(requestBody)
                });

                console.log('Response status:', response.status);
                const data = await response.json();
                console.log('Response data:', data);
                
                // Check if there's an error in the response
                if (data.error) {
                    console.error('Gemini API error:', data.error);
                    console.error('Full error response:', JSON.stringify(data.error, null, 2));
                    
                    // Try to provide a helpful error message
                    if (data.error.code === 400) {
                        throw new Error('Invalid request to Gemini API. Please check the API key and request format.');
                    } else if (data.error.code === 403) {
                        throw new Error('Access denied to Gemini API. Please check the API key.');
                    } else if (data.error.code === 429) {
                        throw new Error('Rate limit exceeded for Gemini API. Please try again later.');
                    } else {
                        throw new Error(`Gemini API error: ${data.error.message || 'Unknown error'}`);
                    }
                }
                
                if (data.candidates && data.candidates[0] && data.candidates[0].content) {
                    const translation = data.candidates[0].content.parts[0].text;
                    console.log(`Translation successful: "${translation}"`);
                    return translation;
                } else if (data.promptFeedback && data.promptFeedback.blockReason) {
                    // Handle blocked prompts
                    console.error('Prompt blocked:', data.promptFeedback);
                    throw new Error(`Prompt blocked: ${data.promptFeedback.blockReason}`);
                } else {
                    console.error('Invalid response structure:', data);
                    console.error('Response keys:', Object.keys(data));
                    throw new Error('Invalid response from Gemini API');
                }
            } catch (error) {
                console.error('Translation error:', error);
                
                // Try a simple fallback translation for common phrases
                if (targetLang === 'zh') {
                    // Simple English to Chinese fallback
                    const fallbackTranslations = {
                        'good': '好',
                        'bad': '壞',
                        'excellent': '優秀',
                        'poor': '差',
                        'great': '很好',
                        'terrible': '可怕',
                        'amazing': '驚人',
                        'awful': '糟糕'
                    };
                    
                    const lowerText = text.toLowerCase().trim();
                    if (fallbackTranslations[lowerText]) {
                        console.log(`Using fallback translation: "${fallbackTranslations[lowerText]}"`);
                        return fallbackTranslations[lowerText];
                    }
                } else if (targetLang === 'en') {
                    // Simple Chinese to English fallback
                    const fallbackTranslations = {
                        '好': 'good',
                        '壞': 'bad',
                        '優秀': 'excellent',
                        '差': 'poor',
                        '很好': 'great',
                        '可怕': 'terrible',
                        '驚人': 'amazing',
                        '糟糕': 'awful'
                    };
                    
                    if (fallbackTranslations[text]) {
                        console.log(`Using fallback translation: "${fallbackTranslations[text]}"`);
                        return fallbackTranslations[text];
                    }
                }
                
                return text; // Return original text if translation fails
            }
        }



        async function apiCall(action, formData) {
            formData.append('action', action);
            try {
                const response = await fetch(window.location.pathname, { method: 'POST', body: formData });
                return await response.json();
            } catch (error) {
                console.error('API Call Error:', error);
                return { success: false, message: 'A network error occurred.' };
            }
        }

        // Helper function to create translate button HTML string
        function createTranslateButtonHTML(text, currentLang) {
            console.log(`createTranslateButtonHTML called with text: "${text}", currentLang: ${currentLang}`);
            
            if (!text || text === 'N/A') {
                console.log('Text is empty or N/A, returning empty string');
                return '';
            }
            
            const buttonText = currentLang === 'zh' ? '翻譯' : 'Translate';
            const buttonHTML = `<button class="translate-btn bg-blue-100 text-blue-700 text-xs px-2 py-1 rounded hover:bg-blue-200 transition ml-2" data-text="${text}" data-lang="${currentLang}">${buttonText}</button>`;
            
            console.log('Created translate button HTML:', buttonHTML);
            return buttonHTML;
        }

        // Function to handle translate button clicks
        async function handleTranslateButtonClick(button) {
            console.log('handleTranslateButtonClick called with button:', button);
            
            const text = button.getAttribute('data-text');
            const currentLang = button.getAttribute('data-lang');
            const originalText = button.parentElement.querySelector('.original-text');
            let translatedText = button.parentElement.querySelector('.translated-text');
            
            console.log('Text to translate:', text);
            console.log('Current language:', currentLang);
            console.log('Original text element:', originalText);
            console.log('Translated text element:', translatedText);
            
            if (translatedText && !translatedText.classList.contains('hidden')) {
                // Toggle back to original
                console.log('Toggling back to original text');
                originalText.classList.remove('hidden');
                translatedText.classList.add('hidden');
                button.textContent = currentLang === 'zh' ? '翻譯' : 'Translate';
            } else {
                // Show loading state
                console.log('Starting translation...');
                button.textContent = '...';
                button.disabled = true;
                
                try {
                    // Auto-detect language and translate to opposite
                    const hasChinese = /[\u4e00-\u9fff]/.test(text);
                    const targetLang = hasChinese ? 'en' : 'zh';
                    
                    console.log(`Translating text: "${text}" from ${hasChinese ? 'Chinese' : 'English'} to ${targetLang}`);
                    
                    // Translate the text
                    const translation = await translateText(text, targetLang);
                    console.log(`Translation result: "${translation}"`);
                    
                    // Create or update translated text element
                    if (!translatedText) {
                        translatedText = document.createElement('div');
                        translatedText.className = 'translated-text text-gray-600 italic mt-1';
                        button.parentElement.appendChild(translatedText);
                        console.log('Created new translated text element');
                    }
                    
                    translatedText.textContent = translation;
                    
                    // Hide original and show translation
                    originalText.classList.add('hidden');
                    translatedText.classList.remove('hidden');
                    button.textContent = hasChinese ? '中文' : 'English';
                    
                    console.log('Translation complete, text toggled');
                    
                } catch (error) {
                    console.error('Translation failed:', error);
                    button.textContent = 'Error';
                } finally {
                    // Re-enable button
                    button.disabled = false;
                }
            }
        }

        // Main function to load pending reviews
        async function loadPendingReviews() {
            if (!pendingReviewsList) {
                console.error('DOM not ready yet');
                return;
            }
            
            pendingReviewsList.innerHTML = '<div class="loader mx-auto"></div>';
            
            try {
                console.log('Loading pending reviews...');
                const result = await apiCall('get_pending_reviews', new FormData());
                console.log('API Response:', result);
                
                if (result.success && result.pending_reviews && result.pending_reviews.length > 0) {
                    pendingReviewsList.innerHTML = '';
                    result.pending_reviews.forEach(review => {
                        const className = currentLang === 'zh' && review.name_zh ? review.name_zh : review.name;
                        const isOwnClass = review.is_own_class == 1;
                        const cardClass = isOwnClass ? 'bg-green-50 border-green-200' : 'bg-blue-50 border-blue-200';
                        const textClass = isOwnClass ? 'text-green-800' : 'text-blue-800';
                        
                        const el = document.createElement('div');
                        el.className = `${cardClass} p-4 rounded-lg border`;
                        el.innerHTML = `
                            <div class="space-y-4">
                                <!-- Class Header -->
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3 mb-2">
                                            <img src="${getProfilePictureUrl(review.profile_picture_url)}" alt="Coach" class="w-10 h-10 rounded-full object-cover">
                                            <div>
                                                <p class="font-bold ${textClass}">${className}</p>
                                                <p class="text-sm ${textClass}">${formatDate(review.class_date)}</p>
                                                <p class="text-xs ${textClass}">${translations[currentLang]['class_taught_by']}: ${review.first_name} ${review.last_name}</p>
                                                ${isOwnClass ? `<span class="inline-block bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full mt-1">${translations[currentLang]['your_class']}</span>` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    <button class="add-comment-btn bg-blue-500 text-white text-sm font-bold py-2 px-4 rounded hover:bg-blue-600 transition" 
                                             data-coaching-log-id="${review.id}">
                                        ${translations[currentLang]['add_comment']}
                                    </button>
                                    ${isOwnClass ? `<span class="inline-block bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full ml-2">${translations[currentLang]['your_class']}</span>` : ''}
                                </div>
                                
                                <!-- Class Details -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p class="font-semibold">${translations[currentLang]['techniques_taught']}:</p>
                                        <div class="relative">
                                            <div class="original-text text-gray-700">${review.techniques_taught || 'N/A'}</div>
                                            <div class="translated-text text-gray-600 italic hidden"></div>
                                            ${createTranslateButtonHTML(review.techniques_taught, currentLang)}
                                        </div>
                                    </div>
                                    <div>
                                        <p class="font-semibold">${translations[currentLang]['attendance']}:</p>
                                        <p class="text-gray-700">${review.attendance_count}</p>
                                    </div>
                                </div>
                                
                                ${review.what_went_well ? `
                                <div>
                                    <p class="font-semibold text-sm">${translations[currentLang]['what_went_well']}:</p>
                                    <div class="relative">
                                        <div class="original-text text-gray-700">${review.what_went_well}</div>
                                        <div class="translated-text text-gray-600 italic hidden"></div>
                                        ${createTranslateButtonHTML(review.what_went_well, currentLang)}
                                    </div>
                                </div>
                                ` : ''}
                                ${review.improvements_needed ? `
                                <div>
                                    <p class="font-semibold text-sm">${translations[currentLang]['improvements_needed']}:</p>
                                    <div class="relative">
                                        <div class="original-text text-gray-700">${review.improvements_needed}</div>
                                        <div class="translated-text text-gray-600 italic hidden"></div>
                                        ${createTranslateButtonHTML(review.improvements_needed, currentLang)}
                                    </div>
                                </div>
                                ` : ''}
                                ${review.notes ? `
                                <div>
                                    <p class="font-semibold text-sm">${translations[currentLang]['notes']}:</p>
                                    <div class="relative">
                                        <div class="original-text text-gray-700">${review.notes}</div>
                                        <div class="translated-text text-gray-600 italic hidden"></div>
                                        ${createTranslateButtonHTML(review.notes, currentLang)}
                                    </div>
                                </div>
                                ` : ''}
                                ${review.youtube_video_url ? `
                                <div>
                                    <p class="font-semibold text-sm mb-2">${translations[currentLang]['youtube_video']}:</p>
                                    <div class="relative w-full max-w-2xl">
                                        <div class="aspect-video w-full">
                                            <iframe 
                                                src="${getYouTubeEmbedUrl(review.youtube_video_url)}" 
                                                class="w-full h-full rounded-lg"
                                                frameborder="0" 
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                                allowfullscreen>
                                            </iframe>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                                
                                <!-- Comments Section -->
                                <div class="border-t pt-4">
                                    <div class="flex justify-between items-center mb-3">
                                        <h4 class="font-semibold text-gray-700">Comments</h4>
                                        <button class="toggle-comments-btn text-blue-600 text-sm hover:text-blue-800" data-coaching-log-id="${review.id}">
                                            ${translations[currentLang]['load_comments']}
                                        </button>
                                    </div>
                                    <div class="comments-container-${review.id} hidden">
                                        <!-- Comments will be loaded here -->
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        pendingReviewsList.appendChild(el);
                    });

                    // Add event listeners for comment buttons
                    pendingReviewsList.querySelectorAll('.add-comment-btn').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const coachingLogId = this.getAttribute('data-coaching-log-id');
                            openCommentModal(coachingLogId);
                        });
                    });

                    pendingReviewsList.querySelectorAll('.toggle-comments-btn').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const coachingLogId = this.getAttribute('data-coaching-log-id');
                            const container = document.querySelector(`.comments-container-${coachingLogId}`);
                            const isHidden = container.classList.contains('hidden');
                            
                            if (isHidden) {
                                container.classList.remove('hidden');
                                loadComments(coachingLogId, container);
                                this.textContent = translations[currentLang]['hide_comments'];
                            } else {
                                container.classList.add('hidden');
                                this.textContent = translations[currentLang]['load_comments'];
                            }
                        });
                    });

                    // Add event delegation for translate buttons
                    pendingReviewsList.addEventListener('click', function(e) {
                        if (e.target.classList.contains('translate-btn')) {
                            console.log('Translate button clicked via delegation!');
                            handleTranslateButtonClick(e.target);
                        }
                    });
                } else {
                    pendingReviewsList.innerHTML = `<p class="text-center text-gray-500 py-8">${translations[currentLang]['no_pending_reviews']}</p>`;
                }
            } catch (error) {
                console.error('Error loading pending reviews:', error);
                pendingReviewsList.innerHTML = `
                    <div class="text-center text-red-500 py-8">
                        <p class="font-semibold mb-2">Error loading reviews</p>
                        <p class="text-sm">${error.message || 'Unknown error occurred'}</p>
                        <button class="retry-btn mt-4 bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                            Retry
                        </button>
                    </div>
                `;
            }
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString();
        }

        function formatTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffInSeconds = Math.floor((now - date) / 1000);
            
            if (diffInSeconds < 60) return 'Just now';
            if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + 'm ago';
            if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + 'h ago';
            return Math.floor(diffInSeconds / 86400) + 'd ago';
        }

        function renderComments(comments, container) {
            if (!comments || comments.length === 0) {
                container.innerHTML = `<p class="text-center text-gray-500 py-4">${translations[currentLang]['no_comments']}</p>`;
                return;
            }

            // Group comments by parent (top-level vs replies)
            const topLevelComments = comments.filter(c => !c.parent_comment_id);
            const replies = comments.filter(c => c.parent_comment_id);

            container.innerHTML = '';
            
            topLevelComments.forEach(comment => {
                const commentEl = document.createElement('div');
                commentEl.className = 'bg-white p-4 rounded-lg border mb-3';
                
                const commentReplies = replies.filter(r => r.parent_comment_id == comment.id);
                
                commentEl.innerHTML = `
                    <div class="flex items-start gap-3">
                        <img src="${getProfilePictureUrl(comment.profile_picture_url)}" alt="Coach" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-semibold text-gray-800">${comment.first_name} ${comment.last_name}</span>
                                ${comment.rating ? `<span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">${comment.rating}/10</span>` : ''}
                                <span class="text-xs text-gray-500">${formatTimeAgo(comment.created_at)}</span>
                            </div>
                            <div class="mb-2">
                                <div class="original-text text-gray-700">${comment.comment_text}</div>
                                <div class="translated-text text-gray-600 italic hidden"></div>
                                ${createTranslateButtonHTML(comment.comment_text, currentLang)}
                            </div>
                            <button class="reply-btn text-blue-600 text-sm hover:text-blue-800" data-comment-id="${comment.id}">
                                ${translations[currentLang]['reply']}
                            </button>
                        </div>
                    </div>
                    ${commentReplies.length > 0 ? `
                        <div class="comment-thread mt-3">
                            ${commentReplies.map(reply => `
                                <div class="bg-gray-50 p-3 rounded-lg mb-2">
                                    <div class="flex items-start gap-3">
                                        <img src="${getProfilePictureUrl(reply.profile_picture_url)}" alt="Coach" class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="text-xs text-gray-500">${formatTimeAgo(reply.created_at)}</span>
                                            </div>
                                            <div class="mb-2">
                                                <div class="original-text text-gray-700">${reply.comment_text}</div>
                                                <div class="translated-text text-gray-600 italic hidden"></div>
                                                ${createTranslateButtonHTML(reply.comment_text, currentLang)}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    ` : ''}
                `;
                
                container.appendChild(commentEl);
            });

            // Add reply button event listeners using event delegation
            container.addEventListener('click', function(e) {
                if (e.target.classList.contains('reply-btn')) {
                    const commentId = e.target.getAttribute('data-comment-id');
                    // Find the coaching log ID from the container class name
                    const containerClass = container.className;
                    const match = containerClass.match(/comments-container-(\d+)/);
                    if (match) {
                        const coachingLogId = match[1];
                        openCommentModal(coachingLogId, commentId);
                    } else {
                        console.error('Could not find coaching log ID from container class:', containerClass);
                    }
                }
            });
        }

        async function loadComments(coachingLogId, container) {
            const formData = new FormData();
            formData.append('coaching_log_id', coachingLogId);
            
            const result = await apiCall('get_comments', formData);
            
            if (result.success) {
                renderComments(result.comments, container);
            } else {
                container.innerHTML = `<p class="text-center text-red-500 py-4">Failed to load comments</p>`;
            }
        }



        function openCommentModal(coachingLogId, parentCommentId = null) {
            currentCoachingLogId = coachingLogId;
            document.getElementById('coaching_log_id_input').value = coachingLogId;
            document.getElementById('parent_comment_id_input').value = parentCommentId || '';
            
            // Get the review data to display class info
            const reviewCard = document.querySelector(`[data-coaching-log-id="${coachingLogId}"]`).closest('.bg-blue-50, .bg-green-50');
            const className = reviewCard.querySelector('.font-bold').textContent;
            const classDate = reviewCard.querySelector('.text-sm').textContent;
            const coachName = reviewCard.querySelector('.text-xs').textContent.replace(`${translations[currentLang]['class_taught_by']}: `, '');
            
            const classInfoDisplay = document.getElementById('class-info-display');
            
            // Check if there's a YouTube video
            const hasVideo = reviewCard.querySelector('iframe') !== null;
            
            classInfoDisplay.innerHTML = `
                <h3 class="font-bold text-lg mb-2">${className}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="font-semibold">${translations[currentLang]['class_date']}:</p>
                        <p class="text-gray-700">${classDate}</p>
                    </div>
                    <div>
                        <p class="font-semibold">${translations[currentLang]['class_taught_by']}:</p>
                        <p class="text-gray-700">${coachName}</p>
                    </div>
                </div>
                ${parentCommentId ? `<p class="mt-2 text-sm text-gray-600">Replying to a comment...</p>` : ''}
            `;
            
            commentModal.classList.remove('hidden');
        }

        function closeCommentModal() {
            commentModal.classList.add('hidden');
            commentForm.reset();
            currentCoachingLogId = null;
        }

        closeCommentModalBtn.addEventListener('click', closeCommentModal);
        cancelCommentBtn.addEventListener('click', closeCommentModal);

        commentForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const result = await apiCall('add_comment', formData);
            
            if (result.success) {
                // Refresh comments for this coaching log
                const container = document.querySelector(`.comments-container-${currentCoachingLogId}`);
                if (container && !container.classList.contains('hidden')) {
                    await loadComments(currentCoachingLogId, container);
                }
                
                closeCommentModal();
                
                // Show success message
                alert('Comment added successfully!');
            } else {
                alert('Failed to add comment: ' + result.message);
            }
        });

        // Close modal when clicking outside
        commentModal.addEventListener('click', function(e) {
            if (e.target === commentModal) {
                closeCommentModal();
            }
        });

        // Add event listeners for retry buttons (using event delegation)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('retry-btn')) {
                loadPendingReviews();
            }
        });
        
        // Initial load
        updateLanguage();
        // Wait a bit for DOM to be fully ready
        setTimeout(() => {
            loadPendingReviews();
        }, 100);
    });
    </script>
</body>
</html>
