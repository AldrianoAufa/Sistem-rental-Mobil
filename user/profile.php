<?php
include '../config/database.php';
include '../includes/header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses profile (hanya customer role 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header('Location: dashboard.php');
    exit();
}

// Membuat instance dari Database
/** @var Database $database */
$database = new Database();
$db = $database->connect();

$user_id = $_SESSION['user_id'];

// Ambil data user
$user_query = "SELECT * FROM users WHERE user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $current_password = trim($_POST['current_password'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validasi
    $errors = [];
    if (empty($username)) {
        $errors[] = "Username tidak boleh kosong.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }

    // Validasi password jika ingin mengubah
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Password saat ini harus diisi untuk mengubah password.";
        } elseif (!password_verify($current_password, $user['password_hash'])) {
            $errors[] = "Password saat ini tidak cocok.";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Konfirmasi password baru tidak cocok.";
        }
    }

    // Cek username sudah ada (kecuali untuk user ini sendiri)
    if ($username !== $user['username']) {
        $check_username_query = "SELECT user_id FROM users WHERE username = ? AND user_id != ?";
        $check_username_stmt = $db->prepare($check_username_query);
        $check_username_stmt->bind_param('si', $username, $user_id);
        $check_username_stmt->execute();
        $username_result = $check_username_stmt->get_result();
        if ($username_result->num_rows > 0) {
            $errors[] = "Username sudah digunakan.";
        }
    }

    // Cek email sudah ada (kecuali untuk user ini sendiri)
    if ($email !== $user['email']) {
        $check_email_query = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
        $check_email_stmt = $db->prepare($check_email_query);
        $check_email_stmt->bind_param('si', $email, $user_id);
        $check_email_stmt->execute();
        $email_result = $check_email_stmt->get_result();
        if ($email_result->num_rows > 0) {
            $errors[] = "Email sudah terdaftar.";
        }
    }

    if (empty($errors)) {
        try {
            // Mulai transaksi
            $db->begin_transaction();

            // Update user
            $update_query = "UPDATE users SET username = ?, email = ?";
            $params = [$username, $email];
            $types = 'ss';

            // Jika password baru diisi, tambahkan ke query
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

            // Commit transaksi
            $db->commit();

            $_SESSION['success_message'] = "Profil berhasil diperbarui.";
            header('Location: profile.php');
            exit();
        } catch (Exception $e) {
            // Rollback jika ada error
            $db->rollback();
            $errors[] = "Gagal update profil: " . $e->getMessage();
        }
    }
}
?>
<div class="container mx-auto px-4 py-12">
    <div class="max-w-4xl mx-auto">
        <!-- Header Section with Profile Avatar -->
        <div class="text-center mb-12">
            <div class="relative inline-block mb-6">
                <div class="w-24 h-24 bg-gradient-to-br from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center mx-auto shadow-2xl">
                    <i class="fas fa-user text-3xl text-gray-900"></i>
                </div>
                <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-green-500 rounded-full border-4 border-gray-900 flex items-center justify-center">
                    <i class="fas fa-check text-xs text-white"></i>
                </div>
            </div>
            <h1 class="text-4xl font-bold brand-text mb-2">Profil Pengguna</h1>
            <p class="text-gray-400 text-lg">Kelola informasi akun Anda</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-6 rounded-xl border border-yellow-400/20 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm font-medium">Username</p>
                        <p class="text-white text-xl font-bold"><?php echo htmlspecialchars($user['username'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-user text-yellow-400 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-6 rounded-xl border border-yellow-400/20 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm font-medium">Email</p>
                        <p class="text-white text-lg font-bold"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-envelope text-blue-400 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-gray-800 to-gray-900 p-6 rounded-xl border border-yellow-400/20 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm font-medium">Status Akun</p>
                        <p class="text-green-400 text-lg font-bold">Aktif</p>
                    </div>
                    <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-shield-alt text-green-400 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($errors)): ?>
            <div class="mb-8 p-6 bg-red-500/10 border border-red-500/30 rounded-xl backdrop-blur-sm">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-red-400 font-semibold mb-2">Terjadi Kesalahan</h3>
                        <ul class="text-red-300 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li class="flex items-center">
                                    <i class="fas fa-times text-red-400 mr-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="mb-8 p-6 bg-green-500/10 border border-green-500/30 rounded-xl backdrop-blur-sm">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-400 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-green-400 font-semibold mb-2">Berhasil!</h3>
                        <p class="text-green-300"><?php echo htmlspecialchars($_SESSION['success_message']); ?></p>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <!-- Main Form Card -->
        <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm p-8 rounded-2xl border border-yellow-400/30 shadow-2xl">
            <div class="flex items-center mb-8">
                <div class="w-10 h-10 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-edit text-yellow-400"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-white">Edit Profil</h2>
                    <p class="text-gray-400">Perbarui informasi akun Anda</p>
                </div>
            </div>

            <form method="POST" action="" class="space-y-8">
                <!-- Personal Information Section -->
                <div class="bg-gray-800/50 p-6 rounded-xl border border-gray-700/50">
                    <h3 class="text-lg font-semibold text-yellow-400 mb-4 flex items-center">
                        <i class="fas fa-user-circle mr-2"></i>
                        Informasi Pribadi
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-300 mb-2">
                                <i class="fas fa-at mr-1 text-yellow-400"></i>Username
                            </label>
                            <input type="text" id="username" name="username" required
                                class="w-full px-4 py-3 bg-gray-700/50 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20 transition-all"
                                value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-300 mb-2">
                                <i class="fas fa-envelope mr-1 text-yellow-400"></i>Email
                            </label>
                            <input type="email" id="email" name="email" required
                                class="w-full px-4 py-3 bg-gray-700/50 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20 transition-all"
                                value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                    </div>
                </div>

                <!-- Password Change Section -->
                <div class="bg-gray-800/50 p-6 rounded-xl border border-gray-700/50">
                    <h3 class="text-lg font-semibold text-yellow-400 mb-4 flex items-center">
                        <i class="fas fa-lock mr-2"></i>
                        Ubah Password
                        <span class="text-sm text-gray-400 ml-2">(Opsional)</span>
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-300 mb-2">
                                <i class="fas fa-key mr-1 text-yellow-400"></i>Password Saat Ini
                            </label>
                            <input type="password" id="current_password" name="current_password"
                                class="w-full px-4 py-3 bg-gray-700/50 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20 transition-all"
                                placeholder="Masukkan password saat ini">
                        </div>
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-gray-300 mb-2">
                                <i class="fas fa-lock mr-1 text-yellow-400"></i>Password Baru
                            </label>
                            <input type="password" id="new_password" name="new_password"
                                class="w-full px-4 py-3 bg-gray-700/50 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20 transition-all"
                                placeholder="Masukkan password baru">
                        </div>
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-300 mb-2">
                                <i class="fas fa-check-circle mr-1 text-yellow-400"></i>Konfirmasi Password
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password"
                                class="w-full px-4 py-3 bg-gray-700/50 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20 transition-all"
                                placeholder="Konfirmasi password baru">
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mt-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Kosongkan field password jika tidak ingin mengubah password
                    </p>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-700">
                    <button type="submit" class="bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-400 hover:to-yellow-500 text-gray-900 font-bold py-3 px-8 rounded-lg transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 flex items-center justify-center">
                        <i class="fas fa-save mr-2"></i>
                        Simpan Perubahan
                    </button>
                    <a href="dashboard.php" class="border-2 border-yellow-500 text-yellow-500 hover:bg-yellow-500 hover:text-gray-900 font-bold py-3 px-8 rounded-lg transition-all duration-300 flex items-center justify-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Kembali ke Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>


<?php include '../includes/footer.php'; ?>