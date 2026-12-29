<?php
require __DIR__ . '/../includes/init.php';
// مدیر: سوابق پرداخت
$u = require_role('admin');

// فیلتر بر اساس وضعیت همراه صفحه‌بندی
$statuses = ['pending', 'paid', 'failed', 'refunded'];
$status = in_array(get('status'), $statuses, true) ? get('status') : '';
$w = $status !== '' ? 'WHERE p.Status = ?' : '';
$params = $status !== '' ? [$status] : [];
$pg = paginate((int) db_val("SELECT COUNT(*) FROM Payments p $w", $params), get_int('page', 1), 20);
$rows = db_all("SELECT p.*, o.OrderNumber FROM Payments p INNER JOIN Orders o ON o.OrderId = p.OrderId $w ORDER BY p.CreatedAt DESC, p.PaymentId DESC LIMIT 20 OFFSET " . (int) $pg['offset'], $params);
// جمع مبلغ هر وضعیت
$sum = array_column(db_all('SELECT Status, SUM(Amount) AS A FROM Payments GROUP BY Status'), 'A', 'Status');
panel_begin('admin', 'transactions', 'Transactions');
?>
<h1 class="h4 mb-3">Transactions</h1>
<div class="alert alert-info">No real payment gateway is connected yet. “Test” transactions are simulated and no money moves.</div>
<div class="stat-grid mb-4">
<?php /* کارت‌های خلاصه */ ?>
    <?php foreach (['paid' => 'bi-check2-circle', 'pending' => 'bi-hourglass-split', 'refunded' => 'bi-arrow-counterclockwise', 'failed' => 'bi-x-circle'] as $k => $icon) echo panel_stat($icon, money($sum[$k] ?? 0), ucfirst($k)); ?>
</div>
<div class="glass-card p-3 p-md-4">
    <form method="get" class="mb-3" style="max-width:220px"><select class="form-select" name="status" data-autosubmit aria-label="Status"><option value="">All transactions</option><?php foreach ($statuses as $st): ?><option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select></form>
    <?php if (!$rows) { echo empty_state('bi-credit-card', 'No transactions', 'Payments appear here when orders are placed.'); } else { ?>
<?php /* جدول تراکنش‌ها */ ?>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Date</th><th>Order</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= e(fmt_date($r['CreatedAt'], true)) ?></td><td><a href="<?= e(url('admin/orders.php?id=' . (int) $r['OrderId'])) ?>"><?= e($r['OrderNumber']) ?></a></td>
        <td><?= e($r['Method'] === 'test' ? 'Test (simulated)' : 'Pay on delivery') ?></td><td><?= e($r['TransactionRef'] ?? '—') ?></td><td><?= e(money($r['Amount'])) ?></td><td><?= e(ucfirst($r['Status'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?= pagination_html($pg, ['status' => $status]) ?>
    <?php } ?>
</div>
<?php panel_end();
