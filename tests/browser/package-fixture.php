<?php
require dirname(__DIR__, 2) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$s = $book->getActiveSheet();
$s->fromArray(\App\Services\StudentImportService::HEADERS, null, 'A1');
$values = ['Học sinh Excel trình duyệt', '2015-01-01', 'Trường kiểm thử', '6', '2026-01-01', 'Giám hộ Excel', '0900000088', 'Mẹ', $argv[2], $argv[3]];
foreach ($values as $i => $v) { $s->setCellValueExplicit([$i+1,2], $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING); }
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($argv[1]);
