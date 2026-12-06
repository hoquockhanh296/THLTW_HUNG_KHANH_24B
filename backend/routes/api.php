<?php

// Tự nạp tất cả file route con trong thư mục routes/api/
// (categories.php, brands.php, products.php, ...)
foreach (glob(__DIR__ . '/api/*.php') as $file) {
    require $file;
}
