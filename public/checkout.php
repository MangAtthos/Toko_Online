<?php
require_once __DIR__ . '/../config/database.php';

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Proses checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = $_POST['customer_name'];
    $customer_email = $_POST['customer_email'];
    $customer_phone = $_POST['customer_phone'];
    $customer_address = $_POST['customer_address'];
    $payment_method = $_POST['payment_method'];
    
    // Validasi
    if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address)) {
        $error = "Semua field harus diisi!";
    } else {
        // Generate order code
        $order_code = 'ORD' . date('Ymd') . strtoupper(uniqid());
        
        // Hitung total
        $total_amount = 0;
        $items = [];
        
        if (isset($_SESSION['cart_checkout'])) {
            // Checkout dari keranjang
            $placeholders = str_repeat('?,', count($_SESSION['cart_checkout']) - 1) . '?';
            $stmt = $pdo->prepare("
                SELECT c.*, p.price, p.stock 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.id IN ($placeholders) AND c.user_id = ?
            ");
            $params = array_merge($_SESSION['cart_checkout'], [$user_id]);
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif (isset($_SESSION['buy_now'])) {
            // Checkout langsung
            $buy_now = $_SESSION['buy_now'];
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$buy_now['product_id']]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                $items[] = [
                    'product_id' => $product['id'],
                    'quantity' => $buy_now['quantity'],
                    'price' => $product['price'],
                    'stock' => $product['stock']
                ];
            }
        }
        
        // Cek stok
        foreach ($items as $item) {
            if ($item['quantity'] > $item['stock']) {
                $error = "Stok produk tidak mencukupi!";
                break;
            }
            $total_amount += $item['price'] * $item['quantity'];
        }
        
        if (empty($error) && !empty($items)) {
            // Tambah biaya pengiriman
            $total_amount += 15000;
            
            // Mulai transaksi
            $pdo->beginTransaction();
            
            try {
                // Insert order
                $stmt = $pdo->prepare("
                    INSERT INTO orders (order_code, user_id, total_amount, payment_method, 
                    customer_name, customer_email, customer_phone, customer_address, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $stmt->execute([
                    $order_code, $user_id, $total_amount, $payment_method,
                    $customer_name, $customer_email, $customer_phone, $customer_address
                ]);
                
                $order_id = $pdo->lastInsertId();
                
                // Insert order items dan update stok
                foreach ($items as $item) {
                    // Insert order item
                    $stmt = $pdo->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, price) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $order_id, $item['product_id'], $item['quantity'], $item['price']
                    ]);
                    
                    // Update stok produk
                    $stmt = $pdo->prepare("
                        UPDATE products 
                        SET stock = stock - ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Hapus item dari keranjang jika checkout dari keranjang
                if (isset($_SESSION['cart_checkout'])) {
                    $placeholders = str_repeat('?,', count($_SESSION['cart_checkout']) - 1) . '?';
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE id IN ($placeholders) AND user_id = ?");
                    $params = array_merge($_SESSION['cart_checkout'], [$user_id]);
                    $stmt->execute($params);
                }
                
                $pdo->commit();
                
                // Clear session checkout data
                unset($_SESSION['cart_checkout']);
                unset($_SESSION['buy_now']);
                
                // Redirect ke halaman pembayaran
                $_SESSION['last_order_id'] = $order_id;
                header("Location: payment.php?order_id=" . $order_id);
                exit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
            }
        } elseif (empty($items)) {
            $error = "Tidak ada item untuk checkout!";
        }
    }
}

