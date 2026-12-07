<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('trainer', static function (array $data, array $user): array {
    $title = text_field($data,'title','Название',3,160);
    $description = text_field($data,'description','Описание',10,2500);
    $category = choice_field($data,'category',CATEGORIES,'Категория');
    $intensity = choice_field($data,'intensity',INTENSITIES,'Интенсивность');
    $duration = int_field($data,'duration_days','Длительность',1,365);
    $price = decimal_field($data,'price','Цена',0,99999999.99,2);
    $color = clean_field($data,'cover_color');
    if (!preg_match('/^#[a-f0-9]{6}$/iD', $color)) {
        fail(422, 'Проверьте цвет обложки.');
    }
    $rows = $data['items'] ?? null;
    if (!is_array($rows) || count($rows) < 1 || count($rows) > 120) {
        fail(422, 'Добавьте от 1 до 120 упражнений в расписание.');
    }
    $items = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            fail(400, 'Проверьте формат расписания.');
        }
        $day = int_field($row,'day_number','День программы',1,$duration);
        $exercise = int_field($row,'id_exercise','Упражнение');
        $key = $day . ':' . $exercise;
        if (isset($items[$key])) {
            fail(422, 'В одном дне упражнение можно указать один раз.');
        }
        $items[$key] = [$exercise,$day,text_field($row,'sets_reps','Подходы и повторы',1,100)];
    }

    return transaction(static function () use ($user,$title,$description,$category,$intensity,$duration,$price,$color,$items): array {
        sql('INSERT INTO programs (id_author,title,description,category,intensity,duration_days,price,cover_color)
            VALUES (?,?,?,?,?,?,?,?)', [$user['id_user'],$title,$description,$category,$intensity,$duration,$price,$color]);
        $id = (int) db()->lastInsertId();
        foreach ($items as $item) {
            if (!sql('SELECT id_exercise FROM exercises WHERE id_exercise = ? LOCK IN SHARE MODE', [$item[0]])->fetch()) {
                fail(404, 'Одно из упражнений удалено. Обновите страницу и проверьте расписание.');
            }
            sql('INSERT INTO program_exercises (id_program,id_exercise,day_number,sets_reps) VALUES (?,?,?,?)', [$id,...$item]);
        }
        return ['message'=>'Программа отправлена на модерацию.', 'id_program'=>$id];
    });
});
