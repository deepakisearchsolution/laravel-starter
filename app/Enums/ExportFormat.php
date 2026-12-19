<?php

namespace App\Enums;

enum ExportFormat: string
{
    case XLSX = 'xlsx';
    case CSV = 'csv';
    case XLS = 'xls';
    case PDF = 'pdf';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function contentType(): string
    {
        return match ($this) {
            self::XLSX => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::CSV => 'text/csv',
            self::XLS => 'application/vnd.ms-excel',
            self::PDF => 'application/pdf',
        };
    }
}
