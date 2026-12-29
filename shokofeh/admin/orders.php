<?php
require __DIR__ . '/../includes/init.php';
// مدیر: همه‌ی سفارش‌ها
$u = require_role('admin');

// تغییر وضعیت بخش یک فروشنده از سفارش
if (is_post()) {
    csrf_verify();
    $oid = post_int('order_id');
    // مدیر روی بخش یک فروشنده از سفارش عمل می‌کند، با همان قوانین خود فروشنده
    $seller = db_one('SELECT SellerId, ShopName FROM Sellers WHERE SellerId = ?', [post_int('seller_id')]);
    $err = $seller ? seller_set_order_status($seller + ['UserId' => $u['UserId']], $oid, post('status'), post('tracking')) : 'Seller not found.';
    flash($err ? 'danger' : 'success', $err ?? 'The order status was updated.');
    redirect('admin/orders.php?id=' . $oid);
}

// نمای یک سفارش
$id = get_int('id');
if ($id > 0) {
    // خواندن سفارش، اقلام به تفکیک فروشنده، پرداخت و تاریخچه
    $o = db_one('SELECT o.*, us.Email FROM Orders o INNER JOIN Users us ON us.UserId = o.UserId WHERE o.OrderId = ?', [$id]);
    if (!$o) {
        render_error_page(404, 'Order not found', 'This order does not exist.');
    }
    $groups = [];
    foreach (db_all('SELECT oi.*, s.ShopName FROM OrderItems oi INNER JOIN Sellers s ON s.SellerId = oi.SellerId WHERE oi.OrderId = ? ORDER BY oi.OrderItemId', [$id]) as $i) {
        $groups[(int) $i['SellerId']][] = $i;
    }
    $pay = db_one('SELECT * FROM Payments WHERE OrderId = ? ORDER BY PaymentId DESC LIMIT 1', [$id]);
    $history = db_all('SELECT Status, Note, CreatedAt FROM OrderStatusHistory WHERE OrderId = ? ORDER BY CreatedAt DESC, HistoryId DESC', [$id]);
    panel_begin('admin', 'orders', 'Order ' . $o['OrderNumber']);
    ?>
<?php /* خلاصه‌ی سفارش و آدرس ارسال */ ?>
    <div class="glass-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><h1 class="h4 mb-0"><?= e($o['OrderNumber']) ?></h1><?= order_status_badge($o['Status']) ?></div>
        <p class="mb-1 mt-2 text-secondary"><?= e(fmt_date($o['CreatedAt'], true)) ?> · <?= e($o['Email']) ?></p>
        <p class="mb-1"><strong><?= e($o['ShipFullName']) ?></strong> · <?= e($o['ShipPhone']) ?> — <?= e($o['ShipAddress']) ?>, <?= e($o['ShipCity']) ?>, <?= e($o['ShipCountry']) ?> <?= e($o['ShipPostalCode']) ?></p>
        <p class="mb-0">Total <strong><?= e(money($o['TotalAmount'])) ?></strong><?php if ($pay): ?> · <?= e($pay['Method'] === 'test' ? 'Test payment (simulated)' : 'Pay on delivery') ?>: <?= e($pay['Status']) ?><?php endif; ?></p>
    </div>
<?php /* برای هر فروشنده یک کارت با فرم تغییر وضعیت */ ?>
    <?php foreach ($groups as $sid => $items): $status = $items[0]['Status']; $next = allowed_next_statuses($status); ?>
    <div class="glass-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2"><h2 class="h5 mb-0"><?= e($items[0]['ShopName']) ?></h2><?= order_status_badge($status) ?></div>
        <div class="table-responsive"><table class="table"><thead><tr><th>Book</th><th>Qty</th><th>Total</th></tr></thead><tbody>
            <?php foreach ($items as $i): ?><tr><td><?= e($i['ProductTitle']) ?></td><td><?= (int) $i['Quantity'] ?></td><td><?= e(money($i['LineTotal'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <?php if ($items[0]['TrackingCode']): ?><p class="small">Tracking code: <strong><?= e($items[0]['TrackingCode']) ?></strong></p><?php endif; ?>
        <?php if ($next): ?>
        <form method="post" class="row g-2 m-0"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $id ?>"><input type="hidden" name="seller_id" value="<?= $sid ?>">
            <div class="col-md-4"><select name="status" class="form-select" aria-label="New status"><?php foreach ($next as $st): ?><option value="<?= e($st) ?>"><?= e(order_status_label($st)) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-5"><input name="tracking" class="form-control" maxlength="60" placeholder="Tracking code (when shipping)" aria-label="Tracking code"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100" data-confirm="Change the status of this order?">Update</button></div>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
<?php /* تاریخچه‌ی وضعیت */ ?>
    <div class="glass-card p-3 p-md-4"><h2 class="h5">History</h2><ul class="status-timeline">
        <?php foreach ($history as $h): ?><li><strong><?= e(order_status_label($h['Status'])) ?></strong><br><small class="text-secondary"><?= e(fmt_date($h['CreatedAt'], true)) ?><?= $h['Note'] ? ' — ' . e($h['Note']) : '' ?></small></li><?php endforeach; ?>
    </ul></div>
    <a class="btn btn-link mt-2" href="<?= e(url('admin/orders.php')) ?>">&larr; All orders</a>
    <?php
    panel_end();
    exit;
}

// فهرست سفارش‌ها با جستجو و فیلتر وضعیت
$status = isset(order_status_labels()[get('status')]) ? get('status') : '';
$q = mb_substr(get('q'), 0, 60);
$where = ['1 = 1']; $params = [];
if ($status !== '') { $where[] = 'o.Status = ?'; $params[] = $status; }
if ($q !== '') { $like = '%' . like_escape($q) . '%'; $where[] = '(o.OrderNumber LIKE ? OR o.ShipFullName LIKE ? OR us.Email LIKE ?)'; array_push($params, $like, $like, $like); }
$from = 'FROM Orders o INNER JOIN Users us ON us.UserId = o.UserId WHERE ' . implode(' AND ', $where);
$pg = paginate((int) db_val("SELECT COUNT(*) $from", $params), get_int('page', 1), 15);
$rows = db_all("SELECT o.OrderId, o.OrderNumber, o.CreatedAt, o.ShipFullName, o.TotalAmount, o.Status $from ORDER BY o.CreatedAt DESC, o.OrderId DESC LIMIT 15 OFFSET " . (int) $pg['offset'], $params);
panel_begin('admin', 'orders', 'Orders');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-3">Orders</h1>
<?php /* فرم فیلتر */ ?>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Order number, name or email" aria-label="Search"></div>
        <div class="col-md-4"><select class="form-select" name="status" aria-label="Status"><option value="">Any status</option><?php foreach (order_status_labels() as $k => $l): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>
    <?php if (!$rows) { echo empty_state('bi-bag', 'No orders found', 'Try another search.'); } else { ?>
<?php /* جدول سفارش‌ها و صفحه‌بندی */ ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $o): ?><tr><td><?= e($o['OrderNumber']) ?></td><td><?= e(fmt_date($o['CreatedAt'])) ?></td><td><?= e($o['ShipFullName']) ?></td><td><?= e(money($o['TotalAmount'])) ?></td><td><?= order_status_badge($o['Status']) ?></td>
        <td><a class="btn btn-sm btn-outline-primary" href="?id=<?= (int) $o['OrderId'] ?>">Open</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?= pagination_html($pg, ['q' => $q, 'status' => $status]) ?>
    <?php } ?>
</div>
<?php panel_end();
