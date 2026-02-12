<?php
/**
 * Halaman Manajemen Pemesanan Admin
 *
 * Halaman utama admin untuk mengelola semua booking/pemesanan.
 * Menampilkan tabel booking dengan status pembayaran, approval/reject payment,
 * dan fitur view/delete booking. Termasuk update otomatis status booking
 * yang sudah melewati tanggal akhir.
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

// Ambil data pemesanan
$bookings_query = "
    SELECT b.booking_id, u.username, u.email as user_email, c.brand, c.model, b.start_date, b.end_date, b.total_price, b.status, b.payment_proof, b.ktp_photo, b.payment_status, b.payment_deadline
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN cars c ON b.car_id = c.car_id
    ORDER BY b.created_at DESC
";
$bookings_stmt = $db->query($bookings_query);
$bookings = $bookings_stmt->fetch_all(MYSQLI_ASSOC);

// Proses otomatis untuk update status
$current_time = time();
foreach ($bookings as &$booking) {
    // Jika status dikonfirmasi dan end_date sudah lewat, ubah ke selesai
    if ($booking['status'] == 'dikonfirmasi' && strtotime($booking['end_date']) < $current_time) {
        $update_query = "UPDATE bookings SET status = 'selesai' WHERE booking_id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bind_param('i', $booking['booking_id']);
        $update_stmt->execute();
        $booking['status'] = 'selesai';
    }
}
unset($booking); // Break reference
?>
<div class="container mx-auto px-4 py-12">
    <!-- Header Section -->
    <div class="text-center mb-12">
        <div class="relative inline-block mb-6">
            <div class="w-20 h-20 bg-gradient-to-br from-purple-400 to-purple-600 rounded-full flex items-center justify-center mx-auto shadow-2xl">
                <i class="fas fa-calendar-check text-3xl text-gray-900"></i>
            </div>
            <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-green-500 rounded-full border-4 border-gray-900 flex items-center justify-center">
                <i class="fas fa-check text-xs text-white"></i>
            </div>
        </div>
        <h1 class="text-5xl font-bold brand-text mb-2">Manajemen Pemesanan</h1>
        <p class="text-gray-400 text-xl">Kelola semua booking dan pembayaran</p>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="mb-8 p-6 bg-green-500/10 border border-green-500/30 rounded-xl backdrop-blur-sm">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-400 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-green-400 font-semibold mb-2">Berhasil!</h3>
                    <p class="text-green-300"><?php echo htmlspecialchars($_SESSION['success_message']); ?></p>
                </div>
            </div>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="mb-8 p-6 bg-red-500/10 border border-red-500/30 rounded-xl backdrop-blur-sm">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-red-400 font-semibold mb-2">Terjadi Kesalahan</h3>
                    <p class="text-red-300"><?php echo htmlspecialchars($_SESSION['error_message']); ?></p>
                </div>
            </div>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
        <?php
        $total_bookings = count($bookings);
        $confirmed_bookings = count(array_filter($bookings, function($b) { return $b['status'] == 'dikonfirmasi'; }));
        $pending_payments = count(array_filter($bookings, function($b) { return in_array($b['status'], ['menunggu_pembayaran', 'menunggu_konfirmasi_pembayaran']); }));
        $completed_bookings = count(array_filter($bookings, function($b) { return $b['status'] == 'selesai'; }));
        ?>
        <div class="bg-gradient-to-br from-blue-500/10 to-blue-600/10 border border-blue-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-400 text-sm font-medium">Total Booking</p>
                    <p class="text-2xl font-bold text-white"><?php echo $total_bookings; ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-calendar text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-green-500/10 to-green-600/10 border border-green-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-400 text-sm font-medium">Dikonfirmasi</p>
                    <p class="text-2xl font-bold text-white"><?php echo $confirmed_bookings; ?></p>
                </div>
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-yellow-500/10 to-orange-500/10 border border-yellow-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-yellow-400 text-sm font-medium">Menunggu</p>
                    <p class="text-2xl font-bold text-white"><?php echo $pending_payments; ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-purple-500/10 to-purple-600/10 border border-purple-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-400 text-sm font-medium">Selesai</p>
                    <p class="text-2xl font-bold text-white"><?php echo $completed_bookings; ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-double text-purple-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm rounded-2xl border border-gray-700/50 shadow-2xl overflow-hidden">
        <div class="p-8 border-b border-gray-700/50">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-list text-yellow-400 mr-3"></i>
                        Daftar Pemesanan
                    </h2>
                    <p class="text-gray-400 mt-1">Kelola semua booking sistem</p>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <input type="text" id="searchInput" placeholder="Cari booking..." 
                               class="pl-10 pr-4 py-2 bg-gray-700/50 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-800/50">
                    <tr>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">ID</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Pengguna</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Mobil</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Periode</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Harga</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Status</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Pesanan</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    <?php foreach ($bookings as $booking): ?>
                        <tr class="hover:bg-gray-800/30 transition-colors duration-200">
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-hashtag text-yellow-400 text-xs"></i>
                                    </div>
                                    <span class="text-white font-medium"><?php echo htmlspecialchars($booking['booking_id']); ?></span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div>
                                    <div class="text-white font-medium"><?php echo htmlspecialchars($booking['username'] ?: $booking['user_email']); ?></div>
                                    <div class="text-gray-400 text-sm"><?php echo htmlspecialchars($booking['user_email']); ?></div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-car text-blue-400"></i>
                                    </div>
                                    <div>
                                        <div class="text-white font-medium"><?php echo htmlspecialchars($booking['brand']); ?></div>
                                        <div class="text-gray-400 text-sm"><?php echo htmlspecialchars($booking['model']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="text-white">
                                    <div class="font-medium"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></div>
                                    <div class="text-gray-400 text-sm">s/d <?php echo date('d M Y', strtotime($booking['end_date'])); ?></div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="text-green-400 font-bold">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></span>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 text-xs font-bold rounded-full
                                    <?php
                                    switch ($booking['status']) {
                                        case 'dikonfirmasi':
                                            echo 'bg-green-500/20 text-green-300 border border-green-500/30';
                                            break;
                                        case 'selesai':
                                            echo 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
                                            break;
                                        case 'dibatalkan':
                                            echo 'bg-red-500/20 text-red-300 border border-red-500/30';
                                            break;
                                        case 'menunggu_konfirmasi_pembayaran':
                                            echo 'bg-orange-500/20 text-orange-300 border border-orange-500/30';
                                            break;
                                        case 'menunggu_pembayaran':
                                            echo 'bg-yellow-500/20 text-yellow-300 border border-yellow-500/30';
                                            break;
                                        default:
                                            echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                            break;
                                    }
                                    ?>">
                                    <?php
                                    switch ($booking['status']) {
                                        case 'menunggu_konfirmasi_pembayaran':
                                            echo 'Menunggu Konfirmasi';
                                            break;
                                        case 'menunggu_pembayaran':
                                            echo 'Menunggu Pembayaran';
                                            break;
                                        case 'dikonfirmasi':
                                            echo 'Dikonfirmasi';
                                            break;
                                        case 'selesai':
                                            echo 'Selesai';
                                            break;
                                        case 'dibatalkan':
                                            echo 'Dibatalkan';
                                            break;
                                        default:
                                            echo ucfirst(htmlspecialchars($booking['status']));
                                            break;
                                    }
                                    ?>
                                </span>
                                <div class="mt-2 space-y-1">
                                    <?php if ($booking['payment_proof']):
                                        $proof_path = '../uploads/payment_proofs/' . basename($booking['payment_proof']);
                                    ?>
                                        <a href="<?php echo htmlspecialchars($proof_path); ?>" target="_blank" 
                                           class="inline-flex items-center text-xs text-yellow-400 hover:text-yellow-300 transition-colors">
                                            <i class="fas fa-receipt mr-1"></i>Bukti Bayar
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($booking['ktp_photo']):
                                        $ktp_path = '../uploads/ktp_photos/' . basename($booking['ktp_photo']);
                                    ?>
                                        <a href="<?php echo htmlspecialchars($ktp_path); ?>" target="_blank" 
                                           class="inline-flex items-center text-xs text-blue-400 hover:text-blue-300 transition-colors">
                                            <i class="fas fa-id-card mr-1"></i>KTP
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <?php
                                $pstatus = isset($booking['payment_status']) ? $booking['payment_status'] : null;
                                if ($pstatus === 'paid') {
                                    if ($booking['status'] == 'dikonfirmasi') {
                                        echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30"><i class="fas fa-play mr-1"></i>Sedang Berjalan</span>';
                                    } elseif ($booking['status'] == 'selesai') {
                                        echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-green-500/20 text-green-300 border border-green-500/30"><i class="fas fa-check mr-1"></i>Selesai</span>';
                                    } elseif ($booking['status'] == 'dibatalkan') {
                                        echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30"><i class="fas fa-times mr-1"></i>Ditolak</span>';
                                    } else {
                                        echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-green-500/20 text-green-300 border border-green-500/30"><i class="fas fa-check mr-1"></i>Sudah Dibayar</span>';
                                    }
                                } else {
                                    if ($booking['status'] == 'menunggu_konfirmasi_pembayaran') {
                                ?>
                                        <div class="space-y-2">
                                            <form method="POST" action="approve_payment.php" style="display: inline;">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                <button type="submit" class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-green-500/20 text-green-300 border border-green-500/30 hover:bg-green-500/30 transition-colors" onclick="return confirm('Approve pembayaran ini?')">
                                                    <i class="fas fa-check mr-1"></i>Approve
                                                </button>
                                            </form>
                                            <button type="button" class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30 hover:bg-red-500/30 transition-colors" onclick="openRejectModal(<?php echo $booking['booking_id']; ?>)">
                                                <i class="fas fa-times mr-1"></i>Reject
                                            </button>
                                        </div>
                                <?php
                                    } elseif ($booking['status'] == 'menunggu_pembayaran') {
                                        if ($booking['payment_deadline'] && strtotime($booking['payment_deadline']) < $current_time) {
                                            echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30"><i class="fas fa-exclamation-triangle mr-1"></i>Gagal Bayar</span>';
                                        } else {
                                            echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-orange-500/20 text-orange-300 border border-orange-500/30"><i class="fas fa-clock mr-1"></i>Menunggu</span>';
                                        }
                                    } elseif ($booking['status'] == 'dibatalkan') {
                                        echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30"><i class="fas fa-times mr-1"></i>Ditolak</span>';
                                    } else {
                                        echo '<span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-yellow-500/20 text-yellow-300 border border-yellow-500/30"><i class="fas fa-exclamation-circle mr-1"></i>Belum Dibayar</span>';
                                    }
                                }
                                ?>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center space-x-2">
                                    <a href="view_booking.php?id=<?php echo $booking['booking_id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30 hover:bg-blue-500/30 transition-colors">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </a>
                                    <a href="delete_booking.php?id=<?php echo $booking['booking_id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30 hover:bg-red-500/30 transition-colors" 
                                       onclick="return confirm('Hapus booking ini?')">
                                        <i class="fas fa-trash mr-1"></i>Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-calendar-times text-gray-400 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-400 mb-2">Tidak ada booking</h3>
                <p class="text-gray-500">Belum ada pemesanan yang tercatat dalam sistem</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for Rejection Reason -->
<div id="rejectModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-gray-800 rounded-lg p-6 w-full max-w-md border border-gray-700">
            <div class="flex items-center mb-4">
                <div class="w-10 h-10 bg-red-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-exclamation-triangle text-red-400"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-white">Alasan Penolakan</h3>
                    <p class="text-gray-400 text-sm">Berikan alasan penolakan pembayaran</p>
                </div>
            </div>
            <form id="rejectForm" method="POST" action="reject_payment.php">
                <input type="hidden" name="booking_id" id="rejectBookingId">
                <textarea name="rejection_reason" id="rejectionReason" rows="4" 
                          class="w-full p-3 bg-gray-700/50 text-white rounded-lg border border-gray-600 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-400/20 transition-all" 
                          placeholder="Masukkan alasan penolakan..." required></textarea>
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeRejectModal()" 
                            class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-500 transition-colors">
                        <i class="fas fa-times mr-1"></i>Batal
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-500 transition-colors">
                        <i class="fas fa-ban mr-1"></i>Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openRejectModal(bookingId) {
        document.getElementById('rejectBookingId').value = bookingId;
        document.getElementById('rejectModal').classList.remove('hidden');
        document.getElementById('rejectionReason').focus();
    }

    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
        document.getElementById('rejectForm').reset();
    }

    // Close modal when clicking outside
    document.getElementById('rejectModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeRejectModal();
        }
    });

    // Search functionality
    document.getElementById('searchInput').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
</script>


<?php include '../includes/footer.php'; ?>