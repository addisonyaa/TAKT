<?php
declare(strict_types=1);

function workouts_between(int $userId, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    return sql('SELECT w.*, COUNT(c.id_entry) AS total, COALESCE(SUM(c.is_done),0) AS done
        FROM calendar_workouts w LEFT JOIN calendar_exercises c ON c.id_workout = w.id_workout
        WHERE w.id_user = ? AND w.workout_date BETWEEN ? AND ?
        GROUP BY w.id_workout,w.id_user,w.id_program,w.title,w.category,w.intensity,w.workout_date,w.status,w.is_adapted
        ORDER BY w.workout_date, w.id_workout', [$userId,iso($start),iso($end)])->fetchAll();
}

function workout_items(array $workout): array
{
    $day = 0;
    if ($workout['id_program'] && !$workout['is_adapted'] && preg_match('/ · День (\d+)$/u', $workout['title'], $match)) {
        $day = (int) $match[1];
    }
    return sql('SELECT c.id_entry,c.is_done,e.title,e.equipment,
            COALESCE(p.sets_reps,e.sets_reps) AS sets_reps
        FROM calendar_exercises c
        JOIN exercises e ON e.id_exercise = c.id_exercise
        LEFT JOIN program_exercises p ON p.id_program = ? AND p.day_number = ? AND p.id_exercise = e.id_exercise
        WHERE c.id_workout = ? ORDER BY c.id_entry', [$workout['id_program'],$day,$workout['id_workout']])->fetchAll();
}

function lock_workout(int $workoutId, int $userId): array
{
    $workout = sql('SELECT * FROM calendar_workouts WHERE id_workout = ? AND id_user = ? FOR UPDATE',
        [$workoutId,$userId])->fetch();
    if (!$workout) {
        fail(404, 'Тренировка не найдена.');
    }
    return $workout;
}

function suggested_exercises(string $category, string $intensity, bool $exact = false): array
{
    $ids = sql('SELECT id_exercise, intensity FROM exercises WHERE category = ?
        ORDER BY (intensity = ?) DESC, id_exercise', [$category,$intensity])->fetchAll();
    $ranks = ['low'=>1,'medium'=>2,'high'=>3];
    $allowed = array_filter($ids, static fn(array $row): bool => $exact
        ? $row['intensity'] === $intensity
        : $ranks[$row['intensity']] <= $ranks[$intensity]);
    return array_column(array_slice($allowed,0,3), 'id_exercise');
}

function recovery_exercises(): array
{
    $ids = suggested_exercises('pilates', 'low', true);
    if (!$ids) {
        fail(422, 'В справочнике пока нет упражнений спокойного пилатеса.');
    }
    return $ids;
}

function attach_exercises(int $workoutId, array $ids): void
{
    foreach ($ids as $id) {
        sql('INSERT INTO calendar_exercises (id_workout,id_exercise) VALUES (?,?)', [$workoutId,$id]);
    }
}

function insert_workout(int $userId, ?int $programId, string $title, string $category, string $intensity,
    DateTimeImmutable $date, bool $adapted, array $ids): int
{
    sql('INSERT INTO calendar_workouts (id_user,id_program,title,category,intensity,workout_date,is_adapted)
        VALUES (?,?,?,?,?,?,?)', [$userId,$programId,$title,$category,$intensity,iso($date),(int) $adapted]);
    $id = (int) db()->lastInsertId();
    attach_exercises($id, $ids);
    return $id;
}

function refresh_demo_day(array $account): void
{
    if (!DEMO_MODE || $account['email'] !== 'client@takt.fit' || $account['role'] !== 'client') {
        return;
    }
    transaction(static function () use ($account): void {
        $id = (int) $account['id_user'];
        sql('SELECT id_user FROM users WHERE id_user = ? FOR UPDATE', [$id]);
        $currentDate = today();
        $demoTitle = 'Силовая на всё тело';
        $demoWorkout = sql('SELECT id_workout FROM calendar_workouts
            WHERE id_user = ? AND workout_date = ? AND (title = ? OR is_adapted = 1) LIMIT 1',
            [$id,iso($currentDate),$demoTitle])->fetchColumn();
        if ($demoWorkout) {
            return;
        }
        $ids = suggested_exercises('strength','high',true);
        if (!$ids) {
            return;
        }
        sql('UPDATE users SET gender = ?, cycle_start_date = ?, cycle_length = 28 WHERE id_user = ?',
            ['female',iso($currentDate),$id]);
        insert_workout($id,null,$demoTitle,'strength','high',$currentDate,false,$ids);
    });
}
