<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../config/database.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Pastikan hanya customer (role_id == 1) yang bisa membuat booking
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    // Redirect ke dashboard yang sesuai jika bukan customer
    switch ($_SESSION['role_id'] ?? null) {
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
            header('Location: ../public/login.php');
            break;
    }
    exit();
}

// Cek jika request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mengambil data dari form
$user_id = $_SESSION['user_id'];
$car_id = isset($_POST['car_id']) ? intval($_POST['car_id']) : 0;
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';
$rental_period = isset($_POST['rental_period']) ? $_POST['rental_period'] : '';
$jumlah_periode = isset($_POST['jumlah_periode']) ? intval($_POST['jumlah_periode']) : 0;
$with_driver = isset($_POST['with_driver']) ? 1 : 0;
$driver_id = isset($_POST['driver_id']) ? intval($_POST['driver_id']) : null;
$harga_harian = isset($_POST['harga_harian']) ? floatval($_POST['harga_harian']) : 0;
$harga_mingguan = isset($_POST['harga_mingguan']) ? floatval($_POST['harga_mingguan']) : 0;
$harga_bulanan = isset($_POST['harga_bulanan']) ? floatval($_POST['harga_bulanan']) : 0;
$harga_tahunan = isset($_POST['harga_tahunan']) ? floatval($_POST['harga_tahunan']) : 0;

// Data tambahan untuk driver
$pickup_time = isset($_POST['pickup_time']) ? $_POST['pickup_time'] : null;
$pickup_location_manual = isset($_POST['pickup_location']) ? trim($_POST['pickup_location']) : null;
$dropoff_location_manual = isset($_POST['dropoff_location']) ? trim($_POST['dropoff_location']) : null;
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : null;

// Validasi data
if ($car_id <= 0 || empty($start_date) || empty($end_date) || empty($rental_period) || $jumlah_periode <= 0) {
    die('Data pemesanan tidak valid.');
}

// Validasi tanggal
$start = new DateTime($start_date);
$end = new DateTime($end_date);
$now = new DateTime(); // Waktu sekarang

// Pastikan tanggal mulai tidak di masa lalu (izinkan hari ini)
if ($start->format('Y-m-d') < $now->format('Y-m-d')) {
    die('Tanggal mulai tidak boleh di masa lalu.');
}

if ($start >= $end) {
    die('Tanggal selesai harus setelah tanggal mulai.');
}

// Hitung durasi sewa dalam hari
$interval = $start->diff($end);
$days_diff = $interval->days;

// Validasi berdasarkan periode yang dipilih
switch ($rental_period) {
    case 'daily':
        if ($days_diff < $jumlah_periode) {
            die('Durasi sewa tidak sesuai dengan jumlah hari yang dipilih.');
        }
        break;
    case 'weekly':
        $expected_days = $jumlah_periode * 7;
        if ($days_diff < $expected_days) {
            die('Durasi sewa tidak sesuai dengan jumlah minggu yang dipilih.');
        }
        break;
    case 'monthly':
        $expected_days = $jumlah_periode * 30; // Perkiraan 30 hari per bulan
        if ($days_diff < $expected_days) {
            die('Durasi sewa tidak sesuai dengan jumlah bulan yang dipilih.');
        }
        break;
    case 'yearly':
        $expected_days = $jumlah_periode * 365; // Perkiraan 365 hari per tahun
        if ($days_diff < $expected_days) {
            die('Durasi sewa tidak sesuai dengan jumlah tahun yang dipilih.');
        }
        break;
}

// Hitung base price berdasarkan periode dan durasi aktual
switch ($rental_period) {
    case 'daily':
        $base_price = $harga_harian * $days_diff; // Gunakan hari aktual
        break;
    case 'weekly':
        $weeks = ceil($days_diff / 7); // Hitung minggu aktual
        $base_price = $harga_mingguan * $weeks;
        break;
    case 'monthly':
        $months = ceil($days_diff / 30); // Hitung bulan aktual
        $base_price = $harga_bulanan * $months;
        break;
    case 'yearly':
        $years = ceil($days_diff / 365); // Hitung tahun aktual
        $base_price = $harga_tahunan * $years;
        break;
    default:
        $base_price = 0;
}

// Tambah biaya sopir jika dipilih (biaya per hari)
$driver_fee_per_day = 500000;
$driver_fee = $with_driver ? $driver_fee_per_day * $days_diff : 0;
$total_price = $base_price + $driver_fee;

