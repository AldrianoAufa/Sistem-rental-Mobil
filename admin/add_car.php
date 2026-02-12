<?php

/**
 * Form Tambah Mobil Baru
 *
 * Halaman admin untuk menambahkan mobil baru ke dalam sistem.
 * Menampilkan form dengan validasi untuk input data mobil lengkap
 * termasuk upload gambar, harga berbagai periode, dan spesifikasi teknis.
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

// Ambil vendors untuk dropdown
$vendors_query = "SELECT vendor_id, vendor_name FROM vendors";
$vendors_stmt = $db->query($vendors_query);
$vendors = $vendors_stmt->fetch_all(MYSQLI_ASSOC);

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vendor_id = $_POST['vendor_id'];
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = (int)$_POST['year'];
    $license_plate = trim($_POST['license_plate']);
    $description = trim($_POST['description']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $jenis_mobil = $_POST['jenis_mobil'];
    $transmisi = $_POST['transmisi'];
    $harga_harian = (float)str_replace(['Rp ', '.', ','], ['', '', '.'], $_POST['harga_harian']);
    $harga_mingguan = (float)str_replace(['Rp ', '.', ','], ['', '', '.'], $_POST['harga_mingguan']);
    $harga_bulanan = (float)str_replace(['Rp ', '.', ','], ['', '', '.'], $_POST['harga_bulanan']);
    $harga_tahunan = (float)str_replace(['Rp ', '.', ','], ['', '', '.'], $_POST['harga_tahunan']);
    $jumlah_kursi = (int)$_POST['jumlah_kursi'];

    // Validasi
    $errors = [];

    // Handle image upload
    $image_url = null; // Default to NULL

    if (isset($_FILES['car_image']) && !empty($_FILES['car_image']['name'])) {
        $upload_dir = '../uploads/cars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_name = uniqid() . '_' . basename($_FILES['car_image']['name']);
        $target_file = $upload_dir . $file_name;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check file size (max 5MB)
        if ($_FILES['car_image']['size'] > 5000000) {
            $errors[] = "Ukuran file terlalu besar. Maksimal 5MB.";
        } else {
            // Validate image
            $check = getimagesize($_FILES['car_image']['tmp_name']);
            if ($check !== false) {
                if (in_array($image_file_type, ['jpg', 'jpeg', 'png', 'gif'])) {
                    if (move_uploaded_file($_FILES['car_image']['tmp_name'], $target_file)) {
                        $image_url = 'uploads/cars/' . $file_name;
                    } else {
                        $errors[] = "Gagal upload gambar.";
                    }
                } else {
                    $errors[] = "Hanya file JPG, JPEG, PNG & GIF yang diperbolehkan.";
                }
            } else {
                $errors[] = "File bukan gambar.";
            }
        }
    }

    if (empty($vendor_id)) {
        $errors[] = "Vendor: data wajib diisi.";
    }
    if (empty($brand)) {
        $errors[] = "Brand: data wajib diisi.";
    }
    if (empty($model)) {
        $errors[] = "Model: data wajib diisi.";
    }
    if (empty($year) || $year < 1900 || $year > date('Y') + 1) {
        $errors[] = "Tahun: data wajib diisi.";
    }
    if (empty($license_plate)) {
        $errors[] = "Plat Nomor: data wajib diisi.";
    }
    if (empty($jenis_mobil)) {
        $errors[] = "Jenis Mobil: data wajib diisi.";
    }
    if (empty($transmisi) || !in_array($transmisi, ['manual', 'matic'])) {
        $errors[] = "Transmisi: data wajib diisi.";
    }
    if ($harga_harian <= 0) {
        $errors[] = "Harga Harian: data wajib diisi.";
    }
    if ($harga_mingguan <= 0) {
        $errors[] = "Harga Mingguan: data wajib diisi.";
    }
    if ($harga_bulanan <= 0) {
        $errors[] = "Harga Bulanan: data wajib diisi.";
    }
    if ($harga_tahunan <= 0) {
        $errors[] = "Harga Tahunan: data wajib diisi.";
    }
    if ($jumlah_kursi <= 0) {
        $errors[] = "Jumlah Kursi: data wajib diisi.";
    }

    // Cek license_plate sudah ada
    $check_query = "SELECT car_id FROM cars WHERE license_plate = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bind_param('s', $license_plate);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows > 0) {
        $errors[] = "Plat nomor sudah terdaftar.";
    }

    if (empty($errors)) {
        try {
            // Insert mobil baru
            $insert_query = "INSERT INTO cars (vendor_id, brand, model, year, license_plate, description, is_available, image_url, jenis_mobil, transmisi, harga_harian, harga_mingguan, harga_bulanan, harga_tahunan, jumlah_kursi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->bind_param('issississsddddi', $vendor_id, $brand, $model, $year, $license_plate, $description, $is_available, $image_url, $jenis_mobil, $transmisi, $harga_harian, $harga_mingguan, $harga_bulanan, $harga_tahunan, $jumlah_kursi);

            if ($insert_stmt->execute()) {
                header('Location: admin_cars.php?success=1');
                exit();
            } else {
                $errors[] = "Gagal menambah mobil.";
            }
        } catch (Exception $e) {
            $errors[] = "Gagal menambah mobil.";
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-500 mb-8">Tambah Mobil</h1>
    <div class="bg-gray-800/50 backdrop-blur-sm p-6 rounded-xl neon-border max-w-2xl mx-auto">
        <?php if (!empty($errors)): ?>
            <div class="mb-4 p-4 bg-red-500/30 border border-red-500 rounded">
                <ul class="text-red-300">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateForm()">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="mb-4">
                    <label for="vendor_id" class="block text-sm font-medium text-yellow-400 mb-2">Vendor</label>
                    <select id="vendor_id" name="vendor_id" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Vendor</option>
                        <?php foreach ($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['vendor_id']; ?>"><?php echo htmlspecialchars($vendor['vendor_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="brand" class="block text-sm font-medium text-yellow-400 mb-2">Brand</label>
                    <input type="text" id="brand" name="brand" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="model" class="block text-sm font-medium text-yellow-400 mb-2">Model</label>
                    <input type="text" id="model" name="model" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="year" class="block text-sm font-medium text-yellow-400 mb-2">Tahun</label>
                    <input type="number" id="year" name="year" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" min="1900" max="<?php echo date('Y') + 1; ?>">
                </div>
                <div class="mb-4">
                    <label for="license_plate" class="block text-sm font-medium text-yellow-400 mb-2">Plat Nomor</label>
                    <input type="text" id="license_plate" name="license_plate" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="jenis_mobil" class="block text-sm font-medium text-yellow-400 mb-2">Jenis Mobil</label>
                    <select id="jenis_mobil" name="jenis_mobil" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Jenis</option>
                        <option value="Sedan">Sedan</option>
                        <option value="SUV">SUV</option>
                        <option value="MPV">MPV</option>
                        <option value="Hatchback">Hatchback</option>
                        <option value="Pick Up">Pick Up</option>
                        <option value="Crossover">Crossover</option>
                        <option value="Convertible">Convertible</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="transmisi" class="block text-sm font-medium text-yellow-400 mb-2">Transmisi</label>
                    <select id="transmisi" name="transmisi" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Transmisi</option>
                        <option value="manual">Manual</option>
                        <option value="matic">Matic</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="jumlah_kursi" class="block text-sm font-medium text-yellow-400 mb-2">Jumlah Kursi</label>
                    <input type="number" id="jumlah_kursi" name="jumlah_kursi" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" min="1">
                </div>
                <div class="mb-4">
                    <label for="harga_harian" class="block text-sm font-medium text-yellow-400 mb-2">Harga Harian</label>
                    <input type="text" id="harga_harian" name="harga_harian" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="harga_mingguan" class="block text-sm font-medium text-yellow-400 mb-2">Harga Mingguan</label>
                    <input type="text" id="harga_mingguan" name="harga_mingguan" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="harga_bulanan" class="block text-sm font-medium text-yellow-400 mb-2">Harga Bulanan</label>
                    <input type="text" id="harga_bulanan" name="harga_bulanan" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="harga_tahunan" class="block text-sm font-medium text-yellow-400 mb-2">Harga Tahunan</label>
                    <input type="text" id="harga_tahunan" name="harga_tahunan" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4">
                    <label for="car_image" class="block text-sm font-medium text-yellow-400 mb-2">Upload Gambar</label>
                    <input type="file" id="car_image" name="car_image" accept="image/*" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                </div>
                <div class="mb-4 flex items-center">
                    <input type="checkbox" id="is_available" name="is_available" checked class="mr-2">
                    <label for="is_available" class="text-sm font-medium text-yellow-400">Tersedia</label>
                </div>
            </div>
            <div class="mb-4">
                <label for="description" class="block text-sm font-medium text-yellow-400 mb-2">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400"></textarea>
            </div>

            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">Tambah Mobil</button>
        </form>
        <a href="admin_cars.php" class="block text-center mt-4 text-yellow-400 hover:text-yellow-300">Kembali ke Manajemen Mobil</a>
    </div>
</div>

<script>
    // Format harga input
    function formatHarga(input) {
        let value = input.value.replace(/[^\d]/g, '');
        if (value) {
            value = parseInt(value).toLocaleString('id-ID');
            input.value = 'Rp ' + value;
        } else {
            input.value = '';
        }
    }

    document.getElementById('harga_harian').addEventListener('input', function() {
        formatHarga(this);
    });
    document.getElementById('harga_mingguan').addEventListener('input', function() {
        formatHarga(this);
    });
    document.getElementById('harga_bulanan').addEventListener('input', function() {
        formatHarga(this);
    });
    document.getElementById('harga_tahunan').addEventListener('input', function() {
        formatHarga(this);
    });
</script>

<?php include '../includes/footer.php'; ?>