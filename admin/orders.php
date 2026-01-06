<?php
require_once '../config/database.php';

// Periksa login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Update status pesanan
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $shipping_resi = $_POST['shipping_resi'] ?? null;
    
    try {
        if ($status == 'shipped' && $shipping_resi) {
            $stmt = $pdo->prepare("UPDATE orders SET status = ?, shipping_resi = ? WHERE id = ?");
            $stmt->execute([$status, $shipping_resi, $order_id]);
            $success = "Status pesanan berhasil diperbarui dengan nomor resi!";
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $order_id]);
            $success = "Status pesanan berhasil diperbarui!";
        }
    } catch (Exception $e) {
        $error = "Gagal memperbarui status: " . $e->getMessage();
    }
}

// Hapus pesanan
if (isset($_GET['delete'])) {
    $order_id = $_GET['delete'];
    
    try {
        $pdo->beginTransaction();
        
        // Hapus order items terlebih dahulu
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$order_id]);
        
        // Hapus order
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        
        $pdo->commit();
        $success = "Pesanan berhasil dihapus!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Gagal menghapus pesanan: " . $e->getMessage();
    }
}

// Filter status
$status_filter = $_GET['status'] ?? 'all';

// Query untuk mengambil pesanan
$query = "
    SELECT o.*, u.username, u.email,
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
    (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) as total_items
    FROM orders o 
    JOIN users u ON o.user_id = u.id
";

