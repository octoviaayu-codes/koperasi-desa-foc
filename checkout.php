<?php
session_start();
require_once 'koneksi.php';

if (empty($_SESSION['keranjang'])) {
    header("Location: index.php");
    exit();
}

if (!isset($conn)) {
    die("Koneksi database tidak tersedia. Silakan periksa file koneksi.php");
}

$pesan_sukses = false;
$id_transaksi = 0;

$anggota_id = null;
$nama_pembeli = 'Tamu';

if (isset($_SESSION['user_id'])) {
    $stmt_anggota = $conn->prepare("SELECT id, nama FROM anggota WHERE user_id = ?");
    $stmt_anggota->execute([$_SESSION['user_id']]);
    $data_anggota = $stmt_anggota->fetch(PDO::FETCH_ASSOC);

    if ($data_anggota) {
        $anggota_id = $data_anggota['id'];
        $nama_pembeli = $data_anggota['nama'];
    } else {
        $nama_pembeli = $_SESSION['username'];
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $metode_bayar = $_POST['metode_bayar'];
    $status_bayar = $metode_bayar == 'Kasbon' ? 'Belum Lunas' : 'Selesai';
    $tenggang_hari = $metode_bayar == 'Kasbon' ? (int)$_POST['tenggang_hari'] : 0;
    
    // Hitung total belanja ulang dari session
    $total_belanja = 0;
    foreach ($_SESSION['keranjang'] as $id => $qty) {
        $harga = $_SESSION['detail_produk'][$id]['harga'];
        $total_belanja += ($harga * $qty);
    }

    try {
        $conn->beginTransaction();

        // A. Simpan data transaksi utama
        $sql_transaksi = "INSERT INTO transaksi (anggota_id, nama_pembeli, total_belanja, metode_bayar, status, tenggang_hari, tanggal) 
                          VALUES (:anggota_id, :nama, :total, :metode, :status, :tenggang, NOW())";
        $stmt = $conn->prepare($sql_transaksi);
        $stmt->execute([
            ':anggota_id' => $anggota_id,
            ':nama' => $nama_pembeli,
            ':total' => $total_belanja,
            ':metode' => $metode_bayar,
            ':status' => $status_bayar,
            ':tenggang' => $tenggang_hari
        ]);

        $id_transaksi = $conn->lastInsertId();

        // B. Persiapan potong stok dan simpan detail
        $sql_stok = "UPDATE barang SET stok = stok - ? WHERE id = ?";
        $stmt_stok = $conn->prepare($sql_stok);
        
        $sql_detail = "INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, subtotal) VALUES (?, ?, ?, ?)";
        $stmt_detail = $conn->prepare($sql_detail);

        // C. Eksekusi per barang di keranjang
        foreach ($_SESSION['keranjang'] as $id => $qty) {
            $subtotal = $_SESSION['detail_produk'][$id]['harga'] * $qty;
            $stmt_stok->execute([$qty, $id]);
            $stmt_detail->execute([$id_transaksi, $id, $qty, $subtotal]);
        }
        
        // D. --- LOGIKA KIRIM NOTIFIKASI LONCENG OTOMATIS ---
        if ($anggota_id) {
            $judul_notif = "🛒 Pembelian Berhasil!";
            $pesan_notif = "Transaksi TRX-" . str_pad($id_transaksi, 5, '0', STR_PAD_LEFT) . " sebesar Rp " . 
            number_format($total_belanja, 0, ',', '.') . " telah berhasil diproses.";
            
            if ($metode_bayar == 'Kasbon') {
                $pesan_notif .= " Ini adalah transaksi Kasbon. Harap lunasi tagihan Anda dalam waktu $tenggang_hari hari ke depan.";
            }

            $stmt_notif = $conn->prepare("INSERT INTO notifikasi (anggota_id, judul, pesan, tanggal) VALUES (?, ?, ?, NOW())");
            $stmt_notif->execute([$anggota_id, $judul_notif, $pesan_notif]);
        }
        
        // Simpan Permanen ke Database
        $conn->commit();
        
        // Bersihkan keranjang belanja
        unset($_SESSION['keranjang']);
        unset($_SESSION['detail_produk']);
        $pesan_sukses = true;

    } catch (Exception $e) {
        $conn->rollBack();
        die("Terjadi kesalahan saat memproses transaksi: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Koperasi F.O.C</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background-color: #F8F9FA; padding: 50px 5%; color: #2B2D42; display: flex; justify-content: center; }
        .checkout-container { background: #FFF; width: 100%; max-width: 600px; padding: 40px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-top: 5px solid #E63946; }
        h2 { text-align: center; margin-bottom: 25px; color: #E63946; }
        
        /* Box Sukses & Tombol Nota */
        .success-box { text-align: center; padding: 40px 20px; }
        .success-icon { font-size: 60px; color: #28A745; margin-bottom: 20px; }
        .btn-action-group { display: flex; gap: 15px; justify-content: center; margin-top: 25px; flex-wrap: wrap;}
        .btn-home { background: #E63946; color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-weight: bold; transition: 0.3s;}
        .btn-home:hover { background: #B32634; }
        .btn-print { background: #0F172A; color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-weight: bold; transition: 0.3s;}
        .btn-print:hover { background: #334155; }
        
        /* Form Checkout */
        .order-summary { background: #FFEDEE; padding: 20px; border-radius: 8px; margin-bottom: 25px; }
        .order-summary p { margin-bottom: 10px; font-weight: bold; display: flex; justify-content: space-between; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; font-size: 14px;}
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #DCE0E4; border-radius: 8px; font-size: 15px; }
        .form-group input:focus, .form-group select:focus { border-color: #E63946; outline: none; }
        
        .btn-submit { width: 100%; background: #E63946; color: #FFF; border: none; padding: 15px; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-submit:hover { background: #B32634; }
        .btn-kembali { display: block; text-align: center; margin-top: 20px; color: #6C757D; text-decoration: none; font-size: 14px;}
    </style>
</head>
<body>

    <div class="checkout-container">
        
        <?php if($pesan_sukses): ?>
            <div class="success-box">
                <div class="success-icon">✅</div>
                <h2>Transaksi Berhasil!</h2>
                <p>Terima kasih. Data belanja Anda telah tercatat dan stok telah dikurangi dari sistem.</p>
                <div class="btn-action-group">
                    <a href="cetak_nota.php?id=<?= $id_transaksi ?>" target="_blank" class="btn-print">🖨️ Cetak Nota</a>
                    <a href="index.php" class="btn-home">Kembali ke Beranda</a>
                </div>
            </div>
            
        <?php else: ?>
            <h2>Penyelesaian Pembayaran</h2>
            
            <?php 
                $grand_total = 0;
                foreach($_SESSION['keranjang'] as $id => $qty) {
                    $harga = $_SESSION['detail_produk'][$id]['harga'];
                    $grand_total += ($harga * $qty);
                }
            ?>
            
            <div class="order-summary">
                <p><span>Total Belanja Anda:</span> <span style="color: #E63946; font-size: 1.2rem;">Rp <?= number_format($grand_total, 0, ',', '.') ?></span></p>
            </div>

            <form action="checkout.php" method="POST">
                <div class="form-group">
                    <label>Nama Anggota</label>
                    <input type="text" value="<?= htmlspecialchars($nama_pembeli) ?>" disabled style=
                    "background-color: #F1F5F9; color: #64748B;">
                </div>

                <div class="form-group">
                    <label for="metode_bayar">Metode Pembayaran</label>
                    <select id="metode_bayar" name="metode_bayar" required onchange="togglePembayaran()">
                        <option value="Lunas">Bayar Lunas (Tunai / Transfer QR)</option>
                        <option value="Kasbon">Kasbon (Potong Gaji / Bayar Nanti)</option>
                    </select>
                </div>

                <div class="form-group" id="grup_lunas" style="display: block; background: #F8FAFC; padding: 20px; border-radius: 8px; border: 1px solid #E2E8F0; text-align: center;">
                    <p style="font-size: 14px; color: #475569; margin-bottom: 15px; font-weight: 500;">
                        Untuk pembayaran <i>cashless</i>, silakan scan kode QRIS di bawah ini menggunakan aplikasi mobile banking atau e-wallet Anda:
                    </p>
                    
                    <img src="qris_koperasi.jpeg" alt="QRIS Koperasi" style="width: 180px; height: 180px; object-fit: cover; border-radius: 12px; border: 3px solid #CBD5E1; margin-bottom: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
                    
                    <p style="font-size: 13px; font-weight: bold; color: #0F172A; background: #E2E8F0; padding: 10px; border-radius: 6px; display: inline-block;">
                        💵 Atau lakukan pembayaran uang tunai langsung kepada kasir Koperasi.
                    </p>
                </div>

                <div class="form-group" id="grup_tenggang" style="display: none; background: #FFFBEB; padding: 15px; border-radius: 8px; border: 1px solid #FDE68A;">
                    <label for="tenggang_hari" style="color: #B45309;">Waktu Tenggang Kasbon</label>
                    <select id="tenggang_hari" name="tenggang_hari">
                        <option value="7">7 Hari</option>
                        <option value="14">14 Hari</option>
                        <option value="30">30 Hari (1 Bulan)</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Konfirmasi Pesanan</button>
            </form>

            <a href="keranjang.php" class="btn-kembali">&larr; Batal & Kembali ke Keranjang</a>
            
            <script>
                function togglePembayaran() {
                    var metode = document.getElementById("metode_bayar").value;
                    var grupKasbon = document.getElementById("grup_tenggang");
                    var grupLunas = document.getElementById("grup_lunas");
                    
                    if (metode === "Kasbon") {
                        grupKasbon.style.display = "block";
                        grupLunas.style.display = "none";
                    } else {
                        grupKasbon.style.display = "none";
                        grupLunas.style.display = "block";
                    }
                }
                
                // Pastikan tampilan awal sudah menyesuaikan opsi default (Lunas)
                window.onload = togglePembayaran;
            </script>
        <?php endif; ?>

    </div>

</body>
</html>