<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $department_id = $data['department_id'] ?? 0;
    $year = $data['year'] ?? date('y');

    // Get the last number for this department and year
    $pattern = $year . "/%";
    $query = "SELECT no_car FROM tbdatacar WHERE department_id = ? AND no_car LIKE ? ORDER BY no_car DESC LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('is', $department_id, $pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $last_number = 0;
    if ($row && $row['no_car']) {
        // Extract the number from the last CAR number
        $parts = explode('/', $row['no_car']);
        if (isset($parts[2])) {
            $last_number = intval($parts[2]);
        }
    }

    echo json_encode(['success' => true, 'last_number' => $last_number]);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}