<?php

/**
 * Dashboard Utama
 *
 * File ini berfungsi sebagai redirect ke dashboard user.
 * Mengarahkan pengguna ke user/dashboard.php untuk melihat dashboard pribadi.
 */

// Redirect to user/dashboard.php
header('Location: ../user/dashboard.php');
exit();
