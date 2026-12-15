<?php
require_once __DIR__ . "/session_middleware.php";
require_once __DIR__ . "/cct_helpers.php";

requireLogin(null, app_path('/login.php') . '?return=cct.php');

ensureCctRegistrationsTable($link);

$user_id = (int) getCurrentUserId();
$user_role = getCurrentUserRole();
$user_name = getCurrentUserName();
$user_email = getCurrentUserEmail();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// --- AJAX HANDLER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_entry') {
    header('Content-Type: application/json; charset=utf-8');

    $posted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, (string) $posted_token)) {
        echo json_encode(['success' => false, 'message' => 'Security check failed. Please refresh the page and try again.']);
        exit;
    }

    $now = time();
    $last_submission = $_SESSION['last_cct_submission'] ?? 0;
    if (($now - $last_submission) < 10) {
        echo json_encode(['success' => false, 'message' => 'Please wait a moment before submitting again.']);
        exit;
    }

    $athlete_user_id = (int) ($_POST['athlete_user_id'] ?? 0);
    $rules_accepted = isset($_POST['rules_accepted']) && $_POST['rules_accepted'] === '1';
    $fee_acknowledged = isset($_POST['fee_acknowledged']) && $_POST['fee_acknowledged'] === '1';
    $language = (($_POST['language'] ?? 'en') === 'zh') ? 'zh' : 'en';

    $fail = function ($en, $zh) use ($language) {
        echo json_encode(['success' => false, 'message' => $language === 'zh' ? $zh : $en]);
        exit;
    };

    if (!$rules_accepted || !$fee_acknowledged) {
        $fail('You must accept the rules and the monthly fee to request entry.', '必須先同意規則與每月費用才能申請加入。');
    }

    $athletes = getEligibleCctAthletes($link, $user_id);
    $selected = null;
    foreach ($athletes as $athlete) {
        if ((int) $athlete['id'] === $athlete_user_id) {
            $selected = $athlete;
            break;
        }
    }

    if (!$selected) {
        $fail('Please select a youth athlete linked to your account.', '請選擇與您帳號連結的青少年選手。');
    }

    $insert_sql = "INSERT INTO cct_registrations
        (`user_id`, `athlete_user_id`, `rules_accepted`, `fee_acknowledged`, `status`, `language`)
        VALUES (?, ?, 1, 1, 'pending', ?)";
    try {
        $stmt = mysqli_prepare($link, $insert_sql);
        if (!$stmt) {
            error_log('CCT registration prepare failed: ' . mysqli_error($link));
            $fail('Something went wrong. Please try again.', '發生錯誤，請再試一次。');
        }
        mysqli_stmt_bind_param($stmt, "iis", $user_id, $athlete_user_id, $language);
        if (!mysqli_stmt_execute($stmt)) {
            $errno = mysqli_errno($link);
            mysqli_stmt_close($stmt);
            if ($errno === 1062) {
                $fail('This athlete already has a CCT request on file.', '這位選手已經送出過 CCT 申請。');
            }
            error_log('CCT registration insert failed: ' . mysqli_error($link));
            $fail('Something went wrong. Please try again.', '發生錯誤，請再試一次。');
        }
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        if ((int) $e->getCode() === 1062) {
            $fail('This athlete already has a CCT request on file.', '這位選手已經送出過 CCT 申請。');
        }
        error_log('CCT registration insert failed: ' . $e->getMessage());
        $fail('Something went wrong. Please try again.', '發生錯誤，請再試一次。');
    }
    $_SESSION['last_cct_submission'] = $now;

    $athlete_name = formatCctPersonName($selected);
    $parent_name = $user_name;
    $to = 'catchjiujitsu@gmail.com';
    $subject = 'New Kids CCT Request - ' . $athlete_name;
    $message_body = "New Kids CCT entry request\n\n"
        . "Athlete: {$athlete_name}\n"
        . "Athlete ID: {$athlete_user_id}\n"
        . "Belt: " . ($selected['belt_color'] ?? 'N/A') . "\n"
        . "Member type: " . ($selected['member_type'] ?? 'N/A') . "\n"
        . "Age: " . ($selected['age'] ?? 'N/A') . "\n\n"
        . "Submitted by: {$parent_name}\n"
        . "Account email: {$user_email}\n"
        . "Athlete email: " . ($selected['email'] ?? 'N/A') . "\n"
        . "Phone: " . ($selected['phone_number'] ?? 'N/A') . "\n"
        . "LINE ID: " . ($selected['line_id'] ?? 'N/A') . "\n"
        . "Language: " . ($language === 'zh' ? 'Chinese' : 'English') . "\n"
        . "Date: " . date('Y-m-d H:i:s') . "\n\n"
        . "Review requests in the admin portal: manage_cct.php\n";
    $headers = "From: info@catchjj.com\r\n";
    $headers .= "Reply-To: {$user_email}\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail($to, $subject, $message_body, $headers);

    $success_en = 'Your request has been submitted. We will review it and be in touch.';
    $success_zh = '您的申請已送出。我們會審核後與您聯繫。';
    echo json_encode(['success' => true, 'message' => $language === 'zh' ? $success_zh : $success_en]);
    exit;
}

