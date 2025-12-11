<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get CAR ID
$car_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get CAR details
$stmt = $conn->prepare("
    SELECT c.*, 
           d.nama_dept,
           u.username as pengaju,
           t.username as auditee_name,
           t.id as auditee_id
    FROM tbdatacar c 
    LEFT JOIN tbdepartment d ON c.department_id = d.id 
    LEFT JOIN tbuser u ON c.user_id = u.id
    LEFT JOIN tbuser t ON c.ditugaskan_id = t.id
    WHERE c.id = ?
");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();

if (!$car || $car['status'] !== 'Closed') {
    if (!$car) {
        $_SESSION['error'] = "CAR tidak ditemukan.";
    } else {
        $_SESSION['error'] = "Hanya CAR dengan status Closed yang dapat diedit.";
    }
    header("Location: report_car.php");
    exit();
}

// Get departments for dropdown
$dept_query = "SELECT * FROM tbdepartment ORDER BY nama_dept";
$departments = $conn->query($dept_query);

// Get available auditee for dropdown
$auditee_query = "SELECT id, username FROM tbuser WHERE role = 'auditee' AND department_id = ?";
$stmt = $conn->prepare($auditee_query);
$stmt->bind_param("i", $car['department_id']);
$stmt->execute();
$auditees = $stmt->get_result();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $no_car = $_POST['no_car'];
    $masalah = $_POST['masalah'];
    $deskripsi = $_POST['deskripsi'];
    $department_id = $_POST['department_id'];
    $ditugaskan_id = $_POST['auditee_id'];
    $status = $_POST['status'];
    $tgl_diajukan = $_POST['tgl_diajukan'];
    $tgl_selesai = $_POST['tgl_selesai'] ?: null;
    $penyebab = $_POST['penyebab'];
    $koreksi = $_POST['koreksi'];
    $tindakan_korektif = $_POST['tindakan_korektif'];
    $efektif = $_POST['efektif'];
    $bukti_efektifitas = $_POST['bukti_efektifitas'];

    try {
        $stmt = $conn->prepare("
            UPDATE tbdatacar 
            SET no_car = ?, 
                masalah = ?,
                deskripsi = ?, 
                department_id = ?, 
                ditugaskan_id = ?,
                status = ?,
                tgl_diajukan = ?,
                tgl_selesai = ?,
                penyebab = ?,
                koreksi = ?,
                tindakan_korektif = ?,
                efektif = ?,
                bukti_efektifitas = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("sssisssssssssi", 
            $no_car, 
            $masalah,
            $deskripsi, 
            $department_id, 
            $ditugaskan_id,
            $status,
            $tgl_diajukan,
            $tgl_selesai,
            $penyebab,
            $koreksi,
            $tindakan_korektif,
            $efektif,
            $bukti_efektifitas,
            $car_id
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = "CAR berhasil diupdate.";
            header("Location: report_car.php");
            exit();
        } else {
            throw new Exception("Error updating CAR: " . $conn->error);
        }
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

include '../includes/header_admin.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Edit CAR (Corrective Action Request)</h2>
                <a href="report_car.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Form Edit CAR (Corrective Action Request)</h5>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">No CAR (Corrective Action Request)</label>
                            <input type="text" class="form-control" name="no_car" 
                                   value="<?php echo htmlspecialchars($car['no_car']); ?>" readonly>
                            <input type="hidden" name="no_car" value="<?php echo htmlspecialchars($car['no_car']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo htmlspecialchars($car['nama_dept']); ?>" readonly>
                            <input type="hidden" name="department_id" value="<?php echo $car['department_id']; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo $car['status']; ?>" readonly>
                            <input type="hidden" name="status" value="<?php echo $car['status']; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Diajukan</label>
                            <input type="datetime-local" class="form-control" 
                                   value="<?php echo date('Y-m-d\TH:i:s', strtotime($car['tgl_diajukan'])); ?>" readonly>
                            <input type="hidden" name="tgl_diajukan" value="<?php echo $car['tgl_diajukan']; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="datetime-local" class="form-control" 
                                   value="<?php echo date('Y-m-d\TH:i:s', strtotime($car['tgl_selesai'])); ?>" readonly>
                            <input type="hidden" name="tgl_selesai" value="<?php echo $car['tgl_selesai']; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Auditee</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo htmlspecialchars($car['auditee_name'] ?? '-'); ?>" readonly>
                            <input type="hidden" name="auditee_id" value="<?php echo $car['ditugaskan_id']; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Pengaju</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($car['pengaju']); ?>" 
                                   readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Masalah</label>
                            <textarea class="form-control" name="masalah" rows="3"><?php echo htmlspecialchars($car['masalah']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">deskripsi</label>
                            <textarea class="form-control" name="deskripsi" rows="3"><?php echo htmlspecialchars($car['deskripsi']); ?></textarea>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Koreksi</label>
                            <textarea class="form-control" name="koreksi" rows="3" 
                                      required><?php echo htmlspecialchars($car['koreksi']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Penyebab</label>
                            <textarea class="form-control" name="penyebab" rows="3"><?php echo htmlspecialchars($car['penyebab']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tindakan Korektif</label>
                            <textarea class="form-control" name="tindakan_korektif" rows="3"><?php echo htmlspecialchars($car['tindakan_korektif']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status Efektifitas</label>
                            <select class="form-control" name="efektif">
                                <option value="">Pilih Status Efektifitas</option>
                                <option value="Iya" <?php echo ($car['efektif'] == 'Iya') ? 'selected' : ''; ?>>Iya</option>
                                <option value="Tidak" <?php echo ($car['efektif'] == 'Tidak') ? 'selected' : ''; ?>>Tidak</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bukti Efektifitas</label>
                            <textarea class="form-control" name="bukti_efektifitas" rows="3"><?php echo htmlspecialchars($car['bukti_efektifitas']); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.card {
    margin-bottom: 2rem;
    box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
}

.card-header {
    padding: 1rem 1.5rem;
}

.card-body {
    padding: 2rem;
}

.form-label {
    font-weight: 500;
    margin-bottom: 0.5rem;
}

.btn {
    padding: 0.5rem 1.5rem;
}

.btn i {
    margin-right: 0.5rem;
}
</style>