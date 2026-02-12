<?php

/**
 * Halaman Detail Booking Driver
 *
 * Menampilkan detail lengkap booking untuk driver.
 * Hanya dapat diakses oleh driver yang sudah login.
 */

session_start();

// Validasi session dan role SEBELUM include header
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../public/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id <= 0) {
    header('Location: driver_dashboard.php');
    exit();
}

include '../config/database.php';
include '../includes/driver_header.php';

// Query untuk mendapatkan detail booking dengan prepared statement
try {
    $database = new Database();
    $db = $database->connect();

    $query = "
        SELECT b.*, c.brand, c.model, c.plate_number, c.image,
               u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
               p.name as pickup_location, d.name as dropoff_location
        FROM bookings b
        JOIN cars c ON b.car_id = c.car_id
        JOIN users u ON b.user_id = u.user_id
        LEFT JOIN locations p ON b.pickup_location_id = p.location_id
        LEFT JOIN locations d ON b.dropoff_location_id = d.location_id
        WHERE b.booking_id = ? AND b.driver_id = ?
    ";

    $stmt = $db->prepare($query);
    $stmt->bind_param('ii', $booking_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        header('Location: driver_dashboard.php');
        exit();
    }

    $booking = $result->fetch_assoc();

    $stmt->close();
    $db->close();
} catch (Exception $e) {
    error_log('Booking details error: ' . $e->getMessage());
    header('Location: driver_dashboard.php');
    exit();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Detail Booking #<?php echo $booking_id; ?></h4>
                    <p class="card-category">Informasi lengkap booking</p>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Informasi Mobil</h5>
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Merk:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['brand']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Model:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['model']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Plat Nomor:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['plate_number']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Gambar:</strong></td>
                                        <td>
                                            <?php if ($booking['image']): ?>
                                                <?php
                                                // Normalize image path to site-rooted to avoid 404s from relative paths
                                                $raw = $booking['image'];
                                                $img_name = basename($raw);
                                                $img_url = '/web-rental/uploads/cars/' . $img_name;
                                                ?>
                                                <img src="<?php echo htmlspecialchars($img_url); ?>" alt="Car Image" class="img-thumbnail" style="max-width: 200px;">
                                            <?php else: ?>
                                                <span class="text-muted">Tidak ada gambar</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h5>Informasi Pelanggan</h5>
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Nama:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['customer_email']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Telepon:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['customer_phone']); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <h5>Detail Perjalanan</h5>
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Tanggal Mulai:</strong></td>
                                        <td><?php echo date('d M Y', strtotime($booking['start_date'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal Selesai:</strong></td>
                                        <td><?php echo date('d M Y', strtotime($booking['end_date'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Waktu Jemput:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['pickup_time']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Lokasi Jemput:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['pickup_location'] ?: $booking['pickup_location_manual']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Lokasi Tujuan:</strong></td>
                                        <td><?php echo htmlspecialchars($booking['dropoff_location'] ?: $booking['dropoff_location_manual']); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h5>Informasi Pembayaran</h5>
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Total Harga:</strong></td>
                                        <td>Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Komisi Driver:</strong></td>
                                        <td>Rp <?php echo number_format($booking['driver_commission'], 0, ',', '.'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status Pembayaran:</strong></td>
                                        <td>
                                            <span class="badge badge-<?php echo $booking['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($booking['payment_status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status Booking:</strong></td>
                                        <td>
                                            <span class="badge badge-<?php
                                                                        switch ($booking['status']) {
                                                                            case 'completed':
                                                                                echo 'success';
                                                                                break;
                                                                            case 'confirmed':
                                                                                echo 'primary';
                                                                                break;
                                                                            case 'ongoing':
                                                                                echo 'warning';
                                                                                break;
                                                                            default:
                                                                                echo 'secondary';
                                                                        }
                                                                        ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <h5>Catatan Tambahan</h5>
                            <p><?php echo htmlspecialchars($booking['notes'] ?: 'Tidak ada catatan'); ?></p>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <a href="driver_dashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
                            <?php if ($booking['status'] === 'confirmed'): ?>
                                <button type="button" class="btn btn-success" onclick="startTrip(<?php echo $booking_id; ?>)">Mulai Perjalanan</button>
                            <?php elseif ($booking['status'] === 'ongoing'): ?>
                                <button type="button" class="btn btn-primary" onclick="completeTrip(<?php echo $booking_id; ?>)">Selesai Perjalanan</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function startTrip(bookingId) {
        if (confirm('Apakah Anda yakin ingin memulai perjalanan ini?')) {
            fetch('update_booking_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        booking_id: bookingId,
                        status: 'ongoing'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Perjalanan berhasil dimulai!');
                        location.reload();
                    } else {
                        alert('Gagal memulai perjalanan: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memproses permintaan.');
                });
        }
    }

    function completeTrip(bookingId) {
        if (confirm('Apakah Anda yakin ingin menyelesaikan perjalanan ini?')) {
            fetch('complete_task.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        booking_id: bookingId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Perjalanan berhasil diselesaikan!');
                        location.reload();
                    } else {
                        alert('Gagal menyelesaikan perjalanan: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memproses permintaan.');
                });
        }
    }
</script>

<?php include '../includes/footer.php'; ?>