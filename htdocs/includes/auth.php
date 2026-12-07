<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
date_default_timezone_set(APP_TIMEZONE);
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('takt_session');
session_set_cookie_params([
    'httponly'=>true,
    'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite'=>'Lax',
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

set_exception_handler(static function (Throwable $error): void {
    if ($error instanceof RequestError) {
        if ($error->status === 405) {
            header('Allow: POST');
        }
        render_error($error->status, $error->getMessage());
    }
    error_log((string) $error);
    render_error(500, 'Не удалось выполнить запрос. Проверьте подключение к базе данных и журнал PHP.');
});

function render_error(int $code, string $message): never
{
    if (defined('JSON_API')) {
        json_response(['ok'=>false, 'message'=>$message], $code);
    }
    http_response_code($code);
    $pageTitle = 'Ошибка ' . $code;
    $user = null;
    require __DIR__ . '/layout_top.php';
    echo '<section class="card error-page"><span class="eyebrow">' . e($code) . '</span><h1>'
        . e($message) . '</h1><a class="button primary" href="index.php">На главную</a></section>';
    require __DIR__ . '/layout_bottom.php';
    exit;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(mixed $token): void
{
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        fail(403, 'Защитный токен устарел. Обновите страницу и повторите действие.');
    }
}

function staff_demo_enabled(): bool
{
    return defined('DEMO_STAFF_ACCESS') && DEMO_STAFF_ACCESS;
}

function restricted_staff_demo(array $account): bool
{
    if (staff_demo_enabled() || !in_array($account['role'], ['trainer','admin'], true)) {
        return false;
    }
    return $account['email'] === $account['role'] . '@takt.fit'
        && password_verify($account['role'] . '123', $account['password_hash']);
}

function current_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $account = sql('SELECT * FROM users WHERE id_user = ?', [$_SESSION['uid']])->fetch();
    if (!$account) {
        unset($_SESSION['uid']);
        return null;
    }
    if ((int) $account['is_blocked'] === 1 || restricted_staff_demo($account)) {
        unset($_SESSION['uid']);
        fail(403, 'Аккаунт заблокирован администратором.');
    }
    return $account;
}

function role_home(string $role): string
{
    return ['client'=>'dashboard.php','trainer'=>'trainer.php','admin'=>'admin.php'][$role];
}

function redirect_to(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function sign_in(array $account): never
{
    session_regenerate_id(true);
    $_SESSION = ['uid'=>(int) $account['id_user']];
    redirect_to(role_home($account['role']));
}

function require_role(string $role): array
{
    $account = current_user();
    if (!$account) {
        if (defined('JSON_API')) {
            fail(401, 'Войдите в аккаунт, чтобы продолжить.');
        }
        redirect_to('login.php');
    }
    if ($account['role'] !== $role) {
        fail(403, 'У вашей роли нет доступа к этому разделу.');
    }
    return $account;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail(405, 'Для этого действия используется запрос POST.');
    }
}

function api_input(string $role, callable $action): never
{
    require_post();
    $account = require_role($role);
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType === 'application/json') {
        $raw = file_get_contents('php://input', false, null, 0, 131073);
        if (strlen($raw) > 131072) {
            fail(400, 'Объём данных превышает допустимый.');
        }
        $input = json_decode($raw, true);
        if (!is_array($input) || !str_starts_with(ltrim($raw), '{')) {
            fail(400, 'Проверьте формат данных запроса.');
        }
    } else {
        $input = $_POST;
    }
    verify_csrf($input['csrf'] ?? null);
    json_response(['ok'=>true] + $action($input, $account));
}
