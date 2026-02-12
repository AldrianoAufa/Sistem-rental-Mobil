<?php
session_start();
include '../config/database.php';
include '../includes/driver_header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses driver dashboard (hanya role 3)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    header('Location: /web-rental/public/dashboard.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

$user_id = $_SESSION['user_id'];

// Cari driver langsung dengan driver_id = user_id (untuk role driver)
$driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
$driver_stmt = $db->prepare($driver_query);
$driver_stmt->bind_param('i', $user_id);
$driver_stmt->execute();
$result = $driver_stmt->get_result();
$driver = $result->fetch_assoc();

if (!$driver) {
    echo "<div class='container mx-auto text-center py-12'><p class='text-red-500'>Data driver tidak ditemukan untuk user ini. Pastikan Anda terdaftar sebagai driver.</p></div>";
    include '../includes/footer.php';
    exit();
}

$driver_id = $driver['driver_id'];

// Cek apakah driver sedang bertugas berdasarkan tanggal booking
$current_date = date('Y-m-d');
$driver_status_query = "
    SELECT COUNT(*) as active_bookings
    FROM bookings
    WHERE driver_id = ? AND status = 'ongoing' AND start_date <= ? AND end_date >= ?
";
$status_stmt = $db->prepare($driver_status_query);
$status_stmt->bind_param('iss', $driver_id, $current_date, $current_date);
$status_stmt->execute();
$status_result = $status_stmt->get_result()->fetch_assoc();
$is_on_duty = $status_result['active_bookings'] > 0;

// Update status driver otomatis berdasarkan booking aktif
$auto_status = $is_on_duty ? 'on_duty' : 'available';
$update_status_query = "UPDATE drivers SET driver_status = ? WHERE driver_id = ?";
$update_stmt = $db->prepare($update_status_query);
$update_stmt->bind_param('si', $auto_status, $driver_id);
$update_stmt->execute();

// Refetch driver data setelah update status
$driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
$driver_stmt = $db->prepare($driver_query);
$driver_stmt->bind_param('i', $user_id);
$driver_stmt->execute();
$result = $driver_stmt->get_result();
$driver = $result->fetch_assoc();

// Query untuk jadwal aktif dan mendatang - pisahkan berdasarkan status
$ongoing_schedules_query = "
    SELECT b.booking_id, c.brand, c.model, b.start_date, b.end_date, b.status, b.pickup_time,
           u.email as customer_name, b.pickup_location_manual as pickup_address,
           b.dropoff_location_manual as destination_address, b.driver_commission
    FROM bookings b
    JOIN cars c ON b.car_id = c.car_id
    JOIN users u ON b.user_id = u.user_id
    WHERE b.driver_id = ? AND b.status = 'ongoing'
    ORDER BY b.start_date ASC
";

$upcoming_schedules_query = "
    SELECT b.booking_id, c.brand, c.model, b.start_date, b.end_date, b.status, b.pickup_time,
           u.email as customer_name, b.pickup_location_manual as pickup_address,
           b.dropoff_location_manual as destination_address, b.driver_commission
    FROM bookings b
    JOIN cars c ON b.car_id = c.car_id
    JOIN users u ON b.user_id = u.user_id
    WHERE b.driver_id = ? AND b.status IN ('dikonfirmasi', 'menunggu_konfirmasi_pembayaran') AND b.start_date >= CURDATE()
    ORDER BY b.start_date ASC
";
$ongoing_stmt = $db->prepare($ongoing_schedules_query);
$ongoing_stmt->bind_param('i', $driver_id);
$ongoing_stmt->execute();
$ongoing_schedules = $ongoing_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$upcoming_stmt = $db->prepare($upcoming_schedules_query);
$upcoming_stmt->bind_param('i', $driver_id);
$upcoming_stmt->execute();
$upcoming_schedules = $upcoming_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Query untuk total komisi yang diperoleh (dari booking yang sudah dikonfirmasi dan selesai)
$total_commission_query = "
    SELECT SUM(driver_commission) as total_commission
    FROM bookings
    WHERE driver_id = ? AND status IN ('dikonfirmasi', 'selesai')
