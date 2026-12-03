<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Aksi: Mengubah status Kasbon menjadi Lunas
if (isset($_GET['lunasi_id'])) {
    $stmt = $conn->prepare("UPDATE transaksi SET status = 'Selesai' WHERE id = ?");
    $stmt->execute([$_GET['lunasi_id']]);
    header("Location: laporan_transaksi.php");
    exit();
}

// Aksi: Menghapus Riwayat Transaksi
if (isset($_GET['hapus_id'])) {
    $id_hapus = $_GET['hapus_id'];
    try {
        // Hapus detail transaksi terlebih dahulu agar tidak error (foreign key)
        $stmt_detail = $conn->prepare("DELETE FROM detail_transaksi WHERE transaksi_id = ?");
        $stmt_detail->execute([$id_hapus]);
        
        // Baru kemudian hapus data transaksi utama
        $stmt_transaksi = $conn->prepare("DELETE FROM transaksi WHERE id = ?");
        $stmt_transaksi->execute([$id_hapus]);
        
        echo "<script>alert('Riwayat transaksi berhasil dihapus!'); window.location='laporan_transaksi.php';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Gagal menghapus data: {$e->getMessage()}');</script>";
    }
}

$stmt = $conn->query("SELECT * FROM transaksi ORDER BY tanggal DESC");
$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi - Koperasi F.O.C</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* === TEMA MERAH PUTIH === */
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

        .table-box { background: var(--putih); padding: 24px; border-radius: 12px; border: 1px solid #E2E8F0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th { text-align: left; padding: 15px 14px; font-size: 13px; color: var(--teks-abu); border-bottom: 1px solid #E2E8F0; background: var(--abu-bg); font-weight: 600; }
        td { padding: 16px 14px; font-size: 14px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; display: inline-block; text-align: center; width: 85px; letter-spacing: 0.5px; }
        .badge-pending { background: #FEF08A; color: #854D0E; }
        .badge-success { background: #BBF7D0; color: #166534; }
        .badge-danger { background: #FECACA; color: #991B1B; }

        .btn-action { text-decoration: none; font-size: 12px; font-weight: 600; padding: 6px 12px; border-radius: 4px; background: var(--merah-terang); color: var(--merah-utama); transition: 0.2s; display: inline-block; margin-bottom: 4px; }
        .btn-action:hover { background: #FCA5A5; color: var(--merah-gelap); }
        
        .btn-hapus { text-decoration: none; font-size: 12px; font-weight: 600; padding: 6px 12px; border-radius: 4px; background: #F3F4F6; color: #4B5563; transition: 0.2s; display: inline-block; }
        .btn-hapus:hover { background: #E5E7EB; color: #1F2937; }
        
        .action-container { display: flex; gap: 5px; flex-wrap: wrap; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>📦 Koperasi F.O.C</h2></div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="kelola_barang.php">Katalog Sembako</a>
            <a href="laporan_transaksi.php" class="active">Laporan Transaksi</a>
            <a href="kelola_anggota.php">Data Anggota</a>
            <a href="kelola_simpanan.php">Simpanan Wajib</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-title">
            <h1>Laporan Transaksi</h1>
        </div>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Nama Pelanggan</th>
                        <th>Total Nilai</th>
                        <th>Waktu Transaksi</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($transaksi as $t): ?>
                    <?php 
                        // MENGGUNAKAN DATA TENGGANG HARI ASLI DARI DATABASE
                        $tgl_transaksi = strtotime($t['tanggal']);
                        $hari_tenggang = isset($t['tenggang_hari']) && $t['tenggang_hari'] > 0 ? $t['tenggang_hari'] : 0;
                        
                        $jatuh_tempo = strtotime("+$hari_tenggang days", $tgl_transaksi);
                        $waktu_sekarang = time();
                        
                        // Cek apakah sudah lewat jatuh tempo
                        $lewat_jatuh_tempo = ($waktu_sekarang > $jatuh_tempo && $t['status'] == 'Belum Lunas');
                    ?>
                    <tr>
                        <td style="color: var(--merah-utama); font-weight: 600;">TRX-<?= str_pad($t['id'], 5, '0', STR_PAD_LEFT) ?></td>
                        <td style="font-weight: 500; color: var(--teks-gelap);"><?= htmlspecialchars($t['nama_pembeli']) ?></td>
                        <td style="font-weight: 600;">Rp <?= number_format($t['total_belanja'], 0, ',', '.') ?></td>
                        <td style="color: var(--teks-abu); font-size: 13px;"><?= date('d M Y, H:i', $tgl_transaksi) ?></td>
                        
                        <td style="font-size: 13px; font-weight: 600; color: <?= $lewat_jatuh_tempo ? 'var(--merah-utama)' : 'var(--teks-abu)' ?>;">
                            <?php 
                                if($t['status'] == 'Selesai') {
                                    echo "-";
                                } else {
                                    echo date('d M Y', $jatuh_tempo);
                                    echo "<br><span style='font-size: 11px; font-weight:normal; color:#64748B;'>({$hari_tenggang} Hari)</span>";
                                    if($lewat_jatuh_tempo) echo " <br><span style='font-size: 10px; color: var(--merah-utama);'>(Terlambat)</span>";
                                }
                            ?>
                        </td>
                        
                        <td>
                            <?php if($t['status'] == 'Selesai'): ?>
                                <span class="badge badge-success">LUNAS</span>
                            <?php else: ?>
                                <span class="badge badge-pending">KASBON</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-container">
                                <?php if($t['status'] == 'Belum Lunas'): ?>
                                    <a href="laporan_transaksi.php?lunasi_id=<?= $t['id'] ?>" class="btn-action" onclick="return confirm('Tandai tagihan kasbon ini sudah lunas dibayar?')">Tandai Lunas</a>
                                <?php endif; ?>
                                
                                <a href="laporan_transaksi.php?hapus_id=<?= $t['id'] ?>" class="btn-hapus" onclick="return confirm('Peringatan: Yakin ingin menghapus riwayat transaksi ini secara permanen?')">Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>