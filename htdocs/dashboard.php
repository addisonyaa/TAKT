<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/workouts.php';
$user = require_role('client');
$now = today();
$monday = $now->modify('monday this week');
$sunday = $monday->modify('+6 days');
$week = workouts_between((int) $user['id_user'],$monday,$sunday);
$grouped = [];
foreach ($week as $workout) {
    $grouped[$workout['workout_date']][] = $workout;
}
$todayWorkouts = $grouped[iso($now)] ?? [];
$planned = array_values(array_filter($todayWorkouts, static fn(array $item): bool => $item['status'] === 'planned'));
$focus = $planned[0] ?? $todayWorkouts[0] ?? null;
$requested = filter_input(INPUT_GET,'workout',FILTER_VALIDATE_INT);
$recommended = null;
foreach ($todayWorkouts as $item) {
    if ((int) $item['id_workout'] === $requested) {
        $focus = $item;
    }
    if ($item['status'] === 'planned' && !$recommended && needs_adaptation($user,$now,$item['category'],$item['intensity'])) {
        $recommended = $item;
    }
}
$items = $focus ? workout_items($focus) : [];
$done = $focus ? (int) $focus['done'] : 0;
$total = count($items);
$percent = $total ? (int) round($done * 100 / $total) : 0;
$phase = cycle_phase($user,$now);
$stats = metabolism($user);
$completedWeek = [];
for ($i = 0; $i < 7; $i++) {
    $date = iso($monday->modify("+$i days"));
    $completedWeek[] = count(array_filter($grouped[$date] ?? [], static fn(array $w): bool => $w['status'] === 'completed'));
}
$weeklyCount = array_sum($completedWeek);
$pageTitle = 'Мой ритм';
$chartEnabled = true;
require __DIR__ . '/includes/layout_top.php';
heading('Мой ритм','Ваши тренировки, восстановление и прогресс на одной странице.',
    '<a class="button secondary heading-action" href="calendar.php?add=1">' . icon('plus') . ' Запланировать</a>');
