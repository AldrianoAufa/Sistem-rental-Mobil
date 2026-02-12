<?php
/**
 * Halaman Manajemen Pending Users
 *
 * Menampilkan daftar vendor dan driver yang menunggu approval.
 * Admin dapat approve atau reject pending users dengan
 * update status atau penghapusan data jika ditolak.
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

// Proses approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $user_id = $_POST['user_id'];
    $action = $_POST['action'];

    if ($action == 'approve') {
        // Update status user menjadi approved
        $user_query = "UPDATE users SET status = 'approved' WHERE user_id = ?";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bind_param('i', $user_id);
        $user_stmt->execute();

        // Jika vendor, update juga tabel vendors
        $role_query = "SELECT role_id FROM users WHERE user_id = ?";
        $role_stmt = $db->prepare($role_query);
        $role_stmt->bind_param('i', $user_id);
        $role_stmt->execute();
        $role_result = $role_stmt->get_result();
        $role = $role_result->fetch_assoc();

        if ($role['role_id'] == 2) {
            $vendor_query = "UPDATE vendors SET status = 'approved' WHERE user_id = ?";
            $vendor_stmt = $db->prepare($vendor_query);
            $vendor_stmt->bind_param('i', $user_id);
            $vendor_stmt->execute();
        } elseif ($role['role_id'] == 3) {
            $driver_query = "UPDATE drivers SET driver_status = 'available' WHERE driver_id = ?";
            $driver_stmt = $db->prepare($driver_query);
            $driver_stmt->bind_param('i', $user_id);
            $driver_stmt->execute();
        }

        $message = "User berhasil disetujui.";
    } elseif ($action == 'reject') {
        // Jika vendor atau driver, hapus data dari tabel terkait terlebih dahulu
        $role_query = "SELECT role_id FROM users WHERE user_id = ?";
        $role_stmt = $db->prepare($role_query);
        $role_stmt->bind_param('i', $user_id);
        $role_stmt->execute();
        $role_result = $role_stmt->get_result();
        $role = $role_result->fetch_assoc();

        if ($role['role_id'] == 2) {
            $vendor_delete_query = "DELETE FROM vendors WHERE user_id = ?";
            $vendor_delete_stmt = $db->prepare($vendor_delete_query);
            $vendor_delete_stmt->bind_param('i', $user_id);
            $vendor_delete_stmt->execute();
        } elseif ($role['role_id'] == 3) {
            $driver_delete_query = "DELETE FROM drivers WHERE driver_id = ?";
            $driver_delete_stmt = $db->prepare($driver_delete_query);
            $driver_delete_stmt->bind_param('i', $user_id);
            $driver_delete_stmt->execute();
        }

        // Hapus user dari tabel users
        $user_delete_query = "DELETE FROM users WHERE user_id = ?";
        $user_delete_stmt = $db->prepare($user_delete_query);
        $user_delete_stmt->bind_param('i', $user_id);
        $user_delete_stmt->execute();

        $message = "User berhasil ditolak dan data dihapus.";
    }
}

// Ambil data pending users (vendor dan driver)
$query = "SELECT u.user_id, u.email, u.role_id, u.created_at, r.role_name,
                 v.vendor_name, v.contact_phone, v.address,
                 d.driver_name, d.driver_phone
          FROM users u
          LEFT JOIN roles r ON u.role_id = r.role_id
          LEFT JOIN vendors v ON u.user_id = v.user_id AND u.role_id = 2
          LEFT JOIN drivers d ON u.user_id = d.driver_id AND u.role_id = 3
          WHERE u.status = 'pending' AND u.role_id IN (2, 3)
          ORDER BY u.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$pending_users = $result->fetch_all(MYSQLI_ASSOC);
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-400 mb-8">Manajemen Pending Users</h1>

    <?php if (isset($message)): ?>
        <div class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded-lg mb-6">
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
    <?php endif; ?>

    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border">
        <?php if (empty($pending_users)): ?>
            <p class="text-gray-300 text-center py-8">Tidak ada user yang menunggu persetujuan.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-gray-600">
                            <th class="px-4 py-3 text-yellow-400">Email</th>
                            <th class="px-4 py-3 text-yellow-400">Role</th>
                            <th class="px-4 py-3 text-yellow-400">Detail</th>
                            <th class="px-4 py-3 text-yellow-400">Tanggal Daftar</th>
                            <th class="px-4 py-3 text-yellow-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_users as $user): ?>
                            <tr class="border-b border-gray-700 hover:bg-gray-700/30">
                                <td class="px-4 py-3 text-white"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td class="px-4 py-3 text-white"><?php echo htmlspecialchars($user['role_name']); ?></td>
                                <td class="px-4 py-3 text-gray-300">
                                    <?php if ($user['role_id'] == 2): // Vendor 
                                    ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($user['vendor_name']); ?></strong><br>
                                            <small>Telp: <?php echo htmlspecialchars($user['contact_phone']); ?><br>
                                                Alamat: <?php echo htmlspecialchars($user['address']); ?></small>
                                        </div>
                                    <?php elseif ($user['role_id'] == 3): // Driver 
                                    ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($user['driver_name']); ?></strong><br>
                                            <small>Telp: <?php echo htmlspecialchars($user['driver_phone']); ?></small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-gray-300"><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                <td class="px-4 py-3">
                                    <form method="POST" class="inline-block mr-2">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" class="inline-block">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">
                                            Tolak
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="mt-6 text-center">
        <a href="admin.php" class="text-yellow-400 hover:text-yellow-300">Kembali ke Dashboard Admin</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>