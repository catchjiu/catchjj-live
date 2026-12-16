<?php
declare(strict_types=1);

/** Book a Free Trial modal scripts. Set $trialContactLang to 'en' or 'zh' before including. */
$trialContactLang = $trialContactLang ?? ($pageLang ?? 'en');
$isZh = ($trialContactLang === 'zh');
?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script>
(function () {
    var isZh = <?php echo $isZh ? 'true' : 'false'; ?>;
    var messages = isZh ? {
        recaptchaRequired: '請完成reCAPTCHA驗證。',
        waitBeforeResubmit: '請等待 {seconds} 秒後再提交。',
        tooManyAttempts: '提交次數過多，請稍後再試。',
        sending: '傳送中…',
        success: '謝謝您！您的免費體驗課申請已成功提交。我們將在24小時內與您聯繫安排課程。',
        genericError: '發生錯誤，請再試一次。',
        invalidName: '請輸入姓名（至少2個字）。',
        invalidAge: '請輸入3到100之間的有效年齡。',
        invalidPhone: '請輸入有效的電話號碼。',
        invalidEmail: '請輸入有效的電子郵件地址。',
        phoneOrEmail: '請留下電話或電子郵件（擇一即可）。',
        honeypot: '表單提交無效。'
    } : {
        recaptchaRequired: 'Please complete the reCAPTCHA verification.',
        waitBeforeResubmit: 'Please wait a moment before submitting another request.',
        tooManyAttempts: 'Too many submission attempts. Please try again later.',
        sending: 'Sending...',
        success: 'Thank you! Your free trial request has been submitted successfully. We will contact you within 24 hours to schedule your class.',
        genericError: 'An error occurred. Please try again.',
        invalidName: 'Please enter your name (at least 2 characters).',
        invalidAge: 'Please enter a valid age between 3 and 100.',
        invalidPhone: 'Please enter a valid phone number.',
        invalidEmail: 'Please enter a valid email address.',
        phoneOrEmail: 'Please leave a phone number or an email address.',
        honeypot: 'Invalid form submission detected.'
    };

    window.recaptchaCompleted = false;
    window.submissionAttempts = 0;
    window.MAX_ATTEMPTS = 5;
    window.lastSubmissionTime = 0;
    window.SUBMISSION_COOLDOWN = 30000;

    window.generateCSRFToken = function () {
        return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
    };

    window.updateSubmitButtonState = function () {
        var submitBtn = document.getElementById('submit-btn');
        if (!submitBtn) return;
        if (window.recaptchaCompleted && window.submissionAttempts < window.MAX_ATTEMPTS) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        } else {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
    };

    window.onRecaptchaSuccess = function () {
        window.recaptchaCompleted = true;
        var errorElement = document.getElementById('recaptcha-error');
        if (errorElement) errorElement.classList.add('hidden');
        window.updateSubmitButtonState();
    };

    window.onRecaptchaExpired = function () {
        window.recaptchaCompleted = false;
        var errorElement = document.getElementById('recaptcha-error');
        if (errorElement) errorElement.classList.remove('hidden');
        window.updateSubmitButtonState();
    };

    window.checkRecaptchaReady = function () {
        window.recaptchaReadyAttempts = (window.recaptchaReadyAttempts || 0) + 1;
        if (typeof grecaptcha !== 'undefined' && grecaptcha.ready) {
            grecaptcha.ready(function () {
                window.updateSubmitButtonState();
            });
            return;
        }
        if (window.recaptchaReadyAttempts < 25) {
            setTimeout(window.checkRecaptchaReady, 1000);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('contact-modal');
        var closeBtn = document.getElementById('close-contact-modal');
        var contactForm = document.getElementById('contact-form');
        var trialContactChoice = document.getElementById('trial-contact-choice');
        var trialContactEmail = document.getElementById('trial-contact-email');
        var trialShowEmailBtn = document.getElementById('trial-show-email');
        var trialBackToChoiceBtn = document.getElementById('trial-back-to-choice');
        var formStatus = document.getElementById('form-status');
        var csrfInput = document.getElementById('csrf-token');

        if (!modal) return;

        function showTrialContactChoice() {
            if (trialContactChoice) trialContactChoice.classList.remove('hidden');
            if (trialContactEmail) trialContactEmail.classList.add('hidden');
        }

        function showTrialContactEmail() {
            if (trialContactChoice) trialContactChoice.classList.add('hidden');
            if (trialContactEmail) trialContactEmail.classList.remove('hidden');
        }

        function openTrialModal() {
            modal.classList.remove('hidden');
            showTrialContactChoice();
            if (contactForm) contactForm.reset();
            window.recaptchaCompleted = false;
            window.submissionAttempts = 0;
            if (csrfInput) csrfInput.value = window.generateCSRFToken();
            var recaptchaError = document.getElementById('recaptcha-error');
            if (recaptchaError) recaptchaError.classList.add('hidden');
            if (formStatus) formStatus.classList.add('hidden');
            setTimeout(function () {
                if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                window.updateSubmitButtonState();
            }, 500);
        }

        function closeTrialModal() {
            modal.classList.add('hidden');
        }

        function showFormStatus(message, type) {
            var statusMessage = document.getElementById('form-status-message');
            if (!formStatus || !statusMessage) return;
            statusMessage.textContent = message;
            statusMessage.className = 'text-lg font-semibold ' + (type === 'success' ? 'text-green-400' : 'text-red-400');
            formStatus.classList.remove('hidden');
        }

        function checkRateLimit() {
            var now = Date.now();
            if (now - window.lastSubmissionTime < window.SUBMISSION_COOLDOWN) {
                var remaining = Math.ceil((window.SUBMISSION_COOLDOWN - (now - window.lastSubmissionTime)) / 1000);
                throw new Error(messages.waitBeforeResubmit.replace('{seconds}', String(remaining)));
            }
        }

        function validateFormData(formData) {
            if (formData.get('website')) throw new Error(messages.honeypot);
            var name = (formData.get('name') || '').trim();
            if (name.length < 2 || name.length > 80) {
                throw new Error(messages.invalidName);
            }
            var age = parseInt(formData.get('age'), 10);
            if (isNaN(age) || age < 3 || age > 100) throw new Error(messages.invalidAge);
            var phone = (formData.get('phone') || '').trim();
            var email = (formData.get('email') || '').trim();
            if (!phone && !email) throw new Error(messages.phoneOrEmail);
            if (phone && !/^[\+]?[0-9\s\-\(\)]{8,20}$/.test(phone)) throw new Error(messages.invalidPhone);
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) throw new Error(messages.invalidEmail);
        }

        document.querySelectorAll('.js-open-trial-modal').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openTrialModal();
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', closeTrialModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeTrialModal();
        });

        if (trialShowEmailBtn) trialShowEmailBtn.addEventListener('click', showTrialContactEmail);
        if (trialBackToChoiceBtn) {
            trialBackToChoiceBtn.addEventListener('click', function () {
                showTrialContactChoice();
                if (formStatus) formStatus.classList.add('hidden');
            });
        }

        if (contactForm) {
            contactForm.addEventListener('submit', function (e) {
                e.preventDefault();
                try {
                    if (!window.recaptchaCompleted) {
                        if (typeof grecaptcha !== 'undefined' && grecaptcha.getResponse()) {
                            window.recaptchaCompleted = true;
                        } else {
                            showFormStatus(messages.recaptchaRequired, 'error');
                            return;
                        }
                    }
                    checkRateLimit();
                    if (window.submissionAttempts >= window.MAX_ATTEMPTS) {
                        showFormStatus(messages.tooManyAttempts, 'error');
                        return;
                    }
                    var formData = new FormData(contactForm);
                    validateFormData(formData);
                    formData.set('csrf_token', csrfInput ? csrfInput.value : '');
                    var submitBtn = contactForm.querySelector('button[type="submit"]');
                    var originalText = submitBtn.textContent;
                    submitBtn.textContent = messages.sending;
                    submitBtn.disabled = true;
                    fetch('/free_trial_handler.php', {
                        method: 'POST',
                        body: formData,
                        cache: 'no-store'
                    })
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        if (data.success) {
                            showFormStatus(data.message || messages.success, 'success');
                            contactForm.reset();
                            if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                            window.recaptchaCompleted = false;
                            window.updateSubmitButtonState();
                            window.lastSubmissionTime = Date.now();
                            window.submissionAttempts++;
                        } else {
                            showFormStatus(data.message || messages.genericError, 'error');
                        }
                    })
                    .catch(function (error) {
                        showFormStatus(error.message || messages.genericError, 'error');
                        window.submissionAttempts++;
                        if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                        window.recaptchaCompleted = false;
                        window.updateSubmitButtonState();
                    })
                    .finally(function () {
                        submitBtn.textContent = originalText;
                        window.updateSubmitButtonState();
                    });
                } catch (error) {
                    showFormStatus(error.message, 'error');
                }
            });
        }

        if (csrfInput) csrfInput.value = window.generateCSRFToken();
        window.updateSubmitButtonState();
        window.checkRecaptchaReady();
    });
})();
</script>
