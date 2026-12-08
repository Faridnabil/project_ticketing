<?php

/*
 * Konfigurasi PHPFlasher (yoeunes/toastr).
 * Dinonaktifkan auto_render dan flash_bag agar seluruh notifikasi flash
 * (success, error, warning, info, status) dirender menggunakan sistem
 * Modern SIAK Floating Toast di layouts/dashboard/app.blade.php.
 */

return [
    'default' => 'toastr',

    'auto_translate' => true,

    'auto_render' => false,

    'flash_bag' => [
        'enabled' => false,
        'mapping' => [],
    ],
];
