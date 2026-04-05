<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

final class DeliveryWithdrawRequestOrderExport implements FromCollection, WithEvents, WithHeadings
{
    protected array $data;

    public function __construct($data)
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
            'ORDER NUMBER',
            'COMBINE ORDER NUMBER',
            'FULL NAME | ID',
            'AMOUNT',
            'TYPE',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $data = array_merge([$this->headings()], $this->data);

                $columns = range('A', 'E');

                foreach ($columns as $index => $column) {
                    $maxLength = max(array_map('strlen', array_column($data, $index)));

                    $adjustedWidth = $maxLength * 1.2;

                    $sheet->getColumnDimension($column)->setWidth($adjustedWidth);
                }
            },
        ];
    }
}
