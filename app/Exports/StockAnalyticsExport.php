<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

final class StockAnalyticsExport implements FromCollection, WithEvents, WithHeadings
{
    protected array $data;

    protected array $branches;

    public function __construct($data, $branches)
    {
        $this->data = $data;
        $this->branches = $branches;
    }

    public function collection(): Collection
    {
        $validatedData = array_filter($this->data, fn ($item) => is_array($item));

        return collect($validatedData);
    }

    public function headings(): array
    {
        return array_merge(
            ['PRODUCT CODE AND NAME', 'BRAND', 'TOTAL SOLD'],
            array_values($this->branches)
        );
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $data = array_merge([$this->headings()], $this->data);

                $columnCount = count($this->headings());

                $columns = [];
                for ($i = 0; $i < $columnCount; $i++) {
                    $columns[] = Coordinate::stringFromColumnIndex($i + 1);
                }

                foreach ($columns as $index => $column) {
                    $maxLength = max(array_map(
                        fn($row) => isset($row[$index]) ? strlen((string)$row[$index]) : 0,
                        $data
                    ));

                    $adjustedWidth = $maxLength * 1.2;
                    $sheet->getColumnDimension($column)->setWidth($adjustedWidth);
                }
            },
        ];
    }
}
