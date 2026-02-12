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
    <title>Rental Mobil Profesional</title>
    <link rel="shortcut icon" href="../assets/icon.ico" sizes="any">
    <link rel="shortcut icon" href="assets/icon.ico" sizes="any">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Professional dark gray + white + gold theme styles */
        .brand-text {
            font-weight: 700;
            color: #d4af37;
            /* Gold color */
        }

        .card-border {
            border: 1px solid #374151;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }

        /* Custom animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes bounceGentle {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateY(0);
            }

            40% {
                transform: translateY(-10px);
            }

            60% {
                transform: translateY(-5px);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 1s ease-out;
        }

        .animate-bounce-gentle {
            animation: bounceGentle 2s infinite;
        }

        .card {
            
            backdrop-filter: blur(10px);
            /* border: 1px solid rgba(75, 85, 99, 0.3); */
        }

    </style>
</head>

<body class="bg-gray-900 text-white font-sans">
    <nav class="bg-gray-800 shadow-lg border-b border-gray-700 sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="/web-rental/public/index.php" class="text-2xl font-bold brand-text">RENT-ALDRIANO</a>
                <div class="hidden md:flex items-center space-x-6">
                    <a href="/web-rental/public/index.php#results" class="text-gray-300 hover:text-yellow-400 transition-colors">Cari Mobil</a>
                    <a href="/web-rental/public/index.php#tentang-kami" class="text-gray-300 hover:text-yellow-400 transition-colors">Tentang Kami</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/web-rental/user/profile.php" class="text-gray-300 hover:text-yellow-400 transition-colors">
                            Profile Saya
                        </a>
                        <a href="/web-rental/user/dashboard.php" class="bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all duration-300 shadow-md hover:shadow-lg">
                            Pesanan Saya
                        </a>
                        
                        <a href="/web-rental/public/logout.php" class="border border-yellow-500 text-yellow-500 hover:bg-yellow-500 hover:text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">
                            Logout
                        </a>
                    <?php else: ?>
                        <a href="/web-rental/public/login.php" class="bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded-lg transition-all duration-300 shadow-md hover:shadow-lg">
                            Login
                        </a>
                        <a href="/web-rental/public/register.php" class="border border-yellow-500 text-yellow-500 hover:bg-yellow-500 hover:text-gray-900 font-bold py-2 px-4 rounded-lg transition-all">
                            Register
                        </a>
                    <?php endif; ?>
                </div>
                <div class="md:hidden">
                    <button class="text-gray-700 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </nav>
    <main>