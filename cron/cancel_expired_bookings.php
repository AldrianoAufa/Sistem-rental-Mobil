<?php

/**
 * Cron Job untuk Membatalkan Booking yang Melebihi Batas Waktu Pembayaran
 *
 * Script ini akan:
 * 1. Mencari booking dengan status 'pending' yang payment_deadline sudah lewat
 * 2. Membatalkan booking tersebut (ubah status ke 'cancelled')
 * 3. Membuat notifikasi untuk admin
 * 4. Mengembalikan status driver ke 'available' jika ada
 *
 * Jalankan script ini setiap 5-10 menit via cron job
 */

include '../config/database.php';

$database = new Database();
$db = $database->connect();

$current_time = date('Y-m-d H:i:s');

try {
    // Cari booking yang expired
    $query = "
        SELECT b.booking_id, b.driver_id, c.brand, c.model, u.email as user_email
        FROM bookings b
        JOIN cars c ON b.car_id = c.car_id
        JOIN users u ON b.user_id = u.user_id
        WHERE b.status = 'pending'
        AND b.payment_deadline IS NOT NULL
        AND b.payment_deadline < ?
    ";

    $stmt = $db->prepare($query);
    $stmt->bind_param('s', $current_time);
    $stmt->execute();
    $result = $stmt->get_result();

    $cancelled_count = 0;

    while ($booking = $result->fetch_assoc()) {
        // Mulai transaksi
        $db->begin_transaction();

        try {
            // Update status booking ke cancelled
            $update_booking = "UPDATE bookings SET status = 'cancelled' WHERE booking_id = ?";
            $stmt_update = $db->prepare($update_booking);
            $stmt_update->bind_param('i', $booking['booking_id']);
            $stmt_update->execute();

            // Update status driver kembali ke available jika ada
            if ($booking['driver_id']) {
                $update_driver = "UPDATE drivers SET driver_status = 'available' WHERE driver_id = ?";
                $stmt_driver = $db->prepare($update_driver);
                $stmt_driver->bind_param('i', $booking['driver_id']);
                $stmt_driver->execute();
            }

            // Buat notifikasi untuk admin
            $message = "Booking mobil {$booking['brand']} {$booking['model']} oleh {$booking['user_email']} telah dibatalkan otomatis karena pembayaran melebihi batas waktu 30 menit.";
            $insert_notification = "
                INSERT INTO notifications (booking_id, type, message, is_read, created_at)
                VALUES (?, 'booking_cancelled', ?, 0, ?)
            ";
            $stmt_notification = $db->prepare($insert_notification);
            $stmt_notification->bind_param('iss', $booking['booking_id'], $message, $current_time);
            $stmt_notification->execute();

            // Commit transaksi
            $db->commit();

            $cancelled_count++;
            echo "Cancelled booking ID: {$booking['booking_id']} - {$booking['brand']} {$booking['model']}\n";
        } catch (Exception $e) {
            // Rollback jika ada error
            $db->rollback();
            echo "Error cancelling booking ID {$booking['booking_id']}: " . $e->getMessage() . "\n";
        }
    }

    if ($cancelled_count > 0) {
        echo "Total bookings cancelled: $cancelled_count\n";
    } else {
        echo "No expired bookings found.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
