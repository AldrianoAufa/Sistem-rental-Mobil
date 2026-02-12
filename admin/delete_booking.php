<?php
session_start();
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

// Cek jika ada parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = 'ID pemesanan tidak valid.';
    header('Location: admin_bookings.php');
    exit();
}

$booking_id = (int)$_GET['id'];

// Ambil data booking untuk konfirmasi
$booking_query = "SELECT b.*, u.email, c.brand, c.model FROM bookings b
                  JOIN users u ON b.user_id = u.user_id
                  JOIN cars c ON b.car_id = c.car_id
                  WHERE b.booking_id = ?";
$booking_stmt = $db->prepare($booking_query);
$booking_stmt->bind_param('i', $booking_id);
$booking_stmt->execute();
$booking_result = $booking_stmt->get_result();
$booking = $booking_result->fetch_assoc();

if (!$booking) {
    $_SESSION['error_message'] = 'Pemesanan tidak ditemukan.';
    header('Location: admin_bookings.php');
    exit();
}

// Proses penghapusan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Mulai transaksi
        $db->begin_transaction();

        // Hapus booking
        $delete_query = "DELETE FROM bookings WHERE booking_id = ?";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bind_param('i', $booking_id);
        $delete_stmt->execute();

        // Commit transaksi
        $db->commit();

        $_SESSION['success_message'] = 'Pemesanan berhasil dihapus.';
        header('Location: admin_bookings.php');
        exit();

    } catch (Exception $e) {
        // Rollback jika ada error
        $db->rollback();
        $_SESSION['error_message'] = 'Terjadi kesalahan saat menghapus pemesanan: ' . $e->getMessage();
        header('Location: admin_bookings.php');
        exit();
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-2xl mx-auto">
        <div class="bg-gray-800/50 backdrop-blur-sm p-8 rounded-xl border border-red-400/30">
            <h1 class="text-3xl font-bold text-red-400 mb-6">Konfirmasi Hapus Pemesanan</h1>

            <div class="bg-gray-700/50 p-6 rounded-lg mb-6">
                <h2 class="text-xl font-semibold text-white mb-4">Detail Pemesanan</h2>
                <div class="space-y-2 text-gray-300">
                    <p><strong>ID Pemesanan:</strong> <?php echo htmlspecialchars($booking['booking_id']); ?></p>
                    <p><strong>Pengguna:</strong> <?php echo htmlspecialchars($booking['email']); ?></p>
                    <p><strong>Mobil:</strong> <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></p>
                    <p><strong>Tanggal Mulai:</strong> <?php echo date('d M Y', strtotime($booking['start_date'])); ?></p>
                    <p><strong>Tanggal Selesai:</strong> <?php echo date('d M Y', strtotime($booking['end_date'])); ?></p>
                    <p><strong>Total Harga:</strong> Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></p>
                    <p><strong>Status:</strong> <?php echo ucfirst(htmlspecialchars($booking['status'])); ?></p>
                </div>
            </div>

            <div class="bg-red-500/20 border border-red-500 p-4 rounded-lg mb-6">
                <p class="text-red-300">
                    <strong>Perhatian!</strong> Tindakan ini tidak dapat dibatalkan. Pemesanan akan dihapus secara permanen.
                </p>
            </div>

            <div class="flex space-x-4">
                <form method="POST" style="display: inline;">
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-6 rounded-lg transition-colors">
                        Ya, Hapus Pemesanan
                    </button>
                </form>
                <a href="admin_bookings.php" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded-lg transition-colors">
                    Batal
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
