<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    try {
        // Validasi input
        if (empty($username) || empty($password)) {
            throw new Exception("Username dan password harus diisi");
        }

        $stmt = $conn->prepare("SELECT * FROM tbuser WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && $password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department_id'] = $user['department_id'];
            
            // Redirect berdasarkan role
            switch($user['role']) {
                case 'admin':
                    header("Location: admin/admin_dashboard.php");
                    break;
                case 'auditee':
                    header("Location: auditee/auditee_dashboard.php");
                    break;
                case 'user':
                default:
                    header("Location: user/user_dashboard.php");
                    break;
            }
            exit();
        } else {
            $_SESSION['error'] = "Username atau password salah";
            header("Location: login.php");
            exit();
        }
    } catch(Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }
}

header("Location: login.php");
exit();