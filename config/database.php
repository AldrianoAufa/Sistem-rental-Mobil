<?php
// Konfigurasi Database
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'rental_aldo2'); // Ganti dengan nama database Anda
if (!defined('DB_USER')) define('DB_USER', 'root'); // Ganti dengan username database Anda
if (!defined('DB_PASS')) define('DB_PASS', ''); // Ganti dengan password database Anda

if (!class_exists('Database')) {
    class Database
    {
        private $host = DB_HOST;
        private $db_name = DB_NAME;
        private $username = DB_USER;
        private $password = DB_PASS;
        private $conn;

        // Koneksi ke DB menggunakan MySQLi
        public function connect()
        {
            $this->conn = null;

            try {
                $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
                $this->conn->set_charset('utf8mb4');
            } catch(Exception $e) {
                die('Connection Error: ' . $e->getMessage());
            }

            return $this->conn;
        }
    }
}
