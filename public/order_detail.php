<?php
require_once __DIR__ . '/../config/database.php';

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Ambil data order
if ($user_role == 'admin') {
    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
}

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: orders.php");
    exit();
}

// Ambil item pesanan
$stmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image_url 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Status colors
$status_colors = [
    'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800', 'icon' => 'fas fa-clock'],
    'paid' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'icon' => 'fas fa-check-circle'],
    'processing' => ['bg' => 'bg-indigo-100', 'text' => 'text-indigo-800', 'icon' => 'fas fa-cog'],
    'shipped' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-800', 'icon' => 'fas fa-shipping-fast'],
    'delivered' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'icon' => 'fas fa-box-open'],
    'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'icon' => 'fas fa-times-circle']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?php echo $order['order_code']; ?> - Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .order-timeline {
            position: relative;
            padding-left: 2rem;
        }
        .order-timeline::before {
            content: '';
            position: absolute;
            left: 0.5rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e5e7eb;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -1.25rem;
            top: 0.25rem;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background-color: #9ca3af;
        }
        .timeline-item.active::before {
            background-color: #8b5cf6;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.2);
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
                    <?php if($user_role == 'admin'): ?>
                    <a href="admin/dashboard.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
                    </a>
                    <a href="admin/orders.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-shopping-cart mr-1"></i> Pesanan
                    </a>
                    <?php else: ?>
                    <a href="products.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-shopping-bag mr-1"></i> Belanja
                    </a>
                    <a href="cart.php" class="text-gray-700 hover:text-purple-600 font-medium">
                        <i class="fas fa-heart mr-1"></i> Keranjang
                    </a>
                    <a href="orders.php" class="text-purple-600 font-medium">
                        <i class="fas fa-clipboard-list mr-1"></i> Pesanan
                    </a>
                    <?php endif; ?>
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

    <!-- Order Detail -->
    <div class="container mx-auto px-4 py-8">
        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Detail Pesanan</h1>
                    <p class="text-gray-600">#<?php echo $order['order_code']; ?></p>
                </div>
                <div class="mt-4 md:mt-0">
                    <a href="<?php echo $user_role == 'admin' ? 'admin/orders.php' : 'orders.php'; ?>" 
                       class="inline-flex items-center text-purple-600 hover:text-purple-800 font-medium">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar Pesanan
                    </a>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Order Summary -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Order Status -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 mb-2">Status Pesanan</h3>
                            <div class="flex items-center">
                                <span class="px-4 py-2 rounded-full text-sm font-medium <?php echo $status_colors[$order['status']]['bg'] . ' ' . $status_colors[$order['status']]['text']; ?>">
                                    <i class="<?php echo $status_colors[$order['status']]['icon']; ?> mr-2"></i>
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="mt-4 md:mt-0">
                            <p class="text-sm text-gray-600">Tanggal Pesanan</p>
                            <p class="font-medium"><?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <!-- Order Timeline -->
                    <div class="order-timeline">
                        <?php 
                        $timeline_steps = [
                            'pending' => ['label' => 'Menunggu Pembayaran', 'desc' => 'Pesanan dibuat, menunggu pembayaran'],
                            'paid' => ['label' => 'Pembayaran Diterima', 'desc' => 'Pembayaran telah diverifikasi'],
                            'processing' => ['label' => 'Sedang Diproses', 'desc' => 'Pesanan sedang dipersiapkan'],
                            'shipped' => ['label' => 'Dikirim', 'desc' => 'Pesanan telah dikirim'],
                            'delivered' => ['label' => 'Terkirim', 'desc' => 'Pesanan telah sampai di tujuan']
                        ];
                        
                        $current_step = array_search($order['status'], array_keys($timeline_steps));
                        ?>
                        
                        <?php $i = 0; foreach($timeline_steps as $status => $step): ?>
                        <div class="timeline-item <?php echo $i <= $current_step ? 'active' : ''; ?>">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-medium text-gray-800"><?php echo $step['label']; ?></h4>
                                    <p class="text-sm text-gray-600 mt-1"><?php echo $step['desc']; ?></p>
                                </div>
                                <?php if($status == 'shipped' && $order['shipping_resi']): ?>
                                <div class="text-right">
                                    <p class="text-sm text-gray-600">Nomor Resi</p>
                                    <p class="font-mono font-bold text-purple-600"><?php echo $order['shipping_resi']; ?></p>
                                    <button onclick="copyResi('<?php echo $order['shipping_resi']; ?>')" 
                                            class="text-xs text-blue-600 hover:text-blue-800 mt-1">
                                        <i class="fas fa-copy mr-1"></i> Salin Resi
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php $i++; endforeach; ?>
                    </div>
                </div>
                
                <!-- Order Items -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6">Item Pesanan</h3>
                    
                    <div class="space-y-4">
                        <?php foreach($order_items as $item): ?>
                        <div class="flex items-start p-4 border border-gray-200 rounded-lg">
                            <div class="flex-shrink-0 mr-4">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     class="w-20 h-20 object-cover rounded-lg">
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between">
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <p class="text-sm text-gray-600 mt-1">Harga: Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-medium">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></p>
                                        <p class="text-sm text-gray-600"><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Order Summary -->
                        <div class="border-t border-gray-200 pt-4 mt-6">
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Subtotal</span>
                                    <?php 
                                    $subtotal = 0;
                                    foreach($order_items as $item) {
                                        $subtotal += $item['price'] * $item['quantity'];
                                    }
                                    ?>
                                    <span class="font-medium">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Biaya Pengiriman</span>
                                    <span class="font-medium">Rp 15.000</span>
                                </div>
                                <div class="border-t border-gray-200 pt-3">
                                    <div class="flex justify-between">
                                        <span class="text-lg font-bold text-gray-800">Total</span>
                                        <span class="text-2xl font-bold text-purple-600">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customer & Payment Info -->
            <div class="space-y-6">
                <!-- Customer Info -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-user-circle text-purple-600 mr-3"></i> Informasi Customer
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-600">Nama Lengkap</p>
                            <p class="font-medium"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Email</p>
                            <p class="font-medium"><?php echo htmlspecialchars($order['customer_email']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">No. Telepon</p>
                            <p class="font-medium"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Alamat Pengiriman</p>
                            <p class="font-medium"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Info -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-credit-card text-purple-600 mr-3"></i> Informasi Pembayaran
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-600">Metode Pembayaran</p>
                            <p class="font-medium"><?php echo strtoupper($order['payment_method']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Status Pembayaran</p>
                            <p class="font-medium <?php echo $order['status'] == 'paid' ? 'text-green-600' : 'text-yellow-600'; ?>">
                                <?php echo $order['status'] == 'paid' ? 'Telah Dibayar' : 'Menunggu Pembayaran'; ?>
                            </p>
                        </div>
                        
                        <?php if($order['payment_proof']): ?>
                        <div>
                            <p class="text-sm text-gray-600 mb-2">Bukti Pembayaran</p>
                            <a href="<?php echo htmlspecialchars($order['payment_proof']); ?>" 
                               target="_blank"
                               class="inline-flex items-center text-blue-600 hover:text-blue-800">
                                <i class="fas fa-file-invoice mr-2"></i> Lihat Bukti Pembayaran
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if($user_role == 'admin'): ?>
                        <div class="pt-4 border-t border-gray-200">
                            <p class="text-sm text-gray-600 mb-2">Aksi Admin</p>
                            <a href="admin/orders.php" 
                               class="inline-flex items-center text-purple-600 hover:text-purple-800 font-medium">
                                <i class="fas fa-edit mr-2"></i> Update Status
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Shipping Info -->
                <?php if($order['shipping_resi']): ?>
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-truck text-purple-600 mr-3"></i> Informasi Pengiriman
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-600">Nomor Resi</p>
                            <div class="flex items-center justify-between">
                                <p class="font-mono font-bold text-purple-600 text-lg"><?php echo $order['shipping_resi']; ?></p>
                                <button onclick="copyResi('<?php echo $order['shipping_resi']; ?>')" 
                                        class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 mb-2">Lacak Pengiriman</p>
                            <a href="https://cekresi.com/?noresi=<?php echo urlencode($order['shipping_resi']); ?>" 
                               target="_blank"
                               class="inline-flex items-center btn-primary text-white px-4 py-2 rounded-lg font-medium hover:opacity-90 transition duration-300">
                                <i class="fas fa-search-location mr-2"></i> Lacak Sekarang
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="mt-8 flex justify-between">
            <?php if($user_role == 'admin'): ?>
            <div>
                <a href="admin/orders.php" 
                   class="inline-flex items-center bg-gray-100 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-200 transition duration-300">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali ke Admin
                </a>
            </div>
            <?php else: ?>
            <div>
                <a href="orders.php" 
                   class="inline-flex items-center bg-gray-100 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-200 transition duration-300">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali ke Pesanan
                </a>
            </div>
            <?php endif; ?>
            
            <div class="flex space-x-4">
                <?php if($order['status'] == 'pending' && $user_role != 'admin'): ?>
                <a href="payment.php?order_id=<?php echo $order['id']; ?>" 
                   class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:opacity-90 transition duration-300 inline-flex items-center">
                    <i class="fas fa-credit-card mr-2"></i> Lanjutkan Pembayaran
                </a>
                <?php endif; ?>
                
                <button onclick="printOrder()" 
                        class="bg-green-100 text-green-700 px-6 py-3 rounded-lg font-medium hover:bg-green-200 transition duration-300 inline-flex items-center">
                    <i class="fas fa-print mr-2"></i> Cetak Invoice
                </button>
            </div>
        </div>
    </div>

    <!-- Print Styles -->
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .print-area, .print-area * {
                visibility: visible;
            }
            .print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <!-- Print Invoice Modal -->
    <div id="printArea" class="print-area hidden">
        <div class="max-w-4xl mx-auto p-8 bg-white">
            <!-- Invoice Header -->
            <div class="border-b-2 border-gray-300 pb-6 mb-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">INVOICE</h1>
                        <p class="text-gray-600">Toko Online Indonesia</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-600">Tanggal Cetak</p>
                        <p class="font-medium"><?php echo date('d/m/Y H:i'); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Invoice Info -->
            <div class="grid grid-cols-2 gap-8 mb-8">
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Informasi Toko</h3>
                    <p class="font-medium">Toko Online Indonesia</p>
                    <p class="text-gray-600">Jl. Contoh No. 123, Jakarta</p>
                    <p class="text-gray-600">Email: info@tokoonline.com</p>
                    <p class="text-gray-600">Telp: (021) 1234-5678</p>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Informasi Customer</h3>
                    <p class="font-medium"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($order['customer_email']); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                </div>
            </div>
            
            <!-- Invoice Details -->
            <div class="mb-8">
                <div class="flex justify-between mb-4">
                    <div>
                        <p class="text-gray-600">No. Invoice</p>
                        <p class="font-bold text-lg">#<?php echo $order['order_code']; ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-gray-600">Tanggal Pesanan</p>
                        <p class="font-medium"><?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?></p>
                    </div>
                </div>
                
                <table class="w-full border-collapse border border-gray-300">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border border-gray-300 p-3 text-left">Produk</th>
                            <th class="border border-gray-300 p-3 text-center">Qty</th>
                            <th class="border border-gray-300 p-3 text-right">Harga</th>
                            <th class="border border-gray-300 p-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($order_items as $item): ?>
                        <tr>
                            <td class="border border-gray-300 p-3"><?php echo htmlspecialchars($item['name']); ?></td>
                            <td class="border border-gray-300 p-3 text-center"><?php echo $item['quantity']; ?></td>
                            <td class="border border-gray-300 p-3 text-right">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                            <td class="border border-gray-300 p-3 text-right">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="border border-gray-300 p-3 text-right font-bold">Subtotal</td>
                            <td class="border border-gray-300 p-3 text-right">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="border border-gray-300 p-3 text-right font-bold">Biaya Pengiriman</td>
                            <td class="border border-gray-300 p-3 text-right">Rp 15.000</td>
                        </tr>
                        <tr class="bg-gray-100">
                            <td colspan="3" class="border border-gray-300 p-3 text-right font-bold text-lg">TOTAL</td>
                            <td class="border border-gray-300 p-3 text-right font-bold text-lg">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- Payment Info -->
            <div class="mb-8">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Informasi Pembayaran</h3>
                <p class="text-gray-600">Metode: <?php echo strtoupper($order['payment_method']); ?></p>
                <p class="text-gray-600">Status: <?php echo ucfirst($order['status']); ?></p>
                <?php if($order['shipping_resi']): ?>
                <p class="text-gray-600">No. Resi: <?php echo $order['shipping_resi']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Footer -->
            <div class="border-t-2 border-gray-300 pt-6 text-center">
                <p class="text-gray-600">Terima kasih telah berbelanja di Toko Online Indonesia</p>
                <p class="text-sm text-gray-500 mt-2">Invoice ini sah dan dicetak secara otomatis</p>
            </div>
        </div>
    </div>

    <script>
        // Copy resi to clipboard
        function copyResi(resi) {
            navigator.clipboard.writeText(resi).then(function() {
                alert('Nomor resi berhasil disalin: ' + resi);
            });
        }
        
        // Print invoice
        function printOrder() {
            const printArea = document.getElementById('printArea');
            const originalContents = document.body.innerHTML;
            
            printArea.classList.remove('hidden');
            document.body.innerHTML = printArea.innerHTML;
            window.print();
            
            // Restore original content
            document.body.innerHTML = originalContents;
            window.location.reload();
        }
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            // Add any initialization code here
        });
    </script>
</body>
</html>