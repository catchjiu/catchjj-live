<?php

declare(strict_types=1);



/**

 * Homepage weekly schedule ("ON THE MAT" design).

 * Expects: $link (mysqli), optional $scheduleLang ('en'|'zh')

 */

require_once __DIR__ . '/class_type_helpers.php';

if (file_exists(__DIR__ . '/grapplers_schedule.php')) {

    require_once __DIR__ . '/grapplers_schedule.php';

}



$scheduleLang = $scheduleLang ?? 'en';

$isZh = ($scheduleLang === 'zh');



$scheduleRows = (isset($link) && $link instanceof mysqli)

    ? homepage_fetch_schedule_classes($link)

    : [];

$scheduleByDay = homepage_schedule_by_day($scheduleRows);

$disciplineDefs = homepage_schedule_discipline_definitions();

$ageCategoryDefs = homepage_schedule_age_category_definitions();

$daysShort = $isZh

    ? ['Monday' => '週一', 'Tuesday' => '週二', 'Wednesday' => '週三', 'Thursday' => '週四', 'Friday' => '週五', 'Saturday' => '週六', 'Sunday' => '週日']

    : ['Monday' => 'Mon', 'Tuesday' => 'Tue', 'Wednesday' => 'Wed', 'Thursday' => 'Thu', 'Friday' => 'Fri', 'Saturday' => 'Sat', 'Sunday' => 'Sun'];

?>

<style>

#weekly-schedule .cjj-sched-days {

    display: grid;

    grid-template-columns: repeat(auto-fill, minmax(17.5rem, 1fr));

    gap: 1rem;

}

#weekly-schedule .cjj-sched-day-card {

    background: #0c0c10;

    border: 1px solid rgba(255, 255, 255, 0.08);

    border-radius: 1rem;

    overflow: hidden;

    display: flex;

    flex-direction: column;

    box-shadow: 0 10px 30px -12px rgba(0, 0, 0, 0.45);

}

#weekly-schedule .cjj-sched-day-head {

    padding: 0.875rem 1rem;

    border-bottom: 1px solid rgba(255, 255, 255, 0.06);

    background: rgba(255, 255, 255, 0.02);

}

#weekly-schedule .cjj-sched-day-body {

    padding: 0.75rem 1rem 1rem;

    flex: 1;

}

#weekly-schedule .cjj-sched-group-label {

    font-size: 0.625rem;

    font-weight: 700;

    letter-spacing: 0.08em;

    color: #64748b;

    margin: 0 0 0.5rem;

}

#weekly-schedule .cjj-sched-group + .cjj-sched-group {

    margin-top: 1rem;

}

#weekly-schedule .cjj-sched-class {

    display: grid;

    grid-template-columns: 4.25rem auto minmax(0, 1fr);

    column-gap: 0.5rem;

    row-gap: 0.35rem;

    align-items: start;

    padding: 0.65rem 0;

    border-bottom: 1px solid rgba(255, 255, 255, 0.05);

}

#weekly-schedule .cjj-sched-class:last-child {

    border-bottom: none;

    padding-bottom: 0;

}

#weekly-schedule .cjj-sched-class:first-child {

    padding-top: 0;

}

#weekly-schedule .cjj-sched-time {

    grid-column: 1;

    grid-row: 1;

    font-size: 0.75rem;

    font-weight: 600;

    color: #f1f5f9;

    font-variant-numeric: tabular-nums;

    line-height: 1.35;

    white-space: nowrap;

}

#weekly-schedule .cjj-sched-tags {

    grid-column: 2;

    grid-row: 1;

    display: flex;

    flex-direction: column;

    gap: 0.25rem;

    align-items: stretch;

}

#weekly-schedule .cjj-sched-badge {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-height: 1.25rem;

    min-width: 2.65rem;

    padding: 0.125rem 0.3rem;

    border-radius: 0.25rem;

    font-size: 0.5625rem;

    font-weight: 800;

    letter-spacing: 0.02em;

    line-height: 1;

    white-space: nowrap;

}

#weekly-schedule .cjj-sched-info {

    grid-column: 3;

    grid-row: 1;

    min-width: 0;

}

#weekly-schedule .cjj-sched-name {

    margin: 0;

    font-size: 0.8125rem;

    font-weight: 600;

    color: #f1f5f9;

    line-height: 1.35;

    word-break: break-word;

}

#weekly-schedule .cjj-sched-age {

    margin: 0.15rem 0 0;

    font-size: 0.6875rem;

    color: #64748b;

    line-height: 1.3;

}

/* Inactive class kept visible with Show = ON: dimmed and not bookable. */

#weekly-schedule .cjj-sched-class--off {

    opacity: 0.45;

    filter: grayscale(0.85);

}

#weekly-schedule .cjj-sched-class--off .cjj-sched-name {

    color: #94a3b8;

}

