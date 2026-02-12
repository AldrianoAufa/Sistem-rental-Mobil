<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../config/database.php';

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

// Cek jika ada ID driver
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: admin_drivers.php');
    exit();
}

$driver_id = $_GET['id'];

// Cek jika ada konfirmasi penghapusan
if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    try {
        // Mulai transaksi
        $db->begin_transaction();

        // Hapus dari tabel drivers
        $delete_driver_query = "DELETE FROM drivers WHERE driver_id = ?";
        $delete_driver_stmt = $db->prepare($delete_driver_query);
        $delete_driver_stmt->bind_param('i', $driver_id);
        $delete_driver_stmt->execute();

        // Hapus dari tabel users
        $delete_user_query = "DELETE FROM users WHERE user_id = ?";
        $delete_user_stmt = $db->prepare($delete_user_query);
        $delete_user_stmt->bind_param('i', $driver_id);
        $delete_user_stmt->execute();

        // Commit transaksi
        $db->commit();

        header('Location: admin_drivers.php?deleted=1');
        exit();
    } catch (Exception $e) {
        // Rollback jika ada error
        $db->rollback();
        header('Location: admin_drivers.php?error=1');
        exit();
    }
}

// Ambil data driver untuk konfirmasi
$query = "SELECT d.driver_name, u.email FROM drivers d
          JOIN users u ON d.driver_id = u.user_id
          WHERE d.driver_id = ?";
$stmt = $db->prepare($query);
$stmt->bind_param('i', $driver_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: admin_drivers.php');
    exit();
}

$driver = $result->fetch_assoc();
?>

<?php include '../includes/admin_header.php'; ?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Hapus Sopir</h1>
    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border max-w-md mx-auto">
        <div class="text-center">
            <div class="mb-6">
                <svg class="mx-auto h-16 w-16 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-white mb-4">Konfirmasi Penghapusan</h2>
            <p class="text-gray-300 mb-6">
                Apakah Anda yakin ingin menghapus sopir berikut?
            </p>
            <div class="bg-gray-700/50 p-4 rounded-lg mb-6">
                <p class="text-yellow-400 font-medium"><?php echo htmlspecialchars($driver['driver_name']); ?></p>
                <p class="text-gray-400 text-sm"><?php echo htmlspecialchars($driver['email']); ?></p>
            </div>
            <p class="text-red-400 text-sm mb-6">
                <strong>Perhatian:</strong> Tindakan ini tidak dapat dibatalkan. Data sopir dan akun pengguna akan dihapus secara permanen.
            </p>
            <div class="flex space-x-4">
                <a href="delete_driver.php?id=<?php echo $driver_id; ?>&confirm=yes" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg transition-all text-center">
                    Ya, Hapus
                </a>
                <a href="admin_drivers.php" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-lg transition-all text-center">
                    Batal
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>