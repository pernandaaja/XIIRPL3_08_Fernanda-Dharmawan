<?php
session_start();
require_once '../config/database.php';
include '../includes/header_auditee.php';

// Cek auditee login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'auditee') {
    header("Location: ../login.php");
    exit();
}

$id = isset($_GET['id']) ? $_GET['id'] : null;
$error = '';
$success = '';

if (!$id) {
    header("Location: active_car.php");
    exit();
}

// Fetch CAR data
try {
    $stmt = $conn->prepare("SELECT c.*, d.nama_dept, u.username as pengaju 
                          FROM tbdatacar c 
                          JOIN tbdepartment d ON c.department_id = d.id 
                          JOIN tbuser u ON c.user_id = u.id 
                          WHERE c.id = ? AND c.ditugaskan_id = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $car = $result->fetch_assoc();

    if (!$car) {
        header("Location: active_car.php");
        exit();
    }

} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $koreksi = $_POST['koreksi'] ?? '';
        $penyebab = $_POST['penyebab'] ?? '';
        $tindakan_korektif = $_POST['tindakan_korektif'] ?? '';
        
        // Validasi
        if (!$koreksi || !$penyebab || !$tindakan_korektif) {
            throw new Exception("Mohon lengkapi semua field yang wajib diisi.");
        }

        // Updated CARs will be marked as 'In Progress' for admin review
        $status = 'In Progress';

        // Update CAR
        $stmt = $conn->prepare("UPDATE tbdatacar 
                              SET koreksi = ?, 
                                  penyebab = ?, 
                                  tindakan_korektif = ?,
                                  status = ?
                              WHERE id = ? AND ditugaskan_id = ?");
        
        $stmt->bind_param("ssssii", 
            $koreksi,
            $penyebab,
            $tindakan_korektif,
            $status,
            $id,
            $_SESSION['user_id']
        );
        $stmt->execute();

        $_SESSION['success'] = "CAR berhasil diupdate!";
        header("Location: active_car.php");
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Update CAR</h2>
                <a href="active_car.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Detail CAR</h5>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr>
                            <th class="bg-light" width="30%">No CAR</th>
                            <td><?php echo htmlspecialchars($car['no_car']); ?></td>
                        </tr>
                        <tr>
                            <th class="bg-light">Department</th>
                            <td><?php echo htmlspecialchars($car['nama_dept']); ?></td>
                        </tr>
                        <tr>
                            <th class="bg-light">Pengaju</th>
                            <td><?php echo htmlspecialchars($car['pengaju']); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr>
                            <th class="bg-light" width="30%">Tanggal Diajukan</th>
                            <td><?php echo date('d-m-Y', strtotime($car['tgl_diajukan'])); ?></td>
                        </tr>
                        <tr>
                            <th class="bg-light">Status</th>
                            <td>
                                <?php 
                                $statusClass = match($car['status']) {
                                    'Open' => 'bg-primary',
                                    'In Progress' => 'bg-warning text-dark',
                                    'Closed' => 'bg-success',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($car['status']); ?>
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">Masalah:</h6>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($car['masalah'])); ?></p>
                            <h6 class="card-title mt-3">Deskripsi:</h6>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($car['deskripsi'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST">
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label">Koreksi <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="koreksi" rows="3" required><?php echo htmlspecialchars($car['koreksi'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label">Penyebab <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="penyebab" rows="3" required><?php echo htmlspecialchars($car['penyebab'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label">Tindakan Korektif <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="tindakan_korektif" rows="3" required><?php echo htmlspecialchars($car['tindakan_korektif'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>


                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan
                        </button>
                        <a href="active_car.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Batal
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
