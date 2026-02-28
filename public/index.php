<?php
include '../includes/header.php';
include '../config/database.php';

// Membuat instance dari Database dan koneksi
$database = new Database();
$db = $database->connect();

// Ambil jenis mobil untuk dropdown
$jenis_mobil_query = "SELECT DISTINCT jenis_mobil FROM cars";
$jenis_mobil_stmt = $db->prepare($jenis_mobil_query);
$jenis_mobil_stmt->execute();
$jenis_mobil_result = $jenis_mobil_stmt->get_result();
$jenis_mobil_options = [];
while ($row = $jenis_mobil_result->fetch_assoc()) {
    $jenis_mobil_options[] = $row['jenis_mobil'];
}

// Handle form submission
$whereClause = "WHERE c.is_available = 1";
$params = [];

if (!empty($_GET['nama_mobil'])) {
    $whereClause .= " AND (c.brand LIKE ? OR c.model LIKE ?)";
    $searchTerm = "%" . $_GET['nama_mobil'] . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if (!empty($_GET['transmisi'])) {
    $whereClause .= " AND c.transmisi = ?";
    $params[] = $_GET['transmisi'];
}
if (!empty($_GET['jenis_mobil'])) {
    $whereClause .= " AND c.jenis_mobil = ?";
    $params[] = $_GET['jenis_mobil'];
}
if (!empty($_GET['harga_min'])) {
    $whereClause .= " AND c.harga_sewa >= ?";
    $params[] = (float)$_GET['harga_min'];
}
if (!empty($_GET['harga_max'])) {
    $whereClause .= " AND c.harga_sewa <= ?";
    $params[] = (float)$_GET['harga_max'];
}

$query = "SELECT c.*, v.vendor_name, v.address 
          FROM cars c 
          JOIN vendors v ON c.vendor_id = v.vendor_id 
          $whereClause 
          ORDER BY c.brand, c.model";

$stmt = $db->prepare($query);

if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$cars = $result->fetch_all(MYSQLI_ASSOC);
?>

<!-- ========== HERO SECTION ========== -->
<section style="position: relative; overflow: hidden; padding: 6rem 1rem 5rem; background: linear-gradient(180deg, #0F172A 0%, #111827 100%);">
    <!-- Decorative bg circles -->
    <div style="position: absolute; top: -200px; right: -200px; width: 700px; height: 700px; background: radial-gradient(circle, rgba(245,158,11,0.07) 0%, transparent 65%); border-radius: 50%; pointer-events: none;"></div>
    <div style="position: absolute; bottom: -150px; left: -150px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(99,102,241,0.05) 0%, transparent 65%); border-radius: 50%; pointer-events: none;"></div>
    <!-- Grid lines overlay -->
    <div style="position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.015) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.015) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none;"></div>

    <div style="max-width: 56rem; margin: 0 auto; text-align: center; position: relative; z-index: 1;">
        <!-- Badge -->
        <div class="section-badge animate-fade-up" style="margin-left: auto; margin-right: auto; width: fit-content;">
            <i class="fas fa-star" style="font-size: 0.625rem;"></i>
            Platform Rental Terpercaya #1
        </div>

        <!-- Headline -->
        <h1 class="animate-fade-up-delay-1" style="font-size: clamp(2.5rem, 6vw, 4.5rem); font-weight: 900; line-height: 1.1; letter-spacing: -0.03em; margin-bottom: 1.5rem; color: #F1F5F9;">
            Sewa Mobil
            <span style="display: block; background: linear-gradient(135deg, #F59E0B, #FCD34D 40%, #D97706); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                Premium, Hari Ini.
            </span>
        </h1>

        <!-- Subheadline -->
        <p class="animate-fade-up-delay-2" style="font-size: 1.1rem; color: #94A3B8; max-width: 36rem; margin: 0 auto 2.5rem; line-height: 1.75;">
            Koleksi mobil terlengkap dengan proses booking digital yang cepat, aman, dan transparan.
        </p>

        <!-- CTA Buttons -->
        <div class="animate-fade-up-delay-3" style="display: flex; flex-wrap: wrap; gap: 0.875rem; justify-content: center;">
            <a href="#search-form-section" class="btn-primary" style="padding: 0.875rem 2rem; font-size: 1rem; border-radius: 12px;">
                <i class="fas fa-search"></i>
                Cari Mobil Sekarang
            </a>
            <a href="#tentang-kami" class="btn-outline" style="padding: 0.875rem 2rem; font-size: 1rem; border-radius: 12px; text-decoration: none;">
                <i class="fas fa-info-circle"></i>
                Pelajari Lebih Lanjut
            </a>
        </div>

        <!-- Stats Row -->
        <div class="animate-fade-up-delay-3" style="display: flex; flex-wrap: wrap; justify-content: center; gap: 2.5rem; margin-top: 4rem; padding-top: 3rem; border-top: 1px solid rgba(255,255,255,0.06);">
            <div style="text-align: center;">
                <div class="stat-number">500+</div>
                <div style="color: #64748B; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 0.375rem;">Armada Mobil</div>
            </div>
            <div style="width: 1px; background: rgba(255,255,255,0.06);"></div>
            <div style="text-align: center;">
                <div class="stat-number">10K+</div>
                <div style="color: #64748B; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 0.375rem;">Pelanggan Puas</div>
            </div>
            <div style="width: 1px; background: rgba(255,255,255,0.06);"></div>
            <div style="text-align: center;">
                <div class="stat-number">4.9★</div>
                <div style="color: #64748B; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 0.375rem;">Rating Rata-rata</div>
            </div>
        </div>
    </div>
</section>

<!-- ========== SEARCH + CAR LIST SECTION ========== -->
<section id="results" style="padding: 5rem 1rem; background: #0F172A; scroll-margin-top: 64px;">
    <div style="max-width: 80rem; margin: 0 auto;">
        <!-- Section Header -->
        <div style="text-align: center; margin-bottom: 3rem;">
            <div class="section-badge" style="margin-left: auto; margin-right: auto; width: fit-content; margin-bottom: 1rem;">
                <i class="fas fa-car" style="font-size: 0.625rem;"></i>
                Armada Kami
            </div>
            <h2 style="font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; color: #F1F5F9; letter-spacing: -0.02em; margin-bottom: 0.75rem;">
                Pilihan Mobil Tersedia
            </h2>
            <p style="color: #64748B; font-size: 0.9375rem;">Temukan kendaraan yang pas untuk perjalanan Anda</p>
        </div>

        <!-- Search Form -->
        <div id="search-form-section" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.07); border-radius: 16px; padding: 1.5rem; margin-bottom: 2.5rem; box-shadow: 0 8px 32px rgba(0,0,0,0.3);">
            <form id="search-form" onsubmit="searchCars(event)">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: end;">
                    <!-- Nama Mobil -->
                    <div>
                        <label class="form-label">Nama / Brand</label>
                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #475569; font-size: 0.8rem;"></i>
                            <input type="text" id="nama_mobil" name="nama_mobil" class="form-input" placeholder="Toyota, Honda..." style="padding-left: 2.25rem;">
                        </div>
                    </div>

                    <!-- Transmisi -->
                    <div>
                        <label class="form-label">Transmisi</label>
                        <select id="transmisi" name="transmisi" class="form-input" style="cursor: pointer;">
                            <option value="">Semua Transmisi</option>
                            <option value="matic">Matic</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>

                    <!-- Jenis Mobil -->
                    <div>
                        <label class="form-label">Jenis Mobil</label>
                        <select id="jenis_mobil" name="jenis_mobil" class="form-input" style="cursor: pointer;">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($jenis_mobil_options as $jenis): ?>
                                <option value="<?php echo htmlspecialchars($jenis); ?>"><?php echo htmlspecialchars(ucfirst($jenis)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Harga Min -->
                    <div>
                        <label class="form-label">Harga Min (Rp)</label>
                        <input type="number" id="harga_min" name="harga_min" class="form-input" placeholder="100.000">
                    </div>

                    <!-- Harga Max -->
                    <div>
                        <label class="form-label">Harga Max (Rp)</label>
                        <input type="number" id="harga_max" name="harga_max" class="form-input" placeholder="1.000.000">
                    </div>

                    <!-- Button -->
                    <div>
                        <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 0.65rem 1rem; font-size: 0.875rem; border-radius: 10px; margin-top: auto;">
                            <i class="fas fa-filter"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Car Grid -->
        <div id="car-list" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
            <?php if (count($cars) > 0): ?>
                <?php foreach ($cars as $car): ?>
                    <?php
                    $image_name = basename($car['image_url']);
                    $image_path = '/web-rental/uploads/cars/' . $image_name;
                    ?>
                    <div class="car-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s ease;">
                        <!-- Image -->
                        <div style="position: relative; overflow: hidden;">
                            <img src="<?php echo htmlspecialchars($image_path); ?>"
                                alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>"
                                style="width: 100%; height: 200px; object-fit: cover; transition: transform 0.4s ease;"
                                class="car-img"
                                onerror="this.onerror=null; this.src='../assets/img/placeholder-car.jpg';">
                            <!-- Type badge -->
                            <span style="position: absolute; top: 0.875rem; left: 0.875rem; background: rgba(245,158,11,0.9); color: #0F172A; font-size: 0.7rem; font-weight: 700; padding: 0.25rem 0.625rem; border-radius: 6px; letter-spacing: 0.05em; backdrop-filter: blur(8px);">
                                <?php echo htmlspecialchars(strtoupper($car['jenis_mobil'])); ?>
                            </span>
                        </div>

                        <!-- Content -->
                        <div style="padding: 1.375rem; display: flex; flex-direction: column; flex-grow: 1;">
                            <h3 style="font-size: 1.125rem; font-weight: 800; color: #F1F5F9; margin-bottom: 0.5rem; letter-spacing: -0.01em;">
                                <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>
                                <span style="font-weight: 400; color: #64748B; font-size: 0.875rem;">(<?php echo htmlspecialchars($car['year']); ?>)</span>
                            </h3>

                            <!-- Car Specs -->
                            <div style="display: flex; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap;">
                                <span style="display: flex; align-items: center; gap: 0.375rem; color: #94A3B8; font-size: 0.8rem;">
                                    <i class="fas fa-cogs" style="color: #F59E0B; font-size: 0.75rem;"></i>
                                    <?php echo ucfirst(htmlspecialchars($car['transmisi'])); ?>
                                </span>
                                <span style="display: flex; align-items: center; gap: 0.375rem; color: #94A3B8; font-size: 0.8rem;">
                                    <i class="fas fa-chair" style="color: #F59E0B; font-size: 0.75rem;"></i>
                                    <?php echo htmlspecialchars($car['jumlah_kursi']); ?> Kursi
                                </span>
                                <?php if (!empty($car['vendor_name'])): ?>
                                <span style="display: flex; align-items: center; gap: 0.375rem; color: #94A3B8; font-size: 0.8rem;">
                                    <i class="fas fa-building" style="color: #F59E0B; font-size: 0.75rem;"></i>
                                    <?php echo htmlspecialchars($car['vendor_name']); ?>
                                </span>
                                <?php endif; ?>
                            </div>

                            <!-- Price block -->
                            <div style="background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.06); border-radius: 10px; padding: 0.875rem; margin-bottom: 1.25rem; flex-grow: 1;">
                                <?php if (!empty($car['harga_harian'])): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.375rem;">
                                        <span style="color: #64748B; font-size: 0.8rem;">Per hari</span>
                                        <span style="color: #F59E0B; font-weight: 800; font-size: 1rem;">Rp <?php echo number_format($car['harga_harian'], 0, ',', '.'); ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($car['harga_mingguan'])): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.375rem;">
                                        <span style="color: #64748B; font-size: 0.8rem;">Per minggu</span>
                                        <span style="color: #94A3B8; font-weight: 700; font-size: 0.875rem;">Rp <?php echo number_format($car['harga_mingguan'], 0, ',', '.'); ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($car['harga_bulanan'])): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="color: #64748B; font-size: 0.8rem;">Per bulan</span>
                                        <span style="color: #94A3B8; font-weight: 700; font-size: 0.875rem;">Rp <?php echo number_format($car['harga_bulanan'], 0, ',', '.'); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- CTA Button -->
                            <a href="../user/booking.php?car_id=<?php echo $car['car_id']; ?>" class="btn-primary" style="width: 100%; justify-content: center; padding: 0.75rem; border-radius: 10px; text-decoration: none; font-size: 0.875rem;">
                                <i class="fas fa-calendar-check"></i>
                                Sewa Sekarang
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 5rem 1rem;">
                    <div style="width: 80px; height: 80px; background: rgba(245,158,11,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                        <i class="fas fa-car" style="color: #F59E0B; font-size: 2rem;"></i>
                    </div>
                    <h3 style="color: #F1F5F9; font-weight: 700; font-size: 1.25rem; margin-bottom: 0.5rem;">Tidak Ada Mobil Tersedia</h3>
                    <p style="color: #64748B; font-size: 0.9rem;">Coba ubah filter pencarian Anda</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Loading indicator -->
        <div id="loading" style="text-align: center; padding: 3rem; display: none;">
            <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 1rem;">
                <div style="width: 40px; height: 40px; border: 3px solid rgba(245,158,11,0.2); border-top-color: #F59E0B; border-radius: 50%; animation: spin 0.8s linear infinite;"></div>
                <span style="color: #64748B; font-size: 0.875rem;">Mencari mobil...</span>
            </div>
        </div>
    </div>
