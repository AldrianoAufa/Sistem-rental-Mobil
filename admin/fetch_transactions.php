<?php
session_start();
include '../config/database.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Cek role untuk akses admin (hanya role 4)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mengambil data pengguna untuk cek role
$user_id = $_SESSION['user_id'];
$user_query = "SELECT role_id FROM users WHERE user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user || $user['role_id'] != 4) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

// Ambil data transaksi lengkap (booking + payment)
$transactions_query = "
    SELECT
        b.booking_id,
        b.created_at as booking_date,
        b.start_date,
        b.end_date,
        b.total_price,
        b.driver_commission,
        b.status as booking_status,
        b.payment_proof,
        b.ktp_photo,
        b.payment_deadline,
        b.duration_days,
        u.user_id,
        u.email as customer_email,
        u.created_at as user_registration_date,
        c.car_id,
        c.brand,
        c.model,
        c.license_plate,
        c.harga_harian,
        c.harga_mingguan,
        c.harga_bulanan,
        c.harga_tahunan,
        v.vendor_id,
        v.vendor_name,
        d.driver_id,
        d.driver_name,
        d.driver_phone,
        r.role_name as customer_role
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN roles r ON u.role_id = r.role_id
    JOIN cars c ON b.car_id = c.car_id
    JOIN vendors v ON c.vendor_id = v.vendor_id
    LEFT JOIN drivers d ON b.driver_id = d.driver_id
    ORDER BY b.created_at DESC
";

$transactions_stmt = $db->query($transactions_query);
$transactions = $transactions_stmt->fetch_all(MYSQLI_ASSOC);

// Filter berdasarkan status jika ada
$status_filter = isset($_POST['status']) ? $_POST['status'] : 'all';
if ($status_filter != 'all') {
    $transactions = array_filter($transactions, function ($t) use ($status_filter) {
        return $t['booking_status'] == $status_filter;
    });
}

// Filter berdasarkan tanggal jika ada
$date_from = isset($_POST['date_from']) ? $_POST['date_from'] : '';
$date_to = isset($_POST['date_to']) ? $_POST['date_to'] : '';

if (!empty($date_from) && !empty($date_to)) {
    $transactions = array_filter($transactions, function ($t) use ($date_from, $date_to) {
        $booking_date = date('Y-m-d', strtotime($t['booking_date']));
        return $booking_date >= $date_from && $booking_date <= $date_to;
    });
}

// Hitung statistik transaksi
$total_transactions = count($transactions);
$completed_transactions = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}));
$pending_transactions = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'menunggu_pembayaran';
}));
$cancelled_transactions = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'dibatalkan';
}));

$total_revenue = array_sum(array_column(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}), 'total_price'));
$total_commission = array_sum(array_column(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}), 'driver_commission'));

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'transactions' => array_values($transactions), // Reset array keys
    'stats' => [
        'total_transactions' => $total_transactions,
        'completed_transactions' => $completed_transactions,
        'pending_transactions' => $pending_transactions,
        'cancelled_transactions' => $cancelled_transactions,
        'total_revenue' => $total_revenue,
        'total_commission' => $total_commission
    ]
]);
