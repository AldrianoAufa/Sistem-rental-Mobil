<?php
include 'config/database.php';

$database = new Database();
$db = $database->connect();

$query = 'SELECT booking_id, status, start_date, end_date, driver_id, return_deadline FROM bookings WHERE status IN ("confirmed", "ongoing", "completed") ORDER BY booking_id DESC LIMIT 10';
$result = $db->query($query);

echo "Current bookings in database:\n";
echo str_repeat("-", 100) . "\n";
echo sprintf("%-5s %-12s %-12s %-12s %-8s %-20s\n", "ID", "Status", "Start", "End", "Driver", "Return Deadline");
echo str_repeat("-", 100) . "\n";

while ($row = $result->fetch_assoc()) {
    echo sprintf(
        "%-5d %-12s %-12s %-12s %-8s %-20s\n",
        $row['booking_id'],
        $row['status'],
        $row['start_date'],
        $row['end_date'],
        $row['driver_id'] ? $row['driver_id'] : 'None',
        $row['return_deadline'] ? $row['return_deadline'] : 'None'
    );
}

echo "\nTotal bookings found: " . $result->num_rows . "\n";
