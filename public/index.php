<?php
session_start();
require_once __DIR__ . '/../config/database.php';
;

// Ambil beberapa produk untuk ditampilkan
$stmt = $pdo->prepare("SELECT * FROM products LIMIT 4");
$stmt->execute();
$featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WadahJulak - Beranda</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .hero-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .product-card { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .feature-icon { transition: transform 0.3s ease; }
        .feature-icon:hover { transform: scale(1.1); }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in { animation: fadeIn 0.8s ease-out; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-lg">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <i class="fas fa-store text-2xl text-purple-600 mr-2"></i>
                    <a href="index.php" class="text-2xl font-bold text-gray-800">Wadah<span class="text-purple-600">Julak</span></a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="login.php" class="text-gray-700 hover:text-purple-600 font-medium">Masuk</a>
                    <a href="register.php" class="bg-purple-600 text-white px-5 py-2 rounded-lg font-medium hover:bg-purple-700 transition duration-300">Daftar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-gradient text-white py-16 md:py-24">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-10 md:mb-0 animate-fade-in">
                    <h1 class="text-4xl md:text-5xl font-bold mb-6">Belanja Online Mudah & Aman</h1>
                    <p class="text-lg md:text-xl mb-8 opacity-90">Temukan produk terbaru dengan kualitas terbaik dan harga terjangkau. Pengiriman cepat ke seluruh Indonesia.</p>
                    <a href="products.php" class="bg-white text-purple-600 px-8 py-3 rounded-lg font-bold text-lg hover:bg-gray-100 transition duration-300 inline-flex items-center">
                        Mulai Belanja <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
                <div class="md:w-1/2 flex justify-center">
                    <div class="relative">
                        <div class="w-64 h-64 md:w-80 md:h-80 bg-white rounded-full opacity-10 absolute -top-4 -left-4"></div>
                        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Online Shopping" class="relative rounded-2xl shadow-2xl w-full max-w-md">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-12">Mengapa Memilih Kami?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center p-6 rounded-xl bg-gray-50 hover:bg-purple-50 transition duration-300">
                    <div class="feature-icon inline-flex items-center justify-center w-16 h-16 bg-purple-100 text-purple-600 rounded-full mb-4">
                        <i class="fas fa-shipping-fast text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Pengiriman Cepat</h3>
                    <p class="text-gray-600">Pengiriman ke seluruh Indonesia dengan estimasi 2-5 hari kerja.</p>
                </div>
                <div class="text-center p-6 rounded-xl bg-gray-50 hover:bg-purple-50 transition duration-300">
                    <div class="feature-icon inline-flex items-center justify-center w-16 h-16 bg-purple-100 text-purple-600 rounded-full mb-4">
                        <i class="fas fa-shield-alt text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Garansi 100%</h3>
                    <p class="text-gray-600">Garansi uang kembali jika barang tidak sesuai dengan pesanan.</p>
                </div>
                <div class="text-center p-6 rounded-xl bg-gray-50 hover:bg-purple-50 transition duration-300">
                    <div class="feature-icon inline-flex items-center justify-center w-16 h-16 bg-purple-100 text-purple-600 rounded-full mb-4">
                        <i class="fas fa-headset text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Customer Service 24/7</h3>
                    <p class="text-gray-600">Tim customer service siap membantu Anda kapan saja.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center mb-10">
                <h2 class="text-3xl font-bold text-gray-800">Produk Unggulan</h2>
                <a href="products.php" class="text-purple-600 font-medium hover:text-purple-800">Lihat Semua <i class="fas fa-arrow-right ml-1"></i></a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach($featured_products as $product): ?>
                <div class="product-card bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="h-48 overflow-hidden">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-full object-cover">
                    </div>
                    <div class="p-5">
                        <h3 class="font-bold text-lg mb-2 truncate"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="text-gray-600 text-sm mb-3 truncate-2"><?php echo htmlspecialchars(substr($product['description'], 0, 60)); ?>...</p>
                        <div class="flex justify-between items-center">
                            <span class="text-xl font-bold text-purple-600">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                            <a href="login.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-purple-700 transition duration-300">Lihat Detail</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-10">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-6 md:mb-0">
                    <div class="flex items-center">
                        <i class="fas fa-store text-2xl text-purple-400 mr-2"></i>
                        <a href="index.php" class="text-2xl font-bold">Wadah<span class="text-purple-400">Julak</span></a>
                    </div>
                    <p class="mt-2 text-gray-400">Belanja mudah, aman, dan terpercaya.</p>
                </div>
                <div class="text-center md:text-right">
                    <p class="text-gray-400">© 2026 WadahJulak.com All rights reserved.</p>
                    <div class="flex justify-center md:justify-end space-x-4 mt-4">
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-facebook text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-instagram text-xl"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white"><i class="fab fa-twitter text-xl"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Popup Animation Script -->
    <script>
        // Animasi untuk elemen saat scroll
        document.addEventListener('DOMContentLoaded', function() {
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-fade-in');
                    }
                });
            }, observerOptions);
            
            // Observasi semua product card
            document.querySelectorAll('.product-card').forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>
</html>