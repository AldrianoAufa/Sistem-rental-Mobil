<?php
session_start();

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

require '../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->connect();

    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $message = 'Email dan password wajib diisi.';
    } else {
        $query = 'SELECT user_id, email, password_hash, role_id, status FROM users WHERE email = ?';
        $stmt = $db->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user) {
            // Cek status akun
            if ($user['status'] == 'pending') {
                $message = 'Akun Anda sedang menunggu persetujuan admin. Silakan coba lagi nanti.';
            } elseif ($user['status'] == 'rejected') {
                $message = 'Akun Anda telah ditolak oleh admin. Silakan hubungi admin untuk informasi lebih lanjut.';
            } else {
                // Verifikasi password
                if (password_verify($password, $user['password_hash'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role_id'] = $user['role_id'];

                    // Redirect based on role_id
                    switch ($user['role_id']) {
                        case 4: // Admin
                            header('Location: ../admin/admin.php');
                            break;
                        case 2: // Vendor
                            header('Location: ../vendor/vendor_dashboard.php');
                            break;
                        case 3: // Driver
                            header('Location: ../driver/driver_dashboard.php');
                            break;
                        default: // Customer (1) or others
                            header('Location: ../user/dashboard.php');
                            break;
                    }
                    exit();
                } else {
                    $message = 'Password salah.';
                }
            }
        } else {
            $message = 'Email tidak ditemukan.';
        }
    }
}

include '../includes/header.php';
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-md mx-auto card card-body">
        <h2 class="text-3xl font-bold text-center brand-text mb-8">Login ke Akun Anda</h2>

        <?php if (!empty($message)): ?>
            <div class="bg-red-900/50 border border-red-700 text-red-300 px-4 py-3 rounded-lg mb-6 text-center">
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-6">
                <label for="email" class="block text-sm font-medium text-gray-300 mb-2">Alamat Email</label>
                <input type="email" id="email" name="email" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                <input type="password" id="password" name="password" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent text-white" required>
            </div>
            <div>
                <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-3 px-4 rounded-lg transition-all duration-300 shadow-md hover:shadow-lg">
                    Login
                </button>
            </div>
        </form>
        <p class="text-center mt-6 text-gray-300">
            Belum punya akun? <a href="register.php" class="font-medium text-yellow-400 hover:text-yellow-300">Daftar di sini</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>