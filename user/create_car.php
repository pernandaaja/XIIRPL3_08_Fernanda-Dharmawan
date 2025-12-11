<?php
session_start();
require_once '../config/database.php';
include '../includes/header_user.php';

// Cek user login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$error = '';
$success = '';
$formData = [];

// Simpan data form jika ada POST request atau ada data di session
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $formData = $_POST;
} elseif (isset($_SESSION['form_data'])) {
    $formData = $_SESSION['form_data'];
    unset($_SESSION['form_data']); // Hapus data session setelah digunakan
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Get user's department_id
        $user_query = $conn->query("SELECT department_id FROM tbuser WHERE id = " . $_SESSION['user_id']);
        $user = $user_query->fetch_assoc();
        if (!$user || !$user['department_id']) {
            throw new Exception('Department tidak ditemukan untuk user ini.');
        }

        // Ambil data dari form
        $no_car = $_POST['no_car'] ?? '';
        $department_id = $user['department_id'];
        $tgl_diajukan = !empty($_POST['tgl_diajukan']) ? 
            date('Y-m-d H:i:s', strtotime($_POST['tgl_diajukan'])) : 
            date('Y-m-d H:i:s');
        $masalah = $_POST['masalah'] ?? '';
        $deskripsi = $_POST['deskripsi'] ?? '';
        
        // Validasi minimal
        if (!$no_car || !$tgl_diajukan || !$masalah || !$deskripsi) {
            throw new Exception('Mohon lengkapi semua field yang wajib diisi.');
        }

        // Simpan ke database
        $stmt = $conn->prepare("INSERT INTO tbdatacar (no_car, department_id, user_id, masalah, deskripsi, tgl_diajukan, status) VALUES (?, ?, ?, ?, ?, ?, 'Open')");
        $stmt->bind_param("siisss", 
            $no_car,
            $department_id,
            $_SESSION['user_id'],
            $masalah,
            $deskripsi,
            $tgl_diajukan
        );
        if ($stmt->execute()) {
            $_SESSION['success'] = "CAR baru berhasil dibuat dengan nomor " . $no_car;
            header("Location: user_dashboard.php");
            exit();
        } else {
            throw new Exception("Error saat menyimpan data: " . $conn->error);
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        $_SESSION['form_data'] = $_POST; // Simpan data form ke session jika terjadi error
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- ... head content ... -->
    <style>
        .readonly-field {
            background-color: #e9ecef;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h2>CAR Baru</h2>
                </div>
            </div>
        </div>

        <!-- Display alerts -->
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Corrective Action Request</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">

                    <div class="row">
                        <div class="col-md-6">
                            <?php
                            // Get user's department info with department code
                            $user_query = $conn->query("SELECT u.*, d.nama_dept, d.kode_dept 
                                                      FROM tbuser u 
                                                      JOIN tbdepartment d ON u.department_id = d.id 
                                                      WHERE u.id = " . $_SESSION['user_id']);
                            $user_dept = $user_query->fetch_assoc();
                            
                            $dept_code = $user_dept['kode_dept'] ?? 'OTH';
                            ?>
                            
                            <div class="mb-3">
                                <label class="form-label">No CAR *</label>
                                <input type="text" class="form-control readonly-field" name="no_car" id="no_car" readonly required>
                                <input type="hidden" name="department_id" id="department_id" value="<?php echo $user_dept['department_id']; ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control readonly-field" value="<?php echo htmlspecialchars($user_dept['nama_dept']); ?>" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tanggal Pengajuan *</label>
                                <input type="datetime-local" class="form-control" name="tgl_diajukan" 
                                    value="<?php echo date('Y-m-d\TH:i:s', time()); ?>" required
                                    step="1"
                                    pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Masalah *</label>
                                <input type="text" class="form-control" name="masalah" required 
                                    value="<?php echo htmlspecialchars($formData['masalah'] ?? ''); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Deskripsi *</label>
                                <textarea class="form-control" name="deskripsi" rows="4" required><?php echo htmlspecialchars($formData['deskripsi'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">Ajukan CAR</button>
                            <a href="user_dashboard.php" class="btn btn-secondary">Batal</a>
                        </div>
                    </div>
            </div>
            </form>
        </div>
    </div>
    </div>

    <script>
        function generateCarNumber() {
            const departmentId = document.getElementById('department_id').value;
            const noCarInput = document.getElementById('no_car');
            const deptCode = '<?php echo $dept_code; ?>'; // Get department code from PHP

            const year = new Date().getFullYear().toString().slice(-2); // dua digit tahun

            // Ambil nomor terakhir dari database
            fetch('get_car_last_number.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        department_id: departmentId,
                        year: year
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    const nextNumber = (data.last_number + 1).toString().padStart(3, '0');
                    noCarInput.value = `${year}/${deptCode}/${nextNumber}`;
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error generating CAR number. Please refresh the page or contact admin.');
                    noCarInput.value = '';
                });
        }

        // Generate CAR number when page loads
        document.addEventListener('DOMContentLoaded', function() {
            generateCarNumber(); // Generate number immediately when page loads
        });
    </script>
</body>
</html>