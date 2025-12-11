<?php
// Cek apakah session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// Set timezone ke Jakarta
date_default_timezone_set('Asia/Jakarta');

// Format waktu Jakarta
$current_datetime = date('Y-m-d H:i:s');
$current_user = isset($_SESSION['username']) ? $_SESSION['username'] : 'Guest';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conformity CAR</title>
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="../admin/admin_dashboard.php">
                Conformity CAR
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'approve_car.php' ? 'active' : ''; ?>" href="approve_car.php">
                            Approve CAR
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'car_review_list.php' ? 'active' : ''; ?>" href="car_review_list.php">
                            Review CAR
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'data_user.php' ? 'active' : ''; ?>" href="data_user.php">
                            Data User
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'data_auditee.php' ? 'active' : ''; ?>" href="data_auditee.php">
                            Data Auditee
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'data_department.php' ? 'active' : ''; ?>" href="data_department.php">
                            Data Department
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'report_car.php' ? 'active' : ''; ?>" href="report_car.php">
                            Riwayat CAR
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <div>
                        <a href="../logout.php" class="btn btn-outline-danger">
                            Logout
                        </a>
                    </div>
                </ul>
            </div>
        </div>
    </nav>

    <style>
        .navbar-nav .nav-link.active {
            border-bottom: 2px solid #fff;
        }
    </style>
    <!-- Info Bar -->
    <div class="bg-light py-2">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <small class="text-muted">
                        <?php echo $current_datetime; ?> WIB
                    </small>
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        <?php echo htmlspecialchars($current_user); ?>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Container -->
    <div class="container mt-4">

        <!-- Tambahkan script Bootstrap di bagian bawah sebelum closing body tag -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            // Pastikan dropdown berfungsi
            document.addEventListener('DOMContentLoaded', function() {
                var dropdowns = document.querySelectorAll('.dropdown-toggle');
                dropdowns.forEach(function(dropdown) {
                    dropdown.addEventListener('click', function(e) {
                        e.preventDefault();
                        var menu = this.nextElementSibling;
                        if (menu.classList.contains('show')) {
                            menu.classList.remove('show');
                            this.setAttribute('aria-expanded', 'false');
                        } else {
                            menu.classList.add('show');
                            this.setAttribute('aria-expanded', 'true');
                        }
                    });
                });
            });
        </script>