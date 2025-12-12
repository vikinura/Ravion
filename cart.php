<?php
$page_title = 'Keranjang Belanja';
require 'header.php'; 

require 'db_connect.php'; 

$cart_details = [];
$total_price = 0;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {

    $cart_data = json_decode($_POST['cart_data'], true); 
    $_SESSION['current_cart'] = $cart_data; 

    header('Location: cart.php');
    exit;
}


$cart_items = $_SESSION['current_cart'] ?? [];

$cart_ids = array_column($cart_items, 'id');

if (!empty($cart_ids)) {

    $ids_str = implode(',', array_map('intval', $cart_ids));
    
    $sql = "SELECT id_product, name, brand, price, image1 FROM products WHERE id_product IN ($ids_str)";
    $result = $conn->query($sql);
    
    $product_map = [];
    if ($result) {
        while($row = $result->fetch_assoc()) {
            $product_map[$row['id_product']] = $row;
        }
    }
    

    foreach ($cart_items as $item) {
        $product = $product_map[$item['id']] ?? null;
        if ($product) {
            $subtotal = $product['price'] * $item['qty'];
            $total_price += $subtotal;
            $cart_details[] = [
                'product' => $product,
                'item' => $item,
                'subtotal' => $subtotal,
            ];
        }
    }
}

?>


<main class="container cart-section">
    <h2>Keranjang Belanja</h2>
     <div id="cart-items">
     
       <?php if (empty($cart_details)): ?>
            <p>Keranjang kosong — <a href="products.php">Belanja sekarang</a></p>
       <?php else: ?>
        
        <?php foreach ($cart_details as $detail): 
            $p = $detail['product'];
            $item = $detail['item'];
            $encoded_size = urlencode($item['size']); // Encode Size untuk URL
        ?>
           <div class="cart-item">
                <img src="upload/<?php echo htmlspecialchars($p['image1']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" />
                
                <div style="flex:1">
                    <div style="font-weight:700"><?php echo htmlspecialchars($p['name']); ?></div>
                    <div style="font-size:13px;color:gray">Ukuran: <?php echo htmlspecialchars($item['size']); ?></div>
                    <div style="color:var(--muted)"><?php echo htmlspecialchars($p['brand']); ?></div>
                    
                    <div style="margin-top:8px">
                        Rp <?php echo number_format($p['price'], 0, ',', '.'); ?> x <?php echo $item['qty']; ?> = <strong>Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></strong>
                    </div>
                    
                    <div style="margin-top:8px">
                        <button onclick="window.location.href='cart_action.php?action=dec&id=<?php echo $p['id_product']; ?>&size=<?php echo $encoded_size; ?>'">-</button>
                        <span style="padding:0 10px"><?php echo $item['qty']; ?></span>
                        <button onclick="window.location.href='cart_action.php?action=inc&id=<?php echo $p['id_product']; ?>&size=<?php echo $encoded_size; ?>'">+</button>
                        <button style="margin-left:12px" onclick="window.location.href='cart_action.php?action=rem&id=<?php echo $p['id_product']; ?>&size=<?php echo $encoded_size; ?>'">Hapus</button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

     </div>
    <div id="cart-summary" class="cart-summary">
        <div style="font-weight:700">Ringkasan Pesanan</div>
        <div style="margin-top:8px">Total: <strong>Rp <?php echo number_format($total_price, 0, ',', '.'); ?></strong></div>
        <div class="cart-actions">
          <a class="btn ghost" href="products.php">Lanjut Belanja</a>
          <a class="btn" href="checkout.php">Checkout</a>
        </div>
    </div>
    <?php endif; ?>
    
  </main>

<?php
require 'footer.php'; // <-- MEMANGGIL FOOTER.PHP
?>

<script src="js/cart.js"></script>
<script>
    // JS ini berjalan pertama kali untuk mengirim localStorage ke PHP Session
    document.addEventListener('DOMContentLoaded', () => {
        const cartData = getCart(); // Fungsi dari cart.js
        
        // Periksa apakah ada item di localStorage dan belum ada di Session PHP
        const isSessionEmpty = <?php echo json_encode(empty($_SESSION['current_cart'])); ?>;

        if (cartData.length > 0 && isSessionEmpty) {
            
            // Membuat form tersembunyi dan submit secara otomatis
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'cart.php'; 
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'cart_data';
            input.value = JSON.stringify(cartData);
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    });
</script>