";
$commission_stmt = $db->prepare($total_commission_query);
$commission_stmt->bind_param('i', $driver_id);
$commission_stmt->execute();
$commission_result = $commission_stmt->get_result()->fetch_assoc();
$total_commission = $commission_result['total_commission'] ?? 0;

// Query untuk riwayat perjalanan selama drive (semua yang sudah selesai, tanpa limit)
$history_query = "
    SELECT b.booking_id, c.brand, c.model, b.start_date, b.end_date,
           b.driver_commission, b.payment_status, u.email as customer_name
    FROM bookings b
    JOIN cars c ON b.car_id = c.car_id
    JOIN users u ON b.user_id = u.user_id
    WHERE b.driver_id = ? AND b.status = 'selesai'
    ORDER BY b.end_date DESC
";
$history_stmt = $db->prepare($history_query);
$history_stmt->bind_param('i', $driver_id);
$history_stmt->execute();
$history_bookings = $history_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Hitung statistik driver
// Total perjalanan: semua booking dengan status dikonfirmasi, ongoing, selesai
$total_trips_query = "SELECT COUNT(*) as total_trips FROM bookings WHERE driver_id = ? AND status IN ('dikonfirmasi', 'ongoing', 'selesai')";
$total_trips_stmt = $db->prepare($total_trips_query);
$total_trips_stmt->bind_param('i', $driver_id);
$total_trips_stmt->execute();
$total_trips_result = $total_trips_stmt->get_result()->fetch_assoc();
$total_trips = $total_trips_result['total_trips'] ?? 0;

// Perjalanan selesai: status selesai
$completed_trips_query = "SELECT COUNT(*) as completed_trips FROM bookings WHERE driver_id = ? AND status = 'selesai'";
$completed_trips_stmt = $db->prepare($completed_trips_query);
$completed_trips_stmt->bind_param('i', $driver_id);
$completed_trips_stmt->execute();
$completed_trips_result = $completed_trips_stmt->get_result()->fetch_assoc();
$completed_trips = $completed_trips_result['completed_trips'] ?? 0;

// Sedang berjalan: status ongoing
$ongoing_trips_query = "SELECT COUNT(*) as ongoing_trips FROM bookings WHERE driver_id = ? AND status = 'ongoing'";
$ongoing_trips_stmt = $db->prepare($ongoing_trips_query);
$ongoing_trips_stmt->bind_param('i', $driver_id);
$ongoing_trips_stmt->execute();
$ongoing_trips_result = $ongoing_trips_stmt->get_result()->fetch_assoc();
$ongoing_trips = $ongoing_trips_result['ongoing_trips'] ?? 0;

// Mendatang: status dikonfirmasi dan start_date >= hari ini
$upcoming_trips_query = "SELECT COUNT(*) as upcoming_trips FROM bookings WHERE driver_id = ? AND status = 'dikonfirmasi' AND start_date >= CURDATE()";
$upcoming_trips_stmt = $db->prepare($upcoming_trips_query);
$upcoming_trips_stmt->bind_param('i', $driver_id);
$upcoming_trips_stmt->execute();
$upcoming_trips_result = $upcoming_trips_stmt->get_result()->fetch_assoc();
$upcoming_trips = $upcoming_trips_result['upcoming_trips'] ?? 0;

$total_earnings = $total_commission;

// Hitung statistik tambahan
$monthly_earnings = 0;
$today_trips = 0;

// Query untuk pendapatan bulan ini (status dikonfirmasi dan selesai)
$monthly_query = "
    SELECT SUM(driver_commission) as monthly_earnings
    FROM bookings
    WHERE driver_id = ? AND status IN ('dikonfirmasi', 'selesai')
    AND MONTH(start_date) = MONTH(CURRENT_DATE)
    AND YEAR(start_date) = YEAR(CURRENT_DATE)
";
$monthly_stmt = $db->prepare($monthly_query);
$monthly_stmt->bind_param('i', $driver_id);
$monthly_stmt->execute();
$monthly_result = $monthly_stmt->get_result()->fetch_assoc();
$monthly_earnings = $monthly_result['monthly_earnings'] ?? 0;

// Query untuk perjalanan hari ini
$today_query = "
    SELECT COUNT(*) as today_trips
    FROM bookings
    WHERE driver_id = ? AND DATE(start_date) = CURRENT_DATE
