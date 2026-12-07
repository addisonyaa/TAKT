<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/privacy.php';
if ($user = current_user()) {
    redirect_to(role_home($user['role']));
}
$error = '';
$email = '';
$record = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf($_POST['csrf'] ?? null);
        foreach (['name','gender','birth_date','height','weight','target_weight','goal','cycle_start_date','cycle_length'] as $field) {
            $record[$field] = clean_field($_POST,$field);
        }
        $email = mb_strtolower(clean_field($_POST,'email'));
        $password = clean_field($_POST,'password');
        if ($email === '' || $password === '') {
            fail(400, 'Укажите почту и пароль.');
        }
        if (strlen($email) > 190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            fail(422, 'Проверьте адрес электронной почты.');
        }
        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password,"\0")) {
            fail(422, 'Пароль должен содержать от 8 символов и не более 72 байт.');
        }
        if ($password !== clean_field($_POST,'password_confirmation')) {
            fail(422, 'Пароли должны совпадать.');
        }
        if (clean_field($_POST, 'privacy_consent') !== '1') {
            fail(422, 'Подтвердите согласие на обработку персональных данных.');
        }
        $profile = profile_fields($_POST);
        try {
            $id = transaction(static function () use ($profile, $email, $password): int {
                sql('INSERT INTO users (name,gender,birth_date,height,weight,target_weight,goal,cycle_start_date,cycle_length,email,password_hash)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    [...array_values($profile), $email, password_hash($password, PASSWORD_BCRYPT, ['cost'=>10])]);
                $id = (int) db()->lastInsertId();
                sql('INSERT INTO privacy_consents (id_user, policy_version, accepted_at_utc) VALUES (?, ?, UTC_TIMESTAMP())',
                    [$id, PRIVACY_VERSION]);
                return $id;
            });
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                fail(422, 'Аккаунт с этой почтой уже существует.');
            }
            throw $exception;
        }
        sign_in(['id_user'=>$id,'role'=>'client']);
    } catch (RequestError $exception) {
        http_response_code($exception->status);
        $error = $exception->getMessage();
    }
}
$pageTitle = 'Регистрация';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card form-card register-card">
    <span class="icon-box mint"><?= icon('logo') ?></span>
    <h1>Ваш профиль</h1><p class="muted">Создайте аккаунт и заполните анкету, чтобы настроить свой план.</p>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form-stack" data-validate data-profile>
        <?= csrf_input() ?>
        <div class="form-grid">
            <label class="field wide">Электронная почта<input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($email) ?>"></label>
            <label class="field">Пароль<input name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Не менее 8 символов"></label>
            <label class="field">Повторите пароль<input name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        </div>
        <?php profile_controls($record); ?>
        <div class="consent-field">
            <label><input type="checkbox" name="privacy_consent" value="1" required<?= clean_field($_POST, 'privacy_consent') === '1' ? ' checked' : '' ?>> <span>Я даю согласие на обработку персональных данных.</span></label>
            <div><a href="consent.php" target="_blank" rel="noopener">Текст согласия</a> <span aria-hidden="true">·</span> <a href="privacy.php" target="_blank" rel="noopener">Политика обработки данных</a></div>
        </div>
        <button class="button primary" type="submit">Создать аккаунт <?= icon('arrow') ?></button>
    </form>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
