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
           DATE_FORMAT(c.tgl_selesai, '%d-%m-%Y') as formatted_review_date
    FROM tbdatacar c 
    LEFT JOIN tbdepartment d ON c.department_id = d.id 
    LEFT JOIN tbuser u ON c.user_id = u.id
    LEFT JOIN tbuser t ON c.ditugaskan_id = t.id
    WHERE c.id = ?
");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();

if (!$car) {
    $_SESSION['error'] = "CAR tidak ditemukan.";
    header("Location: car_review_list.php");
    exit();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $efektif = $_POST['efektif'] ?? '';
    $bukti_efektifitas = $_POST['bukti_efektifitas'] ?? '';
    $tgl_selesai = $_POST['tgl_selesai'] ?? date('Y-m-d H:i:s');

    if (empty($efektif) || empty($bukti_efektifitas)) {
        $_SESSION['error'] = "Kolom Efektif dan Bukti Efektifitas harus diisi.";
    } else {
        // Update CAR with review data, status, review date and completion date
        $currentDateTime = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("
            UPDATE tbdatacar 
            SET efektif = ?,
                bukti_efektifitas = ?,
                status = 'Closed',
                tgl_selesai = ?
            WHERE id = ?
        ");
        $stmt->bind_param("sssi", $efektif, $bukti_efektifitas, $tgl_selesai, $car_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "CAR berhasil direview dan ditutup.";
            header("Location: car_review_list.php");
            exit();
        } else {
            $_SESSION['error'] = "Error: Gagal menyimpan review";
        }
    }
}

include '../includes/header_admin.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Review CAR</h2>
                <a href="car_review_list.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Form Review CAR</h5>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr>
                            <th width="30%">No CAR</th>
                            <td><?php echo htmlspecialchars($car['no_car']); ?></td>
                        </tr>
                        <tr>
                            <th>Department</th>
                            <td><?php echo htmlspecialchars($car['nama_dept']); ?></td>
                        </tr>
                        <tr>
                            <th>Pengaju</th>
                            <td><?php echo htmlspecialchars($car['pengaju']); ?></td>
                        </tr>
                        <tr>
                            <th>Auditee</th>
                            <td><?php echo htmlspecialchars($car['auditee_name']); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr>
                            <th width="30%">Status</th>
                            <td><?php echo htmlspecialchars($car['status']); ?></td>
                        </tr>
                        <tr>
                            <th>Tanggal Diajukan</th>
                            <td><?php echo date('d-m-Y H:i:s', strtotime($car['tgl_diajukan'])); ?></td>
                        </tr>
                        <tr>
                            <th>Masalah</th>
                            <td><?php echo htmlspecialchars($car['masalah']); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Data dari Auditee -->
            <div class="card bg-light mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0">Data dari Auditee</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <h6 class="fw-bold mb-2">Koreksi:</h6>
                            <p class="bg-white p-3 rounded border"><?php echo !empty($car['koreksi']) ? nl2br(htmlspecialchars($car['koreksi'])) : '<em class="text-muted">Belum diisi</em>'; ?></p>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <h6 class="fw-bold mb-2">Penyebab:</h6>
                            <p class="bg-white p-3 rounded border"><?php echo !empty($car['penyebab']) ? nl2br(htmlspecialchars($car['penyebab'])) : '<em class="text-muted">Belum diisi</em>'; ?></p>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <h6 class="fw-bold mb-2">Tindakan Korektif:</h6>
                            <p class="bg-white p-3 rounded border"><?php echo !empty($car['tindakan_korektif']) ? nl2br(htmlspecialchars($car['tindakan_korektif'])) : '<em class="text-muted">Belum diisi</em>'; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Efektif</label>
                            <select class="form-select" name="efektif" required>
                                <option value="">Pilih Status Efektifitas</option>
                                <option value="Iya">Iya</option>
                                <option value="Tidak">Tidak</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label class="form-label">Bukti Efektifitas</label>
                            <textarea class="form-control" name="bukti_efektifitas" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <?php $now = date('Y-m-d\TH:i:s'); ?>
                            <input type="datetime-local" class="form-control bg-light" name="tgl_selesai" value="<?php echo $now; ?>" step="1" readonly>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Submit Review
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

.table th {
    background-color: #f8f9fa;
}
</style>