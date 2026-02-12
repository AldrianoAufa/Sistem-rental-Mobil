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

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mark all notifications as read when page loads - but only for return_reminder type
$mark_read = "UPDATE notifications SET is_read = 1 WHERE is_read = 0 AND type = 'return_reminder'";
$db->query($mark_read);

// Ambil semua booking yang masih dalam perjalanan (ongoing/confirmed) untuk ditampilkan sebagai notifikasi
$notifications_query = "
    SELECT
        b.booking_id,
        b.start_date,
        b.end_date,
        b.status,
        b.driver_id,
        b.return_deadline,
        c.brand,
        c.model,
        u.email as customer_email,
        CASE
            WHEN b.driver_id IS NOT NULL THEN 'Driver Assigned'
            ELSE 'Self Pickup'
        END as pickup_type,
        CASE
            WHEN b.return_deadline IS NOT NULL AND b.return_deadline < NOW() THEN 'Overdue'
            WHEN b.return_deadline IS NOT NULL THEN 'Return Due'
            ELSE 'Active'
        END as return_status
    FROM bookings b
    LEFT JOIN cars c ON b.car_id = c.car_id
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.status IN ('dikonfirmasi', 'ongoing')
    ORDER BY
        CASE
            WHEN b.return_deadline IS NOT NULL AND b.return_deadline < NOW() THEN 1
            WHEN b.return_deadline IS NOT NULL THEN 2
            ELSE 3
        END,
        b.end_date ASC
";
$notifications_stmt = $db->query($notifications_query);
$notifications = $notifications_stmt->fetch_all(MYSQLI_ASSOC);

// Hitung notifikasi belum dibaca (dari tabel notifications yang sebenarnya)
$unread_query = "SELECT COUNT(*) as unread_count FROM notifications WHERE is_read = 0 AND type = 'return_reminder'";
$unread_result = $db->query($unread_query);
$unread_row = $unread_result->fetch_assoc();
$unread_count = $unread_row['unread_count'];
?>

<div class="container mx-auto px-4 py-12">
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-3xl font-bold text-yellow-400">Notifikasi Admin</h1>
        <div class="text-sm text-gray-400">
            Total Notifikasi: <?php echo count($notifications); ?>
        </div>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="mb-4 p-4 bg-green-500/30 border border-green-500 rounded">
            <?php echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="mb-4 p-4 bg-red-500/30 border border-red-500 rounded">
            <?php echo htmlspecialchars($_SESSION['error_message']);
            unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-yellow-400/30">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-16">
                <i class="fas fa-bell-slash fa-4x text-gray-600 mb-4"></i>
                <h3 class="text-xl text-gray-400 mb-2">Belum ada notifikasi</h3>
                <p class="text-gray-500">Notifikasi akan muncul di sini ketika ada aktivitas yang perlu perhatian.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($notifications as $notification): ?>
                    <div class="border border-gray-600 rounded-lg p-4 <?php echo $notification['return_status'] == 'Overdue' ? 'bg-red-900/20 border-red-500/50' : ($notification['return_status'] == 'Return Due' ? 'bg-yellow-900/20 border-yellow-500/50' : 'bg-gray-700/30'); ?>">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <?php
                                    $icon_class = '';
                                    $bg_class = '';
                                    if ($notification['return_status'] == 'Overdue') {
                                        $icon_class = 'fas fa-exclamation-triangle text-red-400';
                                        $bg_class = 'bg-red-500/20';
                                    } elseif ($notification['return_status'] == 'Return Due') {
                                        $icon_class = 'fas fa-clock text-yellow-400';
                                        $bg_class = 'bg-yellow-500/20';
                                    } else {
                                        $icon_class = 'fas fa-car text-blue-400';
                                        $bg_class = 'bg-blue-500/20';
                                    }
                                    ?>
                                    <div class="p-2 rounded-full <?php echo $bg_class; ?>">
                                        <i class="<?php echo $icon_class; ?>"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-1">
                                            <p class="text-white font-medium"><?php echo htmlspecialchars($notification['brand'] . ' ' . $notification['model']); ?></p>
                                            <span class="text-xs px-2 py-1 rounded <?php
                                                                                    echo $notification['return_status'] == 'Overdue' ? 'bg-red-500/20 text-red-400' : ($notification['return_status'] == 'Return Due' ? 'bg-yellow-500/20 text-yellow-400' : 'bg-blue-500/20 text-blue-400');
                                                                                    ?>">
                                                <?php echo $notification['return_status']; ?>
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-4 mt-1 text-sm text-gray-400">
                                            <span>Booking #<?php echo $notification['booking_id']; ?></span>
                                            <span><?php echo date('d M Y', strtotime($notification['start_date'])); ?> - <?php echo date('d M Y', strtotime($notification['end_date'])); ?></span>
                                            <span><?php echo $notification['pickup_type']; ?></span>
                                        </div>
                                        <?php if ($notification['return_deadline']): ?>
                                            <p class="text-sm text-gray-500 mt-1">
                                                Tenggat Pengembalian: <?php echo date('d M Y H:i', strtotime($notification['return_deadline'])); ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php if ($notification['customer_email']): ?>
                                            <p class="text-sm text-gray-500 mt-1">Customer: <?php echo htmlspecialchars($notification['customer_email']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="flex space-x-2">
                                <a href="confirm_return.php?booking_id=<?php echo $notification['booking_id']; ?>"
                                    class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm">
                                    Konfirmasi Pengembalian
                                </a>
                                <a href="view_booking.php?booking_id=<?php echo $notification['booking_id']; ?>"
                                    class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm">
                                    Lihat Booking
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>