<?php

/**
 * Script Pemeriksa Status Booking
 *
 * File ini digunakan untuk memeriksa dan debug data booking aktif,
 * status mobil yang memiliki booking, dan data yang muncul di halaman index.
 * Berguna untuk troubleshooting masalah booking dan ketersediaan mobil.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config/database.php';

// Membuat instance dari Database dan koneksi
$database = new Database();
$db = $database->connect();

// 1. Pertama, cek data booking yang aktif
$query_bookings = "
    SELECT b.booking_id, b.car_id, b.start_date, b.end_date, b.status, 
           c.brand, c.model 
    FROM bookings b 
    JOIN cars c ON b.car_id = c.car_id 
    WHERE b.status IN ('confirmed', 'ongoing') 
    AND b.start_date >= CURDATE()
";

echo "<h2>1. Data Booking Aktif:</h2>";
echo "<pre>";
$stmt = $db->prepare($query_bookings);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
print_r($bookings);
echo "</pre>";

// 2. Kemudian, cek data mobil yang memiliki booking
$car_ids = array_unique(array_column($bookings, 'car_id'));
$car_ids_str = implode(',', $car_ids);

if (!empty($car_ids_str)) {
    $query_cars = "
        SELECT c.car_id, c.brand, c.model,
               GROUP_CONCAT(
                   DISTINCT CONCAT(b.start_date, '|', b.end_date)
                   ORDER BY b.start_date
                   SEPARATOR ';;'
               ) as booked_dates
        FROM cars c
        LEFT JOIN bookings b ON c.car_id = b.car_id
            AND b.status IN ('confirmed', 'ongoing')
            AND b.start_date >= CURDATE()
        WHERE c.car_id IN ($car_ids_str)
        GROUP BY c.car_id, c.brand, c.model
    ";

    echo "<h2>2. Data Mobil dengan Booking:</h2>";
    echo "<pre>";
    echo "Query: " . $query_cars . "\n\n";
    $stmt = $db->prepare($query_cars);
    $stmt->execute();
    $cars_with_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    print_r($cars_with_bookings);
    echo "</pre>";

    // 3. Cek status is_available dan vendor_id untuk mobil yang memiliki booking
    $check_cars = "
        SELECT c.car_id, c.brand, c.model, c.is_available, c.vendor_id, v.vendor_name
        FROM cars c
        LEFT JOIN vendors v ON c.vendor_id = v.vendor_id
        WHERE c.car_id IN ($car_ids_str)
    ";

    echo "<h2>3. Status Mobil yang Ada Booking:</h2>";
    echo "<pre>";
    echo "Query: " . $check_cars . "\n\n";
    $stmt = $db->prepare($check_cars);
    $stmt->execute();
    $cars_status = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    print_r($cars_status);
    echo "</pre>";

    // 4. Cek query final yang digunakan di index.php
    $index_query = "
        SELECT c.*, v.vendor_name, v.address,
               IFNULL(GROUP_CONCAT(
                   DISTINCT CONCAT(b.start_date, '|', b.end_date)
                   ORDER BY b.start_date
                   SEPARATOR ';;'
               ), '') as booked_dates
        FROM cars c
        LEFT JOIN vendors v ON c.vendor_id = v.vendor_id
        LEFT JOIN bookings b ON c.car_id = b.car_id
            AND b.status IN ('confirmed', 'ongoing')
            AND b.start_date >= CURDATE()
        WHERE c.car_id IN ($car_ids_str)
        GROUP BY c.car_id, v.vendor_name, v.address
    ";

    echo "<h2>3. Data yang Seharusnya Muncul di Index:</h2>";
    echo "<pre>";
    echo "Query: " . $index_query . "\n\n";
    $stmt = $db->prepare($index_query);
    $stmt->execute();
    $index_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    print_r($index_data);
    echo "</pre>";
} else {
    echo "<h2>Tidak ada booking aktif yang ditemukan</h2>";
}
