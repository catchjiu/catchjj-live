<?php
/**
 * "Day in class" section for grapplers landing pages.
 *
 * Set before include:
 *   $grapplersTimelineLayout  'cards' | 'images'  (default: cards)
 *   $grapplersTimelineTitle   section heading
 *   $grapplersTimelineIntro   intro paragraph
 *   $grapplersTimelineBadge   pedagogy badge text
 *   $grapplersTimelineSteps   array of steps:
 *     cards:  ['icon' => 'arrival', 'title' => '...', 'text' => '...']
 *     images: ['img' => '...', 'alt' => '...', 'title' => '...', 'text' => '...']
 *
 * Icons: arrival, focus, warmup, technique, standup, sparring, partners, lineup, cooldown
 */
$grapplersTimelineLayout = $grapplersTimelineLayout ?? 'cards';
$grapplersTimelineSteps = $grapplersTimelineSteps ?? [];

$grapplersTimelineIcons = [
    'arrival' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 10.5V6a3 3 0 10-6 0v4.5M5 10.5h14M7.5 10.5V18a1.5 1.5 0 003 0v-4.5M13.5 10.5V18a1.5 1.5 0 003 0v-4.5"/>',
    'focus' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3v2m0 14v2M5.6 5.6l1.4 1.4m10 10l1.4 1.4M3 12h2m14 0h2M5.6 18.4l1.4-1.4m10-10l1.4-1.4M12 8a4 4 0 100 8 4 4 0 000-8z"/>',
    'warmup' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>',
    'technique' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>',
    'standup' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 11l5-5m0 0l5 5m-5-5v12"/>',
    'sparring' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>',
    'partners' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
    'lineup' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>',
    'cooldown' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>',
];
?>
<style>
.cjj-class-flow { position: relative; max-width: 42rem; margin: 2rem auto 0; padding: 0; list-style: none; }
.cjj-class-flow::before {
    content: '';
    position: absolute;
    left: 1.375rem;
    top: 1.5rem;
    bottom: 1.5rem;
    width: 2px;
    background: linear-gradient(to bottom, rgba(167,139,250,0.55), rgba(99,102,241,0.12));
}
.cjj-class-flow__step { position: relative; display: grid; grid-template-columns: 2.75rem 1fr; gap: 1rem 1.25rem; padding-bottom: 1.5rem; }
.cjj-class-flow__step:last-child { padding-bottom: 0; }
.cjj-class-flow__marker {
    position: relative;
    z-index: 1;
    width: 2.75rem;
    height: 2.75rem;
    border-radius: 9999px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    font-weight: 800;
    color: #e9d5ff;
    background: linear-gradient(135deg, #7c3aed, #4f46e5);
    box-shadow: 0 0 0 4px #0c0c0f, 0 8px 24px rgba(124,58,237,0.35);
}
.cjj-class-flow__card {
    background: #121216;
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 1rem;
    padding: 1.25rem 1.5rem;
    box-shadow: 0 20px 40px -16px rgba(0,0,0,0.45);
    transition: border-color 0.2s ease;
}
.cjj-class-flow__card:hover { border-color: rgba(167,139,250,0.25); }
.cjj-class-flow__card-head { display: flex; align-items: flex-start; gap: 0.875rem; }
.cjj-class-flow__icon {
    flex-shrink: 0;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(124,58,237,0.12);
    border: 1px solid rgba(167,139,250,0.2);
    color: #c4b5fd;
}
.cjj-class-flow__icon svg { width: 1.25rem; height: 1.25rem; }
.cjj-class-flow__title { font-size: 1.125rem; font-weight: 700; color: #f1f5f9; line-height: 1.3; margin: 0; }
.cjj-class-flow__text { margin: 0.75rem 0 0; color: #94a3b8; line-height: 1.65; font-size: 0.9375rem; }
@media (min-width: 768px) {
    .cjj-class-flow { max-width: 52rem; margin-top: 2.5rem; }
    .cjj-class-flow::before { left: 1.5rem; }
    .cjj-class-flow__step { grid-template-columns: 3rem 1fr; gap: 1.25rem 1.5rem; padding-bottom: 1.75rem; }
    .cjj-class-flow__marker { width: 3rem; height: 3rem; font-size: 1rem; }
    .cjj-class-flow__card { padding: 1.5rem 1.75rem; }
}
.timeline-line::before {
    display: none;
}
@media (min-width: 768px) {
    .timeline-line::before {
        display: block;
        content: '';
        position: absolute;
        left: 50%;
        margin-left: -1px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: linear-gradient(to bottom, rgba(167,139,250,0.5), rgba(99,102,241,0.15));
    }
}
</style>
<section id="day-in-class" class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
    <div class="container mx-auto px-4 max-w-6xl">
        <div class="text-center max-w-3xl mx-auto mb-4">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100"><?php echo $grapplersTimelineTitle; ?></h2>
            <p class="text-center text-slate-400 mt-4 mb-2"><?php echo $grapplersTimelineIntro; ?></p>
            <p class="text-center text-violet-400 text-sm font-medium bg-violet-500/10 rounded-lg px-4 py-2 inline-block"><?php echo $grapplersTimelineBadge; ?></p>
        </div>

        <?php if ($grapplersTimelineLayout === 'images'): ?>
        <div class="relative timeline-line space-y-12 md:space-y-16 py-4">
            <?php foreach ($grapplersTimelineSteps as $i => $step):
                $reverse = ($i % 2 === 1);
            ?>
            <div class="relative md:grid md:grid-cols-2 md:gap-12 items-center <?php echo $reverse ? 'md:flex-row-reverse' : ''; ?>">
                <div class="relative <?php echo $reverse ? 'md:order-2' : ''; ?>">
                    <h3 class="text-xl font-bold text-slate-100"><span class="text-violet-400 tabular-nums"><?php echo $i + 1; ?>.</span> <?php echo $step['title']; ?></h3>
                    <p class="mt-3 text-slate-400 leading-relaxed"><?php echo $step['text']; ?></p>
                </div>
                <figure class="mt-6 md:mt-0 rounded-2xl overflow-hidden border border-white/10 shadow-xl <?php echo $reverse ? 'md:order-1' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($step['img'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($step['alt'], ENT_QUOTES, 'UTF-8'); ?>"
                         class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                         onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/64748b?text=Timeline+<?php echo $i + 1; ?>';">
                </figure>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <ol class="cjj-class-flow" aria-label="<?php echo htmlspecialchars(strip_tags($grapplersTimelineTitle), ENT_QUOTES, 'UTF-8'); ?>">
            <?php foreach ($grapplersTimelineSteps as $i => $step):
                $iconKey = $step['icon'] ?? 'technique';
                $iconPath = $grapplersTimelineIcons[$iconKey] ?? $grapplersTimelineIcons['technique'];
            ?>
            <li class="cjj-class-flow__step">
                <div class="cjj-class-flow__marker" aria-hidden="true"><?php echo $i + 1; ?></div>
                <article class="cjj-class-flow__card">
                    <div class="cjj-class-flow__card-head">
                        <div class="cjj-class-flow__icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><?php echo $iconPath; ?></svg>
                        </div>
                        <h3 class="cjj-class-flow__title"><?php echo $step['title']; ?></h3>
                    </div>
                    <p class="cjj-class-flow__text"><?php echo $step['text']; ?></p>
                </article>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </div>
</section>
