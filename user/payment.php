<?php
include '../config/database.php';
// Cek jika pengguna sudah login
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get booking_id from POST, GET, or session
$booking_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // For POST requests, validate CSRF token
    if (isset($_POST['booking_id'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $_SESSION['error_message'] = 'Invalid security token. Please try again.';
            header('Location: dashboard.php');
            exit();
        }
        $booking_id = intval($_POST['booking_id']);
    }
} elseif (isset($_GET['booking_id'])) {
    // For GET requests, no CSRF needed
    $booking_id = intval($_GET['booking_id']);
}
// Finally check session
elseif (isset($_SESSION['redirect_booking_id'])) {
    $booking_id = intval($_SESSION['redirect_booking_id']);
    unset($_SESSION['redirect_booking_id']); // Clear it after use
}

if (!$booking_id) {
    header('Location: dashboard.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Proses upload bukti pembayaran
$errors = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['ktp_photo']) && isset($_FILES['payment_proof'])) {
    // Cek jika file KTP diupload
    if (!isset($_FILES['ktp_photo']) || empty($_FILES['ktp_photo']['name'])) {
        $errors[] = "Silakan pilih file foto KTP.";
    } else {
        // Validasi file KTP
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($_FILES['ktp_photo']['type'], $allowed_types)) {
            $errors[] = "Format file KTP harus JPG, JPEG, atau PNG.";
        }

        if ($_FILES['ktp_photo']['size'] > $max_size) {
            $errors[] = "Ukuran file KTP maksimal 5MB.";
        }
    }

    // Cek jika file bukti pembayaran diupload
    if (!isset($_FILES['payment_proof']) || empty($_FILES['payment_proof']['name'])) {
        $errors[] = "Silakan pilih file bukti pembayaran.";
    } else {
        // Validasi file bukti pembayaran
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($_FILES['payment_proof']['type'], $allowed_types)) {
            $errors[] = "Format file bukti pembayaran harus JPG, JPEG, atau PNG.";
        }

        if ($_FILES['payment_proof']['size'] > $max_size) {
            $errors[] = "Ukuran file bukti pembayaran maksimal 5MB.";
        }
    }

    if (empty($errors)) {
        // Buat folder uploads jika belum ada
        $upload_dir_payment = '../uploads/payment_proofs/';
        $upload_dir_ktp = '../uploads/ktp_photos/';

        if (!is_dir($upload_dir_payment)) {
            if (!mkdir($upload_dir_payment, 0755, true)) {
                $errors[] = "Gagal membuat folder upload bukti pembayaran.";
            }
        }

        if (!is_dir($upload_dir_ktp)) {
            if (!mkdir($upload_dir_ktp, 0755, true)) {
                $errors[] = "Gagal membuat folder upload KTP.";
            }
        }

        if (empty($errors)) {
            // Upload KTP
            $ktp_extension = pathinfo($_FILES['ktp_photo']['name'], PATHINFO_EXTENSION);
            $ktp_file_name = 'ktp_' . $booking_id . '_' . time() . '.' . $ktp_extension;
            $ktp_file_path = $upload_dir_ktp . $ktp_file_name;
            $ktp_db_path = 'uploads/ktp_photos/' . $ktp_file_name;

            // Upload bukti pembayaran
            $payment_extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
            $payment_file_name = 'payment_' . $booking_id . '_' . time() . '.' . $payment_extension;
            $payment_file_path = $upload_dir_payment . $payment_file_name;
            $payment_db_path = 'uploads/payment_proofs/' . $payment_file_name;

            $ktp_uploaded = move_uploaded_file($_FILES['ktp_photo']['tmp_name'], $ktp_file_path);
            $payment_uploaded = move_uploaded_file($_FILES['payment_proof']['tmp_name'], $payment_file_path);

            if ($ktp_uploaded && $payment_uploaded) {
                // Update status booking menjadi menunggu_konfirmasi_pembayaran
                $update_query = "UPDATE bookings SET status = 'menunggu_konfirmasi_pembayaran', payment_proof = ?, ktp_photo = ? WHERE booking_id = ?";
                $update_stmt = $db->prepare($update_query);
                if (!$update_stmt) {
                    $errors[] = "Database error: " . $db->error;
                } else {
                    $update_stmt->bind_param('ssi', $payment_db_path, $ktp_db_path, $booking_id);
                    if ($update_stmt->execute()) {
                        if ($update_stmt->affected_rows > 0) {
                            $_SESSION['payment_success'] = "Bukti pembayaran dan foto KTP berhasil diupload. Menunggu konfirmasi admin.";
                            header('Location: dashboard.php');
                            exit();
                        } else {
                            $errors[] = "Gagal menyimpan data pembayaran. Tidak ada baris yang terpengaruh.";
                        }
                    } else {
                        $errors[] = "Gagal mengeksekusi query: " . $update_stmt->error;
                    }
                    $update_stmt->close();
                }
            } else {
                $errors[] = "Gagal mengupload file.";
                if (!$ktp_uploaded) {
                    $errors[] = "Error upload KTP: " . $_FILES['ktp_photo']['error'];
                }
                if (!$payment_uploaded) {
                    $errors[] = "Error upload bukti pembayaran: " . $_FILES['payment_proof']['error'];
                }
            }
        }
    }
}

