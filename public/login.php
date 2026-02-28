<?php
session_start();

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

require '../config/database.php';

$message = '';
$message_type = 'error';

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
            if ($user['status'] == 'pending') {
                $message = 'Akun Anda sedang menunggu persetujuan admin. Silakan coba lagi nanti.';
            } elseif ($user['status'] == 'rejected') {
                $message = 'Akun Anda telah ditolak oleh admin. Silakan hubungi admin untuk informasi lebih lanjut.';
            } else {
                if (password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role_id'] = $user['role_id'];

                    switch ($user['role_id']) {
                        case 4:
                            header('Location: ../admin/admin.php');
                            break;
                        case 2:
                            header('Location: ../vendor/vendor_dashboard.php');
                            break;
                        case 3:
                            header('Location: ../driver/driver_dashboard.php');
                            break;
                        default:
                            header('Location: ../user/dashboard.php');
                            break;
                    }
                    exit();
                } else {
                    $message = 'Password salah. Silakan coba lagi.';
                }
            }
        } else {
            $message = 'Akun dengan email ini tidak ditemukan.';
        }
    }
}

include '../includes/header.php';
?>

<div style="min-height: calc(100vh - 64px); display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; position: relative; overflow: hidden;">
    <!-- Background decorative elements -->
    <div style="position: absolute; top: -100px; left: -100px; width: 400px; height: 400px; background: radial-gradient(circle, rgba(245,158,11,0.06) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>
    <div style="position: absolute; bottom: -100px; right: -100px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(99,102,241,0.05) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>

    <div style="width: 100%; max-width: 420px; position: relative; z-index: 1;" class="animate-fade-up">
        <!-- Logo/Brand -->
        <div style="text-align: center; margin-bottom: 2rem;">
            <a href="/web-rental/public/index.php" class="brand-text" style="font-size: 1.75rem; text-decoration: none; display: block; margin-bottom: 0.5rem;">
                RENT-ALDRIANO
            </a>
            <p style="color: #64748B; font-size: 0.875rem;">Masuk ke akun Anda untuk melanjutkan</p>
        </div>

        <!-- Card -->
        <div style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.07); border-radius: 20px; padding: 2.5rem; box-shadow: 0 25px 50px rgba(0,0,0,0.4);">
            
            <?php if (!empty($message)): ?>
                <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.25); color: #FCA5A5; padding: 0.875rem 1.125rem; border-radius: 10px; font-size: 0.875rem; display: flex; align-items: center; gap: 0.625rem; margin-bottom: 1.5rem;">
                    <i class="fas fa-exclamation-circle" style="color: #F87171; flex-shrink: 0;"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <!-- Email -->
                <div style="margin-bottom: 1.25rem;">
                    <label class="form-label">Alamat Email</label>
                    <div style="position: relative;">
                        <i class="fas fa-envelope" style="position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.875rem;"></i>
                        <input type="email" id="email" name="email" class="form-input" placeholder="nama@email.com" style="padding-left: 2.5rem;" required>
                    </div>
                </div>

                <!-- Password -->
                <div style="margin-bottom: 1.75rem;">
                    <label class="form-label">Password</label>
                    <div style="position: relative;">
                        <i class="fas fa-lock" style="position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.875rem;"></i>
                        <input type="password" id="password" name="password" class="form-input" placeholder="••••••••" style="padding-left: 2.5rem; padding-right: 2.75rem;" required>
                        <button type="button" onclick="togglePassword('password', this)" style="position: absolute; right: 0.875rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #475569; cursor: pointer; font-size: 0.875rem; padding: 0; line-height: 1;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 0.875rem; font-size: 0.9375rem; border-radius: 10px;">
                    <i class="fas fa-sign-in-alt"></i>
                    Masuk Sekarang
                </button>
            </form>

            <!-- Divider -->
            <div style="display: flex; align-items: center; gap: 1rem; margin: 1.5rem 0;">
                <div style="flex: 1; height: 1px; background: rgba(255,255,255,0.07);"></div>
                <span style="color: #475569; font-size: 0.75rem;">Belum punya akun?</span>
                <div style="flex: 1; height: 1px; background: rgba(255,255,255,0.07);"></div>
            </div>

            <a href="register.php" class="btn-outline" style="width: 100%; justify-content: center; padding: 0.75rem; border-radius: 10px; text-decoration: none; font-size: 0.9rem;">
                <i class="fas fa-user-plus"></i>
                Buat Akun Baru
            </a>
        </div>

        <p style="text-align: center; margin-top: 1.5rem; color: #374151; font-size: 0.75rem;">
            Dengan login, Anda menyetujui <a href="#" style="color: #F59E0B; text-decoration: none;">Syarat & Ketentuan</a> kami.
        </p>
    </div>
</div>

<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}
</script>

<?php include '../includes/footer.php'; ?>