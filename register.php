<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $nama = trim($_POST['nama']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);
    $role = 'anggota'; // Otomatis mendaftar sebagai anggota biasa

    try {
        // Memulai transaksi database agar data sinkron antara tabel users dan anggota
        $conn->beginTransaction();

        // 1. Simpan ke tabel users untuk data login
        $stmt_user = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt_user->execute([$username, $password, $role]);
        $user_id = $conn->lastInsertId(); // Mengambil ID user yang baru saja dibuat

        // 2. Simpan profil lengkap ke tabel anggota
        $stmt_anggota = $conn->prepare("INSERT INTO anggota (user_id, nama, no_hp, alamat) VALUES (?, ?, ?, ?)");
        $stmt_anggota->execute([$user_id, $nama, $no_hp, $alamat]);

        $conn->commit();
        echo "<script>alert('Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.'); window.location='login.php';</script>";
    } catch (Exception $e) {
        $conn->rollBack();
        echo "<script>alert('Pendaftaran gagal. Pastikan Username belum digunakan oleh orang lain.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendaftaran Anggota - Koperasi.ID</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #F8FAFC; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        
        .register-card { background: #FFFFFF; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); width: 100%; max-width: 450px; border-top: 5px solid #DC2626; }
        .register-card h2 { text-align: center; color: #DC2626; margin-bottom: 5px; font-weight: 800; font-size: 24px; }
        .register-card p { text-align: center; color: #64748B; font-size: 14px; margin-bottom: 25px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #0F172A; margin-bottom: 8px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #CBD5E1; border-radius: 6px; font-size: 14px; outline: none; transition: 0.2s; }
        .form-group input:focus, .form-group textarea:focus { border-color: #DC2626; box-shadow: 0 0 0 3px #FEE2E2; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        
        .btn-register { width: 100%; background: #DC2626; color: white; padding: 14px; border: none; border-radius: 6px; font-weight: bold; font-size: 15px; cursor: pointer; margin-top: 10px; transition: 0.2s; }
        .btn-register:hover { background: #991B1B; }
        
        .login-link { text-align: center; margin-top: 25px; font-size: 13px; color: #64748B; }
        .login-link a { color: #DC2626; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>

    <div class="register-card">
        <h2>Koperasi.ID</h2>
        <p>Formulir Pendaftaran Anggota Baru</p>

        <form action="" method="POST">
            <div class="form-group">
                <label>Username (Untuk Login)</label>
                <input type="text" name="username" placeholder="Buat username tanpa spasi" required>
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Masukkan nama lengkap Anda" required>
            </div>
            
            <div class="form-group">
                <label>Nomor HP / WhatsApp</label>
                <input type="tel" name="no_hp" placeholder="Contoh: 08123456789" required>
            </div>
            <div class="form-group">
                <label>Alamat Tinggal</label>
                <textarea name="alamat" placeholder="Masukkan alamat domisili Anda" required></textarea>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Buat password yang aman" required>
            </div>

            <button type="submit" class="btn-register">Daftar Sekarang</button>
        </form>

        <div class="login-link">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>
    </div>

</body>
</html>