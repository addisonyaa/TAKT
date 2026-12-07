<?php
declare(strict_types=1);

const VIDEO_MAX_BYTES = 8 * 1024 * 1024;
const VIDEO_UPLOAD_DIRECTORY = __DIR__ . '/../assets/uploads/exercise-videos/';

function video_source(array $video): string
{
    $name = $video['file_name'];
    return $video['id_uploader'] === null
        ? 'assets/video/' . rawurlencode($name)
        : 'assets/uploads/exercise-videos/' . rawurlencode($name);
}

function remove_video_file(string $name): void
{
    if (preg_match('/^[a-f0-9]{32}\.(mp4|webm)$/D', $name) && is_file(VIDEO_UPLOAD_DIRECTORY . $name)) {
        if (!@unlink(VIDEO_UPLOAD_DIRECTORY . $name)) {
            error_log('Unable to remove exercise video ' . $name);
        }
    }
}

function publish_video(int $exercise, int $trainer, string $title, array $upload): void
{
    $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($upload['size'] ?? 0) > VIDEO_MAX_BYTES) {
        fail(413, 'Видео слишком большое. Загрузите ролик до 8 МБ.');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        fail(422, 'Выберите видео и попробуйте загрузить его ещё раз.');
    }
    $temporary = $upload['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporary);
    $signature = file_get_contents($temporary, false, null, 0, 12);
    $extension = match (true) {
        $mime === 'video/mp4' && substr((string) $signature, 4, 4) === 'ftyp' => 'mp4',
        $mime === 'video/webm' && str_starts_with((string) $signature, "\x1A\x45\xDF\xA3") => 'webm',
        default => fail(422, 'Выберите видео в формате MP4 или WebM.'),
    };
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    try {
        $previous = transaction(static function () use ($exercise, $trainer, $title, $name, $temporary): ?string {
            if (!sql('SELECT id_exercise FROM exercises WHERE id_exercise = ? FOR UPDATE', [$exercise])->fetchColumn()) {
                fail(404, 'Упражнение не найдено.');
            }
            $video = sql('SELECT id_video, file_name FROM exercise_videos WHERE id_exercise = ? AND id_uploader = ? FOR UPDATE',
                [$exercise, $trainer])->fetch();
            if (!move_uploaded_file($temporary, VIDEO_UPLOAD_DIRECTORY . $name)) {
                fail(500, 'Серверу не удалось сохранить видео.');
            }
            if ($video) {
                sql('UPDATE exercise_videos SET title = ?, file_name = ?, created_at = CURRENT_TIMESTAMP WHERE id_video = ?',
                    [$title, $name, $video['id_video']]);
                return $video['file_name'];
            }
            sql('INSERT INTO exercise_videos (id_exercise, id_uploader, file_name, title) VALUES (?, ?, ?, ?)',
                [$exercise, $trainer, $name, $title]);
            return null;
        });
    } catch (Throwable $error) {
        remove_video_file($name);
        throw $error;
    }
    if ($previous !== null) {
        remove_video_file($previous);
    }
}

function delete_video(int $id, array $account): void
{
    $file = transaction(static function () use ($id, $account): string {
        $video = sql('SELECT id_uploader, file_name FROM exercise_videos WHERE id_video = ? FOR UPDATE', [$id])->fetch();
        if (!$video || $video['id_uploader'] === null
            || ($account['role'] !== 'admin' && (int) $video['id_uploader'] !== (int) $account['id_user'])) {
            fail(404, 'Видео не найдено.');
        }
        sql('DELETE FROM exercise_videos WHERE id_video = ?', [$id]);
        return $video['file_name'];
    });
    remove_video_file($file);
}
