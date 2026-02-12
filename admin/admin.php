<?php

/**
 * Dashboard Admin Utama
 *
 * Halaman dashboard utama admin dengan statistik overview
 * total pengguna, mobil, driver, dan booking. Menampilkan
 * alert untuk pending users yang perlu approval.
 */

include '../config/database.php';
include '../includes/admin_header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses admin (hanya role 4)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    header('Location: dashboard.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mengambil data pengguna untuk cek role
$user_id = $_SESSION['user_id'];
$user_query = "SELECT role_id FROM users WHERE user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$result_user = $user_stmt->get_result();
$user = $result_user->fetch_assoc();

if (!$user || $user['role_id'] != 4) {
    header('Location: dashboard.php');
    exit();
}

// Ambil data untuk admin dashboard
// Users
$users_query = "SELECT u.user_id, u.email, r.role_name as role, u.created_at FROM users u JOIN roles r ON u.role_id = r.role_id ORDER BY u.created_at DESC";
$users_stmt = $db->query($users_query);
$users = $users_stmt->fetch_all(MYSQLI_ASSOC);

// Cars
$cars_query = "SELECT car_id, brand, model, year, is_available, harga_harian FROM cars ORDER BY brand ASC";
$cars_stmt = $db->query($cars_query);
$cars = $cars_stmt->fetch_all(MYSQLI_ASSOC);

// Drivers
$drivers_query = "SELECT driver_id, driver_name, driver_phone, driver_status FROM drivers ORDER BY driver_name ASC";
$drivers_stmt = $db->query($drivers_query);
$drivers = $drivers_stmt->fetch_all(MYSQLI_ASSOC);

// Bookings
$bookings_query = "
    SELECT b.booking_id, u.email as user_email, c.brand, c.model, b.start_date, b.end_date, b.total_price, b.status
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN cars c ON b.car_id = c.car_id
    ORDER BY b.created_at DESC
";
$bookings_stmt = $db->query($bookings_query);
$bookings = $bookings_stmt->fetch_all(MYSQLI_ASSOC);
?>

