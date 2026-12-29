<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];

// تغییر وضعیت سفارش
if (is_post()) {
    csrf_verify();
    $oid = post_int('order_id');
    $err = seller_set_order_status($u, $oid, post('status'), post('tracking'));
    flash($err ? 'danger' : 'success', $err ?? 'The order status was updated.');
    redirect('seller/orders.php?id=' . $oid);
}

// جزئیات یک سفارش
$id = get_int('id');
if ($id > 0) {
    $o = seller_order($sid, $id);                      // اگر سفارش کتابی از این فروشنده نداشته باشد null برمی‌گرداند
    if (!$o) {
        render_error_page(404, 'Order not found', 'This order does not contain any of your books.');
    }
    $next = allowed_next_statuses($o['Status']);
    panel_begin('seller', 'orders', 'Order ' . $o['OrderNumber']);
    ?>
<?php /* شماره و وضعیت سفارش */ ?>
    <div class="glass-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><h1 class="h4 mb-0"><?= e($o['OrderNumber']) ?></h1><?= order_status_badge($o['Status']) ?></div>
        <p class="text-secondary mb-0 mt-2">Placed <?= e(fmt_date($o['CreatedAt'], true)) ?></p>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
<?php /* کتاب‌های این فروشنده در سفارش */ ?>
            <div class="glass-card p-4 mb-4"><h5>Your books in this order</h5><hr>
                <div class="table-responsive"><table class="table panel-table"><thead><tr><th>Book</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead><tbody>
                <?php foreach ($o['items'] as $i): ?><tr><td><?= e($i['ProductTitle']) ?></td><td><?= (int) $i['Quantity'] ?></td><td><?= e(money($i['UnitPrice'])) ?></td><td><?= e(money($i['LineTotal'])) ?></td></tr><?php endforeach; ?>
                </tbody><tfoot><tr><th colspan="3" class="text-end">Your sales in this order</th><th><?= e(money($o['Amount'])) ?></th></tr></tfoot></table></div>
                <?php if ($o['TrackingCode']): ?><p class="mb-0">Tracking code: <strong><?= e($o['TrackingCode']) ?></strong></p><?php endif; ?>
            </div>
<?php /* آدرس ارسال */ ?>
            <div class="glass-card p-4"><h5>Ship to</h5><hr>
                <p class="mb-1"><strong><?= e($o['ShipFullName']) ?></strong> · <?= e($o['ShipPhone']) ?></p>
                <p class="mb-0"><?= e($o['ShipAddress']) ?>, <?= e($o['ShipCity']) ?>, <?= e($o['ShipCountry']) ?> <?= e($o['ShipPostalCode']) ?></p>
            </div>
        </div>
        <div class="col-lg-5">
<?php /* فرم تغییر وضعیت */ ?>
            <div class="glass-card p-4 mb-4"><h5>Update status</h5><hr>
                <?php if (!$next): ?><p class="text-secondary mb-0">This order is <?= e(strtolower(order_status_label($o['Status']))) ?>; no further changes are possible.</p>
                <?php else: ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['OrderId'] ?>">
                    <label class="form-label">Move to</label>
                    <select name="status" class="form-select mb-3" id="statusSel">
                        <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e(order_status_label($s)) ?></option><?php endforeach; ?>
                    </select>
                    <?php if (in_array('shipped', $next, true)): ?>
                        <label class="form-label">Tracking code (needed when shipping)</label>
                        <input name="tracking" class="form-control mb-3" maxlength="60" placeholder="e.g. TRK123456">
                    <?php endif; ?>
                    <button class="btn btn-primary w-100" data-confirm="Change the status of this order?">Update status</button>
                    <div class="form-text mt-2">Cancelling returns the books to your stock.</div>
                </form>
                <?php endif; ?>
            </div>
<?php /* تاریخچه‌ی وضعیت */ ?>
            <div class="glass-card p-4"><h5>History</h5><hr>
                <ul class="status-timeline">
                <?php foreach (array_reverse($o['history']) as $h): ?><li><strong><?= e(order_status_label($h['Status'])) ?></strong><br><small class="text-secondary"><?= e(fmt_date($h['CreatedAt'], true)) ?><?= $h['Note'] ? ' — ' . e($h['Note']) : '' ?></small></li><?php endforeach; ?>
                </ul></div>
        </div>
    </div>
    <a class="btn btn-link mt-3" href="<?= e(url('seller/orders.php')) ?>">&larr; All orders</a>
    <?php
    panel_end();
    exit;
}

// در غیر این صورت فهرست سفارش‌ها با فیلتر وضعیت
$status = isset(order_status_labels()[get('status')]) ? get('status') : '';
$pg = paginate(seller_orders_count($sid, $status), get_int('page', 1), 15);
$rows = seller_orders($sid, $status, $pg['offset'], 15);
panel_begin('seller', 'orders', 'Orders');
?>
<?php /* جدول سفارش‌ها */ ?>
<div class="glass-card p-4">
    <h1 class="h4">Orders</h1>
    <div class="d-flex flex-wrap gap-2 my-3">
        <a class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-primary' ?>" href="?">All</a>
        <?php foreach (order_status_labels() as $k => $l): ?><a class="btn btn-sm <?= $status === $k ? 'btn-primary' : 'btn-outline-primary' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?>
    </div><hr>
    <?php if (!$rows): ?><p class="text-secondary">No orders here yet.</p><?php else: ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Books</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $o): ?><tr><td><?= e($o['OrderNumber']) ?></td><td><?= e(fmt_date($o['CreatedAt'])) ?></td><td><?= e($o['ShipFullName']) ?></td><td><?= (int) $o['Items'] ?></td><td><?= e(money($o['Amount'])) ?></td><td><?= order_status_badge($o['Status']) ?></td>
        <td><a class="btn btn-sm btn-outline-primary" href="?id=<?= (int) $o['OrderId'] ?>">Open</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?= pagination_html($pg, ['status' => $status]) ?><?php endif; ?>
</div>
<?php panel_end();
