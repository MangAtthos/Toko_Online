<?php
require_once __DIR__ . '/../config/database.php';

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil semua pesanan user
$stmt = $pdo->prepare("
    SELECT o.*, 
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .order-card { transition: all 0.3s ease; }
        .order-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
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
                    <a href="products.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-shopping-bag mr-1"></i> Belanja
                    </a>
                    <a href="cart.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-heart mr-1"></i> Keranjang
                    </a>
                    <a href="orders.php" class="text-purple-600 font-medium">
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

    <!-- Orders Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Pesanan Saya</h1>
            <p class="text-gray-600">Lihat dan kelola semua pesanan Anda</p>
        </div>
        
        <?php if(empty($orders)): ?>
        <div class="text-center py-12">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-purple-100 rounded-full mb-6">
                <i class="fas fa-clipboard-list text-4xl text-purple-600"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 mb-3">Belum Ada Pesanan</h3>
            <p class="text-gray-600 mb-8">Mulai berbelanja dan temukan produk menarik</p>
            <a href="products.php" class="btn-primary text-white px-8 py-3 rounded-lg font-bold text-lg hover:opacity-90 transition duration-300 inline-flex items-center">
                <i class="fas fa-shopping-bag mr-2"></i> Mulai Belanja
            </a>
        </div>
        <?php else: ?>
        <div class="space-y-4">
            <?php foreach($orders as $order): 
                $status_colors = [
                    'pending' => 'bg-yellow-100 text-yellow-800',
                    'paid' => 'bg-blue-100 text-blue-800',
                    'processing' => 'bg-indigo-100 text-indigo-800',
                    'shipped' => 'bg-purple-100 text-purple-800',
                    'delivered' => 'bg-green-100 text-green-800',
                    'cancelled' => 'bg-red-100 text-red-800'
                ];
                $status_class = $status_colors[$order['status']] ?? 'bg-gray-100 text-gray-800';
            ?>
            <div class="order-card bg-white rounded-xl shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <div>
                        <h3 class="font-bold text-lg text-gray-800 mb-1">#<?php echo $order['order_code']; ?></h3>
                        <p class="text-gray-600 text-sm"><?php echo date('d F Y H:i', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div class="mt-2 md:mt-0">
                        <span class="status-badge <?php echo $status_class; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Pesanan</p>
                        <p class="text-xl font-bold text-purple-600">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Jumlah Item</p>
                        <p class="text-lg font-medium"><?php echo $order['item_count']; ?> Produk</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Metode Pembayaran</p>
                        <p class="text-lg font-medium"><?php echo strtoupper($order['payment_method']); ?></p>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center">
                    <div class="mb-4 sm:mb-0">
                        <p class="text-sm text-gray-600">Alamat Pengiriman</p>
                        <p class="font-medium"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                    </div>
                    
                    <div class="flex space-x-3">
                        <?php if($order['status'] == 'pending'): ?>
                        <a href="payment.php?order_id=<?php echo $order['id']; ?>" 
                            class="bg-purple-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-purple-700 transition duration-300 inline-flex items-center">
                            <i class="fas fa-credit-card mr-2"></i> Bayar Sekarang
                        </a>
                        <?php endif; ?>
                        
                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                            class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition duration-300 inline-flex items-center">
                            <i class="fas fa-eye mr-2"></i> Detail
                        </a>
                        
                        <?php if($order['shipping_resi']): ?>
                        <a href="#" onclick="showResi('<?php echo $order['shipping_resi']; ?>')"
                            class="bg-green-100 text-green-700 px-4 py-2 rounded-lg font-medium hover:bg-green-200 transition duration-300 inline-flex items-center">
                            <i class="fas fa-truck mr-2"></i> Lacak
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Resi Modal -->
    <div id="resiModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-gray-800">Nomor Resi Pengiriman</h3>
                    <button onclick="closeResiModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="mt-2">
                    <div class="bg-gray-50 p-4 rounded-lg mb-4">
                        <p class="text-sm text-gray-600 mb-1">Nomor Resi:</p>
                        <p id="resiNumber" class="text-2xl font-bold text-gray-800 font-mono"></p>
                    </div>
                    <p class="text-sm text-gray-600 mb-4">Gunakan nomor resi ini untuk melacak pengiriman di website ekspedisi.</p>
                    <div class="flex justify-end">
                        <button onclick="closeResiModal()" 
                            class="bg-purple-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-purple-700 transition duration-300">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Show resi modal
        function showResi(resi) {
            document.getElementById('resiNumber').textContent = resi;
            document.getElementById('resiModal').classList.remove('hidden');
        }
        
        // Close resi modal
        function closeResiModal() {
            document.getElementById('resiModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('resiModal');
            if (event.target == modal) {
                closeResiModal();
            }
        }
    </script>
</body>
</html>