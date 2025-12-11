<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_admin.php';

// Base query - get CARs that have been edited by auditee 
// (have koreksi, penyebab, and tindakan_korektif filled) but haven't been reviewed (efektif is NULL)
$query = "SELECT c.*, d.nama_dept, u.username as pengaju, t.username as auditee_name
          FROM tbdatacar c 
          LEFT JOIN tbdepartment d ON c.department_id = d.id 
          LEFT JOIN tbuser u ON c.user_id = u.id
          LEFT JOIN tbuser t ON c.ditugaskan_id = t.id
          WHERE c.status = 'In Progress'
          AND c.koreksi IS NOT NULL 
          AND c.penyebab IS NOT NULL 
          AND c.tindakan_korektif IS NOT NULL
          AND c.efektif IS NULL
          ORDER BY c.tgl_diajukan ASC";

$result = $conn->query($query);
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>CAR (Corrective Action Request) Yang Perlu Review</h2>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped" id="reviewTable">
                    <thead>
                        <tr>
                            <th>No CAR (Corrective Action Request)</th>
                            <th>Tanggal Diajukan</th>
                            <th>Department</th>
                            <th>Pengaju</th>
                            <th>Auditee</th>
                            <th>Masalah</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['no_car']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['tgl_diajukan'])); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_dept']); ?></td>
                                <td><?php echo htmlspecialchars($row['pengaju']); ?></td>
                                <td><?php echo htmlspecialchars($row['auditee_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($row['masalah']); ?></td>
                                <td>
                                    <a href="review_car.php?id=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-warning" 
                                       data-bs-toggle="tooltip" 
                                       title="Review CAR">
                                        <i class="fas fa-check-double"></i> Review
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#reviewTable').DataTable({
        "pageLength": 10,
        "order": [[1, "desc"]],
        "language": {
            "lengthMenu": "Tampilkan _MENU_ data per halaman",
            "zeroRecords": "Tidak ada CAR yang perlu direview",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            "infoEmpty": "Tidak ada data yang tersedia",
            "search": "Cari:",
            "paginate": {
                "first": "Pertama",
                "last": "Terakhir",
                "next": ">",
                "previous": "<"
            }
        }
    });

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<style>
.card {
    margin-bottom: 2rem;
    box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
}

.btn-warning {
    color: #fff;
    background-color: #ffc107;
    border-color: #ffc107;
}

.btn-warning:hover {
    color: #fff;
    background-color: #e0a800;
    border-color: #d39e00;
}
</style>