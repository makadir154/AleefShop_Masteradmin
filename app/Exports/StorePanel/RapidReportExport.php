<?php

namespace App\Exports\StorePanel;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class RapidReportExport implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    public function __construct(private array $headings, private array $rows, private string $sheetTitle = 'Report') {}
    public function array(): array { return $this->rows; }
    public function headings(): array { return $this->headings; }
    public function title(): string { return mb_substr(preg_replace('/[\\\/?*\[\]:]/',' ', $this->sheetTitle) ?: 'Report', 0, 31); }
}
