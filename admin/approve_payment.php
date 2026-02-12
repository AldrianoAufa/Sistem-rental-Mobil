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

if ($booking_id <= 0) {
    header('Location: admin_bookings.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mulai transaksi
$db->begin_transaction();

try {
    // Ambil data booking untuk set return deadline
    $booking_data_query = "SELECT end_date FROM bookings WHERE booking_id = ?";
    $stmt_booking_data = $db->prepare($booking_data_query);
    $stmt_booking_data->bind_param('i', $booking_id);
    $stmt_booking_data->execute();
    $result = $stmt_booking_data->get_result();
    $booking_info = $result->fetch_assoc();

    // Set return deadline (1 hour after end_date)
    $return_deadline = date('Y-m-d H:i:s', strtotime($booking_info['end_date'] . ' +1 hour'));

    // Update status booking menjadi dikonfirmasi, payment_status menjadi paid, dan set return_deadline
    $update_booking = "UPDATE bookings SET status = 'dikonfirmasi', payment_status = 'paid', return_deadline = ? WHERE booking_id = ?";
    $stmt_booking = $db->prepare($update_booking);
    $stmt_booking->bind_param('si', $return_deadline, $booking_id);
    $stmt_booking->execute();

    // Ambil data booking untuk update status mobil dan sopir
    $booking_query = "SELECT car_id, driver_id FROM bookings WHERE booking_id = ?";
    $stmt_booking_data = $db->prepare($booking_query);
    $stmt_booking_data->bind_param('i', $booking_id);
    $stmt_booking_data->execute();
    $result = $stmt_booking_data->get_result();
    $booking_data = $result->fetch_assoc();

    if ($booking_data) {
        // Update status ketersediaan mobil
        $update_car = "UPDATE cars SET is_available = 0 WHERE car_id = ?";
        $stmt_car = $db->prepare($update_car);
        $stmt_car->bind_param('i', $booking_data['car_id']);
        $stmt_car->execute();

        // Jika ada sopir, update status sopir
        if ($booking_data['driver_id']) {
            $update_driver = "UPDATE drivers SET driver_status = 'on_duty' WHERE driver_id = ?";
            $stmt_driver = $db->prepare($update_driver);
            $stmt_driver->bind_param('i', $booking_data['driver_id']);
            $stmt_driver->execute();
        }
    }

    // Commit transaksi
    $db->commit();

    $_SESSION['success_message'] = "Pembayaran berhasil diapprove. Booking telah dikonfirmasi.";
    header('Location: admin_bookings.php');
    exit();
} catch (Exception $e) {
    // Rollback jika terjadi error
    $db->rollback();
    $_SESSION['error_message'] = "Gagal approve pembayaran: " . $e->getMessage();
    header('Location: admin_bookings.php');
    exit();
}
