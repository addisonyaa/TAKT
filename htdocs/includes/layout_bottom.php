    </main>
    <footer class="<?= !empty($appUser) ? 'app-footer' : 'public-footer' ?> footer-links">
        <span>ТАКТ · Фитнес-планировщик</span>
        <div><a href="privacy.php">Политика обработки данных</a><button class="text-link" data-cookie-open type="button">Настройки cookie</button></div>
    </footer>
<?php if (!empty($appUser)): ?>
    </div>
    <?php navigation($appUser, 'mobile-nav'); ?>
<?php endif; ?>
<?php if (($appUser['role'] ?? '') === 'client'): ?>
    <dialog id="reminder-dialog" aria-labelledby="reminder-title">
        <div class="dialog-head"><span class="icon-box mint"><?= icon('bell') ?></span><?= dialog_close() ?></div>
        <h2 id="reminder-title">Напоминания</h2>
        <p class="muted">Запланированные тренировки на сегодня и завтра.</p>
        <p data-reminder-status role="status" class="muted">Загружаем напоминания…</p>
        <ul class="reminder-list" data-reminder-items hidden></ul>
        <div class="dialog-actions"><button class="button secondary" type="button" data-reminder-read hidden>Отметить все прочитанными</button></div>
    </dialog>
<?php endif; ?>
<aside class="cookie-panel" data-cookie-panel aria-labelledby="cookie-title" hidden>
    <span class="icon-box mint"><?= icon('shield') ?></span>
    <div>
        <h2 id="cookie-title">Файлы cookie</h2>
        <p>Обязательные cookie нужны для входа. Дополнительные запоминают выбранную категорию в справочнике упражнений.</p>
        <div class="button-row">
            <button class="button primary" type="button" data-cookie-choice="all">Разрешить все</button>
            <button class="button secondary" type="button" data-cookie-choice="essential">Только необходимые</button>
            <a class="text-link" href="privacy.php#cookies">Подробнее</a>
        </div>
    </div>
</aside>
<div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
