<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

api_input('client', static function (array $data, array $user): array {
    $profile = profile_fields($data);
    sql('UPDATE users SET name = ?, gender = ?, birth_date = ?, height = ?, weight = ?, target_weight = ?,
        goal = ?, cycle_start_date = ?, cycle_length = ? WHERE id_user = ?',
        [...array_values($profile),$user['id_user']]);
    return ['message'=>'Профиль сохранён.', 'metrics'=>metabolism($profile)];
});
