<?php

/**
 * Halaman Detail Booking Admin
 *
 * Menampilkan informasi lengkap booking termasuk data pengguna, mobil,
 * vendor, driver, informasi sewa, dan dokumen pembayaran/KTP.
 * Digunakan admin untuk melihat detail booking sebelum approve/reject.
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
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user || $user['role_id'] != 4) {
    header('Location: dashboard.php');
    exit();
}

// Cek jika booking_id atau id disediakan (untuk backward compatibility)
$booking_id = $_GET['booking_id'] ?? $_GET['id'] ?? '';

if (empty($booking_id)) {
    echo "<div class='container mx-auto text-center py-12'><p class='text-red-500'>Booking tidak ditemukan.</p></div>";
    include '../includes/footer.php';
    exit();
}

// Ambil detail booking lengkap
$booking_query = "
    SELECT
        b.*,
        u.username,
        u.email as user_email,
        u.created_at as user_registration_date,
        c.brand,
        c.model,
        c.year,
        c.license_plate,
        c.jenis_mobil,
        c.transmisi,
        c.harga_harian,
        c.harga_mingguan,
        c.harga_bulanan,
        c.harga_tahunan,
        c.jumlah_kursi,
        c.description,
        c.image_url,
        v.vendor_name,
        v.contact_phone as vendor_phone,
        v.address as vendor_address,
        d.driver_name,
        d.driver_phone,
        r.role_name as user_role
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN roles r ON u.role_id = r.role_id
    JOIN cars c ON b.car_id = c.car_id
    JOIN vendors v ON c.vendor_id = v.vendor_id
    LEFT JOIN drivers d ON b.driver_id = d.driver_id
    WHERE b.booking_id = ?
";

$booking_stmt = $db->prepare($booking_query);
$booking_stmt->bind_param('i', $booking_id);
$booking_stmt->execute();
$booking = $booking_stmt->get_result()->fetch_assoc();

if (!$booking) {
    echo "<div class='container mx-auto text-center py-12'><p class='text-red-500'>Booking tidak ditemukan.</p></div>";
    include '../includes/footer.php';
    exit();
}
?>

<div class="min-h-screen bg-gradient-to-br from-gray-900 via-gray-800 to-black">
    <div class="container mx-auto px-4 py-8">
        <!-- Header Section -->
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-8 space-y-4 lg:space-y-0">
            <div class="flex items-center space-x-4">
                <div class="bg-gradient-to-r from-yellow-400 to-orange-500 p-3 rounded-full shadow-lg">
                    <i class="fas fa-calendar-check text-gray-900 text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-4xl font-bold bg-gradient-to-r from-yellow-400 to-orange-500 bg-clip-text text-transparent">
                        Detail Booking
                    </h1>
                    <p class="text-gray-400 text-lg">#<?php echo htmlspecialchars($booking['booking_id']); ?></p>
                </div>
            </div>
            <a href="admin_bookings.php" class="group bg-gradient-to-r from-gray-700 to-gray-600 hover:from-gray-600 hover:to-gray-500 text-white font-bold py-3 px-6 rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105">
                <i class="fas fa-arrow-left mr-2 group-hover:-translate-x-1 transition-transform duration-300"></i>Kembali
            </a>
        </div>

        <!-- Status Badge -->
        <div class="mb-8 flex justify-center">
            <div class="inline-flex items-center space-x-2 px-6 py-3 rounded-full shadow-lg
                <?php
                switch ($booking['status']) {
                    case 'menunggu_pembayaran':
                        echo 'bg-gradient-to-r from-yellow-500/20 to-yellow-600/20 border border-yellow-500/50';
                        break;
                    case 'menunggu_konfirmasi_pembayaran':
                        echo 'bg-gradient-to-r from-orange-500/20 to-orange-600/20 border border-orange-500/50';
                        break;
                    case 'dikonfirmasi':
                        echo 'bg-gradient-to-r from-blue-500/20 to-blue-600/20 border border-blue-500/50';
                        break;
                    case 'selesai':
                        echo 'bg-gradient-to-r from-green-500/20 to-green-600/20 border border-green-500/50';
                        break;
                    case 'dibatalkan':
                        echo 'bg-gradient-to-r from-red-500/20 to-red-600/20 border border-red-500/50';
                        break;
                    default:
                        echo 'bg-gradient-to-r from-gray-500/20 to-gray-600/20 border border-gray-500/50';
                }
                ?>">
                <i class="fas fa-circle text-xs
                    <?php
                    switch ($booking['status']) {
                        case 'menunggu_pembayaran':
                            echo 'text-yellow-400';
                            break;
                        case 'menunggu_konfirmasi_pembayaran':
                            echo 'text-orange-400';
                            break;
                        case 'dikonfirmasi':
                            echo 'text-blue-400';
                            break;
                        case 'selesai':
                            echo 'text-green-400';
                            break;
                        case 'dibatalkan':
                            echo 'text-red-400';
                            break;
                        default:
                            echo 'text-gray-400';
                    }
                    ?>"></i>
                <span class="text-white font-semibold">
                    <?php
                    switch ($booking['status']) {
                        case 'menunggu_konfirmasi_pembayaran':
                            echo 'Menunggu Konfirmasi';
                            break;
                        case 'menunggu_pembayaran':
                            echo 'Menunggu Pembayaran';
                            break;
                        default:
                            echo ucfirst(htmlspecialchars($booking['status']));
                    }
                    ?>
                </span>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            <!-- Left Column - Main Info -->
            <div class="xl:col-span-2 space-y-8">
                <!-- Car Information Card -->
                <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-8 rounded-2xl border border-yellow-400/30 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 transform hover:scale-[1.02]">
                    <div class="flex items-center space-x-3 mb-6">
                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 p-2 rounded-lg">
                            <i class="fas fa-car text-white text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-white">Informasi Mobil</h2>
                    </div>

                    <?php if ($booking['image_url']): ?>
                        <div class="mb-6 flex justify-center">
                            <div class="relative group">
                                <img src="../uploads/cars/<?php echo htmlspecialchars(basename($booking['image_url'])); ?>" alt="Car Image" class="w-full max-w-md h-48 object-cover rounded-xl shadow-lg group-hover:shadow-xl transition-shadow duration-300">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Brand & Model:</span>
                                <span class="text-white font-semibold"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Tahun:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['year']); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Plat Nomor:</span>
                                <span class="text-white font-mono"><?php echo htmlspecialchars($booking['license_plate']); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Jenis Mobil:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['jenis_mobil']); ?></span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Transmisi:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['transmisi']); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Jumlah Kursi:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['jumlah_kursi']); ?> kursi</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Harga Harian:</span>
                                <span class="text-green-400 font-bold">Rp <?php echo number_format($booking['harga_harian'], 0, ',', '.'); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Harga Mingguan:</span>
                                <span class="text-green-400 font-bold">Rp <?php echo number_format($booking['harga_mingguan'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <span class="text-gray-300 font-medium">Deskripsi:</span>
                        <p class="text-white mt-2 bg-gray-700/50 p-3 rounded-lg"><?php echo htmlspecialchars($booking['description'] ?: '-'); ?></p>
                    </div>
                </div>

                <!-- Rental Information Card -->
                <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-8 rounded-2xl border border-yellow-400/30 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 transform hover:scale-[1.02]">
                    <div class="flex items-center space-x-3 mb-6">
                        <div class="bg-gradient-to-r from-green-500 to-teal-600 p-2 rounded-lg">
                            <i class="fas fa-calendar-alt text-white text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-white">Informasi Sewa</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Tanggal Mulai:</span>
                                <span class="text-white font-semibold"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Tanggal Selesai:</span>
                                <span class="text-white font-semibold"><?php echo date('d M Y', strtotime($booking['end_date'])); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Durasi:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['duration_days']); ?> hari</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Waktu Pickup:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['pickup_time'] ?: '-'); ?></span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Lokasi Pickup:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['pickup_location_manual'] ?: '-'); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Lokasi Dropoff:</span>
                                <span class="text-white"><?php echo htmlspecialchars($booking['dropoff_location_manual'] ?: '-'); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Total Harga:</span>
                                <span class="text-green-400 font-bold text-lg">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-300 font-medium">Komisi Driver:</span>
                                <span class="text-purple-400 font-semibold">Rp <?php echo number_format($booking['driver_commission'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <span class="text-gray-300 font-medium">Catatan:</span>
                        <p class="text-white mt-2 bg-gray-700/50 p-3 rounded-lg"><?php echo htmlspecialchars($booking['notes'] ?: '-'); ?></p>
                    </div>
                </div>

                <!-- Documents Card -->
                <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-8 rounded-2xl border border-yellow-400/30 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 transform hover:scale-[1.02]">
                    <div class="flex items-center space-x-3 mb-6">
                        <div class="bg-gradient-to-r from-purple-500 to-pink-600 p-2 rounded-lg">
                            <i class="fas fa-file-alt text-white text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-white">Bukti Pembayaran & Dokumen</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-gray-700/50 p-4 rounded-xl">
                            <div class="flex items-center space-x-2 mb-3">
                                <i class="fas fa-credit-card text-blue-400"></i>
                                <span class="text-gray-300 font-medium">Bukti Pembayaran</span>
                            </div>
                            <?php if ($booking['payment_proof']): ?>
                                <a href="../uploads/payment_proofs/<?php echo htmlspecialchars(basename($booking['payment_proof'])); ?>" target="_blank" class="inline-flex items-center bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white px-4 py-2 rounded-lg transition-all duration-300 transform hover:scale-105">
                                    <i class="fas fa-eye mr-2"></i>Lihat Bukti
                                </a>
                            <?php else: ?>
                                <p class="text-gray-500">Belum ada bukti pembayaran</p>
                            <?php endif; ?>
                        </div>

                        <div class="bg-gray-700/50 p-4 rounded-xl">
                            <div class="flex items-center space-x-2 mb-3">
                                <i class="fas fa-id-card text-green-400"></i>
                                <span class="text-gray-300 font-medium">Foto KTP</span>
                            </div>
                            <?php if ($booking['ktp_photo']): ?>
                                <a href="../uploads/ktp_photos/<?php echo htmlspecialchars(basename($booking['ktp_photo'])); ?>" target="_blank" class="inline-flex items-center bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-4 py-2 rounded-lg transition-all duration-300 transform hover:scale-105">
                                    <i class="fas fa-eye mr-2"></i>Lihat KTP
                                </a>
                            <?php else: ?>
                                <p class="text-gray-500">Belum ada foto KTP</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($booking['rejection_reason']): ?>
                        <div class="mt-6 bg-red-500/20 border border-red-500/50 p-4 rounded-xl">
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-exclamation-triangle text-red-400"></i>
                                <span class="text-red-300 font-medium">Alasan Penolakan</span>
                            </div>
                            <p class="text-red-200"><?php echo htmlspecialchars($booking['rejection_reason']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column - Sidebar -->
            <div class="space-y-8">
                <!-- Booking Information Card -->
                <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-6 rounded-2xl border border-yellow-400/30 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 transform hover:scale-[1.02]">
                    <div class="flex items-center space-x-3 mb-6">
                        <div class="bg-gradient-to-r from-yellow-500 to-orange-600 p-2 rounded-lg">
                            <i class="fas fa-info-circle text-white text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-white">Informasi Booking</h2>
                    </div>

                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">ID Booking:</span>
                            <span class="text-white font-mono">#<?php echo htmlspecialchars($booking['booking_id']); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Tanggal Booking:</span>
                            <span class="text-white"><?php echo date('d M Y H:i', strtotime($booking['created_at'])); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Payment Status:</span>
                            <span class="text-white"><?php echo ucfirst(htmlspecialchars($booking['payment_status'])); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Payment Deadline:</span>
                            <span class="text-white"><?php echo $booking['payment_deadline'] ? date('d M Y H:i', strtotime($booking['payment_deadline'])) : '-'; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Batas Waktu Pengembalian:</span>
                            <span class="text-white"><?php echo $booking['return_deadline'] ? date('d M Y H:i', strtotime($booking['return_deadline'])) : '-'; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">jumlah Denda</span>
                            <span class="text-red-400 font-semibold">Rp <?php echo number_format($booking['fine_amount'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- User Information Card -->
                <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-6 rounded-2xl border border-yellow-400/30 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 transform hover:scale-[1.02]">
                    <div class="flex items-center space-x-3 mb-6">
                        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 p-2 rounded-lg">
                            <i class="fas fa-user text-white text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-white">Informasi Pengguna</h2>
                    </div>

                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">User ID:</span>
                            <span class="text-white"><?php echo htmlspecialchars($booking['user_id']); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Username:</span>
                            <span class="text-white"><?php echo htmlspecialchars($booking['username'] ?: '-'); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Email:</span>
                            <span class="text-white"><?php echo htmlspecialchars($booking['user_email']); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Role:</span>
                            <span class="text-white"><?php echo htmlspecialchars($booking['user_role']); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-300 font-medium">Tanggal Registrasi:</span>
                            <span class="text-white"><?php echo date('d M Y H:i', strtotime($booking['user_registration_date'])); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Vendor & Driver Information Card -->
                <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-6 rounded-2xl border border-yellow-400/30 shadow-2xl hover:shadow-yellow-400/10 transition-all duration-300 transform hover:scale-[1.02]">
                    <div class="flex items-center space-x-3 mb-6">
                        <div class="bg-gradient-to-r from-cyan-500 to-blue-600 p-2 rounded-lg">
                            <i class="fas fa-building text-white text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-white">Vendor & Driver</h2>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-store text-blue-400"></i>
                                <span class="text-gray-300 font-medium">Vendor</span>
                            </div>
                            <div class="bg-gray-700/50 p-3 rounded-lg">
                                <div class="text-white font-semibold"><?php echo htmlspecialchars($booking['vendor_name']); ?></div>
                                <div class="text-gray-300 text-sm">
                                    <i class="fas fa-phone mr-1"></i><?php echo htmlspecialchars($booking['vendor_phone']); ?><br>
                                    <i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($booking['vendor_address']); ?>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-user-tie text-green-400"></i>
                                <span class="text-gray-300 font-medium">Driver</span>
                            </div>
                            <?php if ($booking['driver_name']): ?>
                                <div class="bg-gray-700/50 p-3 rounded-lg">
                                    <div class="text-white font-semibold"><?php echo htmlspecialchars($booking['driver_name']); ?></div>
                                    <div class="text-gray-300 text-sm">
                                        <i class="fas fa-phone mr-1"></i><?php echo htmlspecialchars($booking['driver_phone']); ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="bg-gray-700/50 p-3 rounded-lg text-center">
                                    <span class="text-gray-500">Tanpa Driver</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>