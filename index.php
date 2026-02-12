<?php

/**
 * Halaman Utama Aplikasi Rental Mobil
 *
 * Halaman landing page yang menampilkan:
 * - Hero section dengan informasi utama
 * - Form pencarian mobil dengan berbagai filter
 * - Daftar mobil yang tersedia
 * - Informasi kontak dan layanan
 * - Fitur pencarian AJAX untuk pengalaman yang lebih baik
 */

include 'includes/header.php';
include 'config/database.php';

// Membuat instance dari Database dan koneksi
$database = new Database();
$db = $database->connect();

// Ambil jenis mobil untuk dropdown
$jenis_mobil_query = "SELECT DISTINCT jenis_mobil FROM cars";
$jenis_mobil_stmt = $db->prepare($jenis_mobil_query);
$jenis_mobil_stmt->execute();
$result_jenis = $jenis_mobil_stmt->get_result();
$jenis_mobil_options = [];
while ($row = $result_jenis->fetch_assoc()) {
    $jenis_mobil_options[] = $row['jenis_mobil'];
}

// Handle search request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_mobil = isset($_POST['nama_mobil']) ? trim($_POST['nama_mobil']) : '';
    $transmisi = isset($_POST['transmisi']) ? trim($_POST['transmisi']) : '';
    $start_date = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
    $end_date = isset($_POST['end_date']) ? trim($_POST['end_date']) : '';
    $harga_min = isset($_POST['harga_min']) ? (int)$_POST['harga_min'] : 0;
    $harga_max = isset($_POST['harga_max']) ? (int)$_POST['harga_max'] : 0;
    $jenis_mobil = isset($_POST['jenis_mobil']) ? trim($_POST['jenis_mobil']) : '';

    // Build search query
    $query = "
        SELECT c.*, v.vendor_name, v.address,
               IFNULL(GROUP_CONCAT(
                   DISTINCT CONCAT(b.start_date, '|', b.end_date)
                   ORDER BY b.start_date
                   SEPARATOR ';;'
               ), '') as booked_dates,
               EXISTS (
                   SELECT 1 FROM bookings b2
                   WHERE b2.car_id = c.car_id
                   AND b2.status IN ('confirmed', 'ongoing')
                   AND b2.start_date <= CURDATE()
                   AND b2.end_date >= CURDATE()
               ) as is_currently_booked
        FROM cars c
        LEFT JOIN vendors v ON c.vendor_id = v.vendor_id
        LEFT JOIN bookings b ON c.car_id = b.car_id
            AND b.status IN ('confirmed', 'ongoing')
            AND b.start_date >= CURDATE()
        WHERE 1=1";

    $params = [];
    $types = '';

    if (!empty($nama_mobil)) {
        $query .= " AND (c.brand LIKE ? OR c.model LIKE ?)";
        $params[] = "%$nama_mobil%";
        $params[] = "%$nama_mobil%";
        $types .= 'ss';
    }

    if (!empty($transmisi)) {
        $query .= " AND c.transmisi = ?";
        $params[] = $transmisi;
        $types .= 's';
    }

    if (!empty($jenis_mobil)) {
        $query .= " AND c.jenis_mobil = ?";
        $params[] = $jenis_mobil;
        $types .= 's';
    }

    if ($harga_min > 0) {
        $query .= " AND c.harga_harian >= ?";
        $params[] = $harga_min;
        $types .= 'i';
    }

    if ($harga_max > 0) {
        $query .= " AND c.harga_harian <= ?";
        $params[] = $harga_max;
        $types .= 'i';
    }

    // Check availability for date range if provided
    if (!empty($start_date) && !empty($end_date)) {
        $query .= " AND c.car_id NOT IN (
            SELECT b.car_id FROM bookings b
            WHERE b.status IN ('confirmed', 'ongoing', 'pending')
            AND (
                (b.start_date <= ? AND b.end_date >= ?) OR
                (b.start_date <= ? AND b.end_date >= ?) OR
                (b.start_date >= ? AND b.end_date <= ?)
            )
        )";
        $params[] = $end_date;
        $params[] = $start_date;
        $params[] = $start_date;
        $params[] = $end_date;
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ssssss';
    }

    $query .= " GROUP BY c.car_id ORDER BY c.brand, c.model";

    $stmt = $db->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result_cars = $stmt->get_result();
    $cars = $result_cars->fetch_all(MYSQLI_ASSOC);

    // Process booked dates for each car
    foreach ($cars as &$car) {
        $car['booked_periods'] = [];

        if (!empty($car['booked_dates']) && $car['booked_dates'] !== '') {
            $booking_ranges = explode(';;', $car['booked_dates']);
            foreach ($booking_ranges as $range) {
                if (!empty($range)) {
                    list($start, $end) = explode('|', $range);
                    $car['booked_periods'][] = [
                        'start' => $start,
                        'end' => $end,
                        'label' => 'Periode Tidak Tersedia'
                    ];
                }
            }
        }

        $car['is_currently_booked'] = (bool)$car['is_currently_booked'];
        unset($car['booked_dates']);
    }

    // Return JSON response for AJAX
    if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
        header('Content-Type: application/json');
        echo json_encode($cars);
        exit();
    }
} else {
    // Initial load of cars with booking information (only show confirmed/ongoing for privacy)
    $query = "
        SELECT c.*, v.vendor_name, v.address,
               IFNULL(GROUP_CONCAT(
                   DISTINCT CONCAT(b.start_date, '|', b.end_date)
                   ORDER BY b.start_date
                   SEPARATOR ';;'
               ), '') as booked_dates,
               EXISTS (
                   SELECT 1 FROM bookings b2
                   WHERE b2.car_id = c.car_id
                   AND b2.status IN ('confirmed', 'ongoing')
                   AND b2.start_date <= CURDATE()
                   AND b2.end_date >= CURDATE()
               ) as is_currently_booked
        FROM cars c
        LEFT JOIN vendors v ON c.vendor_id = v.vendor_id
        LEFT JOIN bookings b ON c.car_id = b.car_id
            AND b.status IN ('confirmed', 'ongoing')
            AND b.start_date >= CURDATE()
        GROUP BY c.car_id
        ORDER BY RAND() LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result_cars = $stmt->get_result();
    $cars = $result_cars->fetch_all(MYSQLI_ASSOC);

    // Process booked dates for each car
    foreach ($cars as &$car) {
        $car['booked_periods'] = [];

        if (!empty($car['booked_dates']) && $car['booked_dates'] !== '') {
            $booking_ranges = explode(';;', $car['booked_dates']);
            foreach ($booking_ranges as $range) {
                if (!empty($range)) {
                    list($start, $end) = explode('|', $range);
                    $car['booked_periods'][] = [
                        'start' => $start,
                        'end' => $end,
                        'label' => 'Periode Tidak Tersedia'
                    ];
                }
            }
        }

        $car['is_currently_booked'] = (bool)$car['is_currently_booked'];
        unset($car['booked_dates']);
    }
}
?>

