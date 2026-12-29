<?php
/** صفحه‌ی اعلان‌ها، مشترک بین همه‌ی پنل‌ها. متغیر ‎$role لازم است. */
// فقط نقش مشخص‌شده این صفحه را می‌بیند
$u = require_role($role);
// علامت خوانده‌شده برای یک یا همه‌ی اعلان‌ها
if (is_post()) {
    csrf_verify();
    if (post('action') === 'read_all') {
        db_exec('UPDATE Notifications SET IsRead = 1 WHERE UserId = ?', [$u['UserId']]);
    } elseif (post('action') === 'read') {
        db_exec('UPDATE Notifications SET IsRead = 1 WHERE UserId = ? AND NotificationId = ?', [$u['UserId'], post_int('id')]);
    }
    redirect($role . '/notifications.php');
}
// خواندن یک صفحه از اعلان‌ها
$pg = paginate((int) db_val('SELECT COUNT(*) FROM Notifications WHERE UserId = ?', [$u['UserId']]), get_int('page', 1), 15);
$off = (int) $pg['offset'];
$list = db_all("SELECT * FROM Notifications WHERE UserId = ? ORDER BY CreatedAt DESC, NotificationId DESC LIMIT 15 OFFSET $off", [$u['UserId']]);
panel_begin($role, 'notifications', 'Notifications');
?>
<?php /* فهرست اعلان‌ها */ ?>
<div class="glass-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h1 class="h4 mb-0">Notifications</h1>
        <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-sm btn-outline-primary">Mark all as read</button></form></div>
    <?php if (!$list) echo empty_state('bi-bell', 'No notifications', 'Order updates and alerts will appear here.'); ?>
    <?php foreach ($list as $n): $unread = !(int) $n['IsRead']; ?>
        <div class="row-item d-flex justify-content-between align-items-start gap-2<?= $unread ? ' unread' : '' ?>">
            <div class="min-w-0">
                <strong><?= e($n['Title']) ?></strong><?= $unread ? ' <span class="badge bg-primary">New</span>' : '' ?>
                <div class="text-secondary small"><?= e($n['Body']) ?></div>
                <small class="text-muted"><?= e(fmt_date($n['CreatedAt'], true)) ?></small>
                <?php if ($n['Link']): ?> · <a class="small" href="<?= e(url(safe_next($n['Link']))) ?>">Open</a><?php endif; ?>
            </div>
            <?php if ($unread): ?>
                <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int) $n['NotificationId'] ?>"><button class="btn btn-sm btn-link text-nowrap">Mark read</button></form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?= pagination_html($pg) ?>
</div>
<?php panel_end();
