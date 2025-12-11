<?php
session_start();
require_once dirname(__FILE__) . '../config/database.php';

try {
    
    // Hapus semua data session
    $_SESSION = array();

    // Hapus cookie session jika ada
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }

    // Destroy session
    session_destroy();

    // Redirect ke halaman login dengan pesan
    header("Location: login.php?logout=success");
    exit();

} catch (PDOException $e) {
    // Log error tapi tetap lanjutkan proses logout
    error_log("Logout Error: " . $e->getMessage());
    
    // Hapus session dan redirect
    session_destroy();
    header("Location: login.php");
    exit();
}
?>