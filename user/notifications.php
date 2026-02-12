<?php
include '../config/database.php';
include '../includes/header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses customer (hanya role 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header('Location: dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mark all notifications as read when page loads
// Note: In a more complex system, we might want to mark individual notifications as read
// For now, we'll mark all unread notifications for this user as read
$mark_read_query = "
    UPDATE notifications n
    JOIN bookings b ON n.booking_id = b.booking_id
    SET n.is_read = 1
    WHERE b.user_id = ? AND n.is_read = 0
";
$stmt_mark = $db->prepare($mark_read_query);
$stmt_mark->bind_param('i', $user_id);
$stmt_mark->execute();

// Ambil notifikasi untuk user ini
$notifications_query = "
    SELECT n.*, b.booking_id, c.brand, c.model
    FROM notifications n
    JOIN bookings b ON n.booking_id = b.booking_id
    JOIN cars c ON b.car_id = c.car_id
    WHERE b.user_id = ?
    ORDER BY n.created_at DESC
";
$stmt = $db->prepare($notifications_query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);
?>

<div class="container mx-auto px-4 py-12">
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-3xl font-bold brand-text">Notifikasi</h1>
        <div class="text-sm text-gray-400">
            Total Notifikasi: <?php echo count($notifications); ?>
        </div>
    </div>

    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-gray-700">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-16">
                <i class="fas fa-bell-slash fa-4x text-gray-600 mb-4"></i>
                <h3 class="text-xl text-gray-400 mb-2">Belum ada notifikasi</h3>
                <p class="text-gray-500">Notifikasi tentang aktivitas rental Anda akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $bg_class = $notification['is_read'] ? 'bg-gray-700/30' : 'bg-gray-700/60 border-l-4 border-yellow-500';
                    $icon_class = '';
                    $icon_bg = '';
                    
                    switch ($notification['type']) {
                        case 'rental_returned':
                            $icon_class = 'fas fa-check-circle text-green-400';
                            $icon_bg = 'bg-green-500/20';
                            break;
                        case 'overdue_fine':
                            $icon_class = 'fas fa-exclamation-triangle text-red-400';
                            $icon_bg = 'bg-red-500/20';
                            break;
                        case 'booking_cancelled':
                            $icon_class = 'fas fa-times-circle text-red-400';
                            $icon_bg = 'bg-red-500/20';
                            break;
                        case 'return_reminder':
                            $icon_class = 'fas fa-clock text-yellow-400';
                            $icon_bg = 'bg-yellow-500/20';
                            break;
                        default:
                            $icon_class = 'fas fa-bell text-blue-400';
                            $icon_bg = 'bg-blue-500/20';
                    }
                    ?>
                    <div class="border border-gray-600 rounded-lg p-4 <?php echo $bg_class; ?> transition-all hover:bg-gray-700/50">
                        <div class="flex items-start space-x-4">
                            <div class="p-3 rounded-full <?php echo $icon_bg; ?> flex-shrink-0">
                                <i class="<?php echo $icon_class; ?> text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-1">
                                    <h4 class="text-white font-semibold">
                                        <?php
                                        if ($notification['type'] == 'rental_returned') echo 'Pengembalian Dikonfirmasi';
                                        elseif ($notification['type'] == 'overdue_fine') echo 'Denda Keterlambatan';
                                        elseif ($notification['type'] == 'booking_cancelled') echo 'Booking Dibatalkan';
                                        elseif ($notification['type'] == 'return_reminder') echo 'Pengingat Pengembalian';
                                        else echo 'Info Rental';
                                        ?>
                                    </h4>
                                    <span class="text-xs text-gray-400"><?php echo date('d M Y H:i', strtotime($notification['created_at'])); ?></span>
                                </div>
                                <p class="text-gray-300 text-sm mb-2"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <div class="flex items-center text-xs text-gray-500 space-x-3">
                                    <span><i class="fas fa-car mr-1"></i> <?php echo htmlspecialchars($notification['brand'] . ' ' . $notification['model']); ?></span>
                                    <span><i class="fas fa-hashtag mr-1"></i> Booking #<?php echo $notification['booking_id']; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
