<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    try {
        // Mencari user berdasarkan username
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && (password_verify($password, $user['password']) || $password == $user['password'])) {
            
            // Simpan data ke session agar sistem ingat siapa yang sedang login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Cek ROLE untuk mengarahkan ke halaman yang tepat
            if ($user['role'] == 'admin') {
                // Jika Admin, arahkan ke dasbor admin
                header("Location: admin_dashboard.php");
            } else {
                // Jika Anggota, arahkan ke halaman utama/katalog produk
                header("Location: index.php");
            }
            exit();
        
            } 
        
        else {
            // Jika gagal, munculkan peringatan dan kembalikan ke halaman login
            echo "<script>
                    alert('Username atau password salah!'); 
                    window.location='login.php';
                  </script>";
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    // Jika file ini diakses langsung tanpa lewat form, tendang kembali ke login
    header("Location: login.php");
    exit();
}
?>