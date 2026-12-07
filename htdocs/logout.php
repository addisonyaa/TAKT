<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_post();
verify_csrf($_POST['csrf'] ?? null);
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'=>time()-3600, 'path'=>$params['path'], 'domain'=>$params['domain'],
    'secure'=>$params['secure'],'httponly'=>true,'samesite'=>'Lax',
]);
session_destroy();
redirect_to('index.php');
