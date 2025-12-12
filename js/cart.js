/* cart.js
 - semua util cart: getCart/save/add/remove/update/count
*/
const CART_KEY = 'shoe_cart';

function getCart(){
  try{
    return JSON.parse(localStorage.getItem(CART_KEY)) || [];
  } catch(e){
    return [];
  }
}

function saveCart(cart){
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  // Panggil updateCartCountElements() setelah menyimpan
  updateCartCountElements(); 
}

function addToCart(productId, qty=1, size=null){
  const idStr = String(productId); 
  
  const cart = getCart();
  
  const found = cart.find(i => String(i.id) === idStr && i.size === size); 
  
  if(found) found.qty = (found.qty || 0) + qty;
  // Simpan ID baru sebagai String
  else cart.push({id: idStr, qty, size}); 
  
  saveCart(cart);
  return cart;
}

function removeFromCart(productId, size=null){
  const idStr = String(productId); // Konversi ID
  let cart = getCart();
  // Gunakan String(i.id) untuk perbandingan
  cart = cart.filter(i => !(String(i.id) === idStr && (size===null || i.size === size)));
  saveCart(cart);
  return cart;
}

function updateQty(productId, qty, size=null){
  const idStr = String(productId); 
  const cart = getCart();
  
  const item = cart.find(i => String(i.id) === idStr && (size===null || i.size === size));
  if(!item) return;
  
  item.qty = qty;
  
  if(item.qty <= 0) removeFromCart(idStr, size); 
  else saveCart(cart);
  
  return cart;
}

function cartTotalCount(){
  return getCart().reduce((s,i)=>s + (i.qty || 0), 0);
}

function updateCartCountElements(){
  const n = cartTotalCount();
  ['cart-count','cart-count-2','cart-count-3','cart-count-4','cart-count-5'].forEach(id=>{
    const el = document.getElementById(id);
    if(el) el.textContent = n;
  });
}

// expose
window.getCart = getCart;
window.saveCart = saveCart;
window.addToCart = addToCart;
window.removeFromCart = removeFromCart;
window.updateQty = updateQty;
window.cartTotalCount = cartTotalCount;
window.updateCartCountElements = updateCartCountElements;