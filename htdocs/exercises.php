<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/videos.php';
$user = require_role('client');
$library = sql('SELECT * FROM exercises ORDER BY id_exercise')->fetchAll();
$videos = [];
foreach (sql("SELECT v.* FROM exercise_videos v LEFT JOIN users u ON u.id_user = v.id_uploader
    WHERE v.id_uploader IS NULL OR (u.is_blocked = 0 AND u.role = 'trainer')
    ORDER BY (v.id_uploader IS NULL) DESC, v.created_at DESC, v.id_video DESC") as $video) {
    $videos[$video['id_exercise']][] = $video;
}
$muscles = array_unique(array_column($library,'muscle_group'));
$equipment = array_unique(array_column($library,'equipment'));
sort($muscles,SORT_STRING);
sort($equipment,SORT_STRING);
$pageTitle = 'Упражнения';
require __DIR__ . '/includes/layout_top.php';
heading('Упражнения','Найдите упражнение и добавьте его в свой календарь.');
?>
<section data-filter-root>
    <div class="card filter-panel">
        <div class="filter-pills" role="group" aria-label="Категория упражнений">
            <?php foreach (['all'=>'Все'] + CATEGORIES as $key=>$name): ?><button type="button" class="filter-pill" data-filter-category="<?= e($key) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"><?= e($name) ?></button><?php endforeach; ?>
        </div>
        <div class="filter-fields">
            <label class="field search-field"><span>Поиск</span><span class="search-wrapper"><?= icon('search') ?><input type="search" id="exercise-search" data-filter="search" maxlength="100" placeholder="Название упражнения" value="<?= e(mb_substr(clean_field($_GET,'q'),0,100)) ?>"></span></label>
            <label class="field">Мышцы<select data-filter="muscle"><option value="">Все группы</option><?php foreach ($muscles as $item): ?><option><?= e($item) ?></option><?php endforeach; ?></select></label>
            <label class="field">Инвентарь<select data-filter="equipment"><option value="">Любой инвентарь</option><?php foreach ($equipment as $item): ?><option><?= e($item) ?></option><?php endforeach; ?></select></label>
        </div>
    </div>
    <div class="result-line" aria-live="polite">Упражнений <strong data-filter-count><?= e(count($library)) ?></strong></div>
    <div class="catalog">
        <?php foreach ($library as $item): ?>
            <article class="card catalog-card" data-result data-category="<?= e($item['category']) ?>"
                data-search="<?= e($item['title'] . ' ' . $item['description']) ?>" data-muscle="<?= e($item['muscle_group']) ?>" data-equipment="<?= e($item['equipment']) ?>">
                <div class="catalog-art art-<?= e($item['category']) ?>"><?= artwork($item['category']) ?><span class="pill hero-pill"><?= e(CATEGORIES[$item['category']]) ?></span></div>
                <div class="catalog-copy">
                    <div class="section-kicker"><?= e($item['muscle_group']) ?> · <?= e($item['equipment']) ?></div>
                    <h2><?= e($item['title']) ?></h2><p><?= e($item['description']) ?></p>
                    <div class="pill-row"><span class="pill neutral"><?= e($item['sets_reps']) ?></span><span class="pill mint"><?= e(INTENSITIES[$item['intensity']]) ?> нагрузка</span></div>
                    <?php if (!empty($videos[$item['id_exercise']])): ?>
                        <details class="exercise-video-details" data-video-details>
                            <summary><?= icon('play') ?> Видео упражнения</summary>
                            <?php foreach ($videos[$item['id_exercise']] as $video): ?>
                                <div class="exercise-clip">
                                    <strong><?= e($video['title']) ?></strong>
                                    <video controls preload="none" playsinline src="<?= e(video_source($video)) ?>"
                                        <?= $video['id_uploader'] === null ? 'poster="assets/images/squat-demo.webp"' : '' ?>
                                        aria-label="<?= e($video['title']) ?>"></video>
                                </div>
                            <?php endforeach; ?>
                        </details>
                    <?php endif; ?>
                    <button class="button secondary full" type="button" data-open="exercise-dialog"
                        data-exercise-id="<?= e($item['id_exercise']) ?>" data-exercise-title="<?= e($item['title']) ?>"><?= icon('plus') ?> Добавить в календарь</button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="card" data-filter-empty hidden><?php empty_state('search','Упражнения не найдены','Попробуйте другое название или измените фильтры.'); ?></div>
</section>
<dialog id="exercise-dialog" aria-labelledby="exercise-dialog-title">
    <div class="dialog-head"><span class="icon-box mint"><?= icon('calendar') ?></span><?= dialog_close() ?></div>
    <h2 id="exercise-dialog-title" data-exercise-name>Добавить упражнение</h2>
    <form action="api/add_workout.php" method="post" class="form-stack" data-api data-add-workout>
        <?= csrf_input() ?><input type="hidden" name="exercise_id">
        <label class="field">Дата<input type="date" name="workout_date" value="<?= e(iso(today())) ?>" min="<?= e(iso(today()->modify('-1 year'))) ?>" max="<?= e(iso(today()->modify('+2 years'))) ?>" required></label>
        <div class="dialog-actions"><button class="button primary" type="submit"><?= icon('plus') ?> Добавить в календарь</button></div>
    </form>
</dialog>
<?php recommendation_dialog(); ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
