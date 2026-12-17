<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Class Preference</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
</head>
<body class="cjj-auth cjj-auth-page">

    <header class="cjj-auth-header">
        <a href="../index.html" class="cjj-auth-brand">
            <img src="/small%20logo.png" alt="Catch Jiu Jitsu Logo" class="cjj-auth-logo" onerror="this.onerror=null;this.src='/logo.png';">
            <span class="cjj-auth-brand-text lang" data-lang-en="Class Preference" data-lang-zh="課程時間偏好">Class Preference</span>
        </a>
        <div class="cjj-auth-header-actions">
            <div id="lang-switcher-desktop" class="cjj-lang-toggle">
                <button type="button" id="lang-en-desktop" class="is-active">EN</button>
                <span>|</span>
                <button type="button" id="lang-zh-desktop">中文</button>
            </div>
            <a href="../index.html" class="cjj-auth-home lang" data-lang-en="Home" data-lang-zh="首頁">Home</a>
        </div>
    </header>

    <div class="cjj-auth-main">
        <div class="cjj-panel p-6 md:p-10">
            <div class="text-center mb-8">
                <h1 class="cjj-page-title lang" data-lang-en="Member Login" data-lang-zh="會員登入">Member Login</h1>
                <p class="cjj-page-subtitle lang" data-lang-en="Access your class preference settings." data-lang-zh="進入您的課程時間偏好設定。">Access your class preference settings.</p>
            </div>

            <!-- Display Login Errors Here -->
            <div id="error-message" class="hidden message-box error mb-6" role="alert">
                <span class="block sm:inline"></span>
            </div>

            <!-- Form -->
            <form id="login-form" class="space-y-6">
                <div>
                    <label for="email" class="cjj-form-label block mb-2 lang" data-lang-en="Email" data-lang-zh="電子郵件">Email</label>
                    <input type="email" id="email" name="email" class="cjj-input" required>
                </div>
                <div>
                    <label for="password" class="cjj-form-label block mb-2 lang" data-lang-en="Password" data-lang-zh="密碼">Password</label>
                    <input type="password" id="password" name="password" class="cjj-input" required>
                </div>
                <div>
                    <button type="submit" class="cjj-btn-primary lang" data-lang-en="Log In" data-lang-zh="登入">Log In</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Language Switching Logic
        const langElements = document.querySelectorAll('.lang');
        let currentLang = 'en';
        const langEnDesktop = document.getElementById('lang-en-desktop');
        const langZhDesktop = document.getElementById('lang-zh-desktop');
        
        function updateSwitcherStyles(lang) {
            if (lang === 'en') {
                langEnDesktop.className = 'is-active';
                langZhDesktop.className = '';
            } else {
                langEnDesktop.className = '';
                langZhDesktop.className = 'is-active';
            }
        }
        
        function setLanguage(lang) {
            currentLang = lang;
            langElements.forEach(el => {
                const text = el.getAttribute(`data-lang-${lang}`);
                if (text) { el.innerHTML = text; }
            });
            updateSwitcherStyles(lang);
            localStorage.setItem('preferredLang', lang);
        }
        
        langEnDesktop.addEventListener('click', () => setLanguage('en'));
        langZhDesktop.addEventListener('click', () => setLanguage('zh'));
        
        // Set initial language from localStorage or browser preference
        const savedLang = localStorage.getItem('preferredLang');
        const userLang = navigator.language || navigator.userLanguage;
        const defaultLang = savedLang || (userLang.startsWith('zh') ? 'zh' : 'en');
        setLanguage(defaultLang);
        
        const loginForm = document.getElementById('login-form');
        const errorMessage = document.getElementById('error-message');

        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;

            // Hide error message
            errorMessage.classList.add('hidden');

            try {
                const response = await fetch('api/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        email: email,
                        password: password
                    })
                });

                const data = await response.json();

                if (data.success) {
                    // Redirect to preference page
                    window.location.href = 'preferences.php';
                } else {
                    // Show error message
                    const errorText = currentLang === 'zh' 
                        ? (data.message || '登入失敗，請重試。')
                        : (data.message || 'Login failed. Please try again.');
                    errorMessage.querySelector('span').textContent = errorText;
                    errorMessage.classList.remove('hidden');
                }
            } catch (error) {
                const errorText = currentLang === 'zh' 
                    ? '發生錯誤，請重試。'
                    : 'An error occurred. Please try again.';
                errorMessage.querySelector('span').textContent = errorText;
                errorMessage.classList.remove('hidden');
                console.error('Login error:', error);
            }
        });
    });
    </script>

</body>
</html>

