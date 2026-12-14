<?php
/**
 * Plan Admin — Export รายงานโครงการเป็น Excel
 */
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

include_once __DIR__ . '/../../config/config_db.php';
include_once __DIR__ . '/../fn/main_project.php';
include_once __DIR__ . '/../fn/project_report_service.php';

$sess_email = (string)($_SESSION['r_email'] ?? '');
$sess_code = (string)($_SESSION['code'] ?? '');
if ($sess_email === '' || $sess_code === '' || !isset($db_person) || !($db_person instanceof mysqli)) {
	http_response_code(403);
	exit('ไม่มีสิทธิ์เข้าถึง');
}

$stMe = mysqli_prepare($db_person, 'SELECT id FROM staff WHERE email = ? AND code = ? LIMIT 1');
if (!$stMe) {
	http_response_code(500);
	exit('ตรวจสอบสิทธิ์ไม่สำเร็จ');
}
mysqli_stmt_bind_param($stMe, 'ss', $sess_email, $sess_code);
mysqli_stmt_execute($stMe);
$resMe = mysqli_stmt_get_result($stMe);
$me = $resMe ? mysqli_fetch_assoc($resMe) : null;
if (!$me) {
	http_response_code(403);
	exit('ไม่พบผู้ใช้');
}

// หน้านี้เข้าได้เฉพาะผ่าน Plan (Plan Admin) — ตรวจว่ามี session และเข้าจากโฟลเดอร์ Plan
// เพิ่มความปลอดภัยเบา ๆ: ต้อง login ผ่าน staff ที่ใช้งานได้

$years_select = isset($_GET['years_select']) ? trim((string)$_GET['years_select']) : '';
if ($years_select === '') {
	$qy = @mysqli_query($db_Project, "SELECT budget_year_name FROM budget_set_year WHERE budget_year_status='1' ORDER BY budget_year_name DESC LIMIT 1");
	$ry = $qy ? mysqli_fetch_assoc($qy) : null;
	$years_select = trim((string)($ry['budget_year_name'] ?? ''));
}

$selectedIds = [];
$cols = $_GET['cols'] ?? '';
if (is_array($cols)) {
	foreach ($cols as $c) {
		$c = trim((string)$c);
		if ($c !== '') {
			$selectedIds[] = $c;
		}
	}
} else {
	foreach (explode(',', (string)$cols) as $c) {
		$c = trim($c);
		if ($c !== '') {
			$selectedIds[] = $c;
		}
	}
}
if (!$selectedIds) {
	$selectedIds = pm_report_default_column_ids();
}

$autoload = __DIR__ . '/../../vendor-excel/autoload.php';
if (!is_file($autoload)) {
	http_response_code(500);
	exit('ไม่พบไลบรารี Excel');
}
require_once $autoload;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

try {
	$dataset = pm_report_build_dataset(
		$db_Project,
		$db_KPI ?? null,
		$db_person ?? null,
		$years_select,
		$selectedIds
	);
	$columns = $dataset['columns'] ?? [];
	$rows = $dataset['rows'] ?? [];

	$spreadsheet = new Spreadsheet();
	$spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
	$sheet = $spreadsheet->getActiveSheet();
	$sheet->setTitle('รายงานโครงการ');

	$headerStyle = [
		'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
		'fill' => [
			'fillType' => Fill::FILL_SOLID,
			'startColor' => ['rgb' => '4A3263'],
		],
		'alignment' => [
			'horizontal' => Alignment::HORIZONTAL_CENTER,
			'vertical' => Alignment::VERTICAL_CENTER,
			'wrapText' => true,
		],
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['rgb' => 'E8DEF2'],
			],
		],
	];
	$cellBorder = [
		'borders' => [
			'allBorders' => [
				'borderStyle' => Border::BORDER_THIN,
				'color' => ['rgb' => 'E8DEF2'],
			],
		],
		'alignment' => [
			'vertical' => Alignment::VERTICAL_TOP,
			'wrapText' => true,
		],
	];

	$colCount = max(1, count($columns));
	$sheet->setCellValue('A1', 'รายงานโครงการ ประจำปีงบประมาณ พ.ศ. ' . $years_select);
	$sheet->mergeCells('A1:' . Coordinate::stringFromColumnIndex($colCount) . '1');
	$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('4A3263');
	$sheet->setCellValue('A2', 'จำนวนโครงการ: ' . count($rows) . ' | สร้างเมื่อ ' . date('Y-m-d H:i'));
	$sheet->mergeCells('A2:' . Coordinate::stringFromColumnIndex($colCount) . '2');

	$headerRow = 4;
	foreach ($columns as $i => $col) {
		$cell = Coordinate::stringFromColumnIndex($i + 1) . $headerRow;
		$sheet->setCellValue($cell, (string)($col['label'] ?? ''));
	}
	$lastCol = Coordinate::stringFromColumnIndex($colCount);
	$sheet->getStyle('A' . $headerRow . ':' . $lastCol . $headerRow)->applyFromArray($headerStyle);
	$sheet->getRowDimension($headerRow)->setRowHeight(28);

	$r = $headerRow + 1;
	foreach ($rows as $row) {
		foreach ($columns as $i => $col) {
			$key = (string)($col['key'] ?? '');
			$v = $row[$key] ?? '';
			$cell = Coordinate::stringFromColumnIndex($i + 1) . $r;
			if (is_float($v) || is_int($v)) {
				$sheet->setCellValue($cell, (float)$v);
				$sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0.00');
			} else {
				$sheet->setCellValueExplicit($cell, (string)$v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
			}
		}
		$r++;
	}
	$dataLast = $r - 1;
	if ($dataLast >= $headerRow) {
		$sheet->getStyle('A' . $headerRow . ':' . $lastCol . $dataLast)->applyFromArray($cellBorder);
	}

	for ($i = 1; $i <= $colCount; $i++) {
		$letter = Coordinate::stringFromColumnIndex($i);
		$label = (string)($columns[$i - 1]['label'] ?? '');
		$w = max(12, min(40, mb_strlen($label) + 4));
		$sheet->getColumnDimension($letter)->setWidth($w);
	}
	$sheet->freezePane('A5');

	$fname = 'project_report_' . preg_replace('/\D/', '', $years_select) . '_' . date('Ymd_His') . '.xlsx';
	while (ob_get_level()) {
		@ob_end_clean();
	}
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment; filename="' . $fname . '"');
	header('Cache-Control: max-age=0');
	$writer = new Xlsx($spreadsheet);
	$writer->save('php://output');
	exit;
} catch (Throwable $e) {
	http_response_code(500);
	exit('สร้างไฟล์ Excel ไม่สำเร็จ');
}
