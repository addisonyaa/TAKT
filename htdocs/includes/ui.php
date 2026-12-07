<?php
declare(strict_types=1);

function icon(string $name, string $class = ''): string
{
    $paths = [
        'logo'=>'<path d="M4 14c2.2 0 2.2-5 4.4-5s2.2 8 4.4 8 2.2-11 4.4-11c1.7 0 1.8 4 3 4"/>',
        'home'=>'<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'calendar'=>'<rect x="3" y="5.5" width="18" height="15" rx="2.5"/><path d="M7.5 3v5m9-5v5M3 10h18m-13 4h2m4 0h2m-8 3h2"/>',
        'exercise'=>'<rect x="3" y="9" width="3" height="6" rx="1"/><rect x="6" y="6" width="3" height="12" rx="1"/><rect x="15" y="6" width="3" height="12" rx="1"/><rect x="18" y="9" width="3" height="6" rx="1"/><path d="M9 12h6"/>',
        'shop'=>'<path d="M5 8h14l1 12H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
        'user'=>'<circle cx="12" cy="8" r="3.3"/><path d="M5 20v-1a7 6 0 0 1 14 0v1"/>',
        'logout'=>'<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4m5-12 4 4-4 4m-5-4h9"/>',
        'search'=>'<circle cx="10.7" cy="10.7" r="6.2"/><path d="m16 16 4 4"/>',
        'arrow'=>'<path d="M5 12h14m-5-5 5 5-5 5"/>',
        'up'=>'<path d="M7 17 17 7M8 7h9v9"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'tick'=>'<path d="m5 12 4 4L19 6"/>',
        'left'=>'<path d="m15 6-6 6 6 6"/>',
        'right'=>'<path d="m9 6 6 6-6 6"/>',
        'close'=>'<path d="m6 6 12 12M18 6 6 18"/>',
        'spark'=>'<path d="M12 2.8c1.2 5.2 4 8 9.2 9.2-5.2 1.2-8 4-9.2 9.2C10.8 16 8 13.2 2.8 12 8 10.8 10.8 8 12 2.8Z"/>',
        'leaf'=>'<path d="M5 17C3 8 12 4 20 4c0 8-4 17-13 15m-3 2 10-10"/>',
        'chart'=>'<path d="M4 19h16M7 15v-4m5 4V5m5 10V8"/>',
        'target'=>'<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1"/>',
        'shield'=>'<path d="m12 3 7 3v5c0 4.3-2.4 7.7-7 10-4.6-2.3-7-5.7-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M19 5l-1.5 1.5m-11 11L5 19"/>',
        'bell'=>'<path d="M6 10a6 6 0 0 1 12 0c0 6 2 6 2 8H4c0-2 2-2 2-8m4 10a2 2 0 0 0 4 0"/>',
        'play'=>'<path d="M9 5v14l11-7Z"/>',
        'clock'=>'<circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/>',
        'trash'=>'<path d="M4 7h16m-11 0V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/>',
        'wave'=>'<path d="M3 13c3 0 3-5 6-5s3 8 6 8 3-5 6-5"/>',
    ];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function brand(string $url = 'index.php'): string
{
    return '<a class="brand" href="' . e($url) . '" aria-label="ТАКТ — главная"><span class="brand-mark">' . icon('logo') . '</span><span>ТАКТ<span class="brand-dot">.</span></span></a>';
}

function artwork(string $variant, string $class = ''): string
{
    static $counter = 0;
    $id = 'art-' . ++$counter;
    $colors = match ($variant) {
        'strength' => ['#bfe5d9','#439b88','#effff9','#267661'],
        'cardio' => ['#fbc9b5','#dc836d','#fff6e8','#bb6456'],
        'stretching' => ['#d9dbf6','#827fbe','#f8f5ff','#6f6da4'],
        'peach' => ['#ffdfc9','#df8e70','#fff5e8','#c97c65'],
        default => ['#d5f4e5','#5ab6a0','#f5fff4','#378779'],
    };
    [$light,$dark,$white,$ink] = $colors;
    $shapes = match ($variant) {
        'strength' => '<g transform="rotate(-28 218 123)"><rect x="122" y="108" width="174" height="30" rx="15" fill="url(#'.$id.'a)"/><rect x="118" y="78" width="39" height="90" rx="18" fill="url(#'.$id.'b)"/><rect x="144" y="65" width="43" height="116" rx="20" fill="url(#'.$id.'a)"/><rect x="248" y="65" width="43" height="116" rx="20" fill="url(#'.$id.'a)"/><rect x="277" y="78" width="39" height="90" rx="18" fill="url(#'.$id.'b)"/></g>',
        'cardio' => '<path d="M128 134c18-51 42-56 69-19s46 57 75 4 38-47 61-38" fill="none" stroke="url(#'.$id.'b)" stroke-width="33" stroke-linecap="round"/><path d="M128 127c18-51 42-56 69-19s46 57 75 4 38-47 61-38" fill="none" stroke="url(#'.$id.'a)" stroke-width="30" stroke-linecap="round"/>',
        'stretching' => '<path d="M140 150c-8-57 21-101 67-103 52-2 85 39 74 84-7 31-35 55-70 55" fill="none" stroke="url(#'.$id.'b)" stroke-width="35" stroke-linecap="round"/><path d="M157 153c-7-37 10-71 45-79 30-8 57 16 54 45-3 28-24 42-45 42" fill="none" stroke="url(#'.$id.'a)" stroke-width="27" stroke-linecap="round"/>',
        default => '<path d="M110 151c21-52 61-97 98-103 43-7 71 36 59 65-12 30-58 46-66 15s36-67 70-68c29-1 51 22 51 49 0 42-41 71-88 86" fill="none" stroke="url(#'.$id.'b)" stroke-width="38" stroke-linecap="round"/><path d="M110 143c21-52 61-97 98-103 43-7 71 36 59 65-12 30-58 46-66 15s36-67 70-68c29-1 51 22 51 49 0 42-41 71-88 86" fill="none" stroke="url(#'.$id.'a)" stroke-width="34" stroke-linecap="round"/>',
    };
    return '<svg class="art ' . e($class) . '" viewBox="0 0 390 235" fill="none" aria-hidden="true">'
        . '<defs><linearGradient id="'.$id.'a" x1="158" y1="44" x2="302" y2="175" gradientUnits="userSpaceOnUse"><stop stop-color="'.$white.'"/><stop offset=".48" stop-color="'.$light.'"/><stop offset="1" stop-color="'.$dark.'"/></linearGradient>'
        . '<linearGradient id="'.$id.'b" x1="128" y1="43" x2="290" y2="191" gradientUnits="userSpaceOnUse"><stop stop-color="'.$light.'"/><stop offset="1" stop-color="'.$ink.'"/></linearGradient></defs>'
        . '<circle cx="225" cy="118" r="105" fill="'.$white.'" fill-opacity=".32"/><circle cx="225" cy="118" r="105" stroke="'.$ink.'" stroke-opacity=".14"/><circle cx="225" cy="118" r="87" stroke="'.$ink.'" stroke-opacity=".15" stroke-dasharray="3 7"/>'
        . '<ellipse cx="230" cy="195" rx="95" ry="13" fill="'.$ink.'" opacity=".12"/><path d="M339 49v22m-11-11h22M85 104v14m-7-7h14" stroke="'.$ink.'" stroke-linecap="round" opacity=".58"/>'
        . '<circle cx="105" cy="186" r="4.5" fill="'.$dark.'"/><circle cx="312" cy="182" r="7" fill="'.$white.'"/><circle cx="145" cy="34" r="5" fill="'.$dark.'" opacity=".52"/>' . $shapes . '</svg>';
}

function options(array $choices, mixed $selected = ''): string
{
    $html = '';
    foreach ($choices as $value => $label) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

function navigation(array $user, string $class): void
{
    $links = match ($user['role']) {
        'trainer'=>[['trainer.php','home','Кабинет',''],['trainer.php','plus','Конструктор','#constructor'],['trainer.php','shop','Программы','#programs'],['trainer.php','play','Видео','#videos']],
        'admin'=>[['admin.php','shield','Модерация','#moderation'],['admin.php','exercise','Упражнения','#directory'],['admin.php','user','Пользователи','#users'],['admin.php','play','Видео','#video-library']],
        default=>[['dashboard.php','home','Обзор',''],['calendar.php','calendar','Календарь',''],['exercises.php','exercise','Упражнения',''],
            ['marketplace.php','shop','Программы',''],['profile.php','user','Профиль','']],
    };
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    echo '<nav class="' . e($class) . '" aria-label="Разделы">';
    foreach ($links as $index => [$file,$symbol,$label,$hash]) {
        $active = $file === $page && ($user['role'] === 'client' || $index === 0);
        echo '<a href="' . e($file . $hash) . '"' . ($active ? ' class="active" aria-current="page"' : '')
            . '>' . icon($symbol) . '<span>' . e($label) . '</span></a>';
    }
    echo '</nav>';
}

function heading(string $title, string $description, string $actions = ''): void
{
    echo '<header class="page-heading"><div><h1>' . e($title) . '</h1><p>' . e($description) . '</p></div>'
        . $actions . '</header>';
}

function empty_state(string $icon, string $title, string $text): void
{
    echo '<div class="empty-state"><span class="icon-box mint">' . icon($icon) . '</span><strong>'
        . e($title) . '</strong><p>' . e($text) . '</p></div>';
}

function action_form(string $endpoint, array $fields, string $label, string $class = 'secondary',
    string $symbol = '', string $confirm = ''): void
{
    echo '<form method="post" action="api/' . e($endpoint) . '.php" data-api'
        . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_input();
    foreach ($fields as $key => $value) {
        echo '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '">';
    }
    echo '<button class="button ' . e($class) . '" type="submit">' . ($symbol ? icon($symbol) : '')
        . e($label) . '</button></form>';
}

function dialog_close(): string
{
    return '<button type="button" class="icon-button close-dialog" data-close aria-label="Закрыть">' . icon('close') . '</button>';
}

function workout_list(array $items, array $workout): void
{
    if (!$items) {
        echo '<p class="muted">Список упражнений пуст.</p>';
        return;
    }
    echo '<div class="check-list">';
    foreach ($items as $item) {
        echo '<label class="check-row"><input type="checkbox" data-exercise-check data-workout="' . e($workout['id_workout'])
            . '" data-entry="' . e($item['id_entry']) . '"' . ($item['is_done'] ? ' checked' : '') . '><span><strong>'
            . e($item['title']) . '</strong><small>' . e($item['sets_reps']) . '</small></span></label>';
    }
    echo '</div>';
}

function recommendation_dialog(): void
{
    echo '<dialog id="adapt-dialog" aria-labelledby="adapt-dialog-title"><div class="dialog-head"><span class="icon-box peach">' . icon('spark') . '</span>'
        . dialog_close() . '</div><h2 id="adapt-dialog-title">Выбрать мягкую нагрузку?</h2><p class="muted" data-adapt-message></p>'
        . '<div class="dialog-actions"><button class="button primary" data-decision="adapt" type="button">Выбрать пилатес</button>'
        . '<button class="button secondary" data-decision="original" type="button">Оставить силовую</button></div></dialog>';
}

function profile_controls(array $record): void
{
    ?>
    <div class="form-grid">
        <label class="field">Имя<input name="name" required minlength="2" maxlength="120" value="<?= e($record['name'] ?? '') ?>" autocomplete="given-name" placeholder="Например, Анна"></label>
        <label class="field">Пол<select name="gender" required data-gender><?= options(GENDERS,$record['gender'] ?? 'female') ?></select></label>
        <label class="field">Дата рождения<input type="date" name="birth_date" required
            min="<?= e(iso(today()->modify('-101 years')->modify('+1 day'))) ?>" max="<?= e(iso(today()->modify('-18 years'))) ?>"
            value="<?= e($record['birth_date'] ?? '') ?>"></label>
        <label class="field">Рост, см<input type="number" name="height" required min="100" max="250" value="<?= e($record['height'] ?? '') ?>" placeholder="165"></label>
        <label class="field">Текущий вес, кг<input type="number" name="weight" required min="30" max="350" step="0.1" value="<?= e($record['weight'] ?? '') ?>" placeholder="62"></label>
        <label class="field">Целевой вес, кг<input type="number" name="target_weight" required min="30" max="350" step="0.1" value="<?= e($record['target_weight'] ?? '') ?>" placeholder="60"></label>
        <label class="field wide">Цель тренировок<select name="goal" required><?= options(GOALS,$record['goal'] ?? 'wellness') ?></select></label>
    </div>
    <fieldset class="cycle-fields<?= ($record['gender'] ?? 'female') === 'male' ? ' hidden' : '' ?>" data-cycle>
        <legend><?= icon('leaf') ?> Трекер цикла</legend>
        <p class="muted">Для демонстрации укажите вымышленную дату или оставьте поле пустым. Календарь покажет пример прогноза при заполнении.</p>
        <div class="form-grid">
            <label class="field">Начало последнего цикла<input type="date" name="cycle_start_date" max="<?= e(iso(today())) ?>" value="<?= e($record['cycle_start_date'] ?? '') ?>"></label>
            <label class="field">Длина цикла, дней<input type="number" name="cycle_length" required min="21" max="45" value="<?= e($record['cycle_length'] ?? 28) ?>"></label>
        </div>
    </fieldset>
    <?php
}

function status_pill(string $status): string
{
    $label = MODERATION[$status] ?? ['planned'=>'Запланирована','completed'=>'Выполнена'][$status];
    $color = match ($status) {
        'approved','completed' => 'mint',
        'pending','rejected' => 'peach',
        default => 'neutral',
    };
    return '<span class="pill ' . $color . '">' . e($label) . '</span>';
}
