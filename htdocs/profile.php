<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
$user = require_role('client');
$stats = metabolism($user);
$pageTitle = 'Профиль';
require __DIR__ . '/includes/layout_top.php';
heading('Мой профиль','Персональные параметры и цель тренировок.');
?>
<div class="profile-layout">
    <section class="card form-card">
        <header class="card-heading"><div><h2>Данные профиля</h2><p class="muted"><?= e($user['email']) ?></p></div><span class="icon-box mint"><?= icon('user') ?></span></header>
        <form method="post" action="api/save_profile.php" class="form-stack" data-api data-profile>
            <?= csrf_input() ?>
            <?php profile_controls($user); ?>
            <button class="button primary" type="submit"><?= icon('tick') ?> Сохранить профиль</button>
        </form>
    </section>
    <aside class="card profile-metrics">
        <div class="card-heading"><h2>Расчёт на день</h2><span class="icon-box mint"><?= icon('target') ?></span></div>
        <div class="metric-grid">
            <div><small>Базовый обмен (BMR)</small><strong data-bmr><?= e(number_ru($stats['bmr'])) ?></strong><span> ккал</span></div>
            <div><small>Калории с учётом цели</small><strong data-calories><?= e(number_ru($stats['calories'])) ?></strong><span> ккал</span></div>
        </div>
        <p class="muted">Ориентировочный расчёт по Миффлину — Сан Жеору. Для дневной оценки используется коэффициент активности 1,375.</p>
        <div class="cycle-note"><span class="icon-box peach"><?= icon('leaf') ?></span><div><small>Направление по цели</small><strong data-goal-recommendation><?= e(profile_recommendation($user)) ?></strong></div></div>
    </aside>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
