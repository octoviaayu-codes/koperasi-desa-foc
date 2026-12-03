<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Aksi: Hapus Data Anggota
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    try {
        $stmt_hapus = $conn->prepare("DELETE FROM users WHERE id = (SELECT user_id FROM anggota WHERE id = :id)");
        $stmt_hapus->execute([':id' => $id_hapus]);
        echo "<script>alert('Data anggota berhasil dihapus!'); window.location='kelola_anggota.php';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Gagal menghapus data: {$e->getMessage()}');</script>";
    }
}

// Query dikembalikan untuk memanggil data no_hp dan alamat
$stmt = $conn->query("SELECT a.id, a.nama, a.no_hp, a.alamat, u.username FROM anggota a JOIN users u ON a.user_id = u.id");
$data_anggota = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Anggota - Koperasi F.O.C</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --merah-utama: #DC2626; 
            --merah-gelap: #991B1B; 
            --merah-terang: #FEE2E2; 
            --putih: #FFFFFF;
            --abu-bg: #F8FAFC;
            --teks-gelap: #0F172A;
            --teks-abu: #64748B;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--abu-bg); color: var(--teks-gelap); }
        
        .sidebar { width: 250px; height: 100vh; background-color: var(--merah-gelap); color: var(--putih); position: fixed; }
        .sidebar-header { padding: 24px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 20px; font-weight: 800; letter-spacing: 0.5px; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu a { display: block; padding: 12px 24px; color: #FCA5A5; text-decoration: none; font-weight: 500; margin-bottom: 5px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: var(--merah-utama); color: var(--putih); border-left: 4px solid var(--putih); }
        
        .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 30px; }
        
        .page-title { margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title h1 { font-size: 24px; font-weight: 700; }
        
        .btn-tambah { background: var(--merah-utama); color: var(--putih); padding: 10px 18px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 14px; transition: 0.2s; }
        .btn-tambah:hover { background: var(--merah-gelap); }

        .table-box { background: var(--putih); padding: 24px; border-radius: 12px; border: 1px solid #E2E8F0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); overflow-x: auto; }
        .table-header { margin-bottom: 20px; }
        .table-header h3 { font-size: 16px; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th { text-align: left; padding: 14px; font-size: 13px; color: var(--teks-abu); border-bottom: 1px solid #E2E8F0; background: var(--abu-bg); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 16px 14px; font-size: 14px; border-bottom: 1px solid #E2E8F0; color: #334155; vertical-align: middle; }
        
        .btn-hapus { background: var(--merah-terang); color: var(--merah-gelap); padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 700; transition: 0.2s; display: inline-block; }
        .btn-hapus:hover { background: #FECACA; color: #B91C1C; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>📦 Koperasi F.O.C</h2></div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="kelola_barang.php">Katalog Sembako</a>
            <a href="laporan_transaksi.php">Laporan Transaksi</a>
            <a href="kelola_anggota.php" class="active">Data Anggota</a>
            <a href="kelola_simpanan.php">Simpanan Wajib</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-title">
            <h1>Manajemen Data Anggota</h1>
            <a href="register.php" class="btn-tambah" target="_blank">+ Tambah Anggota</a>
        </div>

        <div class="table-box">
            <div class="table-header">
                <h3>Daftar Anggota Koperasi</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>No HP</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($data_anggota) > 0): ?>
                        <?php foreach($data_anggota as $row): ?>
                        <tr>
                            <td style="color: var(--teks-abu);">#<?= $row['id'] ?></td>
                            <td style="font-weight: 600; color: var(--teks-gelap);"><?= htmlspecialchars($row['nama']) ?></td>
                            <td>@<?= htmlspecialchars($row['username']) ?></td>
                            
                            <td><?= htmlspecialchars($row['no_hp'] ?? '-') ?></td>
                            <td style="color: var(--teks-abu); font-size: 13px; max-width: 250px;"><?= htmlspecialchars($row['alamat'] ?? '-') ?></td>
                            
                            <td>
                                <a href="kelola_anggota.php?hapus=<?= $row['id'] ?>" class="btn-hapus" onclick="return confirm('Yakin ingin menghapus anggota ini? Semua datanya akan ikut terhapus.')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--teks-abu);">Belum ada data anggota.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>