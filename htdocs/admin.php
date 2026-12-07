<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/videos.php';
$user = require_role('admin');
$stats = sql('SELECT COUNT(*) AS sales, COALESCE(SUM(amount),0) AS gross, COALESCE(SUM(platform_commission),0) AS fee FROM purchases')->fetch();
$programs = sql("SELECT p.*,u.name AS author FROM programs p JOIN users u ON u.id_user = p.id_author
    ORDER BY FIELD(p.moderation_status,'pending','approved','rejected'),p.id_program DESC")->fetchAll();
$exercises = sql('SELECT * FROM exercises ORDER BY id_exercise DESC')->fetchAll();
$accounts = sql('SELECT id_user,name,email,role,is_blocked FROM users ORDER BY id_user')->fetchAll();
$programItems = [];
foreach (sql('SELECT a.id_program,a.day_number,a.sets_reps,e.title FROM program_exercises a
    JOIN exercises e ON e.id_exercise = a.id_exercise ORDER BY a.day_number,a.id_record') as $item) {
    $programItems[$item['id_program']][$item['day_number']][] = $item;
}
$publishedVideos = sql('SELECT v.*, e.title AS exercise_title FROM exercise_videos v
    JOIN exercises e ON e.id_exercise = v.id_exercise WHERE v.id_uploader IS NOT NULL
    ORDER BY v.created_at DESC, v.id_video DESC')->fetchAll();
$pageTitle = 'Администрирование';
require __DIR__ . '/includes/layout_top.php';
heading('Администрирование','Управляйте программами, упражнениями и доступом пользователей.');
?>
<section class="stats-grid stats-admin" aria-label="Статистика платформы">
    <?php foreach (['sales'=>['Покупки','shop'],'gross'=>['Оборот','chart'],'fee'=>['Комиссия платформы','target']] as $key=>[$label,$symbol]): ?>
        <div class="card stat-card"><span class="icon-box <?= $key === 'fee' ? 'peach' : 'mint' ?>"><?= icon($symbol) ?></span><small><?= e($label) ?></small><strong><?= e($key === 'sales' ? $stats[$key] : money($stats[$key])) ?></strong></div>
    <?php endforeach; ?>
</section>
<section class="card workspace-section" id="moderation">
    <header class="card-heading"><div><h2>Модерация программ</h2><p class="muted">На витрине отображаются одобренные программы.</p></div><span class="icon-box mint"><?= icon('shield') ?></span></header>
    <?php if (!$programs): ?><?php empty_state('shop','Программ пока нет','Новые программы появятся здесь после отправки тренером.'); ?><?php endif; ?>
    <?php foreach ($programs as $program): $id = (int) $program['id_program']; ?>
        <article class="admin-row moderate-row"><div>
            <h3><?= e($program['title']) ?></h3><small><?= e($program['author']) ?> · <?= e(CATEGORIES[$program['category']]) ?> · <?= e(money($program['price'])) ?></small>
            <button class="text-link row-link" type="button" data-open="review-<?= e($id) ?>">Состав программы <?= icon('arrow') ?></button>
        </div><?= status_pill($program['moderation_status']) ?>
        <div class="button-row">
            <?php foreach (['approved'=>'Одобрить','rejected'=>'Отклонить','pending'=>'Снять'] as $target=>$label):
                if ($program['moderation_status'] === $target || ($target === 'pending' && $program['moderation_status'] !== 'approved')) {
                    continue;
                }
                action_form('admin_actions',['action'=>'moderate','id_program'=>$id,'status'=>$target],$label,
                    $target === 'approved' ? 'secondary' : 'ghost');
            endforeach; ?>
        </div></article>
        <dialog id="review-<?= e($id) ?>" aria-labelledby="review-title-<?= e($id) ?>">
            <div class="dialog-head"><span class="icon-box mint"><?= icon('shop') ?></span><?= dialog_close() ?></div>
            <h2 id="review-title-<?= e($id) ?>"><?= e($program['title']) ?></h2>
            <p><?= e($program['description']) ?></p>
            <p class="muted"><?= e(CATEGORIES[$program['category']]) ?> · <?= e(INTENSITIES[$program['intensity']]) ?> интенсивность · Длительность: <?= e($program['duration_days']) ?> дн.</p>
            <div class="program-days"><?php foreach ($programItems[$id] ?? [] as $day=>$items): ?>
                <div><h3>День <?= e($day) ?></h3><ul><?php foreach ($items as $item): ?><li><strong><?= e($item['title']) ?></strong><small><?= e($item['sets_reps']) ?></small></li><?php endforeach; ?></ul></div>
            <?php endforeach; ?></div>
        </dialog>
    <?php endforeach; ?>
</section>
<section class="card workspace-section" id="directory">
    <header class="card-heading"><div><h2>Справочник упражнений</h2></div><button class="button primary" type="button" data-open="new-exercise"><?= icon('plus') ?> Добавить</button></header>
    <?php if (!$exercises): ?><?php empty_state('exercise','Упражнений пока нет','Добавьте первое упражнение.'); ?><?php endif; ?>
    <?php foreach ($exercises as $item): ?>
        <article class="admin-row simple-row"><div><h3><?= e($item['title']) ?></h3><small><?= e(CATEGORIES[$item['category']]) ?> · <?= e($item['equipment']) ?></small></div>
        <?php action_form('admin_actions',['action'=>'delete_exercise','id_exercise'=>$item['id_exercise']],'Удалить','ghost danger','trash','Удалить упражнение из справочника?'); ?></article>
    <?php endforeach; ?>
</section>
<section class="card workspace-section" id="users">
    <div class="card-heading"><h2>Пользователи</h2><span class="icon-box mint"><?= icon('user') ?></span></div>
    <?php foreach ($accounts as $account): ?>
        <article class="admin-row"><div><h3><?= e($account['name']) ?></h3><small><?= e($account['email']) ?></small></div>
        <div class="pill-row"><span class="pill mint"><?= e(ROLES[$account['role']]) ?></span><?php if ($account['is_blocked']): ?><span class="pill peach">Заблокирован</span><?php endif; ?></div>
        <?php if ((int) $account['id_user'] !== (int) $user['id_user']): ?>
            <?php action_form('admin_actions',['action'=>'block_user','id_user'=>$account['id_user'],'is_blocked'=>$account['is_blocked'] ? 0 : 1],
                $account['is_blocked'] ? 'Разблокировать' : 'Заблокировать','secondary'); ?>
        <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<dialog id="new-exercise" aria-labelledby="new-exercise-title">
    <div class="dialog-head"><span class="icon-box mint"><?= icon('exercise') ?></span><?= dialog_close() ?></div>
    <h2 id="new-exercise-title">Новое упражнение</h2>
    <form method="post" action="api/admin_actions.php" class="form-stack" data-api>
        <?= csrf_input() ?><input type="hidden" name="action" value="create_exercise">
        <div class="form-grid">
            <label class="field wide">Название<input name="title" required minlength="2" maxlength="150"></label>
            <label class="field">Категория<select name="category" required><?= options(CATEGORIES) ?></select></label>
            <label class="field">Интенсивность<select name="intensity" required><?= options(INTENSITIES) ?></select></label>
            <label class="field">Группа мышц<input name="muscle_group" required minlength="2" maxlength="80"></label>
            <label class="field">Инвентарь<input name="equipment" required minlength="2" maxlength="100" placeholder="Без инвентаря"></label>
            <label class="field wide">Подходы и повторы<input name="sets_reps" required maxlength="100"></label>
            <label class="field wide">Описание<textarea name="description" rows="3" required minlength="5" maxlength="1500"></textarea></label>
        </div>
        <button class="button primary" type="submit"><?= icon('plus') ?> Добавить упражнение</button>
    </form>
</dialog>
<section class="card workspace-section" id="video-library">
    <header class="card-heading"><div><h2>Видео тренеров</h2><p class="muted">Просмотр и удаление роликов из справочника.</p></div><span class="icon-box mint"><?= icon('play') ?></span></header>
    <?php require __DIR__ . '/includes/video_list.php'; ?>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
