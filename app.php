<?php
declare(strict_types=1);

/*
 * Deteksi URL dasar proyek secara otomatis berdasarkan lokasi folder di dalam
 * document root Apache. Ini mencegah CSS, JavaScript, gambar, dan tautan rusak
 * ketika folder proyek dipasang dengan nama atau kedalaman berbeda di htdocs.
 */
$projectRoot = realpath(dirname(__DIR__));
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$baseUrl = '';

if ($projectRoot !== false && $documentRoot !== false) {
    $projectPath = str_replace('\\', '/', $projectRoot);
    $documentPath = rtrim(str_replace('\\', '/', $documentRoot), '/');
    if ($documentPath !== '' && strncasecmp($projectPath, $documentPath, strlen($documentPath)) === 0) {
        $relativePath = substr($projectPath, strlen($documentPath));
        $baseUrl = '/' . trim($relativePath, '/');
    }
}

// Fallback untuk konfigurasi Apache khusus atau document root yang tidak terbaca.
if ($baseUrl === '') {
    $baseUrl = '/TEMUKAMPUS_STMIK';
}

define('BASE_URL', rtrim($baseUrl, '/'));
define('APP_NAME', 'TEMUKAMPUS');
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'barang');
define('UPLOAD_URL', BASE_URL . '/uploads/barang');
