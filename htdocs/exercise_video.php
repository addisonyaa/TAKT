<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/videos.php';

require_post();
$user = current_user();
if (!$user) {
    redirect_to('login.php');
}
if (!in_array($user['role'], ['trainer', 'admin'], true)) {
    fail(403, 'Публиковать видео может тренер.');
}
$returnTo = $user['role'] === 'admin' ? 'admin.php#video-library' : 'trainer.php#videos';
try {
    if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > VIDEO_MAX_BYTES) {
        fail(413, 'Видео слишком большое. Загрузите ролик до 8 МБ.');
    }
    verify_csrf($_POST['csrf'] ?? null);
    $action = choice_field($_POST, 'action', ['publish'=>true, 'delete'=>true], 'Действие');
    if ($action === 'delete') {
        delete_video(int_field($_POST, 'id_video', 'Видео'), $user);
        $_SESSION['video_notice'] = ['text'=>'Видео удалено.', 'error'=>false];
    } else {
        if ($user['role'] !== 'trainer') {
            fail(403, 'Публиковать видео может тренер.');
        }
        if (clean_field($_POST, 'publication_rights') !== '1') {
            fail(422, 'Подтвердите, что у вас есть право опубликовать видео.');
        }
        publish_video(
            int_field($_POST, 'id_exercise', 'Упражнение'),
            (int) $user['id_user'],
            text_field($_POST, 'title', 'Название', 2, 150),
            $_FILES['video'] ?? []
        );
        $_SESSION['video_notice'] = ['text'=>'Видео опубликовано в справочнике упражнений.', 'error'=>false];
    }
} catch (RequestError $error) {
    $_SESSION['video_notice'] = ['text'=>$error->getMessage(), 'error'=>true];
}
redirect_to($returnTo);
