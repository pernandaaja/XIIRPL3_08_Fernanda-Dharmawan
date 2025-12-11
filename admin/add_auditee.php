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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $department_id = $_POST['department_id'];
    
    // Validasi input
    if (empty($username) || empty($password) || empty($department_id)) {
        $error = "Semua field harus diisi!";
    } else {
        // Check username exists
        $stmt = $conn->prepare("SELECT id FROM tbuser WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Insert Auditee
            $stmt = $conn->prepare("INSERT INTO tbuser (username, password, department_id, role, status_auditee) VALUES (?, ?, ?, 'auditee', 'tersedia')");
            $stmt->bind_param("ssi", $username, $password, $department_id);
            
           if ($stmt->execute()) {
                $success = "Auditee berhasil Ditambahkan!";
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
                <h2>Tambah Auditee</h2>
                <a href="data_auditee.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Form Tambah Auditee</h5>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="department" class="form-label">Department</label>
                            <select class="form-select" id="department" name="department_id" required>
                                <option value="">Pilih Department</option>
                                <?php while ($dept = $departments->fetch_assoc()): ?>
                                    <option value="<?php echo $dept['id']; ?>">
                                        <?php echo htmlspecialchars($dept['nama_dept']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Simpan</button>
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
// Toggle Password Visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const password = document.getElementById('password');
    const icon = this.querySelector('i');
    
    if (password.type === 'password') {
        password.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        password.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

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
