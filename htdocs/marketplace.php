<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
$user = require_role('client');
$programs = sql("SELECT p.*,u.name AS author,b.id_purchase
    FROM programs p JOIN users u ON u.id_user = p.id_author
    LEFT JOIN purchases b ON b.id_program = p.id_program AND b.id_user = ?
    WHERE p.moderation_status = 'approved' ORDER BY p.id_program", [$user['id_user']])->fetchAll();
$schedule = [];
foreach (sql("SELECT a.id_program,a.day_number,a.sets_reps,e.title,e.equipment
    FROM program_exercises a JOIN exercises e ON e.id_exercise = a.id_exercise
    JOIN programs p ON p.id_program = a.id_program WHERE p.moderation_status = 'approved'
    ORDER BY a.day_number,a.id_record") as $item) {
    $schedule[$item['id_program']][$item['day_number']][] = $item;
}
$pageTitle = 'Программы';
require __DIR__ . '/includes/layout_top.php';
heading('Программы тренеров','Выберите курс под свою цель и добавьте его в расписание.');
?>
<section data-filter-root>
    <div class="card filter-panel">
        <div class="filter-pills" role="group" aria-label="Категория программ">
            <?php foreach (['all'=>'Все'] + CATEGORIES as $key=>$label): ?><button type="button" class="filter-pill" data-filter-category="<?= e($key) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"><?= e($label) ?></button><?php endforeach; ?>
        </div>
        <div class="filter-fields">
            <label class="field search-field">Поиск<span class="search-wrapper"><?= icon('search') ?><input type="search" data-filter="search" maxlength="100" placeholder="Название или тренер"></span></label>
            <label class="field">Интенсивность<select data-filter="intensity"><option value="">Любая нагрузка</option><?= options(INTENSITIES) ?></select></label>
            <label class="field">Доступ<select data-filter="access"><option value="">Все программы</option><option value="purchased">Купленные</option><option value="available">Доступные к покупке</option></select></label>
        </div>
    </div>
    <div class="result-line" aria-live="polite">Программ <strong data-filter-count><?= e(count($programs)) ?></strong></div>
    <div class="catalog">
        <?php foreach ($programs as $program):
            $id = (int) $program['id_program'];
            $days = (int) $program['duration_days'];
            $length = $days . ' ' . plural($days,['день','дня','дней']);
            $color = preg_match('/^#[a-f0-9]{6}$/iD',$program['cover_color']) ? $program['cover_color'] : '#E4F5F2';
        ?>
            <article class="card catalog-card" data-result data-category="<?= e($program['category']) ?>"
                data-search="<?= e($program['title'] . ' ' . $program['author']) ?>" data-intensity="<?= e($program['intensity']) ?>" data-access="<?= $program['id_purchase'] ? 'purchased' : 'available' ?>">
                <div class="catalog-art program-art" style="--cover:<?= e($color) ?>"><?= artwork($program['category']) ?>
                    <span class="pill hero-pill"><?= e(CATEGORIES[$program['category']]) ?></span>
                    <?php if ($program['id_purchase']): ?><span class="pill mint purchased-tag"><?= icon('tick') ?> Куплена</span><?php endif; ?></div>
                <div class="catalog-copy">
                    <div class="section-kicker"><?= e($program['author']) ?></div>
                    <h2><?= e($program['title']) ?></h2><p><?= e($program['description']) ?></p>
                    <div class="pill-row"><span class="pill neutral"><?= icon('clock') ?> <?= e($length) ?></span><span class="pill mint"><?= e(INTENSITIES[$program['intensity']]) ?> нагрузка</span></div>
                    <div class="catalog-footer"><strong><?= e((float) $program['price'] > 0 ? money($program['price']) : 'Бесплатно') ?></strong>
                        <button class="button secondary" type="button" data-open="program-<?= e($id) ?>">О программе <?= icon('arrow') ?></button></div>
                </div>
            </article>
            <dialog id="program-<?= e($id) ?>" aria-labelledby="program-title-<?= e($id) ?>">
                <div class="dialog-head"><span class="icon-box mint"><?= icon('shop') ?></span><?= dialog_close() ?></div>
                <h2 id="program-title-<?= e($id) ?>"><?= e($program['title']) ?></h2>
                <p class="muted"><?= e($program['author']) ?> · <?= e($length) ?> · <?= e(INTENSITIES[$program['intensity']]) ?> интенсивность</p>
                <p><?= e($program['description']) ?></p>
                <div class="program-days">
                <?php foreach ($schedule[$id] ?? [] as $day=>$items): ?>
                    <div><h3>День <?= e($day) ?></h3><ul><?php foreach ($items as $item): ?>
                        <li><strong><?= e($item['title']) ?></strong><small><?= e($item['sets_reps']) ?> · <?= e($item['equipment']) ?></small></li>
                    <?php endforeach; ?></ul></div>
                <?php endforeach; ?>
                </div>
                <?php if ($program['id_purchase']): ?><a href="calendar.php" class="button secondary">Открыть календарь <?= icon('arrow') ?></a>
                <?php else: ?>
                    <form method="post" action="api/buy_program.php" data-api data-go-calendar class="form-stack purchase-form">
                        <?= csrf_input() ?><input type="hidden" name="id_program" value="<?= e($id) ?>">
                        <label class="field">Дата начала программы<input type="date" name="start_date" value="<?= e(iso(today())) ?>" required min="<?= e(iso(today())) ?>" max="<?= e(iso(today()->modify('+2 years'))) ?>"></label>
                        <p class="muted">Демонстрационная покупка на <?= e(money($program['price'])) ?>. Оплата в банке не требуется.</p>
                        <button type="submit" class="button primary"><?= icon('shop') ?> Купить и добавить в календарь</button>
                    </form>
                <?php endif; ?>
            </dialog>
        <?php endforeach; ?>
    </div>
    <div class="card" data-filter-empty hidden><?php empty_state('search','Программы не найдены','Попробуйте изменить фильтры.'); ?></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
