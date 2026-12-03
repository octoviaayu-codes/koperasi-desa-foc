<?php
session_start();
require_once 'koneksi.php';

// Pastikan hanya admin yang bisa melakukan aksi ini
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Cek apakah ada parameter id dan status yang dikirim lewat URL
if (isset($_GET['id']) && isset($_GET['status'])) {
    $id_pinjaman = $_GET['id'];
    $status_baru = $_GET['status'];
    
    // Validasi agar status yang dimasukkan tidak ngawur
    if (in_array($status_baru, ['Disetujui', 'Ditolak', 'Lunas'])) {
        try {
            $stmt = $conn->prepare("UPDATE pinjaman SET status = :status WHERE id = :id");
            $stmt->execute([
                ':status' => $status_baru,
                ':id' => $id_pinjaman
            ]);
            
            // Kembali ke dashboard setelah berhasil di-update
            header("Location: admin_dashboard.php");
            exit();
        } catch (PDOException $e) {
            die("Gagal memperbarui status pinjaman: " . $e->getMessage());
        }
    }
}

// Jika diakses tanpa parameter yang jelas, tendang balik
header("Location: admin_dashboard.php");
exit();
?>