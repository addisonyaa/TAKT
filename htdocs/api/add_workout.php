<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $date = workout_date($data);
    $exerciseId = clean_field($data, 'exercise_id');
    $chosen = null;
    if ($exerciseId !== '') {
        $chosen = sql('SELECT * FROM exercises WHERE id_exercise = ?',
            [int_field($data,'exercise_id','Упражнение')])->fetch();
        if (!$chosen) {
            fail(404, 'Упражнение не найдено.');
        }
    }
    $title = $chosen ? $chosen['title'] : text_field($data,'title','Название',2,150);
    $category = $chosen ? $chosen['category'] : choice_field($data,'category',CATEGORIES,'Вид тренировки');
    $intensity = $chosen ? $chosen['intensity'] : choice_field($data,'intensity',INTENSITIES,'Интенсивность');
    $decision = choice_field($data + ['decision'=>'check'], 'decision',
        ['check'=>true,'original'=>true,'adapt'=>true], 'Действие');
    $recommend = needs_adaptation($user,$date,$category,$intensity);
    if ($decision === 'check' && $recommend) {
        $options = suggested_exercises('pilates','low',true);
        if ($options) {
            return ['recommendation'=>true, 'message'=>'Для этой даты прогнозируется спад энергии. Можно выбрать восстановительный пилатес или сохранить силовую тренировку.'];
        }
    }
    if ($decision === 'adapt' && !$recommend) {
        fail(422, 'Для этого занятия рекомендация изменилась. Проверьте дату и интенсивность.');
    }
    $id = transaction(static function () use ($user,$date,$title,$category,$intensity,$decision,$chosen): int {
        if ($decision === 'adapt') {
            return insert_workout((int) $user['id_user'],null,'Восстановительный пилатес','pilates','low',$date,true,recovery_exercises());
        }
        $ids = $chosen ? [$chosen['id_exercise']] : suggested_exercises($category,$intensity);
        if (!$ids) {
            fail(422, 'В справочнике нет упражнений для выбранного вида и интенсивности.');
        }
        return insert_workout((int) $user['id_user'],null,$title,$category,$intensity,$date,false,$ids);
    });
    return ['id_workout'=>$id, 'message'=>'Тренировка добавлена в календарь.', 'date'=>iso($date)];
});
