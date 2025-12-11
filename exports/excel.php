<?php
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Style\Color;

// Konfigurasi database
class Database
{
    private $host = "localhost";
    private $dbname = "dbjurnalcar";
    private $username = "root";
    private $password = "";
    private $conn;

    public function connect()
    {
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->dbname,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $this->conn;
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
}

// Function untuk mengambil data CAR dari database
function getCARDataFromDB($carId = null)
{
    $db = new Database();
    $conn = $db->connect();

    $query = "SELECT c.*, 
              d.nama_dept,
              u1.username as pengaju_name,
              u2.username as ditugaskan_name
              FROM tbdatacar c 
              LEFT JOIN tbdepartment d ON c.department_id = d.id
              LEFT JOIN tbuser u1 ON c.user_id = u1.id
              LEFT JOIN tbuser u2 ON c.ditugaskan_id = u2.id";

    if ($carId) {
        $query .= " WHERE c.id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $carId);
    } else {
        $query .= " ORDER BY c.id DESC LIMIT 1";
        $stmt = $conn->prepare($query);
    }

    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result;
}

// Function untuk export semua data CAR
function getAllCARData()
{
    $db = new Database();
    $conn = $db->connect();

    $stmt = $conn->prepare("SELECT * FROM tbdatacar ORDER BY id DESC");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $results;
}

function exportCARToExcel($carId = null)
{
    // Ambil data dari database
    $carData = getCARDataFromDB($carId);

    if (!$carData) {
        throw new Exception("Data CAR tidak ditemukan");
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();


    // Font 
    $sheet->getParent()->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(12);
    $spreadsheet->getActiveSheet()->setShowGridlines(false);

    // Mengatur lebar kolom
    $sheet->getColumnDimension('A')->setWidth(2.14);
    $sheet->getColumnDimension('B')->setWidth(1.43);
    $sheet->getColumnDimension('C')->setWidth(4.86);
    $sheet->getColumnDimension('D')->setWidth(4.71);
    $sheet->getColumnDimension('E')->setWidth(3.14);
    $sheet->getColumnDimension('F')->setWidth(3.14);
    $sheet->getColumnDimension('G')->setWidth(3.14);
    $sheet->getcolumnDimension('H')->setWidth(3.14);
    $sheet->getcolumnDimension('I')->setWidth(9.86);
    $sheet->getcolumnDimension('J')->setWidth(3.14);
    $sheet->getcolumnDimension('K')->setWidth(3.14);
    $sheet->getcolumnDimension('L')->setWidth(3.14);
    $sheet->getcolumnDimension('M')->setWidth(3.14);
    $sheet->getcolumnDimension('N')->setWidth(4.71);
    $sheet->getcolumnDimension('O')->setWidth(3.14);
    $sheet->getcolumnDimension('P')->setWidth(3.14);
    $sheet->getcolumnDimension('Q')->setWidth(3.14);
    $sheet->getcolumnDimension('R')->setWidth(2.43);
    $sheet->getcolumnDimension('S')->setWidth(3.5);
    $sheet->getcolumnDimension('T')->setWidth(3.14);
    $sheet->getcolumnDimension('U')->setWidth(2.71);
    $sheet->getcolumnDimension('V')->setWidth(3.14);
    $sheet->getcolumnDimension('W')->setWidth(3.14);


    // Mengatur lebar Baris
    $sheet->getRowDimension(1)->setRowHeight(15.75);
    $sheet->getRowDimension(2)->setRowHeight(15.75);
    $sheet->getRowDimension(3)->setRowHeight(15.75);
    $sheet->getRowDimension(4)->setRowHeight(21);
    $sheet->getRowDimension(5)->setRowHeight(5.25);
    $sheet->getRowDimension(6)->setRowHeight(16.5);
    $sheet->getRowDimension(7)->setRowHeight(36);
    $sheet->getRowDimension(8)->setRowHeight(16.5);
    $sheet->getRowDimension(9)->setRowHeight(36);
    $sheet->getRowDimension(10)->setRowHeight(5.25);
    $sheet->getRowDimension(11)->setRowHeight(30);
    $sheet->getRowDimension(12)->setRowHeight(5.25);
    $sheet->getRowDimension(13)->setRowHeight(15.75);
    $sheet->getRowDimension(14)->setRowHeight(70.5);
    $sheet->getRowDimension(15)->setRowHeight(15.25);
    $sheet->getRowDimension(16)->setRowHeight(70.5);
    $sheet->getRowDimension(17)->setRowHeight(15.75);
    $sheet->getRowDimension(18)->setRowHeight(70.5);
    $sheet->getRowDimension(19)->setRowHeight(15.75);
    $sheet->getRowDimension(20)->setRowHeight(15);
    $sheet->getRowDimension(21)->setRowHeight(70.5);
    $sheet->getRowDimension(22)->setRowHeight(18);

    // Header
    $sheet->setCellValue('E2', 'PT. REVOLUTEK DANANJAYA MANDIRI');
    $sheet->setCellValue('E3', 'CORRECTIVE ACTION REQUEST');
    $sheet->setCellValue('Q1', 'CAR No. :');
    $sheet->setCellValue('T1', $carData['no_car']);


    // Style
    $sheet->getStyle('E2:O2')->getFont()->setBold(true);
    $sheet->getStyle('E2')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle('E3')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle('Q1')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('T1')->getFont()
        ->setItalic(true)
        ->setColor(new Color(Color::COLOR_BLUE));
    $sheet->getStyle('T1')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('A4')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('D4')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('D4')->getFont()
        ->setItalic(true)
        ->setColor(new Color(Color::COLOR_BLUE));
    $sheet->getStyle('J4')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('N4')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('N4')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('R4')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('U4')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('U4')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A7')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('A7')->getFont()
        ->setItalic(true  )
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A8')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('A9')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('A9')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A11')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('E11')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('E11')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('O11')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('T11')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('T11')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A13')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('B14')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('B14')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP)
        ->setWrapText(true);
    $sheet->getStyle('B14')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A15')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('B16')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP)
        ->setWrapText(true);
    $sheet->getStyle('B16')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A17')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('B18')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP)
        ->setWrapText(true);
    $sheet->getStyle('B18')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('A20')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('C21')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('E21')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('J20')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('K21')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP)
        ->setWrapText(true);
    $sheet->getStyle('K21')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));
    $sheet->getStyle('N22')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('S22')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('S22')->getFont()
        ->setItalic(true)
        ->setColor(new color(color::COLOR_BLUE));


    $sheet->setCellValue('A4', 'Pengaju:');
    $sheet->setCellValue('D4', $carData['pengaju_name'] ?: '');

    $sheet->setCellValue('J4', 'Departemen:');
    $sheet->setCellValue('N4', $carData['nama_dept'] ?: '');

    $sheet->setCellValue('R4', 'Tanggal:');
    $sheet->setCellValue('U4', !empty($carData['tgl_diajukan']) ? date('d/m/Y', strtotime($carData['tgl_diajukan'])) : '');

    $sheet->setCellValue('A6', 'Masalah:');
    $sheet->setCellValue('A7', $carData['masalah'] ?: '');

    $sheet->setCellValue('A8', 'Deskripsi:');
    $sheet->setCellValue('A9', $carData['deskripsi'] ?: '');

    $sheet->setCellValue('A11', 'Ditugaskan:');
    $sheet->setCellValue('E11', $carData['ditugaskan_name'] ?: '');

    $sheet->setCellValue('O11', 'Tanggal:');
    $sheet->setCellValue('T11', !empty($carData['tgl_ditugaskan']) ? date('d/m/y', strtotime($carData['tgl_ditugaskan'])): '');

    $sheet->setCellValue('A13', 'Koreksi:');
    $sheet->setCellValue('B14', $carData['koreksi'] ?: '');

    $sheet->setCellValue('A15', 'Penyebab:');
    $sheet->setCellValue('B16', $carData['penyebab'] ?: '');

    $sheet->setCellValue('A17', 'Tindakan Korektif:');
    $sheet->setCellValue('B18', $carData['tindakan_korektif'] ?: '');

    $sheet->setCellValue('A20', 'Status Efektif:');
    $IyaChecked = ($carData['efektif'] == 'Iya') ? '☑' : '☐';
    $TidakChecked = ($carData['efektif'] == 'Tidak') ? '☑' : '☐';
    $sheet->setCellValue('C21', $IyaChecked . ' Iya');
    $sheet->setCellValue('E21', $TidakChecked . ' Tidak');

    $sheet->setCellValue('J20', 'Bukti Efektifitas:');
    $sheet->setCellValue('K21', $carData['bukti_efektifitas'] ?: '');    

    $sheet->setCellValue('N22', 'Tanggal Selesai:');
    $sheet->setCellValue('S22', !empty($carData['tgl_selesai']) ? date('d/m/y', strtotime($carData['tgl_selesai'])): '');

    // Status CAR
    $sheet->setCellValue('A22', 'Status CAR:');
    
    // Set status value with special handling for Rejected
    $statusText = $carData['status'];
    if ($statusText === 'Rejected' && !empty($carData['alasan_reject'])) {
        $statusText = 'Rejected by Admin';
    }
    $sheet->setCellValue('D22', $statusText ?: '');
    
    // Style for Status CAR
    $sheet->getStyle('A22')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('D22')->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setVertical(Alignment::VERTICAL_TOP);
    $sheet->getStyle('D22')->getFont()
        ->setItalic(true)
        ->setColor(new Color(Color::COLOR_BLUE));

    // Merge cells 
    $sheet->mergeCells('E2:P2');
    $sheet->mergeCells('E3:P3');
    $sheet->mergeCells('A4:C4');
    $sheet->mergeCells('U4:W4');
    $sheet->mergeCells('A7:W7');
    $sheet->mergeCells('A9:W9');
    $sheet->mergeCells('A11:D11');
    $sheet->mergeCells('T11:W11');
    $sheet->mergeCells('B14:V14');
    $sheet->mergeCells('B16:V16');
    $sheet->mergeCells('B18:V18');
    $sheet->mergeCells('K21:V21');
    $sheet->mergeCells('S22:W22');
    $sheet->mergeCells('D22:I22');
   

    $styleArray = [
        'borders' => [
            'top' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'], // hitam
            ],
            'bottom' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'], // hitam
            ],
            'left' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'], // hitam
            ],
            'right' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'], // hitam
            ],
        ],
    ];
    $sheet->getStyle('A1:W3')->applyFromArray($styleArray);
    $sheet->getStyle('A4:I4')->applyFromArray($styleArray);
    $sheet->getStyle('J4:Q4')->applyFromArray($styleArray);
    $sheet->getStyle('R4:W4')->applyFromArray($styleArray);
    $sheet->getStyle('A6:W7')->applyFromArray($styleArray);
    $sheet->getStyle('A8:W9')->applyFromArray($styleArray);
    $sheet->getStyle('A11:N11')->applyFromArray($styleArray);
    $sheet->getStyle('O11:W11')->applyFromArray($styleArray);
    $sheet->getStyle('A13:W14')->applyFromArray($styleArray);
    $sheet->getStyle('A15:W16')->applyFromArray($styleArray);
    $sheet->getStyle('A17:W18')->applyFromArray($styleArray);
    $sheet->getStyle('A20:I22')->applyFromArray($styleArray);
    $sheet->getStyle('J20:W22')->applyFromArray($styleArray);
    $sheet->getStyle('N22:W22')->applyFromArray($styleArray);
    $sheet->getStyle('D22:I22')->applyFromArray($styleArray);


$imagePath = __DIR__ . "/../img/image.png";

if (file_exists($imagePath)) {
    $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
    $drawing->setPath($imagePath);

    // Atur ukuran (misalnya 100 px lebar)
    $drawing->setWidth(121);
    $drawing->setHeight(28);

    // Tentukan cell tempat gambar
    $drawing->setCoordinates('A2'); 

    // Masukkan ke worksheet
    $drawing->setWorksheet($sheet);
}



    return $spreadsheet;
}

// Function untuk menyimpan file Excel single CAR
function saveCARExcel($carId = null, $filename = 'CAR_Export')
{
    $spreadsheet = exportCARToExcel($carId);
    $writer = new Xlsx($spreadsheet);
    $filename = $filename . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer->save('php://output');
    exit;
}
// Main execution
$carId = $_GET['id'] ?? null;
if ($carId) {
    $carData = getCARDataFromDB($carId);
    $filename = isset($carData['no_car'])
        ? preg_replace('/[^a-zA-Z0-9\-_]/', '_', $carData['no_car'])
        : 'CAR_Detail';
    saveCARExcel($carId, $filename);
} else {
    echo "ID CAR tidak diberikan.";
}