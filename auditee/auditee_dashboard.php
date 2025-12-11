<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a auditee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'auditee') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_auditee.php';

// Get auditee's details
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT t.*, d.nama_dept FROM tbuser t JOIN tbdepartment d ON t.department_id = d.id WHERE t.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$auditee = $stmt->get_result()->fetch_assoc();

// Get statistics
$stats = [
    'total' => 0,
    'open' => 0,
    'in_progress' => 0,
    'closed' => 0,
];

// Total assigned
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM tbdatacar WHERE ditugaskan_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats['total'] = $stmt->get_result()->fetch_assoc()['count'];

// Open
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM tbdatacar WHERE ditugaskan_id = ? AND status = 'Open'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats['open'] = $stmt->get_result()->fetch_assoc()['count'];

// In Progress
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM tbdatacar WHERE ditugaskan_id = ? AND status = 'In Progress'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats['in_progress'] = $stmt->get_result()->fetch_assoc()['count'];

// Closed
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM tbdatacar WHERE ditugaskan_id = ? AND status = 'Closed'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats['closed'] = $stmt->get_result()->fetch_assoc()['count'];


// Get recent CARs
$stmt = $conn->prepare("SELECT c.*, d.nama_dept as dept_name, u.username as initiator 
                       FROM tbdatacar c 
                       JOIN tbdepartment d ON c.department_id = d.id 
                       JOIN tbuser u ON c.user_id = u.id 
                       WHERE c.ditugaskan_id = ? 
                       ORDER BY c.tgl_diajukan DESC 
                       LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_cars = $stmt->get_result();
?>

<div class="container-fluid py-4">
        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-0">Open</h6>
                                <h2 class="mb-0"><?php echo $stats['open']; ?></h2>
                            </div>
                            <div>
                                <i class="fas fa-clock fa-2x "></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card bg-warning text-dark h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-0">In Progress</h6>
                                <h2 class="mb-0"><?php echo $stats['in_progress']; ?></h2>
                            </div>
                            <div>
                                <i class="fas fa-spinner fa-2x "></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card bg-success text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-0">Closed</h6>
                                <h2 class="mb-0"><?php echo $stats['closed']; ?></h2>
                            </div>
                            <div>
                                <i class="fas fa-check-circle fa-2x "></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent CAR Table -->
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0 font-weight-bold text-primary">
                    <i class="fas fa-list me-2"></i>CAR (Corrective Action Request) Terbaru
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="recentCarTable">
                        <thead>
                            <tr>
                                <th class="text-center">No. CAR</th>
                                <th>Department</th>
                                <th>Initiator</th>
                                <th>Masalah</th>
                                <th class="text-center">Tanggal Diajukan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($car = $recent_cars->fetch_assoc()): ?>
                            <tr>
                                <td class="text-center"><?php echo htmlspecialchars($car['no_car']); ?></td>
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
                                <td class="text-center"><?php echo date('d-m-Y H:i:s', strtotime($car['tgl_diajukan'])); ?></td>
                                <td class="text-center">
                                    <?php 
                                    $statusClass = match($car['status']) {
                                        'Open' => 'bg-primary',
                                        'In Progress' => 'bg-warning text-dark',
                                        'Closed' => 'bg-success',
                                        'Rejected' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo $car['status']; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="auditee_car_view.php?id=<?php echo $car['id']; ?>" 
                                           class="btn btn-sm btn-info" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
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

</body>
</html>
