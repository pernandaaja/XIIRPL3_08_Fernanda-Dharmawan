<?php
session_start();
require_once '../config/database.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_admin.php';

// Handle delete auditee
if (isset($_POST['delete_auditee'])) {
    $auditee_id = $_POST['auditee_id'];
    $stmt = $conn->prepare("DELETE FROM tbuser WHERE id = ? AND role = 'auditee'");
    $stmt->bind_param("i", $auditee_id);
    $stmt->execute();
}
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Data Auditee</h2>
                <a href="add_auditee.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Auditee
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped" id="auditeeTable">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Query to get auditee data and count active CARs (non-closed)
                        $query = "SELECT 
                            u.*, 
                            d.nama_dept,
                            (SELECT COUNT(*) 
                             FROM tbdatacar c 
                             WHERE c.ditugaskan_id = u.id 
                             AND c.status IN ('Open', 'In Progress')
                            ) as active_cars
                        FROM tbuser u 
                        LEFT JOIN tbdepartment d ON u.department_id = d.id 
                        WHERE u.role = 'auditee'
                        ORDER BY u.username";
                        $result = $conn->query($query);
                        while ($row = $result->fetch_assoc()) {
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_dept'] ?? '-'); ?></td>
                                <td>
                                    <?php
                                    $active_cars = (int)$row['active_cars'];
                                    $status = $active_cars >= 2 ? 'sibuk' : 'tersedia';
                                    
                                    // Update auditee status in database if different
                                    if ($status !== $row['status_auditee']) {
                                        $update_status = $conn->prepare("UPDATE tbuser SET status_auditee = ? WHERE id = ?");
                                        $update_status->bind_param("si", $status, $row['id']);
                                        $update_status->execute();
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $status == 'tersedia' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($status); ?>
                                        <?php if ($active_cars > 0): ?>
                                            <span class="badge bg-light text-dark ms-1"><?php echo $active_cars; ?> CAR</span>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="edit_auditee.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirm('Yakin ingin menghapus Auditee ini?');">
                                            <input type="hidden" name="auditee_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="delete_auditee" 
                                                    class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    $('#auditeeTable').DataTable({
        "pageLength": 10,
        "language": {
            "lengthMenu": "Tampilkan _MENU_ data per halaman",
            "zeroRecords": "Tidak ada data yang ditemukan",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            "infoEmpty": "Tidak ada data yang tersedia",
            "infoFiltered": "(difilter dari _MAX_ total data)",
            "search": "Cari:",
            "paginate": {
                "first": "Pertama",
                "last": "Terakhir",
                "next": ">",
                "previous": "<"
            }
        }
    });
});
</script>
