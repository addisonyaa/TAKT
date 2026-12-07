<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $id = int_field($data,'id_workout','Тренировка');
    transaction(static function () use ($user,$id): void {
        $workout = lock_workout($id,(int) $user['id_user']);
		$workoutDate = date_value($workout['workout_date']);

        if ($workout['status'] !== 'planned'
            || !$workoutDate
            || $workoutDate < today()
            || !needs_adaptation(
                $user,
                $workoutDate,
                $workout['category'],
                $workout['intensity']
            )) {
            fail(422, 'Рекомендация для этой тренировки уже недоступна.');
        }
        $ids = recovery_exercises();
        sql('UPDATE calendar_workouts SET title = ?, category = ?, intensity = ?, is_adapted = 1 WHERE id_workout = ?',
            ['Восстановительный пилатес','pilates','low',$id]);
        sql('DELETE FROM calendar_exercises WHERE id_workout = ?', [$id]);
        attach_exercises($id,$ids);
    });
    return ['message'=>'В календаре запланирован восстановительный пилатес.'];
});
