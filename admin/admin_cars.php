<?php
/**
 * Halaman Manajemen Mobil Admin
 *
 * Menampilkan tabel semua mobil dengan informasi lengkap termasuk
 * brand, model, vendor, harga, gambar, dan status ketersediaan.
 * Admin dapat melihat, menambah, mengedit, dan menghapus mobil.
 */

include '../config/database.php';
include '../includes/admin_header.php';

// Cek apakah pengguna sudah login, jika belum redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

// Cek apakah pengguna memiliki role admin (role_id = 4), jika tidak redirect ke dashboard
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 4) {
    header('Location: dashboard.php');
    exit();
}

// Membuat koneksi ke database
$database = new Database();
$db = $database->connect();

// Mengambil data role pengguna untuk verifikasi tambahan
$user_id = $_SESSION['user_id'];
$user_query = "SELECT role_id FROM users WHERE user_id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Jika data user tidak ditemukan atau bukan admin, redirect ke dashboard
if (!$user || $user['role_id'] != 4) {
    header('Location: dashboard.php');
    exit();
}

// Query untuk mengambil data semua mobil beserta informasi vendor
$cars_query = "
    SELECT c.car_id, c.brand, c.model, c.year, c.is_available, c.harga_harian, c.image_url, v.vendor_name
    FROM cars c
    LEFT JOIN vendors v ON c.vendor_id = v.vendor_id
    ORDER BY c.car_id ASC
";
$cars_stmt = $db->query($cars_query);
$cars = $cars_stmt->fetch_all(MYSQLI_ASSOC);
?>