?>
<div class="bento">
    <section class="card dashboard-hero <?= $recommended ? 'hero-peach' : 'hero-mint' ?>">
        <?= artwork($recommended ? 'peach' : 'pilates','hero-art') ?>
        <div class="hero-copy">
            <span class="pill hero-pill"><?= icon($recommended ? 'spark' : 'leaf') ?> <?= $recommended ? 'Адаптивная рекомендация' : 'Ваш тренировочный план' ?></span>
            <h2><?= $recommended ? 'Сегодня — мягче' : 'В комфортном ритме' ?></h2>
            <p><?= $recommended ? 'По прогнозу цикла сегодня возможен спад энергии. Вместо интенсивной силовой можно выбрать восстановительный пилатес.'
                : 'Подберите занятие под своё самочувствие и выделите для него время в календаре.' ?></p>
            <?php if ($recommended): ?>
                <?php action_form('adapt_workout',['id_workout'=>$recommended['id_workout']],'Заменить на пилатес','hero-button','arrow'); ?>
            <?php else: ?><a class="button primary" href="calendar.php">Открыть календарь <?= icon('arrow') ?></a><?php endif; ?>
        </div>
    </section>

    <section class="card today-card" <?= $focus ? 'data-progress data-workout="' . e($focus['id_workout']) . '"' : '' ?>>
        <header class="card-heading"><div><div class="section-kicker"><?= icon('sun') ?> Сегодня, <?= e(day_label($now)) ?></div><h2>Тренировка на сегодня</h2></div>
            <a class="icon-button subtle" href="calendar.php?date=<?= e(iso($now)) ?>" aria-label="Открыть день в календаре"><?= icon('up') ?></a></header>
        <?php if ($focus): ?>
            <div class="workout-overview">
                <div class="ring" style="--progress:<?= e($percent) ?>%" aria-label="Прогресс выполнения">
                    <div><strong data-percent><?= e($percent) ?>%</strong><small data-count><?= e($done) ?> из <?= e($total) ?></small></div>
                </div>
                <div class="workout-summary">
                    <span class="pill <?= $focus['is_adapted'] ? 'peach' : 'mint' ?>"><?= e(CATEGORIES[$focus['category']]) ?></span>
                    <h3><?= e($focus['title']) ?></h3>
                    <small class="muted"><?= e(INTENSITIES[$focus['intensity']]) ?> интенсивность</small>
                </div>
            </div>
            <?php workout_list($items,$focus); ?>
            <div class="today-foot">
                <?php action_form('workout_status',['id_workout'=>$focus['id_workout'],
                    'status'=>$focus['status'] === 'completed' ? 'planned' : 'completed'],
                    $focus['status'] === 'completed' ? 'Вернуть в план' : 'Отметить выполненной','secondary','tick'); ?>
                <?php if (count($todayWorkouts) > 1): ?><details class="other-workouts"><summary>Другие занятия</summary>
                    <?php foreach ($todayWorkouts as $item): ?>
                        <a href="dashboard.php?workout=<?= e($item['id_workout']) ?>"><?= e($item['title']) ?></a>
                    <?php endforeach; ?></details><?php endif; ?>
            </div>
        <?php else: ?>
            <?php empty_state('calendar','День свободен','Добавьте занятие или выберите программу тренера.'); ?>
            <a class="button secondary" href="calendar.php?add=1"><?= icon('plus') ?> Добавить тренировку</a>
        <?php endif; ?>
    </section>

    <section class="card week-card">
        <header class="card-heading"><div><h2>Эта неделя</h2><p class="muted"><?= e(day_label($monday)) ?> — <?= e(day_label($sunday)) ?></p></div>
            <a class="text-link" href="calendar.php">Календарь <?= icon('arrow') ?></a></header>
        <div class="week-strip">
            <?php for ($i=0; $i<7; $i++):
                $date = $monday->modify("+$i days");
                $rows = $grouped[iso($date)] ?? [];
                $soft = cycle_phase($user,$date)['low_energy'] ?? false;
                foreach ($rows as $row) {
                    $soft = $soft || (bool) $row['is_adapted'];
                }
                ?>
                <a class="week-day <?= $date == $now ? 'is-today' : '' ?>" href="calendar.php?date=<?= e(iso($date)) ?>"
                    aria-label="<?= e(day_label($date) . ', занятий: ' . count($rows) . ($soft ? ', мягкий день' : '')) ?>" <?= $date == $now ? 'aria-current="date"' : '' ?>>
                    <span><?= e(WEEKDAYS[$i]) ?></span><strong><?= e($date->format('j')) ?></strong>
                    <span class="day-dots"><i class="dot <?= $rows ? 'mint-dot' : 'empty-dot' ?>"></i><?php if ($soft): ?><i class="dot peach-dot"></i><?php endif; ?></span>
                </a>
            <?php endfor; ?>
        </div>
    </section>

    <section class="card chart-card" data-chart-card data-day-index="<?= e((int) $now->format('N') - 1) ?>">
        <header class="card-heading"><div><h2>Регулярность</h2><p class="muted">Выполненные тренировки за неделю</p></div><span class="icon-box mint"><?= icon('chart') ?></span></header>
        <div class="weekly-total"><strong data-week-count><?= e($weeklyCount) ?></strong><span data-week-label><?= e(plural($weeklyCount,['тренировка','тренировки','тренировок'])) ?></span></div>
        <div class="chart-area">
            <canvas id="weekly-chart" data-values="<?= e(json_encode($completedWeek)) ?>" role="img"
                aria-label="<?= e(implode(', ',array_map(static fn($day,$value) => $day . ': ' . $value,WEEKDAYS,$completedWeek))) ?>" hidden></canvas>
            <div class="chart-fallback" aria-label="Выполненные тренировки по дням">
                <?php foreach ($completedWeek as $i => $count): ?><div><span class="fallback-track"><i style="--bar:<?= e(round($count/max(1,max($completedWeek))*100)) ?>%"></i></span><span><?= e(WEEKDAYS[$i]) ?></span><small><?= e($count) ?></small></div><?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card body-card">
        <header class="card-heading"><div><h2>Мои показатели</h2><p class="muted"><?= e(GOALS[$user['goal']]) ?></p></div><a class="icon-button subtle" href="profile.php" aria-label="Редактировать профиль"><?= icon('up') ?></a></header>
        <div class="metric-grid">
            <div><small>Текущий вес</small><strong><?= e(number_ru($user['weight'],1)) ?> <span>кг</span></strong></div>
            <div><small>Целевой вес</small><strong><?= e(number_ru($user['target_weight'],1)) ?> <span>кг</span></strong></div>
            <div><small>Базовый обмен (BMR)</small><strong><?= e(number_ru($stats['bmr'])) ?> <span>ккал</span></strong></div>
            <div><small>На день с учётом цели</small><strong><?= e(number_ru($stats['calories'])) ?> <span>ккал</span></strong></div>
        </div>
        <?php if ($phase): ?><div class="cycle-note"><span class="icon-box peach"><?= icon('leaf') ?></span><div><strong><?= e(PHASES[$phase['phase']]) ?> <?= $phase['phase'] === 'ovulation' ? '' : 'фаза' ?></strong><small><?= e($phase['day']) ?>-й день цикла · прогноз</small></div></div><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
