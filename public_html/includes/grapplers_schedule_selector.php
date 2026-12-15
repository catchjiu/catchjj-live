<?php
/**
 * Program dropdown for Grapplers schedule sections.
 * Expects: $grapplersProgram (adult|junior|youth), $pageLang (en|zh), $addr
 */
$grapplersProgram = $grapplersProgram ?? 'adult';
$pageLang = $pageLang ?? 'en';
$meta = grapplers_program_meta();
$isZh = ($pageLang === 'zh');
?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div class="min-w-0 flex-1">
        <h2 class="text-3xl font-bold text-slate-100 mb-2">
            <?php echo htmlspecialchars($meta[$grapplersProgram][$isZh ? 'title_zh' : 'title_en'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
        </h2>
        <p class="text-slate-400 text-sm">
            <?php echo $isZh ? '年齡' : 'Ages'; ?>
            <strong class="text-slate-200"><?php echo htmlspecialchars(grapplers_program_ages_label($grapplersProgram, $pageLang), ENT_QUOTES, 'UTF-8'); ?></strong>
            · <?php echo htmlspecialchars($addr['streetAddress'] . ', ' . $addr['addressLocality'] . ', ' . $addr['addressRegion'] . ' ' . $addr['postalCode'], ENT_QUOTES, 'UTF-8'); ?>
        </p>
    </div>
    <div class="shrink-0">
        <label for="grapplers-program-select" class="block text-xs uppercase tracking-wide text-slate-500 mb-1.5">
            <?php echo $isZh ? '課程類別' : 'Program'; ?>
        </label>
        <select id="grapplers-program-select"
                class="w-full sm:w-auto min-w-[200px] rounded-xl border border-white/15 bg-[#0c0c0f] text-slate-200 text-sm font-medium py-2.5 px-4 focus:border-violet-500/60 focus:ring-2 focus:ring-violet-500/30 outline-none cursor-pointer">
            <?php foreach (['youth', 'junior', 'adult'] as $key): ?>
                <?php
                $url = $meta[$key][$isZh ? 'zh' : 'en'];
                $label = $meta[$key][$isZh ? 'label_zh' : 'label_en'];
                $selected = ($key === $grapplersProgram) ? ' selected' : '';
                ?>
                <option value="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $selected; ?>>
                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
<script>
document.getElementById('grapplers-program-select')?.addEventListener('change', function () {
    if (this.value) window.location.href = this.value;
});
</script>
