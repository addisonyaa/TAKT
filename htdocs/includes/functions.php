<?php
declare(strict_types=1);

const CATEGORIES = ['strength'=>'Силовые','cardio'=>'Кардио','pilates'=>'Пилатес','stretching'=>'Растяжка'];
const INTENSITIES = ['low'=>'Низкая','medium'=>'Средняя','high'=>'Высокая'];
const GENDERS = ['female'=>'Женский','male'=>'Мужской'];
const ROLES = ['client'=>'Клиент','trainer'=>'Тренер','admin'=>'Администратор'];
const GOALS = ['weight_loss'=>'Снижение веса','hypertrophy'=>'Рост мышц','wellness'=>'Хорошее самочувствие'];
const MODERATION = ['pending'=>'На модерации','approved'=>'Одобрена','rejected'=>'Отклонена'];
const PHASES = ['menstrual'=>'Менструальная','follicular'=>'Фолликулярная','ovulation'=>'Овуляция','luteal'=>'Лютеиновая'];
const WEEKDAYS = ['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
const MONTHS = [1=>'Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
const MONTHS_GENITIVE = [1=>'января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
const DAY_NAMES = ['Понедельник','Вторник','Среда','Четверг','Пятница','Суббота','Воскресенье'];

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function today(): DateTimeImmutable
{
    return new DateTimeImmutable('today');
}

function iso(DateTimeImmutable $date): string
{
    return $date->format('Y-m-d');
}

function date_value(mixed $value): ?DateTimeImmutable
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && iso($date) === $value ? $date : null;
}

function day_label(DateTimeImmutable $date): string
{
    return $date->format('j') . ' ' . MONTHS_GENITIVE[(int) $date->format('n')];
}

function number_ru(float|int|string $value, int $decimals = 0): string
{
    return number_format((float) $value, $decimals, ',', ' ');
}

function money(float|int|string $value): string
{
    $amount = (float) $value;
    return number_ru($amount, floor($amount) === $amount ? 0 : 2) . ' ₽';
}

function plural(int $value, array $forms): string
{
    $lastTwo = $value % 100;
    $last = $value % 10;
    return $forms[$lastTwo >= 11 && $lastTwo <= 14 ? 2 : ($last === 1 ? 0 : ($last >= 2 && $last <= 4 ? 1 : 2))];
}

function age(DateTimeImmutable $birth): int
{
    return $birth->diff(today())->y;
}

function metabolism(array $profile): array
{
    $years = age(date_value($profile['birth_date']));
    $bmr = 10 * (float) $profile['weight'] + 6.25 * (int) $profile['height'] - 5 * $years
        + ($profile['gender'] === 'male' ? 5 : -161);
    $adjustment = ['weight_loss'=>-0.10, 'hypertrophy'=>0.10, 'wellness'=>0.0][$profile['goal']];
    return ['age'=>$years, 'bmr'=>(int) round($bmr), 'calories'=>(int) round($bmr * 1.375 * (1 + $adjustment))];
}

function cycle_phase(array $profile, DateTimeImmutable $date): ?array
{
    $start = date_value($profile['cycle_start_date'] ?? null);
    if (($profile['gender'] ?? null) !== 'female' || !$start || $date < $start) {
        return null;
    }
    $length = (int) $profile['cycle_length'];
    $day = ($start->diff($date)->days % $length) + 1;
    $ovulation = max(8, $length - 14);
    $phase = match (true) {
        $day <= 5 => 'menstrual',
        $day < $ovulation - 1 => 'follicular',
        $day <= $ovulation + 1 => 'ovulation',
        default => 'luteal',
    };
    return ['day'=>$day, 'phase'=>$phase, 'low_energy'=>$phase === 'menstrual' || $day > $length - 5];
}

function needs_adaptation(array $profile, DateTimeImmutable $date, string $category, string $intensity): bool
{
    return $category === 'strength' && $intensity === 'high' && (cycle_phase($profile, $date)['low_energy'] ?? false);
}

function profile_recommendation(array $profile): string
{
    return match ($profile['goal']) {
        'weight_loss' => 'Кардио',
        'hypertrophy' => 'Силовые',
        default => 'Пилатес и растяжка',
    };
}

final class RequestError extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}

function fail(int $status, string $message): never
{
    throw new RequestError($status, $message);
}

function clean_field(array $data, string $key): string
{
    $value = $data[$key] ?? '';
    return is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';
}

function text_field(array $data, string $key, string $label, int $min, int $max): string
{
    $value = clean_field($data, $key);
    $length = mb_strlen($value);
    if ($length < $min || $length > $max) {
        fail(422, "Проверьте поле «{$label}»: от {$min} до {$max} символов.");
    }
    return $value;
}

function choice_field(array $data, string $key, array $choices, string $label): string
{
    $value = clean_field($data, $key);
    if (!array_key_exists($value, $choices)) {
        fail(422, "Выберите корректное значение в поле «{$label}».");
    }
    return $value;
}

function int_field(array $data, string $key, string $label, int $min = 1, int $max = 2147483647): int
{
    $value = filter_var(clean_field($data, $key), FILTER_VALIDATE_INT, ['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($value === false) {
        fail(422, "Проверьте целое число в поле «{$label}».");
    }
    return $value;
}

function decimal_field(array $data, string $key, string $label, float $min, float $max, int $places): string
{
    $value = str_replace(',', '.', clean_field($data, $key));
    if (!preg_match('/^\d+(?:\.\d{1,' . $places . '})?$/D', $value) || (float) $value < $min || (float) $value > $max) {
        fail(422, "Проверьте число в поле «{$label}».");
    }
    return $value;
}

function workout_date(array $data, string $key = 'workout_date'): DateTimeImmutable
{
    $date = date_value(clean_field($data, $key));
    if (!$date || $date < today()->modify('-1 year') || $date > today()->modify('+2 years')) {
        fail(422, 'Укажите дату в пределах года назад и двух лет вперёд.');
    }
    return $date;
}

function profile_fields(array $data): array
{
    $birth = date_value(clean_field($data, 'birth_date'));
    if (!$birth || $birth >= today() || age($birth) < 18 || age($birth) > 100) {
        fail(422, 'Проверьте дату рождения. Допустимый возраст — от 18 до 100 лет.');
    }
    $gender = choice_field($data, 'gender', GENDERS, 'Пол');
    $cycleStart = null;
    $cycleLength = 28;
    if ($gender === 'female') {
        $cycleLength = int_field($data, 'cycle_length', 'Длина цикла', 21, 45);
        $cycleText = clean_field($data, 'cycle_start_date');
        if ($cycleText !== '') {
            $cycleStart = date_value($cycleText);
            if (!$cycleStart || $cycleStart > today() || $cycleStart < $birth) {
                fail(422, 'Проверьте дату начала цикла. Она должна быть не позже сегодняшнего дня.');
            }
        }
    }
    return [
        'name'=>text_field($data, 'name', 'Имя', 2, 120),
        'gender'=>$gender, 'birth_date'=>iso($birth),
        'height'=>int_field($data, 'height', 'Рост', 100, 250),
        'weight'=>decimal_field($data, 'weight', 'Вес', 30, 350, 1),
        'target_weight'=>decimal_field($data, 'target_weight', 'Целевой вес', 30, 350, 1),
        'goal'=>choice_field($data, 'goal', GOALS, 'Цель тренировок'),
        'cycle_start_date'=>$cycleStart ? iso($cycleStart) : null, 'cycle_length'=>$cycleLength,
    ];
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
