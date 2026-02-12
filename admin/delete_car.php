<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', '../logs/php_errors.log');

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
    header('Location: admin_cars.php');
    exit();
}

$car_id = (int)$_GET['id'];

// Ambil data mobil untuk konfirmasi
$car_query = "SELECT c.car_id, c.brand, c.model, c.license_plate, v.vendor_name FROM cars c JOIN vendors v ON c.vendor_id = v.vendor_id WHERE c.car_id = ?";
$car_stmt = $db->prepare($car_query);
$car_stmt->bind_param('i', $car_id);
$car_stmt->execute();
$car_result = $car_stmt->get_result();
$car = $car_result->fetch_assoc();

if (!$car) {
    header('Location: admin_cars.php?error=car_not_found');
    exit();
}

// Proses penghapusan jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Mulai transaksi
        $db->begin_transaction();

        // Dapatkan path gambar mobil
        $get_image_query = "SELECT image_url FROM cars WHERE car_id = ?";
        $get_image_stmt = $db->prepare($get_image_query);
        $get_image_stmt->bind_param('i', $car_id);
        $get_image_stmt->execute();
        $image_result = $get_image_stmt->get_result();
        $car_image = $image_result->fetch_assoc();

        // Hapus booking terkait
        $delete_bookings = "DELETE FROM bookings WHERE car_id = ?";
        $booking_stmt = $db->prepare($delete_bookings);
        $booking_stmt->bind_param('i', $car_id);
        $booking_stmt->execute();

        // Hapus mobil
        $delete_car = "DELETE FROM cars WHERE car_id = ?";
        $car_stmt = $db->prepare($delete_car);
        $car_stmt->bind_param('i', $car_id);
        $car_stmt->execute();

        // Hapus file gambar jika ada
        if (!empty($car_image['image_url']) && file_exists('../' . $car_image['image_url'])) {
            unlink('../' . $car_image['image_url']);
        }

        // Commit transaksi
        $db->commit();

        header('Location: admin_cars.php?success=1');
        exit();
    } catch (Exception $e) {
        // Rollback jika ada error
        if (isset($db)) {
            $db->rollback();
        }
        // Log the error
        error_log("Error deleting car: " . $e->getMessage());
        header('Location: admin_cars.php?error=delete_failed&message=' . urlencode($e->getMessage()));
        exit();
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Hapus Mobil</h1>
    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border max-w-md mx-auto">
        <div class="text-center mb-6">
            <div class="text-red-400 text-6xl mb-4">⚠️</div>
            <h2 class="text-xl font-bold text-white mb-2">Konfirmasi Penghapusan</h2>
            <p class="text-gray-300">Apakah Anda yakin ingin menghapus mobil berikut?</p>
        </div>

        <div class="bg-gray-700/50 p-4 rounded-lg mb-6">
            <div class="flex justify-between mb-2">
                <span class="text-yellow-400">Brand & Model:</span>
                <span class="text-white"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></span>
            </div>
            <div class="flex justify-between mb-2">
                <span class="text-yellow-400">Plat Nomor:</span>
                <span class="text-white"><?php echo htmlspecialchars($car['license_plate']); ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-yellow-400">Vendor:</span>
                <span class="text-white"><?php echo htmlspecialchars($car['vendor_name']); ?></span>
            </div>
        </div>

        <div class="bg-red-500/20 border border-red-500/30 p-4 rounded-lg mb-6">
            <p class="text-red-300 text-sm">
                <strong>Perhatian:</strong> Menghapus mobil ini akan juga menghapus semua booking terkait.
            </p>
            <p class="text-red-300 text-sm mt-2">
                Tindakan ini tidak dapat dibatalkan.
            </p>
        </div>

        <form method="POST" action="">
            <div class="flex space-x-4">
                <a href="admin_cars.php" class="flex-1 bg-gray-600 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded-lg text-center transition-all">
                    Batal
                </a>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-500 text-white font-bold py-2 px-4 rounded-lg transition-all">
                    Hapus Mobil
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>