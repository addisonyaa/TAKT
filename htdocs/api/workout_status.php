<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $id = int_field($data,'id_workout','Тренировка');
    $status = choice_field($data,'status',['planned'=>true,'completed'=>true],'Статус тренировки');
    transaction(static function () use ($user,$id,$status): void {
        lock_workout($id,(int) $user['id_user']);
        sql('UPDATE calendar_workouts SET status = ? WHERE id_workout = ?', [$status,$id]);
        sql('UPDATE calendar_exercises SET is_done = ? WHERE id_workout = ?', [(int) ($status === 'completed'),$id]);
    });
    return ['message'=>$status === 'completed' ? 'Тренировка выполнена.' : 'Тренировка возвращена в план.'];
});
