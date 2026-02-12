<?php
session_start();

// Include file koneksi database
require '../config/database.php';

$message = '';

// Cek jika form telah disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Buat instance koneksi database
    $database = new Database();
    $db = $database->connect();

    // Ambil data dari form dan sanitasi
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role_id = filter_input(INPUT_POST, 'role_id', FILTER_SANITIZE_NUMBER_INT);

    // Ambil data tambahan untuk vendor/driver
    $vendor_name = filter_input(INPUT_POST, 'vendor_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $contact_phone = filter_input(INPUT_POST, 'contact_phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $driver_name = filter_input(INPUT_POST, 'driver_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $driver_phone = filter_input(INPUT_POST, 'driver_phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // Validasi dasar
    if (empty($email) || empty($password) || empty($role_id)) {
        $message = 'Semua field wajib diisi.';
    } elseif ($role_id == 1 && empty($username)) {
        $message = 'Username wajib diisi untuk pendaftaran sebagai penyewa.';
    } elseif ($password !== $confirm_password) {
        $message = 'Konfirmasi password tidak cocok.';
    } else {
        // Validasi tambahan untuk vendor
        if ($role_id == 2) {
            if (empty($vendor_name) || empty($contact_phone) || empty($address)) {
                $message = 'Untuk pendaftaran vendor, nama vendor, nomor telepon, dan alamat wajib diisi.';
            }
        }

        // Validasi tambahan untuk driver
        if ($role_id == 3) {
            if (empty($driver_name) || empty($driver_phone)) {
                $message = 'Untuk pendaftaran driver, nama sopir dan nomor telepon wajib diisi.';
            }
        }

        if (empty($message)) {
            // Cek apakah email sudah ada
            $query = 'SELECT user_id FROM users WHERE email = ?';
            $stmt = $db->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->fetch();

            if ($user) {
                $message = 'Email sudah terdaftar. Silakan gunakan email lain.';
            } else {
                // Cek apakah username sudah ada (hanya untuk customer)
                if ($role_id == 1) {
                    $query_username = 'SELECT user_id FROM users WHERE username = ?';
                    $stmt_username = $db->prepare($query_username);
                    $stmt_username->bind_param("s", $username);
                    $stmt_username->execute();
                    $user_username = $stmt_username->fetch();

                    if ($user_username) {
                        $message = 'Username sudah digunakan. Silakan pilih username lain.';
                    }
                }

                if (empty($message)) {
                    // Hash password
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);

                    // Set status berdasarkan role: admin dan penyewa langsung approved, vendor/driver pending
                    $status = ($role_id == 1 || $role_id == 4) ? 'approved' : 'pending';

                    // Query untuk insert user baru
                    if ($role_id == 1) {
                        $query = 'INSERT INTO users (username, email, password_hash, role_id, status) VALUES (?, ?, ?, ?, ?)';
                        $stmt = $db->prepare($query);
                        $stmt->bind_param("sssis", $username, $email, $password_hash, $role_id, $status);
                    } else {
                        $query = 'INSERT INTO users (email, password_hash, role_id, status) VALUES (?, ?, ?, ?)';
                        $stmt = $db->prepare($query);
                        $stmt->bind_param("ssis", $email, $password_hash, $role_id, $status);
                    }
                    $stmt->execute();

                    // Eksekusi query
                    if ($stmt->affected_rows > 0) {
                        $last_user_id = $db->insert_id;

                        // Jika role adalah vendor, tambahkan juga ke tabel vendors dengan status pending
                        if ($role_id == 2) {
                            $query_vendor = 'INSERT INTO vendors (user_id, vendor_name, contact_phone, address, status) VALUES (?, ?, ?, ?, "pending")';
                            $stmt_vendor = $db->prepare($query_vendor);
                            $stmt_vendor->bind_param("isss", $last_user_id, $vendor_name, $contact_phone, $address);
                            $stmt_vendor->execute();
                        }

                        // Jika role adalah driver, tambahkan juga ke tabel drivers dengan status pending
                        if ($role_id == 3) {
                            $query_driver = 'INSERT INTO drivers (driver_id, driver_name, driver_phone, driver_status) VALUES (?, ?, ?, "pending")';
                            $stmt_driver = $db->prepare($query_driver);
                            $stmt_driver->bind_param("iss", $last_user_id, $driver_name, $driver_phone);
                            $stmt_driver->execute();
                        }

                        if ($role_id == 1 || $role_id == 4) {
                            $message = 'Registrasi berhasil! Silakan login untuk melanjutkan.';
                        } else {
                            $message = 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan admin.';
                        }
                    } else {
                        $message = 'Registrasi gagal. Silakan coba lagi.';
                    }
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-md mx-auto card card-body">
        <h2 class="text-3xl font-bold text-center brand-text mb-8">Buat Akun Baru</h2>

        <?php if (!empty($message)): ?>
            <div class="bg-yellow-900/50 border border-yellow-700 text-yellow-300 px-4 py-3 rounded-lg mb-6 text-center">
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form action="register.php" method="POST">
            <div class="mb-6" id="username-field" style="display: none;">
                <label for="username" class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                <input type="text" id="username" name="username" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
            </div>
            <div class="mb-6">
                <label for="email" class="block text-sm font-medium text-gray-300 mb-2">Alamat Email</label>
                <input type="email" id="email" name="email" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                <input type="password" id="password" name="password" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" required>
            </div>
            <div class="mb-6">
                <label for="confirm_password" class="block text-sm font-medium text-gray-300 mb-2">Konfirmasi Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" required>
            </div>
            <div class="mb-6">
                <label for="role_id" class="block text-sm font-medium text-gray-300 mb-2">Saya ingin mendaftar sebagai:</label>
                <select id="role_id" name="role_id" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" onchange="toggleRoleFields()" required>
                    <option value="">Pilih Role</option>
                    <option value="1">Penyewa (Customer)</option>
                    <option value="2">Penyedia (Vendor)</option>
                    <option value="3">Sopir (Driver)</option>
                </select>
            </div>

            <!-- Vendor fields (hidden by default) -->
            <div id="vendor-fields" style="display: none;">
                <div class="mb-4">
                    <label for="vendor_name" class="block text-sm font-medium text-gray-300 mb-2">Nama Vendor</label>
                    <input type="text" id="vendor_name" name="vendor_name" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
                </div>
                <div class="mb-4">
                    <label for="contact_phone" class="block text-sm font-medium text-gray-300 mb-2">Nomor Telepon Kontak</label>
                    <input type="text" id="contact_phone" name="contact_phone" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
                </div>
                <div class="mb-4">
                    <label for="address" class="block text-sm font-medium text-gray-300 mb-2">Alamat</label>
                    <textarea id="address" name="address" rows="3" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white"></textarea>
                </div>
            </div>

            <!-- Driver fields (hidden by default) -->
            <div id="driver-fields" style="display: none;">
                <div class="mb-4">
                    <label for="driver_name" class="block text-sm font-medium text-gray-300 mb-2">Nama Sopir</label>
                    <input type="text" id="driver_name" name="driver_name" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
                </div>
                <div class="mb-4">
                    <label for="driver_phone" class="block text-sm font-medium text-gray-300 mb-2">Nomor Telepon</label>
                    <input type="text" id="driver_phone" name="driver_phone" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white">
                </div>
            </div>

            <div>
                <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-3 px-4 rounded-lg transition-all duration-300 shadow-md hover:shadow-lg">
                    Daftar
                </button>
            </div>
        </form>

        <p class="text-center mt-6 text-gray-300">
            Sudah punya akun? <a href="login.php" class="font-medium text-yellow-400 hover:text-yellow-300">Login di sini</a>
        </p>
    </div>
</div>

<script>
    function toggleRoleFields() {
        const roleSelect = document.getElementById('role_id');
        const usernameField = document.getElementById('username-field');
        const usernameInput = document.getElementById('username');
        const vendorFields = document.getElementById('vendor-fields');
        const driverFields = document.getElementById('driver-fields');
        const vendorInputs = vendorFields.querySelectorAll('input, textarea');
        const driverInputs = driverFields.querySelectorAll('input');

        // Hide all fields first
        usernameField.style.display = 'none';
        usernameInput.required = false;
        vendorFields.style.display = 'none';
        driverFields.style.display = 'none';
        vendorInputs.forEach(input => input.required = false);
        driverInputs.forEach(input => input.required = false);

        if (roleSelect.value == '1') { // Customer
            usernameField.style.display = 'block';
            usernameInput.required = true;
        } else if (roleSelect.value == '2') { // Vendor
            vendorFields.style.display = 'block';
            vendorInputs.forEach(input => input.required = true);
        } else if (roleSelect.value == '3') { // Driver
            driverFields.style.display = 'block';
            driverInputs.forEach(input => input.required = true);
        }
    }
</script>

<?php include '../includes/footer.php'; ?>