<?php
session_start();
require_once 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Mengambil Data Ringkasan Widget
$total_anggota = $conn->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$total_produk = $conn->query("SELECT COUNT(*) FROM barang")->fetchColumn();
$pending_kasbon = $conn->query("SELECT COUNT(*) FROM transaksi WHERE status = 'Belum Lunas'")->fetchColumn();
$pendapatan = $conn->query("SELECT SUM(total_belanja) FROM transaksi WHERE status = 'Selesai'")->fetchColumn() ?: 0;

// Mengambil 5 Transaksi Terbaru
$stmt_recent = $conn->query("SELECT * FROM transaksi ORDER BY tanggal DESC LIMIT 5");
$recent_transaksi = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Koperasi F.O.C</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* === TEMA MERAH PUTIH === */
        :root {
            --merah-utama: #DC2626; /* Merah Cerah */
            --merah-gelap: #991B1B; /* Merah Marun untuk Sidebar */
            --merah-terang: #FEE2E2; /* Latar Merah Muda */
            --putih: #FFFFFF;
            --abu-bg: #F8FAFC;
            --teks-gelap: #0F172A;
            --teks-abu: #64748B;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--abu-bg); color: var(--teks-gelap); }
        
        /* === SIDEBAR (Merah Gelap) === */
        .sidebar { width: 250px; height: 100vh; background-color: var(--merah-gelap); color: var(--putih); position: fixed; display: flex; flex-direction: column; }
        .sidebar-header { padding: 24px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 10px; }
        .sidebar-header h2 { font-size: 20px; font-weight: 800; color: var(--putih); letter-spacing: 0.5px; }
        .sidebar-menu { padding: 20px 0; flex-grow: 1; }
        .sidebar-menu a { display: block; padding: 12px 24px; color: #FCA5A5; text-decoration: none; font-weight: 500; margin-bottom: 5px; transition: 0.2s; }
        
        /* Efek saat menu aktif atau disorot (Merah Terang & Garis Putih) */
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: var(--merah-utama); color: var(--putih); border-left: 4px solid var(--putih); }
        
        /* === MAIN CONTENT & TOPBAR === */
        .main-content { margin-left: 250px; width: calc(100% - 250px); }
        .topbar { background: var(--putih); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #E2E8F0; }
        .search-bar input { padding: 9px 15px; border: 1px solid #CBD5E1; border-radius: 6px; width: 320px; outline: none; font-size: 14px; }
        .search-bar input:focus { border-color: var(--merah-utama); }
        
        .user-profile { display: flex; align-items: center; gap: 15px; font-weight: 600; font-size: 14px; }
        .user-profile img { width: 36px; height: 36px; border-radius: 50%; background: #E2E8F0; object-fit: cover; }
        
        /* Tombol Logout */
        .btn-logout { background: var(--merah-utama); color: var(--putih); padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.2s; border: none; }
        .btn-logout:hover { background: var(--merah-gelap); }

        /* === KONTEN DASHBOARD === */
        .content-wrapper { padding: 30px; }
        .page-title { margin-bottom: 25px; }
        .page-title h1 { font-size: 24px; font-weight: 700; }
        .page-title p { color: var(--teks-abu); font-size: 14px; margin-top: 4px; }

        /* === WIDGETS === */
        .widgets { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .widget-card { background: var(--putih); padding: 24px; border-radius: 12px; border: 1px solid #E2E8F0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .widget-title { font-size: 12px; color: var(--teks-abu); font-weight: 700; text-transform: uppercase; margin-bottom: 12px; letter-spacing: 0.5px; }
        .widget-value { font-size: 28px; font-weight: 800; color: var(--teks-gelap); }
        .widget-trend { font-size: 12px; margin-top: 12px; color: #10B981; font-weight: 500; }
        .trend-down { color: var(--merah-utama); } /* Merah untuk trend kasbon */

        /* === TABEL === */
        .table-section { background: var(--putih); border-radius: 12px; border: 1px solid #E2E8F0; padding: 24px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .table-header h3 { font-size: 16px; font-weight: 700; }
        .table-header a { text-decoration: none; color: var(--merah-utama); font-size: 14px; font-weight: 600; }
        .table-header a:hover { text-decoration: underline; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 14px; font-size: 13px; color: var(--teks-abu); border-bottom: 1px solid #E2E8F0; background: var(--abu-bg); font-weight: 600; }
        td { padding: 16px 14px; font-size: 14px; border-bottom: 1px solid #E2E8F0; color: #334155; }
        
        /* Badges */
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-pending { background: #FEF08A; color: #854D0E; }
        .badge-success { background: #BBF7D0; color: #166534; }
    </style>
</head>
<body>

    <!-- Sidebar Merah Gelap -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>📦 Koperasi F.O.C</h2>
        </div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="kelola_barang.php">Katalog Sembako</a>
            <a href="laporan_transaksi.php">Laporan Transaksi</a>
            <a href="kelola_anggota.php">Data Anggota</a>
            <a href="kelola_simpanan.php">Simpanan Wajib</a>
        </div>
    </div>

    <!-- Konten Utama -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <div class="search-bar">
                <input type="text" placeholder="🔍 Cari transaksi atau anggota...">
            </div>
            <div class="user-profile">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['username']) ?>&background=FEE2E2&color=DC2626" alt="Admin">
                <span><?= htmlspecialchars($_SESSION['username']) ?> (Admin)</span>
                <!-- Tombol Logout yang Berfungsi -->
                <a href="logout.php" class="btn-logout">Keluar</a>
            </div>
        </div>

        <!-- Area Dasbor -->
        <div class="content-wrapper">
            <div class="page-title">
                <h1>Dashboard</h1>
                <p>Ringkasan operasional koperasi Anda</p>
            </div>

            <!-- Kartu Widget -->
            <div class="widgets">
                <div class="widget-card">
                    <div class="widget-title">Total Anggota</div>
                    <div class="widget-value"><?= $total_anggota ?></div>
                    <div class="widget-trend">Aktif di sistem</div>
                </div>
                <div class="widget-card">
                    <div class="widget-title">Total Produk</div>
                    <div class="widget-value"><?= $total_produk ?></div>
                    <div class="widget-trend">Di katalog sembako</div>
                </div>
                <div class="widget-card">
                    <div class="widget-title">Kasbon Tertunda</div>
                    <div class="widget-value"><?= $pending_kasbon ?></div>
                    <div class="widget-trend trend-down">Menunggu pembayaran</div>
                </div>
                <div class="widget-card">
                    <div class="widget-title">Total Pendapatan</div>
                    <div class="widget-value">Rp <?= number_format($pendapatan, 0, ',', '.') ?></div>
                    <div class="widget-trend">Transaksi lunas</div>
                </div>
            </div>
            <div class="table-section">
                <div class="table-header">
                    <h3>Daftar Transaksi Terbaru</h3>
                    <a href="laporan_transaksi.php">Lihat Semua</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Nama Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_transaksi) > 0): ?>
                            <?php foreach($recent_transaksi as $rt): ?>
                            <tr>
                                <td style="color: var(--merah-utama); font-weight: 600;">TRX-<?= str_pad($rt['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($rt['nama_pembeli']) ?></td>
                                <td><?= date('d M Y, H:i', strtotime($rt['tanggal'])) ?></td>
                                <td><?= htmlspecialchars($rt['metode_bayar']) ?></td>
                                <td>
                                    <?php if($rt['status'] == 'Selesai'): ?>
                                        <span class="badge badge-success">LUNAS</span>
                                    <?php else: ?>
                                        <span class="badge badge-pending">KASBON</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--teks-abu);">Belum ada transaksi saat ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>