</section>

<!-- ========== WHY CHOOSE US ========== -->
<section id="tentang-kami" style="padding: 5rem 1rem; background: linear-gradient(180deg, #111827 0%, #0F172A 100%); scroll-margin-top: 64px;">
    <div style="max-width: 72rem; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 4rem;">
            <div class="section-badge" style="margin: 0 auto 1rem; width: fit-content;">
                <i class="fas fa-award" style="font-size: 0.625rem;"></i>
                Keunggulan Kami
            </div>
            <h2 style="font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; color: #F1F5F9; letter-spacing: -0.02em; margin-bottom: 0.75rem;">Mengapa Memilih Kami?</h2>
            <p style="color: #64748B; max-width: 28rem; margin: 0 auto; font-size: 0.9375rem;">Kami berkomitmen memberikan pengalaman rental terbaik yang tidak akan Anda lupakan</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem;">
            <!-- Feature 1 -->
            <div class="feature-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; transition: all 0.3s ease;">
                <div style="width: 52px; height: 52px; background: linear-gradient(135deg, rgba(245,158,11,0.15), rgba(245,158,11,0.05)); border: 1px solid rgba(245,158,11,0.25); border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <i class="fas fa-car-side" style="color: #F59E0B; font-size: 1.375rem;"></i>
                </div>
                <h3 style="font-size: 1.0625rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.625rem;">Varian Mobil Lengkap</h3>
                <p style="color: #64748B; font-size: 0.875rem; line-height: 1.7;">Dari city car yang irit hingga SUV premium. Semua tersedia untuk kebutuhan perjalanan Anda.</p>
            </div>

            <!-- Feature 2 -->
            <div class="feature-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; transition: all 0.3s ease;">
                <div style="width: 52px; height: 52px; background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(99,102,241,0.05)); border: 1px solid rgba(99,102,241,0.25); border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <i class="fas fa-shield-check" style="color: #818CF8; font-size: 1.375rem;"></i>
                </div>
                <h3 style="font-size: 1.0625rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.625rem;">Aman & Terpercaya</h3>
                <p style="color: #64748B; font-size: 0.875rem; line-height: 1.7;">Semua kendaraan telah melewati inspeksi ketat dan dilindungi asuransi komprehensif.</p>
            </div>

            <!-- Feature 3 -->
            <div class="feature-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; transition: all 0.3s ease;">
                <div style="width: 52px; height: 52px; background: linear-gradient(135deg, rgba(16,185,129,0.15), rgba(16,185,129,0.05)); border: 1px solid rgba(16,185,129,0.25); border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <i class="fas fa-headset" style="color: #34D399; font-size: 1.375rem;"></i>
                </div>
                <h3 style="font-size: 1.0625rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.625rem;">Layanan 24/7</h3>
                <p style="color: #64748B; font-size: 0.875rem; line-height: 1.7;">Tim dukungan kami siap membantu kapan saja. Hubungi kami via WhatsApp atau email.</p>
            </div>

            <!-- Feature 4 -->
            <div class="feature-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; transition: all 0.3s ease;">
                <div style="width: 52px; height: 52px; background: linear-gradient(135deg, rgba(245,158,11,0.15), rgba(245,158,11,0.05)); border: 1px solid rgba(245,158,11,0.25); border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <i class="fas fa-bolt" style="color: #F59E0B; font-size: 1.375rem;"></i>
                </div>
                <h3 style="font-size: 1.0625rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.625rem;">Booking Instan</h3>
                <p style="color: #64748B; font-size: 0.875rem; line-height: 1.7;">Proses pemesanan hanya dalam beberapa menit. Konfirmasi otomatis langsung diterima.</p>
            </div>

            <!-- Feature 5 -->
            <div class="feature-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; transition: all 0.3s ease;">
                <div style="width: 52px; height: 52px; background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(99,102,241,0.05)); border: 1px solid rgba(99,102,241,0.25); border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <i class="fas fa-tag" style="color: #818CF8; font-size: 1.375rem;"></i>
                </div>
                <h3 style="font-size: 1.0625rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.625rem;">Harga Transparan</h3>
                <p style="color: #64748B; font-size: 0.875rem; line-height: 1.7;">Tidak ada biaya tersembunyi. Harga yang tertera adalah harga final yang Anda bayar.</p>
            </div>

            <!-- Feature 6 -->
            <div class="feature-card" style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; transition: all 0.3s ease;">
                <div style="width: 52px; height: 52px; background: linear-gradient(135deg, rgba(16,185,129,0.15), rgba(16,185,129,0.05)); border: 1px solid rgba(16,185,129,0.25); border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
                    <i class="fas fa-map-marker-alt" style="color: #34D399; font-size: 1.375rem;"></i>
                </div>
                <h3 style="font-size: 1.0625rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.625rem;">Pengantaran Fleksibel</h3>
                <p style="color: #64748B; font-size: 0.875rem; line-height: 1.7;">Pilih lokasi pengambilan yang sesuai. Antar-jemput tersedia di berbagai titik kota.</p>
            </div>
        </div>
    </div>
