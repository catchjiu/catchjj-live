<?php
/**
 * Visual membership status bar for the member dashboard.
 * Expects $member_details (array) with membership_type, start_date, end_date, class_credits.
 */
if (!function_exists('build_membership_status_data')) {
    require_once __DIR__ . '/membership_status_helpers.php';
}

if (empty($member_details) || !is_array($member_details)) {
    return;
}

$ms = build_membership_status_data($member_details);
$tone = membership_status_bar_tone($ms);

$expiry_en = !empty($ms['end_date']) ? date('M j, Y', strtotime((string) $ms['end_date'])) : '';
$expiry_zh = !empty($ms['end_date']) ? date('Y年n月j日', strtotime((string) $ms['end_date'])) : '';
$expiry_ja = !empty($ms['end_date']) ? date('Y年n月j日', strtotime((string) $ms['end_date'])) : '';

$time_value = '—';
$time_value_zh = '—';
$time_value_ja = '—';
if ($ms['days_left'] !== null) {
    if ($ms['days_left'] < 0) {
        $abs_days = abs($ms['days_left']);
        $time_value = "Expired {$abs_days}d ago";
        $time_value_zh = "已過期 {$abs_days} 天";
        $time_value_ja = "{$abs_days}日前に期限切れ";
    } elseif ($ms['days_left'] === 0) {
        $time_value = 'Expires today';
        $time_value_zh = '今日到期';
        $time_value_ja = '本日期限切れ';
    } else {
        $time_value = "{$ms['days_left']} days left";
        $time_value_zh = "剩餘 {$ms['days_left']} 天";
        $time_value_ja = "残り{$ms['days_left']}日";
    }
}

