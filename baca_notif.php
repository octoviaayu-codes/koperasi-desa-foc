<?php
session_start();
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    $stmt_angg = $conn->prepare("SELECT id FROM anggota WHERE user_id = ?");
    $stmt_angg->execute([$_SESSION['user_id']]);
    $anggota = $stmt_angg->fetch();
    
    if ($anggota) {
        $conn->prepare("UPDATE notifikasi SET is_read = 1 WHERE anggota_id = ?")->execute([$anggota['id']]);
    }
}
header("Location: index.php");
exit();
?>