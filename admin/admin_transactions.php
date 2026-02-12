<?php
include '../config/database.php';
include '../includes/admin_header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek role untuk akses admin (hanya role 4)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    header('Location: dashboard.php');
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
    header('Location: dashboard.php');
    exit();
}

// Initialize variables for initial load
$transactions = [];
$total_transactions = 0;
$completed_transactions = 0;
$pending_transactions = 0;
$cancelled_transactions = 0;
$total_revenue = 0;
$total_commission = 0;

// Only load data if not an AJAX request
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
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

    // Hitung statistik transaksi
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

    // Filter berdasarkan status jika ada
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
    if ($status_filter != 'all') {
        $transactions = array_filter($transactions, function ($t) use ($status_filter) {
            return $t['booking_status'] == $status_filter;
        });
    }

    // Filter berdasarkan tanggal jika ada
    $date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

    if (!empty($date_from) && !empty($date_to)) {
        $transactions = array_filter($transactions, function ($t) use ($date_from, $date_to) {
            $booking_date = date('Y-m-d', strtotime($t['booking_date']));
            return $booking_date >= $date_from && $booking_date <= $date_to;
        });
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold brand-text mb-2">Laporan Transaksi Lengkap</h1>
            <p class="text-gray-300">Data booking dan pembayaran semua pengguna</p>
        </div>
        <div class="mt-4 md:mt-0">
            <a href="admin.php" class="bg-gray-700 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Statistik Ringkas -->
    <div id="stats_container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-gradient-to-br from-blue-500/20 to-blue-600/20 backdrop-blur-sm rounded-xl p-6 border border-blue-400/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-400 font-medium">Total Transaksi</p>
                    <p class="text-3xl font-bold text-blue-400 mt-1"><?php echo $total_transactions; ?></p>
                </div>
                <div class="bg-blue-500/20 p-3 rounded-lg">
                    <i class="fas fa-receipt text-3xl text-blue-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500/20 to-green-600/20 backdrop-blur-sm rounded-xl p-6 border border-green-400/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-400 font-medium">Transaksi Selesai</p>
                    <p class="text-3xl font-bold text-green-400 mt-1"><?php echo $completed_transactions; ?></p>
                </div>
                <div class="bg-green-500/20 p-3 rounded-lg">
                    <i class="fas fa-check-circle text-3xl text-green-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-yellow-500/20 to-yellow-600/20 backdrop-blur-sm rounded-xl p-6 border border-yellow-400/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-400 font-medium">Total Pendapatan</p>
                    <p class="text-3xl font-bold text-yellow-400 mt-1">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></p>
                </div>
                <div class="bg-yellow-500/20 p-3 rounded-lg">
                    <i class="fas fa-money-bill-wave text-3xl text-yellow-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-purple-500/20 to-purple-600/20 backdrop-blur-sm rounded-xl p-6 border border-purple-400/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-400 font-medium">Total Komisi Driver</p>
                    <p class="text-3xl font-bold text-purple-400 mt-1">Rp <?php echo number_format($total_commission, 0, ',', '.'); ?></p>
                </div>
                <div class="bg-purple-500/20 p-3 rounded-lg">
                    <i class="fas fa-user-tie text-3xl text-purple-400"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-gray-800/50 backdrop-blur-sm rounded-xl p-6 mb-8 border border-gray-600/30">
        <h3 class="text-lg font-bold text-white mb-4">Filter Data</h3>
        <form id="filter_form" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-gray-300 text-sm mb-2">Status</label>
                <select name="status" id="status_filter" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    <option value="all">Semua Status</option>
                    <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                    <option value="menunggu_konfirmasi_pembayaran">Menunggu Konfirmasi Pembayaran</option>
                    <option value="dikonfirmasi">Dikonfirmasi</option>
                    <option value="selesai">Selesai</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>
            <div>
                <label class="block text-gray-300 text-sm mb-2">Tanggal Dari</label>
                <input type="date" name="date_from" id="date_from_filter" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400">
            </div>
            <div>
                <label class="block text-gray-300 text-sm mb-2">Tanggal Sampai</label>
                <input type="date" name="date_to" id="date_to_filter" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400">
            </div>
            <div class="flex items-end">
                <button type="button" id="filter_btn" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded transition-colors">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Transaksi -->
    <div id="transactions_container" class="bg-gray-800/50 backdrop-blur-sm rounded-xl p-6 border border-gray-600/30">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-white">Detail Transaksi</h2>
            <div class="flex items-center space-x-4">
                <div class="text-sm text-gray-400">
                    Menampilkan <?php echo count($transactions); ?> transaksi
                </div>
                <a href="export_transactions.php?<?php echo http_build_query($_GET); ?>"
                    class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg transition-colors flex items-center mr-4">
                    <i class="fas fa-file-csv mr-2"></i>Export CSV
                </a>
                <a id="print_link" href="print_transactions.php?<?php echo http_build_query($_GET); ?>"
                    target="_blank"
                    class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg transition-colors flex items-center">
                    <i class="fas fa-print mr-2"></i>Cetak Laporan
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left">
                <thead class="border-b border-yellow-400/30">
                    <tr>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">ID Booking</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Tanggal Booking</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Customer</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Mobil</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Vendor</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Driver</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Periode Sewa</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Total Harga</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Komisi Driver</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Status</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Bukti Bayar</th>
                        <th class="py-3 px-4 text-sm font-semibold text-yellow-400">Foto KTP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr class="border-b border-gray-700 hover:bg-gray-700/30 transition-colors">
                            <td class="py-4 px-4">
                                <div class="font-mono text-sm">#<?php echo htmlspecialchars($transaction['booking_id']); ?></div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="text-sm text-gray-300"><?php echo date('d/m/Y H:i', strtotime($transaction['booking_date'])); ?></div>
                                <div class="text-xs text-gray-500"><?php echo date('l', strtotime($transaction['booking_date'])); ?></div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="text-sm font-medium text-white"><?php echo htmlspecialchars($transaction['customer_email']); ?></div>
                                <div class="text-xs text-gray-400">Role: <?php echo htmlspecialchars($transaction['customer_role']); ?></div>
                                <div class="text-xs text-gray-500">User ID: <?php echo $transaction['user_id']; ?></div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="text-sm font-medium text-white"><?php echo htmlspecialchars($transaction['brand'] . ' ' . $transaction['model']); ?></div>
                                <div class="text-xs text-gray-400">Plat: <?php echo htmlspecialchars($transaction['license_plate']); ?></div>
                                <div class="text-xs text-gray-500">Car ID: <?php echo $transaction['car_id']; ?></div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="text-sm text-gray-300"><?php echo htmlspecialchars($transaction['vendor_name']); ?></div>
                                <div class="text-xs text-gray-500">Vendor ID: <?php echo $transaction['vendor_id']; ?></div>
                            </td>
                            <td class="py-4 px-4">
                                <?php if ($transaction['driver_name']): ?>
                                    <div class="text-sm text-gray-300"><?php echo htmlspecialchars($transaction['driver_name']); ?></div>
                                    <div class="text-xs text-gray-400"><?php echo htmlspecialchars($transaction['driver_phone']); ?></div>
                                    <div class="text-xs text-gray-500">Driver ID: <?php echo $transaction['driver_id']; ?></div>
                                <?php else: ?>
                                    <span class="text-gray-500 text-sm">Tanpa Driver</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4">
                                <div class="text-sm text-gray-300">
                                    <?php echo date('d/m/Y', strtotime($transaction['start_date'])); ?> -
                                    <?php echo date('d/m/Y', strtotime($transaction['end_date'])); ?>
                                </div>
                                <div class="text-xs text-gray-400"><?php echo $transaction['duration_days']; ?> hari</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="text-lg font-bold text-green-400">Rp <?php echo number_format($transaction['total_price'], 0, ',', '.'); ?></div>
                            </td>
                            <td class="py-4 px-4">
                                <?php if ($transaction['driver_commission'] > 0): ?>
                                    <div class="text-sm font-medium text-purple-400">Rp <?php echo number_format($transaction['driver_commission'], 0, ',', '.'); ?></div>
                                <?php else: ?>
                                    <span class="text-gray-500 text-sm">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-3 py-1 text-xs font-bold rounded-full
                                    <?php
                                    switch ($transaction['booking_status']) {
                                        case 'menunggu_pembayaran':
                                            echo 'bg-yellow-500/30 text-yellow-300';
                                            break;
                                        case 'menunggu_konfirmasi_pembayaran':
                                            echo 'bg-orange-500/30 text-orange-300';
                                            break;
                                        case 'dikonfirmasi':
                                            echo 'bg-blue-500/30 text-blue-300';
                                            break;
                                        case 'selesai':
                                            echo 'bg-emerald-500/30 text-emerald-300';
                                            break;
                                        case 'dibatalkan':
                                            echo 'bg-red-500/30 text-red-300';
                                            break;
                                        default:
                                            echo 'bg-gray-500/30 text-gray-300';
                                    }
                                    ?>">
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
                            <td class="py-4 px-4">
                                <?php if (!empty($transaction['payment_proof'])): ?>
                                    <a href="/web-rental/<?php echo htmlspecialchars($transaction['payment_proof']); ?>"
                                        target="_blank"
                                        class="inline-block bg-blue-500 hover:bg-blue-600 text-white text-xs font-bold py-1 px-2 rounded transition-colors">
                                        <i class="fas fa-eye mr-1"></i>Lihat
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-500 text-sm">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4">
                                <?php if (!empty($transaction['ktp_photo'])): ?>
                                    <a href="/web-rental/<?php echo htmlspecialchars($transaction['ktp_photo']); ?>"
                                        target="_blank"
                                        class="inline-block bg-green-500 hover:bg-green-600 text-white text-xs font-bold py-1 px-2 rounded transition-colors">
                                        <i class="fas fa-eye mr-1"></i>Lihat
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-500 text-sm">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-4xl text-gray-600 mb-4"></i>
                <p class="text-gray-400">Tidak ada data transaksi yang sesuai dengan filter.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const filterBtn = document.getElementById('filter_btn');
        const statusFilter = document.getElementById('status_filter');
        const dateFromFilter = document.getElementById('date_from_filter');
        const dateToFilter = document.getElementById('date_to_filter');

        filterBtn.addEventListener('click', function() {
            const status = statusFilter.value;
            const dateFrom = dateFromFilter.value;
            const dateTo = dateToFilter.value;

            // Show loading state
            filterBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading...';
            filterBtn.disabled = true;

            // Make AJAX request
            fetch('fetch_transactions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        status: status,
                        date_from: dateFrom,
                        date_to: dateTo
                    })
                })
                .then(response => response.json())
                .then(data => {
                    // Update stats
                    updateStats(data.stats);

                    // Update transactions table
                    updateTransactionsTable(data.transactions);

                    // Update print link with current filters
                    updatePrintLink(status, dateFrom, dateTo);

                    // Reset button
                    filterBtn.innerHTML = '<i class="fas fa-filter mr-2"></i>Filter';
                    filterBtn.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memuat data. Silakan coba lagi.');
                    filterBtn.innerHTML = '<i class="fas fa-filter mr-2"></i>Filter';
                    filterBtn.disabled = false;
                });
        });

        function updatePrintLink(status, dateFrom, dateTo) {
            const printLink = document.getElementById('print_link');
            const params = new URLSearchParams();

            if (status && status !== 'all') {
                params.append('status', status);
            }
            if (dateFrom) {
                params.append('date_from', dateFrom);
            }
            if (dateTo) {
                params.append('date_to', dateTo);
            }

            printLink.href = 'print_transactions.php?' + params.toString();
        }

        function updateStats(stats) {
            const statsContainer = document.getElementById('stats_container');
            statsContainer.innerHTML = `
            <div class="bg-gradient-to-br from-blue-500/20 to-blue-600/20 backdrop-blur-sm rounded-xl p-6 border border-blue-400/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-400 font-medium">Total Transaksi</p>
                        <p class="text-3xl font-bold text-blue-400 mt-1">${stats.total_transactions}</p>
                    </div>
                    <div class="bg-blue-500/20 p-3 rounded-lg">
                        <i class="fas fa-receipt text-3xl text-blue-400"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500/20 to-green-600/20 backdrop-blur-sm rounded-xl p-6 border border-green-400/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-400 font-medium">Transaksi Selesai</p>
                        <p class="text-3xl font-bold text-green-400 mt-1">${stats.completed_transactions}</p>
                    </div>
                    <div class="bg-green-500/20 p-3 rounded-lg">
                        <i class="fas fa-check-circle text-3xl text-green-400"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-yellow-500/20 to-yellow-600/20 backdrop-blur-sm rounded-xl p-6 border border-yellow-400/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-400 font-medium">Total Pendapatan</p>
                        <p class="text-3xl font-bold text-yellow-400 mt-1">Rp ${stats.total_revenue.toLocaleString('id-ID')}</p>
                    </div>
                    <div class="bg-yellow-500/20 p-3 rounded-lg">
                        <i class="fas fa-money-bill-wave text-3xl text-yellow-400"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500/20 to-purple-600/20 backdrop-blur-sm rounded-xl p-6 border border-purple-400/30">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-400 font-medium">Total Komisi Driver</p>
                        <p class="text-3xl font-bold text-purple-400 mt-1">Rp ${stats.total_commission.toLocaleString('id-ID')}</p>
                    </div>
                    <div class="bg-purple-500/20 p-3 rounded-lg">
                        <i class="fas fa-user-tie text-3xl text-purple-400"></i>
                    </div>
                </div>
            </div>
        `;
        }

        function updateTransactionsTable(transactions) {
            const container = document.getElementById('transactions_container');
            const header = container.querySelector('.flex.justify-between.items-center.mb-6');
            const tableContainer = container.querySelector('.overflow-x-auto');

            // Update count
            const countDiv = header.querySelector('.text-sm.text-gray-400');
            countDiv.textContent = `Menampilkan ${transactions.length} transaksi`;

            // Generate table body
            let tableBody = '';
            if (transactions.length > 0) {
                transactions.forEach(transaction => {
                    const bookingDate = new Date(transaction.booking_date);
                    const startDate = new Date(transaction.start_date);
                    const endDate = new Date(transaction.end_date);

                    let statusClass = '';
                    switch (transaction.booking_status) {
                        case 'menunggu_pembayaran':
                            statusClass = 'bg-yellow-500/30 text-yellow-300';
                            break;
                        case 'menunggu_konfirmasi_pembayaran':
                            statusClass = 'bg-orange-500/30 text-orange-300';
                            break;
                        case 'dikonfirmasi':
                            statusClass = 'bg-blue-500/30 text-blue-300';
                            break;
                        case 'selesai':
                            statusClass = 'bg-emerald-500/30 text-emerald-300';
                            break;
                        case 'dibatalkan':
                            statusClass = 'bg-red-500/30 text-red-300';
                            break;
                        default:
                            statusClass = 'bg-gray-500/30 text-gray-300';
                    }

                    const statusText = transaction.booking_status === 'menunggu_konfirmasi_pembayaran' ? 'Menunggu Konfirmasi' : transaction.booking_status.charAt(0).toUpperCase() + transaction.booking_status.slice(1);

                    tableBody += `
                    <tr class="border-b border-gray-700 hover:bg-gray-700/30 transition-colors">
                        <td class="py-4 px-4">
                            <div class="font-mono text-sm">#${transaction.booking_id}</div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="text-sm text-gray-300">${bookingDate.toLocaleDateString('id-ID')} ${bookingDate.toLocaleTimeString('id-ID', {hour: '2-digit', minute:'2-digit'})}</div>
                            <div class="text-xs text-gray-500">${bookingDate.toLocaleDateString('id-ID', {weekday: 'long'})}</div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="text-sm font-medium text-white">${transaction.customer_email}</div>
                            <div class="text-xs text-gray-400">Role: ${transaction.customer_role}</div>
                            <div class="text-xs text-gray-500">User ID: ${transaction.user_id}</div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="text-sm font-medium text-white">${transaction.brand} ${transaction.model}</div>
                            <div class="text-xs text-gray-400">Plat: ${transaction.license_plate}</div>
                            <div class="text-xs text-gray-500">Car ID: ${transaction.car_id}</div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="text-sm text-gray-300">${transaction.vendor_name}</div>
                            <div class="text-xs text-gray-500">Vendor ID: ${transaction.vendor_id}</div>
                        </td>
                        <td class="py-4 px-4">
                            ${transaction.driver_name ? `
                                <div class="text-sm text-gray-300">${transaction.driver_name}</div>
                                <div class="text-xs text-gray-400">${transaction.driver_phone}</div>
                                <div class="text-xs text-gray-500">Driver ID: ${transaction.driver_id}</div>
                            ` : '<span class="text-gray-500 text-sm">Tanpa Driver</span>'}
                        </td>
                        <td class="py-4 px-4">
                            <div class="text-sm text-gray-300">
                                ${startDate.toLocaleDateString('id-ID')} -
                                ${endDate.toLocaleDateString('id-ID')}
                            </div>
                            <div class="text-xs text-gray-400">${transaction.duration_days} hari</div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="text-lg font-bold text-green-400">Rp ${transaction.total_price.toLocaleString('id-ID')}</div>
                        </td>
                        <td class="py-4 px-4">
                            ${transaction.driver_commission > 0 ? `
                                <div class="text-sm font-medium text-purple-400">Rp ${transaction.driver_commission.toLocaleString('id-ID')}</div>
                            ` : '<span class="text-gray-500 text-sm">-</span>'}
                        </td>
                        <td class="py-4 px-4">
                            <span class="px-3 py-1 text-xs font-bold rounded-full ${statusClass}">
                                ${statusText}
                            </span>
                        </td>
                        <td class="py-4 px-4">
                            ${transaction.payment_proof ? `
                                <a href="/web-rental/${transaction.payment_proof}"
                                    target="_blank"
                                    class="inline-block bg-blue-500 hover:bg-blue-600 text-white text-xs font-bold py-1 px-2 rounded transition-colors">
                                    <i class="fas fa-eye mr-1"></i>Lihat
                                </a>
                            ` : '<span class="text-gray-500 text-sm">-</span>'}
                        </td>
                        <td class="py-4 px-4">
                            ${transaction.ktp_photo ? `
                                <a href="/web-rental/${transaction.ktp_photo}"
                                    target="_blank"
                                    class="inline-block bg-green-500 hover:bg-green-600 text-white text-xs font-bold py-1 px-2 rounded transition-colors">
                                    <i class="fas fa-eye mr-1"></i>Lihat
                                </a>
                            ` : '<span class="text-gray-500 text-sm">-</span>'}
                        </td>
                    </tr>
                `;
                });
            }

            // Update table body
            const tbody = tableContainer.querySelector('tbody');
            tbody.innerHTML = tableBody;

            // Update empty state
            const existingEmpty = container.querySelector('.text-center.py-12');
            if (transactions.length === 0) {
                if (!existingEmpty) {
                    const emptyDiv = document.createElement('div');
                    emptyDiv.className = 'text-center py-12';
                    emptyDiv.innerHTML = `
                    <i class="fas fa-inbox text-4xl text-gray-600 mb-4"></i>
                    <p class="text-gray-400">Tidak ada data transaksi yang sesuai dengan filter.</p>
                `;
                    container.appendChild(emptyDiv);
                }
            } else if (existingEmpty) {
                existingEmpty.remove();
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>