include '../includes/header.php';

// Ambil detail booking
try {
    $booking_query = "
        SELECT b.*, c.brand, c.model, c.image_url, c.license_plate, d.driver_name, d.driver_phone, v.vendor_name
        FROM bookings b
        JOIN cars c ON b.car_id = c.car_id
        LEFT JOIN drivers d ON b.driver_id = d.driver_id
        JOIN vendors v ON c.vendor_id = v.vendor_id
        WHERE b.booking_id = ? AND b.user_id = ?
    ";

    $booking_stmt = $db->prepare($booking_query);
    if (!$booking_stmt) {
        throw new Exception("Prepare failed: " . $db->error);
    }

    $booking_stmt->bind_param('ii', $booking_id, $_SESSION['user_id']);
    $booking_stmt->execute();
    $result_booking = $booking_stmt->get_result();
    $booking = $result_booking->fetch_assoc();

    if (!$booking) {
        // Log the error for debugging
        error_log("No booking found for ID: " . $booking_id . " and user ID: " . $_SESSION['user_id']);
        header('Location: dashboard.php?error=booking_not_found');
        exit();
    }
} catch (Exception $e) {
    // Log the detailed error
    error_log("Error loading booking details: " . $e->getMessage());
    die("Error loading booking details: " . $e->getMessage());
}

// Cek status booking, izinkan yang menunggu_pembayaran atau menunggu_konfirmasi_pembayaran
if (!in_array($booking['status'], ['menunggu_pembayaran', 'menunggu_konfirmasi_pembayaran'])) {
    header('Location: dashboard.php');
    exit();
}

