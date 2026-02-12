<?php

/**
 * Halaman Pembayaran Utama
 *
 * File ini berfungsi sebagai redirect ke halaman pembayaran user.
 * Mengarahkan pengguna ke user/payment.php untuk proses pembayaran booking.
 */

// Redirect to user/payment.php
header('Location: user/payment.php');
exit();
