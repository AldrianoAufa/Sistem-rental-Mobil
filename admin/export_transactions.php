<?php

/**
 * Export Transaksi ke CSV
 *
 * Script untuk mengekspor data transaksi ke file CSV tanpa library eksternal
 */

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include '../config/database.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses admin (hanya role 4)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    header('Location: ../public/login.php');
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
    header('Location: ../public/login.php');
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
        b.fine_amount,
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
        v.contact_phone as vendor_phone,
        v.address as vendor_address,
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
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($status_filter != 'all') {
    $transactions = array_filter($transactions, function ($t) use ($status_filter) {
        return $t['booking_status'] == $status_filter;
    });
}

// Filter berdasarkan tanggal jika ada
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

if (!empty($date_from) && !empty($date_to)) {
    $transactions = array_filter($transactions, function ($t) use ($date_from, $date_to) {
        $booking_date = date('Y-m-d', strtotime($t['booking_date']));
        return $booking_date >= $date_from && $booking_date <= $date_to;
    });
}

// Set headers for CSV download
$filename = 'laporan_transaksi_' . date('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Create file pointer connected to output stream
$output = fopen('php://output', 'w');

// Write BOM for UTF-8
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Write title
fputcsv($output, ['LAPORAN TRANSAKSI LENGKAP - RENT-ALDRIANO']);

// Write filter info
$filter_info = 'Filter: Semua Status';
if ($status_filter != 'all') {
    $status_text = ucfirst(str_replace('_', ' ', $status_filter));
    $filter_info = "Filter: Status $status_text";
}
if (!empty($date_from) && !empty($date_to)) {
    $filter_info .= " | Periode: " . date('d/m/Y', strtotime($date_from)) . " - " . date('d/m/Y', strtotime($date_to));
}
fputcsv($output, [$filter_info]);

// Write export date
fputcsv($output, ['Tanggal Export: ' . date('d/m/Y H:i:s')]);

// Write empty line
fputcsv($output, []);

// Write headers
$headers = [
    'No',
    'ID Booking',
    'Tanggal Booking',
    'Customer Email',
    'Role Customer',
    'Mobil',
    'Plat Nomor',
    'Vendor',
    'Driver',
    'Periode Sewa',
    'Durasi (Hari)',
    'Total Harga',
    'Komisi Driver',
    'Denda',
    'Status'
];
fputcsv($output, $headers);

// Write data
$no = 1;
foreach ($transactions as $transaction) {
    // Format status
    $status_text = '';
    switch ($transaction['booking_status']) {
        case 'menunggu_konfirmasi_pembayaran':
            $status_text = 'Menunggu Konfirmasi';
            break;
        case 'menunggu_pembayaran':
            $status_text = 'Menunggu Pembayaran';
            break;
        default:
            $status_text = ucfirst($transaction['booking_status']);
            break;
    }

    $row = [
        $no++,
        '#' . $transaction['booking_id'],
        date('d/m/Y H:i', strtotime($transaction['booking_date'])),
        $transaction['customer_email'],
        $transaction['customer_role'],
        $transaction['brand'] . ' ' . $transaction['model'],
        $transaction['license_plate'],
        $transaction['vendor_name'],
        $transaction['driver_name'] ?: 'Tanpa Driver',
        date('d/m/Y', strtotime($transaction['start_date'])) . ' - ' . date('d/m/Y', strtotime($transaction['end_date'])),
        $transaction['duration_days'],
        $transaction['total_price'],
        $transaction['driver_commission'] ?: 0,
        $transaction['fine_amount'] ?: 0,
        $status_text
    ];

    fputcsv($output, $row);
}

// Write empty line
fputcsv($output, []);

// Write summary section
fputcsv($output, ['RINGKASAN']);
fputcsv($output, ['Total Transaksi', count($transactions)]);

$completed_count = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}));
fputcsv($output, ['Transaksi Selesai', $completed_count]);

$total_revenue = array_sum(array_column(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}), 'total_price'));
fputcsv($output, ['Total Pendapatan', $total_revenue]);

$total_commission = array_sum(array_column(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}), 'driver_commission'));
fputcsv($output, ['Total Komisi Driver', $total_commission]);

$total_fine = array_sum(array_column($transactions, 'fine_amount'));
fputcsv($output, ['Total Denda', $total_fine]);

// Close file pointer
fclose($output);
exit();
