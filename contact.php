<?php
// بارگذاری برنامه
require __DIR__ . '/includes/init.php';

$errors = [];
$me = current_user();
// ذخیره‌ی پیام وقتی فرم بدون جاوااسکریپت ارسال شود
if (is_post()) {
    csrf_verify();
    $errors = contact_submit($_POST);
    if (!$errors) {
        flash('success', 'Thank you! Your message was received.');
        redirect('contact.php');
    }
}
// متن قابل ویرایش صفحه
$page = page_get('contact');
$pageTitle = $page['Title'];
$pageDescription = $page['Intro'];
$activeNav = 'contact.php';
require __DIR__ . '/includes/header.php';
?>
<?php /* بنر صفحه */ ?>
<div class="page-hero"><div class="container-xxl"><h1><?= e($page['Title']) ?></h1><p><?= e($page['Intro']) ?></p></div></div>
<section class="section"><div class="container-xxl"><div class="row g-4">
<?php /* راه‌های تماس فروشگاه */ ?>
    <div class="col-lg-4">
        <div class="glass-card p-4 h-100">
            <div class="text-block"><?= page_body_html($page['Body']) ?></div>
            <p class="mt-3 mb-2"><i class="bi bi-geo-alt text-primary me-2"></i><?= e(setting('store_address')) ?></p>
            <p class="mb-2"><i class="bi bi-envelope text-primary me-2"></i><a href="mailto:<?= e(setting('store_email')) ?>"><?= e(setting('store_email')) ?></a></p>
            <p class="mb-0"><i class="bi bi-telephone text-primary me-2"></i><?= e(setting('store_phone')) ?></p>
        </div>
    </div>
<?php /* فرم تماس */ ?>
    <div class="col-lg-8">
        <form method="post" class="glass-card p-4 row g-3 m-0" data-api="api/contact.php" data-reset novalidate>
            <?= csrf_field() ?>
            <div class="col-12 form-status" role="alert"></div>
            <?= form_field('name', 'Your name', ['col' => 'col-md-6', 'errors' => $errors, 'value' => $me['FullName'] ?? '', 'attrs' => 'required maxlength="120"']) ?>
            <?= form_field('email', 'Email', ['type' => 'email', 'col' => 'col-md-6', 'errors' => $errors, 'value' => $me['Email'] ?? '', 'attrs' => 'required maxlength="190"']) ?>
            <?= form_field('subject', 'Subject', ['errors' => $errors, 'attrs' => 'required minlength="3" maxlength="200"']) ?>
            <?= form_field('body', 'Message', ['type' => 'textarea', 'errors' => $errors, 'attrs' => 'rows="6" required minlength="10" maxlength="3000"']) ?>
            <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i> Send message</button></div>
        </form>
    </div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
