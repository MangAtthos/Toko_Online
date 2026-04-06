<?php
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-32 h-32 bg-red-100 rounded-full mb-8">
                <i class="fas fa-ban text-6xl text-red-600"></i>
            </div>
            <h1 class="text-6xl font-bold text-gray-800 mb-4">403</h1>
            <h2 class="text-2xl font-bold text-gray-700 mb-6">Akses Ditolak</h2>
            <p class="text-gray-600 mb-8 max-w-md mx-auto">
                Maaf, Anda tidak memiliki izin untuk mengakses halaman ini. Silakan login dengan akun yang sesuai.
            </p>
            <div class="space-x-4">
                <a href="login.php" class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:opacity-90 transition duration-300 inline-flex items-center">
                    <i class="fas fa-sign-in-alt mr-2"></i> Login
                </a>
                <a href="index.php" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-300 transition duration-300 inline-flex items-center">
                    <i class="fas fa-home mr-2"></i> Beranda
                </a>
            </div>
        </div>
    </div>
</body>
</html>