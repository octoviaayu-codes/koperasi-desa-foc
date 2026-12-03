<?php
session_start();
require_once 'koneksi.php';

// --- LOGIKA NOTIFIKASI DINAMIS ---
$notifikasi = [];
$unread_count = 0;

if (isset($_SESSION['user_id']) && $_SESSION['role'] != 'admin') {
    // Cari id anggota
    $stmt_angg = $conn->prepare("SELECT id FROM anggota WHERE user_id = ?");
    $stmt_angg->execute([$_SESSION['user_id']]);
    $anggota = $stmt_angg->fetch();
    
    if ($anggota) {
        $angg_id = $anggota['id'];
        
        // 1. Cek Kasbon Mendekati Jatuh Tempo (H-3 dan Terlambat)
        $stmt_kasbon = $conn->prepare("SELECT id, tenggang_hari, tanggal FROM transaksi WHERE anggota_id = ? AND status = 'Belum Lunas' AND metode_bayar = 'Kasbon'");
        $stmt_kasbon->execute([$angg_id]);
        $kasbon_list = $stmt_kasbon->fetchAll();
        
        foreach ($kasbon_list as $kb) {
            $jatuh_tempo = strtotime("+" . $kb['tenggang_hari'] . " days", strtotime($kb['tanggal']));
            $sisa_hari = floor(($jatuh_tempo - time()) / (60 * 60 * 24));
            
            // Jika masa tenggang tinggal 3 hari atau kurang
            if ($sisa_hari <= 3 && $sisa_hari >= 0) {
                $judul_pengingat = "⚠️ Peringatan Jatuh Tempo";
                $pesan_pengingat = "Tagihan Kasbon TRX-" . str_pad($kb['id'], 5, '0', STR_PAD_LEFT) . 
                " Anda akan jatuh tempo dalam $sisa_hari hari. Segera lakukan pelunasan untuk menghindari denda.";
                
                // Cek agar sistem tidak mengirim notif berulang di hari yang sama
                $cek_notif = $conn->prepare("SELECT id FROM notifikasi WHERE anggota_id = ? AND pesan = ? AND DATE(tanggal) = CURDATE()");
                $cek_notif->execute([$angg_id, $pesan_pengingat]);
                
                if ($cek_notif->rowCount() == 0) {
                    $conn->prepare("INSERT INTO notifikasi (anggota_id, judul, pesan, tanggal) VALUES (?, ?, ?, NOW())")
                    ->execute([$angg_id, $judul_pengingat, $pesan_pengingat]);
                }
            } elseif ($sisa_hari < 0) {
                $judul_pengingat = "❌ Tagihan Terlambat!";
                $pesan_pengingat = "Tagihan Kasbon TRX-" . str_pad($kb['id'], 5, '0', STR_PAD_LEFT) . 
                " Anda TELAH MELEWATI batas waktu. Harap segera hubungi admin Koperasi.";
                
                $cek_notif = $conn->prepare("SELECT id FROM notifikasi WHERE anggota_id = ? AND pesan = ? AND DATE(tanggal) = CURDATE()");
                $cek_notif->execute([$angg_id, $pesan_pengingat]);
                if ($cek_notif->rowCount() == 0) {
                    $conn->prepare("INSERT INTO notifikasi (anggota_id, judul, pesan, tanggal) VALUES (?, ?, ?, NOW())")
                    ->execute([$angg_id, $judul_pengingat, $pesan_pengingat]);
                }
            }
        }

        // 2. Tarik semua notifikasi untuk ditampilkan di Lonceng
        $stmt_notif = $conn->prepare("SELECT * FROM notifikasi WHERE anggota_id = ? ORDER BY tanggal DESC LIMIT 10");
        $stmt_notif->execute([$angg_id]);
        $notifikasi = $stmt_notif->fetchAll(PDO::FETCH_ASSOC);
        
        // 3. Hitung pesan yang belum dibaca
        $stmt_unread = $conn->prepare("SELECT COUNT(*) FROM notifikasi WHERE anggota_id = ? AND is_read = 0");
        $stmt_unread->execute([$angg_id]);
        $unread_count = $stmt_unread->fetchColumn();
    }
}

