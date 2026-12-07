<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('admin', static function (array $data, array $user): array {
    $action = choice_field($data,'action',[
        'moderate'=>true,'create_exercise'=>true,'delete_exercise'=>true,'block_user'=>true,
    ],'Действие');
    switch ($action) {
        case 'moderate':
            $id = int_field($data,'id_program','Программа');
            $target = choice_field($data,'status',MODERATION,'Статус модерации');
            transaction(static function () use ($id,$target): void {
                $previous = sql('SELECT moderation_status FROM programs WHERE id_program = ? FOR UPDATE', [$id])->fetchColumn();
                if ($previous === false) {
                    fail(404, 'Программа не найдена.');
                }
                if ($target === 'pending' && $previous !== 'approved') {
                    fail(422, 'Снять с витрины можно опубликованную программу.');
                }
                sql('UPDATE programs SET moderation_status = ? WHERE id_program = ?', [$target,$id]);
            });
            return ['message'=>'Статус программы обновлён.'];
        case 'create_exercise':
            sql('INSERT INTO exercises (title,muscle_group,category,intensity,equipment,description,sets_reps)
                VALUES (?,?,?,?,?,?,?)', [
                text_field($data,'title','Название',2,150),
                text_field($data,'muscle_group','Мышцы',2,80),
                choice_field($data,'category',CATEGORIES,'Категория'),
                choice_field($data,'intensity',INTENSITIES,'Интенсивность'),
                text_field($data,'equipment','Инвентарь',2,100),
                text_field($data,'description','Описание',5,1500),
                text_field($data,'sets_reps','Подходы и повторы',1,100),
            ]);
            return ['message'=>'Упражнение добавлено в справочник.'];
        case 'delete_exercise':
            $id = int_field($data,'id_exercise','Упражнение');
            try {
                transaction(static function () use ($id): void {
                    if (!sql('SELECT id_exercise FROM exercises WHERE id_exercise = ? FOR UPDATE', [$id])->fetchColumn()) {
                        fail(404, 'Упражнение не найдено.');
                    }
                    sql('DELETE FROM exercise_videos WHERE id_exercise = ? AND id_uploader IS NULL', [$id]);
                    sql('DELETE FROM exercises WHERE id_exercise = ?', [$id]);
                });
            } catch (PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) === 1451) {
                    fail(422, 'Упражнение используется в программе или календаре. Сначала удалите связанные записи. Если у упражнения есть видео, проверьте раздел «Видео тренеров».');
                }
                throw $error;
            }
            return ['message'=>'Упражнение удалено.'];
        case 'block_user':
            $id = int_field($data,'id_user','Пользователь');
            $blocked = int_field($data,'is_blocked','Блокировка',0,1);
            if ($id === (int) $user['id_user']) {
                fail(422, 'Нельзя заблокировать собственный аккаунт.');
            }
            if (!sql('SELECT id_user FROM users WHERE id_user = ?', [$id])->fetch()) {
                fail(404, 'Пользователь не найден.');
            }
            sql('UPDATE users SET is_blocked = ? WHERE id_user = ?', [$blocked,$id]);
            return ['message'=>$blocked ? 'Пользователь заблокирован.' : 'Пользователь разблокирован.'];
    }
});
