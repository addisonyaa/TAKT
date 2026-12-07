<?php
$videoNotice = $_SESSION['video_notice'] ?? null;
unset($_SESSION['video_notice']);
?>
<?php if ($videoNotice): ?>
    <p class="<?= $videoNotice['error'] ? 'form-error' : 'video-success' ?>" role="<?= $videoNotice['error'] ? 'alert' : 'status' ?>"><?= e($videoNotice['text']) ?></p>
<?php endif; ?>
<?php if ($publishedVideos): ?>
    <div class="admin-list video-list">
        <?php foreach ($publishedVideos as $video): ?>
            <article class="admin-row">
                <div><h3><?= e($video['title']) ?></h3><small><?= e($video['exercise_title']) ?></small></div>
                <a class="button secondary" href="<?= e(video_source($video)) ?>" target="_blank" rel="noopener">Открыть видео</a>
                <form method="post" action="exercise_video.php" data-confirm="Удалить ролик из справочника?">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_video" value="<?= e($video['id_video']) ?>">
                    <button class="button ghost danger" type="submit"><?= icon('trash') ?> Удалить</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="muted video-list">Загруженных видео пока нет.</p>
<?php endif; ?>