$credits_summary_en = '';
$credits_summary_zh = '';
$credits_summary_ja = '';
if ($ms['is_class_pass'] && $ms['total_credits'] !== null && $ms['class_credits'] !== null) {
    $used = (int) ($ms['credits_used'] ?? 0);
    $remaining = (int) $ms['class_credits'];
    $total = (int) $ms['total_credits'];
    $credits_summary_en = "{$used} used · {$remaining} remaining";
    $credits_summary_zh = "已使用 {$used} · 剩餘 {$remaining}";
    $credits_summary_ja = "使用 {$used} · 残り {$remaining}";
    $credits_headline_en = "{$remaining} of {$total}";
    $credits_headline_zh = "{$remaining} / {$total}";
    $credits_headline_ja = "{$remaining} / {$total}";
}
?>
<div class="dash-card p-4 sm:p-5 mb-6 membership-status-bar" aria-label="Membership status">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
        <div class="min-w-0">
            <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-slate-600 mb-1 lang"
               data-lang-en="Membership Status"
               data-lang-zh="會員狀態"
               data-lang-ja="会員ステータス">Membership Status</p>
            <?php if (!empty($ms['membership_type'])): ?>
            <p class="text-base sm:text-lg font-bold text-slate-100 truncate"><?php echo htmlspecialchars($ms['membership_type'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php else: ?>
            <p class="text-base font-semibold text-slate-500 lang"
               data-lang-en="No active plan"
               data-lang-zh="目前無有效方案"
               data-lang-ja="有効なプランがありません">No active plan</p>
            <?php endif; ?>
        </div>
        <span class="inline-flex items-center gap-1.5 self-start px-2.5 py-1 rounded-full text-[11px] font-semibold border <?php echo $tone['badge']; ?>">
            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
            <span class="lang"
                  data-lang-en="<?php echo htmlspecialchars($tone['label'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-lang-zh="<?php echo htmlspecialchars($tone['label_zh'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-lang-ja="<?php echo htmlspecialchars($tone['label_ja'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($tone['label'], ENT_QUOTES, 'UTF-8'); ?></span>
        </span>
    </div>

    <div class="space-y-4">
        <div>
            <div class="flex items-center justify-between gap-3 mb-1.5">
                <p class="text-xs font-semibold text-slate-500 lang"
                   data-lang-en="Time Remaining"
                   data-lang-zh="剩餘時間"
                   data-lang-ja="残り期間">Time Remaining</p>
                <p class="text-xs font-bold text-slate-300 tabular-nums">
                    <span class="lang"
                          data-lang-en="<?php echo htmlspecialchars($time_value, ENT_QUOTES, 'UTF-8'); ?>"
                          data-lang-zh="<?php echo htmlspecialchars($time_value_zh, ENT_QUOTES, 'UTF-8'); ?>"
                          data-lang-ja="<?php echo htmlspecialchars($time_value_ja, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($time_value, ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
            </div>
            <div class="h-2.5 rounded-full bg-slate-800/90 border border-slate-700/50 overflow-hidden" role="progressbar"
                 aria-valuemin="0" aria-valuemax="100"
                 aria-valuenow="<?php echo (int) round($ms['time_pct_remaining']); ?>"
                 aria-label="Membership time remaining">
                <div class="h-full rounded-full bg-gradient-to-r <?php echo $tone['bar']; ?> transition-all duration-500"
                     style="width: <?php echo number_format($ms['time_pct_remaining'], 1, '.', ''); ?>%"></div>
            </div>
            <?php if (!empty($expiry_en)): ?>
            <p class="text-[11px] text-slate-600 mt-1.5">
                <?php if (!empty($member_details['is_non_paying'])): ?>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-violet-500/15 text-violet-300 border border-violet-500/30 lang"
                      data-lang-en="Gratis"
                      data-lang-zh="免費"
                      data-lang-ja="無料">Gratis</span>
                <?php else: ?>
                <span class="lang"
                      data-lang-en="Expires <?php echo htmlspecialchars($expiry_en, ENT_QUOTES, 'UTF-8'); ?>"
                      data-lang-zh="到期日 <?php echo htmlspecialchars($expiry_zh, ENT_QUOTES, 'UTF-8'); ?>"
                      data-lang-ja="有効期限 <?php echo htmlspecialchars($expiry_ja, ENT_QUOTES, 'UTF-8'); ?>">Expires <?php echo htmlspecialchars($expiry_en, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </p>
            <?php endif; ?>
        </div>

        <?php if ($ms['is_class_pass'] && $ms['total_credits'] !== null && $ms['class_credits'] !== null): ?>
        <div>
            <div class="flex items-center justify-between gap-3 mb-1.5">
                <p class="text-xs font-semibold text-slate-500 lang"
                   data-lang-en="Class Credits"
                   data-lang-zh="課程點數"
                   data-lang-ja="クラス回数">Class Credits</p>
                <p class="text-xs font-bold text-slate-300 tabular-nums">
                    <span class="lang"
                          data-lang-en="<?php echo htmlspecialchars($credits_headline_en, ENT_QUOTES, 'UTF-8'); ?>"
                          data-lang-zh="<?php echo htmlspecialchars($credits_headline_zh, ENT_QUOTES, 'UTF-8'); ?>"
                          data-lang-ja="<?php echo htmlspecialchars($credits_headline_ja, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($credits_headline_en, ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
            </div>
            <?php
            $credit_tone = ($ms['class_credits'] <= 1) ? 'from-amber-500 to-yellow-400' : 'from-violet-500 to-purple-400';
            if ($ms['class_credits'] <= 0) {
                $credit_tone = 'from-red-600 to-red-400';
            }
            ?>
            <div class="h-2.5 rounded-full bg-slate-800/90 border border-slate-700/50 overflow-hidden" role="progressbar"
                 aria-valuemin="0" aria-valuemax="100"
                 aria-valuenow="<?php echo (int) round($ms['credits_pct_remaining'] ?? 0); ?>"
                 aria-label="Class credits remaining">
                <div class="h-full rounded-full bg-gradient-to-r <?php echo $credit_tone; ?> transition-all duration-500"
                     style="width: <?php echo number_format((float) ($ms['credits_pct_remaining'] ?? 0), 1, '.', ''); ?>%"></div>
            </div>
            <p class="text-[11px] text-slate-600 mt-1.5">
                <span class="lang"
                      data-lang-en="<?php echo htmlspecialchars($credits_summary_en, ENT_QUOTES, 'UTF-8'); ?>"
                      data-lang-zh="<?php echo htmlspecialchars($credits_summary_zh, ENT_QUOTES, 'UTF-8'); ?>"
                      data-lang-ja="<?php echo htmlspecialchars($credits_summary_ja, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($credits_summary_en, ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
        </div>
        <?php endif; ?>
    </div>

    <?php if (($ms['status'] ?? '') === 'expired' || ($ms['status'] ?? '') === 'none'): ?>
    <div class="mt-4 pt-4 border-t border-slate-800/80">
        <button type="button" onclick="switchView('billing')"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-accent hover:bg-rose-500 text-white text-xs font-bold transition lang"
                data-lang-en="Renew Membership"
                data-lang-zh="續訂會員"
                data-lang-ja="会員を更新">Renew Membership</button>
    </div>
    <?php endif; ?>
</div>
