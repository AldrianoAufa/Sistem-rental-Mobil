<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Rental Mobil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="shortcut icon" href="../assets/icon.ico" sizes="any">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/web-rental/assets/css/style.css">
    <style>
        /* Custom styles untuk efek neon emas */
        .neon-text {
            text-shadow: 0 0 5px #d4af37, 0 0 10px #d4af37, 0 0 20px #d4af37, 0 0 40px #d4af37;
        }

        .neon-border {
            border: 1px solid #d4af37;
            box-shadow: 0 0 5px #d4af37, 0 0 10px #d4af37 inset;
        }
    </style>
</head>

<body class="bg-gray-900 text-gray-200 font-sans">
    <nav class="bg-gray-800 shadow-lg border-b border-gray-700 sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="admin.php" class="text-2xl font-bold brand-text neon-text">ADMIN - RENT-ALDRIANO</a>
                <div class="hidden md:flex items-center space-x-6">
                    <a href="admin.php" class="text-gray-300 hover:text-yellow-400 transition-colors">Dashboard</a>
                    <a href="admin_users.php" class="text-gray-300 hover:text-yellow-400 transition-colors">Pengguna</a>
                    <a href="admin_cars.php" class="text-gray-300 hover:text-yellow-400 transition-colors">Mobil</a>
                    <a href="admin_drivers.php" class="text-gray-300 hover:text-yellow-400 transition-colors">Sopir</a>
                    <a href="admin_bookings.php" class="text-gray-300 hover:text-yellow-400 transition-colors">Pemesanan</a>
                    <a href="notifications.php" class="text-gray-300 hover:text-yellow-400 transition-colors relative">
                        Pengembalian & Notifikasi
                        <?php
                        // Hitung notifikasi unread untuk badge - hanya jika belum di-include
                        if (!defined('DB_HOST')) {
                            include '../config/database.php';
                            $database = new Database();
                            $db = $database->connect();
                            $unread_query = "SELECT COUNT(*) as unread_count FROM notifications WHERE is_read = 0";
                            $unread_stmt = $db->query($unread_query);
                            $unread_result = $unread_stmt->fetch_assoc();
                            $unread_count = $unread_result['unread_count'];
                            if ($unread_count > 0):
                        ?>
                                <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"><?php echo $unread_count; ?></span>
                        <?php
                            endif;
                        }
                        ?>
                    </a>
                    <a href="admin_transactions.php" class="text-gray-300 hover:text-yellow-400 transition-colors">Laporan Transaksi</a>
                    <a href="/web-rental/public/logout.php" class="border border-yellow-500 text-yellow-500 hover:bg-yellow-500 hover:text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">
                        Logout
                    </a>
                </div>
                <div class="md:hidden">
                    <button class="text-gray-700 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </nav>
    <main>