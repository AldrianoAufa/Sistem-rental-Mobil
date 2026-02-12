<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include '../config/database.php';

// Cek jika pengguna sudah login dan role admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    header('Location: ../public/login.php');
    exit();
}

// Cek jika request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_bookings.php');
    exit();
}

$booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
$rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';

if ($booking_id <= 0) {
    header('Location: admin_bookings.php');
    exit();
}

if (empty($rejection_reason)) {
    $_SESSION['error_message'] = "Alasan penolakan harus diisi.";
    header('Location: admin_bookings.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

try {
    // Update status booking menjadi dibatalkan dan simpan alasan penolakan
    $update_query = "UPDATE bookings SET status = 'dibatalkan', rejection_reason = ? WHERE booking_id = ?";
    $stmt = $db->prepare($update_query);
    $stmt->bind_param('si', $rejection_reason, $booking_id);
    $stmt->execute();

    $_SESSION['success_message'] = "Pembayaran berhasil direject. Booking telah dibatalkan.";
    header('Location: admin_bookings.php');
    exit();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Gagal reject pembayaran: " . $e->getMessage();
    header('Location: admin_bookings.php');
    exit();
}
