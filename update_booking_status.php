<?php

/**
 * Script Update Status Booking
 *
 * Endpoint AJAX untuk mengupdate status booking oleh driver.
 * Menangani action start_task dan complete_task dengan validasi keamanan.
 * Mengirim notifikasi ke admin saat booking selesai dan mengatur tenggat pengembalian.
 *
 * @method POST
 * @param JSON {booking_id: int, status: string, action: string} - Data booking yang akan diupdate
 * @return JSON Response dengan status success/error
 */

session_start();
include 'config/database.php';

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
$status = $input['status'] ?? '';
$action = $input['action'] ?? '';

if (empty($booking_id) || !is_numeric($booking_id) || empty($status) || empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input parameters']);
    exit();
}

try {
    $database = new Database();
    $db = $database->connect();

    $user_id = $_SESSION['user_id'];

    // Cek apakah booking milik driver ini dengan prepared statement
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

    // Validasi action dan status
    if ($action === 'start_task') {
        if (!in_array($booking['status'], ['dikonfirmasi', 'menunggu_konfirmasi_pembayaran'])) {
            echo json_encode(['success' => false, 'message' => 'Booking cannot be started']);
            exit();
        }
        if ($status !== 'ongoing') {
            echo json_encode(['success' => false, 'message' => 'Invalid status for start action']);
            exit();
        }
    } elseif ($action === 'complete_task') {
        // Allow completing the booking even if it's in dikonfirmasi or pending state
        if (!in_array($booking['status'], ['ongoing', 'dikonfirmasi', 'menunggu_konfirmasi_pembayaran'])) {
            echo json_encode(['success' => false, 'message' => 'Booking cannot be completed from its current status']);
            exit();
        }
        if ($status !== 'selesai') {
            echo json_encode(['success' => false, 'message' => 'Invalid status for complete action']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }

    // Update status booking dengan prepared statement
    $update_query = "UPDATE bookings SET status = ? WHERE booking_id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bind_param('si', $status, $booking_id);

    if ($update_stmt->execute()) {
        if ($action === 'complete_task') {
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
        }

        echo json_encode(['success' => true, 'message' => 'Booking status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update booking status']);
    }

    $check_stmt->close();
    $update_stmt->close();
    $db->close();
} catch (Exception $e) {
    error_log('Update booking status error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
