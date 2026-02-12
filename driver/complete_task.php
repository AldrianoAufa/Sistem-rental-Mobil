<?php

/**
 * AJAX Endpoint untuk Menyelesaikan Tugas Driver
 *
 * Endpoint ini menangani permintaan AJAX untuk menyelesaikan tugas booking.
 * Hanya driver yang sudah login dan memiliki akses ke booking tersebut yang dapat mengakses.
 *
 * @method POST
 * @param JSON {booking_id: int} - ID booking yang akan diselesaikan
 * @return JSON Response dengan status success/error
 */

session_start();
include '../config/database.php';

header('Content-Type: application/json');

// Validasi session dan role
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

// Validasi method HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Parse dan validasi input
$input = json_decode(file_get_contents('php://input'), true);
$booking_id = $input['booking_id'] ?? '';

if (empty($booking_id) || !is_numeric($booking_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

try {
    $database = new Database();
    $db = $database->connect();

    $user_id = $_SESSION['user_id'];

    // Cek apakah booking milik driver ini dan statusnya ongoing dengan prepared statement
    $check_query = "SELECT status, end_date FROM bookings WHERE booking_id = ? AND driver_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bind_param('ii', $booking_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit();
    }

    $booking = $check_result->fetch_assoc();

    if ($booking['status'] !== 'ongoing') {
        echo json_encode(['success' => false, 'message' => 'Booking is not in ongoing status']);
        exit();
    }

    // Update status booking menjadi completed dengan prepared statement
    $update_query = "UPDATE bookings SET status = 'completed' WHERE booking_id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bind_param('i', $booking_id);

    if ($update_stmt->execute()) {
        // Create notification for admin about completed booking
        $notification_message = "Booking #{$booking_id} telah selesai. Mobil perlu dikembalikan. Tenggat waktu pengembalian: " . date('d M Y H:i', strtotime($booking['end_date'] . ' +1 hour'));
        $insert_notification = "
            INSERT INTO notifications (booking_id, type, message, is_read, created_at)
            VALUES (?, 'return_reminder', ?, 0, NOW())
        ";
        $stmt_notification = $db->prepare($insert_notification);
        $stmt_notification->bind_param('is', $booking_id, $notification_message);
        $stmt_notification->execute();

        // Set return deadline (1 hour after end_date)
        $return_deadline = date('Y-m-d H:i:s', strtotime($booking['end_date'] . ' +1 hour'));
        $update_deadline = "UPDATE bookings SET return_deadline = ? WHERE booking_id = ?";
        $stmt_deadline = $db->prepare($update_deadline);
        $stmt_deadline->bind_param('si', $return_deadline, $booking_id);
        $stmt_deadline->execute();

        echo json_encode(['success' => true, 'message' => 'Task completed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to complete task']);
    }

    $check_stmt->close();
    $update_stmt->close();
    $db->close();
} catch (Exception $e) {
    error_log('Complete task error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
