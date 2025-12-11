<?php
// Database configuration
$host = 'localhost';
$dbname = 'dbjurnalcar';
$username = 'root';  
$password = '';      

// Create mysqli connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database Connection Error: " . $conn->connect_error);
    die("Koneksi database gagal. Silakan coba lagi nanti atau hubungi administrator.");
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");
?> 