<?php
session_start();
require_once '../config/database.php';
include '../includes/header_admin.php';

// Cek admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Query untuk menampilkan CAR dengan status open
$query = "SELECT 
            c.*,
            d.nama_dept,
            u.username as pengaju
        FROM tbdatacar c 
        LEFT JOIN tbdepartment d ON c.department_id = d.id 
        LEFT JOIN tbuser u ON c.user_id = u.id 
        WHERE c.status = 'Open'
        ORDER BY c.tgl_diajukan DESC";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $cars = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Approve CAR (Corrective Action Request)</h2>
            </div>
        </div>
    </div>

    <div class="card">
       <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-clipboard-list me-2"></i>CAR (Corrective Action Request) Open
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="carTable">
                    <thead>
                        <tr>
                            <th>No CAR (Corrective Action Request)</th>
                            <th>Tanggal Diajukan</th>
                            <th>Department</th>
                            <th>Pengaju</th>
                            <th>Masalah</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cars as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['no_car']); ?></td>
                                <td><?php echo !empty($row['tgl_diajukan']) ? date('d-m-Y H:i:s', strtotime($row['tgl_diajukan'])) : '-'; ?></td>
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
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-success btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#assignTechnician<?php echo $row['id']; ?>" 
                                                title="Terima CAR">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" 
                                                data-bs-toggle="modal"
                                                data-bs-target="#rejectModal<?php echo $row['id']; ?>"
                                                title="Tolak CAR">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Modal Reject CAR -->
                                    <div class="modal fade" id="rejectModal<?php echo $row['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Tolak CAR</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label">Alasan Penolakan</label>
                                                        <textarea class="form-control" id="rejectReason<?php echo $row['id']; ?>" 
                                                                  rows="3" placeholder="Masukkan alasan penolakan"></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-primary reject-btn" 
                                                            data-car-id="<?php echo $row['id']; ?>">
                                                        Tolak CAR
                                                    </button>
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        Batal
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal Assign Technician -->
                                    <div class="modal fade" id="assignTechnician<?php echo $row['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Pilih Auditee</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form id="assignForm<?php echo $row['id']; ?>">
                                                        <input type="hidden" name="car_id" value="<?php echo $row['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Auditee</label>
                                                            <select name="auditee_id" class="form-select" required>
                                                                <option value="">Pilih Auditee</option>
                                                                <?php
                                                                $auditee_query = "SELECT id, username FROM tbuser 
                                                                                 WHERE role = 'auditee' 
                                                                                 AND status_auditee = 'tersedia'
                                                                                 AND department_id = ?";
                                                                $stmt = $conn->prepare($auditee_query);
                                                                $stmt->bind_param("i", $row['department_id']);
                                                                $stmt->execute();
                                                                $auditee_result = $stmt->get_result();
                                                                while ($auditee = $auditee_result->fetch_assoc()) {
                                                                    echo "<option value='" . $auditee['id'] . "'>" . 
                                                                         htmlspecialchars($auditee['username']) . "</option>";
                                                                }
                                                                ?>
                                                            </select>
                                                        </div>

                                                    </form>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-primary confirm-assign" 
                                                            data-car-id="<?php echo $row['id']; ?>">
                                                        Simpan
                                                    </button>
                                                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        Batal
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add jQuery and Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#carTable').DataTable({
        "pageLength": 10,
        "order": [[1, "desc"]],
        "language": {
            "lengthMenu": "Tampilkan _MENU_ data per halaman",
            "zeroRecords": "Tidak ada CAR (Corrective Action Request) Open",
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

    // Handle confirm assign button
    $(document).on('click', '.confirm-assign', function(e) {
        e.preventDefault();
        const carId = $(this).data('car-id');
        const form = $(`#assignForm${carId}`);
        const auditeeID = form.find('select[name="auditee_id"]').val();
        
        console.log('Button clicked');
        console.log('CarID:', carId);
        console.log('auditeeID:', auditeeID);
        
        if (!auditeeID) {
            alert('Silakan pilih auditee terlebih dahulu!');
            return;
        }

        const modal = bootstrap.Modal.getInstance(document.getElementById(`assignTechnician${carId}`));
        
        $.ajax({
            url: 'process_car.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'approve',
                car_id: carId,
                auditee_id: auditeeID
            },
            success: function(response) {
                console.log('Raw response:', response);
                try {
                    if (typeof response === 'string') {
                        response = JSON.parse(response);
                    }
                    console.log('Parsed Response:', response);
                    if (response.success) {
                        if (modal) {
                            modal.hide();
                        }
                        alert('CAR berhasil disetujui dan auditee telah ditugaskan');
                        window.location.reload();
                    } else {
                        alert('Terjadi kesalahan: ' + (response.message || 'Unknown error'));
                    }
                } catch (e) {
                    console.error('Error parsing response:', e);
                    alert('Terjadi kesalahan sistem saat memproses response');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', xhr.responseText);
                alert('Terjadi kesalahan sistem');
            }
        });
    });

    // Handle reject button
    $(document).on('click', '.reject-btn', function(e) {
        e.preventDefault();
        const carId = $(this).data('car-id');
        const rejectReason = $(`#rejectReason${carId}`).val();
        
        if (!rejectReason) {
            alert('Silakan masukkan alasan penolakan');
            return;
        }
        
        const modal = bootstrap.Modal.getInstance(document.getElementById(`rejectModal${carId}`));
        
        $.ajax({
            url: 'process_car.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'reject',
                car_id: carId,
                alasan_reject: rejectReason,
                tgl_selesai: new Date().toISOString().slice(0, 19).replace('T', ' ')
            },
            success: function(response) {
                console.log('Raw Reject Response:', response);
                try {
                    if (typeof response === 'string') {
                        response = JSON.parse(response);
                    }
                    console.log('Parsed Reject Response:', response);
                    if (response.success) {
                        if (modal) {
                            modal.hide();
                        }
                        alert('CAR telah ditolak');
                        window.location.reload();
                    } else {
                        alert('Terjadi kesalahan: ' + (response.message || 'Unknown error'));
                    }
                } catch (e) {
                    console.error('Error parsing reject response:', e);
                    alert('Terjadi kesalahan sistem saat memproses response');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', xhr.responseText);
                console.error('Status:', status);
                console.error('Error:', error);
                alert('Terjadi kesalahan sistem');
            }
        });
    });
});
</script>

<style>
.btn-group .btn {
    padding: .25rem .5rem;
    font-size: .875rem;
}

.card {
    margin-bottom: 1.5rem;
    box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
}

.table th {
    background-color: #f8f9fa;
}

.modal-header {
    background-color: #f8f9fa;
}

.btn-group .btn {
    margin: 0 1px;
}

.btn-group .btn i {
    margin: 0;
}
</style>
