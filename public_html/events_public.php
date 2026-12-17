<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "db_config.php";
require_once "includes/event_registration_helpers.php";
require_once "includes/recaptcha_site_key.php";
session_start();

// --- Page Data Fetching (NO LOGIN REQUIRED) ---
$sql = "
    SELECT 
        e.*,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as current_registrations
    FROM events e
    WHERE e.is_active = 1 AND e.event_date >= CURDATE()
    ORDER BY e.event_date, e.event_time
";
$result = mysqli_query($link, $sql);
$events = $result ? (mysqli_fetch_all($result, MYSQLI_ASSOC) ?: []) : [];
$bank = getEventBankTransferDetails();
mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seminars & Events - Catch Jiu Jitsu</title>
    <meta name="description" content="Upcoming seminars, workshops, and events at Catch Jiu Jitsu. Join us for special training sessions, competitions, and community events.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <?php
    require_once 'seo_helper.php';
    outputSEOTags(
        'Seminars & Events - Catch Jiu Jitsu',
        'Upcoming seminars, workshops, and events at Catch Jiu Jitsu. Join us for special training sessions, competitions, and community events.',
        SITE_URL . '/logo.png',
        SITE_URL . '/events_public.php'
    );
    ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <link rel="stylesheet" href="/css/cjj-auth.css">
    <link rel="stylesheet" href="/css/cjj-public.css">
    <style>
        .modal { transition: opacity 0.25s ease; }
    </style>
