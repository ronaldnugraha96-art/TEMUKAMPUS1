<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    preg_match_all('/./us', $value, $matches);
    return count($matches[0]);
}

function text_excerpt(string $value, int $limit = 118): string
{
    if (function_exists('mb_strimwidth')) return mb_strimwidth($value, 0, $limit, '…', 'UTF-8');
    preg_match_all('/./us', $value, $matches);
    $chars = $matches[0] ?? [];
    return count($chars) > $limit ? implode('', array_slice($chars, 0, $limit)) . '…' : $value;
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . ($path !== '' ? '/' . ltrim($path, '/') : '/');
}

function asset_url(string $path): string
{
    $relativePath = ltrim($path, '/\\');
    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    $version = is_file($absolutePath) ? (string) filemtime($absolutePath) : '1';
    return url($relativePath) . '?v=' . rawurlencode($version);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Ambil identitas administrator aktif langsung dari database.
 * Session menyimpan username sebagai referensi; ID selalu disegarkan dari
 * tabel admin_users agar tidak memakai ID lama/stale setelah data admin berubah.
 */
function current_admin(PDO $pdo): ?array
{
    $username = trim((string)($_SESSION['admin_username'] ?? ''));

    if ($username !== '') {
        $stmt = $pdo->prepare(
            'SELECT id_admin, nama_admin, username, status_aktif
             FROM admin_users
             WHERE username = :username AND status_aktif = 1
             LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $admin = $stmt->fetch();
        if ($admin) {
            $_SESSION['admin_id'] = (int)$admin['id_admin'];
            $_SESSION['admin_name'] = (string)$admin['nama_admin'];
            $_SESSION['admin_username'] = (string)$admin['username'];
            return $admin;
        }
    }

    // Kompatibilitas hanya untuk sesi lama yang sama sekali belum menyimpan
    // admin_username. Jika username ada tetapi tidak ditemukan, sesi ditolak.
    $sessionId = $username === ''
        ? filter_var($_SESSION['admin_id'] ?? null, FILTER_VALIDATE_INT)
        : false;
    if ($sessionId) {
        $stmt = $pdo->prepare(
            'SELECT id_admin, nama_admin, username, status_aktif
             FROM admin_users
             WHERE id_admin = :id AND status_aktif = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $sessionId]);
        $admin = $stmt->fetch();
        if ($admin) {
            $_SESSION['admin_id'] = (int)$admin['id_admin'];
            $_SESSION['admin_name'] = (string)$admin['nama_admin'];
            $_SESSION['admin_username'] = (string)$admin['username'];
            return $admin;
        }
    }

    return null;
}

function require_admin(): void
{
    global $pdo;
    if (!isset($pdo) || !($pdo instanceof PDO) || current_admin($pdo) === null) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_username']);
        set_flash('error', 'Sesi administrator tidak valid atau akun sudah tidak aktif. Silakan login kembali.');
        redirect('admin/login.php');
    }
}

function admin_logged_in(): bool
{
    // Pemeriksaan sesi ringan untuk pengalihan di halaman login.
    return !empty($_SESSION['admin_username']) || !empty($_SESSION['admin_id']);
}

function store_old_input(array $input): void
{
    unset($input['csrf_token']);
    $_SESSION['old_input'] = $input;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old_input'][$key] ?? $default);
}

function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}

function status_label(string $status): string
{
    return match ($status) {
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'diterbitkan' => 'Diterbitkan',
        'ditolak' => 'Ditolak',
        'selesai' => 'Selesai',
        default => ucfirst($status),
    };
}

function save_uploaded_image(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gambar gagal diunggah. Periksa ukuran file dan konfigurasi PHP.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Berkas gambar tidak valid.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Folder penyimpanan gambar tidak dapat dibuat.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $filename)) {
        throw new RuntimeException('Gambar tidak dapat disimpan.');
    }
    return $filename;
}

function delete_uploaded_image(?string $filename): void
{
    if (!$filename) return;
    // Hanya nama file sederhana dalam folder upload aplikasi yang boleh dihapus.
    if (basename($filename) !== $filename) return;
    $path = UPLOAD_DIR . '/' . $filename;
    if (is_file($path)) @unlink($path);
}

function generate_report_code(PDO $pdo): string
{
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = 'TK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $pdo->prepare('SELECT 1 FROM barang WHERE kode_laporan = ?');
        $stmt->execute([$code]);
        if (!$stmt->fetchColumn()) return $code;
    }
    throw new RuntimeException('Kode laporan tidak dapat dibuat. Silakan coba kembali.');
}


function claim_status_label(string $status): string
{
    return match ($status) {
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'disetujui' => 'Klaim Disetujui',
        'ditolak' => 'Klaim Ditolak',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function generate_claim_code(PDO $pdo): string
{
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = 'KL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $pdo->prepare('SELECT 1 FROM klaim_barang WHERE kode_klaim = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        if (!$stmt->fetchColumn()) return $code;
    }
    throw new RuntimeException('Kode klaim tidak dapat dibuat. Silakan coba kembali.');
}

function is_valid_date_input(string $value): bool
{
    if ($value === '') return true;
    if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $value)) return false;
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}
