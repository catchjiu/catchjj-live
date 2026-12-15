<?php
/** Expects $v booking video row, $is_admin bool */
$embed = $v['embed_id'] ?? oto_youtube_embed_id((string) $v['youtube_url']);
$label = trim((string) ($v['label'] ?? ''));
?>
<div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
    <?php if ($label !== ''): ?>
        <p class="text-sm font-semibold text-slate-200 mb-2"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if ($embed): ?>
        <div class="yt-wrap mb-2">
            <iframe src="https://www.youtube.com/embed/<?php echo htmlspecialchars($embed, ENT_QUOTES, 'UTF-8'); ?>" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" loading="lazy"></iframe>
        </div>
    <?php endif; ?>
    <a href="<?php echo htmlspecialchars($v['youtube_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="text-xs text-violet-400 hover:text-violet-300 break-all">
        <?php echo htmlspecialchars($v['youtube_url'], ENT_QUOTES, 'UTF-8'); ?>
    </a>
    <?php if (!empty($is_admin)): ?>
        <div class="mt-2">
            <button type="button" class="btn-warn delete-video text-xs" data-id="<?php echo (int) $v['id']; ?>">Remove</button>
        </div>
    <?php endif; ?>
</div>
