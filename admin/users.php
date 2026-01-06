<?php
require_once '../config/database.php';

// Periksa login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

// Update role user
if (isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    
    if ($stmt->execute([$role, $user_id])) {
        $success = "Role user berhasil diperbarui!";
    } else {
        $error = "Gagal memperbarui role user!";
    }
}

// Hapus user
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Cek apakah user sedang login
    if ($user_id == $_SESSION['user_id']) {
        $error = "Tidak dapat menghapus akun yang sedang aktif!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Hapus cart user
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Hapus orders dan order_items user
            $stmt = $pdo->prepare("SELECT id FROM orders WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $orders = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($orders)) {
                $placeholders = str_repeat('?,', count($orders) - 1) . '?';
                $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id IN ($placeholders)");
                $stmt->execute($orders);
                
                $stmt = $pdo->prepare("DELETE FROM orders WHERE user_id = ?");
                $stmt->execute([$user_id]);
            }
            
            // Hapus user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            $pdo->commit();
            $success = "User berhasil dihapus!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Gagal menghapus user: " . $e->getMessage();
        }
    }
}

// Ambil semua user
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung statistik
$total_users = count($users);
$admin_count = 0;
$user_count = 0;

foreach ($users as $user) {
    if ($user['role'] == 'admin') {
        $admin_count++;
    } else {
        $user_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Admin Toko Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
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
                <a href="orders.php" class="flex items-center space-x-3 py-3 px-4 hover:bg-white hover:bg-opacity-20 rounded-lg transition duration-300">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Pesanan</span>
                </a>
                <a href="users.php" class="flex items-center space-x-3 py-3 px-4 bg-white bg-opacity-20 rounded-lg">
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
                    <h1 class="text-2xl font-bold text-gray-800">Kelola Pengguna</h1>
                    <div class="text-sm text-gray-600">
                        Total: <span class="font-bold"><?php echo $total_users; ?></span> pengguna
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
            
            <!-- User Statistics -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">Total Pengguna</p>
                                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $total_users; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-users text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">Administrator</p>
                                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $admin_count; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-user-shield text-red-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500">Pelanggan</p>
                                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $user_count; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Users Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Daftar</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach($users as $user): 
                                    $bg_colors = ['bg-purple-500', 'bg-blue-500', 'bg-green-500', 'bg-yellow-500', 'bg-red-500'];
                                    $color_index = $user['id'] % count($bg_colors);
                                    $avatar_bg = $bg_colors[$color_index];
                                    
                                    $role_color = $user['role'] == 'admin' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800';
                                ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="user-avatar <?php echo $avatar_bg; ?> mr-3">
                                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($user['username']); ?>
                                                    <?php if($user['id'] == $_SESSION['user_id']): ?>
                                                    <span class="text-xs text-gray-500 ml-2">(Anda)</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-xs text-gray-500">ID: <?php echo $user['id']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="role-badge <?php echo $role_color; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <button onclick="openRoleModal(
                                                <?php echo $user['id']; ?>,
                                                '<?php echo $user['role']; ?>',
                                                '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>'
                                            )" class="text-indigo-600 hover:text-indigo-900"
                                            <?php if($user['id'] == $_SESSION['user_id']) echo 'disabled title="Tidak dapat mengubah role sendiri"'; ?>>
                                                <i class="fas fa-user-cog"></i>
                                            </button>
                                            <a href="?delete=<?php echo $user['id']; ?>" 
                                               onclick="return confirm('Yakin ingin menghapus user ini? Semua data terkait akan dihapus.')"
                                               class="text-red-600 hover:text-red-900 <?php if($user['id'] == $_SESSION['user_id']) echo 'opacity-50 cursor-not-allowed'; ?>"
                                               <?php if($user['id'] == $_SESSION['user_id']) echo 'onclick="event.preventDefault(); alert(\'Tidak dapat menghapus akun yang sedang aktif!\');"'; ?>>
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Role Update Modal -->
    <div id="roleModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 overflow-y-auto">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-gray-800">Update Role User</h3>
                <button onclick="closeRoleModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="roleForm">
                <input type="hidden" name="user_id" id="role_user_id">
                
                <div class="mb-6">
                    <div class="mb-4 p-4 bg-gray-50 rounded-lg">
                        <p class="text-sm text-gray-600">User:</p>
                        <p class="font-medium" id="role_username"></p>
                    </div>
                    
                    <label class="block text-gray-700 text-sm font-medium mb-2">Role</label>
                    <select name="role" id="role_select" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent focus:outline-none">
                        <option value="user">User</option>
                        <option value="admin">Administrator</option>
                    </select>
                    
                    <p class="text-xs text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Administrator memiliki akses penuh ke semua fitur admin.
                    </p>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeRoleModal()"
                        class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-300 transition duration-300">
                        Batal
                    </button>
                    <button type="submit" name="update_role"
                        class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:opacity-90 transition duration-300">
                        <i class="fas fa-save mr-2"></i> Update Role
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Role Modal functions
        function openRoleModal(userId, currentRole, username) {
            document.getElementById('role_user_id').value = userId;
            document.getElementById('role_select').value = currentRole;
            document.getElementById('role_username').textContent = username;
            
            document.getElementById('roleModal').classList.remove('hidden');
        }
        
        function closeRoleModal() {
            document.getElementById('roleModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('roleModal');
            if (event.target == modal) {
                closeRoleModal();
            }
        }
        
        // Auto refresh page when role is updated
        document.getElementById('roleForm').addEventListener('submit', function() {
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        });
    </script>
</body>
</html>