<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
if ($user = current_user()) {
    redirect_to(role_home($user['role']));
}
$pageTitle = 'Фитнес в вашем ритме';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="landing-hero">
    <div class="landing-copy">
        <span class="eyebrow"><span class="dot mint-dot"></span> Умный фитнес-планировщик</span>
        <h1>Тренировки<br>в вашем <em>ритме.</em></h1>
        <p>Соберите расписание под свою цель, отмечайте занятия и подбирайте нагрузку с учётом самочувствия.</p>
        <div class="button-row"><a class="button primary" href="register.php">Создать свой план <?= icon('arrow') ?></a><a class="button secondary" href="login.php"><?= DEMO_MODE ? 'Открыть демо' : 'Войти' ?></a></div>
    </div>
    <div class="landing-art" aria-hidden="true">
        <?= artwork('pilates','landing-motion') ?>
        <div class="floating-card">
            <span class="icon-box mint"><?= icon('calendar') ?></span>
            <div><strong>План на сегодня</strong><small>Пилатес · мягкая нагрузка</small></div>
        </div>
    </div>
</section>
<section class="landing-features" aria-label="Возможности сервиса">
    <article class="card"><span class="icon-box mint"><?= icon('calendar') ?></span><h2>Личный календарь</h2><p>Запланируйте тренировку и отмечайте упражнения по мере выполнения.</p></article>
    <article class="card"><span class="icon-box peach"><?= icon('spark') ?></span><h2>Подстройка нагрузки</h2><p>Подключите трекер цикла и получайте предложения о мягкой тренировке.</p></article>
    <article class="card"><span class="icon-box lavender"><?= icon('shop') ?></span><h2>Программы тренеров</h2><p>Выберите курс и добавьте все его тренировочные дни в свой календарь.</p></article>
</section>
<section class="landing-guide" aria-labelledby="guide-title">
    <header class="landing-section-heading">
        <h2 id="guide-title">Как устроен ТАКТ</h2>
        <p>Запланируйте занятие, найдите упражнения на свой уровень и откройте календарь, когда придёт время тренироваться.</p>
    </header>

    <div class="landing-stories">
        <article class="card landing-story">
            <img src="assets/images/plan.webp" alt="Тренировка дома на коврике" loading="lazy" decoding="async">
            <div class="landing-story-copy">
                <span class="icon-box mint"><?= icon('calendar') ?></span>
                <h3>Соберите удобное расписание</h3>
                <p>Выберите день, вид тренировки и интенсивность. Добавляйте упражнения из справочника, отмечайте выполнение и смотрите свой прогресс.</p>
                <p>Колокольчик в кабинете покажет, что запланировано на сегодня и завтра.</p>
            </div>
        </article>

        <article class="card landing-story">
            <img src="assets/images/trainer.webp" alt="Тренер помогает выполнить упражнение с гантелью" loading="lazy" decoding="async">
            <div class="landing-story-copy">
                <span class="icon-box lavender"><?= icon('shop') ?></span>
                <h3>Выберите программу тренера</h3>
                <p>На витрине указаны длительность, нагрузка и состав программы. Задайте дату начала, и все дни курса появятся в вашем календаре.</p>
                <p>Открывайте видео в справочнике, чтобы увидеть, как выполняется упражнение.</p>
            </div>
        </article>
    </div>
</section>

<section class="landing-video card" aria-labelledby="landing-video-title">
    <video controls preload="none" playsinline poster="assets/images/squat-demo.webp"
        src="assets/video/squat-demo.mp4" aria-label="Приседания без отягощения"></video>
    <div class="landing-video-copy">
        <span class="icon-box mint"><?= icon('play') ?></span>
        <h2 id="landing-video-title">Как выглядит видео упражнения</h2>
        <p>В этом ролике — приседания без отягощения. В справочнике к видео добавлены описание движения и количество подходов.</p>
        <a class="button primary" href="<?= DEMO_MODE ? 'login.php' : 'register.php' ?>"><?= DEMO_MODE ? 'Попробовать ТАКТ' : 'Создать аккаунт' ?> <?= icon('arrow') ?></a>
    </div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
