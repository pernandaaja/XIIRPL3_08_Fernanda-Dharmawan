<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get CAR ID
$id = isset($_GET['id']) ? $_GET['id'] : null;
$confirmation = isset($_GET['confirm']) ? $_GET['confirm'] : false;

if (!$id) {
    $_SESSION['error'] = "ID CAR tidak ditemukan.";
    header("Location: report_car.php");
    exit();
}

try {
    // Get CAR details first for validation and logging
    $stmt = $conn->prepare("
        SELECT c.*, d.nama_dept, u.username as pengaju 
        FROM tbdatacar c
        LEFT JOIN tbdepartment d ON c.department_id = d.id
        LEFT JOIN tbuser u ON c.user_id = u.id
        WHERE c.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $car = $stmt->get_result()->fetch_assoc();

    if (!$car) {
        throw new Exception("Data CAR tidak ditemukan.");
    }

    // If not confirmed, show confirmation page
    if (!$confirmation) {
        include '../includes/header_admin.php';
        ?>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card mt-5">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0">Konfirmasi Penghapusan</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">Anda yakin ingin menghapus CAR (Corrective Action Request) ini?</p>
                            <div class="mt-3">
                                <strong>No CAR (Corrective Action Request):</strong> <?php echo htmlspecialchars($car['no_car']); ?><br>
                                <strong>Department:</strong> <?php echo htmlspecialchars($car['nama_dept']); ?><br>
                                <strong>Pengaju:</strong> <?php echo htmlspecialchars($car['pengaju']); ?><br>
                                <strong>Tanggal Diajukan:</strong> <?php echo date('d-m-Y', strtotime($car['tgl_diajukan'])); ?><br>
                                <strong>Status:</strong> <?php echo htmlspecialchars($car['status']); ?>
                            </div>
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Peringatan: Tindakan ini tidak dapat dibatalkan!
                            </div>
                            <div class="mt-4">
                                <a href="car_delete.php?id=<?php echo $id; ?>&confirm=1" 
                                   class="btn btn-danger">
                                    <i class="fas fa-trash me-2"></i>Ya, Hapus CAR (Corrective Action Request)
                                </a>
                                <a href="report_car.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        exit();
    }


    // If confirmed, proceed with deletion
    $stmt = $conn->prepare("DELETE FROM tbdatacar WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        // Log the deletion
        $admin_username = $_SESSION['username'];
        $log_message = "CAR {$car['no_car']} dihapus oleh {$admin_username}";
        
        $log_stmt = $conn->prepare("
            INSERT INTO activity_log (user_id, action_type, action_description, table_name, record_id)
            VALUES (?, 'DELETE', ?, 'tbdatacar', ?)
        ");
        $log_stmt->bind_param("isi", $_SESSION['user_id'], $log_message, $id);
        $log_stmt->execute();

        $_SESSION['success'] = "CAR berhasil dihapus.";
    } else {
        throw new Exception("Gagal menghapus CAR.");
    }

    header("Location: report_car.php");
    exit();

} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    header("Location: report_car.php");
    exit();
}
?>