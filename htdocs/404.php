<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
define('ERROR_ASSET_BASE', '/');
render_error(404, 'Эта страница не найдена.');
