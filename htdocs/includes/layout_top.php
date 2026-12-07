<?php
require_once __DIR__ . '/ui.php';
$appUser = $user ?? null;
$stamp = today();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (defined('ERROR_ASSET_BASE')): ?><base href="<?= e(ERROR_ASSET_BASE) ?>"><?php endif; ?>
    <meta name="theme-color" content="#F6F7F5">
    <title><?= e($pageTitle ?? 'Фитнес-планировщик') ?> · ТАКТ</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/fonts/fonts.css">
    <link rel="stylesheet" href="assets/css/style.css?v=2">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-today" content="<?= e(iso($stamp)) ?>">
    <?php if (!empty($chartEnabled)): ?><script id="chart-cdn" src="assets/vendor/chart.umd.min.js" async></script><?php endif; ?>
    <script src="assets/js/app.js?v=2" defer></script>
</head>
<body class="<?= $appUser ? 'app' : 'public' ?>">
<a href="#main" class="skip-link">Перейти к содержимому</a>
<?php if ($appUser): ?>
    <aside class="sidebar">
        <?= brand(role_home($appUser['role'])) ?>
        <?php navigation($appUser, 'desktop-nav'); ?>
        <div class="side-footer">
            <span class="sidebar-decoration"></span>
            <small>Фитнес-планировщик</small>
        </div>
    </aside>
    <div class="app-frame">
    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-date">
                <div class="mobile-brand"><?= brand(role_home($appUser['role'])) ?></div>
                <div class="topbar-greeting">
                    <strong>Привет, <?= e(explode(' ', $appUser['name'])[0]) ?>!</strong>
                    <small><?= e(DAY_NAMES[(int) $stamp->format('N') - 1] . ', ' . day_label($stamp)) ?></small>
                </div>
            </div>
            <div class="topbar-tools">
                <?php if ($appUser['role'] === 'client'): ?>
                    <form class="top-search" action="exercises.php" method="get">
                        <?= icon('search') ?><input type="search" name="q" aria-label="Поиск упражнений" placeholder="Найти упражнение" maxlength="100">
                    </form>
                    <a class="icon-button mobile-search" href="exercises.php#exercise-search" aria-label="Поиск упражнений"><?= icon('search') ?></a>
                    <button class="icon-button reminder-button" type="button" id="reminder-trigger" aria-label="Напоминания" title="Напоминания" aria-haspopup="dialog" aria-controls="reminder-dialog" data-open="reminder-dialog">
                        <?= icon('bell') ?><span class="reminder-count" data-reminder-count hidden aria-hidden="true"></span>
                    </button>
                <?php else: ?>
                    <span class="pill mint"><?= e(ROLES[$appUser['role']]) ?></span>
                <?php endif; ?>
                <?php if ($appUser['role'] === 'client'): ?><a class="avatar" href="profile.php" title="Профиль" aria-label="Профиль"><?php else: ?><span class="avatar" aria-hidden="true"><?php endif; ?>
                <?= e(mb_strtoupper(mb_substr($appUser['name'],0,1))) ?><?= $appUser['role'] === 'client' ? '</a>' : '</span>' ?>
                <form method="post" action="logout.php">
                    <?= csrf_input() ?><button type="submit" class="icon-button logout" aria-label="Выйти" title="Выйти"><?= icon('logout') ?></button>
                </form>
            </div>
        </div>
    </header>
    <main id="main" class="content">
<?php else: ?>
    <header class="public-header"><div class="public-nav"><?= brand() ?>
        <div><a class="button ghost" href="login.php">Войти</a><a class="button primary" href="register.php">Регистрация</a></div>
    </div></header>
    <main id="main" class="public-content">
<?php endif; ?>
