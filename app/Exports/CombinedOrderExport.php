<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

final class CombinedOrderExport implements FromCollection, WithEvents, WithHeadings
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function collection(): Collection
    {
        $validatedData = array_filter($this->data, fn ($item) => is_array($item));
        return collect($validatedData);
    }

    public function headings(): array
    {
        return [
            'COMBINED ORDER NUMBER',
            'COMBINATION DATE',
            'ORDERS NUMBERS',
            'STATUS',
            'SHIPPING FEE',
            'PAID CU',
            'PAID GFT',
            'LEFT TO PAY',
            'USER NAME',
            'USER SSID',
            'PHONE NUMBER',
            'COUNTRY',
            'REGION',
            'ADDRESS',
            'DESCRIPTION',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $data = array_merge([$this->headings()], array_filter($this->data, fn ($item) => is_array($item)));
                $columns = range('A', 'O');

                foreach ($columns as $index => $column) {
                    $maxLength = max(array_map(fn ($row) => strlen((string) ($row[$index] ?? '')), $data));
                    $adjustedWidth = $maxLength * 1.2;
                    $sheet->getColumnDimension($column)->setWidth($adjustedWidth);
                }
            },
        ];
    }
}
