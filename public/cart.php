<?php
require_once __DIR__ . '/../config/database.php';

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Hapus item dari keranjang
if (isset($_GET['remove'])) {
    $cart_id = $_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    showPopup("Item berhasil dihapus dari keranjang!", "success");
    header("Location: cart.php");
    exit();
}

// Update quantity
if (isset($_POST['update_quantity'])) {
    $cart_id = $_POST['cart_id'];
    $quantity = $_POST['quantity'];
    
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$quantity, $cart_id, $user_id]);
    showPopup("Keranjang berhasil diperbarui!", "success");
    header("Location: cart.php");
    exit();
}

// Proses checkout dari keranjang
if (isset($_POST['checkout'])) {
    $selected_items = $_POST['selected_items'] ?? [];
    
    if (empty($selected_items)) {
        showPopup("Pilih minimal 1 item untuk checkout!", "error");
    } else {
        $_SESSION['cart_checkout'] = $selected_items;
        header("Location: checkout.php");
        exit();
    }
}

// Ambil data keranjang
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.image_url, p.stock, p.description 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Saya - Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .cart-item { transition: all 0.3s ease; }
        .cart-item:hover { background-color: #f9fafb; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .animate-fade-in { animation: fadeIn 0.5s ease-out; }
    </style>
</head>
<body class="bg-gray-50">
   <!-- NAVBAR PADA cart.php -->
<!-- Ganti bagian navbar dengan ini: -->
<nav class="bg-white shadow-lg sticky top-0 z-50">
    <div class="container mx-auto px-4 py-3">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <i class="fas fa-store text-2xl text-purple-600 mr-2"></i>
                <a href="index.php" class="text-2xl font-bold text-gray-800">Wadah<span class="text-purple-600">Julak</span></a>
            </div>
            <div class="flex items-center space-x-6">
                <a href="products.php" class="text-gray-700 hover:text-purple-600 font-medium">
                    <i class="fas fa-shopping-bag mr-1"></i> Belanja
                </a>
                <a href="cart.php" class="text-purple-600 font-medium relative">
                    <i class="fas fa-heart mr-1"></i> Keranjang
                    <?php if(count($cart_items) > 0): ?>
                    <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                        <?php echo count($cart_items); ?>
                    </span>
                    <?php endif; ?>
                </a>
                <a href="orders.php" class="text-gray-700 hover:text-purple-600 font-medium">
                    <i class="fas fa-clipboard-list mr-1"></i> Pesanan
                </a>
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center mr-2">
                        <i class="fas fa-user text-purple-600"></i>
                    </div>
                    <span class="font-medium"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <a href="logout.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition duration-300">
                    <i class="fas fa-sign-out-alt mr-1"></i> Keluar
                </a>
            </div>
        </div>
    </div>
</nav>

    <!-- Popup Message -->
    <?php if(isset($_SESSION['popup_message'])): ?>
    <div id="popup" class="fixed top-4 right-4 z-50 animate-slide-in">
        <div class="bg-white rounded-lg shadow-xl border-l-4 <?php echo $_SESSION['popup_type'] == 'success' ? 'border-green-500' : 'border-red-500'; ?> p-4 max-w-sm">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <?php if($_SESSION['popup_type'] == 'success'): ?>
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                    <?php else: ?>
                    <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                    <?php endif; ?>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-gray-800"><?php echo $_SESSION['popup_message']; ?></p>
                </div>
                <button onclick="closePopup()" class="ml-auto text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>
    <?php 
    unset($_SESSION['popup_message']);
    unset($_SESSION['popup_type']);
    endif; 
    ?>

    <!-- Cart Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Keranjang Saya</h1>
            <p class="text-gray-600">Simpan produk favorit Anda di sini</p>
        </div>
        
        <?php if(empty($cart_items)): ?>
        <div class="text-center py-12">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-purple-100 rounded-full mb-6">
                <i class="fas fa-heart text-4xl text-purple-600"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 mb-3">Keranjang Anda Kosong</h3>
            <p class="text-gray-600 mb-8">Tambahkan produk ke keranjang untuk menyimpannya di sini</p>
            <a href="products.php" class="btn-primary text-white px-8 py-3 rounded-lg font-bold text-lg hover:opacity-90 transition duration-300 inline-flex items-center">
                <i class="fas fa-shopping-bag mr-2"></i> Mulai Belanja
            </a>
        </div>
        <?php else: ?>
        <form method="POST" action="">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Cart Items -->
                <div class="lg:col-span-2 space-y-4">
                    <?php foreach($cart_items as $index => $item): ?>
                    <div class="cart-item bg-white rounded-xl shadow-sm p-6 animate-fade-in" style="animation-delay: <?php echo $index * 0.1; ?>s">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center">
                            <div class="flex items-start w-full">
                                <input type="checkbox" name="selected_items[]" value="<?php echo $item['id']; ?>" 
                                    class="mt-1 mr-4 h-5 w-5 text-purple-600 rounded focus:ring-purple-500">
                                
                                <div class="flex-1">
                                    <div class="flex flex-col sm:flex-row">
                                        <div class="flex-shrink-0 mb-4 sm:mb-0 sm:mr-6">
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                class="w-24 h-24 object-cover rounded-lg">
                                        </div>
                                        
                                        <div class="flex-1">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <h3 class="font-bold text-lg mb-1"><?php echo htmlspecialchars($item['name']); ?></h3>
                                                    <p class="text-gray-600 text-sm mb-2 line-clamp-2"><?php echo htmlspecialchars($item['description']); ?></p>
                                                </div>
                                                <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                                    class="text-red-500 hover:text-red-700 ml-4"
                                                    onclick="return confirm('Hapus item ini dari keranjang?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                            
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between mt-4">
                                                <div class="flex items-center mb-4 sm:mb-0">
                                                    <span class="text-gray-700 font-medium mr-4">Jumlah:</span>
                                                    <form method="POST" class="flex items-center">
                                                        <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                                        <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)" 
                                                            class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded-l-lg hover:bg-gray-100">
                                                            <i class="fas fa-minus"></i>
                                                        </button>
                                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                                            min="1" max="<?php echo $item['stock']; ?>"
                                                            class="quantity-input w-12 h-8 text-center border-t border-b border-gray-300"
                                                            id="quantity-<?php echo $item['id']; ?>">
                                                        <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)" 
                                                            class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded-r-lg hover:bg-gray-100">
                                                            <i class="fas fa-plus"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                                
                                                <div class="text-right">
                                                    <p class="text-gray-500 text-sm">Harga Satuan</p>
                                                    <p class="text-xl font-bold text-purple-600">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                                                    <p class="text-gray-700 font-medium mt-1">
                                                        Total: Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-sm p-6 sticky top-24">
                        <h2 class="text-xl font-bold text-gray-800 mb-6">Ringkasan Keranjang</h2>
                        
                        <div class="space-y-4 mb-6">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Subtotal</span>
                                <span class="font-medium">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Biaya Pengiriman</span>
                                <span class="font-medium">Rp 15.000</span>
                            </div>
                            <div class="border-t border-gray-200 pt-4">
                                <div class="flex justify-between">
                                    <span class="text-lg font-bold text-gray-800">Total</span>
                                    <span class="text-2xl font-bold text-purple-600">Rp <?php echo number_format($total + 15000, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" id="selectAll" class="h-4 w-4 text-purple-600 rounded focus:ring-purple-500">
                                <span class="ml-2 text-gray-700">Pilih semua item</span>
                            </label>
                        </div>
                        
                        <button type="submit" name="checkout" 
                            class="btn-primary w-full text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 transition duration-300 mb-4 flex items-center justify-center">
                            <i class="fas fa-shopping-cart mr-2"></i> Checkout Sekarang
                        </button>
                        
                        <a href="products.php" class="block text-center bg-gray-100 text-gray-700 font-medium py-3 px-4 rounded-lg hover:bg-gray-200 transition duration-300">
                            <i class="fas fa-arrow-left mr-2"></i> Lanjutkan Belanja
                        </a>
                    </div>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <script>
        // Select all items
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="selected_items[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Update quantity function
        function updateQuantity(cartId, change) {
            const input = document.getElementById('quantity-' + cartId);
            let quantity = parseInt(input.value);
            const max = parseInt(input.getAttribute('max'));
            
            quantity += change;
            if (quantity < 1) quantity = 1;
            if (quantity > max) quantity = max;
            
            input.value = quantity;
            
            // Submit form to update quantity
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const cartIdInput = document.createElement('input');
            cartIdInput.type = 'hidden';
            cartIdInput.name = 'cart_id';
            cartIdInput.value = cartId;
            
            const quantityInput = document.createElement('input');
            quantityInput.type = 'hidden';
            quantityInput.name = 'quantity';
            quantityInput.value = quantity;
            
            const updateInput = document.createElement('input');
            updateInput.type = 'hidden';
            updateInput.name = 'update_quantity';
            updateInput.value = '1';
            
            form.appendChild(cartIdInput);
            form.appendChild(quantityInput);
            form.appendChild(updateInput);
            document.body.appendChild(form);
            form.submit();
        }
        
        // Close popup
        function closePopup() {
            document.getElementById('popup').style.display = 'none';
        }
        
        // Auto close popup
        setTimeout(() => {
            const popup = document.getElementById('popup');
            if (popup) {
                popup.style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>