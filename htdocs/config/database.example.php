<?php
declare(strict_types=1);

// InfinityFree: скопируйте хост, полное имя базы и пользователя из MySQL Databases.
// Open Server Panel: укажите хост (и при необходимости порт) активного модуля MySQL.
const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'takt';
const DB_USER = 'your_db_user';
const DB_PASS = 'your_db_password';

// Включает подсказки для базы из seed.sql. Для публичной эксплуатации отключите.
const DEMO_MODE = true;
const APP_TIMEZONE = 'Europe/Moscow';

function db(): PDO
{
    static $connection;
    if (!$connection) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $connection = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $connection;
}

function sql(string $query, array $values = []): PDOStatement
{
    $statement = db()->prepare($query);
    $statement->execute($values);
    return $statement;
}

function transaction(callable $action): mixed
{
    $database = db();
    $database->beginTransaction();
    try {
        $result = $action();
        $database->commit();
        return $result;
    } catch (Throwable $error) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        throw $error;
    }
}
