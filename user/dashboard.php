<?php

include '../config/database.php';
include '../includes/header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Cek role untuk akses dashboard (hanya customer role 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    // Redirect berdasarkan role
    switch ($_SESSION['role_id']) {
        case 4:
            header('Location: ../admin/admin.php');
            break;
        case 2:
            header('Location: ../vendor/vendor_dashboard.php');
            break;
        case 3:
            header('Location: ../driver/driver_dashboard.php');
            break;
        default:
            header('Location: ../public/login.php'); // Invalid role
            break;
    }
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mengambil data pengguna
$user_id = $_SESSION['user_id'];

// Query untuk mengambil riwayat pemesanan pengguna
$query = "
    SELECT
        b.booking_id,
        c.brand,
        c.model,
        b.start_date,
        b.end_date,
        b.total_price,
        b.status,
        b.payment_deadline,
        b.created_at,
        b.pickup_time,
        d.driver_name,
        b.rejection_reason
    FROM bookings b
    JOIN cars c ON b.car_id = c.car_id
    LEFT JOIN drivers d ON b.driver_id = d.driver_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
";

$stmt = $db->prepare($query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);

// Hitung statistik pengguna
$current_date = date('Y-m-d');
$total_bookings = count($bookings);
$completed_bookings = count(array_filter($bookings, function ($b) use ($current_date) {
    // Hitung sebagai completed jika status selesai atau sudah lewat tanggal
    if ($b['status'] == 'selesai') {
        return true;
    }
    if (in_array($b['status'], ['dikonfirmasi', 'ongoing'])) {
        return strtotime($b['end_date']) < strtotime($current_date);
    }
    return false;
}));
$pending_bookings = count(array_filter($bookings, function ($b) {
    return in_array($b['status'], ['menunggu_pembayaran', 'menunggu_konfirmasi_pembayaran']);
}));
$total_spent = array_sum(array_column(array_filter($bookings, function ($b) use ($current_date) {
    // Hitung pengeluaran dari booking yang benar-benar selesai
    if ($b['status'] == 'selesai') {
        return true;
    }
    if (in_array($b['status'], ['dikonfirmasi', 'ongoing'])) {
        return strtotime($b['end_date']) < strtotime($current_date);
    }
    return false;
}), 'total_price'));

