<?php
require_once '../vendor/autoload.php';
require_once '../config/database.php';

use Mpdf\Mpdf;

// Get CAR ID
$id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$id) {
    die('ID not provided');
}

// Fetch CAR data with department and user information
$stmt = $conn->prepare("
    SELECT c.*, 
           d.nama_dept,
           u1.username as pengaju_name,
           u2.username as ditugaskan_name
    FROM tbdatacar c
    LEFT JOIN tbdepartment d ON c.department_id = d.id
    LEFT JOIN tbuser u1 ON c.user_id = u1.id
    LEFT JOIN tbuser u2 ON c.ditugaskan_id = u2.id
    WHERE c.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$car = $result->fetch_assoc();

if (!$car) {
    die('CAR not found');
}

function exportCARToPDF($car)
{
    // Prepare data
    $imagePath = __DIR__ . "/../img/image.png";
    $logoHtml = file_exists($imagePath) ? '<img src="' . $imagePath . '" style="width: 30mm; height: auto;">' : '';

    $statusText = $car['status'] ?? '';
    if ($statusText === 'Rejected' && !empty($car['alasan_reject'])) {
        $statusText = 'Rejected by Admin';
    }

    $efektifText = $car['efektif'] ?? '';

    $html = '<!DOCTYPE html>
<html>
<head>
    <style>
        * {
            font-family: "Times New Roman", Times, serif;
        }
        body {
            margin: 10mm;
            font-size: 10pt;
        }
        .header {
            text-align: center;
            margin-bottom: 5mm;
            border: 1px solid #000;
            padding: 5mm;
            position: relative;
        }
        .logo {
            position: absolute;
            top: 5mm;
            right: 5mm;
            width: 30mm;
            height: auto;
        }
        .company-name {
            font-weight: bold;
            font-size: 12pt;
            margin-bottom: 2mm;
        }
        .document-title {
            font-weight: bold;
            font-size: 11pt;
            margin-bottom: 2mm;
        }
        .address {
            display: none;
        }
        .car-no {
            position: absolute;
            top: 10mm;
            right: 10mm;
            font-size: 9pt;
        }
        .car-no-label {
            font-weight: bold;
        }
        .car-no-value {
            color: blue;
            font-style: italic;
        }
        .divider {
            border-top: 2px solid #000;
            margin: 5mm 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5mm;
        }
        .section-title {
            font-weight: bold;
            font-size: 10pt;
            margin-top: 5mm;
            margin-bottom: 3mm;
            background-color: #f0f0f0;
            padding: 2mm;
            border: 1px solid #000;
        }
        td {
            border: 1px solid #000;
            padding: 2mm;
            vertical-align: top;
            font-size: 9pt;
        }
        .label {
            font-weight: bold;
            width: 25%;
            background-color: #f9f9f9;
        }
        .value {
            width: 75%;
            color: blue;
            font-style: italic;
        }
        .checkbox {
            display: inline-block;
            margin-right: 3mm;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">' . $logoHtml . '</div>
        <div class="company-name">PT. REVOLUTEK DANANJAYA MANDIRI</div>
        <div class="document-title">CORRECTIVE ACTION REQUEST (CAR) LOG</div>
        <div class="address">
            Jl. Raya Serang Cibarusah No.18<br>
            Sindangmulya, Kec. Cibarusah,<br>
            Kab. Bekasi, Jawa Barat 17340
        </div>
    </div>

    <div class="car-no">
        <span class="car-no-label">CAR No. :</span>
        <span class="car-no-value">' . htmlspecialchars($car['no_car'] ?? '') . '</span>
    </div>

    <div class="divider"></div>

    <div class="section-title">INFORMASI DASAR</div>
    <table>
        <tr>
            <td class="label">Pengaju:</td>
            <td class="value">' . htmlspecialchars($car['pengaju_name'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Departemen:</td>
            <td class="value">' . htmlspecialchars($car['nama_dept'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Tanggal:</td>
            <td class="value">' . (!empty($car['tgl_diajukan']) ? date('d/m/Y', strtotime($car['tgl_diajukan'])) : '') . '</td>
        </tr>
    </table>

    <div class="section-title">MASALAH DAN DESKRIPSI</div>
    <table>
        <tr>
            <td class="label">Masalah:</td>
            <td class="value">' . htmlspecialchars($car['masalah'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Deskripsi:</td>
            <td class="value">' . htmlspecialchars($car['deskripsi'] ?? '') . '</td>
        </tr>
    </table>

    <div class="section-title">PENUGASAN</div>
    <table>
        <tr>
            <td class="label">Ditugaskan:</td>
            <td class="value">' . htmlspecialchars($car['ditugaskan_name'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Tanggal:</td>
            <td class="value">' . (!empty($car['tgl_ditugaskan']) ? date('d/m/Y', strtotime($car['tgl_ditugaskan'])) : '') . '</td>
        </tr>
    </table>

    <div class="section-title">KOREKSI</div>
    <table>
        <tr>
            <td class="label">Koreksi:</td>
            <td class="value">' . htmlspecialchars($car['koreksi'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Penyebab:</td>
            <td class="value">' . htmlspecialchars($car['penyebab'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Tindakan Korektif:</td>
            <td class="value">' . htmlspecialchars($car['tindakan_korektif'] ?? '') . '</td>
        </tr>
        <tr>
            <td class="label">Tanggal Selesai:</td>
            <td class="value">' . (!empty($car['tgl_selesai']) ? date('d/m/Y', strtotime($car['tgl_selesai'])) : '') . '</td>
        </tr>
    </table>

    <div class="section-title">STATUS CAR</div>
    <table>
        <tr>
            <td class="label">Status:</td>
            <td class="value">' . htmlspecialchars($statusText) . '</td>
        </tr>
        <tr>
            <td class="label">Alasan Penolakan:</td>
            <td class="value">' . htmlspecialchars($car['alasan_reject'] ?? '') . '</td>
        </tr>
    </table>

    <div class="section-title">REVIEW DAN EFEKTIVITAS</div>
    <table>
        <tr>
            <td class="label">Status Efektif:</td>
            <td class="value">' . htmlspecialchars($efektifText) . '</td>
        </tr>
        <tr>
            <td class="label">Bukti Efektivitas:</td>
            <td class="value">' . htmlspecialchars($car['bukti_efektifitas'] ?? '') . '</td>
        </tr>
    </table>

</body>
</html>';

    $mpdf = new Mpdf([
        'orientation' => 'P',
        'format' => 'A4',
        'margin_top' => 5,
        'margin_bottom' => 5,
        'margin_left' => 5,
        'margin_right' => 5
    ]);

    $mpdf->WriteHTML($html);

    return $mpdf;
}

// Generate PDF
$mpdf = exportCARToPDF($car);

$date = date('Y-m-d');
$filename = "{$car['no_car']}.pdf";

// Output
ob_clean();
$mpdf->Output($filename, 'D');
exit;
?>