</section>

<!-- ========== HOW IT WORKS ========== -->
<section style="padding: 5rem 1rem; background: #0F172A;">
    <div style="max-width: 64rem; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 4rem;">
            <div class="section-badge" style="margin: 0 auto 1rem; width: fit-content;">
                <i class="fas fa-list-ol" style="font-size: 0.625rem;"></i>
                Cara Kerja
            </div>
            <h2 style="font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; color: #F1F5F9; letter-spacing: -0.02em; margin-bottom: 0.75rem;">Proses Pemesanan Mudah</h2>
            <p style="color: #64748B; font-size: 0.9375rem;">4 langkah sederhana untuk mendapatkan mobil impian Anda</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 2rem; position: relative;">
            <?php
            $steps = [
                ['icon' => 'fa-search', 'color' => '#F59E0B', 'bg' => 'rgba(245,158,11,0.1)', 'border' => 'rgba(245,158,11,0.25)', 'num' => '01', 'title' => 'Pilih Mobil', 'desc' => 'Cari dan pilih mobil dari koleksi premium kami yang sesuai kebutuhan.'],
                ['icon' => 'fa-calendar-alt', 'color' => '#818CF8', 'bg' => 'rgba(99,102,241,0.1)', 'border' => 'rgba(99,102,241,0.25)', 'num' => '02', 'title' => 'Buat Pesanan', 'desc' => 'Isi formulir pemesanan dengan tanggal sewa dan informasi yang diperlukan.'],
                ['icon' => 'fa-credit-card', 'color' => '#34D399', 'bg' => 'rgba(16,185,129,0.1)', 'border' => 'rgba(16,185,129,0.25)', 'num' => '03', 'title' => 'Bayar & Konfirmasi', 'desc' => 'Lakukan pembayaran dan terima konfirmasi dari tim kami secara instan.'],
                ['icon' => 'fa-car', 'color' => '#F59E0B', 'bg' => 'rgba(245,158,11,0.1)', 'border' => 'rgba(245,158,11,0.25)', 'num' => '04', 'title' => 'Ambil & Nikmati', 'desc' => 'Ambil kendaraan dan mulai perjalanan menyenangkan Anda bersama kami.'],
            ];
            foreach ($steps as $i => $step):
            ?>
            <div style="text-align: center; position: relative;">
                <!-- Number badge -->
                <div style="position: absolute; top: -8px; left: 50%; transform: translateX(-50%); font-size: 0.7rem; font-weight: 800; color: <?php echo $step['color']; ?>; letter-spacing: 0.1em; opacity: 0.5;"><?php echo $step['num']; ?></div>
                <div style="width: 68px; height: 68px; background: <?php echo $step['bg']; ?>; border: 2px solid <?php echo $step['border']; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 1.5rem auto 1.5rem;">
                    <i class="fas <?php echo $step['icon']; ?>" style="color: <?php echo $step['color']; ?>; font-size: 1.5rem;"></i>
                </div>
                <h3 style="font-size: 1rem; font-weight: 700; color: #F1F5F9; margin-bottom: 0.5rem;"><?php echo $step['title']; ?></h3>
                <p style="color: #64748B; font-size: 0.8125rem; line-height: 1.6;"><?php echo $step['desc']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ========== TESTIMONIALS ========== -->
