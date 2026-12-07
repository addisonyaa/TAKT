<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $id = int_field($data,'id_workout','Тренировка');
    if (!sql('DELETE FROM calendar_workouts WHERE id_workout = ? AND id_user = ?', [$id,$user['id_user']])->rowCount()) {
        fail(404, 'Тренировка не найдена.');
    }
    return ['message'=>'Тренировка удалена из календаря.'];
});
