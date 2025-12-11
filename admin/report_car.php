<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_admin.php';

// Filter parameters
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$status = $_GET['status'] ?? '';
$department = $_GET['department'] ?? '';

// Initialize params array
$params = [];

// Base query
$query = "SELECT c.*, d.nama_dept, u.username as pengaju, t.username as auditee
          FROM tbdatacar c 
          LEFT JOIN tbdepartment d ON c.department_id = d.id 
          LEFT JOIN tbuser u ON c.user_id = u.id
          LEFT JOIN tbuser t ON c.ditugaskan_id = t.id
          WHERE 1=1";

// Add filters
if ($start_date) {
    $query .= " AND c.tgl_diajukan >= ?";
    $params[] = $start_date;
}
if ($end_date) {
    $query .= " AND c.tgl_diajukan <= ?";
    $params[] = $end_date;
}
if ($status) {
    $query .= " AND c.status = ?";
    $params[] = $status;
}
if ($department) {
    $query .= " AND c.department_id = ?";
    $params[] = $department;
}

$query .= " ORDER BY c.tgl_diajukan DESC";

// Prepare and execute the query with parameters
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Riwayat CAR (Corrective Action Request)</h2>
                <div>
                    <?php
                    // Build query string for export links and map 'department' => 'department_id' used by exports
                    $exportQuery = $_GET;
                    if (isset($exportQuery['department']) && !isset($exportQuery['department_id'])) {
                        $exportQuery['department_id'] = $exportQuery['department'];
                    }
                    $qs = http_build_query($exportQuery);
                    ?>
                    <a href="../exports/excel_all_car.php?<?php echo htmlspecialchars($qs); ?>" 
                       class="btn btn-success me-2">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    <a href="../exports/pdf_all_car.php?<?php echo htmlspecialchars($qs); ?>" 
                       class="btn btn-danger me-2">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="Open" <?php echo $status == 'Open' ? 'selected' : ''; ?>>Open</option>
                        <option value="In Progress" <?php echo $status == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Closed" <?php echo $status == 'Closed' ? 'selected' : ''; ?>>Closed</option>
                        <option value="Rejected" <?php echo $status == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select">
                        <option value="">Semua</option>
                        <?php
                        $dept_query = "SELECT * FROM tbdepartment ORDER BY nama_dept";
                        $dept_result = $conn->query($dept_query);
                        while ($dept = $dept_result->fetch_assoc()) {
                            $selected = $department == $dept['id'] ? 'selected' : '';
                            echo "<option value='{$dept['id']}' $selected>{$dept['nama_dept']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="report_car.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped" id="reportTable">
                    <thead>
                        <tr>
                            <th>No CAR (Corrective Action Request)</th>
                            <th>Tanggal Diajukan</th>
                            <th>Department</th>
                            <th>Pengaju</th>
                            <th>Masalah</th>
                            <th>Auditee</th>
                            <th>Status</th>
                            <th>Tanggal Selesai</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Using the result from the prepared statement above
                        while ($row = $result->fetch_assoc()) {
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['no_car']); ?></td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($row['tgl_diajukan'])); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_dept']); ?></td>
                                <td><?php echo htmlspecialchars($row['pengaju']); ?></td>
                                <td><?php echo htmlspecialchars($row['masalah']); ?></td>
                                <td><?php echo htmlspecialchars($row['auditee'] ?? '-'); ?></td>
                                <td>
                                    <?php 
                                    $statusClass = '';
                                    switch($row['status']) {
                                        case 'Open':
                                            $statusClass = 'bg-primary text-white';
                                            break;
                                        case 'In Progress':
                                            $statusClass = 'bg-warning text-dark';
                                            break;
                                        case 'Closed':
                                            $statusClass = 'bg-success text-white';
                                            break;
                                        case 'Rejected':
                                            $statusClass = 'bg-danger text-white';
                                            break;
                                        default:
                                            $statusClass = 'bg-secondary text-white';
                                    }
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['tgl_selesai'] ? date('d/m/Y H:i:s', strtotime($row['tgl_selesai'])) : '-'; ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="car_view.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-info" 
                                           data-bs-toggle="tooltip" 
                                           title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($row['status'] === 'Closed'): ?>
                                        <a href="car_edit.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-warning" 
                                           data-bs-toggle="tooltip" 
                                           title="Edit CAR">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="car_delete.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Anda yakin ingin menghapus CAR ini?')"
                                           data-bs-toggle="tooltip"
                                           title="Hapus CAR">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
/* Style untuk button actions */
.btn-group {
    display: flex;
    gap: 0.25rem;
}

.btn-group .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    border-radius: 0.2rem;
    transition: all 0.2s;
}

.btn-group .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.btn-group .btn i {
    font-size: 0.875rem;
    margin: 0;
}

/* Warna dan hover states */
.btn-info {
    background-color: #17a2b8;
    border-color: #17a2b8;
}

.btn-info:hover {
    background-color: #138496;
    border-color: #117a8b;
}

.btn-danger {
    background-color: #dc3545;
    border-color: #dc3545;
}

.btn-danger:hover {
    background-color: #c82333;
    border-color: #bd2130;
}
</style>


