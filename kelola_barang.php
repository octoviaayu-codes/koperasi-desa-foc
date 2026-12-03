<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$edit_id = '';
$edit_nama = '';
$edit_harga = '';
$edit_stok = '';
$edit_expired = '';

// Aksi: Tambah atau Update Barang
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = trim($_POST['nama']);
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $expired_date = !empty($_POST['expired_date']) ? $_POST['expired_date'] : NULL;

    if (!empty($_POST['id'])) {
        $stmt = $conn->prepare("UPDATE barang SET nama = ?, harga = ?, stok = ?, expired_date = ? WHERE id = ?");
        $stmt->execute([$nama, $harga, $stok, $expired_date, $_POST['id']]);
    } else {
        $stmt = $conn->prepare("INSERT INTO barang (nama, harga, stok, expired_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama, $harga, $stok, $expired_date]);
    }
    header("Location: kelola_barang.php");
    exit();
}

// Aksi: Hapus Barang
if (isset($_GET['hapus'])) {
    $stmt = $conn->prepare("DELETE FROM barang WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    header("Location: kelola_barang.php");
    exit();
}

// Aksi: Ambil Data untuk di-Edit
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM barang WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $data_edit = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($data_edit) {
        $edit_id = $data_edit['id'];
        $edit_nama = $data_edit['nama'];
        $edit_harga = $data_edit['harga'];
        $edit_stok = $data_edit['stok'];
        $edit_expired = $data_edit['expired_date'];
    }
}

$stmt = $conn->query("SELECT * FROM barang ORDER BY id DESC");
$barang = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Barang - Koperasi F.O.C</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --merah-utama: #DC2626; --merah-gelap: #991B1B; --merah-terang: #FEE2E2; --putih: #FFFFFF; --abu-bg: #F8FAFC; --teks-gelap: #0F172A; --teks-abu: #64748B; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--abu-bg); color: var(--teks-gelap); }
        .sidebar { width: 250px; height: 100vh; background-color: var(--merah-gelap); color: var(--putih); position: fixed; }
        .sidebar-header { padding: 24px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 20px; font-weight: 800; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu a { display: block; padding: 12px 24px; color: #FCA5A5; text-decoration: none; font-weight: 500; margin-bottom: 5px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: var(--merah-utama); color: var(--putih); border-left: 4px solid var(--putih); }
        .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 30px; }
        .flex-container { display: flex; gap: 20px; align-items: flex-start; }
        .form-box, .table-box { background: var(--putih); padding: 24px; border-radius: 12px; border: 1px solid #E2E8F0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .form-box { width: 35%; } .table-box { width: 65%; overflow-x: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; color: var(--teks-abu); }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #CBD5E1; border-radius: 6px; outline: none; font-size: 14px; }
        .form-group input:focus { border-color: var(--merah-utama); box-shadow: 0 0 0 3px var(--merah-terang); }
        .btn-submit { background: var(--merah-utama); color: var(--putih); border: none; padding: 12px 15px; border-radius: 6px; cursor: pointer; font-weight: 600; width: 100%; }
        .btn-submit:hover { background: var(--merah-gelap); }
        .btn-cancel { display: block; text-align: center; margin-top: 10px; color: var(--teks-abu); text-decoration: none; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        th { text-align: left; padding: 14px; font-size: 13px; color: var(--teks-abu); border-bottom: 1px solid #E2E8F0; background: var(--abu-bg); font-weight: 600; }
        td { padding: 14px; font-size: 14px; border-bottom: 1px solid #E2E8F0; }
        .action-links a { font-size: 12px; padding: 6px 10px; border-radius: 4px; text-decoration: none; font-weight: 600; margin-right: 5px; display: inline-block; margin-bottom: 4px;}
        .btn-edit { background: #FEF08A; color: #854D0E; }
        .btn-delete { background: #FECACA; color: #B91C1C; }
        .stok-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>📦 Koperasi F.O.C</h2></div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="kelola_barang.php" class="active">Katalog Sembako</a>
            <a href="laporan_transaksi.php">Laporan Transaksi</a>
            <a href="kelola_anggota.php">Data Anggota</a>
            <a href="kelola_simpanan.php">Simpanan Wajib</a>
        </div>
    </div>

    <div class="main-content">
        <h1 style="margin-bottom: 20px; font-size: 24px;">Katalog Sembako</h1>
        <div class="flex-container">
            <div class="form-box">
                <h3 style="margin-bottom: 15px; font-size: 16px;"><?= $edit_id ? '✏️ Edit Barang' : '➕ Tambah Barang Baru' ?></h3>
                <form action="kelola_barang.php" method="POST">
                    <input type="hidden" name="id" value="<?= $edit_id ?>">
                    <div class="form-group">
                        <label>Nama Barang</label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($edit_nama) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Harga Jual (Rp)</label>
                        <input type="number" name="harga" value="<?= $edit_harga ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Stok Barang</label>
                        <input type="number" name="stok" value="<?= $edit_stok !== '' ? $edit_stok : 0 ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Kedaluwarsa (Expired)</label>
                        <input type="date" name="expired_date" value="<?= $edit_expired ?>">
                    </div>
                    <button type="submit" class="btn-submit"><?= $edit_id ? 'Simpan Perubahan' : 'Tambahkan Barang' ?></button>
                    <?php if($edit_id): ?> <a href="kelola_barang.php" class="btn-cancel">Batal Edit</a> <?php endif; ?>
                </form>
            </div>

            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Expired</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($barang as $b): ?>
                        <tr>
                            <td style="font-weight: 500; color: #0F172A;"><?= htmlspecialchars($b['nama']) ?></td>
                            <td>Rp <?= number_format($b['harga'], 0, ',', '.') ?></td>
                            <td>
                                <span class="stok-badge" style="background: <?= $b['stok'] > 5 ? '#BBF7D0' : '#FECACA' ?>; color: <?= $b['stok'] > 5 ? '#166534' : '#991B1B' ?>;">
                                    <?= $b['stok'] ?> Unit
                                </span>
                            </td>
                            <td style="font-size: 13px; color: #64748B;">
                                <?= $b['expired_date'] ? date('d M Y', strtotime($b['expired_date'])) : '-' ?>
                            </td>
                            <td class="action-links">
                                <a href="kelola_barang.php?edit=<?= $b['id'] ?>" class="btn-edit">Edit</a>
                                <a href="kelola_barang.php?hapus=<?= $b['id'] ?>" class="btn-delete" onclick="return confirm('Hapus barang ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>