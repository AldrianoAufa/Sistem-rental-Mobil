<?php
include 'config/database.php';
include 'includes/admin_header.php';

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

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $driver_name = trim($_POST['driver_name']);
    $driver_phone = trim($_POST['driver_phone']);
    $driver_status = $_POST['driver_status'];

    // Validasi
    $errors = [];
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    if (empty($password) || strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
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

    // Cek email sudah ada
    if (!empty($email)) {
        $check_query = "SELECT user_id FROM users WHERE email = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bind_param('s', $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            $errors[] = "Email sudah terdaftar.";
        }
    }

    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert user untuk driver
        $user_query = "INSERT INTO users (email, password_hash, role_id, created_at) VALUES (?, ?, 3, NOW())";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bind_param('ss', $email, $hashed_password);
        $user_stmt->execute();
        $user_id = $db->insert_id;

        // Insert driver
        $insert_query = "INSERT INTO drivers (driver_id, driver_name, driver_phone, driver_status) VALUES (?, ?, ?, ?)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bind_param('isss', $user_id, $driver_name, $driver_phone, $driver_status);

        if ($insert_stmt->execute()) {
            header('Location: admin_users.php?success=1');
            exit();
        } else {
            $errors[] = "Gagal menambah sopir.";
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Tambah Sopir</h1>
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
                <input type="email" id="email" name="email" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="password" class="block text-sm font-medium text-yellow-400 mb-2">Password</label>
                <input type="password" id="password" name="password" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="driver_name" class="block text-sm font-medium text-yellow-400 mb-2">Nama Sopir</label>
                <input type="text" id="driver_name" name="driver_name" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="driver_phone" class="block text-sm font-medium text-yellow-400 mb-2">Nomor Telepon</label>
                <input type="text" id="driver_phone" name="driver_phone" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-6">
                <label for="driver_status" class="block text-sm font-medium text-yellow-400 mb-2">Status</label>
                <select id="driver_status" name="driver_status" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                    <option value="">Pilih Status</option>
                    <option value="available">Tersedia</option>
                    <option value="on_duty">Sedang Bertugas</option>
                    <option value="unavailable">Tidak Tersedia</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">Tambah Sopir</button>
        </form>
        <a href="admin_users.php" class="block text-center mt-4 text-yellow-400 hover:text-yellow-300">Kembali ke Manajemen Pengguna</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>