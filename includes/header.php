<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RENT-ALDRIANO — Rental Mobil Premium</title>
    <meta name="description" content="Sewa mobil premium dengan mudah, cepat, dan aman. Pilihan lengkap dari mobil kota hingga SUV.">
    <link rel="shortcut icon" href="../assets/icon.ico" sizes="any">
    <link rel="shortcut icon" href="assets/icon.ico" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --gold: #F59E0B;
            --gold-light: #FCD34D;
            --gold-dark: #D97706;
            --navy: #0F172A;
            --navy-mid: #1E293B;
            --navy-light: #334155;
            --surface: #1E293B;
            --surface-2: #263248;
            --text-muted: #94A3B8;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #0F172A;
            color: #E2E8F0;
            overflow-x: hidden;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0F172A; }
        ::-webkit-scrollbar-thumb { background: #F59E0B; border-radius: 3px; }

        /* Navbar glass */
        .navbar-glass {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(245, 158, 11, 0.15);
        }

        .brand-text {
            font-weight: 900;
            background: linear-gradient(135deg, #F59E0B, #FCD34D, #D97706);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }

        .nav-link {
            color: #94A3B8;
            font-weight: 500;
            font-size: 0.875rem;
            transition: color 0.2s ease;
            position: relative;
            padding-bottom: 2px;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -2px;
            width: 0;
            height: 2px;
            background: #F59E0B;
            transition: width 0.3s ease;
        }

        .nav-link:hover {
            color: #F59E0B;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, #F59E0B, #D97706);
            color: #0F172A;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.5rem 1.25rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
            background: linear-gradient(135deg, #FCD34D, #F59E0B);
        }

        .btn-outline {
            background: transparent;
            color: #F59E0B;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.5rem 1.25rem;
            border-radius: 8px;
            border: 1.5px solid rgba(245, 158, 11, 0.5);
            transition: all 0.2s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .btn-outline:hover {
            background: rgba(245, 158, 11, 0.1);
            border-color: #F59E0B;
        }

        /* Cards */
        .card {
            background: linear-gradient(145deg, #1E293B, #263248);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            transition: all 0.3s ease;
        }

        .card:hover {
            border-color: rgba(245, 158, 11, 0.2);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3), 0 0 0 1px rgba(245, 158, 11, 0.1);
            transform: translateY(-2px);
        }

        .card-body {
            padding: 1.75rem;
        }

        /* Section headings */
        .section-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);
            color: #F59E0B;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 0.25rem 0.875rem;
            border-radius: 100px;
            margin-bottom: 1rem;
        }

        /* Form inputs */
        .form-input {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            border: 1.5px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 0.65rem 1rem;
            color: #E2E8F0;
            font-size: 0.875rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s ease;
            outline: none;
        }

        .form-input:focus {
            border-color: rgba(245, 158, 11, 0.6);
            background: rgba(15, 23, 42, 0.8);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1);
        }

        .form-input::placeholder { color: #475569; }

        .form-label {
            display: block;
            color: #94A3B8;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }

        /* Gradient divider */
        .gradient-divider {
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #F59E0B, #D97706);
            border-radius: 2px;
            margin: 1rem auto 0;
        }

        /* Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes shimmer {
            0% { background-position: -200% center; }
            100% { background-position: 200% center; }
        }

        @keyframes floatY {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }

        .animate-fade-up { animation: fadeInUp 0.7s ease both; }
        .animate-fade-up-delay-1 { animation: fadeInUp 0.7s 0.15s ease both; }
        .animate-fade-up-delay-2 { animation: fadeInUp 0.7s 0.3s ease both; }
        .animate-fade-up-delay-3 { animation: fadeInUp 0.7s 0.45s ease both; }
        .animate-float { animation: floatY 4s ease-in-out infinite; }

        /* Mobile menu */
        #mobile-menu {
            display: none;
        }
        #mobile-menu.open {
            display: block;
        }

        /* Stat number highlight */
        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, #F59E0B, #FCD34D);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }
    </style>
</head>

<body>
    <!-- NAVBAR -->
    <nav class="navbar-glass sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <a href="/web-rental/public/index.php" class="brand-text text-xl tracking-tight">
                    RENT-ALDRIANO
                </a>

                <!-- Desktop Nav -->
                <div class="hidden md:flex items-center gap-8">
                    <a href="/web-rental/public/index.php#results" class="nav-link">Cari Mobil</a>
                    <a href="/web-rental/public/index.php#tentang-kami" class="nav-link">Tentang Kami</a>
                    <a href="/web-rental/public/index.php#contact-person" class="nav-link">Kontak</a>
                </div>

                <!-- Desktop Auth Buttons -->
                <div class="hidden md:flex items-center gap-3">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/web-rental/user/profile.php" class="nav-link">
                            <i class="fas fa-user-circle mr-1"></i> Profil
                        </a>
                        <a href="/web-rental/user/dashboard.php" class="btn-primary">
                            <i class="fas fa-th-large"></i> Pesanan
                        </a>
                        <a href="/web-rental/public/logout.php" class="btn-outline">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="/web-rental/public/login.php" class="btn-outline">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                        <a href="/web-rental/public/register.php" class="btn-primary">
                            <i class="fas fa-user-plus"></i> Daftar
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Mobile menu button -->
                <button id="menu-toggle" class="md:hidden p-2 rounded-lg text-slate-400 hover:text-amber-400 hover:bg-slate-800 transition-colors">
                    <i class="fas fa-bars text-lg" id="menu-icon"></i>
                </button>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="md:hidden pb-4 border-t border-slate-800 mt-2 pt-4">
                <div class="flex flex-col gap-3">
                    <a href="/web-rental/public/index.php#results" class="nav-link px-1 py-2">Cari Mobil</a>
                    <a href="/web-rental/public/index.php#tentang-kami" class="nav-link px-1 py-2">Tentang Kami</a>
                    <a href="/web-rental/public/index.php#contact-person" class="nav-link px-1 py-2">Kontak</a>
                    <div class="flex gap-2 mt-2">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="/web-rental/user/dashboard.php" class="btn-primary flex-1 justify-center">Pesanan Saya</a>
                            <a href="/web-rental/public/logout.php" class="btn-outline flex-1 justify-center">Logout</a>
                        <?php else: ?>
                            <a href="/web-rental/public/login.php" class="btn-outline flex-1 justify-center">Login</a>
                            <a href="/web-rental/public/register.php" class="btn-primary flex-1 justify-center">Daftar</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    <main>

    <script>
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');
        const menuIcon = document.getElementById('menu-icon');
        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                mobileMenu.classList.toggle('open');
                menuIcon.className = mobileMenu.classList.contains('open')
                    ? 'fas fa-times text-lg'
                    : 'fas fa-bars text-lg';
            });
        }
    </script>