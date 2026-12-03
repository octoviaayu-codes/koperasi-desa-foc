<?php
// Konfigurasi Database
$host = "localhost";
$user = "root";        
$pass = "";            
$db   = "db_koperasi"; 

try {
    // Membuat koneksi menggunakan PDO (PHP Data Objects)
    $conn = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    
    // Mengatur mode error menjadi exception agar jika ada query yang salah, PHP memunculkan pesannya
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch(PDOException $e) {
    // Mematikan eksekusi halaman dan menampilkan pesan jika koneksi gagal
    die("Koneksi ke database gagal: " . $e->getMessage());
}
?>