</head>
<body class="cjj-public">
    <header class="cjj-auth-header">
        <a href="index.html" class="cjj-auth-brand">
            <img src="/small%20logo.png" alt="Catch Jiu Jitsu" class="cjj-auth-logo" onerror="this.src='/logo.png'">
            <span class="cjj-auth-brand-text">Catch <span class="cjj-gold">Academy</span></span>
        </a>
        <div class="cjj-auth-header-actions">
            <div id="lang-switcher-desktop" class="cjj-lang-toggle">
                <button type="button" id="lang-en-desktop" class="is-active">EN</button>
                <span>|</span>
                <button type="button" id="lang-zh-desktop">中文</button>
            </div>
            <a href="index.html" class="cjj-auth-home">
                <span class="lang" data-lang-en="Home" data-lang-zh="首頁">Home</span>
            </a>
        </div>
    </header>
    <div class="cjj-public-main cjj-public-wide">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-8">
            <div>
                <h1 class="cjj-page-title lang" data-lang-en="Seminars & Events" data-lang-zh="研討會與活動">Seminars & Events</h1>
                <p class="cjj-page-subtitle lang" data-lang-en="Register for upcoming workshops and competitions." data-lang-zh="報名即將舉行的工作坊和比賽。">Register for upcoming workshops and competitions.</p>
            </div>
        </div>

        <!-- Events Grid -->
        <div id="events-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (empty($events)): ?>
                <p class="col-span-full text-center cjj-muted p-12 text-xl lang" data-lang-en="No upcoming events scheduled. Check back soon!" data-lang-zh="目前沒有即將舉行的活動。請稍後再回來查看！">No upcoming events scheduled. Check back soon!</p>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                    <div class="event-card" id="event-card-<?php echo $event['id']; ?>">
                        <img src="uploads/<?php echo htmlspecialchars($event['image_url'] ?? ''); ?>" alt="Event Image" class="w-full h-48 object-cover" onerror="this.src='/img/no-photo.svg';">
                        <div class="p-6 event-card-content">
                            <h2 class="text-2xl font-bold text-slate-100 lang" data-lang-en="<?php echo htmlspecialchars($event['title']); ?>" data-lang-zh="<?php echo htmlspecialchars($event['title_zh'] ?? $event['title']); ?>"><?php echo htmlspecialchars($event['title']); ?></h2>
                            <div class="flex items-center text-slate-400 text-sm font-semibold mt-2">
                                <span><?php echo date("F j, Y", strtotime($event['event_date'])); ?></span>
                                <span class="mx-2">&bull;</span>
                                <span><?php echo date("g:i A", strtotime($event['event_time'])); ?></span>
                            </div>
                            <p class="text-slate-400 mt-4 flex-grow lang" data-lang-en="<?php echo htmlspecialchars($event['description']); ?>" data-lang-zh="<?php echo htmlspecialchars($event['description_zh'] ?? $event['description']); ?>"><?php echo htmlspecialchars($event['description']); ?></p>
                            
                            <div class="mt-6 pt-4" style="border-top:1px solid rgba(255,255,255,0.08);">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <p class="text-sm text-slate-400 lang" data-lang-en="Price" data-lang-zh="價格">Price</p>
                                        <p class="text-2xl font-bold text-slate-100">$<?php echo number_format($event['price'], 0); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-slate-400 text-right lang" data-lang-en="Spots Left" data-lang-zh="剩餘名額">Spots Left</p>
                                        <p class="spots-left-text text-2xl font-bold text-slate-100"><?php echo $event['capacity'] - $event['current_registrations']; ?></p>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <?php if (($event['capacity'] - $event['current_registrations']) <= 0): ?>
                                        <button class="cjj-btn-ghost w-full cursor-not-allowed" disabled>
                                            <span class="lang" data-lang-en="Full" data-lang-zh="已額滿">Full</span>
                                        </button>
                                    <?php else: ?>
                                        <button class="guest-register-btn cjj-btn-primary" data-event-id="<?php echo $event['id']; ?>" data-event-title="<?php echo htmlspecialchars($event['title']); ?>" data-event-price="<?php echo htmlspecialchars(number_format((float) $event['price'], 0)); ?>">
                                            <span class="lang" data-lang-en="Register as Guest" data-lang-zh="訪客報名">Register as Guest</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Guest Registration Modal -->
    <div id="guest-registration-modal" class="fixed inset-0 h-full w-full hidden modal flex items-center justify-center z-50" style="background:rgba(0,0,0,0.72);">
        <div class="relative p-8 w-full max-w-md cjj-panel max-h-[90vh] overflow-y-auto">
            <button id="close-guest-modal" class="close-button absolute top-2 right-2">&times;</button>
            <h2 class="cjj-section-title mb-4 lang" data-lang-en="Guest Event Registration" data-lang-zh="訪客活動報名">Guest Event Registration</h2>
            <p class="cjj-muted mb-4 lang" data-lang-en="Please fill in your details to register for this event." data-lang-zh="請填寫您的詳細信息以報名參加此活動。">Please fill in your details to register for this event.</p>
            
            <form id="guest-registration-form" class="space-y-4">
                <input type="hidden" id="guest-event-id" name="event_id">
                <input type="hidden" id="guest-language" name="language" value="en">
                
                <!-- Honeypot field to catch bots -->
                <div class="absolute left-[-9999px] top-[-9999px] opacity-0 pointer-events-none">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>
                
                <!-- CSRF protection -->
                <input type="hidden" name="csrf_token" id="guest-csrf-token">
                
                <div>
                    <label for="guest-english-name" class="cjj-form-label block mb-2 lang" data-lang-en="English Name *" data-lang-zh="英文姓名 *">English Name *</label>
                    <input type="text" id="guest-english-name" name="english_name" class="cjj-input" required minlength="2" maxlength="100" pattern="[A-Za-z\s]+" title="Please enter a valid English name">
                </div>
                
                <div>
                    <label for="guest-chinese-name" class="cjj-form-label block mb-2 lang" data-lang-en="Chinese Name" data-lang-zh="中文姓名">Chinese Name</label>
                    <input type="text" id="guest-chinese-name" name="chinese_name" class="cjj-input" maxlength="50">
                    <div class="cjj-hint mt-1 lang" data-lang-en="Optional" data-lang-zh="可選">Optional</div>
                </div>
                
                <div>
                    <label for="guest-email" class="cjj-form-label block mb-2 lang" data-lang-en="Email *" data-lang-zh="電子郵件 *">Email *</label>
                    <input type="email" id="guest-email" name="email" class="cjj-input" required pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" title="Please enter a valid email address">
                </div>
                
                <div>
                    <label for="guest-line-id" class="cjj-form-label block mb-2 lang" data-lang-en="Line ID *" data-lang-zh="Line ID *">Line ID *</label>
                    <input type="text" id="guest-line-id" name="line_id" class="cjj-input" required maxlength="30" pattern="[A-Za-z0-9_]+" title="Line ID can contain letters, numbers, and underscores only">
                </div>
                
                <div>
                    <label for="guest-gym-name" class="cjj-form-label block mb-2 lang" data-lang-en="Gym Name *" data-lang-zh="道館名稱 *">Gym Name *</label>
                    <input type="text" id="guest-gym-name" name="gym_name" class="cjj-input" required minlength="2" maxlength="100">
                </div>
                
                <div>
                    <label for="guest-phone" class="cjj-form-label block mb-2 lang" data-lang-en="Phone Number *" data-lang-zh="電話號碼 *">Phone Number *</label>
                    <input type="tel" id="guest-phone" name="phone" class="cjj-input" required pattern="[\+]?[0-9\s\-\(\)]{8,20}" title="Please enter a valid phone number">
                </div>

                <div>
                    <label class="cjj-form-label block mb-2 lang" data-lang-en="Payment Method *" data-lang-zh="付款方式 *">Payment Method *</label>
                    <p id="guest-event-amount" class="text-sm cjj-muted mb-3"></p>
                    <div class="grid grid-cols-3 gap-2" id="guest-payment-method-btns">
                        <button type="button" data-value="Line Pay" class="payment-btn">Line Pay</button>
                        <button type="button" data-value="Cash" class="payment-btn lang" data-lang-en="Cash" data-lang-zh="現金">Cash</button>
                        <button type="button" data-value="Bank Transfer" class="payment-btn lang" data-lang-en="Bank Transfer" data-lang-zh="銀行轉帳">Bank Transfer</button>
                    </div>
                    <input type="hidden" name="payment_method" id="guest-payment-method">
                    <p class="cjj-hint mt-2 lang" data-lang-en="Choose how you will pay. For bank transfer, send the payment first, then enter the last 5 digits." data-lang-zh="請選擇付款方式。若使用銀行轉帳，請先完成匯款，再輸入交易末5碼。">Choose how you will pay. For bank transfer, send the payment first, then enter the last 5 digits.</p>
                </div>

                <div id="guest-bank-details" class="hidden cjj-note p-4 space-y-2">
                    <p class="text-sm font-semibold lang" data-lang-en="Bank Transfer Details" data-lang-zh="銀行轉帳詳情">Bank Transfer Details</p>
                    <div class="text-sm space-y-1">
                        <div class="flex justify-between gap-3">
                            <span class="cjj-muted lang" data-lang-en="Bank" data-lang-zh="銀行">Bank</span>
                            <span class="font-medium text-right">(<?php echo htmlspecialchars($bank['bank_code']); ?>) <?php echo htmlspecialchars($bank['bank_name']); ?></span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="cjj-muted lang" data-lang-en="Account Number" data-lang-zh="帳號">Account Number</span>
                            <span class="font-mono font-semibold"><?php echo htmlspecialchars($bank['account_number']); ?></span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="cjj-muted lang" data-lang-en="Account Name" data-lang-zh="戶名">Account Name</span>
                            <span class="font-medium text-right"><?php echo htmlspecialchars($bank['account_name']); ?></span>
                        </div>
                    </div>
                    <div class="pt-2">
                        <label for="guest-last-five" class="cjj-form-label block mb-2 lang" data-lang-en="Last 5 Digits of Transaction *" data-lang-zh="交易末5碼 *">Last 5 Digits of Transaction *</label>
                        <input type="text" id="guest-last-five" name="last_five" maxlength="5" inputmode="numeric" pattern="[0-9]*" placeholder="12345" class="cjj-input text-center text-xl tracking-widest font-mono">
                    </div>
                </div>
                
                <!-- reCAPTCHA -->
                <div class="flex justify-center">
                    <div class="g-recaptcha" data-theme="dark" data-sitekey="<?php echo recaptcha_site_key_attr(); ?>" data-callback="onGuestRecaptchaSuccess" data-expired-callback="onGuestRecaptchaExpired"></div>
                </div>
                <div id="guest-recaptcha-error" class="cjj-error-text text-center hidden lang" data-lang-en="Please complete the reCAPTCHA verification" data-lang-zh="請完成reCAPTCHA驗證">Please complete the reCAPTCHA verification</div>
                
                <button type="submit" id="guest-submit-btn" class="cjj-btn-primary lang" data-lang-en="Submit Registration" data-lang-zh="提交報名" disabled>Submit Registration</button>
            </form>
            
            <div id="guest-form-status" class="hidden mt-4 text-center">
                <p id="guest-form-status-message" class="text-lg font-semibold"></p>
            </div>
        </div>
    </div>

    <!-- Status Message Modal -->
    <div id="status-modal" class="fixed inset-0 h-full w-full hidden modal flex items-center justify-center z-40" style="background:rgba(0,0,0,0.72);">
        <div class="relative p-8 w-full max-w-md cjj-panel">
            <div id="status-modal-content" class="text-center py-4"></div>
            <div class="text-center mt-4">
                <button id="close-status-modal" class="cjj-btn-primary lang" data-lang-en="OK" data-lang-zh="好的">OK</button>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let currentLang = localStorage.getItem('preferredLang') || 'en';
        window.guestRecaptchaCompleted = false;
        window.guestSubmissionAttempts = 0;
        window.MAX_GUEST_ATTEMPTS = 5;

        function updateLanguage() {
            document.querySelectorAll('.lang').forEach(el => {
                const text = el.getAttribute(`data-lang-${currentLang}`);
                if (text) el.textContent = text;
            });
            const allEnBtns = document.querySelectorAll('#lang-en-desktop');
            const allZhBtns = document.querySelectorAll('#lang-zh-desktop');
            allEnBtns.forEach(btn => {
                btn.classList.toggle('is-active', currentLang === 'en');
            });
            allZhBtns.forEach(btn => {
                btn.classList.toggle('is-active', currentLang === 'zh');
            });
            
            // Update language field in form
            const languageField = document.getElementById('guest-language');
            if (languageField) {
                languageField.value = currentLang;
            }
            const amountEl = document.getElementById('guest-event-amount');
            if (amountEl && amountEl.dataset.price) {
                amountEl.textContent = (currentLang === 'zh' ? '金額：$' : 'Amount: $') + amountEl.dataset.price;
            }
        }

        function setLanguage(lang) {
            currentLang = lang;
            localStorage.setItem('preferredLang', lang);
            updateLanguage();
        }

        document.querySelectorAll('#lang-en-desktop').forEach(btn => btn.addEventListener('click', () => setLanguage('en')));
        document.querySelectorAll('#lang-zh-desktop').forEach(btn => btn.addEventListener('click', () => setLanguage('zh')));

        // Guest Registration Modal
        const guestModal = document.getElementById('guest-registration-modal');
        const guestForm = document.getElementById('guest-registration-form');
        const closeGuestModal = document.getElementById('close-guest-modal');
        const guestSubmitBtn = document.getElementById('guest-submit-btn');
        
        // Generate CSRF token
        function generateCSRFToken() {
            return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        }
        
        document.getElementById('guest-csrf-token').value = generateCSRFToken();
        
        // Update submit button state
        function updateGuestSubmitButtonState() {
            if (window.guestRecaptchaCompleted && window.guestSubmissionAttempts < window.MAX_GUEST_ATTEMPTS) {
                guestSubmitBtn.disabled = false;
            } else {
                guestSubmitBtn.disabled = true;
            }
        }
        
        // reCAPTCHA callbacks
        window.onGuestRecaptchaSuccess = function() {
            console.log('Guest reCAPTCHA completed successfully');
            window.guestRecaptchaCompleted = true;
            document.getElementById('guest-recaptcha-error').classList.add('hidden');
            updateGuestSubmitButtonState();
        };
        
        window.onGuestRecaptchaExpired = function() {
            console.log('Guest reCAPTCHA expired');
            window.guestRecaptchaCompleted = false;
            document.getElementById('guest-recaptcha-error').classList.remove('hidden');
            updateGuestSubmitButtonState();
        };
        
        // Open guest registration modal
        document.querySelectorAll('.guest-register-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const eventId = this.dataset.eventId;
                const eventTitle = this.dataset.eventTitle;
                document.getElementById('guest-event-id').value = eventId;
                guestForm.reset();
                document.getElementById('guest-event-id').value = eventId;
                document.getElementById('guest-language').value = currentLang;
                document.getElementById('guest-csrf-token').value = generateCSRFToken();
                document.getElementById('guest-payment-method').value = '';
                document.getElementById('guest-last-five').value = '';
                document.getElementById('guest-bank-details').classList.add('hidden');
                document.querySelectorAll('#guest-payment-method-btns .payment-btn').forEach(el => el.classList.remove('active'));
                const amountEl = document.getElementById('guest-event-amount');
                const price = this.dataset.eventPrice || '0';
                amountEl.textContent = (currentLang === 'zh' ? '金額：$' : 'Amount: $') + price;
                amountEl.dataset.price = price;
                
                // Reset reCAPTCHA
                window.guestRecaptchaCompleted = false;
                window.guestSubmissionAttempts = 0;
                if (typeof grecaptcha !== 'undefined') {
                    grecaptcha.reset();
                }
                updateGuestSubmitButtonState();
                document.getElementById('guest-recaptcha-error').classList.add('hidden');
                document.getElementById('guest-form-status').classList.add('hidden');
                
                guestModal.classList.remove('hidden');
                updateLanguage();
            });
        });
        
        document.getElementById('guest-last-five').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 5);
        });

        document.getElementById('guest-payment-method-btns').addEventListener('click', function(e) {
            const btn = e.target.closest('.payment-btn');
            if (!btn) return;
            document.querySelectorAll('#guest-payment-method-btns .payment-btn').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('guest-payment-method').value = btn.dataset.value;
            const isBT = btn.dataset.value === 'Bank Transfer';
            document.getElementById('guest-bank-details').classList.toggle('hidden', !isBT);
            document.getElementById('guest-last-five').required = isBT;
            if (isBT) document.getElementById('guest-last-five').focus();
        });

        closeGuestModal.addEventListener('click', () => {
            guestModal.classList.add('hidden');
        });
        
        guestModal.addEventListener('click', (e) => {
            if (e.target === guestModal) {
                guestModal.classList.add('hidden');
            }
        });
        
        // Guest form submission
        guestForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            try {
                // Check if reCAPTCHA is completed
                if (!window.guestRecaptchaCompleted) {
                    if (typeof grecaptcha !== 'undefined') {
                        const recaptchaResponse = grecaptcha.getResponse();
                        if (recaptchaResponse) {
                            window.guestRecaptchaCompleted = true;
                        } else {
                            showGuestFormStatus('Please complete the reCAPTCHA verification.', 'error');
                            return;
                        }
                    } else {
                        showGuestFormStatus('Please complete the reCAPTCHA verification.', 'error');
                        return;
                    }
                }
                
                // Check submission attempts
                if (window.guestSubmissionAttempts >= window.MAX_GUEST_ATTEMPTS) {
                    showGuestFormStatus('Too many submission attempts. Please try again later.', 'error');
                    return;
                }

                const paymentMethod = document.getElementById('guest-payment-method').value;
                const lastFive = document.getElementById('guest-last-five').value.trim();
                if (!paymentMethod) {
                    showGuestFormStatus(currentLang === 'zh' ? '請選擇付款方式。' : 'Please select a payment method.', 'error');
                    return;
                }
                if (paymentMethod === 'Bank Transfer' && !/^\d{5}$/.test(lastFive)) {
                    showGuestFormStatus(currentLang === 'zh' ? '請輸入交易末5碼。' : 'Please enter the last 5 digits of your transaction.', 'error');
                    return;
                }
                
                // Get form data
                const formData = new FormData(guestForm);
                
                // Show loading state
                const originalText = guestSubmitBtn.textContent;
                guestSubmitBtn.textContent = currentLang === 'zh' ? '提交中...' : 'Submitting...';
                guestSubmitBtn.disabled = true;
                
                // Submit to handler
                const response = await fetch('guest_event_registration_handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                // Get response text first (can only read once)
                const responseText = await response.text();
                console.log('Server response status:', response.status);
                console.log('Server response text:', responseText);
                
                // Check if response is OK
                if (!response.ok) {
                    console.error('Server error response:', response.status, responseText);
                    showGuestFormStatus('Server error: ' + response.status + '. Please check console for details.', 'error');
                    window.guestSubmissionAttempts++;
                    return;
                }
                
                // Try to parse JSON
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    console.error('Response text that failed to parse:', responseText);
                    showGuestFormStatus('Invalid response from server. Please check console for details.', 'error');
                    window.guestSubmissionAttempts++;
                    return;
                }
                
                if (result.success) {
                    showGuestFormStatus(result.message, 'success');
                    guestForm.reset();
                    document.getElementById('guest-csrf-token').value = generateCSRFToken();
                    
                    // Reset reCAPTCHA
                    if (typeof grecaptcha !== 'undefined') {
                        grecaptcha.reset();
                    }
                    window.guestRecaptchaCompleted = false;
                    updateGuestSubmitButtonState();
                    
                    window.guestSubmissionAttempts++;
                    
                    // Close modal after success
                    setTimeout(() => {
                        guestModal.classList.add('hidden');
                        // Reload page to update spots left
                        window.location.reload();
                    }, 2000);
                } else {
                    // Show the actual error message from server
                    const errorMsg = result.message || result.error_details || 'An error occurred. Please try again.';
                    console.error('Registration failed:', result);
                    showGuestFormStatus(errorMsg, 'error');
                    window.guestSubmissionAttempts++;
                }
            } catch (error) {
                console.error('Network/Fetch error:', error);
                console.error('Error details:', error.message, error.stack);
                showGuestFormStatus('Network error: ' + error.message + '. Please check console for details.', 'error');
                window.guestSubmissionAttempts++;
            } finally {
                guestSubmitBtn.textContent = currentLang === 'zh' ? '提交報名' : 'Submit Registration';
                updateGuestSubmitButtonState();
            }
        });
        
        function showGuestFormStatus(message, type) {
            const statusContainer = document.getElementById('guest-form-status');
            const statusMessage = document.getElementById('guest-form-status-message');
            
            statusMessage.textContent = message;
            statusMessage.className = `text-lg font-semibold ${type === 'success' ? 'text-emerald-300' : 'text-red-300'}`;
            statusContainer.classList.remove('hidden');
            
            setTimeout(() => {
                if (type === 'success') {
                    statusContainer.classList.add('hidden');
                }
            }, 5000);
        }

        // Status Modal
        const statusModal = document.getElementById('status-modal');
        const closeStatusModalBtn = document.getElementById('close-status-modal');
        const statusModalContent = document.getElementById('status-modal-content');

        function showStatus(message, isSuccess) {
            statusModalContent.innerHTML = `<p class="text-lg font-medium ${isSuccess ? 'text-emerald-300' : 'text-red-300'}">${message}</p>`;
            statusModal.classList.remove('hidden');
        }

        closeStatusModalBtn.addEventListener('click', () => {
            statusModal.classList.add('hidden');
        });

        // Initial Load
        updateLanguage();
    });
    </script>
    <?php
    // Output Event Schema for each event (if events exist)
    if (!empty($events) && file_exists('seo_helper.php')) {
        foreach ($events as $event) {
            if (!empty($event['event_date'])) {
                $startDate = date('c', strtotime($event['event_date'] . ' ' . ($event['event_time'] ?? '09:00:00')));
                $endDate = !empty($event['end_date']) ? date('c', strtotime($event['end_date'] . ' ' . ($event['end_time'] ?? '17:00:00'))) : null;
                $location = !empty($event['location']) ? $event['location'] : 'Catch Jiu Jitsu, ' . BUSINESS_ADDRESS['addressLocality'];
                
                $eventSchema = getEventSchema(
                    $event['title'] ?? 'Event',
                    $event['description'] ?? '',
                    $startDate,
                    $endDate,
                    $location
                );
                
                outputStructuredData($eventSchema);
            }
        }
    }
    ?>
</body>
</html>

