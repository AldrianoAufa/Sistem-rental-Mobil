<?php

/**
 * Halaman Login Utama
 *
 * File ini berfungsi sebagai redirect ke halaman login publik.
 * Mengarahkan pengguna ke public/login.php untuk proses autentikasi.
 */

// Redirect to public/login.php
header('Location: public/login.php');
exit();
