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

// Cek jika ada ID driver
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: admin_drivers.php');
    exit();
}

$driver_id = $_GET['id'];

// Ambil data driver dan user terkait
$query = "SELECT d.*, u.email FROM drivers d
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

// Ambil vendors untuk dropdown
$vendors_query = "SELECT vendor_id, vendor_name FROM vendors";
$vendors_stmt = $db->query($vendors_query);
$vendors = $vendors_stmt->fetch_all(MYSQLI_ASSOC);

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $driver_name = trim($_POST['driver_name']);
    $driver_phone = trim($_POST['driver_phone']);
    $driver_status = $_POST['driver_status'];
    $vendor_id = $_POST['vendor_id'];

    // Validasi
    $errors = [];
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    if (empty($driver_name)) {
        $errors[] = "Nama sopir tidak boleh kosong.";
    }
    if (empty($driver_phone) || !preg_match('/^[0-9+\-\s()]+$/', $driver_phone)) {
        $errors[] = "Nomor telepon tidak valid.";
    }
    if (empty($driver_status) || !in_array($driver_status, ['available', 'on_duty', 'unavailable'])) {
        $errors[] = "Status sopir harus dipilih.";
    }
    if (empty($vendor_id)) {
        $errors[] = "Vendor harus dipilih.";
    }

    // Cek email sudah ada (kecuali untuk user ini sendiri)
    if (!empty($email)) {
        $check_query = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bind_param('si', $email, $driver_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            $errors[] = "Email sudah digunakan oleh pengguna lain.";
        }
    }

    if (empty($errors)) {
        // Update user
        $user_query = "UPDATE users SET email = ? WHERE user_id = ?";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bind_param('si', $email, $driver_id);
        $user_stmt->execute();

        // Update driver
        $update_query = "UPDATE drivers SET vendor_id = ?, driver_name = ?, driver_phone = ?, driver_status = ? WHERE driver_id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bind_param('isssi', $vendor_id, $driver_name, $driver_phone, $driver_status, $driver_id);

        if ($update_stmt->execute()) {
            header('Location: admin_drivers.php?success=1');
            exit();
        } else {
            $errors[] = "Gagal mengupdate sopir.";
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Edit Sopir</h1>
    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border max-w-md mx-auto">
        <?php if (!empty($errors)): ?>
            <div class="mb-4 p-4 bg-red-500/30 border border-red-500 rounded">
                <ul class="text-red-300">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-yellow-400 mb-2">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($driver['email']); ?>" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="vendor_id" class="block text-sm font-medium text-yellow-400 mb-2">Vendor</label>
                <select id="vendor_id" name="vendor_id" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                    <option value="">Pilih Vendor</option>
                    <?php foreach ($vendors as $vendor): ?>
                        <option value="<?php echo $vendor['vendor_id']; ?>" <?php echo ($driver['vendor_id'] == $vendor['vendor_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($vendor['vendor_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="driver_name" class="block text-sm font-medium text-yellow-400 mb-2">Nama Sopir</label>
                <input type="text" id="driver_name" name="driver_name" value="<?php echo htmlspecialchars($driver['driver_name']); ?>" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="driver_phone" class="block text-sm font-medium text-yellow-400 mb-2">Nomor Telepon</label>
                <input type="text" id="driver_phone" name="driver_phone" value="<?php echo htmlspecialchars($driver['driver_phone']); ?>" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-6">
                <label for="driver_status" class="block text-sm font-medium text-yellow-400 mb-2">Status</label>
                <select id="driver_status" name="driver_status" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                    <option value="">Pilih Status</option>
                    <option value="available" <?php echo ($driver['driver_status'] == 'available') ? 'selected' : ''; ?>>Tersedia</option>
                    <option value="on_duty" <?php echo ($driver['driver_status'] == 'on_duty') ? 'selected' : ''; ?>>Sedang Bertugas</option>
                    <option value="unavailable" <?php echo ($driver['driver_status'] == 'unavailable') ? 'selected' : ''; ?>>Tidak Tersedia</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">Update Sopir</button>
        </form>
        <a href="admin_drivers.php" class="block text-center mt-4 text-yellow-400 hover:text-yellow-300">Kembali ke Manajemen Sopir</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>