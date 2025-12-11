<?php
session_start();
require_once '../config/database.php';
include '../includes/header_auditee.php';

// Cek auditee login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'auditee') {
    header("Location: ../login.php");
    exit();
}

// Get CAR ID
$id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$id) {
    header("Location: auditee_dashboard.php");
    exit();
}

// Fetch CAR data with department and user information
$stmt = $conn->prepare("
    SELECT c.*, 
           d.nama_dept,
           u1.username as pengaju,
           u2.username as ditugaskan_kepada
    FROM tbdatacar c
    LEFT JOIN tbdepartment d ON c.department_id = d.id
    LEFT JOIN tbuser u1 ON c.user_id = u1.id
    LEFT JOIN tbuser u2 ON c.ditugaskan_id = u2.id
    WHERE c.id = ? AND c.ditugaskan_id = ?
");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$car = $result->fetch_assoc();

if (!$car) {
    header("Location: auditee_dashboard.php");
    exit();
}
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Detail CAR (Corrective Action Request)</h2>
                <div>
                    <?php if ($car['status'] === 'In Progress'): ?>
                        <a href="update_car.php?id=<?php echo $id; ?>" class="btn btn-primary me-2">
                            <i class="fas fa-edit"></i> Update
                        </a>
                    <?php endif; ?>
                    <a href="auditee_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Informasi Dasar -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Informasi Dasar</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th class="bg-light" width="20%">No CAR (Corrective Action Request)</th>
                        <td><?php echo !empty($car['no_car']) ? htmlspecialchars($car['no_car']) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Department</th>
                        <td><?php 
                            $dept = !empty($car['nama_dept']) ? $car['nama_dept'] : '-';
                            echo htmlspecialchars($dept); 
                        ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Pengaju</th>
                        <td><?php 
                            $pengaju = !empty($car['pengaju']) ? $car['pengaju'] : '-';
                            echo htmlspecialchars($pengaju); 
                        ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Tanggal Diajukan</th>
                        <td><?php 
                            if (!empty($car['tgl_diajukan'])) {
                                $date = date('d-m-Y H:i:s', strtotime($car['tgl_diajukan']));
                                echo htmlspecialchars($date);
                            } else {
                                echo '-';
                            }
                        ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Status</th>
                        <td><?php
                            $statusClass = match($car['status']) {
                                'Open' => 'text-primary',
                                'In Progress' => 'text-warning',
                                'Closed' => 'text-success',
                                default => 'text-dark'
                            };
                            echo '<span class="' . $statusClass . ' fw-bold">' . 
                                (!empty($car['status']) ? htmlspecialchars($car['status']) : '-') . 
                                '</span>';
                        ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Masalah dan Deskripsi -->
    <div class="card mb-4">
        <div class="card-header bg-info text-dark">
            <h5 class="mb-0">Masalah dan Deskripsi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th class="bg-light" width="20%">Masalah</th>
                        <td><?php echo !empty($car['masalah']) ? nl2br(htmlspecialchars($car['masalah'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Deskripsi</th>
                        <td><?php echo !empty($car['deskripsi']) ? nl2br(htmlspecialchars($car['deskripsi'])) : '-'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Penugasan -->
    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">Penugasan</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th class="bg-light" width="20%">Ditugaskan Kepada</th>
                        <td><?php echo htmlspecialchars($car['ditugaskan_kepada']); ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Tanggal Ditugaskan</th>
                        <td><?php 
                            if (!empty($car['tgl_ditugaskan'])) {
                                echo htmlspecialchars(date('d-m-Y H:i:s', strtotime($car['tgl_ditugaskan'])));
                            } else {
                                echo '-';
                            }
                        ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Tindakan dan Koreksi -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">Tindakan dan Koreksi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th class="bg-light">Koreksi</th>
                        <td><?php echo !empty($car['koreksi']) ? nl2br(htmlspecialchars($car['koreksi'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light" width="20%">Penyebab</th>
                        <td><?php echo !empty($car['penyebab']) ? nl2br(htmlspecialchars($car['penyebab'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Tindakan Korektif</th>
                        <td><?php echo !empty($car['tindakan_korektif']) ? nl2br(htmlspecialchars($car['tindakan_korektif'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Tanggal Selesai</th>
                        <td><?php 
                            if (!empty($car['tgl_selesai'])) {
                                $completion_date = date('d-m-Y H:i:s', strtotime($car['tgl_selesai']));
                                echo htmlspecialchars($completion_date);
                            } else {
                                echo '-';
                            }
                        ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Review dan Efektivitas -->
    <div class="card mb-4">
        <div class="card-header bg-purple text-white" style="background-color: #6f42c1;">
            <h5 class="mb-0">Review dan Efektivitas</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th class="bg-light" width="20%">Status Efektif</th>
                        <td><?php 
                            $efektifClass = '';
                            if (!empty($car['efektif'])) {
                                $efektifClass = $car['efektif'] === 'Ya' ? 'text-success' : 'text-danger';
                                echo '<span class="' . $efektifClass . ' fw-bold">' . htmlspecialchars($car['efektif']) . '</span>';
                            } else {
                                echo '-';
                            }
                        ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Bukti Efektivitas</th>
                        <td><?php echo !empty($car['bukti_efektifitas']) ? nl2br(htmlspecialchars($car['bukti_efektifitas'])) : '-'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>