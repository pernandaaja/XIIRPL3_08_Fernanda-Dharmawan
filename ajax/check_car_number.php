<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$no_car = $_POST['no_car'] ?? '';
$current_id = $_POST['current_id'] ?? null;

try {
    $query = "SELECT COUNT(*) FROM tbdatacar WHERE no_car = :no_car";
    if ($current_id) {
        $query .= " AND id != :id";
    }
    
    $stmt = $pdo->prepare($query);
    
    $params = ['no_car' => $no_car];
    if ($current_id) {
        $params['id'] = $current_id;
    }
    
    $stmt->execute($params);
    $count = $stmt->fetchColumn();
    
    echo json_encode([
        'exists' => $count > 0
    ]);
} catch(PDOException $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}