<?php
require __DIR__ . '/../htdocs/includes/functions.php';
$p = ['birth_date'=>today()->modify('-27 years')->format('Y-m-d'), 'weight'=>63.5, 'height'=>168, 'gender'=>'female', 'goal'=>'wellness', 'cycle_start_date'=>'2026-12-01', 'cycle_length'=>28];
function check(string $name, bool $ok): void { echo ($ok ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL; if (!$ok) exit(1); }
$m = metabolism($p);
check('BMR 1389', $m['bmr'] === 1389);
check('Daily calories 1910', $m['calories'] === 1910);
foreach ([1=>true,5=>true,6=>false,14=>false,23=>false,24=>true,28=>true,29=>true] as $day=>$expected) {
    $d = (new DateTimeImmutable('2026-12-01'))->modify('+' . ($day-1) . ' days');
    check('Adaptation day ' . $day, needs_adaptation($p, $d, 'strength', 'high') === $expected);
}
check('No adaptation for low pilates', !needs_adaptation($p, new DateTimeImmutable('2026-12-01'), 'pilates', 'low'));
$p['gender']='male';
check('BMR male 1555', metabolism($p)['bmr'] === 1555);