";
$today_stmt = $db->prepare($today_query);
$today_stmt->bind_param('i', $driver_id);
$today_stmt->execute();
$today_result = $today_stmt->get_result()->fetch_assoc();
$today_trips = $today_result['today_trips'] ?? 0;

?>

<div class="min-h-screen bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
            <div class="animate-fade-in">
                <h1 class="text-4xl font-bold bg-gradient-to-r from-yellow-400 to-blue-500 bg-clip-text text-transparent">
                    Dashboard Driver
                </h1>
                <p class="text-gray-300 mt-2">Halo, <span class="text-white font-medium"><?php echo htmlspecialchars($driver['driver_name']); ?></span>!</p>
            </div>
            <div class="mt-4 md:mt-0 animate-slide-in-right">
                <span class="px-4 py-2 rounded-full text-sm font-medium shadow-lg
                    <?php echo $driver['driver_status'] === 'available' ? 'bg-gradient-to-r from-green-500 to-emerald-500 text-white shadow-green-500/25' : 'bg-gradient-to-r from-yellow-500 to-orange-500 text-white shadow-yellow-500/25'; ?>">
                    <svg class="w-4 h-4 inline mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <?php
                    $status_map = [
                        'available' => 'Tersedia',
                        'on_duty' => 'Sedang Bertugas',
                        'unavailable' => 'Tidak Tersedia'
                    ];
                    echo $status_map[$driver['driver_status']] ?? ucfirst($driver['driver_status']);
                    ?>
                </span>
            </div>
        </div>
        <!-- Total Komisi -->
        <div class="bg-gradient-to-r from-gray-800/80 to-gray-700/80 backdrop-blur-sm rounded-2xl p-8 mb-8 border border-gray-600/30 shadow-2xl animate-fade-in-up">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">Total Komisi Diperoleh</h2>
                    <p class="text-gray-400">Dari semua perjalanan yang telah selesai</p>
                </div>
                <div class="text-right">
                    <div class="text-5xl font-bold bg-gradient-to-r from-green-400 to-emerald-500 bg-clip-text text-transparent animate-pulse">
                        Rp <?php echo number_format($total_earnings, 0, ',', '.'); ?>
                    </div>
                    <div class="flex items-center mt-2 text-green-400">
                        <svg class="w-5 h-5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <span class="text-sm font-medium">Komisi Terkumpul</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jadwal Sedang Berjalan -->
        <?php if (count($ongoing_schedules) > 0): ?>
            <div class="bg-gradient-to-r from-gray-800/80 to-gray-700/80 backdrop-blur-sm rounded-2xl p-8 mb-8 border border-gray-600/30 shadow-2xl">
                <div class="flex items-center mb-6">
                    <div class="bg-gradient-to-r from-green-500 to-emerald-500 p-3 rounded-xl mr-4">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-white">Daftar Tugas Sedang Dikerjakan</h2>
                </div>

                <div class="space-y-4">
                    <?php foreach ($ongoing_schedules as $schedule): ?>
                        <div class="bg-gradient-to-r from-gray-700/50 to-gray-600/50 rounded-xl p-6 hover:from-gray-600/50 hover:to-gray-500/50 transition-all duration-300 transform hover:scale-[1.02] border border-gray-500/30 shadow-lg hover:shadow-xl">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-3">
                                        <div class="flex items-center">
                                            <div class="bg-gradient-to-r from-yellow-500 to-blue-500 p-2 rounded-lg mr-3">
                                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                            <h3 class="font-semibold text-white text-lg">
                                                <?php echo htmlspecialchars($schedule['brand'] . ' ' . $schedule['model']); ?>
                                            </h3>
                                        </div>
                                        <span class="px-3 py-1 text-xs rounded-full font-medium shadow-md
                                            <?php
                                            $status_class = [
                                                'pending' => 'bg-gradient-to-r from-yellow-500 to-orange-500 text-white',
                                                'confirmed' => 'bg-gradient-to-r from-blue-500 to-yellow-500 text-white',
                                                'ongoing' => 'bg-gradient-to-r from-green-500 to-emerald-500 text-white',
                                                'completed' => 'bg-gradient-to-r from-gray-500 to-gray-600 text-white',
                                                'cancelled' => 'bg-gradient-to-r from-red-500 to-pink-500 text-white'
                                            ][$schedule['status']] ?? 'bg-gradient-to-r from-gray-500 to-gray-600 text-white';
                                            echo $status_class;
                                            ?>">
                                            <?php echo ucfirst($schedule['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-gray-300 mb-4 flex items-center">
                                        <svg class="w-4 h-4 mr-2 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        Customer: <span class="text-white font-medium"><?php echo htmlspecialchars($schedule['customer_name']); ?></span>
                                    </p>
                                    <div class="flex flex-nowrap overflow-x-auto w-full gap-4">
                                        <!-- Kolom Tanggal -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Tanggal</span>
                                                    <span class="text-white font-medium">
                                                        <?php echo date('d M Y', strtotime($schedule['start_date'])); ?>
                                                        <?php if ($schedule['start_date'] != $schedule['end_date']): ?>
                                                            - <?php echo date('d M Y', strtotime($schedule['end_date'])); ?>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Kolom Waktu -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Waktu</span>
                                                    <span class="text-yellow-300 font-medium">
                                                        <?php echo !empty($schedule['pickup_time']) ? date('H:i', strtotime($schedule['pickup_time'])) . ' WIB' : '-'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Kolom Dari -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Dari</span>
                                                    <span class="text-white font-medium"><?php echo htmlspecialchars($schedule['pickup_address']); ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Kolom Ke -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Ke</span>
                                                    <span class="text-white font-medium"><?php echo htmlspecialchars($schedule['destination_address']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button class="complete-task-btn bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200" data-booking-id="<?php echo $schedule['booking_id']; ?>" data-current-status="<?php echo $schedule['status']; ?>">
                                            Selesaikan Tugas
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Jadwal Mendatang -->
        <?php if (count($upcoming_schedules) > 0): ?>
            <div class="bg-gradient-to-r from-gray-800/80 to-gray-700/80 backdrop-blur-sm rounded-2xl p-8 mb-8 border border-gray-600/30 shadow-2xl">
                <div class="flex items-center mb-6">
                    <div class="bg-gradient-to-r from-yellow-500 to-blue-500 p-3 rounded-xl mr-4">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-white">Daftar Tugas Mendatang</h2>
                </div>

                <div class="space-y-4">
                    <?php foreach ($upcoming_schedules as $schedule): ?>
                        <div class="bg-gradient-to-r from-gray-700/50 to-gray-600/50 rounded-xl p-6 hover:from-gray-600/50 hover:to-gray-500/50 transition-all duration-300 transform hover:scale-[1.02] border border-gray-500/30 shadow-lg hover:shadow-xl">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-3">
                                        <div class="flex items-center">
                                            <div class="bg-gradient-to-r from-yellow-500 to-blue-500 p-2 rounded-lg mr-3">
                                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                            <h3 class="font-semibold text-white text-lg">
                                                <?php echo htmlspecialchars($schedule['brand'] . ' ' . $schedule['model']); ?>
                                            </h3>
                                        </div>
                                        <span class="px-3 py-1 text-xs rounded-full font-medium shadow-md
                                        <?php
                                        $status_class = [
                                            'pending' => 'bg-gradient-to-r from-yellow-500 to-orange-500 text-white',
                                            'confirmed' => 'bg-gradient-to-r from-blue-500 to-yellow-500 text-white',
                                            'ongoing' => 'bg-gradient-to-r from-green-500 to-emerald-500 text-white',
                                            'completed' => 'bg-gradient-to-r from-gray-500 to-gray-600 text-white',
                                            'cancelled' => 'bg-gradient-to-r from-red-500 to-pink-500 text-white'
                                        ][$schedule['status']] ?? 'bg-gradient-to-r from-gray-500 to-gray-600 text-white';
                                        echo $status_class;
                                        ?>">
                                            <?php echo ucfirst($schedule['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-gray-300 mb-4 flex items-center">
                                        <svg class="w-4 h-4 mr-2 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        Customer: <span class="text-white font-medium"><?php echo htmlspecialchars($schedule['customer_name']); ?></span>
                                    </p>
                                    <div class="flex flex-nowrap overflow-x-auto w-full gap-4">
                                        <!-- Kolom Tanggal -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Tanggal</span>
                                                    <span class="text-white font-medium">
                                                        <?php echo date('d M Y', strtotime($schedule['start_date'])); ?>
                                                        <?php if ($schedule['start_date'] != $schedule['end_date']): ?>
                                                            - <?php echo date('d M Y', strtotime($schedule['end_date'])); ?>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Kolom Waktu -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Waktu</span>
                                                    <span class="text-yellow-300 font-medium">
                                                        <?php echo !empty($schedule['pickup_time']) ? date('H:i', strtotime($schedule['pickup_time'])) . ' WIB' : '-'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Kolom Dari -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Dari</span>
                                                    <span class="text-white font-medium"><?php echo htmlspecialchars($schedule['pickup_address']); ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Kolom Ke -->
                                        <div class="bg-gray-800/50 rounded-lg p-3 border border-gray-600/30">
                                            <div class="flex items-center text-sm">
                                                <svg class="w-4 h-4 mr-2 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <div>
                                                    <span class="text-gray-400 block">Ke</span>
                                                    <span class="text-white font-medium"><?php echo htmlspecialchars($schedule['destination_address']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button class="complete-task-btn bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200" data-booking-id="<?php echo $schedule['booking_id']; ?>" data-current-status="<?php echo $schedule['status']; ?>">
                                            Selesaikan Tugas
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Statistik Tambahan -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Pendapatan Bulan Ini -->
            <div class="bg-gradient-to-r from-gray-800/80 to-gray-700/80 backdrop-blur-sm rounded-2xl p-6 border border-gray-600/30 shadow-2xl">
                <div class="flex items-center mb-4">
                    <div class="bg-gradient-to-r from-green-500 to-emerald-500 p-3 rounded-xl mr-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Pendapatan Bulan Ini</h3>
                </div>
                <div class="text-3xl font-bold text-green-400">
                    Rp <?php echo number_format($monthly_earnings, 0, ',', '.'); ?>
                </div>
                <p class="text-sm text-gray-400 mt-2">Dari perjalanan bulan ini</p>
            </div>

            <!-- Perjalanan Hari Ini -->
            <div class="bg-gradient-to-r from-gray-800/80 to-gray-700/80 backdrop-blur-sm rounded-2xl p-6 border border-gray-600/30 shadow-2xl">
                <div class="flex items-center mb-4">
                    <div class="bg-gradient-to-r from-blue-500 to-yellow-500 p-3 rounded-xl mr-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Perjalanan Hari Ini</h3>
                </div>
                <div class="text-3xl font-bold text-blue-400">
                    <?php echo $today_trips; ?>
                </div>
                <p class="text-sm text-gray-400 mt-2">Jumlah tugas hari ini</p>
            </div>
        </div>

        <!-- Riwayat Perjalanan Terbaru -->
        <div class="bg-gradient-to-r from-gray-800/80 to-gray-700/80 backdrop-blur-sm rounded-2xl p-8 border border-gray-600/30 shadow-2xl">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div class="bg-gradient-to-r from-purple-500 to-pink-500 p-3 rounded-xl mr-4">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-white">Riwayat Perjalanan Selama Drive</h2>
                </div>
                <div class="text-sm text-gray-400">
                    Semua perjalanan yang telah diselesaikan
                </div>
            </div>

            <?php if (count($history_bookings) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($history_bookings as $booking): ?>
                        <div class="bg-gradient-to-r from-gray-700/50 to-gray-600/50 rounded-xl p-6 hover:from-gray-600/50 hover:to-gray-500/50 transition-all duration-300 border border-gray-500/30">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-3">
                                        <div class="flex items-center">
                                            <div class="bg-gradient-to-r from-yellow-500 to-blue-500 p-2 rounded-lg mr-3">
                                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                            <h3 class="font-semibold text-white text-lg">
                                                <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?>
                                            </h3>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-green-400 font-bold text-lg">
                                                Rp <?php echo number_format($booking['driver_commission'], 0, ',', '.'); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="flex items-center text-sm text-gray-300">
                                            <svg class="w-4 h-4 mr-2 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            Customer: <span class="text-white font-medium"><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                                        </div>
                                        <div class="flex items-center text-sm text-gray-300">
                                            <svg class="w-4 h-4 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            Tanggal: <span class="text-white font-medium"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="bg-gradient-to-r from-gray-700/50 to-gray-600/50 rounded-2xl p-8 border border-gray-600/30">
                        <svg class="mx-auto h-16 w-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <h3 class="mt-4 text-xl font-medium text-gray-200">Belum ada riwayat perjalanan</h3>
                        <p class="mt-2 text-gray-400">Riwayat perjalanan akan muncul setelah menyelesaikan tugas pertama.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal untuk Detail Booking -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-gray-800 rounded-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-white">Detail Booking</h3>
                    <button id="closeModal" class="text-gray-400 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div id="bookingDetailContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Status update functionality - only if element exists
    const driverStatusElement = document.getElementById('driverStatus');
    if (driverStatusElement) {
        driverStatusElement.addEventListener('change', function() {
            const status = this.value;
            const statusBadge = document.getElementById('statusBadge');

            // Update badge immediately
            const statusMap = {
                'available': {
                    text: 'Tersedia',
                    class: 'bg-green-500/20 text-green-400'
                },
                'on_duty': {
                    text: 'Sedang Bertugas',
                    class: 'bg-yellow-500/20 text-yellow-400'
                },
                'unavailable': {
                    text: 'Tidak Tersedia',
                    class: 'bg-red-500/20 text-red-400'
                }
            };

            statusBadge.textContent = statusMap[status].text;
            statusBadge.className = `px-4 py-2 rounded-full text-sm font-medium ${statusMap[status].class}`;

            // Send AJAX request
            fetch('update_driver_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        alert('Error updating status: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating status');
                });
        });
    }

    // View booking details functionality


    // View booking details functionality
    document.querySelectorAll('.view-detail-btn').forEach(button => {
        button.addEventListener('click', function() {
            const bookingId = this.getAttribute('data-booking-id');
            const modal = document.getElementById('bookingModal');
            const content = document.getElementById('bookingDetailContent');

            // Show loading
            content.innerHTML = '<div class="text-center py-8"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-yellow-500 mx-auto"></div><p class="text-gray-400 mt-2">Memuat detail booking...</p></div>';
            modal.classList.remove('hidden');

            // Fetch booking details
            fetch(`booking_details.php?booking_id=${bookingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const booking = data.booking;
                        content.innerHTML = `
                        <div class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h4 class="text-lg font-semibold text-white mb-4">Informasi Mobil</h4>
                                    <div class="space-y-2">
                                        <p class="text-gray-300"><span class="font-medium">Merk/Model:</span> ${booking.car.brand} ${booking.car.model}</p>
                                        <p class="text-gray-300"><span class="font-medium">Tahun:</span> ${booking.car.year}</p>
                                        <p class="text-gray-300"><span class="font-medium">Plat Nomor:</span> ${booking.car.plate_number}</p>
                                    </div>
                                </div>
                                <div>
                                    <h4 class="text-lg font-semibold text-white mb-4">Informasi Customer</h4>
                                    <div class="space-y-2">
                                        <p class="text-gray-300"><span class="font-medium">Nama:</span> ${booking.customer.name}</p>
                                        <p class="text-gray-300"><span class="font-medium">Email:</span> ${booking.customer.email}</p>
                                        <p class="text-gray-300"><span class="font-medium">Telepon:</span> ${booking.customer.phone}</p>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-lg font-semibold text-white mb-4">Detail Perjalanan</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <p class="text-gray-300"><span class="font-medium">Tanggal:</span> ${booking.schedule.start_date} - ${booking.schedule.end_date}</p>
                                        <p class="text-gray-300"><span class="font-medium">Waktu Jemput:</span> ${booking.schedule.pickup_time}</p>
                                        <p class="text-gray-300"><span class="font-medium">Durasi:</span> ${booking.schedule.duration}</p>
                                    </div>
                                    <div class="space-y-2">
                                        <p class="text-gray-300"><span class="font-medium">Dari:</span> ${booking.locations.pickup_address}</p>
                                        <p class="text-gray-300"><span class="font-medium">Ke:</span> ${booking.locations.destination_address}</p>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-lg font-semibold text-white mb-4">Informasi Pembayaran</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <p class="text-gray-300"><span class="font-medium">Total Harga:</span> ${booking.pricing.total_price}</p>
                                    <p class="text-gray-300"><span class="font-medium">Komisi Driver:</span> ${booking.pricing.driver_commission}</p>
                                    <p class="text-gray-300"><span class="font-medium">Status:</span> ${booking.payment.status}</p>
                                </div>
                            </div>

                            ${booking.notes ? `<div><h4 class="text-lg font-semibold text-white mb-2">Catatan</h4><p class="text-gray-300">${booking.notes}</p></div>` : ''}
                        </div>
                    `;
                    } else {
                        content.innerHTML = '<div class="text-center py-8"><p class="text-red-400">Error loading booking details: ' + data.message + '</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    content.innerHTML = '<div class="text-center py-8"><p class="text-red-400">Error loading booking details</p></div>';
                });
        });
    });

    // Close modal functionality
    document.getElementById('closeModal').addEventListener('click', function() {
        document.getElementById('bookingModal').classList.add('hidden');
    });

    // Load driver statistics
    function loadDriverStats() {
        fetch('driver_stats.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const stats = data.stats;
                    const statsContainer = document.getElementById('driverStats');
                    statsContainer.innerHTML = `
                    <div class="bg-blue-500/10 border border-blue-500/30 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-500/20 p-2 rounded-full">
                                <svg class="h-5 w-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-blue-200">Total Perjalanan</h3>
                                <p class="text-xl font-bold text-white">${stats.total_trips}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-green-500/10 border border-green-500/30 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-500/20 p-2 rounded-full">
                                <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-green-200">Perjalanan Selesai</h3>
                                <p class="text-xl font-bold text-white">${stats.completed_trips}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-yellow-500/20 p-2 rounded-full">
                                <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-yellow-200">Rating Rata-rata</h3>
                                <p class="text-xl font-bold text-white">${stats.avg_rating}/5.0</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-purple-500/10 border border-purple-500/30 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-purple-500/20 p-2 rounded-full">
                                <svg class="h-5 w-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-purple-200">Pendapatan Bulan Ini</h3>
                                <p class="text-xl font-bold text-white">Rp ${stats.monthly_earnings.toLocaleString('id-ID')}</p>
                            </div>
                        </div>
                    </div>
                `;
                } else {
                    document.getElementById('driverStats').innerHTML = '<div class="text-center py-4 col-span-full"><p class="text-red-400">Error loading statistics</p></div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('driverStats').innerHTML = '<div class="text-center py-4 col-span-full"><p class="text-red-400">Error loading statistics</p></div>';
            });
    }

    // start-task-btn handler removed - upcoming bookings now use the complete-task-btn which is handled below
    document.addEventListener('click', function(e) {
        // Handle Selesaikan Tugas button click
        if (e.target.closest('.complete-task-btn')) {
            const button = e.target.closest('.complete-task-btn');
            const bookingId = button.getAttribute('data-booking-id');
            const currentStatus = button.getAttribute('data-current-status');

            // Allow completing from ongoing, dikonfirmasi or menunggu_konfirmasi_pembayaran (user requested direct completion)
            if (!['ongoing', 'dikonfirmasi', 'menunggu_konfirmasi_pembayaran'].includes(currentStatus)) {
                alert('Tugas ini tidak dapat diselesaikan. Status saat ini: ' + currentStatus);
                return;
            }

            if (confirm('Apakah Anda yakin ingin menandai tugas ini sebagai selesai?')) {
                fetch('/web-rental/update_booking_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        booking_id: bookingId,
                        status: 'completed',
                        action: 'complete_task'
                    })
                })
                fetch('/web-rental/update_booking_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            booking_id: bookingId,
                            status: 'selesai',
                            action: 'complete_task'
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Tugas berhasil diselesaikan!');
                            location.reload();
                        } else {
                            alert('Gagal menyelesaikan tugas: ' + (data.message || 'Terjadi kesalahan'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat memproses permintaan');
                    });
            }
        }
    });

    // Load stats on page load (only if stats container exists)
    if (document.getElementById('driverStats')) {
        document.addEventListener('DOMContentLoaded', loadDriverStats);
    }
</script>

<?php include '../includes/footer.php'; ?>