<?php
/**
 * Form Tambah Pengguna Baru
 *
 * Halaman admin untuk menambahkan pengguna baru (customer, vendor, driver, admin).
 * Menampilkan form dinamis berdasarkan role yang dipilih dengan validasi lengkap.
 * Otomatis membuat record tambahan di tabel drivers atau vendors jika diperlukan.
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

// Ambil roles untuk dropdown
$roles_query = "SELECT role_id, role_name FROM roles";
$roles_stmt = $db->prepare($roles_query);
$roles_stmt->execute();
$roles_result = $roles_stmt->get_result();
$roles = $roles_result->fetch_all(MYSQLI_ASSOC);

// Ambil vendors untuk dropdown (untuk driver)
$vendors_query = "SELECT vendor_id, vendor_name FROM vendors";
$vendors_stmt = $db->prepare($vendors_query);
$vendors_stmt->execute();
$vendors_result = $vendors_stmt->get_result();
$vendors = $vendors_result->fetch_all(MYSQLI_ASSOC);

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role_id = $_POST['role_id'];

    // Validasi
    $errors = [];
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    if (empty($password)) {
        $errors[] = "Password tidak boleh kosong.";
    }
    if (empty($role_id)) {
        $errors[] = "Role harus dipilih.";
    }

    // Jika role adalah driver, validasi field tambahan
    if ($role_id == 3) { // Driver role_id = 3
        $vendor_id = $_POST['vendor_id'];
        $driver_name = trim($_POST['driver_name']);
        $driver_phone = trim($_POST['driver_phone']);
        $driver_status = $_POST['driver_status'];

        if (empty($vendor_id)) {
            $errors[] = "Vendor harus dipilih.";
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
    }

    // Jika role adalah vendor, validasi field tambahan
    if ($role_id == 2) { // Vendor role_id = 2
        $vendor_name = trim($_POST['vendor_name']);
        $contact_phone = trim($_POST['contact_phone']);
        $address = trim($_POST['address']);

        if (empty($vendor_name)) {
            $errors[] = "Nama vendor tidak boleh kosong.";
        }
        if (empty($contact_phone) || !preg_match('/^[0-9+\-\s()]+$/', $contact_phone)) {
            $errors[] = "Nomor telepon kontak tidak valid.";
        }
        if (empty($address)) {
            $errors[] = "Alamat tidak boleh kosong.";
        }
    }

    // Cek email sudah ada
    $check_query = "SELECT user_id FROM users WHERE email = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bind_param('s', $email);
    $check_stmt->execute();
    $result_check = $check_stmt->get_result();
    if ($result_check->num_rows > 0) {
        $errors[] = "Email sudah terdaftar.";
    }

    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $insert_query = "INSERT INTO users (email, password_hash, role_id, created_at) VALUES (?, ?, ?, NOW())";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bind_param('ssi', $email, $hashed_password, $role_id);

        if ($insert_stmt->execute()) {
            $user_id = $db->insert_id;

            // Jika role adalah driver, insert juga ke tabel drivers
            if ($role_id == 3) {
                $vendor_id = $_POST['vendor_id'];
                $driver_name = trim($_POST['driver_name']);
                $driver_phone = trim($_POST['driver_phone']);
                $driver_status = $_POST['driver_status'];

                $driver_query = "INSERT INTO drivers (driver_id, vendor_id, driver_name, driver_phone, driver_status) VALUES (?, ?, ?, ?, ?)";
                $driver_stmt = $db->prepare($driver_query);
                $driver_stmt->bind_param('iisss', $user_id, $vendor_id, $driver_name, $driver_phone, $driver_status);
                $driver_stmt->execute();
            }

            // Jika role adalah vendor, insert juga ke tabel vendors
            if ($role_id == 2) {
                $vendor_name = trim($_POST['vendor_name']);
                $contact_phone = trim($_POST['contact_phone']);
                $address = trim($_POST['address']);

                if (empty($vendor_name)) {
                    $errors[] = "Nama vendor tidak boleh kosong.";
                } else {
                    $vendor_query = "INSERT INTO vendors (user_id, vendor_name, contact_phone, address) VALUES (?, ?, ?, ?)";
                    $vendor_stmt = $db->prepare($vendor_query);
                    $vendor_stmt->bind_param('isss', $user_id, $vendor_name, $contact_phone, $address);
                    $vendor_stmt->execute();
                }
            }

            header('Location: admin_users.php?success=1');
            exit();
        } else {
            $errors[] = "Gagal menambah pengguna.";
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Tambah Pengguna</h1>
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
            <div class="mb-6">
                <label for="role_id" class="block text-sm font-medium text-yellow-400 mb-2">Role</label>
                <select id="role_id" name="role_id" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" onchange="toggleDriverFields()">
                    <option value="">Pilih Role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo $role['role_id']; ?>"><?php echo htmlspecialchars($role['role_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Driver fields (hidden by default) -->
            <div id="driver-fields" style="display: none;">
                <div class="mb-4">
                    <label for="vendor_id" class="block text-sm font-medium text-yellow-400 mb-2">Vendor</label>
                    <select id="vendor_id" name="vendor_id" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Vendor</option>
                        <?php foreach ($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['vendor_id']; ?>"><?php echo htmlspecialchars($vendor['vendor_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="driver_name" class="block text-sm font-medium text-yellow-400 mb-2">Nama Sopir</label>
                    <input type="text" id="driver_name" name="driver_name" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="driver_phone" class="block text-sm font-medium text-yellow-400 mb-2">Nomor Telepon</label>
                    <input type="text" id="driver_phone" name="driver_phone" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-6">
                    <label for="driver_status" class="block text-sm font-medium text-yellow-400 mb-2">Status</label>
                    <select id="driver_status" name="driver_status" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Status</option>
                        <option value="available">Tersedia</option>
                        <option value="on_duty">Sedang Bertugas</option>
                        <option value="unavailable">Tidak Tersedia</option>
                    </select>
                </div>
            </div>

            <!-- Vendor fields (hidden by default) -->
            <div id="vendor-fields" style="display: none;">
                <div class="mb-4">
                    <label for="vendor_name" class="block text-sm font-medium text-yellow-400 mb-2">Nama Vendor</label>
                    <input type="text" id="vendor_name" name="vendor_name" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="contact_phone" class="block text-sm font-medium text-yellow-400 mb-2">Nomor Telepon Kontak</label>
                    <input type="text" id="contact_phone" name="contact_phone" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-6">
                    <label for="address" class="block text-sm font-medium text-yellow-400 mb-2">Alamat</label>
                    <textarea id="address" name="address" rows="3" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400"></textarea>
                </div>
            </div>

            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">Tambah Pengguna</button>
        </form>
        <a href="admin_users.php" class="block text-center mt-4 text-yellow-400 hover:text-yellow-300">Kembali ke Manajemen Pengguna</a>
    </div>
</div>

<script>
    function toggleDriverFields() {
        const roleSelect = document.getElementById('role_id');
        const driverFields = document.getElementById('driver-fields');
        const vendorFields = document.getElementById('vendor-fields');
        const driverInputs = driverFields.querySelectorAll('input, select');
        const vendorInputs = vendorFields.querySelectorAll('input, textarea');

        // Hide all fields first
        driverFields.style.display = 'none';
        vendorFields.style.display = 'none';
        driverInputs.forEach(input => input.required = false);
        vendorInputs.forEach(input => input.required = false);

        if (roleSelect.value == '3') { // Driver role_id = 3
            driverFields.style.display = 'block';
            driverInputs.forEach(input => input.required = true);
        } else if (roleSelect.value == '2') { // Vendor role_id = 2
            vendorFields.style.display = 'block';
            vendorInputs.forEach(input => input.required = true);
        }
    }
</script>

<?php include '../includes/footer.php'; ?>