<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_admin.php';
?>
<div class="container-fluid">
    
<!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card bg-secondary text-white h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs text-uppercase mb-1">Total CAR</div>
                            <div class="h3 mb-0 font-weight-bold">
                                <?php
                                $total = $conn->query("SELECT COUNT(*) as total FROM tbdatacar")->fetch_assoc();
                                echo $total['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tasks fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs text-uppercase mb-1">Open</div>
                            <div class="h3 mb-0 font-weight-bold">
                                <?php
                                $pending = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'Open'")->fetch_assoc();
                                echo $pending['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs text-uppercase mb-1">In Progress</div>
                            <div class="h3 mb-0 font-weight-bold">
                                <?php
                                $inprocess = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'In Progress'")->fetch_assoc();
                                echo $inprocess['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-spinner fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs text-uppercase mb-1">Closed</div>
                            <div class="h3 mb-0 font-weight-bold">
                                <?php
                                $done = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'Closed'")->fetch_assoc();
                                echo $done['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card bg-danger text-white h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs text-uppercase mb-1">Rejected</div>
                            <div class="h3 mb-0 font-weight-bold">
                                <?php
                                $reject = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'Rejected'")->fetch_assoc();
                                echo $reject['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list me-2"></i>Daftar CAR (Corrective Action Request)
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="carTable">
                    <thead class="table-light">
                        <tr>
                            <th>No CAR (Corrective Action Request)</th>
                            <th>Tanggal Diajukan</th>
                            <th>Department</th>
                            <th>Pengaju</th>
                            <th>Masalah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Query untuk menampilkan CAR yang masih pending dan belum selesai
                        $query = "SELECT 
                                    c.id,
                                    c.no_car,
                                    c.masalah,
                                    c.tgl_diajukan,
                                    c.status,
                                    d.nama_dept,
                                    u.username as pengaju,
                                    t.username as auditee
                                FROM tbdatacar c 
                                LEFT JOIN tbdepartment d ON c.department_id = d.id 
                                LEFT JOIN tbuser u ON c.user_id = u.id 
                                LEFT JOIN tbuser t ON c.ditugaskan_id = t.id 
                                WHERE c.status IN ('Open', 'In Progress', 'Closed', 'Rejected')
                                ORDER BY c.tgl_diajukan DESC";
                        $result = $conn->query($query);
                        while ($row = $result->fetch_assoc()) {


                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['no_car']); ?></td>
                                <td><?php 
                                    if (!empty($row['tgl_diajukan'])) {
                                        echo date('d-m-Y H:i:s', strtotime($row['tgl_diajukan']));
                                    } else {
                                        echo '-';
                                    }
                                ?></td>
                                <td><?php echo htmlspecialchars($row['nama_dept']); ?></td>
                                <td><?php echo htmlspecialchars($row['pengaju']); ?></td>
                                <td><?php 
                                    $masalah = htmlspecialchars($row['masalah']);
                                    if (strlen($masalah) > 50) {
                                        echo '<span title="' . $masalah . '" data-bs-toggle="tooltip">' . 
                                             substr($masalah, 0, 47) . '...</span>';
                                    } else {
                                        echo $masalah;
                                    }
                                ?></td>
                                <td>
                                    <?php 
                                    $statusClass = match($row['status']) {
                                        'Open' => 'bg-primary',
                                        'In Progress' => 'bg-warning',
                                        'Closed' => 'bg-success',
                                        'Rejected' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>" 
                                          <?php if ($row['status'] === 'Rejected' && !empty($row['alasan_reject'])): ?>
                                          data-bs-toggle="tooltip" 
                                          title="Alasan: <?php echo htmlspecialchars($row['alasan_reject']); ?>"
                                          <?php endif; ?>>
                                        <?php echo ucfirst($row['status'] ?? 'Unknown'); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


</div>