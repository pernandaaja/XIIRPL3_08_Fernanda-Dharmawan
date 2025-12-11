<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle delete department
if (isset($_GET['delete'])) {
    $dept_id = $_GET['delete'];
    
    // Check if department is being used in CAR
    $check_car_sql = "SELECT COUNT(*) as count FROM tbdatacar WHERE department_id = ?";
    $check_car_stmt = $conn->prepare($check_car_sql);
    $check_car_stmt->bind_param("i", $dept_id);
    $check_car_stmt->execute();
    $car_result = $check_car_stmt->get_result();
    $car_count = $car_result->fetch_assoc()['count'];

    // Check if department is being used in User table
    $check_user_sql = "SELECT COUNT(*) as count FROM tbuser WHERE department_id = ?";
    $check_user_stmt = $conn->prepare($check_user_sql);
    $check_user_stmt->bind_param("i", $dept_id);
    $check_user_stmt->execute();
    $user_result = $check_user_stmt->get_result();
    $user_count = $user_result->fetch_assoc()['count'];
    
    if ($car_count > 0) {
        $_SESSION['error'] = "Departemen tidak dapat dihapus karena sedang digunakan di CAR.";
    } else if ($user_count > 0) {
        $_SESSION['error'] = "Departemen tidak dapat dihapus karena masih digunakan oleh user.";
    } else {
        $delete_sql = "DELETE FROM tbdepartment WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $dept_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success'] = "Departemen berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus departemen.";
        }
    }
    header("Location: data_department.php");
    exit();
}

// Handle add department
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_department'])) {
    $nama_dept = trim($_POST['nama_dept']);
    $kode_dept = trim($_POST['kode_dept']);
    
    // Check if department or code already exists
    $check_sql = "SELECT COUNT(*) as count FROM tbdepartment WHERE nama_dept = ? OR kode_dept = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ss", $nama_dept, $kode_dept);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        $_SESSION['error'] = "Departemen atau kode departemen tersebut sudah ada.";
    } else {
        $insert_sql = "INSERT INTO tbdepartment (nama_dept, kode_dept) VALUES (?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ss", $nama_dept, $kode_dept);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success'] = "Departemen berhasil ditambahkan.";
        } else {
            $_SESSION['error'] = "Gagal menambahkan departemen.";
        }
    }
    header("Location: data_department.php");
    exit();
}

// Get all departments
$sql = "SELECT * FROM tbdepartment ORDER BY nama_dept";
$result = $conn->query($sql);
$departments = $result->fetch_all(MYSQLI_ASSOC);

include '../includes/header_admin.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Data Departemen</h2>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                    <i class="fas fa-plus me-2"></i>Tambah Departemen
                </button>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="departmentTable">
                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>Nama Departemen</th>
                            <th>Kode Departemen</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $index => $dept): ?>
                            <tr>
                                <td class="text-center"><?php echo $index + 1; ?></td>
                                <td class="text-start"><?php echo htmlspecialchars($dept['nama_dept']); ?></td>
                                <td class="text-start"><?php echo htmlspecialchars($dept['kode_dept']); ?></td>
                                <td class="text-start">
                                    <a href="edit_dept.php?id=<?php echo $dept['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> 
                                    </a>
                                    <a href="data_department.php?delete=<?php echo $dept['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus departemen ini?');">
                                        <i class="fas fa-trash"></i> 
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Department -->
<div class="modal fade" id="addDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Departemen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Departemen</label>
                        <input type="text" class="form-control" name="nama_dept" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kode Departemen</label>
                        <input type="text" class="form-control" name="kode_dept" maxlength="10" required 
                               pattern="[A-Za-z0-9]+" title="Hanya huruf dan angka yang diperbolehkan">
                        <small class="form-text text-muted">Hanya huruf dan angka yang diperbolehkan</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" name="add_department" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#departmentTable').DataTable({
        "responsive": true,
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        }
    });
});
</script>

<style>
.card {
    margin-bottom: 2rem;
    box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
}

.table th {
    background-color: #f8f9fa;
}

.btn-sm {
    margin: 0 .25rem;
}
</style>
