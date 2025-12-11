<?php
session_start();
require_once '../config/database.php';

// Cek user login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

include '../includes/header_user.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>User Dashboard</h2>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs text-uppercase mb-1">Open</div>
                            <div class="h3 mb-0 font-weight-bold">
                                <?php
                                $pending = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'Open' AND user_id = " . $_SESSION['user_id'])->fetch_assoc();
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
                                $inprocess = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'In Progress' AND user_id = " . $_SESSION['user_id'])->fetch_assoc();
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
                                $done = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'Closed' AND user_id = " . $_SESSION['user_id'])->fetch_assoc();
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
                                $reject = $conn->query("SELECT COUNT(*) as total FROM tbdatacar WHERE status = 'Rejected' AND user_id = " . $_SESSION['user_id'])->fetch_assoc();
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

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <!-- List CARs created by user -->
 <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list me-2"></i>Daftar CAR (Corrective Action Request)
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="carTable">
                    <thead>
                        <tr>
                            <th style="width: 30%">No CAR (Corrective Action Request)</th>
                            <th style="width: 12%">Tanggal Diajukan</th>
                            <th style="width: 12%">Status</th>
                            <th style="width: 12%">Tanggal Selesai</th>
                            <th style="width: 8%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->query("SELECT * FROM tbdatacar WHERE user_id = " . $_SESSION['user_id'] . " ORDER BY tgl_diajukan DESC");
                        while ($row = $stmt->fetch_assoc()) {
                        ?>
                          <tr>
                                <td><?php echo htmlspecialchars($row['no_car']); ?></td>
                                <td><?php echo !empty($row['tgl_diajukan']) ? date('d-m-Y H:i:s', strtotime($row['tgl_diajukan'])) : '-'; ?></td>
                                <td>
                                    <?php 
                                    $status = $row['status'] ?? "-";  
                                    $statusClass = '';
                                    
                                    switch($status) {
                                        case 'Open':
                                            $statusClass = 'bg-primary';
                                            break;
                                        case 'In Progress':
                                            $statusClass = 'bg-warning';
                                            break;
                                        case 'Closed':
                                            $statusClass = 'bg-success';
                                            break;
                                        case 'Rejected':
                                            $statusClass = 'bg-danger';
                                            break;
                                        default:
                                            $statusClass = 'bg-secondary';
                                    }
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                </td>
                                <td><?php echo !empty($row['tgl_selesai']) ? date('d-m-Y H:i:s', strtotime($row['tgl_selesai'])) : '-'; ?></td>
                                <td>
                                    <div class="btn-group" role="group" aria-label="Action buttons">
                                        <a href="../user/user_car_view.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-info" 
                                           data-bs-toggle="tooltip" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Filter buttons functionality
    const filterButtons = document.querySelectorAll('[data-status]');
    const table = document.getElementById('carTable');
    const rows = table.getElementsByTagName('tr');

    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const status = this.getAttribute('data-status');
            
            // Update active button
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Filter table rows
            for(let i = 1; i < rows.length; i++) { // Start from 1 to skip header
                const statusCell = rows[i].getElementsByTagName('td')[6]; // Status is in 7th column
                const statusText = statusCell.textContent.trim().toLowerCase();
                
                if(status === 'all' || statusText === status) {
                    rows[i].style.display = '';
                } else {
                    rows[i].style.display = 'none';
                }
            }
        });
    });

    // Make DataTable more mobile-friendly
    if($.fn.DataTable) {
        $('#carTable').DataTable({
            responsive: true,
            order: [[1, 'desc']], // Sort by Date Issued by default
            pageLength: 10,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data per halaman",
                zeroRecords: "Tidak ada data yang ditemukan",
                info: "Menampilkan halaman _PAGE_ dari _PAGES_",
                infoEmpty: "Tidak ada data yang tersedia",
                infoFiltered: "(difilter dari _MAX_ total data)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            }
        });
    }
});
</script>

