<?php
/**
 * Small member dashboard banner when a submitted payment has been confirmed.
 * Expects $active_payment_confirmation from payment_notification_helpers.
 */
if (empty($active_payment_confirmation)) {
    return;
}

$n = $active_payment_confirmation;
$payment_id = (int)$n['id'];
$amount = number_format((float)($n['payment_amount'] ?? 0), 0);
$plan = htmlspecialchars($n['confirmed_membership_type'] ?? '', ENT_QUOTES, 'UTF-8');
$expiry_en = formatPaymentConfirmationExpiryDate($n['confirmed_end_date'] ?? '', 'en');
$expiry_zh = formatPaymentConfirmationExpiryDate($n['confirmed_end_date'] ?? '', 'zh');
$expiry_ja = formatPaymentConfirmationExpiryDate($n['confirmed_end_date'] ?? '', 'ja');
?>
<div id="payment-confirmation-banner"
     class="mb-4 dash-card p-4 border border-emerald-500/25 bg-emerald-500/8 relative"
     data-payment-id="<?php echo $payment_id; ?>"
     role="status"
     aria-live="polite">

    <button type="button" id="payment-confirmation-dismiss"
            class="absolute top-3 right-3 w-8 h-8 flex items-center justify-center rounded-lg text-slate-500 hover:text-slate-300 hover:bg-slate-800/80 transition"
            aria-label="Dismiss">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>

    <div class="flex items-start gap-3 pr-8">
        <div class="w-9 h-9 rounded-full bg-emerald-500/15 border border-emerald-500/25 flex items-center justify-center flex-shrink-0 mt-0.5">
            <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-emerald-300 lang"
               data-lang-en="Payment confirmed"
               data-lang-zh="付款已確認"
               data-lang-ja="お支払いが確認されました">Payment confirmed</p>
            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                <span class="lang"
                      data-lang-en="Your payment of $<?php echo $amount; ?> has been confirmed."
                      data-lang-zh="您的 $<?php echo $amount; ?> 付款已確認。"
                      data-lang-ja="$<?php echo $amount; ?> のお支払いが確認されました。">Your payment of $<?php echo $amount; ?> has been confirmed.</span>
            </p>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                <span class="lang"
                      data-lang-en="Plan: <?php echo $plan; ?> · Expires <?php echo htmlspecialchars($expiry_en, ENT_QUOTES, 'UTF-8'); ?>"
                      data-lang-zh="方案：<?php echo $plan; ?> · 到期日 <?php echo htmlspecialchars($expiry_zh, ENT_QUOTES, 'UTF-8'); ?>"
                      data-lang-ja="プラン：<?php echo $plan; ?> · 有効期限 <?php echo htmlspecialchars($expiry_ja, ENT_QUOTES, 'UTF-8'); ?>">Plan: <?php echo $plan; ?> · Expires <?php echo htmlspecialchars($expiry_en, ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
            <button type="button" id="payment-confirmation-got-it"
                    class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold transition disabled:opacity-60 disabled:cursor-not-allowed">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span class="lang"
                      data-lang-en="Got it"
                      data-lang-zh="知道了"
                      data-lang-ja="了解しました">Got it</span>
            </button>
        </div>
    </div>
</div>
