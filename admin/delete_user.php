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

// Cek jika ada parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: ../admin/admin_users.php');
    exit();
}

$user_id = (int)$_GET['id'];

// Cek jika user mencoba menghapus dirinya sendiri
if ($user_id == $_SESSION['user_id']) {
    header('Location: ../admin/admin_users.php?error=cannot_delete_self');
    exit();
}

// Ambil data user untuk konfirmasi
$user_query = "SELECT u.email, r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    header('Location: ../admin/admin_users.php?error=user_not_found');
    exit();
}

// Proses penghapusan jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Mulai transaksi
        $db->begin_transaction();

        // Hapus data terkait berdasarkan role
        $role_query = "SELECT role_id FROM users WHERE user_id = ?";
        $role_stmt = $db->prepare($role_query);
        $role_stmt->bind_param('i', $user_id);
        $role_stmt->execute();
        $role_result = $role_stmt->get_result();
        $role = $role_result->fetch_assoc();

        if ($role) {
            if ($role['role_id'] == 2) { // Vendor
                // Hapus vendor dan mobil-mobilnya
                $vendor_query = "SELECT vendor_id FROM vendors WHERE user_id = ?";
                $vendor_stmt = $db->prepare($vendor_query);
                $vendor_stmt->bind_param('i', $user_id);
                $vendor_stmt->execute();
                $vendor_result = $vendor_stmt->get_result();
                $vendor = $vendor_result->fetch_assoc();

                if ($vendor) {
                    // Hapus mobil
                    $delete_cars = "DELETE FROM cars WHERE vendor_id = ?";
                    $cars_stmt = $db->prepare($delete_cars);
                    $cars_stmt->bind_param('i', $vendor['vendor_id']);
                    $cars_stmt->execute();

                    // Hapus vendor
                    $delete_vendor = "DELETE FROM vendors WHERE user_id = ?";
                    $vendor_stmt = $db->prepare($delete_vendor);
                    $vendor_stmt->bind_param('i', $user_id);
                    $vendor_stmt->execute();
                }
            } elseif ($role['role_id'] == 3) { // Driver
                // Hapus driver
                $delete_driver = "DELETE FROM drivers WHERE driver_id = ?";
                $driver_stmt = $db->prepare($delete_driver);
                $driver_stmt->bind_param('i', $user_id);
                $driver_stmt->execute();
            }
        }

        // Hapus booking terkait
        $delete_bookings = "DELETE FROM bookings WHERE user_id = ?";
        $booking_stmt = $db->prepare($delete_bookings);
        $booking_stmt->bind_param('i', $user_id);
        $booking_stmt->execute();

        // Hapus user
        $delete_user = "DELETE FROM users WHERE user_id = ?";
        $user_stmt = $db->prepare($delete_user);
        $user_stmt->bind_param('i', $user_id);
        $user_stmt->execute();

        // Commit transaksi
        $db->commit();

        header('Location: ../admin/admin_users.php?success=1');
        exit();
    } catch (Exception $e) {
        // Rollback jika ada error
        $db->rollback();
        header('Location: ../admin/admin_users.php?error=delete_failed');
        exit();
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Hapus Pengguna</h1>
    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-yellow-400/30 max-w-md mx-auto">
        <div class="text-center mb-6">
            <div class="text-red-400 text-6xl mb-4">⚠️</div>
            <h2 class="text-xl font-bold text-white mb-2">Konfirmasi Penghapusan</h2>
            <p class="text-gray-300">Apakah Anda yakin ingin menghapus pengguna berikut?</p>
        </div>

        <div class="bg-gray-700/50 p-4 rounded-lg mb-6">
            <div class="flex justify-between mb-2">
                <span class="text-yellow-400">Email:</span>
                <span class="text-white"><?php echo htmlspecialchars($user['email']); ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-yellow-400">Role:</span>
                <span class="text-white"><?php echo htmlspecialchars($user['role_name']); ?></span>
            </div>
        </div>

        <div class="bg-red-500/20 border border-red-500/30 p-4 rounded-lg mb-6">
            <p class="text-red-300 text-sm">
                <strong>Perhatian:</strong> Menghapus pengguna ini akan juga menghapus semua data terkait termasuk:
            </p>
            <ul class="text-red-300 text-sm mt-2 list-disc list-inside">
                <li>Booking yang dibuat pengguna</li>
                <?php if ($user['role_name'] == 'Vendor'): ?>
                    <li>Semua mobil yang dimiliki vendor</li>
                <?php elseif ($user['role_name'] == 'Driver'): ?>
                    <li>Data driver</li>
                <?php endif; ?>
            </ul>
            <p class="text-red-300 text-sm mt-2">
                Tindakan ini tidak dapat dibatalkan.
            </p>
        </div>

        <form method="POST" action="">
            <div class="flex space-x-4">
                <a href="../admin/admin_users.php" class="flex-1 bg-gray-600 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded-lg text-center transition-all">
                    Batal
                </a>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-500 text-white font-bold py-2 px-4 rounded-lg transition-all">
                    Hapus Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>