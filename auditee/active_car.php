<?php
session_start();
require_once '../config/database.php';
include '../includes/header_auditee.php';

// Get auditee's details
$user_id = $_SESSION['user_id'];


// Get active CARs that haven't been edited yet (koreksi, penyebab, tindakan_korektif are NULL)
$stmt = $conn->prepare("SELECT c.*, d.nama_dept as dept_name, u.username as initiator 
                       FROM tbdatacar c 
                       JOIN tbdepartment d ON c.department_id = d.id 
                       JOIN tbuser u ON c.user_id = u.id 
                       WHERE c.ditugaskan_id = ? 
                       AND c.status IN ('Open', 'In Progress')
                       AND (c.koreksi IS NULL OR c.penyebab IS NULL OR c.tindakan_korektif IS NULL)
                       ORDER BY c.tgl_diajukan DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$active_cars = $stmt->get_result();
?>

<div class="container-fluid py-4">
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-clipboard-list me-2"></i>CAR (Corrective Action Request) Aktif
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="activeCarTable">
                    <thead class="table-light">
                        <tr>
                            <th>No. CAR (Corrective Action Request)</th>
                            <th>Department</th>
                            <th>Initiator</th>
                            <th>Masalah</th>
                            <th>Tanggal Diajukan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($car = $active_cars->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($car['no_car']); ?></td>
                            <td><?php echo htmlspecialchars($car['dept_name']); ?></td>
                            <td><?php echo htmlspecialchars($car['initiator']); ?></td>
                            <td><?php 
                                $masalah = htmlspecialchars($car['masalah']);
                                if (strlen($masalah) > 50) {
                                    echo '<span title="' . $masalah . '" data-bs-toggle="tooltip">' . 
                                         substr($masalah, 0, 47) . '...</span>';
                                } else {
                                    echo $masalah;
                                }
                            ?></td>
                            <td><?php echo date('d-m-Y', strtotime($car['tgl_diajukan'])); ?></td>
                            <td>
                                <?php 
                                $statusClass = match($car['status']) {
                                    'Open' => 'bg-primary',
                                    'In Progress' => 'bg-warning text-dark',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $car['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="auditee_car_view.php?id=<?php echo $car['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="update_car.php?id=<?php echo $car['id']; ?>" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