<section style="padding: 5rem 1rem; background: linear-gradient(180deg, #111827 0%, #0F172A 100%);">
    <div style="max-width: 72rem; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 4rem;">
            <div class="section-badge" style="margin: 0 auto 1rem; width: fit-content;">
                <i class="fas fa-quote-left" style="font-size: 0.625rem;"></i>
                Testimoni
            </div>
            <h2 style="font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; color: #F1F5F9; letter-spacing: -0.02em; margin-bottom: 0.75rem;">Kata Pelanggan Kami</h2>
            <p style="color: #64748B; font-size: 0.9375rem;">Ribuan pelanggan telah mempercayakan perjalanan mereka kepada kami</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
            <?php
            $testimonials = [
                ['name' => 'Ahmad Syarifuddin', 'role' => 'Pengusaha', 'initials' => 'AS', 'color' => '#F59E0B', 'bg' => 'rgba(245,158,11,0.15)', 'rating' => 5, 'text' => '"Pelayanan sangat memuaskan! Mobil dalam kondisi prima dan proses booking sangat mudah. Pasti akan sewa lagi di sini."'],
                ['name' => 'Sari Dewi', 'role' => 'Wisatawan', 'initials' => 'SD', 'color' => '#818CF8', 'bg' => 'rgba(99,102,241,0.15)', 'rating' => 5, 'text' => '"Tim support sangat responsif dan membantu. Mobil yang disewa sesuai dengan deskripsi. Sangat direkomendasikan!"'],
                ['name' => 'Budi Rahardjo', 'role' => 'Keluarga Muda', 'initials' => 'BR', 'color' => '#34D399', 'bg' => 'rgba(16,185,129,0.15)', 'rating' => 5, 'text' => '"Harga terjangkau dengan kualitas mobil yang excellent. Proses pengembalian juga sangat smooth dan tidak ribet."'],
            ];
            foreach ($testimonials as $t):
            ?>
            <div style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 1.75rem; transition: all 0.3s ease;" class="feature-card">
                <!-- Quote icon -->
                <div style="color: <?php echo $t['color']; ?>; opacity: 0.3; font-size: 2rem; line-height: 1; margin-bottom: 1rem;">
                    <i class="fas fa-quote-left"></i>
                </div>
                <p style="color: #94A3B8; font-size: 0.9rem; line-height: 1.75; margin-bottom: 1.5rem; font-style: italic;">
                    <?php echo $t['text']; ?>
                </p>
                <!-- Stars -->
                <div style="display: flex; gap: 0.25rem; margin-bottom: 1.25rem;">
                    <?php for ($s = 0; $s < $t['rating']; $s++): ?>
                        <i class="fas fa-star" style="color: #F59E0B; font-size: 0.8rem;"></i>
                    <?php endfor; ?>
                </div>
                <!-- Author -->
                <div style="display: flex; align-items: center; gap: 0.875rem; padding-top: 1.25rem; border-top: 1px solid rgba(255,255,255,0.06);">
                    <div style="width: 44px; height: 44px; background: <?php echo $t['bg']; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.875rem; color: <?php echo $t['color']; ?>; flex-shrink: 0;">
                        <?php echo $t['initials']; ?>
                    </div>
                    <div>
                        <div style="color: #F1F5F9; font-weight: 700; font-size: 0.875rem;"><?php echo $t['name']; ?></div>
                        <div style="color: #64748B; font-size: 0.75rem;"><?php echo $t['role']; ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ========== CONTACT ========== -->
