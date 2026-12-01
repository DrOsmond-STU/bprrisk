<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Lembar "Rekap per kantor" pada laporan Excel konsolidasi grup. */
class OfficeRecapSheet implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(private array $offices)
    {
    }

    public function title(): string
    {
        return 'Rekap per kantor';
    }

    public function headings(): array
    {
        return ['Kantor', 'Jenis', 'Unit', 'Risiko Aktif', 'Tinggi+', 'Eskalasi', 'Rata-rata Residual', 'Eksposur Residual (Rp)', 'Pangsa Eksposur (%)', "Insiden {$this->offices['year']}", 'Insiden Terbuka', 'Kerugian (Rp)', 'KRI Waspada/Kritis', 'AP Terlambat'];
    }

    public function array(): array
    {
        $row = fn ($o) => [$o['name'], ['hq' => 'Kantor Pusat', 'branch' => 'Kantor Cabang', 'group' => 'Konsolidasi'][$o['type']] ?? $o['type'], $o['units'], $o['risks'], $o['high'], $o['escalate'], $o['avg'], $o['exposure'], $o['share'], $o['incidents'], $o['incidents_open'], $o['loss'], $o['kri_alert'], $o['plans_overdue']];
        return [...array_map($row, $this->offices['rows']), $row($this->offices['total'])];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]], count($this->offices['rows']) + 2 => ['font' => ['bold' => true]]];
    }
}
