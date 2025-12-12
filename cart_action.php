<?php
// web2/USER/cart_action.php - Mengelola perubahan keranjang di sisi server
session_start();

$action = $_GET['action'] ?? null;
$product_id = $_GET['id'] ?? null;
$size = $_GET['size'] ?? null; // Size harus di-pass karena item unik adalah ID + Size

$cart_items = $_SESSION['current_cart'] ?? [];

if ($product_id && $action) {
    // Cari item yang akan diubah/dihapus
    $key = array_search($product_id, array_column($cart_items, 'id')); 
    
    // Jika size tidak null, cari kombinasi ID dan Size yang benar
    if ($size) {
        $key = array_search([$product_id, $size], array_map(function($i) { return [$i['id'], $i['size']]; }, $cart_items));
    }

    if ($key !== false) {
        if ($action === 'inc') {
            $cart_items[$key]['qty']++;
        } elseif ($action === 'dec') {
            $cart_items[$key]['qty']--;
            // Hapus jika kuantitas <= 0
            if ($cart_items[$key]['qty'] <= 0) {
                unset($cart_items[$key]);
            }
        } elseif ($action === 'rem') {
            unset($cart_items[$key]);
        }
        
        // Simpan kembali ke Session
        $_SESSION['current_cart'] = array_values($cart_items); // array_values untuk reset index
    }
}

// Selalu kembali ke halaman keranjang
header('Location: cart.php');
exit;
?>