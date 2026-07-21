<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// GBL Book Builder - Minimaler PSR-4 Autoloader für mPDF + Dependencies
spl_autoload_register(function ($class) {
    $map = [
        'Blgt\\Vendor\\Mpdf\\PsrLogAwareTrait\\'   => __DIR__ . '/psr-log-aware-trait/src/',
        'Blgt\\Vendor\\Mpdf\\PsrHttpMessageShim\\' => __DIR__ . '/psr-http-message-shim/src/',
        'Blgt\\Vendor\\Mpdf\\QrCode\\'             => __DIR__ . '/qrcode/src/',
        'Blgt\\Vendor\\Mpdf\\'                     => __DIR__ . '/mpdf/src/',
        'Blgt\\Vendor\\DeepCopy\\'                 => __DIR__ . '/deep-copy/src/DeepCopy/',
        'Blgt\\Vendor\\Psr\\Log\\'                 => __DIR__ . '/psr-log/src/',
        'Blgt\\Vendor\\Psr\\Http\\Message\\'       => __DIR__ . '/psr-http-message/src/',
        'Blgt\\Vendor\\setasign\\Fpdi\\'           => __DIR__ . '/fpdi/src/',
    ];
    foreach ($map as $prefix => $dir) {
        if (strpos($class, $prefix) === 0) {
            $rel = substr($class, strlen($prefix));
            $file = $dir . str_replace('\\', '/', $rel) . '.php';
            if (file_exists($file)) { require $file; return; }
        }
    }
});
