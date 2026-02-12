<?php
require '../config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output
ini_set('log_errors', 1);
ini_set('error_log', '../logs/php_errors.log');

// Membuat instance dari Database dan koneksi
$database = new Database();
$db = $database->connect();

// Mengambil parameter pencarian
$nama_mobil = isset($_GET['nama_mobil']) ? $_GET['nama_mobil'] : '';
$transmisi = isset($_GET['transmisi']) ? $_GET['transmisi'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$harga_min = isset($_GET['harga_min']) ? $_GET['harga_min'] : '';
$harga_max = isset($_GET['harga_max']) ? $_GET['harga_max'] : '';
$jenis_mobil = isset($_GET['jenis_mobil']) ? $_GET['jenis_mobil'] : '';

// Query untuk mencari mobil dengan informasi booking (hanya tampilkan confirmed/ongoing untuk privacy)
$query = "
    SELECT
           c.*,
           c.image_url,
           v.vendor_name,
           v.address,
           IFNULL(GROUP_CONCAT(
               DISTINCT CONCAT(b.start_date, '|', b.end_date)
               ORDER BY b.start_date
               SEPARATOR ';;'
           ), '') as booked_dates,
           EXISTS (
               SELECT 1 FROM bookings b2 
               WHERE b2.car_id = c.car_id 
               AND b2.status IN ('confirmed', 'ongoing')
               AND b2.start_date <= CURDATE()
               AND b2.end_date >= CURDATE()
           ) as is_currently_booked
    FROM cars c
    LEFT JOIN vendors v ON c.vendor_id = v.vendor_id
    LEFT JOIN bookings b ON c.car_id = b.car_id
        AND b.status IN ('confirmed', 'ongoing')
        AND b.start_date >= CURDATE()
    WHERE 1=1
";

$conditions = [];
$params = [];
$types = '';

if (!empty($nama_mobil)) {
    $conditions[] = "(c.brand LIKE ? OR c.model LIKE ?)";
    $params[] = "%" . $nama_mobil . "%";
    $params[] = "%" . $nama_mobil . "%";
    $types .= 'ss';
}

if (!empty($transmisi)) {
    $conditions[] = "c.transmisi = ?";
    $params[] = $transmisi;
    $types .= 's';
}

if (!empty($start_date) && !empty($end_date)) {
    $conditions[] = "c.car_id NOT IN (
        SELECT car_id FROM bookings
        WHERE status IN ('confirmed', 'ongoing', 'pending', 'waiting_payment_approval')
        AND NOT (end_date < ? OR start_date > ?)
    )";
    $params[] = $start_date;
    $params[] = $end_date;
    $types .= 'ss';
}

if (!empty($harga_min)) {
    $conditions[] = "c.harga_harian >= ?";
    $params[] = $harga_min;
    $types .= 'i';
}

if (!empty($harga_max)) {
    $conditions[] = "c.harga_harian <= ?";
    $params[] = $harga_max;
    $types .= 'i';
}

if (!empty($jenis_mobil)) {
    $conditions[] = "c.jenis_mobil = ?";
    $params[] = $jenis_mobil;
    $types .= 's';
}

if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " GROUP BY c.car_id, c.brand, c.model, c.year, c.transmisi, c.jumlah_kursi,
             c.description, c.harga_harian, c.harga_mingguan, c.harga_bulanan,
             c.harga_tahunan, c.image_url, c.jenis_mobil, c.vendor_id,
             v.vendor_name, v.address";

$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$cars = $result->fetch_all(MYSQLI_ASSOC);

// Process booked dates for each car
foreach ($cars as &$car) {
    $car['booked_periods'] = [];
    if (!empty($car['booked_dates']) && $car['booked_dates'] !== '') {
        $booking_ranges = explode(';;', $car['booked_dates']);
        foreach ($booking_ranges as $range) {
            if (!empty($range)) {
                list($start, $end) = explode('|', $range);
                $car['booked_periods'][] = [
                    'start' => $start,
                    'end' => $end,
                    'label' => 'Periode Tidak Tersedia'
                ];
            }
        }
    }

    // Convert is_currently_booked to boolean
    $car['is_currently_booked'] = (bool)$car['is_currently_booked'];
    unset($car['booked_dates']); // Remove the raw data
}

// Set JSON response headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Handle potential JSON encoding errors
$jsonData = json_encode($cars);
if ($jsonData === false) {
    // Log the error
    error_log("JSON encoding failed: " . json_last_error_msg());
    // Send error response
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
} else {
    echo $jsonData;
}
