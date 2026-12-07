<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/workouts.php';
$user = require_role('client');
$now = today();
$selected = date_value($_GET['date'] ?? null) ?? $now;
if ($selected < $now->modify('-5 years') || $selected > $now->modify('+5 years')) {
    $selected = $now;
}
$first = $selected->modify('first day of this month');
$last = $first->modify('last day of this month');
$gridStart = $first->modify('monday this week');
$gridEnd = $last->modify('sunday this week');
$grouped = [];
foreach (workouts_between((int) $user['id_user'],$gridStart,$gridEnd) as $row) {
    $grouped[$row['workout_date']][] = $row;
}
$selectedItems = $grouped[iso($selected)] ?? [];
$phase = cycle_phase($user,$selected);
$pageTitle = 'Календарь';
require __DIR__ . '/includes/layout_top.php';
heading('Календарь','Планируйте занятия и следите за выполнением.',
    '<button class="button primary heading-action" type="button" data-open="workout-dialog">' . icon('plus') . ' Добавить тренировку</button>');
?>
<div class="calendar-layout">
    <section class="card calendar-card">
        <header class="card-heading">
            <div><h2><?= e(MONTHS[(int) $first->format('n')]) ?> <?= e($first->format('Y')) ?></h2></div>
            <div class="month-nav">
                <a class="icon-button subtle" href="?date=<?= e(iso($first->modify('-1 month'))) ?>" aria-label="Предыдущий месяц"><?= icon('left') ?></a>
                <a class="button ghost" href="?date=<?= e(iso($now)) ?>">Сегодня</a>
                <a class="icon-button subtle" href="?date=<?= e(iso($first->modify('+1 month'))) ?>" aria-label="Следующий месяц"><?= icon('right') ?></a>
            </div>
        </header>
        <div class="month-grid">
            <?php foreach (WEEKDAYS as $dayName): ?><span class="month-weekday"><?= e($dayName) ?></span><?php endforeach; ?>
            <?php for ($day = $gridStart; $day <= $gridEnd; $day = $day->modify('+1 day')):
                $dateKey = iso($day);
                $dayRows = $grouped[$dateKey] ?? [];
                $dayPhase = cycle_phase($user,$day);
                $outside = $day->format('m') !== $first->format('m');
            ?>
                <a href="?date=<?= e($dateKey) ?>" class="month-cell <?= $outside ? 'outside ' : '' ?><?= $day == $selected ? 'selected ' : '' ?><?= $day == $now ? 'current ' : '' ?><?= $dayPhase ? e('phase-' . $dayPhase['phase'] . ($dayPhase['low_energy'] ? ' phase-low' : '')) : '' ?>"
                    aria-label="<?= e(day_label($day) . ($dayPhase ? ', ' . PHASES[$dayPhase['phase']] : '') . ', занятий: ' . count($dayRows)) ?>"
                    <?= $day == $selected ? 'aria-current="date"' : '' ?>>
                    <span class="month-number"><?= e($day->format('j')) ?></span>
                    <span class="day-dots"><?php foreach (array_slice($dayRows,0,3) as $entry): ?>
                        <i class="dot <?= $entry['is_adapted'] ? 'peach-dot' : ($entry['status'] === 'completed' ? 'mint-dot' : 'planned-dot') ?>"></i>
                    <?php endforeach; ?></span>
                    <?php if ($dayRows): ?><span class="calendar-cell-title"><?= e($dayRows[0]['title']) ?></span><?php endif; ?>
                </a>
            <?php endfor; ?>
        </div>
        <div class="calendar-legend">
            <span><i class="dot planned-dot"></i> В плане</span><span><i class="dot mint-dot"></i> Выполнено</span><span><i class="dot peach-dot"></i> Адаптировано</span>
        </div>
        <?php if ($user['gender'] === 'female' && $user['cycle_start_date']): ?>
        <div class="calendar-legend phase-legend" aria-label="Фазы цикла">
            <?php foreach (PHASES as $key=>$label): ?><span><i class="phase-key phase-<?= e($key) ?>"></i> <?= e($label) ?></span><?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <aside class="card day-panel">
        <header class="card-heading"><div><div class="section-kicker"><?= e(DAY_NAMES[(int) $selected->format('N')-1]) ?></div><h2><?= e(day_label($selected)) ?></h2></div>
            <button class="icon-button subtle" type="button" data-open="workout-dialog" aria-label="Добавить тренировку"><?= icon('plus') ?></button></header>
        <?php if ($phase): ?>
            <div class="cycle-note <?= $phase['low_energy'] ? 'phase-low' : '' ?>"><span class="icon-box peach"><?= icon('leaf') ?></span>
                <div><strong><?= e(PHASES[$phase['phase']]) ?><?= $phase['phase'] === 'ovulation' ? '' : ' фаза' ?></strong>
                    <small><?= e($phase['day']) ?>-й день цикла · прогноз<?= $phase['low_energy'] ? ' спада энергии' : '' ?></small></div></div>
        <?php endif; ?>
        <?php if (!$selectedItems) { empty_state('calendar','День свободен','Добавьте тренировку на эту дату.'); } ?>
        <?php foreach ($selectedItems as $row): ?>
            <article id="workout-<?= e($row['id_workout']) ?>" class="calendar-workout" data-progress data-workout="<?= e($row['id_workout']) ?>">
                <small class="muted"><?= e(CATEGORIES[$row['category']]) ?> · <?= e(mb_strtolower(INTENSITIES[$row['intensity']])) ?> нагрузка</small>
                <h3><?= e($row['title']) ?></h3>
                <div class="pill-row"><span data-status><?= status_pill($row['status']) ?></span><?php if ($row['is_adapted']): ?><span class="pill peach">Адаптирована</span><?php endif; ?></div>
                <details><summary>Упражнения <span data-count><?= e($row['done']) ?> из <?= e($row['total']) ?></span></summary>
                    <?php workout_list(workout_items($row),$row); ?>
                </details>
                <div class="button-row">
                <?php if (
                    $row['status'] === 'planned'
                    && $selected >= $now
                    && needs_adaptation(
                        $user,
                        $selected,
                        $row['category'],
                        $row['intensity']
                    )
                ): ?>
                    <?php action_form(
                        'adapt_workout',
                        ['id_workout' => $row['id_workout']],
                        'Заменить на пилатес',
                        'secondary',
                        'arrow',
                        'Заменить тренировку на восстановительный пилатес?'
                    ); ?>
                <?php endif; ?>                    
                    <?php action_form('workout_status',['id_workout'=>$row['id_workout'],'status'=>$row['status'] === 'completed' ? 'planned' : 'completed'],
                        $row['status'] === 'completed' ? 'Вернуть в план' : 'Выполнено','secondary','tick'); ?>
                    <?php action_form('delete_workout',['id_workout'=>$row['id_workout']],'Удалить','ghost danger','trash','Удалить тренировку из календаря?'); ?>
                </div>
            </article>
        <?php endforeach; ?>
    </aside>