<!-- Container utama halaman -->
<div class="container mx-auto px-4 py-12">
    <!-- Header Section -->
    <div class="text-center mb-12">
        <div class="relative inline-block mb-6">
            <div class="w-20 h-20 bg-gradient-to-br from-red-400 to-red-600 rounded-full flex items-center justify-center mx-auto shadow-2xl">
                <i class="fas fa-car text-3xl text-gray-900"></i>
            </div>
            <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-green-500 rounded-full border-4 border-gray-900 flex items-center justify-center">
                <i class="fas fa-key text-xs text-white"></i>
            </div>
        </div>
        <h1 class="text-5xl font-bold brand-text mb-2">Manajemen Mobil</h1>
        <p class="text-gray-400 text-xl">Kelola semua mobil dalam sistem</p>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
        <?php
        $total_cars = count($cars);
        $available_cars = count(array_filter($cars, function($c) { return $c['is_available'] == 1; }));
        $rented_cars = count(array_filter($cars, function($c) { return $c['is_available'] == 0; }));
        $total_revenue = array_sum(array_column($cars, 'harga_harian'));
        ?>
        <div class="bg-gradient-to-br from-red-500/10 to-red-600/10 border border-red-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-400 text-sm font-medium">Total Mobil</p>
                    <p class="text-2xl font-bold text-white"><?php echo $total_cars; ?></p>
                </div>
                <div class="w-12 h-12 bg-red-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-car text-red-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-green-500/10 to-green-600/10 border border-green-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-400 text-sm font-medium">Tersedia</p>
                    <p class="text-2xl font-bold text-white"><?php echo $available_cars; ?></p>
                </div>
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-blue-500/10 to-blue-600/10 border border-blue-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-400 text-sm font-medium">Sedang Disewa</p>
                    <p class="text-2xl font-bold text-white"><?php echo $rented_cars; ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-yellow-500/10 to-orange-500/10 border border-yellow-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-yellow-400 text-sm font-medium">Total Harga</p>
                    <p class="text-lg font-bold text-white">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-dollar-sign text-yellow-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-sm rounded-2xl border border-gray-700/50 shadow-2xl overflow-hidden">
        <div class="p-8 border-b border-gray-700/50">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-list text-yellow-400 mr-3"></i>
                        Daftar Mobil
                    </h2>
                    <p class="text-gray-400 mt-1">Kelola semua mobil yang tersedia</p>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <input type="text" id="searchInput" placeholder="Cari mobil..." 
                               class="pl-10 pr-4 py-2 bg-gray-700/50 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                    <a href="add_car.php" class="bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-400 hover:to-yellow-500 text-gray-900 font-bold py-2 px-6 rounded-lg transition-all duration-300 shadow-lg hover:shadow-xl flex items-center">
                        <i class="fas fa-plus mr-2"></i>Tambah Mobil
                    </a>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-800/50">
                    <tr>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">ID</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Mobil</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Vendor</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Tahun</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Harga</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Gambar</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Status</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    <?php foreach ($cars as $car): ?>
                        <tr class="hover:bg-gray-800/30 transition-colors duration-200">
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-hashtag text-yellow-400 text-xs"></i>
                                    </div>
                                    <span class="text-white font-medium"><?php echo htmlspecialchars($car['car_id']); ?></span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-12 h-12 bg-red-500/20 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-car text-red-400"></i>
                                    </div>
                                    <div>
                                        <div class="text-white font-medium"><?php echo htmlspecialchars($car['brand']); ?></div>
                                        <div class="text-gray-400 text-sm"><?php echo htmlspecialchars($car['model']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-store text-purple-400"></i>
                                    </div>
                                    <span class="text-white"><?php echo htmlspecialchars($car['vendor_name'] ?? 'N/A'); ?></span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="text-white font-medium"><?php echo htmlspecialchars($car['year']); ?></span>
                            </td>
                            <td class="py-4 px-6">
                                <span class="text-green-400 font-bold">Rp <?php echo number_format($car['harga_harian'], 0, ',', '.'); ?></span>
                            </td>
                            <td class="py-4 px-6">
                                <?php if (!empty($car['image_url'])): ?>
                                    <?php
                                    $image_path = $car['image_url'];
                                    if (!file_exists('../' . $image_path) && strpos($image_path, 'http') !== 0) {
                                        $filename = basename($image_path);
                                        if (file_exists('../uploads/cars/' . $filename)) {
                                            $image_path = 'uploads/cars/' . $filename;
                                        } elseif (file_exists('../images/' . $filename)) {
                                            $image_path = 'images/' . $filename;
                                        } elseif (file_exists('../' . $image_path)) {
                                        } else {
                                            $image_path = 'images/placeholder.jpg';
                                        }
                                    }
                                    $render_path = $image_path;
                                    if (strpos($render_path, 'http://') === 0 || strpos($render_path, 'https://') === 0) {
                                        $img_url = $render_path;
                                    } else {
                                        $img_url = '/web-rental/' . ltrim($render_path, '/');
                                    }
                                    ?>
                                    <div class="relative group">
                                        <img src="<?php echo htmlspecialchars($img_url); ?>"
                                            alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>"
                                            class="w-16 h-16 object-cover rounded-lg border border-gray-600 group-hover:border-yellow-400 transition-colors"
                                            onerror="this.src='/web-rental/images/placeholder.jpg'">
                                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-all rounded-lg flex items-center justify-center">
                                            <i class="fas fa-eye text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-600 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 text-xs font-bold rounded-full
                                    <?php echo $car['is_available'] ? 'bg-green-500/20 text-green-300 border border-green-500/30' : 'bg-red-500/20 text-red-300 border border-red-500/30'; ?>">
                                    <i class="fas fa-<?php echo $car['is_available'] ? 'check-circle' : 'times-circle'; ?> mr-1"></i>
                                    <?php echo $car['is_available'] ? 'Tersedia' : 'Disewa'; ?>
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center space-x-2">
                                    <a href="edit_car.php?id=<?php echo $car['car_id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30 hover:bg-blue-500/30 transition-colors">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    <a href="delete_car.php?id=<?php echo $car['car_id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30 hover:bg-red-500/30 transition-colors" 
                                       onclick="return confirm('Hapus mobil ini?')">
                                        <i class="fas fa-trash mr-1"></i>Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($cars)): ?>
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-car text-gray-400 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-400 mb-2">Tidak ada mobil</h3>
                <p class="text-gray-500">Belum ada mobil yang terdaftar dalam sistem</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Search functionality
    document.getElementById('searchInput').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
</script>


<?php include '../includes/footer.php'; ?>