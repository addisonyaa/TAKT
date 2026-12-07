<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/videos.php';
$user = require_role('trainer');
$stats = sql('SELECT COUNT(b.id_purchase) AS sales, COALESCE(SUM(b.amount),0) AS gross,
    COALESCE(SUM(b.platform_commission),0) AS fee, COALESCE(SUM(b.amount - b.platform_commission),0) AS net
    FROM programs p JOIN purchases b ON b.id_program = p.id_program WHERE p.id_author = ?', [$user['id_user']])->fetch();
$programs = sql('SELECT p.*, COALESCE(b.sales,0) AS sales, COALESCE(b.net,0) AS net
    FROM programs p LEFT JOIN (
        SELECT id_program, COUNT(*) AS sales, SUM(amount-platform_commission) AS net FROM purchases GROUP BY id_program
    ) b ON b.id_program = p.id_program
    WHERE p.id_author = ? ORDER BY p.id_program DESC', [$user['id_user']])->fetchAll();
$exercises = sql('SELECT id_exercise,title,sets_reps FROM exercises ORDER BY title')->fetchAll();
$publishedVideos = sql('SELECT v.*, e.title AS exercise_title FROM exercise_videos v
    JOIN exercises e ON e.id_exercise = v.id_exercise WHERE v.id_uploader = ?
    ORDER BY v.created_at DESC, v.id_video DESC', [$user['id_user']])->fetchAll();
$pageTitle = 'Кабинет тренера';
require __DIR__ . '/includes/layout_top.php';
heading('Кабинет тренера','Создавайте программы и следите за продажами.',
    '<a class="button primary heading-action" href="#constructor">' . icon('plus') . ' Новая программа</a>');
?>
<section class="stats-grid" aria-label="Аналитика продаж">
    <?php foreach (['sales'=>['Продажи','shop'],'gross'=>['Выручка','chart'],'fee'=>['Комиссия платформы · 15%','target'],'net'=>['Чистый доход','tick']] as $key=>[$label,$symbol]): ?>
        <div class="card stat-card"><span class="icon-box <?= $key === 'fee' ? 'peach' : 'mint' ?>"><?= icon($symbol) ?></span><small><?= e($label) ?></small><strong><?= e($key === 'sales' ? $stats[$key] : money($stats[$key])) ?></strong></div>
    <?php endforeach; ?>
</section>
<section class="card form-card workspace-section" id="constructor">
    <header class="card-heading"><div><h2>Конструктор программы</h2><p class="muted">Новая программа появится на витрине после одобрения.</p></div><span class="icon-box mint"><?= icon('exercise') ?></span></header>
    <?php if (!$exercises): ?>
        <?php empty_state('exercise','Справочник пуст','Программу можно создать после добавления упражнений администратором.'); ?>
    <?php else: ?>
        <form method="post" action="api/trainer_program.php" class="form-stack" data-api data-trainer>
            <?= csrf_input() ?>
            <div class="form-grid">
                <label class="field wide">Название<input name="title" required minlength="3" maxlength="160" placeholder="Например, Мягкий старт"></label>
                <label class="field wide">Описание<textarea name="description" rows="3" required minlength="10" maxlength="2500"></textarea></label>
                <label class="field">Категория<select name="category" required><?= options(CATEGORIES) ?></select></label>
                <label class="field">Интенсивность<select name="intensity" required><?= options(INTENSITIES,'medium') ?></select></label>
                <label class="field">Длительность, дней<input type="number" name="duration_days" required min="1" max="365" value="7"></label>
                <label class="field">Цена, ₽<input type="number" name="price" required min="0" max="99999999.99" step="0.01" value="0"></label>
                <label class="field">Цвет обложки<input type="color" name="cover_color" value="#d5f0e8" required></label>
            </div>
            <fieldset class="schedule-builder">
                <legend>Упражнения по дням</legend>
                <div data-schedule></div>
                <button type="button" class="button secondary" data-add-row><?= icon('plus') ?> Добавить упражнение</button>
            </fieldset>
            <button class="button primary" type="submit">Отправить на модерацию <?= icon('arrow') ?></button>
        </form>
        <template id="schedule-row"><div class="schedule-row">
            <label class="field">День<input name="day_number" type="number" required min="1" placeholder="1"></label>
            <label class="field">Упражнение<select name="id_exercise" required>
                <option value="">Выберите упражнение</option>
                <?php foreach ($exercises as $item): ?><option value="<?= e($item['id_exercise']) ?>" data-reps="<?= e($item['sets_reps']) ?>"><?= e($item['title']) ?></option><?php endforeach; ?>
            </select></label>
            <label class="field">Подходы и повторы<input name="sets_reps" required maxlength="100" placeholder="3 × 10"></label>
            <button type="button" class="icon-button subtle" data-remove-row aria-label="Удалить строку"><?= icon('trash') ?></button>
        </div></template>
    <?php endif; ?>
</section>
<section class="card workspace-section" id="programs">
    <header class="card-heading"><div><h2>Мои программы</h2><p class="muted">Статусы модерации и показатели по каждому курсу.</p></div></header>
    <?php if (!$programs): ?><?php empty_state('shop','Программ пока нет','Создайте первую программу в конструкторе.'); ?><?php endif; ?>
    <div class="admin-list">
        <?php foreach ($programs as $program): ?>
            <article class="admin-row"><div><h3><?= e($program['title']) ?></h3><small><?= e(CATEGORIES[$program['category']]) ?> · <?= e(money($program['price'])) ?></small></div>
            <?= status_pill($program['moderation_status']) ?><div class="row-metrics"><strong><?= e($program['sales']) ?> <?= e(plural((int) $program['sales'],['продажа','продажи','продаж'])) ?></strong><small><?= e(money($program['net'])) ?> после комиссии</small></div></article>
        <?php endforeach; ?>
    </div>
</section>
<section class="card form-card workspace-section" id="videos">
    <header class="card-heading">
        <div><h2>Видео упражнений</h2><p class="muted">Добавьте видео к упражнению из справочника. Повторная загрузка заменит ваш предыдущий ролик для этого упражнения.</p></div>
        <span class="icon-box mint"><?= icon('play') ?></span>
    </header>
    <?php if ($exercises): ?>
        <form method="post" action="exercise_video.php" enctype="multipart/form-data" class="form-stack">
            <?= csrf_input() ?><input type="hidden" name="action" value="publish">
            <div class="form-grid">
                <label class="field">Упражнение<select name="id_exercise" required>
                    <option value="">Выберите упражнение</option>
                    <?php foreach ($exercises as $item): ?><option value="<?= e($item['id_exercise']) ?>"><?= e($item['title']) ?></option><?php endforeach; ?>
                </select></label>
                <label class="field">Название ролика<input name="title" required minlength="2" maxlength="150" placeholder="Например, техника приседания"></label>
                <label class="field wide">Видеофайл<input name="video" type="file" accept="video/mp4,video/webm,.mp4,.webm" required aria-describedby="video-size"></label>
            </div>
            <p class="muted" id="video-size">MP4 или WebM, до 8 МБ. Для MP4 используйте кодек H.264.</p>
            <label class="upload-consent"><input name="publication_rights" type="checkbox" value="1" required> <span>Подтверждаю право на публикацию ролика и согласие людей в кадре, если их можно узнать.</span></label>
            <div><button class="button primary" type="submit"><?= icon('play') ?> Опубликовать видео</button></div>
        </form>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/video_list.php'; ?>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
