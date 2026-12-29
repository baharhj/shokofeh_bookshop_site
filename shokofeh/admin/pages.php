<?php
require __DIR__ . '/../includes/init.php';
// مدیر: ویرایش صفحه‌های متنی
$u = require_role('admin');

// صفحه‌های قابل ویرایش
$slugs = ['about' => 'About us', 'buy-guide' => 'Buying guide', 'contact' => 'Contact'];
$slug = isset($slugs[get('page')]) ? get('page') : 'about';
$errors = [];
// اعتبارسنجی و ذخیره‌ی صفحه
if (is_post()) {
    csrf_verify();
    $slug = isset($slugs[post('slug')]) ? post('slug') : 'about';
    $title = post('title'); $intro = post('intro'); $body = post('body');
    if (!v_len($title, 2, 150)) $errors['title'] = 'Title must be 2-150 characters.';
    if (mb_strlen($intro) > 300) $errors['intro'] = 'Max 300 characters.';
    if (!v_len($body, 1, 20000)) $errors['body'] = 'Write the page text (max 20000 characters).';
    if (!$errors) {
        db_exec('INSERT INTO Pages (Slug, Title, Intro, Body) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE Title = VALUES(Title), Intro = VALUES(Intro), Body = VALUES(Body), UpdatedAt = NOW()', [$slug, $title, $intro, $body]);
        flash('success', 'Page saved.');
        redirect('admin/pages.php?page=' . $slug);
    }
}
// خواندن محتوای فعلی
$page = page_get($slug);
panel_begin('admin', 'pages', 'Pages');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-3">Page content</h1>
    <div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($slugs as $k => $l): ?><a class="btn btn-sm <?= $k === $slug ? 'btn-primary' : 'btn-outline-primary' ?>" href="?page=<?= $k ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<?php /* فرم ویرایش */ ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($slug) ?>">
        <?= form_field('title', 'Title', ['errors' => $errors, 'value' => $page['Title'], 'attrs' => 'required maxlength="150"']) ?>
        <?= form_field('intro', 'Short introduction', ['errors' => $errors, 'value' => $page['Intro'], 'attrs' => 'maxlength="300"']) ?>
        <?= form_field('body', 'Text', ['type' => 'textarea', 'errors' => $errors, 'value' => $page['Body'], 'attrs' => 'rows="14" required', 'help' => 'Start a line with "## " for a heading or "- " for a list item. Leave an empty line between paragraphs.']) ?>
        <div class="col-12"><button class="btn btn-primary">Save page</button> <a class="btn btn-link" href="<?= e(url($slug . '.php')) ?>" target="_blank" rel="noopener">View page</a></div>
    </form>
</div>
<?php panel_end();