</div>

<dialog id="workout-dialog" <?= isset($_GET['add']) ? 'data-auto-open' : '' ?> aria-labelledby="workout-dialog-title">
    <div class="dialog-head"><span class="icon-box mint"><?= icon('calendar') ?></span><?= dialog_close() ?></div>
    <h2 id="workout-dialog-title">Новая тренировка</h2>
    <p class="muted">ТАКТ предложит до трёх упражнений по виду и нагрузке.</p>
    <form action="api/add_workout.php" method="post" class="form-stack" data-api data-add-workout>
        <?= csrf_input() ?>
        <label class="field">Название<input name="title" required minlength="2" maxlength="150" placeholder="Например, силовая на всё тело"></label>
        <label class="field">Дата<input name="workout_date" type="date" required
            min="<?= e(iso($now->modify('-1 year'))) ?>" max="<?= e(iso($now->modify('+2 years'))) ?>" value="<?= e(iso($selected)) ?>"></label>
        <div class="form-grid">
            <label class="field">Вид тренировки<select name="category" required><?= options(CATEGORIES) ?></select></label>
            <label class="field">Интенсивность<select name="intensity" required><?= options(INTENSITIES,'medium') ?></select></label>
        </div>
        <div class="dialog-actions"><button type="submit" class="button primary"><?= icon('plus') ?> Добавить в календарь</button></div>
    </form>
</dialog>
<?php recommendation_dialog(); ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
