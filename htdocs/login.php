<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/workouts.php';
if ($user = current_user()) {
    redirect_to(role_home($user['role']));
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf($_POST['csrf'] ?? null);
        $email = mb_strtolower(clean_field($_POST,'email'));
        $password = clean_field($_POST,'password');
        if ($email === '' || $password === '') {
            fail(400, 'Укажите почту и пароль.');
        }
        if (strlen($email) > 190 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password) > 72) {
            fail(422, 'Проверьте формат почты и длину пароля.');
        }
        $now = time();
        if (($_SESSION['attempt_until'] ?? 0) > $now) {
            fail(429, 'Слишком много попыток. Подождите одну минуту.');
        }
        $account = sql('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        $match = password_verify($password,$account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
        if (!$account || !$match) {
            $attempts = (int) ($_SESSION['attempt_count'] ?? 0) + 1;
            $_SESSION['attempt_count'] = $attempts >= 5 ? 0 : $attempts;
            if ($attempts >= 5) {
                $_SESSION['attempt_until'] = $now + 60;
                fail(429, 'Слишком много попыток. Подождите одну минуту.');
            }
            fail(401, 'Почта или пароль указаны неверно.');
        }
        if ($account['is_blocked'] || restricted_staff_demo($account)) {
            fail(403, 'Для входа нужен действующий аккаунт. Публичный демонстрационный вход доступен клиенту.');
        }
        if (clean_field($_POST,'prepare_demo') === '1') {
            refresh_demo_day($account);
        }
        sign_in($account);
    } catch (RequestError $exception) {
        http_response_code($exception->status);
        $error = $exception->getMessage();
    }
}
$pageTitle = 'Вход';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="auth-layout">
    <section class="card auth-card">
        <span class="icon-box mint"><?= icon('user') ?></span>
        <h1>Вход в ТАКТ</h1><p class="muted">Войдите, чтобы открыть свой кабинет.</p>
        <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="form-stack" data-validate id="login-form">
            <?= csrf_input() ?><input name="prepare_demo" type="hidden" value="0">
            <label class="field">Электронная почта<input name="email" type="email" autocomplete="username" required maxlength="190" value="<?= e($email) ?>" placeholder="you@example.com"></label>
            <label class="field">Пароль<input name="password" type="password" autocomplete="current-password" required maxlength="72"></label>
            <button class="button primary full" type="submit">Войти <?= icon('arrow') ?></button>
        </form>
        <p class="auth-link">Впервые здесь? <a href="register.php">Создать аккаунт</a></p>
    </section>
    <section class="card demo-card">
        <?= artwork('pilates') ?>
        <?php if (DEMO_MODE): ?>
            <h2>Попробовать ТАКТ</h2><p class="muted">Откройте демонстрационный кабинет, чтобы посмотреть календарь, справочник и напоминания.</p>
            <div class="demo-choices">
                <?php foreach ((staff_demo_enabled() ? ROLES : ['client'=>ROLES['client']]) as $role => $label): ?>
                    <button class="demo-choice" type="button" data-demo="<?= e($role) ?>"><span><?= icon(['client'=>'user','trainer'=>'exercise','admin'=>'shield'][$role]) ?> <strong><?= e($label) ?></strong><small><?= e($role . '@takt.fit / ' . $role . '123') ?></small></span><?= icon('arrow') ?></button>
                <?php endforeach; ?>
            </div>
        <?php else: ?><h2>В вашем ритме</h2><p class="muted">Планируйте занятия и следите за регулярностью.</p><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
