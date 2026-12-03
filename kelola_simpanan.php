<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Aksi: Tambah Setoran
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_simpanan'])) {
    $anggota_id = $_POST['anggota_id'];
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];

    try {
        $stmt = $conn->prepare("INSERT INTO simpanan (anggota_id, jumlah, tanggal) VALUES (:anggota_id, :jumlah, :tanggal)");
        $stmt->execute([':anggota_id' => $anggota_id, ':jumlah' => $jumlah, ':tanggal' => $tanggal]);
        echo "<script>alert('Setoran simpanan berhasil dicatat!'); window.location='kelola_simpanan.php';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Gagal mencatat simpanan: {$e->getMessage()}');</script>";
    }
}

// Aksi: Hapus Riwayat Simpanan
if (isset($_GET['hapus_id'])) {
    $id_hapus = $_GET['hapus_id'];
    try {
        $stmt_hapus = $conn->prepare("DELETE FROM simpanan WHERE id = ?");
        $stmt_hapus->execute([$id_hapus]);
        echo "<script>alert('Riwayat setoran berhasil dihapus!'); window.location='kelola_simpanan.php';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Gagal menghapus setoran: {$e->getMessage()}');</script>";
    }
}

// Ambil Dropdown Anggota
$stmt_anggota = $conn->query("SELECT id, nama FROM anggota ORDER BY nama ASC");
$list_anggota = $stmt_anggota->fetchAll(PDO::FETCH_ASSOC);

// Ambil Riwayat Simpanan
$stmt_simpanan = $conn->query("SELECT s.id, a.nama, s.jumlah, s.tanggal FROM simpanan s JOIN anggota a ON s.anggota_id = a.id ORDER BY s.tanggal DESC");
$data_simpanan = $stmt_simpanan->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Simpanan - Koperasi F.O.C</title>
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
        .page-title { margin-bottom: 25px; }
        .page-title h1 { font-size: 24px; font-weight: 700; }

        /* Form Box */
        .form-box { background: var(--putih); padding: 24px; border-radius: 12px; border: 1px solid #E2E8F0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .form-box h3 { font-size: 16px; margin-bottom: 20px; font-weight: 700; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--teks-abu); }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #CBD5E1; border-radius: 6px; outline: none; font-size: 14px; transition: 0.2s; background-color: var(--putih); }
        .form-group input:focus, .form-group select:focus { border-color: var(--merah-utama); box-shadow: 0 0 0 3px var(--merah-terang); }
        
        .btn-submit { background: var(--merah-utama); color: var(--putih); border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: var(--merah-gelap); }

        /* Table Box */
        .table-box { background: var(--putih); padding: 24px; border-radius: 12px; border: 1px solid #E2E8F0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .table-box h3 { font-size: 16px; margin-bottom: 20px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 14px; font-size: 13px; color: var(--teks-abu); border-bottom: 1px solid #E2E8F0; background: var(--abu-bg); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 16px 14px; font-size: 14px; border-bottom: 1px solid #E2E8F0; color: #334155; }
        
        /* Tombol Hapus */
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
            <a href="kelola_anggota.php">Data Anggota</a>
            <a href="kelola_simpanan.php" class="active">Simpanan Wajib</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-title">
            <h1>Pencatatan Simpanan Anggota</h1>
        </div>
        
        <div class="form-box">
            <h3>Catat Setoran Baru</h3>
            <form action="" method="POST">
                <div class="form-group">
                    <label>Pilih Anggota</label>
                    <select name="anggota_id" required>
                        <option value="">-- Pilih Anggota --</option>
                        <?php foreach($list_anggota as $anggota): ?>
                            <option value="<?= $anggota['id'] ?>"><?= htmlspecialchars($anggota['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah Setoran (Rp)</label>
                    <input type="number" name="jumlah" placeholder="Contoh: 50000" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Setor</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                </div>
                <button type="submit" name="tambah_simpanan" class="btn-submit">Simpan Setoran</button>
            </form>
        </div>

        <div class="table-box">
            <h3>Riwayat Simpanan Masuk</h3>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama Anggota</th>
                        <th>Jumlah Setoran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($data_simpanan) > 0): ?>
                        <?php foreach($data_simpanan as $row): ?>
                        <tr>
                            <td style="color: var(--teks-abu); font-size: 13px;"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                            <td style="font-weight: 600; color: var(--teks-gelap);"><?= htmlspecialchars($row['nama']) ?></td>
                            <td style="color: #059669; font-weight: 700;">+ Rp <?= number_format($row['jumlah'], 0, ',', '.') ?></td>
                            <td>
                                <a href="kelola_simpanan.php?hapus_id=<?= $row['id'] ?>" class="btn-hapus" onclick="return confirm('Yakin ingin membatalkan/menghapus catatan setoran ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--teks-abu);">Belum ada catatan simpanan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>