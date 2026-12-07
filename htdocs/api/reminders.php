<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

$start = today();
$end = $start->modify('+1 day');
$queryValues = [iso($start), iso($end)];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    api_input('client', static function (array $data, array $user) use ($queryValues): array {
        sql("INSERT INTO workout_reminder_reads (id_workout, read_at_utc)
            SELECT id_workout, UTC_TIMESTAMP() FROM calendar_workouts
            WHERE id_user = ? AND workout_date BETWEEN ? AND ? AND status = 'planned'
            ON DUPLICATE KEY UPDATE read_at_utc = workout_reminder_reads.read_at_utc",
            [$user['id_user'], ...$queryValues]);
        return [];
    });
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET, POST');
    json_response(['ok'=>false, 'message'=>'Допустимы запросы GET и POST.'], 405);
}
$user = require_role('client');
$rows = sql("SELECT w.id_workout, w.title, w.workout_date, (r.id_workout IS NULL) AS unread
    FROM calendar_workouts w
    LEFT JOIN workout_reminder_reads r ON r.id_workout = w.id_workout
    WHERE w.id_user = ? AND w.workout_date BETWEEN ? AND ? AND w.status = 'planned'
    ORDER BY w.workout_date, w.id_workout", [$user['id_user'], ...$queryValues])->fetchAll();
json_response(['ok'=>true, 'reminders'=>array_map(static function (array $row) use ($queryValues): array {
    return [
        'title'=>$row['title'],
        'label'=>$row['workout_date'] === $queryValues[0] ? 'Сегодня' : 'Завтра',
        'url'=>'calendar.php?date=' . $row['workout_date'] . '#workout-' . $row['id_workout'],
        'unread'=>(bool) $row['unread'],
    ];
}, $rows)]);