<section id="contact-person" style="padding: 5rem 1rem; background: #0F172A; scroll-margin-top: 64px;">
    <div style="max-width: 52rem; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 4rem;">
            <div class="section-badge" style="margin: 0 auto 1rem; width: fit-content;">
                <i class="fas fa-phone" style="font-size: 0.625rem;"></i>
                Hubungi Kami
            </div>
            <h2 style="font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; color: #F1F5F9; letter-spacing: -0.02em; margin-bottom: 0.75rem;">Ada Pertanyaan?</h2>
            <p style="color: #64748B; font-size: 0.9375rem;">Kami siap membantu Anda 24 jam sehari, 7 hari seminggu</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
            <!-- Email -->
            <a href="mailto:info@rent-aldriano.com" style="text-decoration: none;">
                <div style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; text-align: center; transition: all 0.3s ease;" class="feature-card">
                    <div style="width: 56px; height: 56px; background: linear-gradient(135deg, rgba(245,158,11,0.15), rgba(245,158,11,0.05)); border: 1px solid rgba(245,158,11,0.25); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                        <i class="fas fa-envelope" style="color: #F59E0B; font-size: 1.25rem;"></i>
                    </div>
                    <h3 style="font-weight: 700; color: #F1F5F9; font-size: 1rem; margin-bottom: 0.375rem;">Email</h3>
                    <p style="color: #F59E0B; font-size: 0.875rem; font-weight: 600;">info@rent-aldriano.com</p>
                    <p style="color: #64748B; font-size: 0.8rem; margin-top: 0.5rem;">Respons dalam 1 jam</p>
                </div>
            </a>

            <!-- WhatsApp -->
            <a href="https://wa.me/6285876963536" target="_blank" style="text-decoration: none;">
                <div style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; text-align: center; transition: all 0.3s ease;" class="feature-card">
                    <div style="width: 56px; height: 56px; background: linear-gradient(135deg, rgba(16,185,129,0.15), rgba(16,185,129,0.05)); border: 1px solid rgba(16,185,129,0.25); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                        <i class="fab fa-whatsapp" style="color: #34D399; font-size: 1.375rem;"></i>
                    </div>
                    <h3 style="font-weight: 700; color: #F1F5F9; font-size: 1rem; margin-bottom: 0.375rem;">WhatsApp</h3>
                    <p style="color: #34D399; font-size: 0.875rem; font-weight: 600;">+62 858 7696 3536</p>
                    <p style="color: #64748B; font-size: 0.8rem; margin-top: 0.5rem;">Respons instan · 24/7</p>
                </div>
            </a>

            <!-- Office -->
            <div style="background: linear-gradient(145deg, #1E293B, #1a2540); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 2rem; text-align: center;">
                <div style="width: 56px; height: 56px; background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(99,102,241,0.05)); border: 1px solid rgba(99,102,241,0.25); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                    <i class="fas fa-clock" style="color: #818CF8; font-size: 1.25rem;"></i>
                </div>
                <h3 style="font-weight: 700; color: #F1F5F9; font-size: 1rem; margin-bottom: 0.375rem;">Jam Operasional</h3>
                <p style="color: #818CF8; font-size: 0.875rem; font-weight: 600;">24 Jam / 7 Hari</p>
                <p style="color: #64748B; font-size: 0.8rem; margin-top: 0.5rem;">Selalu ada untuk Anda</p>
            </div>
        </div>

        <!-- CTA Banner -->
        <div style="margin-top: 2.5rem; background: linear-gradient(135deg, rgba(245,158,11,0.12), rgba(245,158,11,0.05)); border: 1px solid rgba(245,158,11,0.2); border-radius: 16px; padding: 2rem; text-align: center;">
            <p style="color: #F1F5F9; font-size: 1rem; font-weight: 600; margin-bottom: 1rem;">
                Siap untuk memulai perjalanan Anda? 🚗
            </p>
            <a href="#search-form-section" class="btn-primary" style="padding: 0.875rem 2.5rem; font-size: 1rem; border-radius: 12px;">
                <i class="fas fa-car"></i>
                Mulai Sewa Sekarang
            </a>
        </div>
    </div>
