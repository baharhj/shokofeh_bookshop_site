<?php
// نمایش صفحه‌ی «پیدا نشد»
require __DIR__ . '/includes/init.php';
render_error_page(404, 'Page not found', 'The page you asked for does not exist.');