?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold brand-text mb-8">Dashboard Pengguna</h1>

    <?php if (isset($_SESSION['booking_success'])): ?>
        <div class="bg-green-900/50 border border-green-700 text-green-300 px-4 py-3 rounded-lg relative mb-8" role="alert">
            <strong class="font-bold">Berhasil!</strong>
            <span class="block sm:inline"><?php echo $_SESSION['booking_success']; ?></span>
            <br><small class="text-green-200">Silakan klik tombol "Bayar" pada pemesanan di bawah untuk melanjutkan pembayaran.</small>
        </div>
        <?php
        // Jika ada booking baru, arahkan pengguna langsung ke halaman pembayaran sekali saja.
        if (isset($_SESSION['booking_id'])) {
            $redirectBookingId = intval($_SESSION['booking_id']);
            // Hapus booking_id dari session agar redirect hanya terjadi sekali
            unset($_SESSION['booking_id']);
            // Tampilkan redirect singkat agar user melihat notifikasi terlebih dahulu
            echo "<script>setTimeout(function(){ window.location.href = 'payment.php?booking_id={$redirectBookingId}'; }, 800);</script>";
        }
        unset($_SESSION['booking_success']); // Hapus pesan setelah ditampilkan
        ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['payment_success'])): ?>
        <div class="bg-green-900/50 border border-green-700 text-green-300 px-4 py-3 rounded-lg relative mb-8" role="alert">
            <strong class="font-bold">Berhasil!</strong>
            <span class="block sm:inline"><?php echo $_SESSION['payment_success']; ?></span>
        </div>
        <?php unset($_SESSION['payment_success']); // Hapus pesan setelah ditampilkan
        ?>
    <?php endif; ?>

    <?php
    if (isset($_SESSION['payment_success'])) {
        echo "<div class='bg-green-100 text-green-800 p-2 rounded mb-4'>" . $_SESSION['payment_success'] . "</div>";
        unset($_SESSION['payment_success']);
    }
    if (isset($_SESSION['error_message'])) {
        echo "<div class='bg-red-100 text-red-800 p-2 rounded mb-4'>" . $_SESSION['error_message'] . "</div>";
        unset($_SESSION['error_message']);
    }
    ?>

    <!-- Statistik Kotak Kotak -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border text-center">
            <h3 class="text-xl font-bold text-yellow-400 mb-2">Total Pemesanan</h3>
            <p class="text-3xl font-bold text-white"><?php echo $total_bookings; ?></p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border text-center">
            <h3 class="text-xl font-bold text-yellow-400 mb-2">Pemesanan Selesai</h3>
            <p class="text-3xl font-bold text-white"><?php echo $completed_bookings; ?></p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border text-center">
            <h3 class="text-xl font-bold text-yellow-400 mb-2">Pemesanan Pending</h3>
            <p class="text-3xl font-bold text-white"><?php echo $pending_bookings; ?></p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border text-center">
            <h3 class="text-xl font-bold text-yellow-400 mb-2">Total Pengeluaran</h3>
            <p class="text-3xl font-bold text-white">Rp <?php echo number_format($total_spent, 0, ',', '.'); ?></p>
        </div>
    </div>

    <!-- Pemesanan Pending Pembayaran -->
    <h2 class="text-2xl font-bold text-white mb-6">Pemesanan Pending Pembayaran</h2>
    <div class="card card-body mb-12">
        <?php
        $pending_bookings = array_filter($bookings, function ($b) {
            return in_array($b['status'], ['menunggu_pembayaran', 'menunggu_konfirmasi_pembayaran']);
        });
        ?>
        <?php if (count($pending_bookings) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead class="border-b border-gray-600">
                        <tr>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Mobil</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Tanggal Mulai</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Tanggal Selesai</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Total Harga</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Sopir</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Status</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Waktu Pembayaran</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_bookings as $booking): ?>
                            <tr class="border-b border-gray-600">
                                <td class="py-4 px-4 text-gray-300"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo date('d M Y', strtotime($booking['end_date'])); ?></td>
                                <td class="py-4 px-4 text-gray-300">Rp <?php echo number_format($booking['total_price'], 2, ',', '.'); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo $booking['driver_name'] ? htmlspecialchars($booking['driver_name']) : 'Tanpa Sopir'; ?></td>
                                <td class="py-4 px-4">
                                    <span class="px-3 py-1 text-xs font-bold rounded-full
                                    <?php
                                    switch ($booking['status']) {
                                        case 'menunggu_pembayaran':
                                            echo 'bg-yellow-900/50 text-yellow-300';
                                            break;
                                        case 'menunggu_konfirmasi_pembayaran':
                                            echo 'bg-orange-900/50 text-orange-300';
                                            break;
                                        default:
                                            echo 'bg-gray-900/50 text-gray-300';
                                            break;
                                    }
                                    ?>">
                                        <?php
                                        switch ($booking['status']) {
                                            case 'menunggu_konfirmasi_pembayaran':
                                                echo 'Menunggu Konfirmasi';
                                                break;
                                            default:
                                                echo ucfirst(htmlspecialchars($booking['status']));
                                                break;
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-gray-300">
                                    <?php
                                    if ($booking['status'] == 'menunggu_pembayaran' && $booking['payment_deadline']) {
                                        $deadline = strtotime($booking['payment_deadline']);
                                        $now = time();
                                        $remaining = $deadline - $now;

                                        if ($remaining > 0) {
                                            $minutes = floor($remaining / 60);
                                            $seconds = $remaining % 60;
                                            echo "<span class='text-red-400 font-bold' id='countdown-" . $booking['booking_id'] . "'>{$minutes} menit {$seconds} detik</span>";
                                            echo "<script>
                                                setInterval(function() {
                                                    var deadline = new Date('" . date('c', $deadline) . "').getTime();
                                                    var now = new Date().getTime();
                                                    var remaining = deadline - now;

                                                    if (remaining > 0) {
                                                        var minutes = Math.floor(remaining / (1000 * 60));
                                                        var seconds = Math.floor((remaining % (1000 * 60)) / 1000);
                                                        document.getElementById('countdown-" . $booking['booking_id'] . "').innerHTML = minutes + ' menit ' + seconds + ' detik';
                                                    } else {
                                                        document.getElementById('countdown-" . $booking['booking_id'] . "').innerHTML = 'Waktu Habis';
                                                        location.reload();
                                                    }
                                                }, 1000);
                                            </script>";
                                        } else {
                                            echo "<span class='text-red-600 font-bold'>Waktu Habis</span>";
                                        }
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </td>
                                <td class="py-4 px-4">
                                    <?php if ($booking['status'] == 'menunggu_pembayaran'): ?>
                                        <a href="payment.php?booking_id=<?php echo $booking['booking_id']; ?>" class="inline-block bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-1 px-3 rounded text-sm shadow-md hover:shadow-lg" title="Bayar Booking #<?php echo $booking['booking_id']; ?>">
                                            Bayar
                                        </a>
                                    <?php elseif ($booking['status'] == 'menunggu_konfirmasi_pembayaran'): ?>
                                        <a href="payment.php?booking_id=<?php echo $booking['booking_id']; ?>" class="inline-block bg-orange-500 hover:bg-orange-600 text-gray-900 font-bold py-1 px-3 rounded text-sm shadow-md hover:shadow-lg" title="Edit Bukti Booking #<?php echo $booking['booking_id']; ?>">
                                            Edit Bukti
                                        </a>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-300 py-8">Tidak ada pemesanan pending pembayaran.</p>
        <?php endif; ?>
    </div>

    <!-- Pemesanan Aktif -->
    <h2 class="text-2xl font-bold text-white mb-6">Pemesanan Aktif</h2>
    <div class="card card-body mb-12">
        <?php
        $current_date = date('Y-m-d');
        $active_bookings = array_filter($bookings, function ($b) use ($current_date) {
            // Booking aktif jika status dikonfirmasi/ongoing dan belum lewat tanggal end_date
            if (in_array($b['status'], ['dikonfirmasi', 'ongoing'])) {
                return strtotime($b['end_date']) >= strtotime($current_date);
            }
            return false;
        });
        ?>
        <?php if (count($active_bookings) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead class="border-b border-gray-600">
                        <tr>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Mobil</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Tanggal Mulai</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Jam Jemput</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Tanggal Selesai</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Total Harga</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Sopir</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Status</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($active_bookings as $booking): ?>
                            <tr class="border-b border-gray-600">
                                <td class="py-4 px-4 text-gray-300"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo $booking['pickup_time'] ? date('H:i', strtotime($booking['pickup_time'])) : '-'; ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo date('d M Y', strtotime($booking['end_date'])); ?></td>
                                <td class="py-4 px-4 text-gray-300">Rp <?php echo number_format($booking['total_price'], 2, ',', '.'); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo $booking['driver_name'] ? htmlspecialchars($booking['driver_name']) : 'Tanpa Sopir'; ?></td>
                                <td class="py-4 px-4">
                                    <span class="px-3 py-1 text-xs font-bold rounded-full
                                        <?php
                                        switch ($booking['status']) {
                                            case 'dikonfirmasi':
                                                echo 'bg-green-900/50 text-green-300';
                                                break;
                                            case 'ongoing':
                                                echo 'bg-blue-900/50 text-blue-300';
                                                break;
                                            default:
                                                echo 'bg-yellow-900/50 text-yellow-300';
                                                break;
                                        }
                                        ?>">
                                        <?php echo ucfirst(htmlspecialchars($booking['status'])); ?>
                                    </span>
                                    <?php if ($booking['status'] == 'dibatalkan' && $booking['rejection_reason']): ?>
                                        <div class="mt-2 p-2 bg-red-900/30 border border-red-700 rounded text-xs text-red-300">
                                            <strong>Alasan Penolakan:</strong><br>
                                            <?php echo htmlspecialchars($booking['rejection_reason']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="text-green-300 text-sm">Aktif</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-300 py-8">Tidak ada pemesanan aktif.</p>
        <?php endif; ?>
    </div>

    <!-- Pemesanan Selesai -->
    <h2 class="text-2xl font-bold text-white mb-6">Pemesanan Selesai</h2>
    <div class="card card-body">
        <?php
        $current_date = date('Y-m-d');
        $completed_bookings_list = array_filter($bookings, function ($b) use ($current_date) {
            // Booking selesai jika status selesai atau (status dikonfirmasi/ongoing tapi sudah lewat tanggal end_date)
            if ($b['status'] == 'selesai') {
                return true;
            }
            if (in_array($b['status'], ['dikonfirmasi', 'ongoing'])) {
                return strtotime($b['end_date']) < strtotime($current_date);
            }
            return false;
        });

        // Include cancelled bookings in completed list for display
        $cancelled_bookings = array_filter($bookings, function ($b) {
            return $b['status'] == 'dibatalkan';
        });
        $all_completed = array_merge($completed_bookings_list, $cancelled_bookings);
        ?>
        <?php if (count($all_completed) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead class="border-b border-gray-600">
                        <tr>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Mobil</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Tanggal Mulai</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Tanggal Selesai</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Total Harga</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Sopir</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Status</th>
                            <th class="py-3 px-4 text-sm font-semibold text-white">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_completed as $booking): ?>
                            <tr class="border-b border-gray-600">
                                <td class="py-4 px-4 text-gray-300"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo date('d M Y', strtotime($booking['start_date'])); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo date('d M Y', strtotime($booking['end_date'])); ?></td>
                                <td class="py-4 px-4 text-gray-300">Rp <?php echo number_format($booking['total_price'], 2, ',', '.'); ?></td>
                                <td class="py-4 px-4 text-gray-300"><?php echo $booking['driver_name'] ? htmlspecialchars($booking['driver_name']) : 'Tanpa Sopir'; ?></td>
                                <td class="py-4 px-4">
                                    <span class="px-3 py-1 text-xs font-bold rounded-full
                                        <?php
                                        if ($booking['status'] == 'selesai') {
                                            echo 'bg-blue-900/50 text-blue-300';
                                        } elseif ($booking['status'] == 'dibatalkan') {
                                            echo 'bg-red-900/50 text-red-300';
                                        } else {
                                            echo 'bg-gray-900/50 text-gray-300';
                                        }
                                        ?>">
                                        <?php
                                        if ($booking['status'] == 'selesai') {
                                            echo 'Selesai';
                                        } elseif ($booking['status'] == 'dibatalkan') {
                                            echo 'Ditolak';
                                        } else {
                                            echo ucfirst(htmlspecialchars($booking['status']));
                                        }
                                        ?>
                                    </span>
                                    <?php if ($booking['status'] == 'dibatalkan' && $booking['rejection_reason']): ?>
                                        <div class="mt-2 p-2 bg-red-900/30 border border-red-700 rounded text-xs text-red-300">
                                            <strong>Alasan Penolakan:</strong><br>
                                            <?php echo htmlspecialchars($booking['rejection_reason']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="text-blue-300 text-sm">Selesai</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-300 py-8">Belum ada pemesanan yang selesai.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('form[action="payment.php"]').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                try {
                    const bookingId = this.querySelector('input[name="booking_id"]').value;
                    console.log('Submitting payment form for booking:', bookingId);
                    sessionStorage.setItem('current_booking_id', bookingId);
                } catch (err) {
                    console.error('Error in form submission:', err);
                    e.preventDefault();
                }
            });
        });
    });
</script>

<?php include '../includes/footer.php'; ?>