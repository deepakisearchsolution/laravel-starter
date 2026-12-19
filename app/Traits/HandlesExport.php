<?php

namespace App\Traits;

use App\Enums\ExportFormat;
use App\Support\DateHelper;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

trait HandlesExport
{
    protected function exportRecords(Collection $records, string|ExportFormat $format = ExportFormat::XLSX, string $filenamePrefix = 'export', ?string $modelClass = null, ?array $columns = null, ?string $title = null): Response
    {
        $resolvedFormat = $format instanceof ExportFormat ? $format : ExportFormat::from($format);

        $resolvedColumns = $this->resolveExportColumns($records, $modelClass, $columns);
        $headers = array_values($resolvedColumns);
        $keys = array_keys($resolvedColumns);
        $rows = $this->buildExportRows($records, $keys);

        $filename = sprintf('%s_%s.%s', $filenamePrefix, now()->format('Ymd_His'), $resolvedFormat->value);

        if ($resolvedFormat === ExportFormat::PDF) {
            $pdf = Pdf::loadView('exports.table', [
                'title' => $title ?? ucfirst(str_replace(['_', '-'], ' ', $filenamePrefix)).' Report',
                'headers' => $headers,
                'rows' => $rows,
                'generatedAt' => DateHelper::formatForDisplay(now()),
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return $this->streamSpreadsheet($headers, $rows, $resolvedFormat, $filename);
    }

    /**
     * Save an export file to a local temp path (used by queued background jobs).
     *
     * @param  Builder<Model>  $query
     * @param  class-string<Model>|null  $modelClass
     * @param  array<string, string>|null  $columns
     */
    protected function writeChunkedExportToPath(
        Builder $query,
        string $tempPath,
        string|ExportFormat $format = ExportFormat::XLSX,
        ?string $modelClass = null,
        ?array $columns = null,
        ?string $title = null,
    ): void {
        $resolvedFormat = $format instanceof ExportFormat
            ? $format
            : ExportFormat::from($format);

        $resolvedColumns = $this->resolveExportColumns(collect(), $modelClass, $columns);
        $headers = array_values($resolvedColumns);
        $keys = array_keys($resolvedColumns);

        $rows = [];
        $query->chunkById(500, function ($chunk) use (&$rows, $keys): void {
            foreach ($this->buildExportRows($chunk, $keys) as $row) {
                $rows[] = $row;
            }
        });

        if ($resolvedFormat === ExportFormat::PDF) {
            $pdf = Pdf::loadView('exports.table', [
                'title' => $title ?? 'Export Report',
                'headers' => $headers,
                'rows' => $rows,
                'generatedAt' => DateHelper::formatForDisplay(now()),
            ])->setPaper('a4', 'landscape');

            file_put_contents($tempPath, $pdf->output());

            return;
        }

        $spreadsheet = $this->buildSpreadsheet($headers, $rows, $resolvedFormat);
        $writer = match ($resolvedFormat) {
            ExportFormat::XLSX => new Xlsx($spreadsheet),
            ExportFormat::XLS => new Xls($spreadsheet),
            ExportFormat::CSV => new Csv($spreadsheet),
        };
        $writer->save($tempPath);
    }

    private function resolveExportColumns(Collection $records, ?string $modelClass, ?array $columns): array
    {
        if ($columns !== null && $columns !== []) {
            return $columns;
        }

        if ($modelClass !== null && method_exists($modelClass, 'exportColumns')) {
            return $modelClass::exportColumns();
        }

        $first = $records->first();
        if ($first instanceof Model && method_exists($first::class, 'exportColumns')) {
            return $first::class::exportColumns();
        }

        return ['id' => 'ID'];
    }

    private function buildExportRows(Collection $records, array $keys): array
    {
        $rows = [];

        foreach ($records as $record) {
            $row = [];
            foreach ($keys as $key) {
                $row[] = $this->formatExportValue(data_get($record, $key));
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private function formatExportValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return (string) DateHelper::formatDateTime($value);
        }

        if ($value instanceof BackedEnum) {
            return method_exists($value, 'label') ? (string) $value->label() : (string) $value->value;
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if ($value instanceof Collection) {
            return $value->map(fn ($item): string => $this->formatExportValue($item))->implode(', ');
        }

        if (is_array($value)) {
            return implode(', ', array_map(fn ($item): string => $this->formatExportValue($item), $value));
        }

        return (string) $value;
    }

    private function streamSpreadsheet(array $headers, array $rows, ExportFormat $format, string $filename): Response
    {
        $spreadsheet = $this->buildSpreadsheet($headers, $rows, $format);

        $writer = match ($format) {
            ExportFormat::XLSX => new Xlsx($spreadsheet),
            ExportFormat::XLS => new Xls($spreadsheet),
            ExportFormat::CSV => new Csv($spreadsheet),
        };

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => $format->contentType(),
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function buildSpreadsheet(array $headers, array $rows, ExportFormat $format): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $colCount = max(count($headers), 1);
        $lastColLetter = Coordinate::stringFromColumnIndex($colCount);

        foreach ($headers as $colIndex => $header) {
            $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue("{$colLetter}1", $header);
        }

        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 2;
            foreach ($row as $colIndex => $cellValue) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValue("{$colLetter}{$excelRow}", $cellValue);
            }
        }

        if ($format !== ExportFormat::CSV) {
            $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E293B'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastRow = max(count($rows) + 1, 1);
            $sheet->getStyle("A1:{$lastColLetter}{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            $sheet->freezePane('A2');
            for ($i = 1; $i <= $colCount; $i++) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
            }
        }

        return $spreadsheet;
    }
}
