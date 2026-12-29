<?php
require __DIR__ . '/../includes/init.php';
// مدیر: پیام‌های تماس و عضویت خبرنامه
$u = require_role('admin');

// حذف یا علامت خوانده‌شده
if (is_post()) {
    csrf_verify();
    $mid = post_int('id');
    if (post('action') === 'delete') db_exec('DELETE FROM Messages WHERE MessageId = ?', [$mid]);
    else db_exec('UPDATE Messages SET IsRead = 1 WHERE MessageId = ?', [$mid]);
    redirect('admin/messages.php');
}
// خواندن یک صفحه از پیام‌ها
$pg = paginate((int) db_val('SELECT COUNT(*) FROM Messages'), get_int('page', 1), 15);
$rows = db_all('SELECT * FROM Messages ORDER BY CreatedAt DESC, MessageId DESC LIMIT 15 OFFSET ' . (int) $pg['offset']);
panel_begin('admin', 'messages', 'Messages');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-3">Messages</h1>
    <?php if (!$rows) echo empty_state('bi-envelope', 'No messages', 'Contact-form messages and newsletter sign-ups appear here.'); ?>
<?php /* فهرست پیام‌ها با دکمه‌های عملیات */ ?>
    <?php foreach ($rows as $m): $unread = !(int) $m['IsRead']; ?>
        <div class="row-item<?= $unread ? ' unread' : '' ?>">
            <strong><?= e($m['Subject']) ?></strong><?= $unread ? ' <span class="badge bg-primary">New</span>' : '' ?>
            <div class="small text-secondary"><?= e($m['Name']) ?> · <a href="mailto:<?= e($m['Email']) ?>"><?= e($m['Email']) ?></a> · <?= e(fmt_date($m['CreatedAt'], true)) ?></div>
            <p class="mb-2 mt-1 text-break"><?= nl2br(e($m['Body'])) ?></p>
            <div class="d-flex gap-2">
                <?php if ($unread): ?><form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['MessageId'] ?>"><button class="btn btn-sm btn-outline-primary">Mark read</button></form><?php endif; ?>
                <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['MessageId'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this message?">Delete</button></form>
            </div>
        </div>
    <?php endforeach; ?>
    <?= pagination_html($pg) ?>
</div>
<?php panel_end();
