<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Buku kerja laporan: lembar data, ditambah lembar rekap per kantor untuk laporan konsolidasi grup. */
class ReportWorkbook implements WithMultipleSheets
{
    public function __construct(private string $type, private array $data)
    {
    }

    public function sheets(): array
    {
        $sheets = [new ReportExport($this->type, $this->data)];
        if (!empty($this->data['offices'])) {
            $sheets[] = new OfficeRecapSheet($this->data['offices']);
        }
        return $sheets;
    }
}