if ($status_filter != 'all') {
    $query .= " WHERE o.status = ?";
    $params = [$status_filter];
} else {
    $params = [];
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistik pesanan
$stats = [
    'all' => 0,
    'pending' => 0,
    'paid' => 0,
    'processing' => 0,
    'shipped' => 0,
    'delivered' => 0,
    'cancelled' => 0
];

$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
$status_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($status_counts as $row) {
    $stats[$row['status']] = $row['count'];
    $stats['all'] += $row['count'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Admin Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .filter-btn {
            transition: all 0.3s ease;
        }
        .filter-btn.active {
            transform: scale(1.05);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="sidebar text-white w-64 space-y-6 py-7 px-2">
            <div class="flex items-center space-x-2 px-4">
                <i class="fas fa-store text-2xl"></i>
                <span class="text-2xl font-bold">Admin Panel</span>
            </div>
            
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 py-3 px-4 hover:bg-white hover:bg-opacity-20 rounded-lg transition duration-300">
                    <i class="fas fa-chart-bar"></i>
                    <span>Dashboard</span>
                </a>
                <a href="products.php" class="flex items-center space-x-3 py-3 px-4 hover:bg-white hover:bg-opacity-20 rounded-lg transition duration-300">
                    <i class="fas fa-box"></i>
                    <span>Kelola Produk</span>
                </a>
                <a href="orders.php" class="flex items-center space-x-3 py-3 px-4 bg-white bg-opacity-20 rounded-lg">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Pesanan</span>
                </a>
                <a href="users.php" class="flex items-center space-x-3 py-3 px-4 hover:bg-white hover:bg-opacity-20 rounded-lg transition duration-300">
                    <i class="fas fa-users"></i>
                    <span>Pengguna</span>
                </a>
                <a href="../logout.php" class="flex items-center space-x-3 py-3 px-4 hover:bg-white hover:bg-opacity-20 rounded-lg transition duration-300">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Keluar</span>
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Header -->
            <header class="bg-white shadow-sm py-4 px-6">
                <div class="flex justify-between items-center">
                    <h1 class="text-2xl font-bold text-gray-800">Kelola Pesanan</h1>
                    <div class="text-sm text-gray-600">
                        Total: <span class="font-bold"><?php echo $stats['all']; ?></span> pesanan
                    </div>
                </div>
            </header>
            
            <!-- Messages -->
            <?php if($success): ?>
            <div class="m-4 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-500"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-700"><?php echo $success; ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if($error): ?>
            <div class="m-4 bg-red-50 border-l-4 border-red-500 p-4 rounded">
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
            
            <!-- Status Filter -->
            <div class="p-6">
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Filter Status</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="?status=all" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'all' ? 'bg-purple-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Semua (<?php echo $stats['all']; ?>)
                        </a>
                        <a href="?status=pending" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'pending' ? 'bg-yellow-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Pending (<?php echo $stats['pending']; ?>)
                        </a>
                        <a href="?status=paid" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'paid' ? 'bg-blue-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Paid (<?php echo $stats['paid']; ?>)
                        </a>
                        <a href="?status=processing" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'processing' ? 'bg-indigo-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Processing (<?php echo $stats['processing']; ?>)
                        </a>
                        <a href="?status=shipped" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'shipped' ? 'bg-purple-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Shipped (<?php echo $stats['shipped']; ?>)
                        </a>
                        <a href="?status=delivered" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'delivered' ? 'bg-green-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Delivered (<?php echo $stats['delivered']; ?>)
                        </a>
                        <a href="?status=cancelled" 
                           class="filter-btn px-4 py-2 rounded-lg font-medium <?php echo $status_filter == 'cancelled' ? 'bg-red-600 text-white active' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                            Cancelled (<?php echo $stats['cancelled']; ?>)
                        </a>
                    </div>
                </div>
                
                <!-- Orders Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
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
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo $order['order_code']; ?></div>
                                        <div class="text-xs text-gray-500"><?php echo strtoupper($order['payment_method']); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($order['email']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $order['total_items']; ?> item
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('d/m/Y', strtotime($order['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <button onclick="openStatusModal(
                                                <?php echo $order['id']; ?>,
                                                '<?php echo $order['status']; ?>',
                                                '<?php echo $order['shipping_resi'] ?? ''; ?>'
                                            )" class="text-indigo-600 hover:text-indigo-900">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="../order_detail.php?id=<?php echo $order['id']; ?>" 
                                               class="text-blue-600 hover:text-blue-900">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?delete=<?php echo $order['id']; ?>" 
                                               onclick="return confirm('Yakin ingin menghapus pesanan ini?')"
                                               class="text-red-600 hover:text-red-900">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if(empty($orders)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="text-gray-500">
                                            <i class="fas fa-inbox text-4xl mb-3"></i>
                                            <p>Tidak ada pesanan ditemukan</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div id="statusModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 overflow-y-auto">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-gray-800">Update Status Pesanan</h3>
                <button onclick="closeStatusModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="statusForm">
                <input type="hidden" name="order_id" id="status_order_id">
                
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-medium mb-2">Status</label>
                    <select name="status" id="status_select" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none"
                        onchange="toggleResiField()">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div id="resiField" class="mb-6 hidden">
                    <label class="block text-gray-700 text-sm font-medium mb-2">Nomor Resi Pengiriman</label>
                    <input type="text" name="shipping_resi" id="shipping_resi"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none"
                        placeholder="Masukkan nomor resi">
                    <p class="text-xs text-gray-500 mt-1">Wajib diisi untuk status Shipped</p>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeStatusModal()"
                        class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-300 transition duration-300">
                        Batal
                    </button>
                    <button type="submit" name="update_status"
                        class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:opacity-90 transition duration-300">
                        <i class="fas fa-save mr-2"></i> Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Status Modal functions
        function openStatusModal(orderId, currentStatus, currentResi) {
            document.getElementById('status_order_id').value = orderId;
            document.getElementById('status_select').value = currentStatus;
            document.getElementById('shipping_resi').value = currentResi;
            
            toggleResiField();
            document.getElementById('statusModal').classList.remove('hidden');
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }
        
        function toggleResiField() {
            const status = document.getElementById('status_select').value;
            const resiField = document.getElementById('resiField');
            
            if (status === 'shipped') {
                resiField.classList.remove('hidden');
                document.getElementById('shipping_resi').required = true;
            } else {
                resiField.classList.add('hidden');
                document.getElementById('shipping_resi').required = false;
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('statusModal');
            if (event.target == modal) {
                closeStatusModal();
            }
        }
        
        // Auto refresh page when status is updated
        document.getElementById('statusForm').addEventListener('submit', function() {
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        });
    </script>
</body>
</html>