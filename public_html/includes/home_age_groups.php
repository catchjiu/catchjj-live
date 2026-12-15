<?php
/**
 * Homepage — Our Age Groups (3 program cards)
 *
 * Expects: $homeAgeLang = 'en' | 'zh'
 */
$homeAgeLang = $homeAgeLang ?? 'en';
$isZh = $homeAgeLang === 'zh';

$groups = $isZh
    ? [
        [
            'accent' => 'blue',
            'badge' => '5–8 歲',
            'title' => '幼兒柔術',
            'body' => '最小的學員組著重基礎動作、協調與趣味！透過遊戲與結構化活動，孩子在安全、支持的環境中學習柔術基礎。',
            'href' => 'youth-grapplers-zh.php',
            'cta' => '了解更多',
        ],
        [
            'accent' => 'violet',
            'badge' => '9–15 歲',
            'title' => '青少年柔術',
            'body' => '在基礎之上深化 BJJ、柔道與摔角技術，強調技術、對練與運動家精神，為下一階段做好準備。',
            'href' => 'junior-grapplers-zh.php',
            'cta' => '了解更多',
        ],
        [
            'accent' => 'emerald',
            'badge' => '16+',
            'title' => '成人',
            'body' => '我們擁有國內頂尖的競賽隊之一，在國內外賽事表現出色。同時對初學者非常友善歡迎。若你有興趣，我們的教學系統能讓你很快做好比賽準備。',
            'href' => 'adult-grapplers-zh.php',
            'cta' => '了解更多',
        ],
    ]
    : [
        [
            'accent' => 'blue',
            'badge' => '5–8 yrs',
            'title' => 'Youth Grapplers',
            'body' => 'Our youngest group focuses on fundamental movements, coordination, and fun! Through games and structured play, children learn the basics of Jiu Jitsu in a safe and supportive environment.',
            'href' => 'youth-grapplers.php',
            'cta' => 'Learn more',
        ],
        [
            'accent' => 'violet',
            'badge' => '9–15 yrs',
            'title' => 'Junior Grapplers',
            'body' => 'This class builds on the fundamentals with more advanced techniques in BJJ, Judo, and Wrestling. We focus on technique, sparring, and sportsmanship to prepare them for the next level.',
            'href' => 'junior-grapplers.php',
            'cta' => 'Learn more',
        ],
        [
            'accent' => 'emerald',
            'badge' => '16+',
            'title' => 'Adult 16+',
            'body' => 'We have one of the top competition teams in the country and always do well in national and international competitions. However, we pride ourselves on being very welcoming and friendly to beginners. Using our system of coaching we will have you ready to compete in no time (if that is something you are interested in).',
            'href' => 'adult-grapplers.php',
            'cta' => 'Learn more',
        ],
    ];

$sectionTitle = $isZh ? '我們的年齡分組' : 'Our Age Groups';

$accentStyles = [
    'blue' => [
        'border' => 'border-l-blue-500',
        'badge' => 'text-blue-300 bg-blue-500/15 border-blue-500/30',
        'title' => 'text-blue-300',
        'glow' => 'hover:shadow-blue-500/10',
        'cta' => 'text-blue-400 hover:text-blue-300',
    ],
    'violet' => [
        'border' => 'border-l-violet-500',
        'badge' => 'text-violet-300 bg-violet-500/15 border-violet-500/30',
        'title' => 'text-violet-300',
        'glow' => 'hover:shadow-violet-500/10',
        'cta' => 'text-violet-400 hover:text-violet-300',
    ],
    'emerald' => [
        'border' => 'border-l-emerald-500',
        'badge' => 'text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
        'title' => 'text-emerald-300',
        'glow' => 'hover:shadow-emerald-500/10',
        'cta' => 'text-emerald-400 hover:text-emerald-300',
    ],
];
?>
<section class="cjj-panel age-groups-section p-8 md:p-10 rounded-2xl transition" id="age-groups">
    <div class="age-groups-header mb-8 md:mb-10">
        <h2 class="age-groups-title text-3xl md:text-4xl font-bold text-slate-100"><?php echo htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 md:gap-6">
        <?php foreach ($groups as $group):
            $a = $accentStyles[$group['accent']] ?? $accentStyles['violet'];
        ?>
        <article class="age-group-card group relative flex flex-col rounded-2xl border border-white/[0.08] bg-[#0c0c10]/80 backdrop-blur-sm border-l-[4px] <?php echo $a['border']; ?> p-6 md:p-7 shadow-lg shadow-black/30 transition-all duration-300 hover:-translate-y-1 hover:border-white/15 <?php echo $a['glow']; ?>">
            <span class="inline-flex self-start items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide <?php echo $a['badge']; ?>">
                <?php echo htmlspecialchars($group['badge'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
            <h3 class="mt-4 text-xl md:text-2xl font-bold leading-tight <?php echo $a['title']; ?>">
                <?php echo htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8'); ?>
            </h3>
            <p class="mt-3 text-sm md:text-[15px] text-slate-300 leading-relaxed flex-grow">
                <?php echo htmlspecialchars($group['body'], ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <a href="<?php echo htmlspecialchars($group['href'], ENT_QUOTES, 'UTF-8'); ?>"
               class="mt-5 inline-flex items-center gap-1 text-sm font-semibold transition <?php echo $a['cta']; ?>">
                <?php echo htmlspecialchars($group['cta'], ENT_QUOTES, 'UTF-8'); ?>
                <span class="transition-transform group-hover:translate-x-0.5" aria-hidden="true">→</span>
            </a>
        </article>
        <?php endforeach; ?>
    </div>
</section>
