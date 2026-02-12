<?php
/**
 * Halaman Manajemen Pengguna Admin
 *
 * Menampilkan tabel semua pengguna yang sudah di-approve (customer, vendor, driver).
 * Admin dapat melihat informasi pengguna, menambah, mengedit, dan menghapus pengguna.
 * Tidak menampilkan admin lain untuk keamanan.
 */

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
$result_user = $user_stmt->get_result();
$user = $result_user->fetch_assoc();

if (!$user || $user['role_id'] != 4) {
    header('Location: dashboard.php');
    exit();
}

// Ambil data pengguna yang sudah approved (kecuali admin)
$users_query = "
    SELECT u.user_id, u.email, r.role_name as role, u.created_at,
           d.driver_name, d.driver_phone, d.driver_status
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    LEFT JOIN drivers d ON d.driver_id = u.user_id
    WHERE u.role_id != 4 AND u.status = 'approved'
    ORDER BY u.created_at DESC
";
$users_stmt = $db->query($users_query);
$users = $users_stmt->fetch_all(MYSQLI_ASSOC);
?>
<div class="container mx-auto px-4 py-12">
    <!-- Header Section -->
    <div class="text-center mb-12">
        <div class="relative inline-block mb-6">
            <div class="w-20 h-20 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center mx-auto shadow-2xl">
                <i class="fas fa-users text-3xl text-gray-900"></i>
            </div>
            <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-blue-500 rounded-full border-4 border-gray-900 flex items-center justify-center">
                <i class="fas fa-cog text-xs text-white"></i>
            </div>
        </div>
        <h1 class="text-5xl font-bold brand-text mb-2">Manajemen Pengguna</h1>
        <p class="text-gray-400 text-xl">Kelola semua pengguna sistem</p>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
        <?php
        $total_users = count($users);
        $customers = count(array_filter($users, function($u) { return $u['role'] == 'Customer'; }));
        $vendors = count(array_filter($users, function($u) { return $u['role'] == 'Vendor'; }));
        $drivers = count(array_filter($users, function($u) { return $u['role'] == 'Driver'; }));
        ?>
        <div class="bg-gradient-to-br from-green-500/10 to-emerald-500/10 border border-green-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-400 text-sm font-medium">Total Pengguna</p>
                    <p class="text-2xl font-bold text-white"><?php echo $total_users; ?></p>
                </div>
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-blue-500/10 to-blue-600/10 border border-blue-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-400 text-sm font-medium">Customer</p>
                    <p class="text-2xl font-bold text-white"><?php echo $customers; ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-purple-500/10 to-purple-600/10 border border-purple-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-400 text-sm font-medium">Vendor</p>
                    <p class="text-2xl font-bold text-white"><?php echo $vendors; ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-store text-purple-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-orange-500/10 to-orange-600/10 border border-orange-500/30 p-6 rounded-xl backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-400 text-sm font-medium">Driver</p>
                    <p class="text-2xl font-bold text-white"><?php echo $drivers; ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-id-card text-orange-400 text-xl"></i>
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
                        Daftar Pengguna
                    </h2>
                    <p class="text-gray-400 mt-1">Kelola semua pengguna yang terdaftar</p>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <input type="text" id="searchInput" placeholder="Cari pengguna..." 
                               class="pl-10 pr-4 py-2 bg-gray-700/50 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/20">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                    <a href="add_user.php" class="bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-400 hover:to-yellow-500 text-gray-900 font-bold py-2 px-6 rounded-lg transition-all duration-300 shadow-lg hover:shadow-xl flex items-center">
                        <i class="fas fa-plus mr-2"></i>Tambah User
                    </a>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-800/50">
                    <tr>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">ID</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Pengguna</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Role</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Status</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Bergabung</th>
                        <th class="py-4 px-6 text-left text-xs font-semibold text-yellow-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    <?php foreach ($users as $user_item): ?>
                        <tr class="hover:bg-gray-800/30 transition-colors duration-200">
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-hashtag text-yellow-400 text-xs"></i>
                                    </div>
                                    <span class="text-white font-medium"><?php echo htmlspecialchars($user_item['user_id']); ?></span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-gray-600 rounded-full flex items-center justify-center mr-3">
                                        <i class="fas fa-user text-gray-300"></i>
                                    </div>
                                    <div>
                                        <div class="text-white font-medium"><?php echo htmlspecialchars($user_item['email']); ?></div>
                                        <?php if ($user_item['driver_name']): ?>
                                            <div class="text-gray-400 text-sm"><?php echo htmlspecialchars($user_item['driver_name']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 text-xs font-bold rounded-full
                                    <?php
                                    switch ($user_item['role']) {
                                        case 'Admin':
                                            echo 'bg-red-500/20 text-red-300 border border-red-500/30';
                                            break;
                                        case 'Vendor':
                                            echo 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
                                            break;
                                        case 'Driver':
                                            echo 'bg-orange-500/20 text-orange-300 border border-orange-500/30';
                                            break;
                                        case 'Customer':
                                        default:
                                            echo 'bg-green-500/20 text-green-300 border border-green-500/30';
                                            break;
                                    }
                                    ?>">
                                    <i class="fas fa-<?php
                                        switch ($user_item['role']) {
                                            case 'Admin': echo 'shield-alt'; break;
                                            case 'Vendor': echo 'store'; break;
                                            case 'Driver': echo 'id-card'; break;
                                            case 'Customer': default: echo 'user'; break;
                                        }
                                    ?> mr-1"></i>
                                    <?php echo ucfirst(htmlspecialchars($user_item['role'])); ?>
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <?php if ($user_item['role'] == 'Driver' && $user_item['driver_status']): ?>
                                    <span class="px-3 py-1 text-xs font-bold rounded-full
                                        <?php
                                        switch ($user_item['driver_status']) {
                                            case 'available':
                                                echo 'bg-green-500/20 text-green-300 border border-green-500/30';
                                                break;
                                            case 'on_duty':
                                                echo 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
                                                break;
                                            case 'unavailable':
                                                echo 'bg-red-500/20 text-red-300 border border-red-500/30';
                                                break;
                                            default:
                                                echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                                break;
                                        }
                                        ?>">
                                        <i class="fas fa-circle mr-1 text-xs"></i>
                                        <?php
                                        switch ($user_item['driver_status']) {
                                            case 'available': echo 'Tersedia'; break;
                                            case 'on_duty': echo 'Bertugas'; break;
                                            case 'unavailable': echo 'Tidak Tersedia'; break;
                                            default: echo 'Unknown'; break;
                                        }
                                        ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 text-xs font-bold rounded-full bg-green-500/20 text-green-300 border border-green-500/30">
                                        <i class="fas fa-check-circle mr-1"></i>Aktif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6">
                                <div class="text-white">
                                    <div class="font-medium"><?php echo date('d M Y', strtotime($user_item['created_at'])); ?></div>
                                    <div class="text-gray-400 text-sm"><?php echo date('H:i', strtotime($user_item['created_at'])); ?></div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center space-x-2">
                                    <a href="edit_user.php?id=<?php echo $user_item['user_id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30 hover:bg-blue-500/30 transition-colors">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    <a href="delete_user.php?id=<?php echo $user_item['user_id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-red-500/20 text-red-300 border border-red-500/30 hover:bg-red-500/30 transition-colors" 
                                       onclick="return confirm('Hapus pengguna ini?')">
                                        <i class="fas fa-trash mr-1"></i>Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($users)): ?>
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-users text-gray-400 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-400 mb-2">Tidak ada pengguna</h3>
                <p class="text-gray-500">Belum ada pengguna yang terdaftar dalam sistem</p>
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