<div class="container mx-auto px-4 py-12">
    <!-- Header Section -->
    <div class="text-center mb-12">
        <div class="relative inline-block mb-6">
            <div class="w-20 h-20 bg-gradient-to-br from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center mx-auto shadow-2xl">
                <i class="fas fa-crown text-3xl text-gray-900"></i>
            </div>
            <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-red-500 rounded-full border-4 border-gray-900 flex items-center justify-center">
                <i class="fas fa-shield-alt text-xs text-white"></i>
            </div>
        </div>
        <h1 class="text-5xl font-bold brand-text mb-2">Admin Dashboard</h1>
        <p class="text-gray-400 text-xl">Panel Kontrol Sistem Rental Mobil</p>
    </div>

    <!-- Quick Actions Bar -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 p-6 rounded-2xl border border-yellow-400/30 shadow-2xl mb-12">
        <h2 class="text-2xl font-bold text-white mb-6 flex items-center">
            <i class="fas fa-bolt text-yellow-400 mr-3"></i>
            Aksi Cepat
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
            <a href="admin_users.php" class="bg-gray-700/50 hover:bg-gray-600/50 p-4 rounded-xl border border-gray-600 hover:border-yellow-400/50 transition-all duration-300 group">
                <div class="text-center">
                    <i class="fas fa-users text-2xl text-yellow-400 mb-2 group-hover:scale-110 transition-transform"></i>
                    <p class="text-sm text-gray-300 font-medium">Kelola User</p>
                </div>
            </a>
            <a href="admin_cars.php" class="bg-gray-700/50 hover:bg-gray-600/50 p-4 rounded-xl border border-gray-600 hover:border-yellow-400/50 transition-all duration-300 group">
                <div class="text-center">
                    <i class="fas fa-car text-2xl text-blue-400 mb-2 group-hover:scale-110 transition-transform"></i>
                    <p class="text-sm text-gray-300 font-medium">Kelola Mobil</p>
                </div>
            </a>
            <a href="admin_drivers.php" class="bg-gray-700/50 hover:bg-gray-600/50 p-4 rounded-xl border border-gray-600 hover:border-yellow-400/50 transition-all duration-300 group">
                <div class="text-center">
                    <i class="fas fa-id-card text-2xl text-green-400 mb-2 group-hover:scale-110 transition-transform"></i>
                    <p class="text-sm text-gray-300 font-medium">Kelola Sopir</p>
                </div>
            </a>
            <a href="admin_bookings.php" class="bg-gray-700/50 hover:bg-gray-600/50 p-4 rounded-xl border border-gray-600 hover:border-yellow-400/50 transition-all duration-300 group">
                <div class="text-center">
                    <i class="fas fa-calendar-check text-2xl text-purple-400 mb-2 group-hover:scale-110 transition-transform"></i>
                    <p class="text-sm text-gray-300 font-medium">Kelola Booking</p>
                </div>
            </a>
            <a href="admin_pending_users.php" class="bg-gray-700/50 hover:bg-gray-600/50 p-4 rounded-xl border border-gray-600 hover:border-yellow-400/50 transition-all duration-300 group">
                <div class="text-center">
                    <i class="fas fa-clock text-2xl text-orange-400 mb-2 group-hover:scale-110 transition-transform"></i>
                    <p class="text-sm text-gray-300 font-medium">Pending Users</p>
                </div>
            </a>
            <a href="admin_transactions.php" class="bg-gray-700/50 hover:bg-gray-600/50 p-4 rounded-xl border border-gray-600 hover:border-yellow-400/50 transition-all duration-300 group">
                <div class="text-center">
                    <i class="fas fa-chart-line text-2xl text-red-400 mb-2 group-hover:scale-110 transition-transform"></i>
                    <p class="text-sm text-gray-300 font-medium">Laporan</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Overview Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
        <!-- Total Users -->
        <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-8 rounded-2xl border border-yellow-400/20 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-14 h-14 bg-yellow-500/20 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="fas fa-users text-yellow-400 text-2xl"></i>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-bold text-white"><?php echo count($users); ?></p>
                    <p class="text-gray-400 text-sm">Total Pengguna</p>
                </div>
            </div>
            <a href="admin_users.php" class="inline-flex items-center text-yellow-400 hover:text-yellow-300 font-medium transition-colors">
                <span>Kelola Pengguna</span>
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- Total Cars -->
        <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-8 rounded-2xl border border-blue-400/20 shadow-2xl hover:shadow-blue-400/10 transition-all duration-300 group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-14 h-14 bg-blue-500/20 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="fas fa-car text-blue-400 text-2xl"></i>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-bold text-white"><?php echo count($cars); ?></p>
                    <p class="text-gray-400 text-sm">Total Mobil</p>
                </div>
            </div>
            <a href="admin_cars.php" class="inline-flex items-center text-blue-400 hover:text-blue-300 font-medium transition-colors">
                <span>Kelola Mobil</span>
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- Total Drivers -->
        <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-8 rounded-2xl border border-green-400/20 shadow-2xl hover:shadow-green-400/10 transition-all duration-300 group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-14 h-14 bg-green-500/20 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="fas fa-id-card text-green-400 text-2xl"></i>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-bold text-white"><?php echo count($drivers); ?></p>
                    <p class="text-gray-400 text-sm">Total Sopir</p>
                </div>
            </div>
            <a href="admin_drivers.php" class="inline-flex items-center text-green-400 hover:text-green-300 font-medium transition-colors">
                <span>Kelola Sopir</span>
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- Total Bookings -->
        <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-8 rounded-2xl border border-purple-400/20 shadow-2xl hover:shadow-purple-400/10 transition-all duration-300 group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-14 h-14 bg-purple-500/20 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                    <i class="fas fa-calendar-check text-purple-400 text-2xl"></i>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-bold text-white"><?php echo count($bookings); ?></p>
                    <p class="text-gray-400 text-sm">Total Pemesanan</p>
                </div>
            </div>
            <a href="admin_bookings.php" class="inline-flex items-center text-purple-400 hover:text-purple-300 font-medium transition-colors">
                <span>Kelola Pemesanan</span>
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>

    <!-- System Alerts -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Pending Users Alert -->
        <?php
        $pending_query = "SELECT COUNT(*) as pending_count FROM users WHERE status = 'pending' AND role_id IN (2, 3)";
        $pending_stmt = $db->query($pending_query);
        $pending_result = $pending_stmt->fetch_assoc();
        $pending_count = $pending_result['pending_count'];
        ?>
        <div class="bg-gradient-to-br from-yellow-500/10 to-orange-500/10 border border-yellow-500/30 p-8 rounded-2xl backdrop-blur-sm <?php echo $pending_count > 0 ? 'shadow-yellow-400/20' : 'shadow-gray-400/10'; ?> shadow-2xl">
            <div class="flex items-start justify-between">
                <div class="flex items-start">
                    <div class="w-12 h-12 bg-yellow-500/20 rounded-xl flex items-center justify-center mr-4 flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-400 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-yellow-400 mb-2">Pending Users</h3>
                        <?php if ($pending_count > 0): ?>
                            <p class="text-yellow-300 mb-4">Ada <span class="font-bold text-yellow-400"><?php echo $pending_count; ?></span> user (vendor/driver) yang menunggu persetujuan.</p>
                            <a href="admin_pending_users.php" class="inline-flex items-center bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-400 hover:to-yellow-500 text-gray-900 font-bold py-2 px-6 rounded-lg transition-all duration-300 shadow-lg hover:shadow-xl">
                                <i class="fas fa-user-check mr-2"></i>
                                Kelola Pending Users
                            </a>
                        <?php else: ?>
                            <p class="text-gray-400">Tidak ada user yang menunggu persetujuan.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Return Reminders Alert -->
        <?php
        $return_reminders_query = "SELECT COUNT(*) as reminders_count FROM notifications WHERE type = 'return_reminder' AND is_read = 0";
        $reminders_stmt = $db->query($return_reminders_query);
        $reminders_result = $reminders_stmt->fetch_assoc();
        $reminders_count = $reminders_result['reminders_count'];
        ?>
        <div class="bg-gradient-to-br from-blue-500/10 to-cyan-500/10 border border-blue-500/30 p-8 rounded-2xl backdrop-blur-sm <?php echo $reminders_count > 0 ? 'shadow-blue-400/20' : 'shadow-gray-400/10'; ?> shadow-2xl">
            <div class="flex items-start justify-between">
                <div class="flex items-start">
                    <div class="w-12 h-12 bg-blue-500/20 rounded-xl flex items-center justify-center mr-4 flex-shrink-0">
                        <i class="fas fa-car text-blue-400 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-blue-400 mb-2">Pengembalian Mobil</h3>
                        <?php if ($reminders_count > 0): ?>
                            <p class="text-blue-300 mb-4">Ada <span class="font-bold text-blue-400"><?php echo $reminders_count; ?></span> mobil yang perlu dikonfirmasi pengembaliannya.</p>
                            <a href="notifications.php" class="inline-flex items-center bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-400 hover:to-blue-500 text-white font-bold py-2 px-6 rounded-lg transition-all duration-300 shadow-lg hover:shadow-xl">
                                <i class="fas fa-bell mr-2"></i>
                                Lihat Notifikasi
                            </a>
                        <?php else: ?>
                            <p class="text-gray-400">Tidak ada mobil yang perlu dikonfirmasi pengembalian.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Status -->
        <div class="bg-gradient-to-br from-green-500/10 to-blue-500/10 border border-green-500/30 p-8 rounded-2xl backdrop-blur-sm shadow-green-400/20 shadow-2xl">
            <div class="flex items-start justify-between">
                <div class="flex items-start">
                    <div class="w-12 h-12 bg-green-500/20 rounded-xl flex items-center justify-center mr-4 flex-shrink-0">
                        <i class="fas fa-shield-alt text-green-400 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-green-400 mb-2">System Status</h3>
                        <p class="text-green-300 mb-4">Semua sistem berjalan dengan baik.</p>
                        <div class="flex items-center text-green-400">
                            <i class="fas fa-circle text-xs mr-2 animate-pulse"></i>
                            <span class="text-sm font-medium">Online</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Preview -->
    <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-8 rounded-2xl border border-gray-700/50 shadow-2xl">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-history text-yellow-400 mr-3"></i>
                    Aktivitas Terbaru
                </h2>
                <p class="text-gray-400 mt-1">Ringkasan aktivitas sistem terkini</p>
            </div>
            <a href="admin_bookings.php" class="text-yellow-400 hover:text-yellow-300 font-medium transition-colors">
                Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Recent Bookings -->
            <div class="bg-gray-800/50 p-6 rounded-xl border border-gray-700/50">
                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                    <i class="fas fa-calendar-plus text-blue-400 mr-2"></i>
                    Booking Terbaru
                </h3>
                <div class="space-y-3">
                    <?php
                    $recent_bookings = array_slice($bookings, 0, 3);
                    foreach ($recent_bookings as $booking):
                    ?>
                        <div class="flex items-center justify-between py-2 border-b border-gray-700/50 last:border-b-0">
                            <div>
                                <p class="text-gray-300 text-sm font-medium"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></p>
                                <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($booking['user_email']); ?></p>
                            </div>
                            <span class="px-2 py-1 text-xs font-bold rounded-full
                                <?php
                                switch ($booking['status']) {
                                    case 'dikonfirmasi':
                                        echo 'bg-green-900/50 text-green-300';
                                        break;
                                    case 'menunggu_pembayaran':
                                        echo 'bg-yellow-900/50 text-yellow-300';
                                        break;
                                    default:
                                        echo 'bg-gray-900/50 text-gray-300';
                                        break;
                                }
                                ?>">
                                <?php echo ucfirst(htmlspecialchars($booking['status'])); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recent Users -->
            <div class="bg-gray-800/50 p-6 rounded-xl border border-gray-700/50">
                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                    <i class="fas fa-user-plus text-green-400 mr-2"></i>
                    User Terbaru
                </h3>
                <div class="space-y-3">
                    <?php
                    $recent_users = array_slice($users, 0, 3);
                    foreach ($recent_users as $user):
                    ?>
                        <div class="flex items-center justify-between py-2 border-b border-gray-700/50 last:border-b-0">
                            <div>
                                <p class="text-gray-300 text-sm font-medium"><?php echo htmlspecialchars($user['email']); ?></p>
                                <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($user['role']); ?></p>
                            </div>
                            <span class="text-gray-400 text-xs">
                                <?php echo date('d/m', strtotime($user['created_at'])); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- System Info -->
            <div class="bg-gray-800/50 p-6 rounded-xl border border-gray-700/50">
                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                    <i class="fas fa-info-circle text-purple-400 mr-2"></i>
                    Info Sistem
                </h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between py-2">
                        <span class="text-gray-400 text-sm">Total Revenue</span>
                        <span class="text-white font-bold">Rp <?php
                                                                $total_revenue = array_sum(array_column($bookings, 'total_price'));
                                                                echo number_format($total_revenue, 0, ',', '.');
                                                                ?></span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-gray-400 text-sm">Mobil Tersedia</span>
                        <span class="text-green-400 font-bold"><?php
                                                                $available_cars = count(array_filter($cars, function ($car) {
                                                                    return $car['is_available'] == 1;
                                                                }));
                                                                echo $available_cars;
                                                                ?></span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-gray-400 text-sm">Sopir Aktif</span>
                        <span class="text-blue-400 font-bold"><?php
                                                                $active_drivers = count(array_filter($drivers, function ($driver) {
                                                                    return $driver['driver_status'] == 'available';
                                                                }));
                                                                echo $active_drivers;
                                                                ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<?php include '../includes/footer.php'; ?>