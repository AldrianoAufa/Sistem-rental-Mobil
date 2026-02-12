<?php

/**
 * AJAX Endpoint untuk Detail Booking Driver
 *
 * Endpoint ini menangani permintaan AJAX untuk mendapatkan detail lengkap booking.
 * Hanya driver yang sudah login dan memiliki akses ke booking tersebut yang dapat mengakses.
 *
 * @method GET
 * @param int booking_id - ID booking yang akan ditampilkan detailnya
 * @return JSON Response dengan detail booking lengkap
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

// Validasi parameter booking_id
if (!isset($_GET['booking_id']) || !is_numeric($_GET['booking_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

$booking_id = (int)$_GET['booking_id'];
$user_id = $_SESSION['user_id'];

try {
    $database = new Database();
    $db = $database->connect();

    // Query untuk mendapatkan detail booking lengkap dengan prepared statement
    $query = "
        SELECT b.*, 
               c.brand, c.model, c.year, c.license_plate, c.image_url,
               u.email as customer_email,
               v.vendor_name,
               d.driver_name
        FROM bookings b
        JOIN cars c ON b.car_id = c.car_id
        JOIN users u ON b.user_id = u.user_id
        JOIN vendors v ON c.vendor_id = v.vendor_id
        LEFT JOIN drivers d ON b.driver_id = d.driver_id
        WHERE b.booking_id = ? AND b.driver_id = ?
    ";

    $stmt = $db->prepare($query);
    $stmt->bind_param('ii', $booking_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Booking tidak ditemukan']);
        exit();
    }

    $booking = $result->fetch_assoc();

    // Format response dengan data yang terstruktur
    $response = [
        'success' => true,
        'booking' => [
            'booking_id' => $booking['booking_id'],
            'car' => [
                'brand' => htmlspecialchars($booking['brand']),
                'model' => htmlspecialchars($booking['model']),
                'year' => $booking['year'],
                'license_plate' => htmlspecialchars($booking['license_plate']),
                'image_url' => $booking['image_url']
            ],
            'customer' => [
                'email' => htmlspecialchars($booking['customer_email'])
            ],
            'schedule' => [
                'start_date' => date('d M Y', strtotime($booking['start_date'])),
                'end_date' => date('d M Y', strtotime($booking['end_date'])),
                'pickup_time' => $booking['pickup_time'],
                'duration' => ($booking['duration_days'] ?? 1) . ' hari'
            ],
            'locations' => [
                'pickup_address' => htmlspecialchars($booking['pickup_location_manual'] ?? 'Belum ditentukan'),
                'destination_address' => htmlspecialchars($booking['dropoff_location_manual'] ?? 'Belum ditentukan')
            ],
            'status' => $booking['status'],
            'pricing' => [
                'total_price' => 'Rp ' . number_format($booking['total_price'], 0, ',', '.'),
                'driver_commission' => 'Rp ' . number_format($booking['driver_commission'] ?? 0, 0, ',', '.')
            ],
            'payment' => [
                'method' => $booking['payment_method'] ?? 'Belum dipilih',
                'amount' => $booking['payment_amount'] ? 'Rp ' . number_format($booking['payment_amount'], 0, ',', '.') : 'Belum dibayar',
                'status' => $booking['payment_status'] ?? 'pending'
            ],
            'status' => $booking['status'],
            'notes' => htmlspecialchars($booking['notes'] ?? 'Tidak ada catatan')
        ]
    ];

    echo json_encode($response);

    $stmt->close();
    $db->close();
} catch (Exception $e) {
    error_log('Booking details error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
