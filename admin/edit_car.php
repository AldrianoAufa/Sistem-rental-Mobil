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

// Cek jika ada parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: admin_cars.php');
    exit();
}

$car_id = (int)$_GET['id'];

// Ambil data mobil untuk edit
$car_query = "SELECT * FROM cars WHERE car_id = ?";
$car_stmt = $db->prepare($car_query);
$car_stmt->bind_param('i', $car_id);
$car_stmt->execute();
$car_result = $car_stmt->get_result();
$car = $car_result->fetch_assoc();

if (!$car) {
    header('Location: admin_cars.php?error=car_not_found');
    exit();
}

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
    $image_url = $car['image_url']; // Default to existing image

    // Check if remove image is requested
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == 1) {
        // Delete the old image file if it exists
        if (!empty($car['image_url']) && file_exists('../' . $car['image_url'])) {
            unlink('../' . $car['image_url']);
        }
        $image_url = null;
    }
    // Check if a new image was uploaded
    elseif (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === UPLOAD_ERR_OK) {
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
        $errors[] = "Vendor harus dipilih.";
    }
    if (empty($brand)) {
        $errors[] = "Brand tidak boleh kosong.";
    }
    if (empty($model)) {
        $errors[] = "Model tidak boleh kosong.";
    }
    if (empty($year) || $year < 1900 || $year > date('Y') + 1) {
        $errors[] = "Tahun tidak valid.";
    }
    if (empty($license_plate)) {
        $errors[] = "Plat nomor tidak boleh kosong.";
    }
    if (empty($jenis_mobil)) {
        $errors[] = "Jenis mobil harus dipilih.";
    }
    if (empty($transmisi) || !in_array($transmisi, ['manual', 'matic'])) {
        $errors[] = "Transmisi harus dipilih.";
    }
    if ($harga_harian <= 0) {
        $errors[] = "Harga harian harus lebih dari 0.";
    }
    if ($jumlah_kursi <= 0) {
        $errors[] = "Jumlah kursi harus lebih dari 0.";
    }

    // Cek license_plate sudah ada (kecuali untuk mobil ini sendiri)
    $check_query = "SELECT car_id FROM cars WHERE license_plate = ? AND car_id != ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bind_param('si', $license_plate, $car_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows > 0) {
        $errors[] = "Plat nomor sudah terdaftar.";
    }

    if (empty($errors)) {
        try {
            // Update mobil
            $update_query = "UPDATE cars SET vendor_id = ?, brand = ?, model = ?, year = ?, license_plate = ?, description = ?, is_available = ?, image_url = ?, jenis_mobil = ?, transmisi = ?, harga_harian = ?, harga_mingguan = ?, harga_bulanan = ?, harga_tahunan = ?, jumlah_kursi = ? WHERE car_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bind_param('issississsddddii', $vendor_id, $brand, $model, $year, $license_plate, $description, $is_available, $image_url, $jenis_mobil, $transmisi, $harga_harian, $harga_mingguan, $harga_bulanan, $harga_tahunan, $jumlah_kursi, $car_id);

            if ($update_stmt->execute()) {
                header('Location: admin_cars.php?success=1');
                exit();
            } else {
                $errors[] = "Gagal update mobil.";
            }
        } catch (Exception $e) {
            $errors[] = "Gagal update mobil: " . $e->getMessage();
        }
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold text-yellow-500 mb-8">Edit Mobil</h1>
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
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="mb-4">
                    <label for="vendor_id" class="block text-sm font-medium text-yellow-400 mb-2">Vendor</label>
                    <select id="vendor_id" name="vendor_id" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Vendor</option>
                        <?php foreach ($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['vendor_id']; ?>" <?php echo ($vendor['vendor_id'] == $car['vendor_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($vendor['vendor_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="brand" class="block text-sm font-medium text-yellow-400 mb-2">Brand</label>
                    <input type="text" id="brand" name="brand" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($car['brand']); ?>">
                </div>
                <div class="mb-4">
                    <label for="model" class="block text-sm font-medium text-yellow-400 mb-2">Model</label>
                    <input type="text" id="model" name="model" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($car['model']); ?>">
                </div>
                <div class="mb-4">
                    <label for="year" class="block text-sm font-medium text-yellow-400 mb-2">Tahun</label>
                    <input type="number" id="year" name="year" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($car['year']); ?>" min="1900" max="<?php echo date('Y') + 1; ?>">
                </div>
                <div class="mb-4">
                    <label for="license_plate" class="block text-sm font-medium text-yellow-400 mb-2">Plat Nomor</label>
                    <input type="text" id="license_plate" name="license_plate" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($car['license_plate']); ?>">
                </div>
                <div class="mb-4">
                    <label for="jenis_mobil" class="block text-sm font-medium text-yellow-400 mb-2">Jenis Mobil</label>
                    <select id="jenis_mobil" name="jenis_mobil" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Jenis</option>
                        <option value="Sedan" <?php echo ($car['jenis_mobil'] == 'Sedan') ? 'selected' : ''; ?>>Sedan</option>
                        <option value="SUV" <?php echo ($car['jenis_mobil'] == 'SUV') ? 'selected' : ''; ?>>SUV</option>
                        <option value="MPV" <?php echo ($car['jenis_mobil'] == 'MPV') ? 'selected' : ''; ?>>MPV</option>
                        <option value="Hatchback" <?php echo ($car['jenis_mobil'] == 'Hatchback') ? 'selected' : ''; ?>>Hatchback</option>
                        <option value="Pick Up" <?php echo ($car['jenis_mobil'] == 'Pick Up') ? 'selected' : ''; ?>>Pick Up</option>
                        <option value="Crossover" <?php echo ($car['jenis_mobil'] == 'Crossover') ? 'selected' : ''; ?>>Crossover</option>
                        <option value="Convertible" <?php echo ($car['jenis_mobil'] == 'Convertible') ? 'selected' : ''; ?>>Convertible</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="transmisi" class="block text-sm font-medium text-yellow-400 mb-2">Transmisi</label>
                    <select id="transmisi" name="transmisi" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                        <option value="">Pilih Transmisi</option>
                        <option value="manual" <?php echo ($car['transmisi'] == 'manual') ? 'selected' : ''; ?>>Manual</option>
                        <option value="matic" <?php echo ($car['transmisi'] == 'matic') ? 'selected' : ''; ?>>Matic</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="jumlah_kursi" class="block text-sm font-medium text-yellow-400 mb-2">Jumlah Kursi</label>
                    <input type="number" id="jumlah_kursi" name="jumlah_kursi" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="<?php echo htmlspecialchars($car['jumlah_kursi']); ?>" min="1">
                </div>
                <div class="mb-4">
                    <label for="harga_harian" class="block text-sm font-medium text-yellow-400 mb-2">Harga Harian</label>
                    <input type="text" id="harga_harian" name="harga_harian" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="Rp <?php echo number_format($car['harga_harian'], 0, ',', '.'); ?>">
                </div>
                <div class="mb-4">
                    <label for="harga_mingguan" class="block text-sm font-medium text-yellow-400 mb-2">Harga Mingguan</label>
                    <input type="text" id="harga_mingguan" name="harga_mingguan" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="Rp <?php echo number_format($car['harga_mingguan'], 0, ',', '.'); ?>">
                </div>
                <div class="mb-4">
                    <label for="harga_bulanan" class="block text-sm font-medium text-yellow-400 mb-2">Harga Bulanan</label>
                    <input type="text" id="harga_bulanan" name="harga_bulanan" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="Rp <?php echo number_format($car['harga_bulanan'], 0, ',', '.'); ?>">
                </div>
                <div class="mb-4">
                    <label for="harga_tahunan" class="block text-sm font-medium text-yellow-400 mb-2">Harga Tahunan</label>
                    <input type="text" id="harga_tahunan" name="harga_tahunan" required class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400" value="Rp <?php echo number_format($car['harga_tahunan'], 0, ',', '.'); ?>">
                </div>
                <div class="mb-4">
                    <label for="car_image" class="block text-sm font-medium text-yellow-400 mb-2">Upload Gambar</label>
                    <input type="file" id="car_image" name="car_image" accept="image/*" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400">
                    <?php if (!empty($car['image_url'])): ?>
                        <p class="text-sm text-yellow-300 mt-1">Gambar saat ini:</p>
                        <img src="/web-rental/<?php echo htmlspecialchars($car['image_url']); ?>" alt="Gambar Mobil" class="w-16 h-16 object-cover rounded mt-1" onerror="this.onerror=null; this.src='/web-rental/images/placeholder.jpg';">
                        <div class="mt-2">
                            <button type="submit" name="remove_image" value="1" class="bg-red-500 hover:bg-red-400 text-white font-bold py-1 px-3 rounded text-sm">Hapus Gambar</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mb-4 flex items-center">
                    <input type="checkbox" id="is_available" name="is_available" class="mr-2" <?php echo $car['is_available'] ? 'checked' : ''; ?>>
                    <label for="is_available" class="text-sm font-medium text-yellow-400">Tersedia</label>
                </div>
            </div>
            <div class="mb-4">
                <label for="description" class="block text-sm font-medium text-yellow-400 mb-2">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="w-full px-3 py-2 bg-gray-700 border border-yellow-400/30 rounded-lg text-white focus:outline-none focus:border-yellow-400"><?php echo htmlspecialchars($car['description']); ?></textarea>
            </div>

            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">Update Mobil</button>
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