// Mengambil data barang
$stmt = $conn->query("SELECT * FROM barang ORDER BY id ASC");
$produk_koperasi = $stmt->fetchAll(PDO::FETCH_ASSOC);
$produk_laris = array_slice($produk_koperasi, 0, 4);

$daftar_gambar = [ 1 => "beras.jpg", 2 => "minyak.jpg", 3 => "gula.jpg", 4 => "telur.jpg", 5 => "indomie.jpg", 6 => "sabun.jpg", 7 => "kopi.jpg", 8 => "teh.jpg", 9 => "tepung.jpg", 10 => "susu.jpg" ];

$total_item = isset($_SESSION['keranjang']) ? array_sum($_SESSION['keranjang']) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koperasi.ID - Beranda</title>
    <style>
        :root { --merah-utama: #DC2626; --merah-gelap: #991B1B; --putih-utama: #FFFFFF; --abu-terang: #F8F9FA; --teks-gelap: #0F172A; --teks-abu: #64748B; --emas: #F59E0B; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--abu-terang); color: var(--teks-gelap); scroll-behavior: smooth; }
        a { text-decoration: none; }

        header { display: flex; justify-content: space-between; align-items: center; padding: 20px 5%; background-color: var(--putih-utama); box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .logo { font-size: 24px; font-weight: 800; color: var(--merah-utama); }
        .nav-links { display: flex; align-items: center; }
        .nav-links a { margin: 0 15px; color: var(--teks-gelap); font-weight: 600; transition: color 0.3s; font-size: 0.95rem; }
        .nav-links a:hover { color: var(--merah-utama); }
        .cart-icon { display: flex; align-items: center; color: var(--merah-utama) !important; font-weight: bold; }
        .cart-badge { background-color: var(--merah-utama); color: white; padding: 2px 8px; border-radius: 20px; font-size: 12px; margin-left: 5px; }
        
        .btn-login { background-color: var(--merah-utama); color: var(--putih-utama) !important; padding: 10px 25px; border-radius: 30px; font-weight: bold; transition: background 0.3s; margin-left: 15px; }
        .btn-login:hover { background-color: var(--merah-gelap); }
        .user-greeting { font-weight: 600; color: var(--teks-gelap); margin-left: 20px; padding-left: 20px; border-left: 2px solid #E2E8F0; display: flex; align-items: center; gap: 8px;}
        .user-greeting span { color: var(--merah-utama); }

        /* === CSS NOTIFIKASI LONCENG === */
        .notification-wrapper { position: relative; margin-left: 15px; display: flex; align-items: center; cursor: pointer; user-select: none; }
        .bell-icon { font-size: 22px; transition: transform 0.2s; }
        .bell-icon:hover { transform: scale(1.1); }
        .notif-badge { position: absolute; top: -5px; right: -5px; background: var(--merah-utama); color: white; font-size: 10px; font-weight: bold; padding: 2px 5px; border-radius: 50%; border: 2px solid var(--putih-utama); line-height: 1;}
        
        .notif-dropdown { display: none; position: absolute; top: 40px; right: -50px; width: 340px; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); border: 1px solid #E2E8F0; z-index: 1000; overflow: hidden; }
        .notif-dropdown.show { display: block; animation: slideDown 0.2s ease-out; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        .notif-header { padding: 15px 20px; background: #F8FAFC; border-bottom: 1px solid #E2E8F0; font-weight: 700; font-size: 14px; display: flex; justify-content: space-between; align-items: center; }
        .mark-read { font-size: 12px; color: var(--merah-utama); cursor: pointer; font-weight: 600; text-decoration: none; }
        .mark-read:hover { text-decoration: underline; }
        .notif-body { max-height: 350px; overflow-y: auto; }
        .notif-item { padding: 16px 20px; border-bottom: 1px solid #F1F5F9; transition: 0.2s; display: flex; flex-direction: column; gap: 4px; }
        .notif-item:hover { background: #F8FAFC; }
        .notif-item.unread { background: #FFF0F1; } /* Warna bg muda jika belum dibaca */
        .notif-title { font-weight: 700; font-size: 13px; color: var(--teks-gelap); }
        .notif-desc { font-size: 12px; color: var(--teks-abu); line-height: 1.5; }
        .notif-time { font-size: 10px; color: #94A3B8; margin-top: 4px; font-weight: 600;}
        .notif-empty { padding: 40px 20px; text-align: center; color: var(--teks-abu); font-size: 13px; }

        .hero { display: flex; align-items: center; justify-content: space-between; padding: 80px 5%; background-color: var(--putih-utama); }
        .hero-text { width: 50%; }
        .badge { display: inline-block; background-color: #FFEDEE; color: var(--merah-utama); padding: 6px 16px; border-radius: 20px; font-size: 0.9rem; font-weight: bold; margin-bottom: 20px; }
        .hero-text h1 { font-size: 3.5rem; line-height: 1.2; margin-bottom: 20px; color: var(--teks-gelap); }
        .hero-text p { font-size: 1.1rem; color: var(--teks-abu); margin-bottom: 40px; line-height: 1.6; }
        .hero-image { width: 45%; height: 400px; background: linear-gradient(135deg, #FFEDEE 0%, #FFFFFF 100%); border-radius: 20px; 
        display: flex; align-items: center; justify-content: center; overflow: hidden; box-shadow: 0 10px 30px rgba(230,57,70,0.1); }

        .features-bar { display: flex; justify-content: space-around; padding: 35px 5%; background-color: var(--putih-utama); border-top: 1px solid #EEEEEE; border-bottom: 1px solid #EEEEEE; }
        .feature-item { display: flex; align-items: center; gap: 15px; }
        .feature-icon { font-size: 28px; color: var(--merah-utama); }
        .feature-text h4 { font-size: 1.05rem; color: var(--teks-gelap); margin-bottom: 4px; }
        .feature-text p { font-size: 0.9rem; color: var(--teks-abu); }

        .section-container { padding: 80px 5%; }
        .section-title { text-align: center; margin-bottom: 50px; }
        .section-title h2 { font-size: 2.2rem; color: var(--teks-gelap); margin-bottom: 10px; }
        .section-title p { color: var(--teks-abu); font-size: 1.1rem; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 30px; }

        .product-card { background-color: var(--putih-utama); padding: 25px; border-radius: 16px; box-shadow: 0 5px 20px rgba(0,0,0,0.03); text-align: center; transition: transform 0.3s, box-shadow 0.3s; 
        border-bottom: 5px solid var(--putih-utama); display: flex; flex-direction: column; justify-content: space-between; position: relative; }
        .product-card:hover { transform: translateY(-8px); border-bottom: 5px solid var(--merah-utama); box-shadow: 0 15px 30px rgba(0,0,0,0.08); }
        .product-img { width: 100%; height: 180px; object-fit: cover; border-radius: 12px; margin-bottom: 15px; background-color: #F8F9FA; border: 1px solid #EEEEEE; }
        .badge-laris { position: absolute; top: 35px; left: 35px; background-color: var(--emas); color: white; padding: 5px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: bold; box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3); }
        .product-card h3 { font-size: 1.1rem; margin-bottom: 5px; color: var(--teks-gelap); min-height: 40px; }
        .harga { font-size: 1.3rem; color: var(--merah-utama); font-weight: bold; margin-bottom: 15px; }
        
        .info-bar { background: #F1F5F9; border-radius: 8px; padding: 10px; margin-bottom: 20px; font-size: 0.85rem; display: flex; justify-content: space-between; color: #475569; font-weight: 600;}
        .stok-aman { color: #10B981; } .stok-habis { color: #DC2626; }
        
        .btn-beli { background-color: #FFF0F1; color: var(--merah-utama); border: 2px solid var(--merah-utama); padding: 12px; border-radius: 8px; font-weight: bold; font-size: 1rem; cursor: pointer; width: 100%; transition: 0.3s; }
        .btn-beli:hover { background-color: var(--merah-utama); color: var(--putih-utama); }
        .btn-habis { background-color: #E2E8F0; color: #94A3B8; border: 2px solid #E2E8F0; padding: 12px; border-radius: 8px; font-weight: bold; font-size: 1rem; width: 100%; cursor: not-allowed; }
        .btn-warning { background-color: #FEF2F2; color: #991B1B; border: 2px solid #FECACA; padding: 12px; border-radius: 8px; font-weight: bold; font-size: 0.95rem; width: 100%; cursor: not-allowed; }

        .bg-gray { background-color: var(--putih-utama); }
        .testi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        .testi-card { background: var(--abu-terang); padding: 35px; border-radius: 16px; position: relative; border: 1px solid #EEEEEE; }
        .stars { color: var(--emas); font-size: 1.3rem; margin-bottom: 15px; letter-spacing: 2px; }
        .testi-text { font-size: 1rem; color: var(--teks-abu); font-style: italic; margin-bottom: 25px; line-height: 1.7; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-avatar { width: 55px; height: 55px; border-radius: 50%; background-color: #DCE0E4; object-fit: cover; border: 2px solid var(--putih-utama); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .user-name { font-weight: bold; color: var(--teks-gelap); font-size: 1.05rem; }
        .user-role { font-size: 0.85rem; color: var(--teks-abu); margin-top: 3px; }

        .contact-section { background-color: var(--abu-bg); padding: 100px 5%; position: relative; }
        .contact-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 50px; align-items: center; }
        .contact-info { display: flex; flex-direction: column; gap: 20px; }
        .contact-item { background: var(--putih-utama); padding: 30px; border-radius: 16px; display: flex; align-items: flex-start; gap: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); border: 1px solid #F1F5F9; 
        transition: all 0.3s ease; position: relative; overflow: hidden; z-index: 1; }
        .contact-item:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(220,38,38,0.08); border-color: #FEE2E2; }
        .contact-item::before { content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 4px; background: var(--merah-utama); transform: scaleY(0); transition: transform 0.3s ease; transform-origin: bottom; z-index: -1; }
        .contact-item:hover::before { transform: scaleY(1); }
        .contact-icon { font-size: 28px; background: linear-gradient(135deg, #FFF0F1 0%, #FEE2E2 100%); color: var(--merah-utama); width: 65px; height: 65px; display: flex; align-items: center; justify-content: center; 
        border-radius: 14px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(220,38,38,0.1); }
        .contact-detail h4 { color: var(--teks-gelap); margin-bottom: 8px; font-size: 1.15rem; font-weight: 700; }
        .contact-detail p { color: var(--teks-abu); line-height: 1.6; font-size: 0.95rem; }
        
        .map-wrapper { background: var(--putih-utama); padding: 12px; border-radius: 24px; box-shadow: 0 15px 40px rgba(0,0,0,0.06); }
        .map-container { width: 100%; height: 420px; border-radius: 16px; overflow: hidden; }
        
        footer { background-color: #0F172A; color: #94A3B8; padding: 5px 5% 10px; border-top: 2px solid var(--merah-utama); }
        .footer-content { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1E293B; padding-bottom: 30px; margin-bottom: 30px; flex-wrap: wrap; gap: 20px;}
        .footer-logo { font-size: 28px; font-weight: 800; color: var(--putih-utama); }
        .footer-logo span { color: var(--merah-utama); }
        .footer-links a { color: #94A3B8; margin-left: 20px; text-decoration: none; transition: 0.3s; font-weight: 500; }
        .footer-links a:hover { color: var(--putih-utama); }
        .footer-bottom { text-align: center; font-size: 0.9rem; }
    </style>
</head>
<body>
    <header>
        <a href="#" class="logo">Koperasi F.O.C</a>
        <div class="nav-links">
            <a href="#">Beranda</a>
            <a href="#laris">Terlaris</a>
            <a href="#produk">Katalog</a>
            <a href="#ulasan">Ulasan</a>
            <a href="#kontak">Kontak</a>
            
            <a href="keranjang.php" class="cart-icon" style="margin-left: 20px;">
                🛒 <span class="cart-badge"><?= $total_item ?></span>
            </a>
            
            <?php if(isset($_SESSION['username'])): ?>
                
                <div class="notification-wrapper" onclick="toggleNotif()">
                    <div class="bell-icon">🔔</div>
                    <?php if($unread_count > 0): ?>
                        <span class="notif-badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                    
                    <div class="notif-dropdown" id="notifDropdown" onclick="event.stopPropagation()">
                        <div class="notif-header">
                            Notifikasi Anda
                            <?php if($unread_count > 0): ?>
                                <a href="baca_notif.php" class="mark-read">Tandai sudah dibaca</a>
                            <?php endif; ?>
                        </div>
                        <div class="notif-body">
                            <?php if(count($notifikasi) > 0): ?>
                                <?php foreach($notifikasi as $n): ?>
                                    <div class="notif-item <?= $n['is_read'] == 0 ? 'unread' : '' ?>">
                                        <div class="notif-title"><?= htmlspecialchars($n['judul']) ?></div>
                                        <div class="notif-desc"><?= htmlspecialchars($n['pesan']) ?></div>
                                        <div class="notif-time"><?= date('d M Y, H:i', strtotime($n['tanggal'])) ?></div>
                                    </div>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="notif-empty">Belum ada pemberitahuan baru saat ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="user-greeting">
                     Halo <span><?= htmlspecialchars($_SESSION['username']) ?></span>
                </div>
                <a href="logout.php" class="btn-login" style="background-color: #0F172A;">Keluar</a>
            <?php else: ?>
                <a href="login.php" class="btn-login">Login Anggota</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="hero">
        <div class="hero-text">
            <span class="badge">Sistem Terintegrasi 2026</span>
            <h1>Penuhi Kebutuhan, Majukan Usaha Bersama</h1>
            <p>Sediakan berbagai kebutuhan sembako dengan harga terjangkau. Anggota koperasi dapat menikmati fasilitas bayar tunda (kasbon) yang dipotong langsung saat gajian dengan transparan.</p>
        </div>
        <div class="hero-image">
            <img src="foc.png" alt="Ilustrasi Belanja" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='https://via.placeholder.com/600x400?text=Koperasi.ID'">
        </div>
    </section>

    <section class="features-bar">
        <div class="feature-item">
            <div class="feature-icon">🛍️</div>
            <div class="feature-text">
                <h4>Barang Berkualitas</h4>
                <p>Sembako pilihan terbaik</p>
            </div>
        </div>
        <div class="feature-item">
            <div class="feature-icon">💳</div>
            <div class="feature-text">
                <h4>Fasilitas Kasbon</h4>
                <p>Belanja sekarang, bayar nanti</p>
            </div>
        </div>
        <div class="feature-item">
            <div class="feature-icon">💸</div>
            <div class="feature-text">
                <h4>Sisa Hasil Usaha (SHU)</h4>
                <p>Keuntungan dibagikan adil</p>
            </div>
        </div>
    </section>

    <section id="laris" class="section-container bg-gray">
        <div class="section-title">
            <h2>Produk Paling Laris</h2>
            <p>Sembako favorit yang paling sering dibeli oleh anggota koperasi F.O.C bulan ini.</p>
        </div>
        
        <div class="products-grid">
            <?php foreach($produk_laris as $item): ?>
            <div class="product-card">
                <div class="badge-laris">Paling Dicari</div>
                <?php 
                    $id = $item['id'];
                    $foto = isset($daftar_gambar[$id]) ? $daftar_gambar[$id] : 'default.jpg';
                    $stok_asli = $item['stok'];
                    
                    $is_expired_soon = false;
                    $pesan_expired = "";
                    $expired_date = $item['expired_date'];
                    
                    if (!empty($expired_date)) {
                        $selisih_hari = floor((strtotime($expired_date) - time()) / (60 * 60 * 24));
                        
                        if ($selisih_hari < 0) {
                            $is_expired_soon = true;
                            $pesan_expired = "Kedaluwarsa";
                        } elseif ($selisih_hari <= 7) { 
                            $is_expired_soon = true;
                            $pesan_expired = "Mendekati Kedaluwarsa";
                        }
                    }
                    $expired_text = $expired_date ? date('d M Y', strtotime($expired_date)) : '-';
                ?>
                <img src="<?= $foto ?>" alt="<?= htmlspecialchars($item['nama']) ?>" class="product-img" onerror="this.src='https://via.placeholder.com/200x180?text=No+Image'">

                <div>
                    <h3><?= htmlspecialchars($item['nama']) ?></h3>
                    <p class="harga">Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                    
                    <div class="info-bar">
                        <span>Stok: <span class="<?= $stok_asli > 0 ? 'stok-aman' : 'stok-habis' ?>"><?= $stok_asli ?></span></span>
                        <span>Exp: <span class="<?= $is_expired_soon ? 'stok-habis' : 'stok-aman' ?>"><?= $expired_text ?></span></span>
                    </div>
                </div>
                
                <form action="tambah_keranjang.php" method="POST">
                    <input type="hidden" name="id_produk" value="<?= $item['id'] ?>">
                    <input type="hidden" name="nama_produk" value="<?= $item['nama'] ?>">
                    <input type="hidden" name="harga_produk" value="<?= $item['harga'] ?>">
                    <input type="hidden" name="stok_tersedia" value="<?= $stok_asli ?>">
                    <input type="hidden" name="expired_date" value="<?= $expired_date ?>">
                    
                    <?php if($is_expired_soon): ?>
                        <button type="button" class="btn-warning" disabled><?= $pesan_expired ?></button>
                    <?php elseif($stok_asli > 0): ?>
                        <button type="submit" class="btn-beli">Tambah ke Keranjang</button>
                    <?php else: ?>
                        <button type="button" class="btn-habis" disabled>Stok Habis</button>
                    <?php endif; ?>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="produk" class="section-container">
        <div class="section-title">
            <h2>Katalog Kebutuhan Harian</h2>
            <p>Eksplorasi seluruh daftar sembako yang tersedia di Koperasi F.O.C</p>
        </div>
        
        <div class="products-grid">
            <?php foreach($produk_koperasi as $item): ?>
            <div class="product-card">
                <?php 
                    $id = $item['id'];
                    $foto = isset($daftar_gambar[$id]) ? $daftar_gambar[$id] : 'default.jpg';
                    $stok_asli = $item['stok'];
                    
                    $is_expired_soon = false;
                    $pesan_expired = "";
                    $expired_date = $item['expired_date'];
                    
                    if (!empty($expired_date)) {
                        $selisih_hari = floor((strtotime($expired_date) - time()) / (60 * 60 * 24));
                        
                        if ($selisih_hari < 0) {
                            $is_expired_soon = true;
                            $pesan_expired = "Kedaluwarsa";
                        } elseif ($selisih_hari <= 7) {
                            $is_expired_soon = true;
                            $pesan_expired = "Hampir Kedaluwarsa";
                        }
                    }
                    $expired_text = $expired_date ? date('d M Y', strtotime($expired_date)) : '-';
                ?>
                <img src="<?= $foto ?>" alt="<?= htmlspecialchars($item['nama']) ?>" class="product-img" onerror="this.src='https://via.placeholder.com/200x180?text=No+Image'">
                <div>
                    <h3><?= htmlspecialchars($item['nama']) ?></h3>
                    <p class="harga">Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                    
                    <div class="info-bar">
                        <span>Stok: <span class="<?= $stok_asli > 0 ? 'stok-aman' : 'stok-habis' ?>"><?= $stok_asli ?></span></span>
                        <span>Exp: <span class="<?= $is_expired_soon ? 'stok-habis' : 'stok-aman' ?>"><?= $expired_text ?></span></span>
                    </div>
                </div>
                
                <form action="tambah_keranjang.php" method="POST">
                    <input type="hidden" name="id_produk" value="<?= $item['id'] ?>">
                    <input type="hidden" name="nama_produk" value="<?= $item['nama'] ?>">
                    <input type="hidden" name="harga_produk" value="<?= $item['harga'] ?>">
                    <input type="hidden" name="stok_tersedia" value="<?= $stok_asli ?>">
                    <input type="hidden" name="expired_date" value="<?= $expired_date ?>">
                    
                    <?php if($is_expired_soon): ?>
                        <button type="button" class="btn-warning" disabled><?= $pesan_expired ?></button>
                    <?php elseif($stok_asli > 0): ?>
                        <button type="submit" class="btn-beli">Tambah ke Keranjang</button>
                    <?php else: ?>
                        <button type="button" class="btn-habis" disabled>Stok Habis</button>
                    <?php endif; ?>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="ulasan" class="section-container bg-gray">
        <div class="section-title">
            <h2>Apa Kata Anggota Kami?</h2>
            <p>Testimoni nyata dari anggota yang telah merasakan manfaat Koperasi F.O.C</p>
        </div>

        <div class="testi-grid">
            <div class="testi-card">
                <div class="stars">★★★★★</div>
                <p class="testi-text">"Fasilitas kasbonnya sangat membantu saat akhir bulan. Sembako yang dijual juga selalu segar dan harganya lebih bersahabat dibanding minimarket luar."</p>
                <div class="user-info">
                    <img src="user1.jpeg" alt="Budi Santoso" class="user-avatar" onerror="this.src='https://ui-avatars.com/api/?name=Budi+Santoso&background=DCE0E4&color=0F172A'">
                    <div>
                        <p class="user-name">Justivan Intifadhah Afif</p>
                        <p class="user-role">Kedai Vape</p>
                    </div>
                </div>
            </div>

            <div class="testi-card">
                <div class="stars">★★★★★</div>
                <p class="testi-text">"Sistem website-nya sangat transparan. Sejak daftar jadi anggota, saya bisa memantau simpanan wajib saya dan belanja kebutuhan dapur dengan mudah dari HP."</p>
                <div class="user-info">
                    <img src="user2.jpeg" alt="Siti Aminah" class="user-avatar" onerror="this.src='https://ui-avatars.com/api/?name=Siti+Aminah&background=DCE0E4&color=0F172A'">
                    <div>
                        <p class="user-name">Marthinus Simon kaha Jr</p>
                        <p class="user-role">CEO Warteg</p>
                    </div>
                </div>
            </div>

            <div class="testi-card">
                <div class="stars">★★★★☆</div>
                <p class="testi-text">"Pengajuan pinjaman untuk modal tambahan angkringan saya diproses dengan sangat cepat oleh admin. Koperasi ini benar-benar mendukung usaha kecil."</p>
                <div class="user-info">
                    <img src="user3.jpeg" alt="Rizky Pratama" class="user-avatar" onerror="this.src='https://ui-avatars.com/api/?name=Rizky+Pratama&background=DCE0E4&color=0F172A'">
                    <div>
                        <p class="user-name">William Pierre Machaselano Irwan Mamonto</p>
                        <p class="user-role">Peminjam Modal Usaha</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="kontak" class="contact-section">
        <div class="section-title">
            <h2>Kontak & Lokasi Koperasi</h2>
            <p>Kunjungi kantor pelayanan kami atau hubungi admin untuk bantuan layanan.</p>
        </div>

        <div class="contact-grid">
            <div class="contact-info">
                <div class="contact-item">
                    <div class="contact-icon">📍</div>
                    <div class="contact-detail">
                        <h4>Alamat Kantor</h4>
                        <p>Koperasi Desa F.O.C<br>Jl. Raya Banguntapan No. 45<br>Bantul, Daerah Istimewa Yogyakarta 55198</p>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon">📞</div>
                    <div class="contact-detail">
                        <h4>Telepon & WhatsApp</h4>
                        <p>+62 812-3456-7890<br>Layanan Anggota: Senin - Jumat (08:00 - 16:00)</p>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon">✉️</div>
                    <div class="contact-detail">
                        <h4>Email Resmi</h4>
                        <p>halo@koperasi.id<br>support.anggota@koperasi.id</p>
                    </div>
                </div>
            </div>

            <div class="map-wrapper">
                <div class="map-container">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31622.6105740445!2d110.38883655!3d-7.81883135!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a5701a2ae1c23%3A0x77ae7428d0db3164!2s
                                Banguntapan%2C%20Bantul%20Regency%2C%20Special%20Region%20of%20Yogyakarta!5e0!3m2!1sen!2sid!4v1700000000000!5m2!1sen!2sid" 
                                width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-content">
            <div class="footer-logo">Koperasi<span> F.O.C</span></div>
            <div class="footer-links">
                <a href="#">Beranda</a>
                <a href="#laris">Terlaris</a>
                <a href="#produk">Katalog</a>
                <a href="#ulasan">Ulasan</a>
                <a href="#kontak">Kontak</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>Hak Cipta © 2026 Koperasi F.O.C - Dirancang untuk Kesejahteraan Anggota.</p>
            <p style="opacity: 0.6; margin-top: 8px;">Sistem Informasi Koperasi Simpan Pinjam & Serba Usaha</p>
        </div>
    </footer>

    <script>
        function toggleNotif() {
            document.getElementById('notifDropdown').classList.toggle('show');
        }

        // Jika klik sembarang di luar notifikasi, maka dropdown akan tertutup
        window.onclick = function(event) {
            if (!event.target.matches('.bell-icon') && !event.target.closest('.notification-wrapper')) {
                var dropdowns = document.getElementsByClassName("notif-dropdown");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
    </script>
</body>
</html>