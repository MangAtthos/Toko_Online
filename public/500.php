<?php
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Kesalahan Server</title>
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
            <div class="inline-flex items-center justify-center w-32 h-32 bg-yellow-100 rounded-full mb-8">
                <i class="fas fa-server text-6xl text-yellow-600"></i>
            </div>
            <h1 class="text-6xl font-bold text-gray-800 mb-4">500</h1>
            <h2 class="text-2xl font-bold text-gray-700 mb-6">Kesalahan Server Internal</h2>
            <p class="text-gray-600 mb-8 max-w-md mx-auto">
                Maaf, terjadi kesalahan pada server kami. Tim kami telah diberitahu dan akan segera memperbaikinya.
            </p>
            <div class="space-x-4">
                <a href="index.php" class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:opacity-90 transition duration-300 inline-flex items-center">
                    <i class="fas fa-home mr-2"></i> Kembali ke Beranda
                </a>
                <button onclick="location.reload()" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-300 transition duration-300 inline-flex items-center">
                    <i class="fas fa-redo mr-2"></i> Coba Lagi
                </button>
            </div>
        </div>
    </div>
</body>
</html>