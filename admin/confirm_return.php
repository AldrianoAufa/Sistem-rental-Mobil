<?php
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

// Cek jika booking_id disediakan
if (!isset($_GET['booking_id']) || empty($_GET['booking_id'])) {
    header('Location: notifications.php');
    exit();
}

$booking_id = intval($_GET['booking_id']);

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Ambil detail booking
$booking_query = "
    SELECT b.*, c.brand, c.model, c.license_plate, c.car_id,
           u.email as customer_email, v.vendor_name,
           d.driver_name, d.driver_phone
    FROM bookings b
    JOIN cars c ON b.car_id = c.car_id
    JOIN users u ON b.user_id = u.user_id
    JOIN vendors v ON c.vendor_id = v.vendor_id
    LEFT JOIN drivers d ON b.driver_id = d.driver_id
    WHERE b.booking_id = ?
";
$booking_stmt = $db->prepare($booking_query);
$booking_stmt->bind_param('i', $booking_id);
$booking_stmt->execute();
$booking_result = $booking_stmt->get_result();
$booking = $booking_result->fetch_assoc();

if (!$booking) {
    header('Location: notifications.php');
    exit();
}

// Proses konfirmasi pengembalian
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_return'])) {
    $db->begin_transaction();

    try {
        $now = date('Y-m-d H:i:s');
        $fine_amount = 0;

        // Cek apakah terlambat
        if ($booking['return_deadline'] && $now > $booking['return_deadline']) {
            $fine_amount = 50000; // Denda 50,000 untuk terlambat
        }

        // Update booking dengan fine amount
        $update_booking = "UPDATE bookings SET fine_amount = ?, status = 'selesai' WHERE booking_id = ?";
        $stmt_update = $db->prepare($update_booking);
        $stmt_update->bind_param('di', $fine_amount, $booking_id);
        $stmt_update->execute();

        // Update status mobil kembali available
        $update_car = "UPDATE cars SET is_available = 1 WHERE car_id = ?";
        $stmt_car = $db->prepare($update_car);
        $stmt_car->bind_param('i', $booking['car_id']);
        $stmt_car->execute();

        // Update status driver kembali available jika ada driver
        if ($booking['driver_id']) {
            $update_driver = "UPDATE drivers SET driver_status = 'available' WHERE driver_id = ?";
            $stmt_driver = $db->prepare($update_driver);
            $stmt_driver->bind_param('i', $booking['driver_id']);
            $stmt_driver->execute();
        }

        // Buat notifikasi untuk admin tentang denda jika ada
        if ($fine_amount > 0) {
            $fine_message = "Denda sebesar Rp " . number_format($fine_amount, 0, ',', '.') . " telah dikenakan untuk booking #{$booking_id} karena pengembalian terlambat.";
            $insert_notification = "
                INSERT INTO notifications (booking_id, type, message, is_read, created_at)
                VALUES (?, 'overdue_fine', ?, 0, NOW())
            ";
            $stmt_notification = $db->prepare($insert_notification);
            $stmt_notification->bind_param('is', $booking_id, $fine_message);
            $stmt_notification->execute();
        }

        // Buat notifikasi pengembalian untuk user dan driver
        $return_message = "Pengembalian mobil " . htmlspecialchars($booking['brand'] . ' ' . $booking['model']) . 
                         " untuk booking #{$booking_id} telah dikonfirmasi oleh admin.";
        
        if ($fine_amount > 0) {
            $return_message .= " Denda keterlambatan: Rp " . number_format($fine_amount, 0, ',', '.');
        } else {
            $return_message .= " Tidak ada denda.";
        }
        
        $insert_return_notification = "
            INSERT INTO notifications (booking_id, type, message, is_read, created_at)
            VALUES (?, 'rental_returned', ?, 0, NOW())
        ";
        $stmt_return_notification = $db->prepare($insert_return_notification);
        $stmt_return_notification->bind_param('is', $booking_id, $return_message);
        $stmt_return_notification->execute();


        $db->commit();

        $_SESSION['success_message'] = "Pengembalian mobil berhasil dikonfirmasi." . ($fine_amount > 0 ? " Denda Rp " . number_format($fine_amount, 0, ',', '.') . " telah dikenakan." : "");
        header('Location: notifications.php');
        exit();
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['error_message'] = "Gagal mengkonfirmasi pengembalian: " . $e->getMessage();
        header('Location: confirm_return.php?booking_id=' . $booking_id);
        exit();
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-bold text-yellow-400">Konfirmasi Pengembalian Mobil</h1>
            <a href="notifications.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded text-sm">
                Kembali ke Notifikasi
            </a>
        </div>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="mb-6 p-4 bg-red-500/30 border border-red-500 rounded">
                <?php echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <!-- Detail Booking -->
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-yellow-400/30 mb-6">
            <h2 class="text-xl font-bold text-white mb-4">Detail Booking</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-lg font-semibold text-yellow-400 mb-3">Informasi Mobil</h3>
                    <div class="space-y-2 text-sm">
                        <p><span class="text-gray-400">Mobil:</span> <span class="text-white"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></span></p>
                        <p><span class="text-gray-400">Plat Nomor:</span> <span class="text-white"><?php echo htmlspecialchars($booking['license_plate']); ?></span></p>
                        <p><span class="text-gray-400">Vendor:</span> <span class="text-white"><?php echo htmlspecialchars($booking['vendor_name']); ?></span></p>
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-yellow-400 mb-3">Informasi Customer</h3>
                    <div class="space-y-2 text-sm">
                        <p><span class="text-gray-400">Email:</span> <span class="text-white"><?php echo htmlspecialchars($booking['customer_email']); ?></span></p>
                        <?php if ($booking['driver_name']): ?>
                            <p><span class="text-gray-400">Driver:</span> <span class="text-white"><?php echo htmlspecialchars($booking['driver_name']); ?> (<?php echo htmlspecialchars($booking['driver_phone']); ?>)</span></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <h3 class="text-lg font-semibold text-yellow-400 mb-3">Detail Sewa</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="bg-gray-700/50 p-3 rounded">
                        <p class="text-gray-400">Tanggal Mulai</p>
                        <p class="text-white font-medium"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></p>
                    </div>
                    <div class="bg-gray-700/50 p-3 rounded">
                        <p class="text-gray-400">Tanggal Selesai</p>
                        <p class="text-white font-medium"><?php echo date('d M Y', strtotime($booking['end_date'])); ?></p>
                    </div>
                    <div class="bg-gray-700/50 p-3 rounded">
                        <p class="text-gray-400">Total Harga</p>
                        <p class="text-white font-medium">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Pengembalian -->
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-yellow-400/30 mb-6">
            <h2 class="text-xl font-bold text-white mb-4">Status Pengembalian</h2>

            <?php
            $now = new DateTime();
            $return_deadline = $booking['return_deadline'] ? new DateTime($booking['return_deadline']) : null;
            $is_overdue = $return_deadline && $now > $return_deadline;
            ?>

            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 bg-gray-700/50 rounded">
                    <div>
                        <p class="text-gray-400">Tenggat Pengembalian</p>
                        <p class="text-white font-medium">
                            <?php echo $return_deadline ? $return_deadline->format('d M Y H:i') : 'Belum ditentukan'; ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-gray-400">Waktu Sekarang</p>
                        <p class="text-white font-medium"><?php echo $now->format('d M Y H:i'); ?></p>
                    </div>
                </div>

                <?php if ($is_overdue): ?>
                    <div class="p-4 bg-red-500/20 border border-red-500/50 rounded">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-400 mr-3"></i>
                            <div>
                                <p class="text-red-400 font-medium">Pengembalian Terlambat</p>
                                <p class="text-red-300 text-sm">Denda sebesar Rp 50,000 akan dikenakan</p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="p-4 bg-green-500/20 border border-green-500/50 rounded">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <div>
                                <p class="text-green-400 font-medium">Tepat Waktu</p>
                                <p class="text-green-300 text-sm">Tidak ada denda yang dikenakan</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Form Konfirmasi -->
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-yellow-400/30">
            <h2 class="text-xl font-bold text-white mb-4">Konfirmasi Pengembalian</h2>
            <p class="text-gray-300 mb-6">
                Pastikan mobil telah dikembalikan dalam kondisi baik dan semua prosedur telah selesai.
                <?php if ($is_overdue): ?>
                    <strong class="text-red-400">Denda Rp 50,000 akan otomatis dikenakan karena keterlambatan.</strong>
                <?php endif; ?>
            </p>

            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengkonfirmasi pengembalian mobil ini?<?php echo $is_overdue ? ' Denda akan dikenakan.' : ''; ?>')">
                <div class="flex space-x-4">
                    <button type="submit" name="confirm_return" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded font-medium">
                        <i class="fas fa-check mr-2"></i>Konfirmasi Pengembalian
                    </button>
                    <a href="notifications.php" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded font-medium">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>