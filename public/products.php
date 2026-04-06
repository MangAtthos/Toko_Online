<?php
require_once __DIR__ . '/../config/database.php';

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Tambah ke keranjang
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    // Cek apakah produk sudah ada di keranjang
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update quantity
        $new_quantity = $existing['quantity'] + $quantity;
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_quantity, $existing['id']]);
    } else {
        // Tambah baru
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
    }
    
    showPopup("Produk berhasil ditambahkan ke keranjang!", "success");
}

// Proses langsung beli
if (isset($_POST['buy_now'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    // Simpan ke session untuk checkout
    $_SESSION['buy_now'] = [
        'product_id' => $product_id,
        'quantity' => $quantity
    ];
    
    header("Location: checkout.php");
    exit();
}

// Ambil parameter kategori dari URL
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$category_name = '';

// Daftar kategori yang tersedia
$categories = [
    'electronics' => 'Electronics',
    'fashion' => 'Fashion',
    'books' => 'Books',
    'home' => 'Home',
    'sports' => 'Sports'
];

// Query untuk mengambil produk berdasarkan kategori
if (!empty($category_filter) && array_key_exists($category_filter, $categories)) {
    $category_name = $categories[$category_filter];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE stock > 0 AND category = ? ORDER BY created_at DESC");
    $stmt->execute([$category_filter]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC");
    $stmt->execute();
}

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil jumlah item di keranjang
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
$stmt->execute([$user_id]);
$cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo empty($category_name) ? 'Semua Produk' : $category_name; ?> - Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .product-card { transition: all 0.3s ease; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .cart-badge { 
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-card { animation: slideIn 0.5s ease-out; }
        .category-btn.active { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white;
            border: none;
        }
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
                <div class="flex items-center space-x-6">
                    <a href="products.php" class="text-purple-600 font-medium">
                        <i class="fas fa-shopping-bag mr-1"></i> Belanja
                    </a>
                    <a href="cart.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-heart mr-1"></i> Keranjang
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

    <!-- Category Filter -->
    <div class="bg-white shadow-sm border-b">
        <div class="container mx-auto px-4 py-4">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">
                        <?php echo empty($category_name) ? 'Semua Produk' : $category_name; ?>
                    </h1>
                    <p class="text-gray-600">Temukan produk terbaik dengan harga terbaik</p>
                </div>
                <div class="mt-2 sm:mt-0">
                    <span class="text-sm text-gray-600">
                        <?php echo count($products); ?> Produk ditemukan
                    </span>
                </div>
            </div>
            
            <div class="mb-2">
                <h2 class="text-lg font-medium text-gray-800 mb-3">Kategori</h2>
                <div class="flex flex-wrap gap-2">
                    <a href="products.php" 
                       class="category-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-purple-50 hover:border-purple-300 transition duration-300 <?php echo empty($category_filter) ? 'active' : ''; ?>">
                        Semua
                    </a>
                    <?php foreach($categories as $key => $name): ?>
                    <a href="products.php?category=<?php echo $key; ?>" 
                       class="category-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-purple-50 hover:border-purple-300 transition duration-300 <?php echo $category_filter == $key ? 'active' : ''; ?>">
                        <?php echo $name; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="container mx-auto px-4 py-8">
        <?php if(empty($products)): ?>
        <div class="text-center py-12">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-purple-100 rounded-full mb-6">
                <i class="fas fa-box-open text-4xl text-purple-600"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 mb-3">
                <?php echo empty($category_name) ? 'Belum ada produk' : 'Tidak ada produk di kategori ini'; ?>
            </h3>
            <p class="text-gray-600 mb-8">
                <?php echo empty($category_name) 
                    ? 'Silakan tambahkan produk terlebih dahulu' 
                    : 'Belum ada produk untuk kategori ' . $category_name; ?>
            </p>
            <a href="products.php" class="bg-gray-100 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-200 transition duration-300 inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Semua Produk
            </a>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach($products as $index => $product): ?>
            <div class="product-card bg-white rounded-xl shadow-md overflow-hidden animate-card" style="animation-delay: <?php echo $index * 0.1; ?>s">
                <div class="relative h-56 overflow-hidden">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-full object-cover">
                    <?php if($product['stock'] < 5): ?>
                    <div class="absolute top-2 right-2 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">Hampir Habis</div>
                    <?php endif; ?>
                    <!-- New Product Badge (produk dalam 7 hari terakhir) -->
                    <?php 
                    $created_date = strtotime($product['created_at']);
                    $seven_days_ago = strtotime('-7 days');
                    if ($created_date > $seven_days_ago): 
                    ?>
                    <div class="absolute top-2 left-2 bg-green-500 text-white text-xs font-bold px-2 py-1 rounded">Baru</div>
                    <?php endif; ?>
                </div>
                <div class="p-5">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="font-bold text-lg truncate"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <span class="text-purple-600 font-bold text-lg">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                    </div>
                    <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?php echo htmlspecialchars($product['description']); ?></p>
                    
                    <div class="flex justify-between items-center mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-box text-gray-400 mr-1"></i>
                            <span class="text-sm text-gray-600">Stok: <?php echo $product['stock']; ?></span>
                        </div>
                        <div class="flex items-center">
                            <?php 
                            $category_icons = [
                                'electronics' => 'fas fa-laptop',
                                'fashion' => 'fas fa-tshirt',
                                'books' => 'fas fa-book',
                                'home' => 'fas fa-home',
                                'sports' => 'fas fa-futbol'
                            ];
                            $icon = isset($category_icons[$product['category']]) ? $category_icons[$product['category']] : 'fas fa-tag';
                            ?>
                            <i class="<?php echo $icon; ?> text-gray-400 mr-1"></i>
                            <span class="text-sm text-gray-600"><?php echo isset($categories[$product['category']]) ? $categories[$product['category']] : $product['category']; ?></span>
                        </div>
                    </div>
                    
                    <form method="POST" class="space-y-3">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <div class="flex items-center">
                            <label class="mr-3 text-sm text-gray-700">Jumlah:</label>
                            <div class="flex items-center border border-gray-300 rounded-lg">
                                <button type="button" class="decrease-btn px-3 py-1 text-gray-600 hover:text-gray-800" data-product="<?php echo $product['id']; ?>">-</button>
                                <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                    class="quantity-input w-12 text-center border-0 focus:ring-0" data-product="<?php echo $product['id']; ?>">
                                <button type="button" class="increase-btn px-3 py-1 text-gray-600 hover:text-gray-800" data-product="<?php echo $product['id']; ?>">+</button>
                            </div>
                        </div>
                        
                        <div class="flex space-x-2">
                            <button type="submit" name="add_to_cart" 
                                class="flex-1 bg-purple-100 text-purple-600 px-4 py-2 rounded-lg font-medium hover:bg-purple-200 transition duration-300 flex items-center justify-center">
                                <i class="fas fa-heart mr-2"></i> Simpan
                            </button>
                            <button type="submit" name="buy_now" 
                                class="flex-1 btn-primary text-white px-4 py-2 rounded-lg font-medium hover:opacity-90 transition duration-300 flex items-center justify-center">
                                <i class="fas fa-shopping-cart mr-2"></i> Beli
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-10 mt-12">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-6 md:mb-0">
                    <div class="flex items-center">
                        <i class="fas fa-store text-2xl text-purple-400 mr-2"></i>
                        <a href="index.php" class="text-2xl font-bold">Wadah<span class="text-purple-400">Julak</span></a>
                    </div>
                    <p class="mt-2 text-gray-400">© 2026 WadahJulak.com All rights reserved.</p>
                </div>
                <div>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-facebook text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-instagram text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-twitter text-xl"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Quantity controls
        document.querySelectorAll('.increase-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const productId = this.getAttribute('data-product');
                const input = document.querySelector(`.quantity-input[data-product="${productId}"]`);
                const max = parseInt(input.getAttribute('max'));
                let value = parseInt(input.value);
                if (value < max) {
                    input.value = value + 1;
                }
            });
        });

        document.querySelectorAll('.decrease-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const productId = this.getAttribute('data-product');
                const input = document.querySelector(`.quantity-input[data-product="${productId}"]`);
                let value = parseInt(input.value);
                if (value > 1) {
                    input.value = value - 1;
                }
            });
        });

        // Close popup
        function closePopup() {
            document.getElementById('popup').style.display = 'none';
        }

        // Auto close popup after 5 seconds
        setTimeout(() => {
            const popup = document.getElementById('popup');
            if (popup) {
                popup.style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>