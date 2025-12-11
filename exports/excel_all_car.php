<?php
require_once '../vendor/autoload.php';
require_once '../config/database.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

// Function ambil data dengan filter
function getAllCARData($filters = [])
{
    global $conn;

    $where = [];
    $params = [];
    $types = '';

    // Filter berdasarkan status
    if (!empty($filters['status'])) {
        $where[] = "c.status = ?";
        $params[] = $filters['status'];
        $types .= 's';
    }

    // Filter berdasarkan departemen
    if (!empty($filters['department_id']) && $filters['department_id'] != '0') {
        $where[] = "c.department_id = ?";
        $params[] = (int)$filters['department_id'];
        $types .= 'i';
    }


    // Filter berdasarkan tanggal mulai dan akhir
    if (!empty($filters['tgl_mulai']) && !empty($filters['tgl_akhir'])) {
        $where[] = "DATE(c.tgl_diajukan) BETWEEN ? AND ?";
        $params[] = $filters['tgl_mulai'];
        $params[] = $filters['tgl_akhir'];
        $types .= 'ss';
    }

    $sql = "SELECT c.*, d.nama_dept as department_name, u.username as pengaju
            FROM tbdatacar c
            LEFT JOIN tbdepartment d ON c.department_id = d.id
            LEFT JOIN tbuser u ON c.user_id = u.id";

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY c.id DESC";

    $stmt = $conn->prepare($sql);

    // Bind parameters if they exist (bind_param requires references)
    if (!empty($params)) {
        $bind_names = [];
        $bind_names[] = $types;
        foreach ($params as $k => $v) {
            $bind_names[] = & $params[$k];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
    }

    // Debug: write SQL, types, params
    file_put_contents(__DIR__ . '/debug_export.txt',
        date('c') . " EXCEL\nSQL: " . $sql . "\nTYPES: " . $types . "\nPARAMS: " . print_r($params, true) . "\n\n",
        FILE_APPEND
    );

    $execOk = $stmt->execute();
    if ($execOk === false) {
        file_put_contents(__DIR__ . '/debug_export.txt', "EXECUTE ERROR: " . $stmt->error . "\n\n", FILE_APPEND);
    }
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function exportAllCARToExcel($filters = [])
{
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Set default font
    $spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(12);
    $spreadsheet->getActiveSheet()->setShowGridlines(false);

    // Set column widths
    $sheet->getColumnDimension('A')->setWidth(6);
    $sheet->getColumnDimension('B')->setWidth(14);
    $sheet->getColumnDimension('C')->setWidth(13);
    $sheet->getColumnDimension('D')->setWidth(12);
    $sheet->getColumnDimension('E')->setWidth(13);
    $sheet->getColumnDimension('F')->setWidth(50);
    $sheet->getColumnDimension('G')->setWidth(50);
    $sheet->getColumnDimension('H')->setWidth(10);
    $sheet->getColumnDimension('I')->setWidth(13);
    $sheet->getColumnDimension('J')->setWidth(30);

    // Set row height for header
    $sheet->getRowDimension(1)->setRowHeight(25);
    $sheet->getRowDimension(2)->setRowHeight(20);
    $sheet->getRowDimension(3)->setRowHeight(20);

    // Add Kop Surat (Company Header)
    $sheet->setCellValue('D1', 'PT. REVOLUTEK DANANJAYA MANDIRI');
    $sheet->mergeCells('D1:G1');
    $sheet->getStyle('D1')->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('D1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

    $sheet->setCellValue('D2', 'CORRECTIVE ACTION REQUEST (CAR) LOG');
    $sheet->mergeCells('D2:G2');
    $sheet->getStyle('D2')->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('D2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

    $sheet->setCellValue('H1', 'Jl. Raya Serang Cibarusah No.18');
    $sheet->mergeCells('H1:J1');
    $sheet->getStyle('H1')->getFont()->setName('Times New Roman')->setBold(true)->setSize(12);
    $sheet->getStyle('H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);

    $sheet->setCellValue('H2', 'Sindangmulya, Kec. Cibarusah, Kab. Bekasi, Jawa Barat 17340');
    $sheet->mergeCells('H2:J2');
    $sheet->getStyle('H2')->getFont()->setName('Times New Roman')->setBold(true)->setSize(12);
    $sheet->getStyle('H2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);

    // Add divider line
    $sheet->setCellValue('A3', '');
    $sheet->mergeCells('A3:J3');
    $sheet->getStyle('A3:J3')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);

    $imagePath = __DIR__ . "/../img/image.png";
    if (file_exists($imagePath)) {
        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setPath($imagePath);
        $drawing->setWidth(80);
        $drawing->setHeight(50);
        $drawing->setOffsetX(10);
        $drawing->setOffsetY(15);
        $drawing->setCoordinates('A1');
        $drawing->setWorksheet($sheet);
    }

    // Header style for data table
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => '000000']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8DB4E2']],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
    ];

    // Set headers starting from row 4
    $headers = [
        'A' => 'No.',
        'B' => 'No CAR',
        'C' => 'Tanggal Diajukan',
        'D' => 'Pengaju',
        'E' => 'Departement',
        'F' => 'Masalah',
        'G' => 'Deskripsi',
        'H' => 'Status',
        'I' => 'Tanggal Selesai',
        'J' => 'Bukti Efektifitas',
    ];

    foreach ($headers as $col => $header) {
        $sheet->setCellValue($col . '4', $header);
    }
    $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);

    // Data style
    $dataStyle = [
        'alignment' => ['wrapText' => true],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
    ];


    // Get data with filters
    $data = getAllCARData($filters);

    // If no data found, show message and exit
    if (empty($data)) {
        die('Tidak ada data CAR yang sesuai dengan filter yang dipilih');
    }

    $row = 5;
    $no  = 1;

    foreach ($data as $carData) {
        $sheet->setCellValue('A' . $row, $no);
        $sheet->setCellValue('B' . $row, $carData['no_car']);
        $sheet->setCellValue('C' . $row, !empty($carData['tgl_diajukan']) ? date('d/m/Y', strtotime($carData['tgl_diajukan'])) : '');
        $sheet->setCellValue('D' . $row, $carData['pengaju']); // Using the joined username field
        $sheet->setCellValue('E' . $row, $carData['department_name']);
        $sheet->setCellValue('F' . $row, $carData['masalah']);
        $sheet->setCellValue('G' . $row, $carData['deskripsi']);
        $sheet->setCellValue('H' . $row, $carData['status']);
        $sheet->setCellValue('I' . $row, !empty($carData['tgl_selesai']) ? date('d/m/Y', strtotime($carData['tgl_selesai'])) : '');
        $sheet->setCellValue('J' . $row, $carData['bukti_efektifitas']);

        $row++;
        $no++;
    }

    $lastRow = $row - 1;

    $sheet->getStyle("A5:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("B5:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("C5:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("E5:E{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("H5:H{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("I5:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);

    $sheet->getStyle("D5:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("F5:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("G5:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle("J5:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);

    $sheet->getStyle("A4:J{$lastRow}")->applyFromArray($dataStyle);

    // Add Plant Manager signature area (left side) with current date and title
    $signRow = $lastRow + 3;
    $dateString = 'Bekasi, ' . date('d F Y');
    // Date (left side)
    $sheet->setCellValue("H{$signRow}", $dateString);
    $sheet->mergeCells("H{$signRow}:J{$signRow}");
    $sheet->getStyle("H{$signRow}:J{$signRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Title under the date
    $titleRow = $signRow + 1;
    $sheet->setCellValue("H{$titleRow}", 'Plant Manager');
    $sheet->mergeCells("H{$titleRow}:J{$titleRow}");
    $sheet->getStyle("H{$titleRow}:J{$titleRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Signature line (a top border on an empty merged cell) on the left
    $lineRow = $titleRow + 3;
    $sheet->mergeCells("H{$lineRow}:J{$lineRow}");
    $sheet->getStyle("H{$lineRow}:J{$lineRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);

    // Name under the signature line (left)
    $nameRow = $lineRow + 0;
    $sheet->setCellValue("H{$nameRow}", 'Cecep Muntako');
    $sheet->mergeCells("H{$nameRow}:J{$nameRow}");
    $sheet->getStyle("H{$nameRow}:J{$nameRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("H{$nameRow}:J{$nameRow}")->getFont()->setBold(true);

    // Buat writer
    $writer = new Xlsx($spreadsheet);
    $date = date('Y-m-d');
    $filename = "CAR_LOG_{$date}.xlsx";

    // Bersihkan output buffer dulu
    if (ob_get_length()) ob_end_clean();

    // Header untuk download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"{$filename}\"");
    header('Cache-Control: max-age=0');

    // Output file
    $writer->save('php://output');
    exit;
}

// Get filters from URL parameters
$filters = [
    'status' => $_GET['status'] ?? null,
    'department_id' => isset($_GET['department_id']) ? $_GET['department_id'] : null,
    'tgl_mulai' => $_GET['tgl_mulai'] ?? null,
    'tgl_akhir' => $_GET['tgl_akhir'] ?? null
];

// Clean up empty strings to null
foreach ($filters as $key => $value) {
    if ($value === '' || $value === '0') {
        $filters[$key] = null;
    }
}

exportAllCARToExcel($filters);