// Cek apakah booking sudah expired
if ($booking['status'] == 'menunggu_pembayaran' && $booking['payment_deadline']) {
    $deadline = strtotime($booking['payment_deadline']);
    $now = time();
    if ($now > $deadline) {
        // Update status menjadi dibatalkan
        $update_query = "UPDATE bookings SET status = 'dibatalkan' WHERE booking_id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bind_param('i', $booking_id);
        $update_stmt->execute();

        $_SESSION['error_message'] = "Waktu pembayaran telah habis. Booking telah dibatalkan.";
        header('Location: dashboard.php');
        exit();
    }
}

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];

    // Cek jika file KTP diupload
    if (!isset($_FILES['ktp_photo']) || empty($_FILES['ktp_photo']['name'])) {
        $errors[] = "Silakan pilih file foto KTP.";
    } else {
        // Validasi file KTP
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($_FILES['ktp_photo']['type'], $allowed_types)) {
            $errors[] = "Format file KTP harus JPG, JPEG, atau PNG.";
        }

        if ($_FILES['ktp_photo']['size'] > $max_size) {
            $errors[] = "Ukuran file KTP maksimal 5MB.";
        }
    }

    // Cek jika file bukti pembayaran diupload
    if (!isset($_FILES['payment_proof']) || empty($_FILES['payment_proof']['name'])) {
        $errors[] = "Silakan pilih file bukti pembayaran.";
    } else {
        // Validasi file bukti pembayaran
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($_FILES['payment_proof']['type'], $allowed_types)) {
            $errors[] = "Format file bukti pembayaran harus JPG, JPEG, atau PNG.";
        }

        if ($_FILES['payment_proof']['size'] > $max_size) {
            $errors[] = "Ukuran file bukti pembayaran maksimal 5MB.";
        }
    }

    if (empty($errors)) {
        // Buat folder uploads jika belum ada
        $upload_dir_payment = '../uploads/payment_proofs/';
        $upload_dir_ktp = '../uploads/ktp_photos/';

        if (!is_dir($upload_dir_payment)) {
            if (!mkdir($upload_dir_payment, 0755, true)) {
                $errors[] = "Gagal membuat folder upload bukti pembayaran.";
            }
        }

        if (!is_dir($upload_dir_ktp)) {
            if (!mkdir($upload_dir_ktp, 0755, true)) {
                $errors[] = "Gagal membuat folder upload KTP.";
            }
        }

        if (empty($errors)) {
            // Upload KTP
            $ktp_extension = pathinfo($_FILES['ktp_photo']['name'], PATHINFO_EXTENSION);
            $ktp_file_name = 'ktp_' . $booking_id . '_' . time() . '.' . $ktp_extension;
            $ktp_file_path = $upload_dir_ktp . $ktp_file_name;
            $ktp_db_path = 'uploads/ktp_photos/' . $ktp_file_name;

            // Upload bukti pembayaran
            $payment_extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
            $payment_file_name = 'payment_' . $booking_id . '_' . time() . '.' . $payment_extension;
            $payment_file_path = $upload_dir_payment . $payment_file_name;
            $payment_db_path = 'uploads/payment_proofs/' . $payment_file_name;

            $ktp_uploaded = move_uploaded_file($_FILES['ktp_photo']['tmp_name'], $ktp_file_path);
            $payment_uploaded = move_uploaded_file($_FILES['payment_proof']['tmp_name'], $payment_file_path);

            if ($ktp_uploaded && $payment_uploaded) {
                // Update status booking menjadi menunggu_konfirmasi_pembayaran
                $update_query = "UPDATE bookings SET status = 'menunggu_konfirmasi_pembayaran', payment_proof = ?, ktp_photo = ? WHERE booking_id = ?";
                $update_stmt = $db->prepare($update_query);
                if (!$update_stmt) {
                    $errors[] = "Database error: " . $db->error;
                } else {
                    $update_stmt->bind_param('ssi', $payment_db_path, $ktp_db_path, $booking_id);
                    if ($update_stmt->execute()) {
                        if ($update_stmt->affected_rows > 0) {
                            $_SESSION['payment_success'] = "Bukti pembayaran dan foto KTP berhasil diupload. Menunggu konfirmasi admin.";
                            header('Location: dashboard.php');
                            exit();
                        } else {
                            $errors[] = "Gagal menyimpan data pembayaran. Tidak ada baris yang terpengaruh.";
                        }
                    } else {
                        $errors[] = "Gagal mengeksekusi query: " . $update_stmt->error;
                    }
                    $update_stmt->close();
                }
            } else {
                $errors[] = "Gagal mengupload file.";
                if (!$ktp_uploaded) {
                    $errors[] = "Error upload KTP: " . $_FILES['ktp_photo']['error'];
                }
                if (!$payment_uploaded) {
                    $errors[] = "Error upload bukti pembayaran: " . $_FILES['payment_proof']['error'];
                }
            }
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <?php if (isset($_SESSION['booking_success'])): ?>
        <div class="bg-green-900/50 border border-green-700 text-green-300 px-4 py-3 rounded-lg relative mb-8" role="alert">
            <strong class="font-bold">Berhasil!</strong>
            <span class="block sm:inline"><?php echo $_SESSION['booking_success']; ?></span>
        </div>
        <?php unset($_SESSION['booking_success']); // Hapus pesan setelah ditampilkan
        ?>
    <?php endif; ?>

    <h1 class="text-3xl font-bold brand-text mb-8">Pembayaran Pemesanan</h1>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Detail Pemesanan -->
        <div class="card card-body">
            <h2 class="text-xl font-bold text-white mb-4">Detail Pemesanan</h2>
            <div class="space-y-4">
                <div class="flex items-center space-x-4">
                    <img src="/web-rental/<?php echo htmlspecialchars($booking['image_url']); ?>" alt="Car Image" class="w-24 h-24 object-cover rounded">
                    <div>
                        <h3 class="text-lg font-bold text-white"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></h3>
                        <p class="text-gray-300"><?php echo htmlspecialchars($booking['license_plate']); ?></p>
                        <p class="text-gray-300">Vendor: <?php echo htmlspecialchars($booking['vendor_name']); ?></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-400">Tanggal Mulai:</span>
                        <p class="text-white"><?php echo date('d/m/Y', strtotime($booking['start_date'])); ?></p>
                    </div>
                    <div>
                        <span class="text-gray-400">Tanggal Selesai:</span>
                        <p class="text-white"><?php echo date('d/m/Y', strtotime($booking['end_date'])); ?></p>
                    </div>
                    <?php if ($booking['driver_name']): ?>
                        <div class="col-span-2">
                            <span class="text-gray-400">Sopir:</span>
                            <p class="text-white"><?php echo htmlspecialchars($booking['driver_name']); ?> (<?php echo htmlspecialchars($booking['driver_phone']); ?>)</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="pt-4 border-t border-gray-600">
                    <p class="text-lg text-white">Total Pembayaran: <span class="text-yellow-400 font-bold">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></span></p>
                </div>
            </div>
        </div>

        <!-- Form Upload Bukti Pembayaran -->
        <div class="card card-body">
            <h2 class="text-xl font-bold text-white mb-4">Upload Bukti Pembayaran</h2>

            <?php if (!empty($errors)): ?>
                <div class="mb-4 p-4 bg-red-900/50 border border-red-700 rounded">
                    <ul class="text-red-300">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="mb-6">
                <div class="bg-gray-800 p-4 rounded-lg mb-4 border border-gray-600">
                    <h3 class="text-lg font-bold text-yellow-400 mb-2">Informasi Pembayaran BCA</h3>
                    <div class="space-y-2 text-sm text-gray-300">
                        <p><strong>Bank:</strong> BCA</p>
                        <p><strong>No. Rekening:</strong> 1234567890</p>
                        <p><strong>Atas Nama:</strong> PT. Rental Aldo</p>
                        <p><strong>Nominal:</strong> Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></p>
                    </div>
                </div>
                <div class="bg-gray-800 p-4 rounded-lg mb-4 border border-gray-600">
                    <h3 class="text-lg font-bold text-yellow-400 mb-2">Informasi Pembayaran BRI</h3>
                    <div class="space-y-2 text-sm text-gray-300">
                        <p><strong>Bank:</strong> BRI</p>
                        <p><strong>No. Rekening:</strong> 73409827509</p>
                        <p><strong>Atas Nama:</strong> PT. Rental Aldo</p>
                        <p><strong>Nominal:</strong> Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></p>
                    </div>
                </div>
                <div class="bg-gray-800 p-4 rounded-lg mb-4 border border-gray-600">
                    <h3 class="text-lg font-bold text-yellow-400 mb-2">Informasi Pembayaran DANA</h3>
                    <div class="space-y-2 text-sm text-gray-300">
                        <p><strong>Bank:</strong> DANA</p>
                        <p><strong>No. Rekening:</strong> 123456709890</p>
                        <p><strong>Atas Nama:</strong> PT. Rental Aldo</p>
                        <p><strong>Nominal:</strong> Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></p>
                    </div>
                </div>

                <div class="bg-yellow-900/50 border border-yellow-700 p-4 rounded-lg mb-4">
                    <p class="text-yellow-300 text-sm">
                        <strong>Penting:</strong> Pastikan transfer sesuai nominal dan upload bukti pembayaran yang jelas. Admin akan memverifikasi pembayaran dalam 1x24 jam.
                    </p>
                    <?php if ($booking['status'] == 'menunggu_pembayaran' && $booking['payment_deadline']): ?>
                        <p class="text-red-300 text-sm mt-2">
                            <strong>⚠️ Waktu Pembayaran Terbatas:</strong>
                            <?php
                            $deadline = strtotime($booking['payment_deadline']);
                            $now = time();
                            $remaining = $deadline - $now;

                            if ($remaining > 0) {
                                $minutes = floor($remaining / 60);
                                $seconds = $remaining % 60;
                                echo "Sisa waktu: <span class='font-bold' id='payment-countdown'>{$minutes} menit {$seconds} detik</span>";
                                echo "<script>
                                    setInterval(function() {
                                        var deadline = new Date('" . date('c', $deadline) . "').getTime();
                                        var now = new Date().getTime();
                                        var remaining = deadline - now;

                                        if (remaining > 0) {
                                            var minutes = Math.floor(remaining / (1000 * 60));
                                            var seconds = Math.floor((remaining % (1000 * 60)) / 1000);
                                            document.getElementById('payment-countdown').innerHTML = minutes + ' menit ' + seconds + ' detik';
                                        } else {
                                            document.getElementById('payment-countdown').innerHTML = 'Waktu Habis';
                                            alert('Waktu pembayaran telah habis. Halaman akan di-refresh.');
                                            location.reload();
                                        }
                                    }, 1000);
                                </script>";
                            } else {
                                echo "<span class='font-bold'>Waktu pembayaran telah habis!</span>";
                            }
                            ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <!-- Include booking_id so POST requests carry the booking identifier -->
                <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking_id); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-4">
                    <label for="ktp_photo" class="block text-gray-300 mb-2">Upload Foto KTP <span class="text-red-400">*</span></label>
                    <input type="file" id="ktp_photo" name="ktp_photo" accept="image/*" required class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent">
                    <p class="text-gray-300 text-sm mt-1">Format: JPG, PNG, JPEG. Maksimal 5MB. Wajib diisi.</p>
                </div>

                <div class="mb-4">
                    <label for="payment_proof" class="block text-gray-300 mb-2">Upload Bukti Pembayaran <span class="text-red-400">*</span></label>
                    <input type="file" id="payment_proof" name="payment_proof" accept="image/*" required class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent">
                    <p class="text-gray-300 text-sm mt-1">Format: JPG, PNG, JPEG. Maksimal 5MB. Wajib diisi.</p>
                </div>

                <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded shadow-md">
                    Upload Bukti Pembayaran
                </button>
            </form>

            <div class="mt-4 text-center">
                <a href="dashboard.php" class="text-yellow-400 hover:text-yellow-300">Kembali ke Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>