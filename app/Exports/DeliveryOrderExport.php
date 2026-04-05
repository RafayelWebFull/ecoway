<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

final class DeliveryOrderExport implements FromCollection, WithHeadings, WithEvents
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
            'DATE AND TIME',
            'COURIER',
            'FULL NAME | ID',
            'RECEIPT DATE',
            'REGION',
            'PAYMENT METHOD',
            'DELIVERY FEE PAID BY WEBSITE',
            'DELIVERY FEE PAID BY PAYER',
            'TOTAL FEE',
            'PAYMENT STATUS',
            'STATUS',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $data = array_merge([$this->headings()], $this->data);

                $columns = range('A', 'K');

                foreach ($columns as $index => $column) {
                    $maxLength = max(array_map('strlen', array_column($data, $index)));

                    $adjustedWidth = $maxLength * 1.2;

                    $sheet->getColumnDimension($column)->setWidth($adjustedWidth);
                }
            },
        ];
    }
}
