# 🏪 Sistem Informasi Koperasi Desa (Koperasi F.O.C)

Aplikasi web berbasis **PHP & MySQL/MariaDB** untuk mendigitalisasi layanan koperasi desa, mencakup manajemen keanggotaan, transaksi simpan pinjam, hingga unit usaha toko kebutuhan pokok (*e-commerce* internal) dengan pembayaran QRIS dan cetak nota otomatis.

## ✨ Fitur Utama
- **Autentikasi & Manajemen Anggota:** Registrasi anggota baru, login multi-role (Admin & Anggota), serta pengelolaan data anggota.
- **Unit Simpan Pinjam:** Pengelolaan data simpanan anggota, pengajuan pinjaman, dan notifikasi status transaksi.
- **Toko Koperasi (E-Commerce):** Katalog barang kebutuhan pokok, fitur keranjang belanja, *checkout* dengan dukungan QRIS, dan fitur cetak nota transaksi.
- **Dashboard & Pelaporan Admin:** Ringkasan operasional koperasi, manajemen stok/barang, serta rekap laporan transaksi.

## 🛠️ Tech Stack
- **Back-End:** PHP (Native)
- **Front-End:** HTML5, CSS3 (Inter UI, Responsive Card Layout)
- **Database:** MySQL / MariaDB
- **Server Lokal:** Apache (XAMPP)

## 🚀 Cara Menjalankan di Lokal
1. *Clone* repositori ini ke dalam folder `htdocs` pada **XAMPP**.
2. Jalankan layanan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buat database baru di **phpMyAdmin** dan sesuaikan konfigurasi koneksi pada file `koneksi.php`.
4. Buka browser dan akses `http://localhost/koperasi-desa-foc/index.php`.
