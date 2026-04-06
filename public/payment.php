<?php
require_once __DIR__ . '/../config/database.php';

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    header("Location: products.php");
    exit();
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Ambil data order
$stmt = $pdo->prepare("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: orders.php");
    exit();
}

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['payment_proof'])) {
    $target_dir = "uploads/payments/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_name = time() . '_' . basename($_FILES["payment_proof"]["name"]);
    $target_file = $target_dir . $file_name;
    
    // Cek tipe file
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (in_array($imageFileType, $allowed_types)) {
        if (move_uploaded_file($_FILES["payment_proof"]["tmp_name"], $target_file)) {
            // Update order dengan bukti pembayaran
            $stmt = $pdo->prepare("UPDATE orders SET payment_proof = ?, status = 'paid' WHERE id = ?");
            if ($stmt->execute([$target_file, $order_id])) {
                showPopup("Bukti pembayaran berhasil diupload!", "success");
                header("Location: orders.php");
                exit();
            }
        } else {
            $error = "Gagal mengupload file.";
        }
    } else {
        $error = "Hanya file JPG, JPEG, PNG & GIF yang diperbolehkan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .payment-info { transition: all 0.3s ease; }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .animate-pulse-slow { animation: pulse 2s infinite; }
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
                    <a href="orders.php" class="text-gray-700 hover:text-purple-600 font-medium">Pesanan Saya</a>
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

    <!-- Payment Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Progress Steps -->
            <div class="flex items-center justify-center mb-8">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="w-24 h-1 bg-gray-300"></div>
                    <div class="w-10 h-10 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="w-24 h-1 bg-purple-600"></div>
                    <div class="w-10 h-10 bg-purple-600 text-white rounded-full flex items-center justify-center animate-pulse-slow">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="w-24 h-1 bg-gray-300"></div>
                    <div class="w-10 h-10 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center">
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            </div>
            
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Pembayaran Pesanan</h1>
                <p class="text-gray-600">Selesaikan pembayaran untuk pesanan #<?php echo $order['order_code']; ?></p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Payment Instructions -->
                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-blue-600 mr-3"></i> Instruksi Pembayaran
                        </h3>
                        
                        <?php 
                        $payment_info = [
                            'mandiri' => [
                                'name' => 'Bank Mandiri',
                                'account' => '1234-5678-9012-3456',
                                'holder' => 'Toko Online Indonesia',
                                'instructions' => [
                                    'Transfer ke rekening di atas',
                                    'Gunakan kode unik: <strong>' . substr($order['order_code'], -4) . '</strong>',
                                    'Simpan bukti transfer',
                                    'Upload bukti transfer di form sebelah'
                                ]
                            ],
                            'dana' => [
                                'name' => 'DANA',
                                'account' => '0812-3456-7890',
                                'holder' => 'Toko Online',
                                'instructions' => [
                                    'Kirim ke nomor DANA di atas',
                                    'Tambahkan catatan: ' . $order['order_code'],
                                    'Simpan bukti transfer',
                                    'Upload bukti transfer di form sebelah'
                                ]
                            ],
                            'shopeepay' => [
                                'name' => 'ShopeePay',
                                'account' => '0812-3456-7890',
                                'holder' => 'Toko Online Shop',
                                'instructions' => [
                                    'Kirim ke nomor ShopeePay di atas',
                                    'Tambahkan catatan: ' . $order['order_code'],
                                    'Simpan bukti transfer',
                                    'Upload bukti transfer di form sebelah'
                                ]
                            ]
                        ];
                        
                        $method = $payment_info[$order['payment_method']] ?? $payment_info['mandiri'];
                        ?>
                        
                        <div class="payment-info bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                            <div class="flex items-center mb-4">
                                <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center mr-4">
                                    <?php if($order['payment_method'] == 'mandiri'): ?>
                                    <i class="fas fa-university text-blue-600 text-2xl"></i>
                                    <?php elseif($order['payment_method'] == 'dana'): ?>
                                    <i class="fas fa-wallet text-green-600 text-2xl"></i>
                                    <?php else: ?>
                                    <i class="fas fa-mobile-alt text-orange-600 text-2xl"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h4 class="font-bold text-lg"><?php echo $method['name']; ?></h4>
                                    <p class="text-gray-600">a.n. <?php echo $method['holder']; ?></p>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-lg p-4 mb-4">
                                <p class="text-sm text-gray-600 mb-1">Nomor Rekening/Tujuan</p>
                                <p class="text-2xl font-bold text-gray-800 font-mono"><?php echo $method['account']; ?></p>
                            </div>
                            
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                <p class="font-medium text-yellow-800 mb-2">Total yang harus dibayar:</p>
                                <p class="text-3xl font-bold text-purple-600">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <h4 class="font-bold text-gray-800">Langkah Pembayaran:</h4>
                            <?php foreach($method['instructions'] as $index => $instruction): ?>
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-6 h-6 bg-purple-100 text-purple-600 rounded-full flex items-center justify-center mr-3 mt-1">
                                    <?php echo $index + 1; ?>
                                </div>
                                <p class="text-gray-700"><?php echo $instruction; ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Order Details -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-receipt text-purple-600 mr-3"></i> Detail Pesanan
                        </h3>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Kode Pesanan</span>
                                <span class="font-medium"><?php echo $order['order_code']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Tanggal</span>
                                <span class="font-medium"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status</span>
                                <span class="font-medium text-yellow-600"><?php echo ucfirst($order['status']); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Metode Pembayaran</span>
                                <span class="font-medium"><?php echo ucfirst($order['payment_method']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Upload Proof -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                        <i class="fas fa-upload text-green-600 mr-3"></i> Upload Bukti Pembayaran
                    </h3>
                    
                    <?php if($order['status'] == 'pending'): ?>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-medium mb-2">Pilih File Bukti Pembayaran</label>
                            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-purple-500 transition duration-300">
                                <div class="space-y-1 text-center">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                                    <div class="flex text-sm text-gray-600">
                                        <label for="payment_proof" class="relative cursor-pointer bg-white rounded-md font-medium text-purple-600 hover:text-purple-500 focus-within:outline-none">
                                            <span>Upload file</span>
                                            <input id="payment_proof" name="payment_proof" type="file" class="sr-only" accept="image/*" required>
                                        </label>
                                        <p class="pl-1">atau drag and drop</p>
                                    </div>
                                    <p class="text-xs text-gray-500">PNG, JPG, GIF maksimal 5MB</p>
                                </div>
                            </div>
                            <div id="file-name" class="mt-2 text-sm text-gray-600"></div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-medium mb-2">Catatan (Opsional)</label>
                            <textarea rows="3" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none transition duration-300"
                                placeholder="Tambahkan catatan jika diperlukan"></textarea>
                        </div>
                        
                        <button type="submit" 
                            class="btn-primary w-full text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 transition duration-300 flex items-center justify-center">
                            <i class="fas fa-paper-plane mr-2"></i> Konfirmasi Pembayaran
                        </button>
                        
                        <p class="text-sm text-gray-600 mt-4 text-center">
                            Setelah upload, pesanan akan diproses dalam 1x24 jam
                        </p>
                    </form>
                    
                    <div class="mt-8 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-yellow-800">Perhatian!</h3>
                                <div class="mt-2 text-sm text-yellow-700">
                                    <p>• Pastikan nominal transfer sesuai</p>
                                    <p>• Bukti pembayaran harus jelas terbaca</p>
                                    <p>• Pembayaran akan diverifikasi oleh admin</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-8">
                        <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-6">
                            <i class="fas fa-check text-4xl text-green-600"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-3">Pembayaran Terverifikasi!</h3>
                        <p class="text-gray-600 mb-6">Pembayaran untuk pesanan ini sudah diterima dan sedang diproses.</p>
                        <a href="orders.php" class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:opacity-90 transition duration-300 inline-flex items-center">
                            <i class="fas fa-list mr-2"></i> Lihat Pesanan Saya
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Back to Shopping -->
            <div class="mt-8 text-center">
                <a href="products.php" class="inline-flex items-center text-purple-600 hover:text-purple-800 font-medium">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali Belanja
                </a>
            </div>
        </div>
    </div>

    <script>
        // Show selected file name
        document.getElementById('payment_proof').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Tidak ada file dipilih';
            document.getElementById('file-name').textContent = 'File: ' + fileName;
        });
        
        // Drag and drop functionality
        const dropArea = document.querySelector('.border-dashed');
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            dropArea.classList.add('border-purple-500');
        }
        
        function unhighlight() {
            dropArea.classList.remove('border-purple-500');
        }
        
        dropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            const input = document.getElementById('payment_proof');
            input.files = files;
            
            // Trigger change event
            const event = new Event('change');
            input.dispatchEvent(event);
        }
    </script>
</body>
</html>