#weekly-schedule .cjj-sched-off-label {

    display: inline-block;

    margin-top: 0.25rem;

    padding: 0.1rem 0.35rem;

    border-radius: 0.25rem;

    font-size: 0.5625rem;

    font-weight: 800;

    letter-spacing: 0.04em;

    text-transform: uppercase;

    color: #cbd5e1;

    background: rgba(148, 163, 184, 0.16);

    border: 1px solid rgba(148, 163, 184, 0.4);

}

#weekly-schedule .cjj-sched-action {

    grid-column: 1 / -1;

    grid-row: 2;

    display: flex;

    justify-content: flex-end;

    padding-top: 0.15rem;

}

#weekly-schedule .cjj-sched-btn {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 0.3rem 0.65rem;

    border-radius: 0.375rem;

    border-width: 1px;

    border-style: solid;

    font-size: 0.5625rem;

    font-weight: 800;

    letter-spacing: 0.06em;

    text-transform: uppercase;

    white-space: nowrap;

    line-height: 1;

}

@media (max-width: 639px) {

    #weekly-schedule .cjj-sched-days {

        grid-template-columns: 1fr;

    }

    #weekly-schedule .cjj-sched-class {

        grid-template-columns: 3.75rem auto minmax(0, 1fr);

        column-gap: 0.4rem;

    }

    #weekly-schedule .cjj-sched-btn {

        min-height: 2.25rem;

        padding: 0.45rem 0.75rem;

        font-size: 0.625rem;

    }

    #weekly-schedule h2 {

        font-size: 2rem;

        line-height: 1.15;

    }

}

</style>

