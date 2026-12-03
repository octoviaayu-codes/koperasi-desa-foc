<?php
session_start();

// Daftar nama file gambar 
$daftar_gambar = [
    1 => "beras.jpg",
    2 => "minyak.jpg",
    3 => "gula.jpg",
    4 => "telur.jpg",
    5 => "indomie.jpg",
    6 => "sabun.jpg",
    7 => "kopi.jpg",
    8 => "teh.jpg",
    9 => "tepung.jpg",
    10 => "susu.jpg"
];

// 1. Aksi Kosongkan Keranjang
if(isset($_GET['action']) && $_GET['action'] == 'clear') {
    unset($_SESSION['keranjang']);
    unset($_SESSION['detail_produk']);
    header("Location: keranjang.php");
    exit();
}

// 2. Aksi Tambah atau Kurang Jumlah Barang
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id_produk = $_GET['id'];
    
    // Jika tombol '+' diklik
    if($_GET['action'] == 'tambah') {
        $_SESSION['keranjang'][$id_produk] += 1;
    } 
    // Jika tombol '-' diklik
    elseif($_GET['action'] == 'kurang') {
        $_SESSION['keranjang'][$id_produk] -= 1;
        
        // Jika jumlah barang dikurangi sampai 0, hapus barang
        if($_SESSION['keranjang'][$id_produk] <= 0) {
            unset($_SESSION['keranjang'][$id_produk]);
            unset($_SESSION['detail_produk'][$id_produk]);
        }
    }
    
    header("Location: keranjang.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja - Koperasi.ID</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #F8F9FA; padding: 50px 5%; color: #0F172A; }
        
        .cart-container { background: #FFF; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); max-width: 1000px; margin: 0 auto; border-top: 4px solid #DC2626; }
        h2 { margin-bottom: 20px; font-size: 1.5rem; color: #0F172A; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 16px 15px; text-align: left; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        th { background-color: #F8FAFC; color: #64748B; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .total-row { font-weight: 700; font-size: 1.2rem; color: #DC2626; }
        
        /* CSS KHUSUS UNTUK FOTO DI KERANJANG */
        .cart-product-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .cart-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #E2E8F0;
        }

        /* Tombol Plus Minus */
        .btn-qty { display: inline-block; width: 32px; height: 32px; line-height: 32px; text-align: center; background-color: #F1F5F9; color: #334155; text-decoration: none; border-radius: 6px; font-weight: bold; transition: background 0.2s; }
        .btn-qty:hover { background-color: #DC2626; color: white; }
        .qty-number { display: inline-block; width: 40px; text-align: center; font-weight: 700; }

        .btn-kembali { display: inline-block; margin-bottom: 25px; color: #DC2626; text-decoration: none; font-weight: 600; font-size: 0.95rem; transition: 0.2s; }
        .btn-kembali:hover { color: #991B1B; }
        
        .btn-checkout { background: #DC2626; color: #FFF; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; float: right; margin-top: 25px; border: none; cursor: pointer; transition: 0.2s; font-size: 1rem; }
        .btn-checkout:hover { background: #991B1B; }
        
        .btn-clear { color: #64748B; text-decoration: none; float: right; margin-top: 35px; margin-right: 25px; font-size: 0.95rem; transition: 0.2s; }
        .btn-clear:hover { color: #DC2626; }
    </style>
</head>
<body>

    <div class="cart-container">
        <a href="index.php" class="btn-kembali">&larr; Lanjut Belanja</a>
        <h2>Keranjang Belanja Anda</h2>

        <?php if(!empty($_SESSION['keranjang'])): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Harga Satuan</th>
                        <th style="text-align: center;">Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $grand_total = 0;
                    foreach($_SESSION['keranjang'] as $id => $qty): 
                        $nama = isset($_SESSION['detail_produk'][$id]['nama']) ? $_SESSION['detail_produk'][$id]['nama'] : 'Produk Tidak Dikenal';
                        $harga = isset($_SESSION['detail_produk'][$id]['harga']) ? $_SESSION['detail_produk'][$id]['harga'] : 0;
                        
                        $subtotal = $harga * $qty;
                        $grand_total += $subtotal;

                        $nama_file_foto = isset($daftar_gambar[$id]) ? $daftar_gambar[$id] : 'default.jpg';
                    ?>
                    <tr>
                        <td>
                            <div class="cart-product-info">
                                <img src="<?= $nama_file_foto ?>" alt="<?= htmlspecialchars($nama) ?>" class="cart-img" onerror="this.src='https://via.placeholder.com/60x60?text=No+Image'">
                                <span style="font-weight: 600; color: #0F172A;"><?= htmlspecialchars($nama) ?></span>
                            </div>
                        </td>

                        <td style="color: #475569;">Rp <?= number_format($harga, 0, ',', '.') ?></td>
                        
                        <td style="text-align: center;">
                            <a href="keranjang.php?action=kurang&id=<?= $id ?>" class="btn-qty">-</a>
                            <span class="qty-number"><?= $qty ?></span>
                            <a href="keranjang.php?action=tambah&id=<?= $id ?>" class="btn-qty">+</a>
                        </td>

                        <td style="font-weight: 600; color: #0F172A;">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr class="total-row">
                        <td colspan="3" style="text-align: right; padding-top: 25px;">Total Keseluruhan:</td>
                        <td style="padding-top: 25px;">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
            
            <a href="checkout.php" class="btn-checkout">Proses Kasbon / Bayar &rarr;</a>
            <a href="keranjang.php?action=clear" class="btn-clear">Kosongkan Keranjang</a>
            <div style="clear: both;"></div>

        <?php else: ?>
            <p style="margin-top: 20px; color: #64748B;">Keranjang Anda masih kosong. Silakan pilih barang di katalog terlebih dahulu.</p>
            <?php endif; ?>
    </div>

</body>
</html>