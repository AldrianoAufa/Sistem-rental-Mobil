<?php
session_start();

require '../config/database.php';

$message = '';
$message_type = 'error';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->connect();

    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role_id = filter_input(INPUT_POST, 'role_id', FILTER_SANITIZE_NUMBER_INT);

    $vendor_name = filter_input(INPUT_POST, 'vendor_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $contact_phone = filter_input(INPUT_POST, 'contact_phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $driver_name = filter_input(INPUT_POST, 'driver_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $driver_phone = filter_input(INPUT_POST, 'driver_phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    if (empty($email) || empty($password) || empty($role_id)) {
        $message = 'Semua field wajib diisi.';
    } elseif ($role_id == 1 && empty($username)) {
        $message = 'Username wajib diisi untuk pendaftaran sebagai penyewa.';
    } elseif ($password !== $confirm_password) {
        $message = 'Konfirmasi password tidak cocok.';
    } else {
        if ($role_id == 2) {
            if (empty($vendor_name) || empty($contact_phone) || empty($address)) {
                $message = 'Untuk pendaftaran vendor, nama vendor, nomor telepon, dan alamat wajib diisi.';
            }
        }
        if ($role_id == 3) {
            if (empty($driver_name) || empty($driver_phone)) {
                $message = 'Untuk pendaftaran driver, nama sopir dan nomor telepon wajib diisi.';
            }
        }

        if (empty($message)) {
            $query = 'SELECT user_id FROM users WHERE email = ?';
            $stmt = $db->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->fetch();

            if ($user) {
                $message = 'Email sudah terdaftar. Silakan gunakan email lain.';
            } else {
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
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);
                    $status = ($role_id == 1 || $role_id == 4) ? 'approved' : 'pending';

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

                    if ($stmt->affected_rows > 0) {
                        $last_user_id = $db->insert_id;

                        if ($role_id == 2) {
                            $query_vendor = 'INSERT INTO vendors (user_id, vendor_name, contact_phone, address, status) VALUES (?, ?, ?, ?, "pending")';
                            $stmt_vendor = $db->prepare($query_vendor);
                            $stmt_vendor->bind_param("isss", $last_user_id, $vendor_name, $contact_phone, $address);
                            $stmt_vendor->execute();
                        }

                        if ($role_id == 3) {
                            $query_driver = 'INSERT INTO drivers (driver_id, driver_name, driver_phone, driver_status) VALUES (?, ?, ?, "pending")';
                            $stmt_driver = $db->prepare($query_driver);
                            $stmt_driver->bind_param("iss", $last_user_id, $driver_name, $driver_phone);
                            $stmt_driver->execute();
                        }

                        if ($role_id == 1 || $role_id == 4) {
                            $message = 'Registrasi berhasil! Silakan login untuk melanjutkan.';
                            $message_type = 'success';
                        } else {
                            $message = 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan admin.';
                            $message_type = 'success';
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

<div style="min-height: calc(100vh - 64px); display: flex; align-items: flex-start; justify-content: center; padding: 2rem 1rem; position: relative; overflow: hidden;">
    <!-- Background decorations -->
    <div style="position: fixed; top: -150px; right: -150px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(245,158,11,0.05) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>
    <div style="position: fixed; bottom: -100px; left: -100px; width: 400px; height: 400px; background: radial-gradient(circle, rgba(99,102,241,0.04) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>

    <div style="width: 100%; max-width: 500px; position: relative; z-index: 1;" class="animate-fade-up">
        <!-- Header -->
        <div style="text-align: center; margin-bottom: 2rem;">
            <a href="/web-rental/public/index.php" class="brand-text" style="font-size: 1.75rem; text-decoration: none; display: block; margin-bottom: 0.5rem;">
                RENT-ALDRIANO
            </a>
            <p style="color: #64748B; font-size: 0.875rem;">Buat akun dan mulai perjalanan Anda</p>
        </div>

        <!-- Card -->
        <div style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.07); border-radius: 20px; padding: 2.5rem; box-shadow: 0 25px 50px rgba(0,0,0,0.4);">

            <?php if (!empty($message)): ?>
                <?php if ($message_type === 'success'): ?>
                    <div style="background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.25); color: #86EFAC; padding: 0.875rem 1.125rem; border-radius: 10px; font-size: 0.875rem; display: flex; align-items: center; gap: 0.625rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-check-circle" style="color: #4ADE80; flex-shrink: 0;"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php else: ?>
                    <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.25); color: #FCA5A5; padding: 0.875rem 1.125rem; border-radius: 10px; font-size: 0.875rem; display: flex; align-items: center; gap: 0.625rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-exclamation-circle" style="color: #F87171; flex-shrink: 0;"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <form action="register.php" method="POST" id="register-form">
                <!-- Role Selection (shown first for UX) -->
                <div style="margin-bottom: 1.5rem;">
                    <label class="form-label">Saya mendaftar sebagai</label>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.625rem;">
                        <label class="role-card" for="role-customer" style="display: flex; flex-direction: column; align-items: center; gap: 0.375rem; padding: 0.875rem 0.5rem; border: 1.5px solid rgba(255,255,255,0.08); border-radius: 10px; cursor: pointer; transition: all 0.2s; text-align: center;">
                            <input type="radio" name="role_id" id="role-customer" value="1" style="display: none;" onchange="toggleRoleFields()" required>
                            <i class="fas fa-user" style="font-size: 1.25rem; color: #94A3B8;"></i>
                            <span style="color: #94A3B8; font-size: 0.75rem; font-weight: 600;">Penyewa</span>
                        </label>
                        <label class="role-card" for="role-vendor" style="display: flex; flex-direction: column; align-items: center; gap: 0.375rem; padding: 0.875rem 0.5rem; border: 1.5px solid rgba(255,255,255,0.08); border-radius: 10px; cursor: pointer; transition: all 0.2s; text-align: center;">
                            <input type="radio" name="role_id" id="role-vendor" value="2" style="display: none;" onchange="toggleRoleFields()">
                            <i class="fas fa-building" style="font-size: 1.25rem; color: #94A3B8;"></i>
                            <span style="color: #94A3B8; font-size: 0.75rem; font-weight: 600;">Vendor</span>
                        </label>
                        <label class="role-card" for="role-driver" style="display: flex; flex-direction: column; align-items: center; gap: 0.375rem; padding: 0.875rem 0.5rem; border: 1.5px solid rgba(255,255,255,0.08); border-radius: 10px; cursor: pointer; transition: all 0.2s; text-align: center;">
                            <input type="radio" name="role_id" id="role-driver" value="3" style="display: none;" onchange="toggleRoleFields()">
                            <i class="fas fa-id-card" style="font-size: 1.25rem; color: #94A3B8;"></i>
                            <span style="color: #94A3B8; font-size: 0.75rem; font-weight: 600;">Sopir</span>
                        </label>
                    </div>
                </div>

                <!-- Username (Customer only) -->
                <div id="username-field" style="display: none; margin-bottom: 1.25rem;">
                    <label class="form-label">Username</label>
                    <div style="position: relative;">
                        <i class="fas fa-at" style="position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.875rem;"></i>
                        <input type="text" id="username" name="username" class="form-input" placeholder="username_anda" style="padding-left: 2.5rem;">
                    </div>
                </div>

                <!-- Email -->
                <div style="margin-bottom: 1.25rem;">
                    <label class="form-label">Alamat Email</label>
                    <div style="position: relative;">
                        <i class="fas fa-envelope" style="position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.875rem;"></i>
                        <input type="email" id="email" name="email" class="form-input" placeholder="nama@email.com" style="padding-left: 2.5rem;" required>
                    </div>
                </div>

                <!-- Password -->
                <div style="margin-bottom: 1.25rem;">
                    <label class="form-label">Password</label>
                    <div style="position: relative;">
                        <i class="fas fa-lock" style="position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.875rem;"></i>
                        <input type="password" id="password" name="password" class="form-input" placeholder="Min. 8 karakter" style="padding-left: 2.5rem; padding-right: 2.75rem;" required>
                        <button type="button" onclick="togglePassword('password', this)" style="position: absolute; right: 0.875rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #475569; cursor: pointer; font-size: 0.875rem; padding: 0;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div style="margin-bottom: 1.25rem;">
                    <label class="form-label">Konfirmasi Password</label>
                    <div style="position: relative;">
                        <i class="fas fa-lock" style="position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.875rem;"></i>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Ulangi password" style="padding-left: 2.5rem;" required>
                    </div>
                </div>

                <!-- Vendor Fields -->
                <div id="vendor-fields" style="display: none;">
                    <div style="background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.15); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                        <p style="color: #F59E0B; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 1rem;">
                            <i class="fas fa-building mr-1"></i> Informasi Vendor
                        </p>
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <div>
                                <label class="form-label">Nama Vendor</label>
                                <input type="text" id="vendor_name" name="vendor_name" class="form-input" placeholder="Nama usaha rental Anda">
                            </div>
                            <div>
                                <label class="form-label">Nomor Telepon</label>
                                <input type="text" id="contact_phone" name="contact_phone" class="form-input" placeholder="08xxxxxxxxxx">
                            </div>
                            <div>
                                <label class="form-label">Alamat</label>
                                <textarea id="address" name="address" rows="2" class="form-input" placeholder="Alamat lengkap usaha Anda" style="resize: none;"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Driver Fields -->
                <div id="driver-fields" style="display: none;">
                    <div style="background: rgba(99,102,241,0.05); border: 1px solid rgba(99,102,241,0.15); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                        <p style="color: #818CF8; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 1rem;">
                            <i class="fas fa-id-card mr-1"></i> Informasi Sopir
                        </p>
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <div>
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" id="driver_name" name="driver_name" class="form-input" placeholder="Nama lengkap Anda">
                            </div>
                            <div>
                                <label class="form-label">Nomor Telepon</label>
                                <input type="text" id="driver_phone" name="driver_phone" class="form-input" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 0.875rem; font-size: 0.9375rem; border-radius: 10px; margin-top: 0.5rem;">
                    <i class="fas fa-user-plus"></i>
                    Buat Akun
                </button>
            </form>

            <!-- Divider -->
            <div style="display: flex; align-items: center; gap: 1rem; margin: 1.5rem 0;">
                <div style="flex: 1; height: 1px; background: rgba(255,255,255,0.07);"></div>
                <span style="color: #475569; font-size: 0.75rem;">Sudah punya akun?</span>
                <div style="flex: 1; height: 1px; background: rgba(255,255,255,0.07);"></div>
            </div>

            <a href="login.php" class="btn-outline" style="width: 100%; justify-content: center; padding: 0.75rem; border-radius: 10px; text-decoration: none; font-size: 0.9rem;">
                <i class="fas fa-sign-in-alt"></i>
                Login ke Akun
            </a>
        </div>
    </div>
</div>

<style>
.role-card input[type="radio"]:checked + * + * {
    color: #F59E0B;
}
.role-card:has(input:checked) {
    border-color: rgba(245,158,11,0.6) !important;
    background: rgba(245,158,11,0.08);
}
.role-card:has(input:checked) i,
.role-card:has(input:checked) span {
    color: #F59E0B !important;
}
.role-card:hover {
    border-color: rgba(245,158,11,0.3) !important;
}
</style>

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

function toggleRoleFields() {
    const selectedRole = document.querySelector('input[name="role_id"]:checked')?.value;

    const usernameField = document.getElementById('username-field');
    const usernameInput = document.getElementById('username');
    const vendorFields = document.getElementById('vendor-fields');
    const driverFields = document.getElementById('driver-fields');
    
    const vendorInputs = vendorFields.querySelectorAll('input, textarea');
    const driverInputs = driverFields.querySelectorAll('input');

    // Reset all
    usernameField.style.display = 'none';
    usernameInput.required = false;
    vendorFields.style.display = 'none';
    driverFields.style.display = 'none';
    vendorInputs.forEach(i => i.required = false);
    driverInputs.forEach(i => i.required = false);

    if (selectedRole === '1') {
        usernameField.style.display = 'block';
        usernameInput.required = true;
    } else if (selectedRole === '2') {
        vendorFields.style.display = 'block';
        vendorInputs.forEach(i => i.required = true);
    } else if (selectedRole === '3') {
        driverFields.style.display = 'block';
        driverInputs.forEach(i => i.required = true);
    }
}
</script>

<?php include '../includes/footer.php'; ?>