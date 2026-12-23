<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi formulir kedaluwarsa atau token keamanan tidak cocok. Muat ulang halaman lalu coba lagi.');
    redirect('admin/barang.php');
}

$id = filter_var($_POST['id_barang'] ?? null, FILTER_VALIDATE_INT);
$newStatus = trim((string)($_POST['status_baru'] ?? ''));
$note = trim((string)($_POST['catatan'] ?? ''));
// require_admin() sudah menyegarkan ID dari tabel admin_users.
// Ambil ulang secara eksplisit agar foreign key selalu menerima ID yang nyata.
$adminLookup = $pdo->prepare(
    'SELECT id_admin FROM admin_users WHERE username = :username AND status_aktif = 1 LIMIT 1'
);
$adminLookup->execute(['username' => (string)($_SESSION['admin_username'] ?? '')]);
$adminId = filter_var($adminLookup->fetchColumn(), FILTER_VALIDATE_INT);
$allowedStatuses = ['menunggu_verifikasi', 'diterbitkan', 'ditolak', 'selesai'];

if (!$id || !$adminId || !in_array($newStatus, $allowedStatuses, true)) {
    set_flash('error', 'Data perubahan status tidak valid. Silakan muat ulang halaman dan coba kembali.');
    redirect('admin/barang.php');
}

$transitions = [
    'menunggu_verifikasi' => ['diterbitkan', 'ditolak'],
    'diterbitkan' => ['selesai', 'ditolak'],
    'ditolak' => ['menunggu_verifikasi'],
    'selesai' => ['diterbitkan'],
];

try {
    $pdo->beginTransaction();

    // Kunci record supaya dua admin tidak mengubah status yang sama bersamaan.
    $select = $pdo->prepare('SELECT id_barang, status_laporan FROM barang WHERE id_barang = :id FOR UPDATE');
    $select->execute(['id' => $id]);
    $item = $select->fetch();

    if (!$item) {
        $pdo->rollBack();
        set_flash('error', 'Laporan tidak ditemukan. Daftar laporan mungkin sudah berubah.');
        redirect('admin/barang.php');
    }

    $oldStatus = (string)$item['status_laporan'];
    if (!in_array($newStatus, $transitions[$oldStatus] ?? [], true)) {
        $pdo->rollBack();
        set_flash('error', 'Perubahan status dari ' . status_label($oldStatus) . ' ke ' . status_label($newStatus) . ' tidak diizinkan. Muat ulang daftar laporan.');
        redirect('admin/barang.php');
    }

    if (in_array($newStatus, ['diterbitkan', 'ditolak'], true)) {
        $update = $pdo->prepare(
            'UPDATE barang
             SET status_laporan = :status, id_admin_verifikasi = :admin_id, verified_at = NOW()
             WHERE id_barang = :id'
        );
        $update->execute(['status' => $newStatus, 'admin_id' => $adminId, 'id' => $id]);
    } elseif ($newStatus === 'menunggu_verifikasi') {
        $update = $pdo->prepare(
            'UPDATE barang
             SET status_laporan = :status, id_admin_verifikasi = NULL, verified_at = NULL
             WHERE id_barang = :id'
        );
        $update->execute(['status' => $newStatus, 'id' => $id]);
    } else {
        $update = $pdo->prepare('UPDATE barang SET status_laporan = :status WHERE id_barang = :id');
        $update->execute(['status' => $newStatus, 'id' => $id]);
    }

    // Riwayat harus tersimpan dalam transaksi yang sama dengan perubahan status.
    $history = $pdo->prepare(
        'INSERT INTO riwayat_status
            (id_barang, status_sebelumnya, status_baru, catatan, id_admin)
         VALUES (:barang_id, :old_status, :new_status, :note, :admin_id)'
    );
    $history->execute([
        'barang_id' => $id,
        'old_status' => $oldStatus,
        'new_status' => $newStatus,
        'note' => $note !== '' ? $note : null,
        'admin_id' => $adminId,
    ]);

    $pdo->commit();
    set_flash('success', 'Status laporan berhasil diperbarui menjadi ' . status_label($newStatus) . '.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $reference = strtoupper(bin2hex(random_bytes(3)));
    error_log('[TEMUKAMPUS][' . $reference . '] Gagal memperbarui status laporan #' . $id . ': ' . $exception->getMessage());

    // Pada localhost, tampilkan detail SQL untuk memudahkan debugging mahasiswa.
    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        || in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost'], true);
    $message = 'Status laporan gagal diperbarui. Kode pemeriksaan: ' . $reference . '.';
    if ($isLocal) {
        $message .= ' Detail database: ' . $exception->getMessage();
    } else {
        $message .= ' Periksa log server untuk detail teknis.';
    }
    set_flash('error', $message);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $reference = strtoupper(bin2hex(random_bytes(3)));
    error_log('[TEMUKAMPUS][' . $reference . '] Kesalahan tak terduga pada status laporan #' . $id . ': ' . $exception->getMessage());
    set_flash('error', 'Terjadi kesalahan saat memperbarui status laporan. Kode pemeriksaan: ' . $reference . '.');
}

redirect('admin/barang.php');
