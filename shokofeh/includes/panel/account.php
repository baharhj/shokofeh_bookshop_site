<?php
/* کادرهای عکس پروفایل و رمز، مشترک بین صفحه‌ی پروفایل همه‌ی پنل‌ها */

/** پردازش فرم‌های avatar و password. در صورت وجود، خطای رمز را برمی‌گرداند. */
function account_actions(array $u, string $back): ?string
{
    // آپلود یا حذف عکس پروفایل
    if (post('action') === 'avatar') {
        if (post('remove') === '1') {
            $img = ['path' => null, 'error' => null];
        } else {
            $img = handle_image_upload($_FILES['avatar'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'avatars', 400);
            if (!$img['error'] && !$img['path']) {
                $img['error'] = 'Choose a picture first.';
            }
        }
        if ($img['error']) {
            flash('danger', $img['error']);
        } else {
            db_exec('UPDATE Users SET AvatarPath = ?, UpdatedAt = NOW() WHERE UserId = ?', [$img['path'], $u['UserId']]);
            delete_uploaded_image($u['AvatarPath']);
            flash('success', 'Your profile picture was updated.');
        }
        redirect($back);
    }
    // تغییر رمز
    if (post('action') === 'password') {
        $raw = fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        $error = change_password($u['UserId'], $raw('current'), $raw('new'), $raw('confirm'));
        if ($error === null) {
            flash('success', 'Your password was changed. Other devices were signed out.');
            redirect($back);
        }
        return $error;
    }
    return null;
}

// رسم فرم‌های عکس و رمز
function account_blocks(array $u, ?string $pwError): void
{ ?>
<div class="glass-card p-3 p-md-4 mb-4">
<?php /* فرم عکس پروفایل */ ?>
    <h2 class="h5 mb-3">Profile picture</h2>
    <form method="post" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-3 m-0">
        <?= csrf_field() ?><input type="hidden" name="action" value="avatar">
        <img id="avatarPreview" class="avatar" width="68" height="68" src="<?= e(avatar_url($u['AvatarPath'])) ?>" alt="">
        <div class="flex-grow-1 min-w-0"><label class="visually-hidden" for="avatarFile">Picture</label>
            <input id="avatarFile" type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="avatarPreview">
            <div class="form-text">JPG, PNG, WEBP or GIF, up to <?= round(cfg('uploads.max_bytes') / 1048576, 1) ?> MB.</div></div>
        <button class="btn btn-primary">Upload</button>
        <?php if ($u['AvatarPath']): ?><button class="btn btn-outline-danger" name="remove" value="1">Remove</button><?php endif; ?>
    </form>
</div>
<div class="glass-card p-3 p-md-4 mb-4">
<?php /* فرم رمز */ ?>
    <h2 class="h5 mb-3">Change password</h2>
    <?php if ($pwError): ?><div class="alert alert-danger" role="alert"><?= e($pwError) ?></div><?php endif; ?>
    <form method="post" class="row g-3 m-0">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <?= form_field('current', 'Current password', ['type' => 'password', 'col' => 'col-md-4', 'attrs' => 'required autocomplete="current-password"']) ?>
        <?= form_field('new', 'New password', ['type' => 'password', 'col' => 'col-md-4', 'attrs' => 'required minlength="8" autocomplete="new-password"', 'help' => 'At least 8 characters with letters and numbers.']) ?>
        <?= form_field('confirm', 'Confirm new password', ['type' => 'password', 'col' => 'col-md-4', 'attrs' => 'required autocomplete="new-password"']) ?>
        <div class="col-12"><button class="btn btn-outline-primary">Change password</button></div>
    </form>
</div>
<?php }
