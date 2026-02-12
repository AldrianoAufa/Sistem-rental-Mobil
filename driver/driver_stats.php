<?php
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

try {
    $database = new Database();
    $db = $database->connect();

    $user_id = $_SESSION['user_id'];

    // Cari driver
    $driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
    $driver_stmt = $db->prepare($driver_query);
    $driver_stmt->bind_param('i', $user_id);
    $driver_stmt->execute();
    $driver = $driver_stmt->get_result()->fetch_assoc();

    if (!$driver) {
        echo json_encode(['success' => false, 'message' => 'Driver not found']);
        exit();
    }

    $driver_id = $driver['driver_id'];

    // Hitung statistik driver
    // Total perjalanan: semua booking dengan status confirmed, ongoing, completed
    $total_trips_query = "SELECT COUNT(*) as total_trips FROM bookings WHERE driver_id = ? AND status IN ('confirmed', 'ongoing', 'completed')";
    $total_trips_stmt = $db->prepare($total_trips_query);
    $total_trips_stmt->bind_param('i', $driver_id);
    $total_trips_stmt->execute();
    $total_trips_result = $total_trips_stmt->get_result()->fetch_assoc();
    $total_trips = $total_trips_result['total_trips'] ?? 0;

    // Perjalanan selesai: status completed
    $completed_trips_query = "SELECT COUNT(*) as completed_trips FROM bookings WHERE driver_id = ? AND status = 'completed'";
    $completed_trips_stmt = $db->prepare($completed_trips_query);
    $completed_trips_stmt->bind_param('i', $driver_id);
    $completed_trips_stmt->execute();
    $completed_trips_result = $completed_trips_stmt->get_result()->fetch_assoc();
    $completed_trips = $completed_trips_result['completed_trips'] ?? 0;

    // Rating rata-rata (simulasi - bisa diganti dengan sistem rating nyata)
    $avg_rating = 4.5; // Placeholder

    // Pendapatan bulan ini (status confirmed dan completed)
    $monthly_query = "
        SELECT SUM(driver_commission) as monthly_earnings
        FROM bookings
        WHERE driver_id = ? AND status IN ('confirmed', 'completed')
        AND MONTH(start_date) = MONTH(CURRENT_DATE)
        AND YEAR(start_date) = YEAR(CURRENT_DATE)
    ";
    $monthly_stmt = $db->prepare($monthly_query);
    $monthly_stmt->bind_param('i', $driver_id);
    $monthly_stmt->execute();
    $monthly_result = $monthly_stmt->get_result()->fetch_assoc();
    $monthly_earnings = $monthly_result['monthly_earnings'] ?? 0;

    // Return JSON response
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_trips' => $total_trips,
            'completed_trips' => $completed_trips,
            'avg_rating' => $avg_rating,
            'monthly_earnings' => $monthly_earnings
        ]
    ]);

    $db->close();
} catch (Exception $e) {
    error_log('Driver stats error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
