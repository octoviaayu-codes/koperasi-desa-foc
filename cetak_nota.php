<?php
session_start();
require_once 'koneksi.php';

// Pastikan ada parameter ID transaksi yang dikirim
if (!isset($_GET['id'])) {
    die("Akses ditolak. ID Transaksi tidak ditemukan.");
}

$id_transaksi = $_GET['id'];

// Mengambil data utama dari tabel transaksi
$stmt = $conn->prepare("SELECT * FROM transaksi WHERE id = ?");
$stmt->execute([$id_transaksi]);
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    die("Transaksi tidak ditemukan di database.");
}

// Mengambil rincian barang dari tabel detail_transaksi dan barang
$stmt_detail = $conn->prepare("
    SELECT d.jumlah, d.subtotal, b.nama, b.harga 
    FROM detail_transaksi d 
    JOIN barang b ON d.barang_id = b.id 
    WHERE d.transaksi_id = ?
");
$stmt_detail->execute([$id_transaksi]);
$details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Transaksi #TRX-<?= str_pad($transaksi['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #eee; padding: 20px; color: #000; }
        
        .nota-container { 
            background: #fff; 
            width: 80%; 
            max-width: 450px; 
            margin: 0 auto; 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.1); 
        }
        
        .header { text-align: center; border-bottom: 2px dashed #000; padding-bottom: 15px; margin-bottom: 15px; }
        .header h1 { margin: 0; font-size: 24px; color: #DC2626; }
        .header p { margin: 5px 0 0; font-size: 13px; color: #333; }
        
        .info-transaksi { font-size: 14px; margin-bottom: 20px; line-height: 1.6; }
        .info-transaksi table { width: 100%; }
        .info-transaksi td:first-child { width: 40%; font-weight: bold; }
        
        .tabel-barang { width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 20px; }
        .tabel-barang th { border-bottom: 1px solid #000; padding: 8px 0; text-align: left; }
        .tabel-barang td { padding: 8px 0; border-bottom: 1px dashed #ccc; vertical-align: top;}
        .tabel-barang .right { text-align: right; }
        
        .total-section { font-size: 16px; font-weight: bold; text-align: right; border-top: 2px dashed #000; padding-top: 15px; margin-bottom: 20px; }
        
        .footer { text-align: center; font-size: 12px; color: #555; margin-top: 30px; border-top: 1px solid #eee; padding-top: 15px;}
        .btn-print { margin-top: 15px; padding: 10px 20px; cursor: pointer; background: #0F172A; color: white; border: none; border-radius: 4px; font-family: sans-serif; font-weight: bold;}
        
        /* Instruksi khusus saat layar dikonversi menjadi format cetak (Printer) */
        @media print {
            body { background: #fff; padding: 0; margin: 0; }
            .nota-container { width: 100%; max-width: 100%; box-shadow: none; border-radius: 0; padding: 10px; }
            .btn-print { display: none; /* Sembunyikan tombol print saat dicetak */ }
            .header h1 { color: #000; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="nota-container">
    <div class="header">
        <h1>KOPERASI F.O.C</h1>
        <p>Jl. Raya Banguntapan No. 45, Bantul, DIY<br>Telp: +62 812-3456-7890</p>
    </div>

    <div class="info-transaksi">
        <table>
            <tr>
                <td>No. Nota</td>
                <td>: TRX-<?= str_pad($transaksi['id'], 5, '0', STR_PAD_LEFT) ?></td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td>: <?= date('d M Y, H:i', strtotime($transaksi['tanggal'])) ?></td>
            </tr>
            <tr>
                <td>Pelanggan</td>
                <td>: <?= htmlspecialchars($transaksi['nama_pembeli']) ?></td>
            </tr>
            <tr>
                <td>Metode Bayar</td>
                <td>: <?= htmlspecialchars($transaksi['metode_bayar']) ?> 
                    <?php if($transaksi['metode_bayar'] == 'Kasbon') echo "(".$transaksi['tenggang_hari']." Hari)"; ?>
                </td>
            </tr>
            <tr>
                <td>Status Bayar</td>
                <td>: <?= htmlspecialchars($transaksi['status']) ?></td>
            </tr>
        </table>
    </div>

    <table class="tabel-barang">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($details as $d): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($d['nama']) ?><br>
                    <small style="color:#666;">@ Rp <?= number_format($d['harga'], 0, ',', '.') ?></small>
                </td>
                <td>x<?= $d['jumlah'] ?></td>
                <td class="right">Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total-section">
        TOTAL BAYAR: Rp <?= number_format($transaksi['total_belanja'], 0, ',', '.') ?>
    </div>

    <div class="footer">
        <p>Terima kasih telah berbelanja di Koperasi F.O.C.<br>Simpan nota ini sebagai bukti transaksi yang sah.</p>
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Ulang Nota</button>
    </div>
</div>

</body>
</html>