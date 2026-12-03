<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id_produk'];
    $stok_db = (int) $_POST['stok_tersedia'];
    $expired_date = $_POST['expired_date'];
    
    // 1. Validasi Keamanan Expired Date
    $is_expired_soon = false;
    if (!empty($expired_date)) {
        $selisih_hari = floor((strtotime($expired_date) - time()) / (60 * 60 * 24));
        if ($selisih_hari <= 7) { 
            $is_expired_soon = true;
        }
    }

    if ($is_expired_soon) {
        echo "<script>alert('Gagal menambahkan! Barang ini sudah mendekati atau melewati masa kedaluwarsa.'); window.location='index.php#produk';</script>";
        exit();
    }

    // 2. Validasi Keamanan Stok 
    $qty_di_keranjang = isset($_SESSION['keranjang'][$id]) ? $_SESSION['keranjang'][$id] : 0;

    if (($qty_di_keranjang + 1) <= $stok_db) {
        $_SESSION['keranjang'][$id] = $qty_di_keranjang + 1;
        $_SESSION['detail_produk'][$id] = [
            'nama' => $_POST['nama_produk'], 
            'harga' => $_POST['harga_produk']
        ];
    } else {
        echo "<script>alert('Gagal menambahkan! Anda tidak bisa membeli lebih dari stok yang tersedia di gudang.');</script>";
    }
    
    echo "<script>window.location='index.php#produk';</script>";
} else {
    header("Location: index.php");
}
?>