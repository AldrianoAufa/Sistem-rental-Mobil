<?php
include '../config/database.php';
include '../includes/header.php';

// Cek jika pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek jika car_id disediakan
if (!isset($_GET['car_id']) || empty($_GET['car_id'])) {
    echo "<div class='container mx-auto text-center py-12'><p class='text-red-500'>Mobil tidak ditemukan. Silakan pilih mobil dari halaman utama.</p></div>";
    include '../includes/footer.php';
    exit();
}

// Membuat instance dari Database
$database = new Database();
$db = $database->connect();

// Mengambil data pengguna
$user_query = "SELECT * FROM users WHERE user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param("i", $_SESSION['user_id']);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

// Mengambil detail mobil spesifik
$car_query = "SELECT c.*, v.vendor_name FROM cars c JOIN vendors v ON c.vendor_id = v.vendor_id WHERE c.car_id = ?";
$car_stmt = $db->prepare($car_query);
$car_stmt->bind_param("i", $_GET['car_id']);
$car_stmt->execute();
$selected_car = $car_stmt->get_result()->fetch_assoc();

if (!$selected_car) {
    echo "<div class='container mx-auto text-center py-12'><p class='text-red-500'>Mobil tidak ditemukan atau tidak tersedia.</p></div>";
    include '../includes/footer.php';
    exit();
}



// Query untuk mengambil sopir yang aktif dari vendor yang sama dengan mobil
$driver_query = "SELECT d.* FROM drivers d WHERE d.driver_status = 'available' AND d.vendor_id = ?";
$driver_stmt = $db->prepare($driver_query);
$driver_stmt->bind_param("i", $selected_car['vendor_id']);
$driver_stmt->execute();
$drivers = $driver_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Query untuk mengambil booking aktif untuk mobil ini (exclude cancelled)
$bookings_query = "SELECT start_date, end_date FROM bookings WHERE car_id = ? AND status NOT IN ('dibatalkan', 'selesai', 'cancelled', 'completed') ORDER BY start_date";
$bookings_stmt = $db->prepare($bookings_query);
$bookings_stmt->bind_param("i", $_GET['car_id']);
$bookings_stmt->execute();
$bookings = $bookings_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Hitung tanggal minimal (hari ini)
$today = date('Y-m-d');

?>

