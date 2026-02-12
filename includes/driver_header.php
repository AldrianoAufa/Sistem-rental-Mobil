<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Driver - rent-aldriano</title>
    <!-- Favicon dengan berbagai ukuran untuk perangkat yang berbeda -->
    <link rel="shortcut icon" href="../assets/icon.ico" sizes="any">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/web-rental/assets/css/style.css">
    <style>
        /* Professional dark gray + white + gold theme styles */
        .brand-text {
            font-weight: 700;
            color: #d4af37;
            /* Gold color */
        }

        .card-border {
            border: 1px solid #374151;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }

        .status-available {
            background-color: #10b981;
            color: white;
        }

        .status-busy {
            background-color: #f59e0b;
            color: white;
        }

        .status-offline {
            background-color: #6b7280;
            color: white;
        }
    </style>
</head>

<body class="bg-gray-900 text-white font-sans">
    <nav class="bg-gray-800 shadow-lg border-b border-gray-700 sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="../public/index.php" class="text-2xl font-bold brand-text">rent-aldriano</a>

                <!-- Status Driver Dropdown -->
                <div class="flex items-center space-x-4">
                    <div class="hidden md:flex items-center space-x-6">
                        <a href="driver_dashboard.php" class="text-gray-300 hover:text-yellow-400 transition-colors">
                            <i class="fas fa-tachometer-alt mr-1"></i>Dashboard
                        </a>
                        <a href="booking_details.php" class="text-gray-300 hover:text-yellow-400 transition-colors">
                            <i class="fas fa-calendar-alt mr-1"></i>Booking
                        </a>
                        <a href="notifications.php" class="relative text-gray-300 hover:text-yellow-400 transition-colors">
                            <i class="fas fa-bell text-xl"></i>
                            <?php
                            if (isset($_SESSION['user_id'])) {
                                $driver_id = $_SESSION['user_id'];
                                // Ensure DB connection exists
                                if (!isset($db)) {
                                    // Check if Database class exists, if not include it
                                    if (!class_exists('Database')) {
                                        include_once '../config/database.php';
                                    }
                                    $database = new Database();
                                    $db = $database->connect();
                                }
                                $count_query = "
                                    SELECT COUNT(*) as count 
                                    FROM notifications n
                                    JOIN bookings b ON n.booking_id = b.booking_id
                                    WHERE b.driver_id = ? AND n.is_read = 0
                                ";
                                $stmt_count = $db->prepare($count_query);
                                $stmt_count->bind_param('i', $driver_id);
                                $stmt_count->execute();
                                $result_count = $stmt_count->get_result();
                                $row_count = $result_count->fetch_assoc();
                                $unread_count = $row_count['count'];
                                
                                if ($unread_count > 0) {
                                    echo '<span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">' . $unread_count . '</span>';
                                }
                            }
                            ?>
                        </a>

                        <a href="../public/logout.php" class="border border-yellow-500 text-yellow-500 hover:bg-yellow-500 hover:text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">
                            <i class="fas fa-sign-out-alt mr-1"></i>Logout
                        </a>
                    </div>

                    <div class="md:hidden">
                        <button class="text-gray-700 focus:outline-none">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <script>
        // Load current driver status on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadDriverStatus();
        });

        function loadDriverStatus() {
            fetch('driver_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // For now, we'll set a default status since we don't have current status in stats
                        // This can be enhanced later to get actual current status
                        const statusSelect = document.getElementById('driverStatus');
                        // Set default to available, can be enhanced to get from database
                    }
                })
                .catch(error => console.error('Error loading status:', error));
        }

        function updateDriverStatus() {
            const statusSelect = document.getElementById('driverStatus');
            const status = statusSelect.value;

            fetch('update_driver_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update visual indicator
                        statusSelect.className = `bg-gray-700 border border-gray-600 text-white text-sm rounded-lg px-3 py-1 focus:ring-2 focus:ring-yellow-500 focus:border-transparent status-${status}`;

                        // Show success message
                        showNotification('Status berhasil diperbarui', 'success');
                    } else {
                        showNotification('Gagal memperbarui status: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan saat memperbarui status', 'error');
                });
        }

        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 px-4 py-2 rounded-lg text-white z-50 ${
                type === 'success' ? 'bg-green-500' : 'bg-red-500'
            }`;
            notification.textContent = message;

            document.body.appendChild(notification);

            // Remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>

    <main>