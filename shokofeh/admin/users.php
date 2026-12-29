<?php
require __DIR__ . '/../includes/init.php';
// مدیر: مدیریت کاربران
$u = require_role('admin');

$errors = [];
if (is_post()) {
    csrf_verify();
    // فعال یا غیرفعال کردن حساب
    if (post('action') === 'toggle') {
        $uid = post_int('user_id');
        if ($uid === $u['UserId']) {
            flash('danger', 'You cannot disable your own account.');
        // تغییر وضعیت و خروج کاربر از همه‌جا
        } elseif (db_exec('UPDATE Users SET IsActive = 1 - IsActive, FailedLoginCount = 0, LockedUntil = NULL, UpdatedAt = NOW() WHERE UserId = ?', [$uid])) {
            revoke_sessions($uid);              // کاربر فورا از همه‌جا خارج می‌شود
            flash('success', 'The account status was changed.');
        }
        redirect('admin/users.php');
    }
    // ساخت مدیر دیگر
    if (post('action') === 'create_admin') {
        $first = post('first_name'); $last = post('last_name'); $email = strtolower(post('email'));
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!v_len($first, 2, 60)) $errors['first_name'] = 'First name must be 2-60 characters.';
        if (!v_len($last, 2, 60)) $errors['last_name'] = 'Last name must be 2-60 characters.';
        if (!v_email($email) || db_val('SELECT 1 FROM Users WHERE Email = ?', [$email])) $errors['email'] = 'Enter an email that is not in use.';
        if ($msg = v_password($pass)) $errors['password'] = $msg;
        // رمز مدیر فعلی لازم است
        if (!password_verify(is_string($_POST['my_password'] ?? null) ? $_POST['my_password'] : '', (string) db_val('SELECT PasswordHash FROM Users WHERE UserId = ?', [$u['UserId']]))) {
            $errors['my_password'] = 'Your password is incorrect.';
        }
        if (!$errors) {
            db_insert('INSERT INTO Users (RoleId, FirstName, LastName, Email, PasswordHash) VALUES (3, ?, ?, ?, ?)', [$first, $last, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Administrator created.');
            redirect('admin/users.php');
        }
    }
}
// جستجو و صفحه‌بندی
$q = mb_substr(get('q'), 0, 80);
$where = '1 = 1'; $params = [];
if ($q !== '') { $like = '%' . like_escape($q) . '%'; $where = '(us.Email LIKE ? OR us.FirstName LIKE ? OR us.LastName LIKE ?)'; $params = [$like, $like, $like]; }
$pg = paginate((int) db_val("SELECT COUNT(*) FROM Users us WHERE $where", $params), get_int('page', 1), 20);
$rows = db_all("SELECT us.UserId, us.FirstName, us.LastName, us.Email, us.IsActive, us.CreatedAt, us.LastLoginAt, r.RoleName FROM Users us INNER JOIN UserRoles r ON r.RoleId = us.RoleId WHERE $where ORDER BY us.UserId DESC LIMIT 20 OFFSET " . (int) $pg['offset'], $params);
panel_begin('admin', 'users', 'Users');
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-3">Users</h1>
    <form method="get" class="d-flex gap-2 mb-3"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Name or email" aria-label="Search"><button class="btn btn-outline-primary">Search</button></form>
<?php /* جدول کاربران */ ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Last login</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['FirstName'] . ' ' . $r['LastName']) ?></td><td><?= e($r['Email']) ?></td><td><?= e($r['RoleName']) ?></td><td><?= e(fmt_date($r['CreatedAt'])) ?></td><td><?= $r['LastLoginAt'] ? e(fmt_date($r['LastLoginAt'])) : '—' ?></td>
            <td><?= (int) $r['IsActive'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Disabled</span>' ?></td>
            <td><?php if ((int) $r['UserId'] !== $u['UserId']): ?><form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $r['UserId'] ?>">
                <button class="btn btn-sm <?= (int) $r['IsActive'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" data-confirm="<?= (int) $r['IsActive'] ? 'Disable this account?' : 'Activate this account?' ?>"><?= (int) $r['IsActive'] ? 'Disable' : 'Activate' ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($pg, ['q' => $q]) ?>
</div>
<div class="glass-card p-3 p-md-4">
    <h2 class="h5 mb-3">Add an administrator</h2>
<?php /* فرم مدیر جدید */ ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="action" value="create_admin">
        <?= form_field('first_name', 'First name', ['col' => 'col-md-6', 'errors' => $errors, 'attrs' => 'required']) ?>
        <?= form_field('last_name', 'Last name', ['col' => 'col-md-6', 'errors' => $errors, 'attrs' => 'required']) ?>
        <?= form_field('email', 'Email', ['type' => 'email', 'col' => 'col-md-4', 'errors' => $errors, 'attrs' => 'required autocomplete="off"']) ?>
        <?= form_field('password', 'New admin password', ['type' => 'password', 'col' => 'col-md-4', 'errors' => $errors, 'attrs' => 'required autocomplete="new-password"']) ?>
        <?= form_field('my_password', 'Your password', ['type' => 'password', 'col' => 'col-md-4', 'errors' => $errors, 'attrs' => 'required autocomplete="current-password"']) ?>
        <div class="col-12"><button class="btn btn-primary">Create administrator</button></div>
    </form>
</div>
<?php panel_end();