<div class="container mx-auto px-4 py-12">
    <!-- Error Message -->
    <?php if (isset($_SESSION['booking_error'])): ?>
        <div class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded-lg mb-6">
            <div class="flex items-center">
                <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <?php echo htmlspecialchars($_SESSION['booking_error']); ?>
            </div>
        </div>
        <?php unset($_SESSION['booking_error']); ?>
    <?php endif; ?>

    <!-- Success Message -->
    <?php if (isset($_SESSION['booking_success'])): ?>
        <div class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded-lg mb-6">
            <div class="flex items-center">
                <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <?php echo htmlspecialchars($_SESSION['booking_success']); ?>
            </div>
        </div>
        <?php unset($_SESSION['booking_success']); ?>
    <?php endif; ?>

    <h1 class="text-3xl font-bold brand-text mb-8">Formulir Pemesanan</h1>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Detail Mobil Terpilih -->
        <div class="lg:col-span-1">
            <div class="card card-body">
                <h2 class="text-xl font-bold text-white mb-4">Detail Mobil</h2>
                <div class="space-y-4">
                    <div class="flex items-center space-x-6">
                        <?php
                        $basePath = str_replace('\\', '/', dirname(dirname($_SERVER['PHP_SELF'])));
                        $imagePath = $selected_car['image_url']; // Use direct image URL

                        if (empty($imagePath)) {
                            $imagePath = 'images/placeholder.jpg'; // Fallback if no image
                        }
                        ?>
                        <img src="/web-rental/<?php echo htmlspecialchars($selected_car['image_url']); ?>"
                            alt="<?php echo htmlspecialchars($selected_car['brand'] . ' ' . $selected_car['model']); ?>"
                            class="w-48 h-48 object-cover rounded-lg">
                        <div class="flex-1">
                            <h3 class="text-2xl font-bold text-white mb-2"><?php echo htmlspecialchars($selected_car['brand'] . ' ' . $selected_car['model']); ?> (<?php echo htmlspecialchars($selected_car['year']); ?>)</h3>
                            <p class="text-gray-300"><?php echo htmlspecialchars($selected_car['description']); ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-400">Jenis Mobil:</span>
                            <p class="text-white font-semibold"><?php echo htmlspecialchars($selected_car['jenis_mobil']); ?></p>
                        </div>
                        <div>
                            <span class="text-gray-400">Transmisi:</span>
                            <p class="text-white font-semibold"><?php echo ucfirst(htmlspecialchars($selected_car['transmisi'])); ?></p>
                        </div>
                        <div>
                            <span class="text-gray-400">Jumlah Kursi:</span>
                            <p class="text-white font-semibold"><?php echo htmlspecialchars($selected_car['jumlah_kursi']); ?></p>
                        </div>
                        <div>
                            <span class="text-gray-400">No. Plat:</span>
                            <p class="text-white font-semibold"><?php echo htmlspecialchars($selected_car['license_plate']); ?></p>
                        </div>
                        <div>
                            <span class="text-gray-400">Vendor:</span>
                            <p class="text-white font-semibold"><?php echo htmlspecialchars($selected_car['vendor_name']); ?></p>
                        </div>
                    </div>
                    <div class="pt-4 border-t border-gray-600 space-y-2">
                        <p class="text-sm text-gray-300">Harian <span class="font-bold text-yellow-400">Rp <?php echo number_format($selected_car['harga_harian'], 0, ',', '.'); ?></span></p>
                        <p class="text-sm text-gray-300">Mingguan <span class="font-bold text-yellow-400">Rp <?php echo number_format($selected_car['harga_mingguan'], 0, ',', '.'); ?></span></p>
                        <p class="text-sm text-gray-300">Bulanan <span class="font-bold text-yellow-400">Rp <?php echo number_format($selected_car['harga_bulanan'], 0, ',', '.'); ?></span></p>
                        <p class="text-sm text-gray-300">Tahunan <span class="font-bold text-yellow-400">Rp <?php echo number_format($selected_car['harga_tahunan'], 0, ',', '.'); ?></span></p>
                    </div>

                    <!-- Booked Dates -->
                    <?php if (!empty($bookings)): ?>
                        <div class="pt-4 border-t border-gray-600">
                            <div class="bg-red-900/30 border border-red-500 rounded-lg p-4">
                                <h4 class="text-lg font-bold text-red-400 mb-3 flex items-center">
                                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    Tanggal Sudah Dipesan
                                </h4>
                                <ul class="space-y-2">
                                    <?php foreach ($bookings as $booking): ?>
                                        <li class="text-sm text-red-300 bg-red-800/20 rounded px-3 py-2 border border-red-700/50">
                                            <span class="font-semibold"><?php echo date('d M Y', strtotime($booking['start_date'])) . ' - ' . date('d M Y', strtotime($booking['end_date'])); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <p class="text-xs text-red-400 mt-3 italic">Mobil tidak tersedia pada tanggal-tanggal tersebut</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Booking Form -->
        <div class="lg:col-span-2">
            <h2 class="text-xl font-bold text-white mb-4">Detail Pemesanan</h2>
            <form id="booking_form" action="process_booking.php" method="POST" class="card card-body">
                <!-- Hidden inputs for car data -->
                <input type="hidden" name="car_id" value="<?php echo htmlspecialchars($selected_car['car_id']); ?>">
                <input type="hidden" name="harga_harian" value="<?php echo htmlspecialchars($selected_car['harga_harian']); ?>">
                <input type="hidden" name="harga_mingguan" value="<?php echo htmlspecialchars($selected_car['harga_mingguan']); ?>">
                <input type="hidden" name="harga_bulanan" value="<?php echo htmlspecialchars($selected_car['harga_bulanan']); ?>">
                <input type="hidden" name="harga_tahunan" value="<?php echo htmlspecialchars($selected_car['harga_tahunan']); ?>">

                <!-- Selected Car Info -->
                <div id="selected_car_info" class="mb-6">
                    <h3 class="text-lg font-bold text-yellow-400 mb-2">Mobil Terpilih</h3>
                    <div class="flex items-center space-x-4">

                        <div>
                            <p id="car_brand_model" class="text-white font-bold"><?php echo htmlspecialchars($selected_car['brand'] . ' ' . $selected_car['model']); ?></p>
                            <p id="car_year" class="text-gray-300"><?php echo htmlspecialchars($selected_car['year']); ?></p>
                            <p id="car_description" class="text-gray-300 text-sm"><?php echo htmlspecialchars($selected_car['description']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Rental Period -->
                <div class="mb-4">
                    <label for="rental_period" class="block text-gray-300 mb-2">Periode Sewa</label>
                    <select id="rental_period" name="rental_period" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent" required>
                        <option value="">Pilih Periode</option>
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                    </select>
                </div>

                <!-- Number of Periods -->
                <div class="mb-4">
                    <label for="jumlah_periode" class="block text-gray-300 mb-2">Jumlah Periode</label>
                    <input type="number" id="jumlah_periode" name="jumlah_periode" min="1" value="1" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent" required>
                    <p id="periode_label" class="text-gray-300 text-sm mt-1">Masukkan jumlah hari/minggu/bulan/tahun</p>
                </div>

                <!-- Start Date -->
                <div class="mb-4">
                    <label for="start_date" class="block text-gray-300 mb-2">Tanggal Mulai</label>
                    <input type="date" id="start_date" name="start_date" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent" min="<?php echo $today; ?>" required>
                </div>

                <!-- End Date (Read-only) -->
                <div class="mb-4">
                    <label for="end_date" class="block text-gray-300 mb-2">Tanggal Selesai</label>
                    <input type="date" id="end_date" name="end_date" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded bg-gray-800 cursor-not-allowed" readonly required>
                </div>

                <!-- With Driver -->
                <div class="mb-4">
                    <label class="flex items-center text-gray-300">
                        <input type="checkbox" id="with_driver" name="with_driver" class="mr-2">
                        Sewa dengan Sopir
                    </label>
                </div>

                <!-- Driver Selection -->
                <div id="driver_selection" class="mb-4 hidden">
                    <label for="driver_id" class="block text-gray-300 mb-2">Pilih Sopir</label>
                    <select id="driver_id" name="driver_id" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent">
                        <option value="">Pilih Sopir</option>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?php echo $driver['driver_id']; ?>"><?php echo htmlspecialchars($driver['driver_name']); ?> - <?php echo htmlspecialchars($driver['driver_phone']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Pickup Time -->
                    <div class="mt-4">
                        <label for="pickup_time" class="block text-gray-300 mb-2">Waktu Jemput</label>
                        <input type="time" id="pickup_time" name="pickup_time" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent">
                    </div>

                    <!-- Pickup Location -->
                    <div class="mt-4">
                        <label for="pickup_location" class="block text-gray-300 mb-2">Lokasi Jemput</label>
                        <textarea id="pickup_location" name="pickup_location" rows="3" placeholder="Masukkan alamat lengkap lokasi penjemputan" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"></textarea>
                    </div>

                    <!-- Dropoff Location -->
                    <div class="mt-4">
                        <label for="dropoff_location" class="block text-gray-300 mb-2">Lokasi Pengantaran</label>
                        <textarea id="dropoff_location" name="dropoff_location" rows="3" placeholder="Masukkan alamat lengkap lokasi pengantaran" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"></textarea>
                    </div>

                    <!-- Notes -->
                    <div class="mt-4">
                        <label for="notes" class="block text-gray-300 mb-2">Catatan Tambahan</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Catatan khusus untuk driver (opsional)" class="w-full p-2 bg-gray-700 border border-gray-600 text-white rounded focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"></textarea>
                    </div>
                </div>

                <!-- Total Price -->
                <div class="mb-4">
                    <p class="text-white">Total Harga: <span id="total_price" class="text-yellow-400 font-bold">Rp 0</span></p>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded shadow-md">
                    Pesan Sekarang
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const hargaHarian = <?php echo $selected_car['harga_harian']; ?>;
        const hargaMingguan = <?php echo $selected_car['harga_mingguan']; ?>;
        const hargaBulanan = <?php echo $selected_car['harga_bulanan']; ?>;
        const hargaTahunan = <?php echo $selected_car['harga_tahunan']; ?>;

        // Update period label and calculate end date when period changes
        document.getElementById('rental_period').addEventListener('change', function() {
            const period = this.value;
            const label = document.getElementById('periode_label');
            const jumlahInput = document.getElementById('jumlah_periode');
            const startDate = document.getElementById('start_date').value;

            if (period) {
                switch (period) {
                    case 'daily':
                        label.textContent = 'Masukkan jumlah hari';
                        break;
                    case 'weekly':
                        label.textContent = 'Masukkan jumlah minggu';
                        break;
                    case 'monthly':
                        label.textContent = 'Masukkan jumlah bulan';
                        break;
                    case 'yearly':
                        label.textContent = 'Masukkan jumlah tahun';
                        break;
                }
                jumlahInput.required = true;
            } else {
                label.textContent = 'Masukkan jumlah hari/minggu/bulan/tahun';
                jumlahInput.required = false;
            }

            if (startDate && jumlahInput.value > 0) {
                calculateEndDate();
            }
            updateTotalPrice();
        });

        // Calculate end date when start date or jumlah periode changes
        function calculateEndDate() {
            const period = document.getElementById('rental_period').value;
            const startDate = document.getElementById('start_date').value;
            const jumlah = parseInt(document.getElementById('jumlah_periode').value) || 1;
            const endDateInput = document.getElementById('end_date');

            if (period && startDate && jumlah > 0) {
                const start = new Date(startDate);
                let daysToAdd = 0;

                switch (period) {
                    case 'daily':
                        daysToAdd = jumlah * 1;
                        break;
                    case 'weekly':
                        daysToAdd = jumlah * 7;
                        break;
                    case 'monthly':
                        daysToAdd = jumlah * 30; // Approximate
                        break;
                    case 'yearly':
                        daysToAdd = jumlah * 365;
                        break;
                }

                const end = new Date(start);
                end.setDate(start.getDate() + daysToAdd);
                endDateInput.value = end.toISOString().split('T')[0];
            } else {
                endDateInput.value = '';
            }
        }

        document.getElementById('start_date').addEventListener('change', function() {
            calculateEndDate();
            updateTotalPrice();
        });

        document.getElementById('jumlah_periode').addEventListener('input', function() {
            calculateEndDate();
            updateTotalPrice();
        });

        // Driver toggle
        document.getElementById('with_driver').addEventListener('change', function() {
            var driverSelection = document.getElementById('driver_selection');
            if (this.checked) {
                driverSelection.classList.remove('hidden');
            } else {
                driverSelection.classList.add('hidden');
                document.getElementById('driver_id').value = '';
            }
            updateTotalPrice();
        });

        function updateTotalPrice() {
            const period = document.getElementById('rental_period').value;
            const jumlah = parseInt(document.getElementById('jumlah_periode').value) || 0;
            const withDriver = document.getElementById('with_driver').checked;

            let basePrice = 0;

            if (period && jumlah > 0) {
                switch (period) {
                    case 'daily':
                        basePrice = hargaHarian * jumlah;
                        break;
                    case 'weekly':
                        basePrice = hargaMingguan * jumlah;
                        break;
                    case 'monthly':
                        basePrice = hargaBulanan * jumlah;
                        break;
                    case 'yearly':
                        basePrice = hargaTahunan * jumlah;
                        break;
                    default:
                        basePrice = 0;
                }
            }

            // Add driver fee if selected
            const driverFee = withDriver ? 200000 : 0;

            const total = basePrice + driverFee;
            document.getElementById('total_price').textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        // Form validation
        document.getElementById('booking_form').addEventListener('submit', function(e) {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            const rentalPeriod = document.getElementById('rental_period').value;
            const jumlah = parseInt(document.getElementById('jumlah_periode').value) || 0;
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            if (!startDate || !endDate) {
                alert('Silakan isi tanggal mulai dan selesai.');
                e.preventDefault();
                return;
            }

            if (new Date(startDate) < today) {
                alert('Tanggal mulai tidak boleh di masa lalu.');
                e.preventDefault();
                return;
            }

            if (new Date(startDate) >= new Date(endDate)) {
                alert('Tanggal selesai harus setelah tanggal mulai.');
                e.preventDefault();
                return;
            }

            if (!rentalPeriod) {
                alert('Silakan pilih periode sewa.');
                e.preventDefault();
                return;
            }

            if (jumlah <= 0) {
                alert('Jumlah periode harus lebih dari 0.');
                e.preventDefault();
                return;
            }

            if (document.getElementById('with_driver').checked && !document.getElementById('driver_id').value) {
                alert('Silakan pilih sopir jika sewa dengan sopir.');
                e.preventDefault();
                return;
            }
        });
    });
</script>

<?php include '../includes/footer.php'; ?>