</section>

<style>
@keyframes spin { to { transform: rotate(360deg); } }

.car-card:hover {
    transform: translateY(-4px);
    border-color: rgba(245,158,11,0.2) !important;
    box-shadow: 0 20px 40px rgba(0,0,0,0.4), 0 0 0 1px rgba(245,158,11,0.1);
}

.car-card:hover .car-img {
    transform: scale(1.05);
}

.feature-card:hover {
    transform: translateY(-2px);
    border-color: rgba(245,158,11,0.15) !important;
    box-shadow: 0 12px 30px rgba(0,0,0,0.3);
}

/* Mobile responsive */
@media (max-width: 640px) {
    .stat-number { font-size: 1.75rem; }
}
</style>

<input type="hidden" id="base-path" value="<?php echo str_replace('\\', '/', dirname(dirname($_SERVER['PHP_SELF']))); ?>">
<script>
    function searchCars(event) {
        if (event) event.preventDefault();

        const carList = document.getElementById('car-list');
        const loading = document.getElementById('loading');

        carList.style.display = 'none';
        loading.style.display = 'block';

        const form = document.getElementById('search-form');
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);

        fetch(`/web-rental/public/search_cars.php?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                loading.style.display = 'none';
                carList.style.display = 'grid';

                if (data.error) {
                    carList.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:4rem 1rem;">
                        <p style="color:#F87171;">${data.error}</p>
                    </div>`;
                    return;
                }

                if (data.length === 0) {
                    carList.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:4rem 1rem;">
                        <div style="width:80px;height:80px;background:rgba(245,158,11,0.1);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
                            <i class="fas fa-car" style="color:#F59E0B;font-size:2rem;"></i>
                        </div>
                        <h3 style="color:#F1F5F9;font-weight:700;font-size:1.25rem;margin-bottom:0.5rem;">Tidak Ada Mobil Ditemukan</h3>
                        <p style="color:#64748B;font-size:0.9rem;">Coba ubah filter pencarian Anda</p>
                    </div>`;
                    return;
                }

                renderCars(data);
            })
            .catch(error => {
                loading.style.display = 'none';
                carList.style.display = 'grid';
                carList.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:4rem 1rem;">
                    <p style="color:#F87171;">Terjadi kesalahan. Silakan coba lagi.</p>
                </div>`;
            });
    }

    function renderCars(cars) {
        const carList = document.getElementById('car-list');
        let html = '';

        cars.forEach(car => {
            const isBooked = car.is_currently_booked;
            const imgSrc = `/web-rental/uploads/cars/${car.image_url.replace(/^\/*uploads\/cars\//,'').split('/').pop()}`;

            const formatRp = v => 'Rp ' + parseInt(v).toLocaleString('id-ID');

            html += `
            <div class="car-card" style="background:linear-gradient(145deg,#1E293B,#1a2540);border:1px solid rgba(255,255,255,0.06);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;transition:all 0.3s ease;${isBooked ? 'opacity:0.6;' : ''}">
                <div style="position:relative;overflow:hidden;">
                    <img src="${imgSrc}" alt="${car.brand} ${car.model}" class="car-img"
                        style="width:100%;height:200px;object-fit:cover;transition:transform 0.4s ease;${isBooked ? 'filter:grayscale(0.6);' : ''}"
                        onerror="this.onerror=null;this.src='../assets/img/placeholder-car.jpg';">
                    <span style="position:absolute;top:0.875rem;left:0.875rem;background:rgba(245,158,11,0.9);color:#0F172A;font-size:0.7rem;font-weight:700;padding:0.25rem 0.625rem;border-radius:6px;">
                        ${car.jenis_mobil ? car.jenis_mobil.toUpperCase() : ''}
                    </span>
                    ${isBooked ? '<div style="position:absolute;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;"><span style="background:#EF4444;color:#fff;font-size:0.8rem;font-weight:700;padding:0.375rem 1rem;border-radius:8px;">Sedang Disewa</span></div>' : ''}
                </div>
                <div style="padding:1.375rem;display:flex;flex-direction:column;flex-grow:1;">
                    <h3 style="font-size:1.125rem;font-weight:800;color:#F1F5F9;margin-bottom:0.5rem;">
                        ${car.brand} ${car.model} <span style="font-weight:400;color:#64748B;font-size:0.875rem;">(${car.year})</span>
                    </h3>
                    <div style="display:flex;gap:1rem;margin-bottom:1rem;flex-wrap:wrap;">
                        <span style="display:flex;align-items:center;gap:0.375rem;color:#94A3B8;font-size:0.8rem;">
                            <i class="fas fa-cogs" style="color:#F59E0B;font-size:0.75rem;"></i>
                            ${car.transmisi ? car.transmisi.charAt(0).toUpperCase() + car.transmisi.slice(1) : ''}
                        </span>
                        <span style="display:flex;align-items:center;gap:0.375rem;color:#94A3B8;font-size:0.8rem;">
                            <i class="fas fa-chair" style="color:#F59E0B;font-size:0.75rem;"></i>
                            ${car.jumlah_kursi} Kursi
                        </span>
                    </div>
                    <div style="background:rgba(15,23,42,0.5);border:1px solid rgba(255,255,255,0.06);border-radius:10px;padding:0.875rem;margin-bottom:1.25rem;flex-grow:1;">
                        ${car.harga_harian ? `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.375rem;"><span style="color:#64748B;font-size:0.8rem;">Per hari</span><span style="color:#F59E0B;font-weight:800;font-size:1rem;">${formatRp(car.harga_harian)}</span></div>` : ''}
                        ${car.harga_mingguan ? `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.375rem;"><span style="color:#64748B;font-size:0.8rem;">Per minggu</span><span style="color:#94A3B8;font-weight:700;font-size:0.875rem;">${formatRp(car.harga_mingguan)}</span></div>` : ''}
                        ${car.harga_bulanan ? `<div style="display:flex;justify-content:space-between;align-items:center;"><span style="color:#64748B;font-size:0.8rem;">Per bulan</span><span style="color:#94A3B8;font-weight:700;font-size:0.875rem;">${formatRp(car.harga_bulanan)}</span></div>` : ''}
                    </div>
                    ${!isBooked
                        ? `<a href="/web-rental/user/booking.php?car_id=${car.car_id}" class="btn-primary" style="width:100%;justify-content:center;padding:0.75rem;border-radius:10px;text-decoration:none;font-size:0.875rem;"><i class="fas fa-calendar-check"></i> Sewa Sekarang</a>`
                        : `<button disabled style="width:100%;background:#1E293B;color:#475569;font-weight:700;font-size:0.875rem;padding:0.75rem;border-radius:10px;border:1px solid rgba(255,255,255,0.06);cursor:not-allowed;">Sedang Disewa</button>`
                    }
                </div>
            </div>`;
        });

        carList.innerHTML = html;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('search-form');
        if (form) {
            form.querySelectorAll('input, select').forEach(element => {
                element.addEventListener('change', searchCars);
            });
            searchCars();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>