<div class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen relative overflow-hidden">
    <!-- Animated Background Elements -->
    <div class="absolute inset-0 opacity-10">
        <div class="absolute top-20 left-10 w-32 h-32 bg-yellow-400 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute top-40 right-20 w-24 h-24 bg-blue-400 rounded-full blur-2xl animate-pulse delay-1000"></div>
        <div class="absolute bottom-40 left-1/4 w-40 h-40 bg-purple-400 rounded-full blur-3xl animate-pulse delay-500"></div>
    </div>

    <!-- Hero Section -->
    <div class="container mx-auto px-4 py-20 text-center relative z-10">
        <div class="animate-fade-in-up">
            <h1 class="text-5xl md:text-7xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-300 to-yellow-500 mb-6 drop-shadow-lg">
                Sewa Mobil <span class="brand-text text-white">Profesional</span>, Hari Ini.
            </h1>
            <p class="text-xl md:text-2xl text-gray-200 max-w-4xl mx-auto mb-8 leading-relaxed">
                Jelajahi koleksi mobil premium kami dengan proses booking yang cepat, aman, dan sepenuhnya digital.
            </p>
            <a href="#search-form-section" class="mt-8 inline-block bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-gray-900 font-bold py-4 px-10 rounded-full transition-all duration-300 shadow-2xl hover:shadow-yellow-500/25 transform hover:scale-105 animate-bounce-gentle">
                Sewa Sekarang
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>

    <!-- Why Choose Us Section -->
    <div id="tentang-kami" class="container mx-auto px-4 py-20 relative z-10">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white mb-4">Mengapa Memilih Kami</h2>
            <div class="w-24 h-1 bg-gradient-to-r from-yellow-400 to-yellow-600 mx-auto rounded-full"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
            <div class="card card-body hover:scale-105 transition-all duration-500 hover:shadow-2xl hover:shadow-yellow-500/20 group">
                <div class="w-20 h-20 bg-gradient-to-br from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:animate-bounce">
                    <i class="fas fa-car-side text-3xl text-gray-900"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">Varian Mobil Lengkap</h3>
                <p class="text-gray-300 leading-relaxed">Dari mobil kota yang irit hingga SUV yang gagah, kami punya semua yang Anda butuhkan.</p>
            </div>
            <div class="card card-body hover:scale-105 transition-all duration-500 hover:shadow-2xl hover:shadow-blue-500/20 group">
                <div class="w-20 h-20 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:animate-bounce">
                    <i class="fas fa-shield-alt text-3xl text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">Aman & Terpercaya</h3>
                <p class="text-gray-300 leading-relaxed">Keamanan Anda adalah prioritas kami. Semua mobil kami terawat dengan baik dan berasuransi.</p>
            </div>
            <div class="card card-body hover:scale-105 transition-all duration-500 hover:shadow-2xl hover:shadow-green-500/20 group">
                <div class="w-20 h-20 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:animate-bounce">
                    <i class="fas fa-headset text-3xl text-gray-900"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-3">Layanan Pelanggan 24/7</h3>
                <p class="text-gray-300 leading-relaxed">Tim kami siap membantu Anda kapan saja, di mana saja. Hubungi kami jika Anda butuh bantuan.</p>
            </div>
        </div>
    </div>

    <!-- Proses Pemesanan Sederhana Section -->
    <div class="container mx-auto px-4 py-20 relative z-10">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white mb-4">Proses Pemesanan Sederhana</h2>
            <div class="w-24 h-1 bg-gradient-to-r from-yellow-400 to-yellow-600 mx-auto rounded-full"></div>
            <p class="text-lg text-gray-300 mt-4 max-w-2xl mx-auto">Ikuti langkah-langkah mudah ini untuk mendapatkan mobil impian Anda dalam hitungan menit</p>
        </div>
        <div class="relative">
            <!-- Timeline line -->
            <div class="hidden md:block absolute top-24 left-1/2 transform -translate-x-1/2 w-full max-w-4xl h-1 bg-gradient-to-r from-yellow-400 via-yellow-500 to-yellow-600 rounded-full shadow-lg"></div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Step 1 -->
                <div class="text-center relative group">
                    <div class="w-20 h-20 bg-gradient-to-br from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-xl group-hover:scale-110 transition-transform duration-300 animate-pulse relative z-20">
                        <i class="fas fa-search text-3xl text-gray-900"></i>
                    </div>
                    <div class="bg-gray-800/50 backdrop-blur-sm rounded-xl p-6 hover:bg-gray-800/70 transition-all duration-300 border border-gray-700/50">
                        <h3 class="text-xl font-bold text-white mb-3">1. Pilih Mobil</h3>
                        <p class="text-gray-300 leading-relaxed">Cari dan pilih mobil yang sesuai dengan kebutuhan Anda dari koleksi premium kami.</p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="text-center relative group">
                    <div class="w-20 h-20 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-xl group-hover:scale-110 transition-transform duration-300 animate-pulse delay-200 relative z-20">
                        <i class="fas fa-calendar-check text-3xl text-white"></i>
                    </div>
                    <div class="bg-gray-800/50 backdrop-blur-sm rounded-xl p-6 hover:bg-gray-800/70 transition-all duration-300 border border-gray-700/50">
                        <h3 class="text-xl font-bold text-white mb-3">2. Pesan Online</h3>
                        <p class="text-gray-300 leading-relaxed">Isi formulir pemesanan dengan tanggal dan detail yang diperlukan dengan mudah.</p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="text-center relative group">
                    <div class="w-20 h-20 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-xl group-hover:scale-110 transition-transform duration-300 animate-pulse delay-400 relative z-20">
                        <i class="fas fa-credit-card text-3xl text-gray-900"></i>
                    </div>
                    <div class="bg-gray-800/50 backdrop-blur-sm rounded-xl p-6 hover:bg-gray-800/70 transition-all duration-300 border border-gray-700/50">
                        <h3 class="text-xl font-bold text-white mb-3">3. Bayar & Konfirmasi</h3>
                        <p class="text-gray-300 leading-relaxed">Lakukan pembayaran dan tunggu konfirmasi instan dari tim profesional kami.</p>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="text-center relative group">
                    <div class="w-20 h-20 bg-gradient-to-br from-purple-400 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-xl group-hover:scale-110 transition-transform duration-300 animate-pulse delay-600 relative z-20">
                        <i class="fas fa-car text-3xl text-white"></i>
                    </div>
                    <div class="bg-gray-800/50 backdrop-blur-sm rounded-xl p-6 hover:bg-gray-800/70 transition-all duration-300 border border-gray-700/50">
                        <h3 class="text-xl font-bold text-white mb-3">4. Ambil Mobil</h3>
                        <p class="text-gray-300 leading-relaxed">Ambil mobil di lokasi yang telah disepakati dan nikmati perjalanan Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <div id="results" class="container mx-auto px-4 py-0 scroll-mt-24">
        <h2 class="text-3xl font-bold text-white mb-8 text-center">Pilihan Mobil Tersedia</h2>
        <!-- Search Form -->
        <div id="search-form-section" class="container mx-auto px-4 py-20">
            <div class="card card-body mb-8">
                <form id="search-form" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4" onsubmit="searchCars(event)">
                    <!-- Nama Mobil -->
                    <div>
                        <label for="nama_mobil" class="block text-sm font-medium text-gray-300 mb-2">Nama Mobil</label>
                        <input type="text" id="nama_mobil" name="nama_mobil" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" placeholder="Cari nama mobil">
                    </div>

                    <!-- Transmisi -->
                    <div>
                        <label for="transmisi" class="block text-sm font-medium text-gray-300 mb-2">Transmisi</label>
                        <select id="transmisi" name="transmisi" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
                            <option value="">Semua</option>
                            <option value="matic">Matic</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>

                    <!-- Harga Min -->
                    <div>
                        <label for="harga_min" class="block text-sm font-medium text-gray-300 mb-2">Harga Min</label>
                        <input type="number" id="harga_min" name="harga_min" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" placeholder="100000">
                    </div>

                    <!-- Harga Max -->
                    <div>
                        <label for="harga_max" class="block text-sm font-medium text-gray-300 mb-2">Harga Max</label>
                        <input type="number" id="harga_max" name="harga_max" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" placeholder="500000">
                    </div>

                    <!-- Jenis Mobil -->
                    <div>
                        <label for="jenis_mobil" class="block text-sm font-medium text-gray-300 mb-2">Jenis Mobil</label>
                        <select id="jenis_mobil" name="jenis_mobil" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
                            <option value="">Semua</option>
                            <?php foreach ($jenis_mobil_options as $jenis): ?>
                                <option value="<?php echo htmlspecialchars($jenis); ?>"><?php echo htmlspecialchars(ucfirst($jenis)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Tombol Cari -->
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg transition-all shadow-md hover:shadow-lg">
                            Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div id="car-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (count($cars) > 0): ?>
                <?php foreach ($cars as $car): ?>
                    <?php
                    $has_bookings = !empty($car['booked_periods']);
                    ?>
                    <div class="card flex flex-col <?php echo $car['is_currently_booked'] ? 'opacity-75' : ''; ?>">
                        <div class="relative">
                            <?php
                            // Normalize image path to avoid double-prefix issues and ensure correct site-rooted path
                            $raw = $car['image_url'];
                            $img_name = basename($raw);
                            $img_src = '/web-rental/uploads/cars/' . $img_name;
                            ?>
                            <img src="<?php echo htmlspecialchars($img_src); ?>"
                                alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>"
                                class="w-full h-48 object-cover <?php echo $car['is_currently_booked'] ? 'grayscale' : ''; ?>">
                            <?php if ($car['is_currently_booked']): ?>
                                <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center">
                                    <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm font-bold">
                                        Sedang Disewa
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-6 flex flex-col flex-grow">
                            <h2 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?> (<?php echo htmlspecialchars($car['year']); ?>)</h2>
                            <div class="flex items-center text-gray-300 mt-2">
                                <span class="bg-yellow-500 text-gray-900 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded"><?php echo htmlspecialchars($car['jenis_mobil']); ?></span>
                                <span class="border-l border-gray-600 pl-2 ml-2 flex items-center">
                                    <i class="fas fa-cogs mr-1"></i> <?php echo ucfirst(htmlspecialchars($car['transmisi'])); ?>
                                </span>
                                <span class="border-l border-gray-600 pl-2 ml-2 flex items-center">
                                    <i class="fas fa-chair mr-1"></i> <?php echo htmlspecialchars($car['jumlah_kursi']); ?> Kursi
                                </span>
                            </div>
                            <p class="text-gray-300 mt-4 flex-grow"><?php echo htmlspecialchars($car['description']); ?></p>

                            <?php if ($has_bookings): ?>
                                <div class="mt-4 p-3 bg-red-900/20 rounded-lg border border-red-500/30">
                                    <h4 class="text-sm font-semibold text-red-400 mb-2 flex items-center">
                                        <i class="fas fa-calendar-times mr-2"></i>
                                        Periode Tidak Tersedia:
                                    </h4>
                                    <div class="space-y-2">
                                        <?php foreach ($car['booked_periods'] as $period): ?>
                                            <div class="flex items-center text-xs text-red-300 bg-red-900/30 px-2 py-1 rounded">
                                                <i class="fas fa-ban mr-2 text-red-400"></i>
                                                <?php echo date('d/m/Y', strtotime($period['start'])); ?> - <?php echo date('d/m/Y', strtotime($period['end'])); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="mt-4 pt-4 border-t border-gray-600 space-y-1">
                                <?php if (!empty($car['harga_harian'])): ?>
                                    <p class="text-sm text-gray-300">Harian<span class="font-bold text-yellow-400 float-right">Rp <?php echo number_format($car['harga_harian'], 0, ',', '.'); ?></span></p>
                                <?php endif; ?>
                                <?php if (!empty($car['harga_mingguan'])): ?>
                                    <p class="text-sm text-gray-300">Mingguan<span class="font-bold text-yellow-400 float-right">Rp <?php echo number_format($car['harga_mingguan'], 0, ',', '.'); ?></span></p>
                                <?php endif; ?>
                                <?php if (!empty($car['harga_bulanan'])): ?>
                                    <p class="text-sm text-gray-300">Bulanan<span class="font-bold text-yellow-400 float-right">Rp <?php echo number_format($car['harga_bulanan'], 0, ',', '.'); ?></span></p>
                                <?php endif; ?>
                                <?php if (!empty($car['harga_tahunan'])): ?>
                                    <p class="text-sm text-gray-300">Tahunan<span class="font-bold text-yellow-400 float-right">Rp <?php echo number_format($car['harga_tahunan'], 0, ',', '.'); ?></span></p>
                                <?php endif; ?>
                            </div>

                            <div class="mt-6 text-center">
                                <?php if (!$car['is_currently_booked']): ?>
                                    <a href="user/booking.php?car_id=<?php echo $car['car_id']; ?>" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-3 px-4 rounded-lg transition-all inline-block shadow-md hover:shadow-lg">
                                        Sewa Sekarang
                                    </a>
                                <?php else: ?>
                                    <button disabled class="w-full bg-gray-600 text-gray-400 font-bold py-3 px-4 rounded-lg cursor-not-allowed">
                                        Sedang Disewa
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-16 col-span-3">
                    <p class="text-xl text-gray-300">Saat ini tidak ada mobil yang tersedia.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Loading indicator -->
        <div id="loading" class="text-center py-8 hidden">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-yellow-400"></div>
            <p class="text-gray-300 mt-2">Mencari mobil...</p>
        </div>
    </div>

    <!-- Testimoni Pelanggan Section -->
    <div class="container mx-auto px-4 py-20 relative z-10">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white mb-4">Testimoni Pelanggan</h2>
            <div class="w-24 h-1 bg-gradient-to-r from-yellow-400 to-yellow-600 mx-auto rounded-full"></div>
            <p class="text-lg text-gray-300 mt-4 max-w-2xl mx-auto">Apa kata pelanggan kami tentang pengalaman menggunakan layanan rental mobil kami</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Testimoni 1 -->
            <div class="card card-body hover:scale-105 transition-all duration-500 hover:shadow-2xl hover:shadow-yellow-500/20 group relative overflow-hidden">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-bl from-yellow-400/20 to-transparent rounded-bl-full"></div>
                <div class="flex items-center mb-6 relative z-10">
                    <div class="w-16 h-16 bg-gradient-to-br from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center mr-4 group-hover:animate-bounce shadow-lg">
                        <i class="fas fa-user text-2xl text-gray-900"></i>
                    </div>
                    <div>
                        <h4 class="text-white font-bold text-lg">Ahmad S.</h4>
                        <div class="flex text-yellow-400 mt-1">
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-300 italic leading-relaxed relative z-10">"Pelayanan sangat memuaskan! Mobil dalam kondisi prima dan proses booking sangat mudah. Pasti akan sewa lagi di sini."</p>
                <div class="absolute bottom-0 left-0 w-12 h-12 bg-yellow-400/10 rounded-tr-full"></div>
            </div>

            <!-- Testimoni 2 -->
            <div class="card card-body hover:scale-105 transition-all duration-500 hover:shadow-2xl hover:shadow-blue-500/20 group relative overflow-hidden">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-bl from-blue-400/20 to-transparent rounded-bl-full"></div>
                <div class="flex items-center mb-6 relative z-10">
                    <div class="w-16 h-16 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center mr-4 group-hover:animate-bounce shadow-lg">
                        <i class="fas fa-user text-2xl text-white"></i>
                    </div>
                    <div>
                        <h4 class="text-white font-bold text-lg">Sari D.</h4>
                        <div class="flex text-blue-400 mt-1">
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-300 italic leading-relaxed relative z-10">"Tim support sangat responsif dan membantu. Mobil yang disewa sesuai dengan deskripsi. Recommended!"</p>
                <div class="absolute bottom-0 left-0 w-12 h-12 bg-blue-400/10 rounded-tr-full"></div>
            </div>

            <!-- Testimoni 3 -->
            <div class="card card-body hover:scale-105 transition-all duration-500 hover:shadow-2xl hover:shadow-green-500/20 group relative overflow-hidden">
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-bl from-green-400/20 to-transparent rounded-bl-full"></div>
                <div class="flex items-center mb-6 relative z-10">
                    <div class="w-16 h-16 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mr-4 group-hover:animate-bounce shadow-lg">
                        <i class="fas fa-user text-2xl text-gray-900"></i>
                    </div>
                    <div>
                        <h4 class="text-white font-bold text-lg">Budi R.</h4>
                        <div class="flex text-green-400 mt-1">
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                            <i class="fas fa-star text-sm"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-300 italic leading-relaxed relative z-10">"Harga terjangkau dengan kualitas mobil yang excellent. Proses pengembalian juga sangat smooth."</p>
                <div class="absolute bottom-0 left-0 w-12 h-12 bg-green-400/10 rounded-tr-full"></div>
            </div>
        </div>
    </div>

    <!-- Contact Person Section -->
    <div id="contact-person" class="container mx-auto px-4 py-20 relative z-10">
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-white mb-4">Hubungi Kami</h2>
            <div class="w-24 h-1 bg-gradient-to-r from-yellow-400 to-yellow-600 mx-auto rounded-full"></div>
        </div>
        <div class="max-w-4xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="card card-body text-center hover:scale-105 transition-all duration-300">
                    <div class="w-20 h-20 bg-gradient-to-br from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <i class="fas fa-envelope text-3xl text-gray-900"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-3">Email Kami</h3>
                    <p class="text-gray-300 mb-4">Kirim pertanyaan Anda melalui email dan tim kami akan merespons secepat mungkin.</p>
                    <a href="mailto:info@rent-aldriano.com" class="inline-block bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-gray-900 font-bold py-3 px-6 rounded-full transition-all duration-300 shadow-lg hover:shadow-yellow-500/25 transform hover:scale-105">
                        info@rent-aldriano.com
                    </a>
                </div>
                <div class="card card-body text-center hover:scale-105 transition-all duration-300">
                    <div class="w-20 h-20 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <i class="fab fa-whatsapp text-3xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-3">WhatsApp</h3>
                    <p class="text-gray-300 mb-4">Hubungi kami langsung melalui WhatsApp untuk bantuan cepat dan real-time.</p>
                    <a href="https://wa.me/6285876963536" target="_blank" class="inline-block bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-3 px-6 rounded-full transition-all duration-300 shadow-lg hover:shadow-green-500/25 transform hover:scale-105">
                        +62 858 7696 3536
                    </a>
                </div>
            </div>
            <div class="text-center mt-12">
                <p class="text-gray-300 text-lg">Kami siap membantu Anda 24/7. Jangan ragu untuk menghubungi kami kapan saja!</p>
            </div>
        </div>
    </div>
</div>

<input type="hidden" id="base-path" value="<?php echo str_replace('\\', '/', dirname(dirname($_SERVER['PHP_SELF']))); ?>">
<script>
    function searchCars(event) {
        if (event) event.preventDefault();

        // Tampilkan loading
        const carList = document.getElementById('car-list');
        carList.innerHTML = `
        <div class="col-span-full text-center py-16">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-yellow-400"></div>
            <p class="mt-4 text-gray-300">Mencari mobil...</p>
        </div>`;

        // Ambil data form
        const form = document.getElementById('search-form');
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);

        // Kirim request AJAX
        fetch(`public/search_cars.php?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    carList.innerHTML = `
                    <div class="col-span-full text-center py-16">
                        <p class="text-red-400">${data.error}</p>
                    </div>`;
                    return;
                }

                if (data.length === 0) {
                    carList.innerHTML = `
                    <div class="col-span-full text-center py-16">
                        <p class="text-xl text-gray-300">Tidak ada mobil yang sesuai dengan kriteria pencarian.</p>
                    </div>`;
                    return;
                }

                // Tampilkan hasil
                renderCars(data);
            })
            .catch(error => {
                console.error('Error:', error);
                carList.innerHTML = `
                <div class="col-span-full text-center py-16">
                    <p class="text-red-400">Terjadi kesalahan saat mencari mobil. Silakan coba lagi.</p>
                </div>`;
            });
    }

    function renderCars(cars) {
        const carList = document.getElementById('car-list');

        if (cars.length === 0) {
            carList.innerHTML = `
            <div class="col-span-full text-center py-16">
                <p class="text-xl text-gray-300">Tidak ada mobil yang tersedia.</p>
            </div>`;
            return;
        }

        let html = '';

        cars.forEach(car => {
            // Use is_currently_booked to match PHP logic
            const isBooked = car.is_currently_booked;

            html += `
            <div class="card flex flex-col ${isBooked ? 'opacity-75' : ''}">
                <div class="relative">
                    <img src="/web-rental/uploads/cars/${car.image_url.replace(/^\/*uploads\/cars\//,'').split('/').pop()}"
                        alt="${car.brand} ${car.model}"
                        class="w-full h-48 object-cover ${isBooked ? 'grayscale' : ''}"
                        onerror="this.onerror=null; this.src='../assets/img/placeholder-car.jpg';">
                    ${isBooked ? `
                        <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center">
                            <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm font-bold">
                                Sedang Disewa
                            </span>
                        </div>
                    ` : ''}
                </div>
                <div class="p-6 flex flex-col flex-grow">
                    <h2 class="text-2xl font-bold text-white">${car.brand} ${car.model} (${car.year})</h2>
                    <div class="flex items-center text-gray-300 mt-2">
                        <span class="bg-yellow-500 text-gray-900 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded">${car.jenis_mobil}</span>
                        <span class="border-l border-gray-600 pl-2 ml-2 flex items-center">
                            <i class="fas fa-cogs mr-1"></i> ${car.transmisi.charAt(0).toUpperCase() + car.transmisi.slice(1)}
                        </span>
                        <span class="border-l border-gray-600 pl-2 ml-2 flex items-center">
                            <i class="fas fa-chair mr-1"></i> ${car.jumlah_kursi} Kursi
                        </span>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-600 space-y-1">
                        ${car.harga_harian ? `<p class="text-sm text-gray-300">Harian<span class="font-bold text-yellow-400 float-right">Rp ${parseInt(car.harga_harian).toLocaleString('id-ID')}</span></p>` : ''}
                        ${car.harga_mingguan ? `<p class="text-sm text-gray-300">Mingguan<span class="font-bold text-yellow-400 float-right">Rp ${parseInt(car.harga_mingguan).toLocaleString('id-ID')}</span></p>` : ''}
                        ${car.harga_bulanan ? `<p class="text-sm text-gray-300">Bulanan<span class="font-bold text-yellow-400 float-right">Rp ${parseInt(car.harga_bulanan).toLocaleString('id-ID')}</span></p>` : ''}
                        ${car.harga_tahunan ? `<p class="text-sm text-gray-300">Tahunan<span class="font-bold text-yellow-400 float-right">Rp ${parseInt(car.harga_tahunan).toLocaleString('id-ID')}</span></p>` : ''}
                    </div>

                    <div class="mt-6 text-center">
                        ${!isBooked ? `
                            <a href="user/booking.php?car_id=${car.car_id}" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-3 px-4 rounded-lg transition-all inline-block shadow-md hover:shadow-lg">
                                Sewa Sekarang
                            </a>
                        ` : `
                            <button disabled class="w-full bg-gray-600 text-gray-400 font-bold py-3 px-4 rounded-lg cursor-not-allowed">
                                Sedang Disewa
                            </button>
                        `}
                    </div>
                </div>
            </div>`;
        });

        carList.innerHTML = html;
    }

    // Inisialisasi event listeners saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        // Event listener untuk form
        const form = document.getElementById('search-form');
        if (form) {
            // Tambahkan event listener untuk setiap perubahan pada form
            form.querySelectorAll('input, select').forEach(element => {
                element.addEventListener('change', searchCars);
            });

            // Jalankan pencarian pertama kali
            searchCars();
        }
    });
</script>

<?php include 'includes/footer.php'; ?>