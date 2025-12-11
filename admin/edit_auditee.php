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
$auditee_id = $_GET['id'] ?? 0;

// Get auditee data
$stmt = $conn->prepare("SELECT * FROM tbuser WHERE id = ? AND role = 'auditee'");
$stmt->bind_param("i", $auditee_id);
$stmt->execute();
$auditee = $stmt->get_result()->fetch_assoc();

if (!$auditee) {
    header("Location: data_auditee.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $department_id = $_POST['department_id'];
    
    // Validasi input
    if (empty($username) || empty($department_id)) {
        $error = "Username dan Department harus diisi!";
    } else {
        // Check username exists kecuali untuk auditee yang sedang diedit
        $stmt = $conn->prepare("SELECT id FROM tbuser WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $username, $auditee_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Update auditee
            if (!empty($password)) {
                // Update with new password
                $stmt = $conn->prepare("UPDATE tbuser SET username = ?, password = ?, department_id = ? WHERE id = ?");
                $stmt->bind_param("ssii", $username, $password, $department_id, $auditee_id);
            } else {
                // Update without changing password
                $stmt = $conn->prepare("UPDATE tbuser SET username = ?, department_id = ? WHERE id = ?");
                $stmt->bind_param("sii", $username, $department_id, $auditee_id);
            }
            
            if ($stmt->execute()) {
                $success = "Auditee berhasil diupdate!";
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}

// Get departments
$departments = $conn->query("SELECT * FROM tbdepartment ORDER BY nama_dept");
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Edit Auditee</h2>
                <a href="data_auditee.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Form Edit Auditee</h5>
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
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($auditee['username']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Kosongkan jika tidak ingin mengubah password">
                            <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                        </div>
                        <div class="mb-3">
                            <label for="department" class="form-label">Department</label>
                            <select class="form-select" id="department" name="department_id" required>
                                <option value="">Pilih Department</option>
                                <?php while ($dept = $departments->fetch_assoc()): ?>
                                    <option value="<?php echo $dept['id']; ?>" 
                                            <?php echo $dept['id'] == $auditee['department_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['nama_dept']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Edit</button>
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