$athletes = getEligibleCctAthletes($link, $user_id);
$athlete_ids = array_map(function ($row) { return (int) $row['id']; }, $athletes);
$existing_requests = getCctRegistrationsForAthletes($link, $athlete_ids);
$stats = getCctStats($link);
$back_url = ($user_role === 'parent') ? 'parents_dashboard.php' : 'dashboard.php';

$available_athletes = [];
foreach ($athletes as $athlete) {
    if (empty($existing_requests[(int) $athlete['id']])) {
        $available_athletes[] = $athlete;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kids CCT | Catch Jiu Jitsu</title>
    <?php include 'google_analytics.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .rule-number {
            min-width: 2.25rem;
            height: 2.25rem;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            background: #111827;
            color: #fbbf24;
        }
    </style>
</head>
<body class="text-gray-800">
    <nav class="bg-slate-950 text-white shadow-lg">
        <div class="container mx-auto px-4 sm:px-6 py-4 flex flex-wrap justify-between items-center gap-4">
            <a href="<?php echo htmlspecialchars($back_url); ?>" class="flex items-center space-x-3">
                <img src="logo.png" alt="Catch Jiu Jitsu Logo" class="h-12 w-12" onerror="this.onerror=null;this.src='https://placehold.co/48x48/111827/fbbf24?text=C';">
                <div>
                    <p class="text-xs uppercase tracking-[0.2em] text-amber-400 font-semibold">Catch Jiu Jitsu</p>
                    <h1 class="text-xl font-black">Kids CCT</h1>
                </div>
            </a>
            <div class="flex items-center gap-4">
                <div class="flex items-center space-x-2 text-sm">
                    <button id="lang-en-desktop" class="font-bold text-amber-400">EN</button>
                    <span class="text-slate-500">|</span>
                    <button id="lang-zh-desktop" class="font-normal text-slate-300 hover:text-amber-400">中文</button>
                </div>
                <a href="<?php echo htmlspecialchars($back_url); ?>" class="bg-white/10 hover:bg-white/20 text-white font-bold py-2 px-4 rounded-lg transition">
                    <span class="lang" data-lang-en="Back" data-lang-zh="返回">Back</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 sm:px-6 py-10 max-w-4xl">
        <div class="bg-slate-950 text-white rounded-3xl p-8 md:p-10 shadow-xl mb-8">
            <p class="text-amber-400 font-bold uppercase tracking-[0.25em] text-xs mb-3">Invitation Only</p>
            <h2 class="text-3xl md:text-4xl font-black leading-tight">
                <span class="lang-block" data-lang="en">CCT: Catch Comp Team</span>
                <span class="lang-block hidden" data-lang="zh">CCT：Catch 競技隊 (Catch Comp Team)</span>
            </h2>
            <p class="mt-4 text-slate-300 text-lg">
                <span class="lang" data-lang-en="An exclusive competition training group for our most dedicated youth athletes." data-lang-zh="專為我們最投入的青少年選手所設立的專屬比賽訓練小組。">An exclusive competition training group for our most dedicated youth athletes.</span>
            </p>
        </div>

        <div class="bg-white rounded-3xl shadow-lg p-8 md:p-10 mb-8 space-y-5 text-gray-700 leading-relaxed">
            <div class="lang-block" data-lang="en">
                <p>We are launching Kids CCT, an exclusive, invitation-only competition training group for our most dedicated youth athletes. Our goal is simple: to gain a definitive competitive advantage by ensuring our kids are always the best, most capable athletes in their division.</p>
                <p class="mt-4">To build this physical foundation, Kids CCT will kick off every week with a dedicated Strength &amp; Conditioning session on Sundays at 11:30 AM at Crossfit Zing.</p>
                <p class="mt-4">This program is designed for kids who are ready to push their Jiu-Jitsu, Wrestling, and Judo to the next level in a high-focus environment. Because of the intensity and commitment required, the window to accept an invitation and register will only open once every two months. Membership is a privilege, and any athlete who fails to uphold the team's standards at any point will be asked to leave the group.</p>
                <p class="mt-4">After September, in order to be part of extra competition training on Wednesday and Saturday you must be a member of CCT. In order to maintain intensity we will limit the first intake to 10 members we will re-evaluate this after 2 months to see how many places we can add.</p>
            </div>
            <div class="lang-block hidden" data-lang="zh">
                <p>我們即將推出 Kids CCT，這是一個專為我們最投入的青少年選手所設立的專屬、受邀者限定的比賽訓練小組。我們的目標很簡單：確保我們的孩子始終是他們量級中最優秀、能力最強的選手，從而獲得絕對的競爭優勢。</p>
                <p class="mt-4">為了建立這樣的身體基礎，Kids CCT 每週日早上 11:30 將在 Crossfit Zing 進行專屬的肌力與體能訓練（S&amp;C），作為每週訓練的開始。</p>
                <p class="mt-4">這個計畫專為準備在高度專注的環境中，將他們的柔術、角力和柔道提升到新層次的孩子們所設計。由於這項訓練需要極高的強度與投入，接受邀請與報名的窗口每兩個月才會開放一次。成為組員是一種榮譽，任何在任何時候未能維持團隊標準的選手，都會被要求退出這個小組。</p>
                <p class="mt-4">九月之後，必須是 CCT 的成員才能參加週三和週六的額外比賽訓練。為了維持訓練強度，我們的首批招收將限制在 10 人以內。我們會在兩個月後重新評估，確認可以再增加多少名額。</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-lg p-8 md:p-10 mb-8">
            <h3 class="text-2xl font-black text-gray-900 mb-6">
                <span class="lang" data-lang-en="The 5 Core Rules of Kids CCT" data-lang-zh="Kids CCT 的 5 項核心規則">The 5 Core Rules of Kids CCT</span>
            </h3>
            <div class="space-y-5">
                <div class="flex gap-4">
                    <div class="rule-number">1</div>
                    <div>
                        <h4 class="font-bold text-gray-900 lang" data-lang-en="Take Ownership of Your Training" data-lang-zh="為自己的訓練負責">Take Ownership of Your Training</h4>
                        <p class="text-gray-600 mt-1 lang-block" data-lang="en">You are responsible for your own progress. Come to the mats and the weight room focused, mentally prepared, and ready to actively engage with the day's challenges.</p>
                        <p class="text-gray-600 mt-1 lang-block hidden" data-lang="zh">你必須對自己的進步負責。來到墊子上和重訓室時，必須保持專注、做好心理準備，並隨時準備好積極迎接當天的挑戰。</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <div class="rule-number">2</div>
                    <div>
                        <h4 class="font-bold text-gray-900 lang" data-lang-en="Show Up Consistently" data-lang-zh="保持穩定出席">Show Up Consistently</h4>
                        <p class="text-gray-600 mt-1 lang-block" data-lang="en">Attendance is non-negotiable. Missing technical classes or Sunday S&amp;C disrupts your development and deprives your training partners of a reliable teammate.</p>
                        <p class="text-gray-600 mt-1 lang-block hidden" data-lang="zh">出席率是沒有討論空間的。缺席技術課或週日的體能訓練，不僅會中斷你的發展，也會讓你的訓練夥伴失去一個可靠的隊友。</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <div class="rule-number">3</div>
                    <div>
                        <h4 class="font-bold text-gray-900 lang" data-lang-en="Drive Your Own Effort" data-lang-zh="自發性地努力">Drive Your Own Effort</h4>
                        <p class="text-gray-600 mt-1 lang-block" data-lang="en">You must be able to work hard without being pushed. Coaches are here to guide your development, but the motivation and fire have to come directly from you.</p>
                        <p class="text-gray-600 mt-1 lang-block hidden" data-lang="zh">你必須能夠在沒有人督促的情況下拼盡全力。教練在這裡是為了引導你的發展，但動力和熱忱必須直接來自你內心。</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <div class="rule-number">4</div>
                    <div>
                        <h4 class="font-bold text-gray-900 lang" data-lang-en="Be an Unwavering Teammate" data-lang-zh="成為堅定不移的隊友">Be an Unwavering Teammate</h4>
                        <p class="text-gray-600 mt-1 lang-block" data-lang="en">Support, encourage, and look out for the people around you. Individual competition success is built entirely on a strong, unified team pushing each other in the room.</p>
                        <p class="text-gray-600 mt-1 lang-block hidden" data-lang="zh">支持、鼓勵並照顧你身邊的人。個人在比賽中的成功，完全建立在一個堅強、團結且在訓練中互相督促的團隊之上。</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <div class="rule-number">5</div>
                    <div>
                        <h4 class="font-bold text-gray-900 lang" data-lang-en="Uphold the Standard Every Day" data-lang-zh="每天堅持標準">Uphold the Standard Every Day</h4>
                        <p class="text-gray-600 mt-1 lang-block" data-lang="en">Your spot in this group is earned daily. Following these rules is mandatory, and falling short of these expectations will result in removal from the program.</p>
                        <p class="text-gray-600 mt-1 lang-block hidden" data-lang="zh">你在這個小組中的位置是靠每天的表現贏來的。遵守這些規則是強制性的，達不到這些期望將會被移出此計畫。</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-3xl p-8 mb-8">
            <h3 class="text-xl font-black text-amber-900 lang" data-lang-en="Monthly fee" data-lang-zh="每月費用">Monthly fee</h3>
            <p class="mt-2 text-amber-950 text-lg font-semibold">NT$ 1,000 <span class="font-normal text-amber-800 lang" data-lang-en="per month" data-lang-zh="／每月">per month</span></p>
            <p class="mt-2 text-amber-900/80 lang-block" data-lang="en">This extra cost helps us cover the cost of renting the venue for Sunday Strength &amp; Conditioning.</p>
            <p class="mt-2 text-amber-900/80 lang-block hidden" data-lang="zh">這筆額外費用用來負擔週日肌力與體能訓練場地的租金。</p>
            <p class="mt-3 text-sm text-amber-800">
                <span class="lang" data-lang-en="First intake is limited to 10 members." data-lang-zh="首批招收限制為 10 人。">First intake is limited to 10 members.</span>
                <?php if ($stats['approved'] > 0): ?>
                    <span class="lang" data-lang-en="<?php echo ' Currently ' . (int) $stats['approved'] . ' accepted.'; ?>" data-lang-zh="<?php echo ' 目前已錄取 ' . (int) $stats['approved'] . ' 人。'; ?>"><?php echo ' Currently ' . (int) $stats['approved'] . ' accepted.'; ?></span>
                <?php endif; ?>
            </p>
        </div>

        <?php if (!empty($existing_requests)): ?>
            <div class="bg-white rounded-3xl shadow-lg p-8 mb-8">
                <h3 class="text-xl font-black text-gray-900 mb-4 lang" data-lang-en="Your CCT requests" data-lang-zh="您的 CCT 申請">Your CCT requests</h3>
                <div class="space-y-3">
                    <?php foreach ($athletes as $athlete): ?>
                        <?php
                            $req = $existing_requests[(int) $athlete['id']] ?? null;
                            if (!$req) { continue; }
                            $status_label = cctStatusLabel($req['status']);
                            $badge_classes = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'approved' => 'bg-green-100 text-green-800',
                                'waitlisted' => 'bg-blue-100 text-blue-800',
                                'rejected' => 'bg-red-100 text-red-800',
                                'removed' => 'bg-gray-200 text-gray-700',
                            ];
                            $badge = $badge_classes[$req['status']] ?? 'bg-gray-100 text-gray-700';
                        ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 border border-gray-100 rounded-2xl p-4">
                            <div>
                                <p class="font-bold text-gray-900"><?php echo htmlspecialchars($athlete['full_name']); ?></p>
                                <p class="text-sm text-gray-500"><?php echo date('M j, Y', strtotime($req['created_at'])); ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-semibold <?php echo $badge; ?>">
                                <span class="lang" data-lang-en="<?php echo htmlspecialchars($status_label['en']); ?>" data-lang-zh="<?php echo htmlspecialchars($status_label['zh']); ?>"><?php echo htmlspecialchars($status_label['en']); ?></span>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-3xl shadow-lg p-8 md:p-10">
            <h3 class="text-2xl font-black text-gray-900 mb-2 lang" data-lang-en="Request entry" data-lang-zh="申請加入">Request entry</h3>
            <p class="text-gray-600 mb-6 lang-block" data-lang="en">Requesting entry does not guarantee a place. Coaches will review each request.</p>
            <p class="text-gray-600 mb-6 lang-block hidden" data-lang="zh">送出申請並不保證錄取。教練會審核每一份申請。</p>

            <?php if (empty($athletes)): ?>
                <div class="bg-gray-50 border border-gray-200 rounded-2xl p-6 text-gray-700">
                    <p class="lang-block" data-lang="en">Kids CCT is for youth athletes with a Catch Jiu Jitsu account. No linked child accounts were found on this login. Please contact the academy if your child’s account still needs to be linked.</p>
                    <p class="lang-block hidden" data-lang="zh">Kids CCT 僅適用於已有 Catch 柔術帳號的青少年選手。這個登入帳號目前沒有連結的孩子帳號。如果孩子的帳號尚未連結，請聯繫道館。</p>
                </div>
            <?php elseif (empty($available_athletes)): ?>
                <div class="bg-green-50 border border-green-200 rounded-2xl p-6 text-green-900">
                    <p class="lang" data-lang-en="A request is already on file for every eligible athlete on this account." data-lang-zh="這個帳號下所有符合資格的選手都已經送出申請。">A request is already on file for every eligible athlete on this account.</p>
                </div>
            <?php else: ?>
                <form id="cct-request-form" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="request_entry">
                    <input type="hidden" name="language" id="form-language" value="en">

                    <div>
                        <p class="block mb-2 text-sm font-medium text-gray-900 lang" data-lang-en="Athlete" data-lang-zh="選手">Athlete</p>
                        <?php if (count($available_athletes) === 1): ?>
                            <?php $athlete = $available_athletes[0]; ?>
                            <input type="hidden" id="athlete_user_id" name="athlete_user_id" value="<?php echo (int) $athlete['id']; ?>">
                            <p class="text-2xl font-black text-gray-900"><?php echo htmlspecialchars($athlete['full_name']); ?></p>
                            <?php if (!empty($athlete['chinese_name']) && trim((string) $athlete['chinese_name']) !== $athlete['full_name']): ?>
                                <p class="mt-1 text-gray-500"><?php echo htmlspecialchars($athlete['chinese_name']); ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($available_athletes as $index => $athlete): ?>
                                    <label class="flex items-center gap-3 border border-gray-200 rounded-2xl p-4 cursor-pointer hover:border-amber-400 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50">
                                        <input type="radio" name="athlete_user_id" value="<?php echo (int) $athlete['id']; ?>" <?php echo $index === 0 ? 'checked' : ''; ?> required class="h-4 w-4 text-amber-600 border-gray-300 focus:ring-amber-500">
                                        <span>
                                            <span class="block font-black text-gray-900"><?php echo htmlspecialchars($athlete['full_name']); ?></span>
                                            <?php if (!empty($athlete['chinese_name']) && trim((string) $athlete['chinese_name']) !== $athlete['full_name']): ?>
                                                <span class="block text-sm text-gray-500"><?php echo htmlspecialchars($athlete['chinese_name']); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-start">
                        <input id="rules_accepted" name="rules_accepted" type="checkbox" value="1" required class="mt-1 focus:ring-amber-500 h-4 w-4 text-amber-600 border-gray-300 rounded">
                        <label for="rules_accepted" class="ml-3 text-sm text-gray-800">
                            <span class="lang-block" data-lang="en">I understand and accept the 5 Core Rules of Kids CCT, including that a place can be withdrawn if the standard is not upheld.</span>
                            <span class="lang-block hidden" data-lang="zh">我了解並接受 Kids CCT 的 5 項核心規則，包括若未能維持標準，名額可能被取消。</span>
                        </label>
                    </div>

                    <div class="flex items-start">
                        <input id="fee_acknowledged" name="fee_acknowledged" type="checkbox" value="1" required class="mt-1 focus:ring-amber-500 h-4 w-4 text-amber-600 border-gray-300 rounded">
                        <label for="fee_acknowledged" class="ml-3 text-sm text-gray-800">
                            <span class="lang-block" data-lang="en">I understand that Kids CCT has an extra cost of NT$1,000 per month to help cover the Strength &amp; Conditioning venue rental.</span>
                            <span class="lang-block hidden" data-lang="zh">我了解 Kids CCT 每月需額外支付 1,000 元，以負擔肌力與體能訓練場地租金。</span>
                        </label>
                    </div>

                    <button type="submit" id="cct-submit-btn" class="w-full bg-slate-950 hover:bg-slate-800 text-white font-bold rounded-lg text-base px-5 py-3 transition shadow-lg">
                        <span class="lang" data-lang-en="Request entry to Kids CCT" data-lang-zh="申請加入 Kids CCT">Request entry to Kids CCT</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div id="status-modal" class="fixed inset-0 bg-gray-900/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-2xl shadow-xl p-8 max-w-md w-full">
            <p id="status-modal-content" class="text-lg font-medium text-gray-800"></p>
            <button id="close-status-modal" class="mt-6 w-full bg-slate-950 text-white font-bold py-2 px-4 rounded-lg">
                <span class="lang" data-lang-en="OK" data-lang-zh="確定">OK</span>
            </button>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        let currentLang = localStorage.getItem('preferredLang') || 'en';
        const langEn = document.getElementById('lang-en-desktop');
        const langZh = document.getElementById('lang-zh-desktop');
        const formLanguage = document.getElementById('form-language');
        const statusModal = document.getElementById('status-modal');
        const statusModalContent = document.getElementById('status-modal-content');
        const closeStatusModal = document.getElementById('close-status-modal');

        function updateLanguage() {
            document.querySelectorAll('.lang-block').forEach(function (el) {
                el.classList.toggle('hidden', el.getAttribute('data-lang') !== currentLang);
            });
            document.querySelectorAll('.lang').forEach(function (el) {
                const text = el.getAttribute('data-lang-' + currentLang);
                if (text) { el.innerHTML = text; }
            });
            if (langEn && langZh) {
                langEn.className = currentLang === 'en' ? 'font-bold text-amber-400' : 'font-normal text-slate-300 hover:text-amber-400';
                langZh.className = currentLang === 'zh' ? 'font-bold text-amber-400' : 'font-normal text-slate-300 hover:text-amber-400';
            }
            if (formLanguage) {
                formLanguage.value = currentLang;
            }
        }

        function setLanguage(lang) {
            currentLang = lang;
            localStorage.setItem('preferredLang', lang);
            updateLanguage();
        }

        if (langEn) langEn.addEventListener('click', function () { setLanguage('en'); });
        if (langZh) langZh.addEventListener('click', function () { setLanguage('zh'); });
        updateLanguage();

        function showStatus(message, reloadOnClose) {
            statusModalContent.textContent = message;
            statusModal.classList.remove('hidden');
            statusModal.classList.add('flex');
            statusModal.dataset.reload = reloadOnClose ? '1' : '0';
        }

        closeStatusModal.addEventListener('click', function () {
            statusModal.classList.add('hidden');
            statusModal.classList.remove('flex');
            if (statusModal.dataset.reload === '1') {
                window.location.reload();
            }
        });

        const form = document.getElementById('cct-request-form');
        if (form) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = document.getElementById('cct-submit-btn');
                btn.disabled = true;
                const formData = new FormData(form);
                formData.set('language', currentLang);
                formData.set('rules_accepted', document.getElementById('rules_accepted').checked ? '1' : '0');
                formData.set('fee_acknowledged', document.getElementById('fee_acknowledged').checked ? '1' : '0');

                try {
                    const response = await fetch('cct.php', { method: 'POST', body: formData });
                    const result = await response.json();
                    showStatus(result.message, !!result.success);
                    if (!result.success) {
                        btn.disabled = false;
                    }
                } catch (err) {
                    showStatus(currentLang === 'zh' ? '網路錯誤，請再試一次。' : 'A network error occurred. Please try again.', false);
                    btn.disabled = false;
                }
            });
        }
    });
    </script>
</body>
</html>