// Hitung komisi driver (15% dari biaya driver)
$driver_commission = $with_driver ? $driver_fee * 0.15 : 0;

// Validasi sopir jika dipilih
if ($with_driver) {
    if (!$driver_id) {
        die('Silakan pilih sopir.');
    }
    // Verifikasi sopir tersedia
    $check_driver = "SELECT driver_id FROM drivers WHERE driver_id = ? AND driver_status = 'available'";
    $stmt_check = $db->prepare($check_driver);
    $stmt_check->bind_param('i', $driver_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if (!$result_check->fetch_assoc()) {
        die('Sopir yang dipilih tidak tersedia.');
    }
} else {
    $driver_id = null;
}

// Cek ketersediaan mobil untuk mencegah double booking
$check_car = "
    SELECT COUNT(*) as count FROM bookings
    WHERE car_id = ?
    AND status NOT IN ('dibatalkan', 'rejected', 'selesai', 'returned')
    AND (
        (start_date <= ? AND end_date >= ?) OR
        (start_date <= ? AND end_date >= ?) OR
        (start_date >= ? AND end_date <= ?)
    )
";
$stmt_check_car = $db->prepare($check_car);
$stmt_check_car->bind_param('issssss', $car_id, $start_date, $start_date, $end_date, $end_date, $start_date, $end_date);
$stmt_check_car->execute();
$result_check_car = $stmt_check_car->get_result();
$result = $result_check_car->fetch_assoc();

if ($result['count'] > 0) {
    $_SESSION['booking_error'] = 'Mobil tidak tersedia untuk tanggal yang dipilih. Silakan pilih tanggal lain atau lihat jadwal booking yang tersedia.';
    header('Location: booking.php?car_id=' . $car_id);
    exit();
}

// Mulai transaksi
$db->begin_transaction();

try {
    // 1. Masukkan data ke tabel bookings
    $created_at = date('Y-m-d H:i:s'); // Waktu realtime saat booking dibuat
    $payment_deadline = date('Y-m-d H:i:s', strtotime($created_at . ' +30 minutes')); // Set payment deadline 30 minutes from creation

    $query_booking = "
        INSERT INTO bookings (user_id, car_id, driver_id, start_date, end_date, total_price, driver_commission, pickup_time, pickup_location_manual, dropoff_location_manual, notes, duration_days, status, created_at, payment_deadline)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_pembayaran', ?, ?)
    ";
    $stmt_booking = $db->prepare($query_booking);
    if (!$stmt_booking) {
        $db->rollback();
        error_log('Prepare failed: ' . $db->error);
        die('Error preparing booking query.');
    }

    // Correct types for 14 placeholders (status is hard-coded in query)
    $types = 'iiissddssssiss';
    $bind = $stmt_booking->bind_param(
        $types,
        $user_id,
        $car_id,
        $driver_id,
        $start_date,
        $end_date,
        $total_price,
        $driver_commission,
        $pickup_time,
        $pickup_location_manual,
        $dropoff_location_manual,
        $notes,
        $days_diff,
        $created_at,
        $payment_deadline
    );

    if ($bind === false) {
        $db->rollback();
        error_log('Bind failed: ' . $stmt_booking->error);
        die('Error binding booking parameters.');
    }

    if (!$stmt_booking->execute()) {
        $db->rollback();
        error_log('Execute failed: ' . $stmt_booking->error);
        die('Error executing booking insert.');
    }

    // Update driver status to 'on_duty' if driver is assigned
    if ($with_driver && $driver_id) {
        $update_driver = "UPDATE drivers SET driver_status = 'on_duty' WHERE driver_id = ?";
        $stmt_update_driver = $db->prepare($update_driver);
        $stmt_update_driver->bind_param('i', $driver_id);
        $stmt_update_driver->execute();
    }

    // Commit transaksi
    $db->commit();

    // Set success message and redirect ke halaman pembayaran
    $_SESSION['booking_success'] = "Pemesanan berhasil dibuat. Silakan lakukan pembayaran.";
    $booking_id = $db->insert_id;
    $_SESSION['booking_id'] = $booking_id;

    // Redirect directly to payment page so user can pay immediately
    header('Location: payment.php?booking_id=' . $booking_id);
    exit();
} catch (Exception $e) {
    // Rollback jika terjadi error
    $db->rollback();
    die("Error saat memproses pemesanan: " . $e->getMessage());
}
