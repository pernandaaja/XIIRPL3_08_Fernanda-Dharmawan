<?php
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use Mpdf\Mpdf;

// =============================
//  Function Ambil Data CAR
// =============================
function getAllCARData($filters = [])
{
    global $conn;

    $where = [];
    $params = [];
    $types = '';

    if (!empty($filters['status'])) {
        $where[] = "c.status = ?";
        $params[] = $filters['status'];
        $types .= 's';
    }

    if (isset($filters['department_id']) && $filters['department_id'] !== null && $filters['department_id'] !== '') {
        $where[] = "c.department_id = ?";
        $params[] = (int)$filters['department_id'];
        $types .= 'i';
    }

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

    if (!empty($params)) {
        // bind_param requires parameters passed by reference
        $bind_names = [];
        $bind_names[] = $types;
        foreach ($params as $k => $v) {
            $bind_names[] = & $params[$k];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
    }

    // Debug: write SQL, types, params
    file_put_contents(__DIR__ . '/debug_export.txt',
        date('c') . " PDF\nSQL: " . $sql . "\nTYPES: " . $types . "\nPARAMS: " . print_r($params, true) . "\n\n",
        FILE_APPEND
    );

    $execOk = $stmt->execute();
    if ($execOk === false) {
        file_put_contents(__DIR__ . '/debug_export.txt', "EXECUTE ERROR: " . $stmt->error . "\n\n", FILE_APPEND);
    }
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// =============================
//  FUNCTION EXPORT PDF
// =============================
function exportAllCARToPDF($filters = [])
{
    $data = getAllCARData($filters);

    // If no data found, show message and exit
    if (empty($data)) {
        die('Tidak ada data CAR yang sesuai dengan filter yang dipilih');
    }

    $mpdf = new Mpdf([
        'orientation' => 'L',
        'format' => 'A4'
    ]);

    // HTML Content
    $html = '
    <style>
        body {
            font-family: Times New Roman;
            margin: 10px;
        }
        .header {
            display: flex;
            align-items: flex-start;
            justify-content: flex-start;
            margin-bottom: 15px;
            gap: 15px;
        }
        .header-left {
            flex: 0 0 auto;
        }
        .logo {
            width: 40mm;
            height: auto;
            display: block;
        }
        .header-center {
            flex: 0 0 auto;
            text-align: center;
        }
        .company-name {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
            padding: 0;
            line-height: 1.1;
        }
        .document-title {
            font-size: 12px;
            font-weight: bold;
            margin: 0;
            padding: 0;
            line-height: 1.1;
        }
        .header-right {
            flex: 0 0 auto;
            text-align: right;
        }
        .company-address {
            font-size: 9px;
            line-height: 1.2;
            margin: 5px 0 0 0;
            padding: 0;
            text-align: center;
        }
        .divider {
            border-top: 2px solid #000;
            margin-bottom: 10px;
            clear: both;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        th {
            background-color: #8DB4E2;
            padding: 5px;
            text-align: center;
            border: 1px solid #000;
            font-weight: bold;
        }
        td {
            padding: 5px;
            border: 1px solid #000;
            vertical-align: top;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .signature-section {
            margin-top: 30px;
            display: flex;
            align-items: flex-start;
            font-size: 10px;
            padding-right: 10px;
        }
        .signature-item {
            text-align: center;
            width: 30%;
            margin-left: auto; /* push block to the right */
        }
        .signature-date {
            margin-bottom: 20px;
            font-size: 10px;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin: 40px 0 5px 0;
            width: 100%;
        }
        .signature-name {
            font-weight: bold;
            margin-top: 5px;
        }
        .signature-title {
            font-size: 9px;
            margin-top: 2px;
        }
    </style>

    <div class="header">
        <div class="header-left">
            <img src="../img/image.png" class="logo" />
        </div>
        <div class="header-center">
            <div class="company-name">PT. REVOLUTEK DANANJAYA MANDIRI</div>
            <div class="document-title">CORRECTIVE ACTION REQUEST (CAR) LOG</div>
            <div class="company-address">
                Jl. Raya Serang Cibarusah No.18<br/>
                Sindangmulya, Kec. Cibarusah,<br/>
                Kab. Bekasi, Jawa Barat 17340
            </div>
        </div>
    </div>

    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="10%">No CAR</th>
                <th width="10%">Tanggal Diajukan</th>
                <th width="8%">Pengaju</th>
                <th width="8%">Departement</th>
                <th width="15%">Masalah</th>
                <th width="15%">Deskripsi</th>
                <th width="6%">Status</th>
                <th width="10%">Tanggal Selesai</th>
                <th width="14%">Bukti Efektifitas</th>
            </tr>
        </thead>
        <tbody>';

    $no = 1;
    foreach ($data as $row) {
        $html .= '<tr>';
        $html .= '<td>' . $no . '</td>';
        $html .= '<td>' . htmlspecialchars($row['no_car'] ?? '') . '</td>';
        $html .= '<td>' . (!empty($row['tgl_diajukan']) ? date('d/m/Y', strtotime($row['tgl_diajukan'])) : '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['pengaju'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['department_name'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['masalah'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['deskripsi'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['status'] ?? '') . '</td>';
        $html .= '<td>' . (!empty($row['tgl_selesai']) ? date('d/m/Y', strtotime($row['tgl_selesai'])) : '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['bukti_efektifitas'] ?? '') . '</td>';
        $html .= '</tr>';
        $no++;
    }

    $html .= '
        </tbody>
    </table>

    <div class="signature-section">     
        <div class="signature-item">
            <div class="signature-date">Bekasi, ' . date('d F Y') . '</div>
            <div class="signature-title">Plant Manager</div>
            <div class="signature-line"></div>
            <div class="signature-name">Cecep Muntako</div>
        </div>
    </div>';

    $mpdf->WriteHTML($html);

    $date = date('Y-m-d');
    ob_clean();
    $mpdf->Output("CAR_LOG_{$date}.pdf", 'D');
    exit;
}

// =============================
//  RUN EXPORT
// =============================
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

exportAllCARToPDF($filters);

?>
