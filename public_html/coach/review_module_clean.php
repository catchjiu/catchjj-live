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
            
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . mysqli_error($link)]);
                break;
            }
            
            mysqli_stmt_bind_param($stmt, 'i', $user_id);
            if (!mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => false, 'message' => 'Database execute failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $result = mysqli_stmt_get_result($stmt);
            if (!$result) {
                echo json_encode(['success' => false, 'message' => 'Database get result failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $pending_reviews = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $pending_reviews[] = $row;
            }
            
            echo json_encode(['success' => true, 'pending_reviews' => $pending_reviews]);
            break;
            
        case 'get_comments':
            $coaching_log_id = $_POST['coaching_log_id'];
            
            $sql = "SELECT 
                cr.id,
                cr.reviewer_id,
                cr.parent_comment_id,
                cr.comment_text,
                cr.rating,
                cr.created_at,
                u.first_name,
                u.last_name,
                u.profile_picture_url
            FROM coaching_reviews cr
            JOIN users u ON cr.reviewer_id = u.id
            WHERE cr.coaching_log_id = ?
            ORDER BY cr.parent_comment_id, cr.created_at";
            
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . mysqli_error($link)]);
                break;
            }
            
            mysqli_stmt_bind_param($stmt, 'i', $coaching_log_id);
            if (!mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => false, 'message' => 'Database execute failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $result = mysqli_stmt_get_result($stmt);
            if (!$result) {
                echo json_encode(['success' => false, 'message' => 'Database get result failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $comments = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $comments[] = $row;
            }
            
            echo json_encode(['success' => true, 'comments' => $comments]);
            break;
            
        case 'add_comment':
            $coaching_log_id = $_POST['coaching_log_id'];
            $comment_text = $_POST['comment_text'];
            $rating = $_POST['rating'] ?: null;
            $parent_comment_id = $_POST['parent_comment_id'] ?: null;
            
            if (empty($comment_text)) {
                echo json_encode(['success' => false, 'message' => 'Comment text is required']);
                break;
            }
            
            $sql = "INSERT INTO coaching_reviews (coaching_log_id, reviewer_id, parent_comment_id, comment_text, rating) VALUES (?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . mysqli_error($link)]);
                break;
            }
            
            mysqli_stmt_bind_param($stmt, 'iissi', $coaching_log_id, $user_id, $parent_comment_id, $comment_text, $rating);
            if (!mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => false, 'message' => 'Database execute failed: ' . mysqli_stmt_error($stmt)]);
                break;
            }
            
            $comment_id = mysqli_insert_id($link);
            
            // Get the newly created comment
            $sql = "SELECT 
                cr.id,
                cr.reviewer_id,
                cr.parent_comment_id,
                cr.comment_text,
                cr.rating,
                cr.created_at,
                u.first_name,
                u.last_name,
                u.profile_picture_url
            FROM coaching_reviews cr
            JOIN users u ON cr.reviewer_id = u.id
            WHERE cr.id = ?";
            
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, 'i', $comment_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $comment = mysqli_fetch_assoc($result);
            
            echo json_encode(['success' => true, 'comment' => $comment]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
            break;
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peer Review Module</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .modal {
            z-index: 1000;
        }
        .comment-thread {
            margin-left: 2rem;
        }
        .comment-input {
            resize: vertical;
            min-height: 80px;
        }
        .rating-dropdown {
            min-width: 150px;
        }
        .aspect-video {
            aspect-ratio: 16 / 9;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <a href="coach_dashboard.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-4">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                <span class="lang" data-lang-en="← Back to Dashboard" data-lang-zh="← 返回儀表板">← Back to Dashboard</span>
            </a>
            
            <h1 class="text-3xl font-bold text-gray-800 mb-2 lang" data-lang-en="Peer Review Module" data-lang-zh="同儕審查模組">Peer Review Module</h1>
            <p class="text-gray-600 lang" data-lang-en="Review and discuss other coaches' classes. Build on ideas and share feedback." data-lang-zh="審查並討論其他教練的課程。建立想法並分享反饋。">Review and discuss other coaches' classes. Build on ideas and share feedback.</p>
        </div>

        <!-- Language Toggle -->
        <div class="flex justify-end mb-6">
            <div class="bg-white rounded-lg shadow p-2 flex space-x-1">
                <button id="lang-en-desktop" class="px-3 py-1 rounded text-sm font-bold text-blue-600">EN</button>
                <button id="lang-zh-desktop" class="px-3 py-1 rounded text-sm text-gray-500">中文</button>
            </div>
        </div>

        <!-- Pending Reviews -->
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
    const GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent';

    // Global functions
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
                            </div>
                            
                            <!-- Class Details -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <p class="font-semibold">${translations[currentLang]['techniques_taught']}:</p>
                                    <div class="relative">
                                        <div class="original-text text-gray-700">${review.techniques_taught || 'N/A'}</div>
                                        <div class="translated-text text-gray-600 italic hidden"></div>
                                        ${review.techniques_taught && review.techniques_taught !== 'N/A' ? createTranslateButton(review.techniques_taught, currentLang === 'en' ? 'zh' : 'en').outerHTML : ''}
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
                                    ${createTranslateButton(review.what_went_well, currentLang === 'en' ? 'zh' : 'en').outerHTML}
                                </div>
                            </div>
                            ` : ''}
                            ${review.improvements_needed ? `
                            <div>
                                <p class="font-semibold text-sm">${translations[currentLang]['improvements_needed']}:</p>
                                <div class="relative">
                                    <div class="original-text text-gray-700">${review.improvements_needed}</div>
                                    <div class="translated-text text-gray-600 italic hidden"></div>
                                    ${createTranslateButton(review.improvements_needed, currentLang === 'en' ? 'zh' : 'en').outerHTML}
                                </div>
                            </div>
                            ` : ''}
                            ${review.notes ? `
                            <div>
                                <p class="font-semibold text-sm">${translations[currentLang]['notes']}:</p>
                                <div class="relative">
                                    <div class="original-text text-gray-700">${review.notes}</div>
                                    <div class="translated-text text-gray-600 italic hidden"></div>
                                    ${createTranslateButton(review.notes, currentLang === 'en' ? 'zh' : 'en').outerHTML}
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
            } else {
                pendingReviewsList.innerHTML = `<p class="text-center text-gray-500 py-8">${translations[currentLang]['no_pending_reviews']}</p>`;
            }
        } catch (error) {
            console.error('Error loading pending reviews:', error);
            pendingReviewsList.innerHTML = `
                <div class="text-center text-red-500 py-8">
                    <p class="font-semibold mb-2">Error loading reviews</p>
                    <p class="text-sm">${error.message || 'Unknown error occurred'}</p>
                    <button onclick="loadPendingReviews()" class="mt-4 bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                        Retry
                    </button>
                </div>
            `;
        }
    }

    // Utility functions
    function getProfilePictureUrl(profilePictureUrl) {
        if (!profilePictureUrl) {
            return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNEMUQ1REIiLz4KPHBhdGggZD0iTTIwIDIwQzIyLjc2MTQgMjAgMjUgMTcuNzYxNCAyNSAxNUMyNSAxMi4yMzg2IDIyLjc2MTQgMTAgMjAgMTBDMTcuMjM4NiAxMCAxNSAxMi4yMzg2IDE1IDE1QzE1IDE3Ljc2MTQgMTcuMjM4NiAyMCAyMCAyMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPHBhdGggZD0iTTIwIDIyQzE1LjAzIDIyIDExIDE4LjQ3IDExIDE0LjVDMTEgMTIuNTY5IDExLjU2OSAxMSAxMy41IDExQzE0LjMyODEgMTEgMTUuMDk0NyAxMS4zNjcyIDE1LjY0NzIgMTEuOTIwMUMxNi4xOTk3IDEyLjQ3MjYgMTYuNTUyOCAxMy4yMzk3IDE2LjU1MjggMTQuMDYyNUMxNi41NTI4IDE0Ljg4NTMgMTYuMTk5NyAxNS42NTI0IDE1LjY0NzIgMTYuMjA0OUMxNS4wOTQ3IDE2Ljc1NzQgMTQuMzI4MSAxNy4xMjUgMTMuNSAxNy4xMjVDMTIuNjc3OSAxNy4xMjUgMTEuOTA1MyAxNi43NTc0IDExLjM1MjggMTYuMjA0OUMxMC44MDAzIDE1LjY1MjQgMTAuNDQ3MiAxNC44ODUzIDEwLjQ0NzIgMTQuMDYyNUMxMC40NDcyIDEzLjIzOTcgMTAuODAwMyAxMi40NzI2IDExLjM1MjggMTEuOTIwMUMxMS45MDUzIDExLjM2NzIgMTIuNjc3OSAxMSAxMy41IDExQzE1LjQzMSAxMSAxOCAxMi41NjkgMTggMTQuNUMxOCAxOC40NyAxMy45NyAyMiA5IDIyWiIgZmlsbD0iIzlDQTNBRiIvPgo8L3N2Zz4K';
        }
        
        if (profilePictureUrl.startsWith('http')) {
            return profilePictureUrl;
        }
        
        // Construct full URL for relative paths
        const baseUrl = window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '/');
        return baseUrl + profilePictureUrl;
    }

    function getYouTubeEmbedUrl(url) {
        if (!url) return '';
        
        // Extract video ID from various YouTube URL formats
        const videoIdMatch = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/);
        if (videoIdMatch) {
            return `https://www.youtube.com/embed/${videoIdMatch[1]}`;
        }
        
        return url;
    }

    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString();
    }

    function formatTimeAgo(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);
        
        if (diffInSeconds < 60) return 'Just now';
        if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m ago`;
        if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h ago`;
        if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)}d ago`;
        return date.toLocaleDateString();
    }

    function createTranslateButton(text, targetLang) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ml-2 px-2 py-1 text-xs bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition';
        button.textContent = targetLang === 'zh' ? '翻譯' : 'Translate';
        
        button.addEventListener('click', async function() {
            const originalText = this.previousElementSibling.previousElementSibling;
            const translatedText = this.previousElementSibling;
            
            if (translatedText.classList.contains('hidden')) {
                // Show loading state
                const originalButtonText = this.textContent;
                this.textContent = '...';
                this.disabled = true;
                
                try {
                    const response = await fetch(GEMINI_API_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Authorization': `Bearer ${GEMINI_API_KEY}`
                        },
                        body: JSON.stringify({
                            contents: [{
                                parts: [{
                                    text: `Translate the following text to ${targetLang === 'zh' ? 'Traditional Chinese' : 'English'}. Only return the translation, nothing else:\n\n${text}`
                                }]
                            }]
                        })
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        const translation = data.candidates[0].content.parts[0].text.trim();
                        
                        translatedText.textContent = translation;
                        translatedText.classList.remove('hidden');
                        originalText.classList.add('hidden');
                        this.textContent = targetLang === 'zh' ? '中文' : 'English';
                    } else {
                        throw new Error('Translation failed');
                    }
                } catch (error) {
                    console.error('Translation error:', error);
                    this.textContent = 'Error';
                    setTimeout(() => {
                        this.textContent = originalButtonText;
                        this.disabled = false;
                    }, 2000);
                }
            } else {
                // Toggle back to original
                translatedText.classList.add('hidden');
                originalText.classList.remove('hidden');
                this.textContent = targetLang === 'zh' ? '翻譯' : 'Translate';
            }
        });
        
        return button;
    }

    async function loadComments(coachingLogId, container) {
        try {
            const formData = new FormData();
            formData.append('action', 'get_comments');
            formData.append('coaching_log_id', coachingLogId);
            
            const result = await apiCall('get_comments', formData);
            
            if (result.success && result.comments) {
                renderComments(result.comments, container);
            } else {
                container.innerHTML = `<p class="text-center text-red-500 py-4">Failed to load comments</p>`;
            }
        } catch (error) {
            console.error('Error loading comments:', error);
            container.innerHTML = `<p class="text-center text-red-500 py-4">Error loading comments</p>`;
        }
    }

    function renderComments(comments, container) {
        if (!comments || comments.length === 0) {
            container.innerHTML = `<p class="text-center text-gray-500 py-4">${translations[currentLang]['no_comments']}</p>`;
            return;
        }
        
        const topLevelComments = comments.filter(comment => !comment.parent_comment_id);
        const replies = comments.filter(comment => comment.parent_comment_id);
        
        let html = '';
        topLevelComments.forEach(comment => {
            html += renderComment(comment, replies);
        });
        
        container.innerHTML = html;
        
        // Add event listeners for reply buttons
        container.querySelectorAll('.reply-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const coachingLogId = this.getAttribute('data-coaching-log-id');
                const parentCommentId = this.getAttribute('data-parent-comment-id');
                openCommentModal(coachingLogId, parentCommentId);
            });
        });
    }

    function renderComment(comment, replies, level = 0) {
        const commentReplies = replies.filter(reply => reply.parent_comment_id == comment.id);
        const indentClass = level > 0 ? 'comment-thread' : '';
        
        let html = `
            <div class="border-l-2 border-gray-200 pl-4 mb-4 ${indentClass}">
                <div class="flex items-start gap-3">
                    <img src="${getProfilePictureUrl(comment.profile_picture_url)}" alt="Coach" class="w-8 h-8 rounded-full object-cover">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="font-semibold text-gray-800">${comment.first_name} ${comment.last_name}</span>
                            ${comment.rating ? `<span class="text-sm text-yellow-600">★ ${comment.rating}/10</span>` : ''}
                            <span class="text-xs text-gray-500">${formatTimeAgo(comment.created_at)}</span>
                        </div>
                        <div class="relative">
                            <div class="original-text text-gray-700">${comment.comment_text}</div>
                            <div class="translated-text text-gray-600 italic hidden"></div>
                            ${createTranslateButton(comment.comment_text, currentLang === 'en' ? 'zh' : 'en').outerHTML}
                        </div>
                        <button class="reply-btn text-blue-600 text-sm hover:text-blue-800 mt-2" 
                                data-coaching-log-id="${currentCoachingLogId}" 
                                data-parent-comment-id="${comment.id}">
                            ${translations[currentLang]['reply']}
                        </button>
                    </div>
                </div>
        `;
        
        // Render replies
        commentReplies.forEach(reply => {
            html += renderComment(reply, replies, level + 1);
        });
        
        html += '</div>';
        return html;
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

    async function apiCall(action, formData) {
        try {
            formData.append('action', action);
            
            const response = await fetch('review_module_clean.php', {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            return result;
        } catch (error) {
            console.error('API call error:', error);
            throw error;
        }
    }

    // Event listeners
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DOM elements
        pendingReviewsList = document.getElementById('pending-reviews-list');
        commentModal = document.getElementById('comment-modal');
        closeCommentModalBtn = document.getElementById('close-comment-modal');
        commentForm = document.getElementById('comment-form');
        cancelCommentBtn = document.getElementById('cancel-comment');
        
        // Language toggle
        document.getElementById('lang-en-desktop').addEventListener('click', () => setLanguage('en'));
        document.getElementById('lang-zh-desktop').addEventListener('click', () => setLanguage('zh'));
        
        // Modal controls
        closeCommentModalBtn.addEventListener('click', closeCommentModal);
        cancelCommentBtn.addEventListener('click', closeCommentModal);
        
        // Comment form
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
        
        // Initial load
        updateLanguage();
        loadPendingReviews();
    });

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
        loadPendingReviews(); // Reload to update language
    }
    </script>
</body>
</html>
