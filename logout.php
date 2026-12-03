<?php
session_start();
session_destroy(); // Menghancurkan semua data session
header("Location: login.php"); // Arahkan kembali ke halaman login
exit();
?>