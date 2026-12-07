<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $id = int_field($data,'id_program','Программа');
    $start = workout_date($data,'start_date');
    if ($start < today()) {
        fail(422, 'Выберите дату начала не раньше сегодняшнего дня.');
    }
    return transaction(static function () use ($id,$user,$start): array {
        $program = sql("SELECT * FROM programs WHERE id_program = ? AND moderation_status = 'approved' FOR UPDATE", [$id])->fetch();
        if (!$program) {
            fail(404, 'Эта программа сейчас недоступна.');
        }
        if (sql('SELECT id_purchase FROM purchases WHERE id_program = ? AND id_user = ?', [$id,$user['id_user']])->fetch()) {
            fail(422, 'Эта программа уже приобретена.');
        }
        $days = [];
        foreach (sql('SELECT day_number,id_exercise FROM program_exercises WHERE id_program = ? ORDER BY day_number,id_record', [$id]) as $row) {
            $days[(int) $row['day_number']][] = $row['id_exercise'];
        }
        if (!$days) {
            fail(422, 'В программе пока нет тренировочных дней.');
        }
        if ($start->modify('+' . (max(array_keys($days)) - 1) . ' days') > today()->modify('+2 years')) {
            fail(422, 'Выберите более раннюю дату начала, чтобы занятия поместились в календаре.');
        }
        sql('INSERT INTO purchases (id_user,id_program,amount,platform_commission) VALUES (?,?,?,ROUND(? * 0.15,2))',
            [$user['id_user'],$id,$program['price'],$program['price']]);
        foreach ($days as $day => $ids) {
            $suffix = ' · День ' . $day;
            $title = mb_substr($program['title'],0,160 - mb_strlen($suffix)) . $suffix;
            insert_workout((int) $user['id_user'],$id,$title,$program['category'],$program['intensity'],
                $start->modify('+' . ($day - 1) . ' days'),false,$ids);
        }
        $firstWorkout = $start->modify('+' . (min(array_keys($days)) - 1) . ' days');
        return ['message'=>'Покупка оформлена. Занятия добавлены в календарь.',
            'days'=>count($days), 'date'=>iso($firstWorkout)];
    });
});
