<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $id = int_field($data,'id_workout','Тренировка');
    $entry = int_field($data,'id_entry','Упражнение');
    $done = int_field($data,'is_done','Отметка',0,1);
    return transaction(static function () use ($user,$id,$entry,$done): array {
        $workout = lock_workout($id,(int) $user['id_user']);
        if (!sql('SELECT id_entry FROM calendar_exercises WHERE id_entry = ? AND id_workout = ?', [$entry,$id])->fetch()) {
            fail(404, 'Упражнение в тренировке не найдено.');
        }
        sql('UPDATE calendar_exercises SET is_done = ? WHERE id_entry = ? AND id_workout = ?', [$done,$entry,$id]);
        $progress = sql('SELECT COUNT(*) AS total, SUM(is_done) AS done FROM calendar_exercises WHERE id_workout = ?', [$id])->fetch();
        $status = (int) $progress['total'] === (int) $progress['done'] ? 'completed' : 'planned';
        sql('UPDATE calendar_workouts SET status = ? WHERE id_workout = ?', [$status,$id]);
        return ['total'=>(int) $progress['total'],'done'=>(int) $progress['done'],
            'status'=>$status,'previous_status'=>$workout['status']];
    });
});
