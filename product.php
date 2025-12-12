<?php
require 'db_connect.php';

$page_title = 'Daftar Produk';
require 'header.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$product = null;
$images = [];

if ($product_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id_product = ?");
    $stmt->bind_param("i", $product_id); 
    $stmt->execute();
    $result_detail = $stmt->get_result();

    if ($result_detail && $result_detail->num_rows == 1) {
        $product = $result_detail->fetch_assoc();
        
        for ($i = 1; $i <= 5; $i++) {
            if (!empty($product['image'.$i])) {
                $images[] = 'upload/' . $product['image'.$i];
            }
        }
        $sizes = explode(',', $product['size']);
    }
    $stmt->close();
}


if (!$product) {

    header("Location: products.php");
    exit();
}

$formattedPrice = number_format($product['price'], 0, ',', '.');
$formattedOldPrice = $product['old_price'] ? number_format($product['old_price'], 0, ',', '.') : null;

?>


  <main class="container product-detail-page">
    
    <div id="product-detail" class="product-detail"> 
        
        <div class="product-gallery">
            <div class="thumbnail-list" id="thumb-list">
                <?php foreach ($images as $i => $img): ?>
                    <img src="<?php echo $img; ?>" class="thumb <?php echo ($i === 0) ? 'active' : ''; ?>" 
                         onclick="changeMainImage('<?php echo $img; ?>', this)">
                <?php endforeach; ?>
            </div>
            <div class="main-image">
                <img id="main-product-image" src="<?php echo $images[0]; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            </div>
        </div>

        <div class="product-info">
            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
            <div style="color:var(--muted);margin-bottom:8px"><?php echo htmlspecialchars($product['brand']); ?> • Rating <?php echo $product['rating']; ?></div>
            <div class="price" style="font-size:22px">Rp <?php echo $formattedPrice; ?></div>
            <?php if ($formattedOldPrice): ?>
                <div style="text-decoration:line-through;color:var(--muted)">Rp <?php echo $formattedOldPrice; ?></div>
            <?php endif; ?>
            
            <p style="margin-top:12px;color:var(--muted)"><?php echo htmlspecialchars($product['description']); ?></p>

            <div class="size-selector">
                <label>Pilih Ukuran:</label>
                <div class="sizes" id="size-options">
                    <?php foreach ($sizes as $size): ?>
                        <button class="size-btn" data-size="<?php echo trim($size); ?>"><?php echo trim($size); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="qty-row">
                <label>Qty:
                <button onclick="changeQty(-1)">-</button>
                <input id="product-qty" type="number" value="1" min="1" max="<?php echo $product['stock']; ?>" style="width:54px;text-align:center;margin:0 6px" /> 
                <button onclick="changeQty(1)">+</button>
                </label>
            </div>

            <div style="display:flex;gap:12px;margin-top:12px">
                <button class="btn" id="add-to-cart-btn" data-product-id="<?php echo $product['id_product']; ?>">Tambah ke Keranjang</button> 
                <a class="btn ghost" id="buy-now-btn"  data-product-id="<?php echo $product['id_product']; ?>">Beli Sekarang</a>
            </div>
        </div>
        
    </div>
    
  </main>


  <?php
    require 'footer.php';
?>

<script src="js/ui-helpers.js"></script> 
<script src="js/cart.js"></script> 
<script src="js/main-init.js"></script> 

<script>
  function changeMainImage(src, element) {
      document.getElementById('main-product-image').src = src;
      document.querySelectorAll('#thumb-list img').forEach(img => img.classList.remove('active'));
      element.classList.add('active');
  }

  function changeQty(delta) {
      const qtyInput = document.getElementById('product-qty');
      let currentQty = parseInt(qtyInput.value) || 1;
      let newQty = currentQty + delta;
      if (newQty < 1) newQty = 1;
      qtyInput.value = newQty;
  }
  
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.size-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('selected'));
            e.target.classList.add('selected');
        });
    });


    const addBtn = document.getElementById('add-to-cart-btn');
    if (addBtn) {
        addBtn.addEventListener('click', () => {
            const productId = addBtn.getAttribute('data-product-id');
            const selectedSizeEl = document.querySelector('.size-selector .size-btn.selected');
            const size = selectedSizeEl ? selectedSizeEl.textContent : null;
            const qty = parseInt(document.getElementById('product-qty').value) || 1;

            if (!size) return alert('Pilih ukuran terlebih dahulu!');
            
            if (window.addToCart) {
                window.addToCart(productId, qty, size.trim());
                alert(`Produk (Size ${size}) berhasil ditambahkan ke keranjang`);
                window.updateCartCountElements();
            }
        });
    }

    const buyNowBtn = document.getElementById('buy-now-btn');
    
    if (buyNowBtn) {
        buyNowBtn.addEventListener('click', (e) => {
            e.preventDefault(); 
            
            const productId = buyNowBtn.getAttribute('data-product-id');
            const selectedSizeEl = document.querySelector('.size-selector .size-btn.selected');
            const size = selectedSizeEl ? selectedSizeEl.textContent : null;
            const qty = parseInt(document.getElementById('product-qty').value) || 1;

            if (!size) return alert('Pilih ukuran terlebih dahulu!');
            
            if (window.addToCart) {
                // 1. Tambahkan item ke keranjang (Session/Storage)
                window.addToCart(productId, qty, size.trim());
                
                // Opsional: Beri feedback singkat sebelum redirect
                // alert(`Produk berhasil ditambahkan. Mengarahkan ke Checkout...`);
                
                // 2. Lakukan Redirect ke Checkout
                window.location.href = 'checkout.php'; 
            } else {
                 alert('Error: Fungsi cart tidak tersedia.');
            }
        });
    }

    if(window.updateCartCountElements) updateCartCountElements();
    document.getElementById('year').textContent = new Date().getFullYear();
  });
</script>


</body>
</html>