<section class="cjj-panel p-6 md:p-8 rounded-2xl transition mt-8" id="weekly-schedule">

    <div class="text-center mb-8">

        <p class="text-violet-400 text-xs font-bold tracking-[0.25em] uppercase mb-2"><?php echo $isZh ? '課表' : 'Schedule'; ?></p>

        <h2 class="text-4xl md:text-5xl font-black text-slate-100 tracking-tight"><?php echo $isZh ? '每週課程' : 'ON THE MAT'; ?></h2>

    </div>



    <div class="flex flex-col items-center gap-3 mb-6 text-xs text-slate-400">

        <div class="flex flex-wrap justify-center gap-x-5 gap-y-2">

            <span class="text-slate-500 font-semibold uppercase tracking-wider"><?php echo $isZh ? '項目' : 'Class type'; ?></span>

            <?php foreach ($disciplineDefs as $def): ?>

            <span class="inline-flex items-center gap-1.5">

                <span class="w-2.5 h-2.5 rounded shrink-0" style="background-color:<?php echo htmlspecialchars($def['color'], ENT_QUOTES, 'UTF-8'); ?>"></span>

                <?php echo htmlspecialchars($isZh ? ($def['label_zh'] ?? $def['label']) : ($def['label_en'] ?? $def['label']), ENT_QUOTES, 'UTF-8'); ?>

            </span>

            <?php endforeach; ?>

        </div>

        <div class="flex flex-wrap justify-center gap-x-5 gap-y-2">

            <span class="text-slate-500 font-semibold uppercase tracking-wider"><?php echo $isZh ? '年齡' : 'Age'; ?></span>

            <?php foreach ($ageCategoryDefs as $def): ?>

            <span class="inline-flex items-center gap-1.5">

                <span class="w-2.5 h-2.5 rounded shrink-0" style="background-color:<?php echo htmlspecialchars($def['color'], ENT_QUOTES, 'UTF-8'); ?>"></span>

                <?php echo htmlspecialchars($isZh ? $def['label_zh'] : $def['label'], ENT_QUOTES, 'UTF-8'); ?>

            </span>

            <?php endforeach; ?>

        </div>

    </div>



    <div class="rounded-xl border border-violet-500/25 bg-violet-500/[0.06] px-4 py-3 mb-8 text-center text-sm text-slate-300 leading-relaxed">

        <?php if ($isZh): ?>

            兒童體驗僅開放週三、週五或週六（柔道課程不提供體驗）。請預約這些時段的課程體驗。

        <?php else: ?>

            Kids trials are only available Wednesday, Friday or Saturday. Judo classes are not available for trial.

        <?php endif; ?>

    </div>



    <?php if ($scheduleRows === []): ?>

    <p class="text-center text-slate-500 py-12"><?php echo $isZh ? '課表載入中…' : 'Schedule coming soon.'; ?></p>

    <?php else: ?>

    <div class="cjj-sched-days">

        <?php foreach ($scheduleByDay as $day => $dayClasses): ?>

        <article class="cjj-sched-day-card">

            <header class="cjj-sched-day-head">

                <h3 class="text-lg font-bold text-slate-100 leading-none"><?php echo htmlspecialchars($daysShort[$day] ?? $day, ENT_QUOTES, 'UTF-8'); ?></h3>

                <?php if (!$isZh): ?>

                <p class="text-[10px] uppercase tracking-wider text-slate-500 mt-1"><?php echo htmlspecialchars($day, ENT_QUOTES, 'UTF-8'); ?></p>

                <?php endif; ?>

            </header>

            <div class="cjj-sched-day-body text-sm">

                <?php if ($dayClasses === []): ?>

                <p class="text-slate-600 text-xs text-center py-6"><?php echo $isZh ? '無課程' : 'No classes'; ?></p>

                <?php else: ?>

                <?php

                $groups = ['adults' => [], 'kids' => [], 'mixed' => []];

                foreach ($dayClasses as $c) {

                    $aud = homepage_schedule_audience_for_row($c);

                    $groups[$aud][] = $c;

                }

                $groupLabels = [

                    'adults' => $isZh ? '成人' : 'ADULTS',

                    'kids'   => $isZh ? '兒童與青少年' : 'KIDS & TEENS',

                    'mixed'  => $isZh ? '混合年齡' : 'MIXED AGES',

                ];

                foreach (['adults', 'kids', 'mixed'] as $audKey):

                    if ($groups[$audKey] === []) {

                        continue;

                    }

                ?>

                <div class="cjj-sched-group">

                    <p class="cjj-sched-group-label"><?php echo $groupLabels[$audKey]; ?></p>

                    <?php foreach ($groups[$audKey] as $c):

                        $disciplineMeta = homepage_schedule_discipline_meta($c);

                        $ageMeta = homepage_schedule_age_category_meta($c, $scheduleLang);

                        $btn = homepage_schedule_trial_button($c, $scheduleLang, $day);

                        $ageNote = homepage_schedule_age_note($c, $scheduleLang);

                        $displayName = $isZh && !empty($c['name_zh']) ? (string) $c['name_zh'] : (string) $c['name'];

                        $isOff = class_row_is_shown_inactive($c);

                        if ($isOff) {

                            $btn = ['show' => false];

                        }

                    ?>

                    <div class="cjj-sched-class<?php echo $isOff ? ' cjj-sched-class--off' : ''; ?>"<?php echo $isOff ? ' aria-disabled="true"' : ''; ?>>

                        <span class="cjj-sched-time"><?php echo htmlspecialchars((string) ($isZh ? ($c['start_disp_24'] ?? $c['start_disp']) : $c['start_disp']), ENT_QUOTES, 'UTF-8'); ?></span>

                        <div class="cjj-sched-tags">

                            <span class="cjj-sched-badge cjj-sched-badge--type"

                                  style="color:<?php echo htmlspecialchars($disciplineMeta['color'], ENT_QUOTES, 'UTF-8'); ?>;background:<?php echo htmlspecialchars($disciplineMeta['bg'], ENT_QUOTES, 'UTF-8'); ?>;border:1px solid <?php echo htmlspecialchars($disciplineMeta['border'], ENT_QUOTES, 'UTF-8'); ?>">

                                <?php echo htmlspecialchars($disciplineMeta['badge'], ENT_QUOTES, 'UTF-8'); ?>

                            </span>

                            <span class="cjj-sched-badge cjj-sched-badge--age"

                                  style="color:<?php echo htmlspecialchars($ageMeta['color'], ENT_QUOTES, 'UTF-8'); ?>;background:<?php echo htmlspecialchars($ageMeta['bg'], ENT_QUOTES, 'UTF-8'); ?>;border:1px solid <?php echo htmlspecialchars($ageMeta['border'], ENT_QUOTES, 'UTF-8'); ?>">

                                <?php echo htmlspecialchars($ageMeta['badge'], ENT_QUOTES, 'UTF-8'); ?>

                            </span>

                            <?php if (!empty($c['is_comp'])): ?>
                            <span class="cjj-sched-badge" style="color:#b45309;background:rgba(245,158,11,0.16);border:1px solid rgba(245,158,11,0.45);"><?php echo $isZh ? '比賽隊' : 'COMP'; ?></span>
                            <?php endif; ?>

                        </div>

                        <div class="cjj-sched-info">

                            <p class="cjj-sched-name"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></p>

                            <?php if ($ageNote !== ''): ?>

                            <p class="cjj-sched-age"><?php echo htmlspecialchars($ageNote, ENT_QUOTES, 'UTF-8'); ?></p>

                            <?php endif; ?>

                            <?php if ($isOff): ?>

                            <span class="cjj-sched-off-label"><?php echo htmlspecialchars(class_shown_inactive_label($scheduleLang), ENT_QUOTES, 'UTF-8'); ?></span>

                            <?php endif; ?>

                        </div>

                        <?php if (!empty($btn['show'])): ?>

                        <div class="cjj-sched-action">

                            <button type="button"

                                    class="cjj-sched-btn js-open-trial-modal transition <?php echo htmlspecialchars($btn['class'], ENT_QUOTES, 'UTF-8'); ?>">

                                <?php echo htmlspecialchars($btn['label'], ENT_QUOTES, 'UTF-8'); ?>

                            </button>

                        </div>

                        <?php endif; ?>

                    </div>

                    <?php endforeach; ?>

                </div>

                <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </article>

        <?php endforeach; ?>

    </div>

    <?php endif; ?>

</section>

