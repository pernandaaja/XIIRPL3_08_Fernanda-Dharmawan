<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_admin.php';

$success = $error = '';
$dept_id = $_GET['id'] ?? 0;

// Get department data
$stmt = $conn->prepare("SELECT * FROM tbdepartment WHERE id = ?");
$stmt->bind_param("i", $dept_id);
$stmt->execute();
$department = $stmt->get_result()->fetch_assoc();

if (!$department) {
    header("Location: data_department.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_dept = trim($_POST['nama_dept']);
    $kode_dept = trim($_POST['kode_dept']);
    
    // Validasi input
    if (empty($nama_dept) || empty($kode_dept)) {
        $error = "Nama dan Kode Department harus diisi!";
    } else {
        // Check if department name or code already exists (excluding current department)
        $stmt = $conn->prepare("SELECT id FROM tbdepartment WHERE (nama_dept = ? OR kode_dept = ?) AND id != ?");
        $stmt->bind_param("ssi", $nama_dept, $kode_dept, $dept_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Department atau Kode Department tersebut sudah ada!";
        } else {
            // Update department
            $stmt = $conn->prepare("UPDATE tbdepartment SET nama_dept = ?, kode_dept = ? WHERE id = ?");
            $stmt->bind_param("ssi", $nama_dept, $kode_dept, $dept_id);
            
            if ($stmt->execute()) {
                $success = "Department berhasil diupdate!";
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}

// Remove the departments query since we don't need it for editing a single department
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Edit Department</h2>
                <a href="data_department.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Form Edit Department</h5>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="nama_dept" class="form-label">Nama Department</label>
                            <input type="text" class="form-control" id="nama_dept" name="nama_dept" 
                                   value="<?php echo htmlspecialchars($department['nama_dept']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="kode_dept" class="form-label">Kode Department</label>
                            <input type="text" class="form-control" id="kode_dept" name="kode_dept" 
                                   value="<?php echo htmlspecialchars($department['kode_dept']); ?>" 
                                   maxlength="10" required pattern="[A-Za-z0-9]+" 
                                   title="Hanya huruf dan angka yang diperbolehkan">
                            <small class="form-text text-muted">Masukkan kode department (huruf dan angka saja)</small>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card {
    margin-bottom: 2rem;
}

.card-header {
    padding: 1rem 1.5rem;
}

.card-body {
    padding: 2rem;
}

.form-label {
    font-weight: bold;
    margin-bottom: 0.5rem;
    font-size: 1rem;
}

.form-control, .form-select {
    padding: 0.75rem 1rem;
    font-size: 1rem;
}

.btn {
    padding: 0.75rem 2rem;
    font-size: 1rem;
}

.alert {
    margin-bottom: 2rem;
}

.form-text {
    margin-top: 0.5rem;
}

/* Membuat layout 2 kolom pada layar yang lebih besar */
@media (min-width: 768px) {
    .form-group-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
}
</style>

<script>
// Menambahkan kelas untuk form groups
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const formGroups = Array.from(form.querySelectorAll('.mb-3'));
    
    // Membuat container untuk setiap 2 form group
    for(let i = 0; i < formGroups.length; i += 2) {
        const container = document.createElement('div');
        container.className = 'form-group-container mb-3';
        formGroups[i].parentNode.insertBefore(container, formGroups[i]);
        container.appendChild(formGroups[i]);
        if(formGroups[i + 1]) {
            container.appendChild(formGroups[i + 1]);
        }
    }
});
</script>
