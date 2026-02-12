<?php
session_start();
include '../config/database.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses admin (hanya role 4)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    header('Location: ../public/dashboard.php');
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mengambil data pengguna untuk cek role
$user_id = $_SESSION['user_id'];
$user_query = "SELECT role_id FROM users WHERE user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user || $user['role_id'] != 4) {
    header('Location: ../public/dashboard.php');
    exit();
}

// Ambil parameter filter dari GET
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Ambil data transaksi lengkap (booking + payment)
$transactions_query = "
    SELECT
        b.booking_id,
        b.created_at as booking_date,
        b.start_date,
        b.end_date,
        b.total_price,
        b.driver_commission,
        b.status as booking_status,
        b.payment_proof,
        b.ktp_photo,
        b.payment_deadline,
        b.duration_days,
        u.user_id,
        u.email as customer_email,
        u.created_at as user_registration_date,
        c.car_id,
        c.brand,
        c.model,
        c.license_plate,
        c.harga_harian,
        c.harga_mingguan,
        c.harga_bulanan,
        c.harga_tahunan,
        v.vendor_id,
        v.vendor_name,
        d.driver_id,
        d.driver_name,
        d.driver_phone,
        r.role_name as customer_role
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN roles r ON u.role_id = r.role_id
    JOIN cars c ON b.car_id = c.car_id
    JOIN vendors v ON c.vendor_id = v.vendor_id
    LEFT JOIN drivers d ON b.driver_id = d.driver_id
    ORDER BY b.created_at DESC
";

$transactions_stmt = $db->query($transactions_query);
$transactions = $transactions_stmt->fetch_all(MYSQLI_ASSOC);

// Filter berdasarkan status jika ada
if ($status_filter != 'all') {
    $transactions = array_filter($transactions, function ($t) use ($status_filter) {
        return $t['booking_status'] == $status_filter;
    });
}

// Filter berdasarkan tanggal jika ada
if (!empty($date_from) && !empty($date_to)) {
    $transactions = array_filter($transactions, function ($t) use ($date_from, $date_to) {
        $booking_date = date('Y-m-d', strtotime($t['booking_date']));
        return $booking_date >= $date_from && $booking_date <= $date_to;
    });
}

// Hitung statistik
$total_transactions = count($transactions);
$completed_transactions = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}));
$pending_transactions = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'menunggu_pembayaran';
}));
$cancelled_transactions = count(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'dibatalkan';
}));

$total_revenue = array_sum(array_column(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}), 'total_price'));
$total_commission = array_sum(array_column(array_filter($transactions, function ($t) {
    return $t['booking_status'] == 'selesai';
}), 'driver_commission'));
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - Print</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 20px;
            color: #333;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        h1 {
            text-align: center;
            margin-bottom: 20px;
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
        }

        .header-info {
            text-align: center;
            margin-bottom: 30px;
            font-size: 14px;
            color: #7f8c8d;
        }

        .stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 30px;
            flex-wrap: wrap;
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .stat {
            text-align: center;
            margin: 10px;
            padding: 15px;
            border: 2px solid #3498db;
            border-radius: 10px;
            min-width: 150px;
            background: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }

        .stat:hover {
            transform: translateY(-2px);
        }

        .stat strong {
            font-size: 16px;
            color: #2c3e50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tr:hover {
            background-color: #e3f2fd;
        }

        .status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .status-menunggu_pembayaran {
            background-color: #fff3cd !important;
            color: #856404 !important;
            -webkit-print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        .status-menunggu_konfirmasi_pembayaran {
            background-color: #ffeaa7 !important;
            color: #d68910 !important;
            -webkit-print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        .status-dikonfirmasi {
            background-color: #d1ecf1 !important;
            color: #0c5460 !important;
            -webkit-print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        .status-selesai {
            background-color: #d4edda !important;
            color: #155724 !important;
            -webkit-print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        .status-dibatalkan {
            background-color: #f8d7da !important;
            color: #721c24 !important;
            -webkit-print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        @media print {
            body {
                margin: 0;
            }

            .no-print {
                display: none;
            }

            .status,
            th {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body>
    <h1>Laporan Transaksi Lengkap</h1>
    <p style="text-align: center;">Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?></p>

    <div class="stats">
        <div class="stat">
            <strong>Total Transaksi</strong><br>
            <?php echo $total_transactions; ?>
        </div>
        <div class="stat">
            <strong>Transaksi Selesai</strong><br>
            <?php echo $completed_transactions; ?>
        </div>
        <div class="stat">
            <strong>Total Pendapatan</strong><br>
            Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?>
        </div>
        <div class="stat">
            <strong>Total Komisi Driver</strong><br>
            Rp <?php echo number_format($total_commission, 0, ',', '.'); ?>
        </div>
    </div>

    <?php if (!empty($status_filter) || !empty($date_from) || !empty($date_to)): ?>
        <p><strong>Filter:</strong>
            <?php if ($status_filter != 'all'): ?> Status: <?php echo ucfirst($status_filter); ?><?php endif; ?>
                <?php if (!empty($date_from)): ?> Dari: <?php echo date('d/m/Y', strtotime($date_from)); ?><?php endif; ?>
                    <?php if (!empty($date_to)): ?> Sampai: <?php echo date('d/m/Y', strtotime($date_to)); ?><?php endif; ?>
        </p>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID Booking</th>
                <th>Tanggal Booking</th>
                <th>Customer</th>
                <th>Mobil</th>
                <th>Vendor</th>
                <th>Driver</th>
                <th>Periode Sewa</th>
                <th>Total Harga</th>
                <th>Komisi Driver</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td>#<?php echo htmlspecialchars($transaction['booking_id']); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($transaction['booking_date'])); ?></td>
                    <td><?php echo htmlspecialchars($transaction['customer_email']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['brand'] . ' ' . $transaction['model']); ?> (<?php echo htmlspecialchars($transaction['license_plate']); ?>)</td>
                    <td><?php echo htmlspecialchars($transaction['vendor_name']); ?></td>
                    <td><?php echo $transaction['driver_name'] ? htmlspecialchars($transaction['driver_name']) : 'Tanpa Driver'; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($transaction['start_date'])); ?> - <?php echo date('d/m/Y', strtotime($transaction['end_date'])); ?> (<?php echo $transaction['duration_days']; ?> hari)</td>
                    <td>Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?></td>
                    <td><?php echo $transaction['driver_commission'] > 0 ? 'Rp ' . number_format($transaction['driver_commission'], 0, ',', '.') : '-'; ?></td>
                    <td>
                        <span class="status status-<?php echo $transaction['booking_status']; ?>">
                            <?php
                            switch ($transaction['booking_status']) {
                                case 'menunggu_konfirmasi_pembayaran':
                                    echo 'Menunggu Konfirmasi';
                                    break;
                                default:
                                    echo ucfirst(htmlspecialchars($transaction['booking_status']));
                                    break;
                            }
                            ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>

</html>