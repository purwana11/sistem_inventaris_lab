<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\ReportModel;
use App\Models\RoomModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * ReportController — Modul 8 Laporan PDF & Excel.
 */
class ReportController
{
    private ReportModel $model;
    private RoomModel $rooms;

    public function __construct()
    {
        $this->model = new ReportModel();
        $this->rooms = new RoomModel();
    }

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab', 'dosen']);

        $allowedTypes = $this->allowedReportTypes();
        $type         = $_GET['jenis'] ?? array_key_first($allowedTypes);
        if (!isset($allowedTypes[$type])) {
            $type = array_key_first($allowedTypes);
        }

        $filters = [
            'room_id'    => $_GET['room_id'] ?? '',
            'start_date' => $_GET['start_date'] ?? date('Y-m-01'),
            'end_date'   => $_GET['end_date'] ?? date('Y-m-d'),
        ];

        $report = $this->model->generate($type, $filters);
        $rooms  = $this->rooms->findAll(true);

        View::render('report_center/index', compact(
            'allowedTypes', 'type', 'filters', 'report', 'rooms'
        ), 'Laporan');
    }

    public function exportPdf(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab', 'dosen']);

        $allowedTypes = $this->allowedReportTypes();
        $type         = $_GET['jenis'] ?? array_key_first($allowedTypes);
        if (!isset($allowedTypes[$type])) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            return;
        }

        $filters = [
            'room_id'    => $_GET['room_id'] ?? '',
            'start_date' => $_GET['start_date'] ?? date('Y-m-01'),
            'end_date'   => $_GET['end_date'] ?? date('Y-m-d'),
        ];
        $report = $this->model->generate($type, $filters);

        ob_start();
        require APP_PATH . '/Views/report_center/pdf.php';
        $html = ob_get_clean();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream('Laporan_' . $type . '_' . date('Ymd') . '.pdf', ['Attachment' => false]);
        exit;
    }

    public function exportExcel(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab', 'dosen']);

        $allowedTypes = $this->allowedReportTypes();
        $type         = $_GET['jenis'] ?? array_key_first($allowedTypes);
        if (!isset($allowedTypes[$type])) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            return;
        }

        $filters = [
            'room_id'    => $_GET['room_id'] ?? '',
            'start_date' => $_GET['start_date'] ?? date('Y-m-01'),
            'end_date'   => $_GET['end_date'] ?? date('Y-m-d'),
        ];
        $report = $this->model->generate($type, $filters);

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        // Judul
        $lastCol = Coordinate::stringFromColumnIndex(max(1, count($report['columns'])));
        $sheet->setCellValue('A1', $report['title']);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        // Header kolom
        foreach ($report['columns'] as $idx => $colName) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($colLetter . '3', $colName);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->getStyle("A3:{$lastCol}3")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e3a5f']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Data
        $rowNum = 4;
        foreach ($report['rows'] as $row) {
            foreach ($row as $idx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue($colLetter . $rowNum, $val);
            }
            $rowNum++;
        }

        $filename = 'Laporan_' . $type . '_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function allowedReportTypes(): array
    {
        if (Auth::role() === 'dosen') {
            return array_intersect_key(
                ReportModel::REPORT_TYPES,
                array_flip(ReportModel::DOSEN_ALLOWED)
            );
        }
        return ReportModel::REPORT_TYPES;
    }
}
