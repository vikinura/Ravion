<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db_connect.php'; 

// --- [REVISI 1: AMBIL DAN VALIDASI USER ID DARI SESSION] ---
// Nilai ID user diambil dari sesi (diasumsikan ini diatur di login.php)
$user_id = $_SESSION['user_id'] ?? null;

if (empty($user_id)) {
    // SANGGAHAN: Jika user ID kosong, redirect ke halaman login
    $_SESSION['error_message'] = "Anda harus login untuk memproses pesanan.";
    header('Location: login.php'); 
    exit;
}
// -----------------------------------------------------------


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

$cart_items = $_SESSION['current_cart'] ?? [];
if (empty($cart_items)) {
    header('Location: products.php'); 
    exit;
}


$nama_lengkap = filter_input(INPUT_POST, 'nama_lengkap', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$telepon = filter_input(INPUT_POST, 'telepon', FILTER_SANITIZE_STRING);
$alamat = filter_input(INPUT_POST, 'alamat', FILTER_SANITIZE_STRING);
$metode_bayar = filter_input(INPUT_POST, 'metode', FILTER_SANITIZE_STRING);

if (empty($nama_lengkap) || empty($email) || empty($metode_bayar)) {
    $_SESSION['error_message'] = "Data pembeli tidak lengkap.";
    header('Location: checkout.php');
    exit;
}


$cart_ids = array_column($cart_items, 'id');
$placeholders = implode(',', array_fill(0, count($cart_ids), '?'));
$types = str_repeat('i', count($cart_ids));

$sql_products = "SELECT id_product, price FROM products WHERE id_product IN ($placeholders)";
$stmt_products = $conn->prepare($sql_products);


$stmt_products->bind_param($types, ...$cart_ids);
$stmt_products->execute();
$result_products = $stmt_products->get_result();

$product_prices = [];
$calculated_total = 0;

while($row = $result_products->fetch_assoc()) {
    $product_prices[$row['id_product']] = $row['price'];
}
$stmt_products->close();


foreach ($cart_items as $item) {
    $product_id = (int)$item['id'];
    $qty = (int)$item['qty'];
    
    if (isset($product_prices[$product_id])) {
        $price = (float)$product_prices[$product_id];
        $calculated_total += ($price * $qty);
    } 
}


$conn->begin_transaction(); 
$order_id = 0;

try {

    $order_status = 'Menunggu Pembayaran'; 
    $tgl_order = date('Y-m-d H:i:s');
    
    // --- [REVISI 2: TAMBAH user_id KE DAFTAR KOLOM QUERY] ---
    $sql_insert_order = "INSERT INTO orders (user_id, nama_lengkap, email, telepon, alamat, total_harga, metode_pembayaran, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_order = $conn->prepare($sql_insert_order);
    
    
    // --- [REVISI 3: TAMBAH 'i' DAN $user_id KE BIND PARAMETER] ---
    // Tipe data: i (user_id), ssssdsss (data lainnya)
    $stmt_order->bind_param("issssdsss", 
        $user_id, // <-- user_id dimasukkan di sini
        $nama_lengkap, $email, $telepon, $alamat, $calculated_total, $metode_bayar, $order_status, $tgl_order
    );
    
    if (!$stmt_order->execute()) {
        throw new Exception("Gagal insert order header: " . $stmt_order->error);
    }
    
    $order_id = $conn->insert_id; 
    $stmt_order->close();
    
    
    $sql_insert_item = "INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase, size) VALUES (?, ?, ?, ?, ?)";
    $stmt_item = $conn->prepare($sql_insert_item);


    foreach ($cart_items as $item) {
        $product_id = (int)$item['id'];
        $qty = (int)$item['qty'];
        $size = $item['size'] ?? 'N/A'; 
        
        if (!isset($product_prices[$product_id])) continue; 
        
        $price_at_purchase = (float)$product_prices[$product_id]; 
        

        $stmt_item->bind_param("iiids", 
            $order_id, $product_id, $qty, $price_at_purchase, $size
        );
        
        if (!$stmt_item->execute()) {
            throw new Exception("Gagal insert order item.");
        }
    }
    
    $stmt_item->close();


    $conn->commit();
    

    unset($_SESSION['current_cart']); 
    
    // REDIRECT KE HALAMAN PAYMENT (Status Menunggu Pembayaran)
    header("Location: payment.php?order_id=" . $order_id);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    
    $_SESSION['error_message'] = "Gagal memproses pesanan: " . $e->getMessage();
    
    header('Location: checkout.php');
    exit;
}
?>