// Ambil data user untuk pre-fill form
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .payment-method { transition: all 0.3s ease; }
        .payment-method:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-slide-in { animation: slideIn 0.5s ease-out; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <i class="fas fa-store text-2xl text-purple-600 mr-2"></i>
                    <a href="index.php" class="text-2xl font-bold text-gray-800">Wadah<span class="text-purple-600">Julak</span></a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="cart.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-heart mr-1"></i> Keranjang
                    </a>
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center mr-2">
                            <i class="fas fa-user text-purple-600"></i>
                        </div>
                        <span class="font-medium"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Checkout Progress -->
    <div class="container mx-auto px-4 py-6">
        <div class="flex items-center justify-center mb-8">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-purple-600 text-white rounded-full flex items-center justify-center">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="w-24 h-1 bg-purple-600"></div>
                <div class="w-10 h-10 bg-purple-600 text-white rounded-full flex items-center justify-center">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="w-24 h-1 bg-gray-300"></div>
                <div class="w-10 h-10 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="w-24 h-1 bg-gray-300"></div>
                <div class="w-10 h-10 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center">
                    <i class="fas fa-check"></i>
                </div>
            </div>
        </div>
        
        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Checkout</h2>
            <p class="text-gray-600">Lengkapi data pengiriman dan pembayaran</p>
        </div>
        
        <?php if($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded max-w-2xl mx-auto">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700"><?php echo $error; ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="max-w-4xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Informasi Pengiriman -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-xl shadow-sm p-6 animate-slide-in">
                        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-user-circle text-purple-600 mr-3"></i> Informasi Penerima
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Nama Lengkap</label>
                                <input type="text" name="customer_name" required
                                    value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none transition duration-300"
                                    placeholder="Nama penerima">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Email</label>
                                <input type="email" name="customer_email" required
                                    value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none transition duration-300"
                                    placeholder="email@contoh.com">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">No. Telepon</label>
                                <input type="tel" name="customer_phone" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none transition duration-300"
                                    placeholder="0812-3456-7890">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">Metode Pembayaran</label>
                                <select name="payment_method" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none transition duration-300">
                                    <option value="">Pilih metode pembayaran</option>
                                    <option value="mandiri">Bank Mandiri</option>
                                    <option value="dana">DANA</option>
                                    <option value="shopeepay">ShopeePay</option>
                                </select>
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 text-sm font-medium mb-2">Alamat Lengkap</label>
                                <textarea name="customer_address" rows="3" required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none transition duration-300"
                                    placeholder="Alamat lengkap termasuk kota, kode pos, dan provinsi"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Metode Pembayaran -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-credit-card text-purple-600 mr-3"></i> Metode Pembayaran
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <label class="payment-method cursor-pointer">
                                <input type="radio" name="payment_method" value="mandiri" class="hidden peer">
                                <div class="border-2 border-gray-300 rounded-lg p-4 text-center peer-checked:border-purple-600 peer-checked:bg-purple-50">
                                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                        <i class="fas fa-university text-blue-600 text-xl"></i>
                                    </div>
                                    <span class="font-medium">Bank Mandiri</span>
                                </div>
                            </label>
                            
                            <label class="payment-method cursor-pointer">
                                <input type="radio" name="payment_method" value="dana" class="hidden peer">
                                <div class="border-2 border-gray-300 rounded-lg p-4 text-center peer-checked:border-purple-600 peer-checked:bg-purple-50">
                                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                        <i class="fas fa-wallet text-green-600 text-xl"></i>
                                    </div>
                                    <span class="font-medium">DANA</span>
                                </div>
                            </label>
                            
                            <label class="payment-method cursor-pointer">
                                <input type="radio" name="payment_method" value="shopeepay" class="hidden peer">
                                <div class="border-2 border-gray-300 rounded-lg p-4 text-center peer-checked:border-purple-600 peer-checked:bg-purple-50">
                                    <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                        <i class="fas fa-mobile-alt text-orange-600 text-xl"></i>
                                    </div>
                                    <span class="font-medium">ShopeePay</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-sm p-6 sticky top-24">
                        <h3 class="text-xl font-bold text-gray-800 mb-6">Ringkasan Pesanan</h3>
                        
                        <?php 
                        $subtotal = 0;
                        $items_count = 0;
                        
                        if (isset($_SESSION['cart_checkout'])) {
                            $placeholders = str_repeat('?,', count($_SESSION['cart_checkout']) - 1) . '?';
                            $stmt = $pdo->prepare("
                                SELECT c.*, p.name, p.price 
                                FROM cart c 
                                JOIN products p ON c.product_id = p.id 
                                WHERE c.id IN ($placeholders) AND c.user_id = ?
                            ");
                            $params = array_merge($_SESSION['cart_checkout'], [$user_id]);
                            $stmt->execute($params);
                            $checkout_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            foreach ($checkout_items as $item) {
                                $subtotal += $item['price'] * $item['quantity'];
                                $items_count += $item['quantity'];
                        ?>
                        <div class="flex justify-between items-start mb-4 pb-4 border-b border-gray-200">
                            <div>
                                <p class="font-medium"><?php echo htmlspecialchars($item['name']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                            </div>
                            <p class="font-medium">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></p>
                        </div>
                        <?php 
                            }
                        } elseif (isset($_SESSION['buy_now'])) {
                            $buy_now = $_SESSION['buy_now'];
                            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                            $stmt->execute([$buy_now['product_id']]);
                            $product = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($product) {
                                $subtotal = $product['price'] * $buy_now['quantity'];
                                $items_count = $buy_now['quantity'];
                        ?>
                        <div class="flex justify-between items-start mb-4 pb-4 border-b border-gray-200">
                            <div>
                                <p class="font-medium"><?php echo htmlspecialchars($product['name']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo $buy_now['quantity']; ?> x Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
                            </div>
                            <p class="font-medium">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></p>
                        </div>
                        <?php 
                            }
                        }
                        ?>
                        
                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Subtotal (<?php echo $items_count; ?> item)</span>
                                <span class="font-medium">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Biaya Pengiriman</span>
                                <span class="font-medium">Rp 15.000</span>
                            </div>
                            <div class="border-t border-gray-200 pt-3">
                                <div class="flex justify-between">
                                    <span class="text-lg font-bold text-gray-800">Total</span>
                                    <span class="text-2xl font-bold text-purple-600">Rp <?php echo number_format($subtotal + 15000, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" 
                            class="btn-primary w-full text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 transition duration-300 mb-4 flex items-center justify-center">
                            <i class="fas fa-lock mr-2"></i> Lanjutkan ke Pembayaran
                        </button>
                        
                        <p class="text-sm text-gray-600 text-center">
                            Dengan melanjutkan, Anda menyetujui 
                            <a href="#" class="text-purple-600 hover:underline">Syarat & Ketentuan</a>
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Auto select payment method when clicking on card
        document.querySelectorAll('.payment-method').forEach(card => {
            card.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
            });
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            if (!paymentMethod) {
                e.preventDefault();
                alert('Silakan pilih metode pembayaran!');
            }
        });
    </script>
</body>
</html>