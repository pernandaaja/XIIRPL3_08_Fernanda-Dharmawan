<?php
function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function format_date($date) {
    return date('Y-m-d', strtotime($date));
}

function get_car_by_id($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM tbdatacar WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function export_to_excel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="car_data.xls"');
    header('Cache-Control: max-age=0');
    
    $excel = "No CAR\tAudit\tSource\tReference\tComments\tDescription\tInitiator\tDate\n";
    
    foreach($data as $row) {
        $excel .= "{$row['no_car']}\t{$row['audit']}\t{$row['source']}\t{$row['reference']}\t{$row['comments']}\t{$row['description']}\t{$row['initiator']}\t{$row['date_initiator']}\n";
    }
    
    echo $excel;
    exit;
}