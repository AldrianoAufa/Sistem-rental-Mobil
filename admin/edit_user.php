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

// Ambil data user untuk edit
$user_query = "SELECT u.user_id, u.email, u.role_id, r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$result_user = $user_stmt->get_result();
$user = $result_user->fetch_assoc();

if (!$user) {
    header('Location: ../admin/admin_users.php?error=user_not_found');
    exit();
}

// Ambil data driver jika role adalah driver
$driver = null;
if ($user['role_id'] == 3) {
    $driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
    $driver_stmt = $db->prepare($driver_query);
    $driver_stmt->bind_param('i', $user_id);
    $driver_stmt->execute();
    $result_driver = $driver_stmt->get_result();
    $driver = $result_driver->fetch_assoc();
}

// Ambil data vendor jika role adalah vendor
$vendor = null;
if ($user['role_id'] == 2) {
    $vendor_query = "SELECT * FROM vendors WHERE user_id = ?";
    $vendor_stmt = $db->prepare($vendor_query);
    $vendor_stmt->bind_param('i', $user_id);
    $vendor_stmt->execute();
    $result_vendor = $vendor_stmt->get_result();
    $vendor = $result_vendor->fetch_assoc();
}

// Ambil roles untuk dropdown
$roles_query = "SELECT role_id, role_name FROM roles";
$roles_stmt = $db->query($roles_query);
$roles = $roles_stmt->fetch_all(MYSQLI_ASSOC);

// Ambil vendors untuk dropdown (untuk driver)
$vendors_query = "SELECT vendor_id, vendor_name FROM vendors";
$vendors_stmt = $db->query($vendors_query);
$vendors = $vendors_stmt->fetch_all(MYSQLI_ASSOC);

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $role_id = $_POST['role_id'];
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validasi
    $errors = [];
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    if (empty($role_id)) {
        $errors[] = "Role harus dipilih.";
    }

    // Validasi password jika diisi
    if (!empty($new_password)) {
        if ($new_password !== $confirm_password) {
            $errors[] = "Konfirmasi password tidak cocok.";
        }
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

    // Cek email sudah ada (kecuali untuk user ini sendiri)
    $check_query = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bind_param('si', $email, $user_id);
    $check_stmt->execute();
    $result_check = $check_stmt->get_result();
    if ($result_check->num_rows > 0) {
        $errors[] = "Email sudah terdaftar.";
    }

    if (empty($errors)) {
        try {
            // Mulai transaksi
            $db->begin_transaction();

            // Update user
            $update_query = "UPDATE users SET email = ?, role_id = ?";
            $params = [$email, $role_id];
            $types = 'si';

            // Jika password diisi, tambahkan ke query
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query .= ", password_hash = ?";
                $params[] = $hashed_password;
                $types .= 's';
            }

            $update_query .= " WHERE user_id = ?";
            $params[] = $user_id;
            $types .= 'i';

            $update_stmt = $db->prepare($update_query);
            $update_stmt->bind_param($types, ...$params);
            $update_stmt->execute();

            // Jika role lama adalah driver tapi sekarang bukan, hapus dari drivers
            if ($user['role_id'] == 3 && $role_id != 3) {
                $delete_driver = "DELETE FROM drivers WHERE driver_id = ?";
                $driver_stmt = $db->prepare($delete_driver);
                $driver_stmt->bind_param('i', $user_id);
                $driver_stmt->execute();
            }
            // Jika role lama adalah vendor tapi sekarang bukan, hapus dari vendors
            if ($user['role_id'] == 2 && $role_id != 2) {
                $delete_vendor = "DELETE FROM vendors WHERE user_id = ?";
                $vendor_stmt = $db->prepare($delete_vendor);
                $vendor_stmt->bind_param('i', $user_id);
                $vendor_stmt->execute();
            }
            // Jika role sekarang adalah driver
            elseif ($role_id == 3) {
                $vendor_id = $_POST['vendor_id'];
                $driver_name = trim($_POST['driver_name']);
                $driver_phone = trim($_POST['driver_phone']);
                $driver_status = $_POST['driver_status'];

                if ($driver) {
                    // Update driver
                    $driver_query = "UPDATE drivers SET vendor_id = ?, driver_name = ?, driver_phone = ?, driver_status = ? WHERE driver_id = ?";
                    $driver_stmt = $db->prepare($driver_query);
                    $driver_stmt->bind_param('isssi', $vendor_id, $driver_name, $driver_phone, $driver_status, $user_id);
                    $driver_stmt->execute();
                } else {
                    // Insert driver baru
                    $driver_query = "INSERT INTO drivers (driver_id, vendor_id, driver_name, driver_phone, driver_status) VALUES (?, ?, ?, ?, ?)";
                    $driver_stmt = $db->prepare($driver_query);
                    $driver_stmt->bind_param('iisss', $user_id, $vendor_id, $driver_name, $driver_phone, $driver_status);
                    $driver_stmt->execute();
                }
            }
            // Jika role sekarang adalah vendor
            elseif ($role_id == 2) {
                $vendor_name = trim($_POST['vendor_name']);
                $contact_phone = trim($_POST['contact_phone']);
                $address = trim($_POST['address']);

                if ($vendor) {
                    // Update vendor
                    $vendor_query = "UPDATE vendors SET vendor_name = ?, contact_phone = ?, address = ? WHERE user_id = ?";
                    $vendor_stmt = $db->prepare($vendor_query);
                    $vendor_stmt->bind_param('sssi', $vendor_name, $contact_phone, $address, $user_id);
                    $vendor_stmt->execute();
                } else {
                    // Insert vendor baru
                    $vendor_query = "INSERT INTO vendors (user_id, vendor_name, contact_phone, address) VALUES (?, ?, ?, ?)";
                    $vendor_stmt = $db->prepare($vendor_query);
                    $vendor_stmt->bind_param('isss', $user_id, $vendor_name, $contact_phone, $address);
                    $vendor_stmt->execute();
                }
            }

            // Commit transaksi
            $db->commit();

            header('Location: ../admin/admin_users.php?success=1');
            exit();
        } catch (Exception $e) {
            // Rollback jika ada error
            $db->rollback();
            $errors[] = "Gagal update pengguna: " . $e->getMessage();
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Edit Pengguna</h1>
    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl border border-yellow-400/30 max-w-md mx-auto">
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
                <input type="email" id="email" name="email" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>
            <div class="mb-6">
                <label for="role_id" class="block text-sm font-medium text-yellow-400 mb-2">Role</label>
                <select id="role_id" name="role_id" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" onchange="toggleDriverFields()">
                    <option value="">Pilih Role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo $role['role_id']; ?>" <?php echo ($role['role_id'] == $user['role_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['role_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Driver fields (hidden by default) -->
            <div id="driver-fields" style="<?php echo ($user['role_id'] == 3) ? 'display: block;' : 'display: none;'; ?>">
                <div class="mb-4">
                    <label for="vendor_id" class="block text-sm font-medium text-yellow-400 mb-2">Vendor</label>
                    <select id="vendor_id" name="vendor_id" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Vendor</option>
                        <?php foreach ($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['vendor_id']; ?>" <?php echo ($driver && $driver['vendor_id'] == $vendor['vendor_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($vendor['vendor_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="driver_name" class="block text-sm font-medium text-yellow-400 mb-2">Nama Sopir</label>
                    <input type="text" id="driver_name" name="driver_name" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($driver['driver_name'] ?? ''); ?>">
                </div>
                <div class="mb-4">
                    <label for="driver_phone" class="block text-sm font-medium text-yellow-400 mb-2">Nomor Telepon</label>
                    <input type="text" id="driver_phone" name="driver_phone" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($driver['driver_phone'] ?? ''); ?>">
                </div>
                <div class="mb-6">
                    <label for="driver_status" class="block text-sm font-medium text-yellow-400 mb-2">Status</label>
                    <select id="driver_status" name="driver_status" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Status</option>
                        <option value="available" <?php echo ($driver && $driver['driver_status'] == 'available') ? 'selected' : ''; ?>>Tersedia</option>
                        <option value="on_duty" <?php echo ($driver && $driver['driver_status'] == 'on_duty') ? 'selected' : ''; ?>>Sedang Bertugas</option>
                        <option value="unavailable" <?php echo ($driver && $driver['driver_status'] == 'unavailable') ? 'selected' : ''; ?>>Tidak Tersedia</option>
                    </select>
                </div>
            </div>

            <!-- Vendor fields (hidden by default) -->
            <div id="vendor-fields" style="<?php echo ($user['role_id'] == 2) ? 'display: block;' : 'display: none;'; ?>">
                <div class="mb-4">
                    <label for="vendor_name" class="block text-sm font-medium text-yellow-400 mb-2">Nama Vendor</label>
                    <input type="text" id="vendor_name" name="vendor_name" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($vendor['vendor_name'] ?? ''); ?>">
                </div>
                <div class="mb-4">
                    <label for="contact_phone" class="block text-sm font-medium text-yellow-400 mb-2">Nomor Telepon Kontak</label>
                    <input type="text" id="contact_phone" name="contact_phone" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($vendor['contact_phone'] ?? ''); ?>">
                </div>
                <div class="mb-6">
                    <label for="address" class="block text-sm font-medium text-yellow-400 mb-2">Alamat</label>
                    <textarea id="address" name="address" rows="3" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400"><?php echo htmlspecialchars($vendor['address'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Password fields -->
            <div class="mb-4">
                <label for="new_password" class="block text-sm font-medium text-yellow-400 mb-2">Password Baru (Opsional)</label>
                <input type="password" id="new_password" name="new_password" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" placeholder="Kosongkan jika tidak ingin mengubah">
            </div>
            <div class="mb-6">
                <label for="confirm_password" class="block text-sm font-medium text-yellow-400 mb-2">Konfirmasi Password Baru</label>
                <input type="password" id="confirm_password" name="confirm_password" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" placeholder="Kosongkan jika tidak ingin mengubah">
            </div>

            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">Update Pengguna</button>
        </form>
        <a href="../admin/admin_users.php" class="block text-center mt-4 text-yellow-400 hover:text-yellow-300">Kembali ke Manajemen Pengguna</a>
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