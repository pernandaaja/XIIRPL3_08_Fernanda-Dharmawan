<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../config/database.php';

// Check admin login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $car_id = $_POST['car_id'] ?? '';

    if (empty($car_id)) {
        echo json_encode(['success' => false, 'message' => 'CAR ID tidak valid']);
        exit();
    }

    if ($action === 'approve') {
        $auditee_id = $_POST['auditee_id'] ?? '';

        if (empty($auditee_id)) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
            exit();
        }

        try {
            // Start transaction
            $conn->begin_transaction();

            // Check if auditee is still available
            $check_auditee = $conn->prepare("SELECT status_auditee FROM tbuser WHERE id = ? AND role = 'auditee'");
            if (!$check_auditee) {
                throw new Exception("Error checking auditee: " . $conn->error);
            }
            $check_auditee->bind_param("i", $auditee_id);
            $check_auditee->execute();
            $auditee_status = $check_auditee->get_result()->fetch_assoc();

            if (!$auditee_status || $auditee_status['status_auditee'] !== 'tersedia') {
                throw new Exception("Auditee tidak tersedia. Silakan pilih auditee lain.");
            }

            // Check if CAR is still in Open status
            $check_car = $conn->prepare("SELECT status FROM tbdatacar WHERE id = ?");
            if (!$check_car) {
                throw new Exception("Error checking CAR: " . $conn->error);
            }
            $check_car->bind_param("i", $car_id);
            $check_car->execute();
            $car_status = $check_car->get_result()->fetch_assoc();

            if (!$car_status || $car_status['status'] !== 'Open') {
                throw new Exception("CAR sudah tidak dalam status Open.");
            }

            // Check number of active CARs assigned to auditee
            $check_car_count = $conn->prepare("SELECT COUNT(*) as car_count 
                                             FROM tbdatacar 
                                             WHERE ditugaskan_id = ? 
                                             AND status IN ('In Progress')");
            if (!$check_car_count) {
                throw new Exception("Error checking CAR count: " . $conn->error);
            }
            $check_car_count->bind_param("i", $auditee_id);
            $check_car_count->execute();
            $car_count = $check_car_count->get_result()->fetch_assoc()['car_count'];

            // Check if auditee would exceed maximum CAR limit
            if ($car_count >= 2) {
                throw new Exception("Auditee sudah memiliki maksimum jumlah CAR yang dapat ditangani.");
            }

            // Update CAR status, assign auditee, and set assignment date
            $update_car = $conn->prepare("UPDATE tbdatacar 
                                        SET status = 'In Progress', 
                                            ditugaskan_id = ?, 
                                            tgl_ditugaskan = CURRENT_TIMESTAMP
                                        WHERE id = ? AND status = 'Open'");
            if (!$update_car) {
                throw new Exception("Error preparing CAR update: " . $conn->error);
            }
            $update_car->bind_param("ii", $auditee_id, $car_id);
            if (!$update_car->execute()) {
                throw new Exception("Error updating CAR: " . $update_car->error);
            }
            
            if ($update_car->affected_rows === 0) {
                throw new Exception("CAR tidak dapat diupdate. Mungkin sudah diproses oleh auditee lain.");
            }

            // Update status auditee berdasarkan jumlah CAR setelah assignment
            $new_car_count = $car_count + 1; // Menambah CAR yang baru diassign
            if ($new_car_count >= 2) {
                $update_auditee = $conn->prepare("UPDATE tbuser 
                                                SET status_auditee = 'sibuk' 
                                                WHERE id = ?");
                if (!$update_auditee) {
                    throw new Exception("Error updating auditee status: " . $conn->error);
                }
                $update_auditee->bind_param("i", $auditee_id);
                if (!$update_auditee->execute()) {
                    throw new Exception("Error mengubah status auditee: " . $update_auditee->error);
                }
            }

            // Get CAR and auditee details for notification
            $get_details = $conn->prepare("SELECT c.no_car, t.username as auditee_name
                                         FROM tbdatacar c 
                                         JOIN tbuser t ON t.id = ? 
                                         WHERE c.id = ?");
            $get_details->bind_param("ii", $auditee_id, $car_id);
            $get_details->execute();
            $details = $get_details->get_result()->fetch_assoc();

            $conn->commit();
            echo json_encode([
                'success' => true, 
                'message' => 'CAR berhasil disetujui dan ditugaskan ke ' . $details['auditee_name']
            ]);

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
    else if ($action === 'reject') {
        try {
            // Check if CAR is still in Open status
            $check_car = $conn->prepare("SELECT status FROM tbdatacar WHERE id = ?");
            if (!$check_car) {
                throw new Exception("Error checking CAR: " . $conn->error);
            }
            $check_car->bind_param("i", $car_id);
            $check_car->execute();
            $car_status = $check_car->get_result()->fetch_assoc();

            if (!$car_status || $car_status['status'] !== 'Open') {
                throw new Exception("CAR sudah tidak dalam status Open.");
            }

            $alasan_reject = $_POST['alasan_reject'] ?? '';
            
            $update = $conn->prepare("UPDATE tbdatacar 
                                    SET status = 'Rejected',
                                        alasan_reject = ?,
                                        tgl_selesai = CURRENT_TIMESTAMP
                                    WHERE id = ? AND status = 'Open'");
            if (!$update) {
                throw new Exception("Error preparing reject update: " . $conn->error);
            }
            
            $update->bind_param("si", $alasan_reject, $car_id);
            if (!$update->execute()) {
                throw new Exception("Error rejecting CAR: " . $update->error);
            }

            if ($update->affected_rows === 0) {
                throw new Exception("CAR tidak dapat ditolak. Mungkin sudah diproses oleh admin lain.");
            }

            echo json_encode(['success' => true, 'message' => 'CAR